<?php
/**
 * Migrations that swap a seeded image or seeded copy must only touch an
 * untouched seed, never something Victoria or Ellie chose in wp-admin.
 *
 * These read the source because the suite runs without WordPress loaded; the
 * behaviour itself was exercised against the playground database.
 *
 * @package Restwell_Retreats
 */

class StockSeedMigrationGuardTest extends PHPUnit\Framework\TestCase {

	/** Shipped title => the title set in wp-admin on 9 Dec 2026, which fresh installs now seed. */
	private const LIVE_TITLES = array(
		'Ground floor holiday cottage with disabled access, Whitstable' => 'Coastal Holiday Cottage with Disabled Access & Equipment',
		'Disabled holiday cottage, UK: wet room, hoists and hospital bed' => 'Disabled holiday cottage | Wet Room, Hoists and Hospital Bed',
		'Seaside holidays for disabled adults, older people and carers' => 'Seaside Holidays for Disabled Adults, Older People & Carers',
		'Is Whitstable wheelchair friendly? A local access guide'        => 'Is Whitstable Wheelchair Friendly? A Local Access Guide',
		'Accessible travel guides from a Whitstable bungalow'            => 'Accessible holiday guides from Restwell Retreats',
	);


	private function migrations() {
		return (string) file_get_contents( dirname( __DIR__ ) . '/inc/theme-setup/migrations.php' );
	}

	private function function_body( $source, $name ) {
		$start = strpos( $source, 'function ' . $name . '(' );
		$this->assertNotFalse( $start, $name . ' exists' );
		$end = strpos( $source, "\n}\n", $start );
		return substr( $source, $start, $end - $start );
	}

	public function test_our_story_hero_swap_only_replaces_the_untouched_seed() {
		$body = $this->function_body( $this->migrations(), 'restwell_migrate_our_story_hero_v82' );
		// Identifies the seed by its recorded stock source, not by guessing.
		$this->assertStringContainsString( '_restwell_stock_source', $body );
		$this->assertStringContainsString( "'stock/restwell-kent-riverside-brick-house.jpg' !== \$source", $body );
		// A hero field pointing somewhere else means someone chose it.
		$this->assertStringContainsString( '$hero > 0 && $hero !== $thumb', $body );
		// And it is flagged so it runs once.
		$this->assertStringContainsString( "update_option( 'restwell_our_story_hero_v82', '1'", $body );
	}

	public function test_copy_replacement_compares_on_normalised_line_endings() {
		$body = $this->function_body( $this->migrations(), 'restwell_replace_stale_page_copy' );
		$this->assertStringContainsString( '"\r\n"', $body );
		$this->assertStringContainsString( '$stored === trim( $pair[0] )', $body );
	}

