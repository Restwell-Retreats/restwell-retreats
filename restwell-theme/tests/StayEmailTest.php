<?php
/**
 * Your stay: guest list status, the three emails and when the reminder goes.
 *
 * @package Restwell_Retreats
 */

use PHPUnit\Framework\TestCase;

final class StayEmailTest extends TestCase {

	private const URL = 'https://restwellretreats.co.uk/your-stay/';

	private function row( array $with = array() ): array {
		return $with + array(
			'id'              => 1,
			'name'            => 'Jane Hartley',
			'email'           => 'jane@example.com',
			'extra_emails'    => '',
			'arrive_on'       => '2027-07-16',
			'leave_on'        => '2027-07-19',
			'balance_paid_at' => null,
			'access_off_at'   => null,
			'anonymised_at'   => null,
			'paid_email_at'   => null,
			'reminder_at'     => null,
		);
	}

	private function paid( array $with = array() ): array {
		return $this->row( $with + array( 'balance_paid_at' => '2027-07-01 10:00:00', 'paid_email_at' => '2027-07-01 10:00:05' ) );
	}

	/** @dataProvider statuses */
	public function test_the_list_names_each_booking_state( array $with, string $today, string $label ) {
		$this->assertSame( $label, restwell_stay_list_status( $this->row( $with ), $today )['label'] );
	}

	public static function statuses(): array {
		return array(
			'deposit'  => array( array(), '2027-01-10', 'Deposit paid' ),
			'paid'     => array( array( 'balance_paid_at' => '2027-07-01 10:00:00' ), '2027-07-02', 'Balance paid' ),
			'stopped'  => array( array( 'access_off_at' => '2027-01-01 09:00:00' ), '2027-01-10', 'Stopped' ),
			'finished' => array( array( 'balance_paid_at' => '2027-07-01 10:00:00' ), '2027-07-20', 'Finished' ),
			'no dates' => array( array( 'arrive_on' => null, 'leave_on' => null ), '2027-01-10', 'No dates' ),
		);
	}

	public function test_an_unpaid_booking_ten_days_out_is_flagged() {
		$this->assertSame( 'Balance due soon', restwell_stay_list_status( $this->row(), '2027-07-06' )['note'] );
	}

	public function test_an_unpaid_booking_eleven_days_out_is_not_flagged() {
		$this->assertSame( '', restwell_stay_list_status( $this->row(), '2027-07-05' )['note'] );
	}

	public function test_a_paid_booking_is_never_flagged() {
		$this->assertSame( '', restwell_stay_list_status( $this->paid(), '2027-07-10' )['note'] );
	}

	/** @dataProvider reminders */
	public function test_when_the_reminder_is_due( array $row_with, string $today, bool $due ) {
		$this->assertSame( $due, restwell_stay_reminder_due( $this->paid( $row_with ), $today ) );
	}

	public static function reminders(): array {
		return array(
			'three days before'       => array( array(), '2027-07-13', true ),
			'one day before'          => array( array(), '2027-07-15', true ),
			'four days before'        => array( array(), '2027-07-12', false ),
			'arrival day'             => array( array(), '2027-07-16', false ),
			'balance not paid'        => array( array( 'balance_paid_at' => null ), '2027-07-13', false ),
			'access stopped'          => array( array( 'access_off_at' => '2027-07-10 09:00:00' ), '2027-07-13', false ),
			'already reminded'        => array( array( 'reminder_at' => '2027-07-13 08:00:00' ), '2027-07-14', false ),
			'paid email sent yesterday' => array( array( 'paid_email_at' => '2027-07-12 10:00:00' ), '2027-07-13', false ),
			'paid email four days ago' => array( array( 'paid_email_at' => '2027-07-09 10:00:00' ), '2027-07-13', true ),
		);
	}

	public function test_a_send_counts_once_the_booker_has_their_copy() {
		$this->assertSame( array( 'reminder_at' => 'NOW', 'send_failed_at' => null ), restwell_stay_send_outcome( 'reminder_at', array( true, true ), 'NOW' ) );
	}

	public function test_one_bad_extra_address_does_not_make_the_reminder_go_out_again() {
		$this->assertSame( array( 'reminder_at' => 'NOW', 'send_failed_at' => 'NOW' ), restwell_stay_send_outcome( 'reminder_at', array( true, false ), 'NOW' ) );
	}

