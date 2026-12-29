<?php
/**
 * Plugin Name: EMCP Lite opt-in smoke helper (temporary)
 * Description: Records every outbound request to the Lite API and can simulate an outage. Remove after testing.
 */

add_filter(
	'pre_http_request',
	function ( $pre, $args, $url ) {
		if ( false === strpos( (string) $url, '/api/lite/' ) ) {
			return $pre;
		}
		$log = (array) get_option( 'emcp_smoke_http_log', array() );
		$log[] = array(
			'url'      => $url,
			'ua'       => $args['user-agent'] ?? '',
			'headers'  => $args['headers'] ?? array(),
			'blocking' => $args['blocking'] ?? true,
			'timeout'  => $args['timeout'] ?? null,
			'body'     => $args['body'] ?? '',
			'blocked'  => (bool) get_option( 'emcp_smoke_block' ),
		);
		update_option( 'emcp_smoke_http_log', array_slice( $log, -50 ), false );
		if ( get_option( 'emcp_smoke_block' ) ) {
			return new WP_Error( 'http_request_failed', 'Blocked by the smoke helper (simulated outage).' );
		}
		return $pre;
	},
	1,
	3
);

// Simulate a staging copy's address where wp-config pins WP_HOME (search-replace cannot change it).
add_filter(
	'home_url',
	function ( $url ) {
		$copy = (string) get_option( 'emcp_smoke_home' );
		return '' === $copy ? $url : preg_replace( '#^https?://[^/]+#', $copy, (string) $url );
	},
	1
);
