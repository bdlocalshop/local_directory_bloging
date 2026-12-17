<?php
/**
 * Publishing API plugin bootstrap class.
 *
 * @package BDLS_Publishing_API
 */

namespace BDLS\PublishingAPI;

use BDLS\Core\Config;
use BDLS\PublishingAPI\Admin\API_Management_Page;
use BDLS\PublishingAPI\Docs\API_Docs_Page;
use BDLS\PublishingAPI\Rest\Articles_Controller;
use BDLS\PublishingAPI\Rest\Media_Controller;
use BDLS\PublishingAPI\Rest\Metadata_Controller;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Coordinates lifecycle, dependency enforcement, and API components for BDLocalShop Publishing API.
 */
final class Plugin {

	private const MIN_CORE_VERSION  = '0.1.0';
	private const OPTION_VERSION    = 'bdls_publishing_api_version';
	private const LOG_CLEANUP_HOOK  = 'bdls_daily_api_log_cleanup';

	private static ?Plugin $instance = null;

	private bool $booted = false;

	private API_Key_Repository $keys;
	private API_Log_Repository $logs;
	private Rate_Limiter $rate_limiter;
	private Idempotency_Store $idempotency;
	private Auth_Middleware $auth;
	private Metadata_Controller $metadata_controller;
	private Articles_Controller $articles_controller;
	private Media_Controller $media_controller;
	private API_Docs_Page $docs_page;
	private API_Management_Page $admin_page;

	/**
	 * Return singleton instance.
	 *
	 * @return Plugin
	 */
	public static function instance(): Plugin {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Private constructor.
	 */
	private function __construct() {
		$this->keys                = new API_Key_Repository();
		$this->logs                = new API_Log_Repository();
		$this->rate_limiter        = new Rate_Limiter();
		$this->idempotency         = new Idempotency_Store();
		$this->auth                = new Auth_Middleware( $this->keys, $this->logs, $this->rate_limiter );
		$this->metadata_controller = new Metadata_Controller( $this->auth, $this->logs, $this->rate_limiter );
		$this->articles_controller = new Articles_Controller( $this->auth, $this->logs, $this->idempotency );
		$this->media_controller    = new Media_Controller( $this->auth, $this->logs );
		$this->docs_page           = new API_Docs_Page();
		$this->admin_page          = new API_Management_Page( $this->keys, $this->logs );
	}

	/**
	 * Handle plugin activation.
	 *
	 * @return void
	 */
	public function activate(): void {
		if ( class_exists( '\\BDLS\\Core\\Dependencies' ) ) {
			\BDLS\Core\Dependencies::assert_on_activation(
				BDLS_PUBLISHING_API_FILE,
				'BDLocalShop Publishing API',
				self::MIN_CORE_VERSION
			);
		} else {
			$this->fail_missing_core_activation();
		}

		if ( function_exists( 'update_option' ) ) {
			update_option( self::OPTION_VERSION, BDLS_PUBLISHING_API_VERSION );
		}

		if ( function_exists( 'wp_next_scheduled' ) && function_exists( 'wp_schedule_event' ) ) {
			if ( ! wp_next_scheduled( self::LOG_CLEANUP_HOOK ) ) {
				wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::LOG_CLEANUP_HOOK );
			}
		}

		$this->docs_page->add_rewrite_rules();
		if ( function_exists( 'flush_rewrite_rules' ) ) {
			flush_rewrite_rules( false );
		}

		if ( class_exists( '\\BDLS\\Core\\Logger' ) ) {
			\BDLS\Core\Logger::info(
				'BDLocalShop Publishing API activated.',
				array(
					'version'   => BDLS_PUBLISHING_API_VERSION,
					'namespace' => Config::REST_NAMESPACE,
				),
				'bdls-publishing-api'
			);
		}
	}

	/**
	 * Handle plugin deactivation.
	 *
	 * @return void
	 */
	public function deactivate(): void {
		if ( function_exists( 'wp_clear_scheduled_hook' ) ) {
			wp_clear_scheduled_hook( self::LOG_CLEANUP_HOOK );
		}
		if ( function_exists( 'flush_rewrite_rules' ) ) {
			flush_rewrite_rules( false );
		}

		if ( class_exists( '\\BDLS\\Core\\Logger' ) ) {
			\BDLS\Core\Logger::info(
				'BDLocalShop Publishing API deactivated.',
				array( 'version' => BDLS_PUBLISHING_API_VERSION ),
				'bdls-publishing-api'
			);
		}
	}

