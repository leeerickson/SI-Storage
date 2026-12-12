/* SI Storage service worker, built on Workbox (MIT, bundled in assets/vendor/workbox/).
 * self.SI_CONFIG is prepended by the server. */
/* global self, caches, importScripts */
'use strict';

var CFG = self.SI_CONFIG;
var MEDIA = 'si-storage-media'; // Not versioned: photos stay cached across plugin updates.

// Workbox is bundled with the plugin rather than loaded from Google's CDN, so the app works
// on sites that block outside scripts and nothing about the user is sent elsewhere.
importScripts.apply(self, CFG.workbox);
var wb = self.workbox;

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

// Start the page request while the worker boots, so opening the app online isn't slowed down.
wb.navigationPreload.enable();

/** Only keep real pages: not errors, and not a redirect to the login screen. */
var pagesOnly = {
	cacheWillUpdate: function (p) {
		var res = p.response;
		return res && res.status === 200 && res.type === 'basic' && !res.redirected ? res : null;
	}
};

/** The app page is stored once, whatever is on the end of its address (?source=, ?v=). */
var oneShell = {
	cacheKeyWillBeUsed: function () { return Promise.resolve(CFG.shell); }
};

function isShell(url) {
	var what = url.searchParams.get('qrsi_app');
	return !what || what === 'shell';
}

// The app page: try the network first (fresh login + nonce). On a weak signal (a basement,
// a storage unit) give up after a few seconds and open the last copy instead of a blank screen;
// the network answer still arrives in the background and refreshes the copy for next time.
wb.routing.registerRoute(
	function (o) { return o.request.mode === 'navigate' && isShell(o.url); },
	new wb.strategies.NetworkFirst({
		cacheName: CFG.cache,
		networkTimeoutSeconds: CFG.timeout,
		plugins: [pagesOnly, oneShell]
	})
);

// Other pages in the app's folder (the Help guide): the same, each stored under its own address.
wb.routing.registerRoute(
	function (o) { return o.request.mode === 'navigate'; },
	new wb.strategies.NetworkFirst({
		cacheName: CFG.cache,
		networkTimeoutSeconds: CFG.timeout,
		plugins: [pagesOnly]
	})
);

// Plugin assets are versioned, so cache-first is safe.
wb.routing.registerRoute(
	function (o) { return o.request.url.indexOf(CFG.prefix) === 0; },
	new wb.strategies.CacheFirst({
		cacheName: CFG.cache,
		plugins: [new wb.cacheableResponse.CacheableResponsePlugin({ statuses: [200] })]
	})
);

// Photos from the media library. WordPress gives an edited photo a new file name, so a stored
// photo never goes stale: show it from the phone at once, and fetch only photos it hasn't seen.
// The oldest are dropped past the limit so the cache can't fill the phone.
wb.routing.registerRoute(
	function (o) { return o.url.origin === self.location.origin && /\/wp-content\/uploads\//.test(o.url.pathname); },
	new wb.strategies.CacheFirst({
		cacheName: MEDIA,
		plugins: [
			new wb.cacheableResponse.CacheableResponsePlugin({ statuses: [200] }),
			new wb.expiration.ExpirationPlugin({ maxEntries: CFG.mediaMax, maxAgeSeconds: 180 * 24 * 60 * 60, purgeOnQuotaError: true })
		]
	})
);

// Everything else (including the REST API) goes straight to the network: the app keeps its own
// offline copy of your boxes and queues edits itself.
