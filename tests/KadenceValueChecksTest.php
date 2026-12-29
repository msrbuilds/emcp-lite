<?php
/**
 * Kadence settings: values are checked before they reach Kadence's CSS, and the
 * palette goes to the option Kadence reads.
 *
 * @package EMCP_Tools\Tests
 */

namespace EMCP_Tools\Tests {

require_once dirname( __DIR__ ) . '/includes/abilities/class-theme-integration.php';
require_once dirname( __DIR__ ) . '/includes/abilities/class-kadence-integration.php';

use PHPUnit\Framework\TestCase;

final class KadenceValueChecksTest extends TestCase {

	protected function setUp(): void {
		emcp_lite_test_reset();
		$GLOBALS['_kadence_mods'] = array();
	}

	private function pack(): \EMCP_Tools_Kadence_Integration {
		return new \EMCP_Tools_Kadence_Integration();
	}

	public function test_update_settings_writes_allowlisted_and_skips_the_rest(): void {
		$res = $this->pack()->execute_update_settings( array( 'values' => array(
			'content_width' => array( 'size' => 1140, 'unit' => 'px' ),
			'not_a_key'     => 1,
		) ) );
		$this->assertSame( array( 'content_width' ), $res['updated'] );
		$this->assertSame( array( 'not_a_key' ), $res['skipped'] );
		// Written as a theme_mod and read back through get-settings.
		$this->assertSame( array( 'size' => 1140, 'unit' => 'px' ), get_theme_mod( 'content_width' ) );
		$read = $this->pack()->execute_get_settings( array( 'keys' => array( 'content_width' ) ) );
		$this->assertSame( 1140, $read['settings']['content_width']['value']['size'] );
	}

	public function test_update_settings_refuses_values_that_could_break_out_of_css(): void {
		$res = $this->pack()->execute_update_settings(
			array(
				'values' => array(
					'link_color'         => array( 'highlight' => 'red;}</style><script>alert(1)</script>' ),
					'base_font'          => array( 'family' => 'Inter; } body { display:none', 'size' => array( 'desktop' => 17 ) ),
					'buttons_background' => array( 'color' => 'url(//evil/x.png)' ),
					'header_main_background' => array( 'desktop' => array( 'image' => 'javascript:alert(1)' ) ),
					'content_width'      => array( 'size' => 1140, '<bad key>' => 'px' ),
					'page_layout'        => 'normal"><script>',
					'global_palette'     => str_repeat( 'a', 10 ),
				),
			)
		);
		$this->assertSame( array(), $res['updated'] );
		$this->assertCount( 7, $res['rejected'] );
		$this->assertSame( array(), $GLOBALS['_kadence_mods'], 'nothing refused is written' );
	}

	public function test_update_settings_accepts_kadence_values(): void {
		$values = array(
			'link_color'     => array( 'highlight' => 'palette1', 'highlight-alt' => 'rgba(10,20,30,0.5)', 'style' => 'standard' ),
			'base_font'      => array( 'size' => array( 'desktop' => 17, 'mobile' => 15 ), 'sizeType' => 'px', 'lineHeight' => array( 'desktop' => 1.6 ), 'family' => "'Inter', sans-serif", 'google' => true, 'weight' => '400', 'variant' => 'regular', 'color' => 'palette4' ),
			'global_palette' => array( 'palette' => self::slots( 9 ), 'active' => 'palette' ),
			'header_main_background' => array( 'desktop' => array( 'color' => 'var(--global-palette9)' ) ),
			'page_layout'    => 'right-sidebar',
		);
		$res = $this->pack()->execute_update_settings( array( 'values' => $values ) );
		$this->assertSame( array(), $res['rejected'] );
		$this->assertSame( $values['base_font'], get_theme_mod( 'base_font' ) );
		$this->assertSame( 'right-sidebar', get_theme_mod( 'page_layout' ) );
	}

	/**
	 * @param int $n Number of slots.
	 * @return array
	 */
	private static function slots( int $n, string $color = '#112233' ): array {
		$out = array();
		for ( $i = 1; $i <= $n; $i++ ) {
			$out[] = array( 'color' => $color, 'slug' => 'palette' . $i, 'name' => 'Palette Color ' . $i );
		}
		return $out;
	}

	public function test_global_palette_is_written_to_kadences_palette_option(): void {
		// Kadence reads its palette from the kadence_global_palette option (a JSON
		// string), never from a theme_mod.
		$stored = array( 'palette' => self::slots( 15 ), 'second-palette' => self::slots( 15, '#445566' ), 'third-palette' => self::slots( 15 ), 'active' => 'palette' );
		update_option( 'kadence_global_palette', wp_json_encode( $stored ) );

		$new = self::slots( 9, '#ff0000' );
		$new[0]['name'] = 'Brand <b>';
		$res = $this->pack()->execute_update_settings( array( 'values' => array( 'global_palette' => array( 'palette' => $new, 'active' => 'second-palette' ) ) ) );
		$this->assertSame( array( 'global_palette' ), $res['updated'] );
		$this->assertArrayNotHasKey( 'global_palette', $GLOBALS['_kadence_mods'] );

		$saved = json_decode( get_option( 'kadence_global_palette' ), true );
		$this->assertSame( 'second-palette', $saved['active'] );
		$this->assertCount( 9, $saved['palette'] );
		$this->assertSame( '#ff0000', $saved['palette'][0]['color'] );
		$this->assertSame( 'Brand', $saved['palette'][0]['name'] );
		$this->assertSame( $stored['second-palette'], $saved['second-palette'], 'palettes not sent are kept' );

		$read = $this->pack()->execute_get_settings( array( 'keys' => array( 'global_palette' ) ) );
		$this->assertSame( $saved, $read['settings']['global_palette']['value'] );
		$this->assertStringContainsString( 'second-palette', $read['settings']['global_palette']['shape'] );
	}

	public function test_global_palette_refuses_what_kadence_cannot_use(): void {
		$out_of_order           = self::slots( 9 );
		$out_of_order[0]['slug'] = 'palette2';
		$bad_color               = self::slots( 9 );
		$bad_color[3]['color']   = 'red;}body{display:none';
		foreach ( array(
			'too few'      => array( 'palette' => self::slots( 8 ) ),
			'too many'     => array( 'palette' => self::slots( 16 ) ),
			'out of order' => array( 'palette' => $out_of_order ),
			'bad color'    => array( 'palette' => $bad_color ),
			'bad active'   => array( 'active' => 'fourth-palette' ),
			'unknown key'  => array( 'second' => self::slots( 9 ) ),
			'empty'        => array(),
		) as $label => $value ) {
			$res = $this->pack()->execute_update_settings( array( 'values' => array( 'global_palette' => $value ) ) );
			$this->assertArrayHasKey( 'global_palette', $res['rejected'], $label );
		}
		$this->assertFalse( get_option( 'kadence_global_palette' ), 'nothing refused is written' );
	}

	public function test_update_settings_requires_values(): void {
		$res = $this->pack()->execute_update_settings( array() );
		$this->assertInstanceOf( \WP_Error::class, $res );
		$this->assertSame( 'missing_values', $res->get_error_code() );
	}
}

}

namespace {
	// Theme mods, for the code under test.
	if ( ! function_exists( 'set_theme_mod' ) ) {
		function set_theme_mod( $name, $value ) {
			$GLOBALS['_kadence_mods'][ $name ] = $value;
			return true;
		}
	}
	if ( ! function_exists( 'get_theme_mod' ) ) {
		function get_theme_mod( $name, $default = false ) {
			return $GLOBALS['_kadence_mods'][ $name ] ?? $default;
		}
	}
}
