<?php
/**
 * Encrypts stored secrets again on sites without security keys in wp-config.php (1.0.22):
 * until 1.0.21 their key could be built from public text.
 *
 * @package EMCP_Tools
 * @since   1.0.22
 */

defined( 'ABSPATH' ) || exit;

final class EMCP_Tools_Secret_Reseal {

	/** Parts that are done. Free and Pro keep other part names in the same option. */
	public const DONE = 'emcp_tools_secrets_resealed';

	public const RETRY = 'emcp_tools_secrets_reseal_wait';

	private const PARTS = array( 'lite_options', 'lite_optin' );

	/** On admin_init. Costs two constants on a site with keys of its own. */
	public static function maybe_run(): void {
		if ( EMCP_Tools_Secret::has_private_constants() || wp_doing_ajax() || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$done = (array) get_option( self::DONE, array() );
		$todo = array_diff( self::PARTS, $done );
		if ( ! $todo || get_transient( self::RETRY ) ) {
			return;
		}
		if ( ! EMCP_Tools_Secret::has_private_key() ) {
			set_transient( self::RETRY, 1, DAY_IN_SECONDS ); // The key file cannot be written.
			return;
		}
		foreach ( $todo as $part ) {
			if ( self::{$part}() ) {
				$done[] = $part;
			}
		}
		update_option( self::DONE, array_values( array_unique( $done ) ), true );
	}

	/** Each value only while it is still the one that was read: another process may refresh a token now. */
	private static function lite_options(): bool {
		global $wpdb;
		$ok = true;
		foreach ( array( 'emcp_tools_unsplash_access_key', 'emcp_tools_pexels_api_key', 'emcp_tools_pixabay_api_key', 'emcp_tools_cloud_connection' ) as $name ) {
			// phpcs:disable WordPress.DB.DirectDatabaseQuery -- compare and swap on the stored bytes; the options API cannot do that.
			$old = $wpdb->get_var( $wpdb->prepare( 'SELECT option_value FROM %i WHERE option_name = %s', $wpdb->options, $name ) );
			$new = is_string( $old ) ? EMCP_Tools_Secret::reseal( $old ) : null;
			if ( null !== $new ) {
				$ok = 1 === $wpdb->query( $wpdb->prepare( 'UPDATE %i SET option_value = %s WHERE option_name = %s AND option_value = %s', $wpdb->options, $new, $name, $old ) ) && $ok;
				wp_cache_delete( $name, 'options' );
			}
			// phpcs:enable
		}
		wp_cache_delete( 'alloptions', 'options' );
		return $ok;
	}

	/** The data sharing credential, under its own lease. */
	private static function lite_optin(): bool {
		$swap = static function ( array $state ): ?array {
			$new = EMCP_Tools_Secret::reseal( (string) ( $state['credential'] ?? '' ) );
			return null === $new ? null : array_merge( $state, array( 'credential' => $new ) );
		};
		return null === $swap( EMCP_Tools_Optin_State::read() ) || false !== EMCP_Tools_Optin_State::transition( $swap );
	}
}
