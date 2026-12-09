<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Sessions start only on the guide template, not on every page. */
function restwell_guest_guide_start_session() {
	if ( is_admin() || PHP_SESSION_NONE !== session_status() ) {
		return;
	}
	$page = get_queried_object();
	if (
		$page instanceof WP_Post &&
		'page-guest-guide.php' === get_page_template_slug( $page->ID )
	) {
		$path   = ( defined( 'COOKIEPATH' ) && COOKIEPATH ) ? COOKIEPATH : '/';
		$domain = ( defined( 'COOKIE_DOMAIN' ) && COOKIE_DOMAIN ) ? COOKIE_DOMAIN : '';
		session_set_cookie_params(
			array(
				'lifetime' => 0,
				'path'     => $path,
				'domain'   => $domain,
				'secure'   => is_ssl(),
				'httponly' => true,
				'samesite' => 'Lax',
			)
		);
		session_start();
	}
}
add_action( 'template_redirect', 'restwell_guest_guide_start_session', 1 );

function restwell_gg_get_guests(): array {
	global $wpdb;
	$table = $wpdb->prefix . RESTWELL_GUESTS_TABLE;
	$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i ORDER BY created_at ASC', $table ), ARRAY_A );
	return is_array( $rows ) ? $rows : array();
}

function restwell_gg_add_guest( string $name, string $email, string $send_date, int $enquiry_id = 0 ): void {
	global $wpdb;
	$send_date_mysql = $send_date ? wp_date( 'Y-m-d H:i:s', strtotime( str_replace( 'T', ' ', $send_date ) ) ) : null;

	$wpdb->insert(
		$wpdb->prefix . RESTWELL_GUESTS_TABLE,
		array(
			'enquiry_id' => $enquiry_id > 0 ? $enquiry_id : null,
			'name'       => $name,
			'email'      => $email,
			'send_date'  => $send_date_mysql,
			'created_at' => current_time( 'mysql' ),
		),
		array( '%d', '%s', '%s', '%s', '%s' )
	);
}

function restwell_gg_delete_guest( int $id ): void {
	global $wpdb;
	$wpdb->delete(
		$wpdb->prefix . RESTWELL_GUESTS_TABLE,
		array( 'id' => $id ),
		array( '%d' )
	);
}

function restwell_gg_mark_sent( int $id ): void {
	global $wpdb;
	$wpdb->update(
		$wpdb->prefix . RESTWELL_GUESTS_TABLE,
		array( 'sent_at' => current_time( 'mysql' ) ),
		array( 'id'      => $id ),
		array( '%s' ),
		array( '%d' )
	);
}

function restwell_get_guest_by_email( string $email ): ?object {
	global $wpdb;
	$table = $wpdb->prefix . RESTWELL_GUESTS_TABLE;
	return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE email = %s ORDER BY id DESC LIMIT 1', $table, $email ) );
}

function restwell_guest_guide_confirm_read( string $email ): void {
	global $wpdb;
	$table  = $wpdb->prefix . RESTWELL_GUESTS_TABLE;
	$guest  = restwell_get_guest_by_email( $email );

	if ( ! $guest ) {
		return;
	}

	if ( empty( $guest->confirmed_at ) ) {
		$wpdb->update(
			$table,
			array( 'confirmed_at' => current_time( 'mysql' ) ),
			array( 'id' => (int) $guest->id ),
			array( '%s' ),
			array( '%d' )
		);
	}

	$notify = function_exists( 'restwell_get_submission_notify_email' )
		? restwell_get_submission_notify_email()
		: 'hello@restwellretreats.co.uk';
	$site   = wp_strip_all_tags( (string) get_bloginfo( 'name' ) );
	$body = function_exists( 'restwell_email_staff_body' )
		? restwell_email_staff_body(
			array(
				'label'   => __( 'Arrival guide', 'restwell-retreats' ),
				'heading' => __( 'A guest has read the arrival guide', 'restwell-retreats' ),
				'rows'    => array(
					__( 'Guest', 'restwell-retreats' ) => (string) $guest->name,
					__( 'Email', 'restwell-retreats' ) => (string) $email,
				),
				'note'    => __( 'Sent automatically when a guest confirms they have read the arrival guide.', 'restwell-retreats' ),
				'preview' => __( 'Arrival guide confirmed', 'restwell-retreats' ),
			)
		)
		: sprintf(
			/* translators: 1: guest name, 2: guest email */
			__( '%1$s (%2$s) confirmed they have read the guest arrival guide.', 'restwell-retreats' ),
			$guest->name,
			$email
		);

	$headers = function_exists( 'restwell_email_staff_headers' )
		? restwell_email_staff_headers()
		: array( 'Content-Type: text/plain; charset=UTF-8' );

	wp_mail(
		$notify,
		/* translators: %s: guest display name */
		sprintf( __( '[%s] Guest confirmed reading the arrival guide', 'restwell-retreats' ), $site ),
		$body,
		$headers
	);
}

