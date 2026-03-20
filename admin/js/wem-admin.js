/* WP Event Manager — Admin JS */
(function () {
	'use strict';

	function init() {
		const startInput = document.getElementById('wem_event_date');
		const endInput   = document.getElementById('wem_event_end_date');

		if ( ! startInput || ! endInput ) return;

		endInput.addEventListener('change', function () {
			if ( startInput.value && this.value && this.value < startInput.value ) {
				this.setCustomValidity('End date cannot be before start date.');
				this.reportValidity();
			} else {
				this.setCustomValidity('');
			}
		});

		startInput.addEventListener('change', function () {
			if ( endInput.value && endInput.value < this.value ) {
				endInput.setCustomValidity('End date cannot be before start date.');
			} else {
				endInput.setCustomValidity('');
			}
		});
	}

	document.addEventListener('DOMContentLoaded', init);
}());
