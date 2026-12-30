<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** One small form with a button, for the row actions. */
function restwell_stay_admin_row_button( string $admin_post, string $action, int $id, string $label, array $extra = array(), string $class = 'button button-secondary button-small', string $confirm = '' ): void {
	?>
	<form method="post" action="<?php echo esc_url( $admin_post ); ?>"<?php echo '' === $confirm ? '' : ' onsubmit="return confirm(\'' . esc_js( $confirm ) . '\')"'; ?>>
		<?php wp_nonce_field( $action ); ?>
		<input type="hidden" name="action" value="<?php echo esc_attr( $action ); ?>" />
		<input type="hidden" name="gg_guest_id" value="<?php echo esc_attr( (string) $id ); ?>" />
		<?php foreach ( $extra as $name => $value ) : ?>
			<input type="hidden" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( (string) $value ); ?>" />
		<?php endforeach; ?>
		<button type="submit" class="<?php echo esc_attr( $class ); ?>"><?php echo esc_html( $label ); ?></button>
	</form>
	<?php
}

function restwell_stay_admin_when( $mysql ): string {
	return empty( $mysql ) ? '' : date_i18n( 'j M', strtotime( (string) $mysql ) );
}

function restwell_gg_admin_render_guest_list( $guests, $admin_post ) {
	$today = restwell_stay_today();
	?>
		<h2><?php esc_html_e( 'Bookings', 'restwell-retreats' ); ?></h2>
		<p class="description rw-lead">
			<?php esc_html_e( 'Add a guest when their deposit is in. Press Balance paid when the rest arrives: that opens the WiFi and Welcome Guide, and emails them. The key safe code shows from a week before they arrive. We email you if a stay is three days away and still not marked paid. Press Stop access if they cancel.', 'restwell-retreats' ); ?>
		</p>

		<?php if ( empty( $guests ) ) : ?>
			<section class="rw-guest-guide-empty" aria-labelledby="rw-guest-guide-empty-title">
				<div class="rw-enquiries-empty">
					<div class="rw-enquiries-empty__inner">
						<p id="rw-guest-guide-empty-title" class="rw-enquiries-empty__title">
							<?php esc_html_e( 'No guests yet', 'restwell-retreats' ); ?>
						</p>
						<p class="rw-enquiries-empty__text">
							<?php esc_html_e( 'Add your first guest below once their deposit is paid.', 'restwell-retreats' ); ?>
						</p>
					</div>
				</div>
			</section>
		<?php else : ?>
		<div class="rw-table-shell rw-table-shell--guest-guide">
		<table class="widefat striped rw-stay-table">
			<thead>
				<tr>
					<th scope="col" class="column-name"><?php esc_html_e( 'Guest', 'restwell-retreats' ); ?></th>
					<th scope="col" class="column-scheduled"><?php esc_html_e( 'Stay', 'restwell-retreats' ); ?></th>
					<th scope="col" class="column-status"><?php esc_html_e( 'Status', 'restwell-retreats' ); ?></th>
					<th scope="col" class="column-enquiry"><?php esc_html_e( 'Emails sent', 'restwell-retreats' ); ?></th>
					<th scope="col" class="column-actions"><?php esc_html_e( 'Actions', 'restwell-retreats' ); ?></th>
				</tr>
			</thead>
			<tbody>
			<?php
			foreach ( $guests as $guest ) :
				$id     = (int) $guest['id'];
				$status = restwell_stay_list_status( $guest, $today );
				$stage  = restwell_stay_stage( $guest, $today );
				$extras = restwell_stay_clean_emails( (string) ( $guest['extra_emails'] ?? '' ) );
				$stay   = ( ! empty( $guest['arrive_on'] ) && ! empty( $guest['leave_on'] ) )
					? date_i18n( 'j M', strtotime( (string) $guest['arrive_on'] ) ) . ' ' . __( 'to', 'restwell-retreats' ) . ' ' . date_i18n( 'j M Y', strtotime( (string) $guest['leave_on'] ) )
					: __( 'Add dates', 'restwell-retreats' );
				$mails  = array_filter(
					array(
						__( 'Your stay', 'restwell-retreats' ) => restwell_stay_admin_when( $guest['sent_at'] ?? '' ),
						__( 'Arrival details', 'restwell-retreats' ) => restwell_stay_admin_when( $guest['paid_email_at'] ?? '' ),
						__( 'Reminder', 'restwell-retreats' ) => restwell_stay_admin_when( $guest['reminder_at'] ?? '' ),
					)
				);
				$seen   = restwell_stay_admin_when( $guest['last_sign_in_at'] ?? '' );
				$enq_id = isset( $guest['enquiry_id'] ) ? absint( $guest['enquiry_id'] ) : 0;
				?>
				<tr>
					<td class="column-name" data-label="<?php echo esc_attr__( 'Guest', 'restwell-retreats' ); ?>">
						<strong><?php echo esc_html( restwell_first_nonempty_string( $guest['name'] ?? '', '-' ) ); ?></strong><br />
						<a class="rw-cell-email rw-tap-link" href="<?php echo esc_url( 'mailto:' . $guest['email'] ); ?>"><?php echo esc_html( (string) $guest['email'] ); ?></a>
						<?php if ( $extras ) : ?>
							<br /><small><?php echo esc_html( __( 'Also:', 'restwell-retreats' ) . ' ' . implode( ', ', $extras ) ); ?></small>
						<?php endif; ?>
						<?php if ( $enq_id > 0 ) : ?>
							<br /><small><a href="<?php echo esc_url( admin_url( 'admin.php?page=restwell-enquiries&view=' . $enq_id ) ); ?>"><?php echo esc_html( sprintf( /* translators: %d: enquiry ID */ __( 'Enquiry #%d', 'restwell-retreats' ), $enq_id ) ); ?></a></small>
						<?php endif; ?>
					</td>
					<td class="column-scheduled" data-label="<?php echo esc_attr__( 'Stay', 'restwell-retreats' ); ?>"><?php echo esc_html( $stay ); ?></td>
					<td class="column-status" data-label="<?php echo esc_attr__( 'Status', 'restwell-retreats' ); ?>">
						<strong><?php echo esc_html( $status['label'] ); ?></strong>
						<?php if ( '' !== $status['note'] ) : ?>
							<br /><span class="rw-status-pending"><?php echo esc_html( $status['note'] ); ?></span>
						<?php endif; ?>
					</td>
					<td class="column-enquiry" data-label="<?php echo esc_attr__( 'Emails sent', 'restwell-retreats' ); ?>">
						<?php if ( empty( $mails ) ) : ?>
							<span class="rw-text-dim"><?php esc_html_e( 'None yet', 'restwell-retreats' ); ?></span>
						<?php endif; ?>
						<?php foreach ( $mails as $label => $when ) : ?>
							<?php echo esc_html( $label . ': ' . $when ); ?><br />
						<?php endforeach; ?>
						<?php /* translators: %s: day and month */ ?>
						<small class="rw-text-dim"><?php echo esc_html( '' === $seen ? __( 'Not signed in yet', 'restwell-retreats' ) : sprintf( __( 'Last signed in: %s', 'restwell-retreats' ), $seen ) ); ?></small><br />
						<?php if ( ! empty( $guest['send_failed_at'] ) ) : ?>
							<strong class="rw-status-pending"><?php esc_html_e( 'Last email did not send. Press Send again.', 'restwell-retreats' ); ?></strong>
						<?php endif; ?>
					</td>
					<td class="column-actions rw-action-cell" data-label="<?php echo esc_attr__( 'Actions', 'restwell-retreats' ); ?>">
						<div class="rw-action-cell-inner">
						<?php
						if ( 'deposit' === $stage && ! empty( $guest['arrive_on'] ) ) {
							restwell_stay_admin_row_button( $admin_post, 'restwell_stay_paid', $id, __( 'Balance paid', 'restwell-retreats' ), array( 'gg_paid' => 1 ), 'button button-primary button-small', __( 'Open the WiFi and Welcome Guide for this guest, and email them? The key safe code shows from a week before they arrive.', 'restwell-retreats' ) );
						} elseif ( 'paid' === $stage ) {
							restwell_stay_admin_row_button( $admin_post, 'restwell_stay_paid', $id, __( 'Undo balance paid', 'restwell-retreats' ), array(), 'button button-link button-small', __( 'Hide the key safe code, WiFi and Welcome Guide from this guest again?', 'restwell-retreats' ) );
						}
						if ( 'none' !== $stage ) {
							restwell_stay_admin_row_button( $admin_post, 'restwell_stay_send', $id, __( 'Send again', 'restwell-retreats' ) );
							restwell_stay_admin_row_button( $admin_post, 'restwell_stay_access', $id, __( 'Stop access', 'restwell-retreats' ), array(), 'button button-secondary button-small', __( 'Stop this guest opening Your stay? You can allow it again.', 'restwell-retreats' ) );
						} elseif ( ! empty( $guest['access_off_at'] ) ) {
							restwell_stay_admin_row_button( $admin_post, 'restwell_stay_access', $id, __( 'Allow again', 'restwell-retreats' ), array( 'gg_on' => 1 ) );
						}
						?>
						<a class="button button-link button-small" href="<?php echo esc_url( admin_url( 'admin.php?page=restwell-guest-guide&edit_guest=' . $id . '#rw-stay-form' ) ); ?>"><?php esc_html_e( 'Edit', 'restwell-retreats' ); ?></a>
						<?php restwell_stay_admin_row_button( $admin_post, 'restwell_gg_delete_guest', $id, __( 'Delete', 'restwell-retreats' ), array(), 'button button-link-delete button-small', __( 'Remove this guest?', 'restwell-retreats' ) ); ?>
						</div>
					</td>
				</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		</div>
		<?php endif; ?>

	<?php
}
