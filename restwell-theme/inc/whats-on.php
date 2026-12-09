<?php
/** Hand-entered events that hide themselves the day after they end, in the site timezone. No outbound requests. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const RESTWELL_WHATS_ON_SLOTS = 8;
const RESTWELL_WHATS_ON_SHOW  = 6;
// Saving the page clears slots that ended more than this many days ago.
const RESTWELL_WHATS_ON_TIDY_DAYS = 30;

function restwell_whats_on_slot_keys( int $slot ): array {
	$keys = array();
	foreach ( array( 'name', 'start', 'end', 'time', 'venue', 'url' ) as $part ) {
		$keys[ $part ] = "wg_event_{$slot}_{$part}";
	}
	return $keys;
}

function restwell_whats_on_field_definitions(): array {
	$fields = array();
	for ( $slot = 1; $slot <= RESTWELL_WHATS_ON_SLOTS; $slot++ ) {
		$keys   = restwell_whats_on_slot_keys( $slot );
		$labels = array(
			/* translators: %d: event slot number */
			'name'  => array( __( 'Event %d name (leave empty to skip this slot)', 'restwell-retreats' ), 'text' ),
			/* translators: %d: event slot number */
			'start' => array( __( 'Event %d date (needed for it to show)', 'restwell-retreats' ), 'date' ),
			/* translators: %d: event slot number */
			'end'   => array( __( 'Event %d end date (optional, for events over several days)', 'restwell-retreats' ), 'date' ),
			/* translators: %d: event slot number */
			'time'  => array( __( 'Event %d time (optional, e.g. from 10am)', 'restwell-retreats' ), 'text' ),
			/* translators: %d: event slot number */
			'venue' => array( __( 'Event %d venue or area (e.g. Long Beach)', 'restwell-retreats' ), 'text' ),
			/* translators: %d: event slot number */
			'url'   => array( __( 'Event %d link (optional, the organiser’s page)', 'restwell-retreats' ), 'url' ),
		);
		foreach ( $labels as $part => $label ) {
			$fields[ $keys[ $part ] ] = array(
				'label' => sprintf( $label[0], $slot ),
				'type'  => $label[1],
			);
		}
	}
	return $fields;
}

function restwell_whats_on_default_values(): array {
	$defaults = array();
	for ( $slot = 1; $slot <= RESTWELL_WHATS_ON_SLOTS; $slot++ ) {
		foreach ( restwell_whats_on_slot_keys( $slot ) as $key ) {
			$defaults[ $key ] = '';
		}
	}
	return $defaults;
}

function restwell_whats_on_date( $value ): string {
	$value = is_string( $value ) ? trim( $value ) : '';
	$date  = '' !== $value ? DateTimeImmutable::createFromFormat( '!Y-m-d', $value ) : false;
	return ( $date && $date->format( 'Y-m-d' ) === $value ) ? $value : '';
}

function restwell_whats_on_parse_slots( array $values ): array {
	$events = array();
	for ( $slot = 1; $slot <= RESTWELL_WHATS_ON_SLOTS; $slot++ ) {
		$keys = restwell_whats_on_slot_keys( $slot );
		$text = static function ( $part ) use ( $values, $keys ) {
			$value = $values[ $keys[ $part ] ] ?? '';
			return is_scalar( $value ) ? trim( (string) $value ) : '';
		};

		$name  = $text( 'name' );
		$start = restwell_whats_on_date( $text( 'start' ) );
		if ( '' === $name || '' === $start ) {
			continue;
		}
		$end = restwell_whats_on_date( $text( 'end' ) );
		if ( $end <= $start ) {
			$end = '';
		}
		$url    = $text( 'url' );
		$scheme = strtolower( (string) wp_parse_url( $url, PHP_URL_SCHEME ) );
		if ( ! in_array( $scheme, array( 'http', 'https' ), true ) ) {
			$url = '';
		}

		$events[] = array(
			'slot'  => $slot,
			'name'  => $name,
			'start' => $start,
			'end'   => $end,
			'time'  => $text( 'time' ),
			'venue' => $text( 'venue' ),
			'url'   => $url,
		);
	}
	return $events;
}

function restwell_whats_on_last_day( array $event ): string {
	return '' !== $event['end'] ? $event['end'] : $event['start'];
}

