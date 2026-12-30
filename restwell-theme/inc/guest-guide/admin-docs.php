<?php
/**
 * Your stay: adding, replacing and describing documents in wp-admin.
 *
 * The browser on this screen turns a PDF into page pictures (assets/js/admin/stay-docs.js)
 * and sends them here one page at a time. Nothing goes live until every page has arrived.
 *
 * @package Restwell_Retreats
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const RESTWELL_STAY_MAX_PAGES = 80;

function restwell_stay_doc_slug( string $title ): string {
	$slug = trim( (string) preg_replace( '/[^a-z0-9]+/', '-', strtolower( $title ) ), '-' );
	return '' === $slug ? 'document' : $slug;
}

/** Keeps only what the reader uses from the words-and-links file the browser sends. Links may only be web, email or phone. */
function restwell_stay_clean_meta( array $meta ): array {
	$pct   = static function ( $n ): float {
		return (float) max( 0, min( 100, round( (float) $n, 2 ) ) );
	};
	$href  = static function ( $url ): string {
		$url = trim( (string) $url );
		return preg_match( '#^(https?://|mailto:|tel:)[^\s<>"\']+$#i', $url ) ? $url : '';
	};
	$pages = array();
	foreach ( array_slice( (array) ( $meta['pages'] ?? array() ), 0, RESTWELL_STAY_MAX_PAGES ) as $page ) {
		$links = array();
		foreach ( (array) ( $page['links'] ?? array() ) as $link ) {
			$url = $href( $link['href'] ?? '' );
			if ( '' !== $url ) {
				$links[] = array(
					'href'  => $url,
					'label' => trim( wp_strip_all_tags( (string) ( $link['label'] ?? '' ) ) ),
					'l'     => $pct( $link['l'] ?? 0 ),
					't'     => $pct( $link['t'] ?? 0 ),
					'w'     => $pct( $link['w'] ?? 0 ),
					'h'     => $pct( $link['h'] ?? 0 ),
				);
			}
		}
		$blocks = array();
		foreach ( (array) ( $page['blocks'] ?? array() ) as $block ) {
			$parts = array();
			foreach ( (array) ( $block['parts'] ?? array() ) as $part ) {
				$clean = array( 't' => wp_strip_all_tags( (string) ( $part['t'] ?? '' ) ) );
				$url   = $href( $part['href'] ?? '' );
				if ( '' !== $url ) {
					$clean['href'] = $url;
				}
				$parts[] = $clean;
			}
			$blocks[] = array(
				'tag'   => 'h2' === ( $block['tag'] ?? '' ) ? 'h2' : 'p',
				'parts' => $parts,
			);
		}
		$pages[] = array(
			'w'      => (float) ( $page['w'] ?? 0 ),
			'h'      => (float) ( $page['h'] ?? 0 ),
			'links'  => $links,
			'blocks' => $blocks,
		);
	}
	return array( 'pages' => $pages );
}

function restwell_stay_docs_store( array $docs ): void {
	update_option( 'restwell_stay_docs', array_values( $docs ), false );
}

function restwell_stay_docs_ajax_guard(): void {
	if ( ! restwell_crm_can_manage() || ! check_ajax_referer( 'restwell_stay_docs', 'nonce', false ) ) {
		wp_send_json_error( array( 'message' => __( 'Please reload the page and try again.', 'restwell-retreats' ) ), 403 );
	}
}

/** Where one in-progress upload collects its files. The token is random and only this screen knows it. */
function restwell_stay_upload_dir( string $token ): string {
	return restwell_stay_root() . '/up-' . preg_replace( '/[^a-f0-9]/', '', $token );
}

