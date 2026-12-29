<?php
use PHPUnit\Framework\TestCase;

final class OptinMaintenanceTest extends TestCase {
	const NOW = 1_800_000_000;

	protected function setUp(): void {
		emcp_lite_test_reset();
		EMCP_Tools_Optin_State::use_cipher( null, null );
		EMCP_Tools_Optin_State::$lease_retries = 2;
		EMCP_Tools_Optin_State::$lease_wait_us = 0;
		EMCP_Tools_Optin_State::$clock         = fn() => self::NOW;
		EMCP_Tools_Optin_Inventory::reset_request();
	}

	private function store( array $state, array $cred = array() ): void {
		$cred  = array_merge(
			array(
				'install_id' => 'inst-0123456789abcdef',
				'request_id' => 'req-0123456789abcdef',
				'issued_at'  => gmdate( 'c', self::NOW - 3600 ),
				'site_id'    => '11111111-1111-4111-8111-111111111111',
				'site_key'   => 'key-1',
				'base'       => 'https://prod.example',
			),
			$cred
		);
		$state = array_merge( EMCP_Tools_Optin_State::defaults(), array( 'credential' => EMCP_Tools_Optin_State::seal( $cred ), 'version' => 1 ), $state );
		update_option( EMCP_Tools_Optin_State::OPTION, $state );
	}

	private function calls(): array {
		return emcp_lite_t()['http_calls'];
	}

	private function body( int $i = 0 ): array {
		return json_decode( $this->calls()[ $i ][1]['body'], true );
	}

	/** AT14 (logic): a Plugins deactivation request never waits on emcptools.com. */
	public function test_at14_no_maintenance_on_plugins_actions(): void {
		$this->store( array( 'state' => 'allowed', 'inv_changed' => true ) );
		foreach ( array( 'deactivate', 'deactivate-selected' ) as $action ) {
			$GLOBALS['pagenow']   = 'plugins.php';
			$_REQUEST['action'] = $action;
			$this->assertFalse( EMCP_Tools_Optin_Maintenance::eligible_request() );
			EMCP_Tools_Optin_Maintenance::run();
		}
		$_REQUEST           = array( 'action2' => 'deactivate-selected' );
		$this->assertFalse( EMCP_Tools_Optin_Maintenance::eligible_request() );
		$this->assertSame( array(), $this->calls() );

		$_REQUEST = array();
		$this->assertTrue( EMCP_Tools_Optin_Maintenance::eligible_request() );
		emcp_lite_t()['ajax'] = true;
		$this->assertFalse( EMCP_Tools_Optin_Maintenance::eligible_request() );
		emcp_lite_t()['ajax'] = false;
		emcp_lite_t()['caps'] = array();
		$this->assertFalse( EMCP_Tools_Optin_Maintenance::eligible_request() );
	}

	public function test_refresh_sends_installation_fields_only(): void {
		$this->store( array( 'state' => 'allowed', 'inv_changed' => true, 'last_sent_at' => self::NOW - 60 ) );
		emcp_lite_queue_http( emcp_lite_http_response( 200, array( 'ok' => true, 'email_confirmed' => true ) ) );
		EMCP_Tools_Optin_Maintenance::run();
		$this->assertCount( 1, $this->calls() );
		list( $url, $args ) = $this->calls()[0];
		$this->assertStringEndsWith( '/api/lite/refresh', $url );
		$this->assertSame( 'EMCP-Lite/' . EMCP_TOOLS_VERSION, $args['user-agent'] );
		$this->assertSame( 5, $args['timeout'] );
		$b = $this->body();
		$this->assertSame( 'update', $b['action'] );
		$this->assertArrayNotHasKey( 'admin_email', $b['fields'] );
		$this->assertSame( array( 'slug' => 'emcp-lite', 'name' => 'EMCP Lite', 'version' => '1.0.15' ), $b['fields']['plugins'][0] );
		$s = EMCP_Tools_Optin_State::read();
		$this->assertFalse( $s['inv_changed'] );
		$this->assertSame( EMCP_Tools_Optin_Inventory::hash( EMCP_Tools_Optin_Inventory::build() ), $s['inv_hash'] );
		$this->assertTrue( $s['email_confirmed'] );
	}

