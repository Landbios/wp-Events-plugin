<?php
/**
 * Template: Shortcode Event List
 *
 * Called by WEM_Shortcodes::render_event_list().
 * Available variables: $events (WP_Query), $layout ('list' or 'grid')
 *
 * @package WEM_Event_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wem-shortcode-wrap">
	<?php if ( 'grid' === $layout ) : ?>
		<ul class="wem-events-grid">
			<?php
			while ( $events->have_posts() ) :
				$events->the_post();
				$event_id = get_the_ID();
				$date     = get_post_meta( $event_id, '_wem_event_date', true );
			?>
			<li>
				<article class="wem-event-card">
					<?php if ( has_post_thumbnail() ) : ?>
						<img class="wem-card-thumb" src="<?php echo esc_url( get_the_post_thumbnail_url( $event_id, 'medium' ) ); ?>" alt="<?php the_title_attribute(); ?>" />
					<?php else : ?>
						<div class="wem-card-thumb-placeholder">📅</div>
					<?php endif; ?>
					<div class="wem-card-body">
						<?php if ( $date ) : ?>
							<div class="wem-card-date"><?php echo esc_html( date_i18n( get_option( 'date_format' ), strtotime( $date ) ) ); ?></div>
						<?php endif; ?>
						<h3 class="wem-card-title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
					</div>
					<div class="wem-card-footer">
						<span class="wem-card-attendees"><?php printf( esc_html__( '%d attending', WEM_TEXT_DOMAIN ), WEM_RSVP::count_confirmed( $event_id ) ); ?></span>
						<a href="<?php the_permalink(); ?>" class="wem-btn"><?php esc_html_e( 'Details', WEM_TEXT_DOMAIN ); ?></a>
					</div>
				</article>
			</li>
			<?php endwhile; ?>
		</ul>
	<?php else : /* Horizontal List */ ?>
		<ul class="wem-event-list">
			<?php
			while ( $events->have_posts() ) :
				$events->the_post();
				$event_id  = get_the_ID();
				$date      = get_post_meta( $event_id, '_wem_event_date', true );
				$location  = get_post_meta( $event_id, '_wem_location', true );
			?>
			<li>
				<article class="wem-event-card-h">
					<?php if ( has_post_thumbnail() ) : ?>
						<img class="wem-card-h-thumb" src="<?php echo esc_url( get_the_post_thumbnail_url( $event_id, 'thumbnail' ) ); ?>" alt="<?php the_title_attribute(); ?>" />
					<?php else : ?>
						<div class="wem-card-h-thumb-placeholder" style="width:120px; font-size:24px;">📅</div>
					<?php endif; ?>
					<div class="wem-card-h-body">
						<h3 class="wem-card-h-title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
						<?php if ( $date ) : ?>
							<div class="wem-chip">
								<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:12px; height:12px;"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
								<?php echo esc_html( date_i18n( get_option( 'date_format' ), strtotime( $date ) ) ); ?>
							</div>
						<?php endif; ?>
					</div>
					<div class="wem-card-h-footer" style="padding-right:16px;">
						<a href="<?php the_permalink(); ?>" class="wem-btn"><?php esc_html_e( 'Details', WEM_TEXT_DOMAIN ); ?></a>
					</div>
				</article>
			</li>
			<?php endwhile; ?>
		</ul>
	<?php endif; wp_reset_postdata(); ?>
</div>
