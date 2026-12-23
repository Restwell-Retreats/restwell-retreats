<?php
/** Head tags for the private guest form: never indexed, no sharing tags, and no analytics, as the privacy policy says. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function restwell_seo_is_guest_form(): bool {
	return function_exists( 'restwell_is_guest_form_request' ) && restwell_is_guest_form_request();
}

function restwell_seo_guest_form_strip_head(): void {
	if ( ! restwell_seo_is_guest_form() ) {
		return;
	}
	header( 'X-Robots-Tag: noindex, nofollow' );
	remove_action( 'wp_head', 'restwell_output_meta_description_tag', 0 );
	remove_action( 'wp_head', 'restwell_output_canonical_and_robots', 2 );
	remove_action( 'wp_head', 'restwell_output_social_meta', 5 );
	remove_action( 'wp_head', 'restwell_output_structured_data', 10 );
	remove_action( 'wp_head', 'restwell_output_ahrefs_analytics', 20 );
	remove_action( 'wp_enqueue_scripts', 'restwell_enqueue_analytics_loader', 25 );
	remove_action( 'wp_enqueue_scripts', 'restwell_enqueue_head_analytics', 25 );
}
add_action( 'wp', 'restwell_seo_guest_form_strip_head' );

function restwell_seo_guest_form_scripts(): void {
	if ( restwell_seo_is_guest_form() ) {
		wp_dequeue_script( 'restwell-enquiry-source' );
	}
}
add_action( 'wp_enqueue_scripts', 'restwell_seo_guest_form_scripts', 30 );

function restwell_seo_guest_form_robots( array $robots ): array {
	return restwell_seo_is_guest_form() ? array(
		'noindex'  => true,
		'nofollow' => true,
	) : $robots;
}
add_filter( 'wp_robots', 'restwell_seo_guest_form_robots', 20 );

function restwell_seo_guest_form_title( array $parts ): array {
	return restwell_seo_is_guest_form() ? array(
		'title' => __( 'Who’s staying?', 'restwell-retreats' ),
		'site'  => get_bloginfo( 'name' ),
	) : $parts;
}
add_filter( 'document_title_parts', 'restwell_seo_guest_form_title', 20 );
