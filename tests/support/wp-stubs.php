<?php
/**
 * In-memory WordPress stubs for EMCP Lite's unit tests.
 *
 * Everything lives in $GLOBALS['emcp_lite_test']. Options have a separate
 * object-cache layer, so a test can prove that code reads fresh values
 * (wp_cache_delete clears the cached copy; the stored row stays).
 *
 * @package EMCP_Tools
 */

/** Resets the fixture. Call from setUp(). */
function emcp_lite_test_reset(): void {
	$GLOBALS['emcp_lite_test'] = array(
		'options'    => array(),  // Stored rows: name => value.
		'cache'      => array(),  // Object cache: "group:key" => value.
		'transients' => array(),
		'caps'       => array( 'manage_options', 'activate_plugins' ),
		'user_id'    => 1,
		'user'       => array( 'first_name' => 'Ada', 'last_name' => 'Lovelace', 'user_email' => 'ada@example.com', 'display_name' => 'Ada' ),
		'home_url'   => 'https://prod.example',
		'multisite'  => false,
		'network'    => false,
		'nonce_ok'   => true,
		'http_queue' => array(),  // Queued responses (array or WP_Error), taken in order.
		'http_calls' => array(),  // Recorded [ url, args ].
		'actions'    => array(),
		'filters'    => array(),
		'now'        => null,     // Fixed time() for code that uses emcp_lite_now(); null = real time.
		'redirect'   => null,
		'ajax'       => false,
		'rest'       => false,
		'pagenow'    => 'admin.php',
		'request'    => array(),
		'uuid'       => 0,
		'encrypt_ok' => true,
		'blogname'   => 'Example Site',
		'referer'    => '',
		'theme'      => array( 'name' => 'Twenty Twenty-Five', 'version' => '1.5', 'parent' => null ),
		'plugins'    => array(
			'emcp-lite/emcp-tools.php' => array( 'Name' => 'EMCP Lite', 'Version' => '1.0.15' ),
			'hello/hello.php'          => array( 'Name' => 'Hello Dolly', 'Version' => '1.7.2' ),
		),
	);
	$GLOBALS['emcp_lite_test']['options']['active_plugins'] = array( 'emcp-lite/emcp-tools.php' );
	$GLOBALS['pagenow'] = 'admin.php';
	$_GET               = array();
	$_POST              = array();
	$_REQUEST           = array();
}

/** The fixture. */
function &emcp_lite_t(): array {
	return $GLOBALS['emcp_lite_test'];
}

/** Queue one HTTP response: code + JSON body, or a WP_Error. */
function emcp_lite_queue_http( $response ): void {
	emcp_lite_t()['http_queue'][] = $response;
}

function emcp_lite_http_response( int $code, array $body = array() ): array {
	return array(
		'response' => array( 'code' => $code, 'message' => '' ),
		'body'     => (string) json_encode( $body ),
		'headers'  => array(),
	);
}

// ---------------------------------------------------------------- errors.

if ( ! class_exists( 'WP_Error' ) ) {
	class WP_Error {
		public $code;
		public $message;
		public $data;
		public function __construct( $code = '', $message = '', $data = '' ) {
			$this->code    = $code;
			$this->message = $message;
			$this->data    = $data;
		}
		public function get_error_code() {
			return $this->code;
		}
		public function get_error_message() {
			return $this->message;
		}
		public function get_error_data() {
			return $this->data;
		}
	}
}

function is_wp_error( $thing ): bool {
	return $thing instanceof WP_Error;
}

// ---------------------------------------------------------------- options.

function get_option( $name, $default = false ) {
	$t   = &emcp_lite_t();
	$key = 'options:' . $name;
	if ( array_key_exists( $key, $t['cache'] ) ) {
		return $t['cache'][ $key ];
	}
	if ( ! array_key_exists( $name, $t['options'] ) ) {
		return $default;
	}
	$t['cache'][ $key ] = $t['options'][ $name ];
	return $t['options'][ $name ];
}

function update_option( $name, $value, $autoload = null ): bool {
	$t                            = &emcp_lite_t();
	$t['options'][ $name ]        = $value;
	$t['cache'][ 'options:' . $name ] = $value;
	return true;
}

function add_option( $name, $value = '', $deprecated = '', $autoload = null ): bool {
	if ( array_key_exists( $name, emcp_lite_t()['options'] ) ) {
		return false;
	}
	return update_option( $name, $value );
}

function delete_option( $name ): bool {
	$t = &emcp_lite_t();
	unset( $t['cache'][ 'options:' . $name ] );
	if ( ! array_key_exists( $name, $t['options'] ) ) {
		return false;
	}
	unset( $t['options'][ $name ] );
	return true;
}

