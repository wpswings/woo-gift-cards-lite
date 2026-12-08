/**
 * Basic Setup Wizard: step navigation and saving.
 * Same behaviour as the Points and Rewards setup wizard.
 *
 * @package woo-gift-cards-lite
 * @since   3.3.0
 */

(function ($) {
	'use strict';

	var currentStep = 0;
	var lastStep    = 0;

	/**
	 * Initialize the wizard.
	 */
	function initWizard() {
		lastStep = $( '.wps-wgm-sw-wizard-step' ).length - 1;

		$( '.wps-wgm-sw-btn-next' ).on( 'click', handleNext );
		$( '.wps-wgm-sw-btn-prev' ).on( 'click', handlePrevious );
		$( '.wps-wgm-sw-btn-finish' ).on( 'click', handleFinish );
		$( '#wps-wgm-sw-wizard-form' ).on( 'submit', handleFinish );

		// Card selection (radio cards).
		$( document ).on( 'change', '.wps-wgm-sw-template-card input[type="radio"]', function () {
			var name = $( this ).attr( 'name' );
			$( '.wps-wgm-sw-template-card input[name="' + name + '"]' ).closest( '.wps-wgm-sw-template-card' ).removeClass( 'wps-wgm-sw-template-selected' );
			$( this ).closest( '.wps-wgm-sw-template-card' ).addClass( 'wps-wgm-sw-template-selected' );
		} );

		// Skip Setup: confirm first.
		$( '.wps-wgm-sw-skip-wizard' ).on( 'click', function ( e ) {
			var message = $( this ).data( 'confirm' );
			if ( message && ! window.confirm( message ) ) {
				e.preventDefault();
			}
		} );

		// Master Enable off: warn on step 0 and change the last step's heading.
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

		// Go back by clicking a finished step.
		$( '.wps-wgm-sw-progress-step' ).on( 'click', function () {
			var stepNum = parseInt( $( this ).data( 'step' ), 10 );
			if ( stepNum < currentStep ) {
				goToStep( stepNum );
			}
		} );

		updateStepDisplay();
	}

	/**
	 * Show or hide the fields controlled by a toggle.
	 */
	function toggleDependents() {
		var $toggle = $( this );
		$( $toggle.data( 'wps-wgm-sw-toggles' ) ).toggle( $toggle.is( ':checked' ) );
	}

	/**
	 * Gift cards switched off: show the warning and use the "settings ready" heading.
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
		if ( ! validateCurrentStep() ) {
			return;
		}
		if ( currentStep < lastStep ) {
			currentStep++;
			updateStepDisplay();
		}
	}

	function handlePrevious( e ) {
		e.preventDefault();
		if ( currentStep > 0 ) {
			currentStep--;
			updateStepDisplay();
		}
	}

	/**
	 * Save every step in one request.
	 */
	function handleFinish( e ) {
		e.preventDefault();
		if ( currentStep !== lastStep || ! validateCurrentStep() ) {
			return;
		}

		var $btn         = $( '.wps-wgm-sw-btn-finish' );
		var originalText = $btn.text();
		$btn.prop( 'disabled', true ).text( wps_wgm_wizard_obj.i18n.saving );

		$.ajax( {
			url: wps_wgm_wizard_obj.ajax_url,
			type: 'POST',
			data: {
				action: wps_wgm_wizard_obj.action,
				nonce: wps_wgm_wizard_obj.nonce,
				wizard_data: collectFormData()
			},
			success: function ( response ) {
				if ( response && response.success ) {
					showNotification( response.data.message, 'success' );
					setTimeout( function () {
						window.location.href = response.data.redirect_url;
					}, 1000 );
				} else {
					showNotification( ( response && response.data && response.data.message ) || wps_wgm_wizard_obj.i18n.error, 'error' );
					$btn.prop( 'disabled', false ).text( originalText );
				}
			},
			error: function () {
				showNotification( wps_wgm_wizard_obj.i18n.error, 'error' );
				$btn.prop( 'disabled', false ).text( originalText );
			}
		} );
	}

	/**
	 * Show the current step and update the progress bar and buttons.
	 */
	function updateStepDisplay() {
		$( '.wps-wgm-sw-wizard-step' ).removeClass( 'wps-wgm-sw-wizard-step-active' );
		$( '.wps-wgm-sw-wizard-step[data-step="' + currentStep + '"]' ).addClass( 'wps-wgm-sw-wizard-step-active' );

		var percent = lastStep > 0 ? ( currentStep / lastStep ) * 100 : 100;
		$( '.wps-wgm-sw-progress-fill' ).css( 'width', percent + '%' );

		$( '.wps-wgm-sw-progress-step' ).removeClass( 'completed active' ).each( function () {
			var stepNum = parseInt( $( this ).data( 'step' ), 10 );
			if ( stepNum < currentStep ) {
				$( this ).addClass( 'completed' );
			} else if ( stepNum === currentStep ) {
				$( this ).addClass( 'active' );
			}
		} );

		$( '.wps-wgm-sw-btn-prev' ).toggle( currentStep > 0 );
		$( '.wps-wgm-sw-btn-next' ).toggle( currentStep !== lastStep );
		$( '.wps-wgm-sw-btn-finish' ).toggle( currentStep === lastStep );
		$( '.wps-wgm-sw-wizard-info-section' ).toggle( currentStep === lastStep );
		if ( currentStep === lastStep ) {
			updateSummary();
		}

		$( 'html, body' ).animate( { scrollTop: $( '.wps-wgm-sw-setup-wizard-wrap' ).offset().top - 40 }, 200 );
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

		$( '[data-wps-wgm-sw-summary]' ).each( function () {
			var $el   = $( this );
			var path  = String( $el.data( 'wps-wgm-sw-summary' ) ).split( '.' );
			var value = data[ path[0] ] ? data[ path[0] ][ path[1] ] : undefined;
			var text;

			// data-if="step.field": only when that toggle is on, otherwise show data-if-off.
			var cond = $el.data( 'if' ) ? String( $el.data( 'if' ) ).split( '.' ) : null;
			if ( cond && '1' !== String( data[ cond[0] ] ? data[ cond[0] ][ cond[1] ] : '' ) ) {
				$el.text( $el.data( 'if-off' ) || '' ).addClass( 'is-off' );
				return;
			}
			$el.removeClass( 'is-off' );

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
	}

	function goToStep( stepNum ) {
		currentStep = stepNum;
		updateStepDisplay();
	}

	/**
	 * Required fields (visible ones) in the current step must be filled.
	 */
	function validateCurrentStep() {
		var $step   = $( '.wps-wgm-sw-wizard-step[data-step="' + currentStep + '"]' );
		var isValid = true;

		$step.find( 'input, select, textarea' ).filter( ':visible' ).not( '[type="checkbox"], [type="radio"]' ).each( function () {
			var filled = ! this.required || '' !== $.trim( $( this ).val() );
			var valid  = filled && ( ! this.checkValidity || this.checkValidity() );
			$( this ).toggleClass( 'wps-wgm-sw-input-error', ! valid );
			if ( ! valid ) {
				isValid = false;
			}
		} );

		if ( ! isValid ) {
			showNotification( wps_wgm_wizard_obj.i18n.validation_error, 'error' );
		}
		return isValid;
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

	function showNotification( message, type ) {
		$( '.wps-wgm-sw-notification' ).remove();

		var $notification = $( '<div class="wps-wgm-sw-notification"></div>' )
			.addClass( 'wps-wgm-sw-notification-' + type )
			.text( message );
		$( 'body' ).append( $notification );

		setTimeout( function () {
			$notification.fadeOut( function () {
				$( this ).remove();
			} );
		}, 5000 );
	}

	$( function () {
		if ( $( '.wps-wgm-sw-setup-wizard-wrap' ).length ) {
			initWizard();
		}
	} );
})( jQuery );
