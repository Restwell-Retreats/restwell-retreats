<?php
/**
 * SEO: GA4, Metricool, TikTok Pixel, Meta Pixel, Bing verification, and analytics loader enqueue.
 *
 * @package Restwell_Retreats
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function restwell_get_analytics_load_mode() {
	$mode = (string) get_option( 'restwell_analytics_load_mode', 'consent_gated' );
	$allowed = array( 'head', 'footer_deferred', 'consent_gated' );
	return in_array( $mode, $allowed, true ) ? $mode : 'consent_gated';
}

function restwell_analytics_ga4_measurement_id_sanitized() {
	$mid = (string) get_option( 'restwell_ga4_measurement_id', '' );
	$mid = preg_replace( '/[^G0-9A-Za-z\-]/', '', $mid );
	if ( $mid === '' || strpos( $mid, 'G-' ) !== 0 ) {
		return '';
	}
	return $mid;
}

function restwell_analytics_metricool_hash_sanitized() {
	$hash = (string) get_option( 'restwell_metricool_hash', '' );
	$hash = preg_replace( '/[^0-9A-Za-z]/', '', strtolower( $hash ) );
	return preg_match( '/^[a-f0-9]{32}$/i', $hash ) ? $hash : '';
}

function restwell_analytics_tiktok_pixel_id_sanitized() {
	$pixel_id = (string) get_option( 'restwell_tiktok_pixel_id', '' );
	$pixel_id = preg_replace( '/[^0-9A-Za-z]/', '', $pixel_id );
	return preg_match( '/^[0-9A-Za-z]{10,30}$/', $pixel_id ) ? $pixel_id : '';
}

function restwell_analytics_sanitize_meta_pixel_id( $pixel_id ) {
	$pixel_id = (string) preg_replace( '/\D/', '', (string) $pixel_id );
	return preg_match( '/^\d{10,20}$/', $pixel_id ) ? $pixel_id : '';
}

function restwell_analytics_meta_pixel_from_constant() {
	return defined( 'RESTWELL_META_PIXEL_ID' ) && '' !== trim( (string) constant( 'RESTWELL_META_PIXEL_ID' ) );
}

// The wp-config constant wins over SEO → Site-wide.
function restwell_analytics_meta_pixel_id_sanitized() {
	$pixel_id = restwell_analytics_meta_pixel_from_constant()
		? (string) constant( 'RESTWELL_META_PIXEL_ID' )
		: (string) get_option( 'restwell_meta_pixel_id', '' );
	return restwell_analytics_sanitize_meta_pixel_id( $pixel_id );
}

// The pixel must never load before Accept analytics, so the Head and Footer modes leave it off.
function restwell_analytics_meta_pixel_id_for_loader() {
	return 'consent_gated' === restwell_get_analytics_load_mode() ? restwell_analytics_meta_pixel_id_sanitized() : '';
}

// Ahrefs Web Analytics sets no cookies and stores nothing on the device, so it loads without the consent banner.
const RESTWELL_AHREFS_ANALYTICS_DEFAULT_KEY = 'fyAaVYq/AXItMPUy4MeeDQ';

function restwell_analytics_sanitize_ahrefs_key( $key ) {
	$key = trim( (string) $key );
	return preg_match( '#^[A-Za-z0-9+/=_-]{10,64}$#', $key ) ? $key : '';
}

// An empty saved value switches it off.
function restwell_analytics_ahrefs_key_sanitized() {
	return restwell_analytics_sanitize_ahrefs_key( get_option( 'restwell_ahrefs_analytics_key', RESTWELL_AHREFS_ANALYTICS_DEFAULT_KEY ) );
}

function restwell_output_ahrefs_analytics() {
	$key = restwell_analytics_ahrefs_key_sanitized();
	if ( is_admin() || '' === $key || ! function_exists( 'wp_print_script_tag' ) ) {
		return;
	}
	wp_print_script_tag(
		array(
			'src'      => 'https://analytics.ahrefs.com/analytics.js',
			'data-key' => $key,
			'async'    => true,
		)
	);
}
add_action( 'wp_head', 'restwell_output_ahrefs_analytics', 20 );

function restwell_analytics_use_footer_loader() {
	if ( 'head' === restwell_get_analytics_load_mode() ) {
		return false;
	}
	return restwell_analytics_ga4_measurement_id_sanitized() !== ''
		|| restwell_analytics_metricool_hash_sanitized() !== ''
		|| restwell_analytics_tiktok_pixel_id_sanitized() !== ''
		|| restwell_analytics_meta_pixel_id_for_loader() !== '';
}

function restwell_output_ga4_consent_default() {
	return;
}
add_action( 'wp_head', 'restwell_output_ga4_consent_default', 1 );

function restwell_enqueue_analytics_loader() {
	if ( is_admin() || ! restwell_analytics_use_footer_loader() ) {
		return;
	}

	$theme_uri = get_template_directory_uri();
	$use_min   = ! ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG );
	$loader_js = $use_min ? '/assets/js/analytics-loader.min.js' : '/assets/js/analytics-loader.js';
	$loader_ver = function_exists( 'restwell_theme_asset_version' )
		? restwell_theme_asset_version( $loader_js )
		: (string) wp_get_theme()->get( 'Version' );

	wp_enqueue_script(
		'restwell-analytics-loader',
		$theme_uri . $loader_js,
		array(),
		$loader_ver,
		true
	);

	$mode = restwell_get_analytics_load_mode();
	wp_localize_script(
		'restwell-analytics-loader',
		'restwellAnalytics',
		array(
			'loadMode'      => 'footer_deferred' === $mode ? 'footer_deferred' : 'consent_gated',
			'consentGated'  => ( 'consent_gated' === $mode ),
			'gaId'           => restwell_analytics_ga4_measurement_id_sanitized(),
			'metricoolHash'  => restwell_analytics_metricool_hash_sanitized(),
			'tiktokPixelId' => restwell_analytics_tiktok_pixel_id_sanitized(),
			'metaPixelId'   => restwell_analytics_meta_pixel_id_for_loader(),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'restwell_enqueue_analytics_loader', 25 );

// Head mode (below) has no Meta Pixel: it loads without consent, and the pixel never may.

function restwell_enqueue_head_analytics() {
	if ( is_admin() || restwell_analytics_use_footer_loader() ) {
		return;
	}

	$ga_id          = restwell_analytics_ga4_measurement_id_sanitized();
	$metricool_hash  = restwell_analytics_metricool_hash_sanitized();
	$tiktok_pixel_id = restwell_analytics_tiktok_pixel_id_sanitized();
	if ( $ga_id === '' && $metricool_hash === '' && $tiktok_pixel_id === '' ) {
		return;
	}

	$version = (string) wp_get_theme()->get( 'Version' );
	if ( 'consent_gated' === restwell_get_analytics_load_mode() && $ga_id !== '' ) {
		wp_enqueue_script( 'restwell-analytics-consent', get_template_directory_uri() . '/assets/js/analytics-consent.js', array(), $version, false );
	}
	wp_enqueue_script( 'restwell-analytics-head', get_template_directory_uri() . '/assets/js/analytics-head.js', array(), $version, false );
	wp_localize_script(
		'restwell-analytics-head',
		'restwellAnalytics',
		array(
			'gaId'           => $ga_id,
			'metricoolHash'  => $metricool_hash,
			'tiktokPixelId' => $tiktok_pixel_id,
		)
	);
}
add_action( 'wp_enqueue_scripts', 'restwell_enqueue_head_analytics', 25 );

function restwell_output_ga4() {
	return;
}
add_action( 'wp_head', 'restwell_output_ga4', 20 );

function restwell_output_metricool_tracker() {
	return;
}
add_action( 'wp_head', 'restwell_output_metricool_tracker', 20 );

function restwell_output_bing_verification() {
	$token = (string) get_option( 'restwell_bing_verification', '' );
	$token = preg_replace( '/[^0-9A-Za-z]/', '', $token );
	if ( $token === '' ) {
		return;
	}
	echo '<meta name="msvalidate.01" content="' . esc_attr( $token ) . '">' . "\n";
}
add_action( 'wp_head', 'restwell_output_bing_verification', 1 );
