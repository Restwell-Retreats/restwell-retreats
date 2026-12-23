<?php
/** Restwell → Guest records. Administrators only: it holds passport numbers. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function restwell_guest_records_menu(): void {
	add_submenu_page(
		'restwell-crm',
		__( 'Guest records', 'restwell-retreats' ),
		__( 'Guest records', 'restwell-retreats' ),
		'manage_options',
		'restwell-guest-records',
		'restwell_guest_records_page'
	);
}
add_action( 'admin_menu', 'restwell_guest_records_menu', 6 );

function restwell_guest_records_admin_url( array $args = array() ): string {
	return add_query_arg( array( 'page' => 'restwell-guest-records' ) + $args, admin_url( 'admin.php' ) );
}

function restwell_guest_records_admin_assets(): void {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( isset( $_GET['page'], $_GET['record'] ) && 'restwell-guest-records' === $_GET['page'] ) {
		restwell_guest_form_enqueue_script();
	}
}
add_action( 'admin_enqueue_scripts', 'restwell_guest_records_admin_assets' );

/** Stops with an error unless this is an administrator who pressed the button on our screen. */
function restwell_guest_records_check( string $action ): void {
	if ( ! restwell_guest_records_can_view() ) {
		wp_die( esc_html__( 'Only administrators can open guest records.', 'restwell-retreats' ) );
	}
	check_admin_referer( $action );
}

