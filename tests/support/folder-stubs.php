<?php
/**
 * The WordPress functions the Content Mirror folder and the folder web check
 * need, for ContentMirrorFolderTest and FolderWebCheckTest.
 *
 * @package EMCP_Tools
 */

if ( ! defined( 'WEEK_IN_SECONDS' ) ) {
	define( 'WEEK_IN_SECONDS', 604800 );
}
if ( ! defined( 'WP_CONTENT_DIR' ) ) {
	define( 'WP_CONTENT_DIR', sys_get_temp_dir() . '/emcp-lite-wpcontent' );
}
if ( ! function_exists( 'wp_upload_dir' ) ) {
	function wp_upload_dir( $time = null, $create_dir = true, $refresh_cache = false ) {
		return $GLOBALS['emcp_lite_upload_dir'] ?? array( 'basedir' => '', 'baseurl' => '' );
	}
}
if ( ! function_exists( 'wp_salt' ) ) {
	function wp_salt( $scheme = 'auth' ) {
		return 'lite-test-salt-' . $scheme;
	}
}
if ( ! function_exists( 'content_url' ) ) {
	function content_url( $path = '' ) {
		return 'https://prod.example/wp-content' . ( '' !== $path ? '/' . ltrim( $path, '/' ) : '' );
	}
}
if ( ! function_exists( 'wp_parse_url' ) ) {
	function wp_parse_url( $url, $component = -1 ) {
		return parse_url( (string) $url, $component );
	}
}
if ( ! function_exists( 'set_url_scheme' ) ) {
	function set_url_scheme( $url, $scheme = null ) {
		return in_array( $scheme, array( 'http', 'https' ), true ) ? (string) preg_replace( '#^\w+://#', $scheme . '://', (string) $url ) : (string) $url;
	}
}
if ( ! function_exists( 'wp_is_writable' ) ) {
	function wp_is_writable( $path ) {
		return is_writable( $path );
	}
}
if ( ! function_exists( 'wp_mkdir_p' ) ) {
	function wp_mkdir_p( $dir ) {
		return is_dir( $dir ) || mkdir( $dir, 0777, true );
	}
}

if ( ! class_exists( 'EMCP_Tools_Admin' ) ) {
	/** Only the page slug the Dashboard item links to. */
	class EMCP_Tools_Admin {
		const PAGE_SLUG = 'emcp-tools';
	}
}

require_once EMCP_TOOLS_DIR . 'includes/class-content-mirror.php';
require_once EMCP_TOOLS_DIR . 'includes/class-folder-web-check.php';
require_once EMCP_TOOLS_DIR . 'includes/attention/interface-attention-check.php';
require_once EMCP_TOOLS_DIR . 'includes/attention/class-attention-checks.php';

/** Remove a test folder tree. */
function emcp_lite_test_rmtree( string $dir ): void {
	if ( ! is_dir( $dir ) ) {
		return;
	}
	$it = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $dir, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::CHILD_FIRST );
	foreach ( $it as $f ) {
		$f->isDir() ? @rmdir( $f->getPathname() ) : @unlink( $f->getPathname() );
	}
	@rmdir( $dir );
}
