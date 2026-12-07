<?php
/**
 * Enquiry form submission handler: validate, persist to CRM, email notify address, acknowledgement, redirect.
 *
 * @package Restwell_CRM
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const RESTWELL_ENQUIRE_NONCE_ACTION = 'restwell_enquire_submit';
const RESTWELL_ENQUIRE_NONCE_NAME   = 'restwell_enquire_nonce';

/**
 * Validate optional preferred date fields (site timezone “today”).
 *
 * @param string $date_from Y-m-d or empty.
 * @param string $date_to   Y-m-d or empty.
 * @return string[] Error messages (empty if OK).
 */
function restwell_validate_enquiry_dates( string $date_from, string $date_to ): array {
	$errors = array();
	$today  = current_time( 'Y-m-d' );

	$valid_ymd = static function ( string $d ): bool {
		return (bool) preg_match( '/^\d{4}-\d{2}-\d{2}$/', $d );
	};

	if ( '' !== $date_from ) {
		if ( ! $valid_ymd( $date_from ) ) {
			$errors[] = __( 'Please use a valid start date.', 'restwell-retreats' );
		} elseif ( $date_from < $today ) {
			$errors[] = __( 'Preferred start date cannot be in the past.', 'restwell-retreats' );
		}
	}
	if ( '' !== $date_to ) {
		if ( ! $valid_ymd( $date_to ) ) {
			$errors[] = __( 'Please use a valid end date.', 'restwell-retreats' );
		} elseif ( '' === $date_from && $date_to < $today ) {
			$errors[] = __( 'Preferred end date cannot be in the past.', 'restwell-retreats' );
		} elseif ( '' !== $date_from && $valid_ymd( $date_from ) && $date_to <= $date_from ) {
			// A stay needs at least one night; matches the step-2 check in shared.js.
			$errors[] = __( 'Please choose a departure date after your arrival.', 'restwell-retreats' );
		}
	}
	return $errors;
}

/**
 * Validate the optional guest count: whole number, 1 to 5 (the bungalow
 * sleeps five, and safety checks are based on that). Audit I21.
 *
 * @param string $guests Raw value, may be empty.
 * @return string[] Error messages (empty if OK).
 */
function restwell_validate_enquiry_guests( string $guests ): array {
	$guests = trim( $guests );
	if ( '' === $guests ) {
		return array();
	}
	if ( ! preg_match( '/^[0-9]+$/', $guests ) || (int) $guests < 1 || (int) $guests > 5 ) {
		return array( __( 'The bungalow sleeps up to five. Please enter a number of guests from 1 to 5.', 'restwell-retreats' ) );
	}
	return array();
}

/**
 * Render Y-m-d date pair as the human-readable `preferred_dates` string we store
 * on the enquiry row ("12 Mar 2026 - 15 Mar 2026", or "12 Mar 2026" for either
 * a start- or end-only value, or "" if neither is set).
 *
 * Centralising this means the public form (initial submission) and the admin
 * detail page (post-hoc edits) produce byte-identical strings — so the listing
 * column, CSV export, and any future filters never go out of sync.
 *
 * Note: end-only is rendered as a single date because the admin form lets a
 * staff member set just an end date (e.g. "guest is leaving on the 15th, start
 * TBC"). That input never reaches the public form, but if it ever does (custom
 * theme hack, manipulated POST), we still surface it rather than silently
 * dropping the data.
 *
 * @param string $date_from Y-m-d or empty.
 * @param string $date_to   Y-m-d or empty.
 * @return string
 */
function restwell_format_enquiry_date_range( string $date_from, string $date_to ): string {
	if ( '' !== $date_from && '' !== $date_to ) {
		return gmdate( 'j M Y', strtotime( $date_from ) ) . ' - ' . gmdate( 'j M Y', strtotime( $date_to ) );
	}
	if ( '' !== $date_from ) {
		return gmdate( 'j M Y', strtotime( $date_from ) );
	}
	if ( '' !== $date_to ) {
		return gmdate( 'j M Y', strtotime( $date_to ) );
	}
	return '';
}

