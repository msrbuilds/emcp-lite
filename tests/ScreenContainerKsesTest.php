<?php
/**
 * Every Lite admin screen stayed on "This screen didn't load" on WordPress 7.2:
 * the frame prints the React mount point through wp_kses(), and 7.2's kses
 * drops a <noscript> element and everything after it, so <div data-emcp-root>
 * never reached the page and mountScreen() found nothing to render into.
 */

use PHPUnit\Framework\TestCase;

final class ScreenContainerKsesTest extends TestCase {

	public static function setUpBeforeClass(): void {
		if ( ! class_exists( 'EMCP_Tools_Admin_Frame' ) ) {
			require_once EMCP_TOOLS_DIR . 'includes/admin/class-admin-frame.php';
		}
	}

	public function test_kses_filtered_container_holds_no_noscript(): void {
		$html = EMCP_Tools_Admin_Frame::screen_container( 'history' );
		$this->assertStringNotContainsString( '<noscript', $html );
	}

	public function test_container_ends_with_the_mount_point(): void {
		$html = EMCP_Tools_Admin_Frame::screen_container( 'history' );
		$this->assertStringEndsWith( '<div data-emcp-root></div></div>', $html );
	}

	public function test_shell_still_prints_the_javascript_notice_outside_kses(): void {
		$shell = (string) file_get_contents( EMCP_TOOLS_DIR . 'includes/admin/views/page-shell.php' );
		$this->assertMatchesRegularExpression( '#<noscript><div class="eui-notice eui-notice--warning"><\?php esc_html_e\( \'This screen needs JavaScript\.#', $shell );
	}
}
