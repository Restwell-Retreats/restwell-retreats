<?php
/** Theme-carried hardening, so it doesn't depend on a must-use plugin outside the theme zip. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// File editors stay off outside local and development, so a stolen admin login can't edit PHP.
if ( ! defined( 'DISALLOW_FILE_EDIT' ) && ! in_array( function_exists( 'wp_get_environment_type' ) ? wp_get_environment_type() : 'production', array( 'local', 'development' ), true ) ) {
	define( 'DISALLOW_FILE_EDIT', true );
}

/** ?author=1 redirects to /author/{login}/, which hands out the admin login name. */
function restwell_block_author_enumeration( $query_vars ) {
	if ( is_admin() || ! is_array( $query_vars ) ) {
		return $query_vars;
	}
	if ( isset( $query_vars['author'] ) || isset( $query_vars['author_name'] ) ) {
		return array( 'error' => '404' );
	}
	return $query_vars;
}
add_filter( 'request', 'restwell_block_author_enumeration' );

function restwell_oembed_hide_author( $data ) {
	if ( is_array( $data ) ) {
		unset( $data['author_name'], $data['author_url'] );
	}
	return $data;
}
add_filter( 'oembed_response_data', 'restwell_oembed_hide_author' );

add_filter( 'the_generator', '__return_empty_string' );

// XML-RPC is off in functions.php; also stop advertising the endpoint.
add_filter( 'xmlrpc_methods', '__return_empty_array' );
remove_action( 'wp_head', 'rsd_link' );
remove_action( 'wp_head', 'wlwmanifest_link' );

function restwell_remove_pingback_header( $headers ) {
	unset( $headers['X-Pingback'] );
	return $headers;
}
add_filter( 'wp_headers', 'restwell_remove_pingback_header' );

function restwell_login_fail_key() {
	$ip = function_exists( 'restwell_form_client_ip' )
		? restwell_form_client_ip()
		: ( isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown' );
	return 'restwell_login_fail_' . md5( $ip );
}

/** Runs after the password check, so a locked-out connection is refused even with the right password. */
function restwell_login_throttle( $user ) {
	if ( (int) get_transient( restwell_login_fail_key() ) >= 10 ) {
		return new WP_Error( 'restwell_login_locked', __( 'Too many failed logins from your connection. Wait 15 minutes, then try again.', 'restwell-retreats' ) );
	}
	return $user;
}
add_filter( 'authenticate', 'restwell_login_throttle', 30 );

function restwell_login_count_failure() {
	$key = restwell_login_fail_key();
	set_transient( $key, (int) get_transient( $key ) + 1, 15 * MINUTE_IN_SECONDS );
}
add_action( 'wp_login_failed', 'restwell_login_count_failure' );

function restwell_login_clear_failures() {
	delete_transient( restwell_login_fail_key() );
}
add_action( 'wp_login', 'restwell_login_clear_failures' );

/** One error for every failure, so the form doesn't confirm which usernames exist. */
function restwell_generic_login_error( $message ) {
	if ( false !== strpos( (string) $message, __( 'Too many failed logins', 'restwell-retreats' ) ) ) {
		return $message;
	}
	return esc_html__( 'Those login details didn’t work. Check them and try again.', 'restwell-retreats' );
}
add_filter( 'login_errors', 'restwell_generic_login_error' );
