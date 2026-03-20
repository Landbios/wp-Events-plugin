<?php
/**
 * Plugin Settings Page.
 *
 * Provides a settings menu under Events > Settings to allow
 * customizing the plugin's behavior and appearance.
 *
 * @package WEM_Event_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WEM_Settings {

	public function register( WEM_Loader $loader ): void {
		$loader->add_action( 'admin_menu', $this, 'add_settings_page' );
		$loader->add_action( 'admin_init', $this, 'register_settings' );
	}

	public function add_settings_page(): void {
		add_submenu_page(
			'edit.php?post_type=event',
			__( 'Plugin Settings', WEM_TEXT_DOMAIN ),
			__( 'Settings', WEM_TEXT_DOMAIN ),
			'manage_options',
			'wem-settings',
			array( $this, 'render_settings_page' )
		);
	}

	public function register_settings(): void {
		register_setting( 'wem_settings_group', 'wem_primary_color', array(
			'type'              => 'string',
			'sanitize_callback' => 'sanitize_hex_color',
			'default'           => '#1a56db',
		) );

		register_setting( 'wem_settings_group', 'wem_accent_color', array(
			'type'              => 'string',
			'sanitize_callback' => 'sanitize_hex_color',
			'default'           => '#22c55e',
		) );

		register_setting( 'wem_settings_group', 'wem_archive_layout', array(
			'type'              => 'string',
			'sanitize_callback' => 'sanitize_text_field',
			'default'           => 'list',
		) );
	}

	public function render_settings_page(): void {
		?>
		<div class="wrap wem-settings-wrap">
			<h1><?php _e( 'WP Event Manager Settings', WEM_TEXT_DOMAIN ); ?></h1>
			<form method="post" action="options.php" style="background:#fff; padding:20px; border:1px solid #ccd0d4; margin-top:20px; max-width:600px;">
				<?php
				settings_fields( 'wem_settings_group' );
				do_settings_sections( 'wem_settings_group' );
				?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="wem_primary_color"><?php _e( 'Primary Brand Color', WEM_TEXT_DOMAIN ); ?></label></th>
						<td>
							<input name="wem_primary_color" type="color" id="wem_primary_color" value="<?php echo esc_attr( get_option( 'wem_primary_color', '#1a56db' ) ); ?>" class="regular-text">
							<p class="description"><?php _e( 'Used for buttons, links, and high-impact elements.', WEM_TEXT_DOMAIN ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="wem_accent_color"><?php _e( 'Accent Color', WEM_TEXT_DOMAIN ); ?></label></th>
						<td>
							<input name="wem_accent_color" type="color" id="wem_accent_color" value="<?php echo esc_attr( get_option( 'wem_accent_color', '#22c55e' ) ); ?>" class="regular-text">
							<p class="description"><?php _e( 'Used for badges and status indicators.', WEM_TEXT_DOMAIN ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="wem_archive_layout"><?php _e( 'Default Archive Layout', WEM_TEXT_DOMAIN ); ?></label></th>
						<td>
							<select name="wem_archive_layout" id="wem_archive_layout">
								<option value="list" <?php selected( get_option( 'wem_archive_layout' ), 'list' ); ?>><?php _e( 'Horizontal List (Premium)', WEM_TEXT_DOMAIN ); ?></option>
								<option value="grid" <?php selected( get_option( 'wem_archive_layout' ), 'grid' ); ?>><?php _e( 'Grid Cards', WEM_TEXT_DOMAIN ); ?></option>
							</select>
							<p class="description"><?php _e( 'Choose the default visual style for the main event listing page.', WEM_TEXT_DOMAIN ); ?></p>
						</td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}
}
