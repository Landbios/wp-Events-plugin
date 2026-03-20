<?php
/**
 * Registers the [event_list] shortcode.
 *
 * Attributes:
 *   limit     – number of events to show (default: 10)
 *   type      – event_type taxonomy slug to filter by
 *   orderby   – WP_Query orderby param (default: meta_value for _wem_event_date)
 *   order     – ASC / DESC (default: ASC)
 *   date_from – only show events on/after this date (Y-m-d)
 *   date_to   – only show events on/before this date (Y-m-d)
 *   layout    – 'list' (default) or 'grid'
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WEM_Shortcodes {

	public function register_shortcodes(): void {
		add_shortcode( 'event_list', array( $this, 'render_event_list' ) );
	}

	public function render_event_list( array|string $atts ): string {
		$atts = shortcode_atts(
			array(
				'limit'     => 10,
				'type'      => '',
				'orderby'   => 'meta_value',
				'order'     => 'ASC',
				'date_from' => '',
				'date_to'   => '',
				'layout'    => 'list',
			),
			$atts,
			'event_list'
		);

		$cache_key = 'shortcode_' . serialize( $atts );
		$cached    = WEM_Cache::get( $cache_key );
		if ( false !== $cached ) {
			return $cached;
		}

		$args = array(
			'post_type'      => 'event',
			'post_status'    => 'publish',
			'posts_per_page' => absint( $atts['limit'] ),
			'orderby'        => sanitize_text_field( $atts['orderby'] ),
			'order'          => in_array( strtoupper( $atts['order'] ), array( 'ASC', 'DESC' ), true ) ? strtoupper( $atts['order'] ) : 'ASC',
			'meta_key'       => '_wem_event_date',
		);

		if ( ! empty( $atts['type'] ) ) {
			$args['tax_query'] = array(
				array(
					'taxonomy' => 'event_type',
					'field'    => 'slug',
					'terms'    => sanitize_text_field( $atts['type'] ),
				),
			);
		}

		$meta_query = array();

		if ( ! empty( $atts['date_from'] ) ) {
			$meta_query[] = array(
				'key'     => '_wem_event_date',
				'value'   => sanitize_text_field( $atts['date_from'] ),
				'compare' => '>=',
				'type'    => 'DATETIME',
			);
		}

		if ( ! empty( $atts['date_to'] ) ) {
			$meta_query[] = array(
				'key'     => '_wem_event_date',
				'value'   => sanitize_text_field( $atts['date_to'] ) . ' 23:59:59',
				'compare' => '<=',
				'type'    => 'DATETIME',
			);
		}

		if ( ! empty( $meta_query ) ) {
			$meta_query['relation'] = 'AND';
			$args['meta_query']     = $meta_query;
		}

		$events = new WP_Query( $args );

		ob_start();
		$layout = in_array( $atts['layout'], array( 'list', 'grid' ), true ) ? $atts['layout'] : 'list';

		if ( $events->have_posts() ) {
			include WEM_PLUGIN_DIR . 'templates/shortcode-event-list.php';
		} else {
			echo '<p class="wem-no-events">' . esc_html__( 'No events found.', WEM_TEXT_DOMAIN ) . '</p>';
		}

		wp_reset_postdata();

		$html = ob_get_clean();
		WEM_Cache::set( $cache_key, $html );

		return $html;
	}

	public function register( WEM_Loader $loader ): void {
		$loader->add_action( 'init', $this, 'register_shortcodes' );
	}
}
