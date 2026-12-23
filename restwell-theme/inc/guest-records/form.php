<?php
/**
 * The guest form at /guest-details/. Not a WordPress page, so it never reaches menus, search or the sitemap.
 *
 * Each booking has its own signed link, which fills in the name and dates. The plain address works too
 * and asks for them. Nothing sent in can be read back from here.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const RESTWELL_GUEST_FORM_NONCE = 'restwell_guest_form';

function restwell_guest_form_token( int $enquiry_id ): string {
	return $enquiry_id . '-' . substr( hash_hmac( 'sha256', 'guest-form|' . $enquiry_id, wp_salt( 'auth' ) ), 0, 24 );
}

/** 0 when the link was not made by us. */
function restwell_guest_form_token_enquiry( string $token ): int {
	$id = (int) $token;
	return $id > 0 && hash_equals( restwell_guest_form_token( $id ), $token ) ? $id : 0;
}

function restwell_guest_form_url( int $enquiry_id = 0 ): string {
	$url = home_url( '/guest-details/' );
	return $enquiry_id > 0 ? add_query_arg( 'b', restwell_guest_form_token( $enquiry_id ), $url ) : $url;
}

function restwell_guest_form_route( WP $wp ): void {
	if ( 'guest-details' !== $wp->request ) {
		return;
	}
	if ( ! restwell_guest_records_enabled() && ! restwell_guest_records_can_view() ) {
		return;
	}
	$wp->query_vars = array( 'restwell_guest_form' => '1' );
}
add_action( 'parse_request', 'restwell_guest_form_route' );

function restwell_is_guest_form_request(): bool {
	return '1' === (string) get_query_var( 'restwell_guest_form' );
}

/** The empty query would otherwise pass for the blog index. */
function restwell_guest_form_reset_query(): void {
	global $wp_query;
	if ( restwell_is_guest_form_request() ) {
		$wp_query->is_home    = false;
		$wp_query->posts      = array();
		$wp_query->post_count = 0;
	}
}
add_action( 'wp', 'restwell_guest_form_reset_query', 1 );

/** The booking behind a link, or null. Only bookings count, and only until a month after they leave. */
function restwell_guest_form_booking( string $token ): ?array {
	global $wpdb;
	$id = restwell_guest_form_token_enquiry( $token );
	if ( $id < 1 ) {
		return null;
	}
	$row = $wpdb->get_row( $wpdb->prepare( 'SELECT id, name, email, date_from, date_to, status FROM %i WHERE id = %d', $wpdb->prefix . RESTWELL_CRM_TABLE, $id ), ARRAY_A );
	if ( ! is_array( $row ) || ! in_array( $row['status'], array( 'booked', 'closed' ), true ) ) {
		return null;
	}
	$arrive = (string) $row['date_from'];
	$leave  = (string) $row['date_to'];
	return array(
		'enquiry_id' => $id,
		'name'       => (string) $row['name'],
		'email'      => (string) $row['email'],
		'has_dates'  => array() === restwell_guest_check_dates( $arrive, $leave, current_time( 'Y-m-d' ) ),
		'arrive'     => $arrive,
		'leave'      => $leave,
	);
}