	public function test_every_migration_flag_is_registered_for_the_schema_gate() {
		$source = $this->migrations();
		foreach ( array( 'restwell_page_copy_v80', 'restwell_page_copy_v81', 'restwell_our_story_hero_v82', 'restwell_dedupe_home_blog_v83', 'restwell_batch1_copy_v84', 'restwell_batch2_copy_v85', 'restwell_blog_summaries_v86', 'restwell_batch3_copy_v87', 'restwell_batch4_copy_v88', 'restwell_pricing_faq_v89', 'restwell_pricing_faq_heading_v90', 'restwell_home_cta_labels_v91', 'restwell_pricing_rates_intro_v92', 'restwell_our_story_plain_words_v93', 'restwell_our_story_build_card_v94', 'restwell_short_intros_v95', 'restwell_care_intros_v96', 'restwell_batch_a_posts_v97', 'restwell_publish_kept_guides_v98', 'restwell_page_copy_batch_b_v99', 'restwell_page_seo_batch_b_v100', 'restwell_legal_plain_english_v101', 'restwell_seed_catch_up_v102', 'restwell_our_story_shaped_v103', 'restwell_our_story_shaped_v104', 'restwell_seo_titles_v105', 'restwell_seo_meta_tips_v106', 'restwell_guide_share_images_v107', 'restwell_funding_share_image_v108', 'restwell_who_its_for_funding_links_v109', 'restwell_seo_keyphrase_words_v110', 'restwell_keyphrase_headings_v111', 'restwell_heading_intros_v112', 'restwell_publish_guides_v113', 'restwell_batch_d_posts_v114', 'restwell_batch_d_share_images_v115', 'restwell_batch_e_posts_v116', 'restwell_batch_e_share_images_v117', 'restwell_batch_f_posts_v118', 'restwell_batch_f_share_images_v119', 'restwell_subnav_headings_v120', 'restwell_privacy_meta_pixel_v121', 'restwell_seo_usp_lanes_v122', 'restwell_keyphrase_intros_v123', 'restwell_content_modified_backfill_v124', 'restwell_privacy_enquiry_source_v125', 'restwell_guide_in_text_links_v126', 'restwell_taxi_checklist_dogs_tab_v127', 'restwell_hoist_guide_v128', 'restwell_hoist_guide_share_image_v129', 'restwell_media_alt_text_v130', 'restwell_carer_bedroom_wording_v131', 'restwell_media_details_v132', 'restwell_real_search_seo_v133', 'restwell_privacy_ahrefs_v134', 'restwell_body_keyphrases_v135', 'restwell_guide_searches_v136', 'restwell_carer_grants_share_image_v137', 'restwell_privacy_guest_records_v138' ) as $flag ) {
			$this->assertSame( 1, preg_match_all( "/'" . $flag . "',\n/", $source ), $flag . ' is in the flag list' );
		}
		$this->assertStringContainsString( 'const RESTWELL_SCHEMA_VERSION = 138;', $source );
		$this->assertStringContainsString( "add_action( 'init', 'restwell_migrate_privacy_enquiry_source_v125',", $source );
		$this->assertStringContainsString( "add_action( 'after_switch_theme', 'restwell_migrate_privacy_enquiry_source_v125',", $source );
		$this->assertStringContainsString( "add_action( 'init', 'restwell_migrate_guide_in_text_links_v126',", $source );
		$this->assertStringContainsString( "add_action( 'after_switch_theme', 'restwell_migrate_guide_in_text_links_v126',", $source );
		$this->assertStringContainsString( "add_action( 'init', 'restwell_migrate_taxi_checklist_dogs_tab_v127',", $source );
		$this->assertStringContainsString( "add_action( 'after_switch_theme', 'restwell_migrate_taxi_checklist_dogs_tab_v127',", $source );
		foreach ( array( 'restwell_migrate_hoist_guide_v128', 'restwell_migrate_hoist_guide_share_image_v129', 'restwell_migrate_media_alt_text_v130', 'restwell_migrate_carer_bedroom_wording_v131', 'restwell_migrate_media_details_v132', 'restwell_migrate_real_search_seo_v133', 'restwell_migrate_privacy_ahrefs_v134', 'restwell_migrate_body_keyphrases_v135' ) as $migration ) {
			$this->assertStringContainsString( "add_action( 'init', '" . $migration . "',", $source );
			$this->assertStringContainsString( "add_action( 'after_switch_theme', '" . $migration . "',", $source );
		}
		$this->assertStringContainsString( "add_action( 'init', 'restwell_migrate_pricing_faq_v89',", $source );
		$this->assertStringContainsString( "add_action( 'after_switch_theme', 'restwell_migrate_pricing_faq_v89',", $source );
		$this->assertStringContainsString( "add_action( 'init', 'restwell_migrate_pricing_faq_heading_v90',", $source );
		$this->assertStringContainsString( "add_action( 'after_switch_theme', 'restwell_migrate_pricing_faq_heading_v90',", $source );
		$this->assertStringContainsString( "add_action( 'init', 'restwell_migrate_home_cta_labels_v91',", $source );
		$this->assertStringContainsString( "add_action( 'after_switch_theme', 'restwell_migrate_home_cta_labels_v91',", $source );
		$this->assertStringContainsString( "add_action( 'init', 'restwell_migrate_pricing_rates_intro_v92',", $source );
		$this->assertStringContainsString( "add_action( 'after_switch_theme', 'restwell_migrate_pricing_rates_intro_v92',", $source );
		$this->assertStringContainsString( "add_action( 'init', 'restwell_migrate_our_story_plain_words_v93',", $source );
		$this->assertStringContainsString( "add_action( 'after_switch_theme', 'restwell_migrate_our_story_plain_words_v93',", $source );
		$this->assertStringContainsString( "add_action( 'init', 'restwell_migrate_our_story_build_card_v94',", $source );
		$this->assertStringContainsString( "add_action( 'after_switch_theme', 'restwell_migrate_our_story_build_card_v94',", $source );
		$this->assertStringContainsString( "add_action( 'init', 'restwell_migrate_short_intros_v95',", $source );
		$this->assertStringContainsString( "add_action( 'after_switch_theme', 'restwell_migrate_short_intros_v95',", $source );
		$this->assertStringContainsString( "add_action( 'init', 'restwell_migrate_care_intros_v96',", $source );
		$this->assertStringContainsString( "add_action( 'after_switch_theme', 'restwell_migrate_care_intros_v96',", $source );
		$this->assertStringContainsString( "add_action( 'init', 'restwell_migrate_batch_a_posts_v97',", $source );
		$this->assertStringContainsString( "add_action( 'after_switch_theme', 'restwell_migrate_batch_a_posts_v97',", $source );
		$this->assertStringContainsString( "add_action( 'init', 'restwell_migrate_page_copy_batch_b_v99',", $source );
		$this->assertStringContainsString( "add_action( 'after_switch_theme', 'restwell_migrate_page_copy_batch_b_v99',", $source );
		$this->assertStringContainsString( "add_action( 'init', 'restwell_migrate_page_seo_batch_b_v100',", $source );
		$this->assertStringContainsString( "add_action( 'after_switch_theme', 'restwell_migrate_page_seo_batch_b_v100',", $source );
		$this->assertStringContainsString( "add_action( 'init', 'restwell_migrate_legal_plain_english_v101',", $source );
		$this->assertStringContainsString( "add_action( 'after_switch_theme', 'restwell_migrate_legal_plain_english_v101',", $source );
		$this->assertStringContainsString( "add_action( 'init', 'restwell_migrate_seed_catch_up_v102',", $source );
		$this->assertStringContainsString( "add_action( 'after_switch_theme', 'restwell_migrate_seed_catch_up_v102',", $source );
		$this->assertStringContainsString( "add_action( 'init', 'restwell_migrate_our_story_shaped_v103',", $source );
		$this->assertStringContainsString( "add_action( 'init', 'restwell_migrate_our_story_shaped_v104',", $source );
		$this->assertStringContainsString( "add_action( 'init', 'restwell_migrate_seo_titles_v105',", $source );
		$this->assertStringContainsString( "add_action( 'init', 'restwell_migrate_seo_meta_tips_v106',", $source );
		$this->assertStringContainsString( "add_action( 'init', 'restwell_migrate_guide_share_images_v107',", $source );
		$this->assertStringContainsString( "add_action( 'init', 'restwell_migrate_funding_share_image_v108',", $source );
		$this->assertStringContainsString( "add_action( 'init', 'restwell_migrate_who_its_for_funding_links_v109',", $source );
		$this->assertStringContainsString( "add_action( 'init', 'restwell_migrate_seo_keyphrase_words_v110',", $source );
		$this->assertStringContainsString( "add_action( 'init', 'restwell_migrate_keyphrase_headings_v111',", $source );
		$this->assertStringContainsString( "add_action( 'init', 'restwell_migrate_heading_intros_v112',", $source );
		$this->assertStringContainsString( "add_action( 'init', 'restwell_migrate_publish_guides_v113',", $source );
		$this->assertStringContainsString( "add_action( 'init', 'restwell_migrate_batch_d_posts_v114',", $source );
		$this->assertStringContainsString( "add_action( 'after_switch_theme', 'restwell_migrate_batch_d_posts_v114',", $source );
		$this->assertStringContainsString( "add_action( 'init', 'restwell_migrate_batch_d_share_images_v115',", $source );
		$this->assertStringContainsString( "add_action( 'after_switch_theme', 'restwell_migrate_batch_d_share_images_v115',", $source );
		$this->assertStringContainsString( "add_action( 'init', 'restwell_migrate_batch_e_posts_v116',", $source );
		$this->assertStringContainsString( "add_action( 'after_switch_theme', 'restwell_migrate_batch_e_posts_v116',", $source );
		$this->assertStringContainsString( "add_action( 'init', 'restwell_migrate_batch_e_share_images_v117',", $source );
		$this->assertStringContainsString( "add_action( 'after_switch_theme', 'restwell_migrate_batch_e_share_images_v117',", $source );
		$this->assertStringContainsString( "add_action( 'init', 'restwell_migrate_batch_f_posts_v118',", $source );
		$this->assertStringContainsString( "add_action( 'after_switch_theme', 'restwell_migrate_batch_f_posts_v118',", $source );
		$this->assertStringContainsString( "add_action( 'init', 'restwell_migrate_batch_f_share_images_v119',", $source );
		$this->assertStringContainsString( "add_action( 'after_switch_theme', 'restwell_migrate_batch_f_share_images_v119',", $source );
		$this->assertStringContainsString( "add_action( 'init', 'restwell_migrate_subnav_headings_v120',", $source );
		$this->assertStringContainsString( "add_action( 'after_switch_theme', 'restwell_migrate_subnav_headings_v120',", $source );
		$this->assertStringContainsString( "add_action( 'init', 'restwell_migrate_privacy_meta_pixel_v121',", $source );
		$this->assertStringContainsString( "add_action( 'after_switch_theme', 'restwell_migrate_privacy_meta_pixel_v121',", $source );
		$this->assertStringContainsString( "add_action( 'init', 'restwell_migrate_seo_usp_lanes_v122',", $source );
		$this->assertStringContainsString( "add_action( 'after_switch_theme', 'restwell_migrate_seo_usp_lanes_v122',", $source );
		$this->assertStringContainsString( "add_action( 'init', 'restwell_migrate_keyphrase_intros_v123',", $source );
		$this->assertStringContainsString( "add_action( 'after_switch_theme', 'restwell_migrate_keyphrase_intros_v123',", $source );
	}