function wp_cache_delete( $key, $group = '' ): bool {
	$t = &emcp_lite_t();
	unset( $t['cache'][ $group . ':' . $key ] );
	return true;
}

function wp_cache_get( $key, $group = '' ) {
	$t = &emcp_lite_t();
	return $t['cache'][ $group . ':' . $key ] ?? false;
}

function wp_cache_set( $key, $value, $group = '' ): bool {
	emcp_lite_t()['cache'][ $group . ':' . $key ] = $value;
	return true;
}

function get_transient( $name ) {
	$t = &emcp_lite_t();
	if ( ! isset( $t['transients'][ $name ] ) ) {
		return false;
	}
	list( $value, $expires ) = $t['transients'][ $name ];
	if ( $expires && $expires < time() ) {
		unset( $t['transients'][ $name ] );
		return false;
	}
	return $value;
}

function set_transient( $name, $value, $ttl = 0 ): bool {
	emcp_lite_t()['transients'][ $name ] = array( $value, $ttl ? time() + $ttl : 0 );
	return true;
}

function delete_transient( $name ): bool {
	unset( emcp_lite_t()['transients'][ $name ] );
	return true;
}

/**
 * Minimal $wpdb for the lease store: the four statements EMCP_Tools_Lease_Options_Store
 * runs, applied to the same option rows as get_option().
 */
class EMCP_Lite_Test_WPDB {
	public $options       = 'wp_options';
	public $rows_affected = 0;
	public $last_error    = '';

	public function prepare( $sql, ...$args ) {
		if ( 1 === count( $args ) && is_array( $args[0] ) ) {
			$args = $args[0];
		}
		return array( $sql, $args );
	}

	public function get_var( $q ) {
		list( , $args ) = $q;
		$rows           = emcp_lite_t()['options'];
		return array_key_exists( $args[0], $rows ) ? (string) $rows[ $args[0] ] : null;
	}

	public function query( $q ) {
		list( $sql, $args ) = $q;
		$t                  = &emcp_lite_t();
		$this->rows_affected = 0;
		if ( 0 === strpos( $sql, 'INSERT IGNORE' ) ) {
			if ( ! array_key_exists( $args[0], $t['options'] ) ) {
				$t['options'][ $args[0] ] = $args[1];
				$this->rows_affected      = 1;
			}
		} elseif ( 0 === strpos( $sql, 'UPDATE' ) ) {
			list( $new, $key, $old ) = $args;
			if ( array_key_exists( $key, $t['options'] ) && (string) $t['options'][ $key ] === $old ) {
				$t['options'][ $key ] = $new;
				$this->rows_affected  = 1;
			}
		} elseif ( 0 === strpos( $sql, 'DELETE' ) ) {
			list( $key, $old ) = $args;
			if ( array_key_exists( $key, $t['options'] ) && (string) $t['options'][ $key ] === $old ) {
				unset( $t['options'][ $key ] );
				$this->rows_affected = 1;
			}
		}
		return $this->rows_affected;
	}
}
$GLOBALS['wpdb'] = new EMCP_Lite_Test_WPDB();

// ---------------------------------------------------------------- hooks.

function add_action( $hook, $callback, $priority = 10, $args = 1 ): bool {
	emcp_lite_t()['actions'][ $hook ][] = array( $callback, $args );
	return true;
}

function add_filter( $hook, $callback, $priority = 10, $args = 1 ): bool {
	emcp_lite_t()['filters'][ $hook ][] = array( $callback, $args );
	return true;
}

function do_action( $hook, ...$args ): void {
	foreach ( emcp_lite_t()['actions'][ $hook ] ?? array() as list( $cb, $n ) ) {
		call_user_func_array( $cb, array_slice( $args, 0, (int) $n ) );
	}
}

function apply_filters( $hook, $value, ...$args ) {
	foreach ( emcp_lite_t()['filters'][ $hook ] ?? array() as list( $cb, $n ) ) {
		$value = call_user_func_array( $cb, array_slice( array_merge( array( $value ), $args ), 0, max( 1, (int) $n ) ) );
	}
	return $value;
}

function has_action( $hook ): bool {
	return ! empty( emcp_lite_t()['actions'][ $hook ] );
}

// ---------------------------------------------------------------- HTTP.

function emcp_lite_test_http( string $url, array $args ) {
	$t                 = &emcp_lite_t();
	$t['http_calls'][] = array( $url, $args );
	apply_filters( 'emcp_lite_test_before_http', null, $url );
	if ( ! empty( $args['blocking'] ) || ! array_key_exists( 'blocking', $args ) ) {
		if ( ! $t['http_queue'] ) {
			return new WP_Error( 'http_request_failed', 'No queued response.' );
		}
		return array_shift( $t['http_queue'] );
	}
	return emcp_lite_http_response( 200 );
}

