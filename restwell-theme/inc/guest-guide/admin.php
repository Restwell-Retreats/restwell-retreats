<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/admin-list.php';
require_once __DIR__ . '/admin-forms.php';
require_once __DIR__ . '/admin-docs.php';

function restwell_guest_guide_settings_page() {
	if ( ! restwell_crm_can_manage() ) {
		wp_die( esc_html__( 'You do not have permission to access this page.', 'restwell-retreats' ), '', array( 'response' => 403 ) );
	}

	$guests       = restwell_gg_get_guests();
	$raw_cc       = (string) get_option( 'restwell_guide_cc_emails', 'hello@restwellretreats.co.uk' );
	$status       = isset( $_GET['gg_status'] ) ? sanitize_key( $_GET['gg_status'] ) : '';
	$admin_post   = admin_url( 'admin-post.php' );
	$preview_ctx  = restwell_gg_preview_guest_context( $guests );
	$preview_mail = restwell_gg_build_invitation_preview( $preview_ctx['email'], $preview_ctx['name'] );
	$preview_open = isset( $_GET['preview_guest'] );

	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only prefill from the enquiry screen.
	$prefill = array(
		'name'       => isset( $_GET['prefill_name'] ) ? sanitize_text_field( urldecode( wp_unslash( $_GET['prefill_name'] ) ) ) : '',
		'email'      => isset( $_GET['prefill_email'] ) ? sanitize_email( urldecode( wp_unslash( $_GET['prefill_email'] ) ) ) : '',
		'arrive_on'  => isset( $_GET['prefill_from'] ) ? sanitize_text_field( wp_unslash( $_GET['prefill_from'] ) ) : '',
		'leave_on'   => isset( $_GET['prefill_to'] ) ? sanitize_text_field( wp_unslash( $_GET['prefill_to'] ) ) : '',
		'enquiry_id' => isset( $_GET['prefill_enquiry_id'] ) ? absint( $_GET['prefill_enquiry_id'] ) : 0,
	);
	$edit    = isset( $_GET['edit_guest'] ) ? restwell_stay_booking( absint( $_GET['edit_guest'] ) ) : null;
	// phpcs:enable

	$notices = array(
		'added'          => array( 'success', __( 'Guest added and emailed.', 'restwell-retreats' ) ),
		'added_not_sent' => array( 'error', __( 'Guest added, but the email did not send. Press Send again.', 'restwell-retreats' ) ),
		'saved'          => array( 'success', __( 'Booking saved.', 'restwell-retreats' ) ),
		'paid'           => array( 'success', __( 'Balance marked as paid. The guest has been emailed.', 'restwell-retreats' ) ),
		'paid_not_sent'  => array( 'error', __( 'Balance marked as paid, but the email did not send. Press Send again.', 'restwell-retreats' ) ),
		'unpaid'         => array( 'success', __( 'Balance paid undone. The arrival details are hidden again.', 'restwell-retreats' ) ),
		'stopped'        => array( 'success', __( 'Access stopped.', 'restwell-retreats' ) ),
		'allowed'        => array( 'success', __( 'Access allowed again.', 'restwell-retreats' ) ),
		'deleted'        => array( 'success', __( 'Guest removed.', 'restwell-retreats' ) ),
		'sent'           => array( 'success', __( 'Email sent.', 'restwell-retreats' ) ),
		'not_sent'       => array( 'error', __( 'The email did not send. Please try again.', 'restwell-retreats' ) ),
		'cc_saved'       => array( 'success', __( 'Copy addresses saved.', 'restwell-retreats' ) ),
		'invalid'        => array( 'error', __( 'Check the email address and dates. Leaving must be after arriving.', 'restwell-retreats' ) ),
		'not_found'      => array( 'error', __( 'Guest not found.', 'restwell-retreats' ) ),
		'doc_saved'      => array( 'success', __( 'Document saved.', 'restwell-retreats' ) ),
		'doc_deleted'    => array( 'success', __( 'Document deleted.', 'restwell-retreats' ) ),
	);
	?>
	<div class="wrap restwell-admin restwell-admin-guest-guide">
		<h1 class="rw-page-title"><?php esc_html_e( 'Your stay: guests', 'restwell-retreats' ); ?></h1>

		<?php if ( isset( $notices[ $status ] ) ) : ?>
			<div class="notice notice-<?php echo esc_attr( $notices[ $status ][0] ); ?> is-dismissible">
				<p><?php echo esc_html( $notices[ $status ][1] ); ?></p>
			</div>
		<?php endif; ?>

		<?php
		restwell_gg_admin_render_guest_list( $guests, $admin_post );
		restwell_gg_admin_render_email_preview( $preview_mail, $preview_ctx, $preview_open, $raw_cc );
		restwell_gg_admin_render_add_guest_form( $admin_post, $prefill, $edit );
		restwell_stay_admin_render_docs( $admin_post );
		restwell_gg_admin_render_cc_form( $admin_post, $raw_cc );
		?>
	</div>
	<?php
}