	public function test_rewritten_guides_only_replace_wording_the_theme_shipped() {
		$body = $this->function_body( $this->migrations(), 'restwell_publish_rewritten_guides' );
		// A live guide's body changes only while its text matches a shipped version.
		$this->assertStringContainsString( "in_array( restwell_post_text_fingerprint( \$post->post_content ), \$old['text'], true )", $body );
		// Titles, excerpts and SEO fields likewise, one at a time.
		$this->assertStringContainsString( "in_array( \$post->post_title, \$old['title'], true )", $body );
		$this->assertStringContainsString( "in_array( (string) get_post_meta( \$post->ID, \$key, true ), \$old[ \$key ], true )", $body );
		// Batch D and E both go through it.
		$this->assertStringContainsString( 'restwell_publish_rewritten_guides( $was )', $this->function_body( $this->migrations(), 'restwell_migrate_batch_d_posts_v114' ) );
		$this->assertStringContainsString( 'restwell_publish_rewritten_guides(', $this->function_body( $this->migrations(), 'restwell_migrate_batch_e_posts_v116' ) );
		$this->assertStringContainsString( 'restwell_publish_rewritten_guides(', $this->function_body( $this->migrations(), 'restwell_migrate_batch_f_posts_v118' ) );
	}

	public function test_batch_d_drafts_folded_guides_only_while_their_text_is_ours() {
		$body = $this->function_body( $this->migrations(), 'restwell_migrate_batch_d_posts_v114' );
		// A folded guide goes to draft, never the bin, and only while its text is ours.
		$this->assertStringContainsString( "'post_status' => 'draft'", $body );
		$this->assertStringNotContainsString( 'wp_delete_post(', $body );
		$this->assertStringNotContainsString( 'wp_trash_post(', $body );
		$this->assertStringContainsString( "restwell_post_text_fingerprint( \$post->post_content ) === \$text", $body );
		// The professionals card changes only while it holds the old seed.
		$this->assertStringContainsString( 'restwell_replace_stale_page_copy(', $body );
	}

	public function test_guide_share_photos_only_touch_the_share_field() {
		$body = $this->function_body( $this->migrations(), 'restwell_set_guide_share_photos' );
		$this->assertLessThan( strpos( $body, 'update_option( $flag' ), strpos( $body, 'restwell_photo_migration_waiting(' ) );
		$this->assertStringContainsString( 'update_post_meta( $post_id, \'og_image_id\', $att_id );', $body );
		$this->assertStringNotContainsString( 'set_post_thumbnail(', $body );
		$this->assertStringContainsString( '! has_post_thumbnail( $post->ID ) && ! get_post_meta( $post->ID, \'og_image_id\', true )', $body );
	}

	public function test_folded_guides_are_not_seeded_and_redirect_to_optional_care() {
		$theme    = dirname( __DIR__ );
		$articles = (string) file_get_contents( $theme . '/inc/seo-content-seed-blog-priority.php' );
		$noindex  = (string) file_get_contents( $theme . '/inc/seo/canonical.php' );
		$redirect = (string) file_get_contents( $theme . '/inc/seo/redirects.php' );
		foreach ( array( 'commissioner-checklist-accessible-respite-stay' => '/optional-care/#for-professionals', 'holiday-backup-plan-care-worker-change' => '/optional-care/#faq' ) as $slug => $target ) {
			$this->assertStringNotContainsString( "'slug'             => '" . $slug . "'", $articles, $slug . ' is no longer seeded' );
			$this->assertMatchesRegularExpression( "#'" . preg_quote( $slug, '#' ) . "'\\s*=> '" . preg_quote( $target, '#' ) . "'#", $redirect, $slug . ' redirects' );
		}
		// The redirect only answers a 404, so a republished guide still shows.
		$this->assertStringContainsString( '! is_404()', $redirect );
		// The rewritten guides are indexable.
		foreach ( array( 'carers-respite-holiday-guide', 'chc-respite-holiday-accommodation-uk', 'personal-budget-short-break-care-act', 'accessible-parking-whitstable-tankerton', 'accessible-train-travel-whitstable-kent', 'hire-mobility-scooter-equipment-uk-holiday', 'travel-insurance-disability-uk-self-catering', 'quieter-times-whitstable-low-crowd-access', 'fatigue-friendly-whitstable-coastal-day', 'what-to-pack-accessible-self-catering-uk' ) as $slug ) {
			$this->assertStringNotContainsString( "'" . $slug . "',", $noindex, $slug . ' is indexable' );
		}
	}

