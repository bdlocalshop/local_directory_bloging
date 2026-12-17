<?php
/**
 * Repository for generating, hashing, storing, revoking, and querying API keys.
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
 * Manages {prefix}bdls_api_keys without ever persisting plaintext keys.
 */
final class API_Key_Repository {

	private const KEY_REGEX = '/^(bdls_(?:live|dev)_[0-9a-f]{12})_[0-9a-f]{48}$/';

	/**
	 * Generate a cryptographically random key, public prefix, and SHA-256 hash.
	 *
	 * @return array{raw_key: string, key_prefix: string, key_hash: string}
	 */
	public function generate_key_material(): array {
		$env       = ( function_exists( 'wp_get_environment_type' ) && 'production' === wp_get_environment_type() ) ? 'live' : 'dev';
		$public_id = bin2hex( random_bytes( 6 ) );
		$secret    = bin2hex( random_bytes( 24 ) );
		$prefix    = sprintf( 'bdls_%s_%s', $env, $public_id );
		$raw_key   = sprintf( '%s_%s', $prefix, $secret );

		return array(
			'raw_key'    => $raw_key,
			'key_prefix' => $prefix,
			'key_hash'   => hash( 'sha256', $raw_key ),
		);
	}

	/**
	 * Create and persist a new hashed API key.
	 *
	 * Returns the plaintext `raw_key` ONCE in the return payload; never saved or logged.
	 *
	 * @param string      $key_name    Client name.
	 * @param string[]    $permissions Granted scopes.
	 * @param string|null $expires_at  Optional expiration date/time (Asia/Dhaka local or ISO 8601).
	 * @param int         $created_by  WordPress user ID.
	 * @return array<string, mixed>|\WP_Error
	 */
	public function create( string $key_name, array $permissions, ?string $expires_at, int $created_by ) {
		global $wpdb;

		$clean_name = trim( sanitize_text_field( $key_name ) );
		if ( '' === $clean_name ) {
			return Errors::make( 'bdls_invalid_key_name', 'API client name is required.', 422 );
		}
		if ( function_exists( 'mb_substr' ) ) {
			$clean_name = mb_substr( $clean_name, 0, 120 );
		} else {
			$clean_name = substr( $clean_name, 0, 120 );
		}

		$clean_perms = API_Permissions::sanitize( $permissions );
		if ( empty( $clean_perms ) ) {
			return Errors::make( 'bdls_missing_permissions', 'Select at least one API permission scope.', 422 );
		}

		$expires_utc = null;
		if ( null !== $expires_at && '' !== trim( $expires_at ) ) {
			$parsed_utc = $this->parse_expiration_to_utc( $expires_at );
			if ( is_wp_error( $parsed_utc ) ) {
				return $parsed_utc;
			}
			$expires_utc = $parsed_utc;
		}

		$material   = $this->generate_key_material();
		$now_utc    = gmdate( 'Y-m-d H:i:s' );
		$table_name = Config::get_api_keys_table();

		$inserted = $wpdb->insert(
			$table_name,
			array(
				'key_name'    => $clean_name,
				'key_prefix'  => $material['key_prefix'],
				'key_hash'    => $material['key_hash'],
				'permissions' => wp_json_encode( $clean_perms ),
				'created_at'  => $now_utc,
				'expires_at'  => $expires_utc,
				'last_used_at'=> null,
				'revoked_at'  => null,
				'created_by'  => max( 0, $created_by ),
			),
			array( '%s', '%s', '%s', '%s', '%s', null === $expires_utc ? '%s' : '%s', '%s', '%s', '%d' )
		);

		if ( false === $inserted ) {
			Logger::error( 'Failed to insert API key record.', array( 'key_prefix' => $material['key_prefix'] ), 'bdls-publishing-api' );
			return Errors::make( 'bdls_api_key_create_failed', 'Failed to create API key.', 500 );
		}

		$key_id = (int) $wpdb->insert_id;

		Logger::info(
			'API key created.',
			array(
				'api_key_id' => $key_id,
				'key_prefix' => $material['key_prefix'],
				'created_by' => $created_by,
			),
			'bdls-publishing-api'
		);

		return array(
			'id'          => $key_id,
			'key_name'    => $clean_name,
			'key_prefix'  => $material['key_prefix'],
			'raw_key'     => $material['raw_key'],
			'permissions' => $clean_perms,
			'created_at'  => $now_utc,
			'expires_at'  => $expires_utc,
			'created_by'  => max( 0, $created_by ),
		);
	}