	public function test_refresh_401_revokes_and_404_expires(): void {
		$this->store( array( 'state' => 'allowed', 'inv_changed' => true ) );
		emcp_lite_queue_http( emcp_lite_http_response( 401 ) );
		EMCP_Tools_Optin_Maintenance::run();
		$this->assertSame( 'revoked', EMCP_Tools_Optin_State::read()['state'] );

		emcp_lite_test_reset();
		$this->store( array( 'state' => 'allowed', 'inv_changed' => true ) );
		emcp_lite_queue_http( emcp_lite_http_response( 404 ) );
		EMCP_Tools_Optin_Maintenance::run();
		$this->assertSame( 'expired', EMCP_Tools_Optin_State::read()['state'] );
	}

	public function test_refresh_failure_backs_off_1h_6h_24h(): void {
		$this->store( array( 'state' => 'allowed', 'inv_changed' => true ) );
		$expect = array( 3600, 21600, 86400, 86400 );
		foreach ( $expect as $wait ) {
			$s = EMCP_Tools_Optin_State::read();
			EMCP_Tools_Optin_State::$clock = fn() => max( self::NOW, $s['retry_at'], $s['attempt_at'] + 601 );
			$at                            = ( EMCP_Tools_Optin_State::$clock )();
			EMCP_Tools_Optin_Maintenance::run(); // No queued response: a transport error.
			$s = EMCP_Tools_Optin_State::read();
			$this->assertTrue( $s['inv_changed'] );
			$this->assertSame( 'allowed', $s['state'] );
			$this->assertSame( $at + $wait, $s['retry_at'] );
		}
		$before = count( $this->calls() );
		EMCP_Tools_Optin_Maintenance::run();
		$this->assertCount( $before, $this->calls(), 'nothing before the retry time' );
	}

	public function test_at_most_one_attempt_per_ten_minutes(): void {
		$this->store( array( 'state' => 'allowed', 'inv_changed' => true, 'attempt_at' => self::NOW - 300 ) );
		EMCP_Tools_Optin_Maintenance::run();
		$this->assertSame( array(), $this->calls() );
	}

	/** AT20: keep-alive sends update when the inventory changed, touch otherwise. */
	public function test_at20_keep_alive_update_or_touch(): void {
		$hash = EMCP_Tools_Optin_Inventory::hash( EMCP_Tools_Optin_Inventory::build() );
		$this->store( array( 'state' => 'allowed', 'inv_hash' => $hash, 'last_sent_at' => self::NOW - 31 * 86400, 'seen_version' => EMCP_TOOLS_VERSION ) );
		emcp_lite_queue_http( emcp_lite_http_response( 200, array( 'ok' => true, 'email_confirmed' => false ) ) );
		EMCP_Tools_Optin_Maintenance::run();
		$this->assertSame( array( 'site_id', 'site_key', 'action' ), array_keys( $this->body() ) );
		$this->assertSame( 'touch', $this->body()['action'] );
		$this->assertSame( self::NOW, EMCP_Tools_Optin_State::read()['last_sent_at'] );

		emcp_lite_test_reset();
		$this->store( array( 'state' => 'allowed', 'inv_hash' => $hash, 'last_sent_at' => self::NOW - 31 * 86400, 'seen_version' => EMCP_TOOLS_VERSION ) );
		emcp_lite_t()['plugins']['emcp-lite/emcp-tools.php']['Version'] = '1.0.16'; // Updated in place.
		emcp_lite_queue_http( emcp_lite_http_response( 200, array( 'ok' => true ) ) );
		EMCP_Tools_Optin_Maintenance::run();
		$this->assertSame( 'update', $this->body()['action'] );
	}

	public function test_keep_alive_not_due_sends_nothing(): void {
		$this->store( array( 'state' => 'allowed', 'last_sent_at' => self::NOW - 86400, 'seen_version' => EMCP_TOOLS_VERSION ) );
		EMCP_Tools_Optin_Maintenance::run();
		$this->assertSame( array(), $this->calls() );
	}

	public function test_lite_version_change_marks_inventory(): void {
		$this->store( array( 'state' => 'allowed', 'last_sent_at' => self::NOW - 86400, 'seen_version' => '1.0.13' ) );
		emcp_lite_queue_http( emcp_lite_http_response( 200, array( 'ok' => true ) ) );
		EMCP_Tools_Optin_Maintenance::run();
		$this->assertSame( 'update', $this->body()['action'] );
		$this->assertSame( EMCP_TOOLS_VERSION, EMCP_Tools_Optin_State::read()['seen_version'] );
	}

