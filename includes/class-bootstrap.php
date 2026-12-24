<?php
/**
 * Plugin bootstrap: dependency check, class loading, and hook wiring.
 *
 * Hooked to `plugins_loaded` (priority 20) by the main plugin file. Everything
 * here is orchestration, loading class files and wiring them together, not
 * feature logic, which lives in the loaded classes.
 *
 * @package EMCP_Tools
 * @since   2.1.0 (extracted from emcp_tools_init)
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Loads and wires the plugin.
 *
 * @since 2.1.0
 */
class EMCP_Tools_Bootstrap {

	/**
	 * Files every request may use, in load order: bases before the classes that extend
	 * them. Admin, MCP, WP-CLI and cron requests require them all; on other requests
	 * a class loads when something uses it, through includes/class-map.php (see
	 * EMCP_Tools_Autoloader). These files only declare classes. After a change run
	 * `php tests/support/build-class-map.php`.
	 */
	private const RUNTIME_FILES = array(
		'includes/class-page-builders.php',
		// Schema compatibility + the emcp_tools_register_ability() entry point
		// must load before any ability group registers.
		'includes/class-schema-compat.php',
		'includes/class-id-generator.php',
		'includes/class-url-guard.php',
		'includes/class-frontend-page-fetcher.php',
		'includes/class-post-authorization.php',
		'includes/class-context-sections.php',
		'includes/class-site-context.php',
		'includes/class-elementor-data.php',
		'includes/class-element-factory.php',
		'includes/schemas/class-control-mapper.php',
		'includes/schemas/class-schema-generator.php',
		'includes/validators/class-element-validator.php',
		'includes/validators/class-settings-validator.php',
		'includes/validators/class-widget-setting-keys.php',
		'includes/class-secret.php',
		'includes/class-secret-reseal.php',
		'includes/oauth/class-oauth-util.php',
		'includes/cloud/class-cloud.php',
		'includes/cloud/class-cloud-http.php',
		'includes/cloud/class-cloud-connect.php',
		'includes/cloud/class-cloud-client.php',
		'includes/cloud/class-cloud-site-name.php',
		'includes/cloud/class-gateway-credential.php',
		'includes/cloud/class-cloud-sync.php',
		'includes/cloud/class-settings-sync.php',
		'includes/oauth/class-oauth-store.php',
		'includes/oauth/class-oauth-events.php',
		'includes/oauth/class-oauth-metadata.php',
		'includes/oauth/class-oauth-clients.php',
		'includes/oauth/class-oauth-authorize.php',
		'includes/oauth/class-oauth-token.php',
		'includes/oauth/class-oauth-bearer.php',
		'includes/oauth/class-oauth-rest-exemption.php',
		'includes/oauth/class-oauth-static-discovery.php',
		'includes/oauth/class-oauth-server.php',
		'includes/class-change-log.php',
		'includes/class-lease.php',
		// Opt-in, data sharing and deactivation feedback (Lite 1.0.14).
		'includes/optin/class-optin-state.php',
		'includes/optin/class-optin-inventory.php',
		'includes/optin/class-optin-client.php',
		'includes/optin/class-optin-maintenance.php',
		'includes/optin/class-optin-proof.php',
		'includes/optin/class-optin-screen.php',
		'includes/optin/class-data-sharing-screen.php',
		'includes/optin/class-deactivation-feedback.php',
		'includes/class-query-capture.php',
		'includes/class-version-gate.php',
		'includes/abilities/redirection/class-redirection-api.php',
		'includes/abilities/redirection/class-redirection-writer.php',
		'includes/abilities/redirection/class-redirection-integration.php',
		'includes/abilities/cptui/class-cptui-api.php',
		'includes/abilities/cptui/class-cptui-writer.php',
		'includes/abilities/cptui/class-cptui-integration.php',
		'includes/abilities/wordfence/class-wordfence-api.php',
		'includes/abilities/wordfence/class-wordfence-integration.php',
		'includes/abilities/litespeed/class-litespeed-api.php',
		'includes/abilities/litespeed/class-litespeed-integration.php',
		'includes/abilities/wp-mail-smtp/class-wp-mail-smtp-api.php',
		'includes/abilities/wp-mail-smtp/class-wp-mail-smtp-integration.php',
		'includes/abilities/pods/class-pods-api.php',
		'includes/abilities/pods/class-pods-writer.php',
		'includes/abilities/pods/class-pods-integration.php',
		'includes/abilities/flamingo/class-flamingo-api.php',
		'includes/abilities/flamingo/class-flamingo-writer.php',
		'includes/abilities/flamingo/class-flamingo-integration.php',
		'includes/abilities/fluentsmtp/class-fluentsmtp-api.php',
		'includes/abilities/fluentsmtp/class-fluentsmtp-integration.php',
		'includes/class-management-policy.php',
		'includes/class-management-access.php',
		'includes/class-mcp-request-log.php',
		'includes/class-activity-stats.php',
		'includes/attention/interface-attention-check.php',
		'includes/attention/class-attention.php',
		'includes/attention/class-attention-checks.php',
		'includes/class-connection-setup.php',
		'includes/class-connection-first-call.php',
		'includes/class-request-context.php',
		'includes/class-mcp-log-recorder.php',
		'includes/admin/rest/class-admin-rest-controller.php',
		'includes/admin/class-admin-frame.php',
		'includes/admin/rest/class-admin-rest-frame.php',
		'includes/admin/data/class-admin-tools-data.php',
		'includes/admin/rest/class-admin-rest-tools.php',
		'includes/admin/data/class-admin-builders-data.php',
		'includes/admin/rest/class-admin-rest-builders.php',
		'includes/admin/data/class-admin-modules-data.php',
		'includes/admin/rest/class-admin-rest-modules.php',
		'includes/admin/data/class-admin-connection-data.php',
		'includes/admin/rest/class-admin-rest-connection.php',
		'includes/admin/data/class-admin-library-list.php',
		'includes/admin/data/class-admin-prompts-data.php',
		'includes/admin/rest/class-admin-rest-prompts.php',
		'includes/admin/rest/class-admin-rest-palette.php',
		'includes/admin/data/class-admin-context-data.php',
		'includes/admin/rest/class-admin-rest-context.php',
		'includes/admin/data/class-admin-history-data.php',
		'includes/admin/data/class-admin-dashboard-data.php',
		'includes/admin/rest/class-admin-rest-history.php',
		'includes/admin/data/class-admin-redirects-data.php',
		'includes/admin/rest/class-admin-rest-redirects.php',
		'includes/admin/data/class-admin-log-data.php',
		'includes/admin/rest/class-admin-rest-log.php',
		'includes/admin/rest/class-admin-rest-dashboard.php',
		'includes/admin/class-changelog-parser.php',
		'includes/admin/data/class-admin-changelog-data.php',
		'includes/admin/rest/class-admin-rest-changelog.php',
		'includes/admin/data/class-admin-brand-kits-data.php',
		'includes/admin/rest/class-admin-rest-brand-kits.php',
		'includes/class-change-blobs.php',
		'includes/class-change-recorder.php',
		'includes/class-structured-import.php',
		'includes/class-search-ranker.php',
		'includes/class-search-index.php',
		'includes/redirects/class-redirect-store.php',
		'includes/redirects/class-redirect-handler.php',
		'includes/class-content-mirror.php',
		'includes/class-folder-web-check.php',
		'includes/class-admin-bar.php',
		'includes/class-nav-menu-shortcode.php',
		// Editor-side auto-repair for AI-inserted static-save blocks (Kadence).
		'includes/class-block-repair.php',
		// Brand Kits. The writer + backup store + free-kit fetcher load
		// unconditionally so the MCP REST/CLI/proxy surface can reach them.
		'includes/class-system-kit-writer.php',
		'includes/class-kit-backup-store.php',
		'includes/class-free-brand-kits.php',
		// Atomic elements support (Elementor 4.0+).
		'includes/class-atomic-props.php',
		'includes/class-atomic-styles.php',
		'includes/class-atomic-widget-map.php',
		// Modules framework (free) + built-in modules. The registry boots active
		// modules on `init`; each module self-gates on its options + availability.
		'includes/modules/class-module.php',
		'includes/modules/class-modules-registry.php',
		'includes/modules/image-optimization/class-webp-generator.php',
		'includes/modules/image-optimization/class-image-optimizer.php',
		'includes/modules/image-optimization/class-webp-rewriter.php',
		'includes/modules/image-optimization/class-bulk-optimizer.php',
		'includes/modules/image-optimization/class-image-resizer.php',
		'includes/modules/image-optimization/class-image-optimization-module.php',
		'includes/modules/class-prompts-module.php',
		'includes/modules/class-brand-kits-module.php',
		'includes/modules/class-templates-module.php',
		'includes/modules/class-agent-skills-module.php',
		'includes/modules/svg-support/class-svg-sanitizer.php',
		'includes/modules/svg-support/class-svg-support-module.php',
		'includes/modules/class-cloud-module.php',
		// EMCP Themer (free): builder-agnostic theme builder engine + module + MCP tools.
		'includes/themer/class-themer-matcher-registry.php',
		'includes/themer/class-themer-conditions.php',
		'includes/themer/class-themer-context.php',
		'includes/themer/class-themer-index.php',
		'includes/themer/class-themer-resolver.php',
		'includes/themer/class-themer-condition-schema.php',
		'includes/themer/class-themer-cpt.php',
		// Loop Items: per-item context, query builder, renderer (3.18.0).
		'includes/themer/loop/class-themer-loop-context.php',
		'includes/themer/loop/class-themer-loop-query.php',
		'includes/themer/loop/class-themer-loop-renderer.php',
		'includes/themer/loop/class-themer-loop-config.php',
		'includes/themer/class-themer-content-renderer.php',
		'includes/themer/class-themer-theme-adapters.php',
		'includes/themer/class-themer-render-controller.php',
		'includes/themer/class-themer-hfe-conflict.php',
		'includes/themer/class-themer-betheme-conflict.php',
		'includes/themer/elements/class-themer-element-base.php',
		'includes/themer/elements/class-themer-element-archive-posts.php',
		'includes/themer/elements/class-themer-element-post-info.php',
		'includes/themer/elements/class-themer-element-sitemap.php',
		'includes/themer/elements/class-themer-element-search-form.php',
		'includes/themer/elements/class-themer-element-post-comments.php',
		'includes/themer/elements/class-themer-element-post-navigation.php',
		'includes/themer/elements/class-themer-element-author-box.php',
		'includes/themer/elements/class-themer-element-loop-base.php',
		'includes/themer/elements/class-themer-element-loop-grid.php',
		'includes/themer/elements/class-themer-element-loop-carousel.php',
		'includes/themer/loop/class-themer-loop-assets.php',
		'includes/themer/loop/class-themer-loop-options.php',
		'includes/themer/loop/class-themer-loop-widget-map.php',
		'includes/themer/loop/class-themer-loop-block-map.php',
		'includes/themer/loop/class-themer-loop-rest.php',
		'includes/themer/dynamic/class-themer-dynamic-catalog.php',
		'includes/themer/class-themer-dynamic.php',
		'includes/themer/dynamic/class-themer-elementor-tags.php',
		'includes/themer/dynamic/class-themer-block-bindings.php',
		'includes/themer/dynamic/class-themer-dynamic-compiler.php',
		'includes/abilities/class-themer-dynamic-abilities.php',
		'includes/themer/blocks/class-themer-blocks.php',
		'includes/themer/widgets/class-themer-widgets.php',
		'includes/themer/class-themer-metabox.php',
		'includes/modules/class-themer-module.php',
		'includes/modules/class-redirect-module.php',
		// Integration base classes stay runtime: their subclasses in the deferred
		// MCP surface extend them, so the bases must load first.
		'includes/abilities/class-theme-integration.php',
		'includes/abilities/class-block-pack-integration.php',
		'includes/abilities/forms/class-form-integration.php',
		'includes/abilities/seo/class-seo-integration.php',

		'includes/class-lite-edition.php',
		'includes/abilities/class-ability-registrar.php',
		'includes/class-plugin.php',
		'includes/class-mcp-host-guard.php',
		'includes/class-mcp-protocol-header.php',
	);

