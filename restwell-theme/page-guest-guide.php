<?php
/**
 * Template Name: Guest Arrival Guide
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

nocache_headers();

// The session starts in inc/guest-guide.php on template_redirect.

$gg_error = '';
$notice   = '';

// Must match restwell_send_guide_otp() in inc/guest-guide.php.
const RESTWELL_GG_OTP_TTL_SECONDS = 30 * MINUTE_IN_SECONDS;

if (
	isset( $_POST['restwell_gg_step'], $_POST['restwell_gg_nonce'] ) &&
	'email' === $_POST['restwell_gg_step'] &&
	wp_verify_nonce(
		sanitize_text_field( wp_unslash( $_POST['restwell_gg_nonce'] ) ),
		'restwell_gg_email_step'
	)
) {
	$submitted_email = isset( $_POST['gg_email'] ) ? sanitize_email( wp_unslash( $_POST['gg_email'] ) ) : '';

	if ( '' === $submitted_email || ! is_email( $submitted_email ) ) {
		$gg_error = __( 'Please enter a valid email address.', 'restwell-retreats' );
	} else {
		// Anti-enumeration: one response for unknown, unapproved and throttled emails.
		$ip_blocked = restwell_form_rate_limit_exceeded( 'guide_otp', 5, HOUR_IN_SECONDS );
		$approved   = restwell_is_approved_email( $submitted_email );

		$_SESSION['gg_pending_email'] = $submitted_email;
		$_SESSION['gg_otp_sent']      = time();
		// The code will only work in this browser.
		$_SESSION['gg_bind'] = bin2hex( random_bytes( 16 ) );
		restwell_stay_sign_out();

		$mail_failed = false;
		if ( ! $ip_blocked && $approved ) {
			// Check the per-email throttle only when sending: the check increments it.
			if ( ! restwell_guide_otp_email_throttled( $submitted_email ) ) {
				if ( ! restwell_send_guide_otp( $submitted_email, (string) $_SESSION['gg_bind'] ) ) {
					$mail_failed = true;
				}
			}
		}

		if ( $mail_failed ) {
			unset( $_SESSION['gg_pending_email'], $_SESSION['gg_otp_sent'] );
			$gg_error = restwell_guide_otp_mail_failed_message();
		} else {
			$notice = sprintf(
				/* translators: %s: phone number */
				__( "If that email is on our guest list, we'll send a code shortly. Otherwise call us on %s and we'll help.", 'restwell-retreats' ),
				(string) get_option( 'restwell_phone_number', '01622 809881' )
			);
		}
	}
}

if (
	isset( $_POST['restwell_gg_step'], $_POST['restwell_gg_nonce'] ) &&
	'resend' === $_POST['restwell_gg_step'] &&
	wp_verify_nonce(
		sanitize_text_field( wp_unslash( $_POST['restwell_gg_nonce'] ) ),
		'restwell_gg_resend_step'
	)
) {
	$pending_email = isset( $_SESSION['gg_pending_email'] ) ? (string) $_SESSION['gg_pending_email'] : '';

	if ( '' === $pending_email ) {
		$gg_error = __( 'Your session has expired. Please enter your email again.', 'restwell-retreats' );
		unset( $_SESSION['gg_pending_email'], $_SESSION['gg_otp_sent'] );
	} else {
		$ip_blocked  = restwell_form_rate_limit_exceeded( 'guide_otp', 5, HOUR_IN_SECONDS );
		$mail_failed = false;
		$sent        = false;

		if ( ! $ip_blocked && restwell_is_approved_email( $pending_email ) ) {
			if ( ! restwell_guide_otp_email_throttled( $pending_email ) ) {
				$sent = restwell_send_guide_otp( $pending_email, isset( $_SESSION['gg_bind'] ) ? (string) $_SESSION['gg_bind'] : '' );
				if ( ! $sent ) {
					$mail_failed = true;
				}
			}
		}

		if ( $mail_failed ) {
			unset( $_SESSION['gg_pending_email'], $_SESSION['gg_otp_sent'] );
			$gg_error = restwell_guide_otp_mail_failed_message();
		} else {
			// Same notice whether or not a code was sent (anti-enumeration).
			if ( $sent ) {
				$_SESSION['gg_otp_sent'] = time();
			}
			$notice = sprintf(
				/* translators: %s: phone number */
				__( "If that email is on our guest list, we'll send a code shortly. Otherwise call us on %s and we'll help.", 'restwell-retreats' ),
				(string) get_option( 'restwell_phone_number', '01622 809881' )
			);
		}
	}
}

