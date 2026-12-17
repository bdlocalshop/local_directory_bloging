<?php
/**
 * Database installation and upgrade service for BDLocalShop.
 *
 * Manages only approved auxiliary tables ({prefix}bdls_api_keys and {prefix}bdls_api_logs).
 * Articles and media always use native WordPress tables.
 *
 * @package BDLS_Core
 */

namespace BDLS\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles schema installation, upgrade-safe migrations, and version checks.
 */
final class Database {

	/**
	 * Install or upgrade custom BDLocalShop tables using dbDelta.
	 *
	 * @return void
	 */
	public function install(): void {
		global $wpdb;

		if ( ! isset( $wpdb ) || ! is_object( $wpdb ) ) {
			return;
		}

		$upgrade_file = ABSPATH . 'wp-admin/includes/upgrade.php';
		if ( ! function_exists( 'dbDelta' ) && defined( 'WPINC' ) && file_exists( $upgrade_file ) ) {
			require_once $upgrade_file;
		}

		if ( ! function_exists( 'dbDelta' ) ) {
			Logger::warning( 'dbDelta() unavailable; skipped custom table migration.', array(), 'bdls-core' );
			return;
		}

		$charset_collate = method_exists( $wpdb, 'get_charset_collate' ) ? $wpdb->get_charset_collate() : 'DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';

		foreach ( $this->get_schemas( $charset_collate ) as $sql ) {
			dbDelta( $sql );
		}

		if ( function_exists( 'update_option' ) ) {
			update_option( Config::OPTION_DB_VERSION, Config::DB_VERSION );
		}

		Logger::info(
			'Database schema verified.',
			array(
				'db_version' => Config::DB_VERSION,
				'tables'     => array(
					Config::get_api_keys_table(),
					Config::get_api_logs_table(),
				),
			),
			'bdls-core'
		);
	}

	/**
	 * Run upgrade routine if stored DB version is older than Config::DB_VERSION.
	 *
	 * @return void
	 */
	public function maybe_upgrade(): void {
		if ( ! function_exists( 'get_option' ) ) {
			return;
		}

		$installed = (string) get_option( Config::OPTION_DB_VERSION, '0.0.0' );
		if ( version_compare( $installed, Config::DB_VERSION, '<' ) ) {
			$this->install();
		}
	}

	/**
	 * Return CREATE TABLE SQL definitions for approved custom tables.
	 *
	 * @param string $charset_collate Database charset and collation clause.
	 * @return string[]
	 */
	public function get_schemas( string $charset_collate ): array {
		$keys_table = Config::get_api_keys_table();
		$logs_table = Config::get_api_logs_table();

		$keys_sql = "CREATE TABLE {$keys_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			key_name varchar(120) NOT NULL,
			key_prefix varchar(24) NOT NULL,
			key_hash varchar(255) NOT NULL,
			permissions longtext NOT NULL,
			created_at datetime NOT NULL,
			expires_at datetime DEFAULT NULL,
			last_used_at datetime DEFAULT NULL,
			revoked_at datetime DEFAULT NULL,
			created_by bigint(20) unsigned NOT NULL DEFAULT 0,
			PRIMARY KEY  (id),
			UNIQUE KEY idx_key_hash (key_hash),
			KEY idx_key_prefix (key_prefix),
			KEY idx_revoked_expires (revoked_at, expires_at),
			KEY idx_created_by (created_by)
		) {$charset_collate};";

		$logs_sql = "CREATE TABLE {$logs_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			api_key_id bigint(20) unsigned DEFAULT NULL,
			endpoint varchar(255) NOT NULL,
			http_method varchar(10) NOT NULL,
			request_status varchar(32) NOT NULL,
			response_code smallint(5) unsigned NOT NULL,
			post_id bigint(20) unsigned DEFAULT NULL,
			ip_address varchar(45) DEFAULT '',
			created_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY idx_api_key_id (api_key_id),
			KEY idx_post_id (post_id),
			KEY idx_created_at (created_at),
			KEY idx_status_code (request_status, response_code)
		) {$charset_collate};";

		return array( $keys_sql, $logs_sql );
	}
}
