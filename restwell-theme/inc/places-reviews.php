<?php
/** Google Places reviews, cached 24h; falls back to the on-page quotes. No review JSON-LD: self-serving review markup is ineligible for rich results. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const RESTWELL_PLACES_REVIEWS_CACHE_KEY = 'restwell_places_reviews_v1';
const RESTWELL_PLACES_REVIEWS_CACHE_TTL = DAY_IN_SECONDS;

function restwell_places_api_key(): string {
	return defined( 'RESTWELL_GOOGLE_PLACES_KEY' ) ? (string) constant( 'RESTWELL_GOOGLE_PLACES_KEY' ) : '';
}

function restwell_google_place_id(): string {
	$place_id = trim( (string) get_option( 'restwell_google_place_id', '' ) );
	if ( '' === $place_id && defined( 'RESTWELL_GOOGLE_PLACE_ID' ) ) {
		$place_id = trim( (string) constant( 'RESTWELL_GOOGLE_PLACE_ID' ) );
	}
	// Owner-supplied and cross-checked against the listing's g.page and Maps links.
	if ( '' === $place_id ) {
		$place_id = 'ChIJUdh5NSkz30cRxFwllyAt65I';
	}
	return $place_id;
}

function restwell_places_normalize_review( array $review ): array {
	$name = isset( $review['authorAttribution']['displayName'] )
		? sanitize_text_field( (string) $review['authorAttribution']['displayName'] )
		: '';

	$text = isset( $review['text']['text'] )
		? sanitize_textarea_field( (string) $review['text']['text'] )
		: '';

	if ( '' === $name || '' === $text ) {
		return array();
	}

	return array(
		'name'           => $name,
		'text'           => $text,
		'relative_time'  => isset( $review['relativePublishTimeDescription'] )
			? sanitize_text_field( (string) $review['relativePublishTimeDescription'] )
			: '',
		'rating'         => isset( $review['rating'] ) ? max( 1, min( 5, (int) $review['rating'] ) ) : null,
		'author_uri'     => isset( $review['authorAttribution']['uri'] ) ? esc_url_raw( (string) $review['authorAttribution']['uri'] ) : '',
	);
}

function restwell_get_google_reviews(): array {
	$cached = get_transient( RESTWELL_PLACES_REVIEWS_CACHE_KEY );
	if ( is_array( $cached ) ) {
		return $cached;
	}

	$empty = array(
		'reviews'     => array(),
		'reviews_uri' => '',
	);

	$key      = restwell_places_api_key();
	$place_id = restwell_google_place_id();

	if ( '' === $key || '' === $place_id || ! function_exists( 'wp_remote_get' ) ) {
		set_transient( RESTWELL_PLACES_REVIEWS_CACHE_KEY, $empty, 15 * MINUTE_IN_SECONDS );
		return $empty;
	}

	$response = wp_remote_get(
		'https://places.googleapis.com/v1/places/' . rawurlencode( $place_id ),
		array(
			'timeout' => 8,
			'headers' => array(
				'X-Goog-Api-Key'  => $key,
				// Keep the field mask minimal: it sets the billing class.
				'X-Goog-FieldMask' => 'reviews,googleMapsLinks.reviewsUri',
			),
		)
	);

	if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) {
		// Back off briefly so a broken key doesn't hammer the API every request.
		set_transient( RESTWELL_PLACES_REVIEWS_CACHE_KEY, $empty, 15 * MINUTE_IN_SECONDS );
		return $empty;
	}

	$body = json_decode( wp_remote_retrieve_body( $response ), true );
	if ( ! is_array( $body ) ) {
		set_transient( RESTWELL_PLACES_REVIEWS_CACHE_KEY, $empty, 15 * MINUTE_IN_SECONDS );
		return $empty;
	}

	$reviews = array();
	foreach ( (array) ( $body['reviews'] ?? array() ) as $raw_review ) {
		if ( ! is_array( $raw_review ) ) {
			continue;
		}
		$normalized = restwell_places_normalize_review( $raw_review );
		if ( $normalized ) {
			$reviews[] = $normalized;
		}
	}

	$payload = array(
		'reviews'     => $reviews,
		'reviews_uri' => isset( $body['googleMapsLinks']['reviewsUri'] )
			? esc_url_raw( (string) $body['googleMapsLinks']['reviewsUri'] )
			: '',
	);

	// Google's ToS allows caching place data up to 30 days; we take one day.
	set_transient( RESTWELL_PLACES_REVIEWS_CACHE_KEY, $payload, RESTWELL_PLACES_REVIEWS_CACHE_TTL );

	return $payload;
}