function wp_remote_post( $url, $args = array() ) {
	$args['method'] = 'POST';
	return emcp_lite_test_http( (string) $url, (array) $args );
}

function wp_remote_request( $url, $args = array() ) {
	return emcp_lite_test_http( (string) $url, (array) $args );
}

function wp_remote_retrieve_response_code( $response ) {
	return is_array( $response ) ? (int) ( $response['response']['code'] ?? 0 ) : '';
}

function wp_remote_retrieve_body( $response ) {
	return is_array( $response ) ? (string) ( $response['body'] ?? '' ) : '';
}

// ---------------------------------------------------------------- users, caps, nonces.

function current_user_can( $cap, ...$args ): bool {
	return in_array( $cap, emcp_lite_t()['caps'], true );
}

function get_current_user_id(): int {
	return (int) emcp_lite_t()['user_id'];
}

function wp_get_current_user() {
	$u = (object) emcp_lite_t()['user'];
	$u->ID = get_current_user_id();
	return $u;
}

function get_user_meta( $user_id, $key = '', $single = false ) {
	$u = emcp_lite_t()['user'];
	return $u[ $key ] ?? '';
}

function wp_create_nonce( $action = -1 ): string {
	return 'nonce-' . $action;
}

function wp_verify_nonce( $nonce, $action = -1 ) {
	return emcp_lite_t()['nonce_ok'] && 'nonce-' . $action === $nonce ? 1 : false;
}

function check_admin_referer( $action = -1, $query_arg = '_wpnonce' ): bool {
	$nonce = $_REQUEST[ $query_arg ] ?? '';
	if ( ! wp_verify_nonce( $nonce, $action ) ) {
		throw new EMCP_Lite_Test_Die( 'nonce' );
	}
	return true;
}

function check_ajax_referer( $action = -1, $query_arg = false, $stop = true ) {
	$nonce = $_REQUEST[ $query_arg ?: '_ajax_nonce' ] ?? '';
	$ok    = wp_verify_nonce( $nonce, $action );
	if ( ! $ok && $stop ) {
		throw new EMCP_Lite_Test_Die( 'nonce' );
	}
	return $ok;
}

/** Thrown by wp_die() and friends so a test can see that a request stopped. */
class EMCP_Lite_Test_Die extends RuntimeException {
	public $data;
	public function __construct( string $message = '', $data = null ) {
		parent::__construct( $message );
		$this->data = $data;
	}
}

function wp_die( $message = '', $title = '', $args = array() ): void {
	throw new EMCP_Lite_Test_Die( is_string( $message ) ? $message : 'die' );
}

function wp_send_json( $data, $status = null, $flags = 0 ): void {
	throw new EMCP_Lite_Test_Die( 'json', array( 'status' => $status, 'data' => $data ) );
}

function wp_send_json_success( $data = null, $status = null ): void {
	wp_send_json( array( 'success' => true, 'data' => $data ), $status );
}

function wp_send_json_error( $data = null, $status = null ): void {
	wp_send_json( array( 'success' => false, 'data' => $data ), $status );
}

function wp_safe_redirect( $location, $status = 302 ): bool {
	emcp_lite_t()['redirect'] = $location;
	return true;
}

function wp_doing_ajax(): bool {
	return (bool) emcp_lite_t()['ajax'];
}

// ---------------------------------------------------------------- site.

function home_url( $path = '' ): string {
	return rtrim( (string) emcp_lite_t()['home_url'], '/' ) . ( $path ? '/' . ltrim( $path, '/' ) : '' );
}

function admin_url( $path = '' ): string {
	return 'https://prod.example/wp-admin/' . ltrim( (string) $path, '/' );
}

function network_admin_url( $path = '' ): string {
	return 'https://prod.example/wp-admin/network/' . ltrim( (string) $path, '/' );
}

function is_multisite(): bool {
	return (bool) emcp_lite_t()['multisite'];
}

function is_network_admin(): bool {
	return (bool) emcp_lite_t()['network'];
}

function is_admin(): bool {
	return true;
}

function wp_generate_uuid4(): string {
	$n = ++emcp_lite_t()['uuid'];
	return sprintf( '00000000-0000-4000-8000-%012d', $n );
}

function get_bloginfo( $show = '' ): string {
	$map = array( 'name' => emcp_lite_t()['blogname'], 'version' => '7.1.5', 'language' => 'en-US' );
	return $map[ $show ] ?? '';
}

function get_locale(): string {
	return 'en_US';
}

