<?php
/**
 * Secure Idempotency-Key store for POST /articles retries.
 *
 * @package BDLS_Publishing_API
 */

namespace BDLS\PublishingAPI;

use BDLS\Core\Config;
use BDLS\Core\Errors;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Persists scoped, SHA-256 hashed idempotency records with configurable retention and concurrency locks.
 */
final class Idempotency_Store {

	private const HEADER_NAME         = 'Idempotency-Key';
	private const DEFAULT_TTL_SECONDS = 86400; // 24 hours.
	private const MIN_RETENTION_HOURS = 1;
	private const MAX_RETENTION_HOURS = 168;   // 7 days.
	private const LOCK_TTL_SECONDS    = 30;
	private const MAX_KEY_LENGTH      = 128;

	/**
	 * Extract and validate the optional Idempotency-Key HTTP header.
	 *
	 * @param \WP_REST_Request $request Incoming REST request.
	 * @return string|null|\WP_Error Validated key string, null when absent, or WP_Error when malformed.
	 */
	public function extract_key( \WP_REST_Request $request ) {
		$raw = $request->get_header( self::HEADER_NAME );
		if ( null === $raw ) {
			$raw = $request->get_header( strtolower( self::HEADER_NAME ) );
		}
		if ( null === $raw && isset( $_SERVER['HTTP_IDEMPOTENCY_KEY'] ) && is_string( $_SERVER['HTTP_IDEMPOTENCY_KEY'] ) ) {
			$raw = $_SERVER['HTTP_IDEMPOTENCY_KEY'];
		}

		if ( null === $raw ) {
			return null;
		}

		$trimmed = trim( (string) $raw );
		if ( '' === $trimmed || strlen( $trimmed ) > self::MAX_KEY_LENGTH || ! preg_match( '/^[A-Za-z0-9._:-]+$/', $trimmed ) ) {
			return Errors::make(
				'bdls_invalid_idempotency_key',
				'Idempotency-Key header must be 1-128 characters using letters, digits, ".", "_", ":", or "-".',
				422,
				array( 'field' => 'Idempotency-Key' )
			);
		}

		return $trimmed;
	}

	/**
	 * Return the active idempotency retention period in seconds (1-168 hours, default 24 hours).
	 *
	 * @return int
	 */
	public function get_retention_seconds(): int {
		$hours = 24;
		if ( function_exists( 'get_option' ) && class_exists( '\\BDLS\\Core\\Config' ) ) {
			$defaults = Config::get_default_settings();
			$settings = get_option( Config::OPTION_SETTINGS, $defaults );
			if ( is_array( $settings ) && isset( $settings['idempotency_retention_hours'] ) ) {
				$hours = max(
					self::MIN_RETENTION_HOURS,
					min( self::MAX_RETENTION_HOURS, (int) $settings['idempotency_retention_hours'] )
				);
			}
		}

		return $hours * 3600;
	}

	/**
	 * Compute a deterministic SHA-256 digest of a normalized request payload.
	 *
	 * @param array<string, mixed> $payload Normalized article creation payload.
	 * @return string
	 */
	public function hash_payload( array $payload ): string {
		$normalized = $this->normalize_for_hash( $payload );
		$encoded    = function_exists( 'wp_json_encode' ) ? wp_json_encode( $normalized ) : json_encode( $normalized );
		return hash( 'sha256', (string) $encoded );
	}

	/**
	 * Retrieve a non-expired idempotency record scoped to key owner, HTTP method, and route.
	 *
	 * @param int    $api_key_id Authenticated API key ID.
	 * @param string $method     HTTP method.
	 * @param string $route      REST route path.
	 * @param string $idem_key   Validated Idempotency-Key value.
	 * @return array{request_hash: string, post_id: int, created_at: string, expires_at: int}|null
	 */
	public function lookup( int $api_key_id, string $method, string $route, string $idem_key ): ?array {
		if ( ! function_exists( 'get_transient' ) ) {
			return null;
		}

		$storage_key = $this->build_transient_key( $api_key_id, $method, $route, $idem_key );
		$record      = get_transient( $storage_key );
		if ( ! is_array( $record ) || empty( $record['request_hash'] ) || empty( $record['post_id'] ) ) {
			return null;
		}

		$expires_at = isset( $record['expires_at'] ) ? (int) $record['expires_at'] : 0;
		if ( $expires_at > 0 && time() >= $expires_at ) {
			if ( function_exists( 'delete_transient' ) ) {
				delete_transient( $storage_key );
			}
			return null;
		}

		return array(
			'request_hash' => (string) $record['request_hash'],
			'post_id'      => (int) $record['post_id'],
			'created_at'   => (string) ( $record['created_at'] ?? '' ),
			'expires_at'   => $expires_at,
		);
	}