function restwell_whats_on_upcoming( array $events, string $today, int $limit = RESTWELL_WHATS_ON_SHOW ): array {
	$events = array_values(
		array_filter(
			$events,
			static function ( $event ) use ( $today ) {
				return restwell_whats_on_last_day( $event ) >= $today;
			}
		)
	);
	usort(
		$events,
		static function ( $a, $b ) {
			return array( $a['start'], restwell_whats_on_last_day( $a ), $a['slot'] ) <=> array( $b['start'], restwell_whats_on_last_day( $b ), $b['slot'] );
		}
	);
	return array_slice( $events, 0, $limit );
}

function restwell_whats_on_today( ?int $now = null ): string {
	$date = null === $now
		? current_datetime()
		: ( new DateTimeImmutable( '@' . $now ) )->setTimezone( wp_timezone() );
	return $date->format( 'Y-m-d' );
}

function restwell_whats_on_slot_values( int $post_id ): array {
	$values = array();
	foreach ( restwell_whats_on_default_values() as $key => $default ) {
		$values[ $key ] = (string) get_post_meta( $post_id, $key, true );
	}
	return $values;
}

function restwell_whats_on_events( int $post_id ): array {
	if ( $post_id < 1 ) {
		return array();
	}
	return restwell_whats_on_upcoming( restwell_whats_on_parse_slots( restwell_whats_on_slot_values( $post_id ) ), restwell_whats_on_today() );
}

/** Noon keeps the timestamp on the same calendar day whatever the clocks do. */
function restwell_whats_on_stamp( string $ymd ): int {
	return ( new DateTimeImmutable( $ymd . ' 12:00:00', wp_timezone() ) )->getTimestamp();
}

/** The template joins two parts with an en dash. */
function restwell_whats_on_date_parts( array $event ): array {
	$start = restwell_whats_on_stamp( $event['start'] );
	if ( '' === $event['end'] ) {
		return array(
			array(
				'iso'   => $event['start'],
				'label' => wp_date( 'j M', $start ),
			),
		);
	}
	$same_month = substr( $event['start'], 0, 7 ) === substr( $event['end'], 0, 7 );
	return array(
		array(
			'iso'   => $event['start'],
			'label' => wp_date( $same_month ? 'j' : 'j M', $start ),
		),
		array(
			'iso'   => $event['end'],
			'label' => wp_date( 'j M', restwell_whats_on_stamp( $event['end'] ) ),
		),
	);
}

function restwell_whats_on_weekdays( array $event ): string {
	$days = wp_date( 'D', restwell_whats_on_stamp( $event['start'] ) );
	if ( '' !== $event['end'] ) {
		$days .= '–' . wp_date( 'D', restwell_whats_on_stamp( $event['end'] ) );
	}
	return $days;
}

function restwell_whats_on_stale_slots( array $values, string $today ): array {
	$cutoff = ( new DateTimeImmutable( $today ) )->modify( '-' . RESTWELL_WHATS_ON_TIDY_DAYS . ' days' )->format( 'Y-m-d' );
	$stale  = array();
	foreach ( restwell_whats_on_parse_slots( $values ) as $event ) {
		if ( restwell_whats_on_last_day( $event ) < $cutoff ) {
			$stale[] = $event['slot'];
		}
	}
	return $stale;
}

/** Housekeeping only: restwell_whats_on_upcoming() already hides past events. */
function restwell_whats_on_tidy_on_save( int $post_id ): void {
	if ( ! defined( 'RESTWELL_META_NONCE_NAME' ) || ! isset( $_POST[ RESTWELL_META_NONCE_NAME ] )
		|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ RESTWELL_META_NONCE_NAME ] ) ), RESTWELL_META_NONCE_ACTION ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	if ( 'template-whitstable-guide.php' !== get_page_template_slug( $post_id ) ) {
		return;
	}
	foreach ( restwell_whats_on_stale_slots( restwell_whats_on_slot_values( $post_id ), restwell_whats_on_today() ) as $slot ) {
		foreach ( restwell_whats_on_slot_keys( $slot ) as $key ) {
			update_post_meta( $post_id, $key, '' );
		}
	}
}
// Priority 20: after restwell_save_page_content_meta_box() has stored the fields.
add_action( 'save_post_page', 'restwell_whats_on_tidy_on_save', 20 );
