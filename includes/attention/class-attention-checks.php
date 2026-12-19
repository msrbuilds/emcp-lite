<?php
/**
 * The free "Needs your attention" checks (spec 9.7).
 *
 * @package EMCP_Tools
 * @since   3.18.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shared item builder.
 */
abstract class EMCP_Tools_Attention_Base implements EMCP_Tools_Attention_Check {

	/**
	 * @param string $page Admin page suffix after `emcp-tools`, e.g. '-tools'.
	 */
	protected static function url( string $page ): string {
		return admin_url( 'admin.php?page=' . EMCP_Tools_Admin::PAGE_SLUG . $page );
	}

	/**
	 * @param string $severity info, warning or danger.
	 * @param string $icon     Icon name.
	 * @param string $title    Title.
	 * @param string $body     Body.
	 * @param string $label    Action label.
	 * @param string $url      Action URL.
	 */
	protected function make( string $severity, string $icon, string $title, string $body, string $label, string $url ): array {
		return array(
			'id'           => $this->id(),
			'icon'         => $icon,
			'title'        => $title,
			'body'         => $body,
			'action_label' => $label,
			'action_url'   => $url,
			'severity'     => $severity,
		);
	}
}

/** The MCP server is switched off. */
final class EMCP_Tools_Attention_Server_Off extends EMCP_Tools_Attention_Base {
	public function id(): string {
		return 'mcp-server-off';
	}
	public function applies(): bool {
		return ! get_option( 'emcp_tools_server_enabled', true );
	}
	public function state(): string {
		return 'off';
	}
	public function item(): array {
		return $this->make( 'danger', 'server', __( 'The MCP server is off', 'emcp-lite' ), __( 'AI clients can\'t connect until you turn it back on.', 'emcp-lite' ), __( 'Open Connection', 'emcp-lite' ), self::url( '-connection' ) );
	}
}

/** Changes that could not be recorded, an old-code client, a stuck cutover. */
final class EMCP_Tools_Attention_History extends EMCP_Tools_Attention_Base {
	private function notices(): array {
		return class_exists( 'EMCP_Tools_Change_Notices' ) ? EMCP_Tools_Change_Notices::state() : array();
	}
	public function id(): string {
		return 'history-not-recorded';
	}
	public function applies(): bool {
		$n = $this->notices();
		return (int) ( $n['unrecorded'] ?? 0 ) > 0 || ! empty( $n['stray'] ) || '' !== (string) ( $n['cutover_error'] ?? '' );
	}
	public function state(): string {
		$n = $this->notices();
		return (int) ( $n['unrecorded'] ?? 0 ) . '|' . ( empty( $n['stray'] ) ? '0' : '1' ) . '|' . (string) ( $n['cutover_error'] ?? '' );
	}
	public function item(): array {
		return $this->make( 'warning', 'history', __( 'Some AI changes weren\'t recorded', 'emcp-lite' ), __( 'History can\'t undo them. Open History for details.', 'emcp-lite' ), __( 'Open History', 'emcp-lite' ), self::url( '-history' ) );
	}
}

/**
 * Tools switched off on the Tools screen, counted like the Dashboard health
 * strip (visible tools minus enabled ones): the disabled option also lists
 * tools of other builders and inactive packs.
 */
final class EMCP_Tools_Attention_Tools extends EMCP_Tools_Attention_Base {
	/** @var callable|null */
	private $counter;

	/**
	 * @param callable|null $counter Returns the disabled count (tests).
	 */
	public function __construct( ?callable $counter = null ) {
		$this->counter = $counter;
	}

	private function count(): int {
		if ( $this->counter ) {
			return (int) call_user_func( $this->counter );
		}
		if ( ! class_exists( 'EMCP_Tools_Admin' ) && class_exists( 'EMCP_Tools_Bootstrap' ) ) {
			EMCP_Tools_Bootstrap::require_admin_classes();
		}
		if ( class_exists( 'EMCP_Tools_Admin' ) ) {
			$admin = new EMCP_Tools_Admin();
			return max( 0, $admin->get_total_tool_count() - $admin->get_enabled_tool_count() );
		}
		return count( (array) get_option( 'emcp_tools_disabled_tools', array() ) );
	}
	public function id(): string {
		return 'tools-disabled';
	}
	public function applies(): bool {
		return $this->count() > 0;
	}
	public function state(): string {
		return (string) $this->count();
	}
	public function item(): array {
		$n = $this->count();
		/* translators: %d: number of disabled tools. */
		return $this->make( 'info', 'wrench', sprintf( _n( '%d tool is disabled', '%d tools are disabled', $n, 'emcp-lite' ), $n ), __( 'Your AI can\'t call them.', 'emcp-lite' ), __( 'Review tools', 'emcp-lite' ), self::url( '-tools&status=disabled' ) );
	}
}

