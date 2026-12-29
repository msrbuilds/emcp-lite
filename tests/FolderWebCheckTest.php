<?php
/**
 * Weekly HTTP check of the Content Mirror folder (GHSA-c2mj-7378-vwp3 follow-up):
 * it relied on .htaccess and web.config, which nginx, Caddy and FrankenPHP
 * ignore, and nothing told the owner when the server served it.
 *
 * @package EMCP_Tools\Tests
 */

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/support/folder-stubs.php';

final class FolderWebCheckTest extends TestCase {

	private string $root;

	/** @var array<int,string> URLs the fake fetch was asked for. */
	private array $asked = array();

	protected function setUp(): void {
		emcp_lite_test_reset();
		$this->root             = sys_get_temp_dir() . '/emcp-webcheck-' . uniqid();
		mkdir( $this->root . '/uploads/box', 0777, true );
		file_put_contents( $this->root . '/uploads/box/page-1.json', '{}' );
		$GLOBALS['emcp_lite_upload_dir'] = array( 'basedir' => $this->root . '/uploads', 'baseurl' => 'https://site.test/wp-content/uploads' );
		update_option( 'siteurl', 'https://site.test' );
		$this->asked = array();
	}

	protected function tearDown(): void {
		unset( $GLOBALS['emcp_lite_upload_dir'] );
		emcp_lite_test_rmtree( $this->root );
	}

	/** Only the test folder, so the mirror's own entry does not interfere. */
	private function only( string $dir ): void {
		add_filter(
			'emcp_tools_web_checked_folders',
			static function () use ( $dir ) {
				return array(
					'box' => array(
						'label'  => 'Test box',
						'dir'    => static function () use ( $dir ) {
							return $dir;
						},
						'suffix' => '.json',
					),
				);
			},
			99
		);
	}

	/** A fetch that serves the probe file as the server would, or answers $code. */
	private function server( ?int $code ): callable {
		return function ( string $url ) use ( $code ) {
			$this->asked[] = $url;
			if ( null === $code ) {
				return null;
			}
			$file = $this->root . '/uploads/box/' . basename( (string) wp_parse_url( $url, PHP_URL_PATH ) );
			return array( $code, 200 === $code && is_file( $file ) ? (string) file_get_contents( $file ) : 'Forbidden' );
		};
	}

	public function test_a_served_folder_is_exposed_with_its_nginx_rule(): void {
		$this->only( $this->root . '/uploads/box' );
		$res = EMCP_Tools_Folder_Web_Check::run( true, $this->server( 200 ) );

		$this->assertSame( 'exposed', $res['box']['state'] );
		$this->assertSame( 'https://site.test/wp-content/uploads/box/', $res['box']['url'] );
		$this->assertStringEndsWith( '.json', $this->asked[0] );
		$this->assertSame( 'location ^~ /wp-content/uploads/box/ { deny all; }', EMCP_Tools_Folder_Web_Check::nginx_rule( $res['box']['url'] ) );
		$this->assertSame( array( 'page-1.json' ), array_values( array_diff( scandir( $this->root . '/uploads/box' ), array( '.', '..' ) ) ), 'The probe file is removed.' );
		$this->assertSame( $res, get_option( EMCP_Tools_Folder_Web_Check::OPTION ) );
	}

	public function test_a_refused_fetch_is_closed_and_a_failed_one_unknown(): void {
		$this->only( $this->root . '/uploads/box' );
		$this->assertSame( 'closed', EMCP_Tools_Folder_Web_Check::run( true, $this->server( 403 ) )['box']['state'] );
		$this->assertSame( 'unknown', EMCP_Tools_Folder_Web_Check::run( true, $this->server( null ) )['box']['state'] );
		$this->assertSame( 'unknown', EMCP_Tools_Folder_Web_Check::run( true, $this->server( 302 ) )['box']['state'] );
	}

