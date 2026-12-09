<?php
/**
 * CRM: hourly email reminders for enquiries left in "new" too long.
 *
 * At most one reminder per enquiry per repeat window. Thresholds are set in
 * Restwell → Dashboard → Settings, then filtered.
 *
 * @package Restwell_CRM
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Default. 18h carries Friday-evening enquiries to Monday without nagging about this morning's.
const RESTWELL_CRM_REMINDER_STALE_HOURS = 18;

// Default gap between reminders for one enquiry, so the hourly cron does not re-send.
const RESTWELL_CRM_REMINDER_REPEAT_HOURS = 24;

const RESTWELL_CRM_REMINDER_HOOK = 'restwell_crm_reminder_check';

function restwell_crm_reminder_clamp_hours( int $hours ): int {
	return max( 1, min( 168, $hours ) );
}

// Off by default: the team works from the shared inbox, so daily reminders are noise.
function restwell_crm_reminder_is_enabled(): bool {
	$stored = get_option( 'restwell_crm_reminder_enabled', '0' );
	$on     = '0' !== (string) $stored && '' !== (string) $stored && false !== $stored;
	return (bool) apply_filters( 'restwell_crm_reminder_enabled', $on );
}

function restwell_crm_reminder_stale_hours(): int {
	$stored = get_option( 'restwell_crm_reminder_stale_hours', false );
	$hours  = ( false === $stored || '' === $stored )
		? RESTWELL_CRM_REMINDER_STALE_HOURS
		: (int) $stored;
	$hours  = (int) apply_filters( 'restwell_crm_reminder_stale_hours', $hours );
	return restwell_crm_reminder_clamp_hours( $hours );
}

function restwell_crm_reminder_repeat_hours(): int {
	$stored = get_option( 'restwell_crm_reminder_repeat_hours', false );
	$hours  = ( false === $stored || '' === $stored )
		? RESTWELL_CRM_REMINDER_REPEAT_HOURS
		: (int) $stored;
	$hours  = (int) apply_filters( 'restwell_crm_reminder_repeat_hours', $hours );
	return restwell_crm_reminder_clamp_hours( $hours );
}

function restwell_crm_reminder_schedule_cron(): void {
	if ( ! wp_next_scheduled( RESTWELL_CRM_REMINDER_HOOK ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'hourly', RESTWELL_CRM_REMINDER_HOOK );
	}
}
add_action( 'init', 'restwell_crm_reminder_schedule_cron' );

function restwell_crm_reminder_clear_cron(): void {
	$timestamp = wp_next_scheduled( RESTWELL_CRM_REMINDER_HOOK );
	if ( $timestamp ) {
		wp_unschedule_event( $timestamp, RESTWELL_CRM_REMINDER_HOOK );
	}
	wp_clear_scheduled_hook( RESTWELL_CRM_REMINDER_HOOK );
}
add_action( 'switch_theme', 'restwell_crm_reminder_clear_cron' );

add_action( RESTWELL_CRM_REMINDER_HOOK, 'restwell_crm_reminder_run' );

// Safe to re-run: the last_reminder_at guard skips enquiries already reminded.
function restwell_crm_reminder_run(): void {
	if ( ! restwell_crm_reminder_is_enabled() ) {
		return;
	}

	$stale_hours  = restwell_crm_reminder_stale_hours();
	$repeat_hours = restwell_crm_reminder_repeat_hours();

	$dry_run = restwell_crm_reminder_is_dry_run();

	$rows = restwell_crm_reminder_fetch_stale( $stale_hours, $repeat_hours );
	if ( empty( $rows ) ) {
		return;
	}

	foreach ( $rows as $row ) {
		$recipient = restwell_get_submission_notify_email();
		if ( '' === $recipient ) {
			// Misconfigured notify address: skip rather than mail nobody.
			continue;
		}

		$mail = restwell_crm_reminder_build_email( $row, $stale_hours, $repeat_hours );

		if ( $dry_run ) {
			restwell_crm_reminder_log_dry_run( (int) $row->id, $recipient, $mail['subject'] );
			continue;
		}

		$sent = restwell_wp_mail_with_retry( $recipient, $mail['subject'], $mail['body'], $mail['headers'] );

		// Stamp even when sending fails, or a broken SMTP would re-send every hour.
		restwell_crm_reminder_mark_reminded( (int) $row->id );

		if ( function_exists( 'restwell_crm_add_note' ) ) {
			$note = $sent
				? sprintf(
					/* translators: 1: number of hours the enquiry has been "new"; 2: recipient email address. */
					__( 'Automated reminder: enquiry has been in "new" for %1$d hours; reminder email sent to %2$s.', 'restwell-retreats' ),
					(int) round( restwell_crm_reminder_age_hours( (string) $row->submitted_at ) ),
					$recipient
				)
				: sprintf(
					/* translators: %s: recipient email address that wp_mail rejected. */
					__( 'Automated reminder: tried to nudge %s but wp_mail returned false (SMTP/transport issue). Please follow up manually or check the mail log.', 'restwell-retreats' ),
					$recipient
				);
			restwell_crm_add_note( (int) $row->id, $note );
		}
	}
}