	public function test_a_send_the_booker_never_got_is_not_recorded_as_sent() {
		$this->assertSame( array( 'send_failed_at' => 'NOW' ), restwell_stay_send_outcome( 'reminder_at', array( false, true ), 'NOW' ) );
		$this->assertSame( array( 'send_failed_at' => 'NOW' ), restwell_stay_send_outcome( 'reminder_at', array(), 'NOW' ) );
	}

	public function test_dates_read_as_a_weekday_and_day() {
		$this->assertSame( 'Friday 16 July', restwell_stay_date_label( '2027-07-16' ) );
	}

	public function test_a_missing_or_wrong_date_has_no_label() {
		$this->assertSame( '', restwell_stay_date_label( '' ) );
		$this->assertSame( '', restwell_stay_date_label( '2027-02-31' ) );
		$this->assertSame( '', restwell_stay_date_label( 'tomorrow' ) );
	}

	public function test_an_invite_without_dates_does_not_make_dates_up() {
		$mail = restwell_email_stay_invite( $this->row( array( 'arrive_on' => null, 'leave_on' => null ) ), self::URL );
		$this->assertStringContainsString( 'Your stay page is ready. It has', $mail['body'] );
	}

	public function test_the_invite_names_the_dates_and_links_to_your_stay() {
		$mail = restwell_email_stay_invite( $this->row(), self::URL );
		$this->assertSame( 'Your stay at Restwell', $mail['subject'] );
		$this->assertStringContainsString( 'Hi Jane,', $mail['body'] );
		$this->assertStringContainsString( 'from Friday 16 July to Monday 19 July', $mail['body'] );
		$this->assertStringContainsString( self::URL, $mail['body'] );
		$this->assertStringContainsString( 'Open Your stay', $mail['body'] );
		$this->assertStringContainsString( 'once your balance is paid', $mail['body'] );
	}

	public function test_the_invite_without_dates_or_a_name_still_reads_well() {
		$mail = restwell_email_stay_invite( $this->row( array( 'name' => '', 'arrive_on' => null, 'leave_on' => null ) ), self::URL );
		$this->assertStringContainsString( 'Hi,', $mail['body'] );
		$this->assertStringNotContainsString( ' from  to ', $mail['body'] );
		$this->assertStringNotContainsString( '1 January', $mail['body'] );
	}

	public function test_the_paid_email_gives_check_in_and_the_address() {
		$mail = restwell_email_stay_paid( $this->paid(), self::URL, '1 Example Road, Whitstable' );
		$this->assertSame( 'Your arrival details are ready', $mail['subject'] );
		$this->assertStringContainsString( 'Check-in is from 3pm on Friday 16 July.', $mail['body'] );
		$this->assertStringContainsString( 'The address is 1 Example Road, Whitstable.', $mail['body'] );
		$this->assertStringContainsString( 'See your arrival details', $mail['body'] );
	}

	public function test_the_paid_email_leaves_out_an_address_that_is_not_set() {
		$mail = restwell_email_stay_paid( $this->paid(), self::URL, '' );
		$this->assertStringNotContainsString( 'The address is', $mail['body'] );
	}

	public function test_the_reminder_names_the_arrival_day() {
		$mail = restwell_email_stay_reminder( $this->paid(), self::URL, '1 Example Road, Whitstable' );
		$this->assertSame( 'Your stay starts on Friday 16 July', $mail['subject'] );
		$this->assertStringContainsString( self::URL, $mail['body'] );
	}

	public function test_no_email_carries_the_key_safe_code_or_wifi_password() {
		$row = $this->paid( array( 'gg_keysafe_code' => 'SECRET-CODE', 'gg_wifi_password' => 'SECRET-WIFI' ) );
		foreach ( array( restwell_email_stay_invite( $row, self::URL ), restwell_email_stay_paid( $row, self::URL, 'x' ), restwell_email_stay_reminder( $row, self::URL, 'x' ) ) as $mail ) {
			$this->assertStringNotContainsString( 'SECRET', $mail['body'] );
		}
	}

	public function test_guest_emails_come_from_hello_and_carry_the_cc_list() {
		$mail = restwell_email_stay_invite( $this->row(), self::URL, array( 'hello@restwellretreats.co.uk' ) );
		$this->assertContains( 'From: Restwell Retreats <hello@restwellretreats.co.uk>', $mail['headers'] );
		$this->assertContains( 'Cc: hello@restwellretreats.co.uk', $mail['headers'] );
	}

