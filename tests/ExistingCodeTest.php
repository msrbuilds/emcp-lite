<?php
/** Code that is on the page already does not block other changes (1.0.22). */

use PHPUnit\Framework\TestCase;

require_once EMCP_TOOLS_DIR . 'includes/class-lite-edition.php';

final class ExistingCodeTest extends TestCase {
	protected function setUp(): void {
		if ( ! class_exists( 'WP_HTML_Tag_Processor' ) ) {
			$dir = ( getenv( 'EMCP_WP_ROOT' ) ?: dirname( __DIR__, 4 ) ) . '/wp-includes/';
			if ( is_file( $dir . 'html-api/class-wp-html-tag-processor.php' ) ) {
				foreach ( array( 'compat.php', 'utf8.php', 'class-wp-token-map.php', 'html-api/html5-named-character-references.php', 'html-api/class-wp-html-attribute-token.php', 'html-api/class-wp-html-span.php', 'html-api/class-wp-html-text-replacement.php', 'html-api/class-wp-html-decoder.php', 'html-api/class-wp-html-tag-processor.php' ) as $file ) {
					if ( is_file( $dir . $file ) ) {
						require_once $dir . $file;
					}
				}
			}
		}
		if ( ! class_exists( 'WP_HTML_Tag_Processor' ) ) {
			$this->markTestSkipped( 'Needs the HTML API of a WordPress install.' );
		}
	}

	private static function page( array $change = array(), array $extra = array() ): array {
		return array(
			array(
				'id' => 'c1', 'elType' => 'container', 'settings' => array( 'custom_css' => 'selector{color:red}' ), 'elements' => array_merge( array(
					array_replace_recursive( array( 'id' => 'h1', 'elType' => 'widget', 'widgetType' => 'heading', 'settings' => array( 'title' => 'Old' ), 'elements' => array() ), $change['h1'] ?? array() ),
					array_replace_recursive( array( 'id' => 'x1', 'elType' => 'widget', 'widgetType' => 'html', 'settings' => array( 'html' => '<script>a()</script>', 'custom_css' => 'selector{top:0}' ), 'elements' => array() ), $change['x1'] ?? array() ),
				), $extra ),
			),
		);
	}

	private function ok( array $new, $stored = null ): bool {
		return true === EMCP_Lite_Edition::validate_elements( $new, $stored ?? self::page() );
	}

	public function test_the_heading_beside_custom_css_can_be_changed(): void {
		$this->assertTrue( $this->ok( self::page( array( 'h1' => array( 'settings' => array( 'title' => 'Compassionate <span class="orange_hd">Physiotherapy</span>' ) ) ) ) ) );
		$moved = self::page();
		$moved = array( $moved[0]['elements'][1], array( 'elements' => array( $moved[0]['elements'][0] ) ) + $moved[0] );
		$this->assertTrue( $this->ok( $moved ), 'moving an element with code' );
	}

	public function test_new_or_changed_code_is_still_refused(): void {
		$cases = array(
			'css on another element' => self::page( array( 'h1' => array( 'settings' => array( 'custom_css' => 'selector{color:red}' ) ) ) ),
			'changed css'            => self::page( array( 'x1' => array( 'settings' => array( 'custom_css' => 'selector{top:1px}' ) ) ) ),
			'changed script'         => self::page( array( 'x1' => array( 'settings' => array( 'html' => '<script>b()</script>' ) ) ) ),
			'script in the heading'  => self::page( array( 'h1' => array( 'settings' => array( 'title' => '<img src=x onerror=a()>' ) ) ) ),
			'same id, other widget'  => self::page( array( 'x1' => array( 'widgetType' => 'heading' ) ) ),
			'copy with a new id'     => self::page( array(), array( array( 'id' => 'x2', 'elType' => 'widget', 'widgetType' => 'html', 'settings' => array( 'html' => '<script>a()</script>' ), 'elements' => array() ) ) ),
			'the same id twice'      => self::page( array(), array( self::page()[0]['elements'][1] ) ),
			'nested in a new one'    => self::page( array(), array( array( 'id' => 'n1', 'elType' => 'container', 'settings' => array(), 'elements' => array( array( 'id' => 'n2', 'settings' => array( 'custom_css' => 'a{}' ) ) ) ) ) ),
		);
		foreach ( $cases as $name => $page ) {
			$this->assertFalse( $this->ok( $page ), $name );
		}
		foreach ( array( '', array(), false ) as $nothing ) {
			$this->assertFalse( $this->ok( self::page(), $nothing ), 'nothing stored' );
		}
	}

	private static function block( string $html, array $inner = array(), string $name = 'core/group' ): array {
		return array( 'blockName' => $name, 'attrs' => array(), 'innerBlocks' => $inner, 'innerHTML' => $html, 'innerContent' => $inner ? array( $html, null, '</div>' ) : array( $html ) );
	}

	public function test_blocks(): void {
		$styled = self::block( '<div style="padding:1px">', array( self::block( '<p>Old</p>', array(), 'core/paragraph' ) ) );
		$new    = self::block( '<div style="padding:1px">', array( self::block( '<p>New</p>', array(), 'core/paragraph' ) ) );
		$this->assertTrue( EMCP_Lite_Edition::validate_blocks( array( $new ), array( $styled ) ) );
		foreach ( array( self::block( '<div style="padding:2px">' ), self::block( '<div style="padding:1px">', array( self::block( '<script>a()</script>', array(), 'core/html' ) ) ), self::block( '<div style="padding:1px"></div>', array(), 'core/html' ) ) as $bad ) {
			$this->assertInstanceOf( WP_Error::class, EMCP_Lite_Edition::validate_blocks( array( $bad ), array( $styled ) ) );
		}
		$html = self::block( '<script>// a b()</script>', array(), 'core/html' );
		$this->assertTrue( EMCP_Lite_Edition::validate_blocks( array( $html, self::block( '<p>x</p>' ) ), array( $html ) ) );
		foreach ( array( array( $html, $html ), array( self::block( "<script>// a\nb()</script>", array(), 'core/html' ) ) ) as $bad ) {
			$this->assertInstanceOf( WP_Error::class, EMCP_Lite_Edition::validate_blocks( $bad, array( $html ) ) );
		}
	}
}
