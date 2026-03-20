<?php
/**
 * Tests: REST API Endpoints
 *
 * @package WEM_Event_Manager
 */

class Test_REST_API extends WP_UnitTestCase {

	private WP_REST_Server $server;
	private int $event_id;

	public function setUp(): void {
		parent::setUp();
		global $wp_rest_server;
		$this->server = $wp_rest_server = new WP_REST_Server();
		do_action( 'rest_api_init' );

		WEM_Activator::activate();

		$this->event_id = $this->factory->post->create( array(
			'post_type'   => 'event',
			'post_status' => 'publish',
			'post_title'  => 'REST Test Event',
		) );
		update_post_meta( $this->event_id, '_wem_event_date', '2025-12-01 09:00:00' );
		update_post_meta( $this->event_id, '_wem_location',   'REST Venue' );
	}

	public function tearDown(): void {
		global $wp_rest_server;
		$wp_rest_server = null;
		parent::tearDown();
	}

	public function test_events_list_endpoint_exists(): void {
		$request  = new WP_REST_Request( 'GET', '/wem/v1/events' );
		$response = $this->server->dispatch( $request );
		$this->assertSame( 200, $response->get_status() );
	}

	public function test_events_list_returns_expected_shape(): void {
		$request  = new WP_REST_Request( 'GET', '/wem/v1/events' );
		$response = $this->server->dispatch( $request );
		$data     = $response->get_data();

		$this->assertArrayHasKey( 'total',  $data );
		$this->assertArrayHasKey( 'events', $data );
		$this->assertGreaterThanOrEqual( 1, $data['total'] );
	}

	public function test_single_event_endpoint_returns_event(): void {
		$request  = new WP_REST_Request( 'GET', '/wem/v1/events/' . $this->event_id );
		$response = $this->server->dispatch( $request );
		$data     = $response->get_data();

		$this->assertSame( 200, $response->get_status() );
		$this->assertSame( 'REST Test Event', $data['title'] );
		$this->assertSame( 'REST Venue', $data['location'] );
	}

	public function test_single_event_404_for_nonexistent(): void {
		$request  = new WP_REST_Request( 'GET', '/wem/v1/events/99999999' );
		$response = $this->server->dispatch( $request );
		$this->assertSame( 404, $response->get_status() );
	}

	public function test_rsvp_endpoint_rejected_without_tos(): void {
		$request = new WP_REST_Request( 'POST', '/wem/v1/events/' . $this->event_id . '/rsvp' );
		$request->set_body_params( array(
			'name'  => 'Test User',
			'email' => 'test@example.com',
			'tos'   => false,
		) );

		$response = $this->server->dispatch( $request );
		$this->assertSame( 422, $response->get_status() );
	}

	public function test_rsvp_endpoint_creates_rsvp(): void {
		$request = new WP_REST_Request( 'POST', '/wem/v1/events/' . $this->event_id . '/rsvp' );
		$request->set_body_params( array(
			'name'          => 'REST Attendee',
			'email'         => 'rest@example.com',
			'tos'           => true,
			'receive_email' => true,
		) );

		$response = $this->server->dispatch( $request );
		$this->assertSame( 200, $response->get_status() );

		$data = $response->get_data();
		$this->assertArrayHasKey( 'rsvp_id', $data );
		$this->assertSame( 1, WEM_RSVP::count_confirmed( $this->event_id ) );
	}

	public function test_rsvp_endpoint_rejects_duplicate(): void {
		// First RSVP.
		$request = new WP_REST_Request( 'POST', '/wem/v1/events/' . $this->event_id . '/rsvp' );
		$request->set_body_params( array(
			'name'  => 'User A',
			'email' => 'dup@example.com',
			'tos'   => true,
		) );
		$this->server->dispatch( $request );

		// Duplicate.
		$request2 = new WP_REST_Request( 'POST', '/wem/v1/events/' . $this->event_id . '/rsvp' );
		$request2->set_body_params( array(
			'name'  => 'User A Again',
			'email' => 'dup@example.com',
			'tos'   => true,
		) );
		$response2 = $this->server->dispatch( $request2 );
		$this->assertSame( 409, $response2->get_status() );
	}
}
