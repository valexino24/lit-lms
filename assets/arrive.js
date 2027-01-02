/* Runs before the page is drawn. After "Go to next lesson" it keeps the loading screen up until the new lesson is ready, at the top. */
(function () {
	'use strict';
	var s, h = document.documentElement;
	try { s = JSON.parse(sessionStorage.getItem('lit-onward') || 'null'); sessionStorage.removeItem('lit-onward'); } catch (e) { s = null; }
	// The same address again means an answer was wrong: stay there and let the page show which one.
	if (!s || Date.now() - s.at > 60000 || s.from === location.pathname + location.search || location.hash) { return; }
	try { history.scrollRestoration = 'manual'; } catch (e) { /* Old browser. */ }
	h.classList.add('arriving');
	var top = function () { window.scrollTo(0, 0); }, began = Date.now();
	document.addEventListener('DOMContentLoaded', function () {
		var t = document.querySelector('.loading b');
		if (t && s.say) { t.textContent = s.say; }
		top();
		var done = function () { top(); requestAnimationFrame(function () { top(); h.classList.remove('arriving'); }); setTimeout(function () { try { history.scrollRestoration = 'auto'; } catch (e) { /* Old browser. */ } }, 500); };
		// Passed the lesson questions: show the score and count down. The button skips it.
		var won = document.querySelector('.passed');
		if (!won) { setTimeout(done, Math.max(0, 1100 - (Date.now() - began))); return; }
		h.classList.add('won');
		var left = 3, num = won.querySelector('em'), tick = setInterval(function () { left -= 1; if (left > 0) { num.textContent = left; } else { over(); } }, 1000);
		var over = function () { clearInterval(tick); done(); h.classList.remove('won'); };
		won.querySelector('button').addEventListener('click', over, { once: true });
	});
	window.addEventListener('load', top, { once: true });
})();
