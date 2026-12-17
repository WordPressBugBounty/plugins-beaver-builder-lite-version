( function( $ ) {

	/**
	 * Thin bridge to the React icon picker (FL.controls.openIconPicker).
	 *
	 * The public open( callback ) contract is preserved for back compat — callers
	 * (FLBuilder and third parties) are unchanged. The previous AJAX-rendered
	 * FLLightbox UI has been replaced by the React picker mounted on demand.
	 *
	 * @class FLIconSelector
	 * @since 1.0
	 */
	FLIconSelector = {

		/**
		 * Close handle for the currently open picker, or null.
		 *
		 * @access private
		 * @property {Function|null} _close
		 */
		_close: null,

		/**
		 * Whether the end-of-session close hook has been registered.
		 *
		 * @access private
		 * @property {Boolean} _hooked
		 */
		_hooked: false,

		/**
		 * Opens the icon picker.
		 *
		 * @since 1.0
		 * @method open
		 * @param {Function} callback Fires with the selected icon class string.
		 */
		open: function( callback ) {
			FLIconSelector._registerCloseHook();

			// Replace any picker that's already open.
			if ( FLIconSelector._close ) {
				FLIconSelector._close();
			}

			FLIconSelector._close = FL.controls.openIconPicker( function( icon ) {
				FLIconSelector._close = null;
				FLIconSelector._updateRecent( icon );
				callback( icon );
			}, function() {
				// Clear the handle on cancel/backdrop dismiss too, for symmetry.
				FLIconSelector._close = null;
			} );
		},

		/**
		 * Persists the selected icon to the recent list.
		 *
		 * @since 1.0
		 * @access private
		 * @method _updateRecent
		 * @param {String} icon The selected icon class string.
		 */
		_updateRecent: function( icon ) {
			FLBuilder.ajax( {
				action: 'recent_icons',
				icon: icon
			}, function( result ) {
				FLBuilderConfig.recentIcons = FLBuilder._jsonParse( result );
			} );
		},

		/**
		 * Closes the picker when the editing session ends. Registered once.
		 *
		 * @since 1.0
		 * @access private
		 * @method _registerCloseHook
		 */
		_registerCloseHook: function() {
			if ( FLIconSelector._hooked ) {
				return;
			}
			FLIconSelector._hooked = true;

			FLBuilder.addHook( 'endEditingSession', function() {
				if ( FLIconSelector._close ) {
					FLIconSelector._close();
					FLIconSelector._close = null;
				}
			} );
		}
	};

} )( jQuery );
