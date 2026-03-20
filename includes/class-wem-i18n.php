<?php
/**
 * Loads the plugin text domain for translations.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WEM_I18n {

	public function load_plugin_textdomain(): void {
		load_plugin_textdomain(
			WEM_TEXT_DOMAIN,
			false,
			dirname( plugin_basename( WEM_PLUGIN_FILE ) ) . '/languages/'
		);
	}

	public function register( WEM_Loader $loader ): void {
		$loader->add_action( 'plugins_loaded', $this, 'load_plugin_textdomain' );
	}
}
