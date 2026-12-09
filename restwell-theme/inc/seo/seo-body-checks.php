<?php
/**
 * SEO: checks on the text a visitor actually reads.
 *
 * A page's words live partly in its template, so the checks read the published
 * page's <main> rather than the editor fields.
 *
 * @package Restwell_Retreats
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const RESTWELL_SEO_BODY_CACHE_PREFIX = 'restwell_seo_main_';
const RESTWELL_SEO_READ_PARAM        = 'restwell_seo_read';

// The admin table must not make a request per row, so it reads the cache only.
function restwell_seo_body_fetch_allowed( ?bool $set = null ): bool {
	static $allowed = true;
	if ( null !== $set ) {
		$allowed = $set;
	}
	return $allowed;
}

function restwell_seo_main_html_from_page( string $html ): string {
	if ( preg_match( '#<main\b[^>]*>(.*)</main>#is', $html, $m ) ) {
		$html = $m[1];
	}
	return (string) preg_replace( '#<(script|style|svg|noscript|template)\b[^>]*>.*?</\1>#is', '', $html );
}

/**
 * The published page's <main>, cached until the page is saved again.
 *
 * @return string|null Null when the page can't be read.
 */
function restwell_seo_rendered_main_html( WP_Post $post ) {
	if ( 'publish' !== $post->post_status ) {
		return null;
	}
	$key    = RESTWELL_SEO_BODY_CACHE_PREFIX . $post->ID;
	$cached = get_transient( $key );
	if ( is_array( $cached ) && isset( $cached['mod'], $cached['html'] ) && $cached['mod'] === $post->post_modified_gmt ) {
		return (string) $cached['html'];
	}
	if ( ! restwell_seo_body_fetch_allowed() || ! function_exists( 'wp_remote_get' ) ) {
		return null;
	}
	$url      = add_query_arg( RESTWELL_SEO_READ_PARAM, '1', get_permalink( $post ) );
	$response = wp_remote_get(
		$url,
		array(
			'timeout'     => 10,
			'redirection' => 2,
			'headers'     => array( 'Cache-Control' => 'no-cache' ),
		)
	);
	if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
		return null;
	}
	$main = restwell_seo_main_html_from_page( (string) wp_remote_retrieve_body( $response ) );
	set_transient(
		$key,
		array(
			'mod'  => $post->post_modified_gmt,
			'html' => $main,
		),
		DAY_IN_SECONDS
	);
	return $main;
}

