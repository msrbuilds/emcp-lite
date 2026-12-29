<?php
use PHPUnit\Framework\TestCase;

final class DeactivationFeedbackTest extends TestCase {
	protected function setUp(): void {
		emcp_lite_test_reset();
		EMCP_Tools_Optin_State::use_cipher( null, null );
		EMCP_Tools_Optin_State::$lease_retries = 2;
		EMCP_Tools_Optin_State::$lease_wait_us = 0;
		EMCP_Tools_Optin_State::$clock         = null;
	}

	private function share(): void {
		$cred = array(
			'install_id' => 'inst-0123456789abcdef',
			'request_id' => 'req-0123456789abcdef',
			'issued_at'  => gmdate( 'c' ),
			'site_id'    => '11111111-1111-4111-8111-111111111111',
			'site_key'   => 'key-1',
			'base'       => 'https://prod.example',
		);
		update_option( EMCP_Tools_Optin_State::OPTION, array_merge( EMCP_Tools_Optin_State::defaults(), array( 'state' => 'allowed', 'credential' => EMCP_Tools_Optin_State::seal( $cred ) ) ) );
	}

	private function ajax( array $post ): array {
		$_POST    = $post + array( 'nonce' => 'nonce-' . EMCP_Tools_Deactivation_Feedback::NONCE );
		$_REQUEST = $_POST;
		try {
			EMCP_Tools_Deactivation_Feedback::ajax();
		} catch ( EMCP_Lite_Test_Die $e ) {
			return (array) $e->data;
		}
		$this->fail( 'the handler did not answer' );
	}

	/** AT2 (logic): without opt-in only the reason, detail, comment and three versions are sent. */
	public function test_at2_never_opted_in_sends_versions_only(): void {
		$answer = $this->ajax( array( 'reason' => 'better_plugin', 'detail' => 'Other MCP', 'comment' => 'Thanks' ) );
		$this->assertTrue( $answer['data']['success'] );
		list( $url, $args ) = emcp_lite_t()['http_calls'][0];
		$this->assertStringEndsWith( '/api/lite/deactivation', $url );
		$this->assertFalse( $args['blocking'] );
		$this->assertSame( 'EMCP-Lite/' . EMCP_TOOLS_VERSION, $args['user-agent'] );
		$this->assertSame( array( 'Content-Type', 'Accept' ), array_keys( $args['headers'] ) );
		$body = json_decode( $args['body'], true );
		$this->assertSame( array( 'reason', 'detail', 'comment', 'lite_version', 'wp_version', 'php_version' ), array_keys( $body ) );
		$this->assertSame( 'Other MCP', $body['detail'] );
		$this->assertStringNotContainsString( 'prod.example', $args['body'] );
	}

	public function test_detail_only_for_better_plugin(): void {
		$this->ajax( array( 'reason' => 'temporary', 'detail' => 'ignored' ) );
		$body = json_decode( emcp_lite_t()['http_calls'][0][1]['body'], true );
		$this->assertSame( '', $body['detail'] );
	}

	public function test_links_only_when_sharing_and_not_network_admin(): void {
		$this->share();
		$this->ajax( array( 'reason' => 'other', 'comment' => 'x' ) );
		$body = json_decode( emcp_lite_t()['http_calls'][0][1]['body'], true );
		$this->assertSame( '11111111-1111-4111-8111-111111111111', $body['site_id'] );
		$this->assertSame( 'key-1', $body['site_key'] );

		emcp_lite_t()['http_calls'] = array();
		$this->ajax( array( 'reason' => 'other', 'network' => '1' ) );
		$body = json_decode( emcp_lite_t()['http_calls'][0][1]['body'], true );
		$this->assertArrayNotHasKey( 'site_id', $body );

		emcp_lite_t()['http_calls'] = array();
		emcp_lite_t()['home_url']   = 'https://staging.example'; // A copy never links.
		$this->ajax( array( 'reason' => 'other' ) );
		$body = json_decode( emcp_lite_t()['http_calls'][0][1]['body'], true );
		$this->assertArrayNotHasKey( 'site_key', $body );
	}

	public function test_rejects_unknown_reasons_and_long_comments(): void {
		$a = $this->ajax( array( 'reason' => 'hacked' ) );
		$this->assertFalse( $a['data']['success'] );
		$a = $this->ajax( array( 'reason' => 'other', 'comment' => str_repeat( 'é', 1001 ) ) );
		$this->assertFalse( $a['data']['success'] );
		$this->assertSame( array(), emcp_lite_t()['http_calls'] );
		$a = $this->ajax( array( 'reason' => 'other', 'comment' => str_repeat( 'é', 1000 ) ) );
		$this->assertTrue( $a['data']['success'] );
	}

	public function test_needs_nonce_and_activate_plugins(): void {
		$_POST    = array( 'reason' => 'other', 'nonce' => 'nope' );
		$_REQUEST = $_POST;
		try {
			EMCP_Tools_Deactivation_Feedback::ajax();
			$this->fail( 'wrong nonce accepted' );
		} catch ( EMCP_Lite_Test_Die $e ) {
			$this->assertSame( 'nonce', $e->getMessage() );
		}
		emcp_lite_t()['caps'] = array();
		$a                    = $this->ajax( array( 'reason' => 'other' ) );
		$this->assertFalse( $a['data']['success'] );
		$this->assertSame( array(), emcp_lite_t()['http_calls'] );
	}

	/** The server itself recognises the network Plugins screen. */
	public function test_network_referer_never_links(): void {
		$this->share();
		emcp_lite_t()['referer'] = 'https://prod.example/wp-admin/network/plugins.php';
		$this->ajax( array( 'reason' => 'other' ) );
		$body = json_decode( emcp_lite_t()['http_calls'][0][1]['body'], true );
		$this->assertArrayNotHasKey( 'site_id', $body );
	}
}
