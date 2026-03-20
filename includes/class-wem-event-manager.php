<?php
/**
 * The core plugin class.
 *
 * Coordinates all sub-components by wiring them into the loader
 * and then running the loader. This mirrors the structure produced
 * by the WP-CLI plugin scaffold.
 *
 * @package WEM_Event_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WEM_Event_Manager {

	private WEM_Loader $loader;
	private string     $plugin_name;
	private string     $version;

	public function __construct() {
		$this->plugin_name = 'wem-event-manager';
		$this->version     = WEM_VERSION;

		$this->loader = new WEM_Loader();
	}

	private function set_locale(): void {
		( new WEM_I18n() )->register( $this->loader );
	}

	private function define_admin_hooks(): void {
		( new WEM_Admin() )->register( $this->loader );
		( new WEM_Settings() )->register( $this->loader );
		( new WEM_Meta_Boxes() )->register( $this->loader );
		( new WEM_Admin_Columns() )->register( $this->loader );
	}

	private function define_public_hooks(): void {
		( new WEM_Public() )->register( $this->loader );
		( new WEM_Shortcodes() )->register( $this->loader );
		( new WEM_RSVP() )->register( $this->loader );
		( new WEM_Notifications() )->register( $this->loader );
		( new WEM_REST_API() )->register( $this->loader );
	}

	private function define_post_type_hooks(): void {
		( new WEM_Post_Types() )->register( $this->loader );
	}

	public function run(): void {
		$this->set_locale();
		$this->define_post_type_hooks();
		$this->define_admin_hooks();
		$this->define_public_hooks();

		$this->loader->run();
	}

	public function get_plugin_name(): string {
		return $this->plugin_name;
	}

	public function get_version(): string {
		return $this->version;
	}

	public function get_loader(): WEM_Loader {
		return $this->loader;
	}
}
