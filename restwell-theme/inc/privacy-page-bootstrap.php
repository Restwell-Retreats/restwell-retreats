<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Core leaves its Privacy Policy page as a draft, so links fall back to ?page_id= and 404 for visitors. */
function restwell_ensure_privacy_policy_page_exists() {
	if ( get_option( 'restwell_privacy_page_published_v1', '' ) === '1' ) {
		return;
	}

	$page = get_page_by_path( 'privacy-policy', OBJECT, 'page' );

	if ( $page ) {
		if ( 'publish' !== $page->post_status ) {
			wp_update_post(
				array(
					'ID'          => $page->ID,
					'post_status' => 'publish',
				)
			);
		}
		if ( (int) get_option( 'wp_page_for_privacy_policy', 0 ) !== (int) $page->ID ) {
			update_option( 'wp_page_for_privacy_policy', (int) $page->ID );
		}
		update_option( 'restwell_privacy_page_published_v1', '1' );
		return;
	}

	$inserted = wp_insert_post(
		array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => __( 'Privacy Policy', 'restwell-retreats' ),
			'post_name'    => 'privacy-policy',
			'post_content' => '',
		),
		true
	);
	if ( ! is_wp_error( $inserted ) && $inserted > 0 ) {
		update_option( 'wp_page_for_privacy_policy', (int) $inserted );
		update_option( 'restwell_privacy_page_published_v1', '1' );
	}
}
add_action( 'after_switch_theme', 'restwell_ensure_privacy_policy_page_exists' );
add_action( 'admin_init', 'restwell_ensure_privacy_policy_page_exists' );
// Also on init: Playground and staging can seed content after activation.
add_action( 'init', 'restwell_ensure_privacy_policy_page_exists', 7 );
