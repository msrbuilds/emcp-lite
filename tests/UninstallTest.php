<?php
use PHPUnit\Framework\TestCase;

require_once EMCP_TOOLS_DIR . 'includes/class-lite-uninstall.php';

final class UninstallTest extends TestCase {
	protected function setUp(): void {
		emcp_lite_test_reset();
		EMCP_Tools_Optin_State::use_cipher( null, null );
		EMCP_Tools_Optin_State::$clock = null;
		EMCP_Lite_Uninstall::$other_edition = true;
		EMCP_Lite_Uninstall::$budget        = 30;
	}

	protected function tearDown(): void {
		EMCP_Lite_Uninstall::$other_edition = null;
	}

	private function store( string $state, string $key = 'key-1' ): void {
		$cred = array(
			'install_id' => 'inst-0123456789abcdef',
			'request_id' => 'req-0123456789abcdef',
			'issued_at'  => gmdate( 'c' ),
			'site_id'    => '' === $key ? '' : '11111111-1111-4111-8111-111111111111',
			'site_key'   => $key,
			'base'       => 'https://prod.example',
		);
		update_option( EMCP_Tools_Optin_State::OPTION, array_merge( EMCP_Tools_Optin_State::defaults(), array( 'state' => $state, 'credential' => EMCP_Tools_Optin_State::seal( $cred ) ) ) );
		update_option( 'emcp_tools_cloud_connection', 'shared' );
	}

	/** AT10: with another edition installed, Lite still deletes its record and its option. */
	public function test_at10_delete_runs_before_the_other_edition_guard(): void {
		$this->store( 'allowed' );
		emcp_lite_queue_http( emcp_lite_http_response( 200, array( 'ok' => true ) ) );
		EMCP_Lite_Uninstall::run();
		$calls = emcp_lite_t()['http_calls'];
		$this->assertCount( 1, $calls );
		$this->assertSame( 'delete', json_decode( $calls[0][1]['body'], true )['action'] );
		$this->assertArrayNotHasKey( EMCP_Tools_Optin_State::OPTION, emcp_lite_t()['options'] );
		$this->assertSame( 'shared', get_option( 'emcp_tools_cloud_connection' ), 'shared data stays' );
	}

	public function test_pending_and_cancelling_send_the_cancel(): void {
		foreach ( array( 'pending', 'cancelling' ) as $state ) {
			emcp_lite_test_reset();
			$this->store( $state, '' );
			emcp_lite_queue_http( emcp_lite_http_response( 200, array( 'ok' => true ) ) );
			EMCP_Lite_Uninstall::run();
			$this->assertStringEndsWith( '/api/lite/cancel', emcp_lite_t()['http_calls'][0][0] );
			$this->assertFalse( get_option( EMCP_Tools_Optin_State::OPTION ) );
		}
	}

	public function test_copy_and_unreachable_website_still_remove_the_option(): void {
		$this->store( 'allowed' );
		emcp_lite_t()['home_url'] = 'https://staging.example';
		EMCP_Lite_Uninstall::run();
		$this->assertSame( array(), emcp_lite_t()['http_calls'] );
		$this->assertFalse( get_option( EMCP_Tools_Optin_State::OPTION ) );

		emcp_lite_test_reset();
		$this->store( 'allowed' );
		EMCP_Lite_Uninstall::run(); // No queued response: unreachable.
		$this->assertCount( 1, emcp_lite_t()['http_calls'] );
		$this->assertFalse( get_option( EMCP_Tools_Optin_State::OPTION ) );
	}

	public function test_budget_stops_remote_calls(): void {
		$this->store( 'allowed' );
		EMCP_Lite_Uninstall::$budget = 0;
		EMCP_Lite_Uninstall::run();
		$this->assertSame( array(), emcp_lite_t()['http_calls'] );
		$this->assertFalse( get_option( EMCP_Tools_Optin_State::OPTION ) );
	}

	public function test_skipped_or_confirmed_sends_nothing(): void {
		update_option( EMCP_Tools_Optin_State::OPTION, array( 'state' => 'opted_out', 'deletion' => 'confirmed' ) );
		EMCP_Lite_Uninstall::run();
		$this->assertSame( array(), emcp_lite_t()['http_calls'] );
		$this->assertFalse( get_option( EMCP_Tools_Optin_State::OPTION ) );
	}

	/** 1.0.15: the OAuth sign-in events and the discovery file record go with the credentials. */
	public function test_oauth_diagnostics_and_discovery_record_are_removed(): void {
		update_option( 'emcp_tools_oauth_events', array( array( 'kind' => 'register' ) ) );
		update_option( 'emcp_tools_oauth_events_signin', array( array( 'kind' => 'authorize' ) ) );
		$rel  = '.well-known/oauth-protected-resource/wp-json/mcp/emcp-tools-server';
		$file = rtrim( ABSPATH, '/' ) . '/' . $rel;
		@mkdir( dirname( $file ), 0777, true );
		file_put_contents( $file, '{}' );
		update_option( 'emcp_tools_static_discovery', array( 'issuer' => 'https://site.example/wp-json/emcp-tools/oauth/v1', 'files' => array( $rel => hash( 'sha256', '{}' ) ) ) );
		update_option( 'emcp_tools_cloud_connection', 'kept' );
		EMCP_Lite_Uninstall::remove_oauth_extras();
		$this->assertFalse( get_option( 'emcp_tools_oauth_events' ) );
		$this->assertFalse( get_option( 'emcp_tools_oauth_events_signin' ) );
		$this->assertFalse( get_option( 'emcp_tools_static_discovery' ) );
		$this->assertFileDoesNotExist( $file );
		$this->assertDirectoryDoesNotExist( rtrim( ABSPATH, '/' ) . '/.well-known' );
	}
}
