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
		// This page can hold a guest's key safe code. A page cache must never store it and hand it to the next visitor.
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}
		do_action( 'litespeed_control_set_nocache', 'your stay' );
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

function restwell_gg_delete_guest( int $id ): void {
	global $wpdb;
	$wpdb->delete(
		$wpdb->prefix . RESTWELL_GUESTS_TABLE,
		array( 'id' => $id ),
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
	return ! empty( $pages ) ? get_permalink( $pages[0]->ID ) : home_url( '/your-stay/' );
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

add_action( 'restwell_gg_dispatch_scheduled', 'restwell_stay_send_due_reminders' );
add_action( 'restwell_gg_dispatch_scheduled', 'restwell_stay_send_unpaid_alerts' );

function restwell_stay_admin_back( string $status ): void {
	wp_safe_redirect(
		add_query_arg(
			array(
				'page'      => 'restwell-guest-guide',
				'gg_status' => $status,
			),
			admin_url( 'admin.php' )
		)
	);
	exit;
}

function restwell_stay_admin_guard( string $nonce_action ): int {
	if ( ! restwell_crm_can_manage() ) {
		wp_die( esc_html__( 'Insufficient permissions.', 'restwell-retreats' ) );
	}
	check_admin_referer( $nonce_action );
	return isset( $_POST['gg_guest_id'] ) ? absint( $_POST['gg_guest_id'] ) : 0;
}

// phpcs:disable WordPress.Security.NonceVerification.Missing -- every handler below checks its nonce first, in restwell_stay_admin_guard().

/** Adds a booking and sends the first email, or saves changes to one. */
function restwell_stay_handle_save() {
	$id = restwell_stay_admin_guard( 'restwell_stay_save' );
	$in = array(
		'name'         => isset( $_POST['gg_name'] ) ? sanitize_text_field( wp_unslash( $_POST['gg_name'] ) ) : '',
		'email'        => isset( $_POST['gg_email'] ) ? sanitize_email( wp_unslash( $_POST['gg_email'] ) ) : '',
		'arrive_on'    => isset( $_POST['gg_arrive_on'] ) ? sanitize_text_field( wp_unslash( $_POST['gg_arrive_on'] ) ) : '',
		'leave_on'     => isset( $_POST['gg_leave_on'] ) ? sanitize_text_field( wp_unslash( $_POST['gg_leave_on'] ) ) : '',
		'extra_emails' => isset( $_POST['gg_extra_emails'] ) ? sanitize_textarea_field( wp_unslash( $_POST['gg_extra_emails'] ) ) : '',
		'enquiry_id'   => isset( $_POST['gg_enquiry_id'] ) ? absint( $_POST['gg_enquiry_id'] ) : 0,
	);
	$saved = restwell_stay_save_booking( $in, $id );
	if ( ! $saved ) {
		restwell_stay_admin_back( 'invalid' );
	}
	if ( $id ) {
		restwell_stay_admin_back( 'saved' );
	}
	restwell_stay_admin_back( restwell_stay_send( $saved, 'invite' ) ? 'added' : 'added_not_sent' );
}
add_action( 'admin_post_restwell_stay_save', 'restwell_stay_handle_save' );

/** Balance paid opens the arrival details and tells the guest. Undo closes them again, quietly. */
function restwell_stay_handle_paid() {
	$id = restwell_stay_admin_guard( 'restwell_stay_paid' );
	if ( ! $id || ! restwell_stay_booking( $id ) ) {
		restwell_stay_admin_back( 'not_found' );
	}
	if ( empty( $_POST['gg_paid'] ) ) {
		restwell_stay_set_paid( $id, false );
		restwell_stay_admin_back( 'unpaid' );
	}
	restwell_stay_set_paid( $id, true );
	restwell_stay_admin_back( restwell_stay_send( $id, 'paid' ) ? 'paid' : 'paid_not_sent' );
}
add_action( 'admin_post_restwell_stay_paid', 'restwell_stay_handle_paid' );

function restwell_stay_handle_access() {
	$id = restwell_stay_admin_guard( 'restwell_stay_access' );
	if ( ! $id || ! restwell_stay_booking( $id ) ) {
		restwell_stay_admin_back( 'not_found' );
	}
	$on = ! empty( $_POST['gg_on'] );
	restwell_stay_set_access( $id, $on );
	restwell_stay_admin_back( $on ? 'allowed' : 'stopped' );
}
add_action( 'admin_post_restwell_stay_access', 'restwell_stay_handle_access' );

/** "Send again": the first email, or the arrival-details one once the balance is paid. */
function restwell_stay_handle_send() {
	$id  = restwell_stay_admin_guard( 'restwell_stay_send' );
	$row = $id ? restwell_stay_booking( $id ) : null;
	if ( ! $row ) {
		restwell_stay_admin_back( 'not_found' );
	}
	$which = 'paid' === restwell_stay_stage( $row, restwell_stay_today() ) ? 'paid' : 'invite';
	restwell_stay_admin_back( restwell_stay_send( $id, $which ) ? 'sent' : 'not_sent' );
}
add_action( 'admin_post_restwell_stay_send', 'restwell_stay_handle_send' );
// phpcs:enable WordPress.Security.NonceVerification.Missing
