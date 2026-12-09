<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Without $force, only keys not yet stored are set, so edits and deliberate blanks survive. */
function restwell_merge_theme_defaults_into_post_meta( $post_id, array $defaults, $force ) {
	$post_id = (int) $post_id;
	if ( $post_id < 1 || empty( $defaults ) ) {
		return 0;
	}

	$written = 0;
	foreach ( $defaults as $key => $value ) {
		if ( $force || ! metadata_exists( 'post', $post_id, $key ) ) {
			update_post_meta( $post_id, $key, $value );
			++$written;
		}
	}

	return $written;
}

/** Uses metadata_exists(), so a deliberately saved empty string is kept. */
function restwell_post_meta_or_default( $post_id, $key, array $defaults ) {
	$post_id = (int) $post_id;
	if ( $post_id < 1 ) {
		$value = $defaults[ $key ] ?? '';
	} elseif ( metadata_exists( 'post', $post_id, $key ) ) {
		$value = get_post_meta( $post_id, $key, true );
	} else {
		$value = $defaults[ $key ] ?? '';
	}

	if ( is_string( $value ) && function_exists( 'restwell_normalize_editorial_dashes' ) ) {
		$value = restwell_normalize_editorial_dashes( $value );
	}

	return $value;
}

function restwell_post_meta_url( $post_id, $key, array $defaults ) {
	$post_id = (int) $post_id;
	$def     = trim( (string) ( $defaults[ $key ] ?? '' ) );
	if ( $post_id < 1 ) {
		$raw = $def;
	} elseif ( metadata_exists( 'post', $post_id, $key ) ) {
		$raw = trim( (string) get_post_meta( $post_id, $key, true ) );
	} else {
		$raw = $def;
	}
	if ( $raw === '' ) {
		$raw = $def;
	}
	if ( $raw === '' ) {
		return home_url( '/' );
	}
	if ( preg_match( '#^https?://#i', $raw ) ) {
		return $raw;
	}
	return home_url( $raw );
}
