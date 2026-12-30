<?php
/**
 * The write filter looked only at the decoded values of a
 * JSON string, so markup in a key, or split over a key and a value, passed it.
 *
 * @package EMCP_Lite
 */

use PHPUnit\Framework\TestCase;

require_once EMCP_TOOLS_DIR . 'includes/class-lite-edition.php';

final class MarkupFilterTest extends TestCase {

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

	/** @dataProvider code */
	public function test_code_is_refused( $value ): void {
		$this->assertInstanceOf( WP_Error::class, EMCP_Lite_Edition::validate_write( array( 'settings' => array( 'html' => $value ) ) ) );
	}

	public static function code(): array {
		return array(
			'plain'                  => array( '<img src=x onerror=a()>' ),
			'script'                 => array( '{"<script>a()</script>":1}' ),
			'JSON key'               => array( '{"<img src=x onerror=a()>":1}' ),
			'split over key + value' => array( '{"<img src=x ":" onerror=a() x>"}' ),
			'escaped quotes'         => array( '{"a":"<img src=x title=\" onerror=a() \">"}' ),
			'array key'              => array( array( '<img src=x onerror=a()>' => 1 ) ),
			'tag left open'          => array( '<img src=x onerror=a() ' ),
			'open in a quote'        => array( '<p>Hi</p><img src=x onerror="a(1>0)' ),
			'open, in JSON'          => array( '{"a":"<img src=x onerror=a() "}' ),
			'title inside SVG'       => array( '<svg><title><img src=x onerror=a()></title></svg>' ),
			'textarea, SVG, JSON'    => array( '{"a":"<svg><textarea><img src=x onerror=a()><\/textarea><\/svg>"}' ),
			'style attribute'        => array( '<p style="color:red">x</p>' ),
		);
	}

	/** @dataProvider content */
	public function test_ordinary_content_passes( $value ): void {
		$this->assertTrue( EMCP_Lite_Edition::validate_write( $value ) );
	}

	public static function content(): array {
		return array(
			'html'          => array( '<p class="lead one">Photo <a href="https://example.com">on</a></p>' ),
			'elementor'     => array( '[{"id":"a1","settings":{"editor":"<p class=\"btn on style\"><img alt=\"Photo on the beach\" src=\"a.jpg\"><\/p>"},"elements":[]}]' ),
			'on = in JSON'  => array( '{"html":"<img alt=\"Turn it on = faster\" src=\"x.png\">"}' ),
			'style = JSON'  => array( '{"html":"<a title=\"Choose style = modern\" href=\"\/x\">a<\/a>"}' ),
			'SVG title'     => array( '<svg viewBox="0 0 1 1"><title>Phone</title><path d="M0 0"/></svg>' ),
			'open bracket'  => array( 'if a <b then c' ),
			'less than'     => array( '{"text":"5 < 6 and on"}' ),
			'number, null'  => array( array( 1, null, true ) ),
		);
	}
}