/**
 * Compact stay dates for the enquiries list.
 *
 * Same-month ranges collapse to "25–27 Sep 2026" so the Dates column can
 * stay on one line. Stored `preferred_dates` is unchanged (export / emails).
 *
 * @param object $row Enquiry row (date_from, date_to, preferred_dates).
 * @return string Empty when there are no dates.
 */
function restwell_crm_format_list_dates( object $row ): string {
	$from = isset( $row->date_from ) ? (string) $row->date_from : '';
	$to   = isset( $row->date_to ) ? (string) $row->date_to : '';

	if ( '' !== $from && '' !== $to ) {
		$from_ts = strtotime( $from . ' 12:00:00' );
		$to_ts   = strtotime( $to . ' 12:00:00' );
		if ( $from_ts && $to_ts ) {
			if ( gmdate( 'Y-m', $from_ts ) === gmdate( 'Y-m', $to_ts ) ) {
				return gmdate( 'j', $from_ts ) . '–' . gmdate( 'j M Y', $to_ts );
			}
			if ( gmdate( 'Y', $from_ts ) === gmdate( 'Y', $to_ts ) ) {
				return gmdate( 'j M', $from_ts ) . ' – ' . gmdate( 'j M Y', $to_ts );
			}
			return gmdate( 'j M Y', $from_ts ) . ' – ' . gmdate( 'j M Y', $to_ts );
		}
	}

	if ( '' !== $from ) {
		$from_ts = strtotime( $from . ' 12:00:00' );
		if ( $from_ts ) {
			return gmdate( 'j M Y', $from_ts );
		}
	}

	if ( '' !== $to ) {
		$to_ts = strtotime( $to . ' 12:00:00' );
		if ( $to_ts ) {
			return gmdate( 'j M Y', $to_ts );
		}
	}

	return trim( (string) ( $row->preferred_dates ?? '' ) );
}

/**
 * Redirect back to the enquiry form with validation messages and field values.
 *
 * @param string               $redirect Base URL.
 * @param array<int, string>   $errors   Error strings.
 * @param array<string, mixed> $fields   Raw-ish field values for repopulation.
 */
function restwell_enquire_redirect_flash( string $redirect, array $errors, array $fields ): void {
	$key = wp_generate_password( 12, false, false );
	set_transient(
		'restwell_enq_flash_' . $key,
		array(
			'errors' => $errors,
			'fields' => $fields,
		),
		300
	);
	wp_safe_redirect( add_query_arg( 'enq_flash', rawurlencode( $key ), $redirect ) . '#enquiry-result' );
	exit;
}

/**
 * Allowed funding slugs stored on `funding_type` (CRM + email).
 *
 * @return string[]
 */
function restwell_enquiry_funding_allowed_slugs(): array {
	return array( '', 'self', 'kcc', 'chc', 'direct' );
}

/**
 * Normalise a posted funding value to an allowed slug.
 *
 * Accepts canonical slugs and legacy concept-form values (self-funded, etc.).
 *
 * @param string $raw Raw POST value after sanitize_key.
 * @return string One of restwell_enquiry_funding_allowed_slugs().
 */
function restwell_enquiry_normalise_funding( string $raw ): string {
	$aliases = array(
		'self-funded'     => 'self',
		'local-authority' => 'kcc',
		'nhs-chc'         => 'chc',
		'direct-payment'  => 'direct',
		'not-sure'        => '',
		'notsure'         => '',
	);
	if ( isset( $aliases[ $raw ] ) ) {
		$raw = $aliases[ $raw ];
	}
	$allowed = restwell_enquiry_funding_allowed_slugs();
	return in_array( $raw, $allowed, true ) ? $raw : '';
}

/**
 * Map funding slug to readable label for email body and CRM.
 *
 * @param string $slug Form value.
 * @return string
 */
