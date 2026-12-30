<?php
/**
 * December 2026: the private guest area was retired. Used once, by migration v138.
 *
 * @package Restwell_Retreats
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Takes the guest area sentences out of a stored privacy policy, whichever name they used for it. */
function restwell_guest_area_privacy_wording_removed( string $html ): string {
	$pairs = array(
		array( ' If we send the arrival guide, we keep a record so we can email you a one-time access code.', '' ),
		array( ' If we give you access to Your stay, our page for booked guests, we keep your stay dates and a record of the emails we send, so we can email you a one-time sign-in code.', '' ),
		array( ' After the email code, they also keep a booked guest signed in to the arrival guide for a while.', '' ),
		array( ' After the email code, one also keeps a booked guest signed in to Your stay until the day they leave.', '' ),
		array( 'We keep enquiry, FAQ, guest guide and booking records for up to three years.', 'We keep enquiry, FAQ and booking records for up to three years.' ),
		array( 'We keep enquiry, FAQ, Your stay and booking records for up to three years.', 'We keep enquiry, FAQ and booking records for up to three years.' ),
		array( 'This is version 2026-12-09, last updated on 9 December 2026.', 'This is version 2026-12-30, last updated on 30 December 2026.' ),
		array( 'This is version 2026-12-23, last updated on 23 December 2026.', 'This is version 2026-12-30, last updated on 30 December 2026.' ),
	);
	foreach ( $pairs as $pair ) {
		$html = str_replace( $pair[0], $pair[1], $html );
	}
	return $html;
}
