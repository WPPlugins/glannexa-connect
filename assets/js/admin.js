/**
 * Glannexa Connect settings page: copy buttons and widget preview.
 *
 * The preview loads a widget only when the owner clicks Preview. It says "showing" only when the widget
 * itself reports in (the same checked message the auto-height script uses: right origin, right iframe,
 * known type). Otherwise it says the widget isn't showing, without guessing why on Glannexa's side.
 */
(function () {
	'use strict';

	var t = window.glannexaConnectAdmin || {};

	// Copy buttons.
	function fallbackCopy(text) {
		var area = document.createElement('textarea');
		area.value = text;
		area.setAttribute('readonly', '');
		area.style.position = 'fixed';
		area.style.opacity = '0';
		document.body.appendChild(area);
		area.select();
		var ok = false;
		try {
			ok = document.execCommand('copy');
		} catch (e) {
			ok = false;
		}
		document.body.removeChild(area);
		return ok;
	}

	document.querySelectorAll('.glannexa-connect-copy').forEach(function (button) {
		button.addEventListener('click', function () {
			var text = button.getAttribute('data-copy') || '';
			var done = function (ok) {
				button.textContent = ok ? t.copied : t.copyFailed;
				setTimeout(function () {
					button.textContent = t.copy;
				}, 2000);
			};
			if (navigator.clipboard && window.isSecureContext) {
				navigator.clipboard.writeText(text).then(function () { done(true); }, function () { done(fallbackCopy(text)); });
			} else {
				done(fallbackCopy(text));
			}
		});
	});

	// Preview.
	var box = document.getElementById('glannexa-connect-preview-box');
	var frame = document.getElementById('glannexa-connect-preview');
	var status = document.getElementById('glannexa-connect-preview-status');
	var title = document.getElementById('glannexa-connect-preview-title');
	if (!box || !frame || !status || !title) return;

	var timer = null;
	var expected = null;

	function setStatus(text, state) {
		status.textContent = text;
		status.setAttribute('data-state', state);
	}

	window.addEventListener('message', function (event) {
		if (!expected || event.source !== frame.contentWindow || event.origin !== expected) return;
		var data = event.data;
		if (!data || typeof data !== 'object' || data.type !== 'glannexa:height') return;
		clearTimeout(timer);
		setStatus(t.showing, 'showing');
	});

	document.querySelectorAll('.glannexa-connect-preview').forEach(function (button) {
		button.addEventListener('click', function () {
			var src = button.getAttribute('data-src') || '';
			var url;
			try {
				url = new URL(src);
			} catch (e) {
				return;
			}
			// The address was built by the plugin from its fixed list of Glannexa origins.
			expected = url.origin;
			clearTimeout(timer);
			box.hidden = false;
			title.textContent = button.getAttribute('data-title') || '';
			frame.title = title.textContent;
			frame.style.height = (parseInt(button.getAttribute('data-height'), 10) || 700) + 'px';
			setStatus(t.loading, 'loading');
			frame.src = url.href;
			timer = setTimeout(function () {
				setStatus(t.notShowing, 'not-showing');
			}, 12000);
			box.scrollIntoView({ behavior: 'smooth', block: 'start' });
		});
	});
})();
