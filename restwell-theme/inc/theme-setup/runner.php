<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * add_option() upserts, so it is no lock. INSERT IGNORE on the unique option_name
 * lets exactly one caller in. A lock over a minute old belongs to a dead request.
 */
function restwell_take_page_creation_lock( $wait_seconds = 0 ) {
	global $wpdb;
	$deadline = time() + max( 0, (int) $wait_seconds );
	while ( true ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- the lock must read the row, not the cache.
		$held = (int) $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", 'restwell_ensure_pages_lock' ) );
		if ( $held > 0 && time() - $held > 60 ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- clearing a dead request's lock row.
			$wpdb->delete( $wpdb->options, array( 'option_name' => 'restwell_ensure_pages_lock' ) );
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- atomic insert is the lock.
		$won = $wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, 'no')", 'restwell_ensure_pages_lock', (string) time() ) );
		wp_cache_delete( 'restwell_ensure_pages_lock', 'options' );
		wp_cache_delete( 'notoptions', 'options' );
		if ( 1 === (int) $won ) {
			// Cached "not found" lookups would hide pages another request just made; bump last_changed.
			wp_cache_delete( 'last_changed', 'posts' );
			return true;
		}
		if ( time() >= $deadline ) {
			return false;
		}
		sleep( 1 );
	}
}

function restwell_release_page_creation_lock() {
	delete_option( 'restwell_ensure_pages_lock' );
}

function restwell_run_theme_setup( $force = false, $skip_image_regen = false, $seed_media = false, $overwrite_seo = false ) {
	$result = array(
		'created'                => array(),
		'skipped'                => array(),
		'front_page_set'         => false,
		'posts_page_set'         => false,
		'home_seeded'            => false,
		'home_meta_keys_written' => 0,
		'home_additive_only'     => false,
		'pages_seeded'           => array(),
		'pages_seed_skipped'     => array(),
		'hub_seeded'             => array(),
		'seo_meta_applied'       => false,
		'seo_meta_forced'        => false,
		'blog_posts_seeded'      => array(),
		'blog_posts_failed'      => array(),
		'media_seed_skipped'     => ! $seed_media,
		'logos_uploaded'         => array(),
		'logos_skipped'          => array(),
		'logos_missing'          => array(),
		'logos_failed'           => array(),
		'partner_logos_uploaded' => array(),
		'partner_logos_skipped'  => array(),
		'partner_logos_missing'  => array(),
		'partner_logos_failed'   => array(),
		'image_regen_skipped'    => false,
		'image_regen'            => null,
	);

	$pages = restwell_get_theme_setup_pages();
	$created_ids = array();

	$page_templates = function_exists( 'restwell_get_theme_setup_page_templates' )
		? restwell_get_theme_setup_page_templates()
		: array();

	// Another first request may be creating these pages; wait for it, then reuse them.
	$has_lock = restwell_take_page_creation_lock( 20 );

	foreach ( $pages as $title => $slug ) {
		$existing = restwell_find_theme_page( $slug, $page_templates[ $title ] ?? '' );
		if ( $existing ) {
			$result['skipped'][] = $title;
			$created_ids[ $title ] = $existing->ID;
		} else {
			$id = wp_insert_post(
				array(
					'post_title'   => $title,
					'post_name'    => $slug,
					'post_status'  => 'publish',
					'post_type'    => 'page',
					'post_author'  => get_current_user_id(),
				),
				true
			);
			if ( ! is_wp_error( $id ) ) {
				$result['created'][] = $title;
				$created_ids[ $title ] = $id;
			}
		}
		if ( isset( $created_ids[ $title ] ) && isset( $page_templates[ $title ] ) ) {
			update_post_meta( $created_ids[ $title ], '_wp_page_template', $page_templates[ $title ] );
		}
	}
	if ( $has_lock ) {
		restwell_release_page_creation_lock();
	}

	$home_id = isset( $created_ids['Home'] ) ? (int) $created_ids['Home'] : 0;
	if ( $home_id < 1 ) {
		$home_page = get_page_by_path( 'home', OBJECT, 'page' );
		$home_id   = $home_page ? (int) $home_page->ID : 0;
	}

	if ( $home_id > 0 ) {
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $home_id );
		$result['front_page_set'] = true;

		$home_was_seeded = get_post_meta( $home_id, 'restwell_fields_seeded', true ) === '1';

		$home_defaults           = restwell_get_theme_setup_defaults();
		$home_meta_keys_written  = restwell_merge_theme_defaults_into_post_meta( $home_id, $home_defaults, $force );
		$result['home_meta_keys_written'] = $home_meta_keys_written;
		$result['home_additive_only']     = $home_was_seeded && ! $force && $home_meta_keys_written > 0;
		if ( $home_meta_keys_written > 0 ) {
			update_post_meta( $home_id, 'restwell_fields_seeded', '1' );
			$result['home_seeded'] = true;
		}
	}

	restwell_seed_all_pages_meta( $created_ids, $force, $result );

	restwell_seed_hub_pages_content( $created_ids, $force, $result );

	$blog_id = isset( $created_ids['Blog'] ) ? (int) $created_ids['Blog'] : 0;
	if ( $blog_id < 1 ) {
		$blog_page = get_page_by_path( 'blog', OBJECT, 'page' );
		$blog_id   = $blog_page ? (int) $blog_page->ID : 0;
	}
	if ( $blog_id > 0 ) {
		update_option( 'page_for_posts', $blog_id );
		$result['posts_page_set'] = true;
	}

	restwell_apply_seo_meta_to_pages( $overwrite_seo );
	$result['seo_meta_applied'] = true;
	$result['seo_meta_forced']  = (bool) $overwrite_seo;

	if ( function_exists( 'restwell_apply_copy_overwrites' ) ) {
		$result['copy_overwrites'] = restwell_apply_copy_overwrites( $overwrite_seo );
	}

	restwell_seed_priority_blog_posts( $result, $force );

	if ( $seed_media ) {
		restwell_upload_theme_logos( $result );
		restwell_upload_partner_logos( $home_id, $result, $force );
		if ( function_exists( 'restwell_seed_page_hero_stock_images' ) ) {
			$result['page_hero_stock'] = restwell_seed_page_hero_stock_images();
		}

		$run_regen = ! $skip_image_regen && apply_filters( 'restwell_theme_setup_run_image_subsize_regen', true, $force, $seed_media );
		$result['image_regen_skipped'] = ! $run_regen;
		if ( $run_regen && function_exists( 'restwell_regenerate_all_image_subsizes' ) ) {
			$result['image_regen'] = restwell_regenerate_all_image_subsizes();
		}
	} else {
		$result['image_regen_skipped'] = true;
	}

	return $result;
}

