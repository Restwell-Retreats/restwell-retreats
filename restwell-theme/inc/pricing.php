<?php
/** Single source for rates, peak dates, deposit rules and care guide rates. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function restwell_get_pricing(): array {
	$seasons = array(
		'off_peak' => array(
			'label'          => __( 'Off-peak season', 'restwell-retreats' ),
			'full_week'      => 1300,
			'midweek_night'  => 185,
			'weekend_night'  => 235,
		),
		'peak'     => array(
			'label'          => __( 'Peak season', 'restwell-retreats' ),
			'full_week'      => 1400,
			'midweek_night'  => 200,
			'weekend_night'  => 255,
		),
	);

	$peak_ranges = array(
		array(
			'start'       => '2026-07-22',
			'end'         => '2026-09-01',
			'label'       => '22 July to 1 September 2026',
			'label_short' => 'Summer 2026',
		),
		array(
			'start'       => '2026-10-26',
			'end'         => '2026-11-01',
			'label'       => '26 October to 1 November 2026',
			'label_short' => 'Autumn half-term',
		),
		array(
			'start'       => '2026-12-21',
			'end'         => '2027-01-03',
			'label'       => '21 December 2026 to 3 January 2027',
			'label_short' => 'Christmas',
		),
		array(
			'start'       => '2027-02-15',
			'end'         => '2027-02-21',
			'label'       => '15 to 21 February 2027',
			'label_short' => 'February half-term',
		),
		array(
			'start'       => '2027-03-29',
			'end'         => '2027-04-11',
			'label'       => '29 March to 11 April 2027',
			'label_short' => 'Easter',
		),
		array(
			'start'       => '2027-05-31',
			'end'         => '2027-06-06',
			'label'       => '31 May to 6 June 2027',
			'label_short' => 'Spring bank holiday',
		),
		array(
			'start'       => '2027-07-22',
			'end'         => '2027-09-01',
			'label'       => '22 July to 1 September 2027',
			'label_short' => 'Summer 2027',
		),
	);

	$care = array(
		'provider'     => 'Continuity of Care Services',
		// Figures from the Continuity fee sheet; update valid_* with them.
		'valid_from'   => '2026-09-01',
		'valid_to'     => '2027-08-31',
		'valid_label'  => '1 September 2027',
		'guide_intro'  => __( 'Think of them as starting points: because the right support depends entirely on what each guest needs, your final cost is tailored to you and confirmed after a free, no-obligation conversation with the care team. Nobody is quoted a figure before we understand what would actually help.', 'restwell-retreats' ),
		'rows'         => array(
			array(
				'key'             => 'day_personal',
				'type'            => 'Personal, social, sit-in and escort care (7am to 10pm)',
				'type_short'      => __( 'Daytime personal care', 'restwell-retreats' ),
				'weekday_display' => '£36.38 per hour',
				'weekend_display' => '£43.31 per hour',
				'weekday_from'    => 36.38,
				'weekend_from'    => 43.31,
				'unit'            => 'hour',
			),
			array(
				'key'             => 'overnight_personal',
				'type'            => 'Personal care overnight (10pm to 7am)',
				'type_short'      => __( 'Overnight personal care', 'restwell-retreats' ),
				'weekday_display' => '£42.16 per hour',
				'weekend_display' => '£51.54 per hour',
				'weekday_from'    => 42.16,
				'weekend_from'    => 51.54,
				'unit'            => 'hour',
			),
			array(
				'key'             => 'domestic',
				'type'            => 'Domestic care (7am to 10pm)',
				'type_short'      => __( 'Domestic care', 'restwell-retreats' ),
				'weekday_display' => '£36.38 per hour',
				'weekend_display' => 'Not available at weekends',
				'weekday_from'    => 36.38,
				'weekend_from'    => null,
				'unit'            => 'hour',
			),
			array(
				'key'             => 'complex_day',
				'type'            => 'Complex care (7am to 10pm)',
				'type_short'      => __( 'Complex care', 'restwell-retreats' ),
				'weekday_display' => '£40.43 per hour',
				'weekend_display' => '£48.51 per hour',
				'weekday_from'    => 40.43,
				'weekend_from'    => 48.51,
				'unit'            => 'hour',
			),
			array(
				'key'             => 'complex_overnight',
				'type'            => 'Complex care overnight (10pm to 7am)',
				'type_short'      => __( 'Overnight complex care', 'restwell-retreats' ),
				'weekday_display' => '£46.20 per hour',
				'weekend_display' => '£53.13 per hour',
				'weekday_from'    => 46.20,
				'weekend_from'    => 53.13,
				'unit'            => 'hour',
			),
			array(
				'key'             => 'sleep_in',
				'type'            => 'Sleep-in night, fixed rate (10pm to 7am)',
				'type_short'      => __( 'Sleep-in night', 'restwell-retreats' ),
				'weekday_display' => '£242.49 standard, £287.74 complex',
				'weekend_display' => '£242.49 standard, £307.82 complex',
				'weekday_from'    => 242.49,
				'weekend_from'    => 242.49,
				'unit'            => 'night',
			),
			array(
				'key'             => 'waking_night',
				'type'            => 'Waking night, fixed rate (10pm to 7am)',
				'type_short'      => __( 'Waking night', 'restwell-retreats' ),
				'weekday_display' => '£323.00 standard, £323.00 complex',
				'weekend_display' => '£323.00 standard, £350.92 complex',
				'weekday_from'    => 323.00,
				'weekend_from'    => 323.00,
				'unit'            => 'night',
			),
		),
		'notes'        => array(
			__( 'A one-off £30 fee applies when setting up your initial care package.', 'restwell-retreats' ),
			__( 'Escort outings, such as hospital appointments or shopping trips, are charged at 50p per mile plus any parking.', 'restwell-retreats' ),
			__( 'Bank holidays are charged at double the standard rate. Christmas Day, Boxing Day and New Year\'s Day are charged at treble, as is New Year\'s Eve after 7pm.', 'restwell-retreats' ),
			__( 'Care is optional. Tell us what you need when you enquire and Continuity will put together a clear quote.', 'restwell-retreats' ),
		),
	);

	$off_peak_low  = (int) $seasons['off_peak']['midweek_night'];
	$peak_high     = (int) $seasons['peak']['full_week'];
	$price_range   = '£' . number_format_i18n( $off_peak_low ) . '-£' . number_format_i18n( $peak_high );

	$data = array(
		'currency'                 => 'GBP',
		'currency_symbol'          => '£',
		'deposit_percent'          => 50,
		'balance_due_days_before'  => 7,
		'minimum_nights'           => 0,
		'security_deposit'         => false,
		'cleaning_fee'             => false,
		'check_in'                 => '15:00',
		'check_out'                => '11:00',
		'seasons'                  => $seasons,
		'peak_ranges'              => $peak_ranges,
		'care'                     => $care,
		'price_range_schema'       => $price_range,
	);

	return apply_filters( 'restwell_pricing', $data );
}

/** Pricing and Terms both read this, so the payment copy cannot drift. */
function restwell_get_payment_timeline(): array {
	$pricing = restwell_get_pricing();

	return array(
		'deposit_percent'         => isset( $pricing['deposit_percent'] ) ? (int) $pricing['deposit_percent'] : 50,
		'balance_due_days_before' => isset( $pricing['balance_due_days_before'] ) ? (int) $pricing['balance_due_days_before'] : 7,
		'balance_due_clause'      => __( 'no later than one week before arrival', 'restwell-retreats' ),
		'balance_due_clause_you'  => __( 'no later than one week before you arrive', 'restwell-retreats' ),
		'check_in'                => isset( $pricing['check_in'] ) ? (string) $pricing['check_in'] : '15:00',
		'check_out'               => isset( $pricing['check_out'] ) ? (string) $pricing['check_out'] : '11:00',
	);
}

