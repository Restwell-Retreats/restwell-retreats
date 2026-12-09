(function () {
	'use strict';

	function ready(fn) {
		if (document.readyState !== 'loading') {
			fn();
		} else {
			document.addEventListener('DOMContentLoaded', fn);
		}
	}

	function safeInit(name, fn) {
		try {
			fn();
		} catch (err) {
			if (typeof console !== 'undefined' && console.error) {
				console.error('Restwell init failed: ' + name, err);
			}
		}
	}

	/* Anti-bot timing token. No-JS users leave it empty, which the server
	   allows. */
	function initRestwellFormOpenedAt() {
		document.querySelectorAll('[data-restwell-form-opened]').forEach(function (input) {
			if (!input || !input.name) return;
			input.value = String(Math.floor(Date.now() / 1000));
		});
	}
	/* Step navigation lives in shared.js; this only keeps From/To out of the
	   past. */
	function initEnquiryDateConstraints() {
		var form = document.querySelector('[data-multistep] .restwell-enq-form[data-multistep-form]')
			|| document.querySelector('.restwell-enq-form');
		if (!form) return;

		function todayYmd() {
			var d = new Date();
			var y = d.getFullYear();
			var m = String(d.getMonth() + 1);
			var day = String(d.getDate());
			if (m.length === 1) m = '0' + m;
			if (day.length === 1) day = '0' + day;
			return y + '-' + m + '-' + day;
		}

	var dateFrom = form.querySelector('#enq-from') || form.querySelector('[name="enq_date_from"]');
	var dateTo = form.querySelector('#enq-to') || form.querySelector('[name="enq_date_to"]');
		var todayStr = todayYmd();
		function syncDateConstraints() {
			if (!dateFrom || !dateTo) return;
			if (!dateFrom.getAttribute('min')) {
				dateFrom.setAttribute('min', todayStr);
			}
			if (!dateTo.getAttribute('min')) {
				dateTo.setAttribute('min', todayStr);
			}
			var fromVal = dateFrom.value;
			var floor = fromVal && fromVal >= todayStr ? fromVal : todayStr;
			dateTo.setAttribute('min', floor);
		}
		if (dateFrom && dateTo) {
			syncDateConstraints();
			dateFrom.addEventListener('change', syncDateConstraints);
		}
	}

	/* Saves a draft so a dropped tab doesn't lose the form. Server-flashed
	   values always win. Honeypot, nonce, timing token and action never go
	   into localStorage. */
	function initEnquiryDraftPersistence() {
		// [data-multistep] is on the wrapper and [data-multistep-form] on the
		// <form>: two elements.
		var form = document.querySelector('[data-multistep] .restwell-enq-form[data-multistep-form]');
		if (!form) return;

		// Versioned so the stored shape can change.
		var KEY = 'restwell_enquiry_draft_v1';
		var MAX_AGE_MS = 7 * 24 * 60 * 60 * 1000;
		var SAVE_DEBOUNCE_MS = 400;

		var PERSIST_FIELDS = [
			'enq_name', 'enq_email', 'enq_phone',
			'enq_preferred_time',
			'enq_heard_about', 'enq_heard_other',
			'enq_date_from', 'enq_date_to',
			'enq_guests', 'enq_funding', 'enq_urgent',
			'enq_care', 'enq_accessibility', 'enq_message',
			'enq_marketing_optin'
		];

		// Safari's "Block all cookies" and a full quota throw; carry on
		// without drafts.
		function safeStorage() {
			try {
				var k = '__rw_test__';
				window.localStorage.setItem(k, k);
				window.localStorage.removeItem(k);
				return window.localStorage;
			} catch (e) {
				return null;
			}
		}
		var storage = safeStorage();
		if (!storage) return;

		function getField(name) {
			return form.querySelector('[name="' + name + '"]');
		}

		function readField(field) {
			if (!field) return '';
			if (field.type === 'checkbox') return field.checked ? '1' : '';
			return field.value == null ? '' : String(field.value);
		}

		function writeField(field, val) {
			if (!field) return;
			if (field.type === 'checkbox') {
				field.checked = val === '1' || val === true;
				return;
			}
			field.value = val == null ? '' : String(val);
		}

		// Not enq_guests or enq_funding: they always render a default, which
		// would block every restore.
		var SERVER_PREFILL_SIGNAL_FIELDS = [
			'enq_name', 'enq_email', 'enq_phone', 'enq_preferred_time',
			'enq_date_from', 'enq_date_to', 'enq_urgent',
			'enq_care', 'enq_accessibility', 'enq_message', 'enq_marketing_optin'
		];

		// After a failed submit the server's values are fresher than the
		// draft.
		function isServerPrefilled() {
			for (var i = 0; i < SERVER_PREFILL_SIGNAL_FIELDS.length; i++) {
				var f = getField(SERVER_PREFILL_SIGNAL_FIELDS[i]);
				if (!f) continue;
				if (f.type === 'checkbox') {
					if (f.checked) return true;
				} else if (readField(f) !== '') {
					return true;
				}
			}
			return false;
		}

		function loadDraft() {
			try {
				var raw = storage.getItem(KEY);
				if (!raw) return null;
				var data = JSON.parse(raw);
				if (!data || !data.savedAt || !data.fields) return null;
				if ((Date.now() - data.savedAt) > MAX_AGE_MS) {
					storage.removeItem(KEY);
					return null;
				}
				return data;
			} catch (e) {
				return null;
			}
		}

		function persistDraft() {
			var fields = {};
			var anyValue = false;
			PERSIST_FIELDS.forEach(function (name) {
				var f = getField(name);
				var v = readField(f);
				if (v) anyValue = true;
				fields[name] = v;
			});
			if (!anyValue) {
				try { storage.removeItem(KEY); } catch (e) {}
				hasUnsavedInput = false;
				return;
			}
			try {
				storage.setItem(KEY, JSON.stringify({
					v: 1,
					savedAt: Date.now(),
					fields: fields
				}));
				hasUnsavedInput = true;
			} catch (e) {
				// Storage full or disabled: the form still submits.
			}
		}

		function clearDraft() {
			try { storage.removeItem(KEY); } catch (e) {}
			hasUnsavedInput = false;
		}

		function applyDraft(draft) {
			PERSIST_FIELDS.forEach(function (name) {
				if (Object.prototype.hasOwnProperty.call(draft.fields, name)) {
					writeField(getField(name), draft.fields[name]);
				}
			});
			// The controller only reacts to real change events, not
			// programmatic writes.
			if (dateFromAfterRestore && dateToAfterRestore) {
				try {
					dateFromAfterRestore.dispatchEvent(new Event('change', { bubbles: true }));
				} catch (e) { /* old IE shims not relevant here */ }
			}
		}

		function parseYmd(value) {
			return /^\d{4}-\d{2}-\d{2}$/.test(value) ? value : '';
		}

		function readUrlStayDates() {
			try {
				var params = new URLSearchParams(window.location.search);
				var from = parseYmd(params.get('enq_date_from') || '');
				var to = parseYmd(params.get('enq_date_to') || '');
				if (!from && !to) return null;
				return { from: from, to: to };
			} catch (e) {
				return null;
			}
		}

		var dateFromAfterRestore = form.querySelector('#enq-from') || form.querySelector('[name="enq_date_from"]');
		var dateToAfterRestore   = form.querySelector('#enq-to') || form.querySelector('[name="enq_date_to"]');

		var hasUnsavedInput = false;
		var urlDates = readUrlStayDates();
		var flashOnly = isServerPrefilled() && !urlDates;

		if (flashOnly) {
			hasUnsavedInput = true;
		} else {
			var draft = loadDraft();
			if (draft) {
				applyDraft(draft);
				hasUnsavedInput = true;
			}
			if (urlDates) {
				if (urlDates.from && dateFromAfterRestore) {
					dateFromAfterRestore.value = urlDates.from;
				}
				if (urlDates.to && dateToAfterRestore) {
					dateToAfterRestore.value = urlDates.to;
				}
				hasUnsavedInput = true;
				if (dateFromAfterRestore) {
					try {
						dateFromAfterRestore.dispatchEvent(new Event('change', { bubbles: true }));
					} catch (e) { /* ignore */ }
				}
				persistDraft();
			}
		}

		var saveTimer = null;
		function scheduleSave() {
			if (saveTimer) window.clearTimeout(saveTimer);
			saveTimer = window.setTimeout(persistDraft, SAVE_DEBOUNCE_MS);
		}
		form.addEventListener('input',  scheduleSave, { passive: true });
		form.addEventListener('change', scheduleSave, { passive: true });

		form.addEventListener('submit', function () {
			clearDraft();
		});

		// Setting returnValue triggers the browser's own "Leave site?" prompt.
		window.addEventListener('beforeunload', function (e) {
			if (!hasUnsavedInput) return;
			e.preventDefault();
			e.returnValue = '';
		});
	}
	/* Consent-gated TikTok conversion. No personal data or form contents. */
	function trackTikTokEnquirySubmit() {
		var payload = {
			contents: [
				{
					content_id: 'enquiry',
					content_type: 'product',
					content_name: 'Enquiry'
				}
			]
		};
		var options = {
			event_id: 'lead_' + Date.now() + '_' + Math.random().toString(16).slice(2, 10)
		};
		try {
			var key = 'rw_tt_lead_' + window.location.pathname + (window.location.search || '');
			if (window.sessionStorage && window.sessionStorage.getItem(key)) {
				return;
			}
			if (window.sessionStorage) {
				window.sessionStorage.setItem(key, '1');
			}
		} catch (err) {}
		if (typeof window.restwellTikTokTrack === 'function') {
			window.restwellTikTokTrack('Lead', payload, options);
			return;
		}
		window.restwellTikTokPendingEvents = window.restwellTikTokPendingEvents || [];
		window.restwellTikTokPendingEvents.push(['Lead', payload, options]);
	}

	/* Fragments on redirect URLs are unreliable, so scroll client-side. */
	function initEnquirySuccessScroll() {
		var params = new URLSearchParams(window.location.search);
		if (params.get('sent') !== '1') {
			return;
		}
		// Only when the server consumed a fresh one-time token, so reloads and
		// shared links never re-fire.
		var result = document.getElementById('enquiry-result');
		var isConversion = !!(result && result.getAttribute('data-conversion') === '1');
		if (params.has('ct') && window.history && window.history.replaceState) {
			params.delete('ct');
			var clean = window.location.pathname + (params.toString() ? '?' + params.toString() : '') + window.location.hash;
			window.history.replaceState(null, '', clean);
		}
		if (isConversion && typeof window.gtag === 'function') {
			var refPath = '';
			try {
				refPath = document.referrer ? new URL(document.referrer).pathname : '';
			} catch (err) {
				refPath = '';
			}
			window.gtag('event', 'enquiry_form_submitted', {
				source_page: refPath || '(direct)',
				user_type: 'guest',
				page_path: window.location.pathname,
			});
		}
		if (isConversion && params.get('duplicate') !== '1') {
			trackTikTokEnquirySubmit();
		}
		var el = document.getElementById('enquiry-result');
		if (!el) {
			return;
		}
		function scrollToResult() {
			el.scrollIntoView({ behavior: 'smooth', block: 'start' });
			try {
				el.focus({ preventScroll: true });
			} catch (err) {
				/* IE / older */
			}
		}
		/* Double rAF: layout and fonts settle before the scroll. */
		if (window.requestAnimationFrame) {
			requestAnimationFrame(function () {
				requestAnimationFrame(scrollToResult);
			});
		} else {
			window.setTimeout(scrollToResult, 0);
		}
	}

	/* Without JS the field stays visible. */
	function initHeardAboutOther() {
		document.querySelectorAll('[data-heard-select]').forEach(function (select) {
			var otherId = select.getAttribute('aria-controls');
			var other = otherId ? document.getElementById(otherId) : null;
			var wrap = other ? other.closest('[data-heard-other-wrap]') : null;
			if (!wrap) {
				return;
			}
			function sync() {
				wrap.hidden = select.value !== 'other';
			}
			select.addEventListener('change', sync);
			sync();
		});
	}

	ready(function () {
		safeInit('initRestwellFormOpenedAt', initRestwellFormOpenedAt);
		safeInit('initEnquiryDateConstraints', initEnquiryDateConstraints);
		safeInit('initEnquiryDraftPersistence', initEnquiryDraftPersistence);
		safeInit('initEnquirySuccessScroll', initEnquirySuccessScroll);
		safeInit('initHeardAboutOther', initHeardAboutOther);
	});
})();