	/** AT3 (logic): an opt-out during an outage keeps the credential for the delete only, until it lands. */
	public function test_at3_deletion_pending_then_confirmed(): void {
		$this->store( array( 'state' => 'allowed' ) );
		EMCP_Tools_Optin_Maintenance::opt_out(); // Website down: no queued response.
		$s = EMCP_Tools_Optin_State::read();
		$this->assertSame( 'opted_out', $s['state'] );
		$this->assertSame( 'pending', $s['deletion'] );
		$this->assertNotNull( EMCP_Tools_Optin_State::credential( $s ) );
		$this->assertSame( 'delete', $this->body()['action'] );

		EMCP_Tools_Optin_Maintenance::run(); // Before the retry time.
		$this->assertCount( 1, $this->calls() );

		EMCP_Tools_Optin_State::$clock = fn() => self::NOW + 3601;
		emcp_lite_queue_http( emcp_lite_http_response( 200, array( 'ok' => true ) ) );
		EMCP_Tools_Optin_Maintenance::run();
		$s = EMCP_Tools_Optin_State::read();
		$this->assertSame( 'confirmed', $s['deletion'] );
		$this->assertSame( '', $s['credential'] );
		$this->assertSame( '', $s['error'], 'the outage note goes once the delete lands' );
	}

	public function test_delete_401_is_terminal_and_404_confirms(): void {
		$this->store( array( 'state' => 'allowed' ) );
		emcp_lite_queue_http( emcp_lite_http_response( 401 ) );
		EMCP_Tools_Optin_Maintenance::opt_out();
		$s = EMCP_Tools_Optin_State::read();
		$this->assertSame( 'retired', $s['deletion'] );
		$this->assertSame( '', $s['credential'] );
		EMCP_Tools_Optin_State::$clock = fn() => self::NOW + 999999;
		EMCP_Tools_Optin_Maintenance::run();
		$this->assertCount( 1, $this->calls(), 'no retries after 401' );

		emcp_lite_test_reset();
		$this->store( array( 'state' => 'allowed' ) );
		emcp_lite_queue_http( emcp_lite_http_response( 404 ) );
		EMCP_Tools_Optin_Maintenance::opt_out();
		$this->assertSame( 'confirmed', EMCP_Tools_Optin_State::read()['deletion'] );
	}

	/** AT22 and AT23: a pending request past 7 days is cancelled, not dropped. */
	public function test_at22_pending_past_seven_days_is_cancelled_until_acknowledged(): void {
		$this->store( array( 'state' => 'pending' ), array( 'site_id' => '', 'site_key' => '', 'issued_at' => gmdate( 'c', self::NOW - 8 * 86400 ) ) );
		EMCP_Tools_Optin_Maintenance::run(); // Website down.
		$s = EMCP_Tools_Optin_State::read();
		$this->assertSame( 'cancelling', $s['state'] );
		$this->assertSame( 'prompt', $s['after'] );
		$this->assertStringEndsWith( '/api/lite/cancel', $this->calls()[0][0] );
		$this->assertSame( array( 'install_id' => 'inst-0123456789abcdef', 'request_id' => 'req-0123456789abcdef' ), $this->body() );

		EMCP_Tools_Optin_State::$clock = fn() => self::NOW + 3601;
		emcp_lite_queue_http( emcp_lite_http_response( 200, array( 'ok' => true ) ) );
		EMCP_Tools_Optin_Maintenance::run();
		$s = EMCP_Tools_Optin_State::read();
		$this->assertSame( 'unset', $s['state'] );
		$this->assertSame( '', $s['credential'] );
	}

	public function test_pending_within_seven_days_is_left_alone(): void {
		$this->store( array( 'state' => 'pending' ), array( 'site_id' => '', 'site_key' => '' ) );
		EMCP_Tools_Optin_Maintenance::run();
		$this->assertSame( array(), $this->calls() );
	}

	public function test_at23_skip_outcome_survives_a_late_acknowledgement(): void {
		$this->store( array( 'state' => 'cancelling', 'after' => 'skipped', 'retry_at' => self::NOW - 1 ), array( 'site_id' => '', 'site_key' => '' ) );
		emcp_lite_queue_http( emcp_lite_http_response( 200, array( 'ok' => true ) ) );
		EMCP_Tools_Optin_Maintenance::run();
		$this->assertSame( 'skipped', EMCP_Tools_Optin_State::read()['state'] );
	}

