<?php
/** Templates, form handlers and admin hooks call CRM code through this class, not the restwell_crm_* helpers directly. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Restwell_Crm_Gateway {

	public function save_enquiry( array $data ): array {
		if ( ! function_exists( 'restwell_crm_save_enquiry' ) ) {
			return array(
				'id'           => false,
				'is_duplicate' => false,
			);
		}
		return restwell_crm_save_enquiry( $data );
	}

	public function save_faq_submission( array $data ) {
		if ( ! function_exists( 'restwell_faq_save_submission' ) ) {
			return false;
		}
		return restwell_faq_save_submission( $data );
	}

	public function mark_faq_notify_sent( int $id ): void {
		if ( function_exists( 'restwell_faq_mark_notify_sent' ) ) {
			restwell_faq_mark_notify_sent( $id );
		}
	}

	public function add_enquiry_note( int $enquiry_id, string $note ): void {
		if ( function_exists( 'restwell_crm_add_note' ) ) {
			restwell_crm_add_note( $enquiry_id, $note );
		}
	}

	public function apply_status_change( int $id, string $new_status, string $context = 'detail' ): bool {
		if ( ! function_exists( 'restwell_crm_apply_status_change' ) ) {
			return false;
		}
		return restwell_crm_apply_status_change( $id, $new_status, $context );
	}

	public function mark_faq_marketing_sync_failed( int $row_id ): void {
		if ( $row_id < 1 ) {
			return;
		}
		global $wpdb;
		if ( ! defined( 'RESTWELL_FAQ_TABLE' ) ) {
			return;
		}
		$faq_table = $wpdb->prefix . RESTWELL_FAQ_TABLE;
		$wpdb->update(
			$faq_table,
			array( 'marketing_sync_failed' => 1 ),
			array( 'id' => $row_id ),
			array( '%d' ),
			array( '%d' )
		);
	}
}
