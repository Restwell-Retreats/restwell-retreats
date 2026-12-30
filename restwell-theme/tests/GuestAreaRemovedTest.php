<?php
/**
 * The private guest area (the guest guide, later "Your stay") was retired in December 2026.
 *
 * @package Restwell_Retreats
 */

use PHPUnit\Framework\TestCase;

require_once dirname( __DIR__ ) . '/inc/theme-setup/guest-area-removal-2026-12.php';

final class GuestAreaRemovedTest extends TestCase {

	private function theme( string $rel ): string {
		return dirname( __DIR__ ) . '/' . $rel;
	}

	public function test_no_guest_area_files_ship() {
		foreach ( array( 'page-guest-guide.php', 'inc/guest-guide.php', 'inc/guest-guide', 'assets/js/stay-reader.js', 'assets/js/stay-page.js', 'assets/css/stay-reader.css', 'assets/vendor/pdfjs' ) as $rel ) {
			$this->assertFileDoesNotExist( $this->theme( $rel ), $rel );
		}
	}

	public function test_theme_setup_no_longer_makes_the_page() {
		$this->assertStringNotContainsString( 'page-guest-guide.php', (string) file_get_contents( $this->theme( 'inc/theme-setup/page-defaults.php' ) ) );
		$this->assertStringNotContainsString( 'page-guest-guide.php', (string) file_get_contents( $this->theme( 'inc/theme-setup/runner.php' ) ) );
	}

	public function test_crm_has_no_guest_guide_screen() {
		foreach ( array( 'inc/crm/admin-menu.php', 'inc/crm/dashboard.php', 'inc/crm/dashboard-panels.php', 'inc/crm/enquiry-detail.php', 'inc/enqueue.php' ) as $rel ) {
			$this->assertStringNotContainsString( 'restwell-guest-guide', (string) file_get_contents( $this->theme( $rel ) ), $rel );
		}
		$this->assertFalse( defined( 'RESTWELL_GUESTS_TABLE' ) );
	}

	public function test_privacy_seed_does_not_name_the_guest_area() {
		$seed = (string) file_get_contents( $this->theme( 'inc/theme-setup/legal-content.php' ) );
		$this->assertStringNotContainsString( 'Your stay', $seed );
		$this->assertStringNotContainsString( 'arrival guide', $seed );
		$this->assertStringContainsString( 'We keep enquiry, FAQ and booking records for up to three years.', $seed );
	}

	/** @dataProvider stored_policies */
	public function test_stored_privacy_policy_loses_the_guest_area_sentences( string $stored ) {
		$html = restwell_guest_area_privacy_wording_removed( $stored );
		$this->assertSame(
			'<p>Once a stay is confirmed, we keep booking records: your name, email, dates and payments. We do this to carry out the booking contract.</p>'
			. '<p>They remember your cookie choice and run security checks on our forms.</p>'
			. '<p>We keep enquiry, FAQ and booking records for up to three years. That lets us answer follow-up questions.</p>'
			. '<p>This is version 2026-12-30, last updated on 30 December 2026.</p>',
			$html
		);
	}

	public static function stored_policies(): array {
		return array(
			'live wording, December 9' => array(
				'<p>Once a stay is confirmed, we keep booking records: your name, email, dates and payments. If we send the arrival guide, we keep a record so we can email you a one-time access code. We do this to carry out the booking contract.</p>'
				. '<p>They remember your cookie choice and run security checks on our forms. After the email code, they also keep a booked guest signed in to the arrival guide for a while.</p>'
				. '<p>We keep enquiry, FAQ, guest guide and booking records for up to three years. That lets us answer follow-up questions.</p>'
				. '<p>This is version 2026-12-09, last updated on 9 December 2026.</p>',
			),
			'unreleased Your stay wording' => array(
				'<p>Once a stay is confirmed, we keep booking records: your name, email, dates and payments. If we give you access to Your stay, our page for booked guests, we keep your stay dates and a record of the emails we send, so we can email you a one-time sign-in code. We do this to carry out the booking contract.</p>'
				. '<p>They remember your cookie choice and run security checks on our forms. After the email code, one also keeps a booked guest signed in to Your stay until the day they leave.</p>'
				. '<p>We keep enquiry, FAQ, Your stay and booking records for up to three years. That lets us answer follow-up questions.</p>'
				. '<p>This is version 2026-12-23, last updated on 23 December 2026.</p>',
			),
		);
	}

	public function test_booking_email_does_not_promise_a_guest_page() {
		$mail = restwell_email_booking_confirmed( 'Jane Hartley', 'jane@example.com' );
		$this->assertStringNotContainsString( 'Your stay, our page', $mail['body'] );
		$this->assertStringContainsString( 'email your Welcome Guide', $mail['body'] );
	}
}
