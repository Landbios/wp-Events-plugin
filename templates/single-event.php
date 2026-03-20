<?php
/**
 * Template: Single Event
 *
 * @package WEM_Event_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

while ( have_posts() ) :
	the_post();

	$event_id   = get_the_ID();
	$date       = get_post_meta( $event_id, '_wem_event_date',     true );
	$end_date   = get_post_meta( $event_id, '_wem_event_end_date', true );
	$location   = get_post_meta( $event_id, '_wem_location',       true );
	$max        = (int) get_post_meta( $event_id, '_wem_max_attendees', true );
	$organizer  = get_post_meta( $event_id, '_wem_organizer',      true );
	$website    = get_post_meta( $event_id, '_wem_website',        true );
	$confirmed  = WEM_RSVP::count_confirmed( $event_id );
	$is_full    = $max > 0 && $confirmed >= $max;
	$type       = get_the_terms( $event_id, 'event_type' );
	$type_name  = $type && ! is_wp_error( $type ) ? $type[0]->name : __( 'Event', WEM_TEXT_DOMAIN );
	?>

	<div class="wem-wrap">
		<!-- Large Hero -->
		<div class="wem-container" style="max-width:1100px; margin:0 auto; padding:40px 20px;">
			
			<div class="wem-event-hero" style="position:relative; border-radius:var(--wem-radius); overflow:hidden; box-shadow:var(--wem-shadow); margin-bottom:40px;">
				<?php if ( has_post_thumbnail() ) : ?>
					<?php the_post_thumbnail( 'full', array( 'style' => 'width:100%; height:500px; object-fit:cover;' ) ); ?>
				<?php else : ?>
					<div style="width:100%; height:400px; background:var(--wem-dark);"></div>
				<?php endif; ?>
				
				<div style="position:absolute; inset:0; background:linear-gradient(to top, rgba(15,23,42,0.9), transparent);"></div>
				
				<div style="position:absolute; bottom:40px; left:40px; right:40px; color:#fff;">
					<span class="wem-card-badge" style="position:static; background:var(--wem-primary); color:#fff; border:none; margin-bottom:15px; display:inline-block;">
						<?php echo esc_html( $type_name ); ?>
					</span>
					<h1 style="font-size:clamp(2rem, 5vw, 3.5rem) !important; font-weight:800 !important; color:#fff !important; margin:0 0 15px !important; line-height:1.1 !important;">
						<?php the_title(); ?>
					</h1>
					<div style="display:flex; gap:20px; flex-wrap:wrap; font-size:15px; opacity:0.9;">
						<?php if ( $date ) : ?>
							<span style="display:flex; align-items:center; gap:8px;">
								<svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
								<?php echo esc_html( date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( $date ) ) ); ?>
							</span>
						<?php endif; ?>
						<?php if ( $location ) : ?>
							<span style="display:flex; align-items:center; gap:8px;">
								<svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
								<?php echo esc_html( $location ); ?>
							</span>
						<?php endif; ?>
					</div>
				</div>
			</div>

			<div style="display:grid; grid-template-columns: 1fr 350px; gap:40px;">
				
				<!-- Description -->
				<div class="wem-event-content">
					<div style="background:#fff; border:1px solid var(--wem-border); padding:40px; border-radius:var(--wem-radius); box-shadow:var(--wem-shadow);">
						<h2 style="font-size:24px; font-weight:800; margin:0 0 20px; color:var(--wem-dark);"><?php _e( 'About this Event', WEM_TEXT_DOMAIN ); ?></h2>
						<div style="font-size:16px; line-height:1.8; color:#475569;">
							<?php the_content(); ?>
						</div>
					</div>
				</div>

				<!-- Sidebar / RSVP -->
				<div class="wem-sidebar">
					<div class="wem-rsvp-card">
						<h3 style="font-size:20px; font-weight:800; margin:0 0 20px; color:var(--wem-dark);"><?php _e( 'Join Event', WEM_TEXT_DOMAIN ); ?></h3>
						
						<?php if ( $is_full ) : ?>
							<div style="background:#fef2f2; color:#ef4444; padding:15px; border-radius:var(--wem-radius-sm); font-weight:600; text-align:center;">
								<?php _e( 'Event is Full', WEM_TEXT_DOMAIN ); ?>
							</div>
						<?php else : ?>
							<div style="font-size:14px; color:var(--wem-muted); margin-bottom:20px;">
								<?php if ( $max > 0 ) : ?>
									<?php printf( __( '%d of %d spots taken', WEM_TEXT_DOMAIN ), $confirmed, $max ); ?>
								<?php else : ?>
									<?php printf( __( '%d registered so far', WEM_TEXT_DOMAIN ), $confirmed ); ?>
								<?php endif; ?>
							</div>

							<form id="wem-rsvp-form">
								<input type="text" name="name" class="wem-form-control" placeholder="<?php _e( 'Your Full Name', WEM_TEXT_DOMAIN ); ?>" required>
								<input type="email" name="email" class="wem-form-control" placeholder="<?php _e( 'Email Address', WEM_TEXT_DOMAIN ); ?>" required>
								
								<div style="margin-bottom:20px;">
									<label style="display:flex; align-items:flex-start; gap:10px; font-size:13px; color:var(--wem-muted); cursor:pointer;">
										<input type="checkbox" name="tos" value="1" required style="margin-top:3px;">
										<span><?php printf( __( 'I accept the <a href="%s" target="_blank">Terms & Conditions</a>', WEM_TEXT_DOMAIN ), '#' ); ?></span>
									</label>
								</div>

								<div class="wem-form-notice"></div>
								<button type="submit" class="wem-submit-btn"><?php _e( 'Confirm Reservation', WEM_TEXT_DOMAIN ); ?></button>
							</form>
						<?php endif; ?>

						<?php if ( $organizer ) : ?>
							<div style="margin-top:30px; padding-top:20px; border-top:1px solid var(--wem-border);">
								<div style="font-size:11px; font-weight:700; text-transform:uppercase; color:var(--wem-muted); margin-bottom:15px;"><?php _e( 'Organized by', WEM_TEXT_DOMAIN ); ?></div>
								<div style="display:flex; align-items:center; gap:12px;">
									<?php 
									$logo_id = get_post_meta( $event_id, '_wem_organizer_logo', true );
									if ( $logo_id ) : ?>
										<div style="width:40px; height:40px; border-radius:8px; overflow:hidden; border:1px solid #f1f5f9;">
											<?php echo wp_get_attachment_image( $logo_id, array( 40, 40 ), false, array( 'style' => 'width:100%; height:100%; object-fit:cover;' ) ); ?>
										</div>
									<?php endif; ?>
									<div style="font-size:16px; font-weight:700; color:var(--wem-dark);"><?php echo esc_html( $organizer ); ?></div>
								</div>
								<?php if ( $website ) : ?>
									<a href="<?php echo esc_url( $website ); ?>" target="_blank" style="display:inline-block; margin-top:10px; font-size:13px; color:var(--wem-primary); text-decoration:none;"><?php _e( 'Visit Website', WEM_TEXT_DOMAIN ); ?></a>
								<?php endif; ?>
							</div>
						<?php endif; ?>
					</div>
				</div>

			</div>
		</div>
	</div>

	<?php
endwhile;

get_footer();
