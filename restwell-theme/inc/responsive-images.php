<?php
/** Templates print most images by URL, which skips WordPress's srcset; this adds it back, keeping any explicit sizes. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function restwell_image_file_width( $path ) {
	static $cache = array();
	if ( ! isset( $cache[ $path ] ) ) {
		$size           = is_readable( $path ) ? wp_getimagesize( $path ) : false;
		$cache[ $path ] = $size ? (int) $size[0] : 0;
	}
	return $cache[ $path ];
}

function restwell_theme_image_srcset( $url ) {
	$base_uri = get_template_directory_uri() . '/assets/images/';
	$path     = (string) wp_parse_url( $url, PHP_URL_PATH );
	$base     = (string) wp_parse_url( $base_uri, PHP_URL_PATH );
	if ( '' === $path || 0 !== strpos( $path, $base ) || ! preg_match( '#/opt/([^/]+)\.webp$#', $path, $m ) ) {
		return '';
	}
	$rel  = substr( $path, strlen( $base ) );
	$file = get_template_directory() . '/assets/images/' . $rel;
	$dir  = dirname( $file );
	$stem = preg_replace( '/-\d+w$/', '', $m[1] );

	$candidates = array();
	$opt_file   = $dir . '/' . $stem . '.webp';
	$opt_width  = restwell_image_file_width( $opt_file );
	if ( $opt_width > 0 ) {
		$candidates[ $opt_width ] = $base_uri . dirname( $rel ) . '/' . $stem . '.webp';
	}
	foreach ( (array) glob( $dir . '/' . $stem . '-*w.webp' ) as $variant ) {
		// The glob also matches sibling crops with a different aspect ratio; keep only this image's own widths.
		if ( preg_match( '/^' . preg_quote( $stem, '/' ) . '-(\d+)w\.webp$/', basename( $variant ), $vm ) ) {
			$w = restwell_image_file_width( $variant );
			if ( $w > 0 ) {
				$candidates[ $w ] = $base_uri . dirname( $rel ) . '/' . basename( $variant );
			}
		}
	}
	if ( count( $candidates ) < 2 ) {
		return '';
	}
	ksort( $candidates );
	$parts = array();
	foreach ( $candidates as $w => $src ) {
		$parts[] = esc_url( $src ) . ' ' . $w . 'w';
	}
	return implode( ', ', $parts );
}

function restwell_attachment_id_from_url( $url ) {
	static $cache = array();
	if ( isset( $cache[ $url ] ) ) {
		return $cache[ $url ];
	}
	$uploads = wp_get_upload_dir();
	$id      = 0;
	if ( ! empty( $uploads['baseurl'] ) && false !== strpos( $url, (string) wp_parse_url( $uploads['baseurl'], PHP_URL_PATH ) ) ) {
		$id = (int) attachment_url_to_postid( $url );
		if ( ! $id ) {
			$full = preg_replace( '/-(?:\d+x\d+|scaled)(\.[a-z0-9]+)$/i', '$1', $url );
			$id   = $full !== $url ? (int) attachment_url_to_postid( $full ) : 0;
		}
	}
	$cache[ $url ] = $id;
	return $id;
}

/** Theme WebP copy of a library photo, about half the bytes of WordPress's JPEG sizes. Matched by file stem. */
function restwell_theme_twin_url( $url ) {
	static $index = null;
	static $cache = array();
	$url = (string) $url;
	if ( isset( $cache[ $url ] ) ) {
		return $cache[ $url ];
	}
	$cache[ $url ] = '';
	$uploads       = wp_get_upload_dir();
	$base_path     = empty( $uploads['baseurl'] ) ? '' : (string) wp_parse_url( $uploads['baseurl'], PHP_URL_PATH );
	$path          = (string) wp_parse_url( $url, PHP_URL_PATH );
	if ( '' === $base_path || 0 !== strpos( $path, $base_path ) || ! function_exists( 'restwell_theme_image_url' ) ) {
		return '';
	}
	if ( null === $index ) {
		$index = array();
		$root  = get_template_directory() . '/assets/images/';
		foreach ( array( 'bungalow', 'stock', 'journey' ) as $dir ) {
			// No GLOB_BRACE: it is undefined on some PHP builds (Playground, musl).
			foreach ( (array) glob( $root . $dir . '/*.*' ) as $file ) {
				$stem = strtolower( (string) pathinfo( $file, PATHINFO_FILENAME ) );
				if ( ! preg_match( '/\.(?:jpe?g|png|webp)$/i', $file ) ) {
					continue;
				}
				if ( ! isset( $index[ $stem ] ) ) {
					$index[ $stem ] = $dir . '/' . basename( $file );
				}
			}
			// Release zips ship only the Opt WebPs, so index those too.
			foreach ( (array) glob( $root . $dir . '/opt/*.webp' ) as $file ) {
				$name = (string) pathinfo( $file, PATHINFO_FILENAME );
				if ( preg_match( '/-\d+w$/', $name ) ) {
					continue;
				}
				if ( ! isset( $index[ strtolower( $name ) ] ) ) {
					$index[ strtolower( $name ) ] = $dir . '/' . $name . '.webp';
				}
			}
		}
	}
	$stem = strtolower( (string) preg_replace( '/-(?:\d+x\d+|scaled)$/i', '', (string) pathinfo( $path, PATHINFO_FILENAME ) ) );
	// A second upload of the same file is named "<name>-1".
	if ( ! isset( $index[ $stem ] ) && preg_match( '/^(.+)-\d$/', $stem, $dup ) && isset( $index[ $dup[1] ] ) ) {
		$stem = $dup[1];
	}
	// Hero sideloads were saved as "<name>-hero".
	if ( ! isset( $index[ $stem ] ) && preg_match( '/^(.+)-hero$/', $stem, $hero ) && isset( $index[ $hero[1] ] ) ) {
		$stem = $hero[1];
	}
	if ( ! isset( $index[ $stem ] ) ) {
		return '';
	}
	$twin = (string) restwell_theme_image_url( $index[ $stem ] );
	if ( '' !== restwell_theme_image_srcset( $twin ) ) {
		$cache[ $url ] = $twin;
	}
	return $cache[ $url ];
}

