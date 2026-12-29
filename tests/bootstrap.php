<?php
/**
 * Standalone PHPUnit bootstrap for EMCP Lite's unit tests.
 *
 * A small in-memory WordPress stub layer (tests/support/wp-stubs.php) plus the
 * classes under test. Reset the fixture with emcp_lite_test_reset() in setUp().
 *
 * @package EMCP_Tools
 */

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', sys_get_temp_dir() . '/wordpress/' );
}
if ( ! defined( 'EMCP_TOOLS_DIR' ) ) {
	define( 'EMCP_TOOLS_DIR', dirname( __DIR__ ) . '/' );
}
if ( ! defined( 'EMCP_TOOLS_URL' ) ) {
	define( 'EMCP_TOOLS_URL', 'https://prod.example/wp-content/plugins/emcp-lite/' );
}
if ( ! defined( 'EMCP_TOOLS_VERSION' ) ) {
	define( 'EMCP_TOOLS_VERSION', '1.0.15' );
}
if ( ! defined( 'AUTH_KEY' ) ) {
	define( 'AUTH_KEY', 'test-auth-key' );
	define( 'SECURE_AUTH_KEY', 'test-secure-auth-key' );
}

if ( ! defined( 'DAY_IN_SECONDS' ) ) {
	define( 'DAY_IN_SECONDS', 86400 );
	define( 'MINUTE_IN_SECONDS', 60 );
	define( 'HOUR_IN_SECONDS', 3600 );
}

require __DIR__ . '/support/wp-stubs.php';

require EMCP_TOOLS_DIR . 'includes/class-secret.php';
require EMCP_TOOLS_DIR . 'includes/class-lease.php';
require EMCP_TOOLS_DIR . 'includes/class-version-gate.php';

foreach ( glob( EMCP_TOOLS_DIR . 'includes/optin/class-*.php' ) ?: array() as $emcp_lite_file ) {
	require_once $emcp_lite_file;
}

emcp_lite_test_reset();
