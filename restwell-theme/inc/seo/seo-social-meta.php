<?php
/**
 * Social meta output (Open Graph + Twitter Card).
 *
 * @package Restwell_Retreats
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Paths under assets/images/. The access statement uses the wet-room photo so shares show the kit.
function restwell_get_default_og_stock_filename_map() {
	return array(
		'home'                  => 'stock/restwell-whitstable-promenade-golden-hour.jpg',
		'our-story'             => 'bungalow/accessible-holiday-whitstable.png',
		'the-property'          => 'bungalow/GRDEN-1-LS.jpg',
		'accessibility'         => 'bungalow/WR-1-LS.jpg',
		'pricing'               => 'bungalow/LR-2-LS.jpg',
		'how-it-works'          => 'bungalow/GRDEN-4-LS.jpg',
		'who-its-for'           => 'bungalow/GRDEN-3-LS.jpg',
		'whitstable-area-guide' => 'stock/restwell-whitstable-painted-beach-huts.jpg',
		'resources'             => 'bungalow/WHIT-SEAFRONT-4-LS.jpg',
		'funding-and-support'   => 'bungalow/WHIT-SEAFRONT-4-LS.jpg',
		'optional-care'         => 'bungalow/BD2-2-LS.jpg',
		'faq'                   => 'stock/restwell-canterbury-riverside-walk.jpg',
		'enquire'               => 'stock/restwell-whitstable-beach-huts-pier-view.jpg',
		'blog'                  => 'stock/restwell-whitstable-beach-sailboats-sunset.jpg',
		'guest-guide'           => 'stock/restwell-whitstable-beach-hut-gallery.jpg',
		'your-stay'             => 'stock/restwell-whitstable-beach-hut-gallery.jpg',
		'privacy-policy'        => 'stock/restwell-whitstable-pebble-beach-groynes.jpg',
		'terms-and-conditions'  => 'stock/restwell-whitstable-shingle-beach-sunset.jpg',
		'accessibility-policy'  => 'stock/restwell-kent-nursery-hedgerow-path.jpg',
	);
}

// Share images picked in wp-admin on the live site (9 Dec 2026). Heroes keep the map above.
function restwell_get_default_share_image_filename_map() {
	return array(
		'home'                  => 'bungalow/entrance.png',
		'our-story'             => 'journey/restwell-first-guests.webp',
		'the-property'          => 'journey/guest-garden-path.jpg',
		'accessibility'         => 'bungalow/BD2-2-LS.jpg',
		'pricing'               => 'bungalow/WR-1-LS.jpg',
		'whitstable-area-guide' => 'bungalow/WHIT-SEAFRONT-2-LS.jpg',
		'faq'                   => 'stock/row-of-colorful-beach-homes-2026-03-25-01-44-35-utc.webp',
		'enquire'               => 'bungalow/accessible-holiday-whitstable.png',
		'blog'                  => 'stock/whitstable-days-out.webp',
		'guest-guide'           => 'stock/restwell-whitstable-coastline-panorama.webp',
		'your-stay'             => 'stock/restwell-whitstable-coastline-panorama.webp',
		'privacy-policy'        => 'bungalow/WHIT-SEAFRONT-4-LS.jpg',
		'terms-and-conditions'  => 'library-extras/scenery-of-the-traditional-historical-village-of-l-2026-03-20-02-02-01-utc.webp',
		'accessibility-policy'  => 'bungalow/WHIT-SEAFRONT-1-LS.jpg',
	);
}

function restwell_get_default_og_image_url_for_request( $post_id = 0 ) {
	$post_id  = absint( $post_id );
	$map      = array_merge( restwell_get_default_og_stock_filename_map(), restwell_get_default_share_image_filename_map() );
	$filename = '';

	if ( $post_id > 0 ) {
		$slug = (string) get_post_field( 'post_name', $post_id );
		if ( $slug !== '' && isset( $map[ $slug ] ) ) {
			$filename = $map[ $slug ];
		}
		$front_id = (int) get_option( 'page_on_front', 0 );
		if ( $filename === '' && $front_id > 0 && $post_id === $front_id ) {
			$filename = $map['home'];
		}
		$blog_id = (int) get_option( 'page_for_posts', 0 );
		if ( $filename === '' && $blog_id > 0 && $post_id === $blog_id ) {
			$filename = $map['blog'];
		}
	} elseif ( is_front_page() ) {
		$filename = $map['home'];
	} elseif ( is_home() ) {
		$filename = $map['blog'];
	}

	if ( $filename === '' ) {
		return '';
	}

	$rel = ltrim( $filename, '/' );
	if ( false === strpos( $filename, '/' ) ) {
		$rel = 'stock/' . $rel;
	}
	if ( ! function_exists( 'restwell_theme_image_abs_path' ) || '' === restwell_theme_image_abs_path( $rel ) ) {
		return '';
	}

	// The opt/ WebP, not the multi-MB source.
	return restwell_theme_image_url( $rel );
}

function restwell_output_social_meta() {
	if ( is_404() || is_search() || is_page_template( 'page-guest-guide.php' ) || is_page( 'sample-page' ) ) {
		return;
	}

	$pid = is_singular() ? get_queried_object_id() : 0;

	if ( $pid ) {
		$title = (string) get_post_meta( $pid, 'meta_title', true );
		if ( $title === '' ) {
			$defaults = restwell_get_seo_default_meta_for_post_id( $pid );
			$title    = $defaults['meta_title'] !== '' ? $defaults['meta_title'] : get_the_title( $pid );
		}
		// Same text as the <title> tag (which strips a trailing brand), so the two never disagree.
		$title = restwell_sanitize_seo_title_text( $title );
	} else {
		$title = restwell_get_request_level_title_fallback();
	}
	$title = restwell_trim_meta_text( $title, 60 );

	$desc = restwell_get_meta_description_for_request();
	if ( $pid ) {
		$desc = (string) get_post_meta( $pid, 'meta_description', true );
		if ( $desc === '' ) {
			$defaults = restwell_get_seo_default_meta_for_post_id( $pid );
			$desc     = $defaults['meta_description'];
		}
		if ( $desc === '' && is_singular( 'post' ) ) {
			$desc = wp_strip_all_tags( get_the_excerpt( $pid ) );
		}
	}
	if ( $desc === '' ) {
		$desc = (string) get_bloginfo( 'description' );
	}
	$desc = restwell_trim_meta_text( $desc, 160 );

	// Match the canonical so og:url is not the home page on non-singular views.
	$url = '';
	if ( function_exists( 'restwell_get_canonical_url_for_request' ) ) {
		$url = (string) restwell_get_canonical_url_for_request();
	}
	if ( $url === '' ) {
		$url = $pid ? (string) get_permalink( $pid ) : home_url( '/' );
	}
	if ( is_front_page() ) {
		$url = home_url( '/' );
	}

	// Prefer a social-sized derivative over multi-MB Media Library masters.
	$image_url           = '';
	$image_attachment_id = 0;
	$pick_social_attachment_url = static function ( $attachment_id ) {
		$attachment_id = absint( $attachment_id );
		if ( $attachment_id < 1 ) {
			return '';
		}
		$url = wp_get_attachment_image_url( $attachment_id, 'large' );
		if ( ! $url ) {
			$url = wp_get_attachment_image_url( $attachment_id, 'full' );
		}
		return is_string( $url ) ? $url : '';
	};
	if ( $pid && function_exists( 'get_page_template_slug' )
		&& 'template-accessibility.php' === (string) get_page_template_slug( $pid )
		&& function_exists( 'restwell_get_default_og_image_url_for_request' ) ) {
		$mapped = restwell_get_default_og_image_url_for_request( $pid );
		if ( $mapped !== '' ) {
			$image_url = $mapped;
		}
	}
	if ( $pid && ! $image_url ) {
		$og_img_id = absint( get_post_meta( $pid, 'og_image_id', true ) );
		if ( $og_img_id ) {
			$image_url           = $pick_social_attachment_url( $og_img_id );
			$image_attachment_id = $image_url ? $og_img_id : 0;
		}
		if ( ! $image_url ) {
			$thumb_id = get_post_thumbnail_id( $pid );
			if ( $thumb_id ) {
				$image_url           = $pick_social_attachment_url( $thumb_id );
				$image_attachment_id = $image_url ? $thumb_id : 0;
			}
		}
		// Posts without a featured image: their own mapped photo.
		if ( ! $image_url && is_singular( 'post' ) && function_exists( 'restwell_get_post_fallback_image' ) ) {
			$image_url = restwell_theme_image_url( restwell_get_post_fallback_image( $pid ) );
		}
		if ( ! $image_url ) {
			$hero_keys = function_exists( 'restwell_page_hero_meta_keys_all' )
				? restwell_page_hero_meta_keys_all()
				: array( 'hero_media_id', 'prop_hero_image_id' );
			foreach ( $hero_keys as $key ) {
				$hero_id = absint( get_post_meta( $pid, $key, true ) );
				if ( $hero_id ) {
					$candidate = $pick_social_attachment_url( $hero_id );
					if ( $candidate ) {
						$image_url           = $candidate;
						$image_attachment_id = $hero_id;
						break;
					}
				}
			}
		}
	}

	// A seeded full-size master of a known page image: use the lighter theme Opt stock instead.
	if ( $image_attachment_id > 0 && function_exists( 'restwell_get_default_og_image_url_for_request' ) ) {
		$mapped = restwell_get_default_og_image_url_for_request( $pid );
		if ( $mapped !== '' ) {
			$file       = (string) get_attached_file( $image_attachment_id );
			$mapped_path = (string) wp_parse_url( $mapped, PHP_URL_PATH );
			$map_stem   = pathinfo( $mapped_path, PATHINFO_FILENAME );
			$file_stem  = pathinfo( $file, PATHINFO_FILENAME );
			$file_stem = preg_replace( '/-(?:scaled|hero|\d{2,4}x\d{2,4})$/', '', (string) $file_stem );
			$map_stem  = preg_replace( '/-(?:scaled|hero|\d{2,4}x\d{2,4})$/', '', (string) $map_stem );
			$stems_match = ( $map_stem && $file_stem && 0 === strcasecmp( $map_stem, $file_stem ) );
			if ( ! $stems_match && $map_stem && $file_stem ) {
				// Seeded Media Library copies sometimes keep a trailing -hero.
				$stems_match = ( 0 === stripos( $file_stem, $map_stem ) ) || ( 0 === stripos( $map_stem, $file_stem ) );
			}
			if ( $stems_match ) {
				$image_url           = $mapped;
				$image_attachment_id = 0;
			}
		}
	}

	if ( ! $image_url && function_exists( 'restwell_get_default_og_image_url_for_request' ) ) {
		$mapped = restwell_get_default_og_image_url_for_request( $pid );
		if ( $mapped !== '' ) {
			$image_url = $mapped;
		}
	}

	if ( ! $image_url ) {
			 $image_url = restwell_theme_image_url( 'stock/restwell-whitstable-coastline-panorama.webp' );
	}

	$image_width  = 0;
	$image_height = 0;
	$image_alt    = '';
	if ( $image_attachment_id > 0 ) {
		$img_meta = wp_get_attachment_metadata( $image_attachment_id );
		if ( is_array( $img_meta ) ) {
			$image_width  = ! empty( $img_meta['width'] ) ? absint( $img_meta['width'] ) : 0;
			$image_height = ! empty( $img_meta['height'] ) ? absint( $img_meta['height'] ) : 0;
		}
		$image_alt = function_exists( 'restwell_attachment_image_alt' )
			? restwell_attachment_image_alt( $image_attachment_id )
			: trim( (string) get_post_meta( $image_attachment_id, '_wp_attachment_image_alt', true ) );
	}
	if ( $image_alt === '' ) {
		$image_alt = $title !== '' ? $title : (string) get_bloginfo( 'name' );
	}

	$og_type = $pid ? (string) get_post_meta( $pid, 'meta_og_type', true ) : '';
	if ( ! in_array( $og_type, array( 'website', 'article' ), true ) ) {
		$og_type = is_singular( 'post' ) ? 'article' : 'website';
	}

	echo "\n<!-- Open Graph -->\n";
	echo '<meta property="og:locale" content="en_GB">' . "\n";
	echo '<meta property="og:site_name" content="' . esc_attr( get_bloginfo( 'name' ) ) . '">' . "\n";
	echo '<meta property="og:type" content="' . esc_attr( $og_type ) . '">' . "\n";
	echo '<meta property="og:title" content="' . esc_attr( $title ) . '">' . "\n";
	if ( $desc !== '' ) {
		echo '<meta property="og:description" content="' . esc_attr( $desc ) . '">' . "\n";
	}
	echo '<meta property="og:url" content="' . esc_url( $url ) . '">' . "\n";
	if ( $image_url ) {
		echo '<meta property="og:image" content="' . esc_url( $image_url ) . '">' . "\n";
		if ( $image_width > 0 ) {
			echo '<meta property="og:image:width" content="' . esc_attr( (string) $image_width ) . '">' . "\n";
		}
		if ( $image_height > 0 ) {
			echo '<meta property="og:image:height" content="' . esc_attr( (string) $image_height ) . '">' . "\n";
		}
	}
	if ( $pid && is_front_page() ) {
		echo '<meta property="article:published_time" content="' . esc_attr( get_the_date( 'c', $pid ) ) . '">' . "\n";
		$modified = function_exists( 'restwell_content_modified_iso' ) ? restwell_content_modified_iso( $pid ) : get_the_modified_date( 'c', $pid );
		echo '<meta property="article:modified_time" content="' . esc_attr( $modified ) . '">' . "\n";
	}
	if ( is_singular( 'post' ) ) {
		$post_obj = get_post();
		if ( $post_obj ) {
			echo '<meta property="article:published_time" content="' . esc_attr( get_the_date( 'c', $post_obj ) ) . '">' . "\n";
			// The visible byline, never the login's display name.
			$byline = function_exists( 'restwell_get_post_byline' ) ? restwell_get_post_byline() : array();
			if ( ! empty( $byline['name'] ) ) {
				echo '<meta property="article:author" content="' . esc_attr( $byline['name'] ) . '">' . "\n";
			}
		}
	}

	echo "\n<!-- Twitter Card -->\n";
	echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
	echo '<meta name="twitter:title" content="' . esc_attr( $title ) . '">' . "\n";
	if ( $desc !== '' ) {
		echo '<meta name="twitter:description" content="' . esc_attr( $desc ) . '">' . "\n";
	}
	if ( $image_url ) {
		echo '<meta name="twitter:image" content="' . esc_url( $image_url ) . '">' . "\n";
		echo '<meta name="twitter:image:alt" content="' . esc_attr( wp_strip_all_tags( $image_alt ) ) . '">' . "\n";
	}
	echo "\n";
}
add_action( 'wp_head', 'restwell_output_social_meta', 5 );

// Feeds print the_author() as dc:creator; use the visible byline so the login name stays private.
function restwell_feed_author_byline( $author ) {
	if ( ! is_feed() || ! function_exists( 'restwell_get_post_byline' ) ) {
		return $author;
	}
	$byline = restwell_get_post_byline();
	return ! empty( $byline['name'] ) ? $byline['name'] : $author;
}
add_filter( 'the_author', 'restwell_feed_author_byline' );