function restwell_enquiry_funding_label( string $slug ): string {
	$labels = array(
		'self'   => __( 'Self-funded', 'restwell-retreats' ),
		'kcc'    => __( 'Local authority / KCC', 'restwell-retreats' ),
		'chc'    => __( 'NHS Continuing Healthcare', 'restwell-retreats' ),
		'direct' => __( 'Direct payment / PHB', 'restwell-retreats' ),
		''       => __( 'Not sure yet', 'restwell-retreats' ),
	);
	if ( array_key_exists( $slug, $labels ) ) {
		return $labels[ $slug ];
	}
	return $slug;
}

/**
 * Map contact-preference slug to a readable label for email and CRM.
 *
 * @param string $slug Form value (email|phone|either).
 * @return string
 */
function restwell_enquiry_contact_pref_label( string $slug ): string {
	$labels = array(
		'email'  => __( 'Email', 'restwell-retreats' ),
		'phone'  => __( 'Phone', 'restwell-retreats' ),
		'either' => __( 'Either', 'restwell-retreats' ),
	);
	return isset( $labels[ $slug ] ) ? $labels[ $slug ] : $slug;
}

/**
 * Optional “how did you hear about us” choices (slug => label).
 *
 * @return array<string, string>
 */
function restwell_enquiry_heard_about_choices(): array {
	return array(
		'google'         => __( 'Google or another search engine', 'restwell-retreats' ),
		'social'         => __( 'Facebook or Instagram', 'restwell-retreats' ),
		'continuity'     => __( 'Continuity of Care Services', 'restwell-retreats' ),
		'professional'   => __( 'A professional (OT, social worker, case manager)', 'restwell-retreats' ),
		'recommendation' => __( 'A friend, family member, or previous guest', 'restwell-retreats' ),
		'listing'        => __( 'An access listing or directory', 'restwell-retreats' ),
		'other'          => __( 'Somewhere else', 'restwell-retreats' ),
	);
}

/**
 * Normalise a posted heard-about slug.
 *
 * @param string $raw Raw POST value after sanitize_key.
 * @return string Allowed slug or empty.
 */
function restwell_enquiry_normalise_heard_about( string $raw ): string {
	$allowed = array_keys( restwell_enquiry_heard_about_choices() );
	return in_array( $raw, $allowed, true ) ? $raw : '';
}

/**
 * Combine slug + optional “somewhere else” detail for storage.
 *
 * @param string $slug   Allowed slug or empty.
 * @param string $detail Extra words when slug is other.
 * @return string Empty, a slug, or other:detail (max 200 chars).
 */
function restwell_enquiry_store_heard_about( string $slug, string $detail ): string {
	$slug   = restwell_enquiry_normalise_heard_about( $slug );
	$detail = sanitize_text_field( $detail );
	if ( 'other' === $slug && '' !== $detail ) {
		$stored = 'other:' . $detail;
		return ( strlen( $stored ) > 200 ) ? substr( $stored, 0, 200 ) : $stored;
	}
	return $slug;
}

/**
 * Map a stored enquiry row to restwell_email_enquiry_notification() input.
 *
 * @param object $row Enquiry row (rw_enquiries columns).
 * @return array<string, mixed>
 */
function restwell_enquiry_notification_data_from_row( object $row ): array {
	return array(
		'id'              => isset( $row->id ) ? absint( $row->id ) : 0,
		'name'            => isset( $row->name ) ? (string) $row->name : '',
		'email'           => isset( $row->email ) ? (string) $row->email : '',
		'phone'           => isset( $row->phone ) ? (string) $row->phone : '',
		'contact_pref'    => isset( $row->contact_preference ) ? (string) $row->contact_preference : '',
		'pref_time'       => isset( $row->preferred_time ) ? (string) $row->preferred_time : '',
		'heard_about'     => isset( $row->heard_about ) ? (string) $row->heard_about : '',
		'dates'           => isset( $row->preferred_dates ) ? (string) $row->preferred_dates : '',
		'guests'          => isset( $row->num_guests ) ? (string) $row->num_guests : '',
		'funding'         => isset( $row->funding_type ) ? (string) $row->funding_type : '',
		'care'            => isset( $row->care_requirements ) ? (string) $row->care_requirements : '',
		'access'          => isset( $row->accessibility ) ? (string) $row->accessibility : '',
		'message'         => isset( $row->message ) ? (string) $row->message : '',
		'urgent'          => ! empty( $row->is_urgent ),
		'health_consent'  => ! empty( $row->health_data_consent ),
		'marketing_optin' => ! empty( $row->marketing_optin ),
	);
}

