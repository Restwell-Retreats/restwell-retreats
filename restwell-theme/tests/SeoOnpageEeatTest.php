<?php
/**
 * On-page titles and Our Story host identity (SEO 88 → 100 theme-side).
 *
 * @package Restwell_Retreats
 */

$GLOBALS['restwell_query_flags'] = array(
	'404'      => false,
	'singular' => false,
);

if ( ! function_exists( 'is_404' ) ) {
	function is_404() {
		return ! empty( $GLOBALS['restwell_query_flags']['404'] );
	}
}
if ( ! function_exists( 'is_singular' ) ) {
	function is_singular( $post_types = null ) {
		unset( $post_types );
		return ! empty( $GLOBALS['restwell_query_flags']['singular'] );
	}
}
if ( ! function_exists( 'is_front_page' ) ) {
	function is_front_page() {
		return false;
	}
}
if ( ! function_exists( 'is_home' ) ) {
	function is_home() {
		return false;
	}
}
if ( ! function_exists( 'is_category' ) ) {
	function is_category() {
		return false;
	}
}
if ( ! function_exists( 'is_tag' ) ) {
	function is_tag() {
		return false;
	}
}
if ( ! function_exists( 'is_tax' ) ) {
	function is_tax() {
		return false;
	}
}
if ( ! function_exists( 'is_post_type_archive' ) ) {
	function is_post_type_archive( $post_types = null ) {
		unset( $post_types );
		return false;
	}
}
if ( ! function_exists( 'is_author' ) ) {
	function is_author() {
		return false;
	}
}
if ( ! function_exists( 'is_date' ) ) {
	function is_date() {
		return false;
	}
}
if ( ! function_exists( 'is_search' ) ) {
	function is_search() {
		return false;
	}
}
if ( ! function_exists( 'get_queried_object_id' ) ) {
	function get_queried_object_id() {
		return 0;
	}
}
if ( ! function_exists( 'get_post_meta' ) ) {
	function get_post_meta( $post_id, $key = '', $single = false ) {
		unset( $post_id, $key, $single );
		return '';
	}
}

require_once dirname( __DIR__ ) . '/inc/seo/meta-helpers.php';

class SeoOnpageEeatTest extends PHPUnit\Framework\TestCase {

	protected function setUp(): void {
		$GLOBALS['restwell_query_flags'] = array(
			'404'      => false,
			'singular' => false,
		);
	}

	public function test_build_meta_title_uses_schema_brand_not_wp_site_title() {
		$this->assertSame(
			'Page not found | Restwell Retreats',
			restwell_build_meta_title( 'Page not found' )
		);
	}

	public function test_build_meta_title_does_not_double_restwell_brand() {
		$this->assertSame(
			'Ask us anything about a stay at Restwell',
			restwell_build_meta_title( 'Ask us anything about a stay at Restwell' )
		);
	}

	public function test_404_fallback_title_uses_schema_brand() {
		$GLOBALS['restwell_query_flags']['404'] = true;
		$this->assertSame(
			'Page not found | Restwell Retreats',
			restwell_get_request_level_title_fallback()
		);
	}

	public function test_document_title_parts_injects_404_and_drops_meek_site_suffix() {
		$GLOBALS['restwell_query_flags']['404']      = true;
		$GLOBALS['restwell_query_flags']['singular'] = false;
		$parts                                       = restwell_document_title_parts(
			array(
				'title'   => 'Page not found',
				'site'    => 'restwell',
				'tagline' => '',
			)
		);
		$this->assertSame( 'Page not found | Restwell Retreats', $parts['title'] );
		$this->assertArrayNotHasKey( 'site', $parts );
		$this->assertArrayNotHasKey( 'tagline', $parts );
	}

	public function test_about_page_jsonld_names_the_host() {
		$core  = (string) file_get_contents( dirname( __DIR__ ) . '/inc/seo/jsonld-core.php' );
		$pages = (string) file_get_contents( dirname( __DIR__ ) . '/inc/seo/jsonld-pages.php' );
		$this->assertStringContainsString( 'function restwell_get_host_person_schema', $core );
		$this->assertStringContainsString( "'name'        => 'Victoria Walker'", $core );
		$this->assertStringContainsString( "'founder'     => restwell_get_host_person_schema()", $core );
		$this->assertStringContainsString( 'https://www.cqc.org.uk/location/1-2624556588', $core );
		$this->assertStringContainsString( 'restwell_get_host_person_schema()', $pages );
		$this->assertStringNotContainsString( 'function restwell_get_host_person_schema', $pages );
	}

	public function test_our_story_shows_host_identity_and_verbatim_cite() {
		$php = (string) file_get_contents( dirname( __DIR__ ) . '/template-our-story.php' );
		$this->assertStringContainsString( 'id="host"', $php );
		$this->assertStringContainsString( 'Victoria Walker', $php );
		$this->assertStringContainsString( 'https://www.cqc.org.uk/location/1-2624556588', $php );
		$this->assertStringContainsString( 'not a registered care provider', $php );
		// Guest quotes: initials only, words consecutive from the review. The
		// template hands them to the shared reviews band, which prints each
		// attribution in a <cite>.
		$reviews = (string) file_get_contents( dirname( __DIR__ ) . '/template-parts/google-reviews.php' );
		$this->assertStringContainsString( 'template-parts/google-reviews', $php );
		$this->assertStringContainsString( '<cite class="testimonial-card__cite">', $reviews );
		$this->assertStringContainsString( "'name'  => 'M.P.'", $php );
		$this->assertStringContainsString( 'mirrors one philosophy, be flat, be accessible', $php );
		$this->assertStringNotContainsString( 'fully accessible', $php );
		$this->assertStringNotContainsString( 'fully-accessible', $php );
	}

	public function test_blueprint_schema_additions() {
		// The Property: the bungalow as a House with its bedrooms and guest numbers.
		$lodging = (string) file_get_contents( dirname( __DIR__ ) . '/inc/seo/jsonld-lodging.php' );
		$this->assertStringContainsString( "'@type'            => 'House',", $lodging );
		$this->assertStringContainsString( "'numberOfBedrooms' => 2,", $lodging );
		$this->assertStringContainsString( "'maxValue' => 5,", $lodging );
		// Optional Care: Continuity named by its CQC location, never as MedicalBusiness.
		$pages = (string) file_get_contents( dirname( __DIR__ ) . '/inc/seo/jsonld-pages.php' );
		$this->assertStringContainsString( "'propertyID' => 'CQC location ID',", $pages );
		$this->assertStringContainsString( "'value'      => '1-2624556588',", $pages );
		$this->assertStringNotContainsString( 'MedicalBusiness', $pages . $lodging );
	}

	public function test_home_links_to_the_accessibility_hub_and_keyphrases_match_the_blueprint() {
		$faq = (string) file_get_contents( dirname( __DIR__ ) . '/inc/homepage-faq.php' );
		$this->assertStringContainsString( "restwell_nav_resolve_page_url( 'accessibility' )", $faq );
		$this->assertStringContainsString( "'wet room and hoist measurements'", $faq );
		$seed = (string) file_get_contents( dirname( __DIR__ ) . '/inc/seo-content-seed-meta.php' );
		foreach ( array( 'disabled holiday cottages by the sea', 'disabled holiday cottage with wet room and hoists', 'holidays for disabled adults', 'disabled holidays with carers provided', 'holiday cottage with disabled access', 'grants for disabled holidays', 'is whitstable wheelchair friendly' ) as $kp ) {
			$this->assertStringContainsString( "'focus_keyphrase'  => '" . $kp . "',", $seed );
		}
	}
}
