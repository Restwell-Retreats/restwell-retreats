<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Logged-in users keep access so the block editor and who=authors queries still work. */
function restwell_rest_pre_dispatch_block_users_enumeration( $result, $server, $request ) {
	unset( $server );
	if ( ! empty( $result ) ) {
		return $result;
	}
	if ( ! $request instanceof WP_REST_Request ) {
		return $result;
	}

	if ( is_user_logged_in() ) {
		return $result;
	}

	$route = $request->get_route();
	if ( ! is_string( $route ) || $route === '' ) {
		return $result;
	}

	if ( strpos( $route, '/wp/v2/users' ) !== 0 ) {
		return $result;
	}

	if ( '/wp/v2/users/me' === $route ) {
		return $result;
	}

	return new WP_Error(
		'rest_user_cannot_view',
		__( 'Sorry, you are not allowed to list users.', 'restwell-retreats' ),
		array( 'status' => 401 )
	);
}
add_filter( 'rest_pre_dispatch', 'restwell_rest_pre_dispatch_block_users_enumeration', 10, 3 );
