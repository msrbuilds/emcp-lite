<?php
use PHPUnit\Framework\TestCase;

final class OptinScreenTest extends TestCase {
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

	private function post( string $action ): void {
		$_REQUEST = array( '_wpnonce' => 'nonce-' . $action );
		$_POST    = $_REQUEST;
		$method   = array(
			'emcp_lite_optin_allow' => 'handle_allow',
			'emcp_lite_optin_skip'  => 'handle_skip',
			'emcp_lite_optin_retry' => 'handle_retry',
		)[ $action ];
		EMCP_Tools_Optin_Screen::$method();
	}

	private function calls(): array {
		return emcp_lite_t()['http_calls'];
	}

	private function render(): string {
		ob_start();
		EMCP_Tools_Optin_Screen::render( EMCP_Tools_Optin_State::read() );
		return (string) ob_get_clean();
	}

	public function test_applies_only_to_admins_before_a_choice(): void {
		$this->assertTrue( EMCP_Tools_Optin_Screen::applies( EMCP_Tools_Optin_State::defaults() ) );
		$this->assertFalse( EMCP_Tools_Optin_Screen::applies( array( 'state' => 'pending' ) + EMCP_Tools_Optin_State::defaults() ), 'a lost response never blocks the screens' );
		$this->assertFalse( EMCP_Tools_Optin_Screen::applies( array( 'state' => 'skipped' ) + EMCP_Tools_Optin_State::defaults() ) );
		$this->assertFalse( EMCP_Tools_Optin_Screen::applies( array( 'state' => 'allowed' ) + EMCP_Tools_Optin_State::defaults() ) );
		emcp_lite_t()['caps'] = array();
		$this->assertFalse( EMCP_Tools_Optin_Screen::applies( EMCP_Tools_Optin_State::defaults() ) );
	}

	public function test_screen_lists_what_is_collected_and_two_equal_buttons(): void {
		$html = $this->render();
		$this->assertStringContainsString( 'Never miss an important update', $html );
		$this->assertStringContainsString( 'What we collect', $html );
		$this->assertStringContainsString( 'Active plugins', $html );
		$this->assertStringContainsString( 'emcptools.com/privacy', $html );
		$this->assertStringContainsString( 'Allow &amp; continue', $html );
		$this->assertStringContainsString( 'value="emcp_lite_optin_skip"', $html );
		$this->assertStringNotContainsString( 'checked', $html );
	}

	/** AT11: no working encryption means Allow sends nothing and only Skip remains. */
	public function test_at11_allow_without_encryption_sends_nothing(): void {
		EMCP_Tools_Optin_State::use_cipher( fn( $p ) => $p, fn( $t ) => $t );
		$this->post( 'emcp_lite_optin_allow' );
		$this->assertSame( array(), $this->calls() );
		$this->assertSame( 'unset', EMCP_Tools_Optin_State::read()['state'] );
		$html = $this->render();
		$this->assertStringContainsString( 'not available on this server', $html );
		$this->assertStringNotContainsString( 'value="emcp_lite_optin_allow"', $html );
		$this->assertStringContainsString( 'value="emcp_lite_optin_skip"', $html );

		$this->post( 'emcp_lite_optin_skip' );
		$this->assertSame( 'skipped', EMCP_Tools_Optin_State::read()['state'] );
	}

