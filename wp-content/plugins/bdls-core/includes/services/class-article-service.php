<?php
/**
 * WordPress native article operations service.
 *
 * @package BDLS_Core
 */

namespace BDLS\Core\Services;

use BDLS\Core\Errors;
use BDLS\Core\Logger;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shared article CRUD, taxonomy, scheduling, media, SEO, and translation orchestration.
 *
 * Always stores articles as native WordPress posts (`post_type = 'post'`).
 */
final class Article_Service {

	private Validation_Service $validation;
	private Language_Service $languages;
	private Media_Service $media;
	private Scheduling_Service $scheduling;
	private SEO_Service $seo;

	/**
	 * Constructor.
	 *
	 * @param Validation_Service $validation Validation service.
	 * @param Language_Service   $languages  Language service.
	 * @param Media_Service      $media      Media service.
	 * @param Scheduling_Service $scheduling Scheduling service.
	 * @param SEO_Service        $seo        SEO service.
	 */
	public function __construct(
		Validation_Service $validation,
		Language_Service $languages,
		Media_Service $media,
		Scheduling_Service $scheduling,
		SEO_Service $seo
	) {
		$this->validation = $validation;
		$this->languages  = $languages;
		$this->media      = $media;
		$this->scheduling = $scheduling;
		$this->seo        = $seo;
	}

	/**
	 * Create a new article as a WordPress native post.
	 *
	 * @param array<string, mixed> $data Raw article payload.
	 * @return array<string, mixed>|\WP_Error Created article data or error.
	 */
	public function create( array $data ) {
		$validated = $this->validation->validate_article_payload( $data, false );
		if ( is_wp_error( $validated ) ) {
			return $validated;
		}

		$schedule = $validated['schedule'];
		$postarr  = array(
			'post_type'    => 'post',
			'post_title'   => $validated['title'],
			'post_content' => $validated['content'],
			'post_excerpt' => $validated['excerpt'] ?? '',
			'post_status'  => $schedule['post_status'],
		);

		if ( isset( $schedule['post_date'], $schedule['post_date_gmt'] ) ) {
			$postarr['post_date']     = $schedule['post_date'];
			$postarr['post_date_gmt'] = $schedule['post_date_gmt'];
			$postarr['edit_date']     = true;
		}

		if ( isset( $data['author_id'] ) && absint( $data['author_id'] ) > 0 ) {
			$postarr['post_author'] = absint( $data['author_id'] );
		}

		$post_id = wp_insert_post( $postarr, true );
		if ( is_wp_error( $post_id ) ) {
			Logger::error( 'wp_insert_post failed during article creation.', array( 'error' => $post_id->get_error_message() ), 'bdls-core' );
			return Errors::make( 'bdls_article_create_failed', 'Failed to create article.', 500 );
		}

		$post_id = (int) $post_id;
		$side_effects = $this->apply_article_relations( $post_id, $validated );
		if ( is_wp_error( $side_effects ) ) {
			return $side_effects;
		}

		Logger::info(
			'Article created.',
			array(
				'post_id'  => $post_id,
				'status'   => $schedule['post_status'],
				'language' => $validated['language'],
			),
			'bdls-core'
		);

		return $this->get( $post_id, true );
	}

