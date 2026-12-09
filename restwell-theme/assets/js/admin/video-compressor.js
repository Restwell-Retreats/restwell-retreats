/* global rwVideoCompressor */

( function () {
	'use strict';

	function getStatusEl( btn ) {
		var attachmentId = btn.dataset.attachmentId;
		return document.getElementById( 'restwell-compress-video-status-' + attachmentId );
	}

	function showStatus( statusEl, message, isError ) {
		if ( ! statusEl ) {
			return;
		}
		statusEl.textContent = message;
		statusEl.style.color = isError ? '#d63638' : '#1d2327';
	}

	function handleClick( e ) {
		var btn = e.target.closest( '[data-attachment-id][data-nonce]' );

		if ( ! btn || ! btn.id || btn.id.indexOf( 'restwell-compress-video-btn-' ) !== 0 ) {
			return;
		}

		var attachmentId = btn.dataset.attachmentId;
		var nonce        = btn.dataset.nonce;
		var statusEl     = getStatusEl( btn );
		var confirmMsg   = btn.dataset.confirm || '';

		if ( confirmMsg && ! window.confirm( confirmMsg ) ) {
			return;
		}

		btn.disabled     = true;
		btn.textContent  = rwVideoCompressor.labelWorking;
		showStatus( statusEl, '', false );

		var body = new FormData();
		body.append( 'action', rwVideoCompressor.action );
		body.append( 'attachment_id', attachmentId );
		body.append( 'nonce', nonce );

		fetch( rwVideoCompressor.ajaxurl, {
			method:      'POST',
			credentials: 'same-origin',
			body:        body,
		} )
			.then( function ( response ) {
				return response.json().then( function ( data ) {
					return { ok: response.ok, data: data };
				} );
			} )
			.then( function ( result ) {
				var data = result.data || {};
				if ( result.ok && data.success ) {
					var msg = rwVideoCompressor.successPrefix
						+ data.mp4_size_mb
						+ rwVideoCompressor.successMid
						+ data.webm_size_mb
						+ rwVideoCompressor.successSuffix;
					showStatus( statusEl, msg, false );
					return;
				}
				var errMsg = ( data.message && data.message.length )
					? data.message
					: rwVideoCompressor.errorFallback;
				showStatus( statusEl, errMsg, true );
			} )
			.catch( function () {
				showStatus( statusEl, rwVideoCompressor.errorFallback, true );
			} )
			.finally( function () {
				btn.disabled    = false;
				btn.textContent = rwVideoCompressor.labelDefault;
			} );
	}

	// Delegated, so it survives attachment panel re-renders.
	document.addEventListener( 'click', handleClick );
}() );
