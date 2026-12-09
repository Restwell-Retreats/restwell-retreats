/* Inline status change on the CRM enquiries list (restwell_lead_action AJAX). */
/* global rwCrmActions */

( function () {
	'use strict';

	function buildSelect( currentStatus ) {
		var select = document.createElement( 'select' );
		select.className = 'rw-status-inline-select';
		select.setAttribute( 'aria-label', 'Change status' );

		Object.keys( rwCrmActions.statuses ).forEach( function ( key ) {
			var option = document.createElement( 'option' );
			option.value = key;
			option.textContent = rwCrmActions.statuses[ key ].label || key;
			if ( key === currentStatus ) {
				option.selected = true;
			}
			select.appendChild( option );
		} );

		return select;
	}

	function announceStatusChange( message ) {
		var live = document.querySelector( '.rw-enquiries-summary' );
		if ( ! live || ! message ) {
			return;
		}
		live.textContent = message;
	}

	function setSavingState( wrapper, saving ) {
		wrapper.classList.toggle( 'rw-status-badge--loading', saving );
		wrapper.setAttribute( 'aria-busy', saving ? 'true' : 'false' );
	}

	function restoreMobileStatusHint( wrapper ) {
		if ( ! wrapper.closest( '.rw-enquiry-card' ) ) {
			return;
		}
		if ( wrapper.querySelector( '.rw-status-hint' ) ) {
			return;
		}
		var hint = document.createElement( 'span' );
		hint.className = 'rw-status-hint';
		hint.textContent =
			( rwCrmActions.i18n && rwCrmActions.i18n.statusHint ) || 'Tap to change';
		wrapper.appendChild( hint );
	}

	function showInlineError( wrapper, message ) {
		var existing = wrapper.querySelector( '.rw-status-error' );
		if ( existing ) {
			existing.remove();
		}
		var err = document.createElement( 'span' );
		err.className = 'rw-status-error';
		err.textContent = message;
		wrapper.appendChild( err );
		setTimeout( function () {
			err.remove();
		}, 4000 );
	}

	function initBadge( wrapper ) {
		var enquiryId = wrapper.getAttribute( 'data-enquiry-id' );
		if ( ! enquiryId ) {
			return;
		}

		var originalHTML = wrapper.innerHTML;
		var statusKey = wrapper.getAttribute( 'data-status-key' ) || '';

		wrapper.setAttribute( 'role', 'button' );
		wrapper.setAttribute( 'tabindex', '0' );

		function openStatusSelect() {
			if ( wrapper.querySelector( '.rw-status-inline-select' ) ) {
				return;
			}

			if ( ! statusKey && wrapper.querySelector( '.rw-status-pill' ) ) {
				var currentLabel = wrapper.querySelector( '.rw-status-pill' ).textContent.trim();
				Object.keys( rwCrmActions.statuses ).forEach( function ( key ) {
					if (
						rwCrmActions.statuses[ key ].label &&
						rwCrmActions.statuses[ key ].label === currentLabel
					) {
						statusKey = key;
					}
				} );
			}

			var select = buildSelect( statusKey );

			wrapper.innerHTML = '';
			wrapper.appendChild( select );
			select.focus();

			select.addEventListener( 'change', function onChange() {
				var newStatus = select.value;
				if ( newStatus === statusKey ) {
					wrapper.innerHTML = originalHTML;
					return;
				}

				select.disabled = true;
				setSavingState( wrapper, true );

				var formData = new FormData();
				formData.append( 'action', 'restwell_lead_action' );
				formData.append( 'action_type', 'set_status' );
				formData.append( 'lead_id', enquiryId );
				formData.append( 'new_status', newStatus );
				formData.append( 'nonce', rwCrmActions.nonce );

				fetch( rwCrmActions.ajaxurl, {
					method: 'POST',
					body: formData,
					credentials: 'same-origin',
				} )
					.then( function ( response ) {
						return response.json();
					} )
					.then( function ( data ) {
						setSavingState( wrapper, false );
						if ( data.success && data.data && data.data.updated_status_html ) {
							originalHTML = data.data.updated_status_html;
							statusKey = data.data.updated_status || newStatus;
							wrapper.setAttribute( 'data-status-key', statusKey );
							wrapper.innerHTML = data.data.updated_status_html;
							restoreMobileStatusHint( wrapper );
							var label =
								( rwCrmActions.statuses[ statusKey ] &&
									rwCrmActions.statuses[ statusKey ].label ) ||
								statusKey;
							announceStatusChange( 'Status updated to ' + label + '.' );
						} else {
							wrapper.innerHTML = originalHTML;
							showInlineError(
								wrapper,
								( data.data && data.data.message ) || 'Update failed.'
							);
							announceStatusChange(
								( data.data && data.data.message ) || 'Status update failed.'
							);
						}
					} )
					.catch( function () {
						setSavingState( wrapper, false );
						wrapper.innerHTML = originalHTML;
						showInlineError( wrapper, 'Network error. Please try again.' );
						announceStatusChange( 'Status update failed. Network error.' );
					} );
			} );

			select.addEventListener( 'keydown', function ( e ) {
				if ( e.key === 'Escape' && ! select.disabled ) {
					wrapper.innerHTML = originalHTML;
				}
			} );

			// Not while saving: blur would race the fetch and reset the UI.
			select.addEventListener( 'blur', function () {
				setTimeout( function () {
					if ( select.disabled ) {
						return;
					}
					if ( wrapper.querySelector( '.rw-status-inline-select' ) ) {
						wrapper.innerHTML = originalHTML;
					}
				}, 200 );
			} );
		}

		wrapper.addEventListener( 'click', function ( e ) {
			if ( e.target.tagName === 'SELECT' || e.target.tagName === 'OPTION' ) {
				return;
			}
			openStatusSelect();
		} );

		wrapper.addEventListener( 'keydown', function ( e ) {
			if ( e.key === 'Enter' || e.key === ' ' ) {
				e.preventDefault();
				openStatusSelect();
			}
		} );
	}

	function initBulkSelectAll() {
		var selectAll = document.getElementById( 'cb-select-all' );
		if ( ! selectAll ) {
			return;
		}
		selectAll.addEventListener( 'change', function () {
			document.querySelectorAll( '[name="rw_bulk_ids[]"]' ).forEach( function ( cb ) {
				cb.checked = selectAll.checked;
			} );
		} );
	}

	/* Both layouts are in the DOM; hide the inactive one from assistive tech. */
	function syncListLayoutA11y() {
		var desktop = document.querySelector( '.rw-enquiries-desktop' );
		var cards = document.querySelector( '.rw-enquiries-cards' );
		var mobileNav = document.querySelector( '.rw-enquiries-mobile-nav' );
		if ( ! desktop || ! cards ) {
			return;
		}
		var isDesktop = window.matchMedia( '(min-width: 783px)' ).matches;
		desktop.setAttribute( 'aria-hidden', isDesktop ? 'false' : 'true' );
		cards.setAttribute( 'aria-hidden', isDesktop ? 'true' : 'false' );
		if ( mobileNav ) {
			mobileNav.setAttribute( 'aria-hidden', isDesktop ? 'true' : 'false' );
		}
	}

	document.addEventListener( 'DOMContentLoaded', function () {
		initBulkSelectAll();
		syncListLayoutA11y();
		window.addEventListener( 'resize', syncListLayoutA11y );

		if ( typeof rwCrmActions === 'undefined' ) {
			return;
		}

		var badges = document.querySelectorAll( '.rw-status-badge[data-enquiry-id]' );
		badges.forEach( function ( badge ) {
			initBadge( badge );
			badge.setAttribute( 'title', 'Click to change status' );
			badge.setAttribute( 'aria-label', 'Change enquiry status' );
		} );
	} );
} )();
