/**
 * Renders a QR code into every element with a data-qrsi-qr="URL" attribute,
 * and wires up "Download PNG" buttons (.qrsi-download[data-url]).
 */
(function () {
	'use strict';

	function build(url) {
		var qr = qrcode(0, 'M'); // Auto-size, medium error correction (survives scuffs).
		qr.addData(url);
		qr.make();
		return qr;
	}

	function toSvg(qr) {
		var n = qr.getModuleCount(), margin = 4, size = n + margin * 2, d = '';
		for (var r = 0; r < n; r++) {
			for (var c = 0; c < n; c++) {
				if (qr.isDark(r, c)) {
					d += 'M' + (c + margin) + ' ' + (r + margin) + 'h1v1h-1z';
				}
			}
		}
		return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' + size + ' ' + size + '" shape-rendering="crispEdges" role="img" aria-label="QR code">' +
			'<rect width="100%" height="100%" fill="#fff"/><path fill="#000" d="' + d + '"/></svg>';
	}

	function toPng(qr, px) {
		var n = qr.getModuleCount(), margin = 4, size = n + margin * 2;
		var scale = Math.max(1, Math.floor(px / size));
		var canvas = document.createElement('canvas');
		canvas.width = canvas.height = size * scale;
		var ctx = canvas.getContext('2d');
		ctx.fillStyle = '#fff';
		ctx.fillRect(0, 0, canvas.width, canvas.height);
		ctx.fillStyle = '#000';
		for (var r = 0; r < n; r++) {
			for (var c = 0; c < n; c++) {
				if (qr.isDark(r, c)) {
					ctx.fillRect((c + margin) * scale, (r + margin) * scale, scale, scale);
				}
			}
		}
		return canvas.toDataURL('image/png');
	}

	function renderAll(root) {
		(root || document).querySelectorAll('[data-qrsi-qr]').forEach(function (el) {
			var url = el.getAttribute('data-qrsi-qr');
			if (url && !el.getAttribute('data-qrsi-done')) {
				el.innerHTML = toSvg(build(url));
				el.setAttribute('data-qrsi-done', '1');
			}
		});
	}

	document.addEventListener('click', function (e) {
		var btn = e.target.closest && e.target.closest('.qrsi-download');
		if (!btn) { return; }
		e.preventDefault();
		var a = document.createElement('a');
		a.href = toPng(build(btn.getAttribute('data-url')), 1200);
		a.download = btn.getAttribute('data-filename') || 'qr-code.png';
		document.body.appendChild(a);
		a.click();
		a.remove();
	});

	window.qrsiRenderQr = renderAll;

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', function () { renderAll(); });
	} else {
		renderAll();
	}
})();
