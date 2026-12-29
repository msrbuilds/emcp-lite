<?php
use PHPUnit\Framework\TestCase;

final class HarnessTest extends TestCase {
	protected function setUp(): void {
		emcp_lite_test_reset();
	}

	public function test_option_round_trip_and_cache_layer(): void {
		update_option( 'x', array( 'a' => 1 ) );
		emcp_lite_t()['options']['x'] = array( 'a' => 2 ); // Another process wrote the row.
		$this->assertSame( array( 'a' => 1 ), get_option( 'x' ), 'cached copy until cleared' );
		wp_cache_delete( 'x', 'options' );
		$this->assertSame( array( 'a' => 2 ), get_option( 'x' ) );
		delete_option( 'x' );
		$this->assertFalse( get_option( 'x' ) );
	}

	public function test_queued_http_response_and_recorded_call(): void {
		emcp_lite_queue_http( emcp_lite_http_response( 201, array( 'ok' => true ) ) );
		$res = wp_remote_post( 'https://emcptools.com/api/x', array( 'body' => 'b', 'timeout' => 5 ) );
		$this->assertSame( 201, wp_remote_retrieve_response_code( $res ) );
		$this->assertSame( array( 'ok' => true ), json_decode( wp_remote_retrieve_body( $res ), true ) );
		$this->assertCount( 1, emcp_lite_t()['http_calls'] );
		$this->assertSame( 'https://emcptools.com/api/x', emcp_lite_t()['http_calls'][0][0] );
		$this->assertInstanceOf( WP_Error::class, wp_remote_post( 'https://emcptools.com/api/y' ) );
	}

	public function test_lease_works_on_the_stub_options_table(): void {
		$lease = new EMCP_Tools_Lease();
		$this->assertTrue( $lease->acquire( 'n', 'a', 30 ) );
		$this->assertFalse( $lease->acquire( 'n', 'b', 30 ) );
		$this->assertTrue( $lease->release( 'n', 'a' ) );
		$this->assertTrue( $lease->acquire( 'n', 'b', 30 ) );
	}

	public function test_secret_round_trip(): void {
		$token = EMCP_Tools_Secret::encrypt( 'hello' );
		$this->assertTrue( EMCP_Tools_Secret::is_encrypted( $token ) );
		$this->assertSame( 'hello', EMCP_Tools_Secret::decrypt( $token ) );
	}
}
