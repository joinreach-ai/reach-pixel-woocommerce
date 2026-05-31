<?php
/**
 * Event_Forwarder unit tests (helpers + event_id; full hook behavior tested in E2E).
 *
 * @package PixelForOpenAIAds
 */

declare(strict_types=1);

use PixelForOpenAIAds\Event_Forwarder;

class Test_Event_Forwarder extends WP_UnitTestCase {

	public function test_to_minor_units_basic(): void {
		$this->assertSame( 1999, Event_Forwarder::to_minor_units( 19.99 ) );
		$this->assertSame( 100, Event_Forwarder::to_minor_units( 1.00 ) );
		$this->assertSame( 0, Event_Forwarder::to_minor_units( 0.0 ) );
		$this->assertSame( 99, Event_Forwarder::to_minor_units( 0.99 ) );
	}

	public function test_to_minor_units_rounds_half_up(): void {
		$this->assertSame( 1234, Event_Forwarder::to_minor_units( 12.3449 ) );
		$this->assertSame( 1235, Event_Forwarder::to_minor_units( 12.345 ) );
		$this->assertSame( 1235, Event_Forwarder::to_minor_units( 12.3451 ) );
	}

	public function test_event_id_format(): void {
		$id = Event_Forwarder::event_id( 'order_created' );
		$this->assertMatchesRegularExpression(
			'/^[a-zA-Z0-9]+_order_created_\d+$/',
			$id,
			'event_id must be {host}_{event_name}_{timestamp_ms}'
		);
	}

	public function test_event_id_uniqueness_under_quick_succession(): void {
		// We can't realistically guarantee uniqueness if two events fire in
		// the same millisecond. Acceptable for now — if it becomes a problem,
		// add a per-process counter or a random suffix.
		$ids = array();
		for ( $i = 0; $i < 5; $i++ ) {
			$ids[] = Event_Forwarder::event_id( 'page_view' );
			usleep( 1100 ); // > 1 ms.
		}
		$this->assertCount( 5, array_unique( $ids ) );
	}
}