if (
	isset( $_POST['restwell_gg_step'], $_POST['restwell_gg_nonce'] ) &&
	'otp' === $_POST['restwell_gg_step'] &&
	wp_verify_nonce(
		sanitize_text_field( wp_unslash( $_POST['restwell_gg_nonce'] ) ),
		'restwell_gg_otp_step'
	)
) {
	$submitted_code = isset( $_POST['gg_code'] ) ? sanitize_text_field( wp_unslash( $_POST['gg_code'] ) ) : '';
	if ( '' === $submitted_code && isset( $_POST['gg_otp'] ) && is_array( $_POST['gg_otp'] ) ) {
		$digits = array();
		foreach ( $_POST['gg_otp'] as $digit ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized below.
			$digits[] = preg_replace( '/\D/', '', sanitize_text_field( wp_unslash( $digit ) ) );
		}
		$submitted_code = implode( '', $digits );
	}
	$pending_email = isset( $_SESSION['gg_pending_email'] ) ? (string) $_SESSION['gg_pending_email'] : '';

	if ( '' === $pending_email ) {
		$gg_error = __( 'Your session has expired. Please start again.', 'restwell-retreats' );
		unset( $_SESSION['gg_pending_email'], $_SESSION['gg_otp_sent'] );
	} elseif ( ! preg_match( '/^\d{6}$/', $submitted_code ) ) {
		$gg_error = __( 'Enter all six digits from your email.', 'restwell-retreats' );
	} elseif ( restwell_form_rate_limit_exceeded( 'guide_otp_verify', 10, HOUR_IN_SECONDS ) ) {
		// Same message as a wrong code, so the limit tells an attacker nothing.
		$gg_error = __( 'Too many attempts. Please wait a little while and try again, or request a new code.', 'restwell-retreats' );
	} elseif ( restwell_verify_guide_otp( $pending_email, $submitted_code, isset( $_SESSION['gg_bind'] ) ? (string) $_SESSION['gg_bind'] : '' ) ) {
		if ( PHP_SESSION_ACTIVE === session_status() ) {
			session_regenerate_id( true );
		}
		$stay_booking = restwell_stay_booking_for_email( $pending_email );
		unset( $_SESSION['gg_pending_email'], $_SESSION['gg_otp_sent'], $_SESSION['gg_bind'] );
		if ( $stay_booking ) {
			restwell_stay_sign_in( $stay_booking, $pending_email );
			restwell_stay_mark_signed_in( (int) $stay_booking['id'] );
		}
	} else {
		$gg_error = __( 'That code is not correct, or it has expired. Please try again or request a new code.', 'restwell-retreats' );
	}
}

if ( isset( $_GET['gg_reset'] ) && '1' === $_GET['gg_reset'] ) {
	unset( $_SESSION['gg_pending_email'], $_SESSION['gg_otp_sent'], $_SESSION['gg_bind'] );
	restwell_stay_sign_out();
	wp_safe_redirect( get_permalink() );
	exit;
}

// Read fresh on every request, so stopped or finished access ends at once.
// The staff preview sets no cookie, so nothing outlives their wp-admin login.
$stay         = restwell_stay_current();
$admin_bypass = $stay['preview'];
$is_verified  = 'none' !== $stay['stage'];
$pending_email = isset( $_SESSION['gg_pending_email'] ) ? (string) $_SESSION['gg_pending_email'] : '';
$otp_sent      = ! empty( $pending_email );
$show_otp_form = $otp_sent && ! $is_verified;
$show_email_form = ! $is_verified && ! $otp_sent;

$otp_remaining_minutes = 0;
$otp_expired           = false;
if ( $show_otp_form && ! empty( $_SESSION['gg_otp_sent'] ) ) {
	$elapsed   = time() - (int) $_SESSION['gg_otp_sent'];
	$remaining = RESTWELL_GG_OTP_TTL_SECONDS - $elapsed;
	if ( $remaining <= 0 ) {
		$otp_expired = true;
	} else {
		// Round up so we never show "0 minutes" while there's still time on the clock.
		$otp_remaining_minutes = (int) ceil( $remaining / MINUTE_IN_SECONDS );
	}
}

