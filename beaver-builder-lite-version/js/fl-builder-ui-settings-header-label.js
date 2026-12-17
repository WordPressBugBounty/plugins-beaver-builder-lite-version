/**
 * Inline node label editing in the settings form header.
 *
 * The header editor is a view onto the form's existing Advanced-tab
 * `node_label` field — it never saves on its own. Committing writes the
 * value into that field so the label rides the form's normal Save/Cancel
 * path, and typing in the field updates the header live.
 */
( function( $ ) {

	/**
	 * The settings form containing the element that fired an event.
	 */
	var getForm = function( e ) {
		return $( e.target ).closest( '.fl-builder-settings' );
	};

	/**
	 * The form's Advanced-tab label field.
	 */
	var getLabelField = function( form ) {
		return form.find( 'input[name=node_label]' ).first();
	};

	/**
	 * Shows either the label or the type name in the header title,
	 * per the label-only display rule.
	 */
	var updateTitleDisplay = function( form, label ) {
		var showLabel = '' !== label.trim() && ! FLBuilderConfig.node_labels_disabled;

		form.find( '.fl-lightbox-title-label' ).text( label ).toggle( showLabel );
		form.find( '.fl-lightbox-title-text' ).toggle( ! showLabel );
	};

	/**
	 * Swaps the header title for the inline input, prefilled from the field.
	 */
	var enterEditMode = function( form ) {
		var input = form.find( '.fl-lightbox-label-input' );

		if ( ! input.length ) {
			return;
		}

		input.val( getLabelField( form ).val() || '' );
		form.find( '.fl-lightbox-title, .fl-lightbox-edit-label' ).hide();
		form.find( '.fl-lightbox-label-form' ).show();
		input.get( 0 ).focus();
		input.get( 0 ).select();
	};

	/**
	 * Swaps the inline input back out for the header title.
	 */
	var exitEditMode = function( form ) {
		form.find( '.fl-lightbox-label-form' ).hide();
		form.find( '.fl-lightbox-title, .fl-lightbox-edit-label' ).show();
	};

	/**
	 * Writes the inline input's value into the label field and exits.
	 */
	var commitEdit = function( form ) {
		var value = form.find( '.fl-lightbox-label-input' ).val();
		var field = getLabelField( form );

		if ( field.length && field.val() !== value ) {
			field.val( value ).trigger( 'change' );
		}

		updateTitleDisplay( form, value );
		exitEditMode( form );
	};

	$( function() {

		var body = $( 'body', window.parent.document );

		body.on( 'click', '.fl-builder-settings .fl-lightbox-edit-label', function( e ) {
			e.preventDefault();
			e.stopPropagation();
			enterEditMode( getForm( e ) );
		} );

		body.on( 'keydown', '.fl-builder-settings .fl-lightbox-label-input', function( e ) {
			var form = getForm( e );

			if ( 'Enter' === e.key ) {
				e.preventDefault();
				commitEdit( form );
			} else if ( 'Escape' === e.key ) {
				e.preventDefault();
				e.stopPropagation();

				// Revert first — hiding the input fires blur, which would
				// otherwise commit whatever was typed.
				form.find( '.fl-lightbox-label-input' ).val( getLabelField( form ).val() || '' );
				exitEditMode( form );
			}
		} );

		body.on( 'blur', '.fl-builder-settings .fl-lightbox-label-input', function( e ) {
			commitEdit( getForm( e ) );
		} );

		// Keep focus on the input so the click below is what commits, rather
		// than the blur firing first and hiding the button out from under it.
		body.on( 'mousedown', '.fl-builder-settings .fl-lightbox-label-accept', function( e ) {
			e.preventDefault();
		} );

		body.on( 'click', '.fl-builder-settings .fl-lightbox-label-accept', function( e ) {
			e.preventDefault();
			e.stopPropagation();
			commitEdit( getForm( e ) );
		} );

		body.on( 'input change', '.fl-builder-settings input[name=node_label]', function( e ) {
			var form = getForm( e );

			// The header title is hidden while the inline editor is open.
			if ( form.find( '.fl-lightbox-label-form' ).is( ':visible' ) ) {
				return;
			}

			updateTitleDisplay( form, $( e.target ).val() );
		} );
	} );

} )( jQuery );
