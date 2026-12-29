<?php
/**
 * The content mirror lives in uploads/emcp-content-mirror-{20 hex}, a name from
 * the auth salt (GHSA-c2mj-7378-vwp3 follow-up): the old fixed folder could be
 * read on nginx and Caddy by guessing page-12-about.json.
 *
 * @package EMCP_Tools\Tests
 */

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/support/folder-stubs.php';

final class ContentMirrorFolderTest extends TestCase {

	private string $uploads;

	protected function setUp(): void {
		emcp_lite_test_reset();
		$this->uploads          = sys_get_temp_dir() . '/emcp-mirror-folder-' . uniqid();
		mkdir( $this->uploads, 0777, true );
		$GLOBALS['emcp_lite_upload_dir'] = array( 'basedir' => $this->uploads, 'baseurl' => 'https://prod.example/wp-content/uploads' );
	}

	protected function tearDown(): void {
		unset( $GLOBALS['emcp_lite_upload_dir'] );
		emcp_lite_test_rmtree( $this->uploads );
	}

	private function target(): string {
		return $this->uploads . '/' . EMCP_Tools_Content_Mirror::folder_name( wp_salt( 'auth' ) );
	}

	private function legacy(): string {
		return $this->uploads . '/emcp-content-mirror';
	}

	public function test_folder_name_comes_from_the_salt(): void {
		$a = EMCP_Tools_Content_Mirror::folder_name( 'salt-a' );
		$this->assertMatchesRegularExpression( '/^emcp-content-mirror-[0-9a-f]{20}$/', $a );
		$this->assertNotSame( $a, EMCP_Tools_Content_Mirror::folder_name( 'salt-b' ) );
	}

	public function test_dir_creates_the_salted_folder_with_its_guards(): void {
		$dir = EMCP_Tools_Content_Mirror::dir();
		$this->assertSame( wp_normalize_path( $this->target() ), wp_normalize_path( $dir ) );
		foreach ( array( '.emcp-content-mirror', '.htaccess', 'web.config', 'index.php', 'index.html' ) as $guard ) {
			$this->assertFileExists( $dir . '/' . $guard );
		}
		$this->assertDirectoryDoesNotExist( $this->legacy() );
	}

	public function test_lookups_never_create_the_folder(): void {
		$this->assertSame( '', EMCP_Tools_Content_Mirror::existing_dir() );
		$this->assertSame( array(), glob( $this->uploads . '/emcp-content-mirror*' ) );
	}

	public function test_reads_use_the_old_folder_until_it_moves(): void {
		mkdir( $this->legacy() );
		file_put_contents( $this->legacy() . '/page-5-x.json', '{}' );
		$this->assertSame( wp_normalize_path( $this->legacy() ), wp_normalize_path( EMCP_Tools_Content_Mirror::existing_dir() ) );
	}

	public function test_old_folder_moves_whole_with_its_git_folder(): void {
		mkdir( $this->legacy() . '/.git', 0777, true );
		file_put_contents( $this->legacy() . '/.git/HEAD', "ref: refs/heads/main\n" );
		file_put_contents( $this->legacy() . '/page-5-x.json', '{"id":5}' );

		EMCP_Tools_Content_Mirror::migrate_legacy();

		$this->assertDirectoryDoesNotExist( $this->legacy() );
		$this->assertFileExists( $this->target() . '/page-5-x.json' );
		$this->assertFileExists( $this->target() . '/.git/HEAD' );
		$this->assertFileExists( $this->target() . '/.emcp-content-mirror' );
		$this->assertSame( wp_normalize_path( $this->target() ), wp_normalize_path( EMCP_Tools_Content_Mirror::existing_dir() ) );
	}

	public function test_when_both_exist_missing_exports_move_and_the_new_ones_win(): void {
		mkdir( $this->legacy() );
		file_put_contents( $this->legacy() . '/page-5-x.json', 'old' );
		file_put_contents( $this->legacy() . '/page-6-y.json', 'only-old' );
		file_put_contents( $this->legacy() . '/.htaccess', 'deny' );
		$dir = $this->target(); // Already exists, e.g. a write raced the move.
		mkdir( $dir );
		file_put_contents( $dir . '/page-5-x.json', 'new' );

		EMCP_Tools_Content_Mirror::migrate_legacy();

		$this->assertSame( 'new', file_get_contents( $dir . '/page-5-x.json' ) );
		$this->assertSame( 'only-old', file_get_contents( $dir . '/page-6-y.json' ) );
		$this->assertFileExists( $this->legacy() . '/page-5-x.json', 'An export the new folder already holds is never deleted.' );
	}

	public function test_old_folder_with_only_its_own_files_is_removed(): void {
		mkdir( $this->legacy() );
		file_put_contents( $this->legacy() . '/page-6-y.json', 'x' );
		foreach ( array( '.htaccess', 'web.config', 'index.php', 'README.txt' ) as $own ) {
			file_put_contents( $this->legacy() . '/' . $own, '' );
		}
		mkdir( $this->target() );

		EMCP_Tools_Content_Mirror::migrate_legacy();

		$this->assertDirectoryDoesNotExist( $this->legacy() );
		$this->assertFileExists( $this->target() . '/page-6-y.json' );
	}

