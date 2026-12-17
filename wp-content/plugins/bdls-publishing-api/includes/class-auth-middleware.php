<?php
/**
 * Reusable REST API key authentication and permission enforcement middleware.
 *
 * @package BDLS_Publishing_API
 */

namespace BDLS\PublishingAPI;

use BDLS\Core\Config;
use BDLS\Core\Errors;
use BDLS\Core\Logger;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Authenticates X-BDLS-API-Key requests, resolves key owner, enforces scopes, and updates last-used.
 */
final class Auth_Middleware {

	private API_Key_Repository $keys;
	private API_Log_Repository $logs;
	private ?Rate_Limiter $rate_limiter;

	/**
	 * Most recently authenticated API key record for the current request.
	 *
	 * @var array<string, mixed>|null
	 */
	private ?array $current_key = null;

	/**
	 * Most recent per-key rate-limit state for the authenticated request.
	 *
	 * @var array<string, mixed>|null
	 */
	private ?array $last_rate_limit = null;

	/**
	 * Object ID of the most recently authorized WP_REST_Request (prevents duplicate counting in rest_send_allow_header).
	 */
	private ?int $last_request_object_id = null;

	/**
	 * Result of the primary auth pass for the current request object.
	 *
	 * @var true|\WP_Error|null
	 */
	private $last_auth_result = null;

	/**
	 * Constructor.
	 *
	 * @param API_Key_Repository $keys         API key repository.
	 * @param API_Log_Repository $logs         API log repository.
	 * @param Rate_Limiter|null  $rate_limiter Optional rate limiter instance.
	 */
	public function __construct( API_Key_Repository $keys, API_Log_Repository $logs, ?Rate_Limiter $rate_limiter = null ) {
		$this->keys         = $keys;
		$this->logs         = $logs;
		$this->rate_limiter = $rate_limiter ?? ( class_exists( __NAMESPACE__ . '\\Rate_Limiter' ) ? new Rate_Limiter() : null );
	}

	/**
	 * Build a WordPress REST `permission_callback` enforcing authentication and required scopes.
	 *
	 * @param string[] $required_scopes Scopes required for the route (empty = valid key only).
	 * @return callable
	 */
	public function permission_callback( array $required_scopes = array() ): callable {
		return function ( \WP_REST_Request $request ) use ( $required_scopes ) {
			return $this->authorize( $request, $required_scopes );
		};
	}

