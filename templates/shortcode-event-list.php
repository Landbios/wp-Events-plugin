<?php
/**
 * Template: Shortcode Event List
 *
 * @package WEM_Event_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>

<div class="wem-wrap">
	<div class="wem-grid <?php echo 'list' === $layout ? 'wem-list-h' : ''; ?>">
		<?php
		while ( $events->have_posts() ) :
			$events->the_post();
			$event_id = get_the_ID();
			$date     = get_post_meta( $event_id, '_wem_event_date', true );
			$type     = get_the_terms( $event_id, 'event_type' );
			$type_name = $type && ! is_wp_error( $type ) ? $type[0]->name : __( 'Event', WEM_TEXT_DOMAIN );
		?>
			<article class="wem-card">
				<div class="wem-card-img" style="height:200px;">
					<?php if ( has_post_thumbnail() ) : ?>
						<?php the_post_thumbnail( 'medium' ); ?>
					<?php else : ?>
						<div style="width:100%; height:100%; background:#f8fafc; display:flex; align-items:center; justify-content:center; font-size:32px;">📅</div>
					<?php endif; ?>
					<span class="wem-card-badge" style="font-size:9px; padding:4px 10px;"><?php echo esc_html( $type_name ); ?></span>
				</div>
				
				<div class="wem-card-body" style="padding:20px;">
					<?php if ( $date ) : ?>
						<div class="wem-card-date" style="font-size:12px;">
							<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
							<?php echo esc_html( date_i18n( get_option( 'date_format' ), strtotime( $date ) ) ); ?>
						</div>
					<?php endif; ?>
					
					<h3 class="wem-card-title" style="font-size:17px !important;"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
				</div>

				<div class="wem-card-footer" style="padding:12px 20px;">
					<a href="<?php the_permalink(); ?>" class="wem-primary-btn" style="padding:8px 16px; font-size:12px;"><?php _e( 'Details', WEM_TEXT_DOMAIN ); ?></a>
				</div>
			</article>
		<?php endwhile; wp_reset_postdata(); ?>
	</div>
</div>
