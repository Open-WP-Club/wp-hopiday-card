(() => {
	'use strict';

	function revealMatching(select, attribute, showAll = '') {
		const rows = document.querySelectorAll('[' + attribute + ']');
		select.addEventListener('change', () => {
			for (const row of rows) {
				row.hidden = select.value !== showAll && select.value !== row.getAttribute(attribute);
			}
		});
	}

	revealMatching(document.querySelector('#wphc-language'), 'data-copy-language', 'auto');
	revealMatching(document.querySelector('#wphc-illustration'), 'data-holiday-image');

	const placement = document.querySelector('#wphc-placement');
	placement.addEventListener('change', () => {
		document.querySelector('[data-shortcode-help]').hidden = placement.value !== 'shortcode';
	});

	for (const picker of document.querySelectorAll('.wphc-date-picker')) {
		picker.addEventListener('click', (event) => {
			if (event.target.closest('[data-add-date]')) {
				const row = picker.querySelector('template').content.cloneNode(true);
				const input = row.querySelector('input');
				picker.querySelector('[data-date-rows]').append(row);
				input.focus();
			}
			if (event.target.closest('[data-remove-date]')) {
				event.target.closest('[data-date-row]').remove();
				picker.querySelector('[data-add-date]').focus();
			}
		});
	}

	for (const picker of document.querySelectorAll('.wphc-image-picker')) {
		const input = picker.querySelector('input');
		const preview = picker.querySelector('img');
		const remove = picker.querySelector('[data-remove-image]');
		let frame;

		picker.querySelector('[data-select-image]').addEventListener('click', () => {
			if (!frame) {
				frame = wp.media({
					title: picker.dataset.title,
					button: {text: picker.dataset.title},
					library: {type: 'image'},
					multiple: false,
				});
				frame.on('select', () => {
					const image = frame.state().get('selection').first().toJSON();
					input.value = image.id;
					preview.src = image.sizes?.thumbnail?.url ?? image.url;
					preview.hidden = false;
					remove.hidden = false;
				});
			}
			frame.open();
		});

		remove.addEventListener('click', () => {
			input.value = '';
			preview.src = picker.dataset.bundled;
			remove.hidden = true;
			picker.querySelector('[data-select-image]').focus();
		});
	}
})();
