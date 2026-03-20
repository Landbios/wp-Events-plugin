<?php
/**
 * Registers the Event custom post type and Event Type taxonomy.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WEM_Post_Types {

	public function register_post_type(): void {
		$labels = array(
			'name'               => _x( 'Events', 'post type general name', WEM_TEXT_DOMAIN ),
			'singular_name'      => _x( 'Event', 'post type singular name', WEM_TEXT_DOMAIN ),
			'add_new'            => __( 'Add New', WEM_TEXT_DOMAIN ),
			'add_new_item'       => __( 'Add New Event', WEM_TEXT_DOMAIN ),
			'edit_item'          => __( 'Edit Event', WEM_TEXT_DOMAIN ),
			'new_item'           => __( 'New Event', WEM_TEXT_DOMAIN ),
			'view_item'          => __( 'View Event', WEM_TEXT_DOMAIN ),
			'search_items'       => __( 'Search Events', WEM_TEXT_DOMAIN ),
			'not_found'          => __( 'No events found.', WEM_TEXT_DOMAIN ),
			'not_found_in_trash' => __( 'No events found in Trash.', WEM_TEXT_DOMAIN ),
			'all_items'          => __( 'All Events', WEM_TEXT_DOMAIN ),
			'menu_name'          => __( 'Events', WEM_TEXT_DOMAIN ),
		);

		register_post_type(
			'event',
			array(
				'labels'             => $labels,
				'public'             => true,
				'hierarchical'       => false,
				'menu_position'      => 5,
				'menu_icon'          => 'dashicons-calendar-alt',
				'supports'           => array( 'title', 'editor', 'thumbnail', 'excerpt', 'author', 'revisions' ),
				'has_archive'        => true,
				'rewrite'            => array( 'slug' => 'events', 'with_front' => false ),
				'show_in_rest'       => true,
				'rest_base'          => 'events',
				'capability_type'    => 'post',
				'map_meta_cap'       => true,
			)
		);
	}

	public function register_taxonomy(): void {
		$labels = array(
			'name'              => _x( 'Event Types', 'taxonomy general name', WEM_TEXT_DOMAIN ),
			'singular_name'     => _x( 'Event Type', 'taxonomy singular name', WEM_TEXT_DOMAIN ),
			'search_items'      => __( 'Search Event Types', WEM_TEXT_DOMAIN ),
			'all_items'         => __( 'All Event Types', WEM_TEXT_DOMAIN ),
			'parent_item'       => __( 'Parent Event Type', WEM_TEXT_DOMAIN ),
			'parent_item_colon' => __( 'Parent Event Type:', WEM_TEXT_DOMAIN ),
			'edit_item'         => __( 'Edit Event Type', WEM_TEXT_DOMAIN ),
			'update_item'       => __( 'Update Event Type', WEM_TEXT_DOMAIN ),
			'add_new_item'      => __( 'Add New Event Type', WEM_TEXT_DOMAIN ),
			'new_item_name'     => __( 'New Event Type Name', WEM_TEXT_DOMAIN ),
			'menu_name'         => __( 'Event Types', WEM_TEXT_DOMAIN ),
		);

		register_taxonomy(
			'event_type',
			'event',
			array(
				'labels'            => $labels,
				'hierarchical'      => true,
				'public'            => true,
				'show_in_rest'      => true,
				'rest_base'         => 'event-types',
				'rewrite'           => array( 'slug' => 'event-type' ),
				'show_admin_column' => true,
			)
		);
	}

	public function register( WEM_Loader $loader ): void {
		$loader->add_action( 'init', $this, 'register_post_type' );
		$loader->add_action( 'init', $this, 'register_taxonomy' );
	}
}
