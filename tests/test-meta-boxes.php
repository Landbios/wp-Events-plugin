<?php
/**
 * Tests: Meta Box Save Logic
 *
 * Verifies nonce validation and field sanitization.
 *
 * @package WEM_Event_Manager
 */

class Test_Meta_Boxes extends WP_UnitTestCase {

	private int $post_id;
	private WEM_Meta_Boxes $meta_boxes;

	public function setUp(): void {
		parent::setUp();
		$this->post_id    = $this->factory->post->create( array( 'post_type' => 'event' ) );
		$this->meta_boxes = new WEM_Meta_Boxes();
	}

	public function test_save_rejected_without_nonce(): void {
		$_POST = array(); // No nonce set.
		$this->meta_boxes->save_meta( $this->post_id );

		$value = get_post_meta( $this->post_id, '_wem_event_date', true );
		$this->assertEmpty( $value, 'Meta should not be saved without a valid nonce' );
	}

	public function test_save_rejected_with_invalid_nonce(): void {
		$_POST = array(
			'wem_meta_nonce'  => 'bad_nonce',
			'wem_event_date'  => '2025-10-01T10:00',
		);

		$this->meta_boxes->save_meta( $this->post_id );
		$value = get_post_meta( $this->post_id, '_wem_event_date', true );
		$this->assertEmpty( $value );
	}

	public function test_event_date_is_saved_and_sanitized(): void {
		wp_set_current_user( $this->factory->user->create( array( 'role' => 'administrator' ) ) );

		$_POST = array(
			'wem_meta_nonce'     => wp_create_nonce( 'wem_save_event_meta' ),
			'wem_event_date'     => '2025-12-25T09:30',
			'wem_event_end_date' => '2025-12-25T18:00',
			'wem_location'       => 'Test Venue <script>bad</script>',
			'wem_max_attendees'  => '-5',
			'wem_organizer'      => 'Organizer Name',
			'wem_website'        => 'https://example.com',
		);

		$this->meta_boxes->save_meta( $this->post_id );

		$this->assertSame( '2025-12-25 09:30:00', get_post_meta( $this->post_id, '_wem_event_date', true ) );
		$this->assertSame( '2025-12-25 18:00:00', get_post_meta( $this->post_id, '_wem_event_end_date', true ) );
		// sanitize_text_field strips tags.
		$this->assertSame( 'Test Venue bad', get_post_meta( $this->post_id, '_wem_location', true ) );
		// absint converts -5 to 5.
		$this->assertSame( 5, (int) get_post_meta( $this->post_id, '_wem_max_attendees', true ) );
		$this->assertSame( 'Organizer Name', get_post_meta( $this->post_id, '_wem_organizer', true ) );
		$this->assertSame( 'https://example.com', get_post_meta( $this->post_id, '_wem_website', true ) );
	}
}
