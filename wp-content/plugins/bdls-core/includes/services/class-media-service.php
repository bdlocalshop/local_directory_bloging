<?php
/**
 * WordPress Media Library operations service.
 *
 * @package BDLS_Core
 */

namespace BDLS\Core\Services;

use BDLS\Core\Config;
use BDLS\Core\Errors;
use BDLS\Core\Logger;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Validates, uploads, retrieves, and attaches images using the WordPress Media Library.
 */
final class Media_Service {

	/**
	 * Validate that an attachment ID exists and is an allowed image type.
	 *
	 * @param int $media_id WordPress attachment ID.
	 * @return int|\WP_Error Validated attachment ID or error.
	 */
	public function validate_attachment_id( int $media_id ) {
		if ( $media_id <= 0 ) {
			return Errors::make( 'bdls_invalid_media_id', 'Media ID must be a positive integer.', 422 );
		}

		$attachment = get_post( $media_id );
		if ( ! $attachment || 'attachment' !== $attachment->post_type ) {
			return Errors::make(
				'bdls_media_not_found',
				sprintf( 'Referenced media ID %d was not found.', $media_id ),
				404
			);
		}

		$mime = (string) get_post_mime_type( $media_id );
		if ( ! in_array( $mime, array_values( Config::ALLOWED_IMAGE_MIMES ), true ) ) {
			return Errors::make(
				'bdls_unsupported_media_type',
				'Referenced media must be a JPG, JPEG, PNG, or WebP image.',
				422
			);
		}

		return $media_id;
	}

	/**
	 * Upload an image from a $_FILES-compatible array into the WordPress Media Library.
	 *
	 * @param array<string, mixed> $file Uploaded file array (name, tmp_name, size, error, type).
	 * @param array<string, mixed> $meta Optional metadata: alt_text, title, caption.
	 * @return array<string, mixed>|\WP_Error Normalized media descriptor or error.
	 */
	public function upload_from_files( array $file, array $meta = array() ) {
		$validation = $this->validate_upload_array( $file );
		if ( is_wp_error( $validation ) ) {
			return $validation;
		}

		$this->load_wp_media_includes();

		$overrides = array(
			'test_form' => false,
			'mimes'     => Config::ALLOWED_IMAGE_MIMES,
		);

		$uploaded = wp_handle_upload( $file, $overrides );
		if ( isset( $uploaded['error'] ) ) {
			Logger::warning( 'Media upload failed during wp_handle_upload.', array( 'reason' => (string) $uploaded['error'] ), 'bdls-core' );
			return Errors::make( 'bdls_media_upload_failed', 'Uploaded file could not be stored.', 400 );
		}

		$file_path = (string) ( $uploaded['file'] ?? '' );
		$file_url  = (string) ( $uploaded['url'] ?? '' );
		$mime_type = (string) ( $uploaded['type'] ?? '' );

		if ( '' === $file_path || '' === $file_url || ! in_array( $mime_type, array_values( Config::ALLOWED_IMAGE_MIMES ), true ) ) {
			if ( '' !== $file_path && file_exists( $file_path ) ) {
				wp_delete_file( $file_path );
			}
			return Errors::make( 'bdls_invalid_media_type', 'Only JPG, JPEG, PNG, and WebP images are permitted.', 422 );
		}

		$title    = isset( $meta['title'] ) && '' !== trim( (string) $meta['title'] )
			? sanitize_text_field( (string) $meta['title'] )
			: sanitize_file_name( pathinfo( $file_path, PATHINFO_FILENAME ) );
		$caption  = isset( $meta['caption'] ) ? sanitize_textarea_field( (string) $meta['caption'] ) : '';
		$alt_text = isset( $meta['alt_text'] ) ? sanitize_text_field( (string) $meta['alt_text'] ) : '';

		$post_author = isset( $meta['author_id'] ) && absint( $meta['author_id'] ) > 0 ? absint( $meta['author_id'] ) : 0;

		$attachment_args = array(
			'post_mime_type' => $mime_type,
			'post_title'     => $title,
			'post_excerpt'   => $caption,
			'post_content'   => '',
			'post_status'    => 'inherit',
		);
		if ( $post_author > 0 ) {
			$attachment_args['post_author'] = $post_author;
		}

		$attachment_id = wp_insert_attachment(
			$attachment_args,
			$file_path,
			0,
			true
		);

		if ( is_wp_error( $attachment_id ) ) {
			wp_delete_file( $file_path );
			return Errors::make( 'bdls_media_insert_failed', 'Failed to register media in WordPress Media Library.', 500 );
		}

		$attach_meta = wp_generate_attachment_metadata( $attachment_id, $file_path );
		if ( is_array( $attach_meta ) ) {
			wp_update_attachment_metadata( $attachment_id, $attach_meta );
		}

		if ( '' !== $alt_text ) {
			update_post_meta( $attachment_id, '_wp_attachment_image_alt', $alt_text );
		}

		Logger::info(
			'Media uploaded to WordPress Media Library.',
			array(
				'media_id'  => $attachment_id,
				'mime_type' => $mime_type,
			),
			'bdls-core'
		);

		return $this->get( (int) $attachment_id );
	}

