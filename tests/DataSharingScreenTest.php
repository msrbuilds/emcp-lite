<?php
use PHPUnit\Framework\TestCase;

final class DataSharingScreenTest extends TestCase {
	const NOW = 1_800_000_000;

	protected function setUp(): void {
		emcp_lite_test_reset();
		EMCP_Tools_Optin_State::use_cipher( null, null );
		EMCP_Tools_Optin_State::$lease_retries = 2;
		EMCP_Tools_Optin_State::$lease_wait_us = 0;
		EMCP_Tools_Optin_State::$clock         = fn() => self::NOW;
		EMCP_Tools_Optin_Screen::$exit         = false;
		EMCP_Tools_Optin_Inventory::reset_request();
	}

	private function store( array $state, array $cred = array(), string $base = 'https://prod.example' ): void {
		$cred  = array_merge(
			array(
				'install_id' => 'inst-0123456789abcdef',
				'request_id' => 'req-0123456789abcdef',
				'issued_at'  => gmdate( 'c', self::NOW - 3600 ),
				'site_id'    => '11111111-1111-4111-8111-111111111111',
				'site_key'   => 'key-1',
				'base'       => $base,
			),
			$cred
		);
		$state = array_merge( EMCP_Tools_Optin_State::defaults(), array( 'credential' => EMCP_Tools_Optin_State::seal( $cred ), 'version' => 1 ), $state );
		update_option( EMCP_Tools_Optin_State::OPTION, $state );
	}

	private function post( string $action ): void {
		$_REQUEST = array( '_wpnonce' => 'nonce-' . $action );
		$method   = 'handle_' . str_replace( 'emcp_lite_', '', $action );
		EMCP_Tools_Data_Sharing_Screen::$method();
	}

	private function calls(): array {
		return emcp_lite_t()['http_calls'];
	}

	private function body( int $i ): array {
		return json_decode( $this->calls()[ $i ][1]['body'], true );
	}

	private function line( array $state ): string {
		return EMCP_Tools_Data_Sharing_Screen::status_line( array_merge( EMCP_Tools_Optin_State::defaults(), $state ) );
	}

	public function test_every_state_has_a_plain_words_line(): void {
		$this->assertStringContainsString( 'Sharing on', $this->line( array( 'state' => 'allowed', 'email_confirmed' => true ) ) );
		$this->assertStringContainsString( 'Confirmed', $this->line( array( 'state' => 'allowed', 'email_confirmed' => true ) ) );
		$this->assertStringContainsString( 'Waiting for email confirmation', $this->line( array( 'state' => 'allowed', 'email_confirmed' => false ) ) );
		$this->assertStringContainsString( 'Waiting for emcptools.com', $this->line( array( 'state' => 'pending' ) ) );
		$this->assertStringContainsString( 'Cancelling', $this->line( array( 'state' => 'cancelling' ) ) );
		$this->assertStringContainsString( 'Not sharing', $this->line( array( 'state' => 'skipped' ) ) );
		$this->assertStringContainsString( 'Deletion pending', $this->line( array( 'state' => 'opted_out', 'deletion' => 'pending' ) ) );
		$this->assertStringContainsString( 'Deletion confirmed', $this->line( array( 'state' => 'opted_out', 'deletion' => 'confirmed' ) ) );
		$this->assertStringContainsString( 'newer connection', $this->line( array( 'state' => 'opted_out', 'deletion' => 'retired' ) ) );
		$this->assertStringContainsString( 'no longer has a record', $this->line( array( 'state' => 'expired' ) ) );
		$this->assertStringContainsString( 'no longer accepted', $this->line( array( 'state' => 'revoked' ) ) );

		$this->store( array( 'state' => 'allowed' ), array(), 'https://prod.example' );
		emcp_lite_t()['home_url'] = 'https://staging.example';
		$this->assertStringContainsString( 'copy of https://prod.example', EMCP_Tools_Data_Sharing_Screen::status_line( EMCP_Tools_Optin_State::read() ) );
	}

	/** AT16: an unconfirmed email is checked when the screen opens, at most once a minute. */
	public function test_at16_status_checked_at_most_once_a_minute(): void {
		$this->store( array( 'state' => 'allowed', 'email_confirmed' => false, 'status_checked_at' => self::NOW - 120 ) );
		emcp_lite_queue_http( emcp_lite_http_response( 200, array( 'ok' => true, 'email_confirmed' => true ) ) );
		EMCP_Tools_Data_Sharing_Screen::check_status();
		$this->assertSame( 'status', $this->body( 0 )['action'] );
		$this->assertSame( 3, $this->calls()[0][1]['timeout'] );
		$s = EMCP_Tools_Optin_State::read();
		$this->assertTrue( $s['email_confirmed'] );
		$this->assertSame( self::NOW, $s['status_checked_at'] );

		emcp_lite_test_reset();
		$this->store( array( 'state' => 'allowed', 'email_confirmed' => false, 'status_checked_at' => self::NOW - 30 ) );
		EMCP_Tools_Data_Sharing_Screen::check_status();
		$this->assertSame( array(), $this->calls() );

		emcp_lite_test_reset();
		$this->store( array( 'state' => 'allowed', 'email_confirmed' => true ) );
		EMCP_Tools_Data_Sharing_Screen::check_status();
		$this->assertSame( array(), $this->calls() );
	}

