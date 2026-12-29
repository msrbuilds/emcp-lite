<?php
use PHPUnit\Framework\TestCase;

final class OptinStateTest extends TestCase {
	protected function setUp(): void {
		emcp_lite_test_reset();
		EMCP_Tools_Optin_State::use_cipher( null, null );
		EMCP_Tools_Optin_State::$lease_retries = 2;
		EMCP_Tools_Optin_State::$lease_wait_us = 0;
	}

	private function cred( array $extra = array() ): array {
		return array_merge(
			array(
				'install_id' => 'inst-0123456789abcdef',
				'request_id' => 'req-0123456789abcdef',
				'issued_at'  => '2026-11-26T00:00:00+00:00',
				'site_id'    => '',
				'site_key'   => '',
				'base'       => 'https://prod.example',
			),
			$extra
		);
	}

	public function test_read_defaults_and_fresh_read(): void {
		$s = EMCP_Tools_Optin_State::read();
		$this->assertSame( 'unset', $s['state'] );
		$this->assertSame( 0, $s['version'] );
		update_option( EMCP_Tools_Optin_State::OPTION, array( 'state' => 'skipped', 'version' => 3 ) );
		emcp_lite_t()['options'][ EMCP_Tools_Optin_State::OPTION ] = array( 'state' => 'allowed', 'version' => 4 );
		$this->assertSame( 'allowed', EMCP_Tools_Optin_State::read()['state'], 'read bypasses the cached copy' );
	}

	public function test_transition_writes_with_version_increment(): void {
		$new = EMCP_Tools_Optin_State::transition(
			function ( array $s ) {
				$s['state'] = 'skipped';
				return $s;
			}
		);
		$this->assertSame( 'skipped', $new['state'] );
		$this->assertSame( 1, $new['version'] );
		$this->assertSame( 1, EMCP_Tools_Optin_State::read()['version'] );
		$this->assertFalse( ( new EMCP_Tools_Lease() )->active( EMCP_Tools_Optin_State::LEASE ), 'lease released' );
	}

	public function test_transition_null_writes_nothing(): void {
		$res = EMCP_Tools_Optin_State::transition( fn( $s ) => null );
		$this->assertSame( 0, $res['version'] );
		$this->assertArrayNotHasKey( EMCP_Tools_Optin_State::OPTION, emcp_lite_t()['options'] );
	}

	public function test_seal_round_trip_and_binding(): void {
		$token = EMCP_Tools_Optin_State::seal( $this->cred() );
		$this->assertIsString( $token );
		$this->assertTrue( EMCP_Tools_Secret::is_encrypted( $token ) );
		$state = array( 'credential' => $token );
		$this->assertSame( 'inst-0123456789abcdef', EMCP_Tools_Optin_State::credential( $state )['install_id'] );
		$this->assertFalse( EMCP_Tools_Optin_State::is_copy( $state ) );
	}

	/** AT11: no working encryption means nothing can be sealed, and plaintext is never used. */
	public function test_at11_plaintext_cipher_refuses_and_plain_credential_is_unused(): void {
		EMCP_Tools_Optin_State::use_cipher( fn( $p ) => $p, fn( $t ) => $t );
		$this->assertNull( EMCP_Tools_Optin_State::seal( $this->cred() ) );
		$this->assertFalse( EMCP_Tools_Optin_State::encryption_available() );

		EMCP_Tools_Optin_State::use_cipher( null, null );
		$state = array( 'credential' => (string) json_encode( $this->cred( array( 'site_id' => 's', 'site_key' => 'k' ) ) ) );
		$this->assertNull( EMCP_Tools_Optin_State::credential( $state ) );
		$this->assertTrue( EMCP_Tools_Optin_State::is_copy( $state ) );
	}

	/** AT6 (logic): a staging copy never uses production's credential, even after search-replace. */
	public function test_at6_copy_after_search_replace(): void {
		$token = EMCP_Tools_Optin_State::seal( $this->cred() );
		update_option( EMCP_Tools_Optin_State::OPTION, array( 'state' => 'allowed', 'version' => 2, 'credential' => $token, 'note' => 'https://prod.example' ) );
		emcp_lite_t()['home_url'] = 'https://staging.example';
		foreach ( emcp_lite_t()['options'] as $k => $v ) {
			emcp_lite_t()['options'][ $k ] = json_decode( str_replace( 'prod.example', 'staging.example', (string) json_encode( $v ) ), true );
		}
		$s = EMCP_Tools_Optin_State::read();
		$this->assertNull( EMCP_Tools_Optin_State::credential( $s ) );
		$this->assertTrue( EMCP_Tools_Optin_State::is_copy( $s ) );
		$this->assertSame( 'https://prod.example', EMCP_Tools_Optin_State::credential_base( $s ) );
		$this->assertSame( 'copy', EMCP_Tools_Optin_State::effective( $s ) );
	}

