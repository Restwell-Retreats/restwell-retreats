<?php
/**
 * Your stay: the hand-written text version of a document, turned into safe HTML.
 *
 * @package Restwell_Retreats
 */

use PHPUnit\Framework\TestCase;

final class StayReaderTest extends TestCase {

	public function test_markup_typed_into_the_text_version_is_shown_not_run() {
		$html = restwell_stay_text_html( "Hello <script>alert(1)</script> there" );
		$this->assertStringNotContainsString( '<script', $html );
		$this->assertStringContainsString( '&lt;script&gt;', $html );
	}

	public function test_the_first_heading_is_the_document_title() {
		$html = restwell_stay_text_html( "# House Rules\n\nWelcome." );
		$this->assertStringContainsString( '<h2 class="doc-title">House Rules</h2>', $html );
		$this->assertStringContainsString( '<p>Welcome.</p>', $html );
	}

	public function test_section_headings_get_an_anchor() {
		$html = restwell_stay_text_html( "# T\n\n## One\n\nA\n\n### Smaller\n\nB" );
		$this->assertStringContainsString( '<h3 id="s1">One</h3>', $html );
		$this->assertStringContainsString( '<h4>Smaller</h4>', $html );
	}

	public function test_a_contents_list_appears_when_there_are_more_than_three_sections() {
		$html = restwell_stay_text_html( "# T\n\n## One\n\n## Two\n\n## Three\n\n## Four" );
		$this->assertStringContainsString( '<nav class="toc" aria-label="In this document">', $html );
		$this->assertStringContainsString( '<a href="#s4">Four</a>', $html );
		$this->assertStringNotContainsString( 'class="toc"', restwell_stay_text_html( "# T\n\n## One\n\n## Two" ) );
	}

	public function test_dashed_lines_become_one_list() {
		$html = restwell_stay_text_html( "- First\n- Second" );
		$this->assertSame( 1, substr_count( $html, '<ul>' ) );
		$this->assertStringContainsString( '<li>First</li><li>Second</li>', $html );
	}

	public function test_numbered_lines_become_a_numbered_list() {
		$this->assertStringContainsString( '<ol><li>One</li><li>Two</li></ol>', restwell_stay_text_html( "1. One\n2. Two" ) );
	}

	public function test_bold_labels_are_kept() {
		$this->assertStringContainsString( '<strong>Risks:</strong> Damage', restwell_stay_text_html( '**Risks:** Damage' ) );
	}

	public function test_emails_and_phone_numbers_can_be_tapped() {
		$html = restwell_stay_text_html( 'Email hello@example.com or call 01622 809881 today.' );
		$this->assertStringContainsString( '<a href="mailto:hello@example.com">hello@example.com</a>', $html );
		$this->assertStringContainsString( '<a href="tel:01622809881">01622 809881</a>', $html );
	}

	public function test_written_links_are_kept_when_they_are_web_email_or_phone() {
		$html = restwell_stay_text_html( '[Vets](https://example.com/vets) and [999](tel:999)' );
		$this->assertStringContainsString( '<a href="https://example.com/vets" target="_blank" rel="noopener noreferrer">Vets</a>', $html );
		$this->assertStringContainsString( '<a href="tel:999">999</a>', $html );
	}

	public function test_a_link_to_anything_else_becomes_plain_words() {
		$html = restwell_stay_text_html( '[click](javascript:alert(1))' );
		$this->assertStringNotContainsString( 'javascript:', $html );
		$this->assertStringNotContainsString( '<a ', $html );
		$this->assertStringContainsString( 'click', $html );
	}

	public function test_windows_line_endings_do_not_break_paragraphs() {
		$this->assertStringContainsString( '<p>One</p><p>Two</p>', restwell_stay_text_html( "One\r\n\r\nTwo" ) );
	}

	public function test_only_the_featured_document_is_a_page_turning_book() {
		$this->assertTrue( restwell_stay_is_book( array( 'featured' => true ) ) );
		$this->assertFalse( restwell_stay_is_book( array( 'featured' => false ) ) );
		$this->assertFalse( restwell_stay_is_book( array() ) );
	}

	public function test_the_reader_is_told_to_show_other_documents_as_single_sheets() {
		$src = (string) file_get_contents( dirname( __DIR__ ) . '/inc/guest-guide/reader.php' );
		$this->assertStringContainsString( "'sheets' => ! restwell_stay_is_book( \$doc ),", $src );
		$js = (string) file_get_contents( dirname( __DIR__ ) . '/assets/js/stay-reader.js' );
		$this->assertStringContainsString( 'const sheets = !!cfg.sheets;', $js );
		// A single sheet never opens as a two-page spread.
		$this->assertStringContainsString( 'two = !sheets &&', $js );
	}
}
