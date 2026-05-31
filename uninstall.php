<?php
/**
 * Uninstall handler. Runs when the user deletes the plugin (NOT on deactivate).
 * Removes settings from wp_options and cancels any pending Action Scheduler jobs.
 *
 * @package PixelForOpenAIAds
 */

declare(strict_types=1);

// Hard guard. WordPress sets this constant before requiring uninstall.php.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'pixel_for_openai_ads_settings' );

if ( function_exists( 'as_unschedule_all_actions' ) ) {
	as_unschedule_all_actions( 'pixel_for_openai_ads_send_event', array(), 'pixel-for-openai-ads' );
}
