<?php
/**
 * Astra settings: values are checked before they reach Astra's CSS, and the old header/footer layout keys are refused while Astra's
 * Header/Footer Builder is on, because Astra ignores them.
 *
 * @package EMCP_Tools\Tests
 */

namespace EMCP_Tools\Tests;

require_once __DIR__ . '/fixtures/astra-builder-helper.php';
require_once dirname( __DIR__ ) . '/includes/abilities/class-theme-integration.php';
require_once dirname( __DIR__ ) . '/includes/abilities/class-astra-integration.php';

use PHPUnit\Framework\TestCase;

final class AstraHeaderFooterKeysTest extends TestCase {

	protected function setUp(): void {
		emcp_lite_test_reset();
		$GLOBALS['_astra_builder_on'] = false;
		update_option( 'astra-settings', array( 'theme-color' => '#0170b9' ) );
	}

	private function it(): \EMCP_Tools_Astra_Integration {
		return new \EMCP_Tools_Astra_Integration();
	}

	/** With Astra's Header/Footer Builder on, Astra ignores these three keys. */
	public function test_update_settings_refuses_old_header_footer_keys_while_the_builder_is_on(): void {
		$GLOBALS['_astra_builder_on'] = true;
		$before = get_option( 'astra-settings' );
		$out    = $this->it()->execute_update_settings(
			array( 'values' => array( 'header-layouts' => 'header-main-layout-2', 'footer-adv' => 'layout-4', 'footer-sml-layout' => 'footer-sml-layout-2' ) )
		);
		$this->assertSame( array(), $out['updated'] );
		$this->assertSame( array(), $out['skipped'] );
		$this->assertSame( array( 'header-layouts', 'footer-adv', 'footer-sml-layout' ), array_keys( $out['rejected'] ) );
		$this->assertStringContainsString( 'astra-update-header-builder', $out['rejected']['header-layouts'] );
		$this->assertStringContainsString( 'Customizer', $out['rejected']['header-layouts'] );
		$this->assertSame( $before, get_option( 'astra-settings' ), 'nothing refused is written' );
	}

	public function test_update_settings_writes_the_rest_of_a_mixed_call(): void {
		$GLOBALS['_astra_builder_on'] = true;
		$out = $this->it()->execute_update_settings( array( 'values' => array( 'footer-adv' => 'layout-4', 'theme-color' => '#123456' ) ) );
		$this->assertSame( array( 'theme-color' ), $out['updated'] );
		$this->assertSame( array( 'footer-adv' ), array_keys( $out['rejected'] ) );
		$this->assertSame( '#123456', get_option( 'astra-settings' )['theme-color'] );
		$this->assertArrayNotHasKey( 'footer-adv', get_option( 'astra-settings' ) );
	}

	public function test_update_settings_writes_old_header_footer_keys_while_the_builder_is_off(): void {
		$out = $this->it()->execute_update_settings( array( 'values' => array( 'footer-adv' => 'layout-4' ) ) );
		$this->assertSame( array( 'footer-adv' ), $out['updated'] );
		$this->assertSame( array(), $out['rejected'] );
		$this->assertSame( 'layout-4', get_option( 'astra-settings' )['footer-adv'] );
	}

	public function test_get_settings_marks_the_old_header_footer_keys_as_unused_while_the_builder_is_on(): void {
		$off = $this->it()->execute_get_settings( array() );
		$this->assertArrayNotHasKey( 'in_use', $off['settings']['header-layouts'] );
		$this->assertArrayNotHasKey( 'note', $off );

		$GLOBALS['_astra_builder_on'] = true;
		$on = $this->it()->execute_get_settings( array() );
		foreach ( array( 'header-layouts', 'footer-adv', 'footer-sml-layout' ) as $key ) {
			$this->assertFalse( $on['settings'][ $key ]['in_use'], $key );
		}
		$this->assertArrayNotHasKey( 'in_use', $on['settings']['theme-color'] );
		$this->assertStringContainsString( 'astra-update-footer-builder', $on['note'] );

		$colors = $this->it()->execute_get_settings( array( 'group' => 'colors' ) );
		$this->assertArrayNotHasKey( 'note', $colors, 'no note when none of the keys is listed' );
	}

	public function test_update_settings_refuses_values_that_could_break_out_of_css(): void {
		$out = $this->it()->execute_update_settings(
			array(
				'values' => array(
					'theme-color'        => 'red;}</style><script>alert(1)</script>',
					'link-color'         => 'url(//evil/x.png)',
					'body-font-family'   => "Inter; } body { display:none",
					'font-family-h1'     => '</style><script>',
					'font-size-body'     => array( 'desktop' => '16px;}', 'desktop-unit' => 'px' ),
					'site-content-width' => '1200px;}',
					'site-layout'        => 'ast-full-width-layout"><script>',
				),
			)
		);
		$this->assertSame( array(), $out['updated'] );
		$this->assertCount( 7, $out['rejected'] );
		$this->assertSame( '#0170b9', get_option( 'astra-settings' )['theme-color'], 'nothing refused is written' );
	}
	public function test_update_settings_accepts_astra_values(): void {
		$out = $this->it()->execute_update_settings(
			array(
				'values' => array(
					'theme-color'        => 'var(--ast-global-color-0)',
					'text-color'         => 'rgba(0,0,0,0.8)',
					'link-color'         => '#1E73BE',
					'body-font-family'   => "'Inter', sans-serif",
					'font-family-h1'     => 'inherit',
					'font-size-body'     => array( 'desktop' => 17, 'tablet' => '16', 'mobile' => '', 'desktop-unit' => 'px', 'tablet-unit' => 'rem', 'mobile-unit' => 'px' ),
					'site-content-width' => 1140,
					'site-layout'        => 'ast-full-width-layout',
					'header-layouts'     => 'header-main-layout-2',
				),
			)
		);
		$this->assertSame( array(), $out['rejected'] );
		$saved = get_option( 'astra-settings' );
		$this->assertSame( "'Inter', sans-serif", $saved['body-font-family'] );
		$this->assertSame( array( 'desktop' => 17, 'tablet' => 16, 'mobile' => '', 'desktop-unit' => 'px', 'tablet-unit' => 'rem', 'mobile-unit' => 'px' ), $saved['font-size-body'] );
		$this->assertSame( 1140, $saved['site-content-width'] );
	}}
