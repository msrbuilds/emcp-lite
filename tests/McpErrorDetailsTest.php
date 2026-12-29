<?php
/**
 * Over MCP a refused call reaches the agent as text only: the adapter keeps a WP_Error's message
 * and drops its code and data. EMCP's own tools add the code and the small data an agent acts on
 * (version, history_id) to the message.
 *
 * @package EMCP_Lite
 */

use PHPUnit\Framework\TestCase;

require_once EMCP_TOOLS_DIR . 'includes/class-schema-compat.php';

if ( ! function_exists( 'wp_json_encode' ) ) {
	function wp_json_encode( $data, $options = 0, $depth = 512 ) {
		return json_encode( $data, $options, $depth );
	}
}

final class McpErrorDetailsTest extends TestCase {

	protected function setUp(): void {
		if ( ! method_exists( \EMCP_Tools_Schema_Compat::class, 'describe_error' ) ) {
			$this->markTestSkipped( 'This branch does not have describe_error() yet (fix/mcp-error-details, 3b4da39).' );
		}
	}

	private function describe( $result, string $tool = 'emcp-tools-jet-reviews-write' ) {
		return \EMCP_Tools_Schema_Compat::describe_error( $result, array(), $tool );
	}

	public function test_code_and_useful_data_reach_the_message(): void {
		$r = $this->describe( new \WP_Error( 'conflict', 'This review has changed since you read it.', array( 'status' => 409, 'version' => 'abc123' ) ) );
		$this->assertInstanceOf( \WP_Error::class, $r );
		$this->assertSame( 'conflict', $r->get_error_code() );
		$this->assertStringStartsWith( 'This review has changed since you read it.', $r->get_error_message() );
		$this->assertStringContainsString( '(error code: conflict)', $r->get_error_message() );
		$this->assertStringContainsString( '"version":"abc123"', $r->get_error_message() );
		$this->assertStringNotContainsString( 'status', $r->get_error_message() );
		$this->assertSame( array( 'status' => 409, 'version' => 'abc123' ), $r->get_error_data() );
	}

	public function test_partial_write_names_its_history_entry(): void {
		$r = $this->describe( new \WP_Error( 'partial_write', 'Undo it from History.', array( 'history_id' => '4332293eab01' ) ) );
		$this->assertStringContainsString( '"history_id":"4332293eab01"', $r->get_error_message() );
	}

	public function test_secrets_rows_and_long_values_stay_out(): void {
		$r   = $this->describe(
			new \WP_Error(
				'write_failed',
				'Nothing was changed.',
				array(
					'api_token'   => 'S3CRET',
					'password'    => 'hunter2',
					'before'      => array( 'row' => array( 'id' => 1, 'content' => 'private' ) ),
					'note'        => str_repeat( 'x', 500 ),
					'missing'     => array( 'title', 'slug' ),
				)
			)
		);
		$msg = $r->get_error_message();
		$this->assertStringNotContainsString( 'S3CRET', $msg );
		$this->assertStringNotContainsString( 'hunter2', $msg );
		$this->assertStringNotContainsString( 'private', $msg );
		$this->assertStringNotContainsString( str_repeat( 'x', 300 ), $msg );
		$this->assertStringContainsString( '"missing":["title","slug"]', $msg );
	}

	public function test_only_allowlisted_keys_reach_the_agent(): void {
		// Plugin error text, emails and captured output stay out.
		if ( ! method_exists( \EMCP_Tools_Schema_Compat::class, 'shown_error_key' ) ) {
			$this->markTestSkipped( 'This branch shows error data through the older denylist.' );
		}
		$r   = $this->describe(
			new \WP_Error(
				'email_exists',
				'That email is taken.',
				array(
					'email'           => 'someone@example.com',
					'cause'           => 'SQLSTATE[23000] Duplicate entry for key',
					'output'          => 'Warning in /var/www/html/wp-content/x.php',
					'detail'          => 'syntax error',
					'current_version' => 'v2',
					'post_id'         => 12,
					'ids'             => array( 3, 4 ),
				)
			)
		);
		$msg = $r->get_error_message();
		foreach ( array( 'someone@example.com', 'SQLSTATE', '/var/www', 'syntax error' ) as $leak ) {
			$this->assertStringNotContainsString( $leak, $msg );
		}
		$this->assertStringContainsString( '"current_version":"v2"', $msg );
		$this->assertStringContainsString( '"post_id":12', $msg );
		$this->assertStringContainsString( '"ids":[3,4]', $msg );
	}

	public function test_other_tools_and_results_are_left_alone(): void {
		$e = new \WP_Error( 'x', 'From another plugin.' );
		$this->assertSame( $e, $this->describe( $e, 'other-plugin-tool' ) );
		$this->assertSame( array( 'ok' => true ), $this->describe( array( 'ok' => true ) ) );
		$core = new \WP_Error( 'y', 'Core.' );
		$this->assertSame( 'Core.', $this->describe( $core, 'core-get-site-info' )->get_error_message() );
	}

	public function test_a_message_that_already_names_its_code_is_not_repeated(): void {
		$r = $this->describe( new \WP_Error( 'conflict', 'Read it again.' ) );
		$again = $this->describe( $r );
		$this->assertSame( 1, substr_count( $again->get_error_message(), 'error code:' ) );
	}

	public function test_registered_on_the_adapter_filter(): void {
		$this->assertTrue( method_exists( \EMCP_Tools_Schema_Compat::class, 'describe_error' ) );
		$src = (string) file_get_contents( EMCP_TOOLS_DIR . 'includes/class-bootstrap.php' );
		$this->assertMatchesRegularExpression( "/'mcp_adapter_tool_call_result',\s*array\( 'EMCP_Tools_Schema_Compat', 'describe_error' \)/", $src );
	}
}