	/**
	 * Retrieve normalized metadata for an attachment.
	 *
	 * @param int $media_id WordPress attachment ID.
	 * @return array<string, mixed>|\WP_Error
	 */
	public function get( int $media_id ) {
		$attachment = get_post( $media_id );
		if ( ! $attachment || 'attachment' !== $attachment->post_type ) {
			return Errors::make( 'bdls_media_not_found', sprintf( 'Media ID %d was not found.', $media_id ), 404 );
		}

		$url      = (string) wp_get_attachment_url( $media_id );
		$alt_text = (string) get_post_meta( $media_id, '_wp_attachment_image_alt', true );
		$attached = (string) get_post_meta( $media_id, '_wp_attached_file', true );
		$filename = '' !== $attached ? wp_basename( $attached ) : wp_basename( $url );

		return array(
			'media_id'  => (int) $attachment->ID,
			'url'       => $url,
			'filename'  => $filename,
			'mime_type' => (string) get_post_mime_type( $media_id ),
			'alt_text'  => $alt_text,
			'title'     => (string) $attachment->post_title,
			'caption'   => (string) $attachment->post_excerpt,
		);
	}

	/**
	 * Update alt text, title, or caption on an existing Media Library attachment.
	 *
	 * @param int                  $media_id WordPress attachment ID.
	 * @param array<string, mixed> $meta     Optional keys: alt_text, title, caption.
	 * @return array<string, mixed>|\WP_Error Updated media descriptor or error.
	 */
	public function update_metadata( int $media_id, array $meta ) {
		$valid = $this->validate_attachment_id( $media_id );
		if ( is_wp_error( $valid ) ) {
			return $valid;
		}

		$postarr = array( 'ID' => $media_id );
		if ( array_key_exists( 'title', $meta ) ) {
			$postarr['post_title'] = sanitize_text_field( (string) $meta['title'] );
		}
		if ( array_key_exists( 'caption', $meta ) ) {
			$postarr['post_excerpt'] = sanitize_textarea_field( (string) $meta['caption'] );
		}

		if ( count( $postarr ) > 1 && function_exists( 'wp_update_post' ) ) {
			$updated = wp_update_post( $postarr, true );
			if ( is_wp_error( $updated ) ) {
				return Errors::make( 'bdls_media_update_failed', 'Failed to update media metadata.', 500 );
			}
		}

		if ( array_key_exists( 'alt_text', $meta ) ) {
			$alt_text = sanitize_text_field( (string) $meta['alt_text'] );
			if ( '' === $alt_text ) {
				delete_post_meta( $media_id, '_wp_attachment_image_alt' );
			} else {
				update_post_meta( $media_id, '_wp_attachment_image_alt', $alt_text );
			}
		}

		return $this->get( $media_id );
	}

	/**
	 * Assign or clear a post's featured image.
	 *
	 * @param int $post_id  WordPress post ID.
	 * @param int $media_id Attachment ID (0 to remove).
	 * @return bool|\WP_Error
	 */
	public function assign_featured( int $post_id, int $media_id ) {
		if ( 0 === $media_id ) {
			return (bool) delete_post_thumbnail( $post_id );
		}

		$valid = $this->validate_attachment_id( $media_id );
		if ( is_wp_error( $valid ) ) {
			return $valid;
		}

		return false !== set_post_thumbnail( $post_id, $valid );
	}

	/**
	 * Return featured image details for a post, or null if none is set.
	 *
	 * @param int $post_id WordPress post ID.
	 * @return array<string, mixed>|null
	 */
	public function get_featured( int $post_id ): ?array {
		$thumb_id = (int) get_post_thumbnail_id( $post_id );
		if ( $thumb_id <= 0 ) {
			return null;
		}

		$media = $this->get( $thumb_id );
		return is_wp_error( $media ) ? null : $media;
	}