	/**
	 * Update an existing article without silently overwriting omitted fields.
	 *
	 * @param int                  $post_id WordPress post ID.
	 * @param array<string, mixed> $data    Partial or full update payload.
	 * @return array<string, mixed>|\WP_Error Updated article data or error.
	 */
	public function update( int $post_id, array $data ) {
		$existing = get_post( $post_id );
		if ( ! $existing || 'post' !== $existing->post_type ) {
			return Errors::make( 'bdls_article_not_found', sprintf( 'Article %d was not found.', $post_id ), 404 );
		}

		if ( 'trash' === $existing->post_status ) {
			return Errors::make( 'bdls_article_trashed', 'Cannot update a trashed article.', 409 );
		}

		$previous_status = (string) $existing->post_status;

		$validated = $this->validation->validate_article_payload( $data, true );
		if ( is_wp_error( $validated ) ) {
			return $validated;
		}

		$postarr = array( 'ID' => $post_id );

		if ( array_key_exists( 'title', $validated ) ) {
			$postarr['post_title'] = $validated['title'];
		}
		if ( array_key_exists( 'content', $validated ) ) {
			$postarr['post_content'] = $validated['content'];
		}
		if ( array_key_exists( 'excerpt', $validated ) ) {
			$postarr['post_excerpt'] = $validated['excerpt'];
		}

		if ( isset( $validated['schedule'] ) ) {
			$schedule               = $validated['schedule'];
			$postarr['post_status'] = $schedule['post_status'];

			if ( isset( $schedule['post_date'], $schedule['post_date_gmt'] ) ) {
				$postarr['post_date']     = $schedule['post_date'];
				$postarr['post_date_gmt'] = $schedule['post_date_gmt'];
				$postarr['edit_date']     = true;
			} elseif ( 'future' === $previous_status && in_array( $schedule['post_status'], array( 'draft', 'pending' ), true ) ) {
				// Cancel future scheduling when returning to draft/pending.
				$postarr['post_date_gmt'] = '0000-00-00 00:00:00';
				$postarr['edit_date']     = true;
			} elseif ( 'future' === $previous_status && 'publish' === $schedule['post_status'] ) {
				// Publish immediately instead of retaining a future timestamp.
				$now_local = new \DateTimeImmutable( 'now', $this->scheduling->get_timezone() );
				$now_utc   = $now_local->setTimezone( new \DateTimeZone( 'UTC' ) );
				$postarr['post_date']     = $now_local->format( 'Y-m-d H:i:s' );
				$postarr['post_date_gmt'] = $now_utc->format( 'Y-m-d H:i:s' );
				$postarr['edit_date']     = true;
			}
		}

		if ( count( $postarr ) > 1 ) {
			$updated = wp_update_post( $postarr, true );
			if ( is_wp_error( $updated ) ) {
				Logger::error( 'wp_update_post failed during article update.', array( 'post_id' => $post_id, 'error' => $updated->get_error_message() ), 'bdls-core' );
				return Errors::make( 'bdls_article_update_failed', 'Failed to update article.', 500 );
			}
		}

		if (
			isset( $validated['schedule'] )
			&& 'future' === $previous_status
			&& 'future' !== $validated['schedule']['post_status']
		) {
			$this->scheduling->clear_cron_event( $post_id );
		}

		$side_effects = $this->apply_article_relations( $post_id, $validated );
		if ( is_wp_error( $side_effects ) ) {
			return $side_effects;
		}

		Logger::info( 'Article updated.', array( 'post_id' => $post_id ), 'bdls-core' );
		return $this->get( $post_id, true );
	}

	/**
	 * Retrieve a single article by ID.
	 *
	 * @param int  $post_id          WordPress post ID.
	 * @param bool $include_internal Whether to allow unpublished articles and internal metadata.
	 * @return array<string, mixed>|\WP_Error
	 */
	public function get( int $post_id, bool $include_internal = false ) {
		$post = get_post( $post_id );
		if ( ! $post || 'post' !== $post->post_type ) {
			return Errors::make( 'bdls_article_not_found', sprintf( 'Article %d was not found.', $post_id ), 404 );
		}

		if ( ! $include_internal && 'publish' !== $post->post_status ) {
			return Errors::make( 'bdls_article_not_accessible', sprintf( 'Article %d is not publicly published.', $post_id ), 403 );
		}

		return $this->format_article( $post, $include_internal );
	}