/** If show_on_front is "posts", /blog/ renders with page.php and the wrong H1. */
function restwell_ensure_blog_posts_page() {
	if ( wp_installing() ) {
		return;
	}

	$blog = get_page_by_path( 'blog', OBJECT, 'page' );
	if ( ! $blog || (int) $blog->ID < 1 ) {
		return;
	}
	$blog_id = (int) $blog->ID;

	$home = get_page_by_path( 'home', OBJECT, 'page' );
	$home_id = $home ? (int) $home->ID : 0;
	if ( $home_id < 1 ) {
		$front_id = (int) get_option( 'page_on_front', 0 );
		if ( $front_id > 0 && $front_id !== $blog_id ) {
			$home_id = $front_id;
		}
	}
	if ( $home_id < 1 ) {
		if ( ! restwell_take_page_creation_lock() ) {
			return;
		}
		$home    = get_page_by_path( 'home', OBJECT, 'page' );
		$home_id = $home ? (int) $home->ID : (int) wp_insert_post(
			array(
				'post_title'  => __( 'Home', 'restwell-retreats' ),
				'post_name'   => 'home',
				'post_status' => 'publish',
				'post_type'   => 'page',
				'post_content' => '',
			),
			true
		);
		restwell_release_page_creation_lock();
		if ( $home_id < 1 ) {
			return;
		}
	}

	$show       = (string) get_option( 'show_on_front', 'posts' );
	$front      = (int) get_option( 'page_on_front', 0 );
	$posts_page = (int) get_option( 'page_for_posts', 0 );

	$needs_update = ( 'page' !== $show )
		|| ( $front !== $home_id )
		|| ( $posts_page !== $blog_id );

	if ( ! $needs_update ) {
		return;
	}

	update_option( 'show_on_front', 'page' );
	update_option( 'page_on_front', $home_id );
	update_option( 'page_for_posts', $blog_id );
	flush_rewrite_rules( false );
}
add_action( 'init', 'restwell_ensure_blog_posts_page', 4 );

function restwell_ensure_guest_guide_page() {
	if ( wp_installing() ) {
		return;
	}

	// The page is "Your stay" at /your-stay/. A site not yet renamed (migration v138) still has it at /guest-guide/.
	$find = static function () {
		$found = get_page_by_path( 'your-stay', OBJECT, 'page' );
		return $found ? $found : get_page_by_path( 'guest-guide', OBJECT, 'page' );
	};
	$page    = $find();
	$created = false;

	if ( ! $page || (int) $page->ID < 1 ) {
		// Only one first request creates it; the others leave it to that one.
		if ( ! restwell_take_page_creation_lock() ) {
			return;
		}
		$page = $find();
	}
	if ( ! $page || (int) $page->ID < 1 ) {
		$page_id = (int) wp_insert_post(
			array(
				'post_title'   => __( 'Your stay', 'restwell-retreats' ),
				'post_name'    => 'your-stay',
				'post_status'  => 'publish',
				'post_type'    => 'page',
				'post_content' => '',
			),
			true
		);
		restwell_release_page_creation_lock();
		if ( $page_id < 1 ) {
			return;
		}
		$created = true;
	} else {
		if ( get_option( 'restwell_ensure_pages_lock' ) ) {
			restwell_release_page_creation_lock();
		}
		$page_id = (int) $page->ID;
	}

	$template = (string) get_post_meta( $page_id, '_wp_page_template', true );
	if ( 'page-guest-guide.php' !== $template ) {
		update_post_meta( $page_id, '_wp_page_template', 'page-guest-guide.php' );
		$created = true;
	}

	if ( $created ) {
		flush_rewrite_rules( false );
	}
}
add_action( 'init', 'restwell_ensure_guest_guide_page', 5 );