	public function test_guide_share_images_only_touch_the_share_field() {
		$body = $this->function_body( $this->migrations(), 'restwell_migrate_guide_share_images_v107' );
		// Waits for its photos, like the hero migrations, before marking itself done.
		$this->assertLessThan( strpos( $body, 'update_option( $flag' ), strpos( $body, 'restwell_photo_migration_waiting(' ) );
		// Sets the share image only, never the featured image, so cards and pages look the same.
		$this->assertStringContainsString( 'update_post_meta( $post_id, \'og_image_id\', $att_id );', $body );
		$this->assertStringNotContainsString( 'set_post_thumbnail(', $body );
		// Skips a guide that already has a featured or share image.
		$this->assertStringContainsString( '! has_post_thumbnail( $post->ID ) && ! get_post_meta( $post->ID, \'og_image_id\', true )', $body );
	}

	public function test_photo_migrations_wait_for_their_files() {
		// In a two-zip deploy the theme can go live before its images; these
		// migrations must not mark themselves done until the photo is on disk.
		foreach ( array( 'restwell_migrate_daylight_heroes_v75', 'restwell_migrate_care_copy_v78', 'restwell_migrate_our_story_hero_v82', 'restwell_migrate_funding_share_image_v108' ) as $fn ) {
			$body  = $this->function_body( $this->migrations(), $fn );
			$wait  = strpos( $body, 'restwell_photo_migration_waiting(' );
			$mark  = strpos( $body, 'update_option(' );
			$this->assertNotFalse( $wait, $fn . ' checks its photo' );
			$this->assertLessThan( $mark, $wait, $fn . ' checks before marking itself done' );
			// A failed sideload tries again later instead of staying marked done.
			$this->assertStringContainsString( 'restwell_retry_photo_migration(', $body, $fn . ' retries a failed sideload' );
		}
		$retry = $this->function_body( $this->migrations(), 'restwell_retry_photo_migration' );
		$this->assertStringContainsString( 'if ( $tries < 6 ) {', $retry );
		$this->assertStringContainsString( 'update_option( $flag . \'_next\', time() + 10 * MINUTE_IN_SECONDS, false );', $retry );
		$ready = $this->function_body( $this->migrations(), 'restwell_theme_photo_ready' );
		$this->assertStringContainsString( 'false !== @getimagesize( $path )', $ready );
		$build = (string) file_get_contents( dirname( __DIR__ ) . '/tools/build-release-zips.sh' );
		$this->assertStringContainsString( 'git -C "$REPO_ROOT" archive HEAD restwell-theme', $build );
	}

	public function test_release_ships_optimised_images_and_no_dev_files() {
		$build = (string) file_get_contents( dirname( __DIR__ ) . '/tools/build-release-zips.sh' );
		// Photo masters with an Opt WebP stay out; the PNG logos and partners/ ship as they are.
		$this->assertStringContainsString( 'find "$THEME/assets/images/bungalow" "$THEME/assets/images/stock" "$THEME/assets/images/journey" -type f ! -path \'*/opt/*\' -print0', $build );
		// Internal notes and dev files never reach the server, but the migrations' copy-overwrites/ does.
		$this->assertStringContainsString( 'rm -rf "$THEME/docs" "$THEME/seo-briefs" "$THEME/tests" "$THEME/tools"', $build );
		$this->assertStringContainsString( "-name '*.md'", $build );
		$this->assertStringContainsString( 'find "$THEME" -maxdepth 1', $build );
		$this->assertStringNotContainsString( '"$THEME/copy-overwrites"', $build );
		// Code that needs a photo on disk falls back to the widest Opt WebP.
		$abs = $this->function_body( (string) file_get_contents( dirname( __DIR__ ) . '/inc/page-hero.php' ), 'restwell_theme_image_abs_path' );
		$this->assertStringContainsString( "\$opt    = dirname( \$path ) . '/opt/';", $abs );
		$ready = $this->function_body( $this->migrations(), 'restwell_theme_photo_ready' );
		$this->assertStringContainsString( 'restwell_theme_image_abs_path( $rel )', $ready );
		$twins = $this->function_body( (string) file_get_contents( dirname( __DIR__ ) . '/inc/responsive-images.php' ), 'restwell_theme_twin_url' );
		$this->assertStringContainsString( "glob( \$root . \$dir . '/opt/*.webp' )", $twins );
		// Stylesheets link to Opt WebPs too, or their photos would 404 after a release.
		foreach ( array_merge( glob( dirname( __DIR__ ) . '/assets/css/*.css' ), glob( dirname( __DIR__ ) . '/assets/css/critical/*.css' ) ) as $css ) {
			preg_match_all( '#images/(?:bungalow|stock|journey)/(?!opt/)[^)\'"]+#', (string) file_get_contents( $css ), $m );
			$this->assertSame( array(), $m[0], basename( $css ) . ' links photo masters the release leaves out' );
		}
		// Emails keep the PNG logo: Outlook for Windows can't show WebP.
		$emails = (string) file_get_contents( dirname( __DIR__ ) . '/inc/crm/emails.php' );
		$this->assertStringContainsString( "\$logo  = get_template_directory_uri() . '/assets/images/long_logo.png';", $emails );
	}

	public function test_every_photo_the_code_names_is_in_the_theme() {
		// A photo deleted from assets/images must not leave a page, fallback or alt lookup pointing at it.
		$root  = dirname( __DIR__ );
		// Names a migration only compares an old attachment against, never loads.
		$old_values = array( 'stock/restwell-kent-riverside-brick-house.jpg' );
		$files      = array_merge( glob( $root . '/*.php' ), glob( $root . '/template-parts/*.php' ), glob( $root . '/inc/*.php' ), glob( $root . '/inc/*/*.php' ), glob( $root . '/inc/*/*/*.php' ) );
		foreach ( $files as $file ) {
			preg_match_all( '#[\'"]((?:bungalow|stock|journey|partners)/[A-Za-z0-9_.-]+\.(?:jpe?g|png|webp))[\'"]#', (string) file_get_contents( $file ), $m );
			foreach ( array_diff( array_unique( $m[1] ), $old_values ) as $rel ) {
				$opt = $root . '/assets/images/' . dirname( $rel ) . '/opt/' . pathinfo( $rel, PATHINFO_FILENAME ) . '.webp';
				$this->assertTrue( is_file( $root . '/assets/images/' . $rel ) || is_file( $opt ), $rel . ' named in ' . basename( $file ) . ' is in assets/images' );
			}
		}
	}

