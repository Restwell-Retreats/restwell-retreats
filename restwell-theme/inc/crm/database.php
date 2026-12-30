<?php
/**
 * CRM: custom table creation and schema migrations.
 *
 * @package Restwell_CRM
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Runs when the DB version changes; also moves legacy Guest Guide data out of wp_options.
function restwell_crm_maybe_create_table() {
	if ( get_option( 'restwell_crm_db_version' ) === RESTWELL_CRM_DB_VERSION ) {
		return;
	}

	global $wpdb;
	$charset_collate = $wpdb->get_charset_collate();

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';

	$enq_table = $wpdb->prefix . RESTWELL_CRM_TABLE;
	dbDelta(
		"CREATE TABLE {$enq_table} (
		id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
		submitted_at datetime NOT NULL,
		name varchar(200) NOT NULL DEFAULT '',
		email varchar(200) NOT NULL DEFAULT '',
		phone varchar(100) NOT NULL DEFAULT '',
		preferred_dates varchar(200) NOT NULL DEFAULT '',
		date_from date DEFAULT NULL,
		date_to date DEFAULT NULL,
		num_guests varchar(100) NOT NULL DEFAULT '',
		care_requirements text NOT NULL,
		accessibility text NOT NULL,
		funding_type varchar(100) NOT NULL DEFAULT '',
		contact_preference varchar(100) NOT NULL DEFAULT '',
		preferred_time varchar(100) NOT NULL DEFAULT '',
		heard_about varchar(200) NOT NULL DEFAULT '',
		utm_source varchar(100) NOT NULL DEFAULT '',
		utm_medium varchar(100) NOT NULL DEFAULT '',
		utm_campaign varchar(150) NOT NULL DEFAULT '',
		utm_content varchar(150) NOT NULL DEFAULT '',
		utm_term varchar(150) NOT NULL DEFAULT '',
		has_fbclid tinyint(1) NOT NULL DEFAULT 0,
		has_gclid tinyint(1) NOT NULL DEFAULT 0,
		landing_path varchar(255) NOT NULL DEFAULT '',
		referrer_domain varchar(190) NOT NULL DEFAULT '',
		source_label varchar(100) NOT NULL DEFAULT '',
		message text NOT NULL,
		is_urgent tinyint(1) NOT NULL DEFAULT 0,
		marketing_optin tinyint(1) NOT NULL DEFAULT 0,
		marketing_optin_at datetime DEFAULT NULL,
		privacy_consented_at datetime DEFAULT NULL,
		privacy_policy_version varchar(32) NOT NULL DEFAULT '',
		health_data_consent tinyint(1) NOT NULL DEFAULT 0,
		health_data_consented_at datetime DEFAULT NULL,
		status varchar(50) NOT NULL DEFAULT 'new',
		assigned_to bigint(20) UNSIGNED DEFAULT NULL,
		staff_notes text NOT NULL,
		follow_up_at datetime DEFAULT NULL,
		last_reminder_at datetime DEFAULT NULL,
		contacted_at datetime DEFAULT NULL,
		qualified_at datetime DEFAULT NULL,
		booked_at datetime DEFAULT NULL,
		closed_at datetime DEFAULT NULL,
		anonymised_at datetime DEFAULT NULL,
		PRIMARY KEY  (id),
		KEY status_submitted (status, submitted_at),
		KEY email_submitted (email, submitted_at),
		KEY follow_up_status (follow_up_at, status),
		KEY urgent_status (is_urgent, status),
		KEY anonymised_at (anonymised_at)
	) {$charset_collate};"
	);

	$notes_table = $wpdb->prefix . RESTWELL_NOTES_TABLE;
	dbDelta(
		"CREATE TABLE {$notes_table} (
		id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
		enquiry_id bigint(20) UNSIGNED NOT NULL,
		note text NOT NULL,
		created_at datetime NOT NULL,
		created_by bigint(20) UNSIGNED NOT NULL DEFAULT 0,
		PRIMARY KEY  (id),
		KEY enquiry_id (enquiry_id)
	) {$charset_collate};"
	);

	$guests_table = $wpdb->prefix . RESTWELL_GUESTS_TABLE;
	dbDelta(
		"CREATE TABLE {$guests_table} (
		id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
		enquiry_id bigint(20) UNSIGNED DEFAULT NULL,
		name varchar(200) NOT NULL DEFAULT '',
		email varchar(200) NOT NULL DEFAULT '',
		send_date datetime DEFAULT NULL,
		sent_at datetime DEFAULT NULL,
		confirmed_at datetime DEFAULT NULL,
		created_at datetime NOT NULL,
		anonymised_at datetime DEFAULT NULL,
		arrive_on date DEFAULT NULL,
		leave_on date DEFAULT NULL,
		balance_paid_at datetime DEFAULT NULL,
		access_off_at datetime DEFAULT NULL,
		extra_emails text DEFAULT NULL,
		paid_email_at datetime DEFAULT NULL,
		reminder_at datetime DEFAULT NULL,
		send_failed_at datetime DEFAULT NULL,
		last_sign_in_at datetime DEFAULT NULL,
		PRIMARY KEY  (id),
		KEY email (email),
		KEY anonymised_at (anonymised_at)
	) {$charset_collate};"
	);

	$faq_table = $wpdb->prefix . RESTWELL_FAQ_TABLE;
	dbDelta(
		"CREATE TABLE {$faq_table} (
		id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
		submitted_at datetime NOT NULL,
		name varchar(200) NOT NULL DEFAULT '',
		email varchar(200) NOT NULL DEFAULT '',
		phone varchar(100) NOT NULL DEFAULT '',
		question text NOT NULL,
		notify_sent tinyint(1) NOT NULL DEFAULT 0,
		marketing_optin tinyint(1) NOT NULL DEFAULT 0,
		marketing_optin_at datetime DEFAULT NULL,
		marketing_sync_failed tinyint(1) NOT NULL DEFAULT 0,
		source_url varchar(500) NOT NULL DEFAULT '',
		privacy_consented_at datetime DEFAULT NULL,
		privacy_policy_version varchar(32) NOT NULL DEFAULT '',
		anonymised_at datetime DEFAULT NULL,
		PRIMARY KEY  (id),
		KEY submitted_at (submitted_at),
		KEY email (email),
		KEY anonymised_at (anonymised_at)
	) {$charset_collate};"
	);

	// Backfill legacy enquiry consent stored in staff_notes.
	$wpdb->query(
		$wpdb->prepare(
			'UPDATE %i
			SET marketing_optin = 1,
				marketing_optin_at = COALESCE(marketing_optin_at, submitted_at)
			WHERE marketing_optin = 0
			AND staff_notes LIKE %s',
			$enq_table,
			'%Marketing updates consent: Yes%'
		)
	);

	dbDelta(
		"CREATE TABLE {$wpdb->prefix}rw_guest_records (
		id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
		enquiry_id bigint(20) UNSIGNED NOT NULL DEFAULT 0,
		booking_name varchar(200) NOT NULL DEFAULT '',
		email varchar(200) NOT NULL DEFAULT '',
		arrive_on date NOT NULL,
		leave_on date NOT NULL,
		guest_count tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
		needs_next tinyint(1) NOT NULL DEFAULT 0,
		details longtext NOT NULL,
		submitted_at datetime NOT NULL,
		PRIMARY KEY  (id),
		KEY enquiry_id (enquiry_id),
		KEY email (email)
	) {$charset_collate};"
	);

	// One-time migration from the restwell_guests option.
	$legacy_guests = get_option( 'restwell_guests', array() );
	if ( is_array( $legacy_guests ) && ! empty( $legacy_guests ) ) {
		foreach ( $legacy_guests as $g ) {
			$email = isset( $g['email'] ) ? sanitize_email( (string) $g['email'] ) : '';
			if ( ! $email ) {
				continue;
			}
			$send_date = null;
			if ( ! empty( $g['send_date'] ) ) {
				$ts = strtotime( (string) $g['send_date'] );
				if ( $ts ) {
					$send_date = gmdate( 'Y-m-d H:i:s', $ts );
				}
			}
			$sent_at = null;
			if ( ! empty( $g['sent'] ) ) {
				$sent_at = gmdate( 'Y-m-d H:i:s', (int) $g['sent'] );
			}
			$wpdb->insert(
				$guests_table,
				array(
					'name'       => isset( $g['name'] ) ? sanitize_text_field( (string) $g['name'] ) : '',
					'email'      => $email,
					'send_date'  => $send_date,
					'sent_at'    => $sent_at,
					'created_at' => current_time( 'mysql' ),
				),
				array( '%s', '%s', '%s', '%s', '%s' )
			);
		}
		delete_option( 'restwell_guests' );
	}

	update_option( 'restwell_crm_db_version', RESTWELL_CRM_DB_VERSION );
}
add_action( 'init', 'restwell_crm_maybe_create_table', 5 );