$pid = get_the_ID();

$stay_row    = is_array( $stay['row'] ) ? $stay['row'] : array();
$stay_fields = array(
	'keysafe'       => (string) get_post_meta( $pid, 'gg_keysafe_code', true ),
	'keysafe_where' => (string) get_post_meta( $pid, 'gg_door_instructions', true ),
	'wifi_name'     => (string) get_post_meta( $pid, 'gg_wifi_name', true ),
	'wifi_pass'     => (string) get_post_meta( $pid, 'gg_wifi_password', true ),
	'address'       => (string) get_post_meta( $pid, 'gg_address', true ),
	'w3w'           => (string) get_post_meta( $pid, 'gg_w3w', true ),
	'parking'       => (string) get_post_meta( $pid, 'gg_parking_info', true ),
);
// Built per stage: before the balance is paid the code and WiFi are not in the page at all.
$stay_rows   = restwell_stay_arrival_rows( $stay_fields, $stay_row, $stay['stage'], restwell_stay_today() );
$stay_docs   = $is_verified ? restwell_stay_docs_for( $stay['stage'] ) : array();
$stay_first  = restwell_stay_first_doc( $stay_docs );
$stay_phone  = (string) get_option( 'restwell_phone_number', '01622 809881' );

get_header();
?>
<main id="main-content">
<?php
get_template_part(
	'template-parts/concept/photo-hero',
	null,
	array(
		'heading_id' => 'page-h',
		'heading'    => __( 'Your stay', 'restwell-retreats' ),
		'intro'      => $is_verified
			? ( $stay_row ? restwell_stay_hero_line( $stay_row ) : __( 'Everything for your stay at Restwell.', 'restwell-retreats' ) )
			: __( 'How to get in, and everything to read before you travel. Sign in with the email address on your booking.', 'restwell-retreats' ),
		'post_id'    => $pid,
		'crumbs'     => array(
			array(
				'label' => __( 'Home', 'restwell-retreats' ),
				'url'   => home_url( '/' ),
			),
			array(
				'label' => __( 'Your stay', 'restwell-retreats' ),
				'url'   => '',
			),
		),
	)
);
?>

<?php if ( $admin_bypass ) : ?>
<section class="section-y section-y--compact band-subtle no-print gg-preview-note" aria-label="<?php esc_attr_e( 'Admin notice', 'restwell-retreats' ); ?>">
	<div class="container container--sm">
		<p class="lede"><strong><?php esc_html_e( 'Staff preview:', 'restwell-retreats' ); ?></strong> <?php esc_html_e( 'You’re seeing this as staff, with sample access and no sign-in. Add ?preview_stage=deposit to the address to see the page before the balance is paid.', 'restwell-retreats' ); ?></p>
	</div>
</section>
<?php endif; ?>

<?php if ( $show_email_form ) : ?>
<section class="section-y band-white" id="gate" aria-labelledby="gg-email-h">
	<div class="container container--sm">
		<header class="section-head">
			<p class="eyebrow"><?php esc_html_e( 'Step 1', 'restwell-retreats' ); ?></p>
			<h2 id="gg-email-h"><?php esc_html_e( 'Verify your email', 'restwell-retreats' ); ?></h2>
			<p class="lede"><?php esc_html_e( 'Enter the email address used for your booking. We’ll send a one-time code.', 'restwell-retreats' ); ?></p>
		</header>

		<?php if ( '' !== $gg_error ) : ?>
			<p id="gg-email-error" class="gg-banner gg-banner--error" role="alert"><?php echo esc_html( $gg_error ); ?></p>
		<?php endif; ?>

		<form class="form-stack" method="post" action="<?php echo esc_url( get_permalink() ); ?>" novalidate>
			<?php wp_nonce_field( 'restwell_gg_email_step', 'restwell_gg_nonce' ); ?>
			<input type="hidden" name="restwell_gg_step" value="email" />
			<div class="field">
				<label for="gg_email"><?php esc_html_e( 'Booking email', 'restwell-retreats' ); ?> <span aria-hidden="true">*</span></label>
				<input id="gg_email" name="gg_email" type="email" required aria-required="true" autocomplete="email" <?php echo '' !== $gg_error ? 'aria-invalid="true" aria-describedby="gg-email-error" autofocus' : ''; ?> />
			</div>
			<div class="form-actions">
				<button class="btn btn-gold" type="submit"><?php esc_html_e( 'Send code', 'restwell-retreats' ); ?></button>
			</div>
		</form>
	</div>
