<?php
/**
 * Template redirect handlers (301 consolidations, canonical host, legacy slugs).
 *
 * @package Restwell_Retreats
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function restwell_redirect_contact_to_enquire() {
	if ( is_admin() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return;
	}

	$target = restwell_nav_resolve_page_url( 'enquire' );

	if ( is_page( 'contact' ) ) {
		wp_safe_redirect( $target, 301 );
		exit;
	}

	// When no WP page exists, /contact/ may 404 — still consolidate to enquire.
	global $wp;
	if ( is_404() && isset( $wp->request ) && is_string( $wp->request ) && preg_match( '#^contact/?$#', $wp->request ) ) {
		wp_safe_redirect( $target, 301 );
		exit;
	}
}
add_action( 'template_redirect', 'restwell_redirect_contact_to_enquire', 20 );

function restwell_redirect_legacy_carers_guide_slug() {
	if ( is_admin() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return;
	}
	global $wp;
	if ( ! isset( $wp->request ) || ! is_string( $wp->request ) ) {
		return;
	}
	if ( preg_match( '#^carers-holiday-respite-funding/?$#', $wp->request ) ) {
		wp_safe_redirect( home_url( '/carers-respite-holiday-guide/' ), 301 );
		exit;
	}
}
add_action( 'template_redirect', 'restwell_redirect_legacy_carers_guide_slug', 21 );

/** The guest area was called the guest guide until December 2026. Returns where an old address should go, or ''. */
function restwell_your_stay_redirect_target( string $path ): string {
	return 'guest-guide' === trim( $path, '/' ) ? '/your-stay/' : '';
}

// Only on a 404, so the page still loads on a site where it has not been renamed yet. The query string is kept.
function restwell_redirect_guest_guide_to_your_stay() {
	if ( is_admin() || ! is_404() ) {
		return;
	}
	global $wp;
	$target = restwell_your_stay_redirect_target( isset( $wp->request ) && is_string( $wp->request ) ? $wp->request : '' );
	if ( '' === $target ) {
		return;
	}
	$query = isset( $_SERVER['QUERY_STRING'] ) ? sanitize_text_field( wp_unslash( $_SERVER['QUERY_STRING'] ) ) : '';
	wp_safe_redirect( home_url( $target ) . ( '' === $query ? '' : '?' . $query ), 301 );
	exit;
}
add_action( 'template_redirect', 'restwell_redirect_guest_guide_to_your_stay', 23 );

// Folded guides 301 to the section now holding the advice. Only on a 404, so a republished guide still shows.
function restwell_folded_guide_redirects() {
	return array(
		'commissioner-checklist-accessible-respite-stay' => '/optional-care/#for-professionals',
		'holiday-backup-plan-care-worker-change'         => '/optional-care/#faq',
	);
}

function restwell_redirect_folded_guides() {
	if ( is_admin() || ! is_404() ) {
		return;
	}
	global $wp;
	$path = isset( $wp->request ) && is_string( $wp->request ) ? trim( $wp->request, '/' ) : '';
	$map  = restwell_folded_guide_redirects();
	if ( isset( $map[ $path ] ) ) {
		wp_safe_redirect( home_url( $map[ $path ] ), 301 );
		exit;
	}
}
add_action( 'template_redirect', 'restwell_redirect_folded_guides', 22 );

