<?php
/**
 * PHPUnit bootstrap. Loads the WordPress test environment, then our plugin.
 *
 * Set up your local test env first:
 *   bash bin/install-wp-tests.sh wordpress_test root '' localhost latest
 *
 * Then run:
 *   composer run phpunit
 *
 * @package PixelForOpenAIAds
 */

declare(strict_types=1);

$_tests_dir = getenv( 'WP_TESTS_DIR' );
if ( ! $_tests_dir ) {
	$_tests_dir = rtrim( sys_get_temp_dir(), '/\\' ) . '/wordpress-tests-lib';
}

if ( ! file_exists( $_tests_dir . '/includes/functions.php' ) ) {
	// CLI-only dev script, output goes to terminal not browser. Escape is moot.
	echo 'WordPress test suite not found at ' . esc_html( $_tests_dir ) . '.' . PHP_EOL; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	echo 'Run bin/install-wp-tests.sh first (see README).' . PHP_EOL;
	exit( 1 );
}

require_once $_tests_dir . '/includes/functions.php';

/**
 * Manually load the plugin under test.
 */
function _manually_load_plugin(): void {
	require dirname( __DIR__ ) . '/pixel-for-openai-ads.php';
}
tests_add_filter( 'muplugins_loaded', '_manually_load_plugin' );

require $_tests_dir . '/includes/bootstrap.php';
