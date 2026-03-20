<?php
/**
 * Tests: RSVP Logic
 *
 * @package WEM_Event_Manager
 */

class Test_RSVP extends WP_UnitTestCase {

	private int $event_id;

	public function setUp(): void {
		parent::setUp();

		// Create the wem_rsvp table for each test run.
		WEM_Activator::activate();

		$this->event_id = $this->factory->post->create( array(
			'post_type'   => 'event',
			'post_status' => 'publish',
		) );
	}

	private function insert_rsvp( string $email = 'user@test.com', string $status = 'confirmed' ): void {
		global $wpdb;
		$wpdb->insert(
			$wpdb->prefix . 'wem_rsvp',
			array(
				'event_id'      => $this->event_id,
				'name'          => 'Test User',
				'email'         => $email,
				'status'        => $status,
				'accepted_tos'  => 1,
				'receive_email' => 1,
				'token'         => wp_generate_password( 40, false ),
			),
			array( '%d', '%s', '%s', '%s', '%d', '%d', '%s' )
		);
	}

	public function test_count_confirmed_returns_zero_initially(): void {
		$this->assertSame( 0, WEM_RSVP::count_confirmed( $this->event_id ) );
	}

	public function test_count_confirmed_increments_on_insert(): void {
		$this->insert_rsvp( 'a@test.com' );
		$this->insert_rsvp( 'b@test.com' );
		$this->assertSame( 2, WEM_RSVP::count_confirmed( $this->event_id ) );
	}

	public function test_already_rsvp_returns_false_for_unknown_email(): void {
		$this->assertFalse( WEM_RSVP::already_rsvp( $this->event_id, 'nope@test.com' ) );
	}

	public function test_already_rsvp_returns_true_for_existing_email(): void {
		$this->insert_rsvp( 'exists@test.com' );
		$this->assertTrue( WEM_RSVP::already_rsvp( $this->event_id, 'exists@test.com' ) );
	}

	public function test_get_confirmed_excludes_cancelled(): void {
		$this->insert_rsvp( 'active@test.com',    'confirmed' );
		$this->insert_rsvp( 'cancelled@test.com', 'cancelled' );

		$rows = WEM_RSVP::get_confirmed( $this->event_id );
		$this->assertCount( 1, $rows );
		$this->assertSame( 'active@test.com', $rows[0]->email );
	}

	public function test_ajax_rejected_with_bad_nonce(): void {
		$_POST = array(
			'nonce'    => 'wrong_nonce',
			'event_id' => $this->event_id,
			'name'     => 'Test',
			'email'    => 'test@x.com',
			'tos'      => '1',
		);

		try {
			( new WEM_RSVP() )->ajax_submit();
			// Should not reach here — wp_send_json_error() calls wp_die().
			$this->fail( 'Expected wp_die() was not called.' );
		} catch ( WPDieException $e ) {
			// Expected.
			$this->assertTrue( true );
		}
	}

	public function test_max_attendees_is_enforced(): void {
		update_post_meta( $this->event_id, '_wem_max_attendees', 1 );
		$this->insert_rsvp( 'first@test.com' );

		// Second RSVP should be blocked by capacity.
		$_POST = array(
			'nonce'    => wp_create_nonce( 'wem_rsvp_nonce' ),
			'event_id' => $this->event_id,
			'name'     => 'Second Person',
			'email'    => 'second@test.com',
			'tos'      => '1',
		);

		$response = null;
		add_filter( 'wp_send_json_error', function ( $data ) use ( &$response ) {
			$response = $data;
		} );

		try {
			( new WEM_RSVP() )->ajax_submit();
		} catch ( WPDieException $e ) {
			// Catch wp_die from send_json.
		}

		$count = WEM_RSVP::count_confirmed( $this->event_id );
		$this->assertSame( 1, $count, 'Count should stay at 1 when event is full' );
	}
}
