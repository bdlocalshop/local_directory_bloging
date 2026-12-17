<?php
/**
 * Article Manager plugin bootstrap class.
 *
 * @package BDLS_Article_Manager
 */

namespace BDLS\ArticleManager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Coordinates lifecycle, dependency enforcement, and admin features for BDLocalShop Article Manager.
 */
final class Plugin {

	private const MIN_CORE_VERSION = '0.1.0';
	private const OPTION_VERSION   = 'bdls_article_manager_version';

	private static ?Plugin $instance = null;

	private bool $booted = false;

	private Dashboard_Page $dashboard;
	private Settings_Page $settings;
	private Admin_Menu $menu;
	private Article_Metabox $metabox;
	private Media_Manager $media;
	private Scheduling_Manager $scheduling;
	private Admin_Columns $columns;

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
		$this->dashboard = new Dashboard_Page();
		$this->settings  = new Settings_Page();
		$this->menu      = new Admin_Menu( $this->dashboard, $this->settings );
		$this->metabox   = new Article_Metabox();
		$this->media      = new Media_Manager();
		$this->scheduling = new Scheduling_Manager();
		$this->columns    = new Admin_Columns();
	}

	/**
	 * Handle plugin activation.
	 *
	 * @return void
	 */
	public function activate(): void {
		if ( class_exists( '\\BDLS\\Core\\Dependencies' ) ) {
			\BDLS\Core\Dependencies::assert_on_activation(
				BDLS_ARTICLE_MANAGER_FILE,
				'BDLocalShop Article Manager',
				self::MIN_CORE_VERSION
			);
		} else {
			$this->fail_missing_core_activation();
		}

		if ( function_exists( 'update_option' ) ) {
			update_option( self::OPTION_VERSION, BDLS_ARTICLE_MANAGER_VERSION );
		}

		if ( class_exists( '\\BDLS\\Core\\Logger' ) ) {
			\BDLS\Core\Logger::info(
				'BDLocalShop Article Manager activated.',
				array( 'version' => BDLS_ARTICLE_MANAGER_VERSION ),
				'bdls-article-manager'
			);
		}
	}

	/**
	 * Handle plugin deactivation.
	 *
	 * @return void
	 */
	public function deactivate(): void {
		if ( class_exists( '\\BDLS\\Core\\Logger' ) ) {
			\BDLS\Core\Logger::info(
				'BDLocalShop Article Manager deactivated.',
				array( 'version' => BDLS_ARTICLE_MANAGER_VERSION ),
				'bdls-article-manager'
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
				'bdls-article-manager',
				false,
				dirname( plugin_basename( BDLS_ARTICLE_MANAGER_FILE ) ) . '/languages'
			);
		}

		$this->menu->register();
		$this->settings->register();
		$this->metabox->register();
		$this->media->register();
		$this->scheduling->register();
		$this->columns->register();

		if ( function_exists( 'add_action' ) ) {
			add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
		}

		$this->booted = true;
		\BDLS\Core\Logger::debug(
			'BDLocalShop Article Manager booted.',
			array( 'version' => BDLS_ARTICLE_MANAGER_VERSION ),
			'bdls-article-manager'
		);

		if ( function_exists( 'do_action' ) ) {
			do_action( 'bdls_article_manager_loaded', $this );
		}
	}

	/**
	 * Enqueue admin stylesheet only on BDLocalShop and post editor screens.
	 *
	 * @param string $hook_suffix Current admin page hook.
	 * @return void
	 */
	public function enqueue_admin_assets( string $hook_suffix ): void {
		$is_editor_or_list = in_array( $hook_suffix, array( 'edit.php', 'post.php', 'post-new.php' ), true );
		$is_bdls_page      = false !== strpos( $hook_suffix, Admin_Menu::MENU_SLUG ) || false !== strpos( $hook_suffix, Admin_Menu::SETTINGS_SLUG );

		if ( ! $is_editor_or_list && ! $is_bdls_page ) {
			return;
		}

		wp_enqueue_style(
			'bdls-article-manager-admin',
			BDLS_ARTICLE_MANAGER_URL . 'assets/css/admin.css',
			array(),
			BDLS_ARTICLE_MANAGER_VERSION
		);

		if ( in_array( $hook_suffix, array( 'post.php', 'post-new.php' ), true ) ) {
			if ( function_exists( 'wp_enqueue_media' ) ) {
				wp_enqueue_media();
			}
			wp_enqueue_script(
				'bdls-article-manager-media',
				BDLS_ARTICLE_MANAGER_URL . 'assets/js/media-manager.js',
				array( 'jquery' ),
				BDLS_ARTICLE_MANAGER_VERSION,
				true
			);
		}
	}

	/**
	 * Return Media_Manager controller.
	 *
	 * @return Media_Manager
	 */
	public function media(): Media_Manager {
		return $this->media;
	}

	/**
	 * Return Scheduling_Manager controller.
	 *
	 * @return Scheduling_Manager
	 */
	public function scheduling(): Scheduling_Manager {
		return $this->scheduling;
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
	 * Return Admin_Menu controller.
	 *
	 * @return Admin_Menu
	 */
	public function menu(): Admin_Menu {
		return $this->menu;
	}

	/**
	 * Return Settings_Page controller.
	 *
	 * @return Settings_Page
	 */
	public function settings(): Settings_Page {
		return $this->settings;
	}

	/**
	 * Return Article_Metabox controller.
	 *
	 * @return Article_Metabox
	 */
	public function metabox(): Article_Metabox {
		return $this->metabox;
	}

	/**
	 * Return Admin_Columns controller.
	 *
	 * @return Admin_Columns
	 */
	public function columns(): Admin_Columns {
		return $this->columns;
	}

	/**
	 * Verify bdls-core and environment dependencies at runtime.
	 *
	 * @return bool
	 */
	private function has_satisfied_dependencies(): bool {
		if ( class_exists( '\\BDLS\\Core\\Dependencies' ) ) {
			return \BDLS\Core\Dependencies::check_runtime( 'BDLocalShop Article Manager', self::MIN_CORE_VERSION );
		}

		if ( function_exists( 'add_action' ) ) {
			add_action(
				'admin_notices',
				static function () {
					if ( function_exists( 'current_user_can' ) && ! current_user_can( 'activate_plugins' ) ) {
						return;
					}
					echo '<div class="notice notice-error"><p>';
					echo esc_html__( 'BDLocalShop Article Manager requires BDLocalShop Core (bdls-core) to be active.', 'bdls-article-manager' );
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
			deactivate_plugins( plugin_basename( BDLS_ARTICLE_MANAGER_FILE ) );
		}

		$message = 'BDLocalShop Article Manager requires BDLocalShop Core (bdls-core) to be active.';
		if ( function_exists( 'wp_die' ) ) {
			wp_die( esc_html( $message ) );
		}

		throw new \RuntimeException( $message );
	}
}
