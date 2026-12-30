<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function restwell_gg_admin_render_email_preview( $preview_mail, $preview_ctx, $preview_open, $raw_cc ) {
	?>
		<?php if ( $preview_mail ) : ?>
			<details
				id="rw-gg-email-preview"
				class="rw-email-preview"
				<?php echo $preview_open ? ' open' : ''; ?>
			>
				<summary class="rw-email-preview__summary">
					<?php esc_html_e( 'View the first email', 'restwell-retreats' ); ?>
				</summary>
				<div class="rw-email-preview__body">
					<p class="description rw-email-preview__meta">
						<?php
						echo esc_html(
							sprintf(
								/* translators: %s: guest name or sample label */
								__( 'Not sent. This is the HTML for: %s', 'restwell-retreats' ),
								$preview_ctx['label']
							)
						);
						if ( $preview_ctx['is_sample'] ) {
							echo ' ';
							esc_html_e( '(sample: add a guest or use View email on a row for a real name.)', 'restwell-retreats' );
						}
						?>
					</p>
					<div class="rw-email-preview__meta-card">
						<p class="rw-email-preview__subject">
							<span class="rw-email-preview__label"><?php esc_html_e( 'Subject', 'restwell-retreats' ); ?></span>
							<span class="rw-email-preview__value"><?php echo esc_html( $preview_mail['subject'] ); ?></span>
						</p>
						<?php
						$cc_preview = array_filter( array_map( 'trim', explode( "\n", $raw_cc ) ) );
						if ( ! empty( $cc_preview ) ) :
							?>
							<p class="rw-email-preview__cc">
								<span class="rw-email-preview__label"><?php esc_html_e( 'CC', 'restwell-retreats' ); ?></span>
								<span class="rw-email-preview__value"><?php echo esc_html( implode( ', ', $cc_preview ) ); ?></span>
							</p>
						<?php endif; ?>
					</div>
					<div class="rw-email-preview__viewport">
						<iframe
							class="rw-email-preview__frame"
							title="<?php echo esc_attr__( 'Invitation email preview', 'restwell-retreats' ); ?>"
							sandbox=""
							srcdoc="<?php echo esc_attr( $preview_mail['body'] ); ?>"
						></iframe>
					</div>
				</div>
			</details>
		<?php endif; ?>

	<?php
}

/** Add a booking, or edit the one in $edit. $prefill carries name, email, dates and enquiry ID from an enquiry. */
function restwell_gg_admin_render_add_guest_form( $admin_post, array $prefill, ?array $edit = null ) {
	$v = $edit ? $edit : $prefill;
	?>
		<h3 class="rw-subsection-title" id="rw-stay-form">
			<?php echo esc_html( $edit ? __( 'Edit this booking', 'restwell-retreats' ) : __( 'Add a guest', 'restwell-retreats' ) ); ?>
		</h3>
		<form method="post" action="<?php echo esc_url( $admin_post ); ?>" class="rw-settings-wrap">
			<?php wp_nonce_field( 'restwell_stay_save' ); ?>
			<input type="hidden" name="action" value="restwell_stay_save" />
			<?php if ( $edit ) : ?>
				<input type="hidden" name="gg_guest_id" value="<?php echo esc_attr( (string) $edit['id'] ); ?>" />
			<?php elseif ( ! empty( $prefill['enquiry_id'] ) ) : ?>
				<input type="hidden" name="gg_enquiry_id" value="<?php echo esc_attr( (string) $prefill['enquiry_id'] ); ?>" />
			<?php endif; ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="gg_name"><?php esc_html_e( 'Guest name', 'restwell-retreats' ); ?></label></th>
					<td><input type="text" id="gg_name" name="gg_name" class="regular-text" value="<?php echo esc_attr( (string) ( $v['name'] ?? '' ) ); ?>" /></td>
				</tr>
				<tr>
					<th scope="row"><label for="gg_email"><?php esc_html_e( 'Email address', 'restwell-retreats' ); ?> <span class="rw-required" aria-hidden="true">*</span></label></th>
					<td>
						<input type="email" id="gg_email" name="gg_email" class="regular-text" required value="<?php echo esc_attr( (string) ( $v['email'] ?? '' ) ); ?>" />
						<p class="description"><?php esc_html_e( 'The address they will sign in with.', 'restwell-retreats' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="gg_arrive_on"><?php esc_html_e( 'Arriving', 'restwell-retreats' ); ?></label></th>
					<td><input type="date" id="gg_arrive_on" name="gg_arrive_on" value="<?php echo esc_attr( (string) ( $v['arrive_on'] ?? '' ) ); ?>" /></td>
				</tr>
				<tr>
					<th scope="row"><label for="gg_leave_on"><?php esc_html_e( 'Leaving', 'restwell-retreats' ); ?></label></th>
					<td>
						<input type="date" id="gg_leave_on" name="gg_leave_on" value="<?php echo esc_attr( (string) ( $v['leave_on'] ?? '' ) ); ?>" />
						<p class="description"><?php esc_html_e( 'Access ends at midnight on the day they leave. Without dates, the key safe code and WiFi stay hidden.', 'restwell-retreats' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="gg_extra_emails"><?php esc_html_e( 'Other people who need it', 'restwell-retreats' ); ?></label></th>
					<td>
						<input type="text" id="gg_extra_emails" name="gg_extra_emails" class="large-text" value="<?php echo esc_attr( (string) ( $v['extra_emails'] ?? '' ) ); ?>" placeholder="carer@example.com, casemanager@example.com" />
						<p class="description"><?php esc_html_e( 'Up to three email addresses, with commas between them. For a carer, relative or case manager. They see the same page.', 'restwell-retreats' ); ?></p>
					</td>
				</tr>
			</table>
			<?php submit_button( $edit ? __( 'Save changes', 'restwell-retreats' ) : __( 'Add and send', 'restwell-retreats' ), 'primary', 'submit', false, array( 'class' => 'rw-gg-add-guest-submit' ) ); ?>
			<?php if ( ! $edit ) : ?>
				<p class="description"><?php esc_html_e( 'This emails them the link to Your stay straight away.', 'restwell-retreats' ); ?></p>
			<?php endif; ?>
		</form>

	<?php
}

function restwell_gg_admin_render_cc_form( $admin_post, $raw_cc ) {
	?>
		<hr class="rw-section-rule" />

		<h2><?php esc_html_e( 'Send staff a copy', 'restwell-retreats' ); ?></h2>
		<p class="description rw-lead">
			<?php esc_html_e( 'Every Your stay email is copied to these addresses. One address per line.', 'restwell-retreats' ); ?>
		</p>
		<form method="post" action="<?php echo esc_url( $admin_post ); ?>" class="rw-settings-wrap">
			<?php wp_nonce_field( 'restwell_gg_save_cc' ); ?>
			<input type="hidden" name="action" value="restwell_gg_save_cc" />
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row">
						<label for="restwell_guide_cc_emails"><?php esc_html_e( 'CC addresses', 'restwell-retreats' ); ?></label>
					</th>
					<td>
						<textarea
							id="restwell_guide_cc_emails"
							name="restwell_guide_cc_emails"
							rows="5"
							cols="40"
							class="large-text code"
						><?php echo esc_textarea( $raw_cc ); ?></textarea>
					</td>
				</tr>
			</table>
			<?php submit_button( __( 'Save CC addresses', 'restwell-retreats' ), 'primary', 'submit', false, array( 'class' => 'rw-gg-save-cc-submit' ) ); ?>
		</form>

	<?php
}
