<?php
/**
 * Tests: Notification Email Triggers
 *
 * Uses the pre_wp_mail filter to intercept outgoing emails
 * without actually sending them.
 *
 * @package WEM_Event_Manager
 */

class Test_Notifications extends WP_UnitTestCase {

	private array $sent_mail  = array();
	private int   $event_id;

	public function setUp(): void {
		parent::setUp();
		WEM_Activator::activate();

		$this->event_id = $this->factory->post->create( array(
			'post_type'   => 'event',
			'post_status' => 'draft',
			'post_title'  => 'Notification Test Event',
		) );

		// Intercept wp_mail calls.
		add_filter( 'pre_wp_mail', array( $this, 'capture_mail' ), 10, 2 );
	}

	public function tearDown(): void {
		$this->sent_mail = array();
		remove_filter( 'pre_wp_mail', array( $this, 'capture_mail' ) );
		parent::tearDown();
	}

	public function capture_mail( bool $stop, array $atts ): bool {
		$this->sent_mail[] = $atts;
		return true; // Prevents actual delivery.
	}

	public function test_admin_email_sent_on_event_publish(): void {
		$notifications = new WEM_Notifications();
		$post          = get_post( $this->event_id );

		$notifications->on_event_published( 'publish', 'draft', $post );

		$this->assertCount( 1, $this->sent_mail, 'One email should be sent (to admin) on first publish' );
		$this->assertSame( get_option( 'admin_email' ), $this->sent_mail[0]['to'] );
	}

	public function test_attendee_notified_on_event_update(): void {
		global $wpdb;
		$table = $wpdb->prefix . 'wem_rsvp';

		// Pre-insert two RSVPs (one opted out).
		$wpdb->insert( $table, array(
			'event_id'      => $this->event_id,
			'name'          => 'Opted In',
			'email'         => 'in@example.com',
			'status'        => 'confirmed',
			'accepted_tos'  => 1,
			'receive_email' => 1,
			'token'         => wp_generate_password( 40, false ),
		), array( '%d', '%s', '%s', '%s', '%d', '%d', '%s' ) );

		$wpdb->insert( $table, array(
			'event_id'      => $this->event_id,
			'name'          => 'Opted Out',
			'email'         => 'out@example.com',
			'status'        => 'confirmed',
			'accepted_tos'  => 1,
			'receive_email' => 0,
			'token'         => wp_generate_password( 40, false ),
		), array( '%d', '%s', '%s', '%s', '%d', '%d', '%s' ) );

		$notifs = new WEM_Notifications();
		$post   = get_post( $this->event_id );

		// Simulate an update (old_status = 'publish').
		$notifs->on_event_published( 'publish', 'publish', $post );

		$recipients = array_column( $this->sent_mail, 'to' );
		$this->assertContains( get_option( 'admin_email' ), $recipients );
		$this->assertContains( 'in@example.com', $recipients );
		$this->assertNotContains( 'out@example.com', $recipients, 'Opted-out user should not receive email' );
	}

	public function test_rsvp_confirmation_email_to_attendee(): void {
		$token  = wp_generate_password( 40, false );
		$notifs = new WEM_Notifications();

		$notifs->on_rsvp_confirmed( 1, $this->event_id, 'New Attendee', 'attendee@example.com', $token );

		$this->assertCount( 1, $this->sent_mail );
		$this->assertSame( 'attendee@example.com', $this->sent_mail[0]['to'] );
		$this->assertStringContainsString( 'RSVP', $this->sent_mail[0]['subject'] );
	}
}
