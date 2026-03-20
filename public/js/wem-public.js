/* global jQuery, wemData */
(function ($) {
	'use strict';

	function initRsvpForm() {
		var $form   = $('#wem-rsvp-form');
		var $notice = $form.find('.wem-form-notice');
		var $btn    = $form.find('.wem-submit-btn');

		if ( ! $form.length ) return;

		$form.on('submit', function (e) {
			e.preventDefault();

			var $f = $(this);
			if ( ! $f.find('#wem-tos').is(':checked') ) {
				showNotice('error', wemData.i18n.error);
				return;
			}

			$btn.prop('disabled', true).text(wemData.i18n.sending);
			hideNotice();

			$.ajax({
				url:  wemData.ajaxUrl,
				type: 'POST',
				data: {
					action:        'wem_submit_rsvp',
					nonce:         wemData.nonce,
					event_id:      wemData.eventId,
					name:          $.trim($f.find('#wem-name').val()),
					email:         $.trim($f.find('#wem-email').val()),
					tos:           $f.find('#wem-tos').is(':checked') ? '1' : '0',
					receive_email: $f.find('#wem-receive-email').is(':checked') ? '1' : '0',
				},
				success: function (res) {
					if ( res.success ) {
						showNotice('success', res.data.message);
						$f[0].reset();
						$btn.prop('disabled', true).text('✓ RSVP Confirmed');
					} else {
						var code = res.data && res.data.code;
						showNotice('error', code === 'full' ? wemData.i18n.full : (res.data.message || wemData.i18n.error));
						$btn.prop('disabled', false).text('Confirm RSVP');
					}
				},
				error: function () {
					showNotice('error', wemData.i18n.error);
					$btn.prop('disabled', false).text('Confirm RSVP');
				},
			});
		});

		function showNotice(type, msg) {
			$notice.removeClass('success error').addClass(type).text(msg).show();
		}

		function hideNotice() {
			$notice.hide().removeClass('success error');
		}
	}

	$(document).ready(initRsvpForm);

}(jQuery));