	/**
	 * Authenticate an incoming REST request and enforce optional permission scopes.
	 *
	 * @param \WP_REST_Request $request         Incoming REST request.
	 * @param string[]         $required_scopes Required scopes for the endpoint.
	 * @return true|\WP_Error True when authorized, standardized WP_Error otherwise.
	 */
	public function authorize( \WP_REST_Request $request, array $required_scopes = array() ) {
		$request_obj_id = spl_object_id( $request );
		if (
			function_exists( 'doing_filter' )
			&& doing_filter( 'rest_post_dispatch' )
			&& $this->last_request_object_id === $request_obj_id
		) {
			if ( null === $this->current_key ) {
				return is_wp_error( $this->last_auth_result )
					? $this->last_auth_result
					: Errors::make( 'bdls_unauthorized', 'Authentication required.', 401 );
			}

			foreach ( $required_scopes as $scope ) {
				if ( ! $this->key_has_scope( $this->current_key, (string) $scope ) ) {
					return Errors::make(
						'bdls_insufficient_permissions',
						sprintf( 'API key lacks required permission: %s.', $scope ),
						403
					);
				}
			}

			return true;
		}

		$this->current_key            = null;
		$this->last_rate_limit        = null;
		$this->last_request_object_id = $request_obj_id;
		$this->last_auth_result       = null;

		$client_ip = $this->get_client_ip();
		$fail_lock = $this->check_auth_failure_lockout( $client_ip );
		if ( is_wp_error( $fail_lock ) ) {
			$this->last_auth_result = $fail_lock;
			return $fail_lock;
		}

		$https_check = $this->enforce_https_in_production();
		if ( is_wp_error( $https_check ) ) {
			$this->log_auth_failure( $request, null, 'auth_failed', 403 );
			$this->last_auth_result = $https_check;
			return $https_check;
		}

		$query_check = $this->reject_query_credentials( $request );
		if ( is_wp_error( $query_check ) ) {
			$this->record_auth_failure_attempt( $client_ip );
			$this->log_auth_failure( $request, null, 'auth_failed', 401 );
			$this->last_auth_result = $query_check;
			return $query_check;
		}

		$raw_key = $this->extract_api_key( $request );
		if ( '' === $raw_key ) {
			$this->record_auth_failure_attempt( $client_ip );
			$this->log_auth_failure( $request, null, 'auth_failed', 401 );
			$this->last_auth_result = Errors::make(
				'bdls_missing_api_key',
				sprintf( 'Missing %s authentication header.', Config::API_KEY_HEADER ),
				401
			);
			return $this->last_auth_result;
		}

		$key = $this->keys->find_by_raw_key( $raw_key );
		if ( null === $key ) {
			$this->record_auth_failure_attempt( $client_ip );
			$this->log_auth_failure( $request, null, 'auth_failed', 401 );
			$this->last_auth_result = Errors::make( 'bdls_invalid_api_key', 'Invalid API key.', 401 );
			return $this->last_auth_result;
		}

		$key_id = (int) $key['id'];

		if ( 'revoked' === $key['status'] ) {
			$this->record_auth_failure_attempt( $client_ip );
			$this->log_auth_failure( $request, $key_id, 'auth_failed', 401 );
			$this->last_auth_result = Errors::make( 'bdls_revoked_api_key', 'This API key has been revoked.', 401 );
			return $this->last_auth_result;
		}

		if ( 'expired' === $key['status'] ) {
			$this->record_auth_failure_attempt( $client_ip );
			$this->log_auth_failure( $request, $key_id, 'auth_failed', 401 );
			$this->last_auth_result = Errors::make( 'bdls_expired_api_key', 'This API key has expired.', 401 );
			return $this->last_auth_result;
		}

		$owner_id = (int) ( $key['created_by'] ?? 0 );
		if ( ! $this->is_valid_owner( $owner_id ) ) {
			$this->record_auth_failure_attempt( $client_ip );
			$this->log_auth_failure( $request, $key_id, 'auth_failed', 401 );
			$this->last_auth_result = Errors::make( 'bdls_invalid_key_owner', 'The WordPress user associated with this API key is unavailable.', 401 );
			return $this->last_auth_result;
		}

		foreach ( $required_scopes as $scope ) {
			if ( ! $this->key_has_scope( $key, (string) $scope ) ) {
				$this->log_auth_failure( $request, $key_id, 'forbidden', 403 );
				$this->last_auth_result = Errors::make(
					'bdls_insufficient_permissions',
					sprintf( 'API key lacks required permission: %s.', $scope ),
					403
				);
				return $this->last_auth_result;
			}
		}

		if ( null !== $this->rate_limiter ) {
			$rate_state = $this->rate_limiter->check_key( $key_id );
			if ( is_wp_error( $rate_state ) ) {
				$this->log_auth_failure( $request, $key_id, 'rate_limited', 429 );
				$this->last_auth_result = $rate_state;
				return $rate_state;
			}
			$this->last_rate_limit = $rate_state;
		}

		$this->keys->touch_last_used( $key_id );
		$this->current_key      = $key;
		$this->last_auth_result = true;

		if ( function_exists( 'wp_set_current_user' ) && $owner_id > 0 ) {
			wp_set_current_user( $owner_id );
		}

		return true;
	}

	/**
	 * Check whether the currently authenticated API key holds a specific scope.
	 *
	 * @param string $scope Permission scope (e.g. 'articles:publish').
	 * @return bool
	 */
	public function has_permission( string $scope ): bool {
		if ( null === $this->current_key ) {
			return false;
		}
		return $this->key_has_scope( $this->current_key, $scope );
	}

	/**
	 * Return the currently authenticated API key record (never includes raw key or hash).
	 *
	 * @return array<string, mixed>|null
	 */
	public function get_current_key(): ?array {
		return $this->current_key;
	}

