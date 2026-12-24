<?php
/**
 * Astra framework pack.
 *
 * `astra-read`  : get-settings ({ group?, keys? }) — curated Astra settings + metadata
 * `astra-write` : update-settings ({ values }) — allowlisted writes, skipped[] for the rest,
 *                 rejected{} for refused ones
 *
 * Registers only when Astra is the active theme. Reads/writes the single
 * `astra-settings` option over a curated allowlist (generic get/update shape,
 * mirroring the WordPress Settings domain).
 *
 * @package EMCP_Tools
 * @since   3.4.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Astra theme settings integration.
 */
class EMCP_Tools_Astra_Integration extends EMCP_Tools_Theme_Integration {

	const OPTION = 'astra-settings';

	/**
	 * Curated allowlist: key => { type, label, group }. Verified against Astra
	 * 4.13.4 on the dev site. Extend as new groups are curated.
	 *
	 * @var array<string,array{type:string,label:string,group:string}>
	 */
	const ALLOWLIST = array(
		// colors
		'theme-color'        => array( 'type' => 'color',  'label' => 'Theme (primary) color', 'group' => 'colors' ),
		'text-color'         => array( 'type' => 'color',  'label' => 'Body text color',        'group' => 'colors' ),
		'link-color'         => array( 'type' => 'color',  'label' => 'Link color',             'group' => 'colors' ),
		'link-h-color'       => array( 'type' => 'color',  'label' => 'Link hover color',       'group' => 'colors' ),
		// typography
		'body-font-family'   => array( 'type' => 'string', 'label' => 'Body font family',       'group' => 'typography' ),
		'font-size-body'     => array( 'type' => 'array',  'label' => 'Body font size',         'group' => 'typography' ),
		'font-family-h1'     => array( 'type' => 'string', 'label' => 'H1 font family',         'group' => 'typography' ),
		'font-family-h2'     => array( 'type' => 'string', 'label' => 'H2 font family',         'group' => 'typography' ),
		'font-family-h3'     => array( 'type' => 'string', 'label' => 'H3 font family',         'group' => 'typography' ),
		'font-family-h4'     => array( 'type' => 'string', 'label' => 'H4 font family',         'group' => 'typography' ),
		'font-family-h5'     => array( 'type' => 'string', 'label' => 'H5 font family',         'group' => 'typography' ),
		'font-family-h6'     => array( 'type' => 'string', 'label' => 'H6 font family',         'group' => 'typography' ),
		// layout
		'site-content-width' => array( 'type' => 'number', 'label' => 'Site content width (px)','group' => 'layout' ),
		'site-layout'        => array( 'type' => 'select', 'label' => 'Site layout',            'group' => 'layout' ),
		// Header / footer: Astra reads these only with its old header and footer, see uses_builder().
		'header-layouts'     => array( 'type' => 'select', 'label' => 'Header layout',          'group' => 'header-footer' ),
		'footer-adv'         => array( 'type' => 'select', 'label' => 'Advanced footer layout', 'group' => 'header-footer' ),
		'footer-sml-layout'  => array( 'type' => 'select', 'label' => 'Footer bar layout',      'group' => 'header-footer' ),
	);

	public function id(): string {
		return 'astra';
	}

	public function label(): string {
		return __( 'Astra', 'emcp-lite' );
	}

	public function is_available(): bool {
		return 'astra' === get_template();
	}

	protected function operations(): array {
		return array(
			'get-settings'    => array(
				'mode' => 'read',
				'run'  => array( $this, 'execute_get_settings' ),
				'perm' => array( $this, 'can_read' ),
				'desc' => __( 'Read curated Astra settings with value + type/label/group metadata. Optional { group } (colors|typography|layout|header-footer) or { keys: [...] }; no arg returns all. Header/footer keys marked in_use: false have no effect on this site.', 'emcp-lite' ),
			),
			'update-settings' => array(
				'mode' => 'write',
				'run'  => array( $this, 'execute_update_settings' ),
				'perm' => array( $this, 'can_write' ),
				'desc' => __( 'Write curated Astra settings ({ values: { key: value } }). Non-allowlisted keys are reported in skipped[], refused ones in rejected (key => reason). The header-footer keys are refused while Astra\'s Header/Footer Builder is on.', 'emcp-lite' ),
			),
		);
	}