	public function test_seed_catch_up_only_replaces_our_own_past_wording() {
		$body = $this->function_body( $this->migrations(), 'restwell_migrate_seed_catch_up_v102' );
		$this->assertStringContainsString( "update_option( 'restwell_seed_catch_up_v102', '1'", $body );
		// A stored value moves only when its fingerprint is one the theme has shipped.
		$this->assertStringContainsString( "in_array( \$fingerprint( \$stored ), \$history[ \$key ], true )", $body );
		$this->assertStringContainsString( "require __DIR__ . '/seed-history.php'", $body );
		// Questions and answers move only as a pair.
		$this->assertStringContainsString( "preg_match( '/^(.+_\\d+)_(q|a)$/', \$key, \$m )", $body );
		// The history file is valid PHP that returns key => fingerprints, and never lists photo fields.
		$history = include dirname( __DIR__ ) . '/inc/theme-setup/seed-history.php';
		$this->assertIsArray( $history );
		$this->assertGreaterThan( 500, count( $history ) );
		foreach ( $history as $key => $prints ) {
			$this->assertDoesNotMatchRegularExpression( '/(image|photo|caption|_alt$|_id$)/', (string) $key );
			foreach ( $prints as $print ) {
				$this->assertMatchesRegularExpression( '/^[0-9a-f]{16}$/', $print );
			}
		}
		// It moves the September wording the rehearsal found left behind.
		$this->assertContains( substr( md5( 'Roll-in wet room with adjustable basin' ), 0, 16 ), $history['prop_wetroom_heading'] );
	}

	public function test_legal_pass_keeps_edits_and_matches_the_shipped_text() {
		$body  = $this->function_body( $this->migrations(), 'restwell_migrate_legal_plain_english_v101' );
		$legal = (string) file_get_contents( dirname( __DIR__ ) . '/inc/theme-setup/legal-content.php' );
		$this->assertStringContainsString( "update_option( 'restwell_legal_plain_english_v101', '1'", $body );
		$this->assertStringContainsString( 'restwell_replace_stale_page_copy(', $body );
		// A stored body is dropped only while it holds the old text and not the new.
		$this->assertStringContainsString( 'false !== strpos( $html, $markers[0] ) && false === strpos( $html, $markers[1] )', $body );
		// Each "new" marker is in the shipped body, so a current copy is never dropped.
		foreach ( array( 'That means we decide how your information is used', 'In these terms, “we” and “us” mean', 'What you can do on this site' ) as $marker ) {
			$this->assertStringContainsString( $marker, $body );
			$this->assertStringContainsString( $marker, $legal );
		}
		// New headings and intros are what a fresh install seeds.
		foreach ( array( 'Privacy policy: how we look after your details', 'Terms and conditions for booking a stay', 'Accessibility statement for this website' ) as $h1 ) {
			$this->assertStringContainsString( "'" . $h1 . "'", $body );
			$this->assertStringContainsString( "'" . $h1 . "'", $legal );
		}
		$seo = (string) file_get_contents( dirname( __DIR__ ) . '/inc/seo-content-seed-meta.php' );
		foreach ( array( 'Restwell Retreats privacy policy', 'Restwell Retreats booking terms and conditions', 'Restwell Retreats website accessibility statement' ) as $title ) {
			$this->assertStringContainsString( "'" . $title . "'", $body );
		}
		// New installs start from the titles set in wp-admin on 9 Dec 2026.
		foreach ( array( 'Restwell Retreats | Our Privacy Policy', 'Restwell Retreats | Booking Terms and Conditions', 'Restwell Retreats | Our Website Accessibility Statement' ) as $title ) {
			$this->assertStringContainsString( "'" . $title . "'", $seo );
		}
	}

	public function test_batch_b_seo_pass_only_replaces_the_shipped_values() {
		$body = $this->function_body( $this->migrations(), 'restwell_migrate_page_seo_batch_b_v100' );
		$this->assertStringContainsString( 'restwell_replace_stale_page_copy( $changes );', $body );
		$this->assertStringContainsString( "update_option( 'restwell_page_seo_batch_b_v100', '1'", $body );
		$this->assertStringContainsString( "'focus_keyphrase' => array( 'accessible holiday cottages by the sea', 'accessible holiday cottages kent' ),", $body );
		// v100's intros are moved on by v112 (they repeated the v111 headings); new installs start there.
		$defaults = (string) file_get_contents( dirname( __DIR__ ) . '/inc/theme-setup/page-defaults.php' );
		$v112     = $this->function_body( $this->migrations(), 'restwell_migrate_heading_intros_v112' );
		foreach ( array( 'a private holiday home for disabled adults, their carers, families and friends.', 'If you’d like a holiday with care provided,', 'our adapted holiday bungalow in Whitstable with a wet room and hoists.' ) as $line ) {
			$this->assertStringContainsString( $line, $body );
			$this->assertStringContainsString( $line, $v112 );
			$this->assertStringNotContainsString( $line, $defaults );
		}
		// v135 later moves these intros on again, so they are its old values now.
		$v135 = $this->function_body( $this->migrations(), 'restwell_migrate_body_keyphrases_v135' );
		foreach ( array( 'Restwell is a private holiday home in Whitstable that sleeps five.', 'can come into the bungalow while you’re here.', 'our adapted bungalow in Whitstable. Check every measurement' ) as $line ) {
			$this->assertStringContainsString( $line, $v112 );
			$this->assertStringContainsString( $line, $v135 );
		}
	}