</section>

<?php elseif ( $show_otp_form ) : ?>
<section class="section-y band-subtle" id="otp" aria-labelledby="gg-otp-h">
	<div class="container container--sm">
		<header class="section-head">
			<p class="eyebrow"><?php esc_html_e( 'Step 2', 'restwell-retreats' ); ?></p>
			<h2 id="gg-otp-h"><?php esc_html_e( 'Enter your 6-digit code', 'restwell-retreats' ); ?></h2>
			<p class="lede">
				<?php
				if ( $otp_expired ) {
					echo wp_kses_post(
						sprintf(
							/* translators: %s - partially masked email address */
							__( 'Any code sent to %s has now expired. Please request a new one below.', 'restwell-retreats' ),
							'<strong>' . esc_html( restwell_mask_guide_email( $pending_email ) ) . '</strong>'
						)
					);
				} else {
					echo wp_kses_post(
						sprintf(
							/* translators: 1: partially masked email address, 2: number of whole minutes remaining */
							_n(
								'If %1$s is on our guest list, we\'ll send a code shortly (expires in about %2$d minute). Otherwise call us and we\'ll help.',
								'If %1$s is on our guest list, we\'ll send a code shortly (expires in about %2$d minutes). Otherwise call us and we\'ll help.',
								$otp_remaining_minutes,
								'restwell-retreats'
							),
							'<strong>' . esc_html( restwell_mask_guide_email( $pending_email ) ) . '</strong>',
							$otp_remaining_minutes
						)
					);
				}
				?>
			</p>
		</header>

		<?php if ( '' !== $gg_error ) : ?>
			<p id="gg-otp-error" class="gg-banner gg-banner--error" role="alert"><?php echo esc_html( $gg_error ); ?></p>
		<?php endif; ?>
		<?php if ( '' !== $notice ) : ?>
			<p class="gg-banner gg-banner--ok" role="status" aria-live="polite"><?php echo esc_html( $notice ); ?></p>
		<?php endif; ?>

		<form class="form-stack" method="post" action="<?php echo esc_url( get_permalink() ); ?>" novalidate>
			<?php wp_nonce_field( 'restwell_gg_otp_step', 'restwell_gg_nonce' ); ?>
			<input type="hidden" name="restwell_gg_step" value="otp" />
			<input type="hidden" name="gg_code" value="" data-otp-value <?php echo $otp_expired ? 'disabled' : ''; ?> />
			<div class="field">
				<label for="otp-1"><?php esc_html_e( 'One-time code', 'restwell-retreats' ); ?> <span aria-hidden="true">*</span></label>
				<div class="otp-box" role="group" aria-label="<?php esc_attr_e( 'Six digit code', 'restwell-retreats' ); ?>" data-otp-group>
					<?php for ( $i = 1; $i <= 6; $i++ ) : ?>
						<input
							id="otp-<?php echo esc_attr( (string) $i ); ?>"
							name="gg_otp[]"
							maxlength="1"
							inputmode="numeric"
							autocomplete="<?php echo 1 === $i ? 'one-time-code' : 'off'; ?>"
							aria-label="<?php echo esc_attr( sprintf( /* translators: %d: digit position */ __( 'Digit %d', 'restwell-retreats' ), $i ) ); ?>"
							<?php echo '' !== $gg_error ? 'aria-invalid="true" aria-describedby="gg-otp-error"' : ''; ?>
							<?php echo '' !== $gg_error && 1 === $i ? 'autofocus' : ''; ?>
							<?php echo $otp_expired ? 'disabled aria-disabled="true"' : ''; ?>
							required
						/>
					<?php endfor; ?>
				</div>
			</div>
			<div class="form-actions">
				<button class="btn btn-gold" type="submit" <?php echo $otp_expired ? 'disabled aria-disabled="true"' : ''; ?>><?php esc_html_e( 'Open Your stay', 'restwell-retreats' ); ?></button>
			</div>
		</form>

		<div class="gg-secondary no-print">
			<form method="post" action="<?php echo esc_url( get_permalink() ); ?>">
				<?php wp_nonce_field( 'restwell_gg_resend_step', 'restwell_gg_nonce' ); ?>
				<input type="hidden" name="restwell_gg_step" value="resend" />
				<button type="submit" class="btn btn-outline-teal">
					<?php
					if ( $otp_expired ) {
						esc_html_e( 'Send me a new code', 'restwell-retreats' );
					} else {
						esc_html_e( 'Resend code', 'restwell-retreats' );
					}
					?>
				</button>
			</form>
			<p class="gg-secondary__hint">
				<?php esc_html_e( 'Used the wrong email?', 'restwell-retreats' ); ?>
				<a class="text-link" href="<?php echo esc_url( add_query_arg( 'gg_reset', '1', get_permalink() ) ); ?>"><?php esc_html_e( 'Start again with a different address', 'restwell-retreats' ); ?></a>
			</p>
		</div>
	</div>
