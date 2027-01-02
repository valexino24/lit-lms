/* LIT Learning Platform. Pages work without this file except for the question editor and video playback. */
(function () {
	'use strict';
	var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };

	// Our own message window, used instead of the browser's plain one. ask({title, text, ok, cancel, danger, input})
	// gives true (or what was typed) for yes, false for no, and null when it is closed.
	var ask = function (o) {
		return new Promise(function (answer) {
			var d = document.createElement('dialog'), was = document.activeElement;
			d.className = 'pop' + (o.danger ? ' pop-danger' : '');
			d.setAttribute('aria-labelledby', 'pop-t');
			d.innerHTML = '<div class="pop-i" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="' + (o.cancel ? 'M9.2 9a2.9 2.9 0 1 1 4.2 2.6c-.9.5-1.4 1-1.4 2M12 17.2v.1' : 'M12 6.8v6.4M12 17v.1') + '"/></svg></div><h2 id="pop-t"></h2><p></p><div class="acts"></div>';
			d.querySelector('h2').textContent = o.title;
			d.querySelector('p').textContent = o.text || '';
			var acts = d.querySelector('.acts'), box = null, said = null; // null when the window is closed without choosing
			if (o.input) { box = document.createElement('input'); box.type = 'text'; box.placeholder = o.input; box.setAttribute('aria-label', o.title); acts.before(box); }
			var add = function (text, cls, v) { var b = document.createElement('button'); b.type = 'button'; b.className = cls; b.textContent = text; b.onclick = function () { said = v && box ? box.value.trim() : v; d.close(); }; acts.append(b); return b; };
			var yes = add(o.ok || 'OK', 'btn' + (o.danger ? ' btn-danger' : ''), true);
			if (o.cancel) { add(o.cancel, 'btn btn-line', false); }
			if (box) { box.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); yes.click(); } }); }
			d.addEventListener('click', function (e) { if (e.target === d) { d.close(); } });
			d.addEventListener('close', function () { d.remove(); if (was && was.focus && !o.to) { was.focus({ preventScroll: true }); } answer(said); });
			document.body.append(d);
			if (d.showModal) { d.showModal(); } else { d.setAttribute('open', ''); }
			(box || yes).focus();
		});
	};
	/** Bring something that needs attention into view, opening whatever hides it. */
	var reveal = function (n) {
		if (!n) { return; }
		for (var p = n.parentElement; p; p = p.parentElement) { if (p.tagName === 'DETAILS') { p.open = true; } }
		n.scrollIntoView({ block: 'center', behavior: window.matchMedia('(prefers-reduced-motion:reduce)').matches ? 'auto' : 'smooth' });
		var f = n.matches('input,select,textarea,button') ? n : n.querySelector('input:not([type=hidden]),select,textarea');
		if (f) { f.focus({ preventScroll: true }); }
	};

	// Something went wrong on the last page load.
	var bad = document.querySelector('[data-problem]');
	if (bad) {
		var where = bad.dataset.to || '';
		ask({ title: bad.dataset.problem, text: bad.textContent.trim(), ok: where ? 'Show me' : 'OK, got it', to: where }).then(function () { if (where) { reveal(document.querySelector(where)); } });
		if (bad.closest('.flashbox')) { bad.closest('.flashbox').hidden = true; }
	}

	// A box left empty or filled in wrongly. The browser finds it, and we explain it.
	var telling = false;
	document.addEventListener('invalid', function (e) {
		e.preventDefault();
		if (telling) { return; }
		telling = true;
		var x = e.target, l = x.closest('label'), t = (x.getAttribute('aria-label') || (l ? (l.firstChild.textContent || l.textContent) : '') || x.placeholder || 'This box').trim(), v = x.validity;
		var say = v.valueMissing ? 'It is empty. Fill it in, then try again.' : v.typeMismatch && x.type === 'email' ? 'That does not look like a complete email address. It should look like name@gmail.com.' : v.typeMismatch ? 'That does not look like a web address. It should start with https://' : x.validationMessage;
		ask({ title: 'Check “' + t + '”', text: say, ok: 'Fix it', to: x }).then(function () { telling = false; reveal(x); });
	}, true);

	// Load the YouTube player only when someone presses play. This saves data on phones.
	// YouTube treats start and end as hints, so for part of a video this page listens to the
	// player's clock itself, and waits a moment past the end so the last word is not clipped: it closes the player at the end and goes back if someone rewinds past the start.
	var yt = 'https://www.youtube-nocookie.com';
	$$('.video').forEach(function (v) {
		var from = +v.dataset.start, to = +v.dataset.end, cover = v.innerHTML;
		var ready = function () { v.querySelector('button').addEventListener('click', play); };
		var play = function () {
			var f = document.createElement('iframe'), heard = false, begun = false, state = -1, now = 0, moved = 0, tries = 0, knock;
			var tell = function (m) { m.id = 1; m.channel = 'widget'; if (f.contentWindow) { f.contentWindow.postMessage(JSON.stringify(m), yt); } };
			var finish = function () {
				clearInterval(knock);
				window.removeEventListener('message', hear);
				v.innerHTML = cover;
				// Say what comes next: the questions if there are any left, or the same step as the bar below.
				var end = document.createElement('div'), pic = v.querySelector('img'), check = document.querySelector('#check'), go = document.querySelector('.nextbar [data-go]'), on = null;
				end.className = 'part-end';
				end.innerHTML = '<b>End of this part</b>';
				if (check || go) {
					on = document.createElement('button');
					on.type = 'button';
					on.className = 'btn';
					on.textContent = check ? 'Answer the questions to move on' : go.textContent;
					on.onclick = function () { if (check) { reveal(check); } else { go.click(); } };
					end.append(on);
				}
				var again = document.createElement('button');
				again.type = 'button';
				again.className = 'again';
				again.textContent = 'Watch this part again';
				again.onclick = play;
				end.append(again);
				var stage = document.createElement('div');
				stage.className = 'part-box';
				stage.append(pic, end);
				v.replaceChildren(stage);
				(on || again).focus({ preventScroll: true });
			};
			var hear = function (e) {
				if (e.origin !== yt || e.source !== f.contentWindow) { return; }
				var d;
				try { d = JSON.parse(e.data); } catch (x) { return; }
				heard = true;
				if (!d || !d.info || typeof d.info !== 'object') { return; }
				if (typeof d.info.playerState === 'number') { state = d.info.playerState; }
				if (typeof d.info.currentTime === 'number') { now = d.info.currentTime; }
				if (now >= from - 1) { begun = begun || state === 1; }
				if ((to && begun && now >= to + 0.4) || (begun && state === 0)) { finish(); return; }
				// Rewound past the start, or YouTube began at the wrong place. The limit stops it fighting an advert.
				if (from && state === 1 && now < from - 1.5 && Date.now() - moved > 2000 && (begun || tries < 5)) {
					moved = Date.now();
					tries += 1;
					tell({ event: 'command', func: 'seekTo', args: [from, true] });
				}
			};
			f.src = yt + '/embed/' + v.dataset.yt + '?autoplay=1&rel=0&playsinline=1' + (from || to ? '&enablejsapi=1&origin=' + encodeURIComponent(location.origin) : '') + (from ? '&start=' + from : '') + (to ? '&end=' + (to + 2) : '');
			f.title = v.dataset.title;
			f.allow = 'autoplay; encrypted-media; picture-in-picture; fullscreen';
			f.allowFullscreen = true;
			f.referrerPolicy = 'strict-origin-when-cross-origin';
			if (from || to) {
				window.addEventListener('message', hear);
				// The player only reports its clock to a page that says it is listening.
				knock = setInterval(function () { if (heard) { clearInterval(knock); } else { tell({ event: 'listening' }); } }, 250);
			}
			v.replaceChildren(f);
		};
		ready();
	});

	// Moving between lessons: show that something is happening, and tell the next page to open at its top (assets/arrive.js).
	var loading = document.querySelector('.loading');
	var onward = function (say, now) {
		try { sessionStorage.setItem('lit-onward', JSON.stringify({ at: Date.now(), from: location.pathname + location.search, say: say })); } catch (e) { /* Private browsing. */ }
		if (loading) { loading.querySelector('b').textContent = now || say; loading.classList.add('on'); }
	};
	document.addEventListener('click', function (e) {
		var a = e.target.closest && e.target.closest('a[data-load]');
		if (a && !e.defaultPrevented && !e.button && !e.metaKey && !e.ctrlKey && !e.shiftKey && !e.altKey) { onward(a.dataset.load); }
	});
	document.addEventListener('submit', function (e) {
		var b = e.target.id ? document.querySelector('button[data-load][form="' + e.target.id + '"]') : null;
		if (b && !e.defaultPrevented) { onward(b.dataset.load, e.target.id === 'check' ? 'Checking your answers' : ''); }
	});
	window.addEventListener('pageshow', function (e) { if (e.persisted && loading) { loading.classList.remove('on'); } });

	// Ask first, and stop double taps.
	document.addEventListener('submit', function (e) {
		var f = e.target;
		if (e.defaultPrevented) { return; }
		if (f.dataset.confirm && !f.dataset.sure) {
			e.preventDefault();
			var b = e.submitter || f.querySelector('button'), name = b ? b.textContent.trim() : 'Yes';
			ask({ title: name + '?', text: f.dataset.confirm, ok: name, cancel: 'Cancel', danger: /delet|remov|cannot be undone|take off|switch account off|turn off/i.test(name + f.dataset.confirm) }).then(function (y) { if (y) { f.dataset.sure = 1; f.requestSubmit(e.submitter && e.submitter.form === f ? e.submitter : undefined); } });
			return;
		}
		setTimeout(function () { $$('button:not([type=button])', f).concat(f.id ? $$('button[form="' + f.id + '"]') : []).forEach(function (b) { b.disabled = true; }); }, 0);
	});
	window.addEventListener('pageshow', function (e) { if (e.persisted) { $$('button[disabled]').forEach(function (b) { b.disabled = false; }); } });

	// Close the account menu when someone clicks elsewhere.
	document.addEventListener('click', function (e) { $$('.me[open]').forEach(function (m) { if (!m.contains(e.target)) { m.open = false; } }); });

	/** The questions in a form that have no answer yet. */
	var gapsIn = function (form) { return $$('fieldset', form).filter(function (f) { return $$('select', f).length ? $$('select', f).some(function (x) { return !x.value; }) : !$$('input:checked', f).length && !$$('textarea,input[type=text]', f).some(function (t) { return t.value.trim(); }); }); };

	// Lesson check: every question needs an answer before it is worth checking.
	var check = document.getElementById('check');
	if (check) {
		check.addEventListener('submit', function (e) {
			var g = gapsIn(check);
			if (!g.length) { return; }
			e.preventDefault();
			var all = $$('fieldset', check), nos = g.map(function (f) { return all.indexOf(f) + 1; }), many = g.length > 1;
			var list = many ? nos.slice(0, -1).join(', ') + ' and ' + nos[nos.length - 1] : nos[0];
			ask({
				title: many ? 'You have ' + g.length + ' questions left to answer' : 'You have 1 question left to answer',
				text: 'This lesson has ' + all.length + (all.length === 1 ? ' question' : ' questions') + ' under “Test your knowledge”. ' + (g.length === all.length ? (many ? 'You have not answered any of them yet.' : 'You have not answered it yet.') : 'You have not answered ' + (many ? 'questions ' : 'question ') + list + ' yet.') + ' Answer ' + (many ? 'them' : 'it') + ' to move on.',
				ok: 'Take me to question ' + nos[0],
				to: g[0]
			}).then(function () { reveal(g[0]); });
		});
	}

	// Assignment: the attach button, its file name, and a clear message when nothing has been written.
	var work = document.getElementById('work');
	if (work) {
		var fileBox = work.querySelector('[type=file]'), linkBox = work.querySelector('[name=link]'), label = fileBox.parentNode.querySelector('[data-name]'), first = label.textContent;
		fileBox.addEventListener('change', function () {
			var f = fileBox.files[0];
			if (f && f.size > +fileBox.dataset.max) { fileBox.value = ''; f = null; ask({ title: 'That file is too big', text: 'Choose one smaller than ' + Math.round(fileBox.dataset.max / 1048576) + ' MB. For a long recording, upload it to Google Drive and add the link.', ok: 'OK, got it' }); }
			label.textContent = f ? f.name : first;
			fileBox.parentNode.classList.toggle('on', !!f);
		});
		work.querySelector('.plus-link').addEventListener('toggle', function () { if (this.open && !linkBox.value) { linkBox.focus(); } });
		var fix = function () { var v = linkBox.value.trim(); if (v && !/^https?:\/\//i.test(v)) { linkBox.value = 'https://' + v; } };
		linkBox.addEventListener('change', fix);
		work.addEventListener('submit', function (e) {
			fix();
			if (work.content.value.trim() || linkBox.value.trim() || fileBox.files.length || work.dataset.has) { return; }
			e.preventDefault();
			ask({ title: 'There is nothing to hand in yet', text: 'Write your answer, attach a file or add a link first.', ok: 'Go to my answer', to: work.content }).then(function () { reveal(work.content); });
		});
	}

	// Quiz: keep answers on this device until they are handed in, and count down.
	var quiz = document.getElementById('quiz');
	if (quiz && quiz.dataset.draft !== 'lit-0') {
		var key = quiz.dataset.draft, store = null;
		try { store = window.localStorage; } catch (e) { store = null; }
		var save = function () {
			var d = {};
			$$('[name^="a["]', quiz).forEach(function (el, i) { if (el.type === 'radio' || el.type === 'checkbox') { if (el.checked) { d[i] = 1; } } else if (el.value) { d[i] = el.value; } });
			try { store.setItem(key, JSON.stringify(d)); } catch (e) { /* Private browsing. */ }
		};
		try {
			var old = JSON.parse(store.getItem(key) || '{}');
			$$('[name^="a["]', quiz).forEach(function (el, i) { if (old[i] !== undefined) { if (el.type === 'radio' || el.type === 'checkbox') { el.checked = true; } else { el.value = old[i]; } } });
		} catch (e) { /* Nothing saved. */ }
		quiz.addEventListener('input', save);
		var timer = quiz.querySelector('.timer'), auto = false;
		quiz.addEventListener('submit', function (e) {
			var gaps = gapsIn(quiz);
			if (auto || quiz.dataset.sure || !gaps.length) { return; }
			e.preventDefault();
			ask({ title: gaps.length + (gaps.length === 1 ? ' question has' : ' questions have') + ' no answer', text: 'An empty answer scores nothing. You can go back to it, or hand in as it is.', ok: 'Go back to it', cancel: 'Hand in anyway', to: gaps[0] }).then(function (back) {
				if (back) { reveal(gaps[0]); } else if (back === false) { quiz.dataset.sure = 1; quiz.requestSubmit(); }
			});
		});
		if (timer) {
			var stop = Date.now() + timer.dataset.left * 1000, out = timer.querySelector('b');
			var tick = function () {
				var s = Math.max(0, Math.round((stop - Date.now()) / 1000));
				out.textContent = Math.floor(s / 60) + ':' + ('0' + s % 60).slice(-2);
				timer.classList.toggle('low', s < 60);
				if (s <= 0 && !auto) { auto = true; quiz.requestSubmit(); }
			};
			tick(); setInterval(tick, 1000);
		}
	}

	// Simple text editor for lesson notes.
	$$('.rich').forEach(function (r) {
		var box = r.querySelector('.rich-box'), out = r.querySelector('textarea');
		var sync = function () { out.value = box.textContent.trim() ? box.innerHTML : ''; };
		try { document.execCommand('defaultParagraphSeparator', false, 'p'); } catch (e) { /* Older browser. */ }
		box.addEventListener('input', sync);
		box.addEventListener('paste', function (e) {
			e.preventDefault();
			document.execCommand('insertText', false, (e.clipboardData || window.clipboardData).getData('text/plain'));
		});
		$$('[data-cmd]', r).forEach(function (b) {
			b.addEventListener('mousedown', function (e) { e.preventDefault(); });
			b.addEventListener('click', function () {
				var c = b.dataset.cmd;
				box.focus();
				if (c === 'createLink') { var sel = window.getSelection(), at = sel.rangeCount ? sel.getRangeAt(0) : null; ask({ title: 'Add a link', text: 'Paste the address the words should open.', ok: 'Add link', cancel: 'Cancel', input: 'https://', to: box }).then(function (u) { box.focus(); if (!u) { return; } if (at) { sel.removeAllRanges(); sel.addRange(at); } document.execCommand(c, false, /^(https?:|mailto:|tel:)/i.test(u) ? u : 'https://' + u); sync(); }); }
				else if (c === 'h3' || c === 'p' || c === 'blockquote') { document.execCommand('formatBlock', false, c); }
				else { document.execCommand(c, false, null); }
				sync();
			});
		});
		r.closest('form').addEventListener('submit', sync);
	});

	var el = function (t, a, kids) { var n = document.createElement(t); Object.keys(a || {}).forEach(function (k) { if (k in n) { n[k] = a[k]; } else { n.setAttribute(k, a[k]); } }); (kids || []).forEach(function (k) { n.append(k); }); return n; };
	var link = function (text, fn, cls) { var b = el('button', { type: 'button', className: cls || 'btn-link', textContent: text }); b.onclick = fn; return b; };
	var swap = function (list, i, by) { var x = list.splice(i, 1)[0]; list.splice(i + by, 0, x); };

	// Question editor.
	var qs = document.getElementById('questions');
	if (qs) {
		var list = JSON.parse(qs.dataset.questions || '[]'), field = document.querySelector('textarea[name=questions]');
		var put = function () { field.value = JSON.stringify(list); };
		var line = function (arr, i, ph) { var inp = el('input', { type: 'text', value: arr[i] || '', placeholder: ph, 'aria-label': ph }); inp.oninput = function () { arr[i] = inp.value; put(); }; return inp; };
		var draw = function (focus) {
			qs.replaceChildren.apply(qs, list.map(function (q, n) {
				var card = el('div', { className: 'qcard' }), tools = el('div', { className: 'tools' });
				if (n) { tools.append(link('Up', function () { swap(list, n, -1); draw(); })); }
				if (n < list.length - 1) { tools.append(link('Down', function () { swap(list, n, 1); draw(); })); }
				tools.append(link('Remove', function () { list.splice(n, 1); draw(); }, 'btn-link danger'));
				card.append(el('header', {}, [el('span', { textContent: 'Question ' + (n + 1) }), tools]));
				var text = el('textarea', { rows: 2, value: q.q || '' });
				text.oninput = function () { q.q = text.value; put(); };
				card.append(el('label', {}, [q.type === 'blank' ? 'Sentence, with ____ for the missing word' : 'Question', text]));
				var hint = { single: 'Tick the right answer. Tick more than one if several are right.', multi: 'Tick the right answer. Tick more than one if several are right.', blank: 'Every spelling you will accept. Capitals and punctuation do not matter.', order: 'Write them in the right order. Students see them mixed up.', match: 'Write each pair side by side. Students see the right-hand side mixed up.' }[q.type];
				if (hint) {
					var box = el('div', {}, [el('p', { className: 'hint', textContent: hint })]);
					if (q.type === 'single' || q.type === 'multi') {
						q.options.forEach(function (o, i) {
							var tick = el('input', { type: 'checkbox', checked: q.correct.indexOf(i) > -1, 'aria-label': 'Answer ' + (i + 1) + ' is right' });
							tick.onchange = function () { q.correct = q.correct.filter(function (x) { return x !== i; }); if (tick.checked) { q.correct.push(i); } q.correct.sort(); q.type = q.correct.length > 1 ? 'multi' : 'single'; put(); };
							box.append(el('div', { className: 'ans' }, [tick, line(q.options, i, 'Answer ' + (i + 1))]));
						});
						box.append(link('Add another answer', function () { q.options.push(''); draw(); }));
					} else if (q.type === 'match') {
						q.pairs.forEach(function (p) { box.append(el('div', { className: 'ans' }, [line(p, 0, 'Left'), line(p, 1, 'Goes with')])); });
						box.append(link('Add another pair', function () { q.pairs.push(['', '']); draw(); }));
					} else {
						var arr = q.type === 'blank' ? q.accept : q.options;
						arr.forEach(function (o, i) { box.append(el('div', { className: 'ans' }, [line(arr, i, (q.type === 'blank' ? 'Accepted answer ' : 'Place ') + (i + 1))])); });
						box.append(link('Add another', function () { arr.push(''); draw(); }));
					}
					card.append(box);
				}
				var why = el('input', { type: 'text', value: q.why || '' });
				why.oninput = function () { q.why = why.value; put(); };
				if (q.type !== 'text') { card.append(el('label', {}, ['Explanation shown with the answers (optional)', why])); }
				var pts = el('input', { type: 'number', min: 1, max: 100, value: q.points || 1, inputMode: 'numeric' });
				pts.oninput = function () { q.points = parseInt(pts.value, 10) || 1; put(); };
				card.append(el('label', { className: 'short' }, [q.type === 'text' ? 'Marks available' : 'Points', pts]));
				return card;
			}));
			put();
			if (focus) { qs.lastElementChild.querySelector('textarea').focus(); }
		};
		$$('[data-addq]').forEach(function (b) {
			b.addEventListener('click', function () {
				var t = document.getElementById('newq').value;
				list.push({ single: { type: 'single', q: '', options: ['', '', '', ''], correct: [], points: 1 }, tf: { type: 'single', q: '', options: ['True', 'False'], correct: [], points: 1 }, blank: { type: 'blank', q: '', accept: [''], points: 1 }, order: { type: 'order', q: '', options: ['', '', ''], points: 1 }, match: { type: 'match', q: '', pairs: [['', ''], ['', '']], points: 1 }, text: { type: 'text', q: '', points: 5 } }[t]);
				draw(true);
			});
		});
		draw();
	}

	// Page editor.
	var secs = document.getElementById('sections');
	if (secs) {
		var types = JSON.parse(secs.dataset.types), rows = JSON.parse(secs.dataset.value), pf = secs.closest('form');
		var names = { title: 'Heading', text: 'Text', body: 'Text', button: 'Button', button_link: 'Button link', button2: 'Second button', button2_link: 'Second button link', image: 'Picture', name: 'Who said it' };
		var photos = JSON.parse(secs.dataset.photos);
		var picker = function (o) {
			var now = o.image || '', own = now && now.indexOf('photo:') !== 0;
			var img = el('img', { alt: '', className: 'picked', src: own ? now : secs.dataset.base + now.slice(6) + '.webp', hidden: !now });
			var pick = el('select', {}, [el('option', { value: '', textContent: 'No picture' })].concat(Object.keys(photos).map(function (k) { return el('option', { value: 'photo:' + k, textContent: photos[k], selected: now === 'photo:' + k }); }), [el('option', { value: 'own', textContent: 'My own picture', selected: !!own })]));
			var addr = el('input', { type: 'text', value: own ? now : '', placeholder: 'Paste the address from Add a picture', 'aria-label': 'Picture address', hidden: !own });
			pick.onchange = function () { var mine = pick.value === 'own'; addr.hidden = !mine; o.image = mine ? addr.value : pick.value; img.hidden = !o.image; if (o.image) { img.src = mine ? o.image : secs.dataset.base + o.image.slice(6) + '.webp'; } };
			addr.oninput = function () { o.image = addr.value; img.hidden = !addr.value; img.src = addr.value; };
			return el('div', { className: 'pic-pick' }, [el('label', {}, ['Picture', pick]), addr, img]);
		};
		var openAt = -1;
		var show = function () {
			secs.replaceChildren.apply(secs, rows.map(function (s, n) {
				var d = el('details', { className: 'qcard', open: n === openAt }), t = types[s.type];
				d.append(el('summary', {}, [el('b', { textContent: t.name }), el('span', { textContent: (s.hidden ? ' (hidden) ' : ' ') + ((s.title || s.text || '').replace(/\*/g, '')) })]));
				d.ontoggle = function () { if (d.open) { openAt = n; } };
				var tools = el('div', { className: 'tools' });
				if (n) { tools.append(link('Move up', function () { swap(rows, n, -1); openAt = n - 1; show(); })); }
				if (n < rows.length - 1) { tools.append(link('Move down', function () { swap(rows, n, 1); openAt = n + 1; show(); })); }
				tools.append(link(s.hidden ? 'Show' : 'Hide', function () { s.hidden = !s.hidden; show(); }));
				tools.append(link('Remove', function () { rows.splice(n, 1); openAt = -1; show(); }, 'btn-link danger'));
				d.append(tools);
				t.fields.forEach(function (f) {
					if (f === 'items') {
						s.items = s.items || [];
						s.items.forEach(function (x, i) {
							var a = el('input', { type: 'text', value: x.title || '' }), b = el('textarea', { rows: 2, value: x.text || '' });
							a.oninput = function () { x.title = a.value; }; b.oninput = function () { x.text = b.value; };
							d.append(el('div', { className: 'pairbox' }, [el('label', {}, [s.type === 'faq' ? 'Question' : 'Point ' + (i + 1), a]), el('label', {}, [s.type === 'faq' ? 'Answer' : 'Detail (optional)', b])].concat(s.type === 'cards' ? [picker(x)] : [], [link('Remove', function () { s.items.splice(i, 1); show(); }, 'btn-link danger')])));
						});
						d.append(link('Add another', function () { s.items.push({ title: '', text: '' }); show(); }));
						return;
					}
					if (f === 'image') { d.append(picker(s)); return; }
					var plain = f === 'body' ? (s.body || '').replace(/<\/p>\s*<p>/g, '\n\n') : s[f] || '';
					var rich = f === 'body' && /<(?!\/?p>|br)/.test(s.body || '');
					var i = el(f === 'text' || f === 'body' ? 'textarea' : 'input', { value: rich ? s.body : f === 'body' ? plain.replace(/<br\s*\/?>/g, '\n').replace(/<\/?p>/g, '').replace(/&amp;/g, '&').replace(/&lt;/g, '<').replace(/&gt;/g, '>').trim() : plain });
					if (i.tagName === 'TEXTAREA') { i.rows = f === 'body' ? 6 : 3; }
					i.oninput = function () { s[f] = f === 'body' && !rich ? i.value.split(/\n{2,}/).map(function (p) { return '<p>' + p.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/\n/g, '<br>') + '</p>'; }).join('') : i.value; };
					d.append(el('label', {}, [names[f], i]));
				});
				var back = el('select', {}, [['white', 'White'], ['soft', 'Light grey'], ['tint', 'Pale colour'], ['main', 'Main colour'], ['dark', 'Dark']].map(function (o) { return el('option', { value: o[0], textContent: o[1], selected: s.back === o[0] }); }));
				back.onchange = function () { s.back = back.value; };
				d.append(el('label', { className: 'short' }, ['Background', back]));
				return d;
			}));
		};
		show();
		$$('[data-addsection]').forEach(function (b) { b.addEventListener('click', function () { rows.push({ type: document.getElementById('newsection').value, back: 'white', hidden: false }); openAt = rows.length - 1; show(); secs.lastElementChild.scrollIntoView({ block: 'start' }); }); });
		pf.addEventListener('submit', function () { pf.querySelector('[name=data]').value = JSON.stringify({ sections: rows }); });
	}

	// Menu, footer and wording.
	$$('form[data-site]').forEach(function (f) {
		var data = {};
		$$('[data-list]', f).forEach(function (box) {
			var rows = data[box.dataset.list] = JSON.parse(box.dataset.value), cols = box.dataset.fields.split(',').map(function (c) { return c.split(':'); });
			var show = function () {
				box.replaceChildren(el('h3', { textContent: box.dataset.title }));
				rows.forEach(function (r, i) {
					var d = el('div', { className: 'ans' }, cols.map(function (c) { var x = el('input', { type: 'text', value: r[c[0]] || '', placeholder: c[1], 'aria-label': c[1] }); x.oninput = function () { r[c[0]] = x.value; }; return x; }));
					d.append(link('Remove', function () { rows.splice(i, 1); show(); }, 'btn-link danger'));
					box.append(d);
				});
				box.append(link('Add', function () { rows.push({}); show(); }));
			};
			show();
		});
		f.addEventListener('submit', function () {
			var words = {};
			data.wording.forEach(function (w) { if (w.from && w.to) { words[w.from] = w.to; } });
			f.querySelector('[name=data]').value = JSON.stringify({ menu: data.menu, footer: { text: f.querySelector('[data-key=footer_text]').value, links: data.footer_links }, css: f.querySelector('[data-key=css]').value, wording: words });
		});
	});

	// Links such as #notes and #ask open the part they point to.
	var jump = location.hash && document.getElementById(location.hash.slice(1));
	if (jump && jump.closest('details')) { for (var d = jump; d; d = d.parentElement && d.parentElement.closest('details')) { if (d.tagName === 'DETAILS') { d.open = true; } } jump.scrollIntoView({ block: 'center' }); }
	// The certificate preview follows what is typed.
	$$('[data-cert]').forEach(function (f) { f.addEventListener('input', function () { $$('[data-c="' + f.name + '"]').forEach(function (x) { x.textContent = f.value + (x.dataset.tail || ''); }); }); });
	// On a phone the menu scrolls sideways, so bring the current page into view.
	var tab = document.querySelector('.side [aria-current]'); if (tab && tab.parentElement.scrollWidth > tab.parentElement.clientWidth) { tab.parentElement.scrollLeft = tab.offsetLeft - tab.parentElement.clientWidth / 2 + tab.offsetWidth / 2; }
	$$('[data-pick]').forEach(function (s) { s.addEventListener('change', function () { s.form.submit(); }); var b = s.form.querySelector('button'); if (b) { b.hidden = true; } });
	$$('[data-print]').forEach(function (b) { b.addEventListener('click', function () { window.print(); }); });

	// Show the start date only when it applies.
	$$('[data-pace]:not([data-if])').forEach(function (d) {
		var w = d.closest('form').querySelector('[name=pace]'), set = function () { d.hidden = (d.dataset.pace === 'own') === /^weekly/.test(w.value); };
		w.addEventListener('change', set);
		set();
	});
	$$('[data-if]').forEach(function (d) {
		var f = d.closest('form'), set = function () { var c = f.querySelector('[name=schedule]:checked'); var w = f.querySelector('[name=pace]'); d.hidden = !c || c.value !== d.dataset.if || (w && d.dataset.pace === 'own' && /^weekly/.test(w.value)); };
		f.addEventListener('change', set); set();
	});

	$$('[data-copy]').forEach(function (b) {
		b.addEventListener('click', function () {
			var t = b.parentNode.querySelector('textarea');
			t.select();
			(navigator.clipboard ? navigator.clipboard.writeText(t.value) : Promise.reject()).catch(function () { document.execCommand('copy'); }).then(function () { b.textContent = 'Copied'; });
		});
	});
	$$('textarea[readonly]').forEach(function (t) { t.addEventListener('focus', function () { t.select(); }); });
}());

