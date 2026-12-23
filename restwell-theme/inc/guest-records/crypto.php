<?php
/**
 * Encrypts guest details before they reach the database.
 *
 * The key is a file in wp-content, not an option, so a copy of the database alone can't be read.
 * It sits outside the theme because theme uploads replace the whole theme folder.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function restwell_guest_key_path(): string {
	return WP_CONTENT_DIR . '/restwell-guest-key.php';
}

function restwell_guest_key_from_file(): string {
	$path = restwell_guest_key_path();
	if ( ! is_readable( $path ) ) {
		return '';
	}
	$hex = include $path;
	return is_string( $hex ) && preg_match( '/^[0-9a-f]{64}$/', $hex ) ? (string) hex2bin( $hex ) : '';
}

/** Makes the key on first use. Mode "x" fails if another request got there first, so a key is never overwritten. */
function restwell_guest_key(): string {
	$key = restwell_guest_key_from_file();
	if ( '' !== $key || file_exists( restwell_guest_key_path() ) ) {
		return $key;
	}
	// phpcs:disable WordPress.WP.AlternativeFunctions, WordPress.PHP.NoSilencedErrors.Discouraged -- WP_Filesystem has no create-only write.
	$handle = @fopen( restwell_guest_key_path(), 'x' );
	if ( $handle ) {
		fwrite( $handle, "<?php\n// Restwell guest records can't be read without this key. Keep it with your backups.\nif ( ! defined( 'ABSPATH' ) ) {\n\texit;\n}\nreturn '" . bin2hex( random_bytes( 32 ) ) . "';\n" );
		fclose( $handle );
		@chmod( restwell_guest_key_path(), 0600 );
	}
	// phpcs:enable
	return restwell_guest_key_from_file();
}

function restwell_guest_encrypt( array $data, string $key ): string {
	if ( 32 !== strlen( $key ) ) {
		return '';
	}
	$nonce = random_bytes( SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
	return base64_encode( $nonce . sodium_crypto_secretbox( (string) wp_json_encode( $data ), $nonce, $key ) );
}

/** Null means it can't be read: wrong or missing key, or a damaged row. */
function restwell_guest_decrypt( string $stored, string $key ): ?array {
	$raw = base64_decode( $stored, true );
	if ( 32 !== strlen( $key ) || false === $raw || strlen( $raw ) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ) {
		return null;
	}
	$json = sodium_crypto_secretbox_open(
		substr( $raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ),
		substr( $raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ),
		$key
	);
	$data = false === $json ? null : json_decode( $json, true );
	return is_array( $data ) ? $data : null;
}