	/**
	 * @param array $input { group?: string, keys?: string[] }.
	 * @return array
	 */
	public function execute_get_settings( $input ): array {
		$group  = isset( $input['group'] ) ? (string) $input['group'] : '';
		$keys   = ( isset( $input['keys'] ) && is_array( $input['keys'] ) ) ? array_map( 'strval', $input['keys'] ) : array();
		$option = get_option( self::OPTION, array() );
		$option = is_array( $option ) ? $option : array();

		$builder = self::uses_builder();
		$unused  = false;
		$out     = array();
		foreach ( self::ALLOWLIST as $key => $meta ) {
			if ( '' !== $group && $meta['group'] !== $group ) {
				continue;
			}
			if ( ! empty( $keys ) && ! in_array( $key, $keys, true ) ) {
				continue;
			}
			$out[ $key ] = array(
				'value' => $this->read_value( $key, $option ),
				'type'  => $meta['type'],
				'label' => $meta['label'],
				'group' => $meta['group'],
			);
			if ( $builder && 'header-footer' === $meta['group'] ) {
				$out[ $key ]['in_use'] = false;
				$unused                = true;
			}
		}
		$result = array( 'settings' => $out );
		if ( $unused ) {
			$result['note'] = self::builder_message();
		}
		return $result;
	}

	/**
	 * Whether Astra builds its header and footer with the Header/Footer Builder.
	 * It then ignores the header-footer keys here, so writing them would report a
	 * change nobody can see. Astra versions without the builder have no such class.
	 */
	private static function uses_builder(): bool {
		return is_callable( array( 'Astra_Builder_Helper', 'is_header_footer_builder_active' ) )
			&& (bool) Astra_Builder_Helper::is_header_footer_builder_active();
	}

	/** Why a header-footer key is refused, and what to use instead. */
	private static function builder_message(): string {
		return __( 'Not used on this site: Astra builds its header and footer with the Header/Footer Builder, which ignores this setting. Change the header and footer in the Customizer, or with Astra\'s own tools (astra-update-header-builder, astra-update-footer-builder; Astra 4.12.6 or later). An administrator gets those tools by turning on "Enable Abilities" and "Enable Edit Abilities" under Astra > Settings > MCP and "Include other plugins\' MCP tools" on EMCP Lite\'s Tools screen.', 'emcp-lite' );
	}

	/**
	 * The effective value of a key: Astra's own resolver when available (option
	 * or theme default), else the raw option value, else null (theme default).
	 *
	 * @param string $key    Setting key.
	 * @param array  $option The astra-settings option.
	 * @return mixed
	 */
	private function read_value( string $key, array $option ) {
		if ( function_exists( 'astra_get_option' ) ) {
			return astra_get_option( $key );
		}
		return array_key_exists( $key, $option ) ? $option[ $key ] : null;
	}

	/**
	 * @param array $input { values: { key: value } }.
	 * @return array|WP_Error
	 */
	public function execute_update_settings( $input ) {
		$values = ( isset( $input['values'] ) && is_array( $input['values'] ) ) ? $input['values'] : array();
		if ( empty( $values ) ) {
			return new WP_Error( 'missing_values', __( 'Provide a "values" object of Astra setting key => value pairs.', 'emcp-lite' ), array( 'status' => 400 ) );
		}

		$option = get_option( self::OPTION, array() );
		$option = is_array( $option ) ? $option : array();

		$builder  = self::uses_builder();
		$updated  = array();
		$skipped  = array();
		$rejected = array();
		foreach ( $values as $key => $value ) {
			$key = (string) $key;
			if ( ! isset( self::ALLOWLIST[ $key ] ) ) {
				$skipped[] = $key;
				continue;
			}
			if ( $builder && 'header-footer' === self::ALLOWLIST[ $key ]['group'] ) {
				$rejected[ $key ] = self::builder_message();
				continue;
			}
			$option[ $key ] = $value;
			$updated[]      = $key;
		}

		if ( ! empty( $updated ) ) {
			update_option( self::OPTION, $option, false );
			$this->refresh_astra_cache();
		}

		return array(
			'updated'  => $updated,
			'skipped'  => $skipped,
			'rejected' => $rejected,
		);
	}

	/**
	 * Astra refreshes its cached dynamic CSS on customize_save_after only, not on
	 * a plain option write, so invalidate it explicitly via Astra's own helper.
	 */
	private function refresh_astra_cache(): void {
		if ( function_exists( 'astra_clear_all_assets_cache' ) ) {
			astra_clear_all_assets_cache();
		}
	}
}
