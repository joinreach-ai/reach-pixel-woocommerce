<?php
/**
 * Plugin Name:          Pixel for OpenAI Ads
 * Plugin URI:           https://joinreach.ai/pixel
 * Description:          Install the corrected OpenAI Ads pixel and forward conversion events to OpenAI via the Conversions API. Built for WooCommerce.
 * Version:              1.0.0
 * Requires at least:    6.0
 * Tested up to:         7.0
 * Requires PHP:         8.0
 * Requires Plugins:     woocommerce
 * WC requires at least: 7.0
 * WC tested up to:      9.4
 * Author:               Reach
 * Author URI:           https://joinreach.ai
 * Text Domain:          pixel-for-openai-ads
 * Domain Path:          /languages
 * License:              GPL-2.0-or-later
 * License URI:          https://www.gnu.org/licenses/gpl-2.0.html
 *
 * @package PixelForOpenAIAds
 */

declare(strict_types=1);

// Hard guard. No direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Constants.
define( 'PIXEL_FOR_OPENAI_ADS_VERSION', '1.0.0' );
define( 'PIXEL_FOR_OPENAI_ADS_PATH', plugin_dir_path( __FILE__ ) );
define( 'PIXEL_FOR_OPENAI_ADS_URL', plugin_dir_url( __FILE__ ) );
define( 'PIXEL_FOR_OPENAI_ADS_FILE', __FILE__ );

// Lightweight include-based autoloader. Plugin is small enough that a
// PSR-4 autoloader through Composer would be overkill for runtime.
require_once PIXEL_FOR_OPENAI_ADS_PATH . 'includes/class-plugin.php';
require_once PIXEL_FOR_OPENAI_ADS_PATH . 'includes/class-settings.php';
require_once PIXEL_FOR_OPENAI_ADS_PATH . 'includes/class-pixel-injector.php';
require_once PIXEL_FOR_OPENAI_ADS_PATH . 'includes/class-event-forwarder.php';

// Declare WooCommerce HPOS (High-Performance Order Storage) compatibility.
// MUST run on `before_woocommerce_init`, BEFORE plugins_loaded fires for WC. Our
// plugin reads orders via wc_get_order() which is HPOS-safe, so we declare yes.
add_action(
	'before_woocommerce_init',
	static function (): void {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
		}
	}
);

// Bootstrap on plugins_loaded so WooCommerce is available to check.
add_action(
	'plugins_loaded',
	static function (): void {
		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action(
				'admin_notices',
				static function (): void {
					echo '<div class="notice notice-error"><p>'
						. esc_html__( 'Pixel for OpenAI Ads requires WooCommerce to be installed and active.', 'pixel-for-openai-ads' )
						. '</p></div>';
				}
			);
			return;
		}

		\PixelForOpenAIAds\Plugin::instance()->boot();
	}
);

// "Settings" link on the Plugins list page (merchants expect it).
add_filter(
	'plugin_action_links_' . plugin_basename( __FILE__ ),
	static function ( array $links ): array {
		$url           = admin_url( 'admin.php?page=' . \PixelForOpenAIAds\Settings::PAGE_SLUG );
		$settings_link = '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'pixel-for-openai-ads' ) . '</a>';
		array_unshift( $links, $settings_link );
		return $links;
	}
);

// Activation / deactivation. Must be registered at top level for register_activation_hook to work.
register_activation_hook( __FILE__, array( '\PixelForOpenAIAds\Plugin', 'on_activation' ) );
register_deactivation_hook( __FILE__, array( '\PixelForOpenAIAds\Plugin', 'on_deactivation' ) );