	/**
	 * Return the WordPress user ID that owns the authenticated API key.
	 *
	 * @return int
	 */
	public function get_current_owner_id(): int {
		return null !== $this->current_key ? (int) ( $this->current_key['created_by'] ?? 0 ) : 0;
	}

	/**
	 * Reset in-memory authentication state (useful between tests or subrequests).
	 *
	 * @return void
	 */
	public function reset(): void {
		$this->current_key            = null;
		$this->last_rate_limit        = null;
		$this->last_request_object_id = null;
		$this->last_auth_result       = null;
	}

	/**
	 * Return HTTP rate-limit headers for the most recently authorized request.
	 *
	 * @return array<string, string>
	 */
	public function get_rate_limit_headers(): array {
		if ( null === $this->last_rate_limit ) {
			return array();
		}
		return Rate_Limiter::to_headers( $this->last_rate_limit );
	}

	/**
	 * Extract X-BDLS-API-Key header cleanly.
	 *
	 * @param \WP_REST_Request $request REST request.
	 * @return string
	 */
	public function extract_api_key( \WP_REST_Request $request ): string {
		$header = $request->get_header( Config::API_KEY_HEADER );
		if ( is_string( $header ) && '' !== trim( $header ) ) {
			return trim( $header );
		}

		$lower_header = $request->get_header( strtolower( Config::API_KEY_HEADER ) );
		if ( is_string( $lower_header ) && '' !== trim( $lower_header ) ) {
			return trim( $lower_header );
		}

		if ( isset( $_SERVER['HTTP_X_BDLS_API_KEY'] ) && is_string( $_SERVER['HTTP_X_BDLS_API_KEY'] ) ) {
			return trim( $_SERVER['HTTP_X_BDLS_API_KEY'] );
		}

		return '';
	}

	/**
	 * Extract and validate client IP address from request server variables.
	 *
	 * @return string
	 */
	public function get_client_ip(): string {
		$remote = isset( $_SERVER['REMOTE_ADDR'] ) && is_string( $_SERVER['REMOTE_ADDR'] )
			? trim( $_SERVER['REMOTE_ADDR'] )
			: '';

		return filter_var( $remote, FILTER_VALIDATE_IP ) ? $remote : '';
	}

	/**
	 * Require HTTPS in production environments.
	 *
	 * @return true|\WP_Error
	 */
	private function enforce_https_in_production() {
		$env = function_exists( 'wp_get_environment_type' ) ? wp_get_environment_type() : 'production';
		if ( 'production' !== $env ) {
			return true;
		}

		$is_https      = function_exists( 'is_ssl' ) && is_ssl();
		$trust_forward = function_exists( 'apply_filters' ) && (bool) apply_filters( 'bdls_trust_forwarded_proto', false );
		if ( ! $is_https && $trust_forward && isset( $_SERVER['HTTP_X_FORWARDED_PROTO'] ) && 'https' === strtolower( (string) $_SERVER['HTTP_X_FORWARDED_PROTO'] ) ) {
			$is_https = true;
		}

		if ( ! $is_https ) {
			return Errors::make(
				'bdls_https_required',
				'HTTPS is required for API requests in production.',
				403
			);
		}

		return true;
	}

	/**
	 * Block an IP temporarily if repeated failed authentication attempts exceed 30 per minute.
	 *
	 * @param string $ip Client IP address.
	 * @return true|\WP_Error
	 */
	private function check_auth_failure_lockout( string $ip ) {
		if ( ! function_exists( 'get_transient' ) || null === $this->rate_limiter ) {
			return true;
		}

		$key    = 'bdls_rl_fail_' . md5( '' !== $ip ? $ip : 'unknown' );
		$record = get_transient( $key );
		$now    = time();

		if ( is_array( $record ) && isset( $record['count'], $record['reset'] ) && (int) $record['reset'] > $now && (int) $record['count'] >= 30 ) {
			return Errors::make(
				'bdls_rate_limit_exceeded',
				'Too many failed authentication attempts. Please retry later.',
				429,
				array(
					'limit'       => 30,
					'retry_after' => max( 1, (int) $record['reset'] - $now ),
				)
			);
		}

		return true;
	}

