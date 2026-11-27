(function () {
	'use strict';

	document.addEventListener('DOMContentLoaded', function () {
		// Smooth tab switching for standard sections without losing unsaved edits.
		var tabs = document.querySelectorAll('.wpfh-cf-tabs .nav-tab[data-wpfh-tab]');
		var panels = document.querySelectorAll('.wpfh-cf-section-panel[data-wpfh-panel]');
		var tabInput = document.getElementById('wpfh-cf-active-tab-input');

		if (panels.length > 0) {
			tabs.forEach(function (tab) {
				var target = tab.getAttribute('data-wpfh-tab');
				if (target === 'conditional') {
					return;
				}
				tab.addEventListener('click', function (e) {
					e.preventDefault();
					tabs.forEach(function (t) {
						t.classList.remove('nav-tab-active');
					});
					tab.classList.add('nav-tab-active');

					panels.forEach(function (panel) {
						panel.classList.toggle('is-active', panel.getAttribute('data-wpfh-panel') === target);
					});

					if (tabInput) {
						tabInput.value = target;
					}
				});
			});
		}

		// Move row up / down and recalculate priority values cleanly (10, 20, 30...).
		function reindexPriorities(tbody) {
			var rows = tbody.querySelectorAll('tr.wpfh-cf-row');
			rows.forEach(function (row, idx) {
				var input = row.querySelector('.wpfh-cf-priority-input');
				if (input) {
					input.value = String((idx + 1) * 10);
				}
			});
		}

		document.addEventListener('click', function (e) {
			var upBtn = e.target.closest('.wpfh-cf-move-up');
			if (upBtn) {
				var rowUp = upBtn.closest('tr.wpfh-cf-row');
				if (rowUp && rowUp.previousElementSibling) {
					rowUp.parentNode.insertBefore(rowUp, rowUp.previousElementSibling);
					reindexPriorities(rowUp.parentNode);
				}
				return;
			}

			var downBtn = e.target.closest('.wpfh-cf-move-down');
			if (downBtn) {
				var rowDown = downBtn.closest('tr.wpfh-cf-row');
				if (rowDown && rowDown.nextElementSibling) {
					rowDown.parentNode.insertBefore(rowDown.nextElementSibling, rowDown);
					reindexPriorities(rowDown.parentNode);
				}
				return;
			}

			var removeBtn = e.target.closest('.wpfh-cf-remove-custom');
			if (removeBtn) {
				var card = removeBtn.closest('.wpfh-cf-custom-item');
				if (card) {
					card.remove();
				}
			}
		});

		// Pro repeater: add conditional custom field card.
		var addBtn = document.getElementById('wpfh-cf-add-custom-field');
		var listEl = document.getElementById('wpfh-cf-custom-list');
		var tplEl = document.getElementById('wpfh-cf-custom-template');

		if (addBtn && listEl && tplEl) {
			addBtn.addEventListener('click', function () {
				var emptyState = document.getElementById('wpfh-cf-empty-state');
				if (emptyState) {
					emptyState.remove();
				}
				var nextIndex = listEl.querySelectorAll('.wpfh-cf-custom-item').length + Date.now();
				var html = tplEl.innerHTML.replace(/__INDEX__/g, String(nextIndex));
				var wrapper = document.createElement('div');
				wrapper.innerHTML = html.trim();
				if (wrapper.firstElementChild) {
					listEl.appendChild(wrapper.firstElementChild);
				}
			});
		}
	});
})();