	/**
	 * Boots the plugin: runs the fallback migration, makes the MCP Adapter
	 * available, checks dependencies, then loads classes and wires hooks.
	 *
	 * @since 2.1.0 (since 1.0.0 as emcp_tools_init)
	 */
	public static function boot(): void {
		// Boot the MCP Adapter plugin when it is active. Without it EMCP still
		// loads its dashboard and offers a one-click install; the MCP endpoint
		// appears once the adapter is active. The Abilities API is core in 6.9+.
		require_once EMCP_TOOLS_DIR . 'includes/class-mcp-adapter-bootstrap.php';
		EMCP_Tools_Adapter_Bootstrap::ensure();
		if ( is_admin() ) {
			require_once EMCP_TOOLS_DIR . 'includes/admin/class-adapter-notice.php';
			EMCP_Tools_Adapter_Notice::init();
		}

		if ( ! self::check_dependencies() ) {
			return;
		}

		self::load_classes();
		self::wire_hooks();

		// The admin screens' REST controllers: never on a visitor's page view or another
		// plugin's REST call. The rest_api_init hook covers a REST request the URI check
		// missed.
		if ( self::needs_mcp_surface() ) {
			self::load_backend();
		}
		add_action( 'rest_api_init', array( __CLASS__, 'maybe_load_backend' ), 0 );

		// The MCP tool surface (~80 ability classes + infra) is only used to
		// register/run abilities: an MCP REST call, the admin Tools screen, WP-CLI,
		// or cron. Load it eagerly for those requests; a plain front-end page view
		// skips it entirely (saving ~10 MB/request). register_abilities() /
		// register_mcp_server() also call load_mcp_surface() as a lazy fallback, so
		// a request type the gate misses still works the moment the Abilities API
		// fires.
		if ( self::needs_mcp_surface() ) {
			self::load_mcp_surface();
		}

		if ( is_admin() ) {
			self::load_admin();
		}

		// Boot the plugin singleton.
		EMCP_Tools_Plugin::instance();
	}

