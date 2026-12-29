<?php
/**
 * Live acceptance harness for the Lite opt-in, run inside a disposable site:
 *   wp eval-file optin-smoke.php <phase> --user=1
 * with EMCP_LITE_OPTIN_API pointing at the website under test (wp-config).
 *
 * Phases print one JSON line each so a driver can assert on them.
 */

$phase = $args[0] ?? 'state';
$out   = array( 'phase' => $phase );

// Every admin action runs the real handler without exiting the process.
EMCP_Tools_Optin_Screen::$exit = false;
$GLOBALS['pagenow']           = 'admin.php';
if ( ! defined( 'WP_ADMIN' ) ) {
	define( 'WP_ADMIN', true );
}

function emcp_smoke_post( string $action, string $method, string $class = 'EMCP_Tools_Optin_Screen' ) {
	$_REQUEST['_wpnonce'] = wp_create_nonce( $action );
	$t                    = microtime( true );
	$class::$method();
	return round( microtime( true ) - $t, 2 );
}

function emcp_smoke_state(): array {
	$s    = EMCP_Tools_Optin_State::read();
	$cred = EMCP_Tools_Optin_State::credential( $s );
	return array(
		'state'      => EMCP_Tools_Optin_State::effective( $s ),
		'raw'        => $s['state'],
		'deletion'   => $s['deletion'],
		'after'      => $s['after'],
		'error'      => $s['error'],
		'verified'   => $s['verified'],
		'confirmed'  => $s['email_confirmed'],
		'site_id'    => $cred['site_id'] ?? null,
		'has_key'    => ! empty( $cred['site_key'] ),
		'install_id' => $cred['install_id'] ?? null,
		'request_id' => $cred['request_id'] ?? null,
		'version'    => $s['version'],
		'retry_at'   => $s['retry_at'],
		'line'       => EMCP_Tools_Data_Sharing_Screen::status_line( $s ),
	);
}

switch ( $phase ) {
	case 'allow':
		$out['seconds'] = emcp_smoke_post( 'emcp_lite_optin_allow', 'handle_allow' );
		break;
	case 'retry':
		$out['seconds'] = emcp_smoke_post( 'emcp_lite_optin_retry', 'handle_retry' );
		break;
	case 'skip':
		$out['seconds'] = emcp_smoke_post( 'emcp_lite_optin_skip', 'handle_skip' );
		break;
	case 'off':
		$out['seconds'] = emcp_smoke_post( 'emcp_lite_sharing_off', 'handle_sharing_off', 'EMCP_Tools_Data_Sharing_Screen' );
		break;
	case 'on':
		$out['seconds'] = emcp_smoke_post( 'emcp_lite_sharing_on', 'handle_sharing_on', 'EMCP_Tools_Data_Sharing_Screen' );
		break;
	case 'connect-copy':
		$out['seconds'] = emcp_smoke_post( 'emcp_lite_connect_copy', 'handle_connect_copy', 'EMCP_Tools_Data_Sharing_Screen' );
		break;
	case 'status':
		EMCP_Tools_Data_Sharing_Screen::check_status();
		break;
	case 'maintenance':
		// Run one eligible admin visit, optionally pretending time has moved on.
		if ( isset( $args[1] ) ) {
			EMCP_Tools_Optin_State::$clock = function () use ( $args ) {
				return time() + (int) $args[1];
			};
		}
		if ( isset( $args[2] ) ) {
			$GLOBALS['pagenow']  = 'plugins.php';
			$_REQUEST['action'] = $args[2];
		}
		$t = microtime( true );
		EMCP_Tools_Optin_Maintenance::run();
		$out['seconds'] = round( microtime( true ) - $t, 2 );
		break;
	case 'age-pending':
		// Make the pending request look 8 days old (AT22) by re-sealing its issued_at.
		EMCP_Tools_Optin_State::transition(
			function ( $s ) {
				$cred              = EMCP_Tools_Optin_State::credential( $s );
				$cred['issued_at'] = gmdate( 'c', time() - 8 * DAY_IN_SECONDS );
				$s['credential']   = EMCP_Tools_Optin_State::seal( $cred );
				$s['attempt_at']   = 0;
				$s['retry_at']     = 0;
				return $s;
			}
		);
		break;
	case 'mark':
		EMCP_Tools_Optin_Inventory::mark_changed();
		break;
	case 'reset':
		delete_option( EMCP_Tools_Optin_State::OPTION );
		break;
	case 'feedback':
		$body          = EMCP_Tools_Deactivation_Feedback::build_body( array( 'reason' => $args[1] ?? 'other', 'comment' => 'smoke' ), false );
		$out['linked'] = isset( $body['site_id'] );
		$t             = microtime( true );
		EMCP_Tools_Optin_Client::feedback( $body );
		$out['seconds'] = round( microtime( true ) - $t, 2 );
		break;
}

$out['after'] = emcp_smoke_state();
echo wp_json_encode( $out ) . "\n";