	/**
	 * Query articles with filtering and pagination.
	 *
	 * @param array<string, mixed> $args             Query filters (page, per_page, status, language, category, tag, search, date_from, date_to, orderby, order).
	 * @param bool                 $include_internal Whether unpublished statuses and internal fields may be returned.
	 * @return array<string, mixed>
	 */
	public function query( array $args = array(), bool $include_internal = false ): array {
		$page     = isset( $args['page'] ) ? max( 1, (int) $args['page'] ) : 1;
		$per_page = isset( $args['per_page'] ) ? min( 100, max( 1, (int) $args['per_page'] ) ) : 10;

		$status = 'publish';
		if ( $include_internal && ! empty( $args['status'] ) ) {
			$allowed_query_statuses = array( 'draft', 'pending', 'publish', 'future', 'private', 'trash', 'any' );
			$candidate              = sanitize_key( (string) $args['status'] );
			if ( in_array( $candidate, $allowed_query_statuses, true ) ) {
				$status = $candidate;
			}
		}

		$query_args = array(
			'post_type'      => 'post',
			'post_status'    => $status,
			'paged'          => $page,
			'posts_per_page' => $per_page,
			'orderby'        => isset( $args['orderby'] ) && in_array( $args['orderby'], array( 'date', 'modified', 'title', 'ID' ), true ) ? $args['orderby'] : 'date',
			'order'          => isset( $args['order'] ) && 'ASC' === strtoupper( (string) $args['order'] ) ? 'ASC' : 'DESC',
		);

		if ( ! empty( $args['language'] ) && $this->languages->is_polylang_active() ) {
			$lang = $this->languages->validate_language( (string) $args['language'] );
			if ( ! is_wp_error( $lang ) ) {
				$query_args['lang'] = $lang;
			}
		}

		if ( ! empty( $args['category'] ) ) {
			$query_args['cat'] = absint( $args['category'] );
		}

		if ( ! empty( $args['tag'] ) ) {
			$query_args['tag_id'] = absint( $args['tag'] );
		}

		if ( ! empty( $args['search'] ) ) {
			$query_args['s'] = sanitize_text_field( (string) $args['search'] );
		}

		if ( ! empty( $args['date_from'] ) || ! empty( $args['date_to'] ) ) {
			$date_query = array( 'inclusive' => true );
			if ( ! empty( $args['date_from'] ) ) {
				$date_query['after'] = sanitize_text_field( (string) $args['date_from'] );
			}
			if ( ! empty( $args['date_to'] ) ) {
				$date_query['before'] = sanitize_text_field( (string) $args['date_to'] );
			}
			$query_args['date_query'] = array( $date_query );
		}

		$wp_query = new \WP_Query( $query_args );
		$items    = array();
		foreach ( $wp_query->posts as $post ) {
			if ( $post instanceof \WP_Post ) {
				$items[] = $this->format_article( $post, $include_internal );
			}
		}

		return array(
			'items'      => $items,
			'pagination' => array(
				'total'       => (int) $wp_query->found_posts,
				'total_pages' => (int) $wp_query->max_num_pages,
				'page'        => $page,
				'per_page'    => $per_page,
			),
		);
	}

	/**
	 * Move an article to WordPress trash (never permanently deletes).
	 *
	 * @param int $post_id WordPress post ID.
	 * @return array<string, mixed>|\WP_Error
	 */
	public function trash( int $post_id ) {
		$post = get_post( $post_id );
		if ( ! $post || 'post' !== $post->post_type ) {
			return Errors::make( 'bdls_article_not_found', sprintf( 'Article %d was not found.', $post_id ), 404 );
		}

		if ( 'trash' === $post->post_status ) {
			return array(
				'id'     => (int) $post->ID,
				'status' => 'trash',
			);
		}

		$trashed = wp_trash_post( $post_id );
		if ( ! $trashed ) {
			return Errors::make( 'bdls_article_trash_failed', 'Failed to move article to trash.', 500 );
		}

		$this->scheduling->clear_cron_event( $post_id );

		Logger::info( 'Article moved to trash.', array( 'post_id' => $post_id ), 'bdls-core' );

		return array(
			'id'     => $post_id,
			'status' => 'trash',
		);
	}

