/**
 * SI Storage — phone app.
 * Vanilla JS, no build step. Talks to the plugin's REST API (qrsi/v1) with the WordPress login cookie.
 *
 * Item edits are queued as operations (add / update / delta / remove / checkout / checkin) that name
 * items by id. They apply on screen at once, sync in the background, and wait in the queue while
 * offline — so the app keeps working in a basement or storage unit and edits from several phones merge.
 */
(function () {
	'use strict';

	var C = window.SI_CONFIG;
	var CACHE_KEY = 'si-storage-cache:' + C.api;
	var QUEUE_KEY = 'si-storage-queue:' + C.api;

	/* =====================================================================
	 * Helpers
	 * ================================================================== */

	var ICONS = {
		search: '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
		scan: '<path d="M4 8V6a2 2 0 0 1 2-2h2M16 4h2a2 2 0 0 1 2 2v2M20 16v2a2 2 0 0 1-2 2h-2M8 20H6a2 2 0 0 1-2-2v-2"/><path d="M7 12h10"/>',
		qr: '<rect x="4" y="4" width="6" height="6" rx="1"/><rect x="14" y="4" width="6" height="6" rx="1"/><rect x="4" y="14" width="6" height="6" rx="1"/><path d="M14 14h2v2h-2zM18 18h2v2h-2zM14 18v2M18 14h2"/>',
		box: '<path d="M3.5 7.5 12 3l8.5 4.5v9L12 21l-8.5-4.5z"/><path d="M3.5 7.5 12 12l8.5-4.5M12 12v9"/>',
		plus: '<path d="M12 5v14M5 12h14"/>',
		minus: '<path d="M6 12h12"/>',
		pin: '<path d="M12 21s7-6.2 7-11.5a7 7 0 1 0-14 0C5 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>',
		chevR: '<path d="m9 6 6 6-6 6"/>',
		clock: '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
		palette: '<path d="M12 3a9 9 0 1 0 0 18c1.1 0 1.6-.8 1.6-1.6 0-.9-.7-1.3-.7-2.2 0-.9.7-1.6 1.6-1.6H17a4 4 0 0 0 4-4C21 6.6 17 3 12 3z"/><circle cx="7.5" cy="11" r="1.2"/><circle cx="10" cy="7" r="1.2"/><circle cx="15" cy="7.5" r="1.2"/>',
		sun: '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>',
		moon: '<path d="M20 14.5A8 8 0 0 1 9.5 4a8 8 0 1 0 10.5 10.5z"/>',
		rows: '<path d="M4 6h16M4 12h16M4 18h16"/>',
		arrowUL: '<path d="M17 17 7 7M7 15V7h8"/>',
		chevL: '<path d="m15 5-7 7 7 7"/>',
		more: '<circle cx="5" cy="12" r="1"/><circle cx="12" cy="12" r="1"/><circle cx="19" cy="12" r="1"/>',
		x: '<path d="M6 6l12 12M18 6 6 18"/>',
		edit: '<path d="M4 20h4L19 9a2.8 2.8 0 0 0-4-4L4 16z"/><path d="m13.5 6.5 4 4"/>',
		print: '<path d="M7 9V4h10v5"/><rect x="4" y="9" width="16" height="8" rx="2"/><path d="M7 14h10v6H7z"/>',
		trash: '<path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/>',
		camera: '<path d="M4 8h3l2-3h6l2 3h3v11H4z"/><circle cx="12" cy="13" r="3.5"/>',
		image: '<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="m21 16-5-5-9 9"/>',
		move: '<path d="M4 12h14M13 6l6 6-6 6"/>',
		share: '<path d="M12 4v11M8 8l4-4 4 4"/><path d="M5 13v6h14v-6"/>',
		link: '<path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1"/><path d="M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/>',
		external: '<path d="M14 4h6v6M20 4l-9 9"/><path d="M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/>',
		torch: '<path d="M13 3 5 14h6l-1 7 8-11h-6z"/>',
		refresh: '<path d="M20 11a8 8 0 0 0-14.3-4.9L4 8M4 4v4h4M4 13a8 8 0 0 0 14.3 4.9L20 16M20 20v-4h-4"/>',
		logout: '<path d="M15 4h4v16h-4M10 8l-4 4 4 4M6 12h10"/>',
		report: '<path d="M6 3h8l4 4v14H6z"/><path d="M14 3v4h4M9 12h6M9 16h6"/>',
		swap: '<path d="M7 4v13M4 14l3 3 3-3M17 20V7M14 10l3-3 3 3"/>',
		grid: '<rect x="4" y="4" width="7" height="7" rx="1.5"/><rect x="13" y="4" width="7" height="7" rx="1.5"/><rect x="4" y="13" width="7" height="7" rx="1.5"/><rect x="13" y="13" width="7" height="7" rx="1.5"/>',
		phone: '<rect x="7" y="3" width="10" height="18" rx="2"/><path d="M11 18h2"/>',
		cloudOff: '<path d="M3 3l18 18M8 7.5A6 6 0 0 1 17.6 10 4 4 0 0 1 20 17M17 19H7a5 5 0 0 1-1.6-9.7"/>',
		tag: '<path d="M3 12V4h8l10 10-8 8z"/><circle cx="7.5" cy="8.5" r="1.5"/>',
		keyboard: '<rect x="3" y="6" width="18" height="12" rx="2"/><path d="M7 10h.01M11 10h.01M15 10h.01M7 14h10"/>',
		places: '<path d="M3 21h18M5 21V8l7-5 7 5v13"/><path d="M9 21v-6h6v6"/>',
		chart: '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
		user: '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
		out: '<path d="M14 4h6v16h-6"/><path d="M3 12h11M10 8l4 4-4 4"/>',
		mic: '<rect x="9" y="3" width="6" height="11" rx="3"/><path d="M5 11a7 7 0 0 0 14 0M12 18v3"/>',
		spark: '<path d="M12 3v4M12 17v4M3 12h4M17 12h4M6 6l2.5 2.5M15.5 15.5 18 18M6 18l2.5-2.5M15.5 8.5 18 6"/>',
		truck: '<path d="M3 6h11v10H3zM14 9h4l3 3v4h-7"/><circle cx="7" cy="18" r="2"/><circle cx="17" cy="18" r="2"/>',
		clock: '<circle cx="12" cy="12" r="8"/><path d="M12 8v4l3 2"/>',
		copy: '<rect x="8" y="8" width="12" height="12" rx="2"/><path d="M16 8V5a1 1 0 0 0-1-1H5a1 1 0 0 0-1 1v10a1 1 0 0 0 1 1h3"/>',
		check: '<path d="m5 12 5 5 9-10"/>',
		receipt: '<path d="M6 3h12v18l-3-2-3 2-3-2-3 2z"/><path d="M9 8h6M9 12h6"/>',
		barcode: '<path d="M4 5v14M7 5v14M10 5v14M14 5v14M16 5v14M20 5v14"/>',
		lock: '<rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/>',
		folder: '<path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>',
		checkSq: '<rect x="4" y="4" width="16" height="16" rx="4"/><path d="m8 12 3 3 5-6"/>',
		star: '<path d="m12 4 2.4 4.9 5.4.8-3.9 3.8.9 5.4L12 16.4l-4.8 2.5.9-5.4-3.9-3.8 5.4-.8z"/>',
		help: '<circle cx="12" cy="12" r="9"/><path d="M9.5 9.5a2.5 2.5 0 1 1 3.5 2.3c-.7.3-1 .9-1 1.6v.6M12 17h.01"/>',
		textsize: '<path d="M3 19 8.5 5l5.5 14M5 14h7M15 19l3-7.5 3 7.5M16 17h4"/>'
	};

	function icon(name, cls) {
		return '<svg class="i ' + (cls || '') + '" viewBox="0 0 24 24" aria-hidden="true">' + ICONS[name] + '</svg>';
	}
	// The app icon: Recital Show Player's tile and spike-tape strips, with a QR corner for SI Storage.
	function logo() {
		return '<svg viewBox="0 0 512 512" aria-hidden="true"><rect x="16" y="16" width="480" height="480" rx="100" fill="#1A1F33"/><radialGradient id="glow-storage"><stop offset="0" stop-color="#F07B24" stop-opacity=".55"/><stop offset="1" stop-color="#F07B24" stop-opacity="0"/></radialGradient><circle cx="392" cy="138" r="92" fill="url(#glow-storage)"/><g transform="rotate(-5 256 256)"><rect x="92" y="142" width="248" height="58" rx="9" fill="#F07B24"/><rect x="158" y="232" width="262" height="58" rx="9" fill="#F4C200"/><rect x="110" y="322" width="246" height="58" rx="9" fill="#1BA8BC"/></g><rect x="352" y="98" width="80" height="80" rx="14" fill="#F2F3F8"/><rect x="368" y="114" width="48" height="48" rx="6" fill="#1A1F33"/><rect x="379" y="125" width="26" height="26" rx="4" fill="#F2F3F8"/></svg>';
	}
	function esc(s) {
		return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
		});
	}
	function fold(s) { return String(s || '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, ''); }
	function highlight(text, q) {
		text = String(text || '');
		if (!q || typeof q !== 'string') { return esc(text); }
		var i = text.toLowerCase().indexOf(q.toLowerCase());
		if (i < 0) { return esc(text); }
		return esc(text.slice(0, i)) + '<mark>' + esc(text.slice(i, i + q.length)) + '</mark>' + esc(text.slice(i + q.length));
	}
	function plural(n, one, many) { return n + ' ' + (n === 1 ? one : many); }
	function $(sel, root) { return (root || document).querySelector(sel); }
	function $$(sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); }
	function isStandalone() { return window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true; }
	/**
	 * True only when this window was opened from SI Storage's own Home-screen icon. Its start
	 * address carries ?source=homescreen. If another web app from the same site is installed and
	 * covers the whole site, Android can open SI Storage inside that app's window, which also
	 * counts as "standalone" even though SI Storage itself isn't installed.
	 */
	function isOwnApp() {
		if (window.navigator.standalone === true) { return true; } // iPhone: each Home Screen icon gets its own window.
		if (!isStandalone()) { return false; }
		try { return sessionStorage.getItem('si-own-launch') === '1'; } catch (e) { return false; }
	}
	/**
	 * Whether to treat SI Storage as installed. Chrome's own answers win: it only offers its install
	 * pop-up (beforeinstallprompt) when the app is NOT installed, and on Android it can say directly
	 * whether this exact app is installed (getInstalledRelatedApps).
	 */
	function isInstalled() {
		if (S.installPrompt || S.notInstalled) { return false; }
		return isOwnApp();
	}
	function checkInstalledWithChrome() {
		if (!isAndroid() || !navigator.getInstalledRelatedApps) { return; }
		navigator.getInstalledRelatedApps().then(function (list) {
			var mine = (list || []).some(function (a) { return a.platform === 'webapp'; });
			if (!mine) { S.notInstalled = true; updateBanners(); }
		}).catch(function () {});
	}
	/** Running in an installed app's window that isn't SI Storage's own. */
	function inOtherApp() { return isStandalone() && !isOwnApp(); }
	function markLaunch() {
		var m = /([?&])source=homescreen(&|$)/.exec(location.search);
		if (!m) { return; }
		try { sessionStorage.setItem('si-own-launch', '1'); } catch (e) { /* private mode */ }
		var q = location.search.replace(/([?&])source=homescreen(&|$)/, function (all, a, b) { return b ? a : ''; }).replace(/[?&]$/, '');
		try { history.replaceState(history.state, '', location.pathname + q + location.hash); } catch (e) { /* ignore */ }
	}
	function isAndroid() { return /android/i.test(navigator.userAgent); }
	function isIOS() { return /iphone|ipad|ipod/i.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1); }
	function store(key, value) {
		try {
			if (value === undefined) { return JSON.parse(localStorage.getItem(key)); }
			localStorage.setItem(key, JSON.stringify(value));
		} catch (e) { return null; }
	}
	function formatCode(code) { return String(code || '').toUpperCase().replace(/(.{5})(?=.)/g, '$1 '); }
	function newId() {
		var a = new Uint8Array(5);
		window.crypto.getRandomValues(a);
		return Array.prototype.map.call(a, function (b) { return ('0' + b.toString(16)).slice(-2); }).join('');
	}
	function clone(o) { return JSON.parse(JSON.stringify(o)); }
	function money(n) {
		var cur = (S.settings && S.settings.currency) || '$';
		return cur + Number(n || 0).toLocaleString(undefined, { minimumFractionDigits: n % 1 ? 2 : 0, maximumFractionDigits: 2 });
	}
	function ago(ts) {
		var s = Math.max(1, Math.round(Date.now() / 1000 - ts));
		if (s < 60) { return 'just now'; }
		if (s < 3600) { return Math.round(s / 60) + ' min ago'; }
		if (s < 86400) { return Math.round(s / 3600) + ' h ago'; }
		if (s < 86400 * 30) { return plural(Math.round(s / 86400), 'day', 'days') + ' ago'; }
		return new Date(ts * 1000).toLocaleDateString();
	}

	/* ---------------------------------------------------------------------
	 * Item model (mirrors QRSI_Items in PHP)
	 * ------------------------------------------------------------------ */

	var ITEM_FIELDS = ['name', 'qty', 'notes', 'photo_id', 'tags', 'value', 'serial', 'receipt_id', 'min_qty', 'barcode', 'gallery'];

	function cleanTags(t) {
		var list = Array.isArray(t) ? t : String(t || '').split(/[,;]+/);
		var out = [];
		list.forEach(function (x) {
			x = String(x).trim().replace(/^#+/, '').replace(/\s+/g, ' ').trim().toLowerCase();
			if (x && out.indexOf(x) < 0) { out.push(x.slice(0, 40)); }
		});
		return out.slice(0, 12);
	}
	function cleanValue(v) {
		v = String(v == null ? '' : v).replace(/[^0-9.,]/g, '');
		if (!v) { return ''; }
		v = /,\d{1,2}$/.test(v) ? v.replace(/\./g, '').replace(',', '.') : v.replace(/,/g, '');
		var n = parseFloat(v);
		return isNaN(n) ? '' : String(Math.round(n * 100) / 100);
	}
	function qtyNum(q) {
		q = String(q == null ? '' : q).trim();
		if (q === '') { return 1; }
		return /^\d+$/.test(q) ? parseInt(q, 10) : null;
	}
	function isLow(it) {
		if (it.min_qty === '' || it.min_qty == null) { return false; }
		var n = qtyNum(it.qty);
		return n !== null && n < parseInt(it.min_qty, 10);
	}
	function normItem(i) {
		return {
			id: i.id || newId(),
			name: String(i.name || '').trim(),
			qty: String(i.qty == null ? '' : i.qty).trim(),
			notes: String(i.notes || '').trim(),
			photo_id: i.photo_id || 0,
			tags: cleanTags(i.tags || []),
			value: cleanValue(i.value),
			serial: String(i.serial || '').trim(),
			receipt_id: i.receipt_id || 0,
			min_qty: /^\d+$/.test(String(i.min_qty || '').trim()) ? String(i.min_qty).trim() : '',
			barcode: String(i.barcode || '').replace(/[^0-9A-Za-z-]/g, '').slice(0, 32),
			gallery: (i.gallery || []).map(Number).filter(Boolean).slice(0, 12),
			photos: i.photos || [],
			out: i.out || null,
			thumb: i.thumb || '',
			photo: i.photo || '',
			receipt: i.receipt || ''
		};
	}
	function itemValue(it) {
		if (it.value === '') { return 0; }
		var n = qtyNum(it.qty);
		return parseFloat(it.value) * (n === null ? 1 : n);
	}
	function containerValue(c) { return c.items.reduce(function (t, it) { return t + itemValue(it); }, 0); }
	function matchKey(name) {
		return fold(name).replace(/[^\p{L}\p{N}]+/gu, ' ').trim().split(/\s+/).filter(function (w) {
			return w && ['a', 'an', 'the', 'of', 'and'].indexOf(w) < 0;
		}).map(function (w) {
			if (w.length > 3 && w.slice(-2) !== 'ss') { w = w.replace(/ies$/, 'y').replace(/([^s])s$/, '$1'); }
			return w;
		}).join(' ');
	}

	/** Apply operations to an item list (local, optimistic copy of the server's logic). */
	function applyOps(items, ops) {
		items = items.map(function (i) { return Object.assign({}, i); });
		ops.forEach(function (op) {
			var i = -1;
			for (var k = 0; k < items.length; k++) { if (items[k].id === op.id) { i = k; break; } }
			switch (op.op) {
				case 'add':
					if (items.some(function (x) { return x.id === op.item.id; })) { break; }
					var at = op.index == null ? items.length : Math.max(0, Math.min(items.length, op.index));
					items.splice(at, 0, normItem(op.item));
					break;
				case 'update':
					if (i < 0) { break; }
					ITEM_FIELDS.concat(['thumb', 'photo', 'receipt', 'photos']).forEach(function (f) {
						if (op.fields[f] !== undefined) { items[i][f] = op.fields[f]; }
					});
					items[i] = Object.assign(normItem(items[i]), { id: items[i].id, out: items[i].out });
					break;
				case 'delta':
					if (i < 0) { break; }
					var n = qtyNum(items[i].qty);
					if (n !== null) { items[i].qty = String(Math.max(0, n + op.by)); }
					break;
				case 'remove':
					if (i >= 0) { items.splice(i, 1); }
					break;
				case 'checkout':
					if (i >= 0) { items[i].out = { by: op.by || C.user.name, at: Math.round(Date.now() / 1000), note: op.note || '' }; }
					break;
				case 'checkin':
					if (i >= 0) { items[i].out = null; }
					break;
			}
		});
		items.forEach(function (it) { it.low = isLow(it); });
		return items;
	}

	/* =====================================================================
	 * API
	 * ================================================================== */

	var nonce = C.nonce;

	function apiUrl(path, params) {
		var u = new URL(C.api, location.href);
		if (u.searchParams.has('rest_route')) {
			u.searchParams.set('rest_route', u.searchParams.get('rest_route') + path);
		} else {
			u.pathname += path;
		}
		Object.keys(params || {}).forEach(function (k) { u.searchParams.set(k, params[k]); });
		return u.toString();
	}

	function refreshNonce() {
		return fetch(C.ajaxUrl + '?action=qrsi_app_nonce', { credentials: 'same-origin' }).then(function (res) {
			if (res.status === 401) {
				location.href = C.appUrl; // The app page sends logged-out visitors to the login screen.
				throw new Error('Signed out');
			}
			return res.json();
		}).then(function (d) { nonce = d.data.nonce; });
	}

	function request(method, url, body, opts, retried) {
		opts = opts || {};
		var headers = { 'X-WP-Nonce': nonce, Accept: 'application/json' };
		var init = { method: method, credentials: 'same-origin', headers: headers };
		if (body instanceof Blob) {
			headers['Content-Type'] = body.type || 'image/jpeg';
			headers['Content-Disposition'] = 'attachment; filename="' + (opts.filename || 'photo.jpg') + '"';
			init.body = body;
		} else if (body) {
			headers['Content-Type'] = 'application/json';
			init.body = JSON.stringify(body);
		}
		return fetch(url, init).then(function (res) {
			return res.json().catch(function () { return {}; }).then(function (data) {
				if (res.ok) { return data; }
				if (!retried && (res.status === 401 || (res.status === 403 && data.code === 'rest_cookie_invalid_nonce'))) {
					return refreshNonce().then(function () { return request(method, url, body, opts, true); });
				}
				var err = new Error(data.message || 'Something went wrong. Please try again.');
				err.status = res.status;
				err.code = data.code;
				err.data = data.data;
				throw err;
			});
		}, function () {
			var err = new Error('You’re offline. Check your connection and try again.');
			err.offline = true;
			throw err;
		});
	}

	/* =====================================================================
	 * State, sync and the operation queue
	 * ================================================================== */

	var S = {
		list: [],
		byId: {},
		server: {},    // Last copy of each container received from the server.
		places: [],
		settings: { currency: '$', moving: { active: false, name: '' }, ai: false },
		loaded: false,
		offline: !navigator.onLine,
		query: '',
		place: 0,
		collections: [],
		collection: '',   // '' = everything, 'private', or a collection id.
		selecting: false,
		selected: {},
		lastSync: 0,
		installPrompt: null
	};
	var queue = store(QUEUE_KEY) || {}; // Container id -> pending operations.
	var flushing = {};

	function byTitle(a, b) { return a.title.localeCompare(b.title, undefined, { numeric: true, sensitivity: 'base' }); }

	function pendingCount() {
		return Object.keys(queue).reduce(function (n, id) { return n + queue[id].length; }, 0);
	}

	/** The on-screen copy: the server's copy with any not-yet-synced operations applied. */
	function view(serverCopy) {
		var c = clone(serverCopy);
		c.items = applyOps(c.items, queue[c.id] || []);
		c.value = containerValue(c);
		return c;
	}

	function setServer(list) {
		S.server = {};
		list.forEach(function (c) { S.server[c.id] = c; });
		rebuild();
	}
	function upsertServer(c) {
		S.server[c.id] = c;
		rebuild();
	}
	function removeContainer(id) {
		delete S.server[id];
		delete queue[id];
		saveQueue();
		rebuild();
	}
	function rebuild() {
		S.list = Object.keys(S.server).map(function (id) { return view(S.server[id]); }).sort(byTitle);
		S.byId = {};
		S.list.forEach(function (c) { S.byId[c.id] = c; });
		store(CACHE_KEY, { t: Date.now(), containers: Object.keys(S.server).map(function (k) { return S.server[k]; }), places: S.places, collections: S.collections, settings: S.settings });
	}
	function saveQueue() { store(QUEUE_KEY, queue); }

	function sync(silent) {
		return flushAll().then(function () {
			return request('GET', apiUrl('bootstrap'));
		}).then(function (data) {
			S.places = data.places || [];
			S.collections = data.collections || [];
			S.settings = data.settings || S.settings;
			if (S.settings.version && S.settings.version !== C.version) { updateApp(S.settings.version); }
			setServer(data.containers || []);
			S.loaded = true;
			S.lastSync = Date.now();
			setOffline(false);
			refreshView();
		}).catch(function (err) {
			if (window.console) { console.warn('SI Storage: sync failed', err); }
			if (err.offline) { setOffline(true); } else if (!silent) { toast(err.message, { error: true }); }
		});
	}

	/**
	 * The server has a newer plugin than this copy of the app (a cache served old code).
	 * Clear the app's caches and reload once; if that doesn't help, say so instead of looping.
	 */
	function updateApp(serverVersion) {
		var key = 'si-update-tried-' + serverVersion;
		var tried = false;
		try { tried = !!sessionStorage.getItem(key); sessionStorage.setItem(key, '1'); } catch (e) { tried = true; }
		if (tried) {
			toast('A newer version (' + serverVersion + ') is on the site, but this phone is still getting the old one. Clear your site’s page cache, then reopen the app.', { error: true });
			return;
		}
		var clear = window.caches ? caches.keys().then(function (keys) {
			return Promise.all(keys.filter(function (k) { return k.indexOf('si-storage-') === 0 && k !== 'si-storage-media'; }).map(function (k) { return caches.delete(k); }));
		}) : Promise.resolve();
		var unreg = navigator.serviceWorker ? navigator.serviceWorker.getRegistrations().then(function (regs) {
			return Promise.all(regs.map(function (r) { return r.update().catch(function () {}); }));
		}) : Promise.resolve();
		Promise.all([clear, unreg]).catch(function () {}).then(function () {
			var u = new URL(location.href);
			u.searchParams.set('v', serverVersion); // A new address skips any cached copy of the page.
			location.replace(u.toString());
		});
	}

	/** Queue item operations for a container, show them at once, and sync. */
	function queueOps(id, ops, debounce) {
		queue[id] = (queue[id] || []).concat(ops);
		saveQueue();
		rebuild();
		renderItemsIfShown(id);
		updateBanners();
		clearTimeout(flushing['t' + id]);
		if (debounce) {
			flushing['t' + id] = setTimeout(function () { flush(id); }, 700);
		} else {
			flush(id);
		}
	}

	/** Send a container's queued operations. Safe to call repeatedly; one request at a time. */
	function flush(id) {
		if (flushing[id]) { return flushing[id]; }
		if (!queue[id] || !queue[id].length || S.offline) { return Promise.resolve(); }
		var sending = queue[id].slice();
		flushing[id] = request('POST', apiUrl('containers/' + id + '/ops'), { ops: sending.map(stripLocal) }).then(function (res) {
			dropSent(id, sending.length);
			upsertServer(res.container);
			renderItemsIfShown(id);
		}, function (err) {
			if (err.offline) {
				setOffline(true);
			} else {
				// The server refused these changes (e.g. the box was deleted): drop them.
				dropSent(id, sending.length);
				toast(err.message, { error: true });
				sync(true);
			}
		}).then(function () {
			delete flushing[id];
			updateBanners();
			if (queue[id] && queue[id].length && !S.offline) { return flush(id); }
		});
		return flushing[id];
	}
	function dropSent(id, n) {
		queue[id] = (queue[id] || []).slice(n);
		if (!queue[id].length) { delete queue[id]; }
		saveQueue();
	}

	function flushAll() {
		return Promise.all(Object.keys(queue).map(function (id) { return flush(id); }));
	}

	/** Local-only hints (photo URLs) aren't sent to the server. */
	function stripLocal(op) {
		var o = clone(op);
		['item', 'fields'].forEach(function (k) {
			if (o[k]) { delete o[k].thumb; delete o[k].photo; delete o[k].receipt; delete o[k].photos; }
		});
		return o;
	}

	function requireOnline() {
		if (S.offline) {
			toast('You’re offline — this needs a connection. Item changes still work and sync later.', { error: true });
			return false;
		}
		return true;
	}

	/** Box details (name, place, notes, photo, moving status) — online only. */
	function saveContainer(id, patch) {
		if (!requireOnline()) { return Promise.reject(new Error('offline')); }
		return request('POST', apiUrl('containers/' + id), patch).then(function (fresh) {
			upsertServer(fresh);
			return fresh;
		}, function (err) {
			toast(err.message, { error: true });
			throw err;
		});
	}

	function placeById(id) {
		for (var i = 0; i < S.places.length; i++) { if (S.places[i].id === id) { return S.places[i]; } }
		return null;
	}
	function placeAndBelow(id) {
		var ids = [id];
		var grow = true;
		while (grow) {
			grow = false;
			S.places.forEach(function (p) {
				if (ids.indexOf(p.parent) >= 0 && ids.indexOf(p.id) < 0) { ids.push(p.id); grow = true; }
			});
		}
		return ids;
	}

	/* =====================================================================
	 * Shell, router and chrome
	 * ================================================================== */

	var $view, $tabs, $toasts;

	function mountShell() {
		document.getElementById('app').innerHTML =
			'<div class="statusbar"></div>' +
			'<main id="view" class="view"></main>' +
			'<nav class="tabbar" aria-label="Main">' +
				'<a class="tab" href="#/" data-tab="home">' + icon('grid') + '<span>Boxes</span></a>' +
				'<a class="tab" href="#/places" data-tab="places">' + icon('places') + '<span>Places</span></a>' +
				'<a class="tab tab-scan" href="#/scan" data-tab="scan"><span class="scan-disc">' + icon('scan') + '</span><span>Scan</span></a>' +
				'<a class="tab" href="#/insights" data-tab="insights">' + icon('chart') + '<span>Insights</span></a>' +
				'<button class="tab" type="button" data-action="account" data-tab="account">' + icon('user') + '<span>Account</span></button>' +
			'</nav>' +
			'<div class="toast-host" role="status"></div>';
		$view = document.getElementById('view');
		$tabs = $('.tabbar');
		$toasts = $('.toast-host');
	}

	function parseHash() {
		var h = location.hash.replace(/^#/, '') || '/';
		var parts = h.split('?');
		return { path: parts[0], params: new URLSearchParams(parts[1] || '') };
	}
	function go(hash, replace) {
		if (replace) {
			history.replaceState(null, '', '#' + hash);
			onRoute();
		} else {
			location.hash = hash;
		}
	}
	function onRoute() {
		closeSheets(true);
		stopScanner();
		stopVoice();
		if (parseHash().path !== '/') { S.selecting = false; S.selected = {}; }
		window.scrollTo(0, 0);
		S.routeCount = (S.routeCount || 0) + 1;
		render();
		$view.classList.remove('view-enter');
		void $view.offsetWidth;
		$view.classList.add('view-enter');
	}

	function render() {
		var r = parseHash();
		var m;
		var tab = 'home';
		$view.classList.remove('has-composer');
		$view.dataset.container = '';

		if (r.path === '/scan') {
			tab = 'scan';
			renderScanner(r.params.get('for'));
		} else if ((m = r.path.match(/^\/c\/(\d+)/))) {
			renderContainer(parseInt(m[1], 10), r.params);
		} else if (r.path === '/places') {
			tab = 'places';
			renderPlaces(0);
		} else if ((m = r.path.match(/^\/places\/(\d+)/))) {
			tab = 'places';
			renderPlaces(parseInt(m[1], 10));
		} else if (r.path === '/insights') {
			tab = 'insights';
			renderInsights();
		} else if (r.path === '/moving') {
			renderMoving();
		} else if (r.path === '/search') {
			tab = 'search';
			renderSearch(r.params);
		} else if ((m = r.path.match(/^\/claim\/([a-z0-9]+)/))) {
			go('/', true);
			openClaim(m[1]);
			return;
		} else if (r.path === '/new') {
			go('/', true);
			openNewContainer();
			return;
		} else {
			renderHome();
		}
		$$('.tab', $tabs).forEach(function (t) {
			if (t.dataset.tab === tab) { t.setAttribute('aria-current', 'page'); } else { t.removeAttribute('aria-current'); }
		});
		placeInstallSlot();
	}

	/** Redraw after background data changes without stealing focus from whatever the user is typing in. */
	function refreshView() {
		if (sheetStack.length || $('#scanner')) { return; }
		if ($('#sp-results')) { runSearch(); return; }
		var typing = document.activeElement && /^(INPUT|TEXTAREA|SELECT)$/.test(document.activeElement.tagName);
		var c = currentContainer();
		if (typing && $('#results')) {
			renderResults();
		} else if (typing && c) {
			renderItems(c);
		} else {
			render();
		}
	}

	function topbar(title, opts) {
		opts = opts || {};
		return '<div class="topbar"><div class="wrap">' +
			'<button class="back-btn" type="button" data-action="back" data-to="' + esc(opts.back || '/') + '">' + icon('chevL') + '<span>' + esc(opts.backLabel || 'Boxes') + '</span></button>' +
			'<span class="topbar-title">' + esc(title) + '</span>' +
			(opts.menu ? '<button class="icon-btn" type="button" data-action="' + esc(opts.menu) + '" aria-label="More actions">' + icon('more') + '</button>' : '<span style="width:40px"></span>') +
		'</div></div>';
	}

	/* =====================================================================
	 * Home: search + boxes
	 * ================================================================== */

	function totals() {
		var items = 0;
		var value = 0;
		S.list.forEach(function (c) { items += c.items.length; value += c.value || 0; });
		return { items: items, value: value };
	}

	function renderHome() {
		var t = totals();
		var tops = S.places.filter(function (p) { return p.depth === 0; });

		$view.innerHTML =
			'<header class="masthead"><div class="wrap">' +
				'<div class="hh-bar">' +
					'<div class="brand"><span class="brand-mark">' + logo() + '</span>' +
					'<span class="brand-text"><span class="brand-name">SI Storage</span><span class="brand-site">' + esc(C.siteName) + '</span></span></div>' +
					'<button class="mast-btn install-btn" type="button" data-action="install"' + (isInstalled() ? ' hidden' : '') + '>' + icon('phone', 'i-sm') + '<span>Install</span></button>' +
					'<a class="mast-btn" href="#/search" aria-label="Search everything">' + icon('search') + '</a>' +
					(C.caps.use ? '<button class="mast-btn" type="button" data-action="new-container" aria-label="New box">' + icon('plus') + '</button>' : '') +
				'</div>' +
				'<h1>Boxes</h1>' +
				'<div class="stats">' +
				'<div class="stat"><b>' + S.list.length + '</b><span>Boxes</span></div>' +
				'<div class="stat"><b>' + t.items + '</b><span>Items</span></div>' +
				(t.value ? '<div class="stat"><b>' + esc(money(Math.round(t.value))) + '</b><span>Value</span></div>' : '<div class="stat"><b>' + S.places.length + '</b><span>Places</span></div>') +
				'</div>' +
			'</div></header>' +
			'<div class="wrap">' +
				'<div class="search-bar">' +
					'<div class="search-field">' + icon('search', 'i-sm') +
						'<input type="search" id="q" placeholder="Search items, boxes or #tags" autocomplete="off" enterkeyhint="search" value="' + esc(S.query) + '" aria-label="Search">' +
						'<button class="icon-btn clear" type="button" data-action="clear-search" aria-label="Clear search"' + (S.query ? '' : ' hidden') + '>' + icon('x', 'i-sm') + '</button>' +
					'</div>' +
					filterRow(tops) +
				'</div>' +
				'<div id="banners">' + bannersHtml() + '</div>' +
				'<div id="results"></div>' +
			'</div>' +
			'<div class="bulkbar" id="bulkbar" hidden></div>';
		renderResults();
	}

	/** Place and collection chips, side by side in one sideways-scrolling row. */
	function filterRow(tops) {
		var places = tops.length > 1 ? '<div class="chips" role="group" aria-label="Filter by place">' +
			'<button class="chip" type="button" data-place="0" aria-pressed="' + (!S.place) + '">All</button>' +
			tops.map(function (p) { return '<button class="chip" type="button" data-place="' + p.id + '" aria-pressed="' + (S.place === p.id) + '">' + esc(p.name) + '</button>'; }).join('') +
			'</div>' : '';
		var cols = collectionChips();
		return places || cols ? '<div class="filter-scroll">' + places + cols + '</div>' : '';
	}

	function collectionChips() {
		var hasPrivate = S.list.some(function (c) { return c.private; });
		if (!S.collections.length && !hasPrivate) { return ''; }
		var chip = function (val, label, ic) {
			return '<button class="chip" type="button" data-collection="' + esc(val) + '" aria-pressed="' + (String(S.collection) === String(val)) + '">' + (ic ? icon(ic, 'i-sm') + ' ' : '') + esc(label) + '</button>';
		};
		return '<div class="chips" role="group" aria-label="Filter by collection">' + chip('', 'Everything', 'folder') +
			(hasPrivate ? chip('private', 'Private', 'lock') : '') +
			S.collections.map(function (col) { return chip(col.id, col.name, col.restricted ? 'lock' : ''); }).join('') + '</div>';
	}

	function inCollection(c) {
		if (!S.collection) { return true; }
		if (S.collection === 'private') { return c.private; }
		return String(c.collection_id) === String(S.collection);
	}

	function renderBulkbar() {
		var bar = $('#bulkbar');
		if (!bar) { return; }
		var n = Object.keys(S.selected).length;
		bar.hidden = !S.selecting;
		if (!S.selecting) { return; }
		bar.innerHTML = '<div class="wrap"><span class="bulk-count">' + plural(n, 'box', 'boxes') + ' selected</span>' +
			'<div class="bulk-actions">' +
				'<button type="button" data-action="bulk" data-op="place"' + (n ? '' : ' disabled') + '>' + icon('places', 'i-sm') + '<span>Place</span></button>' +
				'<button type="button" data-action="bulk" data-op="collection"' + (n ? '' : ' disabled') + '>' + icon('folder', 'i-sm') + '<span>Collection</span></button>' +
				'<button type="button" data-action="bulk" data-op="privacy"' + (n ? '' : ' disabled') + '>' + icon('lock', 'i-sm') + '<span>Privacy</span></button>' +
				'<button type="button" data-action="bulk" data-op="print"' + (n ? '' : ' disabled') + '>' + icon('print', 'i-sm') + '<span>Labels</span></button>' +
				'<button type="button" data-action="bulk" data-op="more"' + (n ? '' : ' disabled') + '>' + icon('more', 'i-sm') + '<span>More</span></button>' +
			'</div></div>';
	}

	function bannersHtml() {
		var html = '';
		var pending = pendingCount();
		if (S.offline) {
			html += '<div class="banner offline">' + icon('cloudOff', 'i-sm') + '<span class="grow">Offline — showing your last synced copy.' +
				(pending ? ' <b>' + plural(pending, 'change', 'changes') + '</b> will sync when you’re back online.' : ' Item changes are saved and sync later.') + '</span></div>';
		} else if (pending) {
			html += '<div class="banner syncing">' + icon('refresh', 'i-sm') + '<span class="grow">Syncing ' + plural(pending, 'change', 'changes') + '…</span></div>';
		}
		if (S.settings.moving && S.settings.moving.active) {
			var done = S.list.filter(function (c) { return c.move_status === 'unloaded'; }).length;
			html += '<a class="banner moving" href="#/moving">' + icon('truck', 'i-sm') + '<span class="grow"><b>' + esc(S.settings.moving.name || 'Moving mode') + '</b><br><span>' + done + ' of ' + S.list.length + ' boxes unloaded</span></span>' + icon('chevR', 'i-sm') + '</a>';
		}
		html += installBannerHtml();
		return html;
	}
	function updateBanners() {
		var b = $('#banners');
		if (b) { b.innerHTML = bannersHtml(); }
		var slot = $('#install-slot');
		if (slot) { slot.innerHTML = installBannerHtml(); }
		var mb = $('.mast-btn.install-btn');
		if (mb) { mb.hidden = isInstalled(); }
	}

	function installDismissed() {
		var d = store('si-install-dismissed');
		return !!d && Date.now() - d < 14 * 86400000;
	}

	/** "Install the app" banner. Hidden once installed; a dismissed banner returns after two weeks. */
	function installBannerHtml() {
		if (isInstalled() || installDismissed()) { return ''; }
		var x = '<button class="icon-btn x" type="button" data-action="dismiss-install" aria-label="Dismiss">' + icon('x', 'i-sm') + '</button>';
		var title;
		var how;
		if (inOtherApp()) {
			return '<div class="banner install">' + icon('phone', 'i-sm') + '<span class="grow"><b>SI Storage isn’t installed yet</b><br><span class="muted">You’re seeing it inside another app from this website.</span></span>' +
				'<button class="btn btn-primary btn-sm" type="button" data-action="install">Install</button>' + x + '</div>';
		}
		if (S.installPrompt) {
			return '<div class="banner install">' + icon('phone', 'i-sm') + '<span class="grow"><b>Install SI Storage</b><br><span class="muted">Open it from your home screen like any app.</span></span>' +
				'<button class="btn btn-primary btn-sm" type="button" data-action="install">Install</button>' + x + '</div>';
		}
		if (isIOS()) {
			title = 'Add to your Home Screen';
			how = 'Tap ' + icon('share', 'i-sm') + ' Share, then “Add to Home Screen”.';
		} else if (isAndroid()) {
			// Chrome only offers its own prompt after some use (and never again once dismissed).
			title = 'Install SI Storage';
			how = 'Tap ⋮ in Chrome, then “Install app” or “Add to Home screen”.';
		} else {
			title = 'Install SI Storage on this computer';
			how = 'In Chrome or Edge, click the install icon at the right of the address bar.';
		}
		return '<div class="banner install">' + icon('phone', 'i-sm') + '<span class="grow"><b>' + title + '</b><br><span class="muted">' + how + '</span></span>' +
			'<button class="btn btn-secondary btn-sm" type="button" data-action="install">How</button>' + x + '</div>';
	}

	/** Put the install banner at the top of screens other than Boxes (which shows it with its other banners). */
	function placeInstallSlot() {
		if ($('#scanner') || $('#banners')) { return; }
		var host = $('.page-head + .wrap, .topbar + .wrap', $view);
		if (!host || $('#install-slot', host)) { return; }
		var slot = document.createElement('div');
		slot.id = 'install-slot';
		slot.innerHTML = installBannerHtml();
		host.insertBefore(slot, host.firstChild);
	}

	function renderResults() {
		var $r = document.getElementById('results');
		if (!$r) { return; }
		var raw = S.query.trim();
		var tagOnly = raw.charAt(0) === '#';
		var q = tagOnly ? raw.slice(1).trim() : raw;
		var fq = fold(q);
		var allowed = S.place ? placeAndBelow(S.place) : null;
		var pool = S.list.filter(function (c) { return (!allowed || allowed.indexOf(c.location_id) >= 0) && inCollection(c); });
		renderBulkbar();

		if (!S.list.length && S.offline) {
			$r.innerHTML = emptyState('cloudOff', 'You’re offline', 'Connect once to load your boxes. After that they’re available offline too.');
			return;
		}
		if (!S.loaded && !S.list.length) {
			$r.innerHTML = '<div class="section-head"><h2>Boxes</h2></div><div class="list">' + [0, 1, 2, 3].map(function () {
					return '<div class="row"><div class="thumb skel"></div><div class="row-body"><div class="skel" style="height:14px;width:55%"></div><div class="skel" style="height:11px;width:35%;margin-top:8px"></div></div></div>';
				}).join('') + '</div>';
			return;
		}
		if (!S.list.length) {
			$r.innerHTML = emptyState('box', 'No boxes yet', 'Create a box, list what’s inside, then print its QR label.',
				'<button class="btn btn-primary" type="button" data-action="new-container">' + icon('plus', 'i-sm') + ' New box</button>');
			return;
		}
		if (!q) {
			$r.innerHTML = '<div class="section-head"><h2>' + (S.place ? esc((placeById(S.place) || {}).name || '') : 'All boxes') + ' <span class="meta">' + pool.length + '</span></h2>' +
				(C.caps.use && pool.length ? '<button class="btn btn-ghost btn-sm" type="button" data-action="select-toggle">' + (S.selecting ? 'Done' : 'Select') + '</button>' : '') + '</div>' +
				(S.selecting ? '<div class="select-all"><button class="btn btn-ghost btn-sm" type="button" data-action="select-all">Select all ' + pool.length + '</button></div>' : '') +
				'<div class="list' + (S.selecting ? ' selecting' : ' box-list') + '">' + pool.map(function (c) { return S.selecting ? selectRow(c) : containerRow(c); }).join('') + '</div>';
			return;
		}

		var itemHits = [];
		var boxHits = [];
		pool.forEach(function (c) {
			c.items.forEach(function (it) {
				var hit = tagOnly ? it.tags.some(function (t) { return fold(t).indexOf(fq) === 0; })
					: fold(it.name + ' ' + it.notes + ' ' + it.tags.join(' ') + ' ' + it.serial).indexOf(fq) >= 0;
				if (hit) { itemHits.push({ c: c, it: it }); }
			});
			if (!tagOnly && fold(c.title + ' ' + c.location + ' ' + c.description + ' #' + c.number).indexOf(fq) >= 0) { boxHits.push(c); }
		});
		if (!itemHits.length && !boxHits.length) {
			$r.innerHTML = emptyState('search', 'No matches', 'Nothing matches “' + esc(raw) + '”' + (S.place ? ' in this place' : '') + '.');
			return;
		}
		var html = '';
		if (itemHits.length) {
			html += '<div class="section-head"><h2>Items</h2><span class="meta">' + itemHits.length + '</span></div><div class="list">' +
				itemHits.slice(0, 150).map(function (h) {
					return '<a class="row" href="#/c/' + h.c.id + '?item=' + esc(h.it.id) + '">' + itemThumb(h.it) +
						'<span class="row-body"><span class="row-title">' + highlight(h.it.name, q) + itemBadges(h.it) + '</span>' +
						'<span class="row-sub">' + icon('box', 'i-sm') + '<span>' + esc(h.c.title) + (h.c.location ? ' · ' + esc(h.c.location) : '') + '</span></span></span>' +
						'<span class="row-end">' + (h.it.qty !== '' ? '<span class="count-pill">×' + esc(h.it.qty) + '</span>' : '') + icon('chevR', 'i-sm chev') + '</span></a>';
				}).join('') + '</div>';
		}
		if (boxHits.length) {
			html += '<div class="section-head"><h2>Boxes</h2><span class="meta">' + boxHits.length + '</span></div><div class="list">' +
				boxHits.map(function (c) { return containerRow(c, q); }).join('') + '</div>';
		}
		$r.innerHTML = html;
	}

	function emptyState(ic, title, text, action) {
		return '<div class="empty"><div class="empty-icon">' + icon(ic) + '</div><h3>' + esc(title) + '</h3><p>' + text + '</p>' + (action || '') + '</div>';
	}
	function containerThumb(c) {
		if (c.thumb) {
			var img = '<span class="thumb"><img src="' + esc(c.thumb) + '" alt="" loading="lazy"></span>';
			return c.number ? '<span class="thumb-wrap">' + img + '<b class="num-tag" aria-label="Box ' + c.number + '">' + c.number + '</b></span>' : img;
		}
		return '<span class="thumb box">' + (c.number ? '<b class="box-num" aria-label="Box ' + c.number + '">' + c.number + '</b>' : icon('box')) + '</span>';
	}
	function itemThumb(it) {
		return it.thumb ? '<span class="thumb"><img src="' + esc(it.thumb) + '" alt="" loading="lazy"></span>' : '<span class="thumb">' + icon('tag', 'i-sm') + '</span>';
	}
	function statusBadge(c) {
		return (c.private ? ' <span class="badge lock">' + icon('lock', 'i-xs') + 'Private</span>' : '') +
			(c.status !== 'publish' ? ' <span class="badge">' + esc({ draft: 'Draft', pending: 'Pending', private: 'Hidden' }[c.status] || c.status) + '</span>' : '');
	}
	function collectionName(id) {
		var col = S.collections.filter(function (x) { return x.id === id; })[0];
		return col ? col.name : '';
	}
	function itemBadges(it) {
		return (it.out ? ' <span class="badge out">Out</span>' : '') + (it.low ? ' <span class="badge low">Low</span>' : '');
	}
	function selectRow(c) {
		var on = !!S.selected[c.id];
		return '<button class="row" type="button" data-action="select-row" data-id="' + c.id + '" aria-pressed="' + on + '">' +
			'<span class="check' + (on ? ' on' : '') + '">' + (on ? icon('check', 'i-sm') : '') + '</span>' + containerThumb(c) +
			'<span class="row-body"><span class="row-title">' + esc(c.title) + statusBadge(c) + '</span><span class="row-sub"><span>' + esc(c.location || 'No place') + '</span></span></span>' +
			'<span class="count-pill">' + c.items.length + '</span></button>';
	}

	function containerRow(c, q) {
		var attention = c.items.some(function (i) { return i.out || i.low; });
		return '<a class="row" href="#/c/' + c.id + '">' + containerThumb(c) +
			'<span class="row-body"><span class="row-title">' + highlight(c.title, q) + statusBadge(c) + '</span>' +
			'<span class="row-sub">' + (c.location ? icon('pin', 'i-sm') + '<span>' + highlight(c.location, q) + '</span>' : '<span>No place</span>') + '</span></span>' +
			'<span class="row-end">' + (attention ? '<span class="dot" title="Needs attention"></span>' : '') + '<span class="count-pill">' + c.items.length + '</span>' + icon('chevR', 'i-sm chev') + '</span></a>';
	}

	/* =====================================================================
	 * Search: one place to find boxes, items and places
	 * ================================================================== */

	var SEARCH_SCOPES = [['all', 'All'], ['items', 'Items'], ['boxes', 'Boxes'], ['places', 'Places']];
	var searchTimer = null;

	function recentSearches() {
		var r = store('si-recent-searches');
		return Array.isArray(r) ? r.slice(0, 8) : [];
	}
	function saveRecentSearch(q) {
		q = String(q || '').trim();
		if (q.length < 2) { return; }
		store('si-recent-searches', [q].concat(recentSearches().filter(function (x) { return x.toLowerCase() !== q.toLowerCase(); })).slice(0, 8));
	}

	function renderSearch(params) {
		var q = (params && params.get('q')) || '';
		var scope = (params && params.get('in')) || S.searchScope || 'all';
		if (!SEARCH_SCOPES.some(function (x) { return x[0] === scope; })) { scope = 'all'; }
		S.searchScope = scope;
		var voiceOk = 'webkitSpeechRecognition' in window || 'SpeechRecognition' in window;
		$view.innerHTML =
			'<div class="sp-head"><div class="wrap">' +
				'<div class="sp-bar">' +
					'<div class="search-field">' + icon('search', 'i-sm') +
						'<input type="search" id="sq" placeholder="Search everything" autocomplete="off" autocapitalize="off" enterkeyhint="search" value="' + esc(q) + '" aria-label="Search">' +
						'<button class="icon-btn clear" type="button" data-action="search-clear" aria-label="Clear search"' + (q ? '' : ' hidden') + '>' + icon('x', 'i-sm') + '</button>' +
					'</div>' +
					(voiceOk ? '<button class="icon-btn sp-mic" type="button" data-action="search-voice" aria-label="Search by voice">' + icon('mic') + '</button>' : '') +
					'<button class="sp-cancel" type="button" data-action="search-cancel">Cancel</button>' +
				'</div>' +
				'<div class="seg sp-scope" role="tablist" aria-label="Search in">' +
					SEARCH_SCOPES.map(function (x) {
						return '<button type="button" role="tab" data-action="search-scope" data-scope="' + x[0] + '" aria-selected="' + (scope === x[0]) + '"><span>' + x[1] + '</span><b class="sp-n" data-n="' + x[0] + '"></b></button>';
					}).join('') +
				'</div>' +
			'</div></div>' +
			'<div class="wrap" id="sp-results" aria-live="polite"></div>';
		runSearch();
		var input = $('#sq');
		if (input && !q) { setTimeout(function () { input.focus(); }, 60); }
	}

	/** How well a text matches: 0 starts with the search, 1 a word starts with it, 2 contains it, -1 no match. */
	function matchRank(text, words) {
		var t = fold(text);
		var best = 0;
		for (var i = 0; i < words.length; i++) {
			var w = words[i];
			var at = t.indexOf(w);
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
		var out = { items: [], boxes: [], places: [], words: words, q: q, tagOnly: tagOnly };
		if (!words.length) { return out; }

		S.list.forEach(function (c) {
			if (!tagOnly) {
				var br = Math.min.apply(null, [
					matchRank(c.title, words),
					matchRank(c.title + ' ' + (c.location || '') + ' ' + (c.description || '') + ' #' + c.number, words)
				].map(function (r, i) { return r < 0 ? 99 : r + i * 3; }));
				if (codeQ.length >= 6 && c.code && c.code.indexOf(codeQ) === 0) { br = 0; }
				if (br < 99) { out.boxes.push({ c: c, r: br }); }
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
				if (r < 99) { out.items.push({ c: c, it: it, r: r }); }
			});
		});
		if (!tagOnly) {
			S.places.forEach(function (p) {
				var r = matchRank(p.name, words);
				if (r < 0) { r = matchRank(p.path, words); if (r >= 0) { r += 3; } }
				if (r >= 0) { out.places.push({ p: p, r: r }); }
			});
		}
		var byRank = function (key) { return function (a, b) { return a.r - b.r || String(key(a)).localeCompare(String(key(b))); }; };
		out.items.sort(byRank(function (x) { return x.it.name; }));
		out.boxes.sort(byRank(function (x) { return x.c.title; }));
		out.places.sort(byRank(function (x) { return x.p.path; }));
		return out;
	}

	/** Highlight every searched word in a piece of text. */
	function highlightWords(text, words) {
		text = String(text || '');
		if (!words || !words.length) { return esc(text); }
		var t = fold(text);
		if (t.length !== text.length) { return highlight(text, words[0]); } // Accented text: keep it simple.
		var marks = [];
		words.forEach(function (w) {
			var at = t.indexOf(w);
			while (at >= 0) { marks.push([at, at + w.length]); at = t.indexOf(w, at + w.length); }
		});
		if (!marks.length) { return esc(text); }
		marks.sort(function (a, b) { return a[0] - b[0]; });
		var html = '';
		var pos = 0;
		marks.forEach(function (m) {
			if (m[0] < pos) { if (m[1] > pos) { html += '<mark>' + esc(text.slice(pos, m[1])) + '</mark>'; pos = m[1]; } return; }
			html += esc(text.slice(pos, m[0])) + '<mark>' + esc(text.slice(m[0], m[1])) + '</mark>';
			pos = m[1];
		});
		return html + esc(text.slice(pos));
	}

	function searchItemRow(h, words) {
		var c = h.c;
		var it = h.it;
		return '<a class="row sp-row" href="#/c/' + c.id + '?item=' + esc(it.id) + '">' + itemThumb(it) +
			'<span class="row-body"><span class="row-title">' + highlightWords(it.name, words) + itemBadges(it) + '</span>' +
			'<span class="row-sub sp-where">' + (c.number ? '<b class="mini-tag">' + c.number + '</b>' : icon('box', 'i-sm')) +
				'<span>' + esc(c.title) + (c.location ? ' <span class="sp-sep">›</span> ' + esc(c.location) : '') + '</span></span>' +
			(it.notes && words.some(function (w) { return fold(it.notes).indexOf(w) >= 0; }) ? '<span class="row-sub">' + highlightWords(it.notes, words) + '</span>' : '') +
			'</span>' +
			'<span class="row-end">' + (it.qty !== '' ? '<span class="count-pill">×' + esc(it.qty) + '</span>' : '') + '</span></a>';
	}

	function searchPlaceRow(h, words) {
		var p = h.p;
		var st = placeStats(p.id);
		var parent = p.path && p.path.lastIndexOf('›') > 0 ? p.path.slice(0, p.path.lastIndexOf('›')).trim() : '';
		return '<a class="row sp-row" href="#/places/' + p.id + '"><span class="thumb place">' + icon('places', 'i-sm') + '</span>' +
			'<span class="row-body"><span class="row-title">' + highlightWords(p.name, words) + '</span>' +
			'<span class="row-sub"><span>' + (parent ? esc(parent) + ' · ' : '') + plural(st.boxes.length, 'box', 'boxes') + ' · ' + plural(st.items, 'item', 'items') + '</span></span></span>' +
			'<span class="row-end">' + icon('chevR', 'i-sm chev') + '</span></a>';
	}

	function searchLanding() {
		var recent = recentSearches();
		var tags = {};
		S.list.forEach(function (c) { c.items.forEach(function (it) { it.tags.forEach(function (t) { tags[t] = (tags[t] || 0) + 1; }); }); });
		var top = Object.keys(tags).sort(function (a, b) { return tags[b] - tags[a] || a.localeCompare(b); }).slice(0, 14);
		var html = '';
		if (recent.length) {
			html += '<div class="section-head"><h2>Recent</h2><button class="btn btn-ghost btn-sm" type="button" data-action="search-forget">Clear</button></div>' +
				'<div class="list">' + recent.map(function (r) {
					return '<button class="row compact sp-recent" type="button" data-action="search-use" data-q="' + esc(r) + '">' + icon('clock', 'i-sm') +
						'<span class="row-body"><span class="row-title">' + esc(r) + '</span></span>' + icon('arrowUL', 'i-sm chev') + '</button>';
				}).join('') + '</div>';
		}
		if (top.length) {
			html += '<div class="section-head"><h2>Tags</h2></div><div class="tag-cloud">' +
				top.map(function (t) { return '<button class="chip" type="button" data-action="search-use" data-q="#' + esc(t) + '">#' + esc(t) + ' <span class="muted">' + tags[t] + '</span></button>'; }).join('') + '</div>';
		}
		if (!html) {
			html = emptyState('search', 'Find anything', 'Search by item, box name or number, place, tag, serial number, barcode or label code.');
		} else {
			html += '<p class="sp-tip">Tip: type <b>#</b> and a tag, a box number like <b>#12</b>, or a barcode number.</p>';
		}
		return html;
	}

	function runSearch() {
		var $r = document.getElementById('sp-results');
		var input = $('#sq');
		if (!$r || !input) { return; }
		var raw = input.value.trim();
		var clear = $('[data-action=search-clear]');
		if (clear) { clear.hidden = !raw; }
		var res = searchAll(raw);
		var counts = { items: res.items.length, boxes: res.boxes.length, places: res.places.length };
		counts.all = counts.items + counts.boxes + counts.places;
		$$('.sp-n').forEach(function (n) { n.textContent = raw && counts[n.dataset.n] ? counts[n.dataset.n] : ''; });
		if (!raw) { $r.innerHTML = searchLanding(); return; }
		if (!S.list.length && !S.loaded) { $r.innerHTML = '<div class="empty"><span class="spinner"></span></div>'; return; }

		var scope = S.searchScope;
		var html = '';
		var show = function (k) { return scope === 'all' || scope === k; };
		var limit = scope === 'all' ? 6 : 300;
		var section = function (key, title, rows, rowFn) {
			if (!show(key) || !rows.length) { return ''; }
			var more = rows.length > limit;
			return '<div class="section-head"><h2>' + title + ' <span class="meta">' + rows.length + '</span></h2>' +
				(more ? '<button class="btn btn-ghost btn-sm" type="button" data-action="search-scope" data-scope="' + key + '">See all</button>' : '') + '</div>' +
				'<div class="list">' + rows.slice(0, limit).map(function (h) { return rowFn(h, res.words); }).join('') + '</div>';
		};
		// Put whichever kind matched best first in "All".
		var order = ['places', 'boxes', 'items'];
		if (scope === 'all') {
			var bestOf = function (k) { return res[k].length ? res[k][0].r : 99; };
			order.sort(function (a, b) { return bestOf(a) - bestOf(b) || (a === 'items' ? -1 : b === 'items' ? 1 : 0); });
		}
		order.forEach(function (k) {
			if (k === 'items') { html += section('items', 'Items', res.items, searchItemRow); }
			if (k === 'boxes') { html += section('boxes', 'Boxes', res.boxes, function (h, w) { return containerRow(h.c, w[0]); }); }
			if (k === 'places') { html += section('places', 'Places', res.places, searchPlaceRow); }
		});
		if (!html) {
			var other = scope !== 'all' && counts.all;
			$r.innerHTML = emptyState('search', 'No matches', other
				? 'Nothing in ' + scope + ' matches “' + esc(raw) + '”, but there ' + (counts.all === 1 ? 'is 1 match' : 'are ' + counts.all + ' matches') + ' elsewhere.'
				: 'Nothing matches “' + esc(raw) + '”. Check the spelling, try fewer words, or scan the label.',
				other ? '<button class="btn btn-secondary" type="button" data-action="search-scope" data-scope="all">Show all results</button>' : '');
			return;
		}
		$r.innerHTML = html;
	}

	/** Keep the query in the address, so Back from a result returns to the same search. */
	function syncSearchUrl() {
		var input = $('#sq');
		if (!input) { return; }
		var q = input.value.trim();
		var h = '/search' + (q || S.searchScope !== 'all' ? '?' + new URLSearchParams(Object.assign(q ? { q: q } : {}, S.searchScope !== 'all' ? { in: S.searchScope } : {})).toString() : '');
		history.replaceState(null, '', '#' + h);
	}

	function searchByVoice() {
		var Rec = window.SpeechRecognition || window.webkitSpeechRecognition;
		if (!Rec) { toast('Voice input isn’t supported in this browser.', { error: true }); return; }
		stopVoice();
		var rec = new Rec();
		rec.lang = document.documentElement.lang || navigator.language || 'en-US';
		rec.interimResults = true;
		var btn = $('.sp-mic');
		if (btn) { btn.classList.add('on'); }
		rec.onresult = function (e) {
			var text = '';
			for (var i = 0; i < e.results.length; i++) { text += e.results[i][0].transcript; }
			var input = $('#sq');
			if (input) { input.value = text.replace(/[.?!]+$/, ''); runSearch(); syncSearchUrl(); }
		};
		rec.onerror = function (e) {
			if (e.error === 'not-allowed') { toast('Microphone access was blocked. Allow it in your browser settings.', { error: true }); }
		};
		rec.onend = function () {
			voice = null;
			if (btn) { btn.classList.remove('on'); }
			var input = $('#sq');
			if (input && input.value.trim()) { saveRecentSearch(input.value); }
		};
		voice = rec;
		rec.start();
	}

	/* =====================================================================
	 * Box detail
	 * ================================================================== */

	function currentContainer() {
		var id = parseInt($view.dataset.container, 10);
		return id ? S.byId[id] : null;
	}

	function renderContainer(id, params) {
		var c = S.byId[id];
		if (!c) {
			if (!S.loaded) {
				$view.innerHTML = '<div class="wrap" style="padding-top:80px"><div class="skel" style="height:28px;width:60%"></div><div class="skel" style="height:14px;width:40%;margin-top:12px"></div></div>';
				return;
			}
			$view.innerHTML = topbar('') + '<div class="wrap">' + emptyState('box', 'Box not found', 'It may have been deleted.', '<a class="btn btn-secondary" href="#/">Back to boxes</a>') + '</div>';
			return;
		}
		var canEdit = c.can_edit && C.caps.use;
		var moving = S.settings.moving && S.settings.moving.active;
		var voiceOk = 'webkitSpeechRecognition' in window || 'SpeechRecognition' in window;

		$view.innerHTML = topbar(c.title, { menu: 'container-menu' }) +
			'<div class="wrap">' +
				'<section class="hero">' +
					(c.number ? '<div class="hero-tag"><span class="label-tag">' + c.number + '</span></div>' : '') +
					'<h1>' + esc(c.title) + statusBadge(c) + '</h1>' +
					(c.location ? '<a class="loc" href="#/places/' + c.location_id + '">' + icon('pin', 'i-sm') + '<span>' + esc(c.location) + '</span></a>' : '') +
					(c.collection_id && collectionName(c.collection_id) ? '<p class="loc">' + icon('folder', 'i-sm') + '<span>' + esc(collectionName(c.collection_id)) + (S.settings.me && c.owner_id !== S.settings.me ? ' · ' + esc(c.owner) + '’s box' : '') + '</span></p>' : '') +
					(c.photo ? '<div class="hero-photo"><img src="' + esc(c.photo) + '" alt=""></div>' : '') +
					(c.description ? '<p class="notes">' + esc(c.description) + '</p>' : '') +
				'</section>' +
				(moving ? movingControl(c) : '') +
				'<div class="quick-actions">' +
					'<button class="qa" type="button" data-action="show-qr">' + icon('qr') + 'QR label</button>' +
					(canEdit && C.caps.upload ? '<button class="qa" type="button" data-action="photo-add">' + icon('camera') + 'Add from photo</button>' : '') +
					(canEdit ? '<button class="qa" type="button" data-action="edit-container">' + icon('edit') + 'Edit</button>' : '') +
				'</div>' +
				'<div class="section-head"><h2>Contents</h2><span class="meta" id="item-count"></span></div>' +
				'<div id="items"></div>' +
			'</div>' +
			(canEdit ? '<div class="composer"><div class="wrap"><form id="add-item" autocomplete="off">' +
				(voiceOk ? '<button class="btn btn-ghost mic" type="button" data-action="voice" aria-label="Add items by voice">' + icon('mic') + '</button>' : '') +
				'<button class="btn btn-ghost mic" type="button" data-action="scan-item" aria-label="Scan a product barcode">' + icon('barcode') + '</button>' +
				'<input class="name" name="name" placeholder="Add an item…" aria-label="Item name" enterkeyhint="done" required>' +
				'<input class="q" name="qty" placeholder="Qty" inputmode="numeric" aria-label="Quantity">' +
				'<button class="btn btn-primary" type="submit" aria-label="Add item">' + icon('plus') + '</button>' +
			'</form></div></div>' : '');

		if (canEdit) { $view.classList.add('has-composer'); }
		$view.dataset.container = id;
		renderItems(c);

		var hl = params && params.get('item');
		if (hl) {
			var el = $('.item-row[data-id="' + hl.replace(/[^a-z0-9]/g, '') + '"]', $view);
			if (el) {
				setTimeout(function () {
					el.scrollIntoView({ block: 'center', behavior: 'smooth' });
					el.classList.add('flash');
				}, 80);
			}
		}
	}

	function movingControl(c) {
		var st = c.move_status || '';
		return '<div class="move-card"><div class="move-head">' + icon('truck', 'i-sm') + '<span class="grow">' + (c.dest ? 'Goes to <b>' + esc(c.dest) + '</b>' : 'No destination room yet') + '</span>' +
			'<button class="btn btn-ghost btn-sm" type="button" data-action="set-dest">' + (c.dest ? 'Change' : 'Set room') + '</button></div>' +
			'<div class="seg-buttons" role="group" aria-label="Moving status">' +
			['packed', 'loaded', 'unloaded'].map(function (s) {
				return '<button type="button" data-action="move-status" data-status="' + s + '" aria-pressed="' + (st === s) + '">' + s.charAt(0).toUpperCase() + s.slice(1) + '</button>';
			}).join('') + '</div></div>';
	}

	function renderItemsIfShown(id) {
		if (String($view.dataset.container) === String(id) && S.byId[id]) { renderItems(S.byId[id]); }
	}

	function renderItems(c) {
		var $items = document.getElementById('items');
		if (!$items || String($view.dataset.container) !== String(c.id)) { return; }
		var canEdit = c.can_edit && C.caps.use;
		var count = $('#item-count');
		if (count) { count.textContent = plural(c.items.length, 'item', 'items') + (c.value ? ' · ' + money(c.value) : ''); }

		if (!c.items.length) {
			$items.innerHTML = '<div class="list"><div class="empty" style="padding:32px 24px"><h3>Empty box</h3><p>' +
				(canEdit ? 'Type below, tap the microphone to speak, or use “Add from photo”.' : 'Nothing has been added yet.') + '</p></div></div>';
			return;
		}
		$items.innerHTML = '<div class="list">' + c.items.map(function (it) {
			var n = qtyNum(it.qty);
			var qty;
			if (canEdit && n !== null) {
				qty = '<span class="stepper" role="group" aria-label="Quantity">' +
					'<button type="button" data-action="qty" data-delta="-1" data-id="' + esc(it.id) + '" aria-label="Decrease"' + (n <= 0 ? ' disabled style="opacity:.35"' : '') + '>' + icon('minus', 'i-sm') + '</button>' +
					'<span class="qty">' + (it.qty === '' ? '1' : esc(it.qty)) + '</span>' +
					'<button type="button" data-action="qty" data-delta="1" data-id="' + esc(it.id) + '" aria-label="Increase">' + icon('plus', 'i-sm') + '</button></span>';
			} else {
				qty = it.qty !== '' ? '<span class="qty-text">×' + esc(it.qty) + '</span>' : '';
			}
			var sub = [];
			if (it.notes) { sub.push(esc(it.notes)); }
			if ((it.photos || []).length) { sub.push(icon('image', 'i-xs') + ' ' + (it.photos.length + (it.thumb ? 1 : 0))); }
			if (it.out) { sub.push('<span class="out-note">' + esc(it.out.by) + ' has it · ' + esc(ago(it.out.at)) + '</span>'); }
			return '<div class="row item-row' + (it.out ? ' is-out' : '') + '" data-id="' + esc(it.id) + '">' +
				'<button type="button" class="row-main" data-action="item" data-id="' + esc(it.id) + '">' + itemThumb(it) +
					'<span class="row-body"><span class="row-title">' + esc(it.name) + itemBadges(it) + '</span>' +
					(sub.length ? '<span class="row-sub">' + sub.join(' · ') + '</span>' : '') +
					(it.tags.length ? '<span class="tag-row">' + it.tags.map(function (t) { return '<span class="tag">#' + esc(t) + '</span>'; }).join('') + '</span>' : '') +
				'</span></button>' + qty + '</div>';
		}).join('') + '</div>';
	}

	/* =====================================================================
	 * Places
	 * ================================================================== */

	function placeStats(id) {
		var ids = placeAndBelow(id);
		var boxes = S.list.filter(function (c) { return ids.indexOf(c.location_id) >= 0; });
		return { boxes: boxes, items: boxes.reduce(function (n, c) { return n + c.items.length; }, 0) };
	}

	function placeRow(p) {
		var st = placeStats(p.id);
		return '<a class="row" href="#/places/' + p.id + '"><span class="thumb place">' + icon('places', 'i-sm') + '</span>' +
			'<span class="row-body"><span class="row-title">' + esc(p.name) + '</span><span class="row-sub"><span>' + plural(st.boxes.length, 'box', 'boxes') + ' · ' + plural(st.items, 'item', 'items') + '</span></span></span>' +
			'<span class="row-end">' + icon('chevR', 'i-sm chev') + '</span></a>';
	}

	function renderPlaces(id) {
		if (!id) {
			var tops = S.places.filter(function (p) { return p.depth === 0; });
			var unplaced = S.list.filter(function (c) { return !c.location_id; });
			$view.innerHTML = '<div class="page-head"><div class="wrap"><a class="mast-btn page-search" href="#/search" aria-label="Search everything">' + icon('search') + '</a><h1>Places</h1><p>Rooms, shelves and cupboards — each can have its own QR label.</p></div></div>' +
				'<div class="wrap">' +
					(tops.length ? '<div class="list">' + tops.map(placeRow).join('') + '</div>'
						: emptyState('places', 'No places yet', 'Add places like “Garage” or “Basement › Shelf 2”, then put boxes in them.')) +
					'<p style="margin-top:14px"><button class="btn btn-secondary btn-block" type="button" data-action="new-place" data-parent="0">' + icon('plus', 'i-sm') + ' Add a place</button></p>' +
					(unplaced.length ? '<div class="section-head"><h2>Not in a place</h2><span class="meta">' + unplaced.length + '</span></div><div class="list">' + unplaced.map(function (c) { return containerRow(c); }).join('') + '</div>' : '') +
				'</div>';
			return;
		}
		var p = placeById(id);
		if (!p) {
			$view.innerHTML = topbar('', { back: '/places', backLabel: 'Places' }) + '<div class="wrap">' + emptyState('places', 'Place not found', 'It may have been removed.') + '</div>';
			return;
		}
		var kids = S.places.filter(function (x) { return x.parent === id; });
		var here = S.list.filter(function (c) { return c.location_id === id; });
		var below = placeStats(id);
		var parent = p.parent ? placeById(p.parent) : null;
		$view.innerHTML = topbar(p.name, { back: parent ? '/places/' + parent.id : '/places', backLabel: parent ? parent.name : 'Places', menu: 'place-menu' }) +
			'<div class="wrap">' +
				'<section class="hero">' +
					'<p class="eyebrow">Place</p><h1>' + esc(p.name) + '</h1>' +
					(p.path !== p.name ? '<p class="loc">' + icon('pin', 'i-sm') + '<span>' + esc(p.path) + '</span></p>' : '') +
					'<p class="muted" style="margin:6px 0 0">' + plural(below.boxes.length, 'box', 'boxes') + ' · ' + plural(below.items, 'item', 'items') + '</p>' +
				'</section>' +
				'<div class="quick-actions">' +
					'<button class="qa" type="button" data-action="place-qr" data-id="' + id + '">' + icon('qr') + 'QR label</button>' +
					'<button class="qa" type="button" data-action="new-container" data-place="' + id + '">' + icon('plus') + 'New box here</button>' +
					'<button class="qa" type="button" data-action="new-place" data-parent="' + id + '">' + icon('places') + 'Add inside</button>' +
				'</div>' +
				(kids.length ? '<div class="section-head"><h2>Inside</h2><span class="meta">' + kids.length + '</span></div><div class="list">' + kids.map(placeRow).join('') + '</div>' : '') +
				'<div class="section-head"><h2>Boxes here</h2><span class="meta">' + here.length + '</span></div>' +
				(here.length ? '<div class="list">' + here.map(function (c) { return containerRow(c); }).join('') + '</div>' : '<div class="list"><div class="empty" style="padding:24px"><p>No boxes directly in this place.</p></div></div>') +
			'</div>';
	}

	function openPlaceQr(p) {
		openSheet(p.name, '<div class="qr-card"><div data-qrsi-qr="' + esc(p.url) + '"></div></div>' +
			'<div class="qr-code-text">' + esc(formatCode(p.code)) + '</div>' +
			'<p class="muted" style="text-align:center;margin:0 0 14px">Stick this on the shelf or door. Scanning it lists every box stored here.</p>' +
			'<div class="btn-row"><button class="btn btn-secondary" type="button" data-share-place>' + icon('link', 'i-sm') + ' Share list</button>' +
			'<button class="btn btn-primary" type="button" data-print>' + icon('print', 'i-sm') + ' Print</button></div>',
			function (el) {
				if (window.qrsiRenderQr) { window.qrsiRenderQr(el); }
				$('[data-print]', el).addEventListener('click', function () { window.open(C.links.print + '&places=' + p.id, '_blank'); });
				$('[data-share-place]', el).addEventListener('click', function () { openShare('place', p.id, p.name); });
			});
	}

	function openPlaceForm(place, parentId) {
		var editing = !!place;
		var options = '<option value="0">— Top level —</option>' + S.places.filter(function (x) {
			return !editing || placeAndBelow(place.id).indexOf(x.id) < 0;
		}).map(function (x) {
			return '<option value="' + x.id + '"' + ((editing ? place.parent : parentId) === x.id ? ' selected' : '') + '>' + ' '.repeat(x.depth) + esc(x.name) + '</option>';
		}).join('');
		openSheet(editing ? 'Edit place' : 'New place',
			'<form id="place-form" autocomplete="off"><label class="field"><span>Name</span><input name="name" required value="' + esc(editing ? place.name : '') + '" placeholder="e.g. Shelf 2"></label>' +
			'<label class="field"><span>Inside</span><select name="parent">' + options + '</select></label>' +
			'<button class="btn btn-primary btn-block" type="submit" data-save>' + (editing ? 'Save' : 'Add place') + '</button></form>',
			function (el, sheet) {
				var form = $('#place-form', el);
				if (!editing) { setTimeout(function () { form.name.focus(); }, 300); }
				form.addEventListener('submit', function (e) {
					e.preventDefault();
					if (!requireOnline()) { return; }
					var body = { name: form.name.value.trim(), parent: parseInt(form.parent.value, 10) || 0 };
					if (!body.name) { return; }
					$('[data-save]', el).disabled = true;
					request('POST', apiUrl(editing ? 'places/' + place.id : 'places'), body).then(function (res) {
						S.places = res.places;
						if (res.containers) { setServer(res.containers); } else { rebuild(); }
						sheet.close();
						if (editing) { render(); } else { go('/places/' + res.id); }
						toast(editing ? 'Place saved' : 'Place added');
					}).catch(function (err) {
						$('[data-save]', el).disabled = false;
						toast(err.message, { error: true });
					});
				});
			});
	}

	/** Place picker for box forms: the tree, plus "new place" free text. */
	function placeField(selectedId) {
		return '<div class="field"><span>Place</span><select name="location_id">' +
			'<option value="0">No place</option>' +
			S.places.map(function (p) {
				return '<option value="' + p.id + '"' + (p.id === selectedId ? ' selected' : '') + '>' + ' '.repeat(p.depth) + esc(p.name) + '</option>';
			}).join('') +
			'<option value="new">+ New place…</option></select>' +
			'<input name="location_new" placeholder="e.g. Garage › Shelf A" hidden style="margin-top:8px">' +
			'<span class="hint" data-place-hint hidden>Use › or > for a place inside a place.</span></div>';
	}
	function bindPlaceField(form) {
		var sel = form.location_id;
		sel.addEventListener('change', function () {
			var isNew = sel.value === 'new';
			form.location_new.hidden = !isNew;
			$('[data-place-hint]', form).hidden = !isNew;
			if (isNew) { form.location_new.focus(); }
		});
	}
	function placePatch(form) {
		if (form.location_id.value === 'new') {
			return form.location_new.value.trim() ? { location: form.location_new.value.trim() } : {};
		}
		return { location_id: parseInt(form.location_id.value, 10) || 0 };
	}

	/* =====================================================================
	 * Insights
	 * ================================================================== */

	function insights() {
		var out = [];
		var low = [];
		var keys = {};
		var tags = {};
		S.list.forEach(function (c) {
			c.items.forEach(function (it) {
				var ref = { c: c, it: it };
				if (it.out) { out.push(ref); }
				if (it.low) { low.push(ref); }
				var k = matchKey(it.name);
				if (k) { (keys[k] = keys[k] || []).push(ref); }
				it.tags.forEach(function (t) { tags[t] = (tags[t] || 0) + 1; });
			});
		});
		var dupes = Object.keys(keys).map(function (k) { return keys[k]; }).filter(function (refs) {
			return refs.map(function (r) { return r.c.id; }).filter(function (v, i, a) { return a.indexOf(v) === i; }).length > 1;
		}).sort(function (a, b) { return b.length - a.length; });
		out.sort(function (a, b) { return a.it.out.at - b.it.out.at; });
		return { out: out, low: low, dupes: dupes, tags: tags };
	}

	function renderInsights() {
		var ins = insights();
		var t = totals();
		var tagNames = Object.keys(ins.tags).sort(function (a, b) { return ins.tags[b] - ins.tags[a]; });
		var refRow = function (r, end) {
			return '<div class="row"><a class="row-main" href="#/c/' + r.c.id + '?item=' + esc(r.it.id) + '">' + itemThumb(r.it) +
				'<span class="row-body"><span class="row-title">' + esc(r.it.name) + '</span><span class="row-sub"><span>' + esc(r.c.title) + '</span></span></span></a>' + end + '</div>';
		};
		$view.innerHTML = '<div class="page-head"><div class="wrap"><a class="mast-btn page-search" href="#/search" aria-label="Search everything">' + icon('search') + '</a><h1>Insights</h1><p>What needs attention across all your storage.</p></div></div>' +
			'<div class="wrap">' +
				'<div class="kpis">' +
					'<div class="kpi"><b>' + ins.out.length + '</b><span>Checked out</span></div>' +
					'<div class="kpi"><b>' + ins.low.length + '</b><span>Need restock</span></div>' +
					'<div class="kpi"><b>' + (t.value ? esc(money(Math.round(t.value))) : '—') + '</b><span>Total value</span></div>' +
				'</div>' +
				'<div class="section-head"><h2>Checked out</h2><span class="meta">' + ins.out.length + '</span></div>' +
				(ins.out.length ? '<div class="list">' + ins.out.map(function (r) {
					return refRow(r, '<span class="row-end"><span class="out-who">' + esc(r.it.out.by) + '<small>' + esc(ago(r.it.out.at)) + '</small></span>' +
						'<button class="btn btn-secondary btn-sm" type="button" data-action="checkin" data-c="' + r.c.id + '" data-id="' + esc(r.it.id) + '">Return</button></span>');
				}).join('') + '</div>' : '<p class="muted pad">Nothing is checked out. Open an item and tap “Check out” when you take it.</p>') +
				'<div class="section-head"><h2>Needs restocking</h2><span class="meta">' + ins.low.length + '</span></div>' +
				(ins.low.length ? '<div class="list">' + ins.low.map(function (r) {
					return refRow(r, '<span class="row-end"><span class="qty-text warn">' + esc(r.it.qty === '' ? '1' : r.it.qty) + ' / ' + esc(r.it.min_qty) + '</span>' +
						'<button class="btn btn-secondary btn-sm" type="button" data-action="restock" data-c="' + r.c.id + '" data-id="' + esc(r.it.id) + '" aria-label="Add one">' + icon('plus', 'i-sm') + '</button></span>');
				}).join('') + '</div>' : '<p class="muted pad">Set “Restock below” on things like batteries or light bulbs and they’ll show up here when you run low.</p>') +
				'<div class="section-head"><h2>Possible duplicates</h2><span class="meta">' + ins.dupes.length + '</span></div>' +
				(ins.dupes.length ? '<div class="list">' + ins.dupes.slice(0, 30).map(function (refs) {
					return '<div class="row dupe"><span class="thumb">' + icon('copy', 'i-sm') + '</span><span class="row-body"><span class="row-title">' + esc(refs[0].it.name) + '</span><span class="dupe-where">' +
						groupByBox(refs).map(function (g) { return '<a href="#/c/' + g.c.id + '?item=' + esc(g.it.id) + '">' + esc(g.c.title) + ' ×' + g.qty + '</a>'; }).join('') + '</span></span></div>';
				}).join('') + '</div>' : '<p class="muted pad">No item appears in more than one box.</p>') +
				(tagNames.length ? '<div class="section-head"><h2>Tags</h2><span class="meta">' + tagNames.length + '</span></div><div class="tag-cloud">' +
					tagNames.map(function (tg) { return '<button class="chip" type="button" data-action="tag-search" data-tag="' + esc(tg) + '">#' + esc(tg) + ' <span class="muted">' + ins.tags[tg] + '</span></button>'; }).join('') + '</div>' : '') +
				'<div class="section-head"><h2>Recent activity</h2></div><div id="activity"><div class="list"><div class="row"><div class="skel" style="height:14px;width:70%"></div></div></div></div>' +
			'</div>';
		loadActivity($('#activity'), 0);
	}

	/** One entry per box, adding up quantities when a box holds the item more than once. */
	function groupByBox(refs) {
		var byBox = {};
		var order = [];
		refs.forEach(function (r) {
			var n = qtyNum(r.it.qty);
			if (!byBox[r.c.id]) { byBox[r.c.id] = { c: r.c, it: r.it, qty: 0 }; order.push(r.c.id); }
			byBox[r.c.id].qty += n === null ? 1 : n;
		});
		return order.map(function (id) { return byBox[id]; });
	}

	function activityHtml(events) {
		if (!events.length) { return '<p class="muted pad">No activity yet.</p>'; }
		var verbs = {
			add: function (e) { return 'added <b>' + esc(e.item) + '</b> ' + esc(e.detail); },
			remove: function (e) { return 'removed <b>' + esc(e.item) + '</b>'; },
			qty: function (e) { return 'changed <b>' + esc(e.item) + '</b> ' + esc(e.detail); },
			rename: function (e) { return 'renamed ' + esc(e.detail); },
			edit: function (e) { return 'edited <b>' + esc(e.item) + '</b>'; },
			checkout: function (e) { return 'checked out <b>' + esc(e.item) + '</b> (' + esc(e.detail) + ')'; },
			checkin: function (e) { return 'returned <b>' + esc(e.item) + '</b>'; },
			move_out: function (e) { return 'moved <b>' + esc(e.item) + '</b> to ' + esc(e.detail); },
			move_in: function (e) { return 'moved <b>' + esc(e.item) + '</b> in from ' + esc(e.detail); },
			created: function () { return 'created the box'; }
		};
		return '<div class="list feed">' + events.map(function (e) {
			var text = (verbs[e.action] || function () { return esc(e.action + ' ' + e.item); })(e);
			return '<div class="row compact"><span class="row-body"><span class="feed-text"><b>' + esc(e.user) + '</b> ' + text + '</span>' +
				'<span class="row-sub"><span>' + (e.container ? '<a href="#/c/' + e.container_id + '">' + esc(e.container) + '</a> · ' : '') + esc(ago(e.at)) + '</span></span></span></div>';
		}).join('') + '</div>';
	}

	function loadActivity(el, containerId) {
		if (S.offline) { el.innerHTML = '<p class="muted pad">Activity needs a connection.</p>'; return; }
		request('GET', apiUrl('activity', containerId ? { container: containerId } : {})).then(function (events) {
			el.innerHTML = activityHtml(events);
		}).catch(function () { el.innerHTML = '<p class="muted pad">Couldn’t load activity.</p>'; });
	}

	/* =====================================================================
	 * Moving mode
	 * ================================================================== */

	function renderMoving() {
		var m = S.settings.moving || { active: false, name: '' };
		var counts = { todo: 0, packed: 0, loaded: 0, unloaded: 0 };
		S.list.forEach(function (c) { counts[c.move_status || 'todo']++; });
		var total = S.list.length || 1;
		var groups = {};
		S.list.forEach(function (c) { (groups[c.dest || 'No room yet'] = groups[c.dest || 'No room yet'] || []).push(c); });
		var rooms = Object.keys(groups).sort(function (a, b) { return a === 'No room yet' ? 1 : b === 'No room yet' ? -1 : a.localeCompare(b); });

		$view.innerHTML = topbar(m.name || 'Moving', { menu: 'moving-menu' }) +
			'<div class="wrap">' +
				'<section class="hero"><p class="eyebrow">Moving mode' + (m.active ? '' : ' · off') + '</p><h1>' + esc(m.name || 'Moving') + '</h1></section>' +
				(!m.active ? '<div class="banner install">' + icon('truck', 'i-sm') + '<span class="grow">Turn on moving mode to show box numbers and destination rooms on labels and in the app.</span><button class="btn btn-primary btn-sm" type="button" data-action="moving-toggle">Turn on</button></div>' : '') +
				'<div class="progress" role="img" aria-label="' + counts.unloaded + ' of ' + S.list.length + ' boxes unloaded">' +
					'<span class="p-unloaded" style="width:' + (counts.unloaded / total * 100) + '%"></span>' +
					'<span class="p-loaded" style="width:' + (counts.loaded / total * 100) + '%"></span>' +
					'<span class="p-packed" style="width:' + (counts.packed / total * 100) + '%"></span>' +
				'</div>' +
				'<div class="legend"><span><i class="p-packed"></i>Packed ' + counts.packed + '</span><span><i class="p-loaded"></i>Loaded ' + counts.loaded + '</span><span><i class="p-unloaded"></i>Unloaded ' + counts.unloaded + '</span><span><i></i>To do ' + counts.todo + '</span></div>' +
				rooms.map(function (room) {
					return '<div class="section-head"><h2>' + esc(room) + '</h2><span class="meta">' + groups[room].length + '</span></div><div class="list">' +
						groups[room].sort(function (a, b) { return (a.number || 0) - (b.number || 0); }).map(function (c) {
							var st = c.move_status || '';
							var next = { '': 'packed', packed: 'loaded', loaded: 'unloaded', unloaded: '' }[st];
							return '<div class="row"><a class="row-main" href="#/c/' + c.id + '">' + containerThumb(c) +
								'<span class="row-body"><span class="row-title">' + (c.number ? '<span class="num-pre">#' + c.number + '</span> ' : '') + esc(c.title) + '</span><span class="row-sub"><span>' + plural(c.items.length, 'item', 'items') + '</span></span></span></a>' +
								'<button class="status-pill s-' + (st || 'todo') + '" type="button" data-action="move-next" data-c="' + c.id + '" data-next="' + next + '">' + (st ? st.charAt(0).toUpperCase() + st.slice(1) : 'To do') + '</button></div>';
						}).join('') + '</div>';
				}).join('') +
				'<p class="muted pad">Tap a status to move a box to the next step. Set each box’s destination room from its page.</p>' +
			'</div>';
	}

	function setMoveStatus(id, status) {
		saveContainer(id, { move_status: status }).then(function () {
			render();
			if (navigator.vibrate) { navigator.vibrate(15); }
		}).catch(function () {});
	}

	/* =====================================================================
	 * Sheets
	 * ================================================================== */

	var sheetStack = [];

	function openSheet(title, body, onMount) {
		var backdrop = document.createElement('div');
		backdrop.className = 'sheet-backdrop';
		var sheet = document.createElement('div');
		sheet.className = 'sheet';
		sheet.setAttribute('role', 'dialog');
		sheet.setAttribute('aria-modal', 'true');
		sheet.setAttribute('aria-label', title);
		sheet.innerHTML = '<div class="grabber"></div><div class="sheet-head"><h2>' + esc(title) + '</h2>' +
			'<button class="icon-btn" type="button" data-close aria-label="Close">' + icon('x') + '</button></div>' +
			'<div class="sheet-body">' + body + '</div>';
		document.body.appendChild(backdrop);
		document.body.appendChild(sheet);
		document.body.style.overflow = 'hidden';

		var api = {
			el: sheet,
			onClose: null,
			close: function (instant) {
				var i = sheetStack.indexOf(api);
				if (i < 0) { return; }
				sheetStack.splice(i, 1);
				sheet.classList.remove('open');
				backdrop.classList.remove('open');
				var remove = function () { sheet.remove(); backdrop.remove(); };
				if (instant) { remove(); } else { setTimeout(remove, 280); }
				if (!sheetStack.length) { document.body.style.overflow = ''; }
				if (api.onClose) { api.onClose(); }
			}
		};
		sheetStack.push(api);
		backdrop.addEventListener('click', function () { api.close(); });
		sheet.addEventListener('click', function (e) { if (e.target.closest('[data-close]')) { api.close(); } });
		requestAnimationFrame(function () { requestAnimationFrame(function () { sheet.classList.add('open'); backdrop.classList.add('open'); }); });
		if (onMount) { onMount(sheet, api); }
		return api;
	}
	function closeSheets(instant) { sheetStack.slice().forEach(function (s) { s.close(instant); }); }

	function confirmSheet(title, message, okLabel, danger) {
		return new Promise(function (resolve) {
			var done = false;
			var s = openSheet(title, '<p style="margin:0 0 18px;color:var(--ink-2)">' + esc(message) + '</p>' +
				'<div class="btn-row"><button class="btn btn-secondary" type="button" data-close>Cancel</button>' +
				'<button class="btn ' + (danger ? 'btn-danger' : 'btn-primary') + '" type="button" data-ok>' + esc(okLabel) + '</button></div>',
				function (el, api) {
					$('[data-ok]', el).addEventListener('click', function () { done = true; api.close(); resolve(true); });
				});
			s.onClose = function () { if (!done) { resolve(false); } };
		});
	}

	/* ---------------------------------------------------------------------
	 * Photos
	 * ------------------------------------------------------------------ */

	function resizeImage(file, max) {
		return new Promise(function (resolve, reject) {
			var img = new Image();
			var url = URL.createObjectURL(file);
			img.onload = function () {
				var scale = Math.min(1, max / Math.max(img.naturalWidth, img.naturalHeight));
				var cv = document.createElement('canvas');
				cv.width = Math.round(img.naturalWidth * scale);
				cv.height = Math.round(img.naturalHeight * scale);
				cv.getContext('2d').drawImage(img, 0, 0, cv.width, cv.height);
				URL.revokeObjectURL(url);
				cv.toBlob(function (b) { if (b) { resolve(b); } else { reject(new Error('Could not process photo')); } }, 'image/jpeg', 0.85);
			};
			img.onerror = function () { URL.revokeObjectURL(url); reject(new Error('That file isn’t a photo the browser can read.')); };
			img.src = url;
		});
	}

	function uploadPhoto(file) {
		return resizeImage(file, 1600).then(function (blob) {
			return request('POST', C.mediaApi, blob, { filename: 'si-storage-' + Date.now() + '.jpg' });
		}).then(function (media) {
			var sizes = (media.media_details && media.media_details.sizes) || {};
			return {
				id: media.id,
				thumb: (sizes.thumbnail || sizes.medium || {}).source_url || media.source_url,
				full: (sizes.large || {}).source_url || media.source_url
			};
		});
	}

	/** Photo picker field. state = { id, thumb, full, busy }. */
	function photoField(label, state, key, ic) {
		if (!C.caps.upload) { return ''; }
		return '<div class="field" data-photo="' + key + '"><span>' + esc(label) + '</span><div class="photo-pick">' +
			'<span class="thumb" data-photo-thumb>' + (state.thumb ? '<img src="' + esc(state.thumb) + '" alt="">' : icon(ic || 'image')) + '</span>' +
			'<label class="btn btn-secondary">' + icon('camera', 'i-sm') + '<span data-photo-label>' + (state.thumb ? 'Change' : 'Add photo') + '</span>' +
			'<input type="file" accept="image/*" data-photo-input></label>' +
			'<button class="btn btn-ghost" type="button" data-photo-remove' + (state.thumb ? '' : ' hidden') + '>Remove</button>' +
		'</div></div>';
	}

	function bindPhotoField(root, key, state, onBusy) {
		var box = $('[data-photo="' + key + '"]', root);
		if (!box) { return; }
		var input = $('[data-photo-input]', box);
		var thumb = $('[data-photo-thumb]', box);
		var label = $('[data-photo-label]', box);
		var remove = $('[data-photo-remove]', box);
		input.addEventListener('change', function () {
			var file = input.files && input.files[0];
			if (!file || !requireOnline()) { return; }
			state.busy = true;
			onBusy(true);
			label.textContent = 'Uploading…';
			thumb.innerHTML = '<span class="skel" style="width:100%;height:100%"></span>';
			uploadPhoto(file).then(function (p) {
				state.id = p.id;
				state.thumb = p.thumb;
				state.full = p.full;
				thumb.innerHTML = '<img src="' + esc(p.thumb) + '" alt="">';
				label.textContent = 'Change';
				remove.hidden = false;
			}).catch(function (err) {
				thumb.innerHTML = state.thumb ? '<img src="' + esc(state.thumb) + '" alt="">' : icon('image');
				label.textContent = state.thumb ? 'Change' : 'Add photo';
				toast(err.message, { error: true });
			}).then(function () {
				state.busy = false;
				onBusy(false);
				input.value = '';
			});
		});
		remove.addEventListener('click', function () {
			state.id = 0;
			state.thumb = '';
			state.full = '';
			thumb.innerHTML = icon('image');
			label.textContent = 'Add photo';
			remove.hidden = true;
		});
	}

	/* ---------------------------------------------------------------------
	 * Item sheet
	 * ------------------------------------------------------------------ */

	function findItem(c, id) {
		for (var i = 0; i < c.items.length; i++) { if (c.items[i].id === id) { return c.items[i]; } }
		return null;
	}

	function openItem(c, itemId) {
		var it = findItem(c, itemId);
		if (!it) { return; }
		var canEdit = c.can_edit && C.caps.use;
		if (!canEdit) {
			openSheet(it.name, (it.photo ? '<div class="hero-photo" style="margin-top:0"><img src="' + esc(it.photo) + '" alt=""></div>' : '') +
				((it.photos || []).length ? '<div class="gallery">' + it.photos.map(function (g, i) { return '<span class="g-item"><img src="' + esc(g.thumb) + '" alt="" data-ro-view="' + i + '"></span>'; }).join('') + '</div>' : '') +
				'<p><b>Quantity:</b> ' + esc(it.qty || '1') + '</p>' + (it.notes ? '<p>' + esc(it.notes) + '</p>' : ''));
			return;
		}
		var photo = { id: it.photo_id, thumb: it.thumb, full: it.photo, busy: false };
		var receipt = { id: it.receipt_id, thumb: it.receipt, full: it.receipt, busy: false };
		var others = S.list.filter(function (o) { return o.id !== c.id && o.can_edit; });
		var cur = (S.settings && S.settings.currency) || '$';
		var hasMore = it.value || it.serial || it.receipt_id || it.min_qty || it.barcode;
		var gallery = (it.photos || []).map(function (ph) { return { id: ph.id, thumb: ph.thumb, full: ph.full }; });

		openSheet('Item',
			(it.out ? '<div class="banner out-banner">' + icon('out', 'i-sm') + '<span class="grow">Checked out by <b>' + esc(it.out.by) + '</b> · ' + esc(ago(it.out.at)) + (it.out.note ? '<br><span class="muted">' + esc(it.out.note) + '</span>' : '') + '</span>' +
				'<button class="btn btn-primary btn-sm" type="button" data-checkin>Return</button></div>' : '') +
			'<form id="item-form" autocomplete="off">' +
				'<div class="field-row">' +
					'<label class="field"><span>Item</span><input name="name" required value="' + esc(it.name) + '"></label>' +
					'<label class="field"><span>Qty</span><input name="qty" inputmode="numeric" value="' + esc(it.qty) + '" placeholder="1"></label>' +
				'</div>' +
				'<label class="field"><span>Notes</span><input name="notes" value="' + esc(it.notes) + '" placeholder="Size, colour, condition…"></label>' +
				'<label class="field"><span>Tags</span><input name="tags" value="' + esc(it.tags.join(', ')) + '" placeholder="camping, winter" autocapitalize="none"><span class="hint">Separate with commas. Search them with #tag.</span></label>' +
				photoField('Main photo', photo, 'photo') +
				(C.caps.upload ? '<div class="field"><span>More photos</span><div class="gallery" data-gallery>' + galleryHtml(gallery) + '</div></div>' : '') +
				'<details class="more"' + (hasMore ? ' open' : '') + '><summary>Barcode, value, serial, receipt &amp; restock</summary>' +
					'<label class="field"><span>Barcode</span><input name="barcode" inputmode="numeric" value="' + esc(it.barcode) + '" placeholder="UPC / EAN"></label>' +
					'<div class="field-row even">' +
						'<label class="field"><span>Value each (' + esc(cur) + ')</span><input name="value" inputmode="decimal" value="' + esc(it.value) + '" placeholder="0.00"></label>' +
						'<label class="field"><span>Restock below</span><input name="min_qty" inputmode="numeric" value="' + esc(it.min_qty) + '" placeholder="—"></label>' +
					'</div>' +
					'<label class="field"><span>Serial / model number</span><input name="serial" value="' + esc(it.serial) + '" autocapitalize="characters"></label>' +
					photoField('Receipt', receipt, 'receipt', 'receipt') +
				'</details>' +
				'<button class="btn btn-primary btn-block" type="submit" data-save>Save changes</button>' +
			'</form>' +
			'<div class="divider"></div>' +
			'<div class="menu-list">' +
				(!it.out ? '<button class="row" type="button" data-checkout>' + icon('out') + '<span class="row-body">Check out<span class="row-sub"><span>Track who took it</span></span></span></button>' : '') +
				(others.length ? '<button class="row" type="button" data-move>' + icon('move') + '<span class="row-body">Move to another box</span></button>' : '') +
				'<button class="row danger" type="button" data-delete>' + icon('trash') + '<span class="row-body">Delete item</span></button>' +
			'</div>',
			function (el, sheet) {
				var form = $('#item-form', el);
				var saveBtn = $('[data-save]', el);
				var busy = function () { saveBtn.disabled = photo.busy || receipt.busy; };
				bindPhotoField(el, 'photo', photo, busy);
				bindPhotoField(el, 'receipt', receipt, busy);
				bindGallery(el, gallery, function (b) { saveBtn.disabled = b; }, photo);

				form.addEventListener('submit', function (e) {
					e.preventDefault();
					var name = form.name.value.trim();
					if (!name || photo.busy || receipt.busy) { return; }
					var fields = {
						name: name,
						qty: form.qty.value.trim(),
						notes: form.notes.value.trim(),
						tags: cleanTags(form.tags.value),
						value: cleanValue(form.value.value),
						serial: form.serial.value.trim(),
						min_qty: /^\d+$/.test(form.min_qty.value.trim()) ? form.min_qty.value.trim() : '',
						barcode: form.barcode.value.trim()
					};
					if (C.caps.upload) {
						Object.assign(fields, { photo_id: photo.id || 0, thumb: photo.thumb || '', photo: photo.full || '', receipt_id: receipt.id || 0, receipt: receipt.full || '',
							gallery: gallery.map(function (g) { return g.id; }), photos: gallery });
					}
					queueOps(c.id, [{ op: 'update', id: it.id, fields: fields }]);
					sheet.close();
				});
				var ci = $('[data-checkin]', el);
				if (ci) { ci.addEventListener('click', function () { sheet.close(); queueOps(c.id, [{ op: 'checkin', id: it.id }]); toast('Marked “' + it.name + '” as returned'); }); }
				var co = $('[data-checkout]', el);
				if (co) { co.addEventListener('click', function () { sheet.close(); openCheckout(c, it); }); }
				var mv = $('[data-move]', el);
				if (mv) { mv.addEventListener('click', function () { sheet.close(); openMoveItem(c, it); }); }
				$('[data-delete]', el).addEventListener('click', function () { sheet.close(); deleteItem(c.id, it.id); });
			});
	}

	function galleryHtml(list) {
		return list.map(function (g, i) {
			return '<span class="g-item"><img src="' + esc(g.thumb) + '" alt="" data-g-view="' + i + '">' +
				'<button type="button" class="g-x" data-g-remove="' + i + '" aria-label="Remove photo">' + icon('x', 'i-xs') + '</button>' +
				'<button type="button" class="g-star" data-g-main="' + i + '" aria-label="Make main photo">' + icon('star', 'i-xs') + '</button></span>';
		}).join('') + (list.length < 12 ? '<label class="g-add">' + icon('plus', 'i-sm') + '<input type="file" accept="image/*" multiple data-g-input></label>' : '');
	}

	/** Extra photos: add several at once, remove, make one the main photo, or view full size. */
	function bindGallery(root, list, onBusy, main) {
		var box = $('[data-gallery]', root);
		if (!box) { return; }
		var redraw = function () { box.innerHTML = galleryHtml(list); };
		box.addEventListener('change', function (e) {
			if (!e.target.matches('[data-g-input]') || !requireOnline()) { return; }
			var files = Array.prototype.slice.call(e.target.files || []).slice(0, 12 - list.length);
			if (!files.length) { return; }
			onBusy(true);
			box.insertAdjacentHTML('beforeend', '<span class="g-item"><span class="skel" style="width:100%;height:100%"></span></span>');
			files.reduce(function (p, f) {
				return p.then(function () { return uploadPhoto(f).then(function (ph) { list.push({ id: ph.id, thumb: ph.thumb, full: ph.full }); }); });
			}, Promise.resolve()).catch(function (err) { toast(err.message, { error: true }); }).then(function () { onBusy(false); redraw(); });
		});
		box.addEventListener('click', function (e) {
			var rm = e.target.closest('[data-g-remove]');
			var mk = e.target.closest('[data-g-main]');
			var vw = e.target.closest('[data-g-view]');
			if (rm) { list.splice(+rm.dataset.gRemove, 1); redraw(); }
			if (mk && main) {
				var g = list.splice(+mk.dataset.gMain, 1)[0];
				if (main.id) { list.unshift({ id: main.id, thumb: main.thumb, full: main.full }); }
				main.id = g.id; main.thumb = g.thumb; main.full = g.full;
				var t = $('[data-photo="photo"] [data-photo-thumb]', root);
				if (t) { t.innerHTML = '<img src="' + esc(g.thumb) + '" alt="">'; }
				redraw();
				toast('Main photo changed — save to keep it');
			}
			if (vw) { openViewer(list.map(function (x) { return x.full || x.thumb; }), +vw.dataset.gView); }
		});
	}

	function openViewer(urls, start) {
		var i = start || 0;
		var s = openSheet('Photo ' + (i + 1) + ' of ' + urls.length, '<div class="viewer"><img src="' + esc(urls[i]) + '" alt=""></div>' +
			(urls.length > 1 ? '<div class="btn-row"><button class="btn btn-secondary" type="button" data-prev>Previous</button><button class="btn btn-secondary" type="button" data-next>Next</button></div>' : ''));
		var show = function () {
			$('.viewer img', s.el).src = urls[i];
			$('.sheet-head h2', s.el).textContent = 'Photo ' + (i + 1) + ' of ' + urls.length;
		};
		s.el.addEventListener('click', function (e) {
			if (e.target.closest('[data-prev]')) { i = (i - 1 + urls.length) % urls.length; show(); }
			if (e.target.closest('[data-next]')) { i = (i + 1) % urls.length; show(); }
		});
	}

	function openCheckout(c, it) {
		openSheet('Check out “' + it.name + '”',
			'<form id="co-form" autocomplete="off"><label class="field"><span>Who has it?</span><input name="by" value="' + esc(C.user.name) + '"></label>' +
			'<label class="field"><span>Note (optional)</span><input name="note" placeholder="e.g. Lent to Alex, back by Friday"></label>' +
			'<button class="btn btn-primary btn-block" type="submit">' + icon('out', 'i-sm') + ' Check out</button></form>',
			function (el, sheet) {
				var form = $('#co-form', el);
				form.addEventListener('submit', function (e) {
					e.preventDefault();
					queueOps(c.id, [{ op: 'checkout', id: it.id, by: form.by.value.trim(), note: form.note.value.trim() }]);
					sheet.close();
					toast('“' + it.name + '” checked out', { action: 'Undo', onAction: function () { queueOps(c.id, [{ op: 'checkin', id: it.id }]); } });
				});
			});
	}

	function openMoveItem(c, it) {
		var others = S.list.filter(function (o) { return o.id !== c.id && o.can_edit; });
		openSheet('Move “' + it.name + '”',
			'<div class="search-field" style="margin-bottom:10px">' + icon('search', 'i-sm') + '<input type="search" id="move-q" placeholder="Find a box" autocomplete="off"></div>' +
			'<div class="list" id="move-list">' + others.map(function (o) {
				return '<button class="row" type="button" data-to="' + o.id + '" data-search="' + esc(fold(o.title + ' ' + o.location + ' ' + o.number)) + '">' + containerThumb(o) +
					'<span class="row-body"><span class="row-title">' + esc(o.title) + '</span><span class="row-sub"><span>' + esc(o.location || 'No place') + '</span></span></span></button>';
			}).join('') + '</div>',
			function (el, sheet) {
				$('#move-q', el).addEventListener('input', function (e) {
					var q = fold(e.target.value);
					$$('[data-to]', el).forEach(function (b) { b.hidden = !!q && b.dataset.search.indexOf(q) < 0; });
				});
				$('#move-list', el).addEventListener('click', function (e) {
					var b = e.target.closest('[data-to]');
					if (!b || !requireOnline()) { return; }
					var to = parseInt(b.dataset.to, 10);
					b.disabled = true;
					flush(c.id).then(function () {
						return request('POST', apiUrl('containers/' + c.id + '/move-item'), { to: to, item: it.id });
					}).then(function (res) {
						upsertServer(res.from);
						upsertServer(res.to);
						sheet.close();
						render();
						toast('Moved to ' + res.to.title, { action: 'View', onAction: function () { go('/c/' + res.to.id + '?item=' + it.id); } });
					}).catch(function (err) {
						b.disabled = false;
						if (err.data && err.data.container) { upsertServer(err.data.container); sheet.close(); render(); }
						toast(err.message, { error: true });
					});
				});
			});
	}

	function deleteItem(cid, itemId) {
		var c = S.byId[cid];
		var idx = -1;
		c.items.forEach(function (x, i) { if (x.id === itemId) { idx = i; } });
		if (idx < 0) { return; }
		var removed = clone(c.items[idx]);
		queueOps(cid, [{ op: 'remove', id: itemId }]);
		toast('Deleted “' + removed.name + '”', {
			action: 'Undo',
			onAction: function () {
				var out = removed.out;
				queueOps(cid, [{ op: 'add', item: clone(removed), index: idx }].concat(out ? [{ op: 'checkout', id: removed.id, by: out.by, note: out.note }] : []));
			}
		});
	}

	/** Friendly heads-up when a newly added item already exists in another box. */
	function duplicateHint(cid, names) {
		var hits = [];
		names.forEach(function (n) {
			var k = matchKey(n);
			S.list.forEach(function (o) {
				if (o.id !== cid && o.items.some(function (i) { return matchKey(i.name) === k; }) && hits.indexOf(o.title) < 0) { hits.push(o.title); }
			});
		});
		return hits.length ? ' You also have ' + (names.length === 1 ? 'this' : 'some of these') + ' in ' + hits.slice(0, 2).join(' and ') + (hits.length > 2 ? '…' : '') + '.' : '';
	}

	function addItems(cid, list, how) {
		if (!list.length) { return; }
		var ops = list.map(function (x) { return { op: 'add', item: normItem({ id: newId(), name: x.name, qty: x.qty || '', notes: x.notes || '' }) }; });
		queueOps(cid, ops);
		var names = list.map(function (x) { return x.name; });
		var hint = duplicateHint(cid, names);
		if (list.length > 1 || how || hint) {
			toast((list.length === 1 ? 'Added “' + names[0] + '”.' : 'Added ' + list.length + ' items' + (how ? ' ' + how : '') + '.') + hint, {
				action: 'Undo',
				onAction: function () { queueOps(cid, ops.map(function (o) { return { op: 'remove', id: o.item.id }; })); }
			});
		}
		setTimeout(function () {
			var rows = $$('.item-row', $view);
			if (rows.length) { rows[rows.length - 1].scrollIntoView({ block: 'nearest', behavior: 'smooth' }); }
		}, 30);
	}

	/* ---------------------------------------------------------------------
	 * Photo-first adding (with optional AI suggestions)
	 * ------------------------------------------------------------------ */

	function pfRow(r) {
		return '<div class="pf-row"><input type="checkbox" checked aria-label="Include">' +
			'<input class="pf-name" value="' + esc(r.name || '') + '" placeholder="Item"><input class="pf-qty" value="' + esc(r.qty || '') + '" placeholder="Qty" inputmode="numeric">' +
			'<input class="pf-notes" type="hidden" value="' + esc(r.notes || '') + '"></div>';
	}

	function openPhotoAdd(c) {
		if (!requireOnline()) { return; }
		var photo = { id: 0, thumb: '', full: '', busy: false };
		openSheet('Add from photo',
			'<div class="pf-photo" data-pf-photo><label class="pf-take">' + icon('camera') + '<b>Take a photo of the open box</b><span class="muted">or choose one from your library</span><input type="file" accept="image/*" capture="environment" data-pf-input></label></div>' +
			(S.settings.ai ? '<button class="btn btn-secondary btn-block" type="button" data-ai disabled>' + icon('spark', 'i-sm') + ' Suggest items from photo</button>' : '') +
			'<div class="section-head" style="margin-top:16px"><h2>Items</h2><button class="btn btn-ghost btn-sm" type="button" data-pf-addrow>' + icon('plus', 'i-sm') + ' Row</button></div>' +
			'<div id="pf-rows">' + pfRow({}) + pfRow({}) + pfRow({}) + '</div>' +
			'<label class="check-line"><input type="checkbox" data-pf-cover' + (c.photo_id ? '' : ' checked') + '> Use as the box photo</label>' +
			'<button class="btn btn-primary btn-block" type="button" data-pf-save>Add items</button>',
			function (el, sheet) {
				var input = $('[data-pf-input]', el);
				var holder = $('[data-pf-photo]', el);
				var ai = $('[data-ai]', el);
				var rows = $('#pf-rows', el);
				var save = $('[data-pf-save]', el);

				input.addEventListener('change', function () {
					var file = input.files && input.files[0];
					if (!file) { return; }
					photo.busy = true;
					save.disabled = true;
					holder.innerHTML = '<img src="' + URL.createObjectURL(file) + '" alt=""><span class="pf-status">Uploading…</span>';
					uploadPhoto(file).then(function (p) {
						Object.assign(photo, { id: p.id, thumb: p.thumb, full: p.full });
						var st = $('.pf-status', holder);
						if (st) { st.remove(); }
						if (ai) { ai.disabled = false; }
					}).catch(function (err) {
						holder.innerHTML = '<p class="muted pad">' + esc(err.message) + '</p>';
					}).then(function () { photo.busy = false; save.disabled = false; });
				});

				if (ai) {
					ai.addEventListener('click', function () {
						if (!photo.id) { return; }
						ai.disabled = true;
						ai.innerHTML = '<span class="spinner"></span> Looking at your photo…';
						request('POST', apiUrl('ai/suggest'), { photo_id: photo.id, context: c.title }).then(function (res) {
							var kept = $$('.pf-row', rows).filter(function (r) { return $('.pf-name', r).value.trim(); });
							rows.innerHTML = kept.map(function (r) { return r.outerHTML; }).join('') + res.items.map(pfRow).join('');
							ai.innerHTML = icon('check', 'i-sm') + ' ' + plural(res.items.length, 'suggestion', 'suggestions') + ' — untick any that are wrong';
						}).catch(function (err) {
							ai.disabled = false;
							ai.innerHTML = icon('spark', 'i-sm') + ' Suggest items from photo';
							toast(err.message, { error: true });
						});
					});
				}

				$('[data-pf-addrow]', el).addEventListener('click', function () {
					rows.insertAdjacentHTML('beforeend', pfRow({}));
					var all = $$('.pf-name', rows);
					all[all.length - 1].focus();
				});
				rows.addEventListener('keydown', function (e) {
					if (e.key === 'Enter') {
						e.preventDefault();
						var r = e.target.closest('.pf-row');
						var next = r && r.nextElementSibling;
						if (next) { $('.pf-name', next).focus(); } else { $('[data-pf-addrow]', el).click(); }
					}
				});

				save.addEventListener('click', function () {
					if (photo.busy) { return; }
					var list = $$('.pf-row', rows).filter(function (r) { return $('input[type=checkbox]', r).checked && $('.pf-name', r).value.trim(); }).map(function (r) {
						return { name: $('.pf-name', r).value.trim(), qty: $('.pf-qty', r).value.trim(), notes: $('.pf-notes', r).value.trim() };
					});
					if (photo.id && $('[data-pf-cover]', el).checked) { saveContainer(c.id, { photo_id: photo.id }).then(function () { refreshView(); }).catch(function () {}); }
					sheet.close();
					addItems(c.id, list, 'from photo');
				});
			});
	}

	/* ---------------------------------------------------------------------
	 * Voice input: "three extension cords and a hammer"
	 * ------------------------------------------------------------------ */

	var NUMBERS = { a: 1, an: 1, one: 1, two: 2, three: 3, four: 4, five: 5, six: 6, seven: 7, eight: 8, nine: 9, ten: 10, eleven: 11, twelve: 12, thirteen: 13, fourteen: 14, fifteen: 15, sixteen: 16, seventeen: 17, eighteen: 18, nineteen: 19, twenty: 20, thirty: 30, forty: 40, fifty: 50 };
	var GROUPS = { couple: 2, pair: 2, dozen: 12 };

	/** Turn a spoken phrase into items with quantities. */
	function parseSpoken(text) {
		text = String(text || '').toLowerCase().replace(/[.!?]/g, '').replace(/^\s*(please\s+)?(add|put in|plus)\s+/, '').trim();
		return text.split(/\s*(?:,|\band also\b|\band then\b|\band\b|\bplus\b|\balso\b|\bthen\b)\s*/).map(function (part) {
			part = part.trim();
			if (!part) { return null; }
			var qty = '';
			var m = part.match(/^(\d+)\s*(?:x\s+)?(.+)$/);
			if (m) {
				qty = m[1];
				part = m[2];
			} else if ((m = part.match(/^(?:a\s+)?(couple|pair|dozen)\s+(?:of\s+)?(.+)$/))) {
				qty = String(GROUPS[m[1]]);
				part = m[2];
			} else if ((m = part.match(/^([a-z]+)(?:[\s-](one|two|three|four|five|six|seven|eight|nine))?\s+(.+)$/)) && NUMBERS[m[1]] !== undefined) {
				qty = String(NUMBERS[m[1]] + (m[2] ? NUMBERS[m[2]] : 0));
				part = m[3];
			}
			part = part.replace(/^(of|the)\s+/, '').trim();
			if (!part) { return null; }
			return { name: part.charAt(0).toUpperCase() + part.slice(1), qty: qty === '1' ? '' : qty };
		}).filter(Boolean);
	}

	var voice = null;

	function startVoice(c) {
		var Rec = window.SpeechRecognition || window.webkitSpeechRecognition;
		if (!Rec) { toast('Voice input isn’t supported in this browser.', { error: true }); return; }
		stopVoice();
		var rec = new Rec();
		rec.lang = document.documentElement.lang || navigator.language || 'en-US';
		rec.interimResults = true;
		rec.continuous = false;
		var finalText = '';
		var sheet = openSheet('Listening…',
			'<div class="voice"><span class="voice-dot">' + icon('mic') + '</span><p class="voice-text" data-vt>Say what’s going in, e.g. “three extension cords and a hammer”.</p></div>' +
			'<button class="btn btn-primary btn-block" type="button" data-done>Done</button>',
			function (el, api) { $('[data-done]', el).addEventListener('click', function () { try { rec.stop(); } catch (e) { /* stopped */ } api.close(); }); });
		sheet.onClose = function () { try { rec.stop(); } catch (e) { /* stopped */ } };
		rec.onresult = function (e) {
			var interim = '';
			for (var i = e.resultIndex; i < e.results.length; i++) {
				if (e.results[i].isFinal) { finalText += e.results[i][0].transcript + ' '; } else { interim += e.results[i][0].transcript; }
			}
			var t = $('[data-vt]', sheet.el);
			if (t) { t.textContent = (finalText + interim).trim() || '…'; }
		};
		rec.onerror = function (e) {
			sheet.close();
			if (e.error !== 'aborted') {
				toast(e.error === 'not-allowed' ? 'Microphone access was blocked. Allow it in your browser settings.' : 'Didn’t catch that — try again.', { error: true });
			}
		};
		rec.onend = function () {
			voice = null;
			sheet.close();
			var items = parseSpoken(finalText);
			if (items.length) { addItems(c.id, items, 'by voice'); }
		};
		voice = rec;
		rec.start();
	}
	function stopVoice() {
		if (voice) { try { voice.abort(); } catch (e) { /* noop */ } voice = null; }
	}

	/* ---------------------------------------------------------------------
	 * Box sheets
	 * ------------------------------------------------------------------ */

	function roomsDatalist() {
		var rooms = [];
		S.list.forEach(function (c) { if (c.dest && rooms.indexOf(c.dest) < 0) { rooms.push(c.dest); } });
		return '<datalist id="si-rooms">' + rooms.map(function (r) { return '<option value="' + esc(r) + '">'; }).join('') + '</datalist>';
	}

	function containerFields(c, photo, placeId) {
		return '<label class="field"><span>Name</span><input name="title" required value="' + esc(c ? c.title : '') + '" placeholder="e.g. Camping gear"></label>' +
			placeField(c ? c.location_id : (placeId || 0)) +
			'<label class="field"><span>Notes</span><textarea name="description" placeholder="Optional">' + esc(c ? c.description : '') + '</textarea></label>' +
			(S.settings.moving && S.settings.moving.active ? '<label class="field"><span>Destination room</span><input name="dest" list="si-rooms" value="' + esc(c ? c.dest : '') + '" placeholder="e.g. Kitchen">' + roomsDatalist() + '</label>' : '') +
			collectionField(c) +
			photoField('Box photo', photo, 'photo');
	}

	function collectionField(c) {
		var cur = c ? c.collection_id : (S.collection && S.collection !== 'private' ? +S.collection : 0);
		var priv = c ? c.private : S.collection === 'private';
		var owner = '';
		if (c && S.settings.manage && S.people) {
			owner = '<label class="field"><span>Owner</span><select name="owner">' + S.people.map(function (p) {
				return '<option value="' + p.id + '"' + (p.id === c.owner_id ? ' selected' : '') + '>' + esc(p.name) + '</option>';
			}).join('') + '</select><span class="hint">Give this box to someone else.</span></label>';
		}
		return '<label class="field"><span>Collection</span><select name="collection_id"><option value="0">None</option>' +
			S.collections.map(function (col) { return '<option value="' + col.id + '"' + (col.id === cur ? ' selected' : '') + '>' + esc(col.name) + (col.restricted ? ' 🔒' : '') + '</option>'; }).join('') +
			'</select></label>' +
			'<label class="check-line"><input type="checkbox" name="private"' + (priv ? ' checked' : '') + '> ' + icon('lock', 'i-sm') + ' Private — only you can see it</label>' + owner;
	}
	function collectionPatch(form) {
		var p = { collection_id: parseInt(form.collection_id.value, 10) || 0, private: form.private.checked };
		if (form.owner) { p.owner = parseInt(form.owner.value, 10); }
		return p;
	}

	function afterPlaceChange(patch) {
		return patch.location ? request('GET', apiUrl('places')).then(function (p) { S.places = p; }) : Promise.resolve();
	}

	function openEditContainer(c) {
		if (S.settings.manage && !S.people && !S.offline) {
			request('GET', apiUrl('people')).then(function (p) { S.people = p; openEditContainer(c); }).catch(function () { S.people = []; openEditContainer(c); });
			return;
		}
		var photo = { id: c.photo_id, thumb: c.thumb, full: c.photo, busy: false };
		openSheet('Edit box',
			'<form id="c-form" autocomplete="off">' + containerFields(c, photo) +
				(C.caps.publish ? '<div class="field"><span>Visibility</span><div class="seg">' +
					'<label><input type="radio" name="status" value="publish"' + (c.status === 'publish' ? ' checked' : '') + '><span>Published</span></label>' +
					'<label><input type="radio" name="status" value="draft"' + (c.status !== 'publish' ? ' checked' : '') + '><span>Draft</span></label>' +
				'</div><span class="hint">Drafts are hidden from anyone scanning the label who isn’t an editor.</span></div>' : '') +
				'<button class="btn btn-primary btn-block" type="submit" data-save>Save</button>' +
			'</form>',
			function (el, sheet) {
				var form = $('#c-form', el);
				var saveBtn = $('[data-save]', el);
				bindPlaceField(form);
				bindPhotoField(el, 'photo', photo, function (b) { saveBtn.disabled = b; });
				form.addEventListener('submit', function (e) {
					e.preventDefault();
					if (photo.busy) { return; }
					var patch = Object.assign({ title: form.title.value.trim(), description: form.description.value.trim() }, placePatch(form), collectionPatch(form));
					if (!patch.title) { return; }
					if (form.dest) { patch.dest = form.dest.value.trim(); }
					if (C.caps.upload) { patch.photo_id = photo.id || 0; }
					if (C.caps.publish && form.status) { patch.status = form.status.value; }
					saveBtn.disabled = true;
					saveContainer(c.id, patch).then(function () { return afterPlaceChange(patch); }).then(function () {
						sheet.close();
						render();
						toast('Saved');
					}).catch(function () { saveBtn.disabled = false; });
				});
			});
	}

	function openNewContainer(placeId, labelCode) {
		if (!C.caps.use || !requireOnline()) { return; }
		var photo = { id: 0, thumb: '', busy: false };
		openSheet(labelCode ? 'New box for this label' : 'New box',
			'<form id="new-form" autocomplete="off">' + containerFields(null, photo, placeId) +
				'<button class="btn btn-primary btn-block" type="submit" data-save>Create box</button>' +
			'</form>',
			function (el, sheet) {
				var form = $('#new-form', el);
				var saveBtn = $('[data-save]', el);
				bindPlaceField(form);
				bindPhotoField(el, 'photo', photo, function (b) { saveBtn.disabled = b; });
				setTimeout(function () { form.title.focus(); }, 300);
				form.addEventListener('submit', function (e) {
					e.preventDefault();
					if (photo.busy) { return; }
					var body = Object.assign({ title: form.title.value.trim(), description: form.description.value.trim() }, placePatch(form), collectionPatch(form));
					if (!body.title) { return; }
					if (form.dest) { body.dest = form.dest.value.trim(); }
					if (photo.id) { body.photo_id = photo.id; }
					if (labelCode) { body.code = labelCode; }
					saveBtn.disabled = true;
					var created;
					request('POST', apiUrl('containers'), body).then(function (c) {
						created = c;
						upsertServer(c);
						return afterPlaceChange(body);
					}).then(function () {
						sheet.close();
						go('/c/' + created.id);
						if (labelCode) {
							toast((created.number ? 'Box #' + created.number : 'Box') + ' created — the label is ready to use');
						} else {
							toast((created.number ? 'Box #' + created.number : 'Box') + ' created', { action: 'Print label', onAction: function () { printLabel(created.id); } });
						}
						setTimeout(function () { var n = $('#add-item input[name=name]'); if (n) { n.focus(); } }, 350);
					}).catch(function (err) {
						saveBtn.disabled = false;
						toast(err.message, { error: true });
					});
				});
			});
	}

	function printLabel(id) { window.open(C.links.print + '&ids=' + encodeURIComponent(id), '_blank'); }

	/** A pre-printed label nobody has used yet. */
	function openClaim(code) {
		openSheet('New label',
			'<div class="claim"><span class="empty-icon">' + icon('qr') + '</span><p><b>' + esc(formatCode(code)) + '</b><br><span class="muted">This label isn’t attached to a box yet.</span></p></div>' +
			'<div class="menu-list">' +
				'<button class="row" type="button" data-claim="new">' + icon('plus') + '<span class="row-body">Create a new box<span class="row-sub"><span>The label becomes this box’s label</span></span></span></button>' +
				'<button class="row" type="button" data-claim="existing">' + icon('swap') + '<span class="row-body">Replace an existing box’s label<span class="row-sub"><span>For a lost or damaged label — the old one stops working</span></span></span></button>' +
			'</div>',
			function (el, sheet) {
				el.addEventListener('click', function (e) {
					var b = e.target.closest('[data-claim]');
					if (!b) { return; }
					sheet.close();
					if (b.dataset.claim === 'new') { openNewContainer(0, code); } else { openRelabel(code); }
				});
			});
	}

	function openRelabel(code) {
		var boxes = S.list.filter(function (o) { return o.can_edit; });
		openSheet('Which box gets this label?',
			'<div class="search-field" style="margin-bottom:10px">' + icon('search', 'i-sm') + '<input type="search" id="rl-q" placeholder="Find a box" autocomplete="off"></div>' +
			'<div class="list" id="rl-list">' + boxes.map(function (o) {
				return '<button class="row" type="button" data-to="' + o.id + '" data-search="' + esc(fold(o.title + ' ' + o.location + ' ' + o.number)) + '">' + containerThumb(o) +
					'<span class="row-body"><span class="row-title">' + esc(o.title) + '</span><span class="row-sub"><span>' + esc(o.location || 'No place') + '</span></span></span></button>';
			}).join('') + '</div>',
			function (el, sheet) {
				$('#rl-q', el).addEventListener('input', function (e) {
					var q = fold(e.target.value);
					$$('[data-to]', el).forEach(function (b) { b.hidden = !!q && b.dataset.search.indexOf(q) < 0; });
				});
				$('#rl-list', el).addEventListener('click', function (e) {
					var b = e.target.closest('[data-to]');
					if (!b) { return; }
					var box = S.byId[parseInt(b.dataset.to, 10)];
					sheet.close();
					confirmSheet('Use this label for “' + box.title + '”?', 'Its current label will stop working.', 'Use label', false).then(function (ok) {
						if (!ok || !requireOnline()) { return; }
						request('POST', apiUrl('containers/' + box.id + '/relabel'), { code: code }).then(function (fresh) {
							upsertServer(fresh);
							go('/c/' + fresh.id);
							toast('Label replaced');
						}).catch(function (err) { toast(err.message, { error: true }); });
					});
				});
			});
	}

	function selectedIds() { return Object.keys(S.selected).map(Number); }

	function runBulk(body, msg) {
		if (!requireOnline()) { return Promise.resolve(); }
		return request('POST', apiUrl('bulk'), Object.assign({ ids: selectedIds() }, body)).then(function (res) {
			S.places = res.places || S.places;
			setServer(res.containers);
			S.selecting = false;
			S.selected = {};
			render();
			toast(msg(res.done.length) + (res.skipped ? ' (' + res.skipped + ' skipped)' : ''));
		}).catch(function (err) { toast(err.message, { error: true }); });
	}

	function openBulk(op) {
		var n = selectedIds().length;
		if (!n) { return; }
		if (op === 'print') { window.open(C.links.print + '&ids=' + selectedIds().join(','), '_blank'); return; }
		if (op === 'place') {
			openSheet('Move ' + plural(n, 'box', 'boxes'), '<form id="bk-form">' + placeField(0).replace('No place', 'No place (remove)') + '<button class="btn btn-primary btn-block" type="submit">Move</button></form>', function (el, sheet) {
				var f = $('#bk-form', el);
				bindPlaceField(f);
				f.addEventListener('submit', function (e) {
					e.preventDefault();
					var p = placePatch(f);
					sheet.close();
					runBulk({ set: p.location ? { location: p.location } : { location_id: p.location_id } }, function (k) { return 'Moved ' + plural(k, 'box', 'boxes'); });
				});
			});
		}
		if (op === 'collection') {
			openSheet('Collection for ' + plural(n, 'box', 'boxes'), '<div class="menu-list">' +
				'<button class="row" type="button" data-col="0">' + icon('x') + '<span class="row-body">No collection</span></button>' +
				S.collections.map(function (col) { return '<button class="row" type="button" data-col="' + col.id + '">' + icon(col.restricted ? 'lock' : 'folder') + '<span class="row-body">' + esc(col.name) + '</span></button>'; }).join('') +
				'</div>', function (el, sheet) {
				el.addEventListener('click', function (e) {
					var b = e.target.closest('[data-col]');
					if (!b) { return; }
					sheet.close();
					runBulk({ set: { collection_id: parseInt(b.dataset.col, 10) } }, function (k) { return 'Updated ' + plural(k, 'box', 'boxes'); });
				});
			});
		}
		if (op === 'privacy') {
			openSheet('Privacy for ' + plural(n, 'box', 'boxes'), '<div class="menu-list">' +
				'<button class="row" type="button" data-priv="1">' + icon('lock') + '<span class="row-body">Make private<span class="row-sub"><span>Only the owner can see them</span></span></span></button>' +
				'<button class="row" type="button" data-priv="0">' + icon('user') + '<span class="row-body">Not private</span></button></div>', function (el, sheet) {
				el.addEventListener('click', function (e) {
					var b = e.target.closest('[data-priv]');
					if (!b) { return; }
					sheet.close();
					runBulk({ set: { private: b.dataset.priv === '1' } }, function (k) { return 'Updated ' + plural(k, 'box', 'boxes'); });
				});
			});
		}
		if (op === 'more') {
			openSheet(plural(n, 'box', 'boxes'), '<div class="menu-list">' +
				(S.settings.manage ? '<button class="row" type="button" data-m="owner">' + icon('user') + '<span class="row-body">Give to someone else</span></button>' : '') +
				(S.settings.moving && S.settings.moving.active ? '<button class="row" type="button" data-m="packed">' + icon('truck') + '<span class="row-body">Mark as packed</span></button>' : '') +
				'<button class="row" type="button" data-m="report">' + icon('report') + '<span class="row-body">Contents report</span></button>' +
				(C.caps.delete ? '<button class="row danger" type="button" data-m="delete">' + icon('trash') + '<span class="row-body">Delete</span></button>' : '') +
				'</div>', function (el, sheet) {
				el.addEventListener('click', function (e) {
					var b = e.target.closest('[data-m]');
					if (!b) { return; }
					sheet.close();
					if (b.dataset.m === 'packed') { runBulk({ set: { move_status: 'packed' } }, function (k) { return plural(k, 'box', 'boxes') + ' packed'; }); }
					if (b.dataset.m === 'report') { window.open(C.links.reportPrint + '&ids=' + selectedIds().join(','), '_blank'); }
					if (b.dataset.m === 'delete') {
						confirmSheet('Delete ' + plural(n, 'box', 'boxes') + '?', 'They’ll be moved to the WordPress trash and their labels will stop working.', 'Delete', true).then(function (ok) {
							if (ok) { runBulk({ delete: true }, function (k) { return 'Deleted ' + plural(k, 'box', 'boxes'); }); }
						});
					}
					if (b.dataset.m === 'owner') {
						request('GET', apiUrl('people')).then(function (people) {
							openSheet('Give to…', '<div class="menu-list">' + people.map(function (p) {
								return '<button class="row" type="button" data-owner="' + p.id + '"><img class="avatar-sm" src="' + esc(p.avatar) + '" alt=""><span class="row-body">' + esc(p.name) + '</span></button>';
							}).join('') + '</div>', function (el2, s2) {
								el2.addEventListener('click', function (ev) {
									var o = ev.target.closest('[data-owner]');
									if (!o) { return; }
									s2.close();
									runBulk({ set: { owner: parseInt(o.dataset.owner, 10) } }, function (k) { return 'Handed over ' + plural(k, 'box', 'boxes'); });
								});
							});
						}).catch(function (err) { toast(err.message, { error: true }); });
					}
				});
			});
		}
	}

	function openCollections() {
		if (!requireOnline()) { return; }
		openSheet('Collections',
			'<p class="muted" style="margin:0 0 12px">Group boxes — like “Mum’s things” or “Workshop” — and choose who can see them.</p>' +
			(S.collections.length ? '<div class="list">' + S.collections.map(function (col) {
				return '<button class="row" type="button" data-edit-col="' + col.id + '">' + '<span class="thumb place">' + icon(col.restricted ? 'lock' : 'folder', 'i-sm') + '</span>' +
					'<span class="row-body"><span class="row-title">' + esc(col.name) + '</span><span class="row-sub"><span>' + plural(col.count, 'box', 'boxes') + (col.restricted ? ' · ' + plural(col.members.length, 'member', 'members') : ' · everyone') + '</span></span></span>' + icon('chevR', 'i-sm chev') + '</button>';
			}).join('') + '</div>' : '') +
			'<button class="btn btn-secondary btn-block" type="button" data-new-col style="margin-top:12px">' + icon('plus', 'i-sm') + ' New collection</button>',
			function (el, sheet) {
				el.addEventListener('click', function (e) {
					var ed = e.target.closest('[data-edit-col]');
					if (ed) { sheet.close(); openCollectionForm(S.collections.filter(function (x) { return x.id === +ed.dataset.editCol; })[0]); }
					if (e.target.closest('[data-new-col]')) { sheet.close(); openCollectionForm(null); }
				});
			});
	}

	function openCollectionForm(col) {
		request('GET', apiUrl('people')).then(function (people) {
			var members = col ? col.members : [S.settings.me];
			openSheet(col ? 'Edit collection' : 'New collection',
				'<form id="col-form" autocomplete="off"><label class="field"><span>Name</span><input name="name" required value="' + esc(col ? col.name : '') + '" placeholder="e.g. Mum’s things"></label>' +
				'<label class="check-line"><input type="checkbox" name="restricted"' + (col && col.restricted ? ' checked' : '') + '> ' + icon('lock', 'i-sm') + ' Only members can see these boxes</label>' +
				'<div class="field" data-members' + (col && col.restricted ? '' : ' hidden') + '><span>Members</span><div class="list">' + people.map(function (p) {
					return '<label class="row"><input type="checkbox" name="m" value="' + p.id + '"' + (members.indexOf(p.id) >= 0 ? ' checked' : '') + '><img class="avatar-sm" src="' + esc(p.avatar) + '" alt=""><span class="row-body">' + esc(p.name) + (p.id === S.settings.me ? ' (you)' : '') + '</span></label>';
				}).join('') + '</div></div>' +
				'<button class="btn btn-primary btn-block" type="submit" data-save>' + (col ? 'Save' : 'Create collection') + '</button></form>',
				function (el, sheet) {
					var f = $('#col-form', el);
					f.restricted.addEventListener('change', function () { $('[data-members]', el).hidden = !f.restricted.checked; });
					f.addEventListener('submit', function (e) {
						e.preventDefault();
						var body = { name: f.name.value.trim(), restricted: f.restricted.checked, members: $$('input[name=m]:checked', el).map(function (x) { return +x.value; }) };
						if (!body.name) { return; }
						$('[data-save]', el).disabled = true;
						request('POST', apiUrl(col ? 'collections/' + col.id : 'collections'), body).then(function (res) {
							S.collections = res.collections;
							setServer(res.containers);
							sheet.close();
							render();
							toast(col ? 'Collection saved' : 'Collection created');
						}).catch(function (err) { $('[data-save]', el).disabled = false; toast(err.message, { error: true }); });
					});
				});
		}).catch(function (err) { toast(err.message, { error: true }); });
	}

	function shareOrCopy(title, url) {
		if (navigator.share) {
			navigator.share({ title: title, url: url }).catch(function () {});
		} else if (navigator.clipboard) {
			navigator.clipboard.writeText(url).then(function () { toast('Link copied'); }, function () { toast(url); });
		} else {
			toast(url);
		}
	}

	function openQr(c) {
		openSheet('QR label',
			'<div class="qr-card"><div data-qrsi-qr="' + esc(c.url) + '"></div></div>' +
			'<div class="qr-code-text">' + esc(formatCode(c.code)) + (c.number ? ' · #' + c.number : '') + '</div>' +
			'<div class="btn-row" style="margin-bottom:10px">' +
				'<button class="btn btn-secondary" type="button" data-share>' + icon('link', 'i-sm') + ' Share list</button>' +
				'<button class="btn btn-primary" type="button" data-print>' + icon('print', 'i-sm') + ' Print</button>' +
			'</div>' +
			'<a class="btn btn-ghost btn-block" href="' + esc(c.url) + '" target="_blank" rel="noopener">' + icon('external', 'i-sm') + ' Open the page this label shows</a>',
			function (el) {
				if (window.qrsiRenderQr) { window.qrsiRenderQr(el); }
				$('[data-share]', el).addEventListener('click', function () { openShare('container', c.id, c.title); });
				$('[data-print]', el).addEventListener('click', function () { printLabel(c.id); });
			});
	}

	/** Create a read-only link that expires. */
	function openShare(scope, id, name) {
		if (!requireOnline()) { return; }
		openSheet('Share a read-only link',
			'<p class="muted" style="margin:0 0 14px">Anyone with the link can see ' + (scope === 'all' ? 'all your boxes' : '“' + esc(name) + '”') + ' and what’s inside — without logging in — until it expires. They can’t change anything.</p>' +
			'<form id="share-form"><div class="field"><span>Expires after</span><div class="seg seg3">' +
				[1, 7, 30].map(function (d) { return '<label><input type="radio" name="days" value="' + d + '"' + (d === 7 ? ' checked' : '') + '><span>' + plural(d, 'day', 'days') + '</span></label>'; }).join('') +
			'</div></div>' +
			'<label class="field"><span>Note (only you see this)</span><input name="label" placeholder="e.g. Movers"></label>' +
			'<button class="btn btn-primary btn-block" type="submit" data-save>' + icon('link', 'i-sm') + ' Create link</button></form>',
			function (el, sheet) {
				var form = $('#share-form', el);
				form.addEventListener('submit', function (e) {
					e.preventDefault();
					$('[data-save]', el).disabled = true;
					request('POST', apiUrl('shares'), { scope: scope, id: id, days: parseInt(form.days.value, 10), label: form.label.value.trim() }).then(function (s) {
						$('.sheet-body', sheet.el).innerHTML = '<div class="share-result"><span class="empty-icon">' + icon('check') + '</span><p><b>Link ready</b><br><span class="muted">Expires ' + esc(new Date(s.expires * 1000).toLocaleDateString()) + '</span></p>' +
							'<input class="share-url" readonly value="' + esc(s.url) + '"></div>' +
							'<div class="btn-row"><button class="btn btn-secondary" type="button" data-copy>' + icon('copy', 'i-sm') + ' Copy</button>' +
							'<button class="btn btn-primary" type="button" data-send>' + icon('share', 'i-sm') + ' Send</button></div>';
						$('[data-copy]', sheet.el).addEventListener('click', function () {
							$('.share-url', sheet.el).select();
							(navigator.clipboard ? navigator.clipboard.writeText(s.url) : Promise.reject()).then(function () { toast('Link copied'); }, function () { document.execCommand('copy'); toast('Link copied'); });
						});
						$('[data-send]', sheet.el).addEventListener('click', function () { shareOrCopy(name, s.url); });
					}).catch(function (err) {
						$('[data-save]', el).disabled = false;
						toast(err.message, { error: true });
					});
				});
			});
	}

	function openShares() {
		if (!requireOnline()) { return; }
		var s = openSheet('Share links', '<div id="share-list"><div class="skel" style="height:44px"></div></div>' +
			'<button class="btn btn-secondary btn-block" type="button" data-all style="margin-top:12px">' + icon('link', 'i-sm') + ' Share everything</button>',
			function (el, sheet) {
				$('[data-all]', el).addEventListener('click', function () { sheet.close(); openShare('all', 0, 'Everything'); });
			});
		var draw = function (list) {
			var box = $('#share-list', s.el);
			if (!box) { return; }
			box.innerHTML = list.length ? '<div class="list">' + list.map(function (x) {
				return '<div class="row"><span class="row-body"><span class="row-title">' + esc(x.name) + '</span><span class="row-sub"><span>' + (x.label ? esc(x.label) + ' · ' : '') + 'expires ' + esc(new Date(x.expires * 1000).toLocaleDateString()) + '</span></span></span>' +
					'<button class="btn btn-ghost btn-sm" type="button" data-copy="' + esc(x.url) + '">Copy</button><button class="btn btn-ghost btn-sm danger" type="button" data-revoke="' + esc(x.token) + '">Turn off</button></div>';
			}).join('') + '</div>' : '<p class="muted">No active links.</p>';
		};
		request('GET', apiUrl('shares')).then(draw).catch(function (err) { toast(err.message, { error: true }); });
		s.el.addEventListener('click', function (e) {
			var cp = e.target.closest('[data-copy]');
			if (cp && cp.dataset.copy) { shareOrCopy('SI Storage', cp.dataset.copy); }
			var rv = e.target.closest('[data-revoke]');
			if (rv) { request('DELETE', apiUrl('shares/' + rv.dataset.revoke)).then(function (list) { draw(list); toast('Link turned off'); }).catch(function (err) { toast(err.message, { error: true }); }); }
		});
	}

	function openHistory(c) {
		var s = openSheet('History', '<div id="hist"><div class="skel" style="height:44px"></div></div>');
		loadActivity($('#hist', s.el), c.id);
	}

	function openContainerMenu(c) {
		var canEdit = c.can_edit && C.caps.use;
		openSheet(c.title,
			'<div class="menu-list">' +
				(canEdit ? '<button class="row" type="button" data-m="edit">' + icon('edit') + '<span class="row-body">Edit box</span></button>' : '') +
				'<button class="row" type="button" data-m="qr">' + icon('qr') + '<span class="row-body">Show QR label</span></button>' +
				'<button class="row" type="button" data-m="print">' + icon('print') + '<span class="row-body">Print label</span></button>' +
				'<button class="row" type="button" data-m="share">' + icon('link') + '<span class="row-body">Share a read-only link</span></button>' +
				'<button class="row" type="button" data-m="history">' + icon('clock') + '<span class="row-body">History</span></button>' +
				'<a class="row" href="' + esc(C.links.edit + c.id) + '" target="_blank" rel="noopener">' + icon('external') + '<span class="row-body">Open in WordPress</span></a>' +
				(canEdit && C.caps.delete ? '<button class="row danger" type="button" data-m="delete">' + icon('trash') + '<span class="row-body">Delete box</span></button>' : '') +
			'</div>',
			function (el, sheet) {
				el.addEventListener('click', function (e) {
					var b = e.target.closest('[data-m]');
					if (!b) { return; }
					sheet.close();
					var m = b.dataset.m;
					if (m === 'edit') { openEditContainer(c); }
					if (m === 'qr') { openQr(c); }
					if (m === 'print') { printLabel(c.id); }
					if (m === 'share') { openShare('container', c.id, c.title); }
					if (m === 'history') { openHistory(c); }
					if (m === 'delete') {
						confirmSheet('Delete box?', '“' + c.title + '” and its ' + plural(c.items.length, 'item', 'items') + ' will be moved to the WordPress trash. Its printed label will stop working.', 'Delete', true).then(function (ok) {
							if (!ok || !requireOnline()) { return; }
							request('DELETE', apiUrl('containers/' + c.id)).then(function () {
								removeContainer(c.id);
								go('/', true);
								toast('Box deleted');
							}).catch(function (err) { toast(err.message, { error: true }); });
						});
					}
				});
			});
	}

	function openPlaceMenu(p) {
		openSheet(p.name,
			'<div class="menu-list">' +
				'<button class="row" type="button" data-m="edit">' + icon('edit') + '<span class="row-body">Rename or move</span></button>' +
				'<button class="row" type="button" data-m="qr">' + icon('qr') + '<span class="row-body">Show QR label</span></button>' +
				'<button class="row" type="button" data-m="share">' + icon('link') + '<span class="row-body">Share a read-only link</span></button>' +
			'</div>',
			function (el, sheet) {
				el.addEventListener('click', function (e) {
					var b = e.target.closest('[data-m]');
					if (!b) { return; }
					sheet.close();
					if (b.dataset.m === 'edit') { openPlaceForm(p); }
					if (b.dataset.m === 'qr') { openPlaceQr(p); }
					if (b.dataset.m === 'share') { openShare('place', p.id, p.name); }
				});
			});
	}

	function setMoving(patch) {
		if (!requireOnline()) { return Promise.resolve(); }
		return request('POST', apiUrl('moving'), patch).then(function (settings) {
			S.settings = settings;
			rebuild();
			render();
		}).catch(function (err) { toast(err.message, { error: true }); });
	}

	function openMovingMenu() {
		var m = S.settings.moving || {};
		openSheet('Moving mode',
			'<form id="mv-form"><label class="field"><span>Move name</span><input name="name" value="' + esc(m.name || '') + '" placeholder="e.g. To Oak Avenue"></label>' +
			'<button class="btn btn-primary btn-block" type="submit">Save</button></form><div class="divider"></div>' +
			'<div class="menu-list">' +
				'<a class="row" href="' + esc(C.links.print + '&ids=all') + '" target="_blank" rel="noopener">' + icon('print') + '<span class="row-body">Print all labels (with box numbers)</span></a>' +
				'<button class="row" type="button" data-m="reset">' + icon('refresh') + '<span class="row-body">Clear all statuses</span></button>' +
				'<button class="row danger" type="button" data-m="toggle">' + icon('x') + '<span class="row-body">' + (m.active ? 'Turn moving mode off' : 'Turn moving mode on') + '</span></button>' +
			'</div>',
			function (el, sheet) {
				$('#mv-form', el).addEventListener('submit', function (e) {
					e.preventDefault();
					setMoving({ name: e.target.name.value.trim() }).then(function () { sheet.close(); });
				});
				el.addEventListener('click', function (e) {
					var b = e.target.closest('[data-m]');
					if (!b) { return; }
					sheet.close();
					if (b.dataset.m === 'toggle') { setMoving({ active: !m.active }); }
					if (b.dataset.m === 'reset') {
						confirmSheet('Clear all statuses?', 'Every box goes back to “To do”.', 'Clear', true).then(function (ok) {
							if (ok) { setMoving({ reset: true }).then(function () { return sync(true); }); }
						});
					}
				});
			});
	}

	function openSetDest(c) {
		openSheet('Destination room',
			'<form id="dest-form"><label class="field"><span>Room at the new place</span><input name="dest" list="si-rooms" value="' + esc(c.dest) + '" placeholder="e.g. Kitchen">' + roomsDatalist() + '</label>' +
			'<button class="btn btn-primary btn-block" type="submit">Save</button></form>',
			function (el, sheet) {
				var f = $('#dest-form', el);
				setTimeout(function () { f.dest.focus(); }, 300);
				f.addEventListener('submit', function (e) {
					e.preventDefault();
					saveContainer(c.id, { dest: f.dest.value.trim() }).then(function () { sheet.close(); render(); }).catch(function () {});
				});
			});
	}

	function openAccount() {
		var pending = pendingCount();
		openSheet('Account',
			'<div class="account"><img src="' + esc(C.user.avatar) + '" alt=""><div><b>' + esc(C.user.name) + '</b><span>' + esc(C.siteName) + '</span></div></div>' +
			'<div class="menu-list menu-group">' +
				'<button class="row" type="button" data-a="refresh">' + icon('refresh') + '<span class="row-body">Sync now' + (pending ? ' <span class="badge">' + pending + ' waiting</span>' : '') + '</span></button>' +
				(!isInstalled() ? '<button class="row" type="button" data-a="install">' + icon('phone') + '<span class="row-body">Install on this phone' + (inOtherApp() ? '<span class="row-sub"><span>Not installed: you’re inside another app’s window</span></span>' : '') + '</span></button>'
					: '<button class="row installed" type="button" data-a="findicon">' + icon('check') + '<span class="row-body">Installed on this device<span class="row-sub"><span>Can’t find the icon? Tap here</span></span></span></button>') +
			'</div><div class="menu-list menu-group">' +
				'<a class="row" href="#/moving">' + icon('truck') + '<span class="row-body">Moving mode' + (S.settings.moving && S.settings.moving.active ? ' <span class="badge on">On</span>' : '') + '</span></a>' +
				'<button class="row" type="button" data-a="shares">' + icon('link') + '<span class="row-body">Share links</span></button>' +
				'<button class="row" type="button" data-a="collections">' + icon('folder') + '<span class="row-body">Collections</span></button>' +
				'<button class="row" type="button" data-a="appearance">' + icon('palette') + '<span class="row-body">Appearance<span class="row-sub"><span>Color theme, light or dark, layout, text size</span></span></span></button>' +
			'</div><div class="menu-list menu-group">' +
				'<a class="row" href="' + esc(C.links.labels) + '" target="_blank" rel="noopener">' + icon('qr') + '<span class="row-body">Print blank labels</span></a>' +
				'<a class="row" href="' + esc(C.links.print + '&ids=all') + '" target="_blank" rel="noopener">' + icon('print') + '<span class="row-body">Print all labels</span></a>' +
				'<a class="row" href="' + esc(C.links.report) + '" target="_blank" rel="noopener">' + icon('report') + '<span class="row-body">Contents &amp; insurance report</span></a>' +
				'<a class="row" href="' + esc(C.links.importExp) + '" target="_blank" rel="noopener">' + icon('swap') + '<span class="row-body">Import / export CSV</span></a>' +
			'</div><div class="menu-list menu-group">' +
				(C.links.help ? '<a class="row" href="' + esc(C.links.help) + '">' + icon('help') + '<span class="row-body">Help &amp; user guide</span></a>' : '') +
				'<a class="row" href="' + esc(C.links.admin) + '" target="_blank" rel="noopener">' + icon('grid') + '<span class="row-body">WordPress dashboard</span></a>' +
			'</div><div class="menu-list menu-group">' +
				'<a class="row danger" href="' + esc(C.links.logout) + '">' + icon('logout') + '<span class="row-body">Log out</span></a>' +
			'</div>' +
			'<p style="text-align:center;color:var(--muted);font-size:12.5px;margin:14px 0 0">SI Storage ' + esc(C.version) + (S.lastSync ? ' · Synced ' + new Date(S.lastSync).toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' }) : '') + '</p>',
			function (el, sheet) {
				el.addEventListener('click', function (e) {
					if (e.target.closest('a[href^="#"]')) { sheet.close(); return; }
					var b = e.target.closest('[data-a]');
					if (!b) { return; }
					sheet.close();
					if (b.dataset.a === 'refresh') { sync().then(function () { if (!S.offline) { toast('Up to date'); } }); }
					if (b.dataset.a === 'install') { promptInstall(); }
					if (b.dataset.a === 'shares') { openShares(); }
					if (b.dataset.a === 'collections') { openCollections(); }
					if (b.dataset.a === 'appearance') { openAppearance(); }
					if (b.dataset.a === 'findicon') { openFindIcon(); }
				});
			});
	}

	/** Android address that opens this page in a normal Chrome tab, outside any installed app's window. */
	function chromeIntentUrl() {
		return 'intent://' + location.host + location.pathname + location.search + '#Intent;scheme=https;package=com.android.chrome;S.browser_fallback_url=' + encodeURIComponent(location.href.split('#')[0]) + ';end';
	}

	function promptInstall() {
		if (inOtherApp() || (isStandalone() && !S.installPrompt)) {
			openSheet('Install SI Storage',
				'<p class="muted" style="margin:0 0 12px">This window looks like an installed app, but SI Storage itself isn’t installed on this phone (for example, it opened inside another app or a shortcut from this website). To install it properly:</p>' +
				(isAndroid()
					? '<a class="btn btn-primary btn-block" href="' + esc(chromeIntentUrl()) + '">Open in Chrome</a>' +
						'<ol class="steps" style="margin-top:14px"><li>In the Chrome tab that opens, tap the <b>⋮</b> menu.</li><li>Tap <b>Install app</b> (or <b>Add to Home screen</b> → <b>Install</b>).</li><li>Open SI Storage from the new icon from now on.</li></ol>' +
						'<p class="muted" style="margin:0">If the button doesn’t work: open Chrome yourself, type <b>' + esc(location.host + location.pathname) + '</b> in the address bar, then follow the steps above.</p>'
					: '<ol class="steps"><li>Open your browser (Chrome or Edge) and go to <b>' + esc(location.host + location.pathname) + '</b>.</li><li>Use the browser’s menu to choose <b>Install app</b>.</li></ol>'));
			return;
		}
		if (S.installPrompt) {
			S.installPrompt.prompt();
			S.installPrompt.userChoice.then(function () { S.installPrompt = null; updateBanners(); });
			return;
		}
		openSheet('Install SI Storage',
			isIOS()
				? '<ol class="steps"><li>Open this page in <b>Safari</b>.</li><li>Tap the <b>Share</b> button ' + icon('share', 'i-sm') + '.</li><li>Choose <b>Add to Home Screen</b>.</li></ol>'
				: isAndroid()
					? '<ol class="steps"><li>Open this page in <b>Chrome</b>.</li><li>Tap the <b>⋮</b> menu (top right).</li><li>Tap <b>Install app</b> or <b>Add to Home screen</b>.</li></ol>' +
						'<p class="muted" style="margin:0">Samsung Internet: tap ☰, then “Add page to” → “Home screen”.</p>'
					: '<ol class="steps"><li>Open this page in <b>Chrome</b> or <b>Edge</b>.</li><li>Click the install icon at the right of the address bar (or open the ⋮ menu → <b>Install SI Storage</b>).</li></ol>' +
						'<p class="muted" style="margin:0">To use it on your phone, scan the “Phone app” QR code on the WordPress Dashboard.</p>');
	}

	/* =====================================================================
	 * Scanner
	 * ================================================================== */

	var scan = { stream: null, timer: null, detector: null, lastText: '', lastAt: 0, busy: false, forBox: 0, zx: null, frame: 0 };

	/** A product barcode (UPC / EAN), as opposed to one of our label codes. */
	function isProductBarcode(text) { return /^(\d{8}|\d{12,14})$/.test(String(text).trim()); }

	function renderScanner(forBox) {
		scan.forBox = parseInt(forBox, 10) || 0;
		scan.lastText = '';
		$view.innerHTML =
			'<div class="scanner" id="scanner">' +
				'<video playsinline muted autoplay></video>' +
				'<div class="shade"><div class="frame"><div class="laser"></div></div></div>' +
				'<div class="scan-top">' +
					'<button class="icon-btn" type="button" data-action="back" data-to="/" aria-label="Close scanner">' + icon('x') + '</button>' +
					'<button class="icon-btn" type="button" data-action="torch" aria-label="Flashlight" aria-pressed="false" hidden>' + icon('torch') + '</button>' +
				'</div>' +
				'<div class="scan-bottom">' +
					'<p class="scan-hint">' + (scan.forBox ? 'Point your camera at the product’s barcode' : 'Point at a box or place label — or a product barcode to find it') + '</p>' +
					'<div class="scan-actions">' +
						'<button class="btn" type="button" data-action="manual-code">' + icon('keyboard', 'i-sm') + ' Type the code</button>' +
						'<button class="btn" type="button" data-action="scan-photo">' + icon('image', 'i-sm') + ' Scan a photo</button>' +
					'</div>' +
				'</div>' +
				'<div class="scan-error" hidden><div>' +
					'<div class="empty-icon" style="margin:0 auto;width:64px;height:64px;border-radius:18px;background:#1c2433;display:grid;place-items:center">' + icon('camera') + '</div>' +
					'<h3 style="margin:16px 0 0">Camera unavailable</h3><p data-error-text></p>' +
					'<button class="btn btn-primary" type="button" data-action="scan-photo">' + icon('image', 'i-sm') + ' Scan a photo</button> ' +
					'<button class="btn" style="color:#fff" type="button" data-action="manual-code">' + icon('keyboard', 'i-sm') + ' Type the code</button> ' +
					'<button class="btn" style="color:#fff" type="button" data-action="back" data-to="/">Close</button>' +
				'</div></div>' +
				'<input type="file" accept="image/*" data-scan-file hidden>' +
			'</div>';
		$('[data-scan-file]', $view).addEventListener('change', function (e) {
			var file = e.target.files && e.target.files[0];
			e.target.value = ''; // The same photo can be picked again.
			if (file) { scanPhoto(file); }
		});
		startScanner();
	}

	function scanError(msg) {
		var box = $('.scan-error', $view);
		if (!box) { return; }
		$('[data-error-text]', box).textContent = msg;
		box.hidden = false;
	}

	function startScanner() {
		var video = $('#scanner video', $view);
		if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
			scanError(window.isSecureContext ? 'This browser can’t use the camera.' : 'The camera only works when your site uses HTTPS (a secure https:// address).');
			return;
		}
		navigator.mediaDevices.getUserMedia({ video: { facingMode: { ideal: 'environment' }, width: { ideal: 1280 }, height: { ideal: 720 } }, audio: false }).then(function (stream) {
			if (parseHash().path !== '/scan') { stream.getTracks().forEach(function (t) { t.stop(); }); return; }
			scan.stream = stream;
			video.srcObject = stream;
			video.play().catch(function () {});
			var track = stream.getVideoTracks()[0];
			var caps = track.getCapabilities ? track.getCapabilities() : {};
			if (caps.torch) { $('[data-action=torch]', $view).hidden = false; }
			scan.detector = null;
			if ('BarcodeDetector' in window) {
				try { scan.detector = new window.BarcodeDetector({ formats: ['qr_code', 'ean_13', 'ean_8', 'upc_a', 'upc_e'] }); } catch (e) {
					try { scan.detector = new window.BarcodeDetector({ formats: ['qr_code'] }); } catch (e2) { scan.detector = null; }
				}
			}
			// Without a built-in reader for product barcodes (e.g. iPhone), load ZXing on demand.
			var needZx = !scan.detector || !window.BarcodeDetector.getSupportedFormats;
			(window.BarcodeDetector && window.BarcodeDetector.getSupportedFormats ? window.BarcodeDetector.getSupportedFormats() : Promise.resolve([])).then(function (fmts) {
				if (needZx || fmts.indexOf('ean_13') < 0) { loadZxing(); }
			}).catch(loadZxing);
			tick();
		}).catch(function (err) {
			scanError(err && err.name === 'NotAllowedError'
				? 'Camera access was blocked. Allow camera access for this site in your browser settings, then try again.'
				: 'No camera could be started on this device.');
		});
	}

	var canvas = document.createElement('canvas');
	var ctx = canvas.getContext('2d', { willReadFrequently: true });

	function tick() {
		var video = $('#scanner video', $view);
		if (!scan.stream || !video) { return; }
		var next = function () { scan.timer = setTimeout(tick, 140); };
		if (video.readyState < 2 || scan.busy) { next(); return; }
		if (scan.detector) {
			scan.detector.detect(video).then(function (codes) {
				if (codes && codes.length) { onScan(codes[0].rawValue); }
				next();
			}).catch(function () { scan.detector = null; next(); });
			return;
		}
		if (window.jsQR || scan.zx) {
			var w = video.videoWidth;
			var h = video.videoHeight;
			var scale = Math.min(1, 720 / Math.max(w, h));
			canvas.width = Math.round(w * scale);
			canvas.height = Math.round(h * scale);
			ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
			var data = ctx.getImageData(0, 0, canvas.width, canvas.height);
			var found = !scan.forBox && window.jsQR ? window.jsQR(data.data, canvas.width, canvas.height, { inversionAttempts: 'dontInvert' }) : null;
			if (found && found.data) {
				onScan(found.data);
			} else if (scan.zx && (scan.forBox || ++scan.frame % 3 === 0)) {
				var txt = zxDecode(canvas);
				if (txt) { onScan(txt); }
			}
		}
		next();
	}

	function loadZxing() {
		if (window.ZXing) { initZx(); return; }
		if (document.getElementById('si-zxing')) { return; }
		var sc = document.createElement('script');
		sc.id = 'si-zxing';
		sc.src = C.zxingUrl;
		sc.onload = initZx;
		document.head.appendChild(sc);
	}
	function initZx() {
		var Z = window.ZXing;
		if (!Z) { return; }
		var hints = new Map();
		hints.set(Z.DecodeHintType.POSSIBLE_FORMATS, [Z.BarcodeFormat.EAN_13, Z.BarcodeFormat.EAN_8, Z.BarcodeFormat.UPC_A, Z.BarcodeFormat.UPC_E]);
		hints.set(Z.DecodeHintType.TRY_HARDER, true);
		var reader = new Z.MultiFormatReader();
		reader.setHints(hints);
		scan.zx = { Z: Z, reader: reader };
	}
	function zxDecode(cv) {
		try {
			var Z = scan.zx.Z;
			var bmp = new Z.BinaryBitmap(new Z.HybridBinarizer(new Z.HTMLCanvasElementLuminanceSource(cv)));
			return scan.zx.reader.decodeWithState(bmp).getText();
		} catch (e) {
			return '';
		}
	}

	/* ---------------------------------------------------------------------
	 * Scan a photo: for when the camera is blocked, the label is somewhere the phone can't be held
	 * steady (top shelf, back of a cupboard), or someone sent a picture of a label.
	 * ------------------------------------------------------------------ */

	function ensureZxing() {
		if (window.ZXing) { return Promise.resolve(window.ZXing); }
		return new Promise(function (resolve) {
			loadZxing();
			var sc = document.getElementById('si-zxing');
			if (!sc) { resolve(window.ZXing || null); return; }
			sc.addEventListener('load', function () { resolve(window.ZXing || null); });
			sc.addEventListener('error', function () { resolve(null); });
		});
	}

	function loadPhoto(file) {
		if (window.createImageBitmap) {
			return createImageBitmap(file, { imageOrientation: 'from-image' }).catch(function () { return createImageBitmap(file); });
		}
		return new Promise(function (resolve, reject) {
			var img = new Image();
			var url = URL.createObjectURL(file);
			img.onload = function () { URL.revokeObjectURL(url); resolve(img); };
			img.onerror = function () { URL.revokeObjectURL(url); reject(new Error('unreadable')); };
			img.src = url;
		});
	}

	/** Find a QR code or product barcode in a photo. Resolves with its text, or '' if none. */
	function decodePhoto(file) {
		return loadPhoto(file).then(function (img) {
			var w = img.width || img.naturalWidth;
			var h = img.height || img.naturalHeight;
			// Phone photos are large; readers do best at a few moderate sizes, so try several.
			var sizes = [1400, 900, 600].filter(function (px, i) { return i === 0 || px < Math.max(w, h); });
			var cv = document.createElement('canvas');
			var cx = cv.getContext('2d', { willReadFrequently: true });
			var draw = function (px) {
				var k = Math.min(1, px / Math.max(w, h));
				cv.width = Math.round(w * k);
				cv.height = Math.round(h * k);
				cx.drawImage(img, 0, 0, cv.width, cv.height);
			};
			var viaDetector = function () {
				if (!('BarcodeDetector' in window)) { return Promise.resolve(''); }
				var det;
				try { det = new window.BarcodeDetector({ formats: ['qr_code', 'ean_13', 'ean_8', 'upc_a', 'upc_e'] }); } catch (e) {
					try { det = new window.BarcodeDetector({ formats: ['qr_code'] }); } catch (e2) { return Promise.resolve(''); }
				}
				return det.detect(img).then(function (codes) { return codes && codes.length ? codes[0].rawValue : ''; }).catch(function () { return ''; });
			};
			var viaJs = function () {
				if (!window.jsQR) { return ''; }
				for (var i = 0; i < sizes.length; i++) {
					draw(sizes[i]);
					var found = window.jsQR(cx.getImageData(0, 0, cv.width, cv.height).data, cv.width, cv.height, { inversionAttempts: 'attemptBoth' });
					if (found && found.data) { return found.data; }
				}
				return '';
			};
			var viaZxing = function () {
				return ensureZxing().then(function (Z) {
					if (!Z) { return ''; }
					var hints = new Map();
					hints.set(Z.DecodeHintType.POSSIBLE_FORMATS, [Z.BarcodeFormat.QR_CODE, Z.BarcodeFormat.EAN_13, Z.BarcodeFormat.EAN_8, Z.BarcodeFormat.UPC_A, Z.BarcodeFormat.UPC_E]);
					hints.set(Z.DecodeHintType.TRY_HARDER, true);
					var reader = new Z.MultiFormatReader();
					reader.setHints(hints);
					for (var i = 0; i < sizes.length; i++) {
						draw(sizes[i]);
						try {
							return reader.decode(new Z.BinaryBitmap(new Z.HybridBinarizer(new Z.HTMLCanvasElementLuminanceSource(cv)))).getText();
						} catch (e) { /* Nothing at this size; try the next. */ }
					}
					return '';
				});
			};
			return viaDetector().then(function (text) {
				return text || viaJs() || viaZxing();
			}).then(function (text) {
				if (img.close) { img.close(); }
				return text;
			});
		});
	}

	function scanPhoto(file) {
		var forBox = scan.forBox;
		var hint = $('.scan-hint', $view);
		var was = hint ? hint.textContent : '';
		if (hint) { hint.textContent = 'Reading the photo…'; }
		scan.busy = true; // Pause the live camera while the photo is read.
		decodePhoto(file).then(function (text) {
			scan.busy = false;
			if (hint) { hint.textContent = was; }
			if (!text) {
				toast('No QR code or barcode found in that photo. Try one taken closer, with the whole label in view.', { error: true });
				return;
			}
			if (isProductBarcode(text)) {
				stopScanner();
				if (forBox) { go('/c/' + forBox, true); } else { go('/', true); }
				setTimeout(function () { onProductBarcode(text.trim(), forBox); }, 200);
				return;
			}
			if (forBox) {
				toast('That photo has a label code, not a product barcode.', { error: true });
				return;
			}
			openByCode(text, false);
		}).catch(function () {
			scan.busy = false;
			if (hint) { hint.textContent = was; }
			toast('That photo couldn’t be opened.', { error: true });
		});
	}

	function stopScanner() {
		clearTimeout(scan.timer);
		if (scan.stream) { scan.stream.getTracks().forEach(function (t) { t.stop(); }); }
		scan.stream = null;
		scan.busy = false;
	}

	/** Pull a code out of a scanned URL (or a typed code). */
	function codeFrom(text) {
		text = String(text || '').trim();
		if (/^[a-z0-9 ]{6,24}$/i.test(text)) { return text.replace(/\s+/g, '').toLowerCase(); }
		var u;
		try { u = new URL(text); } catch (e) { return ''; }
		var q = u.searchParams.get('qrsi_code');
		if (q) { return q.toLowerCase(); }
		var parts = u.pathname.split('/').filter(Boolean);
		var i = parts.lastIndexOf(C.urlBase);
		return i >= 0 && parts[i + 1] && /^[a-z0-9]+$/i.test(parts[i + 1]) ? parts[i + 1].toLowerCase() : '';
	}

	function onScan(text) {
		var now = Date.now();
		if (text === scan.lastText && now - scan.lastAt < 2500) { return; }
		scan.lastText = text;
		scan.lastAt = now;
		if (isProductBarcode(text)) {
			var el = $('#scanner');
			if (el) { el.classList.add('hit'); }
			if (navigator.vibrate) { navigator.vibrate(40); }
			var forBox = scan.forBox;
			stopScanner();
			scan.lastText = ''; // The camera is off now, so the same product can be scanned again.
			if (forBox) { go('/c/' + forBox, true); } else { go('/', true); }
			setTimeout(function () { onProductBarcode(text.trim(), forBox); }, 200);
			return;
		}
		if (scan.forBox) { return; } // Only product barcodes count when adding an item.
		openByCode(text, true);
	}

	/** A product barcode: find it in your boxes, or add it (name looked up when possible). */
	function onProductBarcode(code, forBox) {
		var hits = [];
		S.list.forEach(function (c) { c.items.forEach(function (it) { if (it.barcode === code) { hits.push({ c: c, it: it }); } }); });
		var lookup = S.settings.barcode && !S.offline
			? request('GET', apiUrl('barcode', { code: code })).catch(function () { return { found: false }; })
			: Promise.resolve({ found: false });
		if (!forBox && hits.length === 1) {
			go('/c/' + hits[0].c.id + '?item=' + hits[0].it.id);
			toast('Found in ' + hits[0].c.title);
			return;
		}
		lookup.then(function (info) {
			var name = info.found ? (info.brand && info.name.toLowerCase().indexOf(info.brand.toLowerCase()) < 0 ? info.brand + ' ' + info.name : info.name) : '';
			openBarcodeAdd(code, name, info, forBox, hits);
		});
	}

	function openBarcodeAdd(code, name, info, forBox, hits) {
		var boxes = S.list.filter(function (o) { return o.can_edit; });
		openSheet(hits.length ? 'Already stored' : (info.found ? 'Product found' : 'New product'),
			(hits.length ? '<div class="list" style="margin-bottom:14px">' + hits.map(function (h) {
				return '<a class="row" href="#/c/' + h.c.id + '?item=' + esc(h.it.id) + '">' + itemThumb(h.it) + '<span class="row-body"><span class="row-title">' + esc(h.it.name) + '</span><span class="row-sub"><span>' + esc(h.c.title) + '</span></span></span>' + icon('chevR', 'i-sm chev') + '</a>';
			}).join('') + '</div>' : '') +
			'<form id="bc-form" autocomplete="off"><div class="field-row">' +
				'<label class="field"><span>Item</span><input name="name" required value="' + esc(name) + '" placeholder="What is it?"></label>' +
				'<label class="field"><span>Qty</span><input name="qty" inputmode="numeric" placeholder="1"></label></div>' +
			'<p class="hint" style="margin:-6px 0 12px">' + icon('barcode', 'i-xs') + ' ' + esc(code) + (info.found ? ' · name from ' + esc(info.source) : (S.settings.barcode ? ' · not in the product databases — type a name' : '')) + '</p>' +
			(forBox ? '' : '<label class="field"><span>Add to box</span><select name="box">' + boxes.map(function (o) { return '<option value="' + o.id + '">' + esc(o.title) + '</option>'; }).join('') + '</select></label>') +
			'<button class="btn btn-primary btn-block" type="submit">' + icon('plus', 'i-sm') + ' Add item</button></form>',
			function (el, sheet) {
				var f = $('#bc-form', el);
				setTimeout(function () { (name ? f.qty : f.name).focus(); }, 300);
				f.addEventListener('submit', function (e) {
					e.preventDefault();
					var cid = forBox || parseInt(f.box.value, 10);
					if (!cid || !f.name.value.trim()) { return; }
					sheet.close();
					var it = normItem({ id: newId(), name: f.name.value.trim(), qty: f.qty.value.trim(), barcode: code });
					queueOps(cid, [{ op: 'add', item: it }]);
					if (!forBox) { go('/c/' + cid + '?item=' + it.id); }
					toast('Added “' + it.name + '”' + duplicateHint(cid, [it.name]));
				});
			});
	}

	function openByCode(text, fromCamera) {
		if (isProductBarcode(text)) { onProductBarcode(String(text).trim(), 0); return; }
		var code = codeFrom(text);
		if (!code) {
			toast('That isn’t an SI Storage label.', { error: true });
			return;
		}
		var target = function (hash) {
			var el = $('#scanner');
			if (el) { el.classList.add('hit'); }
			if (fromCamera && navigator.vibrate) { navigator.vibrate(40); }
			stopScanner();
			setTimeout(function () { go(hash, true); }, fromCamera ? 180 : 0);
		};
		var box = S.list.filter(function (c) { return c.code === code; })[0];
		if (box) { target('/c/' + box.id); return; }
		var place = S.places.filter(function (p) { return p.code === code; })[0];
		if (place) { target('/places/' + place.id); return; }
		if (S.offline) {
			toast('That label isn’t in your offline copy. Connect to look it up.', { error: true });
			return;
		}
		scan.busy = true;
		request('GET', apiUrl('lookup', { code: code })).then(function (res) {
			if (res.type === 'container') {
				upsertServer(res.container);
				target('/c/' + res.container.id);
			} else if (res.type === 'blank') {
				stopScanner();
				go('/claim/' + res.code, true);
			} else {
				return request('GET', apiUrl('places')).then(function (p) { S.places = p; target('/places/' + res.place_id); });
			}
		}).catch(function (err) {
			scan.busy = false;
			toast(err.status === 404 ? 'No box or place uses this label. It may have been replaced.' : err.message, { error: true });
		});
	}

	function openManualCode() {
		openSheet('Enter label code',
			'<form id="code-form" autocomplete="off"><label class="field"><span>Code</span>' +
			'<input name="code" placeholder="e.g. K7M2P Q9XRA" autocapitalize="characters" spellcheck="false" style="font-family:ui-monospace,Menlo,monospace;letter-spacing:.1em;text-transform:uppercase" required>' +
			'<span class="hint">It’s printed under the QR code on the label.</span></label>' +
			'<button class="btn btn-primary btn-block" type="submit">Open</button></form>',
			function (el, sheet) {
				var form = $('#code-form', el);
				setTimeout(function () { form.code.focus(); }, 300);
				form.addEventListener('submit', function (e) {
					e.preventDefault();
					sheet.close();
					openByCode(form.code.value, false);
				});
			});
	}

	/* =====================================================================
	 * Toasts
	 * ================================================================== */

	function toast(message, opts) {
		opts = opts || {};
		$toasts.innerHTML = '';
		$toasts.classList.toggle('over-sheet', sheetStack.length > 0);
		$toasts.classList.toggle('over-composer', !sheetStack.length && !!$('.composer'));
		var t = document.createElement('div');
		t.className = 'toast' + (opts.error ? ' error' : '');
		t.innerHTML = '<span>' + esc(message) + '</span>' + (opts.action ? '<button type="button">' + esc(opts.action) + '</button>' : '');
		$toasts.appendChild(t);
		requestAnimationFrame(function () { t.classList.add('show'); });
		var hide = function () { t.classList.remove('show'); setTimeout(function () { t.remove(); }, 250); };
		if (opts.action) {
			$('button', t).addEventListener('click', function () { hide(); opts.onAction(); });
		}
		setTimeout(hide, opts.action ? 6000 : 3400);
	}

	/* =====================================================================
	 * Events
	 * ================================================================== */

	function bindEvents() {
		document.addEventListener('click', function (e) {
			var colChip = e.target.closest('.chip[data-collection]');
			if (colChip) {
				S.collection = colChip.dataset.collection;
				$$('.chip[data-collection]').forEach(function (b) { b.setAttribute('aria-pressed', String(b === colChip)); });
				renderResults();
				return;
			}
			var roView = e.target.closest('[data-ro-view]');
			if (roView) {
				var urls = [];
				$$('[data-ro-view]', roView.closest('.sheet')).forEach(function (img) { urls.push(img.src); });
				openViewer(urls, +roView.dataset.roView);
				return;
			}
			var chip = e.target.closest('.chip[data-place]');
			if (chip) {
				S.place = parseInt(chip.dataset.place, 10) || 0;
				$$('.chip[data-place]').forEach(function (b) { b.setAttribute('aria-pressed', String(b === chip)); });
				renderResults();
				return;
			}
			var el = e.target.closest('[data-action]');
			if (!el) { return; }
			var a = el.dataset.action;
			var c = currentContainer();
			var cid;
			var pid;

			switch (a) {
				case 'back': go(el.dataset.to || '/'); break;
				case 'open-search': go('/search'); break;
				case 'search-cancel': stopVoice(); if (S.routeCount > 1) { history.back(); } else { go('/'); } break;
				case 'search-clear': $('#sq').value = ''; runSearch(); syncSearchUrl(); $('#sq').focus(); break;
				case 'search-scope':
					S.searchScope = el.dataset.scope;
					$$('[data-action=search-scope][role=tab]').forEach(function (b) { b.setAttribute('aria-selected', String(b.dataset.scope === S.searchScope)); });
					runSearch(); syncSearchUrl(); window.scrollTo(0, 0);
					break;
				case 'search-use': $('#sq').value = el.dataset.q; saveRecentSearch(el.dataset.q); runSearch(); syncSearchUrl(); break;
				case 'search-forget': store('si-recent-searches', []); runSearch(); break;
				case 'search-voice': searchByVoice(); break;
				case 'new-container': openNewContainer(parseInt(el.dataset.place, 10) || 0); break;
				case 'account': openAccount(); break;
				case 'clear-search':
					S.query = '';
					$('#q').value = '';
					el.hidden = true;
					renderResults();
					$('#q').focus();
					break;
				case 'tag-search':
					S.query = '#' + el.dataset.tag;
					S.place = 0;
					go('/');
					break;
				case 'install': promptInstall(); break;
				case 'dismiss-install':
					store('si-install-dismissed', Date.now());
					updateBanners();
					break;
				case 'show-qr': if (c) { openQr(c); } break;
				case 'edit-container': if (c) { openEditContainer(c); } break;
				case 'photo-add': if (c) { openPhotoAdd(c); } break;
				case 'voice': if (c) { startVoice(c); } break;
				case 'container-menu': if (c) { openContainerMenu(c); } break;
				case 'item': if (c) { openItem(c, el.dataset.id); } break;
				case 'qty':
					if (c) { queueOps(c.id, [{ op: 'delta', id: el.dataset.id, by: parseInt(el.dataset.delta, 10) }], true); }
					break;
				case 'checkin':
					cid = parseInt(el.dataset.c, 10);
					queueOps(cid, [{ op: 'checkin', id: el.dataset.id }]);
					render();
					toast('Marked as returned');
					break;
				case 'restock':
					cid = parseInt(el.dataset.c, 10);
					queueOps(cid, [{ op: 'delta', id: el.dataset.id, by: 1 }]);
					render();
					break;
				case 'set-dest': if (c) { openSetDest(c); } break;
				case 'move-status':
					if (c) { setMoveStatus(c.id, el.getAttribute('aria-pressed') === 'true' ? '' : el.dataset.status); }
					break;
				case 'move-next': setMoveStatus(parseInt(el.dataset.c, 10), el.dataset.next); break;
				case 'moving-menu': openMovingMenu(); break;
				case 'moving-toggle': setMoving({ active: true }); break;
				case 'new-place': openPlaceForm(null, parseInt(el.dataset.parent, 10) || 0); break;
				case 'place-menu':
					pid = (parseHash().path.match(/^\/places\/(\d+)/) || [])[1];
					if (pid && placeById(parseInt(pid, 10))) { openPlaceMenu(placeById(parseInt(pid, 10))); }
					break;
				case 'place-qr':
					pid = parseInt(el.dataset.id, 10);
					if (placeById(pid)) { openPlaceQr(placeById(pid)); }
					break;
				case 'manual-code': openManualCode(); break;
				case 'scan-photo': var sf = $('[data-scan-file]', $view); if (sf) { sf.click(); } break;
				case 'scan-item': if (c) { go('/scan?for=' + c.id); } break;
				case 'select-toggle':
					S.selecting = !S.selecting;
					S.selected = {};
					renderResults();
					break;
				case 'select-row':
					cid = parseInt(el.dataset.id, 10);
					if (S.selected[cid]) { delete S.selected[cid]; } else { S.selected[cid] = true; }
					renderResults();
					break;
				case 'select-all':
					$$('[data-action=select-row]').forEach(function (b) { S.selected[parseInt(b.dataset.id, 10)] = true; });
					renderResults();
					break;
				case 'bulk': openBulk(el.dataset.op); break;
				case 'torch':
					if (scan.stream) {
						var on = el.getAttribute('aria-pressed') !== 'true';
						scan.stream.getVideoTracks()[0].applyConstraints({ advanced: [{ torch: on }] }).then(function () {
							el.setAttribute('aria-pressed', String(on));
						}).catch(function () {});
					}
					break;
			}
		});

		document.addEventListener('input', function (e) {
			if (e.target.id === 'sq') {
				clearTimeout(searchTimer);
				searchTimer = setTimeout(function () { runSearch(); syncSearchUrl(); }, 90);
				return;
			}
			if (e.target.id === 'q') {
				S.query = e.target.value;
				var clear = $('[data-action=clear-search]');
				if (clear) { clear.hidden = !S.query; }
				renderResults();
			}
		});

		document.addEventListener('click', function (e) {
			if (e.target.closest && e.target.closest('#sp-results .sp-row, #sp-results .list .row[href]')) { var i = $('#sq'); if (i) { saveRecentSearch(i.value); } }
		}, true);

		document.addEventListener('keydown', function (e) {
			if (e.target.id === 'sq' && e.key === 'Enter') { e.preventDefault(); saveRecentSearch(e.target.value); e.target.blur(); }
		});

		document.addEventListener('submit', function (e) {
			if (e.target.id !== 'add-item') { return; }
			e.preventDefault();
			var c = currentContainer();
			var form = e.target;
			var name = form.name.value.trim();
			if (!c || !name) { return; }
			addItems(c.id, [{ name: name, qty: form.qty.value.trim() }]);
			form.reset();
			form.name.focus();
		});

		window.addEventListener('hashchange', onRoute);
		window.addEventListener('scroll', function () {
			var bar = $('.topbar');
			if (bar) { bar.classList.toggle('scrolled', window.scrollY > 56); }
		}, { passive: true });

		window.addEventListener('online', function () {
			setOffline(false);
			toast(pendingCount() ? 'Back online — syncing your changes' : 'Back online');
			sync(true);
		});
		window.addEventListener('offline', function () { setOffline(true); });
		document.addEventListener('visibilitychange', function () {
			if (document.hidden) {
				if (scan.stream) { stopScanner(); }
				return;
			}
			if (parseHash().path === '/scan' && !scan.stream) { startScanner(); }
			if (Date.now() - S.lastSync > 30000 || pendingCount()) { sync(true); }
		});
		document.addEventListener('keydown', function (e) {
			if (e.key === 'Escape' && sheetStack.length) { sheetStack[sheetStack.length - 1].close(); }
		});

		// Don't call preventDefault(): on Android that hides Chrome's own automatic
		// "Install app" pop-up. Keep the event so the in-app Install button works too.
		window.addEventListener('beforeinstallprompt', function (e) {
			S.installPrompt = e;
			updateBanners();
		});
		window.addEventListener('appinstalled', function () {
			S.installPrompt = null;
			toast('SI Storage installed');
		});
	}

	function setOffline(off) {
		if (S.offline === off) { return; }
		S.offline = off;
		updateBanners();
	}

	/* =====================================================================
	 * Scaling: phones showing the "desktop site", plus the Text size setting
	 * ================================================================== */

	/**
	 * With "Desktop site" switched on (or an app installed while it was on), the browser draws the
	 * page about 1,000px wide and shrinks it, so everything looks tiny. When a touch phone is being
	 * drawn much wider than its screen, scale the app back up to phone size. The Text size setting
	 * multiplies on top.
	 */
	function applyScale() {
		var root = document.documentElement;
		var portrait = window.innerHeight >= window.innerWidth;
		var deviceW = portrait ? Math.min(screen.width, screen.height) : Math.max(screen.width, screen.height);
		var narrow = Math.min(screen.width, screen.height);
		var touch = window.matchMedia('(pointer: coarse)').matches;
		var fix = (touch && narrow < 600 && deviceW > 0 && window.innerWidth > deviceW * 1.25) ? window.innerWidth / deviceW : 1;
		var user = parseFloat(store('si-text-size')) || 1;
		var z = Math.round(fix * user * 1000) / 1000;
		root.style.zoom = z === 1 ? '' : String(z);
		root.style.setProperty('--vh', (window.innerHeight / z) + 'px');
		root.classList.toggle('si-desktop-fixed', fix !== 1);
	}

	function openFindIcon() {
		var steps = isIOS()
			? ['Swipe left past your last Home Screen page to open the <b>App Library</b>.', 'Find <b>SI Storage</b>, then press and hold it and choose <b>Add to Home Screen</b>.']
			: ['Swipe up from the bottom of the Home screen to open your <b>app list</b>.', 'Find <b>SI Storage</b> (you can type it in the search bar at the top).', 'Press and hold the icon, then drag it onto your Home screen (or tap <b>Add to Home</b>).'];
		openSheet('Put SI Storage on your Home screen',
			'<p class="muted" style="margin:0 0 12px">The app is installed. Some phones put new apps in the app list without adding an icon to the Home screen.</p>' +
			'<ol class="steps">' + steps.map(function (t) { return '<li>' + t + '</li>'; }).join('') + '</ol>' +
			(isIOS() ? '' : '<p class="muted" style="margin:12px 0 0">Samsung: to have new apps added automatically, long-press the Home screen → <b>Settings</b> → turn on <b>Add new apps to Home screen</b>.</p>') +
			'<p class="muted" style="margin:16px 0 8px">Not in your app list at all? Then it isn’t really installed:</p>' +
			'<button class="btn btn-secondary btn-block" type="button" data-action="install">Install SI Storage</button>');
	}

	/* ---------------------------------------------------------------------
	 * Appearance: color theme, light/dark, layout and text size (saved on this device)
	 * ------------------------------------------------------------------ */

	var THEMES = [
		// id, name, light brand, light background, dark brand, dark background
		['show', 'Show Player', '#4338ca', '#edf0f5', '#8f89ff', '#0e1119'],
		['teal', 'Teal', '#0f6e66', '#f1f4f3', '#3fb8a9', '#0a1110'],
		['ocean', 'Ocean', '#1d5fc4', '#f0f3f8', '#6aa5f8', '#0a0f18'],
		['plum', 'Plum', '#7b3fa0', '#f4f1f6', '#c592e6', '#100b14'],
		['forest', 'Forest', '#2e6b34', '#f1f4f0', '#7fc887', '#0b110b'],
		['ember', 'Ember', '#b4441c', '#f6f2f0', '#f28a5c', '#120c0a'],
		['graphite', 'Graphite', '#2f3a47', '#f2f3f5', '#c9d2dd', '#0b0d10']
	];
	var APPEARANCE_DEFAULTS = { theme: 'show', mode: 'dark', density: 'comfortable', boxes: 'list' };

	function appearance() {
		var a = store('si-appearance') || {};
		// 1.7.0 moved every studio tool to the Recital Show Player look. Saved choices that were only the old
		// defaults (Teal, Automatic) move to the new ones once; anything else the person picked is kept.
		if (!a.v) { if (!a.theme || a.theme === 'teal') { a.theme = 'show'; } if (!a.mode || a.mode === 'system') { a.mode = 'dark'; } a.v = 2; store('si-appearance', a); }
		var out = {};
		Object.keys(APPEARANCE_DEFAULTS).forEach(function (k) { out[k] = a[k] || APPEARANCE_DEFAULTS[k]; });
		if (!THEMES.some(function (t) { return t[0] === out.theme; })) { out.theme = 'show'; }
		out.v = 2;
		return out;
	}

	function isDark(a) {
		return a.mode === 'dark' || (a.mode === 'system' && !!window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches);
	}

	function applyAppearance() {
		var a = appearance();
		var root = document.documentElement;
		if (a.theme === 'show') { delete root.dataset.theme; } else { root.dataset.theme = a.theme; }
		root.classList.toggle('si-studio', a.theme === 'show'); // the studio tools' shared look and motion (si-studio.css)
		if (a.mode === 'system') { delete root.dataset.mode; } else { root.dataset.mode = a.mode; }
		root.classList.toggle('compact', a.density === 'compact');
		root.classList.toggle('boxes-grid', a.boxes === 'grid');
		// The phone's status bar matches the app background.
		var t = THEMES.filter(function (x) { return x[0] === a.theme; })[0];
		var bar = isDark(a) ? t[5] : t[3];
		$$('meta[name="theme-color"]').forEach(function (m) { m.setAttribute('content', bar); m.removeAttribute('media'); });
	}

	function openAppearance() {
		var a = appearance();
		var ts = parseFloat(store('si-text-size')) || 1;
		var seg = function (name, cur, opts) {
			return '<div class="seg' + (opts.length === 3 ? ' seg3' : '') + '" role="radiogroup">' + opts.map(function (o) {
				return '<label><input type="radio" name="' + name + '" value="' + o[0] + '"' + (String(o[0]) === String(cur) ? ' checked' : '') + '><span>' + o[1] + '</span></label>';
			}).join('') + '</div>';
		};
		openSheet('Appearance',
			'<span class="ap-label" id="ap-theme-label">Color theme</span>' +
			'<div class="ap-themes" role="radiogroup" aria-labelledby="ap-theme-label">' + THEMES.map(function (t) {
				return '<button type="button" class="ap-theme" role="radio" data-theme-id="' + t[0] + '" aria-checked="' + (a.theme === t[0]) + '">' +
					'<span class="ap-swatch"><i style="background:' + t[2] + '"></i><i style="background:' + t[4] + '"></i><b></b></span>' + esc(t[1]) + '</button>';
			}).join('') + '</div>' +
			'<span class="ap-label">Light or dark</span>' +
			seg('ap-mode', a.mode, [['system', 'Automatic'], ['light', icon('sun', 'i-sm') + 'Light'], ['dark', icon('moon', 'i-sm') + 'Dark']]) +
			'<span class="ap-label">Spacing</span>' +
			seg('ap-density', a.density, [['comfortable', 'Comfortable'], ['compact', 'Compact']]) +
			'<span class="ap-label">Show boxes as</span>' +
			seg('ap-boxes', a.boxes, [['list', icon('rows', 'i-sm') + 'List'], ['grid', icon('grid', 'i-sm') + 'Grid']]) +
			'<span class="ap-label">Text size</span>' +
			'<div class="seg seg3 sizes" role="radiogroup">' + [[1, 'Normal'], [1.15, 'Large'], [1.3, 'Larger']].map(function (o) {
				return '<label><input type="radio" name="ts" value="' + o[0] + '"' + (o[0] === ts ? ' checked' : '') + '><span style="font-size:' + (14 * o[0]) + 'px">' + o[1] + '</span></label>';
			}).join('') + '</div>' +
			'<button class="btn btn-secondary btn-block ap-reset" type="button" data-ap-reset>Reset to default</button>' +
			'<p class="ap-note">Automatic follows your phone’s light or dark setting. These choices are saved on this device.</p>',
			function (el) {
				var save = function (patch) {
					var cur = appearance();
					Object.keys(patch).forEach(function (k) { cur[k] = patch[k]; });
					store('si-appearance', cur);
					applyAppearance();
					if (patch.boxes && $('#results')) { renderResults(); }
				};
				el.addEventListener('click', function (e) {
					var t = e.target.closest('[data-theme-id]');
					if (t) {
						$$('[data-theme-id]', el).forEach(function (b) { b.setAttribute('aria-checked', String(b === t)); });
						save({ theme: t.dataset.themeId });
						return;
					}
					if (e.target.closest('[data-ap-reset]')) {
						store('si-appearance', {});
						store('si-text-size', 1);
						applyAppearance();
						applyScale();
						if ($('#results')) { renderResults(); }
						$$('[data-theme-id]', el).forEach(function (b) { b.setAttribute('aria-checked', String(b.dataset.themeId === 'show')); });
						[['ap-mode', 'dark'], ['ap-density', 'comfortable'], ['ap-boxes', 'list'], ['ts', '1']].forEach(function (x) {
							var r = $('input[name="' + x[0] + '"][value="' + x[1] + '"]', el);
							if (r) { r.checked = true; }
						});
						toast('Appearance reset');
					}
				});
				el.addEventListener('change', function (e) {
					var n = e.target.name;
					if (n === 'ap-mode') { save({ mode: e.target.value }); }
					if (n === 'ap-density') { save({ density: e.target.value }); }
					if (n === 'ap-boxes') { save({ boxes: e.target.value }); }
					if (n === 'ts') { store('si-text-size', parseFloat(e.target.value)); applyScale(); }
				});
			});
	}

	/* =====================================================================
	 * Boot
	 * ================================================================== */

	function boot() {
		markLaunch();
		applyAppearance();
		if (window.matchMedia) {
			var mq = window.matchMedia('(prefers-color-scheme: dark)');
			if (mq.addEventListener) { mq.addEventListener('change', applyAppearance); }
		}
		applyScale();
		checkInstalledWithChrome();
		window.addEventListener('resize', applyScale);
		window.addEventListener('orientationchange', function () { setTimeout(applyScale, 300); });
		mountShell();
		bindEvents();
		var cached = store(CACHE_KEY);
		if (cached && cached.containers) {
			S.places = cached.places || [];
			S.collections = cached.collections || [];
			S.settings = cached.settings || S.settings;
			setServer(cached.containers);
		}
		render();
		sync(true).then(function () { if (!S.loaded) { S.loaded = true; refreshView(); } });
		if (C.swUrl && 'serviceWorker' in navigator) {
			navigator.serviceWorker.register(C.swUrl, { scope: C.appUrl }).catch(function () {});
		}
	}

	// Exposed for automated tests of the pure helpers.
	window.__siTest = { parseSpoken: parseSpoken, matchKey: matchKey, applyOps: applyOps, cleanValue: cleanValue, onScan: function (t) { onScan(t); }, isProductBarcode: isProductBarcode };

	if (!C.caps.use) {
		document.getElementById('app').innerHTML = '<div class="empty" style="padding-top:20vh"><h3>No access</h3><p>Your account can’t edit content on ' + esc(C.siteName) + '. Ask an administrator for Contributor access or higher.</p></div>';
		return;
	}
	boot();
})();
