<?php
/**
 * Your stay: the page-turning reader and the plain-text version of a document.
 *
 * ?doc=<id> on the Your stay page prints the reader on its own (no site header),
 * &embed=1 is the same book for the frame inside the Your stay page, and
 * &view=text prints the hand-written text version with no script at all.
 *
 * @package Restwell_Retreats
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Bold, written links, and bare emails and UK phone numbers. Everything else is escaped. */
function restwell_stay_text_inline( string $text ): string {
	$pattern = '/\*\*(.+?)\*\*|\[([^\]]+)\]\(([^)\s]+)\)|([\w.+-]+@[\w-]+(?:\.[\w-]+)+)|\b(0\d{2,4} \d{3,4} ?\d{3,4})\b/';
	$out     = '';
	$at      = 0;
	preg_match_all( $pattern, $text, $found, PREG_SET_ORDER | PREG_OFFSET_CAPTURE );
	foreach ( $found as $m ) {
		$out .= esc_html( substr( $text, $at, $m[0][1] - $at ) );
		$at   = $m[0][1] + strlen( $m[0][0] );
		if ( isset( $m[1] ) && '' !== $m[1][0] ) {
			$out .= '<strong>' . restwell_stay_text_inline( $m[1][0] ) . '</strong>';
		} elseif ( isset( $m[2] ) && '' !== $m[2][0] ) {
			$url = $m[3][0];
			if ( preg_match( '#^https?://#i', $url ) ) {
				$out .= '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $m[2][0] ) . '</a>';
			} elseif ( preg_match( '#^(mailto:|tel:)[\w@.+\-]+$#i', $url ) ) {
				$out .= '<a href="' . esc_attr( $url ) . '">' . esc_html( $m[2][0] ) . '</a>';
			} else {
				$out .= esc_html( $m[2][0] );
			}
		} elseif ( isset( $m[4] ) && '' !== $m[4][0] ) {
			$out .= '<a href="mailto:' . esc_attr( $m[4][0] ) . '">' . esc_html( $m[4][0] ) . '</a>';
		} else {
			$out .= '<a href="tel:' . esc_attr( (string) preg_replace( '/\s/', '', $m[5][0] ) ) . '">' . esc_html( $m[5][0] ) . '</a>';
		}
	}
	return $out . esc_html( substr( $text, $at ) );
}

/**
 * The text version as HTML. A small Markdown subset: "# " title, "## " and "### " headings, "- " and "1. " lists,
 * blank lines between paragraphs. Sections get anchors, and a contents list when there are more than three.
 */
function restwell_stay_text_html( string $md ): string {
	$body  = '';
	$toc   = array();
	$title = '';
	foreach ( preg_split( '/\n{2,}/', trim( str_replace( "\r\n", "\n", $md ) ) ) as $block ) {
		$lines = array_values( array_filter( array_map( 'trim', explode( "\n", $block ) ), 'strlen' ) );
		if ( empty( $lines ) ) {
			continue;
		}
		if ( preg_match( '/^(#{1,3}) (.+)$/', $lines[0], $h ) ) {
			$text = esc_html( $h[2] );
			if ( 1 === strlen( $h[1] ) ) {
				$title .= '<h2 class="doc-title">' . $text . '</h2>';
			} elseif ( 2 === strlen( $h[1] ) ) {
				$id    = 's' . ( count( $toc ) + 1 );
				$toc[] = '<li><a href="#' . $id . '">' . $text . '</a></li>';
				$body .= '<h3 id="' . $id . '">' . $text . '</h3>';
			} else {
				$body .= '<h4>' . $text . '</h4>';
			}
			continue;
		}
		$is_item = static function ( $line ) {
			return (bool) preg_match( '/^(?:- |\d+\. )/', $line );
		};
		if ( count( array_filter( $lines, $is_item ) ) === count( $lines ) ) {
			$tag   = preg_match( '/^\d/', $lines[0] ) ? 'ol' : 'ul';
			$body .= '<' . $tag . '>';
			foreach ( $lines as $line ) {
				$body .= '<li>' . restwell_stay_text_inline( (string) preg_replace( '/^(?:- |\d+\. )/', '', $line ) ) . '</li>';
			}
			$body .= '</' . $tag . '>';
			continue;
		}
		$body .= '<p>' . restwell_stay_text_inline( implode( ' ', $lines ) ) . '</p>';
	}
	$nav = count( $toc ) > 3
		? '<nav class="toc" aria-label="' . esc_attr__( 'In this document', 'restwell-retreats' ) . '"><p class="toc__title">' . esc_html__( 'In this document', 'restwell-retreats' ) . '</p><ul>' . implode( '', $toc ) . '</ul></nav>'
		: '';
	return $title . $nav . $body;
}

