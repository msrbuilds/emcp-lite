<?php
/**
 * Discovery files refresh only on an
 * administrator's page load and never because the scheme flipped, and signed-out registrations
 * are logged to the visitor list.
 *
 * @package EMCP_Lite
 */

use PHPUnit\Framework\TestCase;

require_once EMCP_TOOLS_DIR . 'includes/oauth/class-oauth-static-discovery.php';

final class OAuthReviewFixesTest extends TestCase {

	protected function setUp(): void {
		if ( ! method_exists( EMCP_Tools_OAuth_Static_Discovery::class, 'may_refresh_on_load' ) ) {
			$this->markTestSkipped( 'This branch does not have the OAuth review fixes yet.' );
		}
	}

	protected function tearDown(): void {
		emcp_lite_t()['caps'] = array();
		emcp_lite_t()['ajax'] = false;
		delete_option( EMCP_Tools_OAuth_Static_Discovery::OPTION );
	}

	public function test_only_an_administrator_page_load_refreshes(): void {
		emcp_lite_t()['caps'] = array();
		$this->assertFalse( EMCP_Tools_OAuth_Static_Discovery::may_refresh_on_load() );
		emcp_lite_t()['caps'] = array( 'manage_options' );
		$this->assertTrue( EMCP_Tools_OAuth_Static_Discovery::may_refresh_on_load() );
		emcp_lite_t()['ajax'] = true;
		$this->assertFalse( EMCP_Tools_OAuth_Static_Discovery::may_refresh_on_load(), 'admin-ajax runs admin_init for visitors too' );
	}

	public function test_a_scheme_change_alone_is_not_stale(): void {
		update_option( EMCP_Tools_OAuth_Static_Discovery::OPTION, array( 'issuer' => 'https://example.com/wp-json/emcp-tools/oauth/v1', 'files' => array() ) );
		$this->assertFalse( EMCP_Tools_OAuth_Static_Discovery::stale( array( 'issuer' => 'http://example.com/wp-json/emcp-tools/oauth/v1' ) ) );
		$this->assertTrue( EMCP_Tools_OAuth_Static_Discovery::stale( array( 'issuer' => 'https://staging.example.com/wp-json/emcp-tools/oauth/v1' ) ) );
	}

	public function test_signed_out_registrations_go_to_the_visitor_list(): void {
		$src = (string) file_get_contents( EMCP_TOOLS_DIR . 'includes/oauth/class-oauth-clients.php' );
		$this->assertStringContainsString( 'self::log_register( ', $src );
		$this->assertStringContainsString( 'is_user_logged_in()', $src );
		$this->assertStringContainsString( 'EMCP_Tools_OAuth_Events::add_untrusted( \'register\', $result', $src );
	}
}
