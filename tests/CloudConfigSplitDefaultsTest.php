<?php
/**
 * cloud-config-sync became cloud-config-read, cloud-config-push and cloud-settings-apply
 * (defaults step 71). The writes ship off; a site that had made a choice keeps it.
 *
 * @package EMCP_Tools
 */

use PHPUnit\Framework\TestCase;

require_once EMCP_TOOLS_DIR . 'includes/class-lite-edition.php';

if ( ! trait_exists( 'EMCP_Tools_Admin_Settings_Trait', false ) ) {
	require EMCP_TOOLS_DIR . 'includes/admin/trait-admin-settings.php';
}
if ( ! trait_exists( 'EMCP_Tools_Admin_Tool_Groups_Trait', false ) ) {
	require EMCP_TOOLS_DIR . 'includes/admin/trait-admin-tool-groups.php';
}

if ( ! class_exists( 'EMCP_Tools_Block_Pack_Integration' ) ) {
	require EMCP_TOOLS_DIR . 'includes/abilities/class-block-pack-integration.php';
}
if ( ! class_exists( 'EMCP_Tools_Page_Builders' ) ) {
	require EMCP_TOOLS_DIR . 'includes/class-page-builders.php';
}

/** The real defaults and tool groups, without the rest of the admin class. */
final class EMCP_Lite_Split_Admin {
	use EMCP_Tools_Admin_Settings_Trait;
	use EMCP_Tools_Admin_Tool_Groups_Trait;
	const OPTION_DEFAULTS_APPLIED = 'emcp_tools_defaults_applied';
	const OPTION_DISABLED_TOOLS   = 'emcp_tools_disabled_tools';
	const DEFAULTS_VERSION        = 71;
	public function get_all_tools(): array { return array(); }
	public function get_all_tool_slugs(): array { return array( 'emcp-tools/list-posts' ); }
}

final class CloudConfigSplitDefaultsTest extends TestCase {

	private const OLD   = 'emcp-tools/cloud-config-sync';
	private const READ  = 'emcp-tools/cloud-config-read';
	private const PUSH  = 'emcp-tools/cloud-config-push';
	private const APPLY = 'emcp-tools/cloud-settings-apply';

	protected function setUp(): void {
		emcp_lite_test_reset();
	}

	/** Runs the upgrade and returns the disabled list. */
	private function upgrade( array $disabled, string $from = '70' ): array {
		update_option( 'emcp_tools_defaults_applied', $from );
		update_option( 'emcp_tools_disabled_tools', $disabled );
		( new EMCP_Lite_Split_Admin() )->maybe_apply_default_disabled_tools();
		return get_option( 'emcp_tools_disabled_tools' );
	}

	public function test_the_plugin_is_at_this_step(): void {
		$this->assertStringContainsString( 'const DEFAULTS_VERSION = 71;', file_get_contents( EMCP_TOOLS_DIR . 'includes/admin/class-admin.php' ) );
	}

	public function test_a_new_site_starts_with_push_and_apply_off_and_read_on(): void {
		( new EMCP_Lite_Split_Admin() )->maybe_apply_default_disabled_tools();
		$disabled = get_option( 'emcp_tools_disabled_tools' );
		$this->assertContains( self::PUSH, $disabled );
		$this->assertContains( self::APPLY, $disabled );
		$this->assertNotContains( self::READ, $disabled );
	}

	public function test_a_site_that_had_the_old_tool_on_keeps_all_three_on(): void {
		$this->assertSame( array( 'custom/choice' ), $this->upgrade( array( 'custom/choice' ) ) );
	}

	public function test_a_site_that_had_the_old_tool_off_keeps_all_three_off(): void {
		$this->assertSame( array( 'custom/choice', self::READ, self::PUSH, self::APPLY ), $this->upgrade( array( self::OLD, 'custom/choice' ) ) );
	}

	/** The full plugin counts its own steps: its 3.24.3 left 82, which is past every step here. */
	public function test_a_site_that_came_from_the_full_plugin_keeps_its_choice(): void {
		$this->assertSame( array( 'custom/choice', self::READ, self::PUSH, self::APPLY ), $this->upgrade( array( self::OLD, 'custom/choice' ), '82' ) );
		$this->assertSame( '82', get_option( 'emcp_tools_defaults_applied' ) );
		$this->assertSame( array( 'custom/choice' ), $this->upgrade( array( 'custom/choice' ), '82' ) );
	}

	public function test_the_groups_and_the_catalog_list_the_new_tools_only(): void {
		$catalog = file_get_contents( EMCP_TOOLS_DIR . 'includes/admin/trait-admin-catalog.php' );
		$slugs   = EMCP_Lite_Split_Admin::cloud_tool_slugs();
		$this->assertNotContains( self::OLD, $slugs );
		$this->assertStringNotContainsString( self::OLD, $catalog );
		foreach ( array( self::READ, self::PUSH, self::APPLY ) as $slug ) {
			$this->assertContains( $slug, $slugs );
			$this->assertStringContainsString( "'$slug' => array(", $catalog );
			$this->assertTrue( EMCP_Lite_Edition::allows_tool( $slug ) );
		}
	}
}
