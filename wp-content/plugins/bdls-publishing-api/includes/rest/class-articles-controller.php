<?php
/**
 * REST controller for article publishing and management endpoints.
 *
 * @package BDLS_Publishing_API
 */

namespace BDLS\PublishingAPI\Rest;

use BDLS\Core\Config;
use BDLS\Core\Errors;
use BDLS\PublishingAPI\API_Log_Repository;
use BDLS\PublishingAPI\API_Response;
use BDLS\PublishingAPI\Auth_Middleware;
use BDLS\PublishingAPI\Idempotency_Store;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers and handles /bdls/v1/articles REST endpoints via bdls-core Article_Service.
 */
final class Articles_Controller {

	private Auth_Middleware $auth;
	private API_Log_Repository $logs;
	private Idempotency_Store $idempotency;

	/**
	 * Constructor.
	 *
	 * @param Auth_Middleware    $auth        Authentication middleware.
	 * @param API_Log_Repository $logs        API activity log repository.
	 * @param Idempotency_Store  $idempotency Idempotency store for POST /articles.
	 */
	public function __construct( Auth_Middleware $auth, API_Log_Repository $logs, Idempotency_Store $idempotency ) {
		$this->auth        = $auth;
		$this->logs        = $logs;
		$this->idempotency = $idempotency;
	}

