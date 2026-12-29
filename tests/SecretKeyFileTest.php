<?php
/**
 * Sites whose wp-config.php holds no security keys (1.0.22): the key lies in a file,
 * because WordPress's own replacement keys lie in the database, next to the secrets.
 *
 * @package EMCP_Tools\Tests
 */

use EMCP_Tools_Secret as Secret;
use PHPUnit\Framework\TestCase;

final class SecretKeyFileTest extends TestCase {
	private const SAMPLE = 'put your unique phrase here';
	private string $file;

	protected function setUp(): void {
		$this->file             = sys_get_temp_dir() . '/emcp-key-' . bin2hex( random_bytes( 6 ) ) . '.php';
		Secret::$file           = $this->file;
		emcp_lite_test_reset();
		EMCP_Tools_Optin_State::use_cipher( null, null );
	}

	protected function tearDown(): void {
		Secret::$file      = null;
		Secret::$constants = null;
		@unlink( $this->file );
	}

	/** What 1.0.21 and older wrote for a pair of constants. */
	private static function old_token( string $plain, string $auth, string $secure ): string {
		$key   = sodium_crypto_generichash( $auth . $secure . 'emcp-tools-secret-v1', '', 32 );
		$nonce = random_bytes( SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
		return Secret::PREFIX . 's:' . base64_encode( $nonce . sodium_crypto_secretbox( $plain, $nonce, $key ) );
	}

	private static function opens_with_public_key( string $token, string $auth = '', string $secure = '' ): bool {
		$raw = base64_decode( substr( $token, strlen( Secret::PREFIX ) + 2 ) );
		return false !== sodium_crypto_secretbox_open( substr( $raw, 24 ), substr( $raw, 0, 24 ), sodium_crypto_generichash( $auth . $secure . 'emcp-tools-secret-v1', '', 32 ) );
	}

	public function test_which_keys_are_private(): void {
		foreach ( array( array( '', '' ), array( self::SAMPLE, self::SAMPLE ), array( ' ', '' ) ) as $keys ) {
			$this->assertFalse( Secret::is_private_key( ...$keys ) );
		}
		$this->assertTrue( Secret::is_private_key( self::SAMPLE, 'k3!random' ) );
	}

	public function test_a_site_with_its_own_keys_is_not_touched(): void {
		Secret::$constants = array( 'own-auth', 'own-secure' );
		$this->assertSame( 'old', Secret::decrypt( self::old_token( 'old', 'own-auth', 'own-secure' ) ) );
		$this->assertTrue( self::opens_with_public_key( Secret::encrypt( 'new' ), 'own-auth', 'own-secure' ), 'the same key as before' );
		$this->assertNull( Secret::reseal( self::old_token( 'old', 'own-auth', 'own-secure' ) ) );
		$this->assertFileDoesNotExist( $this->file );
	}

	public function test_without_keys_a_file_holds_one(): void {
		foreach ( array( array( '', '' ), array( self::SAMPLE, self::SAMPLE ) ) as $keys ) {
			Secret::$constants = $keys;
			$token             = Secret::encrypt( 'secret' );
			$this->assertFalse( self::opens_with_public_key( $token, ...$keys ) );
			$this->assertSame( 'secret', Secret::decrypt( $token ) );
			$this->assertTrue( Secret::has_private_key() );
		}
		$this->assertStringStartsWith( '<?php exit;', (string) file_get_contents( $this->file ) );
		$first = file_get_contents( $this->file );
		Secret::encrypt( 'again' );
		$this->assertSame( $first, file_get_contents( $this->file ), 'one key, kept' );
	}

	public function test_old_values_stay_readable_and_are_sealed_again(): void {
		Secret::$constants = array( '', '' );
		$old               = self::old_token( 'secret', '', '' );
		$this->assertSame( 'secret', Secret::decrypt( $old ) );
		$new = Secret::reseal( $old );
		$this->assertFalse( self::opens_with_public_key( (string) $new ) );
		$this->assertSame( 'secret', Secret::decrypt( (string) $new ) );
		$this->assertNull( Secret::reseal( (string) $new ), 'nothing left to do' );
		$this->assertNull( Secret::reseal( 'plain text' ) );
	}

	public function test_keys_added_later_do_not_lose_the_values(): void {
		Secret::$constants = array( '', '' );
		$token             = Secret::encrypt( 'secret' );
		$old               = self::old_token( 'older', '', '' );
		Secret::$constants = array( 'own-auth', 'own-secure' );
		$this->assertSame( array( 'secret', 'older' ), array( Secret::decrypt( $token ), Secret::decrypt( $old ) ) );
	}

	public function test_a_folder_that_cannot_be_written_keeps_everything_working(): void {
		Secret::$constants = array( '', '' );
		Secret::$file      = sys_get_temp_dir() . '/emcp-missing-' . bin2hex( random_bytes( 4 ) ) . '/key.php';
		$this->assertFalse( Secret::has_private_key() );
		$token = Secret::encrypt( 'secret' );
		$this->assertSame( 'secret', Secret::decrypt( $token ) );
		$this->assertNull( Secret::reseal( $token ) );
	}

	public function test_a_damaged_key_file_is_not_replaced(): void {
		Secret::$constants = array( '', '' );
		file_put_contents( $this->file, '<?php exit; // half' );
		$this->assertFalse( Secret::has_private_key() );
		$this->assertSame( '<?php exit; // half', file_get_contents( $this->file ) );
	}

	public function test_the_data_sharing_credential_is_sealed_again(): void {
		require_once EMCP_TOOLS_DIR . 'includes/class-secret-reseal.php';
		Secret::$constants = array( '', '' );
		update_option( EMCP_Tools_Optin_State::OPTION, array_merge( EMCP_Tools_Optin_State::defaults(), array( 'state' => 'allowed', 'credential' => self::old_token( '{"base":"https://prod.example","site_key":"k"}', '', '' ) ) ) );
		$run = new ReflectionMethod( EMCP_Tools_Secret_Reseal::class, 'lite_optin' );
		$run->setAccessible( true );
		$this->assertTrue( $run->invoke( null ) );
		$state = EMCP_Tools_Optin_State::read();
		$this->assertFalse( self::opens_with_public_key( $state['credential'] ) );
		$this->assertSame( array( 'allowed', 'k' ), array( $state['state'], EMCP_Tools_Optin_State::credential( $state )['site_key'] ) );
		$this->assertTrue( $run->invoke( null ) );
		$this->assertSame( $state, EMCP_Tools_Optin_State::read(), 'a second run changes nothing' );
	}
}