	public function test_stay_emails_use_plain_punctuation() {
		foreach ( array( restwell_email_stay_invite( $this->row(), self::URL ), restwell_email_stay_paid( $this->paid(), self::URL, 'x' ), restwell_email_stay_reminder( $this->paid(), self::URL, 'x' ) ) as $mail ) {
			$text = wp_strip_all_tags( $mail['body'] );
			$this->assertStringNotContainsString( '—', $text );
			$this->assertStringNotContainsString( ' - ', $text );
		}
	}

	public function test_the_paid_email_says_when_the_code_appears_if_arrival_is_more_than_a_week_away() {
		$row  = $this->paid( array( 'arrive_on' => '2027-07-16', 'leave_on' => '2027-07-19' ) );
		$far  = restwell_email_stay_paid( $row, self::URL, 'x', array(), '2027-06-20' );
		$near = restwell_email_stay_paid( $row, self::URL, 'x', array(), '2027-07-12' );
		$this->assertStringContainsString( 'The key safe code will be there from', $far['body'] );
		$this->assertStringContainsString( '9 July', $far['body'] );
		$this->assertStringNotContainsString( 'The key safe code will be there from', $near['body'] );
		$this->assertStringContainsString( 'The key safe code, WiFi and Welcome Guide are now on your stay page.', $near['body'] );
	}

	/** @dataProvider unpaid_alert_cases */
	public function test_staff_are_told_when_a_stay_is_close_and_the_balance_is_not_marked_paid( array $with, string $today, bool $due ) {
		$row = $with + array( 'id' => 7, 'name' => 'Sam Tester', 'email' => 'guest@example.com', 'arrive_on' => '2027-07-16', 'leave_on' => '2027-07-19', 'balance_paid_at' => null, 'access_off_at' => null, 'anonymised_at' => null );
		$this->assertSame( $due, restwell_stay_unpaid_alert_due( $row, $today ) );
	}

	public static function unpaid_alert_cases(): array {
		return array(
			'four days out'      => array( array(), '2027-07-12', false ),
			'three days out'     => array( array(), '2027-07-13', true ),
			'arrival day'        => array( array(), '2027-07-16', true ),
			'after arrival'      => array( array(), '2027-07-17', false ),
			'balance marked'     => array( array( 'balance_paid_at' => '2027-07-01 10:00:00' ), '2027-07-14', false ),
			'access stopped'     => array( array( 'access_off_at' => '2027-07-01 10:00:00' ), '2027-07-14', false ),
			'no dates'           => array( array( 'arrive_on' => null, 'leave_on' => null ), '2027-07-14', false ),
		);
	}

	public function test_the_staff_alert_names_the_guest_and_never_the_code() {
		$mail = restwell_email_stay_unpaid_alert( array( 'name' => 'Sam Tester', 'arrive_on' => '2027-07-16' ), 'https://example.com/wp-admin/admin.php?page=x' );
		$this->assertStringContainsString( 'Sam Tester', $mail['subject'] );
		$this->assertStringContainsString( 'Balance paid', $mail['body'] );
		$this->assertStringContainsString( 'https://example.com/wp-admin/admin.php?page=x', $mail['body'] );
	}

	public function test_the_last_sign_in_is_kept_with_the_booking() {
		$db = (string) file_get_contents( dirname( __DIR__ ) . '/inc/crm/database.php' );
		$this->assertStringContainsString( 'last_sign_in_at datetime DEFAULT NULL,', $db );
		$this->assertStringContainsString( "define( 'RESTWELL_CRM_DB_VERSION', '3.14' );", (string) file_get_contents( dirname( __DIR__ ) . '/inc/crm/capabilities.php' ) );
		$this->assertTrue( function_exists( 'restwell_stay_mark_signed_in' ) );
		$this->assertStringContainsString( 'restwell_stay_mark_signed_in( (int) $stay_booking[\'id\'] );', (string) file_get_contents( dirname( __DIR__ ) . '/page-guest-guide.php' ) );
		$this->assertStringContainsString( "\$guest['last_sign_in_at']", (string) file_get_contents( dirname( __DIR__ ) . '/inc/guest-guide/admin-list.php' ) );
	}
}
