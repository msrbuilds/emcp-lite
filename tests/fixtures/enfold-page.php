<?php
/**
 * Update Post and the block tools on a page built with Enfold's layout builder: visitors get a copy
 * of the page kept in post meta, so writing post_content would change nothing they see.
 */
define( 'ABSPATH', __DIR__ );
$theme   = 'enfold';
$meta    = array( '_aviaLayoutBuilder_active' => 'active' );
$updates = 0;
$post    = (object) array( 'ID' => 5, 'post_type' => 'page', 'post_content' => '[av_hr]' );
class WP_Error {
	public function __construct( private string $code = '', private string $message = '' ) {}
	public function get_error_code() { return $this->code; }
	public function get_error_message() { return $this->message; }
}
function is_wp_error( $thing ) { return $thing instanceof WP_Error; }
function __( $text ) { return $text; }
function absint( $value ) { return abs( (int) $value ); }
function get_post( $id ) { return 5 === (int) $id ? $GLOBALS['post'] : null; }
function get_post_meta( $id, $key, $single = false ) { return $GLOBALS['meta'][ $key ] ?? ''; }
function get_template() { return $GLOBALS['theme']; }
function post_type_exists() { return true; }
function get_post_type_object() { return (object) array( 'public' => true, 'show_ui' => true ); }
function get_post_types() { return array( 'page' => 'page' ); }
function wp_update_post() { ++$GLOBALS['updates']; return 5; }
function check( bool $ok, string $label ) { echo $ok ? '' : "FAIL $label\n"; }

$root = dirname( __DIR__, 2 );
require $root . '/includes/abilities/class-content-abilities.php';
require $root . '/includes/abilities/class-gutenberg-abilities.php';
$content = ( new ReflectionClass( 'EMCP_Tools_Content_Abilities' ) )->newInstanceWithoutConstructor();
$blocks  = ( new ReflectionClass( 'EMCP_Tools_Gutenberg_Abilities' ) )->newInstanceWithoutConstructor();
$load    = new ReflectionMethod( $blocks, 'load_for_write' );

$out = $content->execute_update_post( array( 'post_id' => 5, 'title' => 'New', 'content' => 'Lost' ) );
check( is_wp_error( $out ) && 'enfold_builder_page' === $out->get_error_code(), 'update-post refuses the content' );
check( is_wp_error( $out ) && false === strpos( $out->get_error_message(), 'enfold-' ), 'the message names no tool Lite does not have' );
$out = $load->invoke( $blocks, array( 'post_id' => 5 ) );
check( null === $out[0] && 'enfold_builder_page' === $out[1]->get_error_code(), 'the block tools refuse it' );
check( 0 === $updates, 'nothing was written' );
$meta = array( '_aviaLayoutBuilder_active' => '' );
check( ! EMCP_Tools_Content_Abilities::enfold_page( 5 ), 'a normal page under Enfold' );
$meta  = array( '_aviaLayoutBuilder_active' => 'active' );
$theme = 'astra';
check( ! EMCP_Tools_Content_Abilities::enfold_page( 5 ) && $post === $load->invoke( $blocks, array( 'post_id' => 5 ) )[0], 'another theme shows the content' );
echo "done\n";
