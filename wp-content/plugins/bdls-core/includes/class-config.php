<?php
/**
 * Shared configuration registry for BDLocalShop.
 *
 * @package BDLS_Core
 */

namespace BDLS\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Centralized immutable configuration values for BDLocalShop plugins.
 */
final class Config {

	public const MIN_PHP_VERSION = '8.0';
	public const MIN_WP_VERSION  = '6.0';
	public const DB_VERSION      = '0.1.0';

	public const BRAND_NAME          = 'BDLocalShop';
	public const BRAND_DOMAIN        = 'https://bdlocalshop.com';
	public const BRAND_SLOGAN_EN     = 'Discover Local. Support Local.';
	public const BRAND_MOTTO_EN      = 'Do Business with People You Know and Trust.';
	public const BRAND_SLOGAN_BN     = 'স্থানীয়কে জানুন, স্থানীয়কে এগিয়ে নিন।';
	public const BRAND_MOTTO_BN      = 'চেনা মানুষের সাথে ব্যবসা করুন, বিশ্বাসের সাথে এগিয়ে চলুন।';
	public const BRAND_DESCRIPTION   = 'Promoting Local Businesses & Services Across Bangladesh.';

	public const DEFAULT_LANGUAGE    = 'bn';
	public const SUPPORTED_LANGUAGES = array( 'bn', 'en' );
	public const TIMEZONE            = 'Asia/Dhaka';

	public const REST_NAMESPACE      = 'bdls/v1';
	public const API_KEY_HEADER      = 'X-BDLS-API-Key';

	public const OPTION_VERSION      = 'bdls_core_version';
	public const OPTION_DB_VERSION   = 'bdls_core_db_version';
	public const OPTION_SETTINGS     = 'bdls_core_settings';

	public const ALLOWED_IMAGE_EXTENSIONS = array( 'jpg', 'jpeg', 'png', 'webp' );
	public const ALLOWED_IMAGE_MIMES      = array(
		'jpg'  => 'image/jpeg',
		'jpeg' => 'image/jpeg',
		'png'  => 'image/png',
		'webp' => 'image/webp',
	);

	/**
	 * Return the prefixed API keys table name.
	 *
	 * @return string
	 */
	public static function get_api_keys_table(): string {
		global $wpdb;
		return $wpdb->prefix . 'bdls_api_keys';
	}

	/**
	 * Return the prefixed API logs table name.
	 *
	 * @return string
	 */
	public static function get_api_logs_table(): string {
		global $wpdb;
		return $wpdb->prefix . 'bdls_api_logs';
	}

	/**
	 * Return default core settings.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_default_settings(): array {
		return array(
			'default_language'            => self::DEFAULT_LANGUAGE,
			'supported_languages'         => self::SUPPORTED_LANGUAGES,
			'timezone'                    => self::TIMEZONE,
			'max_upload_mb'               => 5,
			'log_retention_days'          => 90,
			'idempotency_retention_hours' => 24,
		);
	}
}