	public function test_resend_asks_for_a_new_link(): void {
		$this->store( array( 'state' => 'allowed', 'email_confirmed' => false ) );
		emcp_lite_queue_http( emcp_lite_http_response( 200, array( 'ok' => true, 'email_confirmed' => false ) ) );
		$this->post( 'emcp_lite_resend' );
		$this->assertSame( 'resend', $this->body( 0 )['action'] );
		$this->assertSame( 'resent', EMCP_Tools_Optin_State::read()['error'] );
	}

	public function test_sharing_off_stops_at_once_and_deletes(): void {
		$this->store( array( 'state' => 'allowed' ) );
		emcp_lite_queue_http( emcp_lite_http_response( 200, array( 'ok' => true ) ) );
		$this->post( 'emcp_lite_sharing_off' );
		$s = EMCP_Tools_Optin_State::read();
		$this->assertSame( 'opted_out', $s['state'] );
		$this->assertSame( 'confirmed', $s['deletion'] );
		$this->assertSame( 'delete', $this->body( 0 )['action'] );
	}

	public function test_sharing_on_starts_a_fresh_optin_and_waits_for_a_pending_delete(): void {
		$this->store( array( 'state' => 'opted_out', 'deletion' => 'pending' ) );
		$this->post( 'emcp_lite_sharing_on' );
		$this->assertSame( array(), $this->calls() );
		$this->assertSame( 'opted_out', EMCP_Tools_Optin_State::read()['state'] );

		emcp_lite_test_reset();
		update_option( EMCP_Tools_Optin_State::OPTION, array( 'state' => 'opted_out', 'deletion' => 'confirmed', 'version' => 3 ) );
		emcp_lite_queue_http( emcp_lite_http_response( 200, array( 'site_id' => '33333333-3333-4333-8333-333333333333', 'site_key' => 'k-2', 'verified' => true ) ) );
		$this->post( 'emcp_lite_sharing_on' );
		$this->assertStringEndsWith( '/api/lite/optin', $this->calls()[0][0] );
		$this->assertSame( 'allowed', EMCP_Tools_Optin_State::read()['state'] );
	}

	public function test_reconnect_keeps_the_install_and_presents_the_key(): void {
		$this->store( array( 'state' => 'revoked' ) );
		$this->post( 'emcp_lite_reconnect' ); // Website down: stays pending.
		$b = $this->body( 0 );
		$this->assertSame( 'inst-0123456789abcdef', $b['install_id'] );
		$this->assertSame( 'key-1', $b['site_key'] );
		$this->assertNotSame( 'req-0123456789abcdef', $b['request_id'] );
		$this->assertSame( 'pending', EMCP_Tools_Optin_State::read()['state'] );
	}

	public function test_connect_copy_uses_a_new_install_and_never_the_copied_key(): void {
		$this->store( array( 'state' => 'allowed' ) );
		emcp_lite_t()['home_url'] = 'https://staging.example';
		$this->post( 'emcp_lite_connect_copy' );
		$b = $this->body( 0 );
		$this->assertNotSame( 'inst-0123456789abcdef', $b['install_id'] );
		$this->assertArrayNotHasKey( 'site_key', $b );
		$this->assertSame( 'https://staging.example', $b['site_url'] );
	}

	public function test_actions_check_nonce_and_capability(): void {
		foreach ( array( 'emcp_lite_sharing_off', 'emcp_lite_sharing_on', 'emcp_lite_reconnect', 'emcp_lite_connect_copy', 'emcp_lite_resend' ) as $action ) {
			emcp_lite_test_reset();
			$this->store( array( 'state' => 'allowed', 'email_confirmed' => false ) );
			$_REQUEST = array( '_wpnonce' => 'nonce-other' );
			try {
				EMCP_Tools_Data_Sharing_Screen::{ 'handle_' . str_replace( 'emcp_lite_', '', $action ) }();
				$this->fail( 'wrong nonce accepted: ' . $action );
			} catch ( EMCP_Lite_Test_Die $e ) {
				$this->assertSame( array(), $this->calls() );
			}
			emcp_lite_t()['caps'] = array();
			try {
				$this->post( $action );
				$this->fail( 'non-admin accepted: ' . $action );
			} catch ( EMCP_Lite_Test_Die $e ) {
				$this->assertSame( array(), $this->calls() );
			}
		}
	}

	public function test_screen_renders_the_switch_and_collected_list(): void {
		$this->store( array( 'state' => 'allowed', 'email_confirmed' => true, 'last_sent_at' => self::NOW - 60 ) );
		ob_start();
		EMCP_Tools_Data_Sharing_Screen::render();
		$html = (string) ob_get_clean();
		$this->assertStringContainsString( 'Share site details with EMCP', $html );
		$this->assertStringContainsString( 'value="emcp_lite_sharing_off"', $html );
		$this->assertStringContainsString( 'What we collect', $html );
		$this->assertStringContainsString( 'Last sent', $html );
	}

	/** A status answer is applied only if nothing changed while it was in flight. */
	public function test_stale_status_answer_does_not_overwrite_a_newer_state(): void {
		$this->store( array( 'state' => 'allowed', 'email_confirmed' => false, 'status_checked_at' => 0 ) );
		add_filter(
			'emcp_lite_test_before_http',
			function () {
				EMCP_Tools_Optin_State::transition(
					function ( $s ) {
						$s['email_confirmed'] = true;
						return $s;
					}
				);
			}
		);
		emcp_lite_queue_http( emcp_lite_http_response( 200, array( 'ok' => true, 'email_confirmed' => false ) ) );
		EMCP_Tools_Data_Sharing_Screen::check_status();
		$this->assertTrue( EMCP_Tools_Optin_State::read()['email_confirmed'] );
	}
}
