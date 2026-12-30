<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** filemtime version, so deploys bust LiteSpeed and CDN caches without a style.css bump. */
function restwell_theme_asset_version( $relative_path ) {
	$relative_path = '/' . ltrim( (string) $relative_path, '/' );
	$full          = get_template_directory() . $relative_path;
	if ( is_readable( $full ) ) {
		return (string) filemtime( $full );
	}
	return (string) wp_get_theme()->get( 'Version' );
}

function restwell_enqueue_scripts() {
	$theme_uri = get_template_directory_uri();

	$use_min = ! ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG );

	// One bundle from tools/build-css.sh; the old handles stay as empty aliases so dependants still resolve.
	if ( $use_min && is_readable( get_template_directory() . '/assets/css/site.min.css' ) ) {
		wp_enqueue_style(
			'restwell-shared',
			$theme_uri . '/assets/css/site.min.css',
			array(),
			restwell_theme_asset_version( '/assets/css/site.min.css' )
		);
		foreach ( array( 'restwell-fonts', 'restwell-shared-wp', 'restwell-polish' ) as $alias ) {
			wp_register_style( $alias, false, array( 'restwell-shared' ), null ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
		}
	} else {
		wp_enqueue_style(
			'restwell-fonts',
			$theme_uri . '/assets/css/fonts.css',
			array(),
			restwell_theme_asset_version( '/assets/css/fonts.css' )
		);

		wp_enqueue_style(
			'restwell-shared',
			$theme_uri . '/assets/css/shared.css',
			array( 'restwell-fonts' ),
			restwell_theme_asset_version( '/assets/css/shared.css' )
		);
		wp_enqueue_style(
			'restwell-shared-wp',
			$theme_uri . '/assets/css/shared-wp.css',
			array( 'restwell-shared' ),
			restwell_theme_asset_version( '/assets/css/shared-wp.css' )
		);

		wp_enqueue_style(
			'restwell-polish',
			$theme_uri . '/assets/css/polish.css',
			array( 'restwell-shared-wp' ),
			restwell_theme_asset_version( '/assets/css/polish.css' )
		);
	}

	$shared_rel = '/assets/js/shared.js';
	if ( $use_min && is_readable( get_template_directory() . '/assets/js/shared.min.js' ) ) {
		$shared_rel = '/assets/js/shared.min.js';
	}
	wp_enqueue_script(
		'restwell-shared',
		$theme_uri . $shared_rel,
		array(),
		restwell_theme_asset_version( $shared_rel ),
		true
	);

	$js_suffix = $use_min ? '.min.js' : '.js';

	$nav_rel = '/assets/js/nav' . $js_suffix;
	if ( $use_min && ! is_readable( get_template_directory() . $nav_rel ) ) {
		$nav_rel = '/assets/js/nav.js';
	}
	wp_enqueue_script(
		'restwell-nav',
		$theme_uri . $nav_rel,
		array( 'restwell-shared' ),
		restwell_theme_asset_version( $nav_rel ),
		true
	);

	$main_rel = '/assets/js/main' . $js_suffix;
	if ( $use_min && ! is_readable( get_template_directory() . $main_rel ) ) {
		$main_rel = '/assets/js/main.js';
	}
	wp_enqueue_script(
		'restwell-main',
		$theme_uri . $main_rel,
		array( 'restwell-shared' ),
		restwell_theme_asset_version( $main_rel ),
		true
	);

	// Stores nothing until analytics are accepted.
	$source_rel = '/assets/js/enquiry-source' . $js_suffix;
	if ( $use_min && ! is_readable( get_template_directory() . $source_rel ) ) {
		$source_rel = '/assets/js/enquiry-source.js';
	}
	wp_enqueue_script(
		'restwell-enquiry-source',
		$theme_uri . $source_rel,
		array(),
		restwell_theme_asset_version( $source_rel ),
		true
	);

	$needs_enquire_js = is_page_template( 'template-enquire.php' )
		|| (
			is_page_template( 'template-pricing.php' )
			&& function_exists( 'restwell_occupancy_is_configured' )
			&& restwell_occupancy_is_configured()
		);
	if ( $needs_enquire_js ) {
		$enquire_rel = '/assets/js/enquire' . $js_suffix;
		if ( $use_min && ! is_readable( get_template_directory() . $enquire_rel ) ) {
			$enquire_rel = '/assets/js/enquire.js';
		}
		wp_enqueue_script(
			'restwell-enquire',
			$theme_uri . $enquire_rel,
			array( 'restwell-shared' ),
			restwell_theme_asset_version( $enquire_rel ),
			true
		);
	}

	if ( is_page_template( 'page-guest-guide.php' ) ) {
		$stay_rel = '/assets/js/stay-page' . $js_suffix;
		if ( $use_min && ! is_readable( get_template_directory() . $stay_rel ) ) {
			$stay_rel = '/assets/js/stay-page.js';
		}
		wp_enqueue_script(
			'restwell-stay-page',
			$theme_uri . $stay_rel,
			array(),
			restwell_theme_asset_version( $stay_rel ),
			true
		);
	}

	// Concept pages use the shared.js [data-gallery] lightbox instead.

	if ( is_page_template( 'template-pricing.php' )
		&& function_exists( 'restwell_occupancy_is_configured' )
		&& restwell_occupancy_is_configured()
	) {
		$availability_rel = '/assets/js/availability' . $js_suffix;
		if ( $use_min && ! is_readable( get_template_directory() . $availability_rel ) ) {
			$availability_rel = '/assets/js/availability.js';
		}
		wp_enqueue_script(
			'restwell-availability',
			$theme_uri . $availability_rel,
			array( 'restwell-shared' ),
			restwell_theme_asset_version( $availability_rel ),
			true
		);
	}
}
add_action( 'wp_enqueue_scripts', 'restwell_enqueue_scripts' );