	/**
	 * Acquire a short-lived concurrency lock for an in-flight idempotent request.
	 *
	 * @param int    $api_key_id Authenticated API key ID.
	 * @param string $method     HTTP method.
	 * @param string $route      REST route path.
	 * @param string $idem_key   Validated Idempotency-Key value.
	 * @return bool True if acquired, false if another request with this key is currently in progress.
	 */
	public function acquire_lock( int $api_key_id, string $method, string $route, string $idem_key ): bool {
		if ( ! function_exists( 'get_transient' ) || ! function_exists( 'set_transient' ) ) {
			return true;
		}

		$lock_key = $this->build_lock_key( $api_key_id, $method, $route, $idem_key );
		if ( false !== get_transient( $lock_key ) ) {
			return false;
		}

		return (bool) set_transient( $lock_key, time(), self::LOCK_TTL_SECONDS );
	}

	/**
	 * Release the in-flight concurrency lock for an idempotent request.
	 *
	 * @param int    $api_key_id Authenticated API key ID.
	 * @param string $method     HTTP method.
	 * @param string $route      REST route path.
	 * @param string $idem_key   Validated Idempotency-Key value.
	 * @return void
	 */
	public function release_lock( int $api_key_id, string $method, string $route, string $idem_key ): void {
		if ( function_exists( 'delete_transient' ) ) {
			delete_transient( $this->build_lock_key( $api_key_id, $method, $route, $idem_key ) );
		}
	}

	/**
	 * Persist a new idempotency record for the configured retention window (default 24h).
	 *
	 * @param int    $api_key_id   Authenticated API key ID.
	 * @param string $method       HTTP method.
	 * @param string $route        REST route path.
	 * @param string $idem_key     Validated Idempotency-Key value.
	 * @param string $request_hash SHA-256 request payload digest.
	 * @param int    $post_id      Created WordPress post ID.
	 * @return bool
	 */
	public function save( int $api_key_id, string $method, string $route, string $idem_key, string $request_hash, int $post_id ): bool {
		if ( ! function_exists( 'set_transient' ) || $post_id <= 0 ) {
			return false;
		}

		$ttl = $this->get_retention_seconds();
		if ( $ttl <= 0 ) {
			$ttl = self::DEFAULT_TTL_SECONDS;
		}

		return (bool) set_transient(
			$this->build_transient_key( $api_key_id, $method, $route, $idem_key ),
			array(
				'request_hash' => $request_hash,
				'post_id'      => $post_id,
				'created_at'   => gmdate( 'c' ),
				'expires_at'   => time() + $ttl,
			),
			$ttl
		);
	}

	/**
	 * Purge expired database-backed idempotency transients safely.
	 *
	 * @return int Number of expired transient entries removed.
	 */
	public function purge_expired(): int {
		global $wpdb;

		if ( ! isset( $wpdb ) || ! is_object( $wpdb ) || ! isset( $wpdb->options ) || ! method_exists( $wpdb, 'get_col' ) ) {
			return 0;
		}

		$now          = time();
		$timeout_like = $wpdb->esc_like( '_transient_timeout_bdls_idem_' ) . '%';
		$expired_keys = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s AND CAST(option_value AS UNSIGNED) < %d",
				$timeout_like,
				$now
			)
		);

		if ( ! is_array( $expired_keys ) || empty( $expired_keys ) ) {
			return 0;
		}

		$purged = 0;
		foreach ( $expired_keys as $timeout_option ) {
			$transient_name = substr( (string) $timeout_option, strlen( '_transient_timeout_' ) );
			if ( '' !== $transient_name && function_exists( 'delete_transient' ) && delete_transient( $transient_name ) ) {
				++$purged;
			}
		}

		return $purged;
	}

	/**
	 * Build a compact fixed-length transient name using a salted scope digest.
	 *
	 * @param int    $api_key_id Authenticated API key ID.
	 * @param string $method     HTTP method.
	 * @param string $route      REST route path.
	 * @param string $idem_key   Validated Idempotency-Key value.
	 * @return string
	 */
	private function build_transient_key( int $api_key_id, string $method, string $route, string $idem_key ): string {
		$digest = hash( 'sha256', $api_key_id . '|' . strtoupper( $method ) . '|' . $route . '|' . $idem_key );
		return 'bdls_idem_' . substr( $digest, 0, 40 );
	}

	/**
	 * Build a fixed-length lock transient key for concurrent duplicate protection.
	 *
	 * @param int    $api_key_id Authenticated API key ID.
	 * @param string $method     HTTP method.
	 * @param string $route      REST route path.
	 * @param string $idem_key   Validated Idempotency-Key value.
	 * @return string
	 */
	private function build_lock_key( int $api_key_id, string $method, string $route, string $idem_key ): string {
		$digest = hash( 'sha256', 'lock|' . $api_key_id . '|' . strtoupper( $method ) . '|' . $route . '|' . $idem_key );
		return 'bdls_idlk_' . substr( $digest, 0, 40 );
	}

	/**
	 * Sort associative keys recursively for deterministic hashing while keeping list order intact.
	 *
	 * @param mixed $value Input data.
	 * @return mixed
	 */
	private function normalize_for_hash( $value ) {
		if ( ! is_array( $value ) ) {
			return $value;
		}

		$is_list = array_keys( $value ) === range( 0, count( $value ) - 1 );
		if ( ! $is_list ) {
			ksort( $value );
		}

		foreach ( $value as $k => $v ) {
			$value[ $k ] = $this->normalize_for_hash( $v );
		}

		return $value;
	}
}
