<?php
/**
 * Your stay: what the page shows at each stage. Arrival secrets must not exist in the page before the balance is paid.
 *
 * @package Restwell_Retreats
 */

use PHPUnit\Framework\TestCase;

final class StayPageTest extends TestCase {

	private function fields(): array {
		return array(
			'keysafe'       => 'SECRET-CODE',
			'keysafe_where' => 'SECRET-PLACE by the door',
			'wifi_name'     => 'SECRET-NETWORK',
			'wifi_pass'     => 'SECRET-WIFI',
			'address'       => "1 Example Road\nWhitstable",
			'w3w'           => '///one.two.three',
			'parking'       => 'Two spaces on the private drive',
		);
	}

	private function row(): array {
		return array( 'name' => 'Sam Tester', 'arrive_on' => '2027-07-16', 'leave_on' => '2027-07-19' );
	}

	private function html( string $stage ): string {
		return implode( '|', array_map( static fn( $r ) => $r['label'] . ':' . $r['html'], restwell_stay_arrival_rows( $this->fields(), $this->row(), $stage ) ) );
	}

	public function test_before_the_balance_no_arrival_secret_is_in_the_page() {
		$this->assertStringNotContainsString( 'SECRET', $this->html( 'deposit' ) );
	}

	public function test_after_the_balance_the_code_and_wifi_are_shown() {
		$html = $this->html( 'paid' );
		foreach ( array( 'SECRET-CODE', 'SECRET-PLACE', 'SECRET-NETWORK', 'SECRET-WIFI' ) as $secret ) {
			$this->assertStringContainsString( $secret, $html );
		}
	}

	public function test_a_signed_out_visitor_gets_no_rows_at_all() {
		$this->assertSame( array(), restwell_stay_arrival_rows( $this->fields(), $this->row(), 'none' ) );
	}

	/** @dataProvider stages */
	public function test_both_stages_show_the_address_times_and_parking( string $stage ) {
		$html = $this->html( $stage );
		$this->assertStringContainsString( '1 Example Road, Whitstable', $html );
		$this->assertStringContainsString( 'From 3pm on Friday 16 July', $html );
		$this->assertStringContainsString( 'By 11am on Monday 19 July', $html );
		$this->assertStringContainsString( 'Two spaces on the private drive', $html );
		$this->assertStringContainsString( 'https://what3words.com/one.two.three', $html );
	}

	public static function stages(): array {
		return array( array( 'deposit' ), array( 'paid' ) );
	}

	public function test_the_code_and_wifi_come_first_once_paid() {
		$labels = array_column( restwell_stay_arrival_rows( $this->fields(), $this->row(), 'paid' ), 'label' );
		$this->assertSame( array( 'Key safe code', 'WiFi', 'Check-in', 'Check-out', 'Address', 'what3words', 'Parking' ), $labels );
	}

	public function test_empty_fields_leave_their_rows_out() {
		$labels = array_column( restwell_stay_arrival_rows( array(), $this->row(), 'paid' ), 'label' );
		$this->assertSame( array( 'Check-in', 'Check-out' ), $labels );
	}

	public function test_typed_markup_is_escaped() {
		$rows = restwell_stay_arrival_rows( array( 'parking' => '<b>Drive</b>' ), $this->row(), 'deposit' );
		$this->assertStringContainsString( '&lt;b&gt;', implode( '', array_column( $rows, 'html' ) ) );
	}

	public function test_the_hero_line_names_the_guest_and_dates() {
		$this->assertSame( 'Sam, you’re staying from Friday 16 July to Monday 19 July 2027.', restwell_stay_hero_line( $this->row() ) );
		$this->assertSame( 'You’re staying from Friday 16 July to Monday 19 July 2027.', restwell_stay_hero_line( array( 'name' => '' ) + $this->row() ) );
		$this->assertSame( 'Everything for your stay at Restwell.', restwell_stay_hero_line( array( 'name' => 'Sam', 'arrive_on' => null, 'leave_on' => null ) ) );
	}

	public function test_the_first_document_open_is_the_featured_one_the_guest_can_open() {
		$docs = array(
			array( 'id' => 'welcome', 'featured' => true, 'open' => false ),
			array( 'id' => 'house-rules', 'featured' => false, 'open' => true ),
			array( 'id' => 'dog-policy', 'featured' => false, 'open' => true ),
		);
		$this->assertSame( 'house-rules', restwell_stay_first_doc( $docs ) );
		$docs[0]['open'] = true;
		$this->assertSame( 'welcome', restwell_stay_first_doc( $docs ) );
		$this->assertSame( '', restwell_stay_first_doc( array() ) );
	}

	public function test_a_paid_guest_more_than_a_week_out_sees_when_the_code_will_appear_not_the_code() {
		$rows = restwell_stay_arrival_rows( $this->fields(), $this->row(), 'paid', '2027-07-01' );
		$html = implode( '|', array_column( $rows, 'html' ) );
		$this->assertStringNotContainsString( $this->fields()['keysafe'], $html );
		$this->assertContains( 'Key safe code', array_column( $rows, 'label' ) );
		$this->assertStringContainsString( '9 July', $html );
		$this->assertContains( 'WiFi', array_column( $rows, 'label' ) );
	}

	public function test_a_paid_guest_in_the_last_week_sees_the_code() {
		$html = implode( '|', array_column( restwell_stay_arrival_rows( $this->fields(), $this->row(), 'paid', '2027-07-09' ), 'html' ) );
		$this->assertStringContainsString( $this->fields()['keysafe'], $html );
	}
}
