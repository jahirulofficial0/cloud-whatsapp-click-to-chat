(function () {
	'use strict';
	var button = document.querySelector('.cwctc-button.cwctc-hidden');
	if (!button) {
		return;
	}
	var delay = parseInt(button.getAttribute('data-delay'), 10);
	if (isNaN(delay) || delay <= 0) {
		button.classList.remove('cwctc-hidden');
		return;
	}
	window.setTimeout(function () {
		button.classList.remove('cwctc-hidden');
	}, delay * 1000);
})();
