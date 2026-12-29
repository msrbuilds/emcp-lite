<?php
/**
 * Blocksy, Yoast SEO, WPForms, Flamingo and FluentSMTP ship in Lite (1.0.21).
 *
 * @package EMCP_Tools\Tests
 */

namespace EMCP_Tools\Tests;

use PHPUnit\Framework\TestCase;

final class FreeIntegrationsTest extends TestCase {

	private const FILES = array(
		'includes/abilities/class-blocksy-theme-integration.php',
		'includes/abilities/class-blocksy-blocks-integration.php',
		'includes/blocks-catalog/class-blocksy-blocks-catalog.php',
		'includes/abilities/seo/class-yoast-integration.php',
		'includes/abilities/forms/class-wpforms-integration.php',
		'includes/abilities/flamingo/class-flamingo-api.php',
		'includes/abilities/flamingo/class-flamingo-writer.php',
		'includes/abilities/flamingo/class-flamingo-integration.php',
		'includes/abilities/fluentsmtp/class-fluentsmtp-api.php',
		'includes/abilities/fluentsmtp/class-fluentsmtp-integration.php',
	);

	private static function src( string $rel ): string {
		return (string) file_get_contents( dirname( __DIR__ ) . '/' . $rel );
	}

	public function test_the_files_ship_without_licence_checks_or_the_free_text_domain(): void {
		foreach ( self::FILES as $rel ) {
			$src = self::src( $rel );
			$this->assertNotSame( '', $src, $rel );
			$this->assertStringNotContainsString( 'can_use_premium_code', $src, $rel );
			$this->assertStringNotContainsString( 'emcp_tools_fs', $src, $rel );
			$this->assertSame( 0, preg_match( "/,\\s*'emcp-tools'\\s*\\)/", $src ), $rel . ' uses the emcp-lite text domain' );
		}
	}

	public function test_they_are_loaded_registered_and_listed_as_free(): void {
		$boot = self::src( 'includes/class-bootstrap.php' ) . self::src( 'includes/class-map.php' );
		foreach ( self::FILES as $rel ) {
			$this->assertStringContainsString( $rel, $boot, $rel . ' is loaded' );
		}
		$reg = self::src( 'includes/abilities/class-ability-registrar.php' );
		foreach ( array( 'Flamingo', 'Fluentsmtp', 'WPForms', 'Yoast', 'Blocksy_Theme' ) as $name ) {
			$this->assertStringContainsString( 'new EMCP_Tools_' . $name . '_Integration()', $reg, $name . ' registers' );
		}
		$cat = self::src( 'includes/admin/trait-admin-catalog.php' );
		$this->assertStringContainsString( "'wp_flamingo' => array(", $cat );
		$this->assertStringContainsString( "'wp_fluentsmtp' => array(", $cat );
		$this->assertSame( 0, preg_match( "/'pro'\\s*=>\\s*true,\\s*'label'\\s*=>\\s*__\\( '(WPForms|Yoast SEO)'/", $cat ) );
		$this->assertStringContainsString( "'class'=>'EMCP_Tools_Blocksy_Blocks_Integration'", self::src( 'includes/class-page-builders.php' ) );
		$settings = self::src( 'includes/admin/trait-admin-settings.php' );
		$this->assertStringContainsString( "'emcp-tools/flamingo-write'", $settings );
		$this->assertStringContainsString( "'emcp-tools/fluentsmtp-write'", $settings );
		$this->assertMatchesRegularExpression( "/applied < 70 \\) \\{[^}]*'yoast-read'[^}]*\\\$strip\\[\\]/s", $settings, 'step 70 switches the read tools back on' );
	}
}
