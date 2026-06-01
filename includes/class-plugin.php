<?php
/**
 * Plugin bootstrap singleton.
 *
 * @package PixelForOpenAIAds
 */

declare(strict_types=1);

namespace PixelForOpenAIAds;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Wires up subsystems and owns the activation/deactivation lifecycle.
 */
final class Plugin {

	private static ?Plugin $instance = null;

	public ?Settings $settings               = null;
	public ?Pixel_Injector $pixel_injector   = null;
	public ?Event_Forwarder $event_forwarder = null;

	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		// Intentionally empty — wiring happens in boot().
	}

	public function boot(): void {
		$this->settings        = new Settings();
		$this->pixel_injector  = new Pixel_Injector( $this->settings );
		$this->event_forwarder = new Event_Forwarder( $this->settings );

		$this->settings->register();
		$this->pixel_injector->register();
		$this->event_forwarder->register();

		// Note on i18n: we intentionally do NOT call load_plugin_textdomain()
		// here. Since WordPress 4.6, wp.org-hosted plugins have their translations
		// auto-loaded by core based on the plugin slug. Calling load_plugin_textdomain()
		// explicitly is now discouraged (Plugin Check Plugin flags it as a warning)
		// and only useful for sideloaded distributions.
	}

	/**
	 * Fires once on plugin activation. Idempotent — safe to re-run on every reactivation.
	 */
	public static function on_activation(): void {
		self::migrate_settings();
	}

	/**
	 * Fires once on plugin deactivation. Cancel pending CAPI deliveries so we
	 * don't fire events after the merchant has disabled us.
	 */
	public static function on_deactivation(): void {
		if ( function_exists( 'as_unschedule_all_actions' ) ) {
			\as_unschedule_all_actions(
				Event_Forwarder::SCHEDULER_HOOK,
				array(),
				Event_Forwarder::SCHEDULER_GROUP
			);
		}
	}

	/**
	 * Idempotent settings migration. Runs on activation, adds new keys without
	 * touching existing values, bumps `version` field as schemas evolve.
	 *
	 * V1 settings shape:
	 *   [
	 *     'version'       => 1,
	 *     'pixel_id'      => '',
	 *     'capi_key'      => '',
	 *     'delivery_mode' => 'direct',   // V2 will add 'backend' as an opt-in
	 *     'installed_at'  => time(),
	 *   ]
	 */
	private static function migrate_settings(): void {
		$stored = get_option( Settings::OPTION_NAME, array() );
		if ( ! is_array( $stored ) ) {
			$stored = array();
		}

		$defaults = array(
			'version'       => 1,
			'pixel_id'      => '',
			'capi_key'      => '',
			'delivery_mode' => 'direct',
			'installed_at'  => time(),
		);

		$merged = array_merge( $defaults, $stored );

		/*
		 * Forward-only migrations would go here as `version` bumps. Example:
		 *
		 *   if ( $merged['version'] < 2 ) {
		 *       // V2 migration logic.
		 *       $merged['version'] = 2;
		 *   }
		 */

		update_option( Settings::OPTION_NAME, $merged, false );
	}
}
