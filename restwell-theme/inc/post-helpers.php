<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function restwell_get_primary_category( $post_id = null ) {
	$post_id = $post_id ? absint( $post_id ) : 0;
	$cats    = $post_id ? get_the_category( $post_id ) : get_the_category();
	if ( empty( $cats ) ) {
		return '';
	}
	foreach ( $cats as $cat ) {
		if ( $cat->slug !== 'uncategorized' ) {
			return $cat->name;
		}
	}
	return '';
}

function restwell_get_primary_category_id( $post_id = null ) {
	$post_id = $post_id ? absint( $post_id ) : 0;
	$cats    = $post_id ? get_the_category( $post_id ) : get_the_category();
	if ( empty( $cats ) ) {
		return 0;
	}
	foreach ( $cats as $cat ) {
		if ( $cat->slug !== 'uncategorized' ) {
			return (int) $cat->term_id;
		}
	}
	return (int) $cats[0]->term_id;
}

/** About 200 words a minute. */
function restwell_estimate_read_time( $content ) {
	$word_count = str_word_count( wp_strip_all_tags( $content ) );
	return max( 1, (int) ceil( $word_count / 200 ) );
}

function restwell_get_blog_index_heading() {
	$posts_id = (int) get_option( 'page_for_posts', 0 );
	if ( $posts_id > 0 ) {
		$title = trim( (string) get_the_title( $posts_id ) );
		if ( $title !== '' && strcasecmp( $title, 'Blog' ) !== 0 ) {
			return $title;
		}
	}

	return __( 'Accessible travel guides for planning a break', 'restwell-retreats' );
}

function restwell_get_blog_index_lede() {
	$posts_id = (int) get_option( 'page_for_posts', 0 );
	if ( $posts_id > 0 ) {
		$excerpt = trim( (string) get_post_field( 'post_excerpt', $posts_id ) );
		if ( $excerpt !== '' ) {
			return $excerpt;
		}
	}

	return restwell_get_blog_index_excerpt_default();
}

/** Saved as the posts page's excerpt by Theme Setup on new installs. */
function restwell_get_blog_index_excerpt_default() {
	return __(
		'Our guides are written from one adapted bungalow in Whitstable. They cover Kent coast days out, paying for a break, and checking an access statement.',
		'restwell-retreats'
	);
}

/** Varies the fallback on post cards so a grid without featured images doesn't repeat one photo. */
function restwell_get_blog_fallback_pool() {
	return array(
		'stock/restwell-whitstable-coastline-panorama.webp',
		'stock/restwell-whitstable-coastal-pathway.webp',
		'stock/restwell-whitstable-marina-sunset.webp',
		'stock/restwell-whitstable-drone-aerial-view.webp',
		'stock/restwell-whitstable-beach-huts.webp',
		'stock/restwell-whitstable-sunset-pier.webp',
		'stock/restwell-whitstable-coastal-walk.webp',
		'stock/whitstable-days-out.webp',
		'stock/restwell-whitstable-beach-relaxation.webp',
	);
}