	public function test_hooks_mark_once_and_send_nothing_in_that_request(): void {
		$this->store( array( 'state' => 'allowed', 'last_sent_at' => self::NOW - 60, 'seen_version' => EMCP_TOOLS_VERSION ) );
		$v = EMCP_Tools_Optin_State::read()['version'];
		for ( $i = 0; $i < 20; $i++ ) {
			EMCP_Tools_Optin_Inventory::mark_changed();
		}
		$s = EMCP_Tools_Optin_State::read();
		$this->assertTrue( $s['inv_changed'] );
		$this->assertSame( $v + 1, $s['version'] );
		EMCP_Tools_Optin_Maintenance::run();
		$this->assertSame( array(), $this->calls(), 'the request that marked sends nothing' );
	}

	public function test_mark_does_nothing_unless_sharing(): void {
		$this->store( array( 'state' => 'skipped' ) );
		EMCP_Tools_Optin_Inventory::mark_changed();
		$this->assertFalse( EMCP_Tools_Optin_State::read()['inv_changed'] );
	}

	/** AT6: a copy sends nothing, whatever is due. */
	public function test_at6_copy_sends_nothing(): void {
		$this->store( array( 'state' => 'allowed', 'inv_changed' => true ) );
		emcp_lite_t()['home_url'] = 'https://staging.example';
		EMCP_Tools_Optin_Maintenance::run();
		EMCP_Tools_Optin_Maintenance::opt_out();
		$this->assertSame( array(), $this->calls() );
	}

	public function test_feedback_is_non_blocking_with_neutral_headers(): void {
		EMCP_Tools_Optin_Client::feedback( array( 'reason' => 'other' ) );
		list( $url, $args ) = $this->calls()[0];
		$this->assertStringEndsWith( '/api/lite/deactivation', $url );
		$this->assertFalse( $args['blocking'] );
		$this->assertSame( 'EMCP-Lite/' . EMCP_TOOLS_VERSION, $args['user-agent'] );
		$this->assertSame( array( 'Content-Type', 'Accept' ), array_keys( $args['headers'] ) );
	}

	/** Turning sharing off while a request is unresolved cancels it instead of dropping it. */
	public function test_opt_out_while_pending_sends_the_cancel(): void {
		$this->store( array( 'state' => 'pending' ), array( 'site_id' => '', 'site_key' => '' ) );
		EMCP_Tools_Optin_Maintenance::opt_out(); // Website down.
		$s = EMCP_Tools_Optin_State::read();
		$this->assertSame( 'cancelling', $s['state'] );
		$this->assertSame( 'skipped', $s['after'] );
		$this->assertNotNull( EMCP_Tools_Optin_State::credential( $s ) );
		$this->assertStringEndsWith( '/api/lite/cancel', $this->calls()[0][0] );

		emcp_lite_test_reset();
		$this->store( array( 'state' => 'cancelling', 'after' => 'prompt' ), array( 'site_id' => '', 'site_key' => '' ) );
		emcp_lite_queue_http( emcp_lite_http_response( 200, array( 'ok' => true ) ) );
		EMCP_Tools_Optin_Maintenance::opt_out();
		$this->assertSame( 'skipped', EMCP_Tools_Optin_State::read()['state'] );
	}

	/** Only 401 makes a delete final; a 403 (a firewall challenge) is retried. */
	public function test_delete_403_is_retried(): void {
		$this->store( array( 'state' => 'allowed' ) );
		emcp_lite_queue_http( emcp_lite_http_response( 403 ) );
		EMCP_Tools_Optin_Maintenance::opt_out();
		$s = EMCP_Tools_Optin_State::read();
		$this->assertSame( 'pending', $s['deletion'] );
		$this->assertNotNull( EMCP_Tools_Optin_State::credential( $s ) );
		$this->assertSame( self::NOW + 3600, $s['retry_at'] );
	}

	/** The site title is sent as text, not HTML entities. */
	public function test_site_title_is_decoded(): void {
		emcp_lite_t()['blogname'] = 'Tom &amp; Jerry&#039;s';
		$this->assertSame( "Tom & Jerry's", EMCP_Tools_Optin_Inventory::build()['site_title'] );
	}
}
