<?php
/**
 * Handles plugin activation and deactivation routines.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WEM_Activator {

	public static function activate(): void {
		self::create_rsvp_table();
		self::init_defaults();

		// The CPT and taxonomy are normally registered on 'init', which has
		// already passed by the time activation runs. We call register_post_type()
		// and register_taxonomy() directly here so the rewrite rules exist before
		// we flush — otherwise the /events/ URL returns 404 until the admin visits
		// Settings > Permalinks manually.
		( new WEM_Post_Types() )->register_post_type();
		( new WEM_Post_Types() )->register_taxonomy();

		flush_rewrite_rules();
	}

	public static function deactivate(): void {
		flush_rewrite_rules();
	}

	private static function create_rsvp_table(): void {
		global $wpdb;

		$table   = $wpdb->prefix . 'wem_rsvp';
		$charset = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE IF NOT EXISTS {$table} (
			id            BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			event_id      BIGINT(20) UNSIGNED NOT NULL,
			name          VARCHAR(150)        NOT NULL,
			email         VARCHAR(200)        NOT NULL,
			user_id       BIGINT(20) UNSIGNED         DEFAULT NULL,
			status        ENUM('confirmed','waitlist','cancelled') NOT NULL DEFAULT 'confirmed',
			accepted_tos  TINYINT(1)          NOT NULL DEFAULT 0,
			receive_email TINYINT(1)          NOT NULL DEFAULT 1,
			token         VARCHAR(64)         NOT NULL DEFAULT '',
			created_at    DATETIME            NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			KEY event_id  (event_id),
			KEY email     (email),
			KEY token     (token)
		) {$charset};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );

		update_option( 'wem_db_version', WEM_VERSION );
	}
	private static function init_defaults(): void {
		add_option( 'wem_primary_color',  '#1a56db' );
		add_option( 'wem_accent_color',   '#22c55e' );
		add_option( 'wem_archive_layout', 'list' );
	}
}