/** Starts an upload for an existing document, or makes a new one from a title. Returns the token to send pages with. */
function restwell_stay_ajax_doc_begin(): void {
	restwell_stay_docs_ajax_guard();
	$id    = isset( $_POST['id'] ) ? sanitize_key( wp_unslash( $_POST['id'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked in the guard.
	$title = isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- as above.
	$docs  = restwell_stay_docs();
	if ( '' === $id ) {
		if ( '' === $title ) {
			wp_send_json_error( array( 'message' => __( 'Give the document a name first.', 'restwell-retreats' ) ), 400 );
		}
		$base = restwell_stay_doc_slug( $title );
		$id   = $base;
		$n    = 2;
		while ( restwell_stay_doc( $id ) ) {
			$id = $base . '-' . $n;
			++$n;
		}
		$docs[] = array(
			'id'       => $id,
			'title'    => $title,
			'blurb'    => '',
			// New documents stay shut until the balance is paid; staff open them earlier on purpose.
			'stage'    => 'paid',
			'featured' => false,
			'dir'      => bin2hex( random_bytes( 16 ) ),
			'pages'    => 0,
			'ratio'    => 0.707,
			'updated'  => '',
		);
		restwell_stay_docs_store( $docs );
	} elseif ( ! restwell_stay_doc( $id ) ) {
		wp_send_json_error( array( 'message' => __( 'That document no longer exists.', 'restwell-retreats' ) ), 404 );
	}
	$token = bin2hex( random_bytes( 16 ) );
	wp_mkdir_p( restwell_stay_upload_dir( $token ) );
	set_transient( 'restwell_stay_up_' . $token, $id, 2 * HOUR_IN_SECONDS );
	wp_send_json_success(
		array(
			'token' => $token,
			'id'    => $id,
		)
	);
}
add_action( 'wp_ajax_restwell_stay_doc_begin', 'restwell_stay_ajax_doc_begin' );

/** One page picture: 'p' is the reading size, 'h' the larger one for zoom. */
function restwell_stay_ajax_doc_page(): void {
	restwell_stay_docs_ajax_guard();
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- checked in the guard.
	$token = isset( $_POST['token'] ) ? sanitize_key( wp_unslash( $_POST['token'] ) ) : '';
	$n     = isset( $_POST['n'] ) ? absint( $_POST['n'] ) : 0;
	$kind  = ( isset( $_POST['kind'] ) && 'h' === $_POST['kind'] ) ? 'h' : 'p';
	$tmp   = isset( $_FILES['file']['tmp_name'] ) ? (string) $_FILES['file']['tmp_name'] : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- a path PHP made, checked below.
	$size  = isset( $_FILES['file']['size'] ) ? absint( $_FILES['file']['size'] ) : 0;
	// phpcs:enable
	$info = ( '' !== $tmp && is_uploaded_file( $tmp ) ) ? getimagesize( $tmp ) : false;
	if ( ! get_transient( 'restwell_stay_up_' . $token ) || $n < 1 || $n > RESTWELL_STAY_MAX_PAGES || ! $info || IMAGETYPE_JPEG !== $info[2] || $size > 5 * MB_IN_BYTES ) {
		wp_send_json_error( array( 'message' => __( 'That page did not arrive properly.', 'restwell-retreats' ) ), 400 );
	}
	if ( ! move_uploaded_file( $tmp, restwell_stay_upload_dir( $token ) . '/' . $kind . '-' . $n . '.jpg' ) ) {
		wp_send_json_error( array( 'message' => __( 'The page could not be saved on the server.', 'restwell-retreats' ) ), 500 );
	}
	wp_send_json_success();
}
add_action( 'wp_ajax_restwell_stay_doc_page', 'restwell_stay_ajax_doc_page' );

/** The PDF and the words file arrive last. If every page is here the document goes live; if not, nothing changes. */
function restwell_stay_ajax_doc_finish(): void {
	restwell_stay_docs_ajax_guard();
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- checked in the guard.
	$token = isset( $_POST['token'] ) ? sanitize_key( wp_unslash( $_POST['token'] ) ) : '';
	$pages = isset( $_POST['pages'] ) ? absint( $_POST['pages'] ) : 0;
	$meta  = isset( $_POST['meta'] ) ? json_decode( (string) wp_unslash( $_POST['meta'] ), true ) : null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- cleaned by restwell_stay_clean_meta().
	$draft = isset( $_POST['draft'] ) ? sanitize_textarea_field( wp_unslash( $_POST['draft'] ) ) : '';
	$tmp   = isset( $_FILES['pdf']['tmp_name'] ) ? (string) $_FILES['pdf']['tmp_name'] : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- a path PHP made, checked below.
	// phpcs:enable
	$id   = (string) get_transient( 'restwell_stay_up_' . $token );
	$doc  = '' === $id ? null : restwell_stay_doc( $id );
	$dir  = restwell_stay_upload_dir( $token );
	$head = ( '' !== $tmp && is_uploaded_file( $tmp ) ) ? (string) file_get_contents( $tmp, false, null, 0, 5 ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- first bytes of a local upload.
	if ( ! $doc || ! is_array( $meta ) || '%PDF-' !== $head || $pages < 1 || $pages > RESTWELL_STAY_MAX_PAGES ) {
		restwell_stay_remove_dir( $dir );
		wp_send_json_error( array( 'message' => __( 'The upload did not finish. The document guests see has not changed.', 'restwell-retreats' ) ), 400 );
	}
	$meta = restwell_stay_clean_meta( $meta );
	move_uploaded_file( $tmp, $dir . '/doc.pdf' );
	file_put_contents( $dir . '/meta.json', wp_json_encode( $meta ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- our own private folder.
	$live = restwell_stay_dir( (string) $doc['dir'] );
	if ( count( $meta['pages'] ) !== $pages || ! restwell_stay_swap_in( $dir, $live, $pages ) ) {
		restwell_stay_remove_dir( $dir );
		wp_send_json_error( array( 'message' => __( 'Some pages were missing, so the document guests see has not changed. Please try again.', 'restwell-retreats' ) ), 400 );
	}
	delete_transient( 'restwell_stay_up_' . $token );
	if ( '' !== $draft && ! is_file( $live . '/text.md' ) ) {
		// A starting point for the text version. Text someone has written is never overwritten.
		file_put_contents( $live . '/text.md', $draft ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- as above.
	}
	$docs = restwell_stay_docs();
	foreach ( $docs as &$d ) {
		if ( $d['id'] === $id ) {
			$d['pages']   = $pages;
			$d['ratio']   = $meta['pages'][0]['h'] > 0 ? round( $meta['pages'][0]['w'] / $meta['pages'][0]['h'], 4 ) : 0.707;
			$d['updated'] = current_time( 'Y-m-d' );
		}
	}
	unset( $d );
	restwell_stay_docs_store( $docs );
	wp_send_json_success( array( 'pages' => $pages ) );
}
add_action( 'wp_ajax_restwell_stay_doc_finish', 'restwell_stay_ajax_doc_finish' );

/** Name, one-line description, when guests can open it, order and the text version. */
function restwell_stay_handle_doc_save(): void {
	if ( ! restwell_crm_can_manage() ) {
		wp_die( esc_html__( 'Insufficient permissions.', 'restwell-retreats' ) );
	}
	check_admin_referer( 'restwell_stay_doc_save' );
	$id   = isset( $_POST['doc_id'] ) ? sanitize_key( wp_unslash( $_POST['doc_id'] ) ) : '';
	$docs = restwell_stay_docs();
	$move = isset( $_POST['doc_move'] ) ? sanitize_key( wp_unslash( $_POST['doc_move'] ) ) : '';
	foreach ( $docs as $i => $d ) {
		if ( $d['id'] !== $id ) {
			if ( ! empty( $_POST['doc_featured'] ) ) {
				$docs[ $i ]['featured'] = false;
			}
			continue;
		}
		$docs[ $i ]['title']    = isset( $_POST['doc_title'] ) ? sanitize_text_field( wp_unslash( $_POST['doc_title'] ) ) : $d['title'];
		$docs[ $i ]['blurb']    = isset( $_POST['doc_blurb'] ) ? sanitize_text_field( wp_unslash( $_POST['doc_blurb'] ) ) : '';
		$docs[ $i ]['stage']    = ( isset( $_POST['doc_stage'] ) && 'deposit' === $_POST['doc_stage'] ) ? 'deposit' : 'paid';
		$docs[ $i ]['featured'] = ! empty( $_POST['doc_featured'] );
		$swap                   = 'up' === $move ? $i - 1 : ( 'down' === $move ? $i + 1 : -1 );
	}
	if ( isset( $swap ) && isset( $docs[ $swap ] ) ) {
		$at = array_search( $id, array_column( $docs, 'id' ), true );
		list( $docs[ $at ], $docs[ $swap ] ) = array( $docs[ $swap ], $docs[ $at ] );
	}
	restwell_stay_docs_store( $docs );
	if ( isset( $_POST['doc_text'] ) ) {
		restwell_stay_save_text( $id, sanitize_textarea_field( wp_unslash( $_POST['doc_text'] ) ) );
	}
	restwell_stay_admin_back( 'doc_saved' );
}
add_action( 'admin_post_restwell_stay_doc_save', 'restwell_stay_handle_doc_save' );

function restwell_stay_handle_doc_delete(): void {
	if ( ! restwell_crm_can_manage() ) {
		wp_die( esc_html__( 'Insufficient permissions.', 'restwell-retreats' ) );
	}
	check_admin_referer( 'restwell_stay_doc_delete' );
	$id  = isset( $_POST['doc_id'] ) ? sanitize_key( wp_unslash( $_POST['doc_id'] ) ) : '';
	$doc = restwell_stay_doc( $id );
	if ( $doc ) {
		restwell_stay_remove_dir( restwell_stay_dir( (string) $doc['dir'] ) );
		restwell_stay_docs_store(
			array_filter(
				restwell_stay_docs(),
				static function ( $d ) use ( $id ) {
					return $d['id'] !== $id;
				}
			)
		);
	}
	restwell_stay_admin_back( 'doc_deleted' );
}
add_action( 'admin_post_restwell_stay_doc_delete', 'restwell_stay_handle_doc_delete' );

function restwell_stay_admin_render_docs( string $admin_post ): void {
	$docs = restwell_stay_docs();
	$uri  = get_template_directory_uri() . '/assets';
	$js   = get_template_directory() . '/assets/js/admin/stay-docs.js';
	?>
	<hr class="rw-section-rule" />
	<h2 id="rw-stay-docs"><?php esc_html_e( 'Documents', 'restwell-retreats' ); ?></h2>
	<p class="description rw-lead">
		<?php esc_html_e( 'The documents guests open as books in Your stay. Choose a PDF and this page turns it into book pages, which can take a minute for a long document. Keep the page open until it says it has finished.', 'restwell-retreats' ); ?>
	</p>
	<div
		id="rw-stay-docs-app"
		data-ajax="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>"
		data-nonce="<?php echo esc_attr( wp_create_nonce( 'restwell_stay_docs' ) ); ?>"
		data-pdfjs="<?php echo esc_url( $uri . '/vendor/pdfjs/pdf.min.mjs' ); ?>"
		data-worker="<?php echo esc_url( $uri . '/vendor/pdfjs/pdf.worker.min.mjs' ); ?>"
		data-wasm="<?php echo esc_url( $uri . '/vendor/pdfjs/wasm/' ); ?>"
		data-max="<?php echo esc_attr( (string) wp_max_upload_size() ); ?>"
		data-max-pages="<?php echo esc_attr( (string) RESTWELL_STAY_MAX_PAGES ); ?>"
	>
		<?php foreach ( $docs as $i => $doc ) : ?>
			<details class="rw-email-preview rw-stay-doc"<?php echo 0 === (int) $doc['pages'] ? ' open' : ''; ?>>
				<summary class="rw-email-preview__summary">
					<?php echo esc_html( $doc['title'] ); ?>
					<small>
						<?php
						echo esc_html(
							0 === (int) $doc['pages']
								? __( 'No PDF yet', 'restwell-retreats' )
								/* translators: 1: page count, 2: date, 3: stage */
								: sprintf( __( '%1$d pages, added %2$s, opens %3$s', 'restwell-retreats' ), (int) $doc['pages'], date_i18n( 'j M Y', strtotime( (string) $doc['updated'] ) ), 'deposit' === $doc['stage'] ? __( 'after the deposit', 'restwell-retreats' ) : __( 'after the balance', 'restwell-retreats' ) )
						);
						?>
					</small>
				</summary>
				<div class="rw-email-preview__body">
					<p>
						<label><strong><?php echo esc_html( 0 === (int) $doc['pages'] ? __( 'Choose the PDF', 'restwell-retreats' ) : __( 'Replace the PDF', 'restwell-retreats' ) ); ?></strong><br />
						<input type="file" accept="application/pdf" data-stay-file /></label>
						<button type="button" class="button button-secondary" data-stay-upload="<?php echo esc_attr( $doc['id'] ); ?>"><?php esc_html_e( 'Upload and make pages', 'restwell-retreats' ); ?></button>
						<span class="rw-stay-progress" role="status" aria-live="polite"></span>
					</p>
					<form method="post" action="<?php echo esc_url( $admin_post ); ?>" class="rw-settings-wrap">
						<?php wp_nonce_field( 'restwell_stay_doc_save' ); ?>
						<input type="hidden" name="action" value="restwell_stay_doc_save" />
						<input type="hidden" name="doc_id" value="<?php echo esc_attr( $doc['id'] ); ?>" />
						<table class="form-table" role="presentation">
							<tr>
								<th scope="row"><label for="doc_title_<?php echo esc_attr( $doc['id'] ); ?>"><?php esc_html_e( 'Name', 'restwell-retreats' ); ?></label></th>
								<td><input type="text" class="regular-text" id="doc_title_<?php echo esc_attr( $doc['id'] ); ?>" name="doc_title" value="<?php echo esc_attr( $doc['title'] ); ?>" required /></td>
							</tr>
							<tr>
								<th scope="row"><label for="doc_blurb_<?php echo esc_attr( $doc['id'] ); ?>"><?php esc_html_e( 'One line about it', 'restwell-retreats' ); ?></label></th>
								<td><input type="text" class="large-text" id="doc_blurb_<?php echo esc_attr( $doc['id'] ); ?>" name="doc_blurb" value="<?php echo esc_attr( $doc['blurb'] ); ?>" /></td>
							</tr>
							<tr>
								<th scope="row"><label for="doc_stage_<?php echo esc_attr( $doc['id'] ); ?>"><?php esc_html_e( 'Guests can open it', 'restwell-retreats' ); ?></label></th>
								<td>
									<select id="doc_stage_<?php echo esc_attr( $doc['id'] ); ?>" name="doc_stage">
										<option value="deposit"<?php selected( $doc['stage'], 'deposit' ); ?>><?php esc_html_e( 'After the deposit', 'restwell-retreats' ); ?></option>
										<option value="paid"<?php selected( $doc['stage'], 'paid' ); ?>><?php esc_html_e( 'After the balance is paid', 'restwell-retreats' ); ?></option>
									</select>
									<p class="description"><?php esc_html_e( 'Anything with the WiFi code or key safe details in it should wait for the balance.', 'restwell-retreats' ); ?></p>
								</td>
							</tr>
							<tr>
								<th scope="row"><?php esc_html_e( 'Position', 'restwell-retreats' ); ?></th>
								<td>
									<label><input type="checkbox" name="doc_featured" value="1"<?php checked( ! empty( $doc['featured'] ) ); ?> /> <?php esc_html_e( 'Show first, as a page-turning book. Other documents show as single sheets.', 'restwell-retreats' ); ?></label><br />
									<label><input type="radio" name="doc_move" value="" checked /> <?php esc_html_e( 'Keep its place', 'restwell-retreats' ); ?></label>
									<?php if ( $i > 0 ) : ?>
										<label><input type="radio" name="doc_move" value="up" /> <?php esc_html_e( 'Move up', 'restwell-retreats' ); ?></label>
									<?php endif; ?>
									<?php if ( $i < count( $docs ) - 1 ) : ?>
										<label><input type="radio" name="doc_move" value="down" /> <?php esc_html_e( 'Move down', 'restwell-retreats' ); ?></label>
									<?php endif; ?>
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="doc_text_<?php echo esc_attr( $doc['id'] ); ?>"><?php esc_html_e( 'Text version', 'restwell-retreats' ); ?></label></th>
								<td>
									<textarea class="large-text code" rows="12" id="doc_text_<?php echo esc_attr( $doc['id'] ); ?>" name="doc_text"><?php echo esc_textarea( restwell_stay_text( $doc ) ); ?></textarea>
									<p class="description"><?php esc_html_e( 'What guests get from "Read as text". Start a heading with ## and a list item with a dash. Leave a blank line between paragraphs. Update this when the PDF changes.', 'restwell-retreats' ); ?></p>
								</td>
							</tr>
						</table>
						<?php submit_button( __( 'Save', 'restwell-retreats' ), 'primary', 'submit', false ); ?>
					</form>
					<form method="post" action="<?php echo esc_url( $admin_post ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'Delete this document and its pages? Guests will no longer see it.', 'restwell-retreats' ) ); ?>')">
						<?php wp_nonce_field( 'restwell_stay_doc_delete' ); ?>
						<input type="hidden" name="action" value="restwell_stay_doc_delete" />
						<input type="hidden" name="doc_id" value="<?php echo esc_attr( $doc['id'] ); ?>" />
						<p><button type="submit" class="button button-link-delete"><?php esc_html_e( 'Delete this document', 'restwell-retreats' ); ?></button></p>
					</form>
				</div>
			</details>
		<?php endforeach; ?>

		<h3 class="rw-subsection-title"><?php esc_html_e( 'Add a document', 'restwell-retreats' ); ?></h3>
		<p>
			<label><?php esc_html_e( 'Name', 'restwell-retreats' ); ?><br /><input type="text" class="regular-text" data-stay-title placeholder="<?php esc_attr_e( 'House Rules', 'restwell-retreats' ); ?>" /></label>
		</p>
		<p>
			<label><?php esc_html_e( 'PDF', 'restwell-retreats' ); ?><br /><input type="file" accept="application/pdf" data-stay-file /></label>
			<button type="button" class="button button-primary" data-stay-upload=""><?php esc_html_e( 'Upload and make pages', 'restwell-retreats' ); ?></button>
			<span class="rw-stay-progress" role="status" aria-live="polite"></span>
		</p>
	</div>
	<script type="module" src="<?php echo esc_url( $uri . '/js/admin/stay-docs.js?ver=' . ( is_file( $js ) ? (string) filemtime( $js ) : '1' ) ); ?>"></script><?php // phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedScript -- a module used on this one screen. ?>
	<?php
}
