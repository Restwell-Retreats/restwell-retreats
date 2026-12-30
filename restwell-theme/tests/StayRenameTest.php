<?php
/**
 * Your stay: the old guest-guide address sends people on, and the new page stays out of search.
 *
 * @package Restwell_Retreats
 */

use PHPUnit\Framework\TestCase;

require_once dirname( __DIR__ ) . '/inc/seo/redirects.php';
require_once dirname( __DIR__ ) . '/inc/seo/sitemap-robots.php';
require_once dirname( __DIR__ ) . '/inc/seo/seo-keyword-map.php';

final class StayRenameTest extends TestCase {

	public function test_the_old_address_goes_to_your_stay() {
		$this->assertSame( '/your-stay/', restwell_your_stay_redirect_target( 'guest-guide' ) );
		$this->assertSame( '/your-stay/', restwell_your_stay_redirect_target( 'guest-guide/' ) );
	}

	public function test_other_addresses_are_left_alone() {
		$this->assertSame( '', restwell_your_stay_redirect_target( 'your-stay' ) );
		$this->assertSame( '', restwell_your_stay_redirect_target( 'guest-guide/extra' ) );
		$this->assertSame( '', restwell_your_stay_redirect_target( 'whitstable-area-guide' ) );
	}

	public function test_both_addresses_stay_out_of_the_sitemap() {
		$this->assertContains( 'your-stay', restwell_sitemap_excluded_page_slugs() );
		$this->assertContains( 'guest-guide', restwell_sitemap_excluded_page_slugs() );
	}

	public function test_both_addresses_are_left_out_of_the_keyphrase_checks() {
		$this->assertContains( 'your-stay', restwell_keyword_map_excluded_slugs() );
		$this->assertContains( 'guest-guide', restwell_keyword_map_excluded_slugs() );
	}

	public function test_the_page_with_the_key_safe_code_is_never_stored_by_the_page_cache() {
		// Live pages are cached for days. A cached copy of a paid guest's page would hand the code to the next visitor.
		$store = (string) file_get_contents( dirname( __DIR__ ) . '/inc/guest-guide/store.php' );
		$this->assertStringContainsString( "define( 'DONOTCACHEPAGE', true );", $store );
		$this->assertStringContainsString( "do_action( 'litespeed_control_set_nocache', 'your stay' );", $store );
	}

	public function test_the_privacy_policy_names_your_stay() {
		$legal = (string) file_get_contents( dirname( __DIR__ ) . '/inc/theme-setup/legal-content.php' );
		$this->assertStringContainsString( 'signed in to Your stay until the day they leave', $legal );
		$this->assertStringNotContainsString( 'signed in to the arrival guide', $legal );
	}

	public function test_the_booking_email_points_to_your_stay() {
		$mail = restwell_email_booking_confirmed( 'Jane Hartley', 'jane@example.com' );
		$this->assertStringContainsString( 'Your stay', $mail['body'] );
		$this->assertStringNotContainsString( 'arrival guide', $mail['body'] );
	}
}
