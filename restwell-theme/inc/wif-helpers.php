<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function restwell_wif_bullet_list( $post_id, $meta_key, array $default_bullets ) {
	$raw = get_post_meta( $post_id, $meta_key, true );
	if ( ! is_string( $raw ) || '' === trim( $raw ) ) {
		return $default_bullets;
	}
	$lines = array_filter( array_map( 'trim', explode( "\n", str_replace( "\r\n", "\n", $raw ) ) ) );
	return ! empty( $lines ) ? array_values( $lines ) : $default_bullets;
}

/** Falls back to the older detail_body field only when the main field is empty. */
function restwell_wif_persona_intro_body( $post_id, $primary_key, $legacy_key, $default ) {
	$primary = get_post_meta( $post_id, $primary_key, true );
	if ( is_string( $primary ) && '' !== trim( $primary ) ) {
		return $primary;
	}
	$legacy = get_post_meta( $post_id, $legacy_key, true );
	if ( is_string( $legacy ) && '' !== trim( $legacy ) ) {
		return $legacy;
	}
	return $default;
}

function restwell_wif_split_sentences( $text ) {
	$text = trim( $text );
	if ( '' === $text ) {
		return array();
	}
	$parts = preg_split( '/(?<=[.!?])\s+(?=[A-Z"\'])/u', $text, -1, PREG_SPLIT_NO_EMPTY );
	if ( ! is_array( $parts ) || count( $parts ) <= 1 ) {
		return array( $text );
	}
	return array_values( array_map( 'trim', $parts ) );
}

function restwell_wif_group_sentences_into_blocks( array $sentences, $per_block = 2 ) {
	if ( empty( $sentences ) ) {
		return array();
	}
	$per_block = max( 1, (int) $per_block );
	$out       = array();
	$buffer    = array();
	foreach ( $sentences as $s ) {
		$buffer[] = $s;
		if ( count( $buffer ) >= $per_block ) {
			$out[]  = implode( ' ', $buffer );
			$buffer = array();
		}
	}
	if ( ! empty( $buffer ) ) {
		$out[] = implode( ' ', $buffer );
	}
	return $out;
}

function restwell_wif_reflow_dense_paragraph( $block, $max_chars = 280 ) {
	$block = trim( $block );
	if ( '' === $block ) {
		return array();
	}
	$len = function_exists( 'mb_strlen' ) ? mb_strlen( $block ) : strlen( $block );
	if ( $len <= $max_chars ) {
		return array( $block );
	}
	$sentences = restwell_wif_split_sentences( $block );
	if ( count( $sentences ) <= 1 ) {
		return array( $block );
	}
	return restwell_wif_group_sentences_into_blocks( $sentences, 2 );
}

function restwell_wif_split_body_paragraphs( $text ) {
	if ( ! is_string( $text ) || '' === trim( $text ) ) {
		return array();
	}
	$normalized = str_replace( array( "\r\n", "\r" ), "\n", $text );
	$parts      = preg_split( '/\n\s*\n/', $normalized );
	if ( ! is_array( $parts ) ) {
		$parts = array( $text );
	}
	$parts = array_map( 'trim', $parts );
	$parts = array_filter( $parts );
	$parts = array_values( $parts );

	$out = array();
	foreach ( $parts as $part ) {
		$chunked = restwell_wif_reflow_dense_paragraph( $part );
		foreach ( $chunked as $c ) {
			$out[] = $c;
		}
	}
	return $out;
}
