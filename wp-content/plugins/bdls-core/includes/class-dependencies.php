<?php
/**
 * Shared dependency and environment verification utility.
 *
 * @package BDLS_Core
 */

namespace BDLS\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Validates PHP, WordPress, and core plugin dependencies on activation and runtime.
 */
final class Dependencies {

	/**
	 * Evaluate requirement checks for a plugin.
	 *
	 * @param string      $plugin_name       Human-readable plugin name.
	 * @param string      $min_php           Minimum PHP version.
	 * @param string      $min_wp            Minimum WordPress version.
	 * @param string|null $min_core_version  Required BDLS_CORE_VERSION, or null for bdls-core itself.
	 * @return string[] List of human-readable error messages (empty when satisfied).
	 */
	public static function get_missing( string $plugin_name, string $min_php = Config::MIN_PHP_VERSION, string $min_wp = Config::MIN_WP_VERSION, ?string $min_core_version = null ): array {
		$issues = array();

		if ( version_compare( PHP_VERSION, $min_php, '<' ) ) {
			$issues[] = sprintf(
				'%1$s requires PHP %2$s or higher (current: %3$s).',
				$plugin_name,
				$min_php,
				PHP_VERSION
			);
		}

		global $wp_version;
		if ( isset( $wp_version ) && version_compare( $wp_version, $min_wp, '<' ) ) {
			$issues[] = sprintf(
				'%1$s requires WordPress %2$s or higher (current: %3$s).',
				$plugin_name,
				$min_wp,
				$wp_version
			);
		}

		if ( null !== $min_core_version ) {
			if ( ! defined( 'BDLS_CORE_VERSION' ) ) {
				$issues[] = sprintf(
					'%1$s requires BDLocalShop Core (bdls-core) to be active.',
					$plugin_name
				);
			} elseif ( version_compare( BDLS_CORE_VERSION, $min_core_version, '<' ) ) {
				$issues[] = sprintf(
					'%1$s requires BDLocalShop Core %2$s or higher (current: %3$s).',
					$plugin_name,
					$min_core_version,
					BDLS_CORE_VERSION
				);
			}
		}

		return $issues;
	}

	/**
	 * Enforce dependencies during plugin activation; deactivates and dies on failure.
	 *
	 * @param string      $plugin_file       Main plugin file path (__FILE__).
	 * @param string      $plugin_name       Human-readable plugin name.
	 * @param string|null $min_core_version  Required BDLS_CORE_VERSION, or null for bdls-core itself.
	 * @return void
	 */
	public static function assert_on_activation( string $plugin_file, string $plugin_name, ?string $min_core_version = null ): void {
		$issues = self::get_missing( $plugin_name, Config::MIN_PHP_VERSION, Config::MIN_WP_VERSION, $min_core_version );

		if ( empty( $issues ) ) {
			return;
		}

		if ( function_exists( 'deactivate_plugins' ) && function_exists( 'plugin_basename' ) ) {
			deactivate_plugins( plugin_basename( $plugin_file ) );
		}

		$message = implode( ' ', $issues );
		if ( function_exists( 'wp_die' ) ) {
			wp_die( esc_html( $message ) );
		}

		throw new \RuntimeException( $message );
	}

	/**
	 * Check dependencies at runtime and register an admin notice if unmet.
	 *
	 * @param string      $plugin_name       Human-readable plugin name.
	 * @param string|null $min_core_version  Required BDLS_CORE_VERSION, or null for bdls-core itself.
	 * @return bool True when all dependencies are satisfied.
	 */
	public static function check_runtime( string $plugin_name, ?string $min_core_version = null ): bool {
		$issues = self::get_missing( $plugin_name, Config::MIN_PHP_VERSION, Config::MIN_WP_VERSION, $min_core_version );

		if ( empty( $issues ) ) {
			return true;
		}

		if ( function_exists( 'add_action' ) ) {
			add_action(
				'admin_notices',
				static function () use ( $issues ) {
					if ( function_exists( 'current_user_can' ) && ! current_user_can( 'activate_plugins' ) ) {
						return;
					}
					echo '<div class="notice notice-error"><p>';
					echo esc_html( implode( ' ', $issues ) );
					echo '</p></div>';
				}
			);
		}

		return false;
	}
}