function restwell_get_terms_payment_paragraph(): string {
	$t = restwell_get_payment_timeline();

	return sprintf(
		/* translators: 1: deposit percent, 2: balance due clause e.g. "no later than one week before arrival" */
		esc_html__( 'A %1$d%% deposit secures your dates. The balance is due %2$s unless we agree otherwise in writing. We accept bank transfer (BACS) and debit or credit card.', 'restwell-retreats' ),
		(int) $t['deposit_percent'],
		esc_html( $t['balance_due_clause'] )
	);
}

function restwell_format_gbp( $amount, ?int $decimals = null ): string {
	$amount = (float) $amount;
	if ( null !== $decimals ) {
		return '£' . number_format_i18n( $amount, max( 0, $decimals ) );
	}
	if ( abs( $amount - (int) $amount ) < 0.001 ) {
		return '£' . number_format_i18n( (int) $amount );
	}
	return '£' . number_format_i18n( $amount, 2 );
}

function restwell_is_weekend_night( string $ymd ): bool {
	$ymd = trim( $ymd );
	$dt  = DateTimeImmutable::createFromFormat( 'Y-m-d', $ymd );
	if ( ! $dt || $dt->format( 'Y-m-d' ) !== $ymd ) {
		return false;
	}
	return (int) $dt->format( 'N' ) >= 5;
}

