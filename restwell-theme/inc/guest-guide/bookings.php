<?php
/**
 * Your stay: saving bookings, marking the balance paid, stopping access and sending the three emails.
 *
 * @package Restwell_Retreats
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** "Friday 16 July". Noon UTC keeps the day steady whatever the server's timezone. */
function restwell_stay_date_label( string $ymd ): string {
	// An empty or loose string must not become today's date.
	if ( ! restwell_stay_valid_date( $ymd ) ) {
		return '';
	}
	return gmdate( 'l j F', (int) strtotime( $ymd . ' 12:00:00 UTC' ) );
}

/** Whole days from $from to $to (both Y-m-d); negative when $to is earlier. */
function restwell_stay_days_between( string $from, string $to ): int {
	return (int) round( ( strtotime( $to . ' 12:00:00 UTC' ) - strtotime( $from . ' 12:00:00 UTC' ) ) / DAY_IN_SECONDS );
}

/** What the wp-admin list says about a booking: array( 'label' => string, 'note' => string ). */
function restwell_stay_list_status( array $row, string $today ): array {
	$arrive = (string) ( $row['arrive_on'] ?? '' );
	$leave  = (string) ( $row['leave_on'] ?? '' );
	$note   = '';
	if ( ! empty( $row['access_off_at'] ) || ! empty( $row['anonymised_at'] ) ) {
		$label = __( 'Stopped', 'restwell-retreats' );
	} elseif ( '' === $arrive || '' === $leave ) {
		$label = __( 'No dates', 'restwell-retreats' );
	} elseif ( $today > $leave ) {
		$label = __( 'Finished', 'restwell-retreats' );
	} elseif ( ! empty( $row['balance_paid_at'] ) ) {
		$label = __( 'Balance paid', 'restwell-retreats' );
	} else {
		$label = __( 'Deposit paid', 'restwell-retreats' );
		$days  = restwell_stay_days_between( $today, $arrive );
		if ( $days <= 10 ) {
			$note = __( 'Balance due soon', 'restwell-retreats' );
		}
	}
	return array(
		'label' => $label,
		'note'  => $note,
	);
}

/** One reminder, one to three days before arrival, and not on the heels of the "arrival details are ready" email. */
function restwell_stay_reminder_due( array $row, string $today ): bool {
	if ( 'paid' !== restwell_stay_stage( $row, $today ) || ! empty( $row['reminder_at'] ) ) {
		return false;
	}
	$days = restwell_stay_days_between( $today, (string) $row['arrive_on'] );
	if ( $days < 1 || $days > 3 ) {
		return false;
	}
	$paid_mail = substr( (string) ( $row['paid_email_at'] ?? '' ), 0, 10 );
	return '' === $paid_mail || restwell_stay_days_between( $paid_mail, $today ) > 3;
}

function restwell_stay_valid_date( string $ymd ): bool {
	$d = DateTimeImmutable::createFromFormat( '!Y-m-d', $ymd );
	return $d && $d->format( 'Y-m-d' ) === $ymd;
}

/**
 * Adds a booking, or updates one when $id is given. Returns its ID, or 0 when the email is not valid
 * or the dates are not a real stay. Dates may both be left empty.
 */
function restwell_stay_save_booking( array $in, int $id = 0 ): int {
	global $wpdb;
	$email  = strtolower( trim( (string) ( $in['email'] ?? '' ) ) );
	$arrive = trim( (string) ( $in['arrive_on'] ?? '' ) );
	$leave  = trim( (string) ( $in['leave_on'] ?? '' ) );
	if ( ! is_email( $email ) ) {
		return 0;
	}
	if ( '' !== $arrive || '' !== $leave ) {
		if ( ! restwell_stay_valid_date( $arrive ) || ! restwell_stay_valid_date( $leave ) || $leave <= $arrive ) {
			return 0;
		}
	}
	$extras = array_values( array_diff( restwell_stay_clean_emails( (string) ( $in['extra_emails'] ?? '' ) ), array( $email ) ) );
	$data   = array(
		'name'         => sanitize_text_field( (string) ( $in['name'] ?? '' ) ),
		'email'        => $email,
		'arrive_on'    => '' === $arrive ? null : $arrive,
		'leave_on'     => '' === $leave ? null : $leave,
		'extra_emails' => implode( ', ', $extras ),
	);
	$table  = $wpdb->prefix . RESTWELL_GUESTS_TABLE;
	if ( $id > 0 ) {
		$old = restwell_stay_booking( $id );
		if ( ! $old ) {
			return 0;
		}
		if ( (string) ( $old['arrive_on'] ?? '' ) !== $arrive ) {
			// New dates: the reminder is owed again.
			$data['reminder_at'] = null;
		}
		$wpdb->update( $table, $data, array( 'id' => $id ) );
		return $id;
	}
	$enquiry_id         = absint( $in['enquiry_id'] ?? 0 );
	$data['enquiry_id'] = $enquiry_id > 0 ? $enquiry_id : null;
	$data['created_at'] = current_time( 'mysql' );
	$wpdb->insert( $table, $data );
	return (int) $wpdb->insert_id;
}

