<?php
/**
 * Adds custom columns to the Event admin list table.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WEM_Admin_Columns {

	public function set_columns( array $columns ): array {
		$new = array();
		foreach ( $columns as $key => $label ) {
			$new[ $key ] = $label;
			if ( 'title' === $key ) {
				$new['event_date']  = __( 'Date', WEM_TEXT_DOMAIN );
				$new['location']    = __( 'Location', WEM_TEXT_DOMAIN );
				$new['attendees']   = __( 'RSVPs', WEM_TEXT_DOMAIN );
			}
		}
		return $new;
	}

	public function render_column( string $column, int $post_id ): void {
		switch ( $column ) {
			case 'event_date':
				$date = get_post_meta( $post_id, '_wem_event_date', true );
				echo $date ? esc_html( date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( $date ) ) ) : '—';
				break;

			case 'location':
				$loc = get_post_meta( $post_id, '_wem_location', true );
				echo $loc ? esc_html( $loc ) : '—';
				break;

			case 'attendees':
				echo esc_html( WEM_RSVP::count_confirmed( $post_id ) );
				break;
		}
	}

	public function sortable_columns( array $columns ): array {
		$columns['event_date'] = 'event_date';
		return $columns;
	}

	public function sort_by_event_date( WP_Query $query ): void {
		if ( ! is_admin() || ! $query->is_main_query() ) {
			return;
		}
		if ( 'event_date' === $query->get( 'orderby' ) ) {
			$query->set( 'meta_key', '_wem_event_date' );
			$query->set( 'orderby', 'meta_value' );
		}
	}

	public function register( WEM_Loader $loader ): void {
		$loader->add_filter( 'manage_event_posts_columns',        $this, 'set_columns' );
		$loader->add_action( 'manage_event_posts_custom_column',  $this, 'render_column', 10, 2 );
		$loader->add_filter( 'manage_edit-event_sortable_columns',$this, 'sortable_columns' );
		$loader->add_action( 'pre_get_posts',                     $this, 'sort_by_event_date' );
	}
}
