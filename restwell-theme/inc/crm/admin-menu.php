<?php
/**
 * CRM: Restwell admin menu registration.
 *
 * @package Restwell_CRM
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Priority 5 so the Guest Guide submenu can attach later.

add_action( 'admin_menu', 'restwell_crm_register_menu', 5 );

function restwell_crm_register_menu() {
	add_menu_page(
		__( 'Restwell', 'restwell-retreats' ),
		__( 'Restwell', 'restwell-retreats' ),
		restwell_crm_capability(),
		'restwell-crm',
		'restwell_crm_dashboard_page',
		'dashicons-groups',
		25
	);

	// Same slug as the parent, so it replaces the auto-generated label.
	add_submenu_page(
		'restwell-crm',
		__( 'Dashboard', 'restwell-retreats' ),
		__( 'Dashboard', 'restwell-retreats' ),
		restwell_crm_capability(),
		'restwell-crm',
		'restwell_crm_dashboard_page'
	);

	$enquiries_hook = add_submenu_page(
		'restwell-crm',
		__( 'Enquiries', 'restwell-retreats' ),
		__( 'Enquiries', 'restwell-retreats' ),
		restwell_crm_capability(),
		'restwell-enquiries',
		'restwell_crm_enquiries_page'
	);
	// Status and bulk-status POSTs redirect, so they must run before any output.
	if ( $enquiries_hook ) {
		add_action( 'load-' . $enquiries_hook, 'restwell_crm_handle_enquiries_page_posts' );
	}

	add_submenu_page(
		'restwell-crm',
		__( 'Mailing list', 'restwell-retreats' ),
		__( 'Mailing list', 'restwell-retreats' ),
		restwell_crm_capability(),
		'restwell-mailing-list',
		'restwell_crm_mailing_list_page'
	);

	// Guest Guide submenu: callback defined in inc/guest-guide.php.
	add_submenu_page(
		'restwell-crm',
		__( 'Guest Guide', 'restwell-retreats' ),
		__( 'Guest Guide', 'restwell-retreats' ),
		restwell_crm_capability(),
		'restwell-guest-guide',
		'restwell_guest_guide_settings_page'
	);
}
