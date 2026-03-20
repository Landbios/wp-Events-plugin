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

wp_enqueue_style( 'wem-public-css', WEM_PLUGIN_URL . 'public/css/wem-public.css', array(), WEM_VERSION );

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
	$remaining  = $max > 0 ? $max - $confirmed : null;
	$date_fmt   = get_option( 'date_format' ) . ' ' . get_option( 'time_format' );
	?>
	<article id="post-<?php the_ID(); ?>" <?php post_class( 'wem-single-event' ); ?>>

		<!-- Hero -->
		<?php if ( has_post_thumbnail() ) : ?>
		<div class="wem-event-hero">
			<?php the_post_thumbnail( 'large' ); ?>
			<div class="wem-event-hero-overlay"></div>
			<div class="wem-event-hero-content">
				<?php
				$types = get_the_terms( $event_id, 'event_type' );
				if ( $types && ! is_wp_error( $types ) ) :
					echo '<span class="wem-upcoming-badge">' . esc_html( $types[0]->name ) . '</span>';
				else :
					echo '<span class="wem-upcoming-badge">' . esc_html__( 'Upcoming Event', WEM_TEXT_DOMAIN ) . '</span>';
				endif;
				?>
				<h1 class="wem-hero-title"><?php the_title(); ?></h1>
				<?php if ( $location ) : ?>
				<div class="wem-hero-location">
					<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13S3 17 3 10a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
					<?php echo esc_html( $location ); ?>
				</div>
				<?php endif; ?>
			</div>
		</div>
		<?php else : ?>
		<h1 class="entry-title" style="font-family:'Inter',sans-serif;font-size:2.2rem;font-weight:800;margin-bottom:20px;"><?php the_title(); ?></h1>
		<?php endif; ?>

		<!-- Meta bar -->
		<div class="wem-event-meta-bar">
			<?php if ( $date ) : ?>
			<div class="wem-event-meta-item">
				<strong><?php esc_html_e( 'Starts', WEM_TEXT_DOMAIN ); ?></strong>
				<span><?php echo esc_html( date_i18n( $date_fmt, strtotime( $date ) ) ); ?></span>
			</div>
			<?php endif; ?>

			<?php if ( $end_date ) : ?>
			<div class="wem-event-meta-item">
				<strong><?php esc_html_e( 'Ends', WEM_TEXT_DOMAIN ); ?></strong>
				<span><?php echo esc_html( date_i18n( $date_fmt, strtotime( $end_date ) ) ); ?></span>
			</div>
			<?php endif; ?>

			<?php if ( $location ) : ?>
			<div class="wem-event-meta-item">
				<strong><?php esc_html_e( 'Location', WEM_TEXT_DOMAIN ); ?></strong>
				<a href="https://www.google.com/maps/search/<?php echo rawurlencode( $location ); ?>"
				   target="_blank" rel="noopener noreferrer"><?php echo esc_html( $location ); ?></a>
			</div>
			<?php endif; ?>

			<?php if ( $organizer ) : ?>
			<div class="wem-event-meta-item">
				<strong><?php esc_html_e( 'Organizer', WEM_TEXT_DOMAIN ); ?></strong>
				<?php if ( $website ) : ?>
				<a href="<?php echo esc_url( $website ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $organizer ); ?></a>
				<?php else : ?>
				<span><?php echo esc_html( $organizer ); ?></span>
				<?php endif; ?>
			</div>
			<?php endif; ?>

			<div class="wem-event-meta-item">
				<strong><?php esc_html_e( 'Attending', WEM_TEXT_DOMAIN ); ?></strong>
				<span>
					<?php
					if ( $max > 0 ) {
						echo esc_html( sprintf( __( '%1$d / %2$d spots', WEM_TEXT_DOMAIN ), $confirmed, $max ) );
					} else {
						echo esc_html( $confirmed );
					}
					?>
				</span>
			</div>

			<?php if ( $types && ! is_wp_error( $types ) ) : ?>
			<div class="wem-event-meta-item">
				<strong><?php esc_html_e( 'Event Type', WEM_TEXT_DOMAIN ); ?></strong>
				<span>
					<?php
					$links = array_map( function( $t ) {
						return '<a href="' . esc_url( get_term_link( $t ) ) . '">' . esc_html( $t->name ) . '</a>';
					}, $types );
					echo implode( ', ', $links );
					?>
				</span>
			</div>
			<?php endif; ?>
		</div>

		<!-- Content -->
		<div class="wem-event-content">
			<?php the_content(); ?>
		</div>

		<!-- RSVP -->
		<div class="wem-rsvp-section">
			<div class="wem-rsvp-header">
				<h3><?php esc_html_e( 'Reserve Your Spot', WEM_TEXT_DOMAIN ); ?></h3>

				<?php if ( $is_full ) : ?>
				<span class="wem-capacity-badge is-full"><?php esc_html_e( 'Sold Out', WEM_TEXT_DOMAIN ); ?></span>
				<?php elseif ( $remaining !== null && $remaining <= 5 ) : ?>
				<span class="wem-capacity-badge is-low">
					<?php printf( esc_html__( '%d spots left!', WEM_TEXT_DOMAIN ), $remaining ); ?>
				</span>
				<?php elseif ( $remaining !== null ) : ?>
				<span class="wem-capacity-badge">
					<?php printf( esc_html__( '%d spots available', WEM_TEXT_DOMAIN ), $remaining ); ?>
				</span>
				<?php endif; ?>
			</div>

			<?php if ( $is_full ) : ?>
			<div class="wem-rsvp-full-notice">
				<?php esc_html_e( 'This event is at full capacity. No more RSVPs are being accepted.', WEM_TEXT_DOMAIN ); ?>
			</div>
			<?php else : ?>

			<form id="wem-rsvp-form" novalidate>
				<div class="wem-form-row">
					<div class="wem-form-group">
						<label for="wem-name"><?php esc_html_e( 'Your Name', WEM_TEXT_DOMAIN ); ?> <span aria-hidden="true" style="color:#ef4444">*</span></label>
						<input type="text" id="wem-name" name="name" required
							placeholder="<?php esc_attr_e( 'Full name', WEM_TEXT_DOMAIN ); ?>" />
					</div>
					<div class="wem-form-group">
						<label for="wem-email"><?php esc_html_e( 'Email Address', WEM_TEXT_DOMAIN ); ?> <span aria-hidden="true" style="color:#ef4444">*</span></label>
						<input type="email" id="wem-email" name="email" required
							placeholder="you@example.com" />
					</div>
				</div>

				<div class="wem-checkbox-group">
					<input type="checkbox" id="wem-receive-email" name="receive_email" value="1" checked />
					<label for="wem-receive-email">
						<?php esc_html_e( 'Keep me in the loop — notify me about updates to this event.', WEM_TEXT_DOMAIN ); ?>
					</label>
				</div>

				<div class="wem-checkbox-group">
					<input type="checkbox" id="wem-tos" name="tos" value="1" required />
					<label for="wem-tos">
						<?php
						printf(
							wp_kses(
								/* translators: %s: terms URL */
								__( 'I have read and accept the <a href="%s" target="_blank" rel="noopener noreferrer">Terms &amp; Conditions</a>.', WEM_TEXT_DOMAIN ),
								array( 'a' => array( 'href' => array(), 'target' => array(), 'rel' => array() ) )
							),
							esc_url( get_privacy_policy_url() ?: home_url( '/terms' ) )
						);
						?>
						<span aria-hidden="true" style="color:#ef4444">*</span>
					</label>
				</div>

				<div class="wem-form-actions">
					<div class="wem-form-notice" role="alert" aria-live="polite"></div>
					<button type="submit" class="wem-submit-btn">
						<?php esc_html_e( 'Confirm RSVP', WEM_TEXT_DOMAIN ); ?>
					</button>
				</div>
			</form>

			<?php endif; ?>
		</div>

	</article>
	<?php
endwhile;

get_footer();