	/**
	 * Whether this request needs the MCP tool surface loaded up front: the admin,
	 * a REST request for EMCP's own routes, the MCP routes, the Abilities API or a
	 * batch (EMCP_Tools_Request_Scope), WP-CLI (the mcp-adapter stdio bridge + our
	 * CLI tools), or cron (background jobs / library refresh). A front-end page
	 * view, or another plugin's REST call, needs none of it; the abilities still
	 * register on demand if anything asks the registry.
	 *
	 * @since 3.12.2
	 * @since 1.0.16 REST requests for other routes no longer load it.
	 *
	 * @return bool
	 */
	public static function needs_mcp_surface(): bool {
		if ( ! class_exists( 'EMCP_Tools_Request_Scope' ) ) {
			require_once EMCP_TOOLS_DIR . 'includes/class-request-scope.php';
		}
		return is_admin()
			|| ( defined( 'WP_CLI' ) && WP_CLI )
			|| ( function_exists( 'wp_doing_cron' ) && wp_doing_cron() )
			|| ( self::is_rest_request() && EMCP_Tools_Request_Scope::route_needs_surface( EMCP_Tools_Request_Scope::current_route() ) );
	}

	/**
	 * Best-effort early detection of a REST request. `REST_REQUEST` is not defined
	 * until `parse_request` (after plugins_loaded), so at boot time we fall back to
	 * the request URI: the configured REST base (rest_get_url_prefix()) or the plain-permalink
	 * `?rest_route=` form. Deliberately broad, any REST request loads the full
	 * surface, so a custom MCP route is never missed.
	 *
	 * @since 3.12.2
	 *
	 * @return bool
	 */
	public static function is_rest_request(): bool {
		if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			return true;
		}
		if ( isset( $_GET['rest_route'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return true;
		}
		$uri = isset( $_SERVER['REQUEST_URI'] ) && is_string( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		if ( '' === $uri ) {
			return false;
		}
		// The configured prefix is authoritative; WordPress routes no other REST base.
		return false !== strpos( $uri, '/' . rest_get_url_prefix() . '/' );
	}

	/**
	 * Whether Elementor is loaded/active in this request.
	 *
	 * Single source of truth for the optional-Elementor gate: the tool registrar,
	 * the admin Tools page, and the Brand Kits / Templates tabs all read this.
	 *
	 * @since 3.0.0
	 *
	 * @return bool
	 */
	public static function elementor_active(): bool {
		return (bool) did_action( 'elementor/loaded' );
	}

	/**
	 * Loads all class files (core, data, abilities, features). Self-guarded
	 * feature groups (Pro / atomic) are loaded unconditionally; they no-op on
	 * registration when their gate isn't met.
	 *
	 * @since 2.1.0
	 */
	private static function load_classes(): void {
		require_once EMCP_TOOLS_DIR . 'includes/functions.php';
		require_once EMCP_TOOLS_DIR . 'includes/class-autoloader.php';
		require_once EMCP_TOOLS_DIR . 'includes/changes/class-undo-handlers.php';
		if ( ! EMCP_Tools_Autoloader::on_demand() || ! EMCP_Tools_Autoloader::add_map( EMCP_TOOLS_DIR . 'includes/class-map.php', EMCP_TOOLS_DIR ) ) {
			foreach ( self::RUNTIME_FILES as $rel ) {
				require_once EMCP_TOOLS_DIR . $rel;
			}
		}

		EMCP_Tools_Post_Authorization::register();
		EMCP_Tools_Undo_Handlers::add( 'EMCP_Tools_Redirection_Writer' );
		EMCP_Tools_Undo_Handlers::add( 'EMCP_Tools_Cptui_Writer' );
		EMCP_Tools_Undo_Handlers::add( 'EMCP_Tools_Pods_Writer' );
		EMCP_Tools_Undo_Handlers::add( 'EMCP_Tools_Flamingo_Writer' );
		add_action( 'init', array( 'EMCP_Tools_Nav_Menu_Shortcode', 'register' ) );
	}

	/** @var bool Whether the MCP tool surface (ability classes + infra) is loaded. */
	private static $mcp_surface_loaded = false;

	/**
	 * Loads the MCP tool surface: every ability class plus its exclusive infra
	 * (schema catalogs, guards, audits, integrations, stock clients). This is the
	 * heaviest part of the plugin (~80 files) and is only needed to register or run
	 * abilities, an MCP request, the admin Tools screen, WP-CLI, or cron. A plain
	 * front-end page view never touches it, so deferring these requires off the
	 * boot path keeps the per-request footprint low (memory, #128MB-hosts).
	 *
	 * Idempotent + called from three places: eagerly in boot() when the request
	 * needs the surface, and defensively at the top of register_abilities() /
	 * register_mcp_server() so the classes are always present the moment the
	 * Abilities API lazily fires, even on a request type not covered by the gate.
	 *
	 * @since 3.12.2
	 */
	public static function load_mcp_surface(): void {
		if ( self::$mcp_surface_loaded ) {
			return;
		}
		self::$mcp_surface_loaded = true;

		require_once EMCP_TOOLS_DIR . 'includes/widgets/class-widget-catalog.php';
		require_once EMCP_TOOLS_DIR . 'includes/abilities/class-query-abilities.php';
		require_once EMCP_TOOLS_DIR . 'includes/abilities/class-page-abilities.php';
		require_once EMCP_TOOLS_DIR . 'includes/abilities/class-layout-abilities.php';
		require_once EMCP_TOOLS_DIR . 'includes/abilities/class-widget-abilities.php';
		require_once EMCP_TOOLS_DIR . 'includes/abilities/class-template-abilities.php';
		require_once EMCP_TOOLS_DIR . 'includes/abilities/class-global-abilities.php';
		require_once EMCP_TOOLS_DIR . 'includes/abilities/class-composite-abilities.php';
		require_once EMCP_TOOLS_DIR . 'includes/class-unsplash-client.php';
		require_once EMCP_TOOLS_DIR . 'includes/class-pexels-client.php';
		require_once EMCP_TOOLS_DIR . 'includes/class-pixabay-client.php';
		require_once EMCP_TOOLS_DIR . 'includes/class-stock-image-providers.php';
		require_once EMCP_TOOLS_DIR . 'includes/abilities/class-stock-image-abilities.php';
		require_once EMCP_TOOLS_DIR . 'includes/abilities/class-media-library-abilities.php';
		require_once EMCP_TOOLS_DIR . 'includes/abilities/class-image-resize-abilities.php';
		require_once EMCP_TOOLS_DIR . 'includes/class-block-tree.php';
		require_once EMCP_TOOLS_DIR . 'includes/abilities/class-gutenberg-abilities.php';
		require_once EMCP_TOOLS_DIR . 'includes/class-page-snapshot.php';
		require_once EMCP_TOOLS_DIR . 'includes/abilities/class-snapshot-abilities.php';
		require_once EMCP_TOOLS_DIR . 'includes/abilities/class-transaction-abilities.php';
		require_once EMCP_TOOLS_DIR . 'includes/abilities/class-search-abilities.php';
		require_once EMCP_TOOLS_DIR . 'includes/redirects/class-link-checker.php';
		require_once EMCP_TOOLS_DIR . 'includes/redirects/class-elementor-id-links.php';
		require_once EMCP_TOOLS_DIR . 'includes/abilities/class-redirect-abilities.php';
		require_once EMCP_TOOLS_DIR . 'includes/abilities/class-content-mirror-abilities.php';
		require_once EMCP_TOOLS_DIR . 'includes/abilities/class-content-abilities.php';
		require_once EMCP_TOOLS_DIR . 'includes/abilities/class-dispatcher-abilities.php';
		require_once EMCP_TOOLS_DIR . 'includes/abilities/class-settings-abilities.php';
		require_once EMCP_TOOLS_DIR . 'includes/class-package-guard.php';
		require_once EMCP_TOOLS_DIR . 'includes/abilities/class-plugin-abilities.php';
		require_once EMCP_TOOLS_DIR . 'includes/abilities/class-theme-abilities.php';
		require_once EMCP_TOOLS_DIR . 'includes/abilities/class-user-abilities.php';
		require_once EMCP_TOOLS_DIR . 'includes/abilities/class-nav-menu-abilities.php';
		require_once EMCP_TOOLS_DIR . 'includes/abilities/class-acf-abilities.php';
		require_once EMCP_TOOLS_DIR . 'includes/abilities/class-metabox-abilities.php';
		require_once EMCP_TOOLS_DIR . 'includes/class-child-theme-builder.php';
		require_once EMCP_TOOLS_DIR . 'includes/abilities/class-active-theme-integration.php';
		require_once EMCP_TOOLS_DIR . 'includes/abilities/class-astra-integration.php';
		require_once EMCP_TOOLS_DIR . 'includes/blocks-catalog/class-spectra-catalog.php';
		require_once EMCP_TOOLS_DIR . 'includes/abilities/class-spectra-integration.php';
		require_once EMCP_TOOLS_DIR . 'includes/abilities/class-kadence-integration.php';
		require_once EMCP_TOOLS_DIR . 'includes/blocks-catalog/class-kadence-blocks-catalog.php';
		require_once EMCP_TOOLS_DIR . 'includes/blocks-catalog/class-kadence-pattern-library.php';
		require_once EMCP_TOOLS_DIR . 'includes/abilities/class-kadence-blocks-integration.php';
		require_once EMCP_TOOLS_DIR . 'includes/abilities/class-blocksy-theme-integration.php';
		require_once EMCP_TOOLS_DIR . 'includes/blocks-catalog/class-blocksy-blocks-catalog.php';
		require_once EMCP_TOOLS_DIR . 'includes/abilities/class-blocksy-blocks-integration.php';
		require_once EMCP_TOOLS_DIR . 'includes/abilities/forms/class-cf7-integration.php';
		require_once EMCP_TOOLS_DIR . 'includes/abilities/forms/class-wpforms-integration.php';
		require_once EMCP_TOOLS_DIR . 'includes/abilities/seo/class-slimseo-integration.php';
		require_once EMCP_TOOLS_DIR . 'includes/abilities/seo/class-yoast-integration.php';
		require_once EMCP_TOOLS_DIR . 'includes/abilities/seo/class-visibility-integration.php';
		require_once EMCP_TOOLS_DIR . 'includes/performance/class-performance-finding.php';
		require_once EMCP_TOOLS_DIR . 'includes/performance/class-performance-server-audit.php';
		require_once EMCP_TOOLS_DIR . 'includes/performance/class-performance-page-audit.php';
		require_once EMCP_TOOLS_DIR . 'includes/performance/class-performance-analyzer.php';
		require_once EMCP_TOOLS_DIR . 'includes/abilities/class-performance-abilities.php';
		require_once EMCP_TOOLS_DIR . 'includes/sql/class-sql-lexer.php';
		require_once EMCP_TOOLS_DIR . 'includes/sql/class-sql-policy.php';
		require_once EMCP_TOOLS_DIR . 'includes/class-database-guard.php';
		require_once EMCP_TOOLS_DIR . 'includes/abilities/class-database-abilities.php';
		require_once EMCP_TOOLS_DIR . 'includes/security/class-security-finding.php';
		self::load_malware_audit();
		require_once EMCP_TOOLS_DIR . 'includes/security/class-security-integrity-audit.php';
		require_once EMCP_TOOLS_DIR . 'includes/security/class-security-hardening-audit.php';
		require_once EMCP_TOOLS_DIR . 'includes/security/class-security-software-audit.php';
		require_once EMCP_TOOLS_DIR . 'includes/security/class-security-scanner.php';
		require_once EMCP_TOOLS_DIR . 'includes/abilities/class-security-abilities.php';
		require_once EMCP_TOOLS_DIR . 'includes/abilities/class-svg-icon-abilities.php';
		require_once EMCP_TOOLS_DIR . 'includes/abilities/class-cloud-abilities.php';
		require_once EMCP_TOOLS_DIR . 'includes/abilities/class-atomic-widget-abilities.php';
		require_once EMCP_TOOLS_DIR . 'includes/abilities/class-atomic-layout-abilities.php';
		require_once EMCP_TOOLS_DIR . 'includes/abilities/class-global-classes-abilities.php';
		require_once EMCP_TOOLS_DIR . 'includes/abilities/class-global-classes-write-abilities.php';
		require_once EMCP_TOOLS_DIR . 'includes/abilities/class-global-variables-abilities.php';
		require_once EMCP_TOOLS_DIR . 'includes/abilities/class-themer-abilities.php';
	}

	/**
	 * Registers the runtime hooks shared by all contexts.
	 *
	 * @since 2.1.0
	 */
	/**
	 * Loads the malware audit, unless a host malware scanner removed or emptied it.
	 *
	 * The audit's rules describe webshells and decoder chains, so host scanners
	 * (Imunify360, maldet, ClamAV) can quarantine, delete or empty this file even
	 * with its signature tokens split (#100). A plain require_once of a deleted
	 * file is a fatal error on every wp-admin and REST request (#216). When the
	 * class is missing, the security scan runs its other checks, reports the malware
	 * check unavailable, and an admin notice names the file.
	 */
	private static function load_malware_audit(): void {
		if ( ! self::require_malware_audit( EMCP_TOOLS_DIR . 'includes/security/class-security-malware-audit.php' ) ) {
			add_action( 'admin_notices', array( __CLASS__, 'malware_audit_missing_notice' ) );
		}
	}

	/**
	 * Requires the malware audit file when it is usable and reports whether the class
	 * is declared. A scanner can also rewrite the file with a placeholder; a parse
	 * error there is caught, so it costs only the malware check.
	 *
	 * @param string $file Absolute path to the file.
	 * @return bool
	 */
	public static function require_malware_audit( string $file ): bool {
		if ( self::malware_audit_file_usable( $file ) ) {
			try {
				require_once $file;
			} catch ( \Throwable $e ) {
				unset( $e );
			}
		}
		return class_exists( 'EMCP_Tools_Security_Malware_Audit', false );
	}

	/**
	 * Whether the malware audit file is still there with content (not deleted or zeroed).
	 *
	 * @param string $file Absolute path to the file.
	 * @return bool
	 */
	public static function malware_audit_file_usable( string $file ): bool {
		return is_readable( $file ) && filesize( $file ) > 0;
	}

	/**
	 * Admin notice: the malware check is off because a host scanner removed the malware audit.
	 */
	public static function malware_audit_missing_notice(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		printf(
			'<div class="notice notice-warning"><p>%s</p><p><code>%s</code></p></div>',
			esc_html__( 'EMCP Lite: your host\'s malware scanner removed or emptied the file below. It belongs to the plugin\'s own security scanner, which lists malware signatures, so scanners can mistake it for malware. Everything else works, including the other security checks; only the malware check is off. To restore it, add the file to your scanner\'s ignore list (for example Imunify360 > Ignore List) and reinstall the plugin.', 'emcp-lite' ),
			esc_html( 'wp-content/plugins/' . basename( untrailingslashit( EMCP_TOOLS_DIR ) ) . '/includes/security/class-security-malware-audit.php' )
		);
	}

	/**
	 * rest_api_init 0: register the admin REST controllers unless this is a REST
	 * request whose route is known and is not one of EMCP's (see
	 * needs_mcp_surface()). Internal rest_do_request() calls keep them.
	 *
	 * @since 1.0.18
	 */
	public static function maybe_load_backend(): void {
		if ( defined( 'REST_REQUEST' ) && REST_REQUEST && ! EMCP_Tools_Request_Scope::route_needs_surface( EMCP_Tools_Request_Scope::current_route() ) ) {
			return;
		}
		self::load_backend();
	}

	/**
	 * Registers the admin screens' REST controllers, once. boot() runs it for admin,
	 * EMCP REST, WP-CLI and cron requests; on rest_api_init priority 0 it is early
	 * enough for the routes the controllers add at priority 10.
	 *
	 * @since 1.0.18
	 */
	public static function load_backend(): void {
		static $loaded = false;
		if ( $loaded ) {
			return;
		}
		$loaded = true;
		// Admin frame REST (cookie-only): promo dismissal + notification read state.
		( new EMCP_Tools_Admin_REST_Frame() )->register();
		( new EMCP_Tools_Admin_REST_Tools() )->register();
		( new EMCP_Tools_Admin_REST_Builders() )->register();
		( new EMCP_Tools_Admin_REST_Modules() )->register();
		( new EMCP_Tools_Admin_REST_Connection() )->register();
		( new EMCP_Tools_Admin_REST_Prompts() )->register();
		( new EMCP_Tools_Admin_REST_Brand_Kits() )->register();
		( new EMCP_Tools_Admin_REST_Palette() )->register();
		( new EMCP_Tools_Admin_REST_Context() )->register();
		( new EMCP_Tools_Admin_REST_History() )->register();
		( new EMCP_Tools_Admin_REST_Log() )->register();
		( new EMCP_Tools_Admin_REST_Dashboard() )->register();
		( new EMCP_Tools_Admin_REST_Changelog() )->register();
		if ( class_exists( 'EMCP_Tools_Redirect_Module' ) && EMCP_Tools_Redirect_Module::is_enabled() ) {
			( new EMCP_Tools_Admin_REST_Redirects() )->register(); // The table exists only while the module is on.
		}
	}

	/**
	 * added_post_meta / updated_post_meta: a page view writes meta too (view counters),
	 * so only Elementor's page content loads the data layer.
	 *
	 * @since 1.0.18
	 *
	 * @param int    $meta_id  Meta row ID.
	 * @param int    $post_id  Post ID.
	 * @param string $meta_key Meta key.
	 */
	public static function on_meta_write( $meta_id, $post_id, $meta_key ): void {
		if ( '_elementor_data' === $meta_key ) {
			EMCP_Tools_Data::flush_element_cache_on_data_write( $meta_id, $post_id, $meta_key );
		}
	}

	private static function wire_hooks(): void {
		EMCP_Tools_Management_Access::init();
		EMCP_Tools_Attention::init();
		// Weekly HTTP check of the content mirror folder, and the move of the old fixed folder (1.0.19).
		add_action( 'emcp_tools_folder_web_check', array( 'EMCP_Tools_Folder_Web_Check', 'daily' ) ); // EMCP_Tools_Folder_Web_Check::CRON.
		add_action( 'admin_init', array( 'EMCP_Tools_Folder_Web_Check', 'maybe_schedule' ) );
		add_action( 'admin_init', array( 'EMCP_Tools_Content_Mirror', 'maybe_migrate' ) );
		add_action( 'admin_init', array( 'EMCP_Tools_Secret_Reseal', 'maybe_run' ) );
		// Opt-in and deactivation feedback (Lite 1.0.14).
		EMCP_Tools_Optin_Inventory::init();
		EMCP_Tools_Optin_Proof::init();
		if ( is_admin() ) { // Their hooks fire in wp-admin, admin-post and admin-ajax only.
			EMCP_Tools_Optin_Maintenance::init();
			EMCP_Tools_Optin_Screen::init();
			EMCP_Tools_Data_Sharing_Screen::init();
			EMCP_Tools_Deactivation_Feedback::init();
		}
		// structuredContent must be a JSON object; the adapter assigns a tool's
		// return value to it verbatim, so a list result makes strict clients
		// reject the response. Our own abilities are normalized at registration,
		// but this catches everything else the server surfaces, including the
		// three core/* abilities we do not register ourselves. Normalization is
		// idempotent, so running on both paths is harmless.
		add_filter(
			'mcp_adapter_tool_call_result',
			array( 'EMCP_Tools_Schema_Compat', 'normalize_result' ),
			99
		);
		// The adapter sends a refused call as its message only; EMCP's tools add the error code
		// and the data an agent acts on (a version, a History id) to that message.
		add_filter(
			'mcp_adapter_tool_call_result',
			array( 'EMCP_Tools_Schema_Compat', 'describe_error' ),
			98,
			3
		);

		// Invalidate Elementor's rendered-element cache on any _elementor_data
		// write, so MCP-created/edited pages never serve a stale empty render (#111).
		add_action( 'added_post_meta', array( __CLASS__, 'on_meta_write' ), 10, 3 );
		add_action( 'updated_post_meta', array( __CLASS__, 'on_meta_write' ), 10, 3 );
		// Content search index: install-on-init + incremental re-index on save/delete.
		EMCP_Tools_Search_Index::init();
		// Detected context summaries go stale when the theme or plugins change.
		foreach ( array( 'switch_theme', 'activated_plugin', 'deactivated_plugin' ) as $emcp_hook ) {
			add_action( $emcp_hook, array( 'EMCP_Tools_Context_Sections', 'flush' ) );
		}
		EMCP_Tools_Change_Blobs::init();
		// Change ledger: the one-time cutover to the emcp_changes table (spec 9.1).
		EMCP_Tools_Change_Cutover::init();
		EMCP_Tools_Change_Notices::init();
		EMCP_Tools_Change_Retention::init();
		// The Redirect Manager (store table install + front-end 301/302 handler) is
		// booted by EMCP_Tools_Redirect_Module::register() only when the module is
		// active, a true kill switch from the Modules tab.
		// OAuth sign-in: install storage on init (routes wired in later phases).
		EMCP_Tools_OAuth_Server::init();
		// Content mirror: auto-export-on-save (gated by its option) + delete cleanup.
		EMCP_Tools_Content_Mirror::init();
		// Auto-repair flagged posts' AI-inserted blocks in the block editor.
		EMCP_Tools_Block_Repair::init();
		add_action( 'init', array( 'EMCP_Tools_Kit_Backup_Store', 'register_post_type' ) );
		// Modules: register built-ins, seed defaults once, boot the active ones
		// on `init` (after registration, before most feature hooks).
		$emcp_modules = EMCP_Tools_Modules_Registry::instance();
		$emcp_modules->register( new EMCP_Tools_Image_Optimization_Module() );
		$emcp_modules->register( new EMCP_Tools_Prompts_Module() );
		$emcp_modules->register( new EMCP_Tools_Brand_Kits_Module() );
		$emcp_modules->register( new EMCP_Tools_Templates_Module() );
		$emcp_modules->register( new EMCP_Tools_Themer_Module() );
		$emcp_modules->register( new EMCP_Tools_Redirect_Module() );
		$emcp_modules->register( new EMCP_Tools_Agent_Skills_Module() );
		$emcp_modules->register( new EMCP_Tools_SVG_Support_Module() );
		$emcp_modules->register( new EMCP_Tools_Cloud_Module() );
		do_action( 'emcp_tools_register_modules', $emcp_modules );
		// Seed module defaults on init 0, never on plugins_loaded: option writes
		// fire other plugins' update hooks before $wp_rewrite exists, and a hook
		// that calls rest_url() there fatals every request (Lumios Agent Markdown
		// Mirror did, on a customer site).
		add_action( 'init', array( $emcp_modules, 'apply_defaults' ), 0 );
		add_action( 'init', array( $emcp_modules, 'boot_active' ), 5 );

		// Admin-bar MCP status + exposure toggle (front-end + wp-admin; the class
		// self-gates on capability + is_admin_bar_showing()).
		( new EMCP_Tools_Admin_Bar() )->init();
	}

	/**
	 * Load the admin classes without wiring any admin hooks. The admin REST
	 * endpoints need them, and REST requests are not is_admin().
	 */
	public static function require_admin_classes(): void {
		require_once EMCP_TOOLS_DIR . 'includes/admin/class-admin-icons.php';
		require_once EMCP_TOOLS_DIR . 'includes/admin/class-admin-nav.php';
		require_once EMCP_TOOLS_DIR . 'includes/admin/class-admin-screens.php';
		require_once EMCP_TOOLS_DIR . 'includes/admin/class-admin-locked.php';
		require_once EMCP_TOOLS_DIR . 'includes/admin/class-admin.php';
	}

	/**
	 * Loads admin-only classes.
	 *
	 * @since 2.1.0
	 */
	private static function load_admin(): void {
		self::require_admin_classes();
		require_once EMCP_TOOLS_DIR . 'includes/admin/class-mcpb-builder.php';

		// Winter Sale 2026 strip, on EMCP Lite screens only (ends December 31).
		require_once EMCP_TOOLS_DIR . 'includes/admin/class-sale-banner.php';
		( new EMCP_Tools_Sale_Banner() )->init();
	}

	/**
	 * Checks that all required dependencies are available, queuing an admin
	 * notice listing anything missing.
	 *
	 * @since 2.1.0 (since 1.0.0 as emcp_tools_check_dependencies)
	 *
	 * @return bool True if all dependencies are met.
	 */
	private static function check_dependencies(): bool {
		// PHP 8.1+ is required. Elementor 4.0+ uses 8.1+ features that silently
		// fail on older PHP (writes no-op, _elementor_data never persists).
		// WordPress only enforces Requires PHP at activation, not on every load,
		// so we re-check here to surface a clear admin notice if the host
		// downgraded PHP after the plugin was already installed.
		if ( version_compare( PHP_VERSION, '8.1', '<' ) ) {
			add_action(
				'admin_notices',
				function () {
					if ( ! current_user_can( 'manage_options' ) ) {
						return;
					}
					printf(
						'<div class="notice notice-error"><p>%s</p></div>',
						sprintf(
							/* translators: %s: current PHP version */
							esc_html__( 'EMCP Lite requires PHP 8.1 or higher. Your server is running PHP %s, please upgrade PHP to avoid silent Elementor write failures.', 'emcp-lite' ),
							esc_html( PHP_VERSION )
						)
					);
				}
			);
			return false;
		}

		$missing = array();

		// WordPress Abilities API must be available. Core in WordPress 6.9+ (and
		// 7.0); only missing on older WordPress, which the plugin doesn't support.
		if ( ! function_exists( 'wp_register_ability' ) ) {
			$missing[] = 'WordPress Abilities API (requires WordPress 6.9+)';
		}

		// The MCP Adapter plugin is not a boot requirement: EMCP_Tools_Adapter_Notice
		// guides the install, and the server registers once the adapter fires
		// mcp_adapter_init.

		if ( ! empty( $missing ) ) {
			add_action(
				'admin_notices',
				function () use ( $missing ) {
					$list = implode( ', ', $missing );
					printf(
						'<div class="notice notice-error"><p>%s</p></div>',
						sprintf(
							/* translators: %s: comma-separated list of missing dependencies */
							esc_html__( 'EMCP Lite requires the following to be installed and active: %s', 'emcp-lite' ),
							'<strong>' . esc_html( $list ) . '</strong>'
						)
					);
				}
			);

			return false;
		}

		// Elementor is OPTIONAL. When absent, the plugin still loads and every
		// beyond-Elementor tool works; only the Elementor tool family + the
		// Elementor admin areas are unavailable. Builder availability is shown
		// on the Page Builders screen instead of an installation notice.

		return true;
	}
}