/** Plugin and theme updates from core's update transients. */
final class EMCP_Tools_Attention_Updates extends EMCP_Tools_Attention_Base {
	/** @return int[] { plugins, themes } */
	private function counts(): array {
		$p = get_site_transient( 'update_plugins' );
		$t = get_site_transient( 'update_themes' );
		return array(
			is_object( $p ) && ! empty( $p->response ) ? count( (array) $p->response ) : 0,
			is_object( $t ) && ! empty( $t->response ) ? count( (array) $t->response ) : 0,
		);
	}
	public function id(): string {
		return 'updates';
	}
	public function applies(): bool {
		return array_sum( $this->counts() ) > 0;
	}
	public function state(): string {
		return implode( ':', $this->counts() );
	}
	public function item(): array {
		$n = array_sum( $this->counts() );
		/* translators: %d: number of updates. */
		return $this->make( 'info', 'refresh-cw', sprintf( _n( '%d update available', '%d updates available', $n, 'emcp-lite' ), $n ), __( 'Plugins and themes with a newer version.', 'emcp-lite' ), __( 'Open Updates', 'emcp-lite' ), self_admin_url( 'update-core.php' ) );
	}
}

/**
 * Another plugin's copy of the MCP Adapter answers for the core class (Amelia loads its bundled
 * 0.5.0 McpAdapter before EMCP boots). EMCP keeps working, but the mix depends on the two copies
 * staying compatible, so the Dashboard names the plugin.
 */
final class EMCP_Tools_Adapter_Attention extends EMCP_Tools_Attention_Base {

	/** @var array|null core_source() for tests. */
	private $source;

	public function __construct( ?array $source = null ) {
		$this->source = $source;
	}

	private function source(): array {
		if ( null === $this->source ) {
			$this->source = EMCP_Tools_Adapter_Bootstrap::core_source();
		}
		return $this->source;
	}

	public function id(): string {
		return 'mcp-adapter-foreign';
	}

	public function applies(): bool {
		$s = $this->source();
		return empty( $s['ours'] ) && '' !== (string) ( $s['plugin'] ?? '' );
	}

	public function state(): string {
		$s = $this->source();
		return (string) $s['plugin'] . '@' . (string) $s['version'];
	}

	public function item(): array {
		$s   = $this->source();
		$url = class_exists( 'EMCP_Tools_Admin' ) ? self::url( '-connection' ) : admin_url( 'admin.php?page=emcp-tools-connection' );
		/* translators: 1: plugin folder, 2: its adapter version. */
		$body = sprintf( __( 'The plugin %1$s loads its own MCP Adapter %2$s first, so EMCP\'s server runs on that copy instead of the MCP Adapter plugin. Connections work today; if they start failing after an update of either plugin, this is the first thing to check.', 'emcp-lite' ), (string) $s['plugin'], '' !== (string) $s['version'] ? (string) $s['version'] : '?' );
		return $this->make( 'warning', 'plug', __( 'Another plugin\'s MCP Adapter is loaded', 'emcp-lite' ), $body, __( 'Open Connection', 'emcp-lite' ), $url );
	}
}

/**
 * The web server serves an EMCP folder that only Apache and IIS deny files
 * close: the content mirror (GHSA-c2mj-7378-vwp3 follow-up). EMCP_Tools_Folder_Web_Check::run() checks them weekly.
 */
final class EMCP_Tools_Attention_Folders_Exposed extends EMCP_Tools_Attention_Base {
	private static function exposed(): array {
		return class_exists( 'EMCP_Tools_Folder_Web_Check' ) ? EMCP_Tools_Folder_Web_Check::exposed() : array();
	}
	public function id(): string {
		return 'folders-exposed';
	}
	public function applies(): bool {
		return ! empty( self::exposed() );
	}
	public function state(): string {
		$parts = array();
		foreach ( self::exposed() as $id => $r ) {
			$parts[] = $id . ':' . ( $r['dir'] ?? '' );
		}
		sort( $parts );
		return 'exposed|' . md5( implode( '|', $parts ) );
	}
	public function item(): array {
		$lines = array();
		foreach ( self::exposed() as $r ) {
			$url     = (string) ( $r['url'] ?? '' );
			$rule    = EMCP_Tools_Folder_Web_Check::nginx_rule( $url );
			$lines[] = '' === $rule
				? (string) ( $r['label'] ?? '' )
				/* translators: 1: folder description, 2: an nginx location rule, 3: a Caddy directive. */
				: sprintf( __( '%1$s (nginx: %2$s; Caddy, before file_server: %3$s)', 'emcp-lite' ), (string) ( $r['label'] ?? '' ), $rule, EMCP_Tools_Folder_Web_Check::caddy_rule( $url ) );
		}
		/* translators: %s: the folders and the rules that close them. */
		$body = sprintf( __( 'Your web server serves folders EMCP keeps private, and ignores the .htaccess and web.config files inside them. Block them in your server configuration: %s.', 'emcp-lite' ), implode( '; ', $lines ) );
		return $this->make( 'danger', 'lock', __( 'Private EMCP folders can be downloaded from the web', 'emcp-lite' ), $body, __( 'Open Tools', 'emcp-lite' ), self::url( '-tools' ) );
	}
}
