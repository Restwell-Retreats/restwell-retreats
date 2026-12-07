<?php
/**
 * Hero photos must load straight away: LiteSpeed's lazy loading held the
 * Home hero back behind a script (7 Dec 2026).
 *
 * @package Restwell_Retreats
 */

class HeroNoLazyGuardTest extends PHPUnit\Framework\TestCase {

	public function test_every_hero_image_opts_out_of_lazy_loading() {
		foreach ( array( 'front-page.php', 'template-parts/concept/photo-hero.php', 'single.php' ) as $rel ) {
			$source = (string) file_get_contents( dirname( __DIR__ ) . '/' . $rel );
			$this->assertStringContainsString( 'data-no-lazy="1"', $source, $rel );
			$this->assertStringContainsString( 'fetchpriority="high"', $source, $rel );
		}
		$this->assertStringContainsString( "'litespeed_media_lazy_img_cls_excludes'", (string) file_get_contents( dirname( __DIR__ ) . '/inc/performance.php' ) );
	}
}
