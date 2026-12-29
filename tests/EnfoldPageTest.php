<?php
/**
 * Pages built with Enfold's layout builder: their content is refused, in a process of its own.
 *
 * @package EMCP_Tools\Tests
 */

namespace EMCP_Tools\Tests;

use PHPUnit\Framework\TestCase;

final class EnfoldPageTest extends TestCase {

	public function test_the_content_of_a_builder_page_is_refused(): void {
		exec( escapeshellarg( PHP_BINARY ) . ' ' . escapeshellarg( __DIR__ . '/fixtures/enfold-page.php' ) . ' 2>&1', $lines, $code );
		$this->assertSame( array( 'done' ), $lines );
		$this->assertSame( 0, $code );
	}
}