	/** AT9: a stale response changes nothing; a transition cannot interleave with another. */
	public function test_at9_apply_response_needs_same_version_and_credential(): void {
		$token = EMCP_Tools_Optin_State::seal( $this->cred( array( 'site_id' => 's1', 'site_key' => 'k1' ) ) );
		update_option( EMCP_Tools_Optin_State::OPTION, array( 'state' => 'allowed', 'version' => 5, 'credential' => $token ) );
		$s  = EMCP_Tools_Optin_State::read();
		$fp = EMCP_Tools_Optin_State::fingerprint( EMCP_Tools_Optin_State::credential( $s ) );

		// The admin opts out while the request is in flight.
		EMCP_Tools_Optin_State::transition(
			function ( $s ) {
				$s['state'] = 'opted_out';
				return $s;
			}
		);
		$applied = EMCP_Tools_Optin_State::apply_response(
			5,
			$fp,
			function ( $s ) {
				$s['state'] = 'allowed';
				return $s;
			}
		);
		$this->assertFalse( $applied );
		$this->assertSame( 'opted_out', EMCP_Tools_Optin_State::read()['state'] );

		$v  = EMCP_Tools_Optin_State::read()['version'];
		$ok = EMCP_Tools_Optin_State::apply_response( $v, 'other-fingerprint', fn( $s ) => $s );
		$this->assertFalse( $ok, 'a different credential (reconnect) is never touched' );

		$ok = EMCP_Tools_Optin_State::apply_response(
			$v,
			$fp,
			function ( $s ) {
				$s['last_sent_at'] = 123;
				return $s;
			}
		);
		$this->assertTrue( $ok );
		$this->assertSame( 123, EMCP_Tools_Optin_State::read()['last_sent_at'] );
	}

	public function test_at9_nested_transition_cannot_take_the_lease(): void {
		$inner = 'not run';
		EMCP_Tools_Optin_State::transition(
			function ( $s ) use ( &$inner ) {
				$inner      = EMCP_Tools_Optin_State::transition(
					function ( $s2 ) {
						$s2['state'] = 'opted_out';
						return $s2;
					}
				);
				$s['state'] = 'allowed';
				return $s;
			}
		);
		$this->assertFalse( $inner );
		$s = EMCP_Tools_Optin_State::read();
		$this->assertSame( 'allowed', $s['state'] );
		$this->assertSame( 1, $s['version'] );
	}

	/** AT23 (state part): cancelling keeps its outcome until acknowledged. */
	public function test_at23_cancel_acknowledgement_outcomes(): void {
		$token = EMCP_Tools_Optin_State::seal( $this->cred() );
		$skip  = EMCP_Tools_Optin_State::cancel_acknowledged( array( 'state' => 'cancelling', 'after' => 'skipped', 'credential' => $token, 'version' => 1 ) );
		$this->assertSame( 'skipped', $skip['state'] );
		$this->assertSame( '', $skip['credential'] );
		$prompt = EMCP_Tools_Optin_State::cancel_acknowledged( array( 'state' => 'cancelling', 'after' => 'prompt', 'credential' => $token, 'version' => 1 ) );
		$this->assertSame( 'unset', $prompt['state'] );
		$this->assertSame( '', $prompt['credential'] );
	}

	/** An https admin view of an http home is the same installation, not a copy. */
	public function test_scheme_difference_is_not_a_copy(): void {
		$state = array( 'credential' => EMCP_Tools_Optin_State::seal( $this->cred( array( 'base' => 'http://prod.example' ) ) ) );
		$this->assertNotNull( EMCP_Tools_Optin_State::credential( $state ) );
		emcp_lite_t()['home_url'] = 'https://PROD.example/';
		$this->assertNotNull( EMCP_Tools_Optin_State::credential( $state ) );
		emcp_lite_t()['home_url'] = 'https://prod.example/blog';
		$this->assertNull( EMCP_Tools_Optin_State::credential( $state ) );
	}
}
