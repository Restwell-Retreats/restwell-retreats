<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function restwell_theme_email_wrap_welcome( string $content, string $preview = '' ): string {
	if ( function_exists( 'restwell_email_wrap_welcome' ) ) {
		return restwell_email_wrap_welcome( $content, $preview );
	}

	$site = wp_strip_all_tags( (string) get_bloginfo( 'name' ) );
	return '<!DOCTYPE html>
<html lang="en" xmlns="http://www.w3.org/1999/xhtml" xmlns:o="urn:schemas-microsoft-com:office:office">
<head>
<meta charset="UTF-8">
<meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
<title>' . esc_html( $site ) . '</title>
</head>
<body style="margin:0;padding:0;font-family:Arial,Helvetica,sans-serif;">
' . $content . '
</body>
</html>';
}

function restwell_theme_email_invite_steps( string $email ): string {
	$inner = '<p style="margin:0 0 14px 0;font-family:Arial,Helvetica,sans-serif;font-size:12px;letter-spacing:0.14em;text-transform:uppercase;color:#9E9589;">'
		. esc_html__( 'How to open Your stay', 'restwell-retreats' )
		. '</p>
      <p style="margin:0 0 12px 0;font-family:Arial,Helvetica,sans-serif;font-size:14px;color:#2d4a52;line-height:1.55;">
        <span style="color:#D4A853;font-weight:bold;">1.</span>&nbsp; '
		. esc_html__( 'Open the link below (or the button).', 'restwell-retreats' )
		. '</p>
      <p style="margin:0 0 12px 0;font-family:Arial,Helvetica,sans-serif;font-size:14px;color:#2d4a52;line-height:1.55;">
        <span style="color:#D4A853;font-weight:bold;">2.</span>&nbsp; '
		. esc_html__( 'Enter your email:', 'restwell-retreats' )
		. ' <strong style="color:#1B4D5C;">' . esc_html( $email ) . '</strong></p>
      <p style="margin:0;font-family:Arial,Helvetica,sans-serif;font-size:14px;color:#2d4a52;line-height:1.55;">
        <span style="color:#D4A853;font-weight:bold;">3.</span>&nbsp; '
		. esc_html__( 'We’ll email you a six-digit code. Type it in and you’re in.', 'restwell-retreats' )
		. '</p>';

	if ( function_exists( 'restwell_email_panel' ) ) {
		return restwell_email_panel( $inner, '#F5EDE0' );
	}

	return '<table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%" style="margin:8px 0;border-collapse:collapse;mso-table-lspace:0pt;mso-table-rspace:0pt;">
  <tr>
    <td bgcolor="#F5EDE0" style="background-color:#F5EDE0;padding:20px 22px;font-family:Arial,Helvetica,sans-serif;">
      ' . $inner . '
    </td>
  </tr>
</table>';
}

/** Shared shell for the three Your stay emails. $paragraphs are plain text; none may hold the key safe code or WiFi password. */
function restwell_stay_email( array $row, string $subject, array $paragraphs, string $url, string $button, array $cc, string $steps_for = '' ): array {
	$name     = trim( (string) ( $row['name'] ?? '' ) );
	$greeting = '' === $name
		? __( 'Hi,', 'restwell-retreats' )
		/* translators: %s: guest first name */
		: sprintf( __( 'Hi %s,', 'restwell-retreats' ), explode( ' ', $name )[0] );

	$content = '<p style="margin:0 0 20px 0;font-family:Georgia,\'Times New Roman\',serif;font-size:17px;color:#1B4D5C;line-height:1.7;">' . esc_html( $greeting ) . '</p>';
	foreach ( $paragraphs as $text ) {
		$content .= '<p style="margin:0 0 18px 0;font-family:Arial,Helvetica,sans-serif;font-size:15px;color:#2d4a52;line-height:1.7;">' . esc_html( $text ) . '</p>';
	}
	if ( '' !== $steps_for ) {
		$content .= restwell_theme_email_invite_steps( $steps_for );
	}
	$content .= function_exists( 'restwell_email_button' )
		? restwell_email_button( $url, $button )
		: '<p style="margin:24px 0 0 0;font-family:Arial,Helvetica,sans-serif;font-size:15px;"><a href="' . esc_url( $url ) . '" style="color:#1B4D5C;font-weight:bold;">' . esc_html( $button ) . '</a></p>';
	$content .= '<p style="margin:28px 0 0 0;font-family:Arial,Helvetica,sans-serif;font-size:13px;color:#3A5A63;line-height:1.7;border-top:1px solid #E8DFD0;padding-top:20px;">'
		. esc_html(
			sprintf(
				/* translators: %s: phone number */
				__( 'If you get stuck, call us on %s or reply to this email.', 'restwell-retreats' ),
				(string) get_option( 'restwell_phone_number', '01622 809881' )
			)
		)
		. '</p>'
		. '<p style="margin:28px 0 0 0;font-family:Georgia,\'Times New Roman\',serif;font-size:16px;color:#1B4D5C;line-height:1.7;"><strong>'
		. esc_html__( 'The Restwell team', 'restwell-retreats' ) . '</strong></p>';

	$headers = function_exists( 'restwell_email_guest_headers' )
		? restwell_email_guest_headers()
		: array( 'Content-Type: text/html; charset=UTF-8', 'From: Restwell Retreats <hello@restwellretreats.co.uk>', 'Reply-To: hello@restwellretreats.co.uk' );
	if ( ! empty( $cc ) ) {
		$headers[] = 'Cc: ' . implode( ', ', $cc );
	}
	return array(
		'subject' => $subject,
		'body'    => restwell_theme_email_wrap_welcome( $content, $paragraphs[0] ?? '' ),
		'headers' => $headers,
	);
}

