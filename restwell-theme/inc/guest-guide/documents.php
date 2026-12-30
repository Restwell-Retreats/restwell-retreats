<?php
/**
 * Your stay: the documents guests can open, and where their files live.
 *
 * Each document is a PDF plus one picture per page (made in wp-admin when it is
 * uploaded), a small file of words and links, and a hand-written text version.
 * The files sit in a folder closed to the web and are only ever sent by
 * inc/guest-guide/files.php after an access check.
 *
 * @package Restwell_Retreats
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Every document staff have set up, in display order. */
function restwell_stay_docs(): array {
	$docs = get_option( 'restwell_stay_docs', array() );
	return is_array( $docs ) ? array_values( array_filter( $docs, 'is_array' ) ) : array();
}

function restwell_stay_doc( string $id ): ?array {
	foreach ( restwell_stay_docs() as $doc ) {
		if ( (string) ( $doc['id'] ?? '' ) === $id ) {
			return $doc;
		}
	}
	return null;
}

/** 'deposit' documents open to any current guest; 'paid' ones only once the balance is in. */
/** The document picked to show first (the Welcome Guide) turns like a book. The rest are single sheets. */
function restwell_stay_is_book( array $doc ): bool {
	return ! empty( $doc['featured'] );
}

function restwell_stay_can_open( array $doc, string $stage ): bool {
	if ( 'paid' === $stage ) {
		return true;
	}
	return 'deposit' === $stage && 'paid' !== (string) ( $doc['stage'] ?? 'paid' );
}

/** The documents to show a guest at this stage, each with 'open'. Ones with no pages yet are left out. */
function restwell_stay_docs_for( string $stage ): array {
	$out = array();
	foreach ( restwell_stay_docs() as $doc ) {
		if ( (int) ( $doc['pages'] ?? 0 ) > 0 ) {
			$doc['open'] = restwell_stay_can_open( $doc, $stage );
			$out[]       = $doc;
		}
	}
	return $out;
}

/** Only page pictures, the words-and-links file and the PDF are ever sent. Everything else, text.md included, stays put. */
function restwell_stay_file_ok( string $name, int $pages ): bool {
	if ( 'meta.json' === $name || 'doc.pdf' === $name ) {
		return true;
	}
	if ( ! preg_match( '/^[ph]-([1-9]\d{0,2})\.jpg$/', $name, $m ) ) {
		return false;
	}
	return (int) $m[1] <= $pages;
}

/** "Restwell Welcome Guide.pdf", so a saved copy has a name people recognise. */
function restwell_stay_pdf_name( array $doc ): string {
	$title = str_replace( '&', 'and', (string) ( $doc['title'] ?? '' ) );
	$title = trim( (string) preg_replace( '/\s+/', ' ', (string) preg_replace( '/[^A-Za-z0-9 \-]/', '', $title ) ) );
	return 'Restwell ' . ( '' === $title ? 'document' : $title ) . '.pdf';
}

/** True when a folder holds the PDF, the words file and both pictures of every page. */
function restwell_stay_upload_complete( string $dir, int $pages ): bool {
	if ( $pages < 1 || ! is_file( $dir . '/meta.json' ) || ! is_file( $dir . '/doc.pdf' ) ) {
		return false;
	}
	for ( $n = 1; $n <= $pages; $n++ ) {
		if ( ! is_file( $dir . '/p-' . $n . '.jpg' ) || ! is_file( $dir . '/h-' . $n . '.jpg' ) ) {
			return false;
		}
	}
	return true;
}

function restwell_stay_remove_dir( string $dir ): void {
	if ( ! is_dir( $dir ) ) {
		return;
	}
	foreach ( (array) scandir( $dir ) as $file ) {
		if ( '.' !== $file && '..' !== $file && is_file( $dir . '/' . $file ) ) {
			unlink( $dir . '/' . $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink -- our own private folder.
		}
	}
	rmdir( $dir ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- our own private folder.
}

/**
 * Puts a finished upload live in one step. An unfinished one changes nothing, so guests keep the old pages.
 * A text version someone has written is carried over.
 */
function restwell_stay_swap_in( string $new_dir, string $live_dir, int $pages ): bool {
	if ( ! restwell_stay_upload_complete( $new_dir, $pages ) ) {
		return false;
	}
	$old_dir = $live_dir . '-old-' . bin2hex( random_bytes( 4 ) );
	if ( is_dir( $live_dir ) ) {
		if ( is_file( $live_dir . '/text.md' ) && ! is_file( $new_dir . '/text.md' ) ) {
			copy( $live_dir . '/text.md', $new_dir . '/text.md' );
		}
		if ( ! rename( $live_dir, $old_dir ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename -- an atomic swap is the point.
			return false;
		}
	}
	if ( ! rename( $new_dir, $live_dir ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename -- an atomic swap is the point.
		if ( is_dir( $old_dir ) ) {
			rename( $old_dir, $live_dir ); // phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename -- put the old pages back.
		}
		return false;
	}
	restwell_stay_remove_dir( $old_dir );
	return true;
}

/** The private folder for all documents. Made on first use, with web access shut off. */
function restwell_stay_root(): string {
	$root = trailingslashit( wp_upload_dir()['basedir'] ) . 'restwell-stay';
	if ( ! is_dir( $root ) ) {
		wp_mkdir_p( $root );
	}
	if ( ! is_file( $root . '/.htaccess' ) ) {
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- two tiny guard files in our own folder.
		file_put_contents( $root . '/.htaccess', "Require all denied\nDeny from all\n" );
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- as above.
		file_put_contents( $root . '/index.php', "<?php\n// Silence is golden.\n" );
	}
	return $root;
}

/** A document's folder. $dir is the random name stored with the document, never anything a visitor typed. */
function restwell_stay_dir( string $dir ): string {
	return restwell_stay_root() . '/' . preg_replace( '/[^a-f0-9]/', '', $dir );
}

/** The hand-written text version, or '' when nobody has written one yet. */
function restwell_stay_text( array $doc ): string {
	$file = restwell_stay_dir( (string) ( $doc['dir'] ?? '' ) ) . '/text.md';
	return is_file( $file ) ? (string) file_get_contents( $file ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local file.
}

function restwell_stay_save_text( string $id, string $md ): bool {
	$doc = restwell_stay_doc( $id );
	if ( ! $doc || '' === (string) ( $doc['dir'] ?? '' ) ) {
		return false;
	}
	$dir = restwell_stay_dir( (string) $doc['dir'] );
	if ( ! is_dir( $dir ) ) {
		wp_mkdir_p( $dir );
	}
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- our own private folder.
	return false !== file_put_contents( $dir . '/text.md', str_replace( "\r\n", "\n", $md ) );
}

/** Where the Your stay page asks for one of a document's files. */
function restwell_stay_file_url( string $doc_id, string $name ): string {
	return add_query_arg( 'stay_file', rawurlencode( $doc_id . '/' . $name ), restwell_gg_get_guide_url() );
}