/**
 * Human label for a stored heard-about value.
 *
 * @param string $stored Slug or other:detail.
 * @return string
 */
function restwell_enquiry_heard_about_label( string $stored ): string {
	$choices = restwell_enquiry_heard_about_choices();
	if ( isset( $choices[ $stored ] ) ) {
		return $choices[ $stored ];
	}
	if ( 0 === strpos( $stored, 'other:' ) ) {
		$detail = trim( substr( $stored, strlen( 'other:' ) ) );
		if ( '' === $detail ) {
			return $choices['other'];
		}
		return sprintf(
			/* translators: %s: visitor’s own words */
			__( 'Somewhere else — %s', 'restwell-retreats' ),
			$detail
		);
	}
	return '';
}

/**
 * Consume one-shot enquiry flash (validation errors + field values).
 *
 * @return array{errors: string[], fields: array<string, mixed>}|null
 */
function restwell_enquire_consume_flash(): ?array {
	if ( ! isset( $_GET['enq_flash'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return null;
	}
	$key = sanitize_text_field( wp_unslash( $_GET['enq_flash'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( '' === $key || ! preg_match( '/^[A-Za-z0-9]{8,32}$/', $key ) ) {
		return null;
	}
	$transient_key = 'restwell_enq_flash_' . $key;
	$data          = get_transient( $transient_key );
	delete_transient( $transient_key );
	if ( ! is_array( $data ) ) {
		return null;
	}
	$errors = isset( $data['errors'] ) && is_array( $data['errors'] ) ? $data['errors'] : array();
	$fields = isset( $data['fields'] ) && is_array( $data['fields'] ) ? $data['fields'] : array();
	return array(
		'errors' => array_values( array_filter( array_map( 'strval', $errors ) ) ),
		'fields' => $fields,
	);
}

/**
 * Process enquiry form POST: validate, save CRM, send emails, redirect.
 */
function restwell_handle_enquire_submit(): void {
	if ( ! isset( $_POST['restwell_enquire'] ) || ! isset( $_POST[ RESTWELL_ENQUIRE_NONCE_NAME ] ) ) {
		return;
	}

	$redirect = isset( $_POST['enq_redirect'] ) ? esc_url_raw( wp_unslash( $_POST['enq_redirect'] ) ) : '';
	// Only trust client-supplied redirect targets pointing back at this site.
	if ( $redirect && '' !== (string) wp_parse_url( $redirect, PHP_URL_HOST )
		&& 0 !== strcasecmp( (string) wp_parse_url( $redirect, PHP_URL_HOST ), (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) ) {
		$redirect = '';
	}
	if ( ! $redirect ) {
		$redirect = wp_get_referer();
		if ( ! $redirect ) {
			$redirect = home_url( '/enquire/' );
		}
	}

	if ( ! restwell_public_form_nonce_ok( sanitize_text_field( wp_unslash( $_POST[ RESTWELL_ENQUIRE_NONCE_NAME ] ) ), RESTWELL_ENQUIRE_NONCE_ACTION ) ) {
		restwell_enquire_redirect_flash(
			$redirect,
			array( __( 'Security check failed. Please try again.', 'restwell-retreats' ) ),
			array()
		);
	}

	// Honeypot: silent “success” for bots (no CRM row, no email).
	if ( ! empty( $_POST['enq_website'] ) ) {
		wp_safe_redirect( add_query_arg( 'sent', '1', $redirect ) . '#enquiry-result' );
		exit;
	}

	if ( restwell_form_timing_suspicious( isset( $_POST['restwell_form_opened_at'] ) ? (string) wp_unslash( $_POST['restwell_form_opened_at'] ) : '' ) ) {
		wp_safe_redirect( add_query_arg( 'sent', '1', $redirect ) . '#enquiry-result' );
		exit;
	}

	if ( restwell_form_rate_limit_exceeded( 'enquire' ) ) {
		restwell_enquire_redirect_flash(
			$redirect,
			array( __( 'Too many enquiries from your connection. Please wait before trying again, or phone us if your request is urgent.', 'restwell-retreats' ) ),
			array()
		);
	}

	$name    = isset( $_POST['enq_name'] ) ? sanitize_text_field( wp_unslash( $_POST['enq_name'] ) ) : '';
	$email   = isset( $_POST['enq_email'] ) ? sanitize_email( wp_unslash( $_POST['enq_email'] ) ) : '';
	$message = isset( $_POST['enq_message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['enq_message'] ) ) : '';

	$phone_check  = restwell_validate_submission_phone(
		isset( $_POST['enq_phone'] ) ? (string) wp_unslash( $_POST['enq_phone'] ) : ''
	);
	$phone        = $phone_check['phone'];
	$date_from    = isset( $_POST['enq_date_from'] ) ? sanitize_text_field( wp_unslash( $_POST['enq_date_from'] ) ) : '';
	$date_to      = isset( $_POST['enq_date_to'] ) ? sanitize_text_field( wp_unslash( $_POST['enq_date_to'] ) ) : '';
	$guests       = isset( $_POST['enq_guests'] ) ? sanitize_text_field( wp_unslash( $_POST['enq_guests'] ) ) : '';
	$care         = isset( $_POST['enq_care'] ) ? sanitize_textarea_field( wp_unslash( $_POST['enq_care'] ) ) : '';
	$access       = isset( $_POST['enq_accessibility'] ) ? sanitize_textarea_field( wp_unslash( $_POST['enq_accessibility'] ) ) : '';
	$funding_raw  = isset( $_POST['enq_funding'] ) ? sanitize_key( wp_unslash( $_POST['enq_funding'] ) ) : '';
	$funding      = restwell_enquiry_normalise_funding( $funding_raw );
	$urgent       = ! empty( $_POST['enq_urgent'] );
	$marketing_optin = ! empty( $_POST['enq_marketing_optin'] );
	$privacy_consent = ! empty( $_POST['enq_consent'] );
	$health_consent  = ! empty( $_POST['enq_health_consent'] );
	$contact_pref = isset( $_POST['enq_contact_preference'] ) ? sanitize_key( wp_unslash( $_POST['enq_contact_preference'] ) ) : '';
	$pref_time    = isset( $_POST['enq_preferred_time'] ) ? sanitize_text_field( wp_unslash( $_POST['enq_preferred_time'] ) ) : '';
	$heard_slug   = isset( $_POST['enq_heard_about'] ) ? sanitize_key( wp_unslash( $_POST['enq_heard_about'] ) ) : '';
	$heard_slug   = restwell_enquiry_normalise_heard_about( $heard_slug );
	$heard_other  = isset( $_POST['enq_heard_other'] ) ? sanitize_text_field( wp_unslash( $_POST['enq_heard_other'] ) ) : '';
	$heard_about  = restwell_enquiry_store_heard_about( $heard_slug, $heard_other );

	// Where the enquiry came from (hidden enq_src_* fields). Untrusted: every
	// value is cleaned, and the label worked out, in restwell_enquiry_source_from_post().
	$source_post = array();
	foreach ( array_merge( array( 'enq_src_v' ), array_values( restwell_enquiry_source_post_fields() ) ) as $source_field ) {
		if ( isset( $_POST[ $source_field ] ) && is_scalar( $_POST[ $source_field ] ) ) {
			$source_post[ $source_field ] = (string) wp_unslash( $_POST[ $source_field ] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- cleaned field by field in restwell_enquiry_source_from_post().
		}
	}
	$source = restwell_enquiry_source_from_post( $source_post );

	$fields_flash = array(
		'enq_name'               => $name,
		'enq_email'              => $email,
		'enq_phone'              => $phone,
		'enq_message'            => $message,
		'enq_date_from'          => $date_from,
		'enq_date_to'            => $date_to,
		'enq_guests'             => $guests,
		'enq_care'               => $care,
		'enq_accessibility'      => $access,
		'enq_funding'            => $funding,
		'enq_urgent'             => $urgent ? '1' : '',
		'enq_marketing_optin'    => $marketing_optin ? '1' : '',
		'enq_consent'            => $privacy_consent ? '1' : '',
		'enq_health_consent'     => $health_consent ? '1' : '',
		'enq_contact_preference' => $contact_pref,
		'enq_preferred_time'     => $pref_time,
		'enq_heard_about'        => $heard_slug,
		'enq_heard_other'        => $heard_other,
	);
	// Keep the cleaned source through a validation redirect, so a failed first
	// try (even from the Pricing dialog, which comes back to /enquire/) is not lost.
	$fields_flash['enq_src_v'] = '' !== $source['source_label'] ? '1' : '';
	foreach ( restwell_enquiry_source_post_fields() as $source_column => $source_field ) {
		$fields_flash[ $source_field ] = (string) $source[ $source_column ];
	}

	$errors = array();
	if ( '' === $name ) {
		$errors[] = __( 'Please add your name.', 'restwell-retreats' );
	}
	if ( '' === $email || ! is_email( $email ) ) {
		$errors[] = __( 'Please add a valid email address.', 'restwell-retreats' );
	}
	if ( '' !== $phone_check['error'] ) {
		$errors[] = $phone_check['error'];
	}
	if ( '' === $message ) {
		$errors[] = __( 'Please add a message so we know how to help.', 'restwell-retreats' );
	}
	if ( strlen( $message ) > 15000 ) {
		$errors[] = __( 'Your message is too long. Please shorten it slightly.', 'restwell-retreats' );
	}
	if ( ! $privacy_consent ) {
		$errors[] = __( 'Please confirm we can contact you about this enquiry, as set out in the privacy policy.', 'restwell-retreats' );
	}
	$has_health_notes = ( '' !== $care || '' !== $access );
	if ( $has_health_notes && ! $health_consent ) {
		$errors[] = __( 'Please confirm we can use the care or accessibility notes you added. Those notes can include health information.', 'restwell-retreats' );
	}
	if ( ! $has_health_notes ) {
		$health_consent = false;
	}

	$date_errors = restwell_validate_enquiry_dates( $date_from, $date_to );
	$errors      = array_merge( $errors, $date_errors, restwell_validate_enquiry_guests( $guests ) );

	if ( $errors ) {
		restwell_enquire_redirect_flash( $redirect, $errors, $fields_flash );
	}

	// Defence in depth: never persist care/access notes without Art. 9 consent.
	if ( ! $health_consent ) {
		$care   = '';
		$access = '';
	}

	// Normalise dates for storage: blank invalid pairs already rejected.
	// Shared helper so admin date edits (crm.php) produce identical strings.
	$dates = restwell_format_enquiry_date_range( $date_from, $date_to );

	$body = "Name: $name\nEmail: $email\nPhone: $phone\n";
	if ( $contact_pref ) {
		$body .= 'Preferred contact: ' . $contact_pref . "\n";
	}
	if ( $pref_time ) {
		$body .= 'Best time to call: ' . $pref_time . "\n";
	}
	if ( $heard_about ) {
		$body .= 'How they heard about us: ' . restwell_enquiry_heard_about_label( $heard_about ) . "\n";
	}
	if ( $dates ) {
		$body .= "Preferred dates: $dates\n";
	}
	if ( $guests ) {
		$body .= "Number of guests: $guests\n";
	}
	if ( $funding ) {
		$body .= 'Funding type: ' . restwell_enquiry_funding_label( $funding ) . "\n";
	}
	if ( $urgent ) {
		$body .= "\n*** URGENT - prioritised callback requested ***\n";
	}
	$policy_version = function_exists( 'restwell_privacy_policy_version' )
		? restwell_privacy_policy_version()
		: '2026-09-01';
	$body .= "\nPrivacy consent: Yes (policy " . $policy_version . ")\n";
	$body .= 'Health-data consent (care/accessibility notes): ' . ( $health_consent ? 'Yes (policy ' . $policy_version . ')' : 'No (no care/accessibility notes stored as health data)' ) . "\n";
	$body .= 'Marketing updates consent: ' . ( $marketing_optin ? 'Yes (opted in)' : 'No (not opted in)' ) . "\n";
	if ( $care ) {
		$body .= "\nCare requirements:\n$care\n";
	}
	if ( $access ) {
		$body .= "\nAccessibility needs:\n$access\n";
	}
	$body .= "\nMessage:\n$message";

	$crm_data = array(
		'name'         => $name,
		'email'        => $email,
		'phone'        => $phone,
		'dates'        => $dates,
		'date_from'    => $date_from,
		'date_to'      => $date_to,
		'guests'       => $guests,
		'care'         => $care,
		'access'       => $access,
		'funding'      => $funding,
		'contact_pref' => $contact_pref,
		'pref_time'    => $pref_time,
		'heard_about'  => $heard_about,
		'message'      => $message,
		'urgent'                 => $urgent,
		'marketing_optin'        => $marketing_optin,
		'privacy_consent'        => true,
		'privacy_policy_version' => $policy_version,
		'health_data_consent'    => $health_consent,
		'source'                 => $source,
	);

	// Payload for restwell_email_enquiry_notification(): the staff email, its
	// resend and the save-failed fallback all list the same fields.
	$staff_data = array(
		'name'            => $name,
		'email'           => $email,
		'phone'           => $phone,
		'contact_pref'    => $contact_pref,
		'pref_time'       => $pref_time,
		'heard_about'     => $heard_about,
		'dates'           => $dates,
		'guests'          => $guests,
		'funding'         => $funding,
		'care'            => $care,
		'access'          => $access,
		'message'         => $message,
		'urgent'          => $urgent,
		'health_consent'  => $health_consent,
		'marketing_optin' => $marketing_optin,
	);

	$crm_result   = restwell_service_enquiry()->persist_lead( $crm_data );
	$enquiry_id   = $crm_result['id'] ?? false;
	$is_duplicate = $crm_result['is_duplicate'] ?? false;

	if ( ! $enquiry_id ) {
		// Rare DB failure: still email staff the payload so nothing is lost.
		$to = restwell_get_submission_notify_email();
		// This fires when the database insert failed, so the email may be the
		// only copy of the enquiry. Degrade to plain text if the template is
		// unavailable for any reason.
		if ( function_exists( 'restwell_email_enquiry_notification' ) ) {
			$fallback_mail    = restwell_email_enquiry_notification( array( 'save_failed' => true ) + $staff_data );
			$subject          = $fallback_mail['subject'];
			$fallback_body    = $fallback_mail['body'];
			$fallback_headers = $fallback_mail['headers'];
		} else {
			$subject          = restwell_mail_staff_subject( 'enquiry_save_failed' );
			$fallback_body    = $body . "\r\n\r\n[CRM insert returned false]";
			$fallback_headers = array_values(
				array_filter(
					array(
						'Content-Type: text/plain; charset=UTF-8',
						restwell_mail_reply_to_header( $email ),
					)
				)
			);
		}
		restwell_wp_mail_with_retry( $to, $subject, $fallback_body, $fallback_headers );
		restwell_enquire_redirect_flash(
			$redirect,
			array(
				__( 'We could not save your enquiry just now. Our team has been emailed with your details—please try again later or call us.', 'restwell-retreats' ),
			),
			$fields_flash
		);
	}

	if ( $is_duplicate ) {
		// Visitor re-submitted the same form within 30 minutes — succeed without
		// spamming staff or the guest with duplicate emails; surface distinct copy.
		restwell_service_enquiry()->record_duplicate_submit( (int) $enquiry_id );
		wp_safe_redirect(
			add_query_arg(
				array(
					'sent'      => '1',
					'duplicate' => '1',
				),
				$redirect
			) . '#enquiry-result'
		);
		exit;
	}

	if ( $marketing_optin ) {
		$mailchimp_ok = restwell_mailchimp_upsert_marketing_contact(
			$email,
			$name,
			$phone,
			'enquire',
			array( 'enquiry-form' )
		);
		if ( ! $mailchimp_ok ) {
			restwell_service_enquiry()->record_marketing_sync_failure( (int) $enquiry_id );
		}
	}

	$staff_sent = restwell_send_enquiry_staff_notification( array( 'id' => (int) $enquiry_id ) + $staff_data );
	if ( ! $staff_sent ) {
		restwell_service_crm_gateway()->add_enquiry_note(
			(int) $enquiry_id,
			__( 'Automated note: staff notification email did not send (SMTP/mail transport). Please follow up from CRM or resend manually.', 'restwell-retreats' )
		);
	}

	$ack = restwell_email_enquiry_ack( $name, $email, $urgent );
	$ack_ok = restwell_wp_mail_with_retry( $email, $ack['subject'], $ack['body'], $ack['headers'] );
	if ( ! $ack_ok ) {
		restwell_service_crm_gateway()->add_enquiry_note(
			(int) $enquiry_id,
			__( 'Automated note: acknowledgement email to the guest may not have sent. Consider replying manually.', 'restwell-retreats' )
		);
	}

	// One-time conversion token: the thank-you page fires analytics only when it
	// consumes this, so a reload, back-navigation or shared link never counts a
	// second enquiry (audit I03). Bot "successes" above never get one.
	$args = array(
		'sent' => '1',
		'ct'   => restwell_issue_conversion_token(),
	);
	if ( $urgent ) {
		$args['urgent'] = '1';
	}
	if ( ! $staff_sent ) {
		$args['mail_warn'] = '1';
	}
	wp_safe_redirect( add_query_arg( $args, $redirect ) . '#enquiry-result' );
	exit;
}
add_action( 'template_redirect', 'restwell_handle_enquire_submit', 5 );

/**
 * Issue a single-use conversion token (30-minute transient).
 *
 * @return string
 */
function restwell_issue_conversion_token(): string {
	$token = wp_generate_password( 20, false, false );
	set_transient( 'restwell_conv_' . $token, 1, 30 * MINUTE_IN_SECONDS );
	return $token;
}

/**
 * Consume the conversion token on this request, once. True only the first
 * time a valid token is seen.
 *
 * @return bool
 */
function restwell_consume_conversion_token(): bool {
	static $result = null;
	if ( null !== $result ) {
		return $result;
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only single-use token, not a form action.
	$token  = isset( $_GET['ct'] ) ? preg_replace( '/[^A-Za-z0-9]/', '', (string) wp_unslash( $_GET['ct'] ) ) : '';
	$result = restwell_redeem_conversion_token( (string) $token );
	return $result;
}

/**
 * Redeem a conversion token: true the first time, false ever after.
 *
 * @param string $token Token from the redirect.
 * @return bool
 */
function restwell_redeem_conversion_token( string $token ): bool {
	if ( '' === $token || ! get_transient( 'restwell_conv_' . $token ) ) {
		return false;
	}
	delete_transient( 'restwell_conv_' . $token );
	return true;
}