/** Undoing "paid" also forgets the paid email, so marking it paid again tells the guest again. */
function restwell_stay_set_paid( int $id, bool $paid ): void {
	global $wpdb;
	$data = $paid
		? array( 'balance_paid_at' => current_time( 'mysql' ) )
		: array(
			'balance_paid_at' => null,
			'paid_email_at'   => null,
		);
	$wpdb->update( $wpdb->prefix . RESTWELL_GUESTS_TABLE, $data, array( 'id' => $id ) );
}

function restwell_stay_set_access( int $id, bool $on ): void {
	global $wpdb;
	$wpdb->update(
		$wpdb->prefix . RESTWELL_GUESTS_TABLE,
		array( 'access_off_at' => $on ? null : current_time( 'mysql' ) ),
		array( 'id' => $id )
	);
}

/** The address typed on the Your stay page in wp-admin. It only ever goes to people on a booking. */
function restwell_stay_address(): string {
	$pages = get_pages(
		array(
			'meta_key'    => '_wp_page_template',
			'meta_value'  => 'page-guest-guide.php',
			'number'      => 1,
			'post_status' => 'publish',
		)
	);
	$raw   = empty( $pages ) ? '' : (string) get_post_meta( $pages[0]->ID, 'gg_address', true );
	return trim( (string) preg_replace( '/\s*\R\s*/', ', ', trim( $raw ) ) );
}

/**
 * What to record after a send. $results holds one true/false per recipient, the booker first.
 * The email counts as sent once the booker has it; a failure for anyone is still flagged for staff.
 * Without this, one bad extra address made the hourly reminder go out again and again.
 */
function restwell_stay_send_outcome( string $column, array $results, string $now ): array {
	$out = array();
	if ( ! empty( $results[0] ) ) {
		$out[ $column ] = $now;
	}
	$all = ! empty( $results ) && ! in_array( false, $results, true );
	if ( ! $all || ! empty( $out ) ) {
		$out['send_failed_at'] = $all ? null : $now;
	}
	return $out;
}

/**
 * Sends 'invite', 'paid' or 'reminder' to everyone on the booking, each with their own sign-in steps.
 * Staff on the CC list get one copy. Records the send, or the failure so the list can offer "Send again".
 */
function restwell_stay_send( int $id, string $which ): bool {
	global $wpdb;
	$row = restwell_stay_booking( $id );
	if ( ! $row || 'none' === restwell_stay_stage( $row, restwell_stay_today() ) ) {
		return false;
	}
	$url     = restwell_gg_get_guide_url();
	$address = restwell_stay_address();
	$cc      = array_values( array_filter( array_map( 'trim', explode( "\n", (string) get_option( 'restwell_guide_cc_emails', 'hello@restwellretreats.co.uk' ) ) ), 'is_email' ) );
	$columns = array(
		'invite'   => 'sent_at',
		'paid'     => 'paid_email_at',
		'reminder' => 'reminder_at',
	);
	if ( ! isset( $columns[ $which ] ) ) {
		return false;
	}
	$results = array();
	foreach ( restwell_stay_row_emails( $row ) as $i => $to ) {
		$for  = array( 'email' => $to ) + $row;
		$copy = 0 === $i ? $cc : array();
		if ( 'invite' === $which ) {
			$mail = restwell_email_stay_invite( $for, $url, $copy );
		} elseif ( 'paid' === $which ) {
			$mail = restwell_email_stay_paid( $for, $url, $address, $copy, restwell_stay_today() );
		} else {
			$mail = restwell_email_stay_reminder( $for, $url, $address, $copy );
		}
		$results[] = (bool) ( function_exists( 'restwell_wp_mail_with_retry' )
			? restwell_wp_mail_with_retry( $to, $mail['subject'], $mail['body'], $mail['headers'] )
			: wp_mail( $to, $mail['subject'], $mail['body'], $mail['headers'] ) );
	}
	$wpdb->update(
		$wpdb->prefix . RESTWELL_GUESTS_TABLE,
		restwell_stay_send_outcome( $columns[ $which ], $results, current_time( 'mysql' ) ),
		array( 'id' => $id )
	);
	return ! empty( $results ) && ! in_array( false, $results, true );
}

