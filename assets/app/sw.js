/* SI Storage service worker. self.SI_CONFIG is prepended by the server. */
/* global self, caches, fetch */
'use strict';

var CFG = self.SI_CONFIG;
var MEDIA = 'si-storage-media'; // Not versioned: photos stay cached across plugin updates.

self.addEventListener('install', function (event) {
	event.waitUntil(
		caches.open(CFG.cache).then(function (cache) {
			// Cache assets individually so one missing file doesn't block installation.
			return Promise.all(CFG.assets.concat([CFG.shell]).map(function (url) {
				return cache.add(new Request(url, { credentials: 'same-origin' })).catch(function () {});
			}));
		}).then(function () { return self.skipWaiting(); })
	);
});

self.addEventListener('activate', function (event) {
	event.waitUntil(
		caches.keys().then(function (keys) {
			return Promise.all(keys.filter(function (k) {
				return k.indexOf('si-storage-') === 0 && k !== CFG.cache && k !== MEDIA;
			}).map(function (k) { return caches.delete(k); }));
		}).then(function () { return self.clients.claim(); })
	);
});

self.addEventListener('fetch', function (event) {
	var req = event.request;
	if (req.method !== 'GET') { return; }
	var url = new URL(req.url);

	// The app page: always try the network first (fresh login + nonce), fall back offline.
	if (req.mode === 'navigate') {
		event.respondWith(
			fetch(req).then(function (res) {
				if (res.ok && res.type === 'basic' && !res.redirected) {
					var copy = res.clone();
					caches.open(CFG.cache).then(function (c) { c.put(CFG.shell, copy); });
				}
				return res;
			}).catch(function () {
				return caches.match(CFG.shell);
			})
		);
		return;
	}

	// Plugin assets are versioned, so cache-first is safe.
	if (req.url.indexOf(CFG.prefix) === 0) {
		event.respondWith(
			caches.match(req).then(function (hit) {
				return hit || fetch(req).then(function (res) {
					if (res.ok) {
						var copy = res.clone();
						caches.open(CFG.cache).then(function (c) { c.put(req, copy); });
					}
					return res;
				});
			})
		);
		return;
	}

	// Photos from the media library: serve from cache when offline.
	if (url.origin === self.location.origin && /\/wp-content\/uploads\//.test(url.pathname)) {
		event.respondWith(
			caches.open(MEDIA).then(function (cache) {
				return fetch(req).then(function (res) {
					if (res.ok) { cache.put(req, res.clone()); }
					return res;
				}).catch(function () { return cache.match(req); });
			})
		);
	}
	// Everything else (including the REST API) goes straight to the network.
});
