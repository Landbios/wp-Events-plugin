<?php
/**
 * Public-facing logic for the plugin.
 *
 * Handles enqueuing of CSS and JS on the frontend, and injects
 * custom CSS variables based on plugin settings.
 *
 * @package WEM_Event_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WEM_Public {

	public function register( WEM_Loader $loader ): void {
		$loader->add_action( 'wp_enqueue_scripts', $this, 'enqueue_styles' );
		$loader->add_action( 'wp_enqueue_scripts', $this, 'enqueue_scripts' );
		$loader->add_action( 'wp_head',            $this, 'inject_custom_css', 100 );
	}

	public function enqueue_styles(): void {
		wp_enqueue_style(
			'wem-public-css',
			WEM_PLUGIN_URL . 'public/css/wem-public.css',
			array(),
			WEM_VERSION
		);
	}

	public function enqueue_scripts(): void {
		wp_enqueue_script(
			'wem-public-js',
			WEM_PLUGIN_URL . 'public/js/wem-public.js',
			array( 'jquery' ),
			WEM_VERSION,
			true
		);

		wp_localize_script( 'wem-public-js', 'wemData', array(
			'ajax_url' => admin_url( 'admin-ajax.php' ),
			'nonce'    => wp_create_nonce( 'wem_rsvp_nonce' ),
			'i18n'     => array(
				'sending' => __( 'Sending...', WEM_TEXT_DOMAIN ),
				'success' => __( 'Your RSVP was confirmed!', WEM_TEXT_DOMAIN ),
				'error'   => __( 'Something went wrong. Please try again.', WEM_TEXT_DOMAIN ),
				'full'    => __( 'Sorry, this event is at full capacity.', WEM_TEXT_DOMAIN ),
			),
		) );
	}

	/**
	 * Inject dynamic CSS based on settings.
	 */
	public function inject_custom_css(): void {
		$primary = get_option( 'wem_primary_color', '#1a56db' );
		$accent  = get_option( 'wem_accent_color',  '#22c55e' );

		echo '<style id="wem-custom-vars">
			:root {
				--wem-primary: ' . esc_attr( $primary ) . ';
				--wem-accent:  ' . esc_attr( $accent ) . ';
			}
		</style>';
	}
}