function restwell_guest_records_handle_switch(): void {
	restwell_guest_records_check( 'restwell_guest_records_switch' );
	$on = ! empty( $_POST['turn_on'] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked above.
	if ( $on && 32 !== strlen( restwell_guest_key() ) ) {
		wp_safe_redirect( restwell_guest_records_admin_url( array( 'done' => 'no_key' ) ) );
		exit;
	}
	if ( restwell_guest_records_enabled() !== $on ) {
		update_option( 'restwell_guest_records_enabled', $on ? '1' : '0' );
		// The privacy policy gains or loses a section today, so its date moves too.
		update_option( 'restwell_guest_records_changed_on', current_time( 'Y-m-d' ) );
		do_action( 'litespeed_purge_all' );
	}
	wp_safe_redirect( restwell_guest_records_admin_url( array( 'done' => $on ? 'on' : 'off' ) ) );
	exit;
}
add_action( 'admin_post_restwell_guest_records_switch', 'restwell_guest_records_handle_switch' );

function restwell_guest_records_handle_update(): void {
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- checked on the next line but one.
	$id = isset( $_POST['record_id'] ) ? absint( $_POST['record_id'] ) : 0;
	restwell_guest_records_check( 'restwell_guest_record_' . $id );
	$record = restwell_guest_record_get( $id );
	$post   = isset( $_POST['gr'] ) && is_array( $_POST['gr'] ) ? wp_unslash( $_POST['gr'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- cleaned below.
	// phpcs:enable
	$guests = restwell_guest_clean_guests( $post['guests'] ?? array() );
	$arrive = sanitize_text_field( (string) ( $post['arrive'] ?? '' ) );
	$leave  = sanitize_text_field( (string) ( $post['leave'] ?? '' ) );
	// An unreadable record must not be overwritten: the right key may come back with a backup.
	$ok = $record && $record['readable'] && ! restwell_guest_check_guests( $guests )
		&& restwell_guest_valid_date( $arrive ) && restwell_guest_valid_date( $leave ) && $leave > $arrive;
	if ( $ok ) {
		$ok = restwell_guest_record_save(
			array(
				'booking_name' => $record['booking_name'],
				'arrive'       => $arrive,
				'leave'        => $leave,
				'note'         => mb_substr( sanitize_text_field( (string) ( $post['note'] ?? '' ) ), 0, 200 ),
				'guests'       => $guests,
			),
			$id
		) > 0;
	}
	wp_safe_redirect(
		restwell_guest_records_admin_url(
			array(
				'record' => $id,
				'done'   => $ok ? 'saved' : 'not_saved',
			)
		)
	);
	exit;
}
add_action( 'admin_post_restwell_guest_record_update', 'restwell_guest_records_handle_update' );

function restwell_guest_records_handle_delete(): void {
	global $wpdb;
	$id = isset( $_POST['record_id'] ) ? absint( $_POST['record_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked on the next line.
	restwell_guest_records_check( 'restwell_guest_record_delete_' . $id );
	$wpdb->delete( restwell_guest_records_table(), array( 'id' => $id ), array( '%d' ) );
	wp_safe_redirect( restwell_guest_records_admin_url( array( 'done' => 'deleted' ) ) );
	exit;
}
add_action( 'admin_post_restwell_guest_record_delete', 'restwell_guest_records_handle_delete' );

function restwell_guest_date_label( string $ymd ): string {
	return wp_date( 'j M Y', (int) strtotime( $ymd . ' 12:00 UTC' ) );
}

function restwell_guest_records_link_field( string $url, string $label ): void {
	?>
	<input type="text" class="regular-text code" readonly value="<?php echo esc_attr( $url ); ?>" aria-label="<?php echo esc_attr( $label ); ?>" onfocus="this.select()" />
	<?php
}

/** Bookings still to come, or in progress, that nobody has filled the form in for. */
function restwell_guest_records_waiting( array $records ): array {
	global $wpdb;
	$done = array_map( 'intval', array_column( $records, 'enquiry_id' ) );
	$rows = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT id, name, date_from, date_to FROM %i WHERE status = 'booked' AND date_to >= %s ORDER BY date_from ASC",
			$wpdb->prefix . RESTWELL_CRM_TABLE,
			current_time( 'Y-m-d' )
		),
		ARRAY_A
	);
	return array_filter(
		is_array( $rows ) ? $rows : array(),
		static function ( array $row ) use ( $done ): bool {
			return ! in_array( (int) $row['id'], $done, true );
		}
	);
}

function restwell_guest_records_notice(): void {
	$messages = array(
		'on'        => __( 'The form is on, and the privacy policy now explains guest records.', 'restwell-retreats' ),
		'off'       => __( 'The form is off, and its section has left the privacy policy. Records already here are kept.', 'restwell-retreats' ),
		'saved'     => __( 'Record saved.', 'restwell-retreats' ),
		'deleted'   => __( 'Record deleted.', 'restwell-retreats' ),
		'not_saved' => __( 'Not saved. Check every guest has a name and nationality, passport details if needed, and that the dates are right.', 'restwell-retreats' ),
		'no_key'    => __( 'The form can’t be switched on: the website couldn’t create its encryption key. Ask your web host to make the wp-content folder writable.', 'restwell-retreats' ),
	);
	$done = isset( $_GET['done'] ) ? sanitize_key( $_GET['done'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( isset( $messages[ $done ] ) ) {
		$class = in_array( $done, array( 'not_saved', 'no_key' ), true ) ? 'notice-error' : 'notice-success';
		echo '<div class="notice ' . esc_attr( $class ) . '"><p>' . esc_html( $messages[ $done ] ) . '</p></div>';
	}
}

function restwell_guest_records_page(): void {
	if ( ! restwell_guest_records_can_view() ) {
		wp_die( esc_html__( 'Only administrators can open guest records.', 'restwell-retreats' ) );
	}
	$id = isset( $_GET['record'] ) ? absint( $_GET['record'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( $id > 0 ) {
		restwell_guest_records_detail( $id );
		return;
	}
	$on      = restwell_guest_records_enabled();
	$records = restwell_guest_records_list();
	$waiting = $on ? restwell_guest_records_waiting( $records ) : array();
	?>
	<div class="wrap restwell-admin restwell-admin-guest-records">
		<h1 class="rw-page-title"><?php esc_html_e( 'Guest records', 'restwell-retreats' ); ?></h1>
		<?php restwell_guest_records_notice(); ?>
		<p class="description rw-lead"><?php esc_html_e( 'Everyone aged 16 or over who stays, as the law asks. The police can ask to see these. Each record deletes itself 12 months after the guests leave.', 'restwell-retreats' ); ?></p>

		<h2><?php echo $on ? esc_html__( 'The guest form is on', 'restwell-retreats' ) : esc_html__( 'The guest form is off', 'restwell-retreats' ); ?></h2>
		<p><?php echo $on ? esc_html__( 'Send this link to anyone who has booked. It works for every booking, however they booked.', 'restwell-retreats' ) : esc_html__( 'Guests can’t open it yet. Turning it on also adds a section about guest records to the privacy policy.', 'restwell-retreats' ); ?></p>
		<?php if ( $on ) : ?>
		<p><?php restwell_guest_records_link_field( restwell_guest_form_url(), __( 'Guest form link for any booking', 'restwell-retreats' ) ); ?></p>
		<?php endif; ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( 'restwell_guest_records_switch' ); ?>
			<input type="hidden" name="action" value="restwell_guest_records_switch" />
			<?php if ( ! $on ) : ?>
			<input type="hidden" name="turn_on" value="1" />
			<?php endif; ?>
			<p>
				<button type="submit" class="button <?php echo $on ? 'button-secondary' : 'button-primary'; ?>"><?php echo $on ? esc_html__( 'Turn the form off', 'restwell-retreats' ) : esc_html__( 'Turn the form on', 'restwell-retreats' ); ?></button>
				<a class="button button-secondary" href="<?php echo esc_url( restwell_guest_form_url() ); ?>" target="_blank" rel="noopener"><?php echo $on ? esc_html__( 'Open the form', 'restwell-retreats' ) : esc_html__( 'Preview the form', 'restwell-retreats' ); ?></a>
			</p>
		</form>

		<?php if ( $waiting ) : ?>
		<h2><?php esc_html_e( 'Still to fill it in', 'restwell-retreats' ); ?></h2>
		<p><?php esc_html_e( 'Bookings marked Booked in Enquiries. These links already know the name and dates.', 'restwell-retreats' ); ?></p>
		<table class="widefat striped">
			<thead><tr><th scope="col"><?php esc_html_e( 'Booking', 'restwell-retreats' ); ?></th><th scope="col"><?php esc_html_e( 'Stay', 'restwell-retreats' ); ?></th><th scope="col"><?php esc_html_e( 'Their link', 'restwell-retreats' ); ?></th></tr></thead>
			<tbody>
				<?php foreach ( $waiting as $row ) : ?>
				<tr>
					<td><a href="<?php echo esc_url( admin_url( 'admin.php?page=restwell-enquiries&view=' . (int) $row['id'] ) ); ?>"><?php echo esc_html( $row['name'] ); ?></a></td>
					<td><?php echo esc_html( restwell_guest_date_label( (string) $row['date_from'] ) . ' – ' . restwell_guest_date_label( (string) $row['date_to'] ) ); ?></td>
					<td>
						<?php
						/* translators: %s: booking name */
						restwell_guest_records_link_field( restwell_guest_form_url( (int) $row['id'] ), sprintf( __( 'Guest form link for %s', 'restwell-retreats' ), $row['name'] ) );
						?>
					</td>
				</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<?php endif; ?>

		<h2><?php esc_html_e( 'Records', 'restwell-retreats' ); ?></h2>
		<?php if ( ! $records ) : ?>
		<p><?php esc_html_e( 'None yet.', 'restwell-retreats' ); ?></p>
		<?php else : ?>
		<table class="widefat striped">
			<thead><tr><th scope="col"><?php esc_html_e( 'Booking', 'restwell-retreats' ); ?></th><th scope="col"><?php esc_html_e( 'Stay', 'restwell-retreats' ); ?></th><th scope="col"><?php esc_html_e( 'Guests', 'restwell-retreats' ); ?></th><th scope="col"><?php esc_html_e( 'Status', 'restwell-retreats' ); ?></th><th scope="col"><?php esc_html_e( 'Deletes itself', 'restwell-retreats' ); ?></th></tr></thead>
			<tbody>
				<?php foreach ( $records as $row ) : ?>
				<tr>
					<td><a href="<?php echo esc_url( restwell_guest_records_admin_url( array( 'record' => (int) $row['id'] ) ) ); ?>"><strong><?php echo esc_html( $row['booking_name'] ); ?></strong></a></td>
					<td><?php echo esc_html( restwell_guest_date_label( $row['arrive_on'] ) . ' – ' . restwell_guest_date_label( $row['leave_on'] ) ); ?></td>
					<td><?php echo esc_html( (string) (int) $row['guest_count'] ); ?></td>
					<td><?php echo $row['needs_next'] ? '<strong>' . esc_html__( 'Next destination needed', 'restwell-retreats' ) . '</strong>' : esc_html__( 'Complete', 'restwell-retreats' ); ?></td>
					<td><?php echo esc_html( restwell_guest_date_label( restwell_guest_record_delete_on( $row['leave_on'], $row['submitted_at'] ) ) ); ?></td>
				</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<?php endif; ?>
	</div>
	<?php
}

function restwell_guest_records_detail( int $id ): void {
	$record = restwell_guest_record_get( $id );
	?>
	<div class="wrap restwell-admin restwell-admin-guest-records">
		<style>
			.restwell-admin-guest-records .guest-set { margin: 0 0 24px; }
			.restwell-admin-guest-records .form-legend { font-size: 15px; font-weight: 600; padding: 0 0 8px; }
			.restwell-admin-guest-records .field { margin: 0 0 12px; max-width: 32rem; }
			.restwell-admin-guest-records .field label { display: block; font-weight: 600; margin-bottom: 4px; }
			.restwell-admin-guest-records .field input, .restwell-admin-guest-records .field select { width: 100%; max-width: 100%; }
			.restwell-admin-guest-records .field-hint { margin: 4px 0 0; color: #50575e; }
			.restwell-admin-guest-records .field-error { margin: 4px 0 0; color: #b32d2e; }
			.restwell-admin-guest-records [hidden] { display: none !important; }
			@media print {
				#adminmenumain, #wpadminbar, #wpfooter, .notice, .rw-no-print { display: none !important; }
				#wpcontent { margin-left: 0 !important; }
			}
		</style>
		<p class="rw-no-print"><a href="<?php echo esc_url( restwell_guest_records_admin_url() ); ?>">&larr; <?php esc_html_e( 'All guest records', 'restwell-retreats' ); ?></a></p>
		<?php
		restwell_guest_records_notice();
		if ( ! $record ) {
			echo '<p>' . esc_html__( 'That record isn’t here. It may have been deleted.', 'restwell-retreats' ) . '</p></div>';
			return;
		}
		?>
		<h1 class="rw-page-title"><?php echo esc_html( $record['booking_name'] ); ?></h1>
		<p>
			<?php
			/* translators: 1: arrival date, 2: leaving date, 3: date sent */
			echo esc_html( sprintf( __( 'Arriving %1$s, leaving %2$s. Sent %3$s.', 'restwell-retreats' ), restwell_guest_date_label( $record['arrive_on'] ), restwell_guest_date_label( $record['leave_on'] ), restwell_guest_date_label( substr( $record['submitted_at'], 0, 10 ) ) ) );
			?>
		</p>
		<?php if ( ! $record['readable'] ) : ?>
		<div class="notice notice-error inline"><p><?php esc_html_e( 'This record can’t be read because its encryption key is missing or has changed. Ask your web host to restore the file wp-content/restwell-guest-key.php from a backup.', 'restwell-retreats' ); ?></p></div>
		<?php else : ?>
			<?php if ( '' !== $record['note'] ) : ?>
			<p><strong><?php esc_html_e( 'Different days:', 'restwell-retreats' ); ?></strong> <?php echo esc_html( $record['note'] ); ?></p>
			<?php endif; ?>
		<table class="widefat striped">
			<thead><tr><th scope="col"><?php esc_html_e( 'Name', 'restwell-retreats' ); ?></th><th scope="col"><?php esc_html_e( 'Nationality', 'restwell-retreats' ); ?></th><th scope="col"><?php esc_html_e( 'Passport or ID', 'restwell-retreats' ); ?></th><th scope="col"><?php esc_html_e( 'Issued in', 'restwell-retreats' ); ?></th><th scope="col"><?php esc_html_e( 'Going next to', 'restwell-retreats' ); ?></th></tr></thead>
			<tbody>
				<?php
				foreach ( $record['guests'] as $guest ) :
					$abroad = restwell_guest_needs_passport( $guest['nationality'] );
					$blank  = $abroad ? __( 'Still needed', 'restwell-retreats' ) : __( 'Not needed', 'restwell-retreats' );
					?>
				<tr>
					<td><?php echo esc_html( $guest['name'] ); ?></td>
					<td><?php echo esc_html( restwell_guest_country_label( $guest['nationality'] ) ); ?></td>
					<?php foreach ( array( 'id_number', 'issued', 'next' ) as $field ) : ?>
					<td><?php echo esc_html( '' !== $guest[ $field ] ? $guest[ $field ] : $blank ); ?></td>
					<?php endforeach; ?>
				</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<p class="rw-no-print"><button type="button" class="button button-secondary" onclick="window.print()"><?php esc_html_e( 'Print this record', 'restwell-retreats' ); ?></button></p>

		<h2 class="rw-no-print"><?php esc_html_e( 'Change this record', 'restwell-retreats' ); ?></h2>
		<form class="rw-no-print" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" novalidate data-guest-form>
			<?php wp_nonce_field( 'restwell_guest_record_' . $id ); ?>
			<input type="hidden" name="action" value="restwell_guest_record_update" />
			<input type="hidden" name="record_id" value="<?php echo esc_attr( (string) $id ); ?>" />
			<?php
			$date = array(
				'type'     => 'date',
				'required' => true,
			);
			restwell_guest_form_input( 'arrive', 'gr[arrive]', __( 'Arriving', 'restwell-retreats' ), $record['arrive_on'], array(), $date );
			restwell_guest_form_input( 'leave', 'gr[leave]', __( 'Leaving', 'restwell-retreats' ), $record['leave_on'], array(), $date );
			restwell_guest_form_input( 'note', 'gr[note]', __( 'Anyone arriving or leaving on a different day', 'restwell-retreats' ), $record['note'], array() );
			for ( $i = 0; $i < RESTWELL_GUEST_RECORDS_MAX; $i++ ) {
				restwell_guest_form_fieldset( $i, $record['guests'][ $i ] ?? array(), array() );
			}
			?>
			<p data-guest-buttons hidden>
				<button class="button" type="button" data-guest-add><?php esc_html_e( 'Add another guest', 'restwell-retreats' ); ?></button>
				<button class="button" type="button" data-guest-remove></button>
			</p>
			<p class="screen-reader-text" role="status" data-guest-status></p>
			<p><button type="submit" class="button button-primary"><?php esc_html_e( 'Save changes', 'restwell-retreats' ); ?></button></p>
		</form>
		<?php endif; ?>
		<form class="rw-no-print" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'Delete this record for good? The law asks you to keep it for 12 months after they leave, so only delete a duplicate or a mistake.', 'restwell-retreats' ) ); ?>');">
			<?php wp_nonce_field( 'restwell_guest_record_delete_' . $id ); ?>
			<input type="hidden" name="action" value="restwell_guest_record_delete" />
			<input type="hidden" name="record_id" value="<?php echo esc_attr( (string) $id ); ?>" />
			<p><button type="submit" class="button button-link-delete"><?php esc_html_e( 'Delete this record', 'restwell-retreats' ); ?></button></p>
		</form>
	</div>
	<?php
}

/** On the booking's own screen. Anyone who manages bookings can copy the link; only administrators can open the record. */
function restwell_guest_records_booking_panel( object $row ): void {
	if ( ! restwell_guest_records_enabled() || 'booked' !== $row->status ) {
		return;
	}
	$records = restwell_guest_records_for_enquiry( (int) $row->id );
	?>
	<h3 class="rw-detail-section-title"><?php esc_html_e( 'Guest records', 'restwell-retreats' ); ?></h3>
	<?php foreach ( $records as $record ) : ?>
	<p>
		<?php
		/* translators: %d: number of guests */
		echo esc_html( sprintf( _n( 'Details sent for %d guest.', 'Details sent for %d guests.', (int) $record['guest_count'], 'restwell-retreats' ), (int) $record['guest_count'] ) );
		if ( $record['needs_next'] ) {
			echo ' <strong>' . esc_html__( 'Next destination needed.', 'restwell-retreats' ) . '</strong>';
		}
		if ( $record['arrive_on'] !== (string) $row->date_from || $record['leave_on'] !== (string) $row->date_to ) {
			echo ' <strong>' . esc_html__( 'The dates don’t match this booking.', 'restwell-retreats' ) . '</strong>';
		}
		if ( restwell_guest_records_can_view() ) {
			echo ' <a href="' . esc_url( restwell_guest_records_admin_url( array( 'record' => (int) $record['id'] ) ) ) . '">' . esc_html__( 'Open the record', 'restwell-retreats' ) . '</a>';
		}
		?>
	</p>
	<?php endforeach; ?>
	<p>
		<?php echo $records ? '' : esc_html__( 'Not filled in yet. Send them this link:', 'restwell-retreats' ) . '<br />'; ?>
		<?php restwell_guest_records_link_field( restwell_guest_form_url( (int) $row->id ), __( 'Guest form link for this booking', 'restwell-retreats' ) ); ?>
	</p>
	<?php
}
