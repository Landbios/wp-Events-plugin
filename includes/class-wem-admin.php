<?php
/**
 * Handles admin-side asset enqueuing and template loading.
 *
 * Template loading: WordPress resolves templates from the active theme first.
 * If no theme template exists for 'event' CPT, we fall back to our own files.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WEM_Admin {

	public function enqueue_assets( string $hook ): void {
		$screen = get_current_screen();
		if ( ! $screen || 'event' !== $screen->post_type ) {
			return;
		}

		wp_enqueue_style(
			'wem-admin-css',
			WEM_PLUGIN_URL . 'admin/css/wem-admin.css',
			array(),
			WEM_VERSION
		);

		wp_enqueue_script(
			'wem-admin-js',
			WEM_PLUGIN_URL . 'admin/js/wem-admin.js',
			array(),
			WEM_VERSION,
			true
		);
	}

	/**
	 * Overrides the single-event template if the theme does not provide one.
	 */
	public function single_template( string $template ): string {
		if ( is_singular( 'event' ) ) {
			$theme_file  = locate_template( array( 'single-event.php' ) );
			$plugin_file = WEM_PLUGIN_DIR . 'templates/single-event.php';
			if ( ! $theme_file && file_exists( $plugin_file ) ) {
				return $plugin_file;
			}
		}
		return $template;
	}

	/**
	 * Overrides the event archive template if the theme does not provide one.
	 */
	public function archive_template( string $template ): string {
		if ( is_post_type_archive( 'event' ) ) {
			$theme_file  = locate_template( array( 'archive-event.php' ) );
			$plugin_file = WEM_PLUGIN_DIR . 'templates/archive-event.php';
			if ( ! $theme_file && file_exists( $plugin_file ) ) {
				return $plugin_file;
			}
		}
		return $template;
	}

	public function register( WEM_Loader $loader ): void {
		$loader->add_action( 'admin_enqueue_scripts', $this, 'enqueue_assets' );
		$loader->add_filter( 'single_template',       $this, 'single_template' );
		$loader->add_filter( 'archive_template',      $this, 'archive_template' );
	}
}
