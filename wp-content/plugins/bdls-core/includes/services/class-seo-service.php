<?php
/**
 * SEO metadata integration service (Rank Math Free compatible).
 *
 * @package BDLS_Core
 */

namespace BDLS\Core\Services;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Manages optional article SEO titles and descriptions cleanly with Rank Math Free compatibility.
 */
final class SEO_Service {

	private const META_BDLS_TITLE       = '_bdls_seo_title';
	private const META_BDLS_DESCRIPTION = '_bdls_seo_description';
	private const META_RM_TITLE         = 'rank_math_title';
	private const META_RM_DESCRIPTION   = 'rank_math_description';

	/**
	 * Check whether Rank Math Free (or Pro) is active.
	 *
	 * @return bool
	 */
	public function is_rank_math_active(): bool {
		return defined( 'RANK_MATH_VERSION' ) || class_exists( 'RankMath' );
	}

	/**
	 * Save optional SEO metadata for an article.
	 *
	 * Mirrors values into Rank Math meta keys so Rank Math Free picks them up
	 * seamlessly while remaining functional without Rank Math installed.
	 *
	 * @param int                  $post_id WordPress post ID.
	 * @param array<string, mixed> $seo     Optional keys: 'title', 'description'.
	 * @return void
	 */
	public function save_meta( int $post_id, array $seo ): void {
		if ( array_key_exists( 'title', $seo ) ) {
			$title = sanitize_text_field( (string) $seo['title'] );
			$this->sync_meta_pair( $post_id, self::META_BDLS_TITLE, self::META_RM_TITLE, $title );
		}

		if ( array_key_exists( 'description', $seo ) ) {
			$description = sanitize_textarea_field( (string) $seo['description'] );
			$this->sync_meta_pair( $post_id, self::META_BDLS_DESCRIPTION, self::META_RM_DESCRIPTION, $description );
		}
	}

	/**
	 * Retrieve normalized SEO metadata for an article.
	 *
	 * @param int $post_id WordPress post ID.
	 * @return array{title: string, description: string}
	 */
	public function get_meta( int $post_id ): array {
		$title = (string) get_post_meta( $post_id, self::META_RM_TITLE, true );
		if ( '' === $title ) {
			$title = (string) get_post_meta( $post_id, self::META_BDLS_TITLE, true );
		}

		$description = (string) get_post_meta( $post_id, self::META_RM_DESCRIPTION, true );
		if ( '' === $description ) {
			$description = (string) get_post_meta( $post_id, self::META_BDLS_DESCRIPTION, true );
		}

		return array(
			'title'       => $title,
			'description' => $description,
		);
	}

	/**
	 * Update or delete both BDLS and Rank Math meta keys consistently.
	 *
	 * @param int    $post_id     Post ID.
	 * @param string $bdls_key    Internal fallback meta key.
	 * @param string $rm_key      Rank Math meta key.
	 * @param string $clean_value Sanitized value.
	 * @return void
	 */
	private function sync_meta_pair( int $post_id, string $bdls_key, string $rm_key, string $clean_value ): void {
		if ( '' === $clean_value ) {
			delete_post_meta( $post_id, $bdls_key );
			delete_post_meta( $post_id, $rm_key );
			return;
		}

		update_post_meta( $post_id, $bdls_key, $clean_value );
		update_post_meta( $post_id, $rm_key, $clean_value );
	}
}