// The check's own reads skip LiteSpeed, so they never see a stale copy or fill the cache.
function restwell_seo_body_read_nocache() {
	if ( isset( $_GET[ RESTWELL_SEO_READ_PARAM ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		do_action( 'litespeed_control_set_nocache', 'restwell seo body check' );
		nocache_headers();
	}
}
add_action( 'template_redirect', 'restwell_seo_body_read_nocache', 0 );

function restwell_seo_body_forget( $post_id ) {
	delete_transient( RESTWELL_SEO_BODY_CACHE_PREFIX . (int) $post_id );
}
add_action( 'save_post', 'restwell_seo_body_forget' );

// Theme copy changes reach every page, so a new theme version reads them all again.
function restwell_seo_body_forget_all() {
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s", $wpdb->esc_like( '_transient_' . RESTWELL_SEO_BODY_CACHE_PREFIX ) . '%', $wpdb->esc_like( '_transient_timeout_' . RESTWELL_SEO_BODY_CACHE_PREFIX ) . '%' ) );
}
add_action( 'after_switch_theme', 'restwell_seo_body_forget_all' );
add_action( 'upgrader_process_complete', 'restwell_seo_body_forget_all' );

function restwell_seo_body_plain( string $html ): string {
	$text = html_entity_decode( wp_strip_all_tags( (string) preg_replace( '#<(br|/p|/li|/h[1-6]|/dt|/dd|/td)\b[^>]*>#i', '$0 ', $html ) ), ENT_QUOTES, 'UTF-8' );
	return trim( (string) preg_replace( '/\s+/u', ' ', $text ) );
}

/**
 * Checks on the readable text: opening paragraph, subheadings, how often the
 * keyphrase is used, photo descriptions, and whether the page has enough to read.
 */
function restwell_seo_body_checks( string $main_html, string $focus_kp, array $ignore = array( 'restwell', 'retreats' ) ): array {
	$checks = array();
	$topic  = restwell_seo_keyphrase_missing_words( '', $focus_kp, $ignore );
	$n      = count( $topic );
	// Long keyphrases read as stuffing if every word is forced in, so a third may be missing.
	$allowed = (int) floor( $n / 3 );

	// Reading text: paragraphs, list items and definition lists, not buttons or labels.
	preg_match_all( '#<(p|li|dd|blockquote)\b[^>]*>(.*?)</\1>#is', $main_html, $blocks );
	$reading = array();
	foreach ( $blocks[2] as $block ) {
		$plain = restwell_seo_body_plain( $block );
		if ( '' !== $plain ) {
			$reading[] = $plain;
		}
	}
	$reading_words = str_word_count( implode( ' ', $reading ) );
	if ( $reading_words >= 500 ) {
		$state = 'ok';
	} elseif ( $reading_words >= 300 ) {
		$state = 'info';
	} else {
		$state = 'warn';
	}
	$checks[] = array(
		'id'    => 'body_words',
		'label' => sprintf(
			/* translators: %d: number of words */
			__( 'Text to read on the page: %d words (aim for 500+; under 300 looks thin to Google)', 'restwell-retreats' ),
			$reading_words
		),
		'state' => $state,
	);

	if ( 0 === $n ) {
		return $checks;
	}

	$first = '';
	foreach ( $reading as $para ) {
		if ( str_word_count( $para ) >= 8 ) {
			$first = $para;
			break;
		}
	}
	$intro_missing = restwell_seo_keyphrase_missing_words( $first, $focus_kp, $ignore );
	$intro_ok      = count( $intro_missing ) <= $allowed;
	$checks[]      = array(
		'id'    => 'kp_intro',
		'label' => ! $intro_ok
			? sprintf(
				/* translators: %s: keyphrase words not found, comma separated. */
				__( 'Opening paragraph is missing keyphrase words: %s', 'restwell-retreats' ),
				implode( ', ', $intro_missing )
			)
			: __( 'Keyphrase in the opening paragraph', 'restwell-retreats' ),
		'state' => $intro_ok ? 'ok' : 'warn',
	);

	preg_match_all( '#<h[23]\b[^>]*>(.*?)</h[23]>#is', $main_html, $heads );
	$best = null;
	foreach ( $heads[1] as $head ) {
		$miss = restwell_seo_keyphrase_missing_words( restwell_seo_body_plain( $head ), $focus_kp, $ignore );
		if ( null === $best || count( $miss ) < count( $best ) ) {
			$best = $miss;
		}
	}
	$sub_ok   = null !== $best && count( $best ) <= $allowed;
	$checks[] = array(
		'id'    => 'kp_subheading',
		'label' => $sub_ok
			? __( 'A subheading uses the keyphrase', 'restwell-retreats' )
			: __( 'No subheading (h2/h3) uses most of the keyphrase', 'restwell-retreats' ),
		'state' => $sub_ok ? 'ok' : 'warn',
	);

	// Sentences that carry the keyphrase's words, in any order.
	$uses = 0;
	foreach ( preg_split( '/(?<=[.!?])\s+/u', implode( ' ', $reading ) ) as $sentence ) {
		if ( count( restwell_seo_keyphrase_missing_words( $sentence, $focus_kp, $ignore ) ) <= $allowed ) {
			++$uses;
		}
	}
	$checks[] = array(
		'id'    => 'kp_body',
		'label' => sprintf(
			/* translators: %d: number of sentences */
			_n( 'Keyphrase used in %d sentence of the text (aim for 2–4, written naturally)', 'Keyphrase used in %d sentences of the text (aim for 2–4, written naturally)', $uses, 'restwell-retreats' ),
			$uses
		),
		'state' => $uses >= 2 ? 'ok' : ( 1 === $uses ? 'info' : 'warn' ),
	);

	// Photo descriptions must describe the photo, so this is only a hint.
	preg_match_all( '#<img\b[^>]*\balt="([^"]+)"#i', $main_html, $alts );
	$alt_hit = false;
	foreach ( $alts[1] as $alt ) {
		if ( count( restwell_seo_keyphrase_missing_words( html_entity_decode( $alt, ENT_QUOTES, 'UTF-8' ), $focus_kp, $ignore ) ) <= max( 1, $n - 2 ) ) {
			$alt_hit = true;
			break;
		}
	}
	if ( $alts[1] ) {
		$checks[] = array(
			'id'    => 'kp_alt',
			'label' => $alt_hit
				? __( 'A photo description touches on the keyphrase', 'restwell-retreats' )
				: __( 'Tip: no photo description touches on the keyphrase (only add it where it truly describes the photo)', 'restwell-retreats' ),
			'state' => $alt_hit ? 'ok' : 'info',
		);
	}

	return $checks;
}

// Keep the admin table's cached readings fresh: daily, and shortly after a page is saved.
function restwell_seo_body_warm( $post_id = 0 ) {
	$posts = $post_id ? array( get_post( (int) $post_id ) ) : get_pages( array( 'post_status' => 'publish' ) );
	foreach ( array_filter( $posts ) as $post ) {
		restwell_seo_rendered_main_html( $post );
	}
}
add_action( 'restwell_seo_body_warm', 'restwell_seo_body_warm' );

function restwell_seo_body_schedule() {
	if ( ! wp_next_scheduled( 'restwell_seo_body_warm' ) ) {
		wp_schedule_event( time() + 300, 'daily', 'restwell_seo_body_warm' );
	}
}
add_action( 'init', 'restwell_seo_body_schedule' );

function restwell_seo_body_warm_after_save( $post_id, $post ) {
	if ( $post instanceof WP_Post && 'publish' === $post->post_status && in_array( $post->post_type, array( 'page', 'post' ), true ) && ! wp_is_post_revision( $post_id ) ) {
		wp_schedule_single_event( time() + 30, 'restwell_seo_body_warm', array( (int) $post_id ) );
	}
}
add_action( 'save_post', 'restwell_seo_body_warm_after_save', 20, 2 );
