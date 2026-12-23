<?php
/** Guest records: cleaning, checking, saving and the 12-month delete. One row per form; the guests are encrypted together. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const RESTWELL_GUEST_RECORDS_MAX = 5;

function restwell_guest_records_table(): string {
	global $wpdb;
	return $wpdb->prefix . 'rw_guest_records';
}

function restwell_guest_records_enabled(): bool {
	return '1' === (string) get_option( 'restwell_guest_records_enabled', '0' );
}

function restwell_guest_records_can_view(): bool {
	return current_user_can( 'manage_options' );
}

/** Drops empty guests, and any passport details the law doesn't ask that guest for. */
function restwell_guest_clean_guests( $raw ): array {
	$guests = array();
	foreach ( array_slice( array_values( is_array( $raw ) ? $raw : array() ), 0, RESTWELL_GUEST_RECORDS_MAX ) as $row ) {
		$row   = is_array( $row ) ? $row : array();
		$guest = array();
		foreach ( array( 'name', 'nationality', 'id_number', 'issued', 'next' ) as $field ) {
			$value           = isset( $row[ $field ] ) && is_scalar( $row[ $field ] ) ? (string) $row[ $field ] : '';
			$value           = 'next' === $field ? sanitize_textarea_field( $value ) : sanitize_text_field( $value );
			$guest[ $field ] = mb_substr( $value, 0, 'next' === $field ? 500 : 200 );
		}
		if ( '' === restwell_guest_country_label( $guest['nationality'] ) ) {
			$guest['nationality'] = '';
		}
		if ( '' === implode( '', $guest ) ) {
			continue;
		}
		if ( '' !== $guest['nationality'] && ! restwell_guest_needs_passport( $guest['nationality'] ) ) {
			$guest['id_number'] = '';
			$guest['issued']    = '';
			$guest['next']      = '';
		}
		$guests[] = $guest;
	}
	return $guests;
}

/** Field key => message. Keys match the form's field ids, so each message lands beside its field. */
function restwell_guest_check_guests( array $guests ): array {
	if ( ! $guests ) {
		return array( 'g0-name' => __( 'Guest 1: add their full name.', 'restwell-retreats' ) );
	}
	$errors = array();
	foreach ( $guests as $i => $guest ) {
		$n = $i + 1;
		if ( '' === $guest['name'] ) {
			/* translators: %d: guest number */
			$errors[ "g{$i}-name" ] = sprintf( __( 'Guest %d: add their full name.', 'restwell-retreats' ), $n );
		}
		if ( '' === $guest['nationality'] ) {
			/* translators: %d: guest number */
			$errors[ "g{$i}-nationality" ] = sprintf( __( 'Guest %d: choose their nationality.', 'restwell-retreats' ), $n );
		}
		if ( restwell_guest_needs_passport( $guest['nationality'] ) ) {
			if ( '' === $guest['id_number'] ) {
				/* translators: %d: guest number */
				$errors[ "g{$i}-id_number" ] = sprintf( __( 'Guest %d: add their passport or ID number.', 'restwell-retreats' ), $n );
			}
			if ( '' === $guest['issued'] ) {
				/* translators: %d: guest number */
				$errors[ "g{$i}-issued" ] = sprintf( __( 'Guest %d: add where it was issued.', 'restwell-retreats' ), $n );
			}
		}
	}
	return $errors;
}

function restwell_guest_valid_date( string $ymd ): bool {
	$date = DateTime::createFromFormat( '!Y-m-d', $ymd );
	return $date && $date->format( 'Y-m-d' ) === $ymd;
}

function restwell_guest_check_dates( string $arrive, string $leave, string $today ): array {
	if ( ! restwell_guest_valid_date( $arrive ) ) {
		return array( 'arrive' => __( 'Add the date you arrive.', 'restwell-retreats' ) );
	}
	if ( ! restwell_guest_valid_date( $leave ) || $leave <= $arrive ) {
		return array( 'leave' => __( 'Add the date you leave. It must be after you arrive.', 'restwell-retreats' ) );
	}
	if ( $leave < gmdate( 'Y-m-d', strtotime( $today . ' -30 days' ) ) || $leave > gmdate( 'Y-m-d', strtotime( $today . ' +2 years' ) ) ) {
		return array( 'arrive' => __( 'Check the dates of your stay. They look too far away.', 'restwell-retreats' ) );
	}
	return array();
}

function restwell_guest_needs_next( array $guests ): bool {
	foreach ( $guests as $guest ) {
		if ( restwell_guest_needs_passport( $guest['nationality'] ) && '' === $guest['next'] ) {
			return true;
		}
	}
	return false;
}