	public function test_usp_seo_lanes_only_move_the_old_seeds() {
		$body = $this->function_body( $this->migrations(), 'restwell_migrate_seo_usp_lanes_v122' );
		$this->assertStringContainsString( 'restwell_replace_stale_page_copy( $restwell_v122_change );', $body );
		$this->assertStringContainsString( "update_option( \$flag, '1', false );", $body );
		$this->assertStringContainsString( "'focus_keyphrase' => array( 'holidays with care provided', 'holidays with care' )", $body );
		$this->assertStringContainsString( "'focus_keyphrase' => array( 'holidays for disabled adults and carers', 'respite holidays in kent' )", $body );
		$this->assertStringContainsString( "'focus_keyphrase' => array( 'accessible holiday bungalow', 'wheelchair accessible holiday bungalow' )", $body );
		$this->assertStringContainsString( "'focus_keyphrase' => array( 'accessible holiday cottages kent', 'disabled holiday cottages kent' )", $body );
		// The Property's title and Who It's For's description have more than one shipped value; each moves.
		foreach ( array( "'Look inside the accessible holiday bungalow'", "'Inside the accessible holiday bungalow in Whitstable'", 'A holiday, not a placement. See whether it fits.', 'in groups of up to five. Check the measurements before you book.', 'It sleeps up to five, so families can come too.' ) as $old ) {
			$this->assertStringContainsString( $old, $body );
		}
		// Upgraded sites, fresh installs and Theme Setup's overwrite all land on the same wording.
		$seo   = (string) file_get_contents( dirname( __DIR__ ) . '/inc/seo-content-seed-meta.php' );
		$theme = dirname( __DIR__ );
		foreach (
			array(
				'home'          => array( 'Disabled holiday cottage in Whitstable, Kent, care optional', 'It sleeps five, and home care is there if you want it.' ),
				'the-property'  => array( 'Wheelchair accessible holiday bungalow in Whitstable', 'Look round our wheelchair accessible holiday bungalow, room by room: two bedrooms,' ),
				'accessibility' => array( 'Looking for disabled holiday accommodation in the UK? Our Whitstable cottage has a level wet room' ),
				'who-its-for'   => array( 'Respite holidays in Kent for disabled adults and carers', 'A private adapted bungalow in Whitstable, Kent, that sleeps five. A short break or respite holiday for disabled adults and the people who care for them.' ),
				'optional-care' => array( 'Holidays with care in Kent: home care if you want it', 'Continuity of Care Services, rated Good by the CQC. One call arranges both.' ),
			) as $stem => $lines
		) {
			foreach ( $lines as $line ) {
				$this->assertStringContainsString( $line, $body, $line . ' is migrated' );
			}
		}
		$this->assertStringNotContainsString( "'A holiday with care provided in Whitstable, if you want it'", $seo );
		$this->assertStringNotContainsString( "'Holidays for disabled adults and their carers'", $seo );
		$this->assertStringNotContainsString( "'Look inside the accessible holiday bungalow'", $seo );
		$this->assertStringNotContainsString( 'A holiday, not a placement.', $seo );
		// The two intros carry their keyphrase on fresh installs, upgraded sites and in the briefs.
		$v123 = $this->function_body( $this->migrations(), 'restwell_migrate_keyphrase_intros_v123' );
		$this->assertStringContainsString( 'restwell_replace_stale_page_copy(', $v123 );
		$defaults = (string) file_get_contents( $theme . '/inc/theme-setup/page-defaults.php' );
		foreach (
			array(
				'who-its-for'  => 'Carers and the people they look after can take a respite holiday in Kent together.',
				'the-property' => 'It’s a wheelchair accessible holiday bungalow on a quiet street in Whitstable, with every room on one level.',
			) as $stem => $intro
		) {
			// v135 moves both intros on, so they live on as its old values.
			foreach ( array( $v123, $this->function_body( $this->migrations(), 'restwell_migrate_body_keyphrases_v135' ) ) as $source ) {
				$this->assertStringContainsString( $intro, $source );
			}
		}
	}

	public function test_real_search_seo_lands_everywhere_the_copy_lives() {
		$body = $this->function_body( $this->migrations(), 'restwell_migrate_real_search_seo_v133' );
		$this->assertStringContainsString( 'restwell_replace_stale_page_copy( $restwell_v133_change );', $body );
		$this->assertStringContainsString( "delete_transient( 'restwell_keyword_cannibalisation_audit' );", $body );
		$theme = dirname( __DIR__ );
		$seo   = (string) file_get_contents( $theme . '/inc/seo-content-seed-meta.php' );
		foreach (
			array(
				'home'          => 'Disabled holiday cottage by the sea in Whitstable, Kent',
				'the-property'  => 'Ground floor holiday cottage with disabled access, Whitstable',
				'accessibility' => 'Disabled holiday cottage, UK: wet room, hoists and hospital bed',
				'who-its-for'   => 'Seaside holidays for disabled adults, older people and carers',
				'optional-care' => 'Disabled holidays with carers provided in Whitstable, Kent',
				'resources'     => 'Grants for disabled holidays and other ways to pay',
			) as $stem => $title
		) {
			$this->assertStringContainsString( $title, $body, $title . ' is migrated' );
			// Titles later edited in wp-admin (9 Dec 2026) seed as edited.
			$seeded = self::LIVE_TITLES[ $title ] ?? $title;
			$this->assertStringContainsString( $seeded, $seo, $seeded . ' is seeded' );
			$this->assertStringContainsString( $title, (string) file_get_contents( $theme . '/copy-overwrites/' . $stem . '.md' ), $title . ' is in the brief' );
		}
		// Headings: upgraded sites, fresh installs and the template fallbacks agree.
		$defaults = (string) file_get_contents( $theme . '/inc/theme-setup/page-defaults.php' );
		foreach (
			array(
				'front-page.php'        => 'Disabled holiday cottage by the sea in Whitstable',
				'template-property.php' => 'A ground floor holiday cottage with disabled access',
				'template-care.php'     => 'Disabled holidays with carers provided, if you want them',
			) as $template => $heading
		) {
			foreach ( array( $body, $defaults, (string) file_get_contents( $theme . '/' . $template ) ) as $source ) {
				$this->assertStringContainsString( $heading, $source );
			}
		}
	}

	public function test_privacy_ahrefs_edits_the_stored_policy_and_matches_the_seed() {
		$body  = $this->function_body( $this->migrations(), 'restwell_migrate_privacy_ahrefs_v134' );
		$legal = (string) file_get_contents( dirname( __DIR__ ) . '/inc/theme-setup/legal-content.php' );
		// Edits the stored policy in place, so wording changed in wp-admin is kept.
		$this->assertStringNotContainsString( 'delete_post_meta', $body );
		$this->assertStringContainsString( "false !== strpos( \$html, 'Ahrefs' )", $body );
		foreach ( array( 'Ahrefs Web Analytics works differently.', 'Tracking that sets cookies stays off until you agree', 'Meta, Ahrefs or Mailchimp' ) as $line ) {
			$this->assertStringContainsString( $line, $legal );
		}
		$this->assertStringContainsString( 'Ahrefs Web Analytics works differently.', $body );
	}

