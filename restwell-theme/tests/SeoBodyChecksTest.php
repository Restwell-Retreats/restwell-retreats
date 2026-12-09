<?php
/**
 * Checks on the text a visitor reads: opening paragraph, subheadings,
 * keyphrase use and whether the page has enough to read.
 *
 * @package Restwell_Retreats
 */

require_once dirname( __DIR__ ) . '/inc/seo/seo-checklist.php';
require_once dirname( __DIR__ ) . '/inc/seo/seo-body-checks.php';

class SeoBodyChecksTest extends PHPUnit\Framework\TestCase {

	private function states( string $html, string $kp ): array {
		$out = array();
		foreach ( restwell_seo_body_checks( $html, $kp ) as $check ) {
			$out[ $check['id'] ] = $check['state'];
		}
		return $out;
	}

	public function test_only_main_is_read_and_scripts_are_dropped() {
		$main = restwell_seo_main_html_from_page( '<header><p>Menu words</p></header><main id="m"><p>Inside</p><script>var x = "sea";</script></main><footer>Foot</footer>' );
		$this->assertSame( '<p>Inside</p>', $main );
	}

	public function test_a_page_that_uses_its_phrase_naturally_passes() {
		$filler = str_repeat( '<p>The level patio opens on to an enclosed garden with room for a wheelchair to turn and a table for five.</p>', 25 );
		$html   = '<h1>Disabled holiday cottage by the sea</h1>'
			. '<p>Restwell is a disabled holiday cottage by the sea in Whitstable, Kent.</p>'
			. '<h2>A disabled holiday cottage by the sea, for up to five</h2>'
			. '<p>Our disabled holiday cottage is a short walk from the sea.</p>' . $filler;
		$states = $this->states( $html, 'disabled holiday cottages by the sea' );
		$this->assertSame( 'ok', $states['body_words'] );
		$this->assertSame( 'ok', $states['kp_intro'] );
		$this->assertSame( 'ok', $states['kp_subheading'] );
		$this->assertSame( 'ok', $states['kp_body'] );
	}

	public function test_thin_pages_and_missing_phrases_are_flagged() {
		$html   = '<h2>Living room</h2><p>A private, single-storey bungalow a short walk from the sea.</p>';
		$states = $this->states( $html, 'disabled holiday cottages by the sea' );
		$this->assertSame( 'warn', $states['body_words'] );
		$this->assertSame( 'warn', $states['kp_intro'] );
		$this->assertSame( 'warn', $states['kp_subheading'] );
		$this->assertSame( 'warn', $states['kp_body'] );
	}

	public function test_long_keyphrases_allow_a_third_of_the_words_to_be_missing() {
		// Six topic words: a sentence with four of them counts, so nothing is stuffed in.
		$html   = '<p>This is the access statement for our disabled holiday cottage, its wet room and hoists.</p>'
			. '<h2>Measurements for the wet room, hoists and the rest of the cottage</h2>';
		$states = $this->states( $html, 'disabled holiday cottage with wet room and hoists' );
		$this->assertSame( 'ok', $states['kp_intro'] );
		$this->assertSame( 'ok', $states['kp_subheading'] );
	}

	public function test_photo_descriptions_are_only_ever_a_hint() {
		$html = '<p>Our disabled holiday cottage is by the sea.</p><img src="a.jpg" alt="Kitchen worktop">';
		$this->assertSame( 'info', $this->states( $html, 'disabled holiday cottages by the sea' )['kp_alt'] );
	}

	public function test_the_admin_table_reads_the_cache_only() {
		$source = (string) file_get_contents( dirname( __DIR__ ) . '/inc/seo/seo-checklist.php' );
		$this->assertStringContainsString( 'restwell_seo_body_fetch_allowed( false );', $source );
	}
}
