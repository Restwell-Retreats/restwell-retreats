<?php
/**
 * Public forms must work from a cached page: the page cache keeps a form's
 * HTML for a week, but a signed-out visitor's nonce lasts about a day. A
 * hard nonce check there turns real enquiries away.
 *
 * @package Restwell_Retreats
 */

class PublicFormCacheGuardTest extends PHPUnit\Framework\TestCase {

	private function source( $rel ) {
		return (string) file_get_contents( dirname( __DIR__ ) . '/' . $rel );
	}

	public function test_public_forms_use_the_cache_safe_nonce_check() {
		foreach ( array( 'inc/crm/enquire-handler.php', 'inc/faq-question-handler.php' ) as $rel ) {
			$source = $this->source( $rel );
			$this->assertStringContainsString( 'restwell_public_form_nonce_ok(', $source, $rel );
			$this->assertStringNotContainsString( 'if ( ! wp_verify_nonce(', $source, $rel . ' must not hard-fail a signed-out visitor' );
		}
	}

	public function test_signed_in_users_still_need_a_valid_nonce() {
		$source = $this->source( 'inc/crm/form-notify.php' );
		$this->assertStringContainsString( 'if ( wp_verify_nonce( $nonce, $action ) ) {', $source );
		$this->assertStringContainsString( 'return ! is_user_logged_in();', $source );
	}

	public function test_bot_checks_still_run_after_the_nonce() {
		$source = $this->source( 'inc/crm/enquire-handler.php' );
		$this->assertStringContainsString( "! empty( \$_POST['enq_website'] )", $source );
		$this->assertStringContainsString( 'restwell_form_timing_suspicious(', $source );
		$this->assertStringContainsString( "restwell_form_rate_limit_exceeded( 'enquire' )", $source );
	}
}