/** Sent when the deposit is in. */
function restwell_email_stay_invite( array $row, string $url, array $cc = array() ): array {
	$arrive = restwell_stay_date_label( (string) ( $row['arrive_on'] ?? '' ) );
	$leave  = restwell_stay_date_label( (string) ( $row['leave_on'] ?? '' ) );
	$ready  = ( '' !== $arrive && '' !== $leave )
		/* translators: 1: arrival day, 2: leaving day */
		? sprintf( __( 'Your stay page is ready for your visit from %1$s to %2$s.', 'restwell-retreats' ), $arrive, $leave )
		: __( 'Your stay page is ready.', 'restwell-retreats' );
	return restwell_stay_email(
		$row,
		__( 'Your stay at Restwell', 'restwell-retreats' ),
		array(
			$ready . ' ' . __( 'It has the address, parking, house rules, emergency information and our policies.', 'restwell-retreats' ),
			__( 'We’ll add the Welcome Guide, key safe code and WiFi once your balance is paid.', 'restwell-retreats' ),
		),
		$url,
		__( 'Open Your stay', 'restwell-retreats' ),
		$cc,
		(string) ( $row['email'] ?? '' )
	);
}

/** Sent when staff mark the balance as paid. */
function restwell_email_stay_paid( array $row, string $url, string $address, array $cc = array(), string $today = '' ): array {
	$waits   = '' !== $today && ! restwell_stay_code_open( $row, $today );
	$arrive  = restwell_stay_date_label( (string) ( $row['arrive_on'] ?? '' ) );
	/* translators: 1: check-in time, 2: arrival day */
	$checkin = '' === $arrive ? '' : sprintf( __( 'Check-in is from %1$s on %2$s.', 'restwell-retreats' ), restwell_stay_time_label( 'check_in' ), $arrive );
	/* translators: %s: address */
	$where   = '' === trim( $address ) ? '' : sprintf( __( 'The address is %s.', 'restwell-retreats' ), rtrim( trim( $address ), '.' ) );
	return restwell_stay_email(
		$row,
		__( 'Your arrival details are ready', 'restwell-retreats' ),
		array_values(
			array_filter(
				array(
					$waits
						/* translators: %s: day, e.g. Friday 9 July */
						? sprintf( __( 'Thank you, we’ve received your balance. The WiFi and Welcome Guide are now on your stay page. The key safe code will be there from %s.', 'restwell-retreats' ), restwell_stay_date_label( restwell_stay_code_opens_on( $row ) ) )
						: __( 'Thank you, we’ve received your balance. The key safe code, WiFi and Welcome Guide are now on your stay page.', 'restwell-retreats' ),
					trim( $checkin . ' ' . $where ),
					__( 'Please open the page before you set off.', 'restwell-retreats' ),
				)
			)
		),
		$url,
		__( 'See your arrival details', 'restwell-retreats' ),
		$cc
	);
}

/** Sent one to three days before arrival. */
function restwell_email_stay_reminder( array $row, string $url, string $address, array $cc = array() ): array {
	$arrive = restwell_stay_date_label( (string) ( $row['arrive_on'] ?? '' ) );
	/* translators: %s: address */
	$where  = '' === trim( $address ) ? '' : sprintf( __( 'The address is %s.', 'restwell-retreats' ), rtrim( trim( $address ), '.' ) );
	return restwell_stay_email(
		$row,
		/* translators: %s: arrival day */
		sprintf( __( 'Your stay starts on %s', 'restwell-retreats' ), $arrive ),
		array_values(
			array_filter(
				array(
					/* translators: 1: arrival day, 2: check-in time */
					sprintf( __( 'Your stay starts on %1$s. Check-in is from %2$s.', 'restwell-retreats' ), $arrive, restwell_stay_time_label( 'check_in' ) ) . ( '' === $where ? '' : ' ' . $where ),
					__( 'Your key safe code and WiFi are on your stay page.', 'restwell-retreats' ),
				)
			)
		),
		$url,
		__( 'Open Your stay', 'restwell-retreats' ),
		$cc
	);
}

/** Older callers pass an email and a name; they get the same invite as a booking without dates. */
function restwell_theme_email_guest_guide_invite( string $email, string $name, string $guide_url, array $cc_list = array() ): array {
	return restwell_email_stay_invite(
		array(
			'email' => $email,
			'name'  => $name,
		),
		$guide_url,
		$cc_list
	);
}

/** Plain note to staff: a stay is close and nobody has pressed Balance paid, so the guest has no key safe code. */
function restwell_email_stay_unpaid_alert( array $row, string $admin_url ): array {
	$name   = trim( (string) ( $row['name'] ?? '' ) );
	$name   = '' === $name ? __( 'A guest', 'restwell-retreats' ) : $name;
	$arrive = restwell_stay_date_label( (string) ( $row['arrive_on'] ?? '' ) );
	return array(
		/* translators: %s: guest name */
		'subject' => sprintf( __( 'Balance not marked paid: %s arrives soon', 'restwell-retreats' ), $name ),
		'body'    => implode(
			"\n\n",
			array(
				/* translators: 1: guest name, 2: arrival day */
				sprintf( __( '%1$s arrives on %2$s. Their booking is not marked Balance paid.', 'restwell-retreats' ), $name, $arrive ),
				__( 'Until it is, they cannot see the key safe code, WiFi or Welcome Guide on Your stay.', 'restwell-retreats' ),
				__( 'If the balance has come in, open the booking list and press Balance paid:', 'restwell-retreats' ),
				$admin_url,
			)
		),
	);
}
