<?php
/**
 * Your stay: which document files may be served, to whom, and when an upload goes live.
 *
 * @package Restwell_Retreats
 */

use PHPUnit\Framework\TestCase;

final class StayDocumentsTest extends TestCase {

	private string $tmp = '';

	protected function setUp(): void {
		$this->tmp = sys_get_temp_dir() . '/restwell-stay-' . bin2hex( random_bytes( 6 ) );
		mkdir( $this->tmp . '/new', 0777, true );
		mkdir( $this->tmp . '/live', 0777, true );
		file_put_contents( $this->tmp . '/live/p-1.jpg', 'old' );
	}

	protected function tearDown(): void {
		foreach ( array( 'new', 'live', 'old' ) as $dir ) {
			foreach ( (array) glob( $this->tmp . '/' . $dir . '/*' ) as $file ) {
				unlink( $file );
			}
			if ( is_dir( $this->tmp . '/' . $dir ) ) {
				rmdir( $this->tmp . '/' . $dir );
			}
		}
		rmdir( $this->tmp );
	}

	private function fill( int $pages, array $skip = array() ): void {
		$names = array( 'meta.json', 'doc.pdf' );
		for ( $n = 1; $n <= $pages; $n++ ) {
			$names[] = 'p-' . $n . '.jpg';
			$names[] = 'h-' . $n . '.jpg';
		}
		foreach ( array_diff( $names, $skip ) as $name ) {
			file_put_contents( $this->tmp . '/new/' . $name, 'new' );
		}
	}

	/** @dataProvider good_names */
	public function test_page_pictures_the_words_file_and_the_pdf_may_be_served( string $name ) {
		$this->assertTrue( restwell_stay_file_ok( $name, 24 ) );
	}

	public static function good_names(): array {
		return array( array( 'p-1.jpg' ), array( 'h-24.jpg' ), array( 'meta.json' ), array( 'doc.pdf' ) );
	}

	/** @dataProvider bad_names */
	public function test_anything_else_is_refused( string $name ) {
		$this->assertFalse( restwell_stay_file_ok( $name, 24 ) );
	}

	public static function bad_names(): array {
		return array(
			array( 'p-0.jpg' ),
			array( 'p-25.jpg' ),
			array( 'p-01.jpg' ),
			array( '../meta.json' ),
			array( 'p-1.jpg/..' ),
			array( 'p-1.php' ),
			array( 'P-1.JPG' ),
			array( 'text.md' ),
			array( '.htaccess' ),
			array( '' ),
		);
	}

	public function test_a_balance_only_document_is_closed_until_the_balance_is_paid() {
		$doc = array( 'stage' => 'paid' );
		$this->assertFalse( restwell_stay_can_open( $doc, 'none' ) );
		$this->assertFalse( restwell_stay_can_open( $doc, 'deposit' ) );
		$this->assertTrue( restwell_stay_can_open( $doc, 'paid' ) );
	}

	public function test_a_deposit_document_is_open_to_any_current_guest_and_nobody_else() {
		$doc = array( 'stage' => 'deposit' );
		$this->assertFalse( restwell_stay_can_open( $doc, 'none' ) );
		$this->assertTrue( restwell_stay_can_open( $doc, 'deposit' ) );
		$this->assertTrue( restwell_stay_can_open( $doc, 'paid' ) );
	}

	public function test_a_complete_upload_is_known_to_be_complete() {
		$this->fill( 3 );
		$this->assertTrue( restwell_stay_upload_complete( $this->tmp . '/new', 3 ) );
	}

	public function test_an_upload_missing_one_page_is_not_complete() {
		$this->fill( 3, array( 'h-2.jpg' ) );
		$this->assertFalse( restwell_stay_upload_complete( $this->tmp . '/new', 3 ) );
	}

	public function test_an_upload_with_no_pages_is_not_complete() {
		$this->fill( 0 );
		$this->assertFalse( restwell_stay_upload_complete( $this->tmp . '/new', 0 ) );
	}

	public function test_a_finished_upload_replaces_the_live_pages() {
		$this->fill( 2 );
		$this->assertTrue( restwell_stay_swap_in( $this->tmp . '/new', $this->tmp . '/live', 2 ) );
		$this->assertSame( 'new', file_get_contents( $this->tmp . '/live/p-1.jpg' ) );
		$this->assertDirectoryDoesNotExist( $this->tmp . '/new' );
	}

	public function test_an_unfinished_upload_leaves_the_live_pages_alone() {
		$this->fill( 2, array( 'p-2.jpg' ) );
		$this->assertFalse( restwell_stay_swap_in( $this->tmp . '/new', $this->tmp . '/live', 2 ) );
		$this->assertSame( 'old', file_get_contents( $this->tmp . '/live/p-1.jpg' ) );
	}

