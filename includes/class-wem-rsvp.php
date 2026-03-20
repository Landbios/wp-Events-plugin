<?php
/**
 * RSVP system — form rendering, AJAX submission, and DB queries.
 *
 * The wem_rsvp table schema (created in WEM_Activator):
 *   id, event_id, name, email, user_id, status, accepted_tos,
 *   receive_email, token, created_at
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WEM_RSVP {

	public function enqueue_scripts(): void {
		if ( is_singular( 'event' ) ) {
			wp_enqueue_script(
				'wem-public-js',
				WEM_PLUGIN_URL . 'public/js/wem-public.js',
				array( 'jquery' ),
				WEM_VERSION,
				true
			);
			wp_localize_script(
				'wem-public-js',
				'wemData',
				array(
					'ajaxUrl'   => admin_url( 'admin-ajax.php' ),
					'nonce'     => wp_create_nonce( 'wem_rsvp_nonce' ),
					'eventId'   => get_the_ID(),
					'i18n'      => array(
						'sending'   => __( 'Sending…', WEM_TEXT_DOMAIN ),
						'success'   => __( 'Your RSVP was confirmed! Check your inbox.', WEM_TEXT_DOMAIN ),
						'error'     => __( 'Something went wrong. Please try again.', WEM_TEXT_DOMAIN ),
						'full'      => __( 'Sorry, this event is at full capacity.', WEM_TEXT_DOMAIN ),
					),
				)
			);
			wp_enqueue_style(
				'wem-public-css',
				WEM_PLUGIN_URL . 'public/css/wem-public.css',
				array(),
				WEM_VERSION
			);
		}
	}

	/**
	 * Returns the confirmed RSVP count for an event.
	 */
	public static function count_confirmed( int $event_id ): int {
		global $wpdb;
		$table = $wpdb->prefix . 'wem_rsvp';
		return (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$table} WHERE event_id = %d AND status = 'confirmed'",
				$event_id
			)
		);
	}

	/**
	 * Returns all confirmed RSVPs for an event (used by notification system).
	 *
	 * @return array<int, object>
	 */
	public static function get_confirmed( int $event_id ): array {
		global $wpdb;
		$table = $wpdb->prefix . 'wem_rsvp';
		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE event_id = %d AND status = 'confirmed' AND receive_email = 1",
				$event_id
			)
		) ?: array();
	}

	/**
	 * Checks whether an email already has an active RSVP for this event.
	 */
	public static function already_rsvp( int $event_id, string $email ): bool {
		global $wpdb;
		$table = $wpdb->prefix . 'wem_rsvp';
		$count = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$table} WHERE event_id = %d AND email = %s AND status = 'confirmed'",
				$event_id,
				$email
			)
		);
		return $count > 0;
	}

	/**
	 * AJAX handler — processes the RSVP form submission.
	 * Accessible to both logged-in and guest users.
	 */
	public function ajax_submit(): void {
		// Verify nonce.
		$nonce = isset( $_POST['nonce'] ) ? sanitize_key( wp_unslash( $_POST['nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'wem_rsvp_nonce' ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed.', WEM_TEXT_DOMAIN ) ), 403 );
		}

		$event_id = isset( $_POST['event_id'] ) ? absint( $_POST['event_id'] ) : 0;
		$name     = isset( $_POST['name'] )     ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
		$email    = isset( $_POST['email'] )    ? sanitize_email( wp_unslash( $_POST['email'] ) )     : '';
		$tos      = isset( $_POST['tos'] )      && '1' === $_POST['tos'];

		if ( ! $event_id || ! $name || ! is_email( $email ) ) {
			wp_send_json_error( array( 'message' => __( 'Please fill in all required fields.', WEM_TEXT_DOMAIN ) ) );
		}

		if ( ! $tos ) {
			wp_send_json_error( array( 'message' => __( 'You must accept the terms to RSVP.', WEM_TEXT_DOMAIN ) ) );
		}

		$post = get_post( $event_id );
		if ( ! $post || 'event' !== $post->post_type || 'publish' !== $post->post_status ) {
			wp_send_json_error( array( 'message' => __( 'Event not found.', WEM_TEXT_DOMAIN ) ), 404 );
		}

		// Duplicate check.
		if ( self::already_rsvp( $event_id, $email ) ) {
			wp_send_json_error( array( 'message' => __( 'This email is already registered for this event.', WEM_TEXT_DOMAIN ) ) );
		}

		// Capacity check.
		$max = (int) get_post_meta( $event_id, '_wem_max_attendees', true );
		if ( $max > 0 && self::count_confirmed( $event_id ) >= $max ) {
			wp_send_json_error( array( 'code' => 'full', 'message' => __( 'This event is at full capacity.', WEM_TEXT_DOMAIN ) ) );
		}

		$receive_email = isset( $_POST['receive_email'] ) && '1' === $_POST['receive_email'];
		$token         = wp_generate_password( 40, false );
		$user_id       = is_user_logged_in() ? get_current_user_id() : null;

		global $wpdb;
		$table   = $wpdb->prefix . 'wem_rsvp';
		$inserted = $wpdb->insert(
			$table,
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

		if ( ! $inserted ) {
			wp_send_json_error( array( 'message' => __( 'Could not save your RSVP. Please try again.', WEM_TEXT_DOMAIN ) ) );
		}

		$rsvp_id = $wpdb->insert_id;

		// Fire notifications.
		do_action( 'wem_rsvp_confirmed', $rsvp_id, $event_id, $name, $email, $token );

		wp_send_json_success( array( 'message' => __( 'Your RSVP was confirmed! Check your inbox for a confirmation.', WEM_TEXT_DOMAIN ) ) );
	}

	/**
	 * Handles the unsubscribe link. Guests use a token; logged-in users are
	 * validated by user ID.
	 */
	public function handle_unsubscribe(): void {
		if ( ! isset( $_GET['wem_unsub'] ) ) {
			return;
		}

		$token    = sanitize_text_field( wp_unslash( $_GET['wem_unsub'] ) );
		$nonce    = isset( $_GET['_wpnonce'] ) ? sanitize_key( wp_unslash( $_GET['_wpnonce'] ) ) : '';

		if ( ! wp_verify_nonce( $nonce, 'wem_unsubscribe_' . $token ) ) {
			wp_die( esc_html__( 'Invalid or expired unsubscribe link.', WEM_TEXT_DOMAIN ) );
		}

		global $wpdb;
		$table  = $wpdb->prefix . 'wem_rsvp';
		$row    = $wpdb->get_row( $wpdb->prepare( "SELECT id FROM {$table} WHERE token = %s", $token ) );

		if ( ! $row ) {
			wp_die( esc_html__( 'Unsubscribe token not found.', WEM_TEXT_DOMAIN ) );
		}

		$wpdb->update(
			$table,
			array( 'receive_email' => 0 ),
			array( 'id' => $row->id ),
			array( '%d' ),
			array( '%d' )
		);

		wp_safe_redirect( add_query_arg( 'wem_unsub_done', '1', home_url() ) );
		exit;
	}

	public function register( WEM_Loader $loader ): void {
		$loader->add_action( 'wp_enqueue_scripts',       $this, 'enqueue_scripts' );
		$loader->add_action( 'wp_ajax_wem_submit_rsvp',  $this, 'ajax_submit' );
		$loader->add_action( 'wp_ajax_nopriv_wem_submit_rsvp', $this, 'ajax_submit' );
		$loader->add_action( 'init',                     $this, 'handle_unsubscribe' );
	}
}