function restwell_night_rate_gbp( string $ymd ): int {
	$ymd = trim( $ymd );
	if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $ymd ) ) {
		return 0;
	}
	$pricing = restwell_get_pricing();
	$season  = restwell_is_peak_date( $ymd ) ? 'peak' : 'off_peak';
	$field   = restwell_is_weekend_night( $ymd ) ? 'weekend_night' : 'midweek_night';
	if ( ! isset( $pricing['seasons'][ $season ][ $field ] ) ) {
		return 0;
	}
	return (int) $pricing['seasons'][ $season ][ $field ];
}

/** A run of whole weeks in one season uses the week rate; mixed-season runs stay on the nightly sum. */
function restwell_guide_stay_total( array $nights ): array {
	$unique = array();
	foreach ( $nights as $iso ) {
		$iso = trim( (string) $iso );
		if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $iso ) ) {
			$unique[ $iso ] = true;
		}
	}
	ksort( $unique );
	$list  = array_keys( $unique );
	$count = count( $list );
	if ( 0 === $count ) {
		return array(
			'nights' => 0,
			'total'  => 0,
			'weekly' => false,
		);
	}

	$sum        = 0;
	$peak_n     = 0;
	$contiguous = true;
	$prev       = null;
	foreach ( $list as $iso ) {
		$sum += restwell_night_rate_gbp( $iso );
		if ( restwell_is_peak_date( $iso ) ) {
			++$peak_n;
		}
		if ( null !== $prev ) {
			$expected = DateTimeImmutable::createFromFormat( 'Y-m-d', $prev );
			if ( ! $expected || $expected->modify( '+1 day' )->format( 'Y-m-d' ) !== $iso ) {
				$contiguous = false;
			}
		}
		$prev = $iso;
	}

	$pricing   = restwell_get_pricing();
	$week_off  = (int) $pricing['seasons']['off_peak']['full_week'];
	$week_peak = (int) $pricing['seasons']['peak']['full_week'];
	if ( $contiguous && $count >= 7 && 0 === $count % 7 ) {
		$weeks = (int) ( $count / 7 );
		if ( $peak_n === $count && $week_peak > 0 ) {
			return array(
				'nights' => $count,
				'total'  => $weeks * $week_peak,
				'weekly' => true,
			);
		}
		if ( 0 === $peak_n && $week_off > 0 ) {
			return array(
				'nights' => $count,
				'total'  => $weeks * $week_off,
				'weekly' => true,
			);
		}
	}

	return array(
		'nights' => $count,
		'total'  => $sum,
		'weekly' => false,
	);
}

