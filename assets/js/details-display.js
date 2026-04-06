/**
 * Frontend Script for IMME User Details
 *
 * @package IMME_User_Details
 */

jQuery(document).ready(function($) {
	'use strict';
	
	const detailsWrappers = $('.imme-user-details-wrapper');
	const standaloneFields = $('.imme-detail-nationality[data-form-id], .imme-detail-visa-type[data-form-id], .imme-detail-total[data-form-id]');
	
	if ( detailsWrappers.length === 0 && standaloneFields.length === 0 ) {
		return;
	}

	$(document).on('click', '.edit-step-1', function(event) {
		event.preventDefault();
		$('.wpforms-page').hide();
		$('.wpforms-page-1').show();
		$('.wpforms-submit-container').hide();
		$('.wpforms-page-indicator-page').removeClass('active');
		$('.wpforms-page-indicator-page-1').addClass('active');
	});
	
	function escapeHtml(text) {
		const div = document.createElement('div');
		div.textContent = text;
		return div.innerHTML;
	}
	
	const formCache = {};
	function getFormWrapper(formId) {
		if ( !formId ) {
			return null;
		}
		
		if ( formCache[formId] ) {
			return formCache[formId];
		}
		
		let formWrapper = $('#wpforms-' + formId + '-form');
		if ( formWrapper.length === 0 ) {
			formWrapper = $('form[data-formid="' + formId + '"]');
		}
		if ( formWrapper.length === 0 ) {
			formWrapper = $('form').filter(function() {
				return $(this).find('[name*="wpforms[fields]"]').length > 0;
			});
		}
		
		formCache[formId] = formWrapper;
		return formWrapper;
	}
	
	function getFieldDisplayValue(formWrapper, fieldId) {
		if ( !formWrapper || formWrapper.length === 0 || !fieldId || isNaN(fieldId) ) {
			return '';
		}

		const $paymentTotal = formWrapper.find('.wpforms-field-payment-total[data-field-id="' + fieldId + '"] .wpforms-payment-total').first();
		if ( $paymentTotal.length > 0 ) {
			const totalText = $paymentTotal.text().trim();
			if ( totalText !== '' ) {
				return totalText;
			}
		}
		
		let $input = formWrapper.find(
			'input[type="text"][name="wpforms[fields][' + fieldId + ']"],' +
			'input[type="email"][name="wpforms[fields][' + fieldId + ']"],' +
			'input[type="tel"][name="wpforms[fields][' + fieldId + ']"],' +
			'input[type="number"][name="wpforms[fields][' + fieldId + ']"],' +
			'input[type="url"][name="wpforms[fields][' + fieldId + ']"],' +
			'input[type="date"][name="wpforms[fields][' + fieldId + ']"],' +
			'input[type="hidden"][name="wpforms[fields][' + fieldId + ']"],' +
			'textarea[name="wpforms[fields][' + fieldId + ']"]'
		);
		
		if ( $input.length > 0 ) {
			const value = $input.val();
			return value ? value.toString().trim() : '';
		}
		
		$input = formWrapper.find('select[name="wpforms[fields][' + fieldId + ']"]');
		if ( $input.length > 0 ) {
			const value = $input.val();
			if ( value && value.toString().trim() !== '' ) {
				const text = $input.find('option:selected').text().trim();
				return text !== '' ? text : value;
			}
			return '';
		}
		
		$input = formWrapper.find('input[type="radio"][name="wpforms[fields][' + fieldId + ']"]:checked');
		if ( $input.length > 0 ) {
			const inputId = $input.attr('id');
			let labelText = '';
			if ( inputId ) {
				labelText = formWrapper.find('label[for="' + inputId + '"]').text().trim();
			}
			if ( labelText === '' ) {
				labelText = $input.closest('li').find('label').text().trim();
			}
			return labelText;
		}
		
		$input = formWrapper.find('input[type="checkbox"][name="wpforms[fields][' + fieldId + ']"]:checked');
		if ( $input.length > 0 ) {
			const valuesArray = [];
			$input.each(function() {
				const checkboxId = $(this).attr('id');
				let label = '';
				if ( checkboxId ) {
					label = formWrapper.find('label[for="' + checkboxId + '"]').text().trim();
				}
				if ( label === '' ) {
					label = $(this).closest('li').find('label').text().trim();
				}
				if ( label !== '' ) {
					valuesArray.push(label);
					return;
				}
				
				const val = $(this).val();
				if ( val && val.toString().trim() !== '' ) {
					valuesArray.push(val);
				}
			});
			return valuesArray.join(', ');
		}
		
		return '';
	}
	
	detailsWrappers.each(function() {
		const detailsWrapper = $(this);
		const formId = detailsWrapper.data('form-id');
		const fieldIdsString = detailsWrapper.data('field-ids');
		const nationalityFieldId = parseInt(detailsWrapper.data('nationality-field-id'), 10);
		const visaFieldId = parseInt(detailsWrapper.data('visa-field-id'), 10);
		const totalFieldId = parseInt(detailsWrapper.data('total-field-id'), 10);
		const fieldLabelsElement = detailsWrapper.find('.imme-form-fields-details');
		
		if ( !formId ) {
			return;
		}
		
		let selectedFieldIds = [];
		if ( fieldIdsString ) {
			selectedFieldIds = fieldIdsString.toString().split(',').map(function(id) {
				return parseInt(id, 10);
			}).filter(function(id) {
				return !isNaN(id) && id > 0;
			});
		}
		
		let fieldLabels = {};
		const labelsJson = fieldLabelsElement.data('field-labels');
		if ( labelsJson && typeof labelsJson === 'object' ) {
			fieldLabels = labelsJson;
		}
		
		const formWrapper = getFormWrapper(formId);
		if ( !formWrapper || formWrapper.length === 0 ) {
			console.warn('IMME: WPForm not found on page');
			return;
		}
		
		function getSelectedFieldValues() {
			const values = {};
			
			if ( selectedFieldIds.length === 0 ) {
				return values;
			}
			
			selectedFieldIds.forEach(function(fieldId) {
				const displayValue = getFieldDisplayValue(formWrapper, fieldId);
				if ( displayValue !== '' ) {
					values[fieldId] = displayValue;
				}
			});
			
			return values;
		}
		
		function updateNationalityVisaDisplay() {
			const notSelectedText = 'Not selected';
			const nationalityValue = getFieldDisplayValue(formWrapper, nationalityFieldId);
			const visaValue = getFieldDisplayValue(formWrapper, visaFieldId);
			const totalValue = getFieldDisplayValue(formWrapper, totalFieldId);
			
			const $nationalityTarget = detailsWrapper.find('.imme-detail-nationality');
			const $visaTarget = detailsWrapper.find('.imme-detail-visa-type');
			const $totalTarget = detailsWrapper.find('.imme-detail-total');
			
			if ( $nationalityTarget.length > 0 ) {
				$nationalityTarget.text(nationalityValue !== '' ? nationalityValue : notSelectedText);
			}
			
			if ( $visaTarget.length > 0 ) {
				$visaTarget.text(visaValue !== '' ? visaValue : notSelectedText);
			}
			
			if ( $totalTarget.length > 0 ) {
				$totalTarget.text(totalValue !== '' ? totalValue : notSelectedText);
			}
		}
		
		function updateDetailsDisplay() {
			const fieldValues = getSelectedFieldValues();
			let fieldsHtml = '';
			
			selectedFieldIds.forEach(function(fieldId) {
				if ( fieldValues.hasOwnProperty(fieldId) ) {
					const fieldLabel = fieldLabels[fieldId] || 'Field ' + fieldId;
					const fieldValue = fieldValues[fieldId];
					
					fieldsHtml += `
						<div class="imme-detail-item" data-field-id="${fieldId}">
							<span class="imme-detail-label">${escapeHtml(fieldLabel)}:</span>
							<span class="imme-detail-value">${escapeHtml(fieldValue)}</span>
						</div>
					`;
				}
			});
			
			fieldLabelsElement.html(fieldsHtml);
		}
		
		function refreshAll() {
			updateNationalityVisaDisplay();
			updateDetailsDisplay();
		}
		
		formWrapper.on('change', 'input, select, textarea', function() {
			refreshAll();
		});
		
		formWrapper.on('input', 'input[type="text"], input[type="email"], input[type="tel"], textarea', function() {
			refreshAll();
		});
		
		$(document).on('wpformsFieldUpdate', function() {
			refreshAll();
		});

		$(document).on('wpformsPageChange', function() {
			setTimeout(function() {
				refreshAll();
			}, 100);
		});
		
		formWrapper.on('choice', 'select', function() {
			setTimeout(function() {
				refreshAll();
			}, 50);
		});

		const paymentTotalNode = formWrapper.find('.wpforms-field-payment-total .wpforms-payment-total').get(0);
		if ( paymentTotalNode && typeof MutationObserver !== 'undefined' ) {
			const totalObserver = new MutationObserver(function() {
				refreshAll();
			});
			totalObserver.observe(paymentTotalNode, { childList: true, characterData: true, subtree: true });
		}
		
		setTimeout(function() {
			refreshAll();
		}, 500);
	});
	
	const standaloneFormIds = {};
	standaloneFields.each(function() {
		const formId = parseInt($(this).data('form-id'), 10);
		if ( formId ) {
			standaloneFormIds[formId] = true;
		}
	});
	
	Object.keys(standaloneFormIds).forEach(function(formIdKey) {
		const formId = parseInt(formIdKey, 10);
		const formWrapper = getFormWrapper(formId);
		if ( !formWrapper || formWrapper.length === 0 ) {
			return;
		}
		
		function refreshStandalone() {
			const notSelectedText = 'Not selected';
			standaloneFields.filter('[data-form-id="' + formId + '"]').each(function() {
				const $field = $(this);
				const fieldId = parseInt($field.data('field-id'), 10);
				const displayValue = getFieldDisplayValue(formWrapper, fieldId);
				$field.text(displayValue !== '' ? displayValue : notSelectedText);
			});
		}
		
		formWrapper.on('change', 'input, select, textarea', function() {
			refreshStandalone();
		});
		
		formWrapper.on('input', 'input[type="text"], input[type="email"], input[type="tel"], textarea', function() {
			refreshStandalone();
		});
		
		$(document).on('wpformsFieldUpdate', function() {
			refreshStandalone();
		});

		$(document).on('wpformsPageChange', function() {
			setTimeout(function() {
				refreshStandalone();
			}, 100);
		});
		
		formWrapper.on('choice', 'select', function() {
			setTimeout(function() {
				refreshStandalone();
			}, 50);
		});

		const paymentTotalNode = formWrapper.find('.wpforms-field-payment-total .wpforms-payment-total').get(0);
		if ( paymentTotalNode && typeof MutationObserver !== 'undefined' ) {
			const totalObserver = new MutationObserver(function() {
				refreshStandalone();
			});
			totalObserver.observe(paymentTotalNode, { childList: true, characterData: true, subtree: true });
		}
		
		setTimeout(function() {
			refreshStandalone();
		}, 500);
	});
});
