<?php
/**
 * The website's cancellation wording matches the December 2026 cancellation policy.
 *
 * @package Restwell_Retreats
 */

use PHPUnit\Framework\TestCase;

require_once dirname( __DIR__ ) . '/inc/theme-setup/cancellation-terms-2026-12.php';

final class CancellationTermsTest extends TestCase {

	private function file( string $rel ): string {
		return (string) file_get_contents( dirname( __DIR__ ) . '/' . $rel );
	}

	public function test_the_terms_page_uses_the_december_refund_bands() {
		$legal = $this->file( 'inc/theme-setup/legal-content.php' );
		$this->assertStringContainsString( '<strong>60 days or more before arrival:</strong> a full refund of everything you’ve paid.', $legal );
		$this->assertStringContainsString( '<strong>14 to 59 days before arrival:</strong> we keep your 50% deposit and refund any balance you’ve paid.', $legal );
		$this->assertStringContainsString( '<strong>Less than 14 days before arrival:</strong> normally no refund.', $legal );
		$this->assertStringNotContainsString( 'More than 30 days before arrival', $legal );
		$this->assertStringNotContainsString( '14 to 30 days before arrival', $legal );
	}

	public function test_the_terms_page_covers_the_rest_of_the_policy() {
		$legal = $this->file( 'inc/theme-setup/legal-content.php' );
		foreach (
			array(
				'within 10 working days',
				'change your dates once at no extra charge',
				'worked out from your original arrival date',
				'refund the difference or hold it as credit',
				'a full or partial refund',
			) as $phrase
		) {
			$this->assertStringContainsString( $phrase, $legal, $phrase );
		}
		$this->assertStringContainsString( "return '23 December 2026';", $legal );
	}

	public function test_the_insurance_guide_quotes_the_same_terms() {
		$guide = $this->file( 'inc/seo-content-seed-blog-cluster-a.php' );
		$this->assertStringContainsString( 'if you cancel 60 days or more before you arrive', $guide );
		$this->assertStringContainsString( '14 to 59 days before', $guide );
		$this->assertStringNotContainsString( 'more than 30 days before you arrive', $guide );
		$this->assertStringNotContainsString( 'you get half back', $guide );
		$this->assertStringContainsString( 'move your dates once for free', $guide );
	}

	public function test_the_live_site_update_only_writes_wording_that_is_in_the_theme() {
		$migrations = $this->file( 'inc/theme-setup/migrations.php' );
		$this->assertStringContainsString( 'const RESTWELL_SCHEMA_VERSION = 139;', $migrations );
		$this->assertSame( 1, preg_match_all( "/'restwell_december_cancellation_v139',\n/", $migrations ) );
		$this->assertStringContainsString( "add_action( 'init', 'restwell_migrate_december_cancellation_v139',", $migrations );
		$this->assertStringContainsString( "add_action( 'after_switch_theme', 'restwell_migrate_december_cancellation_v139',", $migrations );
		$this->assertTrue( function_exists( 'restwell_december_cancellation_changes' ) );
		$legal = $this->file( 'inc/theme-setup/legal-content.php' );
		$guide = $this->file( 'inc/seo-content-seed-blog-cluster-a.php' );
		$all   = restwell_december_cancellation_changes();
		$this->assertNotEmpty( $all['terms'] );
		$this->assertNotEmpty( $all['guide'] );
		foreach ( $all['terms'] as $pair ) {
			if ( 0 === strpos( $pair[0], 'Last updated:' ) ) {
				// The date is printed from restwell_terms_updated_label(), checked in the test above.
				continue;
			}
			$this->assertStringContainsString( $pair[1], $legal, 'Terms: ' . $pair[1] );
			$this->assertStringNotContainsString( $pair[0], $legal, 'Old terms wording still shipped: ' . $pair[0] );
		}
		foreach ( $all['guide'] as $pair ) {
			$this->assertStringContainsString( str_replace( '"', '\"', $pair[1] ), $guide, 'Guide: ' . $pair[1] );
		}
	}
}
