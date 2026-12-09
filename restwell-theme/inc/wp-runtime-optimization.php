<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function restwell_disable_emoji_scripts() {
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	remove_action( 'admin_print_styles', 'print_emoji_styles' );
	remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
	remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
	remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );
}
add_action( 'init', 'restwell_disable_emoji_scripts', 1 );

// Core's speculationrules script trips the CSP script-src-elem report.
function restwell_disable_speculation_rules() {
	add_filter( 'wp_speculation_rules_configuration', '__return_null' );
}
add_action( 'init', 'restwell_disable_speculation_rules', 1 );

function restwell_remove_version_generator() {
	remove_action( 'wp_head', 'wp_generator' );
}
add_action( 'init', 'restwell_remove_version_generator', 1 );