function restwell_gg_find_guest( int $id ): ?array {
	global $wpdb;
	$table = $wpdb->prefix . RESTWELL_GUESTS_TABLE;
	$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE id = %d', $table, $id ), ARRAY_A );
	return is_array( $row ) ? $row : null;
}

function restwell_gg_get_guide_url() {
	$pages = get_pages(
		array(
			'meta_key'    => '_wp_page_template',
			'meta_value'  => 'page-guest-guide.php',
			'number'      => 1,
			'post_status' => 'publish',
		)
	);
	return ! empty( $pages ) ? get_permalink( $pages[0]->ID ) : home_url( '/guest-guide/' );
}

function restwell_gg_send_invitation( $email, $name = '' ) {
	$guide_url = restwell_gg_get_guide_url();

	$raw_cc  = (string) get_option( 'restwell_guide_cc_emails', 'hello@restwellretreats.co.uk' );
	$cc_list = array_filter( array_map( 'trim', explode( "\n", $raw_cc ) ) );

	$mail = function_exists( 'restwell_theme_email_guest_guide_invite' )
		? restwell_theme_email_guest_guide_invite( $email, $name, $guide_url, $cc_list )
		: restwell_email_guest_guide_invite( $email, $name, $guide_url, $cc_list );

	return wp_mail( $email, $mail['subject'], $mail['body'], $mail['headers'] );
}

function restwell_gg_build_invitation_preview( string $email, string $name = '' ): ?array {
	if ( ! function_exists( 'restwell_theme_email_guest_guide_invite' ) && ! function_exists( 'restwell_email_guest_guide_invite' ) ) {
		return null;
	}

	$guide_url = restwell_gg_get_guide_url();
	$raw_cc    = (string) get_option( 'restwell_guide_cc_emails', 'hello@restwellretreats.co.uk' );
	$cc_list   = array_filter( array_map( 'trim', explode( "\n", $raw_cc ) ) );

	if ( function_exists( 'restwell_theme_email_guest_guide_invite' ) ) {
		return restwell_theme_email_guest_guide_invite( $email, $name, $guide_url, $cc_list );
	}

	return restwell_email_guest_guide_invite( $email, $name, $guide_url, $cc_list );
}

function restwell_gg_preview_guest_context( array $guests ): array {
	$preview_id = isset( $_GET['preview_guest'] ) ? sanitize_text_field( wp_unslash( $_GET['preview_guest'] ) ) : '';

	if ( $preview_id !== '' ) {
		foreach ( $guests as $guest ) {
			if ( isset( $guest['id'] ) && (string) $guest['id'] === $preview_id ) {
				return array(
					'email'     => (string) $guest['email'],
					'name'      => (string) ( $guest['name'] ?? '' ),
					'label'     => $guest['name'] ? (string) $guest['name'] : (string) $guest['email'],
					'is_sample' => false,
				);
			}
		}
	}

	if ( ! empty( $guests[0]['email'] ) ) {
		return array(
			'email'     => (string) $guests[0]['email'],
			'name'      => (string) ( $guests[0]['name'] ?? '' ),
			'label'     => ! empty( $guests[0]['name'] ) ? (string) $guests[0]['name'] : (string) $guests[0]['email'],
			'is_sample' => false,
		);
	}

	return array(
		'email'     => 'jane@example.com',
		'name'      => 'Jane Smith',
		'label'     => __( 'Sample guest', 'restwell-retreats' ),
		'is_sample' => true,
	);
}

function restwell_gg_schedule_cron() {
	if ( ! wp_next_scheduled( 'restwell_gg_dispatch_scheduled' ) ) {
		wp_schedule_event( time(), 'hourly', 'restwell_gg_dispatch_scheduled' );
	}
}
add_action( 'init', 'restwell_gg_schedule_cron' );

