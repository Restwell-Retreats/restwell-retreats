<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function restwell_get_csp_nonce() {
	static $nonce = null;

	if ( null === $nonce ) {
		$nonce = '';
		if ( restwell_csp_report_only_enabled() ) {
			$nonce = rtrim( strtr( base64_encode( random_bytes( 18 ) ), '+/', '-_' ), '=' );
		}
	}

	return $nonce;
}

function restwell_csp_script_nonce_attr() {
	$nonce = restwell_get_csp_nonce();
	if ( '' === $nonce ) {
		return '';
	}
	return ' nonce="' . esc_attr( $nonce ) . '"';
}

function restwell_csp_report_only_enabled() {
	if ( is_admin() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return false;
	}
	return (bool) apply_filters( 'restwell_enable_csp_report_only', true );
}

function restwell_build_csp_directives() {
	$nonce = restwell_get_csp_nonce();
	$script_src = array(
		"'self'",
		'https://www.googletagmanager.com',
		'https://tracker.metricool.com',
		// TikTok Pixel, consent-gated.
		'https://analytics.tiktok.com',
		// Meta Pixel, consent-gated.
		'https://connect.facebook.net',
		// Ahrefs Web Analytics, cookieless.
		'https://analytics.ahrefs.com',
	);
	if ( '' !== $nonce ) {
		$script_src[] = "'nonce-" . $nonce . "'";
	}

	$connect_src = array(
		"'self'",
		'https://www.google-analytics.com',
		'https://analytics.google.com',
		'https://region1.google-analytics.com',
		'https://www.googletagmanager.com',
		'https://tracker.metricool.com',
		'https://analytics.tiktok.com',
		'https://analytics-ipv6.tiktokw.us',
		// Meta Pixel config and the PageView beacon (www.facebook.com/tr).
		'https://connect.facebook.net',
		'https://www.facebook.com',
		'https://analytics.ahrefs.com',
	);

	$directives = array(
		"default-src 'self'",
		'script-src ' . implode( ' ', $script_src ),
		"style-src 'self' 'unsafe-inline'",
		"img-src 'self' data: https:",
		"font-src 'self' data:",
		'connect-src ' . implode( ' ', $connect_src ),
		"frame-ancestors 'none'",
		"base-uri 'self'",
		"form-action 'self'",
		'object-src \'none\'',
	);

	$report_uri = apply_filters( 'restwell_csp_report_uri', '' );
	if ( is_string( $report_uri ) && '' !== trim( $report_uri ) ) {
		$directives[] = 'report-uri ' . esc_url_raw( trim( $report_uri ) );
	}

	return (array) apply_filters( 'restwell_csp_directives', $directives );
}

function restwell_csp_enforce_allowed() {
	if ( ! is_ssl() ) {
		return false;
	}
	if ( function_exists( 'restwell_is_production_environment' ) && ! restwell_is_production_environment() ) {
		return false;
	}
	return (bool) apply_filters( 'restwell_enable_csp_enforce', false );
}

/** Enforces only when restwell_enable_csp_enforce is true on production HTTPS; local HTTP sends no CSP. */
function restwell_send_content_security_policy() {
	if ( ! is_ssl() || ! restwell_csp_report_only_enabled() ) {
		return;
	}

	// Called for its side effect: creates the nonce before the directives are built.
	restwell_get_csp_nonce();

	$value       = implode( '; ', restwell_build_csp_directives() );
	$header_name = restwell_csp_enforce_allowed()
		? 'Content-Security-Policy'
		: 'Content-Security-Policy-Report-Only';

	header( $header_name . ': ' . $value );
}
add_action( 'send_headers', 'restwell_send_content_security_policy', 11 );