	public function test_caddy_rule_was_checked_on_a_real_caddy(): void {
		// caddy:2-alpine, 2026-12-19: with this line before file_server the folder answered 403
		// (marker files included) while other uploads stayed 200.
		$this->assertSame( 'respond /wp-content/uploads/box/* 403', EMCP_Tools_Folder_Web_Check::caddy_rule( 'https://site.test/wp-content/uploads/box/' ) );
		$this->assertSame( '', EMCP_Tools_Folder_Web_Check::caddy_rule( '' ) );
	}

	public function test_a_fresh_result_is_reused_for_a_week(): void {
		$this->only( $this->root . '/uploads/box' );
		EMCP_Tools_Folder_Web_Check::run( true, $this->server( 403 ) );
		EMCP_Tools_Folder_Web_Check::run( false, $this->server( 200 ) );
		$this->assertCount( 1, $this->asked );
	}

	public function test_no_folder_means_no_probe_no_folder_and_no_result(): void {
		$this->only( $this->root . '/uploads/box' );
		EMCP_Tools_Folder_Web_Check::run( true, $this->server( 200 ) );
		emcp_lite_t()['filters']['emcp_tools_web_checked_folders'] = array();
		$this->only( '' );

		$res = EMCP_Tools_Folder_Web_Check::run( true, $this->server( 200 ) );

		$this->assertSame( array(), $res );
		$this->assertCount( 1, $this->asked );
		$this->assertSame( array(), get_option( EMCP_Tools_Folder_Web_Check::OPTION, array() ) );
	}

	public function test_a_folder_outside_uploads_and_wp_content_is_not_probed(): void {
		$this->only( $this->root . '/elsewhere' );
		mkdir( $this->root . '/elsewhere' );
		$res = EMCP_Tools_Folder_Web_Check::run( true, $this->server( 200 ) );
		$this->assertSame( 'unknown', $res['box']['state'] );
		$this->assertSame( array(), $this->asked );
	}

	public function test_a_folder_under_wp_content_maps_to_the_content_url(): void {
		$this->assertSame( 'https://prod.example/wp-content/emcp-private-x', EMCP_Tools_Folder_Web_Check::url_for( WP_CONTENT_DIR . '/emcp-private-x' ) );
		$this->assertSame( 'https://site.test/wp-content/uploads/box', EMCP_Tools_Folder_Web_Check::url_for( $this->root . '/uploads/box' ) );
		$this->assertNull( EMCP_Tools_Folder_Web_Check::url_for( $this->root . '/elsewhere' ) );
	}

	public function test_dashboard_names_each_exposed_folder_and_its_rule(): void {
		$check = new EMCP_Tools_Attention_Folders_Exposed();
		$this->assertFalse( $check->applies() );

		$this->only( $this->root . '/uploads/box' );
		EMCP_Tools_Folder_Web_Check::run( true, $this->server( 200 ) );
		$this->assertTrue( $check->applies() );
		$item = $check->item();
		$this->assertSame( 'danger', $item['severity'] );
		$this->assertStringContainsString( 'Test box', $item['body'] );
		$this->assertStringContainsString( 'location ^~ /wp-content/uploads/box/ { deny all; }', $item['body'] );
		$this->assertStringContainsString( 'respond /wp-content/uploads/box/* 403', $item['body'] );
		$before = $check->state();

		EMCP_Tools_Folder_Web_Check::run( true, $this->server( 403 ) );
		$this->assertFalse( $check->applies() );
		EMCP_Tools_Folder_Web_Check::run( true, $this->server( 200 ) );
		$this->assertSame( $before, $check->state(), 'Same folder exposed again: a dismissal still holds.' );
	}

	public function test_an_exposed_folder_is_checked_again_at_the_next_run(): void {
		$this->only( $this->root . '/uploads/box' );
		EMCP_Tools_Folder_Web_Check::run( true, $this->server( 200 ) );
		// The owner adds the rule the Dashboard gave: the warning goes with the next daily run.
		$res = EMCP_Tools_Folder_Web_Check::run( false, $this->server( 403 ) );
		$this->assertSame( 'closed', $res['box']['state'] );
		$this->assertSame( array(), EMCP_Tools_Folder_Web_Check::exposed() );
	}
}