	/**
	 * Increment per-IP failed authentication counter for brute-force protection.
	 *
	 * @param string $ip Client IP address.
	 * @return void
	 */
	private function record_auth_failure_attempt( string $ip ): void {
		if ( ! function_exists( 'get_transient' ) || ! function_exists( 'set_transient' ) || null === $this->rate_limiter ) {
			return;
		}

		$key    = 'bdls_rl_fail_' . md5( '' !== $ip ? $ip : 'unknown' );
		$now    = time();
		$record = get_transient( $key );

		if ( ! is_array( $record ) || ! isset( $record['count'], $record['reset'] ) || (int) $record['reset'] <= $now ) {
			$record = array(
				'count' => 0,
				'reset' => $now + 60,
			);
		}

		$record['count'] = (int) $record['count'] + 1;
		set_transient( $key, $record, max( 1, (int) $record['reset'] - $now ) );
	}

	/**
	 * Reject requests attempting to transmit API keys in URL query parameters.
	 *
	 * @param \WP_REST_Request $request REST request.
	 * @return true|\WP_Error
	 */
	private function reject_query_credentials( \WP_REST_Request $request ) {
		$query_params = method_exists( $request, 'get_query_params' ) ? $request->get_query_params() : array();
		if ( ! is_array( $query_params ) ) {
			return true;
		}

		foreach ( array( 'api_key', 'bdls_api_key', 'x_bdls_api_key', 'X-BDLS-API-Key' ) as $forbidden_param ) {
			if ( array_key_exists( $forbidden_param, $query_params ) ) {
				return Errors::make(
					'bdls_insecure_credential_transport',
					sprintf( 'API keys must be sent in the %s request header, never in URL query parameters.', Config::API_KEY_HEADER ),
					401
				);
			}
		}

		return true;
	}

	/**
	 * Verify that the API key's owner exists in WordPress.
	 *
	 * @param int $owner_id WordPress user ID.
	 * @return bool
	 */
	private function is_valid_owner( int $owner_id ): bool {
		if ( $owner_id <= 0 ) {
			return false;
		}

		if ( function_exists( 'get_userdata' ) ) {
			$user = get_userdata( $owner_id );
			return false !== $user && is_object( $user );
		}

		return true;
	}

	/**
	 * Check whether a key record contains a given permission using constant-time comparison.
	 *
	 * @param array<string, mixed> $key   Key record.
	 * @param string               $scope Required permission scope.
	 * @return bool
	 */
	private function key_has_scope( array $key, string $scope ): bool {
		$granted = isset( $key['permissions'] ) && is_array( $key['permissions'] ) ? $key['permissions'] : array();
		foreach ( $granted as $item ) {
			if ( hash_equals( (string) $item, $scope ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Record an authentication or authorization failure in the API activity log.
	 *
	 * @param \WP_REST_Request $request        REST request.
	 * @param int|null         $api_key_id     Matched key ID or null.
	 * @param string           $request_status Status slug.
	 * @param int              $response_code  HTTP status code.
	 * @return void
	 */
	private function log_auth_failure( \WP_REST_Request $request, ?int $api_key_id, string $request_status, int $response_code ): void {
		$route  = method_exists( $request, 'get_route' ) ? (string) $request->get_route() : '/';
		$method = method_exists( $request, 'get_method' ) ? (string) $request->get_method() : 'GET';

		$this->logs->record(
			array(
				'api_key_id'     => $api_key_id,
				'endpoint'       => $route,
				'http_method'    => $method,
				'request_status' => $request_status,
				'response_code'  => $response_code,
				'post_id'        => null,
				'ip_address'     => $this->get_client_ip(),
			)
		);

		Logger::warning(
			'API authentication/authorization rejected.',
			array(
				'api_key_id'     => $api_key_id,
				'endpoint'       => $route,
				'http_method'    => $method,
				'request_status' => $request_status,
				'response_code'  => $response_code,
			),
			'bdls-publishing-api'
		);
	}
}