/** Nav links to /{slug}/ even when the page is missing, so a missing page 404s behind a real link. */
function restwell_ensure_registered_theme_pages() {
	if ( wp_installing() ) {
		return;
	}
	if ( ! function_exists( 'restwell_get_theme_setup_pages' ) ) {
		return;
	}

	$pages     = restwell_get_theme_setup_pages();
	$templates = function_exists( 'restwell_get_theme_setup_page_templates' )
		? restwell_get_theme_setup_page_templates()
		: array();

	// Cheap path on every request: nothing to do when every page resolves.
	$missing = false;
	foreach ( $pages as $title => $slug ) {
		if ( ! restwell_find_theme_page( $slug, $templates[ $title ] ?? '' ) ) {
			$missing = true;
			break;
		}
	}
	if ( ! $missing ) {
		return;
	}

	// Only the lock holder creates pages: concurrent first requests made duplicates.
	if ( ! restwell_take_page_creation_lock() ) {
		return;
	}
	// The pages may have appeared while this request was waiting for the lock.
	$missing = false;
	foreach ( $pages as $title => $slug ) {
		if ( ! restwell_find_theme_page( $slug, $templates[ $title ] ?? '' ) ) {
			$missing = true;
			break;
		}
	}
	if ( ! $missing ) {
		restwell_release_page_creation_lock();
		return;
	}

	$created_ids = array();
	$created_any = false;

	foreach ( $pages as $title => $slug ) {
		$page = restwell_find_theme_page( $slug, $templates[ $title ] ?? '' );
		if ( $page instanceof WP_Post ) {
			$created_ids[ $title ] = (int) $page->ID;
		} else {
			$page_id = wp_insert_post(
				array(
					'post_title'   => $title,
					'post_name'    => $slug,
					'post_status'  => 'publish',
					'post_type'    => 'page',
					'post_content' => '',
					'post_author'  => get_current_user_id(),
				),
				true
			);
			if ( is_wp_error( $page_id ) || (int) $page_id < 1 ) {
				continue;
			}
			$page_id = (int) $page_id;
			$created_ids[ $title ] = $page_id;
			$created_any           = true;
		}

		if ( ! isset( $templates[ $title ], $created_ids[ $title ] ) ) {
			continue;
		}
		$pid      = (int) $created_ids[ $title ];
		$current  = (string) get_post_meta( $pid, '_wp_page_template', true );
		$expected = $templates[ $title ];
		if ( $current !== $expected ) {
			update_post_meta( $pid, '_wp_page_template', $expected );
			$created_any = true;
		}
	}

	if ( ! $created_any ) {
		restwell_release_page_creation_lock();
		return;
	}

	$result = array(
		'pages_seeded'       => array(),
		'pages_seed_skipped' => array(),
	);
	if ( function_exists( 'restwell_seed_all_pages_meta' ) ) {
		restwell_seed_all_pages_meta( $created_ids, false, $result );
	}
	if ( function_exists( 'restwell_apply_seo_meta_to_pages' ) ) {
		restwell_apply_seo_meta_to_pages( false );
	}
	flush_rewrite_rules( false );
	restwell_release_page_creation_lock();
}
add_action( 'init', 'restwell_ensure_registered_theme_pages', 6 );

/** Falls back to any page using the template, so a renamed or suffixed page is reused, not duplicated. */
function restwell_find_theme_page( $slug, $template = '' ) {
	$page = function_exists( 'restwell_get_page_by_nav_slug' )
		? restwell_get_page_by_nav_slug( $slug )
		: get_page_by_path( $slug, OBJECT, 'page' );
	if ( $page instanceof WP_Post ) {
		return $page;
	}
	if ( '' === $template ) {
		return null;
	}
	$ids = get_posts(
		array(
			'post_type'        => 'page',
			'post_status'      => array( 'publish', 'draft', 'private' ),
			'posts_per_page'   => 1,
			'orderby'          => 'ID',
			'order'            => 'ASC',
			'fields'           => 'ids',
			'meta_key'         => '_wp_page_template', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'meta_value'       => $template, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			'suppress_filters' => true,
		)
	);
	return $ids ? get_post( (int) $ids[0] ) : null;
}