	public function test_privacy_guest_records_edits_the_stored_policy_and_matches_the_seed() {
		$body  = $this->function_body( $this->migrations(), 'restwell_migrate_privacy_guest_records_v138' );
		$legal = (string) file_get_contents( dirname( __DIR__ ) . '/inc/theme-setup/legal-content.php' );
		$this->assertStringNotContainsString( 'delete_post_meta', $body );
		$this->assertStringContainsString( "false !== strpos( \$html, 'Hotel Records' )", $body );
		foreach (
			array(
				'everyone aged 16 or over who stays overnight',
				'We don’t ask for a copy of the passport.',
				'Immigration (Hotel Records) Order 1972',
				'Microsoft, which runs the form we use for guest records',
				'someone the Home Secretary authorises',
				'Microsoft may also handle guest records outside the UK.',
				'We keep them for 12 months after you leave, then delete them.',
				'2026-12-23',
			) as $line
		) {
			$this->assertStringContainsString( $line, $legal );
			$this->assertStringContainsString( $line, $body );
		}
	}

	public function test_body_keyphrases_land_in_defaults_templates_and_migration() {
		$theme    = dirname( __DIR__ );
		$body     = $this->function_body( $this->migrations(), 'restwell_migrate_body_keyphrases_v135' );
		$defaults = (string) file_get_contents( $theme . '/inc/theme-setup/page-defaults.php' );
		$this->assertStringContainsString( 'restwell_replace_stale_page_copy( $restwell_v135_change );', $body );
		foreach (
			array(
				'front-page.php'            => 'Our private, single-storey holiday cottage is a short walk from the sea in Whitstable, Kent.',
				'template-property.php'     => 'our holiday cottage with disabled access in Whitstable.',
				'template-who-its-for.php'  => 'Restwell is a holiday home by the sea for disabled adults, older people and their carers.',
				'template-care.php'         => 'Restwell offers disabled holidays with carers provided by our sister company',
				'template-resources.php'    => 'or a grant for disabled holidays.',
				'template-faq.php'          => 'Questions about disabled holidays in the UK',
			) as $template => $line
		) {
			foreach ( array( $body, $defaults, (string) file_get_contents( $theme . '/' . $template ) ) as $source ) {
				$this->assertStringContainsString( $line, $source );
			}
		}
		// Care is never offered as free: the care intro says Continuity quotes for it.
		$this->assertStringContainsString( 'Continuity will quote for it.', $defaults );
	}

	public function test_batch_b_copy_only_replaces_known_old_values() {
		$body = $this->function_body( $this->migrations(), 'restwell_migrate_page_copy_batch_b_v99' );
		// Each field is swapped only while it equals one of its listed old values.
		$this->assertStringContainsString( 'restwell_replace_stale_page_copy( array( $slug => array( $key => array( $old, $change[1] ) ) ) );', $body );
		$this->assertStringContainsString( "update_option( 'restwell_page_copy_batch_b_v99', '1'", $body );
		// The new copy matches the fresh-install seeds, so old and new sites agree.
		$defaults = (string) file_get_contents( dirname( __DIR__ ) . '/inc/theme-setup/page-defaults.php' );
		foreach ( array( 'Is Whitstable wheelchair friendly?', 'Questions about access', 'Questions about care' ) as $heading ) {
			$this->assertStringContainsString( "'" . $heading . "'", $body, $heading . ' is migrated' );
			$this->assertStringContainsString( "'" . $heading . "'", $defaults, $heading . ' is seeded' );
		}
		// v111 (keyphrase headings) moves two of v99's headings on; new installs start there.
		$v111 = $this->function_body( $this->migrations(), 'restwell_migrate_keyphrase_headings_v111' );
		foreach ( array( 'Inside the accessible bungalow, room by room' => 'Inside the accessible holiday bungalow, room by room', 'Grants and funding for your accessible holiday' => 'Grants and funding for disabled holidays' ) as $was => $now ) {
			$this->assertStringContainsString( "'" . $was . "'", $body, $was . ' is migrated by v99' );
			$this->assertStringContainsString( "array( '" . $was . "', '" . $now . "' )", $v111, $now . ' replaces it in v111' );
			// v133 later moves the Property heading on again.
			if ( 'Inside the accessible holiday bungalow, room by room' === $now ) {
				$this->assertStringContainsString( "'" . $now . "', 'A ground floor holiday cottage with disabled access'", $this->migrations() );
				continue;
			}
			$this->assertStringContainsString( "'" . $now . "'", $defaults, $now . ' is seeded' );
		}
		$seo = (string) file_get_contents( dirname( __DIR__ ) . '/inc/seo-content-seed-meta.php' );
		foreach ( array( 'Funding and grants for a disabled holiday', 'Is Whitstable wheelchair friendly? A local access guide', 'Accessible travel guides from a Whitstable bungalow' ) as $title ) {
			$this->assertStringContainsString( "'" . $title . "'", $body, $title . ' is migrated' );
			// v133 moves the Funding title on; new installs start there.
			$seeded = 'Funding and grants for a disabled holiday' === $title ? 'Grants for disabled holidays and other ways to pay' : ( self::LIVE_TITLES[ $title ] ?? $title );
			$this->assertStringContainsString( "'" . $seeded . "'", $seo, $seeded . ' is seeded' );
		}
		// Funding titles from every era: with and without the site name, and the fresh-install seed.
		$this->assertStringContainsString( "'Funding an accessible holiday | Restwell Retreats',", $body );
		$this->assertStringContainsString( "'Funding an accessible holiday, and who we invoice',", $body );
	}

	public function test_batch_a_posts_only_replace_what_was_shipped() {
		$body = $this->function_body( $this->migrations(), 'restwell_migrate_batch_a_posts_v97' );
		// A body is swapped only while its text still matches the shipped seed.
		$this->assertStringContainsString( 'restwell_post_text_fingerprint( $post->post_content ) === $old[\'text\']', $body );
		// Every other field only while it still equals its old seeded value.
		$this->assertStringContainsString( '$post->post_title === $old[\'title\']', $body );
		$this->assertStringContainsString( 'trim( $post->post_excerpt ) === $old[\'excerpt\']', $body );
		$this->assertStringContainsString( '(string) get_post_meta( $post->ID, $key, true ) === $old[ $key ]', $body );
		// New values come from the same articles the seeder uses.
		$this->assertStringContainsString( 'restwell_get_priority_blog_post_articles()', $body );
		$this->assertStringContainsString( "update_option( 'restwell_batch_a_posts_v97', '1'", $body );
	}