	public function test_a_hand_written_text_version_survives_a_new_upload() {
		file_put_contents( $this->tmp . '/live/text.md', '# Mine' );
		$this->fill( 1 );
		$this->assertTrue( restwell_stay_swap_in( $this->tmp . '/new', $this->tmp . '/live', 1 ) );
		$this->assertSame( '# Mine', file_get_contents( $this->tmp . '/live/text.md' ) );
	}

	public function test_documents_are_listed_with_whether_this_guest_can_open_them() {
		$GLOBALS['restwell_test_options']['restwell_stay_docs'] = array(
			array( 'id' => 'welcome', 'title' => 'Welcome Guide', 'stage' => 'paid', 'pages' => 24, 'dir' => 'a' ),
			array( 'id' => 'house-rules', 'title' => 'House Rules', 'stage' => 'deposit', 'pages' => 5, 'dir' => 'b' ),
			array( 'id' => 'draft', 'title' => 'Not uploaded yet', 'stage' => 'deposit', 'pages' => 0, 'dir' => 'c' ),
		);
		$list = restwell_stay_docs_for( 'deposit' );
		$this->assertSame( array( 'welcome', 'house-rules' ), array_column( $list, 'id' ) );
		$this->assertSame( array( false, true ), array_column( $list, 'open' ) );
		$this->assertNull( restwell_stay_doc( 'nope' ) );
		$this->assertSame( 'House Rules', restwell_stay_doc( 'house-rules' )['title'] );
		unset( $GLOBALS['restwell_test_options']['restwell_stay_docs'] );
	}

	public function test_uploaded_words_and_links_are_cleaned() {
		$clean = restwell_stay_clean_meta(
			array(
				'pages' => array(
					array(
						'w'      => 595.2,
						'h'      => 841.9,
						'junk'   => 'x',
						'links'  => array(
							array( 'href' => 'javascript:alert(1)', 'label' => 'bad', 'l' => 1, 't' => 1, 'w' => 1, 'h' => 1 ),
							array( 'href' => 'mailto:hello@example.com', 'label' => '<b>Email</b> us', 'l' => 150, 't' => -4, 'w' => 20, 'h' => 2 ),
						),
						'blocks' => array(
							array( 'tag' => 'script', 'parts' => array( array( 't' => 'Hello <i>there</i>', 'href' => 'data:text/html,x' ) ) ),
							array( 'tag' => 'h2', 'parts' => array( array( 't' => 'Title' ) ) ),
						),
					),
				),
			)
		);
		$page  = $clean['pages'][0];
		$this->assertSame( array( 'w', 'h', 'links', 'blocks' ), array_keys( $page ) );
		$this->assertCount( 1, $page['links'] );
		$this->assertSame( 'mailto:hello@example.com', $page['links'][0]['href'] );
		$this->assertSame( 'Email us', $page['links'][0]['label'] );
		$this->assertSame( 100.0, $page['links'][0]['l'] );
		$this->assertSame( 0.0, $page['links'][0]['t'] );
		$this->assertSame( 'p', $page['blocks'][0]['tag'] );
		$this->assertSame( array( 't' => 'Hello there' ), $page['blocks'][0]['parts'][0] );
		$this->assertSame( 'h2', $page['blocks'][1]['tag'] );
	}

	public function test_a_document_id_is_made_from_its_title() {
		$this->assertSame( 'welcome-guide', restwell_stay_doc_slug( 'Welcome Guide' ) );
		$this->assertSame( 'emergency-local-information', restwell_stay_doc_slug( ' Emergency & Local Information! ' ) );
		$this->assertSame( 'document', restwell_stay_doc_slug( '!!!' ) );
	}

	public function test_document_files_are_never_kept_by_the_browser_after_sign_out() {
		$files = (string) file_get_contents( dirname( __DIR__ ) . '/inc/guest-guide/files.php' );
		$this->assertStringContainsString( "header( 'Cache-Control: no-store, private' );", $files );
		$this->assertStringNotContainsString( 'max-age=3600', $files );
	}

	public function test_the_pdf_download_gets_a_readable_name() {
		$this->assertSame( 'Restwell Welcome Guide.pdf', restwell_stay_pdf_name( array( 'title' => 'Welcome Guide' ) ) );
		$this->assertSame( 'Restwell Emergency and Local Information.pdf', restwell_stay_pdf_name( array( 'title' => 'Emergency & Local "Information"' ) ) );
	}
}