/* Go back: to the page you came from on this site, or to the page above when you came from elsewhere or have just saved. */
document.addEventListener('click', function (e) {
	var a = e.target.closest && e.target.closest('a[data-back]');
	if (!a || e.ctrlKey || e.metaKey || e.shiftKey || e.button) { return; }
	var r = null;
	try { r = document.referrer ? new URL(document.referrer) : null; } catch (x) { r = null; }
	if (r && r.origin === location.origin && r.pathname + r.search !== location.pathname + location.search && !/\/(login|register)\b/.test(r.pathname + r.search) && history.length > 1) { e.preventDefault(); history.back(); }
});

/* An eye on every password box, to check what was typed. */
document.querySelectorAll('input[type=password]').forEach(function (i) {
	var w = document.createElement('span'), b = document.createElement('button'), s = '<svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" class="', eye = '<path d="M2 12s3.600-7 10-7 10 7 10 7-3.600 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3.200"/>';
	w.className = 'pw'; i.before(w); w.append(i, b);
	b.type = 'button'; b.innerHTML = s + 'on">' + eye + '</svg>' + s + 'off">' + eye + '<path d="M4 20L20 4"/></svg>';
	function set(on) { i.type = on ? 'text' : 'password'; b.setAttribute('aria-pressed', on); b.setAttribute('aria-label', on ? 'Hide password' : 'Show password'); b.title = on ? 'Hide password' : 'Show password'; }
	i.setAttribute('autocapitalize', 'none'); i.setAttribute('spellcheck', 'false'); set(false);
	b.addEventListener('click', function (e) { e.preventDefault(); set(i.type === 'password'); i.focus(); });
	if (i.form) { i.form.addEventListener('submit', function () { set(false); }); }
});

/* The More menu on phones closes on Escape and when something else is tapped. */
(function () {
	var m = document.querySelector('.more');
	if (!m) { return; }
	document.addEventListener('click', function (e) { if (m.open && !m.contains(e.target)) { m.open = false; } });
	document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && m.open) { m.open = false; m.querySelector('summary').focus(); } });
	window.addEventListener('pageshow', function () { m.open = false; });
})();