	/**
	 * List all API keys for administrative display (never selects `key_hash`).
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function list_all(): array {
		global $wpdb;

		$table = Config::get_api_keys_table();
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$rows = $wpdb->get_results(
			"SELECT id, key_name, key_prefix, permissions, created_at, expires_at, last_used_at, revoked_at, created_by FROM {$table} ORDER BY id DESC",
			ARRAY_A
		);

		if ( ! is_array( $rows ) ) {
			return array();
		}

		return array_map( array( $this, 'normalize_row' ), $rows );
	}

	/**
	 * Look up an API key row using a presented raw key, verified in constant time.
	 *
	 * @param string $raw_key Presented X-BDLS-API-Key header value.
	 * @return array<string, mixed>|null Normalized key record (without raw key) or null.
	 */
	public function find_by_raw_key( string $raw_key ): ?array {
		global $wpdb;

		$trimmed = trim( $raw_key );
		if ( 1 !== preg_match( self::KEY_REGEX, $trimmed, $matches ) ) {
			return null;
		}

		$expected_prefix = $matches[1];
		$computed_hash   = hash( 'sha256', $trimmed );
		$table           = Config::get_api_keys_table();

		$row = $wpdb->get_row(
			$wpdb->prepare(
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				"SELECT id, key_name, key_prefix, key_hash, permissions, created_at, expires_at, last_used_at, revoked_at, created_by FROM {$table} WHERE key_hash = %s LIMIT 1",
				$computed_hash
			),
			ARRAY_A
		);

		if ( ! is_array( $row ) || empty( $row['key_hash'] ) ) {
			return null;
		}

		if ( ! hash_equals( (string) $row['key_hash'], $computed_hash ) ) {
			return null;
		}

		if ( ! hash_equals( (string) $row['key_prefix'], $expected_prefix ) ) {
			return null;
		}

		unset( $row['key_hash'] );
		return $this->normalize_row( $row );
	}

	/**
	 * Revoke an API key immediately.
	 *
	 * @param int $key_id Key ID.
	 * @return bool
	 */
	public function revoke( int $key_id ): bool {
		global $wpdb;

		if ( $key_id <= 0 ) {
			return false;
		}

		$table   = Config::get_api_keys_table();
		$now_utc = gmdate( 'Y-m-d H:i:s' );

		$updated = $wpdb->query(
			$wpdb->prepare(
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				"UPDATE {$table} SET revoked_at = %s WHERE id = %d AND revoked_at IS NULL",
				$now_utc,
				$key_id
			)
		);

		if ( $updated ) {
			Logger::info( 'API key revoked.', array( 'api_key_id' => $key_id ), 'bdls-publishing-api' );
		}

		return false !== $updated && $updated > 0;
	}

	/**
	 * Permanently delete an API key record.
	 *
	 * @param int $key_id Key ID.
	 * @return bool
	 */
	public function delete( int $key_id ): bool {
		global $wpdb;

		if ( $key_id <= 0 ) {
			return false;
		}

		$deleted = $wpdb->delete(
			Config::get_api_keys_table(),
			array( 'id' => $key_id ),
			array( '%d' )
		);

		if ( $deleted ) {
			Logger::info( 'API key deleted.', array( 'api_key_id' => $key_id ), 'bdls-publishing-api' );
		}

		return false !== $deleted && $deleted > 0;
	}

