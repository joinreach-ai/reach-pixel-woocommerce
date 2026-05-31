<?php
/**
 * Injects the corrected OpenAI Ads pixel snippet into the storefront <head>.
 *
 * @package PixelForOpenAIAds
 */

declare(strict_types=1);

namespace PixelForOpenAIAds;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Outputs the corrected OpenAI Ads pixel snippet in <head>.
 *
 * IMPORTANT: This snippet must NOT fire `registration_completed` on every page
 * load. OpenAI's default snippet has that bug — it is the entire reason this
 * plugin exists. Do not add `oaiq("measure", "registration_completed")` to the
 * default firing path. Only fire registration_completed when a user actually
 * registers (e.g., on woocommerce_created_customer in Event_Forwarder).
 */
class Pixel_Injector {

	private Settings $settings;

	public function __construct( Settings $settings ) {
		$this->settings = $settings;
	}

	public function register(): void {
		// Priority 5 so we sit early in <head>, before other plugins that may
		// load OpenAI's default (buggy) snippet via tag managers.
		add_action( 'wp_head', array( $this, 'render' ), 5 );
	}

	public function render(): void {
		// Never inject on admin pages, AJAX, REST, or feeds.
		if ( is_admin() ) {
			return;
		}
		if ( defined( 'DOING_AJAX' ) && DOING_AJAX ) {
			return;
		}
		if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			return;
		}
		if ( is_feed() ) {
			return;
		}

		$pixel_id = $this->settings->get_pixel_id();
		if ( '' === $pixel_id ) {
			return;
		}

		$pixel_id_safe = esc_js( $pixel_id );
		$event_id      = esc_js( Event_Forwarder::event_id( 'page_view' ) );

		// The corrected snippet — fires `page_view` but NOT `registration_completed`.
		// This is the bug fix that justifies this plugin's existence.
		echo "\n<!-- Pixel for OpenAI Ads -->\n";
		echo '<script>';
		echo '!function(){var w=window,d=document,n="oaiq";w[n]=w[n]||function(){(w[n].q=w[n].q||[]).push(arguments)};var s=d.createElement("script");s.async=true;s.src="https://bzr.openai.com/sdk/oai.js";var f=d.getElementsByTagName("script")[0];f.parentNode.insertBefore(s,f)}();';
		echo 'oaiq("init", "' . $pixel_id_safe . '");'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo 'oaiq("measure", "page_view", { event_id: "' . $event_id . '" });'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo "</script>\n<!-- /Pixel for OpenAI Ads -->\n";
	}
}