function restwell_is_peak_date( string $ymd ): bool {
	$ymd = trim( $ymd );
	if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $ymd ) ) {
		return false;
	}
	$pricing = restwell_get_pricing();
	foreach ( $pricing['peak_ranges'] as $range ) {
		if ( $ymd >= $range['start'] && $ymd <= $range['end'] ) {
			return true;
		}
	}
	return false;
}

function restwell_get_pricing_price_range(): string {
	$pricing = restwell_get_pricing();
	return isset( $pricing['price_range_schema'] ) ? (string) $pricing['price_range_schema'] : '';
}

function restwell_get_peak_season_labels_sentence(): string {
	$pricing = restwell_get_pricing();
	$labels  = array();
	foreach ( $pricing['peak_ranges'] as $range ) {
		$labels[] = $range['label'];
	}
	$count = count( $labels );
	if ( 0 === $count ) {
		return '';
	}
	if ( 1 === $count ) {
		return $labels[0];
	}
	$last = array_pop( $labels );
	return implode( ', ', $labels ) . ', and ' . $last;
}

function restwell_get_peak_ranges_display(): array {
	$ranges = array();
	$today  = wp_date( 'Y-m-d' );
	foreach ( restwell_get_pricing()['peak_ranges'] as $range ) {
		// Pages are cached for days, so a period can linger a little after it ends.
		if ( (string) $range['end'] < $today ) {
			continue;
		}
		$label    = isset( $range['label_short'] ) && $range['label_short'] !== '' ? $range['label_short'] : $range['label'];
		$ranges[] = array(
			'label' => $label,
			'range' => restwell_format_peak_date_range( $range['start'], $range['end'] ),
			'year'  => substr( (string) $range['start'], 0, 4 ),
		);
	}
	return $ranges;
}

function restwell_format_peak_date_range( string $start, string $end ): string {
	$s = DateTimeImmutable::createFromFormat( 'Y-m-d', $start );
	$e = DateTimeImmutable::createFromFormat( 'Y-m-d', $end );
	if ( ! $s || ! $e || $s->format( 'Y-m-d' ) !== $start || $e->format( 'Y-m-d' ) !== $end ) {
		return trim( $start . ' to ' . $end );
	}

	if ( $s->format( 'Y-m' ) === $e->format( 'Y-m' ) ) {
		return $s->format( 'j' ) . ' – ' . $e->format( 'j M Y' );
	}
	if ( $s->format( 'Y' ) === $e->format( 'Y' ) ) {
		return $s->format( 'j M' ) . ' – ' . $e->format( 'j M Y' );
	}
	return $s->format( 'j M Y' ) . ' – ' . $e->format( 'j M Y' );
}

/** Seeds only: the page renders the saved pricing_faq_* fields. */
function restwell_get_pricing_faq_defaults(): array {
	return array(
		array(
			'q'   => 'Is care included in the bungalow price?',
			'a'   => 'No, the bungalow price covers the house and the access equipment that’s already there. Care from Continuity is optional, and they’ll give you a quote once you’ve talked through what you need. Their guide rates are above.',
			'cat' => 'care',
		),
		array(
			'q'   => 'Are there extra charges for equipment?',
			'a'   => 'The hoists, the profiling beds and the wet room equipment are all included. Anything specialist that isn’t on our list costs extra to hire, so tell us when you enquire. Please bring your own slings, because a sling needs to fit the person using it.',
			'cat' => 'booking',
		),
		array(
			'q'   => 'Does the price change if a council or the NHS pays?',
			'a'   => 'No. The price is the same whoever pays, and the only thing that changes is who we send the invoice to. <a class="text-link" href="/funding-and-support/">Funding & Support</a> explains how that works.',
			'cat' => 'funding',
		),
		array(
			'q'   => 'When do care guide rates go up?',
			'a'   => 'Care costs more at weekends, on bank holidays and for complex care. Continuity review their rates regularly, and the next review date is shown above. They’ll give you a quote once you’ve agreed the hours and tasks with them.',
			'cat' => 'care',
		),
	);
}