function restwell_gg_process_scheduled_dispatch() {
	global $wpdb;
	$table     = $wpdb->prefix . RESTWELL_GUESTS_TABLE;
	// Site-local time: send_date is stored in the site timezone.
	$now_local = current_time( 'mysql' );

	$pending = $wpdb->get_results(
		$wpdb->prepare(
			'SELECT * FROM %i WHERE send_date <= %s AND sent_at IS NULL',
			$table,
			$now_local
		),
		ARRAY_A
	);

	foreach ( $pending as $guest ) {
		restwell_gg_send_invitation( $guest['email'], $guest['name'] );
		restwell_gg_mark_sent( (int) $guest['id'] );
	}
}
add_action( 'restwell_gg_dispatch_scheduled', 'restwell_gg_process_scheduled_dispatch' );

function restwell_gg_handle_add_guest() {
	if ( ! restwell_crm_can_manage() ) {
		wp_die( esc_html__( 'Insufficient permissions.', 'restwell-retreats' ) );
	}
	check_admin_referer( 'restwell_gg_add_guest' );

	$name        = isset( $_POST['gg_name'] ) ? sanitize_text_field( wp_unslash( $_POST['gg_name'] ) ) : '';
	$email       = isset( $_POST['gg_email'] ) ? sanitize_email( wp_unslash( $_POST['gg_email'] ) ) : '';
	$send_date   = isset( $_POST['gg_send_date'] ) ? sanitize_text_field( wp_unslash( $_POST['gg_send_date'] ) ) : '';
	$enquiry_id  = isset( $_POST['gg_enquiry_id'] ) ? absint( $_POST['gg_enquiry_id'] ) : 0;

	if ( is_email( $email ) && $send_date ) {
		restwell_gg_add_guest( $name, $email, $send_date, $enquiry_id );
		$status = 'added';
	} else {
		$status = 'invalid';
	}

	wp_safe_redirect(
		add_query_arg(
			array(
				'page' => 'restwell-guest-guide',
				'gg_status' => $status,
			),
			admin_url( 'admin.php' )
		)
	);
	exit;
}
add_action( 'admin_post_restwell_gg_add_guest', 'restwell_gg_handle_add_guest' );

function restwell_gg_handle_delete_guest() {
	if ( ! restwell_crm_can_manage() ) {
		wp_die( esc_html__( 'Insufficient permissions.', 'restwell-retreats' ) );
	}
	check_admin_referer( 'restwell_gg_delete_guest' );

	$id = isset( $_POST['gg_guest_id'] ) ? absint( $_POST['gg_guest_id'] ) : 0;
	if ( $id ) {
		restwell_gg_delete_guest( $id );
	}

	wp_safe_redirect(
		add_query_arg(
			array(
				'page' => 'restwell-guest-guide',
				'gg_status' => 'deleted',
			),
			admin_url( 'admin.php' )
		)
	);
	exit;
}
add_action( 'admin_post_restwell_gg_delete_guest', 'restwell_gg_handle_delete_guest' );

function restwell_gg_handle_send_now() {
	if ( ! restwell_crm_can_manage() ) {
		wp_die( esc_html__( 'Insufficient permissions.', 'restwell-retreats' ) );
	}
	check_admin_referer( 'restwell_gg_send_now' );

	$id    = isset( $_POST['gg_guest_id'] ) ? absint( $_POST['gg_guest_id'] ) : 0;
	$guest = $id ? restwell_gg_find_guest( $id ) : null;

	if ( $guest ) {
		restwell_gg_send_invitation( $guest['email'], $guest['name'] );
		restwell_gg_mark_sent( $id );
		$status = 'sent';
	} else {
		$status = 'not_found';
	}

	wp_safe_redirect(
		add_query_arg(
			array(
				'page' => 'restwell-guest-guide',
				'gg_status' => $status,
			),
			admin_url( 'admin.php' )
		)
	);
	exit;
}
add_action( 'admin_post_restwell_gg_send_now', 'restwell_gg_handle_send_now' );

function restwell_gg_handle_save_cc() {
	if ( ! restwell_crm_can_manage() ) {
		wp_die( esc_html__( 'Insufficient permissions.', 'restwell-retreats' ) );
	}
	check_admin_referer( 'restwell_gg_save_cc' );

	$raw = isset( $_POST['restwell_guide_cc_emails'] )
		? sanitize_textarea_field( wp_unslash( $_POST['restwell_guide_cc_emails'] ) )
		: '';

	update_option( 'restwell_guide_cc_emails', $raw );

	wp_safe_redirect(
		add_query_arg(
			array(
				'page' => 'restwell-guest-guide',
				'gg_status' => 'cc_saved',
			),
			admin_url( 'admin.php' )
		)
	);
	exit;
}
add_action( 'admin_post_restwell_gg_save_cc', 'restwell_gg_handle_save_cc' );
