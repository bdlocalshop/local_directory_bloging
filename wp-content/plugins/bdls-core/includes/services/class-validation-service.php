<?php
/**
 * Shared input validation and sanitization service.
 *
 * @package BDLS_Core
 */

namespace BDLS\Core\Services;

use BDLS\Core\Config;
use BDLS\Core\Errors;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Validates and sanitizes article, taxonomy, and media inputs for both Admin and REST API.
 */
final class Validation_Service {

	private const ALLOWED_ARTICLE_STATUSES = array( 'draft', 'pending', 'publish', 'future' );

	private Language_Service $languages;
	private Media_Service $media;
	private Scheduling_Service $scheduling;

	/**
	 * Constructor.
	 *
	 * @param Language_Service   $languages  Language service.
	 * @param Media_Service      $media      Media service.
	 * @param Scheduling_Service $scheduling Scheduling service.
	 */
	public function __construct( Language_Service $languages, Media_Service $media, Scheduling_Service $scheduling ) {
		$this->languages  = $languages;
		$this->media      = $media;
		$this->scheduling = $scheduling;
	}

	/**
	 * Validate and normalize an article creation or update payload.
	 *
	 * @param array<string, mixed> $data      Raw input payload.
	 * @param bool                 $is_update Whether validating a partial update.
	 * @return array<string, mixed>|\WP_Error Sanitized fields or validation WP_Error.
	 */
	public function validate_article_payload( array $data, bool $is_update = false ) {
		$errors    = array();
		$sanitized = array();

		if ( ! $is_update || array_key_exists( 'title', $data ) ) {
			$title = isset( $data['title'] ) ? trim( sanitize_text_field( (string) $data['title'] ) ) : '';
			if ( '' === $title ) {
				$errors['title'] = 'Article title is required and cannot be empty.';
			} else {
				$sanitized['title'] = $title;
			}
		}

		if ( ! $is_update || array_key_exists( 'content', $data ) ) {
			if ( ! isset( $data['content'] ) || ! is_string( $data['content'] ) ) {
				$errors['content'] = 'Article content must be a string.';
			} else {
				$content = wp_kses_post( $data['content'] );
				if ( ! $is_update && '' === trim( wp_strip_all_tags( $content ) ) && '' === trim( $content ) ) {
					$errors['content'] = 'Article content cannot be empty.';
				} else {
					$sanitized['content'] = $content;
				}
			}
		}

		if ( array_key_exists( 'excerpt', $data ) ) {
			$sanitized['excerpt'] = sanitize_textarea_field( (string) $data['excerpt'] );
		}

		if ( ! $is_update || array_key_exists( 'language', $data ) ) {
			$raw_lang = isset( $data['language'] ) ? (string) $data['language'] : Config::DEFAULT_LANGUAGE;
			if ( $is_update && ! array_key_exists( 'language', $data ) ) {
				// Partial update omits language; keep existing.
			} else {
				$lang_result = $this->languages->validate_language( $raw_lang );
				if ( is_wp_error( $lang_result ) ) {
					$errors['language'] = $lang_result->get_error_message();
				} else {
					$sanitized['language'] = $lang_result;
				}
			}
		}

		if ( ! $is_update || array_key_exists( 'status', $data ) || array_key_exists( 'scheduled_at', $data ) ) {
			$status       = isset( $data['status'] ) ? sanitize_key( (string) $data['status'] ) : ( $is_update ? null : 'draft' );
			$scheduled_at = array_key_exists( 'scheduled_at', $data ) && null !== $data['scheduled_at']
				? trim( sanitize_text_field( (string) $data['scheduled_at'] ) )
				: null;

			if ( null !== $status ) {
				if ( ! in_array( $status, self::ALLOWED_ARTICLE_STATUSES, true ) ) {
					$errors['status'] = 'Status must be one of: draft, pending, publish, future.';
				} else {
					$schedule_prep = $this->scheduling->prepare_status_and_dates( $status, $scheduled_at );
					if ( is_wp_error( $schedule_prep ) ) {
						$errors['scheduled_at'] = $schedule_prep->get_error_message();
					} else {
						$sanitized['schedule'] = $schedule_prep;
					}
				}
			} elseif ( null !== $scheduled_at && '' !== $scheduled_at ) {
				$schedule_prep = $this->scheduling->prepare_status_and_dates( 'future', $scheduled_at );
				if ( is_wp_error( $schedule_prep ) ) {
					$errors['scheduled_at'] = $schedule_prep->get_error_message();
				} else {
					$sanitized['schedule'] = $schedule_prep;
				}
			}
		}

		if ( array_key_exists( 'categories', $data ) ) {
			$cat_result = $this->validate_term_ids( $data['categories'], 'category' );
			if ( is_wp_error( $cat_result ) ) {
				$errors['categories'] = $cat_result->get_error_message();
			} else {
				$sanitized['categories'] = $cat_result;
			}
		}

		if ( array_key_exists( 'tags', $data ) ) {
			$tag_result = $this->validate_term_ids( $data['tags'], 'post_tag' );
			if ( is_wp_error( $tag_result ) ) {
				$errors['tags'] = $tag_result->get_error_message();
			} else {
				$sanitized['tags'] = $tag_result;
			}
		}

		if ( array_key_exists( 'featured_media', $data ) ) {
			$media_raw = $data['featured_media'];
			if ( null === $media_raw || 0 === $media_raw || '0' === $media_raw || '' === $media_raw ) {
				$sanitized['featured_media'] = 0;
			} else {
				$media_id = absint( $media_raw );
				$valid_id = $this->media->validate_attachment_id( $media_id );
				if ( is_wp_error( $valid_id ) ) {
					$errors['featured_media'] = $valid_id->get_error_message();
				} else {
					$sanitized['featured_media'] = $valid_id;
				}
			}
		}

		if ( array_key_exists( 'seo_title', $data ) || array_key_exists( 'seo_description', $data ) ) {
			$seo = array();
			if ( array_key_exists( 'seo_title', $data ) ) {
				$seo['title'] = sanitize_text_field( (string) $data['seo_title'] );
			}
			if ( array_key_exists( 'seo_description', $data ) ) {
				$seo['description'] = sanitize_textarea_field( (string) $data['seo_description'] );
			}
			$sanitized['seo'] = $seo;
		}

		if ( array_key_exists( 'translation_of', $data ) && null !== $data['translation_of'] && '' !== $data['translation_of'] ) {
			$source_id = absint( $data['translation_of'] );
			if ( $source_id <= 0 ) {
				$errors['translation_of'] = 'translation_of must be a valid positive article ID.';
			} else {
				$sanitized['translation_of'] = $source_id;
			}
		}

		if ( ! empty( $errors ) ) {
			return Errors::make( 'bdls_validation_failed', 'Article validation failed.', 422, $errors );
		}

		return $sanitized;
	}

