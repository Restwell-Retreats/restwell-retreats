<?php
/**
 * Your stay: what the signed-in page shows.
 *
 * The rows are built here, per stage, so the key safe code and WiFi are never
 * in the page at all until the balance is paid (not merely hidden).
 *
 * @package Restwell_Retreats
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** "3pm" / "11am" from the pricing settings. $which is 'check_in' or 'check_out'. */
function restwell_stay_time_label( string $which ): string {
	$fallback = 'check_out' === $which ? '11:00' : '15:00';
	$time     = function_exists( 'restwell_get_payment_timeline' ) ? (string) ( restwell_get_payment_timeline()[ $which ] ?? $fallback ) : $fallback;
	$at       = strtotime( '2000-01-01 ' . $time . ' UTC' );
	return $at ? str_replace( ':00', '', gmdate( 'g:ia', $at ) ) : ( 'check_out' === $which ? '11am' : '3pm' );
}

/** The line under "Your stay" in the hero. */
function restwell_stay_hero_line( array $row ): string {
	$arrive = (string) ( $row['arrive_on'] ?? '' );
	$leave  = (string) ( $row['leave_on'] ?? '' );
	if ( '' === $arrive || '' === $leave ) {
		return __( 'Everything for your stay at Restwell.', 'restwell-retreats' );
	}
	$dates = sprintf(
		/* translators: 1: arrival day, 2: leaving day, 3: year */
		__( 'from %1$s to %2$s %3$s', 'restwell-retreats' ),
		restwell_stay_date_label( $arrive ),
		restwell_stay_date_label( $leave ),
		substr( $leave, 0, 4 )
	);
	$first = explode( ' ', trim( (string) ( $row['name'] ?? '' ) ) )[0];
	return '' === $first
		/* translators: %s: stay dates */
		? sprintf( __( 'You’re staying %s.', 'restwell-retreats' ), $dates )
		/* translators: 1: first name, 2: stay dates */
		: sprintf( __( '%1$s, you’re staying %2$s.', 'restwell-retreats' ), $first, $dates );
}

/**
 * The "Getting here" facts as array( 'label' => string, 'html' => string ), safe to print.
 * $fields: keysafe, keysafe_where, wifi_name, wifi_pass, address, w3w, parking (as typed in wp-admin).
 */
function restwell_stay_arrival_rows( array $fields, array $row, string $stage, string $today = '' ): array {
	if ( 'deposit' !== $stage && 'paid' !== $stage ) {
		return array();
	}
	$get  = static function ( string $key ) use ( $fields ): string {
		return trim( (string) ( $fields[ $key ] ?? '' ) );
	};
	$rows = array();
	if ( 'paid' === $stage ) {
		if ( '' !== $get( 'keysafe' ) && '' !== $today && ! restwell_stay_code_open( $row, $today ) ) {
			$rows[] = array(
				'label' => __( 'Key safe code', 'restwell-retreats' ),
				/* translators: %s: day, e.g. Friday 9 July */
				'html'  => esc_html( sprintf( __( 'Your code will be here from %s, a week before you arrive.', 'restwell-retreats' ), restwell_stay_date_label( restwell_stay_code_opens_on( $row ) ) ) ),
			);
		} elseif ( '' !== $get( 'keysafe' ) ) {
			$html   = '<span class="stay-code">' . esc_html( $get( 'keysafe' ) ) . '</span>';
			$html  .= '' === $get( 'keysafe_where' ) ? '' : '<br>' . nl2br( esc_html( $get( 'keysafe_where' ) ) );
			$rows[] = array(
				'label' => __( 'Key safe code', 'restwell-retreats' ),
				'html'  => $html,
			);
		}
		if ( '' !== $get( 'wifi_name' ) || '' !== $get( 'wifi_pass' ) ) {
			$lines = array();
			if ( '' !== $get( 'wifi_name' ) ) {
				$lines[] = esc_html__( 'Network:', 'restwell-retreats' ) . ' ' . esc_html( $get( 'wifi_name' ) );
			}
			if ( '' !== $get( 'wifi_pass' ) ) {
				$lines[] = esc_html__( 'Password:', 'restwell-retreats' ) . ' ' . esc_html( $get( 'wifi_pass' ) );
			}
			$rows[] = array(
				'label' => __( 'WiFi', 'restwell-retreats' ),
				'html'  => implode( '<br>', $lines ),
			);
		}
	}
	$arrive = restwell_stay_date_label( (string) ( $row['arrive_on'] ?? '' ) );
	$leave  = restwell_stay_date_label( (string) ( $row['leave_on'] ?? '' ) );
	$in     = restwell_stay_time_label( 'check_in' );
	$out    = restwell_stay_time_label( 'check_out' );
	$rows[] = array(
		'label' => __( 'Check-in', 'restwell-retreats' ),
		/* translators: 1: time, 2: day */
		'html'  => esc_html( '' === $arrive ? sprintf( __( 'From %s', 'restwell-retreats' ), $in ) : sprintf( __( 'From %1$s on %2$s', 'restwell-retreats' ), $in, $arrive ) ),
	);
	$rows[] = array(
		'label' => __( 'Check-out', 'restwell-retreats' ),
		/* translators: 1: time, 2: day */
		'html'  => esc_html( '' === $leave ? sprintf( __( 'By %s', 'restwell-retreats' ), $out ) : sprintf( __( 'By %1$s on %2$s', 'restwell-retreats' ), $out, $leave ) ),
	);
	if ( '' !== $get( 'address' ) ) {
		$address = (string) preg_replace( '/\s*\R\s*/', ', ', $get( 'address' ) );
		$rows[]  = array(
			'label' => __( 'Address', 'restwell-retreats' ),
			'html'  => esc_html( $address )
				. '<br><a class="text-link" href="' . esc_url( 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( $address ) ) . '" target="_blank" rel="noopener noreferrer">'
				. esc_html__( 'Open in Maps', 'restwell-retreats' ) . '<span class="sr-only"> ' . esc_html__( '(opens in new tab)', 'restwell-retreats' ) . '</span></a>',
		);
	}
	if ( '' !== $get( 'w3w' ) ) {
		$words  = trim( $get( 'w3w' ), "/ \t" );
		$rows[] = array(
			'label' => __( 'what3words', 'restwell-retreats' ),
			'html'  => '<a class="text-link" href="' . esc_url( 'https://what3words.com/' . rawurlencode( $words ) ) . '" target="_blank" rel="noopener noreferrer">///' . esc_html( $words )
				. '<span class="sr-only"> ' . esc_html__( '(opens in new tab)', 'restwell-retreats' ) . '</span></a>',
		);
	}
	if ( '' !== $get( 'parking' ) ) {
		$rows[] = array(
			'label' => __( 'Parking', 'restwell-retreats' ),
			'html'  => nl2br( esc_html( $get( 'parking' ) ) ),
		);
	}
	return $rows;
}

/** Which document the book shows first: the featured one if this guest can open it, else the first they can. */
function restwell_stay_first_doc( array $docs ): string {
	$first = '';
	foreach ( $docs as $doc ) {
		if ( empty( $doc['open'] ) ) {
			continue;
		}
		if ( ! empty( $doc['featured'] ) ) {
			return (string) $doc['id'];
		}
		if ( '' === $first ) {
			$first = (string) $doc['id'];
		}
	}
	return $first;
}
