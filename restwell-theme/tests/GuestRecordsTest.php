<?php

use PHPUnit\Framework\TestCase;

if ( ! function_exists( 'wp_json_encode' ) ) {
	function wp_json_encode( $data ) {
		return json_encode( $data );
	}
}
if ( ! function_exists( 'sanitize_textarea_field' ) ) {
	function sanitize_textarea_field( $text ) {
		return trim( (string) $text );
	}
}

require_once dirname( __DIR__ ) . '/inc/guest-records/countries.php';
require_once dirname( __DIR__ ) . '/inc/guest-records/crypto.php';
require_once dirname( __DIR__ ) . '/inc/guest-records/store.php';
require_once dirname( __DIR__ ) . '/inc/guest-records/policy.php';

final class GuestRecordsTest extends TestCase {

	private function guest( array $with = array() ): array {
		return $with + array(
			'name'        => 'Test Guest',
			'nationality' => 'GB',
			'id_number'   => '',
			'issued'      => '',
			'next'        => '',
		);
	}

	public function test_only_guests_the_law_names_are_asked_for_a_passport(): void {
		foreach ( array( 'GB', 'IE', 'IN', 'AU', 'ZW', 'CY', 'MZ' ) as $code ) {
			$this->assertFalse( restwell_guest_needs_passport( $code ), $code );
		}
		foreach ( array( 'FR', 'US', 'PL', 'CN', 'XX' ) as $code ) {
			$this->assertTrue( restwell_guest_needs_passport( $code ), $code );
		}
		$this->assertSame( array(), array_diff( restwell_guest_exempt_countries(), array_keys( restwell_guest_countries() ) ) );
	}

	public function test_empty_guests_go_and_unneeded_passport_details_are_dropped(): void {
		$guests = restwell_guest_clean_guests(
			array(
				$this->guest( array( 'id_number' => '123' ) ),
				$this->guest(
					array(
						'name'        => '',
						'nationality' => '',
					)
				),
				$this->guest(
					array(
						'nationality' => 'FR',
						'id_number'   => 'AB1',
						'issued'      => 'Paris',
					)
				),
			)
		);
		$this->assertCount( 2, $guests );
		$this->assertSame( '', $guests[0]['id_number'] );
		$this->assertSame( 'AB1', $guests[1]['id_number'] );
		$this->assertCount( 5, restwell_guest_clean_guests( array_fill( 0, 9, $this->guest() ) ) );
		$this->assertSame( array(), restwell_guest_clean_guests( 'not an array' ) );
	}

	public function test_missing_answers_are_named_beside_their_field(): void {
		$this->assertArrayHasKey( 'g0-name', restwell_guest_check_guests( array() ) );
		$this->assertSame( array(), restwell_guest_check_guests( array( $this->guest() ) ) );
		$this->assertSame(
			array( 'g1-id_number', 'g1-issued' ),
			array_keys( restwell_guest_check_guests( array( $this->guest(), $this->guest( array( 'nationality' => 'FR' ) ) ) ) )
		);
		$this->assertTrue( restwell_guest_needs_next( array( $this->guest( array( 'nationality' => 'FR' ) ) ) ) );
		$this->assertFalse( restwell_guest_needs_next( array( $this->guest() ) ) );
	}

	public function test_dates(): void {
		$today = '2026-12-23';
		$this->assertSame( array(), restwell_guest_check_dates( '2027-02-01', '2027-02-05', $today ) );
		$this->assertArrayHasKey( 'arrive', restwell_guest_check_dates( '2027-02-31', '2027-03-05', $today ) );
		$this->assertArrayHasKey( 'leave', restwell_guest_check_dates( '2027-02-05', '2027-02-05', $today ) );
		$this->assertArrayHasKey( 'arrive', restwell_guest_check_dates( '2036-02-01', '2036-02-05', $today ) );
	}

	public function test_kept_for_a_full_year_from_the_later_date(): void {
		$this->assertSame( '2028-02-06', restwell_guest_record_delete_on( '2027-02-05', '2027-01-01 10:00:00' ) );
		$this->assertSame( '2028-02-11', restwell_guest_record_delete_on( '2027-02-05', '2027-02-10 10:00:00' ) );
	}

	public function test_details_are_unreadable_without_the_right_key(): void {
		$key    = random_bytes( 32 );
		$stored = restwell_guest_encrypt( array( 'guests' => array( $this->guest( array( 'id_number' => 'AB1234567' ) ) ) ), $key );
		$this->assertStringNotContainsString( 'AB1234567', $stored . base64_decode( $stored ) );
		$this->assertSame( 'AB1234567', restwell_guest_decrypt( $stored, $key )['guests'][0]['id_number'] );
		$this->assertNull( restwell_guest_decrypt( $stored, random_bytes( 32 ) ) );
		$this->assertNull( restwell_guest_decrypt( 'junk', $key ) );
		$this->assertSame( '', restwell_guest_encrypt( array(), '' ), 'No key must mean no save, never a readable one.' );
	}

	public function test_policy_section_follows_the_switch(): void {
		$html = '<p>Start</p><h2>Who we share it with</h2><p>End</p>';
		update_option( 'restwell_guest_records_enabled', '0' );
		$this->assertSame( $html, restwell_guest_records_apply_policy( $html ) );
		update_option( 'restwell_guest_records_enabled', '1' );
		$on = restwell_guest_records_apply_policy( $html );
		$this->assertLessThan( strpos( $on, 'Who we share' ), strpos( $on, 'Guest records the law asks for' ) );
		$this->assertStringContainsString( 'Hotel Records', restwell_guest_records_apply_policy( '<p>Rewritten</p>' ) );
		update_option( 'restwell_guest_records_enabled', '0' );
	}
}
