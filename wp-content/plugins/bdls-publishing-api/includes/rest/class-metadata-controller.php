<?php
/**
 * REST controller for foundation health and read-only metadata endpoints.
 *
 * @package BDLS_Publishing_API
 */

namespace BDLS\PublishingAPI\Rest;

use BDLS\Core\Config;
use BDLS\Core\Errors;
use BDLS\Core\Logger;
use BDLS\PublishingAPI\API_Log_Repository;
use BDLS\PublishingAPI\API_Response;
use BDLS\PublishingAPI\Auth_Middleware;
use BDLS\PublishingAPI\Rate_Limiter;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers and serves GET /health, /languages, /categories, and /tags under bdls/v1.
 */
final class Metadata_Controller {

	private Auth_Middleware $auth;
	private API_Log_Repository $logs;
	private Rate_Limiter $rate_limiter;

	/**
	 * Most recent public endpoint rate-limit state.
	 *
	 * @var array<string, mixed>|null
	 */
	private ?array $last_public_rate_limit = null;

	/**
	 * Request object ID of most recent public health check (prevents double IP counting in rest_send_allow_header).
	 */
	private ?int $last_public_request_id = null;

	/**
	 * Result of the primary health rate-limit check for the current request object.
	 *
	 * @var true|\WP_Error|null
	 */
	private $last_public_auth_result = null;

	/**
	 * Constructor.
	 *
	 * @param Auth_Middleware    $auth         Authentication middleware.
	 * @param API_Log_Repository $logs         API log repository.
	 * @param Rate_Limiter       $rate_limiter Rate limiter service.
	 */
	public function __construct( Auth_Middleware $auth, API_Log_Repository $logs, Rate_Limiter $rate_limiter ) {
		$this->auth         = $auth;
		$this->logs         = $logs;
		$this->rate_limiter = $rate_limiter;
	}

	/**
	 * Register bdls/v1 foundation and metadata REST routes.
	 *
	 * @return void
	 */
	public function register_routes(): void {
		if ( ! function_exists( 'register_rest_route' ) ) {
			return;
		}

		register_rest_route(
			Config::REST_NAMESPACE,
			'/health',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_health' ),
				'permission_callback' => array( $this, 'health_permission_check' ),
			)
		);

