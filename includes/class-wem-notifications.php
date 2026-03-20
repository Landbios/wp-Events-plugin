<?php
/**
 * Email notifications for event publish/update and RSVP confirmation.
 *
 * Notification cases:
 *   1. Event published / updated  → admin + all confirmed attendees who opted in.
 *   2. RSVP confirmed             → confirmation email to the attendee.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WEM_Notifications {

	private function html_headers(): array {
		return array(
			'Content-Type: text/html; charset=UTF-8',
			'From: ' . get_bloginfo( 'name' ) . ' <' . get_option( 'admin_email' ) . '>',
		);
	}

	private function unsubscribe_url( string $token ): string {
		return add_query_arg(
			array(
				'wem_unsub' => $token,
				'_wpnonce'  => wp_create_nonce( 'wem_unsubscribe_' . $token ),
			),
			home_url()
		);
	}

	/**
	 * Fired when a post transitions to 'publish' for the first time.
	 */
	public function on_event_published( string $new_status, string $old_status, WP_Post $post ): void {
		if ( 'event' !== $post->post_type || 'publish' !== $new_status ) {
			return;
		}

		$is_first_publish = 'publish' !== $old_status;
		$subject = $is_first_publish
			? sprintf( __( 'New Event Published: %s', WEM_TEXT_DOMAIN ), $post->post_title )
			: sprintf( __( 'Event Updated: %s', WEM_TEXT_DOMAIN ), $post->post_title );

		$event_url = get_permalink( $post->ID );
		$date      = get_post_meta( $post->ID, '_wem_event_date', true );
		$location  = get_post_meta( $post->ID, '_wem_location', true );

		// Notify admin.
		$admin_body = $this->build_event_email( $post->post_title, $event_url, $date, $location, null );
		wp_mail( get_option( 'admin_email' ), $subject, $admin_body, $this->html_headers() );

		// Notify confirmed attendees (only on updates; skip first publish since there are no attendees yet).
		if ( ! $is_first_publish ) {
			$attendees = WEM_RSVP::get_confirmed( $post->ID );
			foreach ( $attendees as $attendee ) {
				$unsub_url   = $this->unsubscribe_url( $attendee->token );
				$body        = $this->build_event_email( $post->post_title, $event_url, $date, $location, $unsub_url, $attendee->name );
				wp_mail( $attendee->email, $subject, $body, $this->html_headers() );
			}
		}
	}

	/**
	 * Fired by WEM_RSVP via the wem_rsvp_confirmed action hook.
	 */
	public function on_rsvp_confirmed( int $rsvp_id, int $event_id, string $name, string $email, string $token ): void {
		$event     = get_post( $event_id );
		if ( ! $event ) {
			return;
		}

		$event_url   = get_permalink( $event_id );
		$date        = get_post_meta( $event_id, '_wem_event_date', true );
		$location    = get_post_meta( $event_id, '_wem_location', true );
		$unsub_url   = $this->unsubscribe_url( $token );

		$subject = sprintf( __( 'RSVP Confirmed: %s', WEM_TEXT_DOMAIN ), $event->post_title );
		$body    = $this->build_rsvp_email( $name, $event->post_title, $event_url, $date, $location, $unsub_url );

		wp_mail( $email, $subject, $body, $this->html_headers() );
	}

	private function build_event_email(
		string  $title,
		string  $event_url,
		string  $date,
		string  $location,
		?string $unsub_url,
		string  $name = ''
	): string {
		$greeting = $name ? sprintf( __( 'Hi %s,', WEM_TEXT_DOMAIN ), esc_html( $name ) ) : __( 'Hi there,', WEM_TEXT_DOMAIN );
		$formatted_date = $date ? date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( $date ) ) : '';

		$unsub_section = '';
		if ( $unsub_url ) {
			$unsub_section = '<p style="font-size:12px;color:#888;margin-top:24px;">'
				. '<a href="' . esc_url( $unsub_url ) . '">'
				. esc_html__( 'Unsubscribe from event updates', WEM_TEXT_DOMAIN )
				. '</a></p>';
		}

		return $this->wrap_email( "
			<p>{$greeting}</p>
			<p>" . __( 'An event you are attending has been updated.', WEM_TEXT_DOMAIN ) . "</p>
			<h2 style='margin:0 0 8px;'>" . esc_html( $title ) . "</h2>
			" . ( $formatted_date ? "<p><strong>" . esc_html__( 'Date:', WEM_TEXT_DOMAIN ) . "</strong> " . esc_html( $formatted_date ) . "</p>" : '' ) . "
			" . ( $location ? "<p><strong>" . esc_html__( 'Location:', WEM_TEXT_DOMAIN ) . "</strong> " . esc_html( $location ) . "</p>" : '' ) . "
			<p><a href='" . esc_url( $event_url ) . "' style='display:inline-block;padding:10px 20px;background:#0073aa;color:#fff;border-radius:4px;text-decoration:none;'>"
			. esc_html__( 'View Event', WEM_TEXT_DOMAIN ) . "</a></p>
			{$unsub_section}
		" );
	}

	private function build_rsvp_email(
		string $name,
		string $title,
		string $event_url,
		string $date,
		string $location,
		string $unsub_url
	): string {
		$formatted_date = $date ? date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( $date ) ) : '';

		return $this->wrap_email( "
			<p>" . sprintf( esc_html__( 'Hi %s,', WEM_TEXT_DOMAIN ), esc_html( $name ) ) . "</p>
			<p>" . esc_html__( 'Your RSVP has been confirmed for the following event:', WEM_TEXT_DOMAIN ) . "</p>
			<h2 style='margin:0 0 8px;'>" . esc_html( $title ) . "</h2>
			" . ( $formatted_date ? "<p><strong>" . esc_html__( 'Date:', WEM_TEXT_DOMAIN ) . "</strong> " . esc_html( $formatted_date ) . "</p>" : '' ) . "
			" . ( $location ? "<p><strong>" . esc_html__( 'Location:', WEM_TEXT_DOMAIN ) . "</strong> " . esc_html( $location ) . "</p>" : '' ) . "
			<p><a href='" . esc_url( $event_url ) . "' style='display:inline-block;padding:10px 20px;background:#0073aa;color:#fff;border-radius:4px;text-decoration:none;'>"
			. esc_html__( 'View Event', WEM_TEXT_DOMAIN ) . "</a></p>
			<p style='font-size:12px;color:#888;margin-top:24px;'>
				<a href='" . esc_url( $unsub_url ) . "'>" . esc_html__( 'Unsubscribe from event emails', WEM_TEXT_DOMAIN ) . "</a>
			</p>
		" );
	}

	private function wrap_email( string $content ): string {
		$site_name = esc_html( get_bloginfo( 'name' ) );
		$site_url  = esc_url( home_url() );
		return "<!DOCTYPE html>
		<html>
		<body style='font-family:Arial,sans-serif;max-width:600px;margin:0 auto;color:#333;'>
			<div style='background:#0073aa;padding:16px 24px;'>
				<a href='{$site_url}' style='color:#fff;font-size:20px;font-weight:bold;text-decoration:none;'>{$site_name}</a>
			</div>
			<div style='padding:24px;border:1px solid #ddd;border-top:none;'>
				{$content}
			</div>
		</body>
		</html>";
	}

	public function register( WEM_Loader $loader ): void {
		$loader->add_action( 'transition_post_status', $this, 'on_event_published', 10, 3 );
		$loader->add_action( 'wem_rsvp_confirmed',    $this, 'on_rsvp_confirmed', 10, 5 );
	}
}