/** One distinct image per seeded guide, so posts don't share one social image. */
function restwell_get_post_image_map() {
	return array(
		'accessible-beaches-coastal-walks-kent'          => 'stock/restwell-whitstable-coastal-walk.webp',
		'direct-payment-holiday-accommodation'           => 'stock/restwell-whitstable-beach-huts-promenade-sunset.jpg',
		'revitalise-alternatives-accessible-holidays'    => 'stock/restwell-whitstable-beach-relaxation.webp',
		'how-to-choose-accessible-self-catering-holiday' => 'bungalow/LR-1-LS.jpg',
		'how-to-read-holiday-cottage-access-statement'   => 'bungalow/WR-1-LS.jpg',
		'carers-respite-holiday-guide'                   => 'stock/restwell-whitstable-sunset-pier.webp',
		'what-to-pack-accessible-self-catering-uk'       => 'bungalow/BD1-1-LS.jpg',
		'accessible-parking-whitstable-tankerton'        => 'bungalow/EX-1-LS.jpg',
		'chc-respite-holiday-accommodation-uk'           => 'stock/restwell-whitstable-beach-huts-sunset-slope.jpg',
		'hire-mobility-scooter-equipment-uk-holiday'     => 'bungalow/EQU-2-LS.jpg',
		'accessible-train-travel-whitstable-kent'        => 'stock/restwell-whitstable-drone-aerial-view.webp',
		'travel-insurance-disability-uk-self-catering'   => 'stock/restwell-whitstable-pebble-beach-groynes.jpg',
		'personal-budget-short-break-care-act'           => 'stock/restwell-whitstable-painted-beach-huts.jpg',
		'accessible-eating-out-whitstable-kent'          => 'stock/restwell-whitstable-marina-sunset.webp',
		'changing-places-toilets-kent-coast-days-out'    => 'bungalow/WR-3-LS.jpg',
		'quieter-times-whitstable-low-crowd-access'      => 'stock/restwell-whitstable-shingle-beach-sunset.jpg',
		'fatigue-friendly-whitstable-coastal-day'        => 'stock/restwell-whitstable-coastal-pathway.webp',
		'holiday-cottage-with-hoist'                     => 'bungalow/BD2-3-LS.jpg',
		'holiday-grants-for-carers'                      => 'stock/restwell-whitstable-beach-huts-pier-view.jpg',
	);
}

function restwell_get_post_fallback_image( $post_id ) {
	$map  = restwell_get_post_image_map();
	$slug = (string) get_post_field( 'post_name', $post_id );
	if ( isset( $map[ $slug ] ) ) {
		return $map[ $slug ];
	}
	$pool = restwell_get_blog_fallback_pool();
	return $pool ? $pool[ absint( $post_id ) % count( $pool ) ] : '';
}

function restwell_get_post_card_thumb( $post_id, $size ) {
	$post_id  = absint( $post_id );
	$thumb_id = (int) get_post_thumbnail_id( $post_id );
	$thumb    = $thumb_id ? get_the_post_thumbnail_url( $post_id, $size ) : '';
	$alt      = '';

	if ( $thumb_id > 0 && function_exists( 'restwell_attachment_image_alt' ) ) {
		$alt = restwell_attachment_image_alt( $thumb_id );
	}

	if ( ! $thumb && function_exists( 'restwell_theme_image_url' ) ) {
		$pick  = restwell_get_post_fallback_image( $post_id );
		$thumb = restwell_theme_image_url( $pick );
		if ( $alt === '' && function_exists( 'restwell_theme_image_alt' ) ) {
			$alt = restwell_theme_image_alt( $pick );
		}
	}

	if ( $alt === '' ) {
		$alt = get_the_title( $post_id );
	}

	return array( $thumb, $alt );
}

function restwell_first_nonempty_string( $value, $fallback ) {
	$value = trim( (string) $value );
	return $value !== '' ? $value : (string) $fallback;
}

add_filter( 'get_the_archive_title_prefix', '__return_empty_string' );

/** The visible byline and the BlogPosting author both read from here. */
function restwell_get_post_byline() {
	return array(
		'name' => (string) get_option( 'restwell_post_byline_name', 'Ellie Smith' ),
		'url'  => (string) get_option( 'restwell_post_byline_url', 'https://www.linkedin.com/in/ellie-smith-me/' ),
	);
}

/** UK format, whatever the site date setting. */
const RESTWELL_POST_DATE_FORMAT = 'j F Y';

function restwell_blog_card_meta( $category, $read_mins ) {
	echo '<p class="blog-meta blog-card__meta">';
	if ( '' !== $category ) {
		echo '<span class="blog-card__topic">' . esc_html( html_entity_decode( $category, ENT_QUOTES, 'UTF-8' ) ) . '</span>';
	}
	/* translators: %d: minutes */
	echo '<span>' . esc_html( sprintf( _n( '%d min read', '%d min read', $read_mins, 'restwell-retreats' ), $read_mins ) ) . '</span>';
	echo '</p>';
}