	/**
	 * Register article REST routes under bdls/v1.
	 *
	 * @return void
	 */
	public function register_routes(): void {
		if ( ! function_exists( 'register_rest_route' ) ) {
			return;
		}

		register_rest_route(
			Config::REST_NAMESPACE,
			'/articles',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( $this, 'list_articles' ),
					'permission_callback' => $this->auth->permission_callback( array( 'articles:read' ) ),
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( $this, 'create_article' ),
					'permission_callback' => $this->auth->permission_callback( array( 'articles:create' ) ),
				),
			)
		);

		register_rest_route(
			Config::REST_NAMESPACE,
			'/articles/(?P<id>\d+)',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( $this, 'get_article' ),
					'permission_callback' => $this->auth->permission_callback( array( 'articles:read' ) ),
				),
				array(
					'methods'             => 'PUT',
					'callback'            => array( $this, 'update_article' ),
					'permission_callback' => $this->auth->permission_callback( array( 'articles:update' ) ),
				),
				array(
					'methods'             => 'DELETE',
					'callback'            => array( $this, 'delete_article' ),
					'permission_callback' => $this->auth->permission_callback( array( 'articles:delete' ) ),
				),
			)
		);
	}

	/**
	 * Handle GET /bdls/v1/articles with pagination, filtering, and sorting.
	 *
	 * @param \WP_REST_Request $request Incoming REST request.
	 * @return \WP_REST_Response
	 */
	public function list_articles( \WP_REST_Request $request ): \WP_REST_Response {
		if ( ! function_exists( 'bdls_core' ) ) {
			$this->log_outcome( $request, 'error', 500 );
			return API_Response::error( Errors::make( 'bdls_core_unavailable', 'Core article service is unavailable.', 500 ) );
		}

		$validated = $this->validate_list_params( $request );
		if ( is_wp_error( $validated ) ) {
			$this->log_outcome( $request, 'validation_error', 422 );
			return API_Response::error( $validated );
		}

		$include_internal = $validated['include_internal'];
		$result           = bdls_core()->articles()->query( $validated['query'], $include_internal );

		$this->log_outcome( $request, 'success', 200 );

		return API_Response::success(
			array(
				'items'      => $result['items'],
				'pagination' => $result['pagination'],
				'filters'    => $validated['filters_meta'],
			),
			'Articles retrieved successfully.',
			200,
			$this->auth->get_rate_limit_headers()
		);
	}

	/**
	 * Handle GET /bdls/v1/articles/{id} for a single article.
	 *
	 * @param \WP_REST_Request $request Incoming REST request.
	 * @return \WP_REST_Response
	 */
	public function get_article( \WP_REST_Request $request ): \WP_REST_Response {
		if ( ! function_exists( 'bdls_core' ) ) {
			$this->log_outcome( $request, 'error', 500 );
			return API_Response::error( Errors::make( 'bdls_core_unavailable', 'Core article service is unavailable.', 500 ) );
		}

		$post_id = absint( $request->get_param( 'id' ) );
		if ( $post_id <= 0 ) {
			$this->log_outcome( $request, 'validation_error', 422 );
			return API_Response::error( Errors::make( 'bdls_invalid_article_id', 'Article ID must be a positive integer.', 422 ) );
		}

		$explicit_internal = $this->parse_optional_bool( $request->get_param( 'include_internal' ) );
		if ( is_wp_error( $explicit_internal ) ) {
			$this->log_outcome( $request, 'validation_error', 422 );
			return API_Response::error( $explicit_internal );
		}

		$post = function_exists( 'get_post' ) ? get_post( $post_id ) : null;
		if ( ! $post || 'post' !== ( $post->post_type ?? '' ) ) {
			$this->log_outcome( $request, 'not_found', 404, $post_id );
			return API_Response::error( Errors::make( 'bdls_article_not_found', sprintf( 'Article %d was not found.', $post_id ), 404 ) );
		}

		$include_internal = ( 'publish' !== ( $post->post_status ?? '' ) ) ? true : $explicit_internal;
		$article          = bdls_core()->articles()->get( $post_id, $include_internal );
		if ( is_wp_error( $article ) ) {
			$data   = $article->get_error_data();
			$status = is_array( $data ) && isset( $data['status'] ) ? (int) $data['status'] : 404;
			$this->log_outcome( $request, 'error', $status, $post_id );
			return API_Response::error( $article );
		}

		$this->log_outcome( $request, 'success', 200, $post_id );

		return API_Response::success(
			$article,
			'Article retrieved successfully.',
			200,
			$this->auth->get_rate_limit_headers()
		);
	}

	/**
	 * Handle PUT /bdls/v1/articles/{id} partial or full article updates without overwriting omitted fields.
	 *
	 * @param \WP_REST_Request $request Incoming REST request.
	 * @return \WP_REST_Response
	 */
	public function update_article( \WP_REST_Request $request ): \WP_REST_Response {
		if ( ! function_exists( 'bdls_core' ) ) {
			$this->log_outcome( $request, 'error', 500 );
			return API_Response::error( Errors::make( 'bdls_core_unavailable', 'Core article service is unavailable.', 500 ) );
		}

		$post_id = absint( $request->get_param( 'id' ) );
		if ( $post_id <= 0 ) {
			$this->log_outcome( $request, 'validation_error', 422 );
			return API_Response::error( Errors::make( 'bdls_invalid_article_id', 'Article ID must be a positive integer.', 422 ) );
		}

		$existing = function_exists( 'get_post' ) ? get_post( $post_id ) : null;
		if ( ! $existing || 'post' !== ( $existing->post_type ?? '' ) ) {
			$this->log_outcome( $request, 'not_found', 404, $post_id );
			return API_Response::error( Errors::make( 'bdls_article_not_found', sprintf( 'Article %d was not found.', $post_id ), 404 ) );
		}

		$cap_error = $this->check_owner_capability( 'delete_post', $post_id );
		if ( is_wp_error( $cap_error ) ) {
			$this->log_outcome( $request, 'forbidden', 403, $post_id );
			return API_Response::error( $cap_error );
		}

		if ( 'trash' === ( $existing->post_status ?? '' ) ) {
			$this->log_outcome( $request, 'conflict', 409, $post_id );
			return API_Response::error( Errors::make( 'bdls_article_trashed', 'Cannot update a trashed article.', 409 ) );
		}

		$cap_error = $this->check_owner_capability( 'edit_post', $post_id );
		if ( is_wp_error( $cap_error ) ) {
			$this->log_outcome( $request, 'forbidden', 403, $post_id );
			return API_Response::error( $cap_error );
		}

		$payload = $this->extract_payload( $request, true );
		if ( is_wp_error( $payload ) ) {
			$this->log_outcome( $request, 'validation_error', 400, $post_id );
			return API_Response::error( $payload );
		}

		$updatable_keys = array(
			'title',
			'content',
			'excerpt',
			'language',
			'status',
			'categories',
			'tags',
			'featured_media',
			'seo_title',
			'seo_description',
			'scheduled_at',
			'translation_of',
		);

		$has_changes = false;
		foreach ( $updatable_keys as $field ) {
			if ( array_key_exists( $field, $payload ) ) {
				$has_changes = true;
				break;
			}
		}

		if ( ! $has_changes ) {
			$this->log_outcome( $request, 'validation_error', 422, $post_id );
			return API_Response::error(
				Errors::make(
					'bdls_empty_update_payload',
					'Provide at least one supported article field to update.',
					422
				)
			);
		}

		$target_status = array_key_exists( 'status', $payload ) ? sanitize_key( (string) $payload['status'] ) : '';
		$has_schedule  = array_key_exists( 'scheduled_at', $payload ) && null !== $payload['scheduled_at'] && '' !== trim( (string) $payload['scheduled_at'] );
		$cancelling_via_null = 'future' === ( $existing->post_status ?? '' )
			&& '' === $target_status
			&& array_key_exists( 'scheduled_at', $payload )
			&& ! $has_schedule;

		if ( $cancelling_via_null ) {
			$payload['status'] = 'draft';
			$target_status     = 'draft';
		}

		if ( 'publish' === $target_status ) {
			$perm_error = $this->check_status_permission( 'publish' );
			if ( is_wp_error( $perm_error ) ) {
				$this->log_outcome( $request, 'forbidden', 403, $post_id );
				return API_Response::error( $perm_error );
			}
		}

		if ( 'future' === $target_status || $has_schedule || $cancelling_via_null ) {
			$perm_error = $this->check_status_permission( 'future' );
			if ( is_wp_error( $perm_error ) ) {
				$this->log_outcome( $request, 'forbidden', 403, $post_id );
				return API_Response::error( $perm_error );
			}
		}

		$translation_check = $this->validate_translation_reference( $payload, $post_id );
		if ( is_wp_error( $translation_check ) ) {
			$this->log_outcome( $request, 'validation_error', 422, $post_id );
			return API_Response::error( $translation_check );
		}

		$updated = bdls_core()->articles()->update( $post_id, $payload );
		if ( is_wp_error( $updated ) ) {
			$err_data   = $updated->get_error_data();
			$status     = is_array( $err_data ) && isset( $err_data['status'] ) ? (int) $err_data['status'] : 422;
			$log_status = $status >= 500 ? 'error' : 'validation_error';
			$this->log_outcome( $request, $log_status, $status, $post_id );
			return API_Response::error( $updated );
		}

		$this->log_outcome( $request, 'success', 200, $post_id );

		return API_Response::success(
			$updated,
			'Article updated successfully.',
			200,
			$this->auth->get_rate_limit_headers()
		);
	}

	/**
	 * Handle DELETE /bdls/v1/articles/{id} by moving the article to WordPress trash.
	 *
	 * Permanent deletion is intentionally disallowed in v1.0.
	 *
	 * @param \WP_REST_Request $request Incoming REST request.
	 * @return \WP_REST_Response
	 */
	public function delete_article( \WP_REST_Request $request ): \WP_REST_Response {
		if ( ! function_exists( 'bdls_core' ) ) {
			$this->log_outcome( $request, 'error', 500 );
			return API_Response::error( Errors::make( 'bdls_core_unavailable', 'Core article service is unavailable.', 500 ) );
		}

		$post_id = absint( $request->get_param( 'id' ) );
		if ( $post_id <= 0 ) {
			$this->log_outcome( $request, 'validation_error', 422 );
			return API_Response::error( Errors::make( 'bdls_invalid_article_id', 'Article ID must be a positive integer.', 422 ) );
		}

		// Reject explicit attempts to force permanent deletion via query or JSON body.
		$force_raw = $request->get_param( 'force' );
		if ( null === $force_raw && method_exists( $request, 'get_json_params' ) ) {
			$json = $request->get_json_params();
			if ( is_array( $json ) && array_key_exists( 'force', $json ) ) {
				$force_raw = $json['force'];
			}
		}
		if ( null !== $force_raw && '' !== $force_raw ) {
			$force_flag = is_bool( $force_raw ) ? $force_raw : filter_var( $force_raw, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE );
			if ( true === $force_flag ) {
				$this->log_outcome( $request, 'validation_error', 422, $post_id );
				return API_Response::error(
					Errors::make(
						'bdls_permanent_delete_disabled',
						'Permanent deletion is not permitted; articles are moved to WordPress trash.',
						422
					)
				);
			}
		}

		$existing = function_exists( 'get_post' ) ? get_post( $post_id ) : null;
		if ( ! $existing || 'post' !== ( $existing->post_type ?? '' ) ) {
			$this->log_outcome( $request, 'not_found', 404, $post_id );
			return API_Response::error( Errors::make( 'bdls_article_not_found', sprintf( 'Article %d was not found.', $post_id ), 404 ) );
		}

		$cap_error = $this->check_owner_capability( 'delete_post', $post_id );
		if ( is_wp_error( $cap_error ) ) {
			$this->log_outcome( $request, 'forbidden', 403, $post_id );
			return API_Response::error( $cap_error );
		}

		$was_already_trashed = ( 'trash' === ( $existing->post_status ?? '' ) );
		$trashed             = bdls_core()->articles()->trash( $post_id );
		if ( is_wp_error( $trashed ) ) {
			$err_data = $trashed->get_error_data();
			$status   = is_array( $err_data ) && isset( $err_data['status'] ) ? (int) $err_data['status'] : 500;
			$this->log_outcome( $request, 'error', $status, $post_id );
			return API_Response::error( $trashed );
		}

		$trashed['already_trashed'] = $was_already_trashed;
		$message                    = $was_already_trashed ? 'Article is already in trash.' : 'Article moved to trash.';

		$this->log_outcome( $request, 'success', 200, $post_id );

		return API_Response::success(
			$trashed,
			$message,
			200,
			$this->auth->get_rate_limit_headers()
		);
	}

	/**
	 * Handle POST /bdls/v1/articles creation, permission gating, validation, and idempotency.
	 *
	 * @param \WP_REST_Request $request Incoming REST request.
	 * @return \WP_REST_Response
	 */
	public function create_article( \WP_REST_Request $request ): \WP_REST_Response {
		if ( ! function_exists( 'bdls_core' ) ) {
			$this->log_outcome( $request, 'error', 500 );
			return API_Response::error( Errors::make( 'bdls_core_unavailable', 'Core article service is unavailable.', 500 ) );
		}

		$payload = $this->extract_payload( $request );
		if ( is_wp_error( $payload ) ) {
			$this->log_outcome( $request, 'validation_error', 400 );
			return API_Response::error( $payload );
		}

		$cap_error = $this->check_owner_capability( 'edit_posts' );
		if ( is_wp_error( $cap_error ) ) {
			$this->log_outcome( $request, 'forbidden', 403 );
			return API_Response::error( $cap_error );
		}

		$target_status = isset( $payload['status'] ) ? sanitize_key( (string) $payload['status'] ) : 'draft';
		$perm_error    = $this->check_status_permission( $target_status );
		if ( is_wp_error( $perm_error ) ) {
			$this->log_outcome( $request, 'forbidden', 403 );
			return API_Response::error( $perm_error );
		}

		$idem_key = $this->idempotency->extract_key( $request );
		if ( is_wp_error( $idem_key ) ) {
			$this->log_outcome( $request, 'validation_error', 422 );
			return API_Response::error( $idem_key );
		}

		$current_key  = $this->auth->get_current_key();
		$api_key_id   = is_array( $current_key ) && isset( $current_key['id'] ) ? (int) $current_key['id'] : 0;
		$request_hash = null !== $idem_key ? $this->idempotency->hash_payload( $payload ) : '';

		if ( null !== $idem_key ) {
			$existing_record = $this->idempotency->lookup( $api_key_id, 'POST', '/' . Config::REST_NAMESPACE . '/articles', $idem_key );
			if ( null !== $existing_record ) {
				if ( ! hash_equals( $existing_record['request_hash'], $request_hash ) ) {
					$this->log_outcome( $request, 'conflict', 409, $existing_record['post_id'] );
					return API_Response::error(
						Errors::make(
							'bdls_idempotency_conflict',
							'Idempotency-Key has already been used with a different request payload.',
							409
						)
					);
				}

				$replayed = bdls_core()->articles()->get( $existing_record['post_id'], true );
				if ( is_wp_error( $replayed ) ) {
					$this->log_outcome( $request, 'conflict', 409, $existing_record['post_id'] );
					return API_Response::error(
						Errors::make(
							'bdls_idempotency_target_missing',
							'The article created by the original Idempotency-Key request is no longer available.',
							409
						)
					);
				}

				$headers = array_merge(
					$this->auth->get_rate_limit_headers(),
					array( 'X-BDLS-Idempotent-Replay' => 'true' )
				);
				$this->log_outcome( $request, 'idempotent_replay', 200, (int) $replayed['id'] );

				return API_Response::success(
					$replayed,
					'Idempotent replay: existing article returned.',
					200,
					$headers
				);
			}
		}

		$lock_acquired = false;
		if ( null !== $idem_key ) {
			$lock_acquired = $this->idempotency->acquire_lock( $api_key_id, 'POST', '/' . Config::REST_NAMESPACE . '/articles', $idem_key );
			if ( ! $lock_acquired ) {
				$this->log_outcome( $request, 'conflict', 409 );
				return API_Response::error(
					Errors::make(
						'bdls_idempotency_in_progress',
						'A request with this Idempotency-Key is currently being processed. Please retry shortly.',
						409
					)
				);
			}
		}

		try {
			$translation_check = $this->validate_translation_reference( $payload );
			if ( is_wp_error( $translation_check ) ) {
				$this->log_outcome( $request, 'validation_error', 422 );
				return API_Response::error( $translation_check );
			}

			$owner_id = $this->auth->get_current_owner_id();
			if ( $owner_id > 0 ) {
				$payload['author_id'] = $owner_id;
			}

			$created = bdls_core()->articles()->create( $payload );
			if ( is_wp_error( $created ) ) {
				$err_data   = $created->get_error_data();
				$status     = is_array( $err_data ) && isset( $err_data['status'] ) ? (int) $err_data['status'] : 422;
				$log_status = $status >= 500 ? 'error' : 'validation_error';
				$this->log_outcome( $request, $log_status, $status );
				return API_Response::error( $created );
			}

			$created_id = (int) $created['id'];
			$headers    = $this->auth->get_rate_limit_headers();
			if ( null !== $idem_key ) {
				$this->idempotency->save( $api_key_id, 'POST', '/' . Config::REST_NAMESPACE . '/articles', $idem_key, $request_hash, $created_id );
				$headers['X-BDLS-Idempotency-Retention'] = (string) $this->idempotency->get_retention_seconds();
			}

			if ( function_exists( 'rest_url' ) ) {
				$headers['Location'] = rest_url( Config::REST_NAMESPACE . '/articles/' . $created_id );
			}

			$this->log_outcome( $request, 'success', 201, $created_id );

			return API_Response::success( $created, 'Article created successfully.', 201, $headers );
		} finally {
			if ( $lock_acquired && null !== $idem_key ) {
				$this->idempotency->release_lock( $api_key_id, 'POST', '/' . Config::REST_NAMESPACE . '/articles', $idem_key );
			}
		}
	}

	/**
	 * Parse and normalize request JSON/body parameters for article create or update.
	 *
	 * @param \WP_REST_Request $request       Incoming REST request.
	 * @param bool             $is_item_route Whether request targets /articles/{id}.
	 * @return array<string, mixed>|\WP_Error
	 */
	private function extract_payload( \WP_REST_Request $request, bool $is_item_route = false ) {
		$raw_body = method_exists( $request, 'get_body' ) ? (string) $request->get_body() : '';
		$json     = method_exists( $request, 'get_json_params' ) ? $request->get_json_params() : null;

		if ( '' !== trim( $raw_body ) && null === $json ) {
			$decoded = json_decode( $raw_body, true );
			if ( JSON_ERROR_NONE !== json_last_error() || ! is_array( $decoded ) ) {
				return Errors::make( 'bdls_invalid_json', 'Request body must contain valid JSON.', 400 );
			}
			$input = $decoded;
		} elseif ( is_array( $json ) && ! empty( $json ) ) {
			$input = $json;
		} else {
			$input = method_exists( $request, 'get_body_params' ) ? $request->get_body_params() : array();
			if ( empty( $input ) && ! $is_item_route && method_exists( $request, 'get_params' ) ) {
				$input = $request->get_params();
			}
		}

		if ( ! is_array( $input ) ) {
			return Errors::make( 'bdls_invalid_payload', 'Article payload must be a JSON object.', 400 );
		}

		if ( $is_item_route ) {
			unset( $input['id'] );
		}

		// Map nested SEO or translation objects to the core service payload keys cleanly.
		if ( isset( $input['seo'] ) && is_array( $input['seo'] ) ) {
			if ( array_key_exists( 'title', $input['seo'] ) && ! array_key_exists( 'seo_title', $input ) ) {
				$input['seo_title'] = $input['seo']['title'];
			}
			if ( array_key_exists( 'description', $input['seo'] ) && ! array_key_exists( 'seo_description', $input ) ) {
				$input['seo_description'] = $input['seo']['description'];
			}
		}

		if ( ! array_key_exists( 'translation_of', $input ) && isset( $input['translations'] ) && is_array( $input['translations'] ) ) {
			$target_lang = isset( $input['language'] ) ? sanitize_key( (string) $input['language'] ) : Config::DEFAULT_LANGUAGE;
			if ( isset( $input['translations']['translation_of'] ) ) {
				$input['translation_of'] = $input['translations']['translation_of'];
			} else {
				foreach ( $input['translations'] as $lang_key => $post_ref ) {
					if ( sanitize_key( (string) $lang_key ) !== $target_lang && is_numeric( $post_ref ) && (int) $post_ref > 0 ) {
						$input['translation_of'] = (int) $post_ref;
						break;
					}
				}
			}
		}

		unset( $input['author_id'] );
		return $input;
	}

	/**
	 * Enforce status-specific publishing and scheduling scopes on top of articles:create.
	 *
	 * @param string $status Requested post status.
	 * @return true|\WP_Error
	 */
	private function check_status_permission( string $status ) {
		if ( 'publish' === $status && ! $this->auth->has_permission( 'articles:publish' ) ) {
			return Errors::make(
				'bdls_insufficient_permissions',
				'API key lacks required permission: articles:publish.',
				403
			);
		}

		if ( 'future' === $status && ! $this->auth->has_permission( 'articles:schedule' ) ) {
			return Errors::make(
				'bdls_insufficient_permissions',
				'API key lacks required permission: articles:schedule.',
				403
			);
		}

		if ( in_array( $status, array( 'publish', 'future' ), true ) ) {
			return $this->check_owner_capability( 'publish_posts' );
		}

		return true;
	}

	/**
	 * Verify that the WordPress user owning the API key holds the required capability.
	 *
	 * @param string $capability WordPress capability name.
	 * @param int    $object_id  Optional object ID for meta capability checks.
	 * @return true|\WP_Error
	 */
	private function check_owner_capability( string $capability, int $object_id = 0 ) {
		$owner_id = $this->auth->get_current_owner_id();
		if ( $owner_id <= 0 || ! function_exists( 'user_can' ) ) {
			return true;
		}

		$allowed = $object_id > 0 ? user_can( $owner_id, $capability, $object_id ) : user_can( $owner_id, $capability );
		if ( ! $allowed ) {
			return Errors::make(
				'bdls_article_capability_denied',
				sprintf( 'The WordPress user associated with this API key lacks the %s capability.', $capability ),
				403
			);
		}

		return true;
	}

	/**
	 * Validate referenced translation_of article before creating or updating a post.
	 *
	 * @param array<string, mixed> $payload        Normalized payload.
	 * @param int                  $current_post_id Current post ID on updates (0 on create).
	 * @return true|\WP_Error
	 */
	private function validate_translation_reference( array $payload, int $current_post_id = 0 ) {
		if ( ! array_key_exists( 'translation_of', $payload ) || null === $payload['translation_of'] || '' === $payload['translation_of'] ) {
			return true;
		}

		if ( ! is_numeric( $payload['translation_of'] ) || (int) $payload['translation_of'] <= 0 ) {
			return Errors::make(
				'bdls_validation_failed',
				'Article validation failed.',
				422,
				array( 'translation_of' => 'translation_of must be a valid positive article ID.' )
			);
		}

		$source_id = (int) $payload['translation_of'];
		if ( $current_post_id > 0 && $source_id === $current_post_id ) {
			return Errors::make(
				'bdls_validation_failed',
				'Article validation failed.',
				422,
				array( 'translation_of' => 'An article cannot be linked as a translation of itself.' )
			);
		}

		$source_post = function_exists( 'get_post' ) ? get_post( $source_id ) : null;
		if ( ! $source_post || 'post' !== ( $source_post->post_type ?? '' ) || 'trash' === ( $source_post->post_status ?? '' ) ) {
			return Errors::make(
				'bdls_validation_failed',
				'Article validation failed.',
				422,
				array( 'translation_of' => sprintf( 'Referenced translation source article %d does not exist.', $source_id ) )
			);
		}

		$languages   = bdls_core()->languages();
		$target_lang = isset( $payload['language'] )
			? strtolower( sanitize_key( (string) $payload['language'] ) )
			: ( ( $current_post_id > 0 ? $languages->get_post_language( $current_post_id ) : null ) ?? Config::DEFAULT_LANGUAGE );

		if ( $languages->is_polylang_active() ) {
			$source_lang = $languages->get_post_language( $source_id );
			if ( null !== $source_lang && $source_lang === $target_lang ) {
				return Errors::make(
					'bdls_validation_failed',
					'Article validation failed.',
					422,
					array( 'translation_of' => sprintf( 'Source article %d already uses language "%s".', $source_id, $target_lang ) )
				);
			}
		}

		return true;
	}

	/**
	 * Record an article API outcome with authenticated key ID and IP address.
	 *
	 * @param \WP_REST_Request $request        REST request.
	 * @param string           $request_status Outcome slug.
	 * @param int              $response_code  HTTP status code.
	 * @param int|null         $post_id        Affected WordPress post ID if any.
	 * @return void
	 */
	private function log_outcome( \WP_REST_Request $request, string $request_status, int $response_code, ?int $post_id = null ): void {
		$key    = $this->auth->get_current_key();
		$key_id = is_array( $key ) && isset( $key['id'] ) ? (int) $key['id'] : null;

		$this->logs->record_request(
			$request,
			$key_id,
			$request_status,
			$response_code,
			$this->auth->get_client_ip(),
			$post_id
		);
	}

	/**
	 * Validate and normalize GET /articles query parameters.
	 *
	 * @param \WP_REST_Request $request Incoming REST request.
	 * @return array<string, mixed>|\WP_Error
	 */
	private function validate_list_params( \WP_REST_Request $request ) {
		$raw_page     = $request->get_param( 'page' );
		$raw_per_page = $request->get_param( 'per_page' );
		$raw_status   = $request->get_param( 'status' );
		$raw_lang     = $request->get_param( 'language' );
		$raw_cat      = $request->get_param( 'category' );
		$raw_tag      = $request->get_param( 'tag' );
		$raw_search   = $request->get_param( 'search' );
		$raw_from     = $request->get_param( 'date_from' );
		$raw_to       = $request->get_param( 'date_to' );
		$raw_orderby  = $request->get_param( 'orderby' );
		$raw_order    = $request->get_param( 'order' );
		$raw_internal = $request->get_param( 'include_internal' );

		$page = 1;
		if ( null !== $raw_page && '' !== $raw_page ) {
			if ( false === filter_var( $raw_page, FILTER_VALIDATE_INT ) || (int) $raw_page < 1 ) {
				return Errors::make( 'bdls_invalid_pagination', 'The page parameter must be an integer greater than or equal to 1.', 422, array( 'field' => 'page' ) );
			}
			$page = (int) $raw_page;
		}

		$per_page = 10;
		if ( null !== $raw_per_page && '' !== $raw_per_page ) {
			if ( false === filter_var( $raw_per_page, FILTER_VALIDATE_INT ) || (int) $raw_per_page < 1 || (int) $raw_per_page > 100 ) {
				return Errors::make( 'bdls_invalid_pagination', 'The per_page parameter must be an integer between 1 and 100.', 422, array( 'field' => 'per_page' ) );
			}
			$per_page = (int) $raw_per_page;
		}

		$allowed_statuses = array( 'publish', 'draft', 'pending', 'future', 'private', 'trash', 'any' );
		$status           = 'publish';
		if ( null !== $raw_status && '' !== trim( (string) $raw_status ) ) {
			$candidate = sanitize_key( (string) $raw_status );
			if ( ! in_array( $candidate, $allowed_statuses, true ) ) {
				return Errors::make(
					'bdls_invalid_status',
					'Status filter must be one of: publish, draft, pending, future, private, trash, any.',
					422,
					array( 'field' => 'status' )
				);
			}
			$status = $candidate;
		}

		$language = '';
		if ( null !== $raw_lang && '' !== trim( (string) $raw_lang ) ) {
			$lang_check = bdls_core()->languages()->validate_language( (string) $raw_lang );
			if ( is_wp_error( $lang_check ) ) {
				return $lang_check;
			}
			$language = $lang_check;
		}

		$category_id = $this->resolve_term_filter( $raw_cat, 'category' );
		if ( is_wp_error( $category_id ) ) {
			return $category_id;
		}

		$tag_id = $this->resolve_term_filter( $raw_tag, 'post_tag' );
		if ( is_wp_error( $tag_id ) ) {
			return $tag_id;
		}

		$search    = is_string( $raw_search ) ? trim( sanitize_text_field( $raw_search ) ) : '';
		$date_from = $this->normalize_date_filter( $raw_from, false, 'date_from' );
		if ( is_wp_error( $date_from ) ) {
			return $date_from;
		}

		$date_to = $this->normalize_date_filter( $raw_to, true, 'date_to' );
		if ( is_wp_error( $date_to ) ) {
			return $date_to;
		}

		if ( '' !== $date_from && '' !== $date_to && strcmp( $date_from, $date_to ) > 0 ) {
			return Errors::make(
				'bdls_invalid_date_range',
				'date_from must be earlier than or equal to date_to.',
				422,
				array( 'field' => 'date_from' )
			);
		}

		$orderby = 'date';
		if ( null !== $raw_orderby && '' !== trim( (string) $raw_orderby ) ) {
			$raw_ob_clean = strtolower( trim( sanitize_text_field( (string) $raw_orderby ) ) );
			$orderby_map  = array(
				'date'     => 'date',
				'modified' => 'modified',
				'title'    => 'title',
				'id'       => 'ID',
			);
			if ( ! isset( $orderby_map[ $raw_ob_clean ] ) ) {
				return Errors::make(
					'bdls_invalid_orderby',
					'orderby must be one of: date, modified, title, id.',
					422,
					array( 'field' => 'orderby' )
				);
			}
			$orderby = $orderby_map[ $raw_ob_clean ];
		}

		$order = 'DESC';
		if ( null !== $raw_order && '' !== trim( (string) $raw_order ) ) {
			$order_cand = strtoupper( trim( sanitize_text_field( (string) $raw_order ) ) );
			if ( ! in_array( $order_cand, array( 'ASC', 'DESC' ), true ) ) {
				return Errors::make(
					'bdls_invalid_order',
					'order must be ASC or DESC.',
					422,
					array( 'field' => 'order' )
				);
			}
			$order = $order_cand;
		}

		$explicit_internal = $this->parse_optional_bool( $raw_internal );
		if ( is_wp_error( $explicit_internal ) ) {
			return $explicit_internal;
		}

		// Publicly published listings stay free of internal metadata unless explicitly requested.
		$include_internal = ( 'publish' !== $status ) ? true : $explicit_internal;

		$query = array(
			'page'     => $page,
			'per_page' => $per_page,
			'status'   => $status,
			'orderby'  => $orderby,
			'order'    => $order,
		);
		if ( '' !== $language ) {
			$query['language'] = $language;
		}
		if ( $category_id > 0 ) {
			$query['category'] = $category_id;
		}
		if ( $tag_id > 0 ) {
			$query['tag'] = $tag_id;
		}
		if ( '' !== $search ) {
			$query['search'] = $search;
		}
		if ( '' !== $date_from ) {
			$query['date_from'] = $date_from;
		}
		if ( '' !== $date_to ) {
			$query['date_to'] = $date_to;
		}

		return array(
			'include_internal' => $include_internal,
			'query'            => $query,
			'filters_meta'     => array(
				'status'    => $status,
				'language'  => '' !== $language ? $language : null,
				'category'  => $category_id > 0 ? $category_id : null,
				'tag'       => $tag_id > 0 ? $tag_id : null,
				'search'    => '' !== $search ? $search : null,
				'date_from' => '' !== $date_from ? $date_from : null,
				'date_to'   => '' !== $date_to ? $date_to : null,
				'orderby'   => $orderby,
				'order'     => $order,
			),
		);
	}

	/**
	 * Resolve a category or tag filter supplied as a positive integer ID or term slug.
	 *
	 * @param mixed  $raw_value Query parameter value.
	 * @param string $taxonomy  Taxonomy slug ('category' or 'post_tag').
	 * @return int|\WP_Error Term ID (0 if omitted) or WP_Error on invalid input.
	 */
	private function resolve_term_filter( $raw_value, string $taxonomy ) {
		if ( null === $raw_value || '' === trim( (string) $raw_value ) ) {
			return 0;
		}

		$field = 'post_tag' === $taxonomy ? 'tag' : 'category';

		if ( false !== filter_var( $raw_value, FILTER_VALIDATE_INT ) ) {
			$term_id = (int) $raw_value;
			if ( $term_id <= 0 ) {
				return Errors::make( 'bdls_invalid_term_filter', sprintf( '%s ID must be a positive integer.', $field ), 422, array( 'field' => $field ) );
			}
			return $term_id;
		}

		$slug = sanitize_title( (string) $raw_value );
		if ( '' !== $slug && function_exists( 'get_term_by' ) ) {
			$term = get_term_by( 'slug', $slug, $taxonomy );
			if ( is_object( $term ) && isset( $term->term_id ) ) {
				return (int) $term->term_id;
			}
		}

		return Errors::make( 'bdls_invalid_term_filter', sprintf( 'Invalid %s filter value.', $field ), 422, array( 'field' => $field ) );
	}

	/**
	 * Validate and normalize a YYYY-MM-DD or ISO 8601 date boundary into Asia/Dhaka SQL format.
	 *
	 * @param mixed  $raw_value  Raw query value.
	 * @param bool   $end_of_day Whether date-only values expand to 23:59:59.
	 * @param string $field      Parameter name for validation details.
	 * @return string|\WP_Error
	 */
	private function normalize_date_filter( $raw_value, bool $end_of_day, string $field ) {
		if ( null === $raw_value || '' === trim( (string) $raw_value ) ) {
			return '';
		}

		$trimmed = trim( sanitize_text_field( (string) $raw_value ) );
		$tz      = bdls_core()->scheduling()->get_timezone();

		if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $trimmed ) ) {
			$dt = \DateTimeImmutable::createFromFormat( 'Y-m-d H:i:s', $trimmed . ( $end_of_day ? ' 23:59:59' : ' 00:00:00' ), $tz );
			$er = \DateTimeImmutable::getLastErrors();
			if ( ! $dt || ( is_array( $er ) && ( $er['warning_count'] > 0 || $er['error_count'] > 0 ) ) ) {
				return Errors::make( 'bdls_invalid_date', sprintf( '%s is not a valid calendar date.', $field ), 422, array( 'field' => $field ) );
			}
			return $dt->format( 'Y-m-d H:i:s' );
		}

		$parsed = bdls_core()->scheduling()->parse_iso8601( $trimmed );
		if ( is_wp_error( $parsed ) ) {
			return Errors::make(
				'bdls_invalid_date',
				sprintf( '%s must be a YYYY-MM-DD date or ISO 8601 timestamp with timezone offset.', $field ),
				422,
				array( 'field' => $field )
			);
		}

		return $parsed->format( 'Y-m-d H:i:s' );
	}

	/**
	 * Parse an optional boolean query parameter cleanly.
	 *
	 * @param mixed $raw_value Raw query parameter value.
	 * @return bool|\WP_Error
	 */
	private function parse_optional_bool( $raw_value ) {
		if ( null === $raw_value || '' === $raw_value ) {
			return false;
		}
		if ( is_bool( $raw_value ) ) {
			return $raw_value;
		}
		$parsed = filter_var( $raw_value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE );
		if ( null === $parsed ) {
			return Errors::make( 'bdls_invalid_parameter', 'include_internal must be a boolean value.', 422, array( 'field' => 'include_internal' ) );
		}
		return $parsed;
	}
}