	public function test_a_marked_folder_is_adopted_after_a_salt_change(): void {
		$other = $this->uploads . '/emcp-content-mirror-0123456789abcdef0123';
		mkdir( $other );
		file_put_contents( $other . '/.emcp-content-mirror', '' );
		$this->assertSame( wp_normalize_path( $other ), wp_normalize_path( EMCP_Tools_Content_Mirror::existing_dir() ) );
		$this->assertSame( wp_normalize_path( $other ), wp_normalize_path( EMCP_Tools_Content_Mirror::dir() ) );
	}

	public function test_web_check_covers_the_mirror_only_while_it_holds_exports(): void {
		$folders = EMCP_Tools_Folder_Web_Check::folders();
		$this->assertArrayHasKey( 'content-mirror', $folders );
		$this->assertSame( '.json', $folders['content-mirror']['suffix'] );
		$this->assertSame( '', ( $folders['content-mirror']['dir'] )() );

		$dir = EMCP_Tools_Content_Mirror::dir();
		$this->assertSame( '', ( $folders['content-mirror']['dir'] )(), 'Guards only: nothing to download.' );
		file_put_contents( $dir . '/page-1.json', '{}' );
		$this->assertSame( wp_normalize_path( $dir ), wp_normalize_path( ( $folders['content-mirror']['dir'] )() ) );
	}
	public function test_an_old_folder_that_could_not_move_stays_watched(): void {
		mkdir( $this->legacy() );
		file_put_contents( $this->legacy() . '/page-5-x.json', '{}' );
		file_put_contents( $this->target(), 'not a folder' ); // Blocks the move.

		EMCP_Tools_Content_Mirror::maybe_migrate();

		$this->assertFileExists( $this->legacy() . '/page-5-x.json' );
		$folders = EMCP_Tools_Folder_Web_Check::folders();
		$this->assertSame( wp_normalize_path( $this->legacy() ), wp_normalize_path( ( $folders['content-mirror']['dir'] )() ) );
		unlink( $this->target() );
	}

	public function test_old_folder_left_beside_the_new_one_is_watched_on_its_own(): void {
		mkdir( $this->legacy() . '/.git', 0777, true );
		file_put_contents( $this->legacy() . '/page-5-x.json', 'old' );
		mkdir( $this->target() );
		file_put_contents( $this->target() . '/page-5-x.json', 'new' );

		EMCP_Tools_Content_Mirror::migrate_legacy();

		$folders = EMCP_Tools_Folder_Web_Check::folders();
		$this->assertSame( wp_normalize_path( $this->target() ), wp_normalize_path( ( $folders['content-mirror']['dir'] )() ) );
		$this->assertSame( wp_normalize_path( $this->legacy() ), wp_normalize_path( ( $folders['content-mirror-old']['dir'] )() ) );
	}

	public function test_old_folder_entry_is_empty_once_it_moved(): void {
		mkdir( $this->legacy() );
		file_put_contents( $this->legacy() . '/page-5-x.json', '{}' );
		$folders = EMCP_Tools_Folder_Web_Check::folders();
		$this->assertSame( '', ( $folders['content-mirror-old']['dir'] )(), 'Not moved yet: the main entry covers it.' );
		EMCP_Tools_Content_Mirror::migrate_legacy();
		$this->assertSame( '', ( $folders['content-mirror-old']['dir'] )() );
	}

	/** An owner's repository elsewhere, with the mirror folder linked to it. */
	private function linked_repo(): string {
		$repo = $this->uploads . '/repo';
		mkdir( $repo );
		file_put_contents( $repo . '/page-5-x.json', '{"id":5}' );
		file_put_contents( $repo . '/README.txt', 'mine' );
		if ( ! @symlink( $repo, $this->legacy() ) ) {
			$this->markTestSkipped( 'This system does not allow symbolic links.' );
		}
		return $repo;
	}

	public function test_a_linked_old_folder_moves_as_a_link(): void {
		$repo = $this->linked_repo();

		EMCP_Tools_Content_Mirror::migrate_legacy();

		clearstatcache();
		$this->assertFalse( is_link( $this->legacy() ) );
		$this->assertTrue( is_link( $this->target() ) );
		$this->assertFileExists( $repo . '/page-5-x.json' );
		$this->assertFileExists( EMCP_Tools_Content_Mirror::existing_dir() . '/page-5-x.json' );
		unlink( $this->target() );
	}

	public function test_a_linked_old_folder_beside_the_new_one_keeps_the_owners_files(): void {
		$repo = $this->linked_repo();
		mkdir( $this->target() );

		EMCP_Tools_Content_Mirror::migrate_legacy();

		clearstatcache();
		$this->assertFileExists( $repo . '/README.txt', 'The files behind the link are the owner\'s.' );
		$this->assertFileExists( $repo . '/page-5-x.json' );
		$this->assertFileExists( $this->target() . '/page-5-x.json' );
		@unlink( $this->legacy() );
	}
}