function restwell_defer_front_script( $tag, $handle, $src ) {
	unset( $src );
	$deferred = array(
		'restwell-shared',
		'restwell-nav',
		'restwell-enquire',
		'restwell-gallery',
		'restwell-main',
		'restwell-availability',
		'restwell-analytics-loader',
		'restwell-enquiry-source',
	);
	if ( ! in_array( $handle, $deferred, true ) ) {
		return $tag;
	}
	// The source script asks first unless analytics are set to load without a banner.
	if ( 'restwell-enquiry-source' === $handle && false === strpos( $tag, 'data-consent-gated' ) ) {
		$gated = ! function_exists( 'restwell_cookie_consent_is_gated' ) || restwell_cookie_consent_is_gated();
		$tag   = str_replace( '<script ', '<script data-consent-gated="' . ( $gated ? '1' : '0' ) . '" ', $tag );
	}
	if ( false !== strpos( $tag, ' defer' ) ) {
		return $tag;
	}
	return str_replace( '<script ', '<script defer ', $tag );
}
add_filter( 'script_loader_tag', 'restwell_defer_front_script', 10, 3 );

/** Must match the key tools/build-critical-css.mjs reads from body classes. */
function restwell_critical_css_key() {
	if ( is_front_page() ) {
		return 'front';
	}
	if ( is_singular( 'post' ) ) {
		return 'post';
	}
	if ( is_page() ) {
		$slug = (string) get_page_template_slug( get_queried_object_id() );
		return '' === $slug ? 'page' : (string) preg_replace( '/-php$/', '', sanitize_html_class( str_replace( '.', '-', $slug ) ) );
	}
	if ( is_home() || is_archive() ) {
		return 'blog';
	}
	return 'utility';
}

