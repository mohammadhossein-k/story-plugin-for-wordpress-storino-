jQuery(function ($) {
	'use strict';

	var $wrap = $('#pls-slides-wrap');

	// تغییر نوع اسلاید (تصویر/ویدیو)
	$wrap.on('change', '.pls-type-select', function () {
		var $row = $(this).closest('.pls-row');
		var val = $(this).val();
		if (val === 'video') {
			$row.find('.pls-only-image').hide();
			$row.find('.pls-only-video').show();
		} else {
			$row.find('.pls-only-video').hide();
			$row.find('.pls-only-image').show();
		}
	});

	// تغییر منبع ویدیو (آپلود/لینک)
	$wrap.on('change', '.pls-video-source-select', function () {
		var $row = $(this).closest('.pls-row');
		var val = $(this).val();
		if (val === 'url') {
			$row.find('.pls-video-upload-block').hide();
			$row.find('.pls-video-url-block').show();
		} else {
			$row.find('.pls-video-url-block').hide();
			$row.find('.pls-video-upload-block').show();
		}
	});

	// انتخاب‌گر رسانه وردپرس (Media Library)
	function openMediaPicker(type, onSelect) {
		var frame = wp.media({
			title: type === 'video' ? 'انتخاب فایل ویدیو' : 'انتخاب تصویر',
			library: { type: type === 'video' ? 'video' : 'image' },
			multiple: false,
		});
		frame.on('select', function () {
			var attachment = frame.state().get('selection').first().toJSON();
			onSelect(attachment);
		});
		frame.open();
	}

	$wrap.on('click', '.pls-upload-image', function (e) {
		e.preventDefault();
		var $row = $(this).closest('.pls-row');
		openMediaPicker('image', function (att) {
			$row.find('.pls-image-id').val(att.id);
			var $prev = $row.find('.pls-image-preview');
			var thumb = (att.sizes && att.sizes.thumbnail) ? att.sizes.thumbnail.url : att.url;
			$prev.html('<img src="' + thumb + '">');
		});
	});

	$wrap.on('click', '.pls-upload-video', function (e) {
		e.preventDefault();
		var $row = $(this).closest('.pls-row');
		openMediaPicker('video', function (att) {
			$row.find('.pls-video-id').val(att.id);
			$row.find('.pls-video-preview').html('<span class="pls-file-chip">فایل انتخاب شد: ' + att.filename + '</span>');
		});
	});

	$wrap.on('click', '.pls-upload-poster', function (e) {
		e.preventDefault();
		var $row = $(this).closest('.pls-row');
		openMediaPicker('image', function (att) {
			$row.find('.pls-poster-id').val(att.id);
			var $prev = $row.find('.pls-poster-preview');
			var thumb = (att.sizes && att.sizes.thumbnail) ? att.sizes.thumbnail.url : att.url;
			$prev.html('<img src="' + thumb + '">');
		});
	});

	/* ============================================================
	   صفحه «تنظیمات ظاهری» — آپلود آیکن‌های سراسری
	   ============================================================ */
	var $iconWrap = $('#pls-icon-settings-wrap');

	$iconWrap.on('click', '.pls-upload-icon', function (e) {
		e.preventDefault();
		var $row = $(this).closest('.pls-row');
		openMediaPicker('image', function (att) {
			$row.find('.pls-icon-id').val(att.id);
			var $prev = $row.find('.pls-icon-preview');
			var thumb = (att.sizes && att.sizes.thumbnail) ? att.sizes.thumbnail.url : att.url;
			$prev.html('<img src="' + thumb + '" style="max-width:48px;max-height:48px;border-radius:6px;border:1px solid #ddd;">');
			$row.find('.pls-remove-icon').show();
		});
	});

	$iconWrap.on('click', '.pls-remove-icon', function (e) {
		e.preventDefault();
		var $row = $(this).closest('.pls-row');
		$row.find('.pls-icon-id').val('0');
		$row.find('.pls-icon-preview').empty();
		$(this).hide();
	});
});