</section>

<?php elseif ( $is_verified ) : ?>
<section class="section-y band-white" id="getting-here" aria-labelledby="stay-arrive-h">
	<div class="container">
		<div class="split split--media-top">
			<div>
				<header class="section-head">
					<h2 id="stay-arrive-h"><?php esc_html_e( 'Getting here', 'restwell-retreats' ); ?></h2>
					<p class="lede">
						<?php
						echo esc_html(
							'paid' === $stay['stage']
								? __( 'Your balance is paid, so here’s everything you need to get in.', 'restwell-retreats' )
								: __( 'Your key safe code and WiFi will show here once your balance is paid. Your Welcome Guide will too.', 'restwell-retreats' )
						);
						?>
					</p>
				</header>
				<dl class="fact-dl">
					<?php foreach ( $stay_rows as $stay_fact ) : ?>
						<div>
							<dt><?php echo esc_html( $stay_fact['label'] ); ?></dt>
							<dd><?php echo wp_kses_post( $stay_fact['html'] ); ?></dd>
						</div>
					<?php endforeach; ?>
				</dl>
				<?php
				$stay_enquiry = isset( $stay_row['enquiry_id'] ) ? absint( $stay_row['enquiry_id'] ) : 0;
				if ( $stay_enquiry > 0 && function_exists( 'restwell_guest_records_enabled' ) && restwell_guest_records_enabled() && function_exists( 'restwell_guest_form_url' ) ) :
					?>
					<p class="stay-who"><a class="text-link" href="<?php echo esc_url( restwell_guest_form_url( $stay_enquiry ) ); ?>"><?php esc_html_e( 'Tell us who’s staying', 'restwell-retreats' ); ?></a></p>
				<?php endif; ?>
			</div>
			<div class="split__media">
				<img src="<?php echo esc_url( restwell_theme_image_url( 'bungalow/EX-1-LS.jpg' ) ); ?>" alt="<?php esc_attr_e( 'The white bungalow and its driveway', 'restwell-retreats' ); ?>" width="1600" height="1067" loading="lazy" decoding="async" />
			</div>
		</div>
	</div>
</section>

	<?php if ( ! empty( $stay_docs ) ) : ?>
