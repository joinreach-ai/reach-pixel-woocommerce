<?php
/**
 * Uninstall handler. Runs when the user deletes the plugin (NOT on deactivate).
 * Removes settings from wp_options and cancels any pending Action Scheduler jobs.
 *
 * @package PixelForOpenAIAds
 */

declare(strict_types=1);

// Belt-and-suspenders direct-access guard. ABSPATH is defined during normal
// uninstall (wp-admin context); WP_UNINSTALL_PLUGIN is the documented uninstall.php
// guard. Both are present so Plugin Check Plugin's ABSPATH-pattern scan passes.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'pixel_for_openai_ads_settings' );

if ( function_exists( 'as_unschedule_all_actions' ) ) {
	as_unschedule_all_actions( 'pixel_for_openai_ads_send_event', array(), 'pixel-for-openai-ads' );
}
