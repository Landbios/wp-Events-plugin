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

$selected_type  = isset( $_GET['event_type'] ) ? sanitize_text_field( $_GET['event_type'] ) : '';
$layout         = get_option( 'wem_archive_layout', 'list' );
$event_types    = get_terms( array( 'taxonomy' => 'event_type', 'hide_empty' => true ) );
$archive_url    = get_post_type_archive_link( 'event' );
?>

<div class="wem-wrap">
	<!-- Hero Section -->
	<header class="wem-hero-section">
		<h1><?php post_type_archive_title(); ?></h1>
		<div class="wem-breadcrumb">
			<a href="<?php echo esc_url( home_url() ); ?>" style="color:rgba(255,255,255,0.8); text-decoration:none;"><?php _e( 'Home', WEM_TEXT_DOMAIN ); ?></a>
			&nbsp;/&nbsp;
			<span><?php post_type_archive_title(); ?></span>
		</div>
	</header>

	<div class="wem-container" style="max-width:1200px; margin:0 auto; padding:0 20px;">
		
		<!-- Filter & Search Bar -->
		<div class="wem-filter-bar" style="background:#f8fafc; border:none; padding:30px; border-radius:24px; margin-bottom:50px;">
			<form method="get" action="<?php echo esc_url( $archive_url ); ?>" style="display:flex; flex-direction:column; gap:25px;">
				<!-- Top Row: Tabs -->
				<div style="display:flex; gap:15px; flex-wrap:wrap;">
					<a href="<?php echo esc_url( remove_query_arg( array( 'event_type', 'paged' ), $archive_url ) ); ?>" 
					   class="wem-filter-btn <?php echo ! $selected_type ? 'is-active' : ''; ?>" style="padding:10px 25px; border-radius:50px;">
						<?php _e( 'All Events', WEM_TEXT_DOMAIN ); ?>
					</a>
					<?php if ( ! empty( $event_types ) && ! is_wp_error( $event_types ) ) : ?>
						<?php foreach ( $event_types as $type ) : ?>
							<a href="<?php echo esc_url( add_query_arg( array( 'event_type' => $type->slug, 'paged' => 1 ), $archive_url ) ); ?>" 
							   class="wem-filter-btn <?php echo $selected_type === $type->slug ? 'is-active' : ''; ?>" style="padding:10px 25px; border-radius:50px;">
								<?php echo esc_html( $type->name ); ?>
							</a>
						<?php endforeach; ?>
					<?php endif; ?>
				</div>

				<!-- Bottom Row: Search & Inputs -->
				<div style="display:grid; grid-template-columns: 2fr 1fr 1fr 1fr 0.5fr; gap:15px; align-items:end;">
					<div class="wem-form-group">
						<label><?php _e( 'SEARCH EVENTS', WEM_TEXT_DOMAIN ); ?></label>
						<input type="text" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="<?php _e( 'Key-words...', WEM_TEXT_DOMAIN ); ?>">
					</div>
					<div class="wem-form-group">
						<label><?php _e( 'FROM DATE', WEM_TEXT_DOMAIN ); ?></label>
						<input type="date" name="date_from" value="<?php echo esc_attr( $_GET['date_from'] ?? '' ); ?>">
					</div>
					<div class="wem-form-group">
						<label><?php _e( 'TO DATE', WEM_TEXT_DOMAIN ); ?></label>
						<input type="date" name="date_to" value="<?php echo esc_attr( $_GET['date_to'] ?? '' ); ?>">
					</div>
					<button type="submit" class="wem-primary-btn" style="padding:15px; width:100%; border-radius:50px;"><?php _e( 'Filter', WEM_TEXT_DOMAIN ); ?></button>
					<a href="<?php echo esc_url( $archive_url ); ?>" class="wem-filter-btn" style="padding:15px; justify-content:center;"><?php _e( 'Clear', WEM_TEXT_DOMAIN ); ?></a>
				</div>
			</form>
		</div>

		<?php if ( have_posts() ) : ?>
			<div class="wem-grid wem-list-h">
				<?php
				while ( have_posts() ) :
					the_post();
					$event_id  = get_the_ID();
					$date_raw  = get_post_meta( $event_id, '_wem_event_date', true );
					$end_raw   = get_post_meta( $event_id, '_wem_event_end_date', true );
					$location  = get_post_meta( $event_id, '_wem_location', true );
					$organizer = get_post_meta( $event_id, '_wem_organizer', true );
					$confirmed = WEM_RSVP::count_confirmed( $event_id );
					
					$date_obj  = $date_raw ? date_create( $date_raw ) : null;
					$date_fmt  = $date_obj ? date_format( $date_obj, 'd, M - Y' ) : '';
					$time_fmt  = $date_obj ? date_format( $date_obj, 'g:i A' ) : '';
					if ( $end_raw ) {
						$time_fmt .= ' - ' . date_format( date_create( $end_raw ), 'g:i A' );
					}
				?>
					<article class="wem-card-h">
						<div class="wem-card-h-img">
							<?php if ( has_post_thumbnail() ) : ?>
								<?php the_post_thumbnail( 'full' ); ?>
							<?php else : ?>
								<div class="wem-img-placeholder">📅</div>
							<?php endif; ?>
						</div>
						
						<div class="wem-card-h-content">
							<div class="wem-card-h-meta">
								<span class="wem-meta-item">
									<svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
									<?php echo esc_html( $date_fmt ); ?>
								</span>
								<span class="wem-meta-item">
									<svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
									<?php echo esc_html( $time_fmt ); ?>
								</span>
							</div>
							<h3 class="wem-card-h-title">
								<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
							</h3>
							<?php if ( $location ) : ?>
								<div class="wem-card-h-location">
									<svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
									<?php echo esc_html( $location ); ?>
								</div>
							<?php endif; ?>
						</div>

						<div class="wem-card-h-actions">
							<a href="<?php the_permalink(); ?>" class="wem-btn-outline"><?php _e( 'Buy Tickets', WEM_TEXT_DOMAIN ); ?></a>
							<div class="wem-card-h-attendees">
								<div class="wem-avatars">
									<?php 
									$logo_id = get_post_meta( $event_id, '_wem_organizer_logo', true );
									if ( $logo_id ) : ?>
										<div class="wem-avatar-sm" style="overflow:hidden; background:transparent;">
											<?php echo wp_get_attachment_image( $logo_id, array( 32, 32 ), false, array( 'style' => 'width:100%; height:100%; object-fit:cover;' ) ); ?>
										</div>
									<?php else : ?>
										<div class="wem-avatar-sm"></div>
									<?php endif; ?>
								</div>
								<span class="wem-speakers-label"><?php echo $organizer ? esc_html( $organizer ) : __( 'Organizer', WEM_TEXT_DOMAIN ); ?></span>
							</div>
						</div>
					</article>
				<?php endwhile; ?>
			</div>

			<!-- Pagination -->
			<div class="wem-pagination-wrap">
				<?php
				echo paginate_links( array(
					'base'      => str_replace( 999999999, '%#%', esc_url( get_pagenum_link( 999999999 ) ) ),
					'format'    => '?paged=%#%',
					'current'   => max( 1, get_query_var( 'paged' ) ),
					'total'     => $wp_query->max_num_pages,
					'prev_text' => '<svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>',
					'next_text' => '<svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>',
					'type'      => 'list',
				) );
				?>
			</div>
		<?php else : ?>
			<div class="wem-no-results">
				<p><?php _e( 'No events found matching your criteria.', WEM_TEXT_DOMAIN ); ?></p>
			</div>
		<?php endif; ?>
	</div>
</div>
<?php get_footer(); ?>
