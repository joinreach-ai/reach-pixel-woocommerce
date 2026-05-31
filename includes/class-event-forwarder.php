<?php
/**
 * WooCommerce hooks → OpenAI Conversions API delivery (via Action Scheduler).
 *
 * @package PixelForOpenAIAds
 */

declare(strict_types=1);

namespace PixelForOpenAIAds;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Listens for WooCommerce events on the server and enqueues a CAPI POST to
 * OpenAI via Action Scheduler. Mirrors the event-name taxonomy used by the
 * Shopify pixel: contents_viewed / items_added / checkout_started / order_created.
 */
class Event_Forwarder {

	public const SCHEDULER_HOOK  = 'pixel_for_openai_ads_send_event';
	public const SCHEDULER_GROUP = 'pixel-for-openai-ads';
	public const CAPI_ENDPOINT   = 'https://bzr.openai.com/v1/events';

	private Settings $settings;

	public function __construct( Settings $settings ) {
		$this->settings = $settings;
	}

	public function register(): void {
		// Storefront product page render → contents_viewed.
		add_action( 'woocommerce_before_single_product', array( $this, 'on_product_view' ), 10, 0 );

		// Add to cart at priority 20 so cart-modifying plugins run first.
		add_action( 'woocommerce_add_to_cart', array( $this, 'on_add_to_cart' ), 20, 6 );

		// Checkout page render → checkout_started.
		add_action( 'woocommerce_before_checkout_form', array( $this, 'on_checkout_started' ), 10, 0 );

		// Order received page → order_created.
		add_action( 'woocommerce_thankyou', array( $this, 'on_thankyou' ), 10, 1 );

		// Action Scheduler hook that does the actual outbound POST.
		add_action( self::SCHEDULER_HOOK, array( $this, 'deliver_event' ), 10, 1 );
	}

	// ---- WC hook handlers --------------------------------------------------

	public function on_product_view(): void {
		global $product;
		if ( ! is_object( $product ) || ! method_exists( $product, 'get_id' ) ) {
			return;
		}
		$price = method_exists( $product, 'get_price' ) ? (float) $product->get_price() : 0.0;
		$data  = array(
			'type'     => 'contents',
			'amount'   => self::to_minor_units( $price ),
			'currency' => get_woocommerce_currency(),
			'contents' => array(
				array(
					'id'           => (string) $product->get_id(),
					'name'         => $product->get_name(),
					'content_type' => 'product',
				),
			),
		);
		$this->enqueue( 'contents_viewed', $data );
	}

	/**
	 * WooCommerce add-to-cart hook handler. Signature is fixed by WC; unused
	 * params are kept to match the contract.
	 *
	 * @param string $cart_item_key   Cart item key (unused).
	 * @param int    $product_id      Product ID.
	 * @param int    $quantity        Quantity added.
	 * @param int    $variation_id    Variation ID (0 if no variation).
	 * @param array  $variation       Variation attributes (unused).
	 * @param array  $cart_item_data  Additional cart item data (unused).
	 */
	public function on_add_to_cart( $cart_item_key, $product_id, $quantity, $variation_id, $variation, $cart_item_data ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter
		$lookup_id = $variation_id ? (int) $variation_id : (int) $product_id;
		$product   = wc_get_product( $lookup_id );
		if ( ! $product ) {
			return;
		}
		$price = (float) $product->get_price();
		$data  = array(
			'type'     => 'contents',
			'amount'   => self::to_minor_units( $price ),
			'currency' => get_woocommerce_currency(),
			'contents' => array(
				array(
					'id'           => (string) $product->get_id(),
					'name'         => $product->get_name(),
					'content_type' => 'product',
					'quantity'     => (int) $quantity,
				),
			),
		);
		$this->enqueue( 'items_added', $data );
	}

