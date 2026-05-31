<?php
/**
 * Pixel_Injector unit tests.
 *
 * @package PixelForOpenAIAds
 */

declare(strict_types=1);

use PixelForOpenAIAds\Pixel_Injector;
use PixelForOpenAIAds\Settings;

class Test_Pixel_Injector extends WP_UnitTestCase {

	private function set_pixel_id( string $pixel_id ): void {
		update_option(
			Settings::OPTION_NAME,
			array(
				'version'       => 1,
				'pixel_id'      => $pixel_id,
				'capi_key'      => '',
				'delivery_mode' => 'direct',
				'installed_at'  => time(),
			),
			false
		);
	}

	public function test_render_outputs_nothing_when_pixel_id_empty(): void {
		delete_option( Settings::OPTION_NAME );
		$injector = new Pixel_Injector( new Settings() );
		ob_start();
		$injector->render();
		$this->assertSame( '', ob_get_clean() );
	}

	public function test_render_outputs_snippet_when_pixel_id_set(): void {
		$this->set_pixel_id( 'pxl_test_abc' );
		$injector = new Pixel_Injector( new Settings() );
		ob_start();
		$injector->render();
		$output = ob_get_clean();
		$this->assertStringContainsString( 'oaiq("init", "pxl_test_abc")', $output );
		$this->assertStringContainsString( 'oaiq("measure", "page_view"', $output );
	}

	/**
	 * CRITICAL REGRESSION TEST.
	 *
	 * The OpenAI default snippet fires `registration_completed` on every page
	 * load. That bug is the entire reason this plugin exists. This test
	 * locks in the fix.
	 *
	 * If this test ever starts failing, attribution data for every merchant
	 * using this plugin is silently being corrupted. Do not delete this test.
	 */
	public function test_snippet_does_not_fire_registration_completed_on_page_load(): void {
		$this->set_pixel_id( 'pxl_test_abc' );
		$injector = new Pixel_Injector( new Settings() );
		ob_start();
		$injector->render();
		$output = ob_get_clean();
		$this->assertStringNotContainsString(
			'registration_completed',
			$output,
			'Snippet must NOT fire registration_completed on page load. This is the bug this plugin exists to fix.'
		);
	}

	public function test_render_skips_admin_pages(): void {
		$this->set_pixel_id( 'pxl_test_abc' );
		set_current_screen( 'edit-post' );
		$injector = new Pixel_Injector( new Settings() );
		ob_start();
		$injector->render();
		$this->assertSame( '', ob_get_clean() );
		set_current_screen( 'front' );
	}
}