/** What the reader script needs: page count, shape, where each page picture is, and each page's words and links. */
function restwell_stay_reader_data( array $doc, bool $embed, int $start ): array {
	$file  = restwell_stay_dir( (string) $doc['dir'] ) . '/meta.json';
	$meta  = is_file( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : array(); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local file.
	$pages = array();
	foreach ( (array) ( $meta['pages'] ?? array() ) as $page ) {
		$text = array();
		foreach ( (array) ( $page['blocks'] ?? array() ) as $block ) {
			$text[] = implode( '', array_column( (array) ( $block['parts'] ?? array() ), 't' ) );
		}
		$pages[] = array(
			'links' => (array) ( $page['links'] ?? array() ),
			'text'  => implode( "\n", $text ),
		);
	}
	return array(
		'title' => (string) $doc['title'],
		'ratio' => (float) ( $doc['ratio'] ?? 0.707 ),
		'pages' => $pages,
		'page'  => restwell_stay_file_url( (string) $doc['id'], 'p-{n}.jpg' ),
		'big'   => restwell_stay_file_url( (string) $doc['id'], 'h-{n}.jpg' ),
		'embed' => $embed,
		'sheets' => ! restwell_stay_is_book( $doc ),
		'start' => max( 1, min( count( $pages ), $start ) ),
	);
}

function restwell_stay_reader_url( string $doc_id, array $extra = array() ): string {
	return add_query_arg( array( 'doc' => rawurlencode( $doc_id ) ) + $extra, restwell_gg_get_guide_url() );
}

function restwell_stay_maybe_render_reader(): void {
	if ( ! isset( $_GET['doc'] ) || is_admin() || ! is_page_template( 'page-guest-guide.php' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only, access-checked below.
		return;
	}
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only view switches.
	$doc   = restwell_stay_doc( sanitize_key( wp_unslash( $_GET['doc'] ) ) );
	$text  = isset( $_GET['view'] ) && 'text' === $_GET['view'];
	$embed = isset( $_GET['embed'] ) && '1' === $_GET['embed'];
	$start = isset( $_GET['page'] ) ? absint( $_GET['page'] ) : 1;
	// phpcs:enable
	if ( ! $doc || (int) ( $doc['pages'] ?? 0 ) < 1 || ! restwell_stay_can_open( $doc, restwell_stay_current()['stage'] ) ) {
		restwell_stay_not_found();
	}
	status_header( 200 );
	nocache_headers();
	header( 'Content-Type: text/html; charset=utf-8' );
	header( 'X-Robots-Tag: noindex, nofollow' );
	do_action( 'litespeed_control_set_nocache', 'your stay reader' );
	restwell_stay_render_reader( $doc, $text, $embed, $start );
	exit;
}
add_action( 'template_redirect', 'restwell_stay_maybe_render_reader', 4 );

function restwell_stay_asset( string $path ): string {
	$file = get_template_directory() . '/assets/' . $path;
	return get_template_directory_uri() . '/assets/' . $path . '?ver=' . ( is_file( $file ) ? (string) filemtime( $file ) : '1' );
}

function restwell_stay_render_reader( array $doc, bool $text, bool $embed, int $start ): void {
	$id     = (string) $doc['id'];
	$back   = restwell_gg_get_guide_url() . '#documents';
	$switch = $text ? restwell_stay_reader_url( $id ) : restwell_stay_reader_url( $id, array( 'view' => 'text' ) );
	?>
<!doctype html>
<html lang="en-GB">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?php echo esc_html( $doc['title'] . ' | ' . __( 'Your stay', 'restwell-retreats' ) ); ?></title>
<link rel="stylesheet" href="<?php echo esc_url( restwell_stay_asset( 'css/site.min.css' ) ); ?>"><?php // phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedStylesheet -- standalone page, no wp_head. ?>
<link rel="stylesheet" href="<?php echo esc_url( restwell_stay_asset( 'css/stay-reader.css' ) ); ?>"><?php // phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedStylesheet -- as above. ?>
</head>
<body class="stay-reader<?php echo $text ? ' is-text' : ''; ?><?php echo $embed ? ' is-embed' : ''; ?>">
<header class="r-top">
	<a href="<?php echo esc_url( $back ); ?>"><?php esc_html_e( 'Back to Your stay', 'restwell-retreats' ); ?></a>
	<h1><?php echo esc_html( $doc['title'] ); ?></h1>
	<nav class="r-links" aria-label="<?php esc_attr_e( 'Other ways to read this', 'restwell-retreats' ); ?>">
		<a href="<?php echo esc_url( $switch ); ?>"><?php echo esc_html( $text ? ( restwell_stay_is_book( $doc ) ? __( 'Read as a book', 'restwell-retreats' ) : __( 'See the pages', 'restwell-retreats' ) ) : __( 'Read as text', 'restwell-retreats' ) ); ?></a>
		<a href="<?php echo esc_url( restwell_stay_file_url( $id, 'doc.pdf' ) ); ?>"><?php esc_html_e( 'Open as PDF', 'restwell-retreats' ); ?></a>
	</nav>
</header>
	<?php if ( $text ) : ?>
		<?php $md = restwell_stay_text( $doc ); ?>
<main id="text">
		<?php
		if ( '' === trim( $md ) ) {
			echo '<p>' . esc_html__( 'There’s no text version of this document yet. Please open it as a book or a PDF, or call us and we’ll read it through with you.', 'restwell-retreats' ) . '</p>';
		} else {
			echo wp_kses_post( restwell_stay_text_html( $md ) );
		}
		?>
</main>
	<?php else : ?>
<p id="note" role="status"><?php esc_html_e( 'Opening your document…', 'restwell-retreats' ); ?></p>
<div id="stage" role="group" aria-label="<?php echo esc_attr( $doc['title'] ); ?>" hidden><div id="book" class="book"></div></div>
<div class="r-bar" id="bar" role="group" aria-label="<?php esc_attr_e( 'Turn the pages', 'restwell-retreats' ); ?>" hidden>
	<button id="prev" type="button"><?php esc_html_e( 'Back', 'restwell-retreats' ); ?></button>
	<button id="zout" type="button" aria-label="<?php esc_attr_e( 'Zoom out', 'restwell-retreats' ); ?>" title="<?php esc_attr_e( 'Zoom out', 'restwell-retreats' ); ?>">&minus;</button>
	<p id="count" role="status"></p>
	<button id="zin" type="button" aria-label="<?php esc_attr_e( 'Zoom in', 'restwell-retreats' ); ?>" title="<?php esc_attr_e( 'Zoom in', 'restwell-retreats' ); ?>">+</button>
	<button id="next" type="button"><?php esc_html_e( 'Next', 'restwell-retreats' ); ?></button>
</div>
<noscript><p id="note"><?php esc_html_e( 'The book needs JavaScript. Use “Read as text” or “Open as PDF” above.', 'restwell-retreats' ); ?></p></noscript>
<script type="application/json" id="stay-data"><?php echo wp_json_encode( restwell_stay_reader_data( $doc, $embed, $start ), JSON_HEX_TAG | JSON_HEX_AMP ); ?></script>
<script type="module" src="<?php echo esc_url( restwell_stay_asset( 'js/stay-reader.js' ) ); ?>"></script><?php // phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedScript -- standalone page, no wp_footer. ?>
	<?php endif; ?>
</body>
</html>
	<?php
}
