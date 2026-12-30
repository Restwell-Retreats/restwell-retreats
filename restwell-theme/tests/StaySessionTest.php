<?php
/**
 * Your stay: the signed-in cookie and the browser-bound sign-in code.
 *
 * @package Restwell_Retreats
 */

use PHPUnit\Framework\TestCase;

final class StaySessionTest extends TestCase {

	protected function setUp(): void {
		$GLOBALS['restwell_test_transients'] = array();
	}

	public function test_a_token_reads_back_its_booking() {
		$token = restwell_stay_token_make( 42, 2000, 'guest@example.com' );
		$this->assertSame( 42, restwell_stay_token_read( $token, 1000 ) );
	}

	public function test_an_expired_token_reads_nothing() {
		$token = restwell_stay_token_make( 42, 2000, 'guest@example.com' );
		$this->assertSame( 0, restwell_stay_token_read( $token, 2001 ) );
	}

	public function test_changing_any_part_breaks_the_token() {
		list( $id, $expires, $who, $sig ) = explode( '.', restwell_stay_token_make( 42, 2000, 'guest@example.com' ) );
		$this->assertSame( 0, restwell_stay_token_read( '43.' . $expires . '.' . $who . '.' . $sig, 1000 ) );
		$this->assertSame( 0, restwell_stay_token_read( $id . '.9999999999.' . $who . '.' . $sig, 1000 ) );
		$this->assertSame( 0, restwell_stay_token_read( $id . '.' . $expires . '.' . str_repeat( 'a', 16 ) . '.' . $sig, 1000 ) );
		$this->assertSame( 0, restwell_stay_token_read( $id . '.' . $expires . '.' . $who . '.' . str_repeat( 'a', 64 ), 1000 ) );
	}

	public function test_the_token_holds_no_readable_email() {
		$this->assertStringNotContainsString( 'guest', restwell_stay_token_make( 42, 2000, 'guest@example.com' ) );
	}

	public function test_a_cookie_only_opens_a_booking_its_email_is_still_on() {
		$token = restwell_stay_token_make( 42, 2000, ' Guest@Example.com ' );
		$row   = array( 'email' => 'guest@example.com', 'extra_emails' => 'carer@example.com' );
		$this->assertTrue( restwell_stay_token_allows( $token, $row ) );
		// Staff corrected a mistyped address: the old one is locked out at once.
		$this->assertFalse( restwell_stay_token_allows( $token, array( 'email' => 'right@example.com', 'extra_emails' => '' ) ) );
	}

	public function test_a_removed_extra_person_is_locked_out() {
		$token = restwell_stay_token_make( 42, 2000, 'carer@example.com' );
		$this->assertTrue( restwell_stay_token_allows( $token, array( 'email' => 'guest@example.com', 'extra_emails' => 'carer@example.com' ) ) );
		$this->assertFalse( restwell_stay_token_allows( $token, array( 'email' => 'guest@example.com', 'extra_emails' => '' ) ) );
	}

	/** @dataProvider junk */
	public function test_junk_reads_nothing( string $junk ) {
		$this->assertSame( 0, restwell_stay_token_read( $junk, 1000 ) );
	}

	public static function junk(): array {
		return array( array( '' ), array( '1.2' ), array( 'a.b.c.d' ), array( '0.2000.' . str_repeat( 'a', 16 ) . '.' . str_repeat( 'a', 64 ) ), array( '1.2000.abc' ) );
	}

	public function test_the_cookie_lasts_until_the_end_of_check_out_day() {
		$row  = array( 'arrive_on' => '2027-07-16', 'leave_on' => '2027-07-19' );
		$want = ( new DateTimeImmutable( '2027-07-19 23:59:59', new DateTimeZone( 'Europe/London' ) ) )->getTimestamp();
		$this->assertSame( $want, restwell_stay_cookie_expiry( $row, 1000, 'Europe/London' ) );
	}

	public function test_a_booking_without_dates_stays_signed_in_for_thirty_days() {
		$row = array( 'arrive_on' => null, 'leave_on' => null );
		$this->assertSame( 1000 + 30 * 86400, restwell_stay_cookie_expiry( $row, 1000, 'Europe/London' ) );
	}

	public function test_a_code_only_works_in_the_browser_that_asked_for_it() {
		$email = 'guest@example.com';
		$key   = 'restwell_guide_otp_' . md5( $email );
		set_transient( $key, restwell_guide_otp_hash( '654321', 'browser-a' ) );

		$this->assertFalse( restwell_verify_guide_otp( $email, '654321', 'browser-b' ) );
		$this->assertTrue( restwell_verify_guide_otp( $email, '654321', 'browser-a' ) );
	}
}
