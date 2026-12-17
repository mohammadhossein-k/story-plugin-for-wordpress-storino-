(function ($) {
	'use strict';

	let registered = false;

	function registerControl() {
		const editor = window.elementor;
		const BaseData = editor?.modules?.controls?.BaseData;
		if (registered || !BaseData || typeof editor.addControlView !== 'function') {
			return;
		}

		editor.addControlView('pls-story-order', BaseData.extend({
			events() {
				return Object.assign({}, BaseData.prototype.events.call(this), {
					'change .pls-story-order-picker': 'addStory',
					'click .pls-story-order-remove': 'removeStory',
					'keydown .pls-story-order-handle': 'moveStoryWithKeyboard',
				});
			},

			getSelectedIds() {
				const value = this.getControlValue();
				return Array.isArray(value) ? value.map(String) : [];
			},

			applySavedValue() {
				const ids = this.getSelectedIds();
				const options = this.model.get('options') || {};
				const $picker = this.$('.pls-story-order-picker');
				const $list = this.$('.pls-story-order-list');
				this.$('.pls-story-order-empty').prop('hidden', ids.length > 0);

				$list.empty();
				ids.forEach(function (id) {
					const title = options[id] || 'استوری #' + id;
					const $row = $('<li>', { 'data-story-id': id });
					$row.append(
						$('<button>', {
							type: 'button',
							class: 'pls-story-order-handle',
							text: '↕ جابه‌جایی',
							'aria-label': 'جابه‌جایی ' + title,
						}),
						$('<span>', { class: 'pls-story-order-title', text: title }),
						$('<button>', {
							type: 'button',
							class: 'pls-story-order-remove eicon-close',
							'aria-label': 'برداشتن ' + title + ' از انتخاب',
						})
					);
					$list.append($row);
				});

				if (!$list.sortable('instance')) {
					$list.sortable({
						axis: 'y',
						items: '> li',
						handle: '.pls-story-order-handle',
						cancel: '.pls-story-order-remove',
						placeholder: 'pls-story-order-placeholder',
						forcePlaceholderSize: true,
						update: () => this.saveListOrder(),
					});
				}

				$picker.val('');
				if (typeof $.fn.select2 === 'function') {
					if (!$picker.data('select2')) {
						$picker.select2({
							width: '100%',
							placeholder: $picker.find('option:first').text(),
							dir: document.dir === 'rtl' ? 'rtl' : 'ltr',
							sorter: (results) => {
								const selected = new Set(this.getSelectedIds());
								return results.filter((result) => !selected.has(result.id));
							},
						});
					}
					$picker.trigger('change.select2');
				} else {
					const selected = new Set(ids);
					$picker.find('option').each(function () {
						this.disabled = selected.has(this.value);
					});
				}
			},

			addStory(event) {
				const id = event.currentTarget.value;
				const ids = this.getSelectedIds();
				if (id && !ids.includes(id)) {
					this.setValue(ids.concat(id));
					this.applySavedValue();
				}
			},

			removeStory(event) {
				const id = $(event.currentTarget).closest('li').attr('data-story-id');
				this.setValue(this.getSelectedIds().filter((storyId) => storyId !== id));
				this.applySavedValue();
				const $picker = this.$('.pls-story-order-picker');
				const $selection = $picker.next('.select2').find('.select2-selection');
				($selection.length ? $selection : $picker).trigger('focus');
			},

			moveStoryWithKeyboard(event) {
				if (event.key !== 'ArrowUp' && event.key !== 'ArrowDown') {
					return;
				}
				event.preventDefault();
				event.stopPropagation();

				const $row = $(event.currentTarget).closest('li');
				const up = event.key === 'ArrowUp';
				const $neighbor = up ? $row.prev() : $row.next();
				if ($neighbor.length) {
					$row[up ? 'insertBefore' : 'insertAfter']($neighbor);
					this.saveListOrder();
					event.currentTarget.focus();
				}
			},

			saveListOrder() {
				const ids = this.$('.pls-story-order-list').children('[data-story-id]').map(function () {
					return this.getAttribute('data-story-id');
				}).get();
				this.setValue(ids);
			},

			onBeforeDestroy() {
				const $picker = this.$('.pls-story-order-picker');
				const $list = this.$('.pls-story-order-list');
				if ($picker.data('select2')) {
					$picker.select2('destroy');
				}
				if ($list.length && $list.sortable('instance')) {
					$list.sortable('destroy');
				}
			},
		}));
		registered = true;
	}

	$(window).on('elementor/init', registerControl);
	window.addEventListener('elementor:init', registerControl);
	registerControl();
})(jQuery);
