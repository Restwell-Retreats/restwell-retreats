<?php
/**
 * The release photo zip import can only add images to the theme, and only for
 * people who could upload a theme anyway.
 *
 * @package Restwell_Retreats
 */

class MediaImportGuardTest extends PHPUnit\Framework\TestCase {

	private function importer() {
		return (string) file_get_contents( dirname( __DIR__ ) . '/inc/media-importer.php' );
	}

	public function test_only_image_files_are_copied_into_the_theme() {
		$source = $this->importer();
		$this->assertStringContainsString( "\$allowed = array( 'webp', 'png', 'jpg', 'jpeg', 'gif' );", $source );
		$this->assertStringContainsString( "false !== strpos( \$rel, '..' )", $source );
		// Only the assets/images folder of the zip is read.
		$this->assertStringContainsString( "array( 'restwell-theme/assets/images', 'assets/images' )", $source );
	}

	public function test_photos_go_to_the_library_once_and_variants_are_left_out() {
		$source = $this->importer();
		// A photo already in the library is counted, not added again.
		$this->assertStringContainsString( 'if ( isset( $have[ $stem ] ) ) {', $source );
		$this->assertStringContainsString( "++\$result['present'];", $source );
		// The zip's width variants (name-480w.webp) never reach the library.
		$this->assertStringContainsString( "if ( preg_match( '/-\\d+w$/', \$stem ) ) {", $source );
		// Videos only come from the library-extras folder.
		$this->assertStringContainsString( "'mp4' === \$ext && 0 === strpos( \$rel, 'library-extras/' )", $source );
		// Photos are not copied into the theme folder, which would switch the
		// site away from its Media Library copies.
		$this->assertStringContainsString( "preg_match( '#^(?:bungalow|stock|journey|library-extras)/#', \$rel )", $source );
		$this->assertStringContainsString( 'media_handle_sideload(', $source );
	}

	public function test_uploads_need_theme_rights_and_a_nonce() {
		$source = $this->importer();
		$this->assertStringContainsString( "check_ajax_referer( 'restwell_media_zip', 'nonce' );", $source );
		$this->assertStringContainsString( "if ( ! current_user_can( 'install_themes' ) ) {", $source );
		$this->assertStringContainsString( "check_admin_referer( 'restwell_media_zip', 'restwell_media_zip_nonce' );", $source );
	}

	public function test_pieces_must_arrive_in_order() {
		$source = $this->importer();
		$this->assertStringContainsString( "preg_match( '/^[a-f0-9]{16,64}$/', \$id )", $source );
		$this->assertStringContainsString( 'if ( $have !== $offset ) {', $source );
	}
}
