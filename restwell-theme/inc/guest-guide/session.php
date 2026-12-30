<?php
/**
 * Your stay: staying signed in.
 *
 * After the emailed code, the guest's device holds a signed cookie naming the
 * booking. The cookie only says who is asking: every request reads the booking
 * again, so Stop access, a cancelled stay or changed dates apply at once.
 *
 * @package Restwell_Retreats
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const RESTWELL_STAY_COOKIE = 'restwell_stay';

/** A short keyed fingerprint of the email that signed in. The email itself never goes in the cookie. */
function restwell_stay_token_who( string $email ): string {
	return substr( hash_hmac( 'sha256', 'who|' . strtolower( trim( $email ) ), wp_salt( 'auth' ) ), 0, 16 );
}

function restwell_stay_token_sign( int $booking_id, int $expires, string $who ): string {
	return hash_hmac( 'sha256', 'stay|' . $booking_id . '|' . $expires . '|' . $who, wp_salt( 'auth' ) );
}

/** "id.expires.who.signature". Holds no readable email or name. */
function restwell_stay_token_make( int $booking_id, int $expires, string $email ): string {
	$who = restwell_stay_token_who( $email );
	return $booking_id . '.' . $expires . '.' . $who . '.' . restwell_stay_token_sign( $booking_id, $expires, $who );
}

/** array( id, expires, who, signature ), or null when the token is not the right shape. */
function restwell_stay_token_parts( string $token ): ?array {
	if ( ! preg_match( '/^([1-9]\d{0,18})\.(\d{1,12})\.([a-f0-9]{16})\.([a-f0-9]{64})$/', $token, $m ) ) {
		return null;
	}
	return array( (int) $m[1], (int) $m[2], $m[3], $m[4] );
}

/** The booking ID, or 0 when the token is malformed, altered or out of date. */
function restwell_stay_token_read( string $token, int $now ): int {
	$parts = restwell_stay_token_parts( $token );
	if ( null === $parts ) {
		return 0;
	}
	list( $id, $expires, $who, $sig ) = $parts;
	if ( $expires < $now || ! hash_equals( restwell_stay_token_sign( $id, $expires, $who ), $sig ) ) {
		return 0;
	}
	return $id;
}

/**
 * True while the email that signed in is still on the booking. Correcting a mistyped address,
 * or removing an extra person, locks the old address out on its next request.
 */
function restwell_stay_token_allows( string $token, array $row ): bool {
	$parts = restwell_stay_token_parts( $token );
	if ( null === $parts ) {
		return false;
	}
	foreach ( restwell_stay_row_emails( $row ) as $email ) {
		if ( hash_equals( restwell_stay_token_who( $email ), $parts[2] ) ) {
			return true;
		}
	}
	return false;
}

/** End of check-out day in site time, so nobody is asked for a new code on the doorstep. 30 days without dates. */
function restwell_stay_cookie_expiry( array $row, int $now, string $timezone = '' ): int {
	$leave = (string) ( $row['leave_on'] ?? '' );
	if ( '' === $leave || '' === (string) ( $row['arrive_on'] ?? '' ) ) {
		return $now + 30 * DAY_IN_SECONDS;
	}
	if ( '' === $timezone ) {
		$timezone = function_exists( 'wp_timezone_string' ) ? wp_timezone_string() : 'Europe/London';
	}
	try {
		return ( new DateTimeImmutable( $leave . ' 23:59:59', new DateTimeZone( $timezone ) ) )->getTimestamp();
	} catch ( Exception $e ) {
		return $now + DAY_IN_SECONDS;
	}
}

function restwell_stay_set_cookie( string $value, int $expires ): void {
	if ( headers_sent() ) {
		return;
	}
	setcookie(
		RESTWELL_STAY_COOKIE,
		$value,
		array(
			'expires'  => $expires,
			'path'     => ( defined( 'COOKIEPATH' ) && COOKIEPATH ) ? COOKIEPATH : '/',
			'domain'   => ( defined( 'COOKIE_DOMAIN' ) && COOKIE_DOMAIN ) ? COOKIE_DOMAIN : '',
			'secure'   => is_ssl(),
			'httponly' => true,
			'samesite' => 'Lax',
		)
	);
}

function restwell_stay_sign_in( array $row, string $email ): void {
	$expires = restwell_stay_cookie_expiry( $row, time() );
	$token   = restwell_stay_token_make( (int) $row['id'], $expires, $email );
	restwell_stay_set_cookie( $token, $expires );
	$_COOKIE[ RESTWELL_STAY_COOKIE ] = $token;
	restwell_stay_current( true );
}

function restwell_stay_sign_out(): void {
	restwell_stay_set_cookie( '', time() - DAY_IN_SECONDS );
	unset( $_COOKIE[ RESTWELL_STAY_COOKIE ] );
	restwell_stay_current( true );
}

/**
 * Who is asking on this request: array( 'row' => ?array, 'stage' => string, 'preview' => bool ).
 * Staff who manage bookings get a preview with no booking behind it; ?preview_stage=deposit shows the earlier stage.
 */
function restwell_stay_current( bool $refresh = false ): array {
	static $current = null;
	if ( null !== $current && ! $refresh ) {
		return $current;
	}
	$current = array(
		'row'     => null,
		'stage'   => 'none',
		'preview' => false,
	);
	$token   = isset( $_COOKIE[ RESTWELL_STAY_COOKIE ] ) ? sanitize_text_field( wp_unslash( $_COOKIE[ RESTWELL_STAY_COOKIE ] ) ) : '';
	$id      = '' === $token ? 0 : restwell_stay_token_read( $token, time() );
	if ( $id > 0 ) {
		$row   = restwell_stay_booking( $id );
		$stage = ( $row && restwell_stay_token_allows( $token, $row ) ) ? restwell_stay_stage( $row, restwell_stay_today() ) : 'none';
		if ( 'none' !== $stage ) {
			$current['row']   = $row;
			$current['stage'] = $stage;
			return $current;
		}
	}
	if ( '' !== $token ) {
		// Stopped, finished or forged: drop the cookie so the sign-in form shows.
		restwell_stay_set_cookie( '', time() - DAY_IN_SECONDS );
	}
	if ( is_user_logged_in() && function_exists( 'restwell_crm_can_manage' ) && restwell_crm_can_manage() ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only preview switch for staff.
		$want               = isset( $_GET['preview_stage'] ) ? sanitize_key( wp_unslash( $_GET['preview_stage'] ) ) : 'paid';
		$current['stage']   = 'deposit' === $want ? 'deposit' : 'paid';
		$current['preview'] = true;
	}
	return $current;
}
