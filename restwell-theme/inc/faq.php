<?php
/** Accordion and FAQPage JSON-LD read the same items, so the two never drift. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function restwell_get_faq_page_id(): int {
	static $faq_page_id = null;
	if ( null !== $faq_page_id ) {
		return $faq_page_id;
	}

	$pages = get_pages(
		array(
			'meta_key'   => '_wp_page_template',
			'meta_value' => 'template-faq.php',
			'number'     => 1,
		)
	);

	$faq_page_id = ( ! empty( $pages ) ) ? (int) $pages[0]->ID : 0;
	return $faq_page_id;
}

function restwell_get_faq_items( string $scope = 'faq-page' ): array {
	if ( 'pricing' === $scope ) {
		$items = array();
		$pricing_page = get_page_by_path( 'pricing', OBJECT, 'page' );
		$pricing_pid  = $pricing_page ? (int) $pricing_page->ID : 0;

		if ( $pricing_pid > 0 ) {
			for ( $i = 1; $i <= 8; $i++ ) {
				$q = (string) get_post_meta( $pricing_pid, "pricing_faq_{$i}_q", true );
				$a = (string) get_post_meta( $pricing_pid, "pricing_faq_{$i}_a", true );
				if ( $q !== '' && $a !== '' ) {
					if ( function_exists( 'restwell_normalize_editorial_dashes' ) ) {
						$q = restwell_normalize_editorial_dashes( $q );
						$a = restwell_normalize_editorial_dashes( $a );
					}
					$items[] = array(
						'q'   => $q,
						'a'   => $a,
						'cat' => 'booking',
					);
				}
			}
		}

		if ( empty( $items ) && function_exists( 'restwell_get_pricing_faq_defaults' ) ) {
			foreach ( restwell_get_pricing_faq_defaults() as $row ) {
				$items[] = array(
					'q'   => $row['q'],
					'a'   => $row['a'],
					'cat' => isset( $row['cat'] ) ? $row['cat'] : 'booking',
				);
			}
		}

		$items_out = function_exists( 'restwell_apply_property_facts_to_faq_items' )
			? restwell_apply_property_facts_to_faq_items( $items )
			: $items;
		return apply_filters( 'restwell_faq_items', $items_out, $scope, $pricing_pid );
	}

	if ( 'how-it-works' === $scope ) {
		$items    = array();
		$hiw_page = get_page_by_path( 'how-it-works', OBJECT, 'page' );
		$hiw_pid  = $hiw_page ? (int) $hiw_page->ID : 0;
		$hiw_max  = function_exists( 'restwell_get_how_it_works_faq_defaults' )
			? max( 1, count( restwell_get_how_it_works_faq_defaults() ) )
			: 4;

		if ( $hiw_pid > 0 ) {
			for ( $i = 1; $i <= $hiw_max; $i++ ) {
				$q = (string) get_post_meta( $hiw_pid, "hiw_faq_{$i}_q", true );
				$a = (string) get_post_meta( $hiw_pid, "hiw_faq_{$i}_a", true );
				if ( $q !== '' && $a !== '' ) {
					if ( function_exists( 'restwell_normalize_editorial_dashes' ) ) {
						$q = restwell_normalize_editorial_dashes( $q );
						$a = restwell_normalize_editorial_dashes( $a );
					}
					$items[] = array(
						'q'   => $q,
						'a'   => $a,
						'cat' => 'booking',
					);
				}
			}
		}

		if ( empty( $items ) && function_exists( 'restwell_get_how_it_works_faq_defaults' ) ) {
			foreach ( restwell_get_how_it_works_faq_defaults() as $row ) {
				$items[] = array(
					'q'   => $row['q'],
					'a'   => $row['a'],
					'cat' => isset( $row['cat'] ) ? $row['cat'] : 'booking',
				);
			}
		}

		$items_out = function_exists( 'restwell_apply_property_facts_to_faq_items' )
			? restwell_apply_property_facts_to_faq_items( $items )
			: $items;
		return apply_filters( 'restwell_faq_items', $items_out, $scope, $hiw_pid );
	}

	if ( 'homepage' === $scope && function_exists( 'restwell_get_homepage_faq_defaults' ) ) {
		$items = array();
		foreach ( restwell_get_homepage_faq_defaults() as $row ) {
			$items[] = array(
				'q'           => $row['question'],
				'a'           => $row['answer_html'],
				'answer_text' => $row['answer_text'],
				'cat'         => isset( $row['cat'] ) ? $row['cat'] : 'about',
			);
		}

		$items_out = function_exists( 'restwell_apply_property_facts_to_faq_items' )
			? restwell_apply_property_facts_to_faq_items( $items )
			: $items;
		return apply_filters( 'restwell_faq_items', $items_out, $scope, 0 );
	}

	$pid = restwell_get_faq_page_id();

	$items = array();

	if ( $pid > 0 ) {
		for ( $i = 1; $i <= 15; $i++ ) {
			$q   = (string) get_post_meta( $pid, "faq_{$i}_q", true );
			$a   = (string) get_post_meta( $pid, "faq_{$i}_a", true );
			$cat = (string) get_post_meta( $pid, "faq_{$i}_cat", true );
			if ( $q !== '' && $a !== '' ) {
				if ( function_exists( 'restwell_normalize_editorial_dashes' ) ) {
					$q = restwell_normalize_editorial_dashes( $q );
					$a = restwell_normalize_editorial_dashes( $a );
				}
				$items[] = array(
					'q'   => $q,
					'a'   => $a,
					'cat' => $cat !== '' ? $cat : 'about',
				);
			}
		}
	}

	if ( empty( $items ) && function_exists( 'restwell_get_faq_page_default_pairs' ) ) {
		foreach ( restwell_get_faq_page_default_pairs() as $row ) {
			$items[] = array(
				'q'   => $row['q'],
				'a'   => $row['a'],
				'cat' => isset( $row['cat'] ) ? $row['cat'] : 'about',
			);
		}
	}

	$items_out = function_exists( 'restwell_apply_property_facts_to_faq_items' )
		? restwell_apply_property_facts_to_faq_items( $items )
		: $items;
	return apply_filters( 'restwell_faq_items', $items_out, $scope, $pid );
}

/** Deliberately different from the FAQ page set, to avoid duplicate content. */
function restwell_get_how_it_works_faq_defaults(): array {
	return array(
		array(
			'q'   => __( 'How do I book a stay?', 'restwell-retreats' ),
			'a'   => __( 'Send us your dates and what you need, using the form, by email or on 01622 809881. Once we’ve checked the house fits, a 50% deposit holds your dates, and you arrive from 3pm on the day.', 'restwell-retreats' ),
			'cat' => 'booking',
		),
		array(
			'q'   => __( 'When can care be added?', 'restwell-retreats' ),
			'a'   => __( 'It’s best to mention it in your first message, even if your dates aren’t fixed yet. We don’t publish a lead time, because it depends on what you need and who’s free that week. We’ll give you a straight answer as soon as we can.', 'restwell-retreats' ),
			'cat' => 'care',
		),
		array(
			'q'   => __( 'How can I pay?', 'restwell-retreats' ),
			'a'   => __( 'You can pay by bank transfer or card. We can also invoice a council, the NHS or a grant body directly. The deposit and balance are set out on <a href="/pricing/#payment">Prices and dates</a>, and <a href="/funding-and-support/">Funding and support</a> explains the paperwork.', 'restwell-retreats' ),
			'cat' => 'funding',
		),
		array(
			'q'   => __( 'Can a council, case manager or NHS team book for me?', 'restwell-retreats' ),
			'a'   => __( 'Yes, and funded bookings are very welcome. A funder can confirm the booking with a purchase order. The deposit and balance follow the same timings as any other stay.', 'restwell-retreats' ),
			'cat' => 'funding',
		),
	);
}