	/**
	 * Format a WordPress post object into a normalized BDLocalShop article array.
	 *
	 * @param \WP_Post $post             WordPress post object.
	 * @param bool     $include_internal Whether to include internal metadata.
	 * @return array<string, mixed>
	 */
	public function format_article( \WP_Post $post, bool $include_internal = false ): array {
		$post_id    = (int) $post->ID;
		$categories = function_exists( 'wp_get_post_categories' ) ? wp_get_post_categories( $post_id, array( 'fields' => 'ids' ) ) : array();
		$tags       = function_exists( 'wp_get_post_tags' ) ? wp_get_post_tags( $post_id, array( 'fields' => 'ids' ) ) : array();

		$published_at = $this->format_post_iso_date( (string) $post->post_date_gmt );

		$formatted = array(
			'id'             => $post_id,
			'title'          => (string) $post->post_title,
			'slug'           => (string) $post->post_name,
			'content'        => (string) $post->post_content,
			'excerpt'        => (string) $post->post_excerpt,
			'status'         => (string) $post->post_status,
			'language'       => $this->languages->get_post_language( $post_id ),
			'categories'     => is_array( $categories ) ? array_map( 'intval', $categories ) : array(),
			'tags'           => is_array( $tags ) ? array_map( 'intval', $tags ) : array(),
			'featured_media' => $this->media->get_featured( $post_id ),
			'published_at'   => $published_at,
			'scheduled_at'   => ( 'future' === (string) $post->post_status ) ? $published_at : null,
			'modified_at'    => $this->format_post_iso_date( (string) $post->post_modified_gmt ),
			'url'            => function_exists( 'get_permalink' ) ? (string) get_permalink( $post_id ) : '',
		);

		if ( $include_internal ) {
			$formatted['seo']          = $this->seo->get_meta( $post_id );
			$formatted['translations'] = $this->languages->get_translations( $post_id );
		}

		return $formatted;
	}

	/**
	 * Apply taxonomy, language, media, SEO, and translation relationships after saving a post.
	 *
	 * @param int                  $post_id   WordPress post ID.
	 * @param array<string, mixed> $validated Validated fields.
	 * @return true|\WP_Error
	 */
	private function apply_article_relations( int $post_id, array $validated ) {
		if ( array_key_exists( 'language', $validated ) ) {
			$lang_result = $this->languages->set_post_language( $post_id, (string) $validated['language'] );
			if ( is_wp_error( $lang_result ) ) {
				return $lang_result;
			}
		}

		if ( array_key_exists( 'categories', $validated ) && function_exists( 'wp_set_post_categories' ) ) {
			wp_set_post_categories( $post_id, $validated['categories'], false );
		}

		if ( array_key_exists( 'tags', $validated ) && function_exists( 'wp_set_post_terms' ) ) {
			wp_set_post_terms( $post_id, $validated['tags'], 'post_tag', false );
		}

		if ( array_key_exists( 'featured_media', $validated ) ) {
			$media_result = $this->media->assign_featured( $post_id, (int) $validated['featured_media'] );
			if ( is_wp_error( $media_result ) ) {
				return $media_result;
			}
		}

		if ( isset( $validated['seo'] ) && is_array( $validated['seo'] ) ) {
			$this->seo->save_meta( $post_id, $validated['seo'] );
		}

		if ( isset( $validated['translation_of'] ) && isset( $validated['language'] ) ) {
			$source_id   = (int) $validated['translation_of'];
			$source_lang = $this->languages->get_post_language( $source_id );
			if ( null !== $source_lang && $source_lang !== $validated['language'] ) {
				$existing_map = $this->languages->get_translations( $source_id );
				$existing_map[ $source_lang ]            = $source_id;
				$existing_map[ $validated['language'] ]  = $post_id;
				$link_result = $this->languages->link_translations( $existing_map );
				if ( is_wp_error( $link_result ) ) {
					return $link_result;
				}
			}
		}

		return true;
	}

	/**
	 * Convert a stored UTC MySQL datetime into ISO 8601 in the site's timezone.
	 *
	 * @param string $gmt_datetime MySQL datetime in UTC.
	 * @return string|null
	 */
	private function format_post_iso_date( string $gmt_datetime ): ?string {
		if ( '' === $gmt_datetime || '0000-00-00 00:00:00' === $gmt_datetime ) {
			return null;
		}

		try {
			$utc = new \DateTimeImmutable( $gmt_datetime, new \DateTimeZone( 'UTC' ) );
			return $utc->setTimezone( $this->scheduling->get_timezone() )->format( \DateTimeInterface::ATOM );
		} catch ( \Exception $e ) {
			return null;
		}
	}
}
