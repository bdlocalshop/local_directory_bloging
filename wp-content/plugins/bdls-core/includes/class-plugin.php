<?php
/**
 * Core plugin bootstrap and service container.
 *
 * @package BDLS_Core
 */

namespace BDLS\Core;

use BDLS\Core\Services\Article_Service;
use BDLS\Core\Services\Language_Service;
use BDLS\Core\Services\Media_Service;
use BDLS\Core\Services\Scheduling_Service;
use BDLS\Core\Services\SEO_Service;
use BDLS\Core\Services\Validation_Service;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Coordinates lifecycle hooks and exposes shared BDLocalShop services.
 */
final class Plugin {

	private static ?Plugin $instance = null;

	private bool $booted = false;

	private Database $database;
	private Language_Service $languages;
	private Media_Service $media;
	private Scheduling_Service $scheduling;
	private SEO_Service $seo;
	private Validation_Service $validation;
	private Article_Service $articles;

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
	 * Initialize service graph once.
	 */
	private function __construct() {
		$this->database   = new Database();
		$this->languages  = new Language_Service();
		$this->media      = new Media_Service();
		$this->scheduling = new Scheduling_Service();
		$this->seo        = new SEO_Service();
		$this->validation = new Validation_Service( $this->languages, $this->media, $this->scheduling );
		$this->articles   = new Article_Service(
			$this->validation,
			$this->languages,
			$this->media,
			$this->scheduling,
			$this->seo
		);
	}

	/**
	 * Handle plugin activation.
	 *
	 * @return void
	 */
	public function activate(): void {
		Dependencies::assert_on_activation( BDLS_CORE_FILE, 'BDLocalShop Core', null );

		if ( function_exists( 'update_option' ) ) {
			update_option( Config::OPTION_VERSION, BDLS_CORE_VERSION );
		}

		if ( function_exists( 'get_option' ) && function_exists( 'add_option' ) ) {
			if ( false === get_option( Config::OPTION_SETTINGS, false ) ) {
				add_option( Config::OPTION_SETTINGS, Config::get_default_settings() );
			}
		}

		if ( function_exists( 'get_option' ) && function_exists( 'update_option' ) ) {
			if ( '' === (string) get_option( 'timezone_string', '' ) ) {
				update_option( 'timezone_string', Config::TIMEZONE );
			}
		}

		$this->database->install();

		Logger::info( 'BDLocalShop Core activated.', array( 'version' => BDLS_CORE_VERSION ), 'bdls-core' );
	}

	/**
	 * Handle plugin deactivation.
	 *
	 * @return void
	 */
	public function deactivate(): void {
		Logger::info( 'BDLocalShop Core deactivated.', array( 'version' => BDLS_CORE_VERSION ), 'bdls-core' );
	}

	/**
	 * Bootstrap core plugin hooks after plugins_loaded.
	 *
	 * @return void
	 */
	public function boot(): void {
		if ( $this->booted ) {
			return;
		}

		if ( ! Dependencies::check_runtime( 'BDLocalShop Core', null ) ) {
			return;
		}

		if ( function_exists( 'load_plugin_textdomain' ) && function_exists( 'plugin_basename' ) ) {
			load_plugin_textdomain( 'bdls-core', false, dirname( plugin_basename( BDLS_CORE_FILE ) ) . '/languages' );
		}

		$this->database->maybe_upgrade();

		$this->booted = true;
		Logger::debug( 'BDLocalShop Core booted.', array( 'version' => BDLS_CORE_VERSION ), 'bdls-core' );

		if ( function_exists( 'do_action' ) ) {
			do_action( 'bdls_core_loaded', $this );
		}
	}

	/**
	 * Check whether the core plugin has booted.
	 *
	 * @return bool
	 */
	public function is_booted(): bool {
		return $this->booted;
	}

	/**
	 * Return database installation/upgrade service.
	 *
	 * @return Database
	 */
	public function database(): Database {
		return $this->database;
	}

	/**
	 * Return shared article service.
	 *
	 * @return Article_Service
	 */
	public function articles(): Article_Service {
		return $this->articles;
	}

	/**
	 * Return shared media service.
	 *
	 * @return Media_Service
	 */
	public function media(): Media_Service {
		return $this->media;
	}

	/**
	 * Return shared language service.
	 *
	 * @return Language_Service
	 */
	public function languages(): Language_Service {
		return $this->languages;
	}

	/**
	 * Return shared scheduling service.
	 *
	 * @return Scheduling_Service
	 */
	public function scheduling(): Scheduling_Service {
		return $this->scheduling;
	}

	/**
	 * Return shared validation service.
	 *
	 * @return Validation_Service
	 */
	public function validation(): Validation_Service {
		return $this->validation;
	}

	/**
	 * Return shared SEO service.
	 *
	 * @return SEO_Service
	 */
	public function seo(): SEO_Service {
		return $this->seo;
	}
}
