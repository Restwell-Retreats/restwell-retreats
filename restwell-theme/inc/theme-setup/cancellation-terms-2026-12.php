<?php
/**
 * December 2026: the website's cancellation wording moves to the terms in
 * "Restwell Retreats – Full Cancellation & Amendment Policy" (3 December 2026).
 *
 * Each pair is the wording a site may still hold and what replaces it. Migration v139
 * swaps them in the stored Terms page and the travel insurance guide, so anything
 * edited in wp-admin around them is kept.
 *
 * @package Restwell_Retreats
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function restwell_december_cancellation_changes(): array {
	return array(
		'terms' => array(
			array(
				'<p>If you need to cancel, please tell us as soon as you can. Your refund depends on how long before arrival you cancel:</p>',
				'<p>If you need to cancel, please email us as soon as you can. The notice period runs from the day we get your email to the day you were due to arrive. Your refund depends on how long that is:</p>',
			),
			array(
				'<li><strong>More than 30 days before arrival:</strong> a full refund of everything you’ve paid.</li>',
				'<li><strong>60 days or more before arrival:</strong> a full refund of everything you’ve paid.</li>',
			),
			array(
				'<li><strong>14 to 30 days before arrival:</strong> a refund of 50% of the total booking cost.</li>',
				'<li><strong>14 to 59 days before arrival:</strong> we keep your 50% deposit and refund any balance you’ve paid.</li>',
			),
			array(
				'<li><strong>Less than 14 days before arrival:</strong> no refund.</li>' . "\n" . '</ul>',
				'<li><strong>Less than 14 days before arrival:</strong> normally no refund.</li>' . "\n" . '</ul>' . "\n" . '<p>We normally pay refunds within 10 working days of confirming your cancellation.</p>',
			),
			array(
				'If you cancel because of serious illness, injury or a care emergency, we may offer a partial refund. Or we may offer a free date change, if other dates are free.</p>',
				'If you cancel because of serious illness, injury or a care emergency, we may offer a full or partial refund. Or we may offer a free date change, if other dates are free, or another arrangement we agree with you.</p>',
			),
			array(
				'<p>We may ask for reasonable evidence, such as a letter from a doctor. We look at each case on its own merits.</p>',
				'<p>We may ask for reasonable evidence, such as a letter from a doctor. We look at each case on its own merits, so these arrangements aren’t guaranteed.</p>',
			),
			array(
				'<p>Up to 14 days before arrival, you can ask to change your dates at no extra charge. This depends on the new dates being free. Changes asked for within 14 days of arrival may carry an admin fee.</p>',
				'<p>You can ask to change your dates once at no extra charge. You need to ask at least 14 days before your original arrival date. This depends on the new dates being free, and we’ll confirm the change in writing.</p>' . "\n" . '<p>If the new dates cost more, you pay the difference. If they cost less, we’ll tell you whether we’ll refund the difference or hold it as credit for a future stay.</p>' . "\n" . '<p>A change asked for within 14 days of arrival may carry an extra charge, or be treated as a cancellation. If you cancel after changing your dates, your refund is worked out from your original arrival date.</p>',
			),
			array(
				'<p>We don’t give a refund if you leave early, or if you don’t arrive and haven’t told us beforehand.</p>',
				'<p>We don’t normally give a refund if you leave early, or if you don’t arrive and haven’t told us beforehand.</p>',
			),
			array(
				'<p>If we have to cancel your booking, you’ll get a full refund of everything you’ve paid. Or, if you prefer, you can rebook for other dates.</p>',
				'<p>If we have to cancel your booking, we’ll tell you as soon as we can. You’ll get a full refund of everything you’ve paid. Or, if you prefer and other dates are free, you can move your booking.</p>',
			),
			array(
				'Last updated: 23 October 2026.',
				'Last updated: 23 December 2026.',
			),
		),
		'guide' => array(
			array(
				'At Restwell, you get all your money back if you cancel more than 30 days before you arrive.',
				'At Restwell, you get all your money back if you cancel 60 days or more before you arrive.',
			),
			array(
				'<p>If you cancel 14 to 30 days before, you get half back, and under 14 days, there\'s no refund.</p>',
				'<p>If you cancel 14 to 59 days before, we keep your 50% deposit and refund any balance you\'ve paid. Under 14 days, there\'s normally no refund.</p>',
			),
			array(
				'After a serious illness or a care emergency, we may offer some money back or a free date change.',
				'After a serious illness or a care emergency, we may offer some or all of your money back, or a free date change.',
			),
			array(
				'Up to 14 days before you arrive, you can ask to move your dates for free.',
				'Up to 14 days before you arrive, you can ask to move your dates once for free.',
			),
		),
	);
}
