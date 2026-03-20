<?php
/**
 * Tests: Post Type & Taxonomy Registration
 *
 * @package WEM_Event_Manager
 */

class Test_Post_Types extends WP_UnitTestCase {

	public function test_event_post_type_is_registered(): void {
		$this->assertTrue( post_type_exists( 'event' ), 'Event CPT should be registered' );
	}

	public function test_event_post_type_is_public(): void {
		$obj = get_post_type_object( 'event' );
		$this->assertTrue( $obj->public );
	}

	public function test_event_post_type_supports_rest(): void {
		$obj = get_post_type_object( 'event' );
		$this->assertTrue( $obj->show_in_rest );
	}

	public function test_event_type_taxonomy_is_registered(): void {
		$this->assertTrue( taxonomy_exists( 'event_type' ), 'Event Type taxonomy should be registered' );
	}

	public function test_event_type_is_linked_to_event_cpt(): void {
		$obj = get_taxonomy( 'event_type' );
		$this->assertContains( 'event', $obj->object_type );
	}

	public function test_event_type_is_hierarchical(): void {
		$obj = get_taxonomy( 'event_type' );
		$this->assertTrue( $obj->hierarchical );
	}

	public function test_event_archive_is_enabled(): void {
		$obj = get_post_type_object( 'event' );
		$this->assertTrue( (bool) $obj->has_archive );
	}
}