		register_rest_route(
			Config::REST_NAMESPACE,
			'/languages',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_languages' ),
				'permission_callback' => $this->auth->permission_callback( array( 'languages:read' ) ),
			)
		);

		register_rest_route(
			Config::REST_NAMESPACE,
			'/categories',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_categories' ),
				'permission_callback' => $this->auth->permission_callback( array( 'categories:read' ) ),
				'args'                => $this->get_taxonomy_query_args(),
			)
		);

		register_rest_route(
			Config::REST_NAMESPACE,
			'/tags',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_tags' ),
				'permission_callback' => $this->auth->permission_callback( array( 'tags:read' ) ),
				'args'                => $this->get_taxonomy_query_args(),
			)
		);
	}

	/**
	 * Public permission check for GET /health enforcing per-IP rate limiting.
	 *
	 * @param \WP_REST_Request $request Incoming REST request.
	 * @return true|\WP_Error
	 */
	public function health_permission_check( \WP_REST_Request $request ) {
		$request_obj_id = spl_object_id( $request );
		if (
			function_exists( 'doing_filter' )
			&& doing_filter( 'rest_post_dispatch' )
			&& $this->last_public_request_id === $request_obj_id
		) {
			return null !== $this->last_public_auth_result ? $this->last_public_auth_result : true;
		}

		$this->last_public_rate_limit  = null;
		$this->last_public_request_id  = $request_obj_id;
		$this->last_public_auth_result = null;

		$state = $this->rate_limiter->check_ip( $this->auth->get_client_ip() );
		if ( is_wp_error( $state ) ) {
			$this->log_outcome( $request, null, 'rate_limited', 429 );
			$this->last_public_auth_result = $state;
			return $state;
		}

		$this->last_public_rate_limit  = $state;
		$this->last_public_auth_result = true;
		return true;
	}

	/**
	 * Serve GET /bdls/v1/health with minimal non-sensitive service status only.
	 *
	 * @param \WP_REST_Request $request Incoming REST request.
	 * @return \WP_REST_Response
	 */
	public function get_health( \WP_REST_Request $request ): \WP_REST_Response {
		$headers = null !== $this->last_public_rate_limit
			? Rate_Limiter::to_headers( $this->last_public_rate_limit )
			: array();

		$data = array(
			'status'    => 'ok',
			'service'   => 'bdlocalshop-publishing-api',
			'version'   => defined( 'BDLS_PUBLISHING_API_VERSION' ) ? BDLS_PUBLISHING_API_VERSION : '0.1.0',
			'timezone'  => Config::TIMEZONE,
			'timestamp' => gmdate( 'c' ),
		);

		$this->log_outcome( $request, null, 'success', 200 );

		return API_Response::success( $data, 'BDLocalShop Publishing API is healthy.', 200, $headers );
	}

	/**
	 * Serve GET /bdls/v1/languages.
	 *
	 * @param \WP_REST_Request $request Incoming REST request.
	 * @return \WP_REST_Response
	 */
	public function get_languages( \WP_REST_Request $request ): \WP_REST_Response {
		if ( ! function_exists( 'bdls_core' ) ) {
			$error = Errors::make( 'bdls_core_unavailable', 'Core language service is unavailable.', 500 );
			$this->log_current_key_outcome( $request, 'error', 500 );
			return API_Response::error( $error );
		}

		$service         = bdls_core()->languages();
		$languages       = $service->get_supported_languages();
		$polylang_active = $service->is_polylang_active();
		$default_lang    = Config::DEFAULT_LANGUAGE;

		foreach ( $languages as $item ) {
			if ( ! empty( $item['is_default'] ) && isset( $item['code'] ) ) {
				$default_lang = (string) $item['code'];
				break;
			}
		}

		$this->log_current_key_outcome( $request, 'success', 200 );

		return API_Response::success(
			array(
				'default_language' => $default_lang,
				'polylang_active'  => $polylang_active,
				'languages'        => $languages,
			),
			'Supported languages retrieved.',
			200,
			$this->auth->get_rate_limit_headers()
		);
	}

	/**
	 * Serve GET /bdls/v1/categories.
	 *
	 * @param \WP_REST_Request $request Incoming REST request.
	 * @return \WP_REST_Response
	 */
	public function get_categories( \WP_REST_Request $request ): \WP_REST_Response {
		return $this->list_taxonomy_terms( $request, 'category', 'Categories retrieved.' );
	}

	/**
	 * Serve GET /bdls/v1/tags.
	 *
	 * @param \WP_REST_Request $request Incoming REST request.
	 * @return \WP_REST_Response
	 */
	public function get_tags( \WP_REST_Request $request ): \WP_REST_Response {
		return $this->list_taxonomy_terms( $request, 'post_tag', 'Tags retrieved.' );
	}

	/**
	 * Shared paginated taxonomy listing handler for categories and tags.
	 *
	 * @param \WP_REST_Request $request         Incoming REST request.
	 * @param string           $taxonomy        WordPress taxonomy slug.
	 * @param string           $success_message Response message on success.
	 * @return \WP_REST_Response
	 */
	private function list_taxonomy_terms( \WP_REST_Request $request, string $taxonomy, string $success_message ): \WP_REST_Response {
		$params = $this->validate_taxonomy_params( $request );
		if ( is_wp_error( $params ) ) {
			$data   = $params->get_error_data();
			$status = is_array( $data ) && isset( $data['status'] ) ? (int) $data['status'] : 422;
			$this->log_current_key_outcome( $request, 'validation_error', $status );
			return API_Response::error( $params );
		}

		$base_args = array(
			'taxonomy'   => $taxonomy,
			'hide_empty' => $params['hide_empty'],
			'orderby'    => 'name',
			'order'      => 'ASC',
		);

		if ( '' !== $params['search'] ) {
			$base_args['search'] = $params['search'];
		}

		$polylang_active = function_exists( 'bdls_core' ) && bdls_core()->languages()->is_polylang_active();
		if ( '' !== $params['language'] && $polylang_active ) {
			$base_args['lang'] = $params['language'];
		}

		$total_raw = function_exists( 'get_terms' ) ? get_terms( array_merge( $base_args, array( 'fields' => 'count' ) ) ) : 0;
		if ( is_wp_error( $total_raw ) ) {
			Logger::error(
				'Failed counting taxonomy terms for REST API.',
				array( 'taxonomy' => $taxonomy, 'error' => $total_raw->get_error_message() ),
				'bdls-publishing-api'
			);
			$this->log_current_key_outcome( $request, 'error', 500 );
			return API_Response::error( Errors::make( 'bdls_taxonomy_query_failed', 'Unable to query taxonomy terms.', 500 ) );
		}

		$total       = is_numeric( $total_raw ) ? (int) $total_raw : 0;
		$per_page    = $params['per_page'];
		$page        = $params['page'];
		$total_pages = $total > 0 ? (int) ceil( $total / $per_page ) : 0;

		$terms_raw = function_exists( 'get_terms' )
			? get_terms(
				array_merge(
					$base_args,
					array(
						'number' => $per_page,
						'offset' => ( $page - 1 ) * $per_page,
					)
				)
			)
			: array();

		if ( is_wp_error( $terms_raw ) ) {
			Logger::error(
				'Failed retrieving taxonomy terms for REST API.',
				array( 'taxonomy' => $taxonomy, 'error' => $terms_raw->get_error_message() ),
				'bdls-publishing-api'
			);
			$this->log_current_key_outcome( $request, 'error', 500 );
			return API_Response::error( Errors::make( 'bdls_taxonomy_query_failed', 'Unable to retrieve taxonomy terms.', 500 ) );
		}

		$items = array();
		if ( is_array( $terms_raw ) ) {
			foreach ( $terms_raw as $term ) {
				if ( ! is_object( $term ) ) {
					continue;
				}
				$items[] = $this->format_term( $term );
			}
		}

		$this->log_current_key_outcome( $request, 'success', 200 );

		return API_Response::success(
			array(
				'items'      => $items,
				'pagination' => array(
					'page'        => $page,
					'per_page'    => $per_page,
					'total'       => $total,
					'total_pages' => $total_pages,
				),
				'filters'    => array(
					'language'   => '' !== $params['language'] ? $params['language'] : null,
					'search'     => '' !== $params['search'] ? $params['search'] : null,
					'hide_empty' => $params['hide_empty'],
				),
			),
			$success_message,
			200,
			$this->auth->get_rate_limit_headers()
		);
	}

	/**
	 * Validate query arguments shared by /categories and /tags.
	 *
	 * @param \WP_REST_Request $request Incoming REST request.
	 * @return array{page: int, per_page: int, hide_empty: bool, search: string, language: string}|\WP_Error
	 */
	private function validate_taxonomy_params( \WP_REST_Request $request ) {
		$raw_page     = $request->get_param( 'page' );
		$raw_per_page = $request->get_param( 'per_page' );
		$raw_hide     = $request->get_param( 'hide_empty' );
		$raw_search   = $request->get_param( 'search' );
		$raw_language = $request->get_param( 'language' );

		$page = 1;
		if ( null !== $raw_page && '' !== $raw_page ) {
			if ( false === filter_var( $raw_page, FILTER_VALIDATE_INT ) || (int) $raw_page < 1 ) {
				return Errors::make(
					'bdls_invalid_pagination',
					'The page parameter must be an integer greater than or equal to 1.',
					422,
					array( 'field' => 'page' )
				);
			}
			$page = (int) $raw_page;
		}

		$per_page = 20;
		if ( null !== $raw_per_page && '' !== $raw_per_page ) {
			if ( false === filter_var( $raw_per_page, FILTER_VALIDATE_INT ) || (int) $raw_per_page < 1 || (int) $raw_per_page > 100 ) {
				return Errors::make(
					'bdls_invalid_pagination',
					'The per_page parameter must be an integer between 1 and 100.',
					422,
					array( 'field' => 'per_page' )
				);
			}
			$per_page = (int) $raw_per_page;
		}

		$hide_empty = false;
		if ( null !== $raw_hide && '' !== $raw_hide ) {
			$parsed_bool = is_bool( $raw_hide )
				? $raw_hide
				: filter_var( $raw_hide, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE );
			if ( null === $parsed_bool ) {
				return Errors::make(
					'bdls_invalid_parameter',
					'The hide_empty parameter must be a boolean value.',
					422,
					array( 'field' => 'hide_empty' )
				);
			}
			$hide_empty = $parsed_bool;
		}

		$search = is_string( $raw_search ) ? trim( sanitize_text_field( $raw_search ) ) : '';

		$language = '';
		if ( is_string( $raw_language ) && '' !== trim( $raw_language ) ) {
			if ( function_exists( 'bdls_core' ) ) {
				$validated = bdls_core()->languages()->validate_language( $raw_language );
				if ( is_wp_error( $validated ) ) {
					return $validated;
				}
				$language = $validated;
			} else {
				$slug = strtolower( trim( sanitize_key( $raw_language ) ) );
				if ( ! in_array( $slug, Config::SUPPORTED_LANGUAGES, true ) ) {
					return Errors::make(
						'bdls_invalid_language',
						sprintf( 'Unsupported language "%s". Allowed values: bn, en.', $raw_language ),
						422
					);
				}
				$language = $slug;
			}
		}

		return array(
			'page'       => $page,
			'per_page'   => $per_page,
			'hide_empty' => $hide_empty,
			'search'     => $search,
			'language'   => $language,
		);
	}

	/**
	 * Format a single WordPress term object into a public REST DTO.
	 *
	 * @param object $term Term object.
	 * @return array<string, mixed>
	 */
	private function format_term( object $term ): array {
		$term_id   = (int) ( $term->term_id ?? 0 );
		$term_lang = null;

		if ( $term_id > 0 && function_exists( 'pll_get_term_language' ) ) {
			$pll_lang = pll_get_term_language( $term_id, 'slug' );
			if ( is_string( $pll_lang ) && '' !== $pll_lang ) {
				$term_lang = $pll_lang;
			}
		}

		return array(
			'id'          => $term_id,
			'name'        => (string) ( $term->name ?? '' ),
			'slug'        => (string) ( $term->slug ?? '' ),
			'description' => (string) ( $term->description ?? '' ),
			'parent'      => (int) ( $term->parent ?? 0 ),
			'count'       => (int) ( $term->count ?? 0 ),
			'language'    => $term_lang,
		);
	}

	/**
	 * Return schema metadata for taxonomy collection query parameters.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	private function get_taxonomy_query_args(): array {
		return array(
			'page'       => array(
				'description'       => 'Page number (1-indexed).',
				'type'              => 'integer',
				'default'           => 1,
				'validate_callback' => static fn() => true,
				'sanitize_callback' => static fn( $value ) => is_scalar( $value ) ? trim( (string) $value ) : $value,
			),
			'per_page'   => array(
				'description'       => 'Number of items per page (1-100).',
				'type'              => 'integer',
				'default'           => 20,
				'validate_callback' => static fn() => true,
				'sanitize_callback' => static fn( $value ) => is_scalar( $value ) ? trim( (string) $value ) : $value,
			),
			'hide_empty' => array(
				'description'       => 'Whether to hide terms with zero published posts.',
				'type'              => 'boolean',
				'default'           => false,
				'validate_callback' => static fn() => true,
			),
			'search'     => array(
				'description'       => 'Search term names and slugs.',
				'type'              => 'string',
				'sanitize_callback' => 'sanitize_text_field',
			),
			'language'   => array(
				'description'       => 'Optional language filter (bn or en).',
				'type'              => 'string',
				'sanitize_callback' => 'sanitize_text_field',
			),
		);
	}

	/**
	 * Log an outcome tied to the currently authenticated API key.
	 *
	 * @param \WP_REST_Request $request        REST request.
	 * @param string           $request_status Outcome slug.
	 * @param int              $response_code  HTTP status code.
	 * @return void
	 */
	private function log_current_key_outcome( \WP_REST_Request $request, string $request_status, int $response_code ): void {
		$key    = $this->auth->get_current_key();
		$key_id = is_array( $key ) && isset( $key['id'] ) ? (int) $key['id'] : null;
		$this->log_outcome( $request, $key_id, $request_status, $response_code );
	}

	/**
	 * Record an API request outcome into {prefix}bdls_api_logs.
	 *
	 * @param \WP_REST_Request $request        REST request.
	 * @param int|null         $api_key_id     Authenticated API key ID or null.
	 * @param string           $request_status Outcome slug.
	 * @param int              $response_code  HTTP status code.
	 * @return void
	 */
	private function log_outcome( \WP_REST_Request $request, ?int $api_key_id, string $request_status, int $response_code ): void {
		$this->logs->record_request(
			$request,
			$api_key_id,
			$request_status,
			$response_code,
			$this->auth->get_client_ip()
		);
	}
}