/** For guests who used the plain address: the booking with the same email and arrival date, or 0. Never shown to them. */
function restwell_guest_form_find_booking( string $email, string $arrive ): int {
	global $wpdb;
	return (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM %i WHERE status = 'booked' AND LOWER(email) = %s AND date_from = %s ORDER BY id DESC LIMIT 1", $wpdb->prefix . RESTWELL_CRM_TABLE, strtolower( $email ), $arrive ) );
}

/** Returns what the page needs to show again. Errors redraw in the same response, so passport details are never parked in the database. */
function restwell_guest_form_handle_post( ?array $booking ): array {
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- checked below with restwell_public_form_nonce_ok().
	$post = isset( $_POST['gr'] ) && is_array( $_POST['gr'] ) ? wp_unslash( $_POST['gr'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- cleaned field by field.
	$text = static function ( string $key ) use ( $post ): string {
		return isset( $post[ $key ] ) && is_scalar( $post[ $key ] ) ? mb_substr( sanitize_text_field( (string) $post[ $key ] ), 0, 200 ) : '';
	};

	$form = array(
		'enquiry_id'   => $booking['enquiry_id'] ?? 0,
		'booking_name' => $booking['name'] ?? $text( 'name' ),
		'email'        => $booking['email'] ?? sanitize_email( $text( 'email' ) ),
		'arrive'       => ! empty( $booking['has_dates'] ) ? $booking['arrive'] : $text( 'arrive' ),
		'leave'        => ! empty( $booking['has_dates'] ) ? $booking['leave'] : $text( 'leave' ),
		'note'         => $text( 'note' ),
		'guests'       => restwell_guest_clean_guests( $post['guests'] ?? array() ),
		'errors'       => array(),
	);

	$nonce  = isset( $_POST['gr_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['gr_nonce'] ) ) : '';
	$opened = isset( $_POST['restwell_form_opened_at'] ) ? sanitize_text_field( wp_unslash( $_POST['restwell_form_opened_at'] ) ) : '';
	$is_bot = ! empty( $_POST['gr_website'] ) || restwell_form_timing_suspicious( $opened );
	// phpcs:enable
	$again = add_query_arg( 'sent', restwell_guest_needs_next( $form['guests'] ) ? 'next' : '1', restwell_guest_form_url() );

	if ( ! restwell_public_form_nonce_ok( $nonce, RESTWELL_GUEST_FORM_NONCE ) ) {
		$form['errors'][''] = __( 'The page had been open too long. Please press Send again.', 'restwell-retreats' );
		return $form;
	}
	if ( $is_bot ) {
		$form['errors'][''] = __( 'We couldn’t send that. Please press Send again.', 'restwell-retreats' );
		return $form;
	}

	if ( ! $booking ) {
		if ( '' === $form['booking_name'] ) {
			$form['errors']['booking'] = __( 'Add the name on your booking.', 'restwell-retreats' );
		}
		if ( ! is_email( $form['email'] ) ) {
			$form['errors']['email'] = __( 'Add the email address on your booking.', 'restwell-retreats' );
		}
	}
	// A different day only means something when there is someone to differ from.
	if ( count( $form['guests'] ) < 2 ) {
		$form['note'] = '';
	}
	$form['errors'] += restwell_guest_check_dates( $form['arrive'], $form['leave'], current_time( 'Y-m-d' ) );
	$form['errors'] += restwell_guest_check_guests( $form['guests'] );
	if ( $form['errors'] ) {
		return $form;
	}
	if ( restwell_form_rate_limit_exceeded( 'guest_form' ) ) {
		$form['errors'][''] = __( 'You’ve sent this a few times. Please wait an hour, or call us and we’ll help.', 'restwell-retreats' );
		return $form;
	}

	// The same answers twice in ten minutes is a double tap, not a second form.
	$repeat = 'rw_guest_form_' . hash_hmac( 'sha256', (string) wp_json_encode( $form ), wp_salt( 'auth' ) );
	if ( ! get_transient( $repeat ) ) {
		if ( ! $booking ) {
			$form['enquiry_id'] = restwell_guest_form_find_booking( $form['email'], $form['arrive'] );
		}
		$id = restwell_guest_record_save( $form );
		if ( $id < 1 ) {
			$form['errors'][''] = __( 'We couldn’t save your details just now. Please try again, or call us and we’ll help.', 'restwell-retreats' );
			return $form;
		}
		set_transient( $repeat, 1, 10 * MINUTE_IN_SECONDS );
		restwell_guest_form_notify( $id, $form );
	}
	wp_safe_redirect( $again );
	exit;
}

/** No names beyond the booking, and no passport details: email isn't a safe place for them. */
function restwell_guest_form_notify( int $id, array $form ): void {
	$rows = array(
		__( 'Booking', 'restwell-retreats' ) => $form['booking_name'],
		__( 'Stay', 'restwell-retreats' )    => restwell_format_enquiry_date_range( $form['arrive'], $form['leave'] ),
		__( 'Guests', 'restwell-retreats' )  => (string) count( $form['guests'] ),
	);
	if ( restwell_guest_needs_next( $form['guests'] ) ) {
		$rows[ __( 'Still needed', 'restwell-retreats' ) ] = __( 'Where a guest is going next. Ask before they leave.', 'restwell-retreats' );
	}
	restwell_wp_mail_with_retry(
		restwell_get_submission_notify_email(),
		__( '[Restwell] Guest details received', 'restwell-retreats' ),
		restwell_email_staff_body(
			array(
				'label'        => __( 'Guest records', 'restwell-retreats' ),
				'heading'      => __( 'A guest has sent their details', 'restwell-retreats' ),
				'rows'         => $rows,
				'button_url'   => admin_url( 'admin.php?page=restwell-guest-records&record=' . $id ),
				'button_label' => __( 'Open the record', 'restwell-retreats' ),
			)
		),
		restwell_email_staff_headers()
	);
}

function restwell_guest_form_render(): void {
	if ( ! restwell_is_guest_form_request() ) {
		return;
	}
	if ( ! defined( 'DONOTCACHEPAGE' ) ) {
		define( 'DONOTCACHEPAGE', true );
	}
	do_action( 'litespeed_control_set_nocache', 'guest form' );
	nocache_headers();
	header( 'Referrer-Policy: no-referrer' );

	// phpcs:disable WordPress.Security.NonceVerification -- the link token is its own check; the POST is checked in the handler.
	$token   = isset( $_GET['b'] ) ? sanitize_text_field( wp_unslash( $_GET['b'] ) ) : '';
	$sent    = isset( $_GET['sent'] ) ? sanitize_key( $_GET['sent'] ) : '';
	$is_post = isset( $_POST['restwell_guest_form'] );
	// phpcs:enable
	$booking = restwell_guest_form_booking( $token );
	$form    = $is_post ? restwell_guest_form_handle_post( $booking ) : array();
	get_template_part(
		'template-parts/guest-form',
		null,
		array(
			'booking' => $booking,
			'token'   => $booking ? $token : '',
			'sent'    => $is_post ? '' : $sent,
			'form'    => wp_parse_args(
				$form,
				array(
					'booking_name' => '',
					'email'        => '',
					'arrive'       => '',
					'leave'        => '',
					'note'         => '',
					'guests'       => array(),
					'errors'       => array(),
				)
			),
		)
	);
	exit;
}
add_action( 'template_redirect', 'restwell_guest_form_render', 1 );

function restwell_guest_form_assets(): void {
	if ( restwell_is_guest_form_request() ) {
		restwell_guest_form_enqueue_script();
	}
}
add_action( 'wp_enqueue_scripts', 'restwell_guest_form_assets', 30 );

function restwell_guest_form_enqueue_script(): void {
	$rel = '/assets/js/guest-form.min.js';
	wp_enqueue_script( 'restwell-guest-form', get_template_directory_uri() . $rel, array(), restwell_theme_asset_version( $rel ), true );
}

/** The script keeps this in step with the name as they type. */
function restwell_guest_next_label( string $name ): string {
	return '' === $name
		? __( 'Where is this guest going after this stay? (optional for now)', 'restwell-retreats' )
		/* translators: %s: guest name */
		: sprintf( __( 'Where is %s going after this stay? (optional for now)', 'restwell-retreats' ), $name );
}

/** One guest's questions. Shared by the public form and the wp-admin edit screen. */
function restwell_guest_form_fieldset( int $i, array $guest, array $errors ): void {
	$n     = $i + 1;
	$guest = wp_parse_args( $guest, array_fill_keys( array( 'name', 'nationality', 'id_number', 'issued', 'next' ), '' ) );
	?>
	<fieldset class="form-stack guest-set" data-guest="<?php echo esc_attr( (string) $i ); ?>">
		<legend class="form-legend">
			<?php
			/* translators: %d: guest number */
			echo esc_html( sprintf( __( 'Guest %d', 'restwell-retreats' ), $n ) );
			?>
		</legend>
		<div class="form-grid form-grid--2">
			<?php restwell_guest_form_input( "g{$i}-name", "gr[guests][{$i}][name]", __( 'Full name', 'restwell-retreats' ), $guest['name'], $errors, array( 'required' => true ) ); ?>
			<div class="field<?php echo isset( $errors[ "g{$i}-nationality" ] ) ? ' is-invalid' : ''; ?>">
				<label for="<?php echo esc_attr( "g{$i}-nationality" ); ?>"><?php esc_html_e( 'Nationality', 'restwell-retreats' ); ?></label>
				<select id="<?php echo esc_attr( "g{$i}-nationality" ); ?>" name="<?php echo esc_attr( "gr[guests][{$i}][nationality]" ); ?>" data-guest-nationality required aria-describedby="<?php echo esc_attr( "g{$i}-nationality-error" ); ?>">
					<option value=""><?php esc_html_e( 'Choose a country', 'restwell-retreats' ); ?></option>
					<?php foreach ( restwell_guest_countries() as $code => $label ) : ?>
					<option value="<?php echo esc_attr( $code ); ?>"<?php echo restwell_guest_needs_passport( $code ) ? ' data-passport' : ''; ?> <?php selected( $guest['nationality'], $code ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
				<?php restwell_guest_form_error( "g{$i}-nationality", $errors, __( 'Choose their nationality.', 'restwell-retreats' ) ); ?>
			</div>
		</div>
		<div class="form-stack" data-guest-passport>
			<p class="field-hint"><?php esc_html_e( 'The law asks for these from guests who aren’t British, Irish or Commonwealth citizens. If this guest is also British or Irish, choose that nationality instead and you can skip these.', 'restwell-retreats' ); ?></p>
			<div class="form-grid form-grid--2">
				<?php
				restwell_guest_form_input( "g{$i}-id_number", "gr[guests][{$i}][id_number]", __( 'Passport or ID card number', 'restwell-retreats' ), $guest['id_number'], $errors, array( 'required' => true ) );
				restwell_guest_form_input( "g{$i}-issued", "gr[guests][{$i}][issued]", __( 'Where it was issued', 'restwell-retreats' ), $guest['issued'], $errors, array( 'required' => true ) );
				?>
			</div>
			<?php
			restwell_guest_form_input(
				"g{$i}-next",
				"gr[guests][{$i}][next]",
				restwell_guest_next_label( $guest['name'] ),
				$guest['next'],
				$errors,
				array( 'hint' => __( 'Add the full address if you know it. If you don’t know yet, we’ll ask before you leave.', 'restwell-retreats' ) )
			);
			?>
		</div>
	</fieldset>
	<?php
}

function restwell_guest_form_input( string $id, string $name, string $label, string $value, array $errors, array $options = array() ): void {
	$options = wp_parse_args(
		$options,
		array(
			'type'     => 'text',
			'required' => false,
			'hint'     => '',
			'error'    => __( 'Please fill this in.', 'restwell-retreats' ),
			'fill'     => 'off',
		)
	);
	$described = trim( ( '' !== $options['hint'] ? $id . '-hint ' : '' ) . ( $options['required'] ? $id . '-error' : '' ) );
	?>
	<div class="field<?php echo isset( $errors[ $id ] ) ? ' is-invalid' : ''; ?>">
		<label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label>
		<input id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" type="<?php echo esc_attr( $options['type'] ); ?>" value="<?php echo esc_attr( $value ); ?>" autocomplete="<?php echo esc_attr( $options['fill'] ); ?>"<?php echo $options['required'] ? ' required' : ''; ?><?php echo '' !== $described ? ' aria-describedby="' . esc_attr( $described ) . '"' : ''; ?><?php echo isset( $errors[ $id ] ) ? ' aria-invalid="true"' : ''; ?> />
		<?php if ( '' !== $options['hint'] ) : ?>
		<p class="field-hint" id="<?php echo esc_attr( $id . '-hint' ); ?>"><?php echo esc_html( $options['hint'] ); ?></p>
		<?php endif; ?>
		<?php
		if ( $options['required'] ) {
			restwell_guest_form_error( $id, $errors, $options['error'] );
		}
		?>
	</div>
	<?php
}

function restwell_guest_form_error( string $id, array $errors, string $message ): void {
	?>
	<p class="field-error" id="<?php echo esc_attr( $id . '-error' ); ?>"<?php echo isset( $errors[ $id ] ) ? '' : ' hidden'; ?>><?php echo esc_html( $message ); ?></p>
	<?php
}
