/**
 * Glannexa Connect: resizes each widget to fit its content, so visitors never scroll inside a box,
 * and hides the fallback link once the widget has loaded.
 *
 * It only accepts a message when all of these are true:
 * - it comes from the exact Glannexa origin of that widget's iframe (set by the plugin from a fixed list),
 * - it was sent by that iframe's own window,
 * - it is one of the two known message types, with a sane height value.
 * Everything else is ignored. No data is sent anywhere.
 */
(function () {
	'use strict';

	var HEIGHT = 'glannexa:height';
	var TOP = 'glannexa:top';
	var MIN = 100;
	var MAX = 20000;

	function frames() {
		return Array.prototype.slice.call(document.querySelectorAll('.glannexa-connect__frame'));
	}

	function originOf(frame) {
		try {
			var url = new URL(frame.src);
			return url.protocol === 'https:' || url.protocol === 'http:' ? url.origin : null;
		} catch (e) {
			return null;
		}
	}

	// If a widget has not answered after WAIT ms (Glannexa unreachable, blocked, or very slow), fold its
	// empty box away so only the fallback link shows. The iframe keeps loading: if it answers later,
	// the message handler below opens it again at the right height.
	var WAIT = 10000;
	function foldIfSilent(frame) {
		setTimeout(function () {
			var box = frame.parentNode;
			if (box && box.classList && !box.classList.contains('glannexa-connect--ready')) {
				box.classList.add('glannexa-connect--folded');
				frame.style.height = '0px';
			}
		}, WAIT);
	}
	function watch(frame) {
		if (frame.getAttribute('data-glannexa-watched')) return;
		frame.setAttribute('data-glannexa-watched', '1');
		// Lazy iframes start loading only near the viewport, so start the timer then.
		if ('IntersectionObserver' in window) {
			var io = new IntersectionObserver(function (entries) {
				if (entries[0].isIntersecting) { io.disconnect(); foldIfSilent(frame); }
			}, { rootMargin: '200px' });
			io.observe(frame);
		} else {
			foldIfSilent(frame);
		}
	}
	function watchAll() { frames().forEach(watch); }
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', watchAll);
	else watchAll();

	window.addEventListener('message', function (event) {
		var data = event.data;
		if (!data || typeof data !== 'object' || (data.type !== HEIGHT && data.type !== TOP)) return;

		var list = frames();
		for (var i = 0; i < list.length; i++) {
			var frame = list[i];
			if (event.source !== frame.contentWindow || event.origin !== originOf(frame)) continue;

			var box = frame.parentNode;
			if (box && box.classList) {
				box.classList.add('glannexa-connect--ready');
				box.classList.remove('glannexa-connect--folded');
			}
			var fallback = box && box.querySelector('.glannexa-connect__fallback');
			if (fallback) fallback.style.display = 'none';

			if (data.type === HEIGHT) {
				var height = Number(data.height);
				if (isFinite(height) && height >= MIN && height <= MAX) frame.style.height = Math.ceil(height) + 'px';
			} else {
				var rect = frame.getBoundingClientRect();
				if (rect.top < 0) window.scrollTo({ top: window.pageYOffset + rect.top - 100, behavior: 'smooth' });
			}
			return;
		}
	});
})();
