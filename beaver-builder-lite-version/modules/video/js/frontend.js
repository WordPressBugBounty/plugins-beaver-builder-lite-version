(function($) {

	// Shared on window so the capture listener and the newest sweep agree on what
	// has been detached: the editor swaps the layout <script> on every ajax
	// refresh (js/fl-builder-ajax-layout.js), re-evaluating this file, and the
	// listener below is bound only once — a per-evaluation WeakMap would leave it
	// stashing into a map later sweeps can't read, stranding a detached video.
	var stoppedVideos = window.flVideoStopped || ( window.flVideoStopped = new WeakMap() );

	// Hidden only when a responsive "Visible on" ancestor (the fl-visible-*
	// breakpoint classes) is display:none at the current viewport. Scoping to that
	// mechanism leaves the lightbox (.mfp-hide), accordions and tabs alone, so only
	// breakpoint-hidden autoplay gets detached.
	function isVideoHidden( video ) {
		var scope = video.closest( '.fl-visible-desktop, .fl-visible-large, .fl-visible-medium, .fl-visible-mobile' );
		return !! scope && 0 === scope.getClientRects().length;
	}

	// Detach a breakpoint-hidden video's media rather than just pausing it: Firefox
	// iOS keeps a display:none autoplay video playing, and pause() doesn't hold.
	// Original markup and autoplay state are stashed for restore.
	function stopVideo( video ) {
		if ( stoppedVideos.has( video ) ) {
			video.pause();
			return;
		}
		stoppedVideos.set( video, {
			html: video.innerHTML,
			src: video.getAttribute( 'src' ),
			autoplay: video.hasAttribute( 'autoplay' ),
		} );
		video.autoplay = false;   // reflects: also removes the autoplay attribute
		video.pause();
		video.removeAttribute( 'src' );
		video.innerHTML = '';
		video.load();
	}

	// Restore a stopped video when its breakpoint is active again, faithfully:
	// re-add autoplay only if it was set, and only auto-play then — a video the
	// visitor started by hand must not come back as an (unmuted) autoplay video.
	function restoreVideo( video ) {
		var saved = stoppedVideos.get( video );
		if ( ! saved ) {
			return;
		}
		stoppedVideos.delete( video );
		video.innerHTML = saved.html;
		if ( null !== saved.src ) {
			video.setAttribute( 'src', saved.src );
		}
		video.autoplay = saved.autoplay;
		video.load();
		if ( saved.autoplay ) {
			var playing = video.play();
			if ( playing ) {
				playing.catch( function() {} );   // ignore a browser-blocked autoplay
			}
		}
	}

	// Stop a video playing (or already stopped) while hidden; restore it when shown.
	function syncVideo( video, hidden ) {
		if ( ! hidden ) {
			restoreVideo( video );
		} else if ( ! video.paused || stoppedVideos.has( video ) ) {
			stopVideo( video );
		}
	}

	function syncAllVideos() {
		document.querySelectorAll( '.fl-wp-video video' ).forEach( function( video ) {
			syncVideo( video, isVideoHidden( video ) );
		} );
	}

	// Capture phase catches non-bubbling play/playing before the ready sweep runs
	// (e.g. on a cached reload) — what makes the fix hold on refresh, not just first load.
	function onVideoPlay( e ) {
		var video = e.target;
		if ( video.matches( '.fl-wp-video video' ) && isVideoHidden( video ) ) {
			stopVideo( video );
		}
	}

	if ( ! window.flVideoPlayGuardBound ) {
		window.flVideoPlayGuardBound = true;
		document.addEventListener( 'play', onVideoPlay, true );
		document.addEventListener( 'playing', onVideoPlay, true );
	}

	// Kept local rather than pulling in the registered jquery-throttle handle, so
	// every Video module page doesn't load an extra script; 200ms balances
	// responsiveness against resize churn.
	function debounce( fn, wait ) {
		var timer;
		return function() {
			clearTimeout( timer );
			timer = setTimeout( fn, wait );
		};
	}

	$(function() {
		$('.fl-embed-video').fitVids();

		// Fix multiple videos where autoplay is enabled.
		if (( $('.fl-wp-video video').length > 1 ) && typeof $.fn.mediaelementplayer !== 'undefined' ) {
			$('.fl-wp-video video').mediaelementplayer( {pauseOtherPlayers: false} );
		}

		// Stop hidden videos and keep them in sync as the breakpoint changes;
		// pageshow covers back/forward + bfcache restores. off() first so an editor
		// ajax re-eval rebinds cleanly instead of stacking handlers.
		syncAllVideos();
		$( window )
			.off( '.flVideoVisibility' )
			.on( 'resize.flVideoVisibility orientationchange.flVideoVisibility', debounce( syncAllVideos, 200 ) )
			.on( 'pageshow.flVideoVisibility', syncAllVideos );
	});

	/**
	 * Class for the Video Module
	 * @since 2.4
	 */

	FLBuilderVideo = function( settings ){

		// Set params
		this.nodeID    = settings.id;
		this.nodeClass = '.fl-node-' + settings.id;

		this._initVideo();
        this._initStickyOnScroll();

	};

	FLBuilderVideo.prototype = {

		_initVideo: function(){
            var origTop = $( this.nodeClass ).offset().top,
                origLeft = $( this.nodeClass ).offset().left,
                origHeight = $( this.nodeClass ).outerHeight(),
                origWidth = $( this.nodeClass ).outerWidth();

            $( this.nodeClass ).attr( 'data-orig-top', origTop );
            $( this.nodeClass ).attr( 'data-orig-left', origLeft );
            $( this.nodeClass ).attr( 'data-orig-height', origHeight );
            $( this.nodeClass ).attr( 'data-orig-width', origWidth );
        },

        _makeSticky: function(){
            var origLeft = $( this.nodeClass ).data( 'orig-left'),
                origHeight = $( this.nodeClass ).data( 'orig-height'),
                origWidth = $( this.nodeClass ).data( 'orig-width');

            $( this.nodeClass ).addClass( 'fl-video-sticky' );
            $( this.nodeClass ).css( 'left', origLeft );
            $( this.nodeClass ).css( 'height', origHeight );
            $( this.nodeClass ).css( 'width', origWidth );

        },

        _removeSticky: function(){
            $( this.nodeClass ).removeClass( 'fl-video-sticky' );
        },

        _initStickyOnScroll: function(){
            $( window ).on( 'scroll', $.proxy( function( e ) {

    			var win = $( window ),
    				winTop = win.scrollTop(),
                    nodeTop = $( this.nodeClass ).data( 'orig-top' );
                    isSticky = $( this.nodeClass ).hasClass( 'fl-video-sticky' );

    			if ( winTop >= nodeTop ) {
                    if ( ! isSticky ){
                        this._makeSticky();
                    }
    			} else {
                    this._removeSticky();
    			}

    		}, this ) );
        },

	};
})(jQuery);