/** Only used when its source hash matches site.min.css, so a stale extract never styles a page. */
function restwell_critical_css() {
	static $css = null;
	if ( null !== $css ) {
		return $css;
	}
	$css = '';
	if ( is_admin() || is_customize_preview() || ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ) ) {
		return $css;
	}
	$dir    = get_template_directory() . '/assets/css';
	$file   = $dir . '/critical/' . restwell_critical_css_key() . '.min.css';
	$bundle = $dir . '/site.min.css';
	if ( ! is_readable( $file ) || ! is_readable( $bundle ) ) {
		return $css;
	}
	$raw = (string) file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local theme file.
	$fh  = fopen( $bundle, 'rb' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- read the bundle's first line only.
	$top = $fh ? (string) fgets( $fh ) : '';
	if ( $fh ) {
		fclose( $fh ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
	}
	if ( ! preg_match( '/source ([0-9a-f]{40})/', $raw, $want ) || false === strpos( $top, $want[1] ) ) {
		return $css;
	}
	$body = trim( (string) substr( $raw, (int) strpos( $raw, "\n" ) ) );
	// Inlined, so ../ no longer resolves from assets/css/.
	$css = str_replace( 'url("../', 'url("' . get_template_directory_uri() . '/assets/', $body );
	return $css;
}

function restwell_print_critical_css() {
	$css = restwell_critical_css();
	if ( '' === $css ) {
		return;
	}
	echo '<style id="restwell-critical-css">' . str_replace( '</', '<\/', $css ) . "</style>\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- theme-built CSS file, closing tags neutralised.
}
add_action( 'wp_head', 'restwell_print_critical_css', 7 );

/** Inline onload handlers are blocked by the CSP, so a nonce'd script switches print to all. */
function restwell_async_site_bundle( $tag, $handle, $href ) {
	if ( 'restwell-shared' !== $handle || '' === restwell_critical_css() || false === strpos( $href, 'site.min.css' ) ) {
		return $tag;
	}
	$async = (string) preg_replace( '/\smedia=([\'"])all\1/', ' media="print"', $tag, 1 );
	if ( $async === $tag ) {
		return $tag;
	}
	$nonce = function_exists( 'restwell_csp_script_nonce_attr' ) ? restwell_csp_script_nonce_attr() : '';
	return $async
		. '<script' . $nonce . '>(function(l){if(!l)return;function a(){l.media="all"}if(l.sheet){a()}else{l.addEventListener("load",a)}})(document.getElementById("restwell-shared-css"));</script>' . "\n"
		. '<noscript>' . trim( $tag ) . "</noscript>\n";
}
add_filter( 'style_loader_tag', 'restwell_async_site_bundle', 10, 3 );

function restwell_enqueue_admin_styles( $hook_suffix ) {
	$target_hooks = array(
		'toplevel_page_restwell-crm',
		'restwell-crm_page_restwell-enquiries',
		'restwell-crm_page_restwell-mailing-list',
		'restwell-crm_page_restwell-guest-guide',
		'restwell-crm_page_restwell-availability',
		'restwell-crm_page_restwell-faq-inbox',
		// Older hook prefixes, still used on Local and older menus.
		'restwell_page_restwell-enquiries',
		'restwell_page_restwell-guest-guide',
	);

	$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

	$crm_pages = array(
		'restwell-crm',
		'restwell-enquiries',
		'restwell-mailing-list',
		'restwell-guest-guide',
		'restwell-guest-records',
		'restwell-availability',
		'restwell-faq-inbox',
	);

	$load_crm_screen = in_array( $hook_suffix, $target_hooks, true )
		|| in_array( $page, $crm_pages, true );

	$page_editor_gg = false;
	if ( in_array( $hook_suffix, array( 'post.php', 'post-new.php' ), true ) ) {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $screen && isset( $screen->post_type ) && 'page' === $screen->post_type ) {
			$page_editor_gg = true;
		} elseif ( 'post.php' === $hook_suffix && isset( $_GET['post'] ) ) {
			$page_editor_gg = ( 'page' === get_post_type( absint( wp_unslash( $_GET['post'] ) ) ) );
		} elseif ( 'post-new.php' === $hook_suffix && isset( $_GET['post_type'] ) ) {
			$page_editor_gg = ( 'page' === sanitize_key( wp_unslash( $_GET['post_type'] ) ) );
		}
	}

	if ( ! $load_crm_screen && ! $page_editor_gg ) {
		return;
	}

	$theme_uri  = get_template_directory_uri();
	$theme_dir  = get_template_directory();
	$crm_css    = $theme_dir . '/assets/css/admin-crm.css';
	$crm_js     = $theme_dir . '/assets/js/admin-crm-actions.js';
	$meta_css   = $theme_dir . '/assets/css/admin-meta-fields.css';
	$meta_js    = $theme_dir . '/assets/js/admin-meta-fields.js';
	$fonts_css  = $theme_dir . '/assets/css/fonts.css';
	$theme_ver  = (string) wp_get_theme()->get( 'Version' );
	$crm_css_ver = file_exists( $crm_css ) ? (string) filemtime( $crm_css ) : $theme_ver;
	$fonts_ver   = file_exists( $fonts_css ) ? (string) filemtime( $fonts_css ) : $theme_ver;

	wp_enqueue_style(
		'restwell-admin-fonts',
		$theme_uri . '/assets/css/fonts.css',
		array(),
		$fonts_ver
	);

	wp_enqueue_style(
		'restwell-admin-crm',
		$theme_uri . '/assets/css/admin-crm.css',
		array( 'restwell-admin-fonts' ),
		$crm_css_ver
	);

	$load_enquiries_screen = in_array(
		$hook_suffix,
		array( 'restwell-crm_page_restwell-enquiries', 'restwell_page_restwell-enquiries' ),
		true
	) || ( 'restwell-enquiries' === $page );

	if ( $load_enquiries_screen ) {
		$crm_js_ver = file_exists( $crm_js ) ? (string) filemtime( $crm_js ) : $theme_ver;
		wp_enqueue_script(
			'restwell-crm-actions',
			$theme_uri . '/assets/js/admin-crm-actions.js',
			array(),
			$crm_js_ver,
			true
		);
		wp_localize_script(
			'restwell-crm-actions',
			'rwCrmActions',
			array(
				'nonce'    => wp_create_nonce( 'restwell_crm_lead_action' ),
				'ajaxurl'  => admin_url( 'admin-ajax.php' ),
				'statuses' => restwell_crm_statuses(),
				'i18n'     => array(
					'statusHint' => __( 'Tap to change', 'restwell-retreats' ),
				),
			)
		);
	}

	if ( $page_editor_gg ) {
		$meta_css_ver = file_exists( $meta_css ) ? (string) filemtime( $meta_css ) : $theme_ver;
		$meta_js_ver  = file_exists( $meta_js ) ? (string) filemtime( $meta_js ) : $theme_ver;
		wp_enqueue_style(
			'restwell-admin-meta-fields',
			$theme_uri . '/assets/css/admin-meta-fields.css',
			array(),
			$meta_css_ver
		);
		wp_enqueue_script(
			'restwell-admin-meta-fields',
			$theme_uri . '/assets/js/admin-meta-fields.js',
			array(),
			$meta_js_ver,
			true
		);
	}
}
add_action( 'admin_enqueue_scripts', 'restwell_enqueue_admin_styles' );