/** Hourly: send any reminder that has come due. A failed send is tried again next hour. */
/** True from three days before arrival up to arrival day, while the balance is not marked paid. */
function restwell_stay_unpaid_alert_due( array $row, string $today ): bool {
	if ( 'deposit' !== restwell_stay_stage( $row, $today ) || ! restwell_stay_valid_date( (string) ( $row['arrive_on'] ?? '' ) ) ) {
		return false;
	}
	$days = restwell_stay_days_between( $today, (string) $row['arrive_on'] );
	return $days >= 0 && $days <= 3;
}

/** Tells staff once per booking. Runs with the hourly reminder check. */
function restwell_stay_send_unpaid_alerts(): void {
	global $wpdb;
	$to = function_exists( 'restwell_get_submission_notify_email' ) ? (string) restwell_get_submission_notify_email() : (string) get_option( 'admin_email' );
	if ( ! is_email( $to ) ) {
		return;
	}
	$today = restwell_stay_today();
	$rows  = $wpdb->get_results(
		$wpdb->prepare(
			'SELECT * FROM %i WHERE balance_paid_at IS NULL AND access_off_at IS NULL AND arrive_on >= %s AND arrive_on <= %s',
			$wpdb->prefix . RESTWELL_GUESTS_TABLE,
			$today,
			gmdate( 'Y-m-d', strtotime( $today . ' 12:00:00 UTC' ) + 3 * DAY_IN_SECONDS )
		),
		ARRAY_A
	);
	foreach ( is_array( $rows ) ? $rows : array() as $row ) {
		$key = 'rw_stay_unpaid_alert_' . (int) $row['id'];
		if ( ! restwell_stay_unpaid_alert_due( $row, $today ) || get_transient( $key ) ) {
			continue;
		}
		$mail = restwell_email_stay_unpaid_alert( $row, admin_url( 'admin.php?page=restwell-guest-guide' ) );
		if ( wp_mail( $to, $mail['subject'], $mail['body'] ) ) {
			set_transient( $key, 1, 5 * DAY_IN_SECONDS );
		}
	}
}

/** Notes when a guest last signed in with an emailed code, for the booking list in wp-admin. */
function restwell_stay_mark_signed_in( int $id ): void {
	global $wpdb;
	if ( $id > 0 ) {
		$wpdb->update( $wpdb->prefix . RESTWELL_GUESTS_TABLE, array( 'last_sign_in_at' => current_time( 'mysql' ) ), array( 'id' => $id ) );
	}
}

function restwell_stay_send_due_reminders(): void {
	global $wpdb;
	$today = restwell_stay_today();
	$rows  = $wpdb->get_results(
		$wpdb->prepare(
			'SELECT * FROM %i WHERE reminder_at IS NULL AND balance_paid_at IS NOT NULL AND access_off_at IS NULL AND arrive_on > %s AND arrive_on <= %s',
			$wpdb->prefix . RESTWELL_GUESTS_TABLE,
			$today,
			gmdate( 'Y-m-d', strtotime( $today . ' 12:00:00 UTC' ) + 3 * DAY_IN_SECONDS )
		),
		ARRAY_A
	);
	foreach ( is_array( $rows ) ? $rows : array() as $row ) {
		if ( restwell_stay_reminder_due( $row, $today ) ) {
			restwell_stay_send( (int) $row['id'], 'reminder' );
		}
	}
}