function restwell_crm_reminder_fetch_stale( int $stale_hours, int $repeat_hours ): array {
	global $wpdb;
	$table = $wpdb->prefix . RESTWELL_CRM_TABLE;

	$now            = current_time( 'mysql' );
	$stale_cutoff   = gmdate( 'Y-m-d H:i:s', strtotime( $now ) - ( $stale_hours * HOUR_IN_SECONDS ) );
	$repeat_cutoff  = gmdate( 'Y-m-d H:i:s', strtotime( $now ) - ( $repeat_hours * HOUR_IN_SECONDS ) );

	$results = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT id, name, email, phone, preferred_dates, num_guests, message,
			        is_urgent, submitted_at, last_reminder_at
			 FROM %i
			 WHERE status = 'new'
			   AND submitted_at <= %s
			   AND ( last_reminder_at IS NULL OR last_reminder_at <= %s )
			 ORDER BY is_urgent DESC, submitted_at ASC
			 LIMIT 50",
			$table,
			$stale_cutoff,
			$repeat_cutoff
		)
	);

	return is_array( $results ) ? $results : array();
}

function restwell_crm_reminder_mark_reminded( int $enquiry_id ): void {
	global $wpdb;
	$wpdb->update(
		$wpdb->prefix . RESTWELL_CRM_TABLE,
		array( 'last_reminder_at' => current_time( 'mysql' ) ),
		array( 'id' => $enquiry_id ),
		array( '%s' ),
		array( '%d' )
	);
}

