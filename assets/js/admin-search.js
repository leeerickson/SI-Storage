/**
 * SI Storage → Search (WordPress). Same matching as the phone app's search screen:
 * every word must match, best matches first, #tag, #12 (box number), barcodes and label codes.
 */
(function () {
	'use strict';

	var D = window.QRSI_SEARCH || { boxes: [], places: [], links: {} };
	var input = document.getElementById('qrsi-sq');
	var clearBtn = document.getElementById('qrsi-sq-clear');
	var out = document.getElementById('qrsi-sp-results');
	if (!input || !out) { return; }
	var scope = out.dataset.scope || 'all';
	var timer = null;
	// The page normally arrives with the search filled in; fall back to the address (e.g. a cached page).
	try {
		var params = new URL(location.href).searchParams;
		if (!input.value && params.get('q')) { input.value = params.get('q'); }
		if (params.get('in') && /^(all|items|boxes|places)$/.test(params.get('in'))) { scope = params.get('in'); }
		Array.prototype.forEach.call(document.querySelectorAll('.qrsi-sp-tabs [data-scope]'), function (b) { b.setAttribute('aria-selected', String(b.dataset.scope === scope)); });
	} catch (e) { /* old browser */ }

	function esc(s) {
		return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; });
	}
	function fold(s) { return String(s || '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, ''); }
	function plural(n, one, many) { return n + ' ' + (n === 1 ? one : many); }
	function store(key, value) {
		try {
			if (value === undefined) { return JSON.parse(localStorage.getItem(key)); }
			localStorage.setItem(key, JSON.stringify(value));
		} catch (e) { return null; }
		return null;
	}

	/* ---------- Data helpers ---------- */

	var placeById = {};
	D.places.forEach(function (p) { placeById[p.id] = p; });
	function placeAndBelow(id) {
		var ids = [id];
		var grew = true;
		while (grew) {
			grew = false;
			D.places.forEach(function (p) { if (ids.indexOf(p.parent) >= 0 && ids.indexOf(p.id) < 0) { ids.push(p.id); grew = true; } });
		}
		return ids;
	}
	function placeStats(id) {
		var ids = placeAndBelow(id);
		var boxes = D.boxes.filter(function (c) { return ids.indexOf(c.location_id) >= 0; });
		return { boxes: boxes.length, items: boxes.reduce(function (n, c) { return n + c.items.length; }, 0) };
	}

	/* ---------- Matching (same rules as the phone app) ---------- */

	function matchRank(text, words) {
		var t = fold(text);
		var best = 0;
		for (var i = 0; i < words.length; i++) {
			var at = t.indexOf(words[i]);
			if (at < 0) { return -1; }
			var r = at === 0 ? 0 : (/[\s›>\-(\/,.#]/.test(t.charAt(at - 1)) ? 1 : 2);
			if (r > best) { best = r; }
		}
		return best;
	}

	function searchAll(raw) {
		var tagOnly = raw.charAt(0) === '#' && !/^#\d+$/.test(raw);
		var q = tagOnly ? raw.slice(1).trim() : raw;
		var words = fold(q).split(/\s+/).filter(Boolean);
		var digits = q.replace(/[\s-]/g, '');
		var isBarcode = /^\d{8,14}$/.test(digits);
		var codeQ = fold(q).replace(/[^a-z0-9]/g, '');
		var res = { items: [], boxes: [], places: [], words: words };
		if (!words.length) { return res; }
		D.boxes.forEach(function (c) {
			if (!tagOnly) {
				var a = matchRank(c.title, words);
				var b = matchRank(c.title + ' ' + (c.location || '') + ' ' + (c.description || '') + ' #' + c.number, words);
				var br = Math.min(a < 0 ? 99 : a, b < 0 ? 99 : b + 3);
				if (codeQ.length >= 6 && c.code && c.code.indexOf(codeQ) === 0) { br = 0; }
				if (br < 99) { res.boxes.push({ c: c, r: br }); }
			}
			c.items.forEach(function (it) {
				var r = 99;
				if (tagOnly) {
					if (it.tags.some(function (t) { return fold(t).indexOf(words.join(' ')) === 0; })) { r = 0; }
				} else {
					var n = matchRank(it.name, words);
					var all = matchRank(it.name + ' ' + it.notes + ' ' + it.tags.join(' ') + ' ' + it.serial + ' ' + (it.barcode || ''), words);
					if (n >= 0) { r = n; } else if (all >= 0) { r = 3 + all; }
					if (isBarcode && it.barcode === digits) { r = 0; }
				}
				if (r < 99) { res.items.push({ c: c, it: it, r: r }); }
			});
		});
		if (!tagOnly) {
			D.places.forEach(function (p) {
				var r = matchRank(p.name, words);
				if (r < 0) { r = matchRank(p.path, words); if (r >= 0) { r += 3; } }
				if (r >= 0) { res.places.push({ p: p, r: r }); }
			});
		}
		var by = function (key) { return function (x, y) { return x.r - y.r || String(key(x)).localeCompare(String(key(y))); }; };
		res.items.sort(by(function (x) { return x.it.name; }));
		res.boxes.sort(by(function (x) { return x.c.title; }));
		res.places.sort(by(function (x) { return x.p.path; }));
		return res;
	}

	function hl(text, words) {
		text = String(text || '');
		var t = fold(text);
		if (!words.length || t.length !== text.length) { return esc(text); }
		var marks = [];
		words.forEach(function (w) { var at = t.indexOf(w); while (at >= 0) { marks.push([at, at + w.length]); at = t.indexOf(w, at + w.length); } });
		if (!marks.length) { return esc(text); }
		marks.sort(function (a, b) { return a[0] - b[0]; });
		var html = '';
		var pos = 0;
		marks.forEach(function (m) {
			if (m[1] <= pos) { return; }
			var s = Math.max(m[0], pos);
			html += esc(text.slice(pos, s)) + '<mark>' + esc(text.slice(s, m[1])) + '</mark>';
			pos = m[1];
		});
		return html + esc(text.slice(pos));
	}

	/* ---------- Rows ---------- */

	var ICON = {
		tag: '<path d="M3 12V4a1 1 0 0 1 1-1h8l9 9-9 9z"/><circle cx="8" cy="8" r="1.5"/>',
		place: '<path d="M4 20V10l8-6 8 6v10"/><path d="M9 20v-6h6v6"/>',
		box: '<path d="M3.5 7.5 12 3l8.5 4.5v9L12 21l-8.5-4.5z"/><path d="M3.5 7.5 12 12l8.5-4.5M12 12v9"/>',
		pin: '<path d="M12 21s-7-6.2-7-11a7 7 0 0 1 14 0c0 4.8-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/>'
	};
	function svg(name) { return '<svg viewBox="0 0 24 24" aria-hidden="true">' + ICON[name] + '</svg>'; }
	function link(href, label, blank) { return '<a href="' + esc(href) + '"' + (blank ? ' target="_blank" rel="noopener"' : '') + '>' + esc(label) + '</a>'; }
	function statusTag(c) {
		var s = { draft: 'Draft', pending: 'Pending', private: 'Hidden' }[c.status];
		return (c.private ? ' <span class="qrsi-sp-badge">Private</span>' : '') + (s ? ' <span class="qrsi-sp-badge">' + s + '</span>' : '');
	}
	function boxThumb(c) {
		if (c.thumb) {
			return '<span class="qrsi-sp-thumb"><img src="' + esc(c.thumb) + '" alt="" loading="lazy">' + (c.number ? '<b class="qrsi-sp-numtag">' + c.number + '</b>' : '') + '</span>';
		}
		return '<span class="qrsi-sp-thumb is-label">' + (c.number ? '<b><i>#</i>' + c.number + '</b>' : svg('box')) + '</span>';
	}

	function itemRow(h, w) {
		var c = h.c;
		var it = h.it;
		var badges = (it.out ? ' <span class="qrsi-sp-badge is-out">Out with ' + esc(it.out.by) + '</span>' : '') + (it.low ? ' <span class="qrsi-sp-badge is-low">Low</span>' : '');
		var noteHit = it.notes && w.some(function (x) { return fold(it.notes).indexOf(x) >= 0; });
		var extra = [];
		if (it.serial && w.some(function (x) { return fold(it.serial).indexOf(x) >= 0; })) { extra.push('Serial ' + hl(it.serial, w)); }
		if (it.barcode && w.some(function (x) { return it.barcode.indexOf(x) >= 0; })) { extra.push('Barcode ' + esc(it.barcode)); }
		return '<div class="qrsi-sp-row">' +
			(it.thumb ? '<span class="qrsi-sp-thumb"><img src="' + esc(it.thumb) + '" alt="" loading="lazy"></span>' : '<span class="qrsi-sp-thumb">' + svg('tag') + '</span>') +
			'<div class="qrsi-sp-body">' +
				'<a class="qrsi-sp-title" href="' + esc(D.links.edit + c.id) + '">' + hl(it.name, w) + '</a>' + badges +
				'<div class="qrsi-sp-sub">' + (c.number ? '<b class="qrsi-sp-mini">' + c.number + '</b>' : '') + esc(c.title) + (c.location ? ' <span class="qrsi-sp-sep">›</span> ' + esc(c.location) : '') + '</div>' +
				(noteHit ? '<div class="qrsi-sp-sub">' + hl(it.notes, w) + '</div>' : '') +
				(extra.length ? '<div class="qrsi-sp-sub">' + extra.join(' · ') + '</div>' : '') +
				(it.tags.length ? '<div class="qrsi-sp-tags">' + it.tags.map(function (t) { return '<button type="button" class="qrsi-sp-tag" data-q="#' + esc(t) + '">#' + hl(t, w) + '</button>'; }).join('') + '</div>' : '') +
				'<div class="qrsi-sp-actions">' + [c.can_edit ? link(D.links.edit + c.id, 'Edit box') : '', link(c.url, 'View page', true), link(D.links.app + '#/c/' + c.id + '?item=' + encodeURIComponent(it.id), 'Open in app', true)].filter(Boolean).join(' | ') + '</div>' +
			'</div>' +
			(it.qty !== '' ? '<span class="qrsi-sp-qty">×' + esc(it.qty) + '</span>' : '') +
		'</div>';
	}

	function boxRow(h, w) {
		var c = h.c;
		return '<div class="qrsi-sp-row">' + boxThumb(c) +
			'<div class="qrsi-sp-body">' +
				'<a class="qrsi-sp-title" href="' + esc(c.can_edit ? D.links.edit + c.id : c.url) + '">' + hl(c.title, w) + '</a>' + statusTag(c) +
				'<div class="qrsi-sp-sub">' + (c.location ? svg('pin') + hl(c.location, w) : 'No place') + '</div>' +
				(c.description && w.some(function (x) { return fold(c.description).indexOf(x) >= 0; }) ? '<div class="qrsi-sp-sub">' + hl(c.description, w) + '</div>' : '') +
				'<div class="qrsi-sp-actions">' + [c.can_edit ? link(D.links.edit + c.id, 'Edit') : '', link(c.url, 'View page', true), link(D.links.print + c.id, 'Print label', true), link(D.links.app + '#/c/' + c.id, 'Open in app', true)].filter(Boolean).join(' | ') + '</div>' +
			'</div>' +
			'<span class="qrsi-sp-qty">' + plural(c.items.length, 'item', 'items') + '</span>' +
		'</div>';
	}

	function placeRow(h, w) {
		var p = h.p;
		var st = placeStats(p.id);
		var parent = p.path && p.path.lastIndexOf('›') > 0 ? p.path.slice(0, p.path.lastIndexOf('›')).trim() : '';
		return '<div class="qrsi-sp-row"><span class="qrsi-sp-thumb">' + svg('place') + '</span>' +
			'<div class="qrsi-sp-body">' +
				'<a class="qrsi-sp-title" href="' + esc(p.url) + '" target="_blank" rel="noopener">' + hl(p.name, w) + '</a>' +
				'<div class="qrsi-sp-sub">' + (parent ? esc(parent) + ' · ' : '') + plural(st.boxes, 'box', 'boxes') + ' · ' + plural(st.items, 'item', 'items') + '</div>' +
				'<div class="qrsi-sp-actions">' + [link(p.url, 'View page', true), D.canPlaces ? link(D.links.editPlace + p.id, 'Edit place') : '', link(D.links.app + '#/places/' + p.id, 'Open in app', true)].filter(Boolean).join(' | ') + '</div>' +
			'</div></div>';
	}

	/* ---------- Page ---------- */

	function recent() { var r = store('qrsi-admin-recent-searches'); return Array.isArray(r) ? r.slice(0, 8) : []; }
	function remember(q) {
		q = String(q || '').trim();
		if (q.length < 2) { return; }
		store('qrsi-admin-recent-searches', [q].concat(recent().filter(function (x) { return x.toLowerCase() !== q.toLowerCase(); })).slice(0, 8));
	}

	function landing() {
		var tags = {};
		D.boxes.forEach(function (c) { c.items.forEach(function (it) { it.tags.forEach(function (t) { tags[t] = (tags[t] || 0) + 1; }); }); });
		var top = Object.keys(tags).sort(function (a, b) { return tags[b] - tags[a] || a.localeCompare(b); }).slice(0, 24);
		var r = recent();
		var html = '';
		if (!D.boxes.length) {
			return '<div class="qrsi-card qrsi-sp-empty"><h2>Nothing to search yet</h2><p>Add a box and list what’s inside, and it will show up here.</p><a class="button button-primary" href="' + esc(D.links.newBox) + '">Add container</a></div>';
		}
		if (r.length) {
			html += '<div class="qrsi-sp-section"><div class="qrsi-sp-shead"><h2>Recent searches</h2><button type="button" class="button-link" data-forget>Clear</button></div>' +
				'<div class="qrsi-sp-chips">' + r.map(function (x) { return '<button type="button" class="qrsi-sp-chip" data-q="' + esc(x) + '">' + esc(x) + '</button>'; }).join('') + '</div></div>';
		}
		if (top.length) {
			html += '<div class="qrsi-sp-section"><div class="qrsi-sp-shead"><h2>Tags</h2></div><div class="qrsi-sp-chips">' +
				top.map(function (t) { return '<button type="button" class="qrsi-sp-chip" data-q="#' + esc(t) + '">#' + esc(t) + ' <span>' + tags[t] + '</span></button>'; }).join('') + '</div></div>';
		}
		var items = D.boxes.reduce(function (n, c) { return n + c.items.length; }, 0);
		html += '<p class="qrsi-sp-tip">Searching ' + plural(D.boxes.length, 'box', 'boxes') + ', ' + plural(items, 'item', 'items') + ' and ' + plural(D.places.length, 'place', 'places') + '. ' +
			'Type <b>#</b> and a tag, a box number like <b>#12</b>, a serial or barcode number, or the code printed under a QR label.</p>';
		return html;
	}

	function run() {
		var raw = input.value.trim();
		clearBtn.hidden = !raw;
		var res = searchAll(raw);
		var counts = { items: res.items.length, boxes: res.boxes.length, places: res.places.length };
		counts.all = counts.items + counts.boxes + counts.places;
		Array.prototype.forEach.call(document.querySelectorAll('.qrsi-sp-n'), function (n) { n.textContent = raw && counts[n.dataset.n] ? counts[n.dataset.n] : ''; });
		if (!raw) { out.innerHTML = landing(); return; }

		var limit = scope === 'all' ? 8 : 500;
		var order = ['places', 'boxes', 'items'];
		if (scope === 'all') {
			var best = function (k) { return res[k].length ? res[k][0].r : 99; };
			order.sort(function (a, b) { return best(a) - best(b) || (a === 'items' ? -1 : b === 'items' ? 1 : 0); });
		}
		var titles = { items: 'Items', boxes: 'Boxes', places: 'Places' };
		var fns = { items: itemRow, boxes: boxRow, places: placeRow };
		var html = '';
		order.forEach(function (k) {
			if ((scope !== 'all' && scope !== k) || !res[k].length) { return; }
			var rows = res[k];
			html += '<div class="qrsi-sp-section"><div class="qrsi-sp-shead"><h2>' + titles[k] + ' <span>' + rows.length + '</span></h2>' +
				(rows.length > limit ? '<button type="button" class="button-link" data-scope-to="' + k + '">See all ' + rows.length + '</button>' : '') + '</div>' +
				'<div class="qrsi-card qrsi-sp-list">' + rows.slice(0, limit).map(function (h) { return fns[k](h, res.words); }).join('') + '</div>' +
				(scope !== 'all' && rows.length > limit ? '<p class="qrsi-sp-tip">Showing the first ' + limit + '. Add another word to narrow it down.</p>' : '') + '</div>';
		});
		if (!html) {
			var elsewhere = scope !== 'all' && counts.all;
			html = '<div class="qrsi-card qrsi-sp-empty"><h2>No matches</h2><p>' + (elsewhere
				? 'Nothing in ' + titles[scope].toLowerCase() + ' matches “' + esc(raw) + '”, but there ' + (counts.all === 1 ? 'is 1 match' : 'are ' + counts.all + ' matches') + ' elsewhere.'
				: 'Nothing matches “' + esc(raw) + '”. Check the spelling or try fewer words.') + '</p>' +
				(elsewhere ? '<button type="button" class="button" data-scope-to="all">Show all results</button>' : '') + '</div>';
		}
		out.innerHTML = html;
	}

	function syncUrl() {
		try {
			var u = new URL(location.href);
			var q = input.value.trim();
			if (q) { u.searchParams.set('q', q); } else { u.searchParams.delete('q'); }
			if (scope !== 'all') { u.searchParams.set('in', scope); } else { u.searchParams.delete('in'); }
			history.replaceState(null, '', u.toString());
		} catch (e) { /* old browser */ }
	}

	function setScope(s) {
		scope = s;
		Array.prototype.forEach.call(document.querySelectorAll('.qrsi-sp-tabs [data-scope]'), function (b) { b.setAttribute('aria-selected', String(b.dataset.scope === s)); });
		run();
		syncUrl();
	}

	function useQuery(q) {
		input.value = q;
		remember(q);
		run();
		syncUrl();
		input.focus();
	}

	input.addEventListener('input', function () {
		clearTimeout(timer);
		timer = setTimeout(function () { run(); syncUrl(); }, 80);
	});
	input.addEventListener('keydown', function (e) {
		if (e.key === 'Enter') { e.preventDefault(); remember(input.value); }
		if (e.key === 'Escape' && input.value) { e.preventDefault(); useQuery(''); }
	});
	clearBtn.addEventListener('click', function () { useQuery(''); });
	document.querySelector('.qrsi-sp-tabs').addEventListener('click', function (e) {
		var b = e.target.closest('[data-scope]');
		if (b) { setScope(b.dataset.scope); }
	});
	out.addEventListener('click', function (e) {
		var q = e.target.closest('[data-q]');
		if (q) { useQuery(q.dataset.q); return; }
		var s = e.target.closest('[data-scope-to]');
		if (s) { setScope(s.dataset.scopeTo); window.scrollTo(0, 0); return; }
		if (e.target.closest('[data-forget]')) { store('qrsi-admin-recent-searches', []); run(); return; }
		if (e.target.closest('a')) { remember(input.value); }
	});
	// "/" jumps to the search box, like many sites.
	document.addEventListener('keydown', function (e) {
		if (e.key !== '/' || e.ctrlKey || e.metaKey || e.altKey) { return; }
		var t = e.target;
		if (t && (/^(INPUT|TEXTAREA|SELECT)$/.test(t.tagName) || t.isContentEditable)) { return; }
		e.preventDefault();
		input.focus();
		input.select();
	});

	run();
	if (input.value) { input.setSelectionRange(input.value.length, input.value.length); }
})();