	public function test_allow_stores_pending_before_sending_then_allowed(): void {
		$seen = null;
		add_filter(
			'emcp_lite_test_before_http',
			function () use ( &$seen ) {
				$seen = EMCP_Tools_Optin_State::read();
			}
		);
		emcp_lite_queue_http( emcp_lite_http_response( 200, array( 'site_id' => '22222222-2222-4222-8222-222222222222', 'site_key' => 'k-1', 'verified' => true ) ) );
		$this->post( 'emcp_lite_optin_allow' );

		$this->assertSame( 'pending', $seen['state'] );
		$cred = EMCP_Tools_Optin_State::credential( $seen );
		$this->assertMatchesRegularExpression( '/^[A-Za-z0-9_-]{16,64}$/', $cred['request_id'] );

		list( $url, $args ) = $this->calls()[0];
		$this->assertStringEndsWith( '/api/lite/optin', $url );
		$b = json_decode( $args['body'], true );
		$this->assertSame( $cred['request_id'], $b['request_id'] );
		$this->assertSame( $cred['install_id'], $b['install_id'] );
		$this->assertSame( gmdate( 'c', self::NOW ), $b['issued_at'] );
		$this->assertSame( 'ada@example.com', $b['admin_email'] );
		$this->assertSame( 'Ada Lovelace', $b['admin_name'] );
		$this->assertSame( 'https://prod.example', $b['site_url'] );
		$this->assertMatchesRegularExpression( '/^[0-9a-f]{64}$/', $b['challenge_hash'] );
		$challenge = get_transient( EMCP_Tools_Optin_Proof::TRANSIENT . $b['challenge_id'] );
		$this->assertFalse( $challenge, 'the proof is deleted once the answer arrives' );

		$s = EMCP_Tools_Optin_State::read();
		$this->assertSame( 'allowed', $s['state'] );
		$this->assertSame( 'k-1', EMCP_Tools_Optin_State::credential( $s )['site_key'] );
		$this->assertTrue( $s['verified'] );
		$this->assertFalse( $s['email_confirmed'] );
		$this->assertSame( EMCP_Tools_Optin_Inventory::hash( EMCP_Tools_Optin_Inventory::build() ), $s['inv_hash'] );
	}

	public function test_lost_response_keeps_pending_and_retry_resends_the_same_request(): void {
		$this->post( 'emcp_lite_optin_allow' ); // Transport error.
		$s = EMCP_Tools_Optin_State::read();
		$this->assertSame( 'pending', $s['state'] );
		$first = json_decode( $this->calls()[0][1]['body'], true );
		$this->assertStringContainsString( 'page=emcp-tools-data-sharing', emcp_lite_t()['redirect'] );
		$this->assertStringContainsString( 'Waiting for emcptools.com', EMCP_Tools_Data_Sharing_Screen::status_line( $s ) );

		EMCP_Tools_Optin_State::$clock = fn() => self::NOW + 60;
		emcp_lite_queue_http( emcp_lite_http_response( 200, array( 'site_id' => '22222222-2222-4222-8222-222222222222', 'site_key' => 'k-1', 'verified' => false ) ) );
		$this->post( 'emcp_lite_optin_retry' );
		$second = json_decode( $this->calls()[1][1]['body'], true );
		$this->assertSame( $first['request_id'], $second['request_id'] );
		$this->assertSame( $first['issued_at'], $second['issued_at'] );
		$this->assertSame( 'allowed', EMCP_Tools_Optin_State::read()['state'] );
		$this->assertStringEndsWith( 'page=emcp-tools', emcp_lite_t()['redirect'] );
	}

	public function test_refusals_return_to_the_prompt_with_a_message(): void {
		emcp_lite_queue_http( emcp_lite_http_response( 409, array( 'error' => 'site_registered' ) ) );
		$this->post( 'emcp_lite_optin_allow' );
		$s = EMCP_Tools_Optin_State::read();
		$this->assertSame( 'unset', $s['state'] );
		$this->assertSame( '', $s['credential'] );
		$this->assertStringContainsString( 'already shared by another installation', $this->render() );
	}

	public function test_skip_while_pending_cancels_and_stays_skipped(): void {
		$this->post( 'emcp_lite_optin_allow' ); // Lost response.
		$this->post( 'emcp_lite_optin_skip' ); // Website still down.
		$s = EMCP_Tools_Optin_State::read();
		$this->assertSame( 'cancelling', $s['state'] );
		$this->assertSame( 'skipped', $s['after'] );
		$this->assertStringEndsWith( '/api/lite/cancel', $this->calls()[1][0] );
		$this->assertFalse( EMCP_Tools_Optin_Screen::applies( $s ) );

		emcp_lite_test_reset();
		$this->post( 'emcp_lite_optin_allow' );
		emcp_lite_queue_http( emcp_lite_http_response( 200, array( 'ok' => true ) ) );
		$this->post( 'emcp_lite_optin_skip' );
		$s = EMCP_Tools_Optin_State::read();
		$this->assertSame( 'skipped', $s['state'] );
		$this->assertSame( '', $s['credential'] );
	}

