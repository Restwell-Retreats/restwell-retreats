<?php
/**
 * Shared helpers for public form submissions: notify address, rate limits, mail reliability.
 *
 * @package Restwell_CRM
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Always hello@ and not configurable, so mail cannot be diverted.
function restwell_get_submission_notify_email(): string {
	return 'hello@restwellretreats.co.uk';
}

// REMOTE_ADDR unless RESTWELL_TRUSTED_PROXY is defined; trust proxy headers only once the proxy overwrites them.
function restwell_form_client_ip(): string {
	if ( defined( 'RESTWELL_TRUSTED_PROXY' ) && RESTWELL_TRUSTED_PROXY ) {
		foreach ( array( 'HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR' ) as $header ) {
			if ( ! empty( $_SERVER[ $header ] ) ) {
				$forwarded = trim( explode( ',', sanitize_text_field( wp_unslash( $_SERVER[ $header ] ) ) )[0] );
				if ( '' !== $forwarded && filter_var( $forwarded, FILTER_VALIDATE_IP ) ) {
					return $forwarded;
				}
			}
		}
	}
	return isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
}

// Signed-out visitors pass: the page cache outlives their shared nonce. Signed-in users must verify.
function restwell_public_form_nonce_ok( string $nonce, string $action ): bool {
	if ( wp_verify_nonce( $nonce, $action ) ) {
		return true;
	}
	return ! is_user_logged_in();
}

function restwell_form_rate_limit_exceeded( string $bucket, int $max = 12, int $window = 3600 ): bool {
	$ip = restwell_form_client_ip();
	$key  = 'rw_rl_' . sanitize_key( $bucket ) . '_' . md5( $ip );
	$count = (int) get_transient( $key );
	if ( $count >= $max ) {
		return true;
	}
	set_transient( $key, $count + 1, $window );
	return false;
}

function restwell_wp_mail_with_retry( $to, string $subject, string $body, $headers ): bool {
	$ok = wp_mail( $to, $subject, $body, $headers );
	if ( ! $ok ) {
		$ok = wp_mail( $to, $subject, $body, $headers );
	}
	return $ok;
}

// Address only: display names in Reply-To invite header injection.
function restwell_mail_reply_to_header( string $email ): string {
	$email = sanitize_email( $email );
	if ( ! is_email( $email ) ) {
		return '';
	}
	return 'Reply-To: ' . $email;
}

function restwell_mail_staff_subject( string $kind, int $id = 0 ): string {
	$kind      = sanitize_key( $kind );
	$templates = array(
		'enquiry'               => '[Restwell] Enquiry #%d',
		'urgent_enquiry'        => '[Restwell] Urgent enquiry #%d',
		'enquiry_save_failed'   => '[Restwell] Enquiry save failed',
		'faq'                   => '[Restwell] FAQ #%d',
		'faq_save_failed'       => '[Restwell] FAQ save failed',
		'stale_enquiry'         => '[Restwell] Stale enquiry #%d',
		'urgent_stale_enquiry'  => '[Restwell] Urgent stale enquiry #%d',
	);
	if ( ! isset( $templates[ $kind ] ) ) {
		$kind = 'enquiry';
	}
	$template = $templates[ $kind ];
	if ( false === strpos( $template, '%d' ) ) {
		return $template;
	}
	return sprintf( $template, max( 0, $id ) );
}

function restwell_log_wp_mail_failed( WP_Error $error ): void {
	if ( ! defined( 'WP_DEBUG' ) || ! WP_DEBUG ) {
		return;
	}
	$data = $error->get_error_data( 'wp_mail_failed' );
	$msg  = isset( $data['phpmailer_exception_code'] ) ? (string) $data['phpmailer_exception_code'] : $error->get_error_message();
	// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
	error_log( '[Restwell] wp_mail_failed: ' . $msg );
}
add_action( 'wp_mail_failed', 'restwell_log_wp_mail_failed' );

function restwell_validate_submission_phone( string $raw ): array {
	$phone = sanitize_text_field( $raw );

	if ( '' === trim( $phone ) ) {
		return array(
			'phone' => '',
			'error' => __( 'Please add your phone number so we can call you back.', 'restwell-retreats' ),
		);
	}

	if ( ! preg_match( '/^[\d\s+\-\(\)\.]+$/', $phone ) ) {
		return array(
			'phone' => $phone,
			'error' => __( 'Please enter a valid phone number (digits, spaces, +, -, and brackets only).', 'restwell-retreats' ),
		);
	}

	$digits = preg_replace( '/\D/', '', $phone );
	if ( strlen( $digits ) < 7 ) {
		return array(
			'phone' => $phone,
			'error' => __( 'Please enter a valid phone number with at least seven digits.', 'restwell-retreats' ),
		);
	}

	return array(
		'phone' => $phone,
		'error' => '',
	);
}

function restwell_form_timing_suspicious( string $raw ): bool {
	$raw = trim( $raw );
	if ( '' === $raw ) {
		return false;
	}
	if ( ! ctype_digit( $raw ) ) {
		return true;
	}
	$opened = (int) $raw;
	$now    = time();
	if ( $opened > $now || ( $now - $opened ) > DAY_IN_SECONDS ) {
		return true;
	}
	return ( $now - $opened ) < 2;
}
