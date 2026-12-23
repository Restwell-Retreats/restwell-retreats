<?php
/**
 * The guest form page. See inc/guest-records/form.php.
 *
 * @param array $args { booking: ?array, token: string, sent: string, form: array }
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$booking = $args['booking'];
$form    = $args['form'];
$form_errors  = $form['errors'];
$phone   = (string) get_option( 'restwell_phone_number', '01622 809881' );
$tel     = preg_replace( '/\s+/', '', $phone );
$form_action  = '' !== $args['token'] ? add_query_arg( 'b', $args['token'], restwell_guest_form_url() ) : restwell_guest_form_url();

get_header();
?>
<main id="main-content">
<?php
get_template_part(
	'template-parts/concept/photo-hero',
	null,
	array(
		'heading' => __( 'Who’s staying?', 'restwell-retreats' ),
		'intro'   => __( 'The law asks us to keep a record of everyone aged 16 or over who stays, including carers who sleep at the bungalow. One person can fill this in for the group.', 'restwell-retreats' ),
	)
);
?>
<section class="section-y band-white" id="guest-form">
	<div class="container layout-sidebar">
		<div>
			<?php if ( ! restwell_guest_records_enabled() ) : ?>
			<p class="gg-banner"><?php esc_html_e( 'This form is switched off. Only administrators can see it.', 'restwell-retreats' ); ?></p>
			<?php endif; ?>
			<?php if ( '' !== $args['sent'] ) : ?>
			<div class="step-success" tabindex="-1" data-guest-form-sent>
				<span class="icon-circle icon-circle--lg" aria-hidden="true"><?php restwell_the_icon( 'check' ); ?></span>
				<h2><?php esc_html_e( 'Thank you, we’ve got your details', 'restwell-retreats' ); ?></h2>
				<p class="lede">
					<?php
					if ( 'next' === $args['sent'] ) {
						esc_html_e( 'One thing is left. We need to know where anyone from abroad is going next, so we’ll ask before you leave.', 'restwell-retreats' );
					} else {
						esc_html_e( 'That’s everything we need.', 'restwell-retreats' );
					}
					echo ' ';
					esc_html_e( 'If anyone else joins you, or something changes, call us and we’ll update it.', 'restwell-retreats' );
					?>
				</p>
			</div>
			<?php else : ?>
				<?php if ( $form_errors ) : ?>
			<div class="form-errors" role="alert" tabindex="-1" data-guest-form-errors>
				<p><strong><?php esc_html_e( 'Please check the form and try again.', 'restwell-retreats' ); ?></strong></p>
				<ul>
					<?php foreach ( $form_errors as $field => $message ) : ?>
					<li>
						<?php if ( '' !== $field ) : ?>
						<a href="#<?php echo esc_attr( $field ); ?>"><?php echo esc_html( $message ); ?></a>
						<?php else : ?>
							<?php echo esc_html( $message ); ?>
						<?php endif; ?>
					</li>
					<?php endforeach; ?>
				</ul>
			</div>
			<?php endif; ?>
			<form class="form-stack" method="post" action="<?php echo esc_url( $form_action ); ?>" novalidate data-guest-form>
				<?php wp_nonce_field( RESTWELL_GUEST_FORM_NONCE, 'gr_nonce', false ); ?>
				<input type="hidden" name="restwell_guest_form" value="1" />
				<input type="hidden" name="restwell_form_opened_at" value="<?php echo esc_attr( (string) time() ); ?>" />
				<div class="field" hidden aria-hidden="true">
					<label for="gr_website">Website</label>
					<input type="text" id="gr_website" name="gr_website" tabindex="-1" autocomplete="off" />
				</div>
				<fieldset class="form-stack">
					<legend class="form-legend"><?php esc_html_e( 'Your stay', 'restwell-retreats' ); ?></legend>
					<?php if ( ! empty( $booking['has_dates'] ) ) : ?>
					<p>
						<?php
						/* translators: 1: arrival date, 2: leaving date */
						echo esc_html( sprintf( __( 'Arriving %1$s and leaving %2$s.', 'restwell-retreats' ), wp_date( 'l j F Y', strtotime( $booking['arrive'] . ' 12:00 UTC' ) ), wp_date( 'l j F Y', strtotime( $booking['leave'] . ' 12:00 UTC' ) ) ) );
						?>
					</p>
					<?php endif; ?>
					<?php if ( empty( $booking['has_dates'] ) ) : ?>
					<div class="form-grid form-grid--2">
						<?php
						if ( ! $booking ) {
							restwell_guest_form_input( 'booking', 'gr[name]', __( 'Name on the booking', 'restwell-retreats' ), $form['booking_name'], $form_errors, array( 'required' => true ) );
							restwell_guest_form_input(
								'email',
								'gr[email]',
								__( 'Email on the booking', 'restwell-retreats' ),
								$form['email'],
								$form_errors,
								array(
									'type'     => 'email',
									'required' => true,
									'fill'     => 'email',
									'error'    => __( 'Add a valid email address.', 'restwell-retreats' ),
								)
							);
						}
						restwell_guest_form_input(
							'arrive',
							'gr[arrive]',
							__( 'Date you arrive', 'restwell-retreats' ),
							$form['arrive'],
							$form_errors,
							array(
								'type'     => 'date',
								'required' => true,
							)
						);
						restwell_guest_form_input(
							'leave',
							'gr[leave]',
							__( 'Date you leave', 'restwell-retreats' ),
							$form['leave'],
							$form_errors,
							array(
								'type'     => 'date',
								'required' => true,
								'error'    => __( 'Choose a date after you arrive.', 'restwell-retreats' ),
							)
						);
						?>
					</div>
					<?php endif; ?>
				</fieldset>
				<?php
				for ( $i = 0; $i < RESTWELL_GUEST_RECORDS_MAX; $i++ ) {
					restwell_guest_form_fieldset( $i, $form['guests'][ $i ] ?? array(), $form_errors );
				}
				?>
				<div class="form-actions" data-guest-buttons hidden>
					<button class="btn btn-outline-teal" type="button" data-guest-add><?php esc_html_e( 'Add another guest', 'restwell-retreats' ); ?></button>
					<button class="btn btn-outline-teal" type="button" data-guest-remove></button>
				</div>
				<p class="sr-only" role="status" data-guest-status></p>
				<div data-guest-group>
					<?php restwell_guest_form_input( 'note', 'gr[note]', __( 'Is anyone arriving or leaving on a different day? (optional)', 'restwell-retreats' ), $form['note'], $form_errors, array( 'hint' => __( 'Tell us who and when. Leave this blank if you’re all here for the same dates.', 'restwell-retreats' ) ) ); ?>
				</div>
				<p class="field-hint">
					<span data-guest-group><?php esc_html_e( 'Please let the others know you’re sharing their details.', 'restwell-retreats' ); ?></span>
					<?php esc_html_e( 'We delete this record 12 months after you leave.', 'restwell-retreats' ); ?>
					<a class="text-link" href="<?php echo esc_url( home_url( '/privacy-policy/#guest-records-the-law-asks-for' ) ); ?>"><?php esc_html_e( 'How we look after it', 'restwell-retreats' ); ?></a>
				</p>
				<div class="form-actions">
					<button class="btn btn-gold" type="submit"><?php esc_html_e( 'Send guest details', 'restwell-retreats' ); ?></button>
				</div>
			</form>
			<?php endif; ?>
		</div>
		<aside class="sidebar-card" aria-label="<?php esc_attr_e( 'Help with this form', 'restwell-retreats' ); ?>">
			<h2><?php esc_html_e( 'Need a hand?', 'restwell-retreats' ); ?></h2>
			<p><?php esc_html_e( 'If the form is tricky to use, call us and we’ll fill it in with you.', 'restwell-retreats' ); ?></p>
			<p><strong><?php esc_html_e( 'Phone', 'restwell-retreats' ); ?></strong><br /><a href="tel:<?php echo esc_attr( $tel ); ?>"><?php echo esc_html( $phone ); ?></a></p>
		</aside>
	</div>
</section>
</main>
<?php
get_footer();
