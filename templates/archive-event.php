<?php
/**
 * Template: Event Archive
 *
 * @package WEM_Event_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

wp_enqueue_style( 'wem-public-css', WEM_PLUGIN_URL . 'public/css/wem-public.css', array(), WEM_VERSION );

$event_types    = get_terms( array( 'taxonomy' => 'event_type', 'hide_empty' => true ) );
$selected_type  = isset( $_GET['event_type'] )  ? sanitize_text_field( wp_unslash( $_GET['event_type'] ) )  : '';
$selected_from  = isset( $_GET['date_from'] )   ? sanitize_text_field( wp_unslash( $_GET['date_from'] ) )   : '';
$selected_to    = isset( $_GET['date_to'] )     ? sanitize_text_field( wp_unslash( $_GET['date_to'] ) )     : '';
$archive_url    = get_post_type_archive_link( 'event' );
?>

<!-- Hero banner -->
<div class="wem-archive-hero">
	<div class="wem-archive-hero-content">
		<h1><?php post_type_archive_title(); ?></h1>
		<p class="breadcrumb">
			<a href="<?php echo esc_url( home_url() ); ?>"><?php esc_html_e( 'Home', WEM_TEXT_DOMAIN ); ?></a>
			&rsaquo; <?php post_type_archive_title(); ?>
		</p>
	</div>
</div>

<div class="wem-archive-wrap">

	<!-- Type tab filter -->
	<form method="GET" action="<?php echo esc_url( $archive_url ); ?>">
		<?php if ( ! empty( $event_types ) && ! is_wp_error( $event_types ) ) : ?>
		<nav class="wem-filter-tabs" aria-label="<?php esc_attr_e( 'Filter by type', WEM_TEXT_DOMAIN ); ?>">
			<a href="<?php echo esc_url( $archive_url ); ?>"
			   class="wem-filter-tab <?php echo ! $selected_type ? 'is-active' : ''; ?>">
				<?php esc_html_e( 'All Events', WEM_TEXT_DOMAIN ); ?>
			</a>
			<?php foreach ( $event_types as $type ) : ?>
			<a href="<?php echo esc_url( add_query_arg( 'event_type', $type->slug, $archive_url ) ); ?>"
			   class="wem-filter-tab <?php echo $selected_type === $type->slug ? 'is-active' : ''; ?>">
				<?php echo esc_html( $type->name ); ?>
			</a>
			<?php endforeach; ?>
		</nav>
		<?php endif; ?>

		<!-- Secondary: date range + keyword -->
		<div class="wem-filter-secondary">
			<label>
				<input type="date" name="date_from" value="<?php echo esc_attr( $selected_from ); ?>"
					placeholder="<?php esc_attr_e( 'From', WEM_TEXT_DOMAIN ); ?>" />
			</label>
			<label>
				<input type="date" name="date_to" value="<?php echo esc_attr( $selected_to ); ?>"
					placeholder="<?php esc_attr_e( 'To', WEM_TEXT_DOMAIN ); ?>" />
			</label>
			<label>
				<input type="text" name="s" value="<?php echo esc_attr( get_search_query() ); ?>"
					placeholder="<?php esc_attr_e( 'Search events…', WEM_TEXT_DOMAIN ); ?>" />
			</label>
			<?php if ( $selected_type ) : ?>
			<input type="hidden" name="event_type" value="<?php echo esc_attr( $selected_type ); ?>" />
			<?php endif; ?>
			<button type="submit"><?php esc_html_e( 'Filter', WEM_TEXT_DOMAIN ); ?></button>
		</div>
	</form>

	<?php if ( have_posts() ) : ?>
	<ul class="wem-event-list">
		<?php
		while ( have_posts() ) :
			the_post();
			$event_id  = get_the_ID();
			$date      = get_post_meta( $event_id, '_wem_event_date', true );
			$end_date  = get_post_meta( $event_id, '_wem_event_end_date', true );
			$location  = get_post_meta( $event_id, '_wem_location', true );
			$max       = (int) get_post_meta( $event_id, '_wem_max_attendees', true );
			$confirmed = WEM_RSVP::count_confirmed( $event_id );
			$time_fmt  = get_option( 'time_format' );
			$date_fmt  = get_option( 'date_format' );
		?>
		<li>
			<article class="wem-event-card-h">

				<?php if ( has_post_thumbnail() ) : ?>
				<img class="wem-card-h-thumb"
					src="<?php echo esc_url( get_the_post_thumbnail_url( $event_id, 'medium' ) ); ?>"
					alt="<?php echo esc_attr( get_the_title() ); ?>" />
				<?php else : ?>
				<div class="wem-card-h-thumb-placeholder">📅</div>
				<?php endif; ?>

				<div class="wem-card-h-body">
					<?php if ( $date ) : ?>
					<div class="wem-card-h-chips">
						<span class="wem-chip">
							<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
							<?php echo esc_html( date_i18n( $date_fmt, strtotime( $date ) ) ); ?>
						</span>
						<span class="wem-chip">
							<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>
							<?php echo esc_html( date_i18n( $time_fmt, strtotime( $date ) ) ); ?>
							<?php if ( $end_date ) : ?>
							– <?php echo esc_html( date_i18n( $time_fmt, strtotime( $end_date ) ) ); ?>
							<?php endif; ?>
						</span>
					</div>
					<?php endif; ?>

					<h2 class="wem-card-h-title">
						<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
					</h2>

					<?php if ( $location ) : ?>
					<div class="wem-card-h-location">
						<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13S3 17 3 10a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
						<?php echo esc_html( $location ); ?>
					</div>
					<?php endif; ?>
				</div>

				<div class="wem-card-h-footer">
					<!-- Attendee pips -->
					<?php if ( $confirmed > 0 ) : ?>
					<div class="wem-attendee-pips">
						<?php
						$show   = min( $confirmed, 3 );
						$colors = array(
							'background: linear-gradient(135deg, #60a5fa, #2563eb)',
							'background: linear-gradient(135deg, #a78bfa, #7c3aed)',
							'background: linear-gradient(135deg, #34d399, #059669)',
						);
						for ( $i = 0; $i < $show; $i++ ) {
							echo '<div class="wem-pip" style="' . esc_attr( $colors[ $i ] ) . '"></div>';
						}
						if ( $confirmed > 3 ) {
							echo '<div class="wem-pip wem-pip-count">+' . ( $confirmed - 3 ) . '</div>';
						}
						?>
					</div>
					<?php endif; ?>

					<a href="<?php the_permalink(); ?>" class="wem-btn">
						<?php esc_html_e( 'Buy Tickets', WEM_TEXT_DOMAIN ); ?>
					</a>
				</div>

			</article>
		</li>
		<?php endwhile; ?>
	</ul>

	<nav class="wem-pagination">
		<?php
		echo wp_kses_post( paginate_links( array(
			'prev_text' => '&#8592;',
			'next_text' => '&#8594;',
		) ) );
		?>
	</nav>

	<?php else : ?>
	<p class="wem-no-events"><?php esc_html_e( 'No events found matching your criteria.', WEM_TEXT_DOMAIN ); ?></p>
	<?php endif; ?>

</div>
<?php
get_footer();
