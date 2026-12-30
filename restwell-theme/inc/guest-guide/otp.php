<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** True when this email has a booking it can still open: its own, or one it was added to. */
function restwell_is_approved_email( $email ): bool {
	return null !== restwell_stay_booking_for_email( (string) $email );
}

/**
 * Per-email caps on top of the per-IP one: five codes an hour and ten a day. They stop someone
 * email-bombing a guest, and keep steady guessing across weeks from adding up.
 * Each call uses a slot, so call it only right before sending.
 */
function restwell_guide_otp_email_throttled( string $email, int $max = 5, int $window = HOUR_IN_SECONDS, int $day_max = 10 ): bool {
	$hash    = md5( strtolower( trim( $email ) ) );
	$key     = 'rw_otp_email_' . $hash;
	$day_key = 'rw_otp_emailday_' . $hash;
	$count   = (int) get_transient( $key );
	$today   = (int) get_transient( $day_key );
	if ( $count >= $max || $today >= $day_max ) {
		return true;
	}
	set_transient( $key, $count + 1, $window );
	set_transient( $day_key, $today + 1, DAY_IN_SECONDS );
	return false;
}

/** $bind is a random key held by the browser that asked for the code, so a code read from an inbox is no use elsewhere. */
function restwell_guide_otp_hash( string $code, string $bind = '' ): string {
	return hash_hmac( 'sha256', '' === $bind ? $code : $code . '|' . $bind, wp_salt( 'auth' ) );
}

/** Does not rate-limit: callers check both throttles first. Clears the code if mail fails. */
function restwell_send_guide_otp( $email, string $bind = '' ) {
	$code = str_pad( (string) wp_rand( 0, 999999 ), 6, '0', STR_PAD_LEFT );
	$key  = 'restwell_guide_otp_' . md5( strtolower( trim( $email ) ) );

	set_transient( $key, restwell_guide_otp_hash( $code, $bind ), 30 * MINUTE_IN_SECONDS );
	delete_transient( $key . '_fails' );

	$mail = restwell_email_otp( $email, $code );
	if ( function_exists( 'restwell_wp_mail_with_retry' ) ) {
		$sent = restwell_wp_mail_with_retry( $email, $mail['subject'], $mail['body'], $mail['headers'] );
	} else {
		$sent = wp_mail( $email, $mail['subject'], $mail['body'], $mail['headers'] );
	}

	if ( ! $sent ) {
		delete_transient( $key );
		// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- intentional ops signal for failed OTP delivery.
		error_log( 'restwell_send_guide_otp: wp_mail failed for guest guide OTP.' );
		return false;
	}

	return true;
}

function restwell_guide_otp_mail_failed_message(): string {
	return sprintf(
		/* translators: %s: phone number */
		__( "We couldn't send your code just now. Please try again in a moment, or call us on %s and we'll help.", 'restwell-retreats' ),
		(string) get_option( 'restwell_phone_number', '01622 809881' )
	);
}

/** Clears the code after five wrong tries, so guesses spread across IPs can't wear down the per-IP limit. */
function restwell_verify_guide_otp( $email, $code, string $bind = '' ) {
	$key    = 'restwell_guide_otp_' . md5( strtolower( trim( $email ) ) );
	$stored = get_transient( $key );

	if ( false === $stored ) {
		return false;
	}

	$stored     = (string) $stored;
	$code       = (string) $code;
	$code_hash  = restwell_guide_otp_hash( $code, $bind );
	$matched    = hash_equals( $stored, $code_hash );

	if ( ! $matched ) {
		$fails = (int) get_transient( $key . '_fails' ) + 1;
		if ( $fails >= 5 ) {
			delete_transient( $key );
			delete_transient( $key . '_fails' );
		} else {
			set_transient( $key . '_fails', $fails, 30 * MINUTE_IN_SECONDS );
		}
		return false;
	}

	delete_transient( $key );
	delete_transient( $key . '_fails' );
	return true;
}

function restwell_mask_guide_email( $email ) {
	$parts = explode( '@', $email, 2 );

	if ( 2 !== count( $parts ) || '' === $parts[0] ) {
		return $email;
	}

	$local   = $parts[0];
	$visible = substr( $local, 0, min( 2, strlen( $local ) ) );
	$stars   = str_repeat( '*', max( 2, strlen( $local ) - strlen( $visible ) ) );

	return $visible . $stars . '@' . $parts[1];
}

define( 'RESTWELL_GG_NONCE_ACTION', 'restwell_guest_guide_meta_save' );
define( 'RESTWELL_GG_NONCE_NAME', 'restwell_gg_nonce' );