function restwell_image_srcset( $url ) {
	$url = (string) $url;
	if ( '' === $url ) {
		return '';
	}
	$twin = restwell_theme_twin_url( $url );
	if ( '' !== $twin ) {
		$url = $twin;
	}
	$theme = restwell_theme_image_srcset( $url );
	if ( '' !== $theme ) {
		return $theme;
	}
	$att_id = restwell_attachment_id_from_url( $url );
	if ( $att_id > 0 ) {
		$meta = wp_get_attachment_metadata( $att_id );
		if ( is_array( $meta ) && ! empty( $meta['width'] ) ) {
			$srcset = wp_calculate_image_srcset( array( (int) $meta['width'], (int) $meta['height'] ), wp_get_attachment_url( $att_id ), $meta, $att_id );
			return $srcset ? (string) $srcset : '';
		}
	}
	return '';
}

/** Heroes span the viewport; others use sizes="auto" with a fallback. */
function restwell_default_image_sizes( $img ) {
	if ( 'high' === $img->get_attribute( 'fetchpriority' ) ) {
		return '100vw';
	}
	$width = (int) $img->get_attribute( 'width' );
	$cap   = $width > 0 ? min( $width, 1200 ) . 'px' : '50vw';
	$auto  = 'lazy' === $img->get_attribute( 'loading' ) ? 'auto, ' : '';
	return $auto . '(max-width: 767px) 100vw, ' . $cap;
}

function restwell_add_srcset_to_html( $html ) {
	if ( false === stripos( $html, '<img' ) || ! class_exists( 'WP_HTML_Tag_Processor' ) ) {
		return $html;
	}
	$p = new WP_HTML_Tag_Processor( $html );
	while ( $p->next_tag( 'img' ) ) {
		$src = $p->get_attribute( 'src' );
		// A theme twin wins even over WordPress's own srcset.
		$twin = is_string( $src ) ? restwell_theme_twin_url( $src ) : '';
		if ( '' !== $twin ) {
			$p->set_attribute( 'src', $twin );
			$p->set_attribute( 'srcset', restwell_theme_image_srcset( $twin ) );
			if ( null === $p->get_attribute( 'sizes' ) ) {
				$p->set_attribute( 'sizes', restwell_default_image_sizes( $p ) );
			}
			continue;
		}
		if ( null !== $p->get_attribute( 'srcset' ) ) {
			continue;
		}
		if ( ! is_string( $src ) || '' === $src || 0 === strpos( $src, 'data:' ) ) {
			continue;
		}
		$srcset = restwell_image_srcset( $src );
		if ( '' === $srcset ) {
			continue;
		}
		$p->set_attribute( 'srcset', $srcset );
		if ( null === $p->get_attribute( 'sizes' ) ) {
			$p->set_attribute( 'sizes', restwell_default_image_sizes( $p ) );
		}
	}
	return $p->get_updated_html();
}

add_filter( 'restwell_front_html', 'restwell_add_srcset_to_html' );

/** Runs the restwell_front_html filter over front-end pages (srcset, unpublished-guide links). */
function restwell_start_front_html_buffer() {
	if ( is_admin() || is_feed() || is_embed() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || is_robots() ) {
		return;
	}
	ob_start(
		static function ( $html ) {
			return (string) apply_filters( 'restwell_front_html', (string) $html );
		}
	);
}
add_action( 'template_redirect', 'restwell_start_front_html_buffer', PHP_INT_MAX );
