<?php
/**
 * PHPUnit bootstrap — loads WordPress test environment.
 *
 * Set WP_TESTS_DIR to your WordPress core test library path,
 * or run the install script in bin/install-wp-tests.sh first.
 *
 * @package WEM_Event_Manager
 */

$_tests_dir = getenv( 'WP_TESTS_DIR' ) ?: rtrim( sys_get_temp_dir(), '/\\' ) . '/wordpress-tests-lib';

if ( ! file_exists( $_tests_dir . '/includes/functions.php' ) ) {
	echo "Could not find $_tests_dir/includes/functions.php\n";
	echo "Run: bash bin/install-wp-tests.sh <db-name> <db-user> <db-pass> <db-host> latest\n";
	exit( 1 );
}

require_once $_tests_dir . '/includes/functions.php';

function _manually_load_plugin(): void {
	require dirname( __DIR__ ) . '/wem-event-manager.php';
}

tests_add_filter( 'muplugins_loaded', '_manually_load_plugin' );

require $_tests_dir . '/includes/bootstrap.php';