function determine_locale(): string {
	return 'en_US';
}

// ---------------------------------------------------------------- formatting.

function __( $text, $domain = 'default' ) {
	return $text;
}

function esc_html__( $text, $domain = 'default' ) {
	return esc_html( $text );
}

function esc_attr__( $text, $domain = 'default' ) {
	return esc_attr( $text );
}

function esc_html_e( $text, $domain = 'default' ): void {
	echo esc_html( $text );
}

function esc_attr_e( $text, $domain = 'default' ): void {
	echo esc_attr( $text );
}

function _e( $text, $domain = 'default' ): void {
	echo $text;
}

function esc_html( $text ): string {
	return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
}

function esc_attr( $text ): string {
	return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
}

function esc_url( $url ): string {
	return htmlspecialchars( (string) $url, ENT_QUOTES, 'UTF-8' );
}

function esc_url_raw( $url ): string {
	return (string) $url;
}

function esc_textarea( $text ): string {
	return esc_html( $text );
}

function sanitize_text_field( $str ): string {
	$str = (string) $str;
	$str = preg_replace( '/[\r\n\t ]+/', ' ', wp_strip_all_tags( $str ) );
	return trim( (string) $str );
}

function sanitize_textarea_field( $str ): string {
	return trim( wp_strip_all_tags( (string) $str ) );
}

function sanitize_key( $key ): string {
	return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $key ) );
}

function wp_strip_all_tags( $text ): string {
	return strip_tags( (string) $text );
}

function wp_unslash( $value ) {
	return is_array( $value ) ? array_map( 'wp_unslash', $value ) : stripslashes( (string) $value );
}

function wp_json_encode( $data, $options = 0, $depth = 512 ) {
	return json_encode( $data, $options, $depth );
}

function absint( $n ): int {
	return abs( (int) $n );
}

function add_query_arg( ...$args ): string {
	if ( is_array( $args[0] ) ) {
		$params = $args[0];
		$url    = $args[1] ?? '';
	} else {
		$params = array( $args[0] => $args[1] );
		$url    = $args[2] ?? '';
	}
	if ( ! $params ) {
		return $url;
	}
	$sep = false === strpos( $url, '?' ) ? '?' : '&';
	return $url . $sep . http_build_query( $params );
}

function wp_nonce_field( $action = -1, $name = '_wpnonce', $referer = true, $display = true ) {
	$html = '<input type="hidden" name="' . esc_attr( $name ) . '" value="' . esc_attr( wp_create_nonce( $action ) ) . '">';
	if ( $display ) {
		echo $html;
	}
	return $html;
}

function selected( $a, $b = true, $display = true ) {
	$out = (string) $a === (string) $b ? ' selected="selected"' : '';
	if ( $display ) {
		echo $out;
	}
	return $out;
}

function checked( $a, $b = true, $display = true ) {
	$out = (string) $a === (string) $b ? ' checked="checked"' : '';
	if ( $display ) {
		echo $out;
	}
	return $out;
}

function date_i18n( $format, $ts = false ): string {
	return gmdate( $format, $ts ? (int) $ts : time() );
}

function human_time_diff( $from, $to = 0 ): string {
	return (string) abs( ( $to ?: time() ) - $from ) . ' seconds';
}

// ---------------------------------------------------------------- themes and plugins.

class EMCP_Lite_Test_Theme {
	private $d;
	public function __construct( array $d ) {
		$this->d = $d;
	}
	public function get( $key ) {
		return array( 'Name' => $this->d['name'], 'Version' => $this->d['version'] )[ $key ] ?? '';
	}
	public function parent() {
		return $this->d['parent'] ? new EMCP_Lite_Test_Theme( array( 'name' => $this->d['parent'], 'version' => '', 'parent' => null ) ) : false;
	}
}

function wp_get_theme( $stylesheet = '' ) {
	return new EMCP_Lite_Test_Theme( emcp_lite_t()['theme'] );
}

function get_plugins( $folder = '' ): array {
	return emcp_lite_t()['plugins'];
}

function register_rest_route( $ns, $route, $args = array(), $override = false ): bool {
	emcp_lite_t()['routes'][ $ns . $route ] = $args;
	return true;
}

function rest_ensure_response( $data ) {
	return $data;
}

function wp_get_referer() {
	return emcp_lite_t()['referer'] ?: false;
}

function wp_specialchars_decode( $text, $quote_style = ENT_NOQUOTES ) {
	return htmlspecialchars_decode( (string) $text, ENT_QUOTES );
}

function wp_normalize_path( $path ) {
	return preg_replace( '#/+#', '/', str_replace( '\\', '/', (string) $path ) );
}
