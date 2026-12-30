<?php
/**
 * Your stay: who can see what.
 *
 * A booking is one rw_guests row. These rules read only the row and today's
 * date, so they run the same on every request and under PHPUnit.
 *
 * @package Restwell_Retreats
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** 'none', 'deposit' or 'paid'. $today is Y-m-d in site time. Check-out day is the last open day. */
function restwell_stay_stage( array $row, string $today ): string {
	if ( ! empty( $row['anonymised_at'] ) || ! empty( $row['access_off_at'] ) ) {
		return 'none';
	}
	$arrive = (string) ( $row['arrive_on'] ?? '' );
	$leave  = (string) ( $row['leave_on'] ?? '' );
	if ( '' === $arrive || '' === $leave ) {
		// Without dates nobody can tell when access should end, so arrival details stay shut.
		return 'deposit';
	}
	if ( $today > $leave ) {
		return 'none';
	}
	return empty( $row['balance_paid_at'] ) ? 'deposit' : 'paid';
}

/** How many days before arrival the key safe code appears. */
const RESTWELL_STAY_CODE_DAYS = 7;

/** The first day the key safe code shows (Y-m-d), or '' when the booking has no arrival date. */
function restwell_stay_code_opens_on( array $row ): string {
	$arrive = (string) ( $row['arrive_on'] ?? '' );
	if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $arrive ) ) {
		return '';
	}
	return gmdate( 'Y-m-d', (int) strtotime( $arrive . ' 12:00:00 UTC' ) - RESTWELL_STAY_CODE_DAYS * 86400 );
}

/**
 * The key safe code is held back until a week before arrival, however early the balance is paid.
 * Call it only for a booking already at the 'paid' stage. No arrival date means the staff preview.
 */
function restwell_stay_code_open( array $row, string $today ): bool {
	$opens = restwell_stay_code_opens_on( $row );
	return '' === $opens || $today >= $opens;
}

/** Lower-cased, valid, no repeats, at most three. Takes commas, semicolons, spaces or new lines. */
function restwell_stay_clean_emails( string $raw ): array {
	$out = array();
	foreach ( preg_split( '/[\s,;]+/', strtolower( $raw ) ) as $email ) {
		if ( '' !== $email && is_email( $email ) && ! in_array( $email, $out, true ) ) {
			$out[] = $email;
		}
	}
	return array_slice( $out, 0, 3 );
}

/** The booking email first, then the extra people added to it. */
function restwell_stay_row_emails( array $row ): array {
	$main = strtolower( trim( (string) ( $row['email'] ?? '' ) ) );
	$out  = '' === $main ? array() : array( $main );
	foreach ( restwell_stay_clean_emails( (string) ( $row['extra_emails'] ?? '' ) ) as $email ) {
		if ( ! in_array( $email, $out, true ) ) {
			$out[] = $email;
		}
	}
	return $out;
}

/** The booking this email should see: the stay happening now, else the next one, else the newest without dates. */
function restwell_stay_pick( array $rows, string $email, string $today ): ?array {
	$email = strtolower( trim( $email ) );
	$now   = null;
	$next  = null;
	$loose = null;
	foreach ( $rows as $row ) {
		$row = (array) $row;
		if ( '' === $email || ! in_array( $email, restwell_stay_row_emails( $row ), true ) || 'none' === restwell_stay_stage( $row, $today ) ) {
			continue;
		}
		$arrive = (string) ( $row['arrive_on'] ?? '' );
		if ( '' === $arrive || '' === (string) ( $row['leave_on'] ?? '' ) ) {
			if ( null === $loose || (int) $row['id'] > (int) $loose['id'] ) {
				$loose = $row;
			}
		} elseif ( $arrive <= $today ) {
			$now = $row;
		} elseif ( null === $next || $arrive < (string) $next['arrive_on'] ) {
			$next = $row;
		}
	}
	return $now ?? $next ?? $loose;
}

function restwell_stay_today(): string {
	return (string) current_time( 'Y-m-d' );
}

function restwell_stay_booking( int $id ): ?array {
	global $wpdb;
	$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE id = %d', $wpdb->prefix . RESTWELL_GUESTS_TABLE, $id ), ARRAY_A );
	return is_array( $row ) ? $row : null;
}

/** Matches the booking email or an extra; the LIKE only narrows the rows, restwell_stay_pick() decides. */
function restwell_stay_booking_for_email( string $email ): ?array {
	global $wpdb;
	$email = strtolower( trim( $email ) );
	if ( '' === $email || ! is_email( $email ) ) {
		return null;
	}
	$rows = $wpdb->get_results(
		$wpdb->prepare(
			'SELECT * FROM %i WHERE LOWER(TRIM(email)) = %s OR LOWER(extra_emails) LIKE %s',
			$wpdb->prefix . RESTWELL_GUESTS_TABLE,
			$email,
			'%' . $wpdb->esc_like( $email ) . '%'
		),
		ARRAY_A
	);
	return restwell_stay_pick( is_array( $rows ) ? $rows : array(), $email, restwell_stay_today() );
}
