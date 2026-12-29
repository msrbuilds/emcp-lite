<?php
/**
 * An export without Elementor content is refused: export-content used to write a
 * file with an empty elementor_data and report success, and a page whose data
 * could not be read replaced its good mirror file with an empty one.
 */

use PHPUnit\Framework\TestCase;

final class ContentMirrorEmptyExportTest extends TestCase {

	private const TREE = '[{"id":"abc1234","elType":"container"}]';

	private static array $out = array();

	public static function setUpBeforeClass(): void {
		$raw       = (string) shell_exec( escapeshellarg( PHP_BINARY ) . ' ' . escapeshellarg( __DIR__ . '/fixtures/empty-export.php' ) );
		self::$out = json_decode( $raw, true ) ?? array( 'raw' => $raw );
	}

	private function check( string $case, $expected ): void {
		$this->assertArrayHasKey( $case, self::$out, wp_json_encode( self::$out ) );
		$this->assertSame( $expected, self::$out[ $case ] );
	}

	public function test_a_page_not_built_with_elementor_is_refused_and_writes_nothing(): void {
		$this->check( 'plain page', 'not_elementor' );
		$this->check( 'plain page files', 0 );
	}

	public function test_the_same_answer_comes_back_while_elementor_is_off(): void {
		$this->check( 'plain page, off', 'not_elementor' );
	}

	public function test_unreadable_elementor_data_keeps_the_existing_export(): void {
		$this->check( 'elementor page', self::TREE );
		$this->check( 'elementor page, off', 'elementor_not_ready' );
		$this->check( 'file kept, off', self::TREE );
	}

	public function test_elementor_pages_and_templates_that_are_really_empty_still_export(): void {
		$this->check( 'empty builder page', '[]' );
		$this->check( 'empty template', '[]' );
	}

	public function test_elementor_data_on_a_page_switched_back_to_wordpress_still_exports(): void {
		$this->check( 'switched back page', self::TREE );
	}

	public function test_leftover_empty_data_on_a_wordpress_page_is_refused(): void {
		$this->check( 'leftover empty data', 'not_elementor' );
	}

	public function test_damaged_elementor_data_keeps_the_existing_export(): void {
		$this->check( 'damaged page', 'read_failed' );
		$this->check( 'file kept, damaged', self::TREE );
		$this->check( 'repaired page', self::TREE );
	}

	public function test_a_builder_page_saved_empty_still_exports(): void {
		$this->check( 'saved empty page', '[]' );
	}
}