<section class="section-y band-subtle" id="documents" aria-labelledby="stay-docs-h">
	<div class="container">
		<header class="section-head">
			<h2 id="stay-docs-h"><?php esc_html_e( 'Your documents', 'restwell-retreats' ); ?></h2>
			<p class="lede">
				<?php
				$stay_closed = array_filter(
					$stay_docs,
					static function ( $d ) {
						return empty( $d['open'] );
					}
				);
				if ( empty( $stay_closed ) ) {
					esc_html_e( 'Everything you need to know before you arrive. Have a read when you’ve got ten minutes and a cuppa.', 'restwell-retreats' );
				} else {
					$stay_wait = reset( $stay_closed );
					echo esc_html(
						sprintf(
							/* translators: %s: document name, e.g. Welcome Guide */
							__( 'Have a read of the rules and policies before you set off. Your %s will be here once your balance is paid.', 'restwell-retreats' ),
							$stay_wait['title']
						)
					);
				}
				?>
			</p>
		</header>
		<?php // Each name is a real link to the full-screen reader; assets/js/stay-page.js turns them into tabs for the book below. ?>
		<nav class="doc-tabs" aria-label="<?php esc_attr_e( 'Choose a document', 'restwell-retreats' ); ?>" data-stay-tabs>
			<?php foreach ( $stay_docs as $stay_doc ) : ?>
				<?php if ( ! empty( $stay_doc['open'] ) ) : ?>
					<a
						href="<?php echo esc_url( restwell_stay_reader_url( $stay_doc['id'] ) ); ?>"
						data-embed="<?php echo esc_url( restwell_stay_reader_url( $stay_doc['id'], array( 'embed' => '1' ) ) ); ?>"
						data-title="<?php echo esc_attr( $stay_doc['title'] ); ?>"
						<?php echo $stay_doc['id'] === $stay_first ? 'aria-current="true"' : ''; ?>
					><?php echo esc_html( $stay_doc['title'] ); ?></a>
				<?php else : ?>
					<button type="button" data-locked="<?php echo esc_attr( $stay_doc['title'] ); ?>"><?php echo esc_html( $stay_doc['title'] ); ?></button>
				<?php endif; ?>
			<?php endforeach; ?>
		</nav>
		<p class="doc-locked" id="stay-locked" role="status" hidden></p>
		<?php
		foreach ( $stay_docs as $stay_doc ) :
			if ( $stay_doc['id'] !== $stay_first ) {
				continue;
			}
			?>
			<iframe
				class="doc-book"
				id="stay-book"
				title="<?php echo esc_attr( sprintf( /* translators: %s: document name */ __( '%s, open as a book', 'restwell-retreats' ), $stay_doc['title'] ) ); ?>"
				src="<?php echo esc_url( restwell_stay_reader_url( $stay_doc['id'], array( 'embed' => '1' ) ) ); ?>"
				loading="lazy"
				data-title-pattern="<?php echo esc_attr( /* translators: %s: document name */ __( '%s, open as a book', 'restwell-retreats' ) ); ?>"
			></iframe>
			<p class="doc-full" id="stay-full-wrap">
				<a class="text-link" id="stay-full" href="<?php echo esc_url( restwell_stay_reader_url( $stay_doc['id'] ) ); ?>" data-pattern="<?php echo esc_attr( /* translators: %s: document name */ __( 'Open the %s full screen', 'restwell-retreats' ) ); ?>">
					<?php echo esc_html( sprintf( /* translators: %s: document name */ __( 'Open the %s full screen', 'restwell-retreats' ), $stay_doc['title'] ) ); ?>
				</a>
			</p>
		<?php endforeach; ?>
		<p class="doc-locked-text" id="stay-locked-pattern" hidden><?php echo esc_html( /* translators: %s: document name */ __( 'You can open the %s here once your balance is paid.', 'restwell-retreats' ) ); ?></p>
	</div>
</section>
	<?php endif; ?>

<section class="section-y band-white" id="help" aria-labelledby="stay-help-h">
	<div class="container">
		<header class="section-head">
			<h2 id="stay-help-h"><?php esc_html_e( 'If you need help', 'restwell-retreats' ); ?></h2>
			<p class="lede"><?php esc_html_e( 'If someone is hurt or in danger, call 999 first, then let us know. If something in the house needs sorting quickly, call us and we’ll talk you through it.', 'restwell-retreats' ); ?></p>
		</header>
		<p><a class="btn btn-outline-teal" href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', $stay_phone ) ); ?>"><?php echo esc_html( sprintf( /* translators: %s: phone number */ __( 'Call %s', 'restwell-retreats' ), $stay_phone ) ); ?></a></p>
		<?php if ( ! $admin_bypass ) : ?>
		<p class="gg-secondary__hint">
			<?php esc_html_e( 'On a shared computer?', 'restwell-retreats' ); ?>
			<a class="text-link" href="<?php echo esc_url( add_query_arg( 'gg_reset', '1', get_permalink() ) ); ?>"><?php esc_html_e( 'Sign out of Your stay', 'restwell-retreats' ); ?></a>
		</p>
		<?php endif; ?>
	</div>
</section>
<?php endif; ?>

</main>
<?php
get_footer();
