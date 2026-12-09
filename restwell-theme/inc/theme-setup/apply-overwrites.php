<?php
/**
 * Copies copy-overwrites/ briefs into page meta. The briefs are the source; templates read the meta.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function restwell_copy_overwrite_slug_map(): array {
	return array(
		'home'                  => 'home',
		'the-property'          => 'the-property',
		'accessibility'         => 'accessibility',
		'enquire'               => 'enquire',
		'pricing'               => 'pricing',
		'faq'                   => 'faq',
		'optional-care'         => 'optional-care',
		'how-it-works'          => 'how-it-works',
		'our-story'             => 'our-story',
		'who-its-for'           => 'who-its-for',
		'whitstable-area-guide' => 'whitstable-area-guide',
		'resources'             => 'funding-and-support',
		'guest-guide'           => 'guest-guide',
		'blog'                  => 'blog',
	);
}

function restwell_copy_overwrite_section_text( string $markdown, string $heading ): string {
	$pattern = '/^##\s+' . preg_quote( $heading, '/' ) . '\b[^\n]*$/im';
	if ( ! preg_match( $pattern, $markdown, $m, PREG_OFFSET_CAPTURE ) ) {
		return '';
	}
	$start = (int) $m[0][1] + strlen( $m[0][0] );
	$rest  = substr( $markdown, $start );
	if ( preg_match( '/^##\s+/m', $rest, $next, PREG_OFFSET_CAPTURE ) ) {
		$rest = substr( $rest, 0, (int) $next[0][1] );
	}
	$rest = trim( $rest );
	if ( '' === $rest ) {
		return '';
	}
		$lines   = preg_split( '/\r\n|\r|\n/', $rest );
		$buffer  = array();
		$started = false;
	foreach ( $lines as $line ) {
		$trim = trim( $line );
		if ( '' === $trim ) {
			if ( $started ) {
				break;
			}
			continue;
		}
		$first = isset( $trim[0] ) ? $trim[0] : '';
		if ( '#' === $first || '*' === $first || '-' === $first ) {
			if ( $started ) {
				break;
			}
			continue;
		}
		$started  = true;
		$buffer[] = $trim;
	}
	return trim( implode( ' ', $buffer ) );
}

function restwell_parse_copy_overwrite_file( string $path ): array {
	$empty = array(
		'title'            => '',
		'meta_description' => '',
		'h1'               => '',
	);
	if ( ! is_readable( $path ) ) {
		return $empty;
	}
	$markdown = (string) file_get_contents( $path );
	return array(
		'title'            => restwell_copy_overwrite_section_text( $markdown, 'Title' ),
		'meta_description' => restwell_copy_overwrite_section_text( $markdown, 'Meta description' ),
		'h1'               => restwell_copy_overwrite_section_text( $markdown, 'H1' ),
	);
}

function restwell_copy_overwrite_h1_meta_key( string $slug ): string {
	$map = array(
		'home'                  => 'hero_heading',
		'the-property'          => 'prop_hero_heading',
		'accessibility'         => 'acc_heading',
		'enquire'               => 'enq_heading',
		'pricing'               => 'pricing_heading',
		'faq'                   => 'faq_heading',
		'optional-care'         => 'care_heading',
		'how-it-works'          => 'hiw_heading',
		'our-story'             => 'story_heading',
		'who-its-for'           => 'wif_heading',
		'whitstable-area-guide' => 'wg_heading',
		'funding-and-support'   => 'res_heading',
	);
	return isset( $map[ $slug ] ) ? $map[ $slug ] : '';
}

function restwell_copy_overwrite_maybe_write_meta( int $post_id, string $key, string $value, bool $overwrite_existing ): bool {
	if ( '' === $value ) {
		return false;
	}
	$cur = (string) get_post_meta( $post_id, $key, true );
	if ( '' !== $cur && ! $overwrite_existing ) {
		return false;
	}
	update_post_meta( $post_id, $key, $value );
	return true;
}

function restwell_apply_copy_overwrites( bool $overwrite_existing = false ): array {
	$result = array(
		'pages_touched'  => 0,
		'fields_written' => 0,
		'missing_pages'  => array(),
	);
	$dir = get_template_directory() . '/copy-overwrites';
	if ( ! is_dir( $dir ) ) {
		return $result;
	}

	foreach ( restwell_copy_overwrite_slug_map() as $stem => $slug ) {
		$parsed = restwell_parse_copy_overwrite_file( $dir . '/' . $stem . '.md' );
		$page   = get_page_by_path( $slug, OBJECT, 'page' );
		if ( ! $page instanceof WP_Post ) {
			$result['missing_pages'][] = $slug;
			continue;
		}
		$pid     = (int) $page->ID;
		$written = 0;

		if ( restwell_copy_overwrite_maybe_write_meta( $pid, 'meta_title', $parsed['title'], $overwrite_existing ) ) {
			++$written;
		}
		if ( restwell_copy_overwrite_maybe_write_meta( $pid, 'meta_description', $parsed['meta_description'], $overwrite_existing ) ) {
			++$written;
		}

		$h1_key = restwell_copy_overwrite_h1_meta_key( $slug );
		if ( '' !== $h1_key && restwell_copy_overwrite_maybe_write_meta( $pid, $h1_key, $parsed['h1'], $overwrite_existing ) ) {
			++$written;
		}

		if ( $written > 0 ) {
			++$result['pages_touched'];
			$result['fields_written'] += $written;
		}
	}

	return $result;
}
