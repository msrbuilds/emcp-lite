<?php
/**
 * Runs EMCP_Tools_Content_Mirror::export_post() on several kinds of posts with a
 * stand-in Elementor and prints one result per case. Own process: the Elementor
 * stand-in must not leak into other tests.
 */

namespace Elementor {
	class Plugin {
		public static $instance;
	}
}

namespace {
	require dirname( __DIR__ ) . '/bootstrap.php';
	require dirname( __DIR__ ) . '/support/folder-stubs.php';

	function get_post( $id ) {
		return $GLOBALS['posts'][ $id ] ?? null;
	}
	function get_post_meta( $id, $key = '', $single = false ) {
		return $GLOBALS['meta'][ $id ][ $key ] ?? '';
	}
	function get_the_title( $id ) {
		return 'Post ' . $id;
	}
	require_once EMCP_TOOLS_DIR . 'includes/class-elementor-data.php';

	function elementor_on( bool $on ): void {
		\Elementor\Plugin::$instance = (object) array(
			'documents' => $on ? new class() {
				public function get( $id ) {
					return new class() {
						public function get_elements_data() {
							return array(); // The data layer then reads the raw meta.
						}
					};
				}
			} : null,
		);
	}

	/** The error code, or what the written file holds. */
	function outcome( int $id ) {
		$r = EMCP_Tools_Content_Mirror::export_post( $id );
		return is_wp_error( $r ) ? $r->get_error_code() : stored( $r );
	}
	function stored( string $file ): string {
		return wp_json_encode( json_decode( (string) file_get_contents( $file ), true )['elementor_data'] );
	}

	$uploads = sys_get_temp_dir() . '/emcp-lite-empty-export-' . uniqid();
	mkdir( $uploads, 0777, true );
	$GLOBALS['emcp_lite_upload_dir'] = array( 'basedir' => $uploads, 'baseurl' => 'https://prod.example/wp-content/uploads' );

	$tree  = '[{"id":"abc1234","elType":"container"}]';
	$posts = array();
	foreach ( array( 5 => 'page', 6 => 'page', 7 => 'page', 8 => 'elementor_library', 9 => 'page', 10 => 'page', 11 => 'page' ) as $id => $type ) {
		$posts[ $id ] = (object) array( 'ID' => $id, 'post_type' => $type, 'post_name' => 'p' . $id );
	}
	$meta = array(
		6 => array( '_elementor_edit_mode' => 'builder', '_elementor_data' => $tree ),
		7 => array( '_elementor_edit_mode' => 'builder' ),
		9 => array( '_elementor_data' => $tree ),
		10 => array( '_elementor_data' => '[]' ),
		11 => array( '_elementor_edit_mode' => 'builder', '_elementor_data' => '[]' ),
	);

	$out = array();
	elementor_on( true );
	$out['plain page']          = outcome( 5 );
	$out['plain page files']    = count( glob( $uploads . '/*' ) );
	$out['elementor page']      = outcome( 6 );
	$out['empty builder page']  = outcome( 7 );
	$out['empty template']      = outcome( 8 );
	$out['switched back page']  = outcome( 9 );
	$out['leftover empty data'] = outcome( 10 );
	$out['saved empty page']    = outcome( 11 );
	$meta[6]['_elementor_data'] = substr( $tree, 0, -5 );
	$out['damaged page']        = outcome( 6 );
	$out['file kept, damaged']  = stored( EMCP_Tools_Content_Mirror::existing_dir() . '/page-6-p6.json' );
	$meta[6]['_elementor_data'] = $tree;
	$out['repaired page']       = outcome( 6 );
	elementor_on( false );
	$out['plain page, off']     = outcome( 5 );
	$out['elementor page, off'] = outcome( 6 );
	$out['file kept, off']      = stored( EMCP_Tools_Content_Mirror::existing_dir() . '/page-6-p6.json' );

	emcp_lite_test_rmtree( $uploads );
	echo wp_json_encode( $out );
}
