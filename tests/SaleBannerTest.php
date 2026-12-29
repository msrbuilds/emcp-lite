<?php
/**
 * The Winter Sale strip's stylesheet and script must load on Lite's screens,
 * whose page slug is still emcp-tools (the text domain is emcp-lite).
 */

use PHPUnit\Framework\TestCase;

final class SaleBannerTest extends TestCase {

	public function test_assets_load_for_the_real_page_slug(): void {
		$admin  = (string) file_get_contents( EMCP_TOOLS_DIR . 'includes/admin/class-admin.php' );
		$banner = (string) file_get_contents( EMCP_TOOLS_DIR . 'includes/admin/class-sale-banner.php' );
		$this->assertSame( 1, preg_match( "/const PAGE_SLUG = '([^']+)'/", $admin, $slug ) );
		$this->assertStringContainsString( "strpos( \$page, '" . $slug[1] . "' )", $banner );
	}

	public function test_strip_assets_ship(): void {
		$this->assertFileExists( EMCP_TOOLS_DIR . 'assets/css/sale-banner.css' );
		$this->assertFileExists( EMCP_TOOLS_DIR . 'assets/js/sale-banner.js' );
	}
}