	/**
	 * Validate raw $_FILES upload array for size, upload status, extension, and detected MIME.
	 *
	 * @param array<string, mixed> $file Upload array.
	 * @return true|\WP_Error
	 */
	public function validate_upload_array( array $file ) {
		if ( empty( $file['name'] ) || empty( $file['tmp_name'] ) ) {
			return Errors::make( 'bdls_missing_file', 'No file was provided.', 400 );
		}

		if ( is_array( $file['name'] ) || is_array( $file['tmp_name'] ) ) {
			return Errors::make( 'bdls_invalid_file_field', 'Upload a single file under the "file" field.', 422 );
		}

		$upload_error = isset( $file['error'] ) ? (int) $file['error'] : UPLOAD_ERR_OK;
		if ( UPLOAD_ERR_OK !== $upload_error ) {
			return Errors::make( 'bdls_upload_error', 'File upload failed.', 400 );
		}

		$max_bytes = $this->get_max_upload_bytes();
		$file_size = isset( $file['size'] ) ? (int) $file['size'] : 0;
		if ( $file_size <= 0 ) {
			return Errors::make( 'bdls_empty_file', 'Uploaded file cannot be empty.', 422 );
		}
		if ( $file_size > $max_bytes ) {
			return Errors::make(
				'bdls_file_too_large',
				sprintf( 'Uploaded file exceeds maximum allowed size of %d bytes.', $max_bytes ),
				413
			);
		}

		$filename  = sanitize_file_name( (string) $file['name'] );
		$extension = strtolower( (string) pathinfo( $filename, PATHINFO_EXTENSION ) );
		if ( ! in_array( $extension, Config::ALLOWED_IMAGE_EXTENSIONS, true ) ) {
			return Errors::make( 'bdls_invalid_extension', 'Allowed file extensions: jpg, jpeg, png, webp.', 422 );
		}

		$tmp_name = (string) $file['tmp_name'];
		if ( file_exists( $tmp_name ) ) {
			if ( function_exists( 'wp_check_filetype_and_ext' ) ) {
				$checked = wp_check_filetype_and_ext( $tmp_name, $filename, Config::ALLOWED_IMAGE_MIMES );
				if ( empty( $checked['ext'] ) || empty( $checked['type'] ) ) {
					return Errors::make( 'bdls_invalid_mime', 'Uploaded file content does not match an allowed image format.', 422 );
				}
			} elseif ( function_exists( 'finfo_open' ) ) {
				$finfo = finfo_open( FILEINFO_MIME_TYPE );
				$mime  = $finfo ? (string) finfo_file( $finfo, $tmp_name ) : '';
				if ( $finfo ) {
					finfo_close( $finfo );
				}
				if ( ! in_array( $mime, array_values( Config::ALLOWED_IMAGE_MIMES ), true ) ) {
					return Errors::make( 'bdls_invalid_mime', 'Uploaded file content does not match an allowed image format.', 422 );
				}
			}

			$image_info = function_exists( 'wp_getimagesize' ) ? @wp_getimagesize( $tmp_name ) : ( function_exists( 'getimagesize' ) ? @getimagesize( $tmp_name ) : false );
			if (
				! is_array( $image_info )
				|| empty( $image_info[0] )
				|| empty( $image_info[1] )
				|| (int) $image_info[0] > 16000
				|| (int) $image_info[1] > 16000
				|| empty( $image_info['mime'] )
				|| ! in_array( (string) $image_info['mime'], array_values( Config::ALLOWED_IMAGE_MIMES ), true )
				|| ! $this->is_decodable_image( $tmp_name, (string) $image_info['mime'] )
			) {
				return Errors::make( 'bdls_invalid_image_data', 'Uploaded file is not a valid JPG, JPEG, PNG, or WebP image.', 422 );
			}
		}

		return true;
	}

	/**
	 * Verify uploaded image file decodes cleanly with GD without malformed headers or polyglot streams.
	 *
	 * @param string $file_path Temporary file path.
	 * @param string $mime      Verified image MIME type.
	 * @return bool
	 */
	private function is_decodable_image( string $file_path, string $mime ): bool {
		$decoders = array(
			'image/jpeg' => 'imagecreatefromjpeg',
			'image/png'  => 'imagecreatefrompng',
			'image/webp' => 'imagecreatefromwebp',
		);

		$decoder = $decoders[ $mime ] ?? '';
		if ( '' === $decoder || ! function_exists( $decoder ) ) {
			return true;
		}

		$image = @$decoder( $file_path );
		if ( false === $image ) {
			return false;
		}

		if ( function_exists( 'imagedestroy' ) && ( is_resource( $image ) || $image instanceof \GdImage ) ) {
			imagedestroy( $image );
		}

		return true;
	}

	/**
	 * Return maximum allowed upload size in bytes from settings.
	 *
	 * @return int
	 */
	public function get_max_upload_bytes(): int {
		$defaults = Config::get_default_settings();
		$settings = function_exists( 'get_option' ) ? get_option( Config::OPTION_SETTINGS, $defaults ) : $defaults;
		$max_mb   = is_array( $settings ) && isset( $settings['max_upload_mb'] )
			? max( 1, (int) $settings['max_upload_mb'] )
			: (int) $defaults['max_upload_mb'];

		return $max_mb * 1024 * 1024;
	}

	/**
	 * Ensure WordPress admin file/media functions are loaded.
	 *
	 * @return void
	 */
	private function load_wp_media_includes(): void {
		if ( ! function_exists( 'wp_handle_upload' ) && file_exists( ABSPATH . 'wp-admin/includes/file.php' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
		if ( ! function_exists( 'wp_generate_attachment_metadata' ) && file_exists( ABSPATH . 'wp-admin/includes/image.php' ) ) {
			require_once ABSPATH . 'wp-admin/includes/image.php';
		}
		if ( ! function_exists( 'media_handle_upload' ) && file_exists( ABSPATH . 'wp-admin/includes/media.php' ) ) {
			require_once ABSPATH . 'wp-admin/includes/media.php';
		}
	}
}
