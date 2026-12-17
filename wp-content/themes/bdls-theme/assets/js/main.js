/**
 * BDLocalShop lightweight frontend interactions (no frameworks).
 */
( function () {
	'use strict';

	function createToggleController( buttonSelector, targetId, focusInputSelector, onOpen ) {
		var button = document.querySelector( buttonSelector );
		var target = document.getElementById( targetId );
		if ( ! button || ! target ) {
			return null;
		}

		function setExpanded( expanded ) {
			button.setAttribute( 'aria-expanded', expanded ? 'true' : 'false' );
			target.hidden = ! expanded;
			if ( expanded ) {
				if ( typeof onOpen === 'function' ) {
					onOpen();
				}
				if ( focusInputSelector ) {
					var input = target.querySelector( focusInputSelector );
					if ( input ) {
						input.focus();
					}
				}
			}
		}

		button.addEventListener( 'click', function () {
			var currentlyExpanded = button.getAttribute( 'aria-expanded' ) === 'true';
			setExpanded( ! currentlyExpanded );
		} );

		document.addEventListener( 'keydown', function ( event ) {
			if ( event.key === 'Escape' && button.getAttribute( 'aria-expanded' ) === 'true' ) {
				setExpanded( false );
				button.focus();
			}
		} );

		return {
			close: function () {
				if ( button.getAttribute( 'aria-expanded' ) === 'true' ) {
					setExpanded( false );
				}
			}
		};
	}

	function setupCopyLinks() {
		var buttons = document.querySelectorAll( '[data-bdls-copy-url]' );
		buttons.forEach( function ( btn ) {
			btn.addEventListener( 'click', function () {
				var url = btn.getAttribute( 'data-bdls-copy-url' ) || window.location.href;
				var originalLabel = btn.textContent;
				var copiedLabel = btn.getAttribute( 'data-bdls-copied-label' ) || 'Copied';

				if ( navigator.clipboard && navigator.clipboard.writeText ) {
					navigator.clipboard.writeText( url ).then( function () {
						btn.textContent = copiedLabel;
						window.setTimeout( function () {
							btn.textContent = originalLabel;
						}, 2000 );
					} );
				}
			} );
		} );
	}

	document.addEventListener( 'DOMContentLoaded', function () {
		var mobileCtrl = null;
		var searchCtrl = null;

		mobileCtrl = createToggleController( '.bdls-mobile-toggle', 'bdls-mobile-drawer', 'a', function () {
			if ( searchCtrl ) {
				searchCtrl.close();
			}
		} );

		searchCtrl = createToggleController( '.bdls-search-toggle', 'bdls-header-search', 'input[type="search"]', function () {
			if ( mobileCtrl ) {
				mobileCtrl.close();
			}
		} );

		setupCopyLinks();
	} );
}() );
