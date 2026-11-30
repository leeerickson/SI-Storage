/**
 * Container editor: add / remove / reorder items, item details, and photo / receipt pickers.
 * Each item is its own <tbody class="qrsi-item"> holding the main row and a details row.
 */
jQuery(function ($) {
	'use strict';

	var $table = $('#qrsi-items-table');
	if (!$table.length) { return; }

	var template = $('#tmpl-qrsi-item-row').html();
	var nextIndex = $table.children('tbody.qrsi-item').length;

	function addItem(focus) {
		var $item = $(template.split('{{INDEX}}').join(String(nextIndex++)));
		$table.append($item);
		if (focus) { $item.find('.qrsi-item-name').trigger('focus'); }
		return $item;
	}

	// Start new containers with one empty row ready to type into.
	if (!$table.children('tbody.qrsi-item').length) { addItem(false); }

	$('#qrsi-add-item').on('click', function () { addItem(true); });

	$table.on('click', '.qrsi-remove', function () {
		$(this).closest('tbody.qrsi-item').remove();
		if (!$table.children('tbody.qrsi-item').length) { addItem(true); }
	});

	$table.on('click', '.qrsi-toggle-details', function () {
		var $details = $(this).closest('tbody.qrsi-item').find('.qrsi-item-details');
		var open = $details.prop('hidden');
		$details.prop('hidden', !open);
		$(this).attr('aria-expanded', String(open));
		if (open) { $details.find('input[type=text]').first().trigger('focus'); }
	});

	// Enter in an item field adds a new item (instead of submitting the post form).
	$table.on('keydown', 'input[type="text"], input[type="number"]', function (e) {
		if (e.key !== 'Enter') { return; }
		e.preventDefault();
		var $item = $(this).closest('tbody.qrsi-item');
		var $next = $item.nextAll('tbody.qrsi-item').first();
		if ($next.length) {
			$next.find('.qrsi-item-name').trigger('focus');
		} else {
			addItem(true);
		}
	});

	$table.sortable({
		items: '> tbody.qrsi-item',
		handle: '.qrsi-handle',
		axis: 'y',
		helper: function (e, tbody) {
			// Keep cell widths while dragging.
			var $orig = tbody.find('tr:first').children();
			var $helper = tbody.clone();
			$helper.find('tr:first').children().each(function (i) { $(this).width($orig.eq(i).width()); });
			$helper.find('.qrsi-item-details').remove();
			return $helper;
		},
		placeholder: 'qrsi-item-placeholder',
		start: function (e, ui) { ui.placeholder.html('<tr><td colspan="6"></td></tr>'); }
	});

	// Photo and receipt pickers (media library).
	$table.on('click', '.qrsi-photo-button', function (e) {
		e.preventDefault();
		var $btn = $(this);
		var $input = $btn.closest('tbody.qrsi-item').find($btn.data('target') || '.qrsi-photo-id');

		if ($btn.hasClass('has-photo') && window.confirm(qrsiAdmin.removePhoto)) {
			$input.val('');
			$btn.removeClass('has-photo').css('background-image', '');
			return;
		}

		var frame = wp.media({
			title: qrsiAdmin.choosePhoto,
			button: { text: qrsiAdmin.usePhoto },
			library: { type: 'image' },
			multiple: false
		});
		frame.on('select', function () {
			var att = frame.state().get('selection').first().toJSON();
			var thumb = (att.sizes && att.sizes.thumbnail) ? att.sizes.thumbnail.url : att.url;
			$input.val(att.id);
			$btn.addClass('has-photo').css('background-image', 'url("' + thumb + '")');
		});
		frame.open();
	});

	// Extra photos for an item (choose several at once).
	$table.on('click', '.qrsi-gallery-button', function (e) {
		e.preventDefault();
		var $wrap = $(this).closest('.qrsi-gallery');
		var $input = $wrap.find('.qrsi-gallery-ids');
		var frame = wp.media({ title: qrsiAdmin.choosePhoto, button: { text: qrsiAdmin.usePhoto }, library: { type: 'image' }, multiple: 'add' });
		frame.on('open', function () {
			var sel = frame.state().get('selection');
			($input.val() || '').split(',').filter(Boolean).forEach(function (id) { var a = wp.media.attachment(id); a.fetch(); sel.add(a); });
		});
		frame.on('select', function () {
			var atts = frame.state().get('selection').toJSON().slice(0, 12);
			$input.val(atts.map(function (a) { return a.id; }).join(','));
			$wrap.find('.qrsi-gallery-thumbs').html(atts.map(function (a) {
				var t = (a.sizes && a.sizes.thumbnail) ? a.sizes.thumbnail.url : a.url;
				return '<img src="' + t + '" alt="">';
			}).join(''));
		});
		frame.open();
	});

	$('.qrsi-regenerate-link').on('click', function (e) {
		if (!window.confirm(qrsiAdmin.confirmReplace)) { e.preventDefault(); }
	});
});
