<?php
/**
 * REST API extensions for the Event CPT.
 *
 * Routes:
 *   GET  /wp-json/wem/v1/events                 – filtered event list
 *   GET  /wp-json/wem/v1/events/{id}             – single event + RSVP count
 *   POST /wp-json/wem/v1/events/{id}/rsvp        – submit RSVP (open to all)
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WEM_REST_API {

	private const NAMESPACE = 'wem/v1';

	public function register_routes(): void {
		register_rest_route(
			self::NAMESPACE,
			'/events',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_events' ),
				'permission_callback' => '__return_true',
				'args'                => $this->collection_args(),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/events/(?P<id>[\d]+)',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_single_event' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'id' => array(
						'validate_callback' => fn( $v ) => is_numeric( $v ),
						'sanitize_callback' => 'absint',
					),
				),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/events/(?P<id>[\d]+)/rsvp',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'submit_rsvp' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'id' => array(
						'validate_callback' => fn( $v ) => is_numeric( $v ),
						'sanitize_callback' => 'absint',
					),
					'name'  => array( 'required' => true, 'sanitize_callback' => 'sanitize_text_field' ),
					'email' => array( 'required' => true, 'sanitize_callback' => 'sanitize_email' ),
					'tos'   => array( 'required' => true ),
				),
			)
		);
	}

	public function get_events( WP_REST_Request $request ): WP_REST_Response {
		$args = array(
			'post_type'      => 'event',
			'post_status'    => 'publish',
			'posts_per_page' => min( absint( $request->get_param( 'per_page' ) ?: 10 ), 100 ),
			'paged'          => max( 1, absint( $request->get_param( 'page' ) ?: 1 ) ),
			'meta_key'       => '_wem_event_date',
			'orderby'        => 'meta_value',
			'order'          => 'ASC',
		);

		if ( $request->get_param( 'event_type' ) ) {
			$args['tax_query'] = array(
				array(
					'taxonomy' => 'event_type',
					'field'    => 'slug',
					'terms'    => sanitize_text_field( $request->get_param( 'event_type' ) ),
				),
			);
		}

		$meta_query = array();

		if ( $request->get_param( 'date_from' ) ) {
			$meta_query[] = array(
				'key'     => '_wem_event_date',
				'value'   => sanitize_text_field( $request->get_param( 'date_from' ) ),
				'compare' => '>=',
				'type'    => 'DATETIME',
			);
		}

		if ( $request->get_param( 'date_to' ) ) {
			$meta_query[] = array(
				'key'     => '_wem_event_date',
				'value'   => sanitize_text_field( $request->get_param( 'date_to' ) ) . ' 23:59:59',
				'compare' => '<=',
				'type'    => 'DATETIME',
			);
		}

		if ( $request->get_param( 'search' ) ) {
			$args['s'] = sanitize_text_field( $request->get_param( 'search' ) );
		}

		if ( ! empty( $meta_query ) ) {
			$meta_query['relation'] = 'AND';
			$args['meta_query']     = $meta_query;
		}

		$cache_key = 'rest_' . serialize( $args );
		$cached    = WEM_Cache::get( $cache_key );

		if ( false !== $cached ) {
			return rest_ensure_response( $cached );
		}

		$query  = new WP_Query( $args );
		$events = array();

		foreach ( $query->posts as $post ) {
			$events[] = $this->format_event( $post );
		}

		$response_data = array(
			'total'      => $query->found_posts,
			'totalPages' => $query->max_num_pages,
			'events'     => $events,
		);

		WEM_Cache::set( $cache_key, $response_data );

		return rest_ensure_response( $response_data );
	}

	public function get_single_event( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$post = get_post( $request->get_param( 'id' ) );

		if ( ! $post || 'event' !== $post->post_type || 'publish' !== $post->post_status ) {
			return new WP_Error( 'not_found', __( 'Event not found.', WEM_TEXT_DOMAIN ), array( 'status' => 404 ) );
		}

		return rest_ensure_response( $this->format_event( $post, true ) );
	}

	public function submit_rsvp( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$event_id = $request->get_param( 'id' );
		$name     = $request->get_param( 'name' );
		$email    = $request->get_param( 'email' );
		$tos      = (bool) $request->get_param( 'tos' );

		if ( ! $tos ) {
			return new WP_Error( 'tos_required', __( 'You must accept the terms to RSVP.', WEM_TEXT_DOMAIN ), array( 'status' => 422 ) );
		}

		if ( ! is_email( $email ) ) {
			return new WP_Error( 'invalid_email', __( 'Invalid email address.', WEM_TEXT_DOMAIN ), array( 'status' => 422 ) );
		}

		$post = get_post( $event_id );
		if ( ! $post || 'event' !== $post->post_type || 'publish' !== $post->post_status ) {
			return new WP_Error( 'not_found', __( 'Event not found.', WEM_TEXT_DOMAIN ), array( 'status' => 404 ) );
		}

		if ( WEM_RSVP::already_rsvp( $event_id, $email ) ) {
			return new WP_Error( 'already_rsvpd', __( 'This email is already registered.', WEM_TEXT_DOMAIN ), array( 'status' => 409 ) );
		}

		$max = (int) get_post_meta( $event_id, '_wem_max_attendees', true );
		if ( $max > 0 && WEM_RSVP::count_confirmed( $event_id ) >= $max ) {
			return new WP_Error( 'at_capacity', __( 'This event is at full capacity.', WEM_TEXT_DOMAIN ), array( 'status' => 409 ) );
		}

		$receive_email = (bool) $request->get_param( 'receive_email' );
		$token         = wp_generate_password( 40, false );
		$user_id       = is_user_logged_in() ? get_current_user_id() : null;

		global $wpdb;
		$wpdb->insert(
			$wpdb->prefix . 'wem_rsvp',
			array(
				'event_id'      => $event_id,
				'name'          => $name,
				'email'         => $email,
				'user_id'       => $user_id,
				'status'        => 'confirmed',
				'accepted_tos'  => 1,
				'receive_email' => $receive_email ? 1 : 0,
				'token'         => $token,
			),
			array( '%d', '%s', '%s', '%d', '%s', '%d', '%d', '%s' )
		);

		$rsvp_id = $wpdb->insert_id;
		do_action( 'wem_rsvp_confirmed', $rsvp_id, $event_id, $name, $email, $token );

		return rest_ensure_response(
			array(
				'message'  => __( 'RSVP confirmed.', WEM_TEXT_DOMAIN ),
				'rsvp_id'  => $rsvp_id,
				'attendees'=> WEM_RSVP::count_confirmed( $event_id ),
			)
		);
	}

	private function format_event( WP_Post $post, bool $full = false ): array {
		$date      = get_post_meta( $post->ID, '_wem_event_date',     true );
		$end_date  = get_post_meta( $post->ID, '_wem_event_end_date', true );
		$location  = get_post_meta( $post->ID, '_wem_location',       true );
		$max       = (int) get_post_meta( $post->ID, '_wem_max_attendees', true );
		$organizer = get_post_meta( $post->ID, '_wem_organizer',       true );
		$website   = get_post_meta( $post->ID, '_wem_website',         true );
		$confirmed = WEM_RSVP::count_confirmed( $post->ID );

		$types = get_the_terms( $post->ID, 'event_type' );

		$data = array(
			'id'         => $post->ID,
			'title'      => $post->post_title,
			'url'        => get_permalink( $post->ID ),
			'excerpt'    => get_the_excerpt( $post ),
			'thumbnail'  => get_the_post_thumbnail_url( $post->ID, 'medium' ) ?: null,
			'date'       => $date     ?: null,
			'end_date'   => $end_date ?: null,
			'location'   => $location ?: null,
			'organizer'  => $organizer ?: null,
			'website'    => $website  ?: null,
			'max_attendees' => $max,
			'attendees'  => $confirmed,
			'event_types'=> $types ? array_map( fn( $t ) => array( 'id' => $t->term_id, 'name' => $t->name, 'slug' => $t->slug ), $types ) : array(),
		);

		if ( $full ) {
			$data['content'] = apply_filters( 'the_content', $post->post_content );
		}

		return $data;
	}

	private function collection_args(): array {
		return array(
			'page'       => array( 'default' => 1,  'sanitize_callback' => 'absint' ),
			'per_page'   => array( 'default' => 10, 'sanitize_callback' => 'absint' ),
			'event_type' => array( 'default' => '', 'sanitize_callback' => 'sanitize_text_field' ),
			'date_from'  => array( 'default' => '', 'sanitize_callback' => 'sanitize_text_field' ),
			'date_to'    => array( 'default' => '', 'sanitize_callback' => 'sanitize_text_field' ),
			'search'     => array( 'default' => '', 'sanitize_callback' => 'sanitize_text_field' ),
		);
	}

	public function register( WEM_Loader $loader ): void {
		$loader->add_action( 'rest_api_init', $this, 'register_routes' );
	}
}
