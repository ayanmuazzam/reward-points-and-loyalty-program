/**
 * Admin scripts for Points and Rewards (Manage Points table: Adjust points, DataTables).
 */
(function ($) {
	'use strict';

	var localized = typeof FMEPAR_localizedData !== 'undefined' ? FMEPAR_localizedData : {};

	// Toggle Adjust points form
	$(document).on('click', '.fme-par-adjust-points-toggle', function () {
		var $wrap = $(this).closest('.fme-par-adjust-points-inline');
		var $form = $wrap.find('.fme-par-adjust-points-form');
		var $feedback = $wrap.find('.fme-par-adjust-feedback');
		$form.toggle();
		$feedback.empty();
	});

	// Submit Adjust points
	$(document).on('click', '.fme-par-adjust-submit', function () {
		var $wrap = $(this).closest('.fme-par-adjust-points-inline');
		var $form = $wrap.find('.fme-par-adjust-points-form');
		var $feedback = $wrap.find('.fme-par-adjust-feedback');
		var $balanceCell = $wrap.closest('tr').find('td').eq(1);
		var $submitBtn = $wrap.find('.fme-par-adjust-submit');

		var userId = $wrap.attr('data-user-id');
		var amount = parseInt($wrap.find('.fme-par-adjust-amount').val(), 10);
		var mode = $wrap.find('.fme-par-adjust-mode').val();
		var note = $wrap.find('.fme-par-adjust-note').val() || '';

		$feedback.removeClass('notice-success notice-error').empty();

		if (!userId || amount <= 0) {
			$feedback.addClass('notice notice-error is-dismissible').text(
				typeof FMEPAR_localizedData !== 'undefined' && FMEPAR_localizedData.i18n && FMEPAR_localizedData.i18n.enterPositivePoints
					? FMEPAR_localizedData.i18n.enterPositivePoints
					: 'Please enter a positive number of points.'
			);
			return;
		}

		var submitText = $submitBtn.text();
		$submitBtn.prop('disabled', true).text('…');

		$.post(
			localized.ajaxUrl || (typeof ajaxurl !== 'undefined' ? ajaxurl : ''),
			{
				action: 'fme_par_admin_adjust_points',
				nonce: localized.nonce,
				user_id: userId,
				points: amount,
				mode: mode,
				note: note
			},
			function (response) {
				$submitBtn.prop('disabled', false).text(submitText);
				if (response.success && response.data) {
					$feedback.addClass('notice notice-success is-dismissible').text(response.data.message || '');
					if (typeof response.data.balance !== 'undefined' && $balanceCell.length) {
						$balanceCell.text(response.data.balance.toLocaleString());
					}
					$wrap.find('.fme-par-adjust-amount').val('');
					$wrap.find('.fme-par-adjust-note').val('');
				} else {
					$feedback.addClass('notice notice-error is-dismissible').text(
						(response.data && response.data.message) ? response.data.message : 'Request failed.'
					);
				}
			}
		).fail(function () {
			$submitBtn.prop('disabled', false).text(submitText);
			$feedback.addClass('notice notice-error is-dismissible').text('Request failed.');
		});
	});

	// Apply Select2 to earning_actions_allowed_roles
	$('#earning_actions_allowed_roles').select2({
		placeholder: 'Select roles',
		allowClear: true,
		width: '400px'
	});

})(jQuery);