/** 0 if it could not be encrypted or saved: details are never stored readable. */
function restwell_guest_record_save( array $record, int $id = 0 ): int {
	global $wpdb;
	$secret = restwell_guest_encrypt(
		array(
			'guests' => $record['guests'],
			'note'   => $record['note'],
		),
		restwell_guest_key()
	);
	if ( '' === $secret ) {
		return 0;
	}
	$row = array(
		'booking_name' => $record['booking_name'],
		'arrive_on'    => $record['arrive'],
		'leave_on'     => $record['leave'],
		'guest_count'  => count( $record['guests'] ),
		'needs_next'   => restwell_guest_needs_next( $record['guests'] ) ? 1 : 0,
		'details'      => $secret,
	);
	if ( $id > 0 ) {
		return false === $wpdb->update( restwell_guest_records_table(), $row, array( 'id' => $id ) ) ? 0 : $id;
	}
	$row['enquiry_id']   = (int) $record['enquiry_id'];
	$row['email']        = $record['email'];
	$row['submitted_at'] = current_time( 'mysql' );
	return $wpdb->insert( restwell_guest_records_table(), $row ) ? (int) $wpdb->insert_id : 0;
}

function restwell_guest_record_get( int $id ): ?array {
	global $wpdb;
	$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE id = %d', restwell_guest_records_table(), $id ), ARRAY_A );
	if ( ! is_array( $row ) ) {
		return null;
	}
	$details         = restwell_guest_decrypt( (string) $row['details'], restwell_guest_key() );
	$row['readable'] = null !== $details;
	$row['guests']   = $details['guests'] ?? array();
	$row['note']     = $details['note'] ?? '';
	unset( $row['details'] );
	return $row;
}

/** Everything except the encrypted details. */
function restwell_guest_records_list(): array {
	global $wpdb;
	$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT id, enquiry_id, booking_name, arrive_on, leave_on, guest_count, needs_next, submitted_at FROM %i ORDER BY arrive_on DESC, id DESC', restwell_guest_records_table() ), ARRAY_A );
	return is_array( $rows ) ? $rows : array();
}

function restwell_guest_records_for_enquiry( int $enquiry_id ): array {
	return array_values(
		array_filter(
			$enquiry_id > 0 ? restwell_guest_records_list() : array(),
			static function ( array $row ) use ( $enquiry_id ): bool {
				return (int) $row['enquiry_id'] === $enquiry_id;
			}
		)
	);
}

/** The law asks for at least 12 months. Counting from the later date covers a form sent in after the stay. */
function restwell_guest_record_delete_on( string $leave_on, string $submitted_at ): string {
	return gmdate( 'Y-m-d', strtotime( max( $leave_on, substr( $submitted_at, 0, 10 ) ) . ' +12 months +1 day' ) );
}

function restwell_guest_records_purge(): void {
	global $wpdb;
	$today = current_time( 'Y-m-d' );
	foreach ( restwell_guest_records_list() as $row ) {
		if ( restwell_guest_record_delete_on( (string) $row['leave_on'], (string) $row['submitted_at'] ) <= $today ) {
			$wpdb->delete( restwell_guest_records_table(), array( 'id' => (int) $row['id'] ), array( '%d' ) );
		}
	}
}
add_action( 'restwell_crm_retention_daily', 'restwell_guest_records_purge' );

function restwell_guest_records_register_exporter( array $exporters ): array {
	$exporters['restwell-guest-records'] = array(
		'exporter_friendly_name' => __( 'Restwell guest records', 'restwell-retreats' ),
		'callback'               => 'restwell_guest_records_export',
	);
	return $exporters;
}
add_filter( 'wp_privacy_personal_data_exporters', 'restwell_guest_records_register_exporter' );

/** Other guests' passport details stay out: the person asking is only entitled to their own. */
function restwell_guest_records_export( string $email_address, int $page = 1 ): array {
	unset( $page );
	global $wpdb;
	$data = array();
	$ids  = $wpdb->get_col( $wpdb->prepare( 'SELECT id FROM %i WHERE LOWER(email) = %s', restwell_guest_records_table(), strtolower( trim( $email_address ) ) ) );
	foreach ( $ids as $id ) {
		$record = restwell_guest_record_get( (int) $id );
		if ( ! $record ) {
			continue;
		}
		$item = array(
			__( 'Booking name', 'restwell-retreats' ) => $record['booking_name'],
			__( 'Arrived', 'restwell-retreats' )      => $record['arrive_on'],
			__( 'Left', 'restwell-retreats' )         => $record['leave_on'],
		);
		foreach ( $record['guests'] as $i => $guest ) {
			/* translators: %d: guest number */
			$label = sprintf( __( 'Guest %d', 'restwell-retreats' ), $i + 1 );
			if ( 0 === strcasecmp( trim( $guest['name'] ), trim( $record['booking_name'] ) ) ) {
				$item[ $label ] = implode( ', ', array_filter( array( $guest['name'], restwell_guest_country_label( $guest['nationality'] ), $guest['id_number'], $guest['issued'], $guest['next'] ) ) );
			} else {
				$item[ $label ] = __( 'Another guest. Ask us if this is you.', 'restwell-retreats' );
			}
		}
		$rows = array();
		foreach ( $item as $name => $value ) {
			$rows[] = array(
				'name'  => $name,
				'value' => (string) $value,
			);
		}
		$data[] = array(
			'group_id'    => 'restwell-guest-records',
			'group_label' => __( 'Restwell guest records', 'restwell-retreats' ),
			'item_id'     => 'guest-record-' . (int) $id,
			'data'        => $rows,
		);
	}
	return array(
		'data' => $data,
		'done' => true,
	);
}
