<?php
/**
 * Your stay: who can see what, and which booking an email belongs to.
 *
 * @package Restwell_Retreats
 */

use PHPUnit\Framework\TestCase;

if ( ! function_exists( 'is_email' ) ) {
	function is_email( $email ) {
		return (bool) filter_var( (string) $email, FILTER_VALIDATE_EMAIL ) ? (string) $email : false;
	}
}

final class StayAccessTest extends TestCase {

	private function row( array $with = array() ): array {
		return $with + array(
			'id'              => 1,
			'email'           => 'guest@example.com',
			'extra_emails'    => '',
			'arrive_on'       => '2027-07-16',
			'leave_on'        => '2027-07-19',
			'balance_paid_at' => null,
			'access_off_at'   => null,
			'anonymised_at'   => null,
		);
	}

	private function paid( array $with = array() ): array {
		return $this->row( $with + array( 'balance_paid_at' => '2027-07-09 10:00:00' ) );
	}

	public function test_a_booking_with_only_a_deposit_is_at_the_deposit_stage() {
		$this->assertSame( 'deposit', restwell_stay_stage( $this->row(), '2027-01-10' ) );
	}

	public function test_marking_the_balance_paid_opens_the_paid_stage() {
		$this->assertSame( 'paid', restwell_stay_stage( $this->paid(), '2027-07-10' ) );
	}

	public function test_check_out_day_is_still_open() {
		$this->assertSame( 'paid', restwell_stay_stage( $this->paid(), '2027-07-19' ) );
	}

	public function test_access_ends_the_day_after_check_out() {
		$this->assertSame( 'none', restwell_stay_stage( $this->paid(), '2027-07-20' ) );
	}

	public function test_stopped_access_shows_nothing() {
		$this->assertSame( 'none', restwell_stay_stage( $this->paid( array( 'access_off_at' => '2027-06-01 09:00:00' ) ), '2027-06-02' ) );
	}

	public function test_an_anonymised_row_shows_nothing() {
		$this->assertSame( 'none', restwell_stay_stage( $this->row( array( 'anonymised_at' => '2027-06-01 09:00:00' ) ), '2027-06-02' ) );
	}

	public function test_a_booking_without_dates_never_passes_the_deposit_stage() {
		$row = $this->paid( array( 'arrive_on' => null, 'leave_on' => null ) );
		$this->assertSame( 'deposit', restwell_stay_stage( $row, '2027-01-10' ) );
	}

	public function test_extra_emails_are_tidied_and_duplicates_dropped() {
		$this->assertSame(
			array( 'a@example.com', 'b@example.com' ),
			restwell_stay_clean_emails( " A@Example.com,\nb@example.com; a@example.com, not-an-email" )
		);
	}

	public function test_at_most_three_extra_emails_are_kept() {
		$this->assertCount( 3, restwell_stay_clean_emails( 'a@x.co,b@x.co,c@x.co,d@x.co' ) );
	}

	public function test_row_emails_are_the_booking_email_and_its_extras() {
		$row = $this->row( array( 'email' => ' Guest@Example.com ', 'extra_emails' => 'carer@example.com, guest@example.com' ) );
		$this->assertSame( array( 'guest@example.com', 'carer@example.com' ), restwell_stay_row_emails( $row ) );
	}

	public function test_a_finished_stay_gives_way_to_the_next_one() {
		$old  = $this->paid( array( 'id' => 1, 'arrive_on' => '2026-08-01', 'leave_on' => '2026-08-05' ) );
		$next = $this->row( array( 'id' => 2 ) );
		$got  = restwell_stay_pick( array( $old, $next ), 'guest@example.com', '2027-01-10' );
		$this->assertSame( 2, $got['id'] );
	}

	public function test_a_stay_happening_today_beats_a_later_one() {
		$now   = $this->paid( array( 'id' => 1 ) );
		$later = $this->row( array( 'id' => 2, 'arrive_on' => '2027-09-01', 'leave_on' => '2027-09-05' ) );
		$got   = restwell_stay_pick( array( $later, $now ), 'guest@example.com', '2027-07-17' );
		$this->assertSame( 1, $got['id'] );
	}

	public function test_paying_for_one_stay_does_not_open_another() {
		$paid_later = $this->paid( array( 'id' => 2, 'arrive_on' => '2027-09-01', 'leave_on' => '2027-09-05' ) );
		$unpaid_now = $this->row( array( 'id' => 1 ) );
		$got        = restwell_stay_pick( array( $paid_later, $unpaid_now ), 'guest@example.com', '2027-07-17' );
		$this->assertSame( 1, $got['id'] );
		$this->assertSame( 'deposit', restwell_stay_stage( $got, '2027-07-17' ) );
	}

	public function test_an_extra_person_gets_the_booking_they_were_added_to() {
		$mine   = $this->row( array( 'id' => 1, 'email' => 'someone@example.com' ) );
		$theirs = $this->row( array( 'id' => 2, 'email' => 'booker@example.com', 'extra_emails' => 'carer@example.com' ) );
		$got    = restwell_stay_pick( array( $mine, $theirs ), 'carer@example.com', '2027-01-10' );
		$this->assertSame( 2, $got['id'] );
	}

	public function test_capitals_and_spaces_in_an_email_still_match() {
		$got = restwell_stay_pick( array( $this->row() ), ' GUEST@Example.com ', '2027-01-10' );
		$this->assertSame( 1, $got['id'] );
	}

	public function test_a_stopped_booking_is_never_picked() {
		$stopped = $this->row( array( 'access_off_at' => '2027-01-01 09:00:00' ) );
		$this->assertNull( restwell_stay_pick( array( $stopped ), 'guest@example.com', '2027-01-10' ) );
	}

	public function test_an_unknown_email_gets_nothing() {
		$this->assertNull( restwell_stay_pick( array( $this->row() ), 'nobody@example.com', '2027-01-10' ) );
	}

	public function test_a_dated_booking_beats_one_without_dates() {
		$dateless = $this->row( array( 'id' => 5, 'arrive_on' => null, 'leave_on' => null ) );
		$dated    = $this->row( array( 'id' => 2 ) );
		$got      = restwell_stay_pick( array( $dateless, $dated ), 'guest@example.com', '2027-01-10' );
		$this->assertSame( 2, $got['id'] );
	}

	public function test_the_newest_dateless_booking_is_used_when_none_has_dates() {
		$a   = $this->row( array( 'id' => 3, 'arrive_on' => null, 'leave_on' => null ) );
		$b   = $this->row( array( 'id' => 7, 'arrive_on' => null, 'leave_on' => null ) );
		$got = restwell_stay_pick( array( $a, $b ), 'guest@example.com', '2027-01-10' );
		$this->assertSame( 7, $got['id'] );
	}

	public function test_the_key_safe_code_opens_seven_days_before_arrival() {
		$row = array( 'arrive_on' => '2027-07-16', 'leave_on' => '2027-07-19' );
		$this->assertFalse( restwell_stay_code_open( $row, '2027-07-08' ) );
		$this->assertTrue( restwell_stay_code_open( $row, '2027-07-09' ) );
		$this->assertTrue( restwell_stay_code_open( $row, '2027-07-17' ) );
		$this->assertSame( '2027-07-09', restwell_stay_code_opens_on( $row ) );
	}

	public function test_a_staff_preview_with_no_booking_still_shows_the_code() {
		$this->assertTrue( restwell_stay_code_open( array(), '2027-07-01' ) );
	}
}
