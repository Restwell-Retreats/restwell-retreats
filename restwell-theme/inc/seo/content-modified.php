<?php
/**
 * When a page's words last really changed.
 *
 * Copy migrations write page-content meta without touching the page, so WordPress's
 * modified date goes stale. This stamps a page when a visible field changes; the
 * sitemap, Open Graph and JSON-LD use the later of that stamp and WordPress's date.
 * Posts keep WordPress's date, since their words live in the post body.
 *
 * @package Restwell_Retreats
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const RESTWELL_CONTENT_MODIFIED_META = '_restwell_content_modified';

// Underscore keys are bookkeeping, except the page template and featured image, which change what visitors see.
function restwell_content_modified_tracks_key( string $meta_key ): bool {
	if ( '' === $meta_key ) {
		return false;
	}
	if ( '_' !== $meta_key[0] ) {
		return true;
	}
	return in_array( $meta_key, array( '_wp_page_template', '_thumbnail_id' ), true );
}

function restwell_content_modified_latest_gmt( string $post_modified_gmt, string $stamped_gmt ): string {
	$valid = static function ( string $gmt ): bool {
		return 1 === preg_match( '/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $gmt ) && '0000-00-00 00:00:00' !== $gmt;
	};
	if ( ! $valid( $stamped_gmt ) ) {
		return $post_modified_gmt;
	}
	if ( ! $valid( $post_modified_gmt ) ) {
		return $stamped_gmt;
	}
	// Same fixed-width format, so string order is time order.
	return strcmp( $stamped_gmt, $post_modified_gmt ) > 0 ? $stamped_gmt : $post_modified_gmt;
}

// WordPress skips these hooks when a value is saved unchanged, so only real changes count.
function restwell_note_content_change( $meta_id, $object_id, $meta_key ): void {
	unset( $meta_id );
	static $stamped = array();

	$post_id = (int) $object_id;
	if ( $post_id < 1 || isset( $stamped[ $post_id ] ) || ! restwell_content_modified_tracks_key( (string) $meta_key ) ) {
		return;
	}
	if ( 'page' !== get_post_type( $post_id ) || 'publish' !== get_post_status( $post_id ) ) {
		return;
	}
	$stamped[ $post_id ] = true;
	update_post_meta( $post_id, RESTWELL_CONTENT_MODIFIED_META, gmdate( 'Y-m-d H:i:s' ) );
}
add_action( 'added_post_meta', 'restwell_note_content_change', 10, 3 );
add_action( 'updated_post_meta', 'restwell_note_content_change', 10, 3 );
add_action( 'deleted_post_meta', 'restwell_note_content_change', 10, 3 );

function restwell_content_modified_gmt( $post ): string {
	$post = get_post( $post );
	if ( ! $post instanceof WP_Post ) {
		return '';
	}
	if ( 'page' !== $post->post_type ) {
		return (string) $post->post_modified_gmt;
	}
	return restwell_content_modified_latest_gmt(
		(string) $post->post_modified_gmt,
		(string) get_post_meta( $post->ID, RESTWELL_CONTENT_MODIFIED_META, true )
	);
}

function restwell_content_modified_iso( $post ): string {
	$gmt = restwell_content_modified_gmt( $post );
	if ( '' === $gmt ) {
		return '';
	}
	$timestamp = strtotime( $gmt . ' UTC' );
	return false === $timestamp ? '' : wp_date( DATE_W3C, $timestamp );
}

function restwell_sitemap_entry_content_lastmod( $entry, $post ) {
	if ( is_array( $entry ) && $post instanceof WP_Post ) {
		$lastmod = restwell_content_modified_iso( $post );
		if ( '' !== $lastmod ) {
			$entry['lastmod'] = $lastmod;
		}
	}
	return $entry;
}
add_filter( 'wp_sitemaps_posts_entry', 'restwell_sitemap_entry_content_lastmod', 10, 2 );
