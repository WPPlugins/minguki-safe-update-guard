(function () {
	'use strict';

	document.addEventListener('DOMContentLoaded', function () {
		var tabBtns = document.querySelectorAll('.minguki-pf-wrap .mpf-tab-btn');
		var panels  = document.querySelectorAll('.minguki-pf-wrap .mpf-tab-panel');

		tabBtns.forEach(function (btn) {
			btn.addEventListener('click', function () {
				var target = btn.getAttribute('data-tab');
				tabBtns.forEach(function (b) {
					b.classList.remove('is-active');
				});
				btn.classList.add('is-active');

				panels.forEach(function (p) {
					var name = p.getAttribute('data-panel');
					if (target === 'all') {
						p.classList.toggle('is-active', name !== 'pro');
					} else {
						p.classList.toggle('is-active', name === target);
					}
				});
			});
		});

		var copyBtn     = document.getElementById('mpf-copy-summary');
		var summaryArea = document.getElementById('mpf-summary-text');

		if (copyBtn && summaryArea && navigator.clipboard) {
			copyBtn.addEventListener('click', function () {
				navigator.clipboard.writeText(summaryArea.value).then(function () {
					var original = copyBtn.textContent;
					copyBtn.textContent = 'Copied to clipboard';
					setTimeout(function () {
						copyBtn.textContent = original;
					}, 2000);
				});
			});
		}
	});
})();
