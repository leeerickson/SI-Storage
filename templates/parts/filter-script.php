<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<script>
(function () {
	var input = document.querySelector('.qrsi-filter');
	if (!input) { return; }
	var items = document.querySelectorAll('.qrsi-item');
	var boxes = document.querySelectorAll('.qrsi-box');
	var none = document.querySelector('.qrsi-no-match');
	input.addEventListener('input', function () {
		var q = input.value.trim().toLowerCase().replace(/^#/, ''), shown = 0;
		items.forEach(function (li) {
			var hit = !q || li.getAttribute('data-search').indexOf(q) !== -1;
			li.hidden = !hit;
			if (hit) { shown++; }
		});
		boxes.forEach(function (box) { box.hidden = !!q && !box.querySelector('.qrsi-item:not([hidden])'); });
		if (none) { none.hidden = shown !== 0; }
	});
})();
</script>
