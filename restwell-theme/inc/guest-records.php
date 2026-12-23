<?php
/**
 * Guest records: who stayed, kept because the Immigration (Hotel Records) Order 1972 asks for it.
 *
 * Off until switched on in Restwell → Guest records. The switch also adds the matching
 * privacy policy section, so the policy and the form can't disagree.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/guest-records/countries.php';
require_once __DIR__ . '/guest-records/crypto.php';
require_once __DIR__ . '/guest-records/store.php';
require_once __DIR__ . '/guest-records/policy.php';
require_once __DIR__ . '/guest-records/form.php';
require_once __DIR__ . '/guest-records/admin.php';
