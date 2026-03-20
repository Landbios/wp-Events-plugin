<?php
/**
 * Handles meta box rendering and saving for Event post type.
 *
 * Fields stored:
 *   _wem_event_date      – Event start date/time (datetime string, stored as Y-m-d H:i:s)
 *   _wem_event_end_date  – Event end date/time
 *   _wem_location        – Venue name / address
 *   _wem_max_attendees   – Maximum number of attendees (0 = unlimited)
 *   _wem_organizer       – Organizer name
 *   _wem_website         – Event website URL
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WEM_Meta_Boxes {

	public function add_meta_boxes(): void {
		add_meta_box(
			'wem-event-details',
			__( 'Event Details', WEM_TEXT_DOMAIN ),
			array( $this, 'render_meta_box' ),
			'event',
			'side',
			'high'
		);
	}

	public function render_meta_box( WP_Post $post ): void {
		wp_nonce_field( 'wem_save_event_meta', 'wem_meta_nonce' );

		$date        = get_post_meta( $post->ID, '_wem_event_date',     true );
		$end_date    = get_post_meta( $post->ID, '_wem_event_end_date', true );
		$location    = get_post_meta( $post->ID, '_wem_location',       true );
		$max         = get_post_meta( $post->ID, '_wem_max_attendees',  true );
		$organizer   = get_post_meta( $post->ID, '_wem_organizer',      true );
		$website     = get_post_meta( $post->ID, '_wem_website',        true );

		// Convert stored datetime to the format expected by datetime-local inputs.
		$fmt_date    = $date     ? date( 'Y-m-d\TH:i', strtotime( $date ) )     : '';
		$fmt_end     = $end_date ? date( 'Y-m-d\TH:i', strtotime( $end_date ) ) : '';

		?>
		<div class="wem-meta-box">
			<p>
				<label for="wem_event_date" style="display:block; font-weight:bold; margin-bottom:5px;"><?php esc_html_e( 'Start Date & Time', WEM_TEXT_DOMAIN ); ?> <span class="required">*</span></label>
				<input type="datetime-local" id="wem_event_date" name="wem_event_date"
					value="<?php echo esc_attr( $fmt_date ); ?>" style="width:100%;" required />
			</p>

			<p>
				<label for="wem_event_end_date" style="display:block; font-weight:bold; margin-bottom:5px;"><?php esc_html_e( 'End Date & Time', WEM_TEXT_DOMAIN ); ?></label>
				<input type="datetime-local" id="wem_event_end_date" name="wem_event_end_date"
					value="<?php echo esc_attr( $fmt_end ); ?>" style="width:100%;" />
			</p>

			<p>
				<label for="wem_location" style="display:block; font-weight:bold; margin-bottom:5px;"><?php esc_html_e( 'Location / Venue', WEM_TEXT_DOMAIN ); ?></label>
				<input type="text" id="wem_location" name="wem_location"
					value="<?php echo esc_attr( $location ); ?>" style="width:100%;"
					placeholder="<?php esc_attr_e( 'e.g. Convention Center', WEM_TEXT_DOMAIN ); ?>" />
			</p>

			<p>
				<label for="wem_max_attendees" style="display:block; font-weight:bold; margin-bottom:5px;"><?php esc_html_e( 'Max Attendees', WEM_TEXT_DOMAIN ); ?></label>
				<input type="number" id="wem_max_attendees" name="wem_max_attendees"
					value="<?php echo esc_attr( $max ?: '0' ); ?>" min="0" style="width:100%;" />
				<span class="description"><?php esc_html_e( '0 = unlimited.', WEM_TEXT_DOMAIN ); ?></span>
			</p>

			<p>
				<label style="display:block; font-weight:700; margin-bottom:5px;"><?php _e( 'Organizer Logo', WEM_TEXT_DOMAIN ); ?></label>
				<input type="hidden" name="wem_organizer_logo" id="wem_organizer_logo" value="<?php echo esc_attr( get_post_meta( $post->ID, '_wem_organizer_logo', true ) ); ?>">
				<div id="wem-logo-preview" style="margin-bottom:10px;">
					<?php
					$logo_id = get_post_meta( $post->ID, '_wem_organizer_logo', true );
					if ( $logo_id ) {
						echo wp_get_attachment_image( $logo_id, 'thumbnail', false, array( 'style' => 'max-width:100px; height:auto; border-radius:8px; border:1px solid #ddd;' ) );
					}
					?>
				</div>
				<button type="button" class="button wem-upload-logo"><?php _e( 'Select Logo', WEM_TEXT_DOMAIN ); ?></button>
				<button type="button" class="button wem-remove-logo" style="<?php echo ! $logo_id ? 'display:none;' : ''; ?>"><?php _e( 'Remove', WEM_TEXT_DOMAIN ); ?></button>
			</p>

			<p>
				<label style="display:block; font-weight:700; margin-bottom:5px;"><?php _e( 'Organizer Name', WEM_TEXT_DOMAIN ); ?></label>
				<input type="text" name="wem_organizer" value="<?php echo esc_attr( get_post_meta( $post->ID, '_wem_organizer', true ) ); ?>" class="widefat">
			</p>

			<p>
				<label for="wem_website" style="display:block; font-weight:bold; margin-bottom:5px;"><?php esc_html_e( 'Event Website', WEM_TEXT_DOMAIN ); ?></label>
				<input type="url" id="wem_website" name="wem_website"
					value="<?php echo esc_attr( $website ); ?>" style="width:100%;"
					placeholder="https://" />
			</p>
		</div>
		<?php
	}

	public function save_meta( int $post_id ): void {
		// Basic guards.
		if ( ! isset( $_POST['wem_meta_nonce'] ) ) {
			return;
		}
		if ( ! wp_verify_nonce( sanitize_key( $_POST['wem_meta_nonce'] ), 'wem_save_event_meta' ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		// Sanitize and save each field.
		$fields = array(
			'wem_event_date'     => '_wem_event_date',
			'wem_event_end_date' => '_wem_event_end_date',
		);

		foreach ( $fields as $input => $meta_key ) {
			if ( isset( $_POST[ $input ] ) && '' !== $_POST[ $input ] ) {
				$ts = strtotime( sanitize_text_field( wp_unslash( $_POST[ $input ] ) ) );
				if ( $ts ) {
					update_post_meta( $post_id, $meta_key, gmdate( 'Y-m-d H:i:s', $ts ) );
				}
			} else {
				delete_post_meta( $post_id, $meta_key );
			}
		}

		if ( isset( $_POST['wem_location'] ) ) {
			update_post_meta( $post_id, '_wem_location', sanitize_text_field( wp_unslash( $_POST['wem_location'] ) ) );
		}

		if ( isset( $_POST['wem_max_attendees'] ) ) {
			update_post_meta( $post_id, '_wem_max_attendees', absint( $_POST['wem_max_attendees'] ) );
		}

		if ( isset( $_POST['wem_organizer'] ) ) {
			update_post_meta( $post_id, '_wem_organizer', sanitize_text_field( $_POST['wem_organizer'] ) );
		}

		if ( isset( $_POST['wem_organizer_logo'] ) ) {
			update_post_meta( $post_id, '_wem_organizer_logo', sanitize_text_field( $_POST['wem_organizer_logo'] ) );
		}

		if ( isset( $_POST['wem_website'] ) ) {
			update_post_meta( $post_id, '_wem_website', esc_url_raw( wp_unslash( $_POST['wem_website'] ) ) );
		}

		// Bust query cache whenever an event is saved.
		WEM_Cache::bust_event_cache( $post_id );
	}

	public function register( WEM_Loader $loader ): void {
		$loader->add_action( 'add_meta_boxes', $this, 'add_meta_boxes' );
		$loader->add_action( 'save_post_event', $this, 'save_meta' );
	}
}
