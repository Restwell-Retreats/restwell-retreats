<?php
/** The privacy policy's guest records section. Shown only while the form is on. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function restwell_guest_records_policy_html(): string {
	return '<h2>Guest records the law asks for</h2>
<p>The law asks us to keep a record of everyone aged 16 or over who stays overnight. This includes carers who sleep at the bungalow. We ask for each person’s name, nationality, and arrival and leaving dates.</p>
<p>Some guests from abroad also need to give a passport or ID number, and where it was issued. We ask where they are going next, with the full address if they know it. We don’t ask for a copy of the passport.</p>
<p>One person can fill in our guest form for the whole group. We encrypt the answers when we store them, and only our administrators can open them. None of our analytics tools run on that form.</p>
<p>Our legal basis is that the law requires it (UK GDPR Article 6(1)(c)). The rule is the Immigration (Hotel Records) Order 1972. The police, or someone the Home Secretary authorises, can ask to see these records, and we must show them.</p>
<p>We keep guest records for 12 months after you leave, then the website deletes them. Copies in our host’s backups go when those backups are replaced. Your booking record is separate, so we still keep that for up to three years.</p>

';
}

function restwell_guest_records_apply_policy( string $html ): string {
	if ( function_exists( 'restwell_privacy_policy_version' ) ) {
		$line = 'This is version ' . restwell_privacy_policy_version() . ', last updated on ' . restwell_privacy_policy_updated_label() . '.';
		$html = (string) preg_replace( '/This is version \d{4}-\d{2}-\d{2}, last updated on [^.<]+\./', $line, $html );
	}
	if ( ! restwell_guest_records_enabled() ) {
		return $html;
	}
	$before = '<h2>Who we share it with</h2>';
	return false === strpos( $html, $before )
		? $html . "\n" . restwell_guest_records_policy_html()
		: str_replace( $before, restwell_guest_records_policy_html() . $before, $html );
}