	public function on_checkout_started(): void {
		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			return;
		}
		$cart = WC()->cart;
		$data = array(
			'type'     => 'contents',
			'amount'   => self::to_minor_units( (float) $cart->get_total( 'edit' ) ),
			'currency' => get_woocommerce_currency(),
			'contents' => self::map_cart_items( $cart->get_cart() ),
		);
		$this->enqueue( 'checkout_started', $data );
	}

	public function on_thankyou( int $order_id ): void {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}
		$data = array(
			'type'     => 'contents',
			'amount'   => self::to_minor_units( (float) $order->get_total() ),
			'currency' => $order->get_currency(),
			'contents' => self::map_order_items( $order->get_items() ),
		);
		$this->enqueue( 'order_created', $data );
	}

	// ---- Enqueue + delivery ------------------------------------------------

	/**
	 * Build the full event payload and enqueue it for async delivery via
	 * Action Scheduler. Returns immediately so the storefront request is fast.
	 */
	private function enqueue( string $event_name, array $data ): void {
		if ( '' === $this->settings->get_pixel_id() || '' === $this->settings->get_capi_key() ) {
			return;
		}

		$source_url = '';
		if ( isset( $_SERVER['HTTP_HOST'], $_SERVER['REQUEST_URI'] ) ) {
			$scheme     = is_ssl() ? 'https://' : 'http://';
			$source_url = esc_url_raw(
				$scheme
				. sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) )
				. sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) )
			);
		}

		$payload = array(
			'id'            => self::event_id( $event_name ),
			'type'          => $event_name,
			'timestamp_ms'  => (int) ( microtime( true ) * 1000 ),
			'source_url'    => $source_url,
			'action_source' => 'web',
			'data'          => $data,
		);

		if ( function_exists( 'as_enqueue_async_action' ) ) {
			\as_enqueue_async_action( self::SCHEDULER_HOOK, array( $payload ), self::SCHEDULER_GROUP );
		} else {
			// Action Scheduler not available (shouldn't happen with WC installed).
			// Fall back to direct (synchronous) send so we don't lose the event.
			$this->deliver_event( $payload );
		}
	}

	/**
	 * Action Scheduler callback. Performs the actual outbound POST to OpenAI CAPI.
	 * Throws on failure so Action Scheduler retries with backoff.
	 *
	 * @param array $payload Event payload built by enqueue().
	 * @throws \Exception When the CAPI rejects or the request fails outright.
	 */
	public function deliver_event( array $payload ): void {
		$pixel_id = $this->settings->get_pixel_id();
		$capi_key = $this->settings->get_capi_key();
		if ( '' === $pixel_id || '' === $capi_key ) {
			return;
		}

		$url = add_query_arg( array( 'pid' => rawurlencode( $pixel_id ) ), self::CAPI_ENDPOINT );

		$response = wp_remote_post(
			$url,
			array(
				'timeout' => 10,
				'headers' => array(
					'Authorization' => 'Bearer ' . $capi_key,
					'Content-Type'  => 'application/json',
				),
				'body'    => wp_json_encode(
					array(
						'validate_only' => false,
						'events'        => array( $payload ),
					)
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			throw new \Exception(
				'Pixel for OpenAI Ads: CAPI request failed: ' . esc_html( $response->get_error_message() )
			);
		}

		$status = (int) wp_remote_retrieve_response_code( $response );
		if ( $status < 200 || $status >= 300 ) {
			$body = wp_remote_retrieve_body( $response );
			throw new \Exception(
				'Pixel for OpenAI Ads: CAPI rejected event with HTTP ' . (int) $status . ': ' . esc_html( substr( (string) $body, 0, 200 ) )
			);
		}
	}

	// ---- Helpers -----------------------------------------------------------

	public static function to_minor_units( float $amount ): int {
		return (int) round( $amount * 100 );
	}

	public static function map_cart_items( array $cart_items ): array {
		$out = array();
		foreach ( $cart_items as $item ) {
			if ( ! isset( $item['product_id'] ) ) {
				continue;
			}
			$lookup_id = ! empty( $item['variation_id'] ) ? (int) $item['variation_id'] : (int) $item['product_id'];
			$product   = wc_get_product( $lookup_id );
			if ( ! $product ) {
				continue;
			}
			$out[] = array(
				'id'           => (string) $lookup_id,
				'name'         => $product->get_name(),
				'content_type' => 'product',
				'quantity'     => (int) ( $item['quantity'] ?? 1 ),
			);
		}
		return $out;
	}

	public static function map_order_items( array $line_items ): array {
		$out = array();
		foreach ( $line_items as $item ) {
			$product = $item->get_product();
			if ( ! $product ) {
				continue;
			}
			$out[] = array(
				'id'           => (string) $product->get_id(),
				'name'         => $item->get_name(),
				'content_type' => 'product',
				'quantity'     => (int) $item->get_quantity(),
			);
		}
		return $out;
	}

	/**
	 * Build a deterministic event_id. Pairs with the client-side pixel's event_id
	 * so OpenAI dedupes correctly across browser + server signals.
	 */
	public static function event_id( string $event_name ): string {
		$host  = wp_parse_url( home_url(), PHP_URL_HOST );
		$host  = preg_replace( '/[^a-zA-Z0-9]/', '', (string) ( $host ?? 'unknown' ) );
		$ts_ms = (int) ( microtime( true ) * 1000 );
		return $host . '_' . $event_name . '_' . $ts_ms;
	}
}
