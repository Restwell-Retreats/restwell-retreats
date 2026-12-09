/**
 * Copies the visit's source (UTMs, click-ID yes/no, landing path, referrer
 * domain) into the hidden enq_src_* fields on the enquiry forms.
 * PECR covers sessionStorage too: store only after the visitor accepts
 * analytics, and clear it if they reject.
 * The server (inc/crm/enquiry-source.php) treats every value as untrusted.
 */
(function () {
	'use strict';

	var STORE_KEY = 'restwell_enquiry_source_v1';
	var CONSENT_COOKIE = 'restwell_cookie_consent';
	var UTM_KEYS = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term'];
	var MAX_LEN = 300;

	// Anything but data-consent-gated="0" (even a missing attribute) is
	// treated as gated.
	var script = document.currentScript;
	var gated = !(script && script.getAttribute('data-consent-gated') === '0');

	function hostOf(url) {
		try {
			return new URL(url).hostname.toLowerCase().replace(/^www\./, '');
		} catch (e) {
			return '';
		}
	}

	var ownHost = window.location.hostname.toLowerCase().replace(/^www\./, '');

	function analyticsAllowed() {
		if (!gated) {
			return true;
		}
		try {
			var prefix = CONSENT_COOKIE + '=';
			var parts = document.cookie ? document.cookie.split(';') : [];
			for (var i = 0; i < parts.length; i++) {
				var p = parts[i].trim();
				if (p.indexOf(prefix) === 0) {
					var data = JSON.parse(decodeURIComponent(p.substring(prefix.length)));
					return !!(data && data.analytics === true);
				}
			}
		} catch (e) {}
		return false;
	}

	function session() {
		try {
			var k = '__rw_src_test__';
			window.sessionStorage.setItem(k, k);
			window.sessionStorage.removeItem(k);
			return window.sessionStorage;
		} catch (e) {
			return null;
		}
	}

	function readStored() {
		var s = session();
		if (!s) {
			return null;
		}
		try {
			var data = JSON.parse(s.getItem(STORE_KEY) || 'null');
			return data && data.v === '1' ? data : null;
		} catch (e) {
			return null;
		}
	}

	function store(record) {
		if (!record || !analyticsAllowed()) {
			return;
		}
		var s = session();
		if (s) {
			try {
				s.setItem(STORE_KEY, JSON.stringify(record));
			} catch (e) {}
		}
	}

	function clearStored() {
		var s = session();
		if (s) {
			try {
				s.removeItem(STORE_KEY);
			} catch (e) {}
		}
	}

	/* kind: campaign (tags, click IDs or an outside referrer), direct (no
	   referrer) or internal (says nothing about the original source). */
	function readThisPage() {
		var params = new URLSearchParams(window.location.search);
		var record = { v: '1' };
		var tagged = false;
		UTM_KEYS.forEach(function (key) {
			var value = (params.get(key) || '').slice(0, MAX_LEN);
			record[key] = value;
			if (value) {
				tagged = true;
			}
		});
		record.has_fbclid = params.has('fbclid') ? '1' : '0';
		record.has_gclid = params.has('gclid') ? '1' : '0';
		record.landing_path = window.location.pathname.slice(0, MAX_LEN);

		var refHost = document.referrer ? hostOf(document.referrer) : '';
		var internal = refHost !== '' && refHost === ownHost;
		record.referrer_domain = internal ? '' : refHost;

		var kind = 'direct';
		if (tagged || record.has_fbclid === '1' || record.has_gclid === '1' || record.referrer_domain) {
			kind = 'campaign';
		} else if (internal) {
			kind = 'internal';
		}
		return { kind: kind, record: record };
	}

	var page = readThisPage();
	var stored = readStored();
	var current = null;
	var toStore = null;

	if (page.kind === 'campaign') {
		// A new ad, link or search always becomes the source for this visit.
		current = page.record;
		toStore = page.record;
	} else if (page.kind === 'direct') {
		// Typing the address again mid-visit should not wipe out an ad click.
		current = stored || page.record;
		toStore = stored ? null : page.record;
	} else {
		current = stored;
	}
	store(toStore);

	function fillForms(record) {
		if (!record) {
			return;
		}
		var flags = document.querySelectorAll('input[data-enq-src="v"]');
		Array.prototype.forEach.call(flags, function (flag) {
			// A value here came back after a failed submit: it's the original
			// source, so leave the set alone.
			if (flag.value || !flag.form) {
				return;
			}
			var inputs = flag.form.querySelectorAll('input[data-enq-src]');
			Array.prototype.forEach.call(inputs, function (input) {
				var key = input.getAttribute('data-enq-src');
				if (Object.prototype.hasOwnProperty.call(record, key)) {
					input.value = String(record[key]);
				}
			});
		});
	}

	function init() {
		fillForms(current);
	}

	document.addEventListener('restwell-analytics-allow', function () {
		store(toStore);
	});
	document.addEventListener('restwell-analytics-deny', clearStored);

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();