	/**
	 * Validate an array of WordPress taxonomy term IDs.
	 *
	 * @param mixed  $raw_ids  Input value expected to be an array of positive integers.
	 * @param string $taxonomy WordPress taxonomy slug ('category' or 'post_tag').
	 * @return int[]|\WP_Error
	 */
	public function validate_term_ids( $raw_ids, string $taxonomy ) {
		if ( ! is_array( $raw_ids ) ) {
			return Errors::make( 'bdls_invalid_terms', sprintf( '%s must be an array of integer IDs.', $taxonomy ), 422 );
		}

		$clean_ids = array();
		foreach ( $raw_ids as $raw_id ) {
			if ( ! is_numeric( $raw_id ) || (int) $raw_id <= 0 ) {
				return Errors::make( 'bdls_invalid_term_id', sprintf( 'Invalid term ID supplied for %s.', $taxonomy ), 422 );
			}

			$term_id = (int) $raw_id;
			if ( function_exists( 'term_exists' ) && ! term_exists( $term_id, $taxonomy ) ) {
				return Errors::make(
					'bdls_term_not_found',
					sprintf( 'Referenced %s ID %d does not exist.', $taxonomy, $term_id ),
					422
				);
			}

			$clean_ids[] = $term_id;
		}

		return array_values( array_unique( $clean_ids ) );
	}
}
