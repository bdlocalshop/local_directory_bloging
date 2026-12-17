<?php
/**
 * Transient-backed sliding/fixed window rate limiter for REST endpoints.
 *
 * @package BDLS_Publishing_API
 */

namespace BDLS\PublishingAPI;

use BDLS\Core\Errors;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Enforces per-API-key and per-IP request rate limits cleanly.
 */
final class Rate_Limiter {

	private const DEFAULT_AUTH_LIMIT   = 60;
	private const DEFAULT_PUBLIC_LIMIT = 30;
	private const WINDOW_SECONDS       = 60;

	/**
	 * Check and increment the rate counter for a bucket key.
	 *
	 * @param string $bucket_id Unique identifier (e.g. 'key_5' or 'ip_127.0.0.1').
	 * @param int    $limit     Max requests allowed per window.
	 * @return array{allowed: bool, limit: int, remaining: int, reset: int}|\WP_Error
	 */
	public function check( string $bucket_id, int $limit = self::DEFAULT_AUTH_LIMIT ) {
		$transient_key = 'bdls_rl_' . md5( $bucket_id );
		$now           = time();
		$record        = function_exists( 'get_transient' ) ? get_transient( $transient_key ) : false;

		if ( ! is_array( $record ) || ! isset( $record['reset'], $record['count'] ) || (int) $record['reset'] <= $now ) {
			$record = array(
				'count' => 0,
				'reset' => $now + self::WINDOW_SECONDS,
			);
		}

		$record['count'] = (int) $record['count'] + 1;
		$ttl             = max( 1, (int) $record['reset'] - $now );

		if ( function_exists( 'set_transient' ) ) {
			set_transient( $transient_key, $record, $ttl );
		}

		$remaining = max( 0, $limit - $record['count'] );

		if ( $record['count'] > $limit ) {
			return Errors::make(
				'bdls_rate_limit_exceeded',
				'Rate limit exceeded. Please retry after the reset window.',
				429,
				array(
					'limit'       => $limit,
					'retry_after' => $ttl,
				)
			);
		}

		return array(
			'allowed'   => true,
			'limit'     => $limit,
			'remaining' => $remaining,
			'reset'     => (int) $record['reset'],
		);
	}

	/**
	 * Check rate limit for an authenticated key ID.
	 *
	 * @param int $api_key_id Authenticated API key ID.
	 * @return array<string, mixed>|\WP_Error
	 */
	public function check_key( int $api_key_id ) {
		return $this->check( 'key_' . $api_key_id, self::DEFAULT_AUTH_LIMIT );
	}

	/**
	 * Check rate limit for a public IP address.
	 *
	 * @param string $ip Client IP address.
	 * @return array<string, mixed>|\WP_Error
	 */
	public function check_ip( string $ip ) {
		$normalized = '' !== $ip ? $ip : 'unknown';
		return $this->check( 'ip_' . $normalized, self::DEFAULT_PUBLIC_LIMIT );
	}

	/**
	 * Build standard X-RateLimit-* HTTP response headers from a rate-limit check result.
	 *
	 * @param array<string, mixed> $state Rate limit check result array.
	 * @return array<string, string>
	 */
	public static function to_headers( array $state ): array {
		return array(
			'X-RateLimit-Limit'     => (string) (int) ( $state['limit'] ?? self::DEFAULT_AUTH_LIMIT ),
			'X-RateLimit-Remaining' => (string) (int) ( $state['remaining'] ?? 0 ),
			'X-RateLimit-Reset'     => (string) (int) ( $state['reset'] ?? time() ),
		);
	}

	/**
	 * Clear stored rate-limit state for a bucket ID (used in tests/admin maintenance).
	 *
	 * @param string $bucket_id Bucket key such as 'key_5' or 'ip_127.0.0.1'.
	 * @return void
	 */
	public function reset_bucket( string $bucket_id ): void {
		if ( function_exists( 'delete_transient' ) ) {
			delete_transient( 'bdls_rl_' . md5( $bucket_id ) );
		}
	}
}
