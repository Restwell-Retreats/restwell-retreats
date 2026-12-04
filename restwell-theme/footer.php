<?php
/**
 * Footer template — mockup chrome (partner + legal; mid-cta lives on pages).
 *
 * @package Restwell_Retreats
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$legal_entity_name = (string) get_option( 'restwell_footer_legal_name', __( 'Homely Housing Investments Ltd t/a Restwell Retreats', 'restwell-retreats' ) );

$footer_partner_url = trim( (string) get_option( 'restwell_footer_partner_url', 'https://www.continuitycareservices.co.uk/' ) );
if ( $footer_partner_url === '' ) {
	$footer_partner_url = 'https://www.continuitycareservices.co.uk/';
}
$footer_cqc_profile_url = trim( (string) get_option( 'restwell_footer_cqc_profile_url', 'https://www.cqc.org.uk/location/1-2624556588' ) );
if ( $footer_cqc_profile_url === '' ) {
	$footer_cqc_profile_url = 'https://www.cqc.org.uk/location/1-2624556588';
}

// Listing sites that feature the bungalow ("Find us on"). Add a site here,
// label then URL, and it joins the footer line in this order.
$footer_listings = array(
	array(
		'label' => __( 'Visit Kent', 'restwell-retreats' ),
		'url'   => 'https://www.visitkent.co.uk/',
	),
	array(
		'label' => __( 'Euan’s Guide', 'restwell-retreats' ),
		'url'   => 'https://www.euansguide.com/venues/restwell-retreats-whitstable',
	),
	array(
		'label' => __( 'Accessible Holiday Escapes', 'restwell-retreats' ),
		'url'   => 'https://accessibleholidayescapes.co.uk/escapes/restwell-retreats/',
	),
);

$logo_url = function_exists( 'restwell_get_logo_url' ) ? restwell_get_logo_url( 'restwell_logo_long_id', 'long_logo.png' ) : '';
$brand    = function_exists( 'restwell_site_logo_accessible_name' ) ? restwell_site_logo_accessible_name() : get_bloginfo( 'name' );

$footer_phone = (string) get_option( 'restwell_phone_number', '01622 809881' );
$footer_phone_tel = preg_replace( '/[^0-9+]/', '', $footer_phone );
$footer_email = (string) get_option( 'restwell_public_email', 'hello@restwellretreats.co.uk' );
if ( '' === $footer_email || ! is_email( $footer_email ) ) {
	$footer_email = 'hello@restwellretreats.co.uk';
}

// Main pages, so phones have a route onward without scrolling back to the menu (audit I34).
$footer_explore = array();
foreach (
	array(
		'the-property'  => __( 'The property', 'restwell-retreats' ),
		'accessibility' => __( 'Accessibility', 'restwell-retreats' ),
		'pricing'       => __( 'Pricing', 'restwell-retreats' ),
		'how-it-works'  => __( 'How it works', 'restwell-retreats' ),
		'optional-care' => __( 'Optional care', 'restwell-retreats' ),
		'faq'           => __( 'FAQ', 'restwell-retreats' ),
		'blog'          => __( 'Blog', 'restwell-retreats' ),
		'enquire'       => __( 'Enquire', 'restwell-retreats' ),
	) as $footer_slug => $footer_label
) {
	$footer_explore[ $footer_label ] = function_exists( 'restwell_nav_resolve_page_url' ) ? restwell_nav_resolve_page_url( $footer_slug ) : home_url( '/' . $footer_slug . '/' );
}
$privacy_url  = function_exists( 'restwell_nav_resolve_page_url' ) ? restwell_nav_resolve_page_url( 'privacy-policy' ) : home_url( '/privacy-policy/' );
$terms_url    = function_exists( 'restwell_nav_resolve_page_url' ) ? restwell_nav_resolve_page_url( 'terms-and-conditions' ) : home_url( '/terms-and-conditions/' );
$a11y_pol_url = function_exists( 'restwell_nav_resolve_page_url' ) ? restwell_nav_resolve_page_url( 'accessibility-policy' ) : home_url( '/accessibility-policy/' );
?>
<?php
// Footer columns mirror the header menu's two groups, so the two never
// disagree; FAQ and Blog (top-level in the header) join "Plan your trip".
$footer_groups = array();
if ( function_exists( 'restwell_get_primary_nav_structure' ) ) {
	$footer_top_links = array();
	foreach ( restwell_get_primary_nav_structure() as $footer_item ) {
		if ( 'dropdown' === $footer_item['type'] ) {
			$footer_groups[] = array(
				'id'    => (string) $footer_item['nav_id'],
				'label' => (string) $footer_item['label'],
				'links' => $footer_item['children'],
			);
		} elseif ( '' !== (string) $footer_item['slug'] ) {
			$footer_top_links[] = $footer_item;
		}
	}
	if ( $footer_groups && $footer_top_links ) {
		$footer_last = count( $footer_groups ) - 1;
		$footer_groups[ $footer_last ]['links'] = array_merge( $footer_groups[ $footer_last ]['links'], $footer_top_links );
	}
}
if ( ! $footer_groups ) {
	$footer_fallback = array();
	foreach ( $footer_explore as $footer_label => $footer_url ) {
		$footer_fallback[] = array(
			'label' => $footer_label,
			'url'   => $footer_url,
		);
	}
	$footer_groups[] = array(
		'id'    => 'explore',
		'label' => __( 'Explore', 'restwell-retreats' ),
		'links' => $footer_fallback,
	);
}
$footer_enquire_url = function_exists( 'restwell_nav_resolve_page_url' ) ? restwell_nav_resolve_page_url( 'enquire' ) : home_url( '/enquire/' );
?>
<footer class="site-footer">
	<div class="container">
		<div class="site-footer__top">
			<div class="site-footer__brand">
				<a class="logo" href="<?php echo esc_url( home_url( '/' ) ); ?>"<?php echo $logo_url ? ' aria-label="' . esc_attr( $brand ) . '"' : ''; ?>>
					<?php if ( $logo_url ) : ?>
						<img
							src="<?php echo esc_url( $logo_url ); ?>"
							alt=""
							class="site-logo__img"
							width="282"
							height="44"
							sizes="176px"
						>
					<?php else : ?>
						<?php echo esc_html( $brand ); ?>
					<?php endif; ?>
				</a>
				<p class="site-footer__signoff"><?php esc_html_e( 'Rest Easy, Stay Well.', 'restwell-retreats' ); ?></p>
				<p class="site-footer__partner-line"><?php esc_html_e( 'Accessible holidays, Whitstable, Kent', 'restwell-retreats' ); ?></p>
				<?php if ( $footer_listings ) : ?>
				<nav class="site-footer__partner-line site-footer__listings" aria-labelledby="footer-listings-h">
					<span id="footer-listings-h"><?php esc_html_e( 'Find us on', 'restwell-retreats' ); ?></span><span aria-hidden="true">:</span>
					<ul role="list">
					<?php
					// No whitespace between items: the CSS dot supplies the gap.
					foreach ( $footer_listings as $footer_listing ) {
						printf(
							'<li><a href="%1$s" target="_blank" rel="noopener noreferrer">%2$s<span class="sr-only"> %3$s</span></a></li>',
							esc_url( $footer_listing['url'] ),
							esc_html( $footer_listing['label'] ),
							esc_html__( '(opens in new tab)', 'restwell-retreats' )
						);
					}
					?>
					</ul>
				</nav>
				<?php endif; ?>
				<p class="site-footer__partner-line site-footer__partner-links">
					<?php esc_html_e( 'Sister company:', 'restwell-retreats' ); ?>
					<a href="<?php echo esc_url( $footer_partner_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Continuity of Care Services', 'restwell-retreats' ); ?><span class="sr-only"> <?php esc_html_e( '(opens in new tab)', 'restwell-retreats' ); ?></span></a>
					<a href="<?php echo esc_url( $footer_cqc_profile_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'CQC inspection profile', 'restwell-retreats' ); ?><span class="sr-only"> <?php esc_html_e( '(opens in new tab)', 'restwell-retreats' ); ?></span></a>
				</p>
			</div>
			<?php foreach ( $footer_groups as $footer_group ) : ?>
				<?php $footer_group_h = 'footer-' . sanitize_html_class( $footer_group['id'] ) . '-h'; ?>
			<nav class="site-footer__col" aria-labelledby="<?php echo esc_attr( $footer_group_h ); ?>">
				<p class="site-footer__heading" id="<?php echo esc_attr( $footer_group_h ); ?>"><?php echo esc_html( $footer_group['label'] ); ?></p>
				<ul class="site-footer__links">
					<?php foreach ( $footer_group['links'] as $footer_link ) : ?>
						<?php $footer_link_current = function_exists( 'restwell_nav_url_is_current' ) && restwell_nav_url_is_current( $footer_link['url'] ); ?>
					<li><a href="<?php echo esc_url( $footer_link['url'] ); ?>"<?php echo $footer_link_current ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $footer_link['label'] ); ?></a></li>
					<?php endforeach; ?>
				</ul>
			</nav>
			<?php endforeach; ?>
			<div class="site-footer__col site-footer__contact">
				<p class="site-footer__heading"><?php esc_html_e( 'Get in touch', 'restwell-retreats' ); ?></p>
				<ul class="site-footer__links">
					<li><a href="tel:<?php echo esc_attr( $footer_phone_tel ); ?>"><?php echo esc_html( $footer_phone ); ?></a></li>
					<li><a href="mailto:<?php echo esc_attr( $footer_email ); ?>"><?php echo esc_html( $footer_email ); ?></a></li>
				</ul>
				<?php if ( ! is_page_template( 'template-enquire.php' ) ) : // The form is already on the page. ?>
				<a class="btn btn-gold" href="<?php echo esc_url( $footer_enquire_url ); ?>"><?php esc_html_e( 'Enquire', 'restwell-retreats' ); ?></a>
				<?php endif; ?>
			</div>
		</div>
		<div class="site-footer__bottom">
			<nav class="site-footer__legal" aria-label="<?php esc_attr_e( 'Legal', 'restwell-retreats' ); ?>">
				<a href="<?php echo esc_url( $privacy_url ); ?>"><?php esc_html_e( 'Privacy Policy', 'restwell-retreats' ); ?></a>
				<a href="<?php echo esc_url( $terms_url ); ?>"><?php esc_html_e( 'Terms &amp; Conditions', 'restwell-retreats' ); ?></a>
				<a href="<?php echo esc_url( $a11y_pol_url ); ?>"><?php esc_html_e( 'Website accessibility', 'restwell-retreats' ); ?></a>
				<?php if ( function_exists( 'restwell_cookie_consent_is_gated' ) && restwell_cookie_consent_is_gated() ) : ?>
					<button type="button" class="site-footer__cookie-settings" data-cookie-settings><?php esc_html_e( 'Cookie settings', 'restwell-retreats' ); ?></button>
				<?php endif; ?>
			</nav>
			<p class="site-footer__copyright">
				<?php esc_html_e( 'Website Design by', 'restwell-retreats' ); ?>
				<a href="https://www.linkedin.com/in/ellie-smith-me/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Ellie Smith', 'restwell-retreats' ); ?><span class="sr-only"> <?php esc_html_e( '(opens in new tab)', 'restwell-retreats' ); ?></span></a>
				&copy; <?php echo esc_html( gmdate( 'Y' ) ); ?> <?php echo esc_html( $legal_entity_name ); ?>. <?php esc_html_e( 'All rights reserved.', 'restwell-retreats' ); ?>
			</p>
		</div>
	</div>
</footer>
<?php get_template_part( 'template-parts/cookie-banner' ); ?>
<div class="lightbox" id="gallery-lightbox" hidden role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'Photo gallery', 'restwell-retreats' ); ?>">
	<button type="button" class="lightbox__close" data-lightbox-close>
		<?php restwell_the_icon( 'x' ); ?>
		<?php esc_html_e( 'Close', 'restwell-retreats' ); ?>
	</button>
	<div class="lightbox__stage">
		<button type="button" class="lightbox__nav lightbox__nav--prev" data-lightbox-prev aria-label="<?php esc_attr_e( 'Previous image', 'restwell-retreats' ); ?>">
			<?php restwell_the_icon( 'chevron-left' ); ?>
		</button>
		<figure class="lightbox__figure">
			<img class="lightbox__image" data-lightbox-image alt="<?php echo esc_attr__( 'Gallery image', 'restwell-retreats' ); ?>" decoding="async" />
		</figure>
		<button type="button" class="lightbox__nav lightbox__nav--next" data-lightbox-next aria-label="<?php esc_attr_e( 'Next image', 'restwell-retreats' ); ?>">
			<?php restwell_the_icon( 'chevron-right' ); ?>
		</button>
	</div>
	<div class="lightbox__meta">
		<p class="lightbox__status" data-lightbox-status aria-live="polite"></p>
		<p class="lightbox__caption" data-lightbox-caption></p>
	</div>
</div>
<button type="button" class="scroll-top" data-scroll-top hidden aria-label="<?php esc_attr_e( 'Back to top', 'restwell-retreats' ); ?>">
	<?php restwell_the_icon( 'arrow-up' ); ?>
</button>
<?php wp_footer(); ?>
</body>
</html>
