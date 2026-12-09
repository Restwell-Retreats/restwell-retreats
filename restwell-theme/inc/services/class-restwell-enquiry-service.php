<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Restwell_Enquiry_Service {

	/**
	 * CRM gateway dependency.
	 *
	 * @var Restwell_Crm_Gateway
	 */
	private $gateway;

	public function __construct( Restwell_Crm_Gateway $gateway ) {
		$this->gateway = $gateway;
	}

	public function persist_lead( array $crm_data ): array {
		return $this->gateway->save_enquiry( $crm_data );
	}

	public function record_duplicate_submit( int $enquiry_id ): void {
		if ( $enquiry_id < 1 ) {
			return;
		}
		$this->gateway->add_enquiry_note(
			$enquiry_id,
			__( 'Automated note: duplicate submit suppressed (same email within 30 minutes). No emails sent.', 'restwell-retreats' )
		);
	}

	public function record_marketing_sync_failure( int $enquiry_id ): void {
		if ( $enquiry_id < 1 ) {
			return;
		}
		$this->gateway->add_enquiry_note(
			$enquiry_id,
			__( 'Automated note: marketing opt-in was recorded, but Mailchimp sync failed. Please retry from CRM if needed.', 'restwell-retreats' )
		);
	}
}