	/**
	 * Bootstrap plugin after WordPress loads plugins.
	 *
	 * @return void
	 */
	public function boot(): void {
		if ( $this->booted ) {
			return;
		}

		if ( ! $this->has_satisfied_dependencies() ) {
			return;
		}

		if ( function_exists( 'load_plugin_textdomain' ) && function_exists( 'plugin_basename' ) ) {
			load_plugin_textdomain(
				'bdls-publishing-api',
				false,
				dirname( plugin_basename( BDLS_PUBLISHING_API_FILE ) ) . '/languages'
			);
		}

		$this->admin_page->register();
		$this->docs_page->register();

		if ( function_exists( 'add_action' ) ) {
			add_action( self::LOG_CLEANUP_HOOK, array( $this, 'run_daily_log_cleanup' ) );
			add_action( 'rest_api_init', array( $this->metadata_controller, 'register_routes' ) );
			add_action( 'rest_api_init', array( $this->articles_controller, 'register_routes' ) );
			add_action( 'rest_api_init', array( $this->media_controller, 'register_routes' ) );
		}

		if ( function_exists( 'add_filter' ) ) {
			add_filter( 'rest_post_dispatch', array( API_Response::class, 'normalize_rest_post_dispatch' ), 10, 3 );
		}

		$this->booted = true;
		\BDLS\Core\Logger::debug(
			'BDLocalShop Publishing API booted.',
			array(
				'version'   => BDLS_PUBLISHING_API_VERSION,
				'namespace' => Config::REST_NAMESPACE,
			),
			'bdls-publishing-api'
		);

		if ( function_exists( 'do_action' ) ) {
			do_action( 'bdls_publishing_api_loaded', $this );
		}
	}

	/**
	 * Prune API activity logs older than configured retention days.
	 *
	 * @return void
	 */
	public function run_daily_log_cleanup(): void {
		$settings  = (array) get_option( Config::OPTION_SETTINGS, Config::get_default_settings() );
		$retention = isset( $settings['log_retention_days'] ) ? max( 7, (int) $settings['log_retention_days'] ) : 90;
		$this->logs->purge_older_than( $retention );
		$this->idempotency->purge_expired();
	}

	/**
	 * Check whether the plugin has booted.
	 *
	 * @return bool
	 */
	public function is_booted(): bool {
		return $this->booted;
	}

	/**
	 * Return API key repository.
	 *
	 * @return API_Key_Repository
	 */
	public function keys(): API_Key_Repository {
		return $this->keys;
	}

	/**
	 * Return API log repository.
	 *
	 * @return API_Log_Repository
	 */
	public function logs(): API_Log_Repository {
		return $this->logs;
	}

	/**
	 * Return reusable REST authentication middleware.
	 *
	 * @return Auth_Middleware
	 */
	public function auth(): Auth_Middleware {
		return $this->auth;
	}

	/**
	 * Return REST rate limiter service.
	 *
	 * @return Rate_Limiter
	 */
	public function rate_limiter(): Rate_Limiter {
		return $this->rate_limiter;
	}

	/**
	 * Return metadata REST controller.
	 *
	 * @return Metadata_Controller
	 */
	public function metadata_controller(): Metadata_Controller {
		return $this->metadata_controller;
	}

	/**
	 * Return articles REST controller.
	 *
	 * @return Articles_Controller
	 */
	public function articles_controller(): Articles_Controller {
		return $this->articles_controller;
	}

	/**
	 * Return media REST controller.
	 *
	 * @return Media_Controller
	 */
	public function media_controller(): Media_Controller {
		return $this->media_controller;
	}

	/**
	 * Return idempotency store.
	 *
	 * @return Idempotency_Store
	 */
	public function idempotency(): Idempotency_Store {
		return $this->idempotency;
	}

	/**
	 * Return public Swagger UI docs controller.
	 *
	 * @return API_Docs_Page
	 */
	public function docs_page(): API_Docs_Page {
		return $this->docs_page;
	}

	/**
	 * Return API Management admin page controller.
	 *
	 * @return API_Management_Page
	 */
	public function admin_page(): API_Management_Page {
		return $this->admin_page;
	}

	/**
	 * Verify bdls-core and environment dependencies at runtime.
	 *
	 * @return bool
	 */
	private function has_satisfied_dependencies(): bool {
		if ( class_exists( '\\BDLS\\Core\\Dependencies' ) ) {
			return \BDLS\Core\Dependencies::check_runtime( 'BDLocalShop Publishing API', self::MIN_CORE_VERSION );
		}

		if ( function_exists( 'add_action' ) ) {
			add_action(
				'admin_notices',
				static function () {
					if ( function_exists( 'current_user_can' ) && ! current_user_can( 'activate_plugins' ) ) {
						return;
					}
					echo '<div class="notice notice-error"><p>';
					echo esc_html__( 'BDLocalShop Publishing API requires BDLocalShop Core (bdls-core) to be active.', 'bdls-publishing-api' );
					echo '</p></div>';
				}
			);
		}

		return false;
	}

	/**
	 * Deactivate and abort activation when bdls-core is unavailable.
	 *
	 * @return void
	 */
	private function fail_missing_core_activation(): void {
		if ( function_exists( 'deactivate_plugins' ) && function_exists( 'plugin_basename' ) ) {
			deactivate_plugins( plugin_basename( BDLS_PUBLISHING_API_FILE ) );
		}

		$message = 'BDLocalShop Publishing API requires BDLocalShop Core (bdls-core) to be active.';
		if ( function_exists( 'wp_die' ) ) {
			wp_die( esc_html( $message ) );
		}

		throw new \RuntimeException( $message );
	}
}
