<?php
/**
 * Repository for recording, querying, and pruning API activity logs.
 *
 * @package BDLS_Publishing_API
 */

namespace BDLS\PublishingAPI;

use BDLS\Core\Config;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Manages {prefix}bdls_api_logs safely without ever storing credentials or article bodies.
 */
final class API_Log_Repository {

	/**
	 * Record an API request outcome.
	 *
	 * @param array<string, mixed> $entry Log entry fields.
	 * @return int|false Inserted row ID or false on failure.
	 */
	public function record( array $entry ) {
		global $wpdb;

		$api_key_id     = isset( $entry['api_key_id'] ) && (int) $entry['api_key_id'] > 0 ? (int) $entry['api_key_id'] : null;
		$endpoint       = substr( sanitize_text_field( (string) ( $entry['endpoint'] ?? '/' ) ), 0, 255 );
		$http_method    = substr( strtoupper( sanitize_key( (string) ( $entry['http_method'] ?? 'GET' ) ) ), 0, 10 );
		$request_status = substr( sanitize_key( (string) ( $entry['request_status'] ?? 'error' ) ), 0, 32 );
		$response_code  = max( 100, min( 599, (int) ( $entry['response_code'] ?? 500 ) ) );
		$post_id        = isset( $entry['post_id'] ) && (int) $entry['post_id'] > 0 ? (int) $entry['post_id'] : null;
		$raw_ip         = (string) ( $entry['ip_address'] ?? '' );
		$ip_address     = filter_var( $raw_ip, FILTER_VALIDATE_IP ) ? $raw_ip : '';

		// Strip any query string from endpoint before storing to prevent secret leakage.
		$q_pos = strpos( $endpoint, '?' );
		if ( false !== $q_pos ) {
			$endpoint = substr( $endpoint, 0, $q_pos );
		}

		$inserted = $wpdb->insert(
			Config::get_api_logs_table(),
			array(
				'api_key_id'     => $api_key_id,
				'endpoint'       => $endpoint,
				'http_method'    => $http_method,
				'request_status' => $request_status,
				'response_code'  => $response_code,
				'post_id'        => $post_id,
				'ip_address'     => $ip_address,
				'created_at'     => gmdate( 'Y-m-d H:i:s' ),
			),
			array( '%d', '%s', '%s', '%s', '%d', '%d', '%s', '%s' )
		);

		return false === $inserted ? false : (int) $wpdb->insert_id;
	}

	/**
	 * Convenience helper to record a REST request outcome from a WP_REST_Request instance.
	 *
	 * @param \WP_REST_Request $request        Incoming REST request.
	 * @param int|null         $api_key_id     Authenticated API key ID or null.
	 * @param string           $request_status Outcome slug.
	 * @param int              $response_code  HTTP status code.
	 * @param string           $ip_address     Validated client IP address.
	 * @param int|null         $post_id        Optional affected post ID.
	 * @return int|false
	 */
	public function record_request(
		\WP_REST_Request $request,
		?int $api_key_id,
		string $request_status,
		int $response_code,
		string $ip_address = '',
		?int $post_id = null
	) {
		$route  = method_exists( $request, 'get_route' ) ? (string) $request->get_route() : '/';
		$method = method_exists( $request, 'get_method' ) ? (string) $request->get_method() : 'GET';

		return $this->record(
			array(
				'api_key_id'     => $api_key_id,
				'endpoint'       => $route,
				'http_method'    => $method,
				'request_status' => $request_status,
				'response_code'  => $response_code,
				'post_id'        => $post_id,
				'ip_address'     => $ip_address,
			)
		);
	}

	/**
	 * Query recent API activity logs with optional filtering and pagination.
	 *
	 * @param array<string, mixed> $args Query filters (`page`, `per_page`, `api_key_id`, `request_status`).
	 * @return array{items: array<int, array<string, mixed>>, total: int, page: int, per_page: int}
	 */
	public function query( array $args = array() ): array {
		global $wpdb;

		$logs_table = Config::get_api_logs_table();
		$keys_table = Config::get_api_keys_table();

		$page     = isset( $args['page'] ) ? max( 1, (int) $args['page'] ) : 1;
		$per_page = isset( $args['per_page'] ) ? min( 100, max( 1, (int) $args['per_page'] ) ) : 20;
		$offset   = ( $page - 1 ) * $per_page;

		$where  = array( '1=1' );
		$params = array();

		if ( ! empty( $args['api_key_id'] ) ) {
			$where[]  = 'l.api_key_id = %d';
			$params[] = (int) $args['api_key_id'];
		}

		if ( ! empty( $args['request_status'] ) ) {
			$where[]  = 'l.request_status = %s';
			$params[] = sanitize_key( (string) $args['request_status'] );
		}

		$where_sql = implode( ' AND ', $where );

		$count_sql = "SELECT COUNT(*) FROM {$logs_table} l WHERE {$where_sql}";
		if ( ! empty( $params ) ) {
			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			$count_sql = $wpdb->prepare( $count_sql, $params );
		}
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$total = (int) $wpdb->get_var( $count_sql );

		$list_params   = array_merge( $params, array( $per_page, $offset ) );
		$list_sql      = "SELECT l.id, l.api_key_id, l.endpoint, l.http_method, l.request_status, l.response_code, l.post_id, l.ip_address, l.created_at, k.key_name, k.key_prefix
			FROM {$logs_table} l
			LEFT JOIN {$keys_table} k ON l.api_key_id = k.id
			WHERE {$where_sql}
			ORDER BY l.id DESC
			LIMIT %d OFFSET %d";

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$rows = $wpdb->get_results( $wpdb->prepare( $list_sql, $list_params ), ARRAY_A );

		return array(
			'items'    => is_array( $rows ) ? $rows : array(),
			'total'    => $total,
			'page'     => $page,
			'per_page' => $per_page,
		);
	}

	/**
	 * Delete log entries older than the given number of days.
	 *
	 * @param int $days Retention days (clamped minimum 1).
	 * @return int Number of deleted rows.
	 */
	public function purge_older_than( int $days ): int {
		global $wpdb;

		$retention = max( 1, $days );
		$cutoff    = gmdate( 'Y-m-d H:i:s', time() - ( $retention * DAY_IN_SECONDS ) );
		$table     = Config::get_api_logs_table();

		$deleted = $wpdb->query(
			$wpdb->prepare(
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				"DELETE FROM {$table} WHERE created_at < %s",
				$cutoff
			)
		);

		return is_int( $deleted ) ? $deleted : 0;
	}
}
