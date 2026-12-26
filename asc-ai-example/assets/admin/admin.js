(function ($) {
	'use strict';

	function initSettingsMediaPicker() {
		$('.example-settings-media-select').on('click', function (e) {
			e.preventDefault();
			var $button = $(this);
			var targetInputId = $button.data('target-input');
			var $input = $('#' + targetInputId);
			var $row = $button.closest('.example-admin-media-control, td');

			if (typeof wp === 'undefined' || !wp.media) {
				return;
			}

			var frame = wp.media({
				title: 'Select default image',
				button: { text: 'Select Image' },
				multiple: false
			});

			frame.on('select', function () {
				var attachment = frame.state().get('selection').first().toJSON();
				var attachmentId = attachment.id;
				var imageUrl = attachment.url;
				if (attachment.sizes && attachment.sizes.medium) {
					imageUrl = attachment.sizes.medium.url;
				}

				$input.val(attachmentId);
				$row.find('.example-settings-media-id-text').text(attachmentId);
				var $filename = $row.find('.example-settings-media-filename');
				if ($filename.length && attachment.filename) {
					$filename.text(attachment.filename).show();
				}
				var $filenameInput = $row.find('.example-settings-media-filename-input');
				if ($filenameInput.length && attachment.filename) {
					$filenameInput.val(attachment.filename);
				}
				$row.find('.example-settings-media-preview-wrap').show();
				var $preview = $row.find('.example-settings-media-preview');
				$preview.attr('src', imageUrl).show();
			});

			frame.open();
		});

		$('.example-settings-media-clear').on('click', function (e) {
			e.preventDefault();
			var $button = $(this);
			var targetInputId = $button.data('target-input');
			var $input = $('#' + targetInputId);
			var $row = $button.closest('.example-admin-media-control, td');

			$input.val(0);
			$row.find('.example-settings-media-id-text').text('0');
			$row.find('.example-settings-media-filename').text('').hide();
			$row.find('.example-settings-media-filename-input').val('');
			$row.find('.example-settings-media-preview').attr('src', '').hide();
			$row.find('.example-settings-media-preview-wrap').hide();
		});
	}

	function initOrganizationTypeVisibility() {
		var typeSelect = document.getElementById('example-org-business-type');
		if (!typeSelect) {
			return;
		}

		function syncTypeVisibility() {
			var val = typeSelect.value;
			var supportsHours = 'Organization' !== val;
			var supportsPrice = supportsHours && 'Church' !== val;
			var hoursRows = document.querySelectorAll('.example-org-hours-row');
			for (var i = 0; i < hoursRows.length; i++) {
				if (supportsHours) {
					hoursRows[i].style.display = '';
				} else {
					hoursRows[i].style.display = 'none';
				}
			}
			var priceRows = document.querySelectorAll('.example-org-price-row');
			for (var j = 0; j < priceRows.length; j++) {
				if (supportsPrice) {
					priceRows[j].style.display = '';
				} else {
					priceRows[j].style.display = 'none';
				}
			}
		}

		typeSelect.addEventListener('change', syncTypeVisibility);
	}

	$(document).ready(function () {
		initSettingsMediaPicker();
		initOrganizationTypeVisibility();
	});
})(jQuery);
