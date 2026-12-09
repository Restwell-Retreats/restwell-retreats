<?php
/** SMTP, Mailchimp and Bing settings come from optional RESTWELL_* constants in wp-config.php. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Does not prove delivery; the CRM test button does. */
function restwell_smtp_is_configured(): bool {
	return defined( 'RESTWELL_SMTP_HOST' ) && is_string( RESTWELL_SMTP_HOST ) && RESTWELL_SMTP_HOST !== '';
}

function restwell_phpmailer_smtp_init( $phpmailer ) {
	if ( ! defined( 'RESTWELL_SMTP_HOST' ) || RESTWELL_SMTP_HOST === '' ) {
		return;
	}

	$phpmailer->isSMTP();
	// PHPMailer's public API is PascalCase; WPCS snake_case does not apply.
	// phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
	$phpmailer->Host = (string) RESTWELL_SMTP_HOST;
	$phpmailer->Port = defined( 'RESTWELL_SMTP_PORT' ) ? absint( RESTWELL_SMTP_PORT ) : 587;

	$enc = defined( 'RESTWELL_SMTP_ENCRYPTION' ) ? strtolower( (string) RESTWELL_SMTP_ENCRYPTION ) : 'tls';
	if ( 'ssl' === $enc ) {
		$phpmailer->SMTPSecure = 'ssl';
	} elseif ( 'tls' === $enc ) {
		$phpmailer->SMTPSecure = 'tls';
	} else {
		$phpmailer->SMTPSecure = '';
	}

	if ( defined( 'RESTWELL_SMTP_USER' ) && RESTWELL_SMTP_USER !== ''
		&& defined( 'RESTWELL_SMTP_PASS' ) ) {
		$phpmailer->SMTPAuth = true;
		$phpmailer->Username  = (string) RESTWELL_SMTP_USER;
		$phpmailer->Password  = (string) RESTWELL_SMTP_PASS;
	} else {
		$phpmailer->SMTPAuth = false;
	}
	// phpcs:enable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase

	if ( defined( 'RESTWELL_SMTP_FROM' ) && is_email( RESTWELL_SMTP_FROM ) ) {
		$name = defined( 'RESTWELL_SMTP_FROM_NAME' ) ? (string) RESTWELL_SMTP_FROM_NAME : '';
		$phpmailer->setFrom( (string) RESTWELL_SMTP_FROM, $name, false );
	}
}
add_action( 'phpmailer_init', 'restwell_phpmailer_smtp_init' );

/** Replaces only the "WordPress" default, so a name set elsewhere still wins. */
function restwell_mail_from_name( $name ) {
	if ( 'WordPress' !== (string) $name ) {
		return $name;
	}
	$site = wp_strip_all_tags( (string) get_bloginfo( 'name' ) );
	return '' !== $site ? $site : 'Restwell Retreats';
}
add_filter( 'wp_mail_from_name', 'restwell_mail_from_name' );

/** Outlook shows raw tags when HTML goes out as text/plain, which happens when hosts drop the Content-Type header. */
function restwell_mail_message_is_html( string $message ): bool {
	$start = ltrim( $message );
	return ( 0 === stripos( $start, '<!doctype html' ) )
		|| ( 0 === stripos( $start, '<html' ) )
		|| ( false !== stripos( $start, '<table role="presentation"' ) );
}

/** wp_mail_content_type gets only the type, not the body, so the wp_mail filter stashes this. */
function restwell_mail_current_is_html( ?bool $set = null ): bool {
	static $is_html = false;
	if ( null !== $set ) {
		$is_html = $set;
	}
	return $is_html;
}

/** Bare "
" bodies come out as literal =0A escapes after quoted-printable encoding. Hooked on wp_mail because some senders call it directly. */
function restwell_mail_normalise_line_endings( $args ) {
	if ( isset( $args['message'] ) && is_string( $args['message'] ) ) {
		restwell_mail_current_is_html( restwell_mail_message_is_html( $args['message'] ) );
		$message         = str_replace( array( "\r\n", "\r" ), "\n", $args['message'] );
		$args['message'] = str_replace( "\n", "\r\n", $message );
	} else {
		restwell_mail_current_is_html( false );
	}
	return $args;
}
add_filter( 'wp_mail', 'restwell_mail_normalise_line_endings', 5 );

function restwell_mail_force_html_content_type( $content_type ) {
	if ( restwell_mail_current_is_html() ) {
		return 'text/html';
	}
	return $content_type;
}
add_filter( 'wp_mail_content_type', 'restwell_mail_force_html_content_type' );

/** Long single lines past 998 characters make Exchange rewrite the part as text/plain; base64 wraps at 76. */
function restwell_phpmailer_apply_html_mime( $phpmailer ): void {
	if ( ! is_object( $phpmailer ) || ! method_exists( $phpmailer, 'isHTML' ) ) {
		return;
	}
	// phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
	$body    = isset( $phpmailer->Body ) ? (string) $phpmailer->Body : '';
	$type    = isset( $phpmailer->ContentType ) ? (string) $phpmailer->ContentType : '';
	$is_html = ( false !== stripos( $type, 'text/html' ) ) || restwell_mail_message_is_html( $body );
	if ( ! $is_html ) {
		return;
	}
	$phpmailer->isHTML( true );
	$phpmailer->CharSet  = 'UTF-8';
	$phpmailer->Encoding = 'base64';
	// phpcs:enable
}
add_action( 'phpmailer_init', 'restwell_phpmailer_apply_html_mime', 15 );
