<?php
/**
 * Safe structured logging utility for BDLocalShop.
 *
 * @package BDLS_Core
 */

namespace BDLS\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Logs operational and error events while redacting sensitive values.
 */
final class Logger {

	public const LEVEL_DEBUG    = 'debug';
	public const LEVEL_INFO     = 'info';
	public const LEVEL_WARNING  = 'warning';
	public const LEVEL_ERROR    = 'error';
	public const LEVEL_CRITICAL = 'critical';

	/**
	 * Case-insensitive substrings indicating sensitive fields to redact.
	 *
	 * @var string[]
	 */
	private const SENSITIVE_KEYS = array(
		'api_key',
		'x-bdls-api-key',
		'key_hash',
		'password',
		'pass',
		'secret',
		'token',
		'authorization',
		'auth',
		'salt',
	);

	/**
	 * Write a structured log entry.
	 *
	 * @param string               $level   Log severity level.
	 * @param string               $message Human-readable message.
	 * @param array<string, mixed> $context Additional structured context.
	 * @param string               $channel Component identifier.
	 * @return void
	 */
	public static function log( string $level, string $message, array $context = array(), string $channel = 'bdls-core' ): void {
		$level = strtolower( $level );

		if ( ! self::should_log( $level ) ) {
			return;
		}

		$sanitized_context = self::redact_context( $context );
		$encoded_context   = empty( $sanitized_context ) ? '' : ' ' . wp_json_encode( $sanitized_context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
		$formatted         = sprintf( '[%s] [%s] %s%s', $channel, strtoupper( $level ), $message, $encoded_context );

		// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		error_log( $formatted );
	}

	/**
	 * Log a debug message.
	 *
	 * @param string               $message Log message.
	 * @param array<string, mixed> $context Structured context.
	 * @param string               $channel Component channel.
	 * @return void
	 */
	public static function debug( string $message, array $context = array(), string $channel = 'bdls-core' ): void {
		self::log( self::LEVEL_DEBUG, $message, $context, $channel );
	}

	/**
	 * Log an informational message.
	 *
	 * @param string               $message Log message.
	 * @param array<string, mixed> $context Structured context.
	 * @param string               $channel Component channel.
	 * @return void
	 */
	public static function info( string $message, array $context = array(), string $channel = 'bdls-core' ): void {
		self::log( self::LEVEL_INFO, $message, $context, $channel );
	}

	/**
	 * Log a warning message.
	 *
	 * @param string               $message Log message.
	 * @param array<string, mixed> $context Structured context.
	 * @param string               $channel Component channel.
	 * @return void
	 */
	public static function warning( string $message, array $context = array(), string $channel = 'bdls-core' ): void {
		self::log( self::LEVEL_WARNING, $message, $context, $channel );
	}

	/**
	 * Log an error message.
	 *
	 * @param string               $message Log message.
	 * @param array<string, mixed> $context Structured context.
	 * @param string               $channel Component channel.
	 * @return void
	 */
	public static function error( string $message, array $context = array(), string $channel = 'bdls-core' ): void {
		self::log( self::LEVEL_ERROR, $message, $context, $channel );
	}

	/**
	 * Determine whether the message should be emitted in the current environment.
	 *
	 * @param string $level Severity level.
	 * @return bool
	 */
	private static function should_log( string $level ): bool {
		if ( in_array( $level, array( self::LEVEL_ERROR, self::LEVEL_CRITICAL, self::LEVEL_WARNING ), true ) ) {
			return true;
		}

		return defined( 'WP_DEBUG' ) && WP_DEBUG && defined( 'WP_DEBUG_LOG' ) && WP_DEBUG_LOG;
	}

	/**
	 * Recursively redact sensitive keys from context arrays.
	 *
	 * @param array<string|int, mixed> $context Context data.
	 * @return array<string|int, mixed>
	 */
	public static function redact_context( array $context ): array {
		$clean = array();

		foreach ( $context as $key => $value ) {
			$normalized_key = strtolower( (string) $key );
			if ( self::is_sensitive_key( $normalized_key ) ) {
				$clean[ $key ] = '[REDACTED]';
				continue;
			}

			if ( is_array( $value ) ) {
				$clean[ $key ] = self::redact_context( $value );
			} elseif ( is_object( $value ) ) {
				$clean[ $key ] = '[object ' . get_class( $value ) . ']';
			} else {
				$clean[ $key ] = $value;
			}
		}

		return $clean;
	}

	/**
	 * Check whether a key name matches any sensitive pattern.
	 *
	 * @param string $key Lowercase key name.
	 * @return bool
	 */
	private static function is_sensitive_key( string $key ): bool {
		foreach ( self::SENSITIVE_KEYS as $needle ) {
			if ( false !== strpos( $key, $needle ) ) {
				return true;
			}
		}
		return false;
	}
}
