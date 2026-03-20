<?php
/**
 * Plugin Name:       WP Event Manager
 * Plugin URI:        https://github.com/Landbios/wp-Events-plugin
 * Description:       A full-featured event management plugin with CPT, RSVP, notifications, REST API, and more.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      8.0
 * Author:            Landbios
 * Author URI:        https://github.com/Landbios
 * License:           GPL-2.0+
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.txt
 * Text Domain:       wem-event-manager
 * Domain Path:       /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WEM_VERSION',     '1.0.0' );
define( 'WEM_PLUGIN_FILE', __FILE__ );
define( 'WEM_PLUGIN_DIR',  plugin_dir_path( __FILE__ ) );
define( 'WEM_PLUGIN_URL',  plugin_dir_url( __FILE__ ) );
define( 'WEM_TEXT_DOMAIN', 'wem-event-manager' );

require_once WEM_PLUGIN_DIR . 'includes/class-wem-loader.php';
require_once WEM_PLUGIN_DIR . 'includes/class-wem-event-manager.php';
require_once WEM_PLUGIN_DIR . 'includes/class-wem-activator.php';
require_once WEM_PLUGIN_DIR . 'includes/class-wem-i18n.php';
require_once WEM_PLUGIN_DIR . 'includes/class-wem-post-types.php';
require_once WEM_PLUGIN_DIR . 'includes/class-wem-meta-boxes.php';
require_once WEM_PLUGIN_DIR . 'includes/class-wem-admin-columns.php';
require_once WEM_PLUGIN_DIR . 'includes/class-wem-cache.php';
require_once WEM_PLUGIN_DIR . 'includes/class-wem-shortcodes.php';
require_once WEM_PLUGIN_DIR . 'includes/class-wem-rsvp.php';
require_once WEM_PLUGIN_DIR . 'includes/class-wem-notifications.php';
require_once WEM_PLUGIN_DIR . 'includes/class-wem-admin.php';
require_once WEM_PLUGIN_DIR . 'includes/class-wem-public.php';
require_once WEM_PLUGIN_DIR . 'includes/class-wem-settings.php';
require_once WEM_PLUGIN_DIR . 'includes/class-wem-rest-api.php';

register_activation_hook( WEM_PLUGIN_FILE,   array( 'WEM_Activator', 'activate' ) );
register_deactivation_hook( WEM_PLUGIN_FILE, array( 'WEM_Activator', 'deactivate' ) );

function wem_run(): WEM_Event_Manager {
	$plugin = new WEM_Event_Manager();
	$plugin->run();
	return $plugin;
}

wem_run();
