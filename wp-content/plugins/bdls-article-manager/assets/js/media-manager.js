/**
 * WordPress Media Library integration for BDLocalShop Article Manager.
 */
( function ( wp ) {
	'use strict';

	if ( ! wp || ! wp.media ) {
		return;
	}

	var allowedMimes = [ 'image/jpeg', 'image/png', 'image/webp' ];

	function initMediaBox() {
		var box = document.querySelector( '[data-bdls-media-box]' );
		if ( ! box ) {
			return;
		}

		var idInput = document.getElementById( 'bdls_featured_media_id' );
		var dirtyInput = document.getElementById( 'bdls_featured_media_dirty' );
		var previewWrap = box.querySelector( '.bdls-media-preview' );
		var previewImg = document.getElementById( 'bdls_featured_preview_img' );
		var selectBtn = document.getElementById( 'bdls_select_featured_btn' );
		var removeBtn = document.getElementById( 'bdls_remove_featured_btn' );
		var altInput = document.getElementById( 'bdls_featured_alt_text' );
		var captionInput = document.getElementById( 'bdls_featured_caption' );
		var inlineBtn = document.getElementById( 'bdls_insert_inline_btn' );

		function syncGutenbergFeatured( mediaId ) {
			if ( wp.data && wp.data.dispatch ) {
				var editorDispatch = wp.data.dispatch( 'core/editor' );
				if ( editorDispatch && typeof editorDispatch.editPost === 'function' ) {
					editorDispatch.editPost( { featured_media: mediaId } );
				}
			}
		}

		if ( selectBtn ) {
			selectBtn.addEventListener( 'click', function () {
				var frame = wp.media( {
					title: selectBtn.textContent,
					library: { type: allowedMimes },
					multiple: false,
					button: { text: 'Use as Featured Image' }
				} );

				frame.on( 'select', function () {
					var attachment = frame.state().get( 'selection' ).first().toJSON();
					if ( ! attachment || ! attachment.id ) {
						return;
					}

					idInput.value = String( attachment.id );
					dirtyInput.value = '1';
					previewImg.src = ( attachment.sizes && attachment.sizes.medium ) ? attachment.sizes.medium.url : attachment.url;
					previewImg.alt = attachment.alt || attachment.title || '';
					previewWrap.hidden = false;
					removeBtn.hidden = false;
					selectBtn.textContent = 'Replace Featured Image';

					if ( altInput ) {
						altInput.value = attachment.alt || '';
					}
					if ( captionInput ) {
						captionInput.value = attachment.caption || '';
					}

					syncGutenbergFeatured( attachment.id );
				} );

				frame.open();
			} );
		}

		if ( removeBtn ) {
			removeBtn.addEventListener( 'click', function () {
				idInput.value = '0';
				dirtyInput.value = '1';
				previewImg.src = '';
				previewImg.alt = '';
				previewWrap.hidden = true;
				removeBtn.hidden = true;
				selectBtn.textContent = 'Select / Upload Featured Image';
				if ( altInput ) {
					altInput.value = '';
				}
				if ( captionInput ) {
					captionInput.value = '';
				}
				syncGutenbergFeatured( 0 );
			} );
		}

		if ( inlineBtn ) {
			inlineBtn.addEventListener( 'click', function () {
				var frame = wp.media( {
					title: 'Select or Upload Inline Image',
					library: { type: allowedMimes },
					multiple: false,
					button: { text: 'Insert Into Article' }
				} );

				frame.on( 'select', function () {
					var attachment = frame.state().get( 'selection' ).first().toJSON();
					if ( ! attachment || ! attachment.url ) {
						return;
					}

					if ( wp.blocks && wp.data && wp.data.dispatch ) {
						var blockDispatcher = wp.data.dispatch( 'core/block-editor' );
						if ( blockDispatcher && typeof blockDispatcher.insertBlocks === 'function' ) {
							var block = wp.blocks.createBlock( 'core/image', {
								id: attachment.id,
								url: attachment.url,
								alt: attachment.alt || '',
								caption: attachment.caption || ''
							} );
							blockDispatcher.insertBlocks( block );
							return;
						}
					}

					if ( wp.media && wp.media.editor && typeof wp.media.editor.insert === 'function' ) {
						var imgHtml = '<figure class="wp-block-image"><img src="' + encodeURI( attachment.url ) + '" alt="' + ( attachment.alt || '' ).replace( /"/g, '&quot;' ) + '" />';
						if ( attachment.caption ) {
							imgHtml += '<figcaption>' + attachment.caption.replace( /</g, '&lt;' ) + '</figcaption>';
						}
						imgHtml += '</figure>';
						wp.media.editor.insert( imgHtml );
					}
				} );

				frame.open();
			} );
		}
	}

	document.addEventListener( 'DOMContentLoaded', initMediaBox );
}( window.wp ) );