function restwell_crm_reminder_build_email( object $row, int $stale_hours, int $repeat_hours = 24 ): array {
	$age_hours = (int) round( restwell_crm_reminder_age_hours( (string) $row->submitted_at ) );
	$urgent    = (int) $row->is_urgent === 1;

	$subject        = restwell_mail_staff_subject( $urgent ? 'urgent_stale_enquiry' : 'stale_enquiry', (int) $row->id );

	$crm_url = add_query_arg(
		array(
			'page' => 'restwell-enquiries',
			'view' => (int) $row->id,
		),
		admin_url( 'admin.php' )
	);

	$rows = array(
		__( 'Name', 'restwell-retreats' )  => (string) $row->name,
		__( 'Email', 'restwell-retreats' ) => (string) $row->email,
	);
	if ( '' !== (string) $row->phone ) {
		$rows[ __( 'Phone', 'restwell-retreats' ) ] = (string) $row->phone;
	}
	if ( '' !== (string) $row->preferred_dates ) {
		$rows[ __( 'Dates', 'restwell-retreats' ) ] = (string) $row->preferred_dates;
	}
	if ( '' !== (string) $row->num_guests ) {
		$rows[ __( 'Guests', 'restwell-retreats' ) ] = (string) $row->num_guests;
	}
	$rows[ __( 'Submitted', 'restwell-retreats' ) ] = mysql2date( 'D j M Y \a\t H:i', (string) $row->submitted_at );
	if ( $urgent ) {
		$rows[ __( 'Urgent', 'restwell-retreats' ) ] = __( 'Yes, flagged by the guest at submission', 'restwell-retreats' );
	}

	$body = restwell_email_staff_body(
		array(
			'label'      => __( 'Needs a follow-up', 'restwell-retreats' ),
			'heading'    => sprintf(
				/* translators: %d: enquiry ID. */
				__( 'Waiting on enquiry #%d', 'restwell-retreats' ),
				(int) $row->id
			),
			'urgent'     => $urgent,
			'intro'      => sprintf(
				/* translators: %d: number of hours since the enquiry was submitted. */
				__( 'It came in about %d hours ago and nobody has picked it up yet. Please follow up or reassign.', 'restwell-retreats' ),
				$age_hours
			),
			'rows'         => $rows,
			'quote'      => (string) $row->message,
			'button_url' => $crm_url,
			'note'       => sprintf(
				/* translators: 1: stale-threshold hours; 2: hours until another reminder. */
				__( 'Sent automatically because this enquiry crossed the %1$dh stale threshold. You will not be reminded about it again for at least %2$d hours.', 'restwell-retreats' ),
				$stale_hours,
				$repeat_hours
			),
			'preview'    => sprintf(
				/* translators: %d: number of hours since the enquiry was submitted. */
				__( 'Waiting %d hours for a reply', 'restwell-retreats' ),
				$age_hours
			),
		)
	);

	$headers = restwell_email_staff_headers( (string) $row->email );

	return array(
		'subject' => $subject,
		'body'    => $body,
		'headers' => $headers,
	);
}

// RESTWELL_CRM_REMINDER_DRY_RUN or the restwell_crm_reminder_dry_run filter: log matches, send nothing.
function restwell_crm_reminder_is_dry_run(): bool {
	if ( defined( 'RESTWELL_CRM_REMINDER_DRY_RUN' ) && RESTWELL_CRM_REMINDER_DRY_RUN ) {
		return true;
	}
	return (bool) apply_filters( 'restwell_crm_reminder_dry_run', false );
}

function restwell_crm_reminder_log_dry_run( int $enquiry_id, string $recipient, string $subject ): void {
	if ( ! defined( 'WP_DEBUG' ) || ! WP_DEBUG ) {
		return;
	}
	// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
	error_log(
		sprintf(
			'[Restwell CRM Reminder][dry-run] enquiry #%d → %s | %s',
			$enquiry_id,
			$recipient,
			$subject
		)
	);
}

function restwell_crm_reminder_age_hours( string $submitted_at ): float {
	$submitted_ts = strtotime( $submitted_at );
	if ( ! $submitted_ts ) {
		return 0.0;
	}
	$now_ts = strtotime( current_time( 'mysql' ) );
	if ( ! $now_ts ) {
		return 0.0;
	}
	return max( 0.0, ( $now_ts - $submitted_ts ) / HOUR_IN_SECONDS );
}

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	/**
	 * Manually run the stale-enquiry reminder check from the command line.
	 *
	 * ## OPTIONS
	 *
	 * [--dry-run]
	 * : Preview matches without sending email or stamping `last_reminder_at`.
	 *
	 * ## EXAMPLES
	 *
	 *   wp restwell crm-reminders run
	 *   wp restwell crm-reminders run --dry-run
	 */
	WP_CLI::add_command(
		'restwell crm-reminders run',
		static function ( array $args, array $assoc_args ): void {
			unset( $args );
			if ( ! empty( $assoc_args['dry-run'] ) ) {
				add_filter( 'restwell_crm_reminder_dry_run', '__return_true' );
				WP_CLI::log( 'Dry-run mode: no mail will be sent, no DB writes will happen.' );
			}
			restwell_crm_reminder_run();
			WP_CLI::success( 'Reminder check complete. Inspect debug.log for dry-run output.' );
		}
	);
}
