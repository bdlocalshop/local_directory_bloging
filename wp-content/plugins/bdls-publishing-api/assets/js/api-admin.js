/**
 * BDLocalShop API Management admin UI helpers.
 */
( function () {
	'use strict';

	document.addEventListener( 'DOMContentLoaded', function () {
		var copyBtn = document.getElementById( 'bdls-copy-api-key-btn' );
		var keyEl = document.getElementById( 'bdls-generated-api-key' );

		if ( copyBtn && keyEl && navigator.clipboard && navigator.clipboard.writeText ) {
			copyBtn.addEventListener( 'click', function () {
				var original = copyBtn.textContent;
				var copied = copyBtn.getAttribute( 'data-copied-label' ) || 'Copied!';
				navigator.clipboard.writeText( keyEl.textContent || '' ).then( function () {
					copyBtn.textContent = copied;
					window.setTimeout( function () {
						copyBtn.textContent = original;
					}, 2000 );
				} );
			} );
		}

		var confirmLinks = document.querySelectorAll( '[data-bdls-confirm]' );
		confirmLinks.forEach( function ( link ) {
			link.addEventListener( 'click', function ( event ) {
				var message = link.getAttribute( 'data-bdls-confirm' ) || 'Are you sure?';
				if ( ! window.confirm( message ) ) {
					event.preventDefault();
				}
			} );
		} );
	} );
}() );
