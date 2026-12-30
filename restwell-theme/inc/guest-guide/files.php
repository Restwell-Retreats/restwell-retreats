<?php
/**
 * Your stay: sends a document's files to a signed-in guest who is allowed to open it.
 * Everyone else gets a plain 404, so a guessed or copied address reveals nothing.
 *
 * @package Restwell_Retreats
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function restwell_stay_not_found(): void {
	status_header( 404 );
	nocache_headers();
	header( 'Content-Type: text/plain; charset=utf-8' );
	header( 'X-Robots-Tag: noindex, nofollow' );
	echo 'Not found';
	exit;
}

function restwell_stay_serve_file(): void {
	if ( ! isset( $_GET['stay_file'] ) || is_admin() || ! is_page_template( 'page-guest-guide.php' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only, access-checked below.
		return;
	}
	$asked = sanitize_text_field( wp_unslash( $_GET['stay_file'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- as above.
	$parts = explode( '/', $asked );
	$doc   = 2 === count( $parts ) ? restwell_stay_doc( $parts[0] ) : null;
	$stage = restwell_stay_current()['stage'];
	if ( ! $doc || ! restwell_stay_can_open( $doc, $stage ) || ! restwell_stay_file_ok( $parts[1], (int) ( $doc['pages'] ?? 0 ) ) ) {
		restwell_stay_not_found();
	}
	$file = restwell_stay_dir( (string) $doc['dir'] ) . '/' . $parts[1];
	if ( ! is_file( $file ) ) {
		restwell_stay_not_found();
	}
	$types = array(
		'jpg'  => 'image/jpeg',
		'json' => 'application/json; charset=utf-8',
		'pdf'  => 'application/pdf',
	);
	$ext   = (string) pathinfo( $file, PATHINFO_EXTENSION );
	while ( ob_get_level() > 0 ) {
		ob_end_clean();
	}
	status_header( 200 );
	// Never stored: on a shared computer, signing out must leave nothing that opens from the browser's cache.
	// The reader keeps the pages it has loaded in memory, so turning back and forth does not fetch them again.
	header( 'Cache-Control: no-store, private' );
	header( 'X-Robots-Tag: noindex, nofollow' );
	header( 'X-Content-Type-Options: nosniff' );
	header( 'Content-Type: ' . $types[ $ext ] );
	header( 'Content-Length: ' . (string) filesize( $file ) );
	if ( 'pdf' === $ext ) {
		header( 'Content-Disposition: inline; filename="' . restwell_stay_pdf_name( $doc ) . '"' );
	}
	do_action( 'litespeed_control_set_nocache', 'your stay document' );
	readfile( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile -- streaming a private file after the access check.
	exit;
}
add_action( 'template_redirect', 'restwell_stay_serve_file', 3 );