	/**
	 * Update `last_used_at` timestamp for an authenticated API key.
	 *
	 * @param int $key_id Key ID.
	 * @return void
	 */
	public function touch_last_used( int $key_id ): void {
		global $wpdb;

		if ( $key_id <= 0 ) {
			return;
		}

		$wpdb->update(
			Config::get_api_keys_table(),
			array( 'last_used_at' => gmdate( 'Y-m-d H:i:s' ) ),
			array( 'id' => $key_id ),
			array( '%s' ),
			array( '%d' )
		);
	}

	/**
	 * Compute key status label: active, revoked, or expired.
	 *
	 * @param array<string, mixed> $key Normalized key row.
	 * @return string
	 */
	public function get_status( array $key ): string {
		if ( ! empty( $key['revoked_at'] ) ) {
			return 'revoked';
		}

		if ( ! empty( $key['expires_at'] ) ) {
			$exp_ts = strtotime( (string) $key['expires_at'] . ' UTC' );
			if ( false !== $exp_ts && $exp_ts <= time() ) {
				return 'expired';
			}
		}

		return 'active';
	}

	/**
	 * Normalize a database row into typed fields.
	 *
	 * @param array<string, mixed> $row Raw DB row.
	 * @return array<string, mixed>
	 */
	private function normalize_row( array $row ): array {
		$decoded = json_decode( (string) ( $row['permissions'] ?? '[]' ), true );
		$perms   = is_array( $decoded ) ? API_Permissions::sanitize( $decoded ) : array();

		$normalized = array(
			'id'           => (int) $row['id'],
			'key_name'     => (string) $row['key_name'],
			'key_prefix'   => (string) $row['key_prefix'],
			'permissions'  => $perms,
			'created_at'   => (string) $row['created_at'],
			'expires_at'   => ! empty( $row['expires_at'] ) ? (string) $row['expires_at'] : null,
			'last_used_at' => ! empty( $row['last_used_at'] ) ? (string) $row['last_used_at'] : null,
			'revoked_at'   => ! empty( $row['revoked_at'] ) ? (string) $row['revoked_at'] : null,
			'created_by'   => (int) $row['created_by'],
		);

		$normalized['status'] = $this->get_status( $normalized );
		return $normalized;
	}

	/**
	 * Parse an expiration date or datetime string into UTC MySQL datetime.
	 *
	 * @param string $input Date (`Y-m-d`), local datetime (`Y-m-d\TH:i`), or ISO 8601.
	 * @return string|\WP_Error
	 */
	private function parse_expiration_to_utc( string $input ) {
		$trimmed = trim( $input );
		$tz      = bdls_core()->scheduling()->get_timezone();

		if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $trimmed ) ) {
			$dt = \DateTimeImmutable::createFromFormat( 'Y-m-d H:i:s', $trimmed . ' 23:59:59', $tz );
		} elseif ( preg_match( '/^\d{4}-\d{2}-\d{2}[T ]\d{2}:\d{2}(:\d{2})?$/', $trimmed ) ) {
			$normalized = str_replace( ' ', 'T', $trimmed );
			$dt         = \DateTimeImmutable::createFromFormat( 'Y-m-d\TH:i', $normalized, $tz )
				?: \DateTimeImmutable::createFromFormat( 'Y-m-d\TH:i:s', $normalized, $tz );
		} else {
			$dt = bdls_core()->scheduling()->parse_iso8601( $trimmed );
			if ( is_wp_error( $dt ) ) {
				return $dt;
			}
		}

		if ( ! $dt instanceof \DateTimeImmutable ) {
			return Errors::make( 'bdls_invalid_expiration', 'Invalid API key expiration date.', 422 );
		}

		$utc = $dt->setTimezone( new \DateTimeZone( 'UTC' ) );
		if ( $utc->getTimestamp() <= time() ) {
			return Errors::make( 'bdls_expiration_not_in_future', 'API key expiration date must be in the future.', 422 );
		}

		return $utc->format( 'Y-m-d H:i:s' );
	}
}
