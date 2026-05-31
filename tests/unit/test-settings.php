<?php
/**
 * Settings unit tests.
 *
 * @package PixelForOpenAIAds
 */

declare(strict_types=1);

use PixelForOpenAIAds\Settings;

class Test_Settings extends WP_UnitTestCase {

	private Settings $settings;

	public function setUp(): void {
		parent::setUp();
		delete_option( Settings::OPTION_NAME );
		$this->settings = new Settings();
	}

	public function test_defaults_when_no_settings_stored(): void {
		$all = $this->settings->get_all();
		$this->assertSame( 1, $all['version'] );
		$this->assertSame( '', $all['pixel_id'] );
		$this->assertSame( '', $all['capi_key'] );
		$this->assertSame( 'direct', $all['delivery_mode'] );
	}

	public function test_pixel_id_round_trip(): void {
		update_option(
			Settings::OPTION_NAME,
			array(
				'version'       => 1,
				'pixel_id'      => 'pxl_test_abc',
				'capi_key'      => 'sk_test_xyz',
				'delivery_mode' => 'direct',
				'installed_at'  => time(),
			),
			false
		);
		$this->assertSame( 'pxl_test_abc', $this->settings->get_pixel_id() );
	}

	public function test_capi_key_falls_back_to_wp_options_when_no_constant(): void {
		update_option(
			Settings::OPTION_NAME,
			array(
				'version'       => 1,
				'pixel_id'      => 'pxl_test',
				'capi_key'      => 'sk_from_db',
				'delivery_mode' => 'direct',
				'installed_at'  => time(),
			),
			false
		);
		// PIXEL_OPENAI_CAPI_KEY is not defined in the test environment.
		$this->assertSame( 'sk_from_db', $this->settings->get_capi_key() );
	}

	public function test_delivery_mode_defaults_to_direct(): void {
		$this->assertSame( 'direct', $this->settings->get_delivery_mode() );
	}

	public function test_corrupt_option_falls_back_to_defaults(): void {
		update_option( Settings::OPTION_NAME, 'not-an-array', false );
		$all = $this->settings->get_all();
		$this->assertSame( 1, $all['version'] );
		$this->assertSame( '', $all['pixel_id'] );
	}
}