	public function test_pricing_faq_heading_swap_only_replaces_the_july_seeds() {
		$body = $this->function_body( $this->migrations(), 'restwell_migrate_pricing_faq_heading_v90' );
		$this->assertStringContainsString( 'restwell_replace_stale_page_copy(', $body );
		$this->assertStringContainsString( "'pricing_faq_label'   => array( 'FAQ', 'Money questions' ),", $body );
		$this->assertStringContainsString( "'pricing_faq_heading' => array( 'Common questions about pricing', 'Questions about prices' ),", $body );
		$this->assertStringContainsString( "update_option( 'restwell_pricing_faq_heading_v90', '1'", $body );
		// The template reads the fields, with the same copy as its fallback.
		$template = (string) file_get_contents( dirname( __DIR__ ) . '/template-pricing.php' );
		$this->assertStringContainsString( "\$pricing_txt( 'pricing_faq_label', __( 'Money questions', 'restwell-retreats' ) )", $template );
		$this->assertStringContainsString( "\$pricing_txt( 'pricing_faq_heading', __( 'Questions about prices', 'restwell-retreats' ) )", $template );
		$this->assertStringContainsString( "'pricing_faq_intro',", $template );
	}

	public function test_pricing_faq_swap_moves_whole_pairs_to_the_shipped_defaults() {
		$body = $this->function_body( $this->migrations(), 'restwell_migrate_pricing_faq_v89' );
		// A slot moves only while its question and its answer are both the old seed.
		$this->assertStringContainsString( 'continue 2;', $body );
		$this->assertStringContainsString( "restwell_replace_stale_page_copy( array( 'pricing' => \$fields ) );", $body );
		$this->assertStringContainsString( "update_option( 'restwell_pricing_faq_v89', '1'", $body );
		// It, or Batch B (v99) after it, writes exactly what a fresh install seeds.
		$later = $this->function_body( $this->migrations(), 'restwell_migrate_page_copy_batch_b_v99' );
		require_once dirname( __DIR__ ) . '/inc/pricing.php';
		foreach ( restwell_get_pricing_faq_defaults() as $row ) {
			$this->assertStringContainsString( "'" . $row['q'] . "'", $body );
			$this->assertTrue( false !== strpos( $body, "'" . $row['a'] . "'" ) || false !== strpos( $later, "'" . $row['a'] . "'" ), $row['q'] . ' answer is migrated' );
		}
	}

	public function test_home_blog_cleanup_never_touches_the_front_or_posts_page() {
		$body = $this->function_body( $this->migrations(), 'restwell_migrate_dedupe_home_blog_v83' );
		$this->assertStringContainsString( "get_option( 'page_on_front', 0 )", $body );
		$this->assertStringContainsString( "get_option( 'page_for_posts', 0 )", $body );
		$this->assertStringContainsString( "'post__not_in'     => \$protected", $body );
		// Only empty, template-less pages with the same title are trashed, never deleted.
		$this->assertStringContainsString( "'' !== trim( (string) \$dupe->post_content )", $body );
		$this->assertStringContainsString( 'wp_trash_post(', $body );
		$this->assertStringNotContainsString( 'wp_delete_post(', $body );
	}

	public function test_page_creation_lock_is_an_atomic_insert() {
		$runner = (string) file_get_contents( dirname( __DIR__ ) . '/inc/theme-setup/runner.php' );
		$body   = $this->function_body( $runner, 'restwell_take_page_creation_lock' );
		$this->assertStringContainsString( 'INSERT IGNORE INTO', $body );
		$this->assertStringContainsString( '1 === (int) $won', $body );
		// A request that waited must not trust its cached "not found" lookups.
		$this->assertStringContainsString( "wp_cache_delete( 'last_changed', 'posts' )", $body );
		$this->assertStringNotContainsString( "add_option( 'restwell_ensure_pages_lock'", $runner );
	}

	public function test_seo_seed_matches_live_slugs_and_titles_have_no_glued_site_name() {
		$seo = (string) file_get_contents( dirname( __DIR__ ) . '/inc/seo-content-seed-meta.php' );
		$this->assertStringNotContainsString( '. $name', $seo, 'The title tag adds the site name; seeding it glued on read "…KentRestwell Retreats".' );
		$this->assertStringContainsString( "'funding-and-support'", $seo, 'The Funding page slug needs its own seed row.' );
		$share = (string) file_get_contents( dirname( __DIR__ ) . '/inc/seo/seo-social-meta.php' );
		$this->assertStringContainsString( 'restwell_get_default_share_image_filename_map()', $share );
	}

	public function test_guide_searches_v136_retargets_by_fingerprint_and_publishes_the_grants_guide() {
		$body = $this->function_body( $this->migrations(), 'restwell_migrate_guide_searches_v136' );
		foreach ( array( 'fatigue-friendly-whitstable-coastal-day', 'personal-budget-short-break-care-act', 'chc-respite-holiday-accommodation-uk', 'carers-respite-holiday-guide', 'holiday-grants-for-carers' ) as $slug ) {
			$this->assertStringContainsString( "'" . $slug . "'", $body );
		}
		$seo = (string) file_get_contents( dirname( __DIR__ ) . '/inc/seo-content-seed-meta.php' );
		foreach ( array( 'accessible days out kent', 'do social services pay for holidays', 'does the nhs pay for respite care', 'holiday grants for carers' ) as $kp ) {
			$this->assertStringContainsString( "'" . $kp . "'", $seo );
		}
		$a = (string) file_get_contents( dirname( __DIR__ ) . '/inc/seo-content-seed-blog-cluster-a.php' );
		$this->assertStringContainsString( 'function restwell_get_blog_post_holiday_grants_for_carers_html()', $a );
		// Care is never implied free: the guide only offers Continuity's quote.
		$this->assertStringNotContainsString( 'separately', $a );
	}
}
