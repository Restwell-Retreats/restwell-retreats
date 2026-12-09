<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/class-restwell-crm-gateway.php';
require_once __DIR__ . '/class-restwell-enquiry-service.php';

final class Restwell_Services {

	/**
	 * @var Restwell_Crm_Gateway|null
	 */
	private static $crm_gateway = null;

	/**
	 * @var Restwell_Enquiry_Service|null
	 */
	private static $enquiry = null;

	public static function crm_gateway(): Restwell_Crm_Gateway {
		if ( null === self::$crm_gateway ) {
			self::$crm_gateway = new Restwell_Crm_Gateway();
		}
		return self::$crm_gateway;
	}

	public static function enquiry(): Restwell_Enquiry_Service {
		if ( null === self::$enquiry ) {
			self::$enquiry = new Restwell_Enquiry_Service( self::crm_gateway() );
		}
		return self::$enquiry;
	}
}

function restwell_service_crm_gateway(): Restwell_Crm_Gateway {
	return Restwell_Services::crm_gateway();
}

function restwell_service_enquiry(): Restwell_Enquiry_Service {
	return Restwell_Services::enquiry();
}

/** Back-compat wrappers that route through the gateway. */
function restwell_crm_ops_save_enquiry( array $data ): array {
	return restwell_service_crm_gateway()->save_enquiry( $data );
}

function restwell_crm_ops_save_faq_submission( array $data ) {
	return restwell_service_crm_gateway()->save_faq_submission( $data );
}

function restwell_crm_ops_apply_status_change( int $enquiry_id, string $new_status, string $context = 'detail' ): bool {
	return restwell_service_crm_gateway()->apply_status_change( $enquiry_id, $new_status, $context );
}