// ?page_id=3 is orphaned sample content still linked from the database.
function restwell_redirect_page_id_orphan() {
	if ( is_admin() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return;
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$pid = isset( $_GET['page_id'] ) ? absint( $_GET['page_id'] ) : 0;
	if ( 3 === $pid ) {
		wp_safe_redirect( home_url( '/' ), 301 );
		exit;
	}
}
add_action( 'template_redirect', 'restwell_redirect_page_id_orphan', 5 );

function restwell_redirect_accessible_beaches_old_slug() {
	if ( is_admin() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return;
	}
	global $wp;
	if ( ! isset( $wp->request ) || ! is_string( $wp->request ) ) {
		return;
	}
	if ( preg_match( '#^accessible-beaches-kent-coast/?$#', $wp->request ) ) {
		wp_safe_redirect( home_url( '/accessible-beaches-coastal-walks-kent/' ), 301 );
		exit;
	}
}
add_action( 'template_redirect', 'restwell_redirect_accessible_beaches_old_slug', 22 );

function restwell_redirect_resources_to_funding() {
	if ( is_admin() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return;
	}
	global $wp;
	if ( ! isset( $wp->request ) || ! is_string( $wp->request ) ) {
		return;
	}
	if ( ! preg_match( '#^resources/?$#', $wp->request ) ) {
		return;
	}
	$target = function_exists( 'restwell_get_page_by_nav_slug' )
		? restwell_get_page_by_nav_slug( 'funding-and-support' )
		: get_page_by_path( 'funding-and-support', OBJECT, 'page' );
	if ( ! ( $target instanceof WP_Post ) || 'resources' === $target->post_name ) {
		return;
	}
	$permalink = get_permalink( $target );
	if ( $permalink ) {
		wp_safe_redirect( $permalink, 301 );
		exit;
	}
}
add_action( 'template_redirect', 'restwell_redirect_resources_to_funding', 20 );

function restwell_redirect_news_to_blog() {
	if ( is_admin() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return;
	}
	global $wp;
	if ( ! isset( $wp->request ) || ! is_string( $wp->request ) ) {
		return;
	}
	if ( ! preg_match( '#^news/?$#', $wp->request ) ) {
		return;
	}
	if ( get_page_by_path( 'news', OBJECT, 'page' ) instanceof WP_Post ) {
		return;
	}
	$blog_id = (int) get_option( 'page_for_posts', 0 );
	if ( $blog_id < 1 ) {
		return;
	}
	$permalink = get_permalink( $blog_id );
	if ( $permalink ) {
		wp_safe_redirect( $permalink, 301 );
		exit;
	}
}
add_action( 'template_redirect', 'restwell_redirect_news_to_blog', 20 );

// PHP fallback for www vs apex and http vs https; a server-level redirect is better where the host allows it.
// Cached pages can be served before PHP runs, so the host's "Force HTTPS" setting is still needed.
function restwell_redirect_to_canonical_host() {
	if ( is_admin() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return;
	}

	$home_parts     = wp_parse_url( (string) home_url( '/' ) );
	$canonical_host = isset( $home_parts['host'] ) ? strtolower( $home_parts['host'] ) : '';
	if ( '' === $canonical_host ) {
		return;
	}
	$canonical_scheme = isset( $home_parts['scheme'] ) ? strtolower( $home_parts['scheme'] ) : 'http';

	$current_host = isset( $_SERVER['HTTP_HOST'] ) ? strtolower( sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ) ) : '';
	if ( '' === $current_host ) {
		return;
	}
	if ( preg_replace( '/^www\./', '', $canonical_host ) !== preg_replace( '/^www\./', '', $current_host ) ) {
		return;
	}

	// A proxy that ends TLS says so in X-Forwarded-Proto; trust it so https visits never loop.
	$forwarded = isset( $_SERVER['HTTP_X_FORWARDED_PROTO'] ) ? strtolower( sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_FORWARDED_PROTO'] ) ) ) : '';
	$is_https  = is_ssl() || 'https' === $forwarded;

	$wrong_host   = $current_host !== $canonical_host;
	$needs_https  = 'https' === $canonical_scheme && ! $is_https;
	if ( ! $wrong_host && ! $needs_https ) {
		return;
	}

	$scheme  = ( 'https' === $canonical_scheme || $is_https ) ? 'https' : 'http';
	$request = isset( $_SERVER['REQUEST_URI'] ) ? $_SERVER['REQUEST_URI'] : '/';
	// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	$redirect = $scheme . '://' . $canonical_host . $request;

	wp_redirect( esc_url_raw( $redirect ), 301 );
	exit;
}
add_action( 'template_redirect', 'restwell_redirect_to_canonical_host', 1 );

// Compares page IDs, not URL strings, which can differ and loop 301s.
function restwell_redirect_privacy_policy_to_configured_page() {
	if ( is_admin() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return;
	}
	$policy_page_id = (int) get_option( 'wp_page_for_privacy_policy', 0 );
	if ( $policy_page_id <= 0 ) {
		return;
	}

	if ( is_page( $policy_page_id ) ) {
		return;
	}

	$policy_permalink = get_permalink( $policy_page_id );
	if ( ! $policy_permalink ) {
		return;
	}

	global $wp;
	$is_privacy_request = is_page( 'privacy-policy' );
	if ( ! $is_privacy_request && isset( $wp->request ) && is_string( $wp->request ) ) {
		$is_privacy_request = preg_match( '#^privacy-policy/?$#', $wp->request ) === 1;
	}
	if ( ! $is_privacy_request ) {
		return;
	}

	wp_safe_redirect( $policy_permalink, 301 );
	exit;
}
add_action( 'template_redirect', 'restwell_redirect_privacy_policy_to_configured_page', 23 );

function restwell_redirect_author_archives() {
	if ( is_admin() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return;
	}
	if ( is_author() ) {
		wp_safe_redirect( home_url( '/' ), 301 );
		exit;
	}
}
add_action( 'template_redirect', 'restwell_redirect_author_archives', 22 );

// Missing static files get a real 404: redirect_canonical() would 301 them to the home page. .txt and .xml stay with WordPress (robots, llms, sitemaps).
function restwell_no_canonical_redirect_for_missing_assets( $redirect_url, $requested_url ) {
	return restwell_is_static_asset_path( (string) wp_parse_url( (string) $requested_url, PHP_URL_PATH ) ) ? false : $redirect_url;
}
add_filter( 'redirect_canonical', 'restwell_no_canonical_redirect_for_missing_assets', 10, 2 );

// The web server serves files that exist, so a file path reaching WordPress is missing.
function restwell_is_static_asset_path( $path ) {
	return (bool) preg_match( '/\.(?:css|js|mjs|map|png|jpe?g|gif|webp|avif|svg|ico|woff2?|ttf|otf|eot|mp4|webm|pdf|zip)$/i', $path );
}

// WordPress can serve a missing deep asset path as the front page with a 200.
function restwell_404_missing_static_assets() {
	$path = (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '', PHP_URL_PATH );
	if ( '' === $path || ! restwell_is_static_asset_path( $path ) ) {
		return;
	}
	global $wp_query;
	$wp_query->set_404();
	status_header( 404 );
	nocache_headers();
}
add_action( 'template_redirect', 'restwell_404_missing_static_assets', 0 );
