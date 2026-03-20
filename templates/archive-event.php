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
		<div class="wem-filter-bar" style="flex-direction:column; align-items:stretch; padding:20px; gap:20px;">
			<!-- Category Tabs -->
			<div style="display:flex; gap:10px; flex-wrap:wrap; border-bottom:1px solid var(--wem-border); padding-bottom:15px;">
				<a href="<?php echo esc_url( remove_query_arg( array( 'event_type', 'paged' ), $archive_url ) ); ?>" 
				   class="wem-filter-btn <?php echo ! $selected_type ? 'is-active' : ''; ?>">
					<?php _e( 'All Events', WEM_TEXT_DOMAIN ); ?>
				</a>
				<?php if ( ! empty( $event_types ) && ! is_wp_error( $event_types ) ) : ?>
					<?php foreach ( $event_types as $type ) : ?>
						<a href="<?php echo esc_url( add_query_arg( array( 'event_type' => $type->slug, 'paged' => 1 ), $archive_url ) ); ?>" 
						   class="wem-filter-btn <?php echo $selected_type === $type->slug ? 'is-active' : ''; ?>">
							<?php echo esc_html( $type->name ); ?>
						</a>
					<?php endforeach; ?>
				<?php endif; ?>
			</div>

			<!-- Secondary Filters -->
			<form method="get" action="<?php echo esc_url( $archive_url ); ?>" style="display:grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap:15px; align-items:end;">
				<?php if ( $selected_type ) : ?>
					<input type="hidden" name="event_type" value="<?php echo esc_attr( $selected_type ); ?>">
				<?php endif; ?>
				
				<div class="wem-form-group">
					<label style="display:block; font-size:12px; font-weight:700; color:var(--wem-muted); margin-bottom:5px;"><?php _e( 'Search Events', WEM_TEXT_DOMAIN ); ?></label>
					<input type="text" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="<?php _e( 'Key-words...', WEM_TEXT_DOMAIN ); ?>" style="width:100%; padding:10px; border:1.5px solid var(--wem-border); border-radius:8px;">
				</div>

				<div class="wem-form-group">
					<label style="display:block; font-size:12px; font-weight:700; color:var(--wem-muted); margin-bottom:5px;"><?php _e( 'From Date', WEM_TEXT_DOMAIN ); ?></label>
					<input type="date" name="date_from" value="<?php echo esc_attr( $_GET['date_from'] ?? '' ); ?>" style="width:100%; padding:10px; border:1.5px solid var(--wem-border); border-radius:8px;">
				</div>

				<div class="wem-form-group">
					<label style="display:block; font-size:12px; font-weight:700; color:var(--wem-muted); margin-bottom:5px;"><?php _e( 'To Date', WEM_TEXT_DOMAIN ); ?></label>
					<input type="date" name="date_to" value="<?php echo esc_attr( $_GET['date_to'] ?? '' ); ?>" style="width:100%; padding:10px; border:1.5px solid var(--wem-border); border-radius:8px;">
				</div>

				<div style="display:flex; gap:10px;">
					<button type="submit" class="wem-primary-btn" style="flex:1; padding:12px; border:none; cursor:pointer;"><?php _e( 'Filter', WEM_TEXT_DOMAIN ); ?></button>
					<a href="<?php echo esc_url( $archive_url ); ?>" class="wem-filter-btn" style="padding:12px; border:1px solid var(--wem-border);"><?php _e( 'Clear', WEM_TEXT_DOMAIN ); ?></a>
				</div>
			</form>
		</div>

		<?php if ( have_posts() ) : ?>
			<div class="wem-grid <?php echo 'list' === $layout ? 'wem-list-h' : ''; ?>">
				<?php
				while ( have_posts() ) :
					the_post();
					$event_id  = get_the_ID();
					$date      = get_post_meta( $event_id, '_wem_event_date', true );
					$location  = get_post_meta( $event_id, '_wem_location', true );
					$confirmed = WEM_RSVP::count_confirmed( $event_id );
					$type      = get_the_terms( $event_id, 'event_type' );
					$type_name = $type && ! is_wp_error( $type ) ? $type[0]->name : __( 'Event', WEM_TEXT_DOMAIN );
				?>
					<article class="wem-card">
						<div class="wem-card-img">
							<?php if ( has_post_thumbnail() ) : ?>
								<?php the_post_thumbnail( 'full' ); ?>
							<?php else : ?>
								<div style="width:100%; height:100%; background:#f1f5f9; display:flex; align-items:center; justify-content:center; font-size:40px;">📅</div>
							<?php endif; ?>
							<span class="wem-card-badge"><?php echo esc_html( $type_name ); ?></span>
						</div>
						
						<div class="wem-card-body">
							<?php if ( $date ) : ?>
								<div class="wem-card-date">
									<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
									<?php echo esc_html( date_i18n( get_option( 'date_format' ), strtotime( $date ) ) ); ?>
								</div>
							<?php endif; ?>
							
							<h3 class="wem-card-title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
							
							<?php if ( $location ) : ?>
								<div class="wem-card-meta">
									<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13S3 17 3 10a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
									<?php echo esc_html( $location ); ?>
								</div>
							<?php endif; ?>
						</div>

						<div class="wem-card-footer">
							<div class="wem-attendees">
								<?php for ( $i = 0; $i < min( $confirmed, 3 ); $i++ ) : ?>
									<div class="wem-attendee-dot" style="background:hsl(<?php echo $i * 40 + 200; ?>, 70%, 60%);"></div>
								<?php endfor; ?>
								<?php if ( $confirmed > 0 ) : ?>
									<span style="font-size:12px; margin-left:8px; font-weight:600; color:var(--wem-muted);">
										<?php printf( _n( '%d Guest', '%d Guests', $confirmed, WEM_TEXT_DOMAIN ), $confirmed ); ?>
									</span>
								<?php endif; ?>
							</div>
							<a href="<?php the_permalink(); ?>" class="wem-primary-btn"><?php _e( 'Details', WEM_TEXT_DOMAIN ); ?></a>
						</div>
					</article>
				<?php endwhile; ?>
			</div>

			<div style="margin-top:50px;">
				<?php
				the_posts_pagination( array(
					'prev_text' => '&larr;',
					'next_text' => '&rarr;',
				) );
				?>
			</div>

		<?php else : ?>
			<p style="text-align:center; padding:100px 0; color:var(--wem-muted);"><?php _e( 'No events found.', WEM_TEXT_DOMAIN ); ?></p>
		<?php endif; ?>
	</div>
</div>

<?php
get_footer();