	public function test_actions_need_their_nonce_and_manage_options(): void {
		foreach ( array( 'emcp_lite_optin_allow', 'emcp_lite_optin_skip', 'emcp_lite_optin_retry' ) as $action ) {
			emcp_lite_test_reset();
			$_REQUEST = array( '_wpnonce' => 'nonce-wrong' );
			try {
				EMCP_Tools_Optin_Screen::{ str_replace( 'emcp_lite_optin_', 'handle_', $action ) }();
				$this->fail( 'wrong nonce accepted for ' . $action );
			} catch ( EMCP_Lite_Test_Die $e ) {
				$this->assertSame( 'unset', EMCP_Tools_Optin_State::read()['state'] );
			}
			emcp_lite_t()['caps'] = array();
			try {
				$this->post( $action );
				$this->fail( 'non-admin accepted for ' . $action );
			} catch ( EMCP_Lite_Test_Die $e ) {
				$this->assertSame( array(), $this->calls() );
			}
		}
	}

	public function test_proof_route_answers_once(): void {
		set_transient( EMCP_Tools_Optin_Proof::TRANSIENT . 'abcdefghijklmnop', str_repeat( 'A', 43 ), 600 );
		$this->assertSame( array( 'id' => 'abcdefghijklmnop', 'challenge' => str_repeat( 'A', 43 ) ), EMCP_Tools_Optin_Proof::respond( 'abcdefghijklmnop' ) );
		$this->assertInstanceOf( WP_Error::class, EMCP_Tools_Optin_Proof::respond( 'abcdefghijklmnop' ) );
		$this->assertInstanceOf( WP_Error::class, EMCP_Tools_Optin_Proof::respond( '../etc' ) );
	}

	public function test_challenge_hash_matches_what_the_website_checks(): void {
		$challenge = null;
		add_filter(
			'emcp_lite_test_before_http',
			function () use ( &$challenge ) {
				$b         = json_decode( end( emcp_lite_t()['http_calls'] )[1]['body'], true );
				$challenge = EMCP_Tools_Optin_Proof::respond( $b['challenge_id'] )['challenge'] ?? null;
			}
		);
		$this->post( 'emcp_lite_optin_allow' );
		$b = json_decode( $this->calls()[0][1]['body'], true );
		$this->assertMatchesRegularExpression( '/^[A-Za-z0-9_-]{43}$/', $challenge );
		$this->assertSame( hash( 'sha256', $challenge ), $b['challenge_hash'] );
	}

	/** An expired request is cancelled (a saved row is removed), a cancelled one is just dropped. */
	public function test_410_expired_request_is_cancelled_not_dropped(): void {
		emcp_lite_queue_http( emcp_lite_http_response( 410, array( 'error' => 'expired_request' ) ) );
		$this->post( 'emcp_lite_optin_allow' ); // Then the cancel finds the website down.
		$s = EMCP_Tools_Optin_State::read();
		$this->assertSame( 'cancelling', $s['state'] );
		$this->assertSame( 'prompt', $s['after'] );
		$this->assertStringEndsWith( '/api/lite/cancel', $this->calls()[1][0] );

		emcp_lite_test_reset();
		emcp_lite_queue_http( emcp_lite_http_response( 410, array( 'error' => 'cancelled' ) ) );
		$this->post( 'emcp_lite_optin_allow' );
		$s = EMCP_Tools_Optin_State::read();
		$this->assertSame( 'unset', $s['state'] );
		$this->assertCount( 1, $this->calls() );
	}

	/** When another admin holds the lease, Allow says so instead of doing nothing. */
	public function test_busy_lease_is_reported(): void {
		( new EMCP_Tools_Lease() )->acquire( EMCP_Tools_Optin_State::LEASE, 'someone-else', 30 );
		$this->post( 'emcp_lite_optin_allow' );
		$this->assertSame( array(), $this->calls() );
		$this->assertStringContainsString( 'emcp_optin=busy', emcp_lite_t()['redirect'] );
		$_GET['emcp_optin'] = 'busy';
		$this->assertStringContainsString( 'Another administrator', EMCP_Tools_Optin_Screen::message( EMCP_Tools_Optin_State::read() ) );
	}
}
