<?php
/** Keeps theme assets out of LiteSpeed's JS/CSS combining: Rich Results Test and some crawlers fail to fetch its bundles. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function restwell_litespeed_theme_assets_uri_fragment() {
	$dir         = wp_normalize_path( get_template_directory() );
	$content_dir = wp_normalize_path( WP_CONTENT_DIR );
	if ( strpos( $dir, $content_dir ) === 0 ) {
		$rel = substr( $dir, strlen( $content_dir ) );
		return '/wp-content' . ( $rel ? $rel : '' ) . '/assets/';
	}
	return '/wp-content/themes/' . get_template() . '/assets/';
}

function restwell_litespeed_optimize_js_excludes( $excludes ) {
	if ( ! is_array( $excludes ) ) {
		$excludes = array_filter( array( (string) $excludes ) );
	}
	$frag = restwell_litespeed_theme_assets_uri_fragment();
	if ( $frag && ! in_array( $frag, $excludes, true ) ) {
		$excludes[] = $frag;
	}
	return $excludes;
}

function restwell_litespeed_optimize_css_excludes( $excludes ) {
	return restwell_litespeed_optimize_js_excludes( $excludes );
}

if ( defined( 'LSCWP_V' ) ) {
	add_filter( 'litespeed_optimize_js_excludes', 'restwell_litespeed_optimize_js_excludes' );
	add_filter( 'litespeed_optimize_css_excludes', 'restwell_litespeed_optimize_css_excludes' );
}
