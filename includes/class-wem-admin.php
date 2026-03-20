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

		wp_enqueue_media();

		wp_enqueue_style(
			'wem-admin-css',
			WEM_PLUGIN_URL . 'admin/css/wem-admin.css',
			array(),
			WEM_VERSION
		);

		wp_enqueue_script(
			'wem-admin-js',
			WEM_PLUGIN_URL . 'admin/js/wem-admin.js',
			array( 'jquery' ),
			WEM_VERSION,
			true
		);

		// Gutenberg Block
		wp_enqueue_script(
			'wem-block-js',
			WEM_PLUGIN_URL . 'admin/js/block-event-list.js',
			array( 'wp-blocks', 'wp-element', 'wp-editor', 'wp-components', 'wp-i18n' ),
			WEM_VERSION,
			true
		);
	}

	public function register_blocks(): void {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}

		register_block_type( 'wem/event-list', array(
			'render_callback' => array( $this, 'render_block' ),
			'attributes'      => array(
				'layout'     => array( 'type' => 'string', 'default' => 'list' ),
				'limit'      => array( 'type' => 'number', 'default' => 5 ),
				'event_type' => array( 'type' => 'string', 'default' => '' ),
			),
		) );
	}

	/**
	 * Render the block by reusing the shortcode logic.
	 */
	public function render_block( $attributes ): string {
		$shortcode = new WEM_Shortcodes();
		return $shortcode->render_event_list( $attributes );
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
		$loader->add_action( 'init',                  $this, 'register_blocks' );
		$loader->add_filter( 'single_template',       $this, 'single_template' );
		$loader->add_filter( 'archive_template',      $this, 'archive_template' );
	}
}
