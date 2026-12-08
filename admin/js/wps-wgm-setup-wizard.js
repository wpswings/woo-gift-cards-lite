/**
 * Basic Setup Wizard: step navigation, validation and saving.
 * Same flow as the Points and Rewards setup wizard.
 *
 * @package woo-gift-cards-lite
 * @since   3.3.0
 */

(function ($) {
	'use strict';

	var currentStep = 0;
	var lastStep    = 0;
	var isSaving    = false;
	var i18n        = {};

	/**
	 * Replace %s / %1$s placeholders.
	 */
	function format( text ) {
		var args = Array.prototype.slice.call( arguments, 1 );
		var i    = 0;
		return String( text || '' ).replace( /%(\d+\$)?s/g, function ( match, position ) {
			var index = position ? parseInt( position, 10 ) - 1 : i++;
			return undefined !== args[ index ] ? args[ index ] : '';
		} );
	}

	/**
	 * Initialize the wizard.
	 */
	function initWizard() {
		i18n     = ( window.wps_wgm_wizard_obj && wps_wgm_wizard_obj.i18n ) || {};
		lastStep = $( '.wps-wgm-sw-wizard-step' ).length - 1;

		$( '.wps-wgm-sw-btn-next' ).on( 'click', handleNext );
		$( '.wps-wgm-sw-btn-prev' ).on( 'click', handlePrevious );
		$( '#wps-wgm-sw-wizard-form' ).on( 'submit', handleFinish );

		// Card selection (radio cards).
		$( document ).on( 'change', '.wps-wgm-sw-template-card input[type="radio"]', function () {
			var name = $( this ).attr( 'name' );
			$( '.wps-wgm-sw-template-card input[name="' + name + '"]' ).closest( '.wps-wgm-sw-template-card' ).removeClass( 'wps-wgm-sw-template-selected' );
			$( this ).closest( '.wps-wgm-sw-template-card' ).addClass( 'wps-wgm-sw-template-selected' );
		} );

		// Skip Setup: confirm first; never while saving.
		$( '.wps-wgm-sw-skip-wizard' ).on( 'click', function ( e ) {
			if ( isSaving ) {
				e.preventDefault();
				return;
			}
			var message = $( this ).data( 'confirm' );
			if ( message && ! window.confirm( message ) ) {
				e.preventDefault();
			}
		} );

		// Master Enable off: warn on step 1 and change the last step's heading.
		var $hero = $( '.wps-wgm-sw-hero' );
		$hero.data( 'title', $hero.find( 'h2' ).text() ).data( 'text', $hero.find( 'p' ).text() );
		$( '#wps_wgm_sw_plugin_enable' ).on( 'change', updateEnabledState );
		updateEnabledState();

		// Product step: show the price fields of the chosen pricing type.
		$( document ).on( 'change', 'input[name="product[pricing]"]', togglePricingFields );
		togglePricingFields();

		// Fields that only apply when a toggle is on.
		$( document ).on( 'change', '[data-wps-wgm-sw-toggles]', toggleDependents );
		$( '[data-wps-wgm-sw-toggles]' ).each( toggleDependents );

		// Clear a field's error as soon as it is changed.
		$( document ).on( 'input change', '.wps-wgm-sw-wizard-step input, .wps-wgm-sw-wizard-step select, .wps-wgm-sw-wizard-step textarea', function () {
			clearFieldError( $( this ) );
		} );

		// Go back by clicking a finished step.
		$( '.wps-wgm-sw-progress-step' ).on( 'click', function () {
			var stepNum = parseInt( $( this ).data( 'step' ), 10 );
			if ( ! isSaving && stepNum < currentStep ) {
				goToStep( stepNum );
			}
		} );

		updateStepDisplay( false );
	}

	/**
	 * Show or hide the fields controlled by a toggle.
	 */
	function toggleDependents() {
		var $toggle = $( this );
		$( $toggle.data( 'wps-wgm-sw-toggles' ) ).toggle( $toggle.is( ':checked' ) );
	}

	/**
	 * Gift cards switched off: show the warning and use the "review" heading.
	 */
	function updateEnabledState() {
		var enabled = $( '#wps_wgm_sw_plugin_enable' ).is( ':checked' );
		var $hero   = $( '.wps-wgm-sw-hero' );

		$( '#wps-wgm-sw-disabled-warning' ).prop( 'hidden', enabled );
		$hero.toggleClass( 'is-disabled', ! enabled );
		$hero.find( 'h2' ).text( enabled ? $hero.data( 'title' ) : $hero.data( 'hero-disabled-title' ) );
		$hero.find( 'p' ).text( enabled ? $hero.data( 'text' ) : $hero.data( 'hero-disabled-text' ) );
	}

	/**
	 * Show only the price fields of the selected pricing type.
	 */
	function togglePricingFields() {
		var type = $( 'input[name="product[pricing]"]:checked' ).val();
		$( '.wps-wgm-sw-pricing-group' ).each( function () {
			$( this ).toggle( $( this ).data( 'pricing' ) === type );
		} );
	}

	function handleNext( e ) {
		e.preventDefault();
		if ( isSaving || ! validateCurrentStep() ) {
			return;
		}
		if ( currentStep < lastStep ) {
			currentStep++;
			updateStepDisplay( true );
		}
	}

	function handlePrevious( e ) {
		e.preventDefault();
		if ( ! isSaving && currentStep > 0 ) {
			currentStep--;
			updateStepDisplay( true );
		}
	}

	/**
	 * Lock or unlock every wizard control while saving.
	 */
	function setSaving( saving ) {
		isSaving = saving;
		var $wrap = $( '.wps-wgm-sw-setup-wizard-wrap' );

		$wrap.toggleClass( 'is-saving', saving ).attr( 'aria-busy', saving ? 'true' : 'false' );
		$( '.wps-wgm-sw-wizard-navigation button' ).prop( 'disabled', saving );
		$( '.wps-wgm-sw-wizard-step' ).find( 'input, select, textarea, button' ).prop( 'disabled', saving );
		$( '.wps-wgm-sw-skip-wizard' ).attr( 'aria-disabled', saving ? 'true' : null );
		if ( saving ) {
			$( '.wps-wgm-sw-progress-step' ).prop( 'disabled', true );
		} else {
			updateStepDisplay( false );
		}
	}

	/**
	 * Save every step in one request.
	 */
	function handleFinish( e ) {
		e.preventDefault();
		if ( isSaving || currentStep !== lastStep || ! validateCurrentStep() ) {
			return;
		}

		var $btn         = $( '.wps-wgm-sw-btn-finish' );
		var originalText = $btn.text();
		var data         = collectFormData(); // Before the fields are disabled.

		setSaving( true );
		$btn.text( i18n.saving );
		showMessage( i18n.saving, 'info' );

		$.ajax( {
			url: wps_wgm_wizard_obj.ajax_url,
			type: 'POST',
			data: {
				action: wps_wgm_wizard_obj.action,
				nonce: wps_wgm_wizard_obj.nonce,
				wizard_data: data
			},
			success: function ( response ) {
				if ( response && response.success ) {
					// Stay locked until the next page has loaded.
					showMessage( response.data.message, 'success' );
					setTimeout( function () {
						window.location.href = response.data.redirect_url;
					}, 800 );
				} else {
					setSaving( false );
					$btn.text( originalText );
					showMessage( ( response && response.data && response.data.message ) || i18n.error, 'error' );
				}
			},
			error: function () {
				setSaving( false );
				$btn.text( originalText );
				showMessage( i18n.error, 'error' );
			}
		} );
	}

	/**
	 * Show the current step and update the progress, stepper and buttons.
	 *
	 * @param {boolean} moveFocus Move focus to the step heading (after Next / Previous).
	 */
	function updateStepDisplay( moveFocus ) {
		var $active = $( '.wps-wgm-sw-wizard-step[data-step="' + currentStep + '"]' );

		$( '.wps-wgm-sw-wizard-step' ).removeClass( 'wps-wgm-sw-wizard-step-active' );
		$active.addClass( 'wps-wgm-sw-wizard-step-active' );

		var percent = lastStep > 0 ? ( currentStep / lastStep ) * 100 : 100;
		$( '.wps-wgm-sw-progress-fill' ).css( 'width', percent + '%' );

		// Stepper: finished steps are buttons that go back; the current one is marked; later ones are disabled.
		$( '.wps-wgm-sw-progress-step' ).each( function () {
			var $step   = $( this );
			var stepNum = parseInt( $step.data( 'step' ), 10 );

			$step.removeClass( 'completed active' ).removeAttr( 'aria-current' );
			if ( stepNum < currentStep ) {
				$step.addClass( 'completed' ).prop( 'disabled', isSaving );
			} else if ( stepNum === currentStep ) {
				$step.addClass( 'active' ).attr( 'aria-current', 'step' ).prop( 'disabled', false );
			} else {
				$step.prop( 'disabled', true );
			}
		} );

		// Compact "Step 2 of 5: Rules" line (shown on small screens).
		var label = $( '.wps-wgm-sw-progress-step[data-step="' + currentStep + '"]' ).data( 'label' );
		$( '.wps-wgm-sw-progress-compact' ).text( currentStep === lastStep ? i18n.review : format( i18n.step_of, currentStep + 1, lastStep, label ) );

		$( '.wps-wgm-sw-btn-prev' ).toggle( currentStep > 0 );
		$( '.wps-wgm-sw-btn-next' ).toggle( currentStep !== lastStep );
		$( '.wps-wgm-sw-btn-finish' ).toggle( currentStep === lastStep );
		if ( currentStep === lastStep ) {
			updateSummary();
		}

		if ( moveFocus ) {
			hideMessage();
			$( 'html, body' ).animate( { scrollTop: $( '.wps-wgm-sw-setup-wizard-wrap' ).offset().top - 40 }, 200 );
			$active.find( 'h2' ).first().attr( 'tabindex', '-1' ).trigger( 'focus' );
		}
	}

	/**
	 * Fill the summary on the last step from what was chosen in the form.
	 * data-wps-wgm-sw-summary="step.field"; toggles use data-on / data-off,
	 * other fields show their value (or data-empty when blank) with optional data-prefix / data-suffix.
	 * data-labels='{"value":"Label"}' replaces a value with a label (shown without prefix / suffix).
	 * data-if="step.field" shows data-if-off instead when that toggle is off.
	 */
	function updateSummary() {
		var data = collectFormData();
		var isOn = function ( path ) {
			var p = String( path ).split( '.' );
			return '1' === String( data[ p[0] ] ? data[ p[0] ][ p[1] ] : '' );
		};

		$( '[data-wps-wgm-sw-summary], [data-wps-wgm-sw-product-amount]' ).each( function () {
			var $el = $( this );
			var text;

			if ( $el.data( 'if' ) && ! isOn( $el.data( 'if' ) ) ) {
				$el.text( $el.data( 'if-off' ) || '' ).addClass( 'is-off' );
				return;
			}
			$el.removeClass( 'is-off' );

			if ( undefined !== $el.attr( 'data-wps-wgm-sw-product-amount' ) ) {
				$el.text( productAmountText( data.product || {} ) );
				return;
			}

			var path  = String( $el.data( 'wps-wgm-sw-summary' ) ).split( '.' );
			var value = data[ path[0] ] ? data[ path[0] ][ path[1] ] : undefined;

			if ( undefined !== $el.data( 'on' ) ) {
				var on = '1' === String( value );
				text   = on ? $el.data( 'on' ) : $el.data( 'off' );
				$el.toggleClass( 'is-off', ! on );
			} else if ( undefined === value || '' === $.trim( String( value ) ) ) {
				text = undefined !== $el.data( 'empty' ) ? $el.data( 'empty' ) : '—';
			} else {
				var labels = $el.data( 'labels' ) || {};
				var key    = $.trim( String( value ) );
				if ( Object.prototype.hasOwnProperty.call( labels, key ) ) {
					text = labels[ key ];
				} else {
					text = ( $el.data( 'prefix' ) || '' ) + key + ( $el.data( 'suffix' ) || '' );
				}
			}
			$el.text( text );
		} );

		// "What happens next": lines that depend on a toggle.
		$( '[data-show-if]' ).each( function () {
			$( this ).toggle( isOn( $( this ).data( 'show-if' ) ) );
		} );
		$( '[data-show-if-off]' ).each( function () {
			$( this ).toggle( ! isOn( $( this ).data( 'show-if-off' ) ) );
		} );
	}

	/**
	 * "Fixed price: ₹50", "Amounts: ₹25, ₹50, ₹100" or "Any amount from ₹10 to ₹500".
	 */
	function productAmountText( product ) {
		var symbol = ( window.wps_wgm_wizard_obj && wps_wgm_wizard_obj.currency ) || '';
		var money  = function ( value ) {
			return symbol + $.trim( String( value || '' ) );
		};

		if ( 'wps_wgm_selected_price' === product.pricing ) {
			var amounts = String( product.prices || '' ).split( '|' ).map( $.trim ).filter( Boolean ).map( money );
			return format( i18n.pricing_selected, amounts.join( ', ' ) );
		}
		if ( 'wps_wgm_range_price' === product.pricing ) {
			return format( i18n.pricing_range, money( product.from ), money( product.to ) );
		}
		return format( i18n.pricing_fixed, money( product.price ) );
	}

	function goToStep( stepNum ) {
		currentStep = stepNum;
		updateStepDisplay( true );
	}

	/**
	 * The message for an invalid field.
	 */
	function fieldMessage( field ) {
		var v = field.validity || {};
		if ( v.valueMissing || ( field.required && '' === $.trim( field.value ) ) ) {
			return i18n.required;
		}
		if ( $( field ).data( 'error' ) ) {
			return $( field ).data( 'error' );
		}
		if ( v.rangeUnderflow || v.rangeOverflow ) {
			return '' !== String( field.max || '' ) ? format( i18n.range, field.min, field.max ) : format( i18n.min, field.min );
		}
		if ( v.stepMismatch ) {
			return '1' === String( field.step ) ? i18n.whole_number : i18n.number;
		}
		if ( v.badInput || v.typeMismatch ) {
			return i18n.number;
		}
		return i18n.invalid;
	}

	function clearFieldError( $field ) {
		var id = $field.attr( 'id' );
		$field.removeClass( 'wps-wgm-sw-input-error' ).removeAttr( 'aria-invalid' );
		if ( id ) {
			$( '#' + id + '-error' ).remove();
			var describedBy = String( $field.attr( 'aria-describedby' ) || '' ).replace( id + '-error', '' ).trim();
			if ( describedBy ) {
				$field.attr( 'aria-describedby', describedBy );
			} else {
				$field.removeAttr( 'aria-describedby' );
			}
		}
	}

	function showFieldError( $field, message ) {
		var id = $field.attr( 'id' );
		clearFieldError( $field );
		$field.addClass( 'wps-wgm-sw-input-error' ).attr( 'aria-invalid', 'true' );
		if ( ! id ) {
			return;
		}
		var $error = $( '<p class="wps-wgm-sw-field-error"></p>' ).attr( 'id', id + '-error' ).text( message );
		var $after = $field.closest( '.wps-wgm-sw-currency-row' );
		( $after.length ? $after : $field ).after( $error );
		$field.attr( 'aria-describedby', $.trim( ( $field.attr( 'aria-describedby' ) || '' ) + ' ' + id + '-error' ) );
	}

	/**
	 * Every visible field in the current step must be valid. Each invalid field gets its own
	 * message under it; focus moves to the first one.
	 */
	function validateCurrentStep() {
		var $step   = $( '.wps-wgm-sw-wizard-step[data-step="' + currentStep + '"]' );
		var $first  = null;
		var invalid = 0;

		$step.find( 'input, select, textarea' ).filter( ':visible' ).not( '[type="checkbox"], [type="radio"]' ).each( function () {
			var filled = ! this.required || '' !== $.trim( $( this ).val() );
			var valid  = filled && ( ! this.checkValidity || this.checkValidity() );
			if ( valid ) {
				clearFieldError( $( this ) );
				return;
			}
			invalid++;
			showFieldError( $( this ), fieldMessage( this ) );
			$first = $first || $( this );
		} );

		if ( invalid ) {
			showMessage( i18n.validation_error, 'error' );
			$first.trigger( 'focus' );
			return false;
		}
		hideMessage();
		return true;
	}

	/**
	 * Collect the fields of every step: { stepKey: { field: value } }.
	 * Field names look like "enable[plugin_enable]".
	 */
	function collectFormData() {
		var data = {};

		$( '.wps-wgm-sw-wizard-step' ).find( 'input, select, textarea' ).each( function () {
			var $field = $( this );
			var match  = ( $field.attr( 'name' ) || '' ).match( /^([a-z0-9_]+)\[([^\]]+)\]$/i );
			if ( ! match ) {
				return;
			}
			var step  = match[1];
			var field = match[2];
			var type  = $field.attr( 'type' );

			data[ step ] = data[ step ] || {};

			if ( 'checkbox' === type ) {
				data[ step ][ field ] = $field.is( ':checked' ) ? $field.val() : '0';
			} else if ( 'radio' === type ) {
				if ( $field.is( ':checked' ) ) {
					data[ step ][ field ] = $field.val();
				}
			} else {
				data[ step ][ field ] = $field.val();
			}
		} );

		return data;
	}

	/**
	 * Message area above the wizard card (announced to screen readers, never covers controls).
	 */
	function showMessage( message, type ) {
		$( '.wps-wgm-sw-message' )
			.removeClass( 'is-error is-success is-info' )
			.addClass( 'is-' + type )
			.text( message )
			.prop( 'hidden', false );
	}

	function hideMessage() {
		$( '.wps-wgm-sw-message' ).prop( 'hidden', true ).text( '' );
	}

	$( function () {
		if ( $( '.wps-wgm-sw-setup-wizard-wrap' ).length ) {
			initWizard();
		}
	} );
})( jQuery );
