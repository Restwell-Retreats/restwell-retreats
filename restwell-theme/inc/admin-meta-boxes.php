<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Playground auto-drafts can get a zero GMT date, which makes the core publish box warn. */
function restwell_normalise_auto_draft_gmt( $data, $postarr ) {
	if ( isset( $data['post_status'], $data['post_type'] )
		&& 'auto-draft' === $data['post_status']
		&& 'post' === $data['post_type']
		&& ( empty( $data['post_date_gmt'] ) || '0000-00-00 00:00:00' === $data['post_date_gmt'] ) ) {
		$data['post_date_gmt'] = current_time( 'mysql', true );
	}
	return $data;
}
add_filter( 'wp_insert_post_data', 'restwell_normalise_auto_draft_gmt', 10, 2 );

function restwell_page_uses_structured_content_fields( $post_id ) {
	$post_id = absint( $post_id );
	if ( ! $post_id ) {
		return false;
	}

	$front_id = (int) get_option( 'page_on_front', 0 );
	if ( $front_id > 0 && $post_id === $front_id ) {
		return true;
	}

	$template = (string) get_page_template_slug( $post_id );
	if ( $template === '' ) {
		return false;
	}

	return ( 0 === strpos( $template, 'template-' ) )
		|| ( 'page-guest-guide.php' === $template );
}

/** These templates never read post_content, so the classic editor only confuses. */
function restwell_maybe_remove_classic_editor_for_structured_pages() {
	if ( ! is_admin() ) {
		return;
	}

	$post_id = 0;
	if ( isset( $_GET['post'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$post_id = absint( wp_unslash( $_GET['post'] ) );
	} elseif ( isset( $_POST['post_ID'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$post_id = absint( wp_unslash( $_POST['post_ID'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
	}

	if ( ! $post_id || 'page' !== get_post_type( $post_id ) ) {
		return;
	}

	if ( restwell_page_uses_structured_content_fields( $post_id ) ) {
		remove_post_type_support( 'page', 'editor' );
	}
}
add_action( 'admin_init', 'restwell_maybe_remove_classic_editor_for_structured_pages' );

function restwell_structured_page_admin_body_class( $classes ) {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || 'page' !== $screen->post_type || ! in_array( $screen->base, array( 'post', 'post-new' ), true ) ) {
		return $classes;
	}

	$post_id = 0;
	if ( isset( $_GET['post'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$post_id = absint( wp_unslash( $_GET['post'] ) );
	}

	if ( $post_id && restwell_page_uses_structured_content_fields( $post_id ) ) {
		$classes .= ' restwell-structured-page';
	}

	return $classes;
}
add_filter( 'admin_body_class', 'restwell_structured_page_admin_body_class' );

/** Custom Fields lists 100+ meta rows on these pages and looks like a broken form. */
function restwell_hide_noisy_page_meta_boxes() {
	remove_meta_box( 'postcustom', 'page', 'normal' );
	remove_meta_box( 'commentstatusdiv', 'page', 'normal' );
	remove_meta_box( 'commentsdiv', 'page', 'normal' );
	remove_meta_box( 'trackbacksdiv', 'page', 'normal' );
	remove_meta_box( 'authordiv', 'page', 'normal' );
}
add_action( 'add_meta_boxes_page', 'restwell_hide_noisy_page_meta_boxes', 99 );

function restwell_hide_noisy_post_meta_boxes() {
	remove_meta_box( 'postcustom', 'post', 'normal' );
}
add_action( 'add_meta_boxes_post', 'restwell_hide_noisy_post_meta_boxes', 99 );

function restwell_show_excerpt_meta_box() {
	add_meta_box(
		'postexcerpt',
		__( 'Excerpt (archive summary)', 'restwell-retreats' ),
		'post_excerpt_meta_box',
		'post',
		'normal',
		'high'
	);
}
add_action( 'add_meta_boxes_post', 'restwell_show_excerpt_meta_box' );

function restwell_post_publishing_checklist_meta_box( $post ) {
	$seo_url = add_query_arg(
		array(
			'page' => 'restwell-seo-posts',
			'edit' => (int) $post->ID,
		),
		admin_url( 'admin.php' )
	);
	echo '<p>' . esc_html__( 'Use this quick check before publishing. The blog template supplies the hero, reading column, metadata, related reading, and mobile layout automatically.', 'restwell-retreats' ) . '</p>';
	echo '<ul class="restwell-editor-checklist">';
	foreach ( array(
		__( 'Write a specific title and a useful excerpt for the blog archive.', 'restwell-retreats' ),
		__( 'Choose one category and add a featured image with descriptive alt text.', 'restwell-retreats' ),
		__( 'Use headings in order, short paragraphs, lists, and descriptive link text.', 'restwell-retreats' ),
		__( 'Add or check the SEO title, description, and focus keyphrase.', 'restwell-retreats' ),
	) as $item ) {
		echo '<li>' . esc_html( $item ) . '</li>';
	}
	echo '</ul>';
	echo '<p><a class="button" href="' . esc_url( $seo_url ) . '">' . esc_html__( 'Open SEO fields', 'restwell-retreats' ) . '</a></p>';
}
add_action(
	'add_meta_boxes_post',
	static function () {
		add_meta_box(
			'restwell_post_publishing_checklist',
			__( 'Restwell publishing checklist', 'restwell-retreats' ),
			'restwell_post_publishing_checklist_meta_box',
			'post',
			'side',
			'high'
		);
	}
);

/** The large SEO meta box otherwise pushes the sidebar below the fold. */
function restwell_promote_post_taxonomy_meta_boxes() {
	remove_meta_box( 'categorydiv', 'post', 'side' );
	remove_meta_box( 'tagsdiv-post_tag', 'post', 'side' );

	add_meta_box(
		'categorydiv',
		__( 'Categories', 'restwell-retreats' ),
		'post_categories_meta_box',
		'post',
		'side',
		'high'
	);
	add_meta_box(
		'tagsdiv-post_tag',
		__( 'Tags', 'restwell-retreats' ),
		'post_tags_meta_box',
		'post',
		'side',
		'high'
	);
}
add_action( 'add_meta_boxes_post', 'restwell_promote_post_taxonomy_meta_boxes', 20 );
