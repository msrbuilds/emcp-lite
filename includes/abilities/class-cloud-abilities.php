<?php
/**
 * EMCP Cloud MCP abilities — status and stored settings.
 *
 * Free tree. Registered only when the site is connected to EMCP Cloud (the
 * Cloud module is active and a token bundle is stored). Each tool delegates to
 * EMCP_Tools_Cloud_Sync and requires manage_options.
 *
 * @package EMCP_Tools
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class EMCP_Tools_Cloud_Abilities {

	/**
	 * @return string[]
	 */
	public function get_ability_names(): array {
		return array(
			'emcp-tools/cloud-status',
			'emcp-tools/cloud-config-read',
			'emcp-tools/cloud-config-push',
			'emcp-tools/cloud-settings-apply',
			'emcp-tools/cloud-config-inspect',
		);
	}

	/**
	 * @return bool
	 */
	public function check_permission(): bool {
		return current_user_can( 'manage_options' );
	}

	/**
	 * @return void
	 */
	public function register(): void {
		emcp_tools_register_ability( 'emcp-tools/cloud-config-inspect', array(
			'label' => __( 'Inspect managed Cloud settings', 'emcp-lite' ),
			'description' => __( 'Read a versioned, fixed allowlist of stored EMCP settings for configuration previews. No settings are changed; secrets and free-text context are excluded.', 'emcp-lite' ),
			'category' => 'emcp-tools', 'execute_callback' => array( $this, 'execute_config_inspect' ),
			'permission_callback' => array( $this, 'check_permission' ),
			'input_schema' => array( 'type' => 'object', 'properties' => new stdClass(), 'additionalProperties' => false ),
			'output_schema' => array( 'type' => 'object' ),
			'meta' => array( 'annotations' => array( 'readonly' => true, 'destructive' => false ), 'show_in_rest' => true ),
		) );
		emcp_tools_register_ability(
			'emcp-tools/cloud-status',
			array(
				'label'               => __( 'Cloud Status', 'emcp-lite' ),
				'description'         => __( 'Return the EMCP Cloud plan, limits, and usage for the connected account.', 'emcp-lite' ),
				'category'            => 'emcp-tools',
				'execute_callback'    => array( $this, 'execute_status' ),
				'permission_callback' => array( $this, 'check_permission' ),
				'input_schema'        => array( 'type' => 'object', 'properties' => array( 'description' => array( 'type' => 'string' ) ) ),
				'output_schema'       => array( 'type' => 'object' ),
				'meta'                => array( 'annotations' => array( 'readonly' => true, 'destructive' => false ), 'show_in_rest' => true ),
			)
		);



		emcp_tools_register_ability(
			'emcp-tools/cloud-config-read',
			array(
				'label'               => __( 'Cloud Config Read', 'emcp-lite' ),
				'description'         => __( 'Read the settings, brand_kit or tool_toggles stored in EMCP Cloud. Settings are shared by all sites of the account and need a paid Cloud plan. Nothing is changed.', 'emcp-lite' ),
				'category'            => 'emcp-tools',
				'execute_callback'    => array( $this, 'execute_config_read' ),
				'permission_callback' => array( $this, 'check_permission' ),
				'input_schema'        => array(
					'type'                 => 'object',
					'properties'           => array(
						'type' => array( 'type' => 'string', 'enum' => array( 'settings', 'brand_kit', 'tool_toggles' ) ),
					),
					'required'             => array( 'type' ),
					'additionalProperties' => false,
				),
				'output_schema'       => array( 'type' => 'object' ),
				'meta'                => array( 'annotations' => array( 'readonly' => true, 'destructive' => false ), 'show_in_rest' => true ),
			)
		);
		emcp_tools_register_ability(
			'emcp-tools/cloud-config-push',
			array(
				'label'               => __( 'Cloud Config Push', 'emcp-lite' ),
				'description'         => __( 'Store settings, brand_kit or tool_toggles in EMCP Cloud, replacing what is stored there. There is no undo. Type settings stores this site\'s own EMCP settings for all sites of the account, takes no data and needs a paid Cloud plan. The other types store the given data for this site.', 'emcp-lite' ),
				'category'            => 'emcp-tools',
				'execute_callback'    => array( $this, 'execute_config_push' ),
				'permission_callback' => array( $this, 'check_permission' ),
				'input_schema'        => array(
					'type'                 => 'object',
					'properties'           => array(
						'type' => array( 'type' => 'string', 'enum' => array( 'settings', 'brand_kit', 'tool_toggles' ) ),
						'data' => array( 'type' => array( 'object', 'null' ) ),
					),
					'required'             => array( 'type' ),
					'additionalProperties' => false,
				),
				'output_schema'       => array( 'type' => 'object' ),
				'meta'                => array( 'annotations' => array( 'readonly' => false, 'destructive' => true ), 'show_in_rest' => true ),
			)
		);
		emcp_tools_register_ability(
			'emcp-tools/cloud-settings-apply',
			array(
				'label'               => __( 'Cloud Settings Apply', 'emcp-lite' ),
				'description'         => __( 'Replace this site\'s EMCP settings with the ones stored in EMCP Cloud. Tools that ship switched off and are off here stay off; kept_off lists up to 50 of them. Needs a paid Cloud plan. There is no undo.', 'emcp-lite' ),
				'category'            => 'emcp-tools',
				'execute_callback'    => array( $this, 'execute_settings_apply' ),
				'permission_callback' => array( $this, 'check_permission' ),
				'input_schema'        => array( 'type' => 'object', 'properties' => new stdClass(), 'additionalProperties' => false ),
				'output_schema'       => array( 'type' => 'object' ),
				'meta'                => array( 'annotations' => array( 'readonly' => false, 'destructive' => true ), 'show_in_rest' => true ),
			)
		);


	}

	public function execute_config_inspect( $input ) {
		if ( ! empty( (array) $input ) ) { return new WP_Error( 'invalid_input', 'This read accepts no settings or actions.' ); }
		return EMCP_Tools_Settings_Sync::managed_snapshot();
	}

	/**
	 * @param array $input { category? }.
	 * @return array|WP_Error
	 */


	/**
	 * @param array $input { slug }.
	 * @return array|WP_Error
	 */


	/**
	 * @return array|WP_Error
	 */
	public function execute_status() {
		$r = EMCP_Tools_Cloud_Sync::status();
		return is_wp_error( $r ) ? $r : (array) $r;
	}

	/**
	 * @param array $input { kind, id }.
	 * @return array|WP_Error
	 */


	/**
	 * @param array $input { kind? }.
	 * @return array|WP_Error
	 */


	/**
	 * @param array $input { artifact_uuid, kind? }.
	 * @return array|WP_Error
	 */


	/**
	 * @param array $input { type }.
	 * @return array|WP_Error
	 */
	public function execute_config_read( $input ) {
		$type = $this->config_type( $input );
		$r    = 'settings' === $type ? EMCP_Tools_Settings_Sync::stored() : EMCP_Tools_Cloud_Sync::pull_config( $type );
		return is_wp_error( $r ) ? $r : (array) $r;
	}

	/**
	 * Settings are always this site's own, so an agent cannot overwrite the
	 * workspace's shared settings with arbitrary data.
	 *
	 * @param array $input { type, data? }.
	 * @return array|WP_Error
	 */
	public function execute_config_push( $input ) {
		$type = $this->config_type( $input );
		// Clients with strict schemas send null or an empty object for an unused argument.
		$data = (array) ( ( (array) $input )['data'] ?? array() );
		if ( 'settings' === $type ) {
			if ( $data ) {
				return new WP_Error( 'data_not_accepted', __( 'Type settings stores this site\'s own settings and takes no data. Nothing was stored.', 'emcp-lite' ) );
			}
			return EMCP_Tools_Settings_Sync::push();
		}
		if ( ! $data ) {
			return new WP_Error( 'data_required', __( 'This type needs data. Nothing was stored.', 'emcp-lite' ) );
		}
		$r = EMCP_Tools_Cloud_Sync::push_config( $type, $data );
		return is_wp_error( $r ) ? $r : (array) $r;
	}

	/**
	 * @return array|WP_Error
	 */
	public function execute_settings_apply() {
		return EMCP_Tools_Settings_Sync::pull_and_apply( true );
	}

	/** The config type of a call. */
	private function config_type( $input ): string {
		return sanitize_key( (string) ( ( (array) $input )['type'] ?? '' ) );
	}
}
