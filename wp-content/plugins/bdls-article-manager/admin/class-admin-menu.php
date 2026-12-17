<?php
/**
 * Admin menu and submenus registration for BDLocalShop Article Manager.
 *
 * @package BDLS_Article_Manager
 */

namespace BDLS\ArticleManager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the "BD Local Shop" top-level menu and article management submenus.
 */
final class Admin_Menu {

	public const MENU_SLUG     = 'bdls-dashboard';
	public const SETTINGS_SLUG = 'bdls-settings';

	private Dashboard_Page $dashboard;
	private Settings_Page $settings;

	/**
	 * Constructor.
	 *
	 * @param Dashboard_Page $dashboard Dashboard renderer.
	 * @param Settings_Page  $settings  Settings renderer.
	 */
	public function __construct( Dashboard_Page $dashboard, Settings_Page $settings ) {
		$this->dashboard = $dashboard;
		$this->settings  = $settings;
	}

	/**
	 * Hook into WordPress admin_menu.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'admin_menu', array( $this, 'add_menu_pages' ) );
	}

	/**
	 * Register top-level menu and submenus per PRD Section 8.1.
	 *
	 * @return void
	 */
	public function add_menu_pages(): void {
		add_menu_page(
			__( 'BD Local Shop', 'bdls-article-manager' ),
			__( 'BD Local Shop', 'bdls-article-manager' ),
			'edit_posts',
			self::MENU_SLUG,
			array( $this->dashboard, 'render' ),
			'dashicons-store',
			25
		);

		add_submenu_page(
			self::MENU_SLUG,
			__( 'Dashboard', 'bdls-article-manager' ),
			__( 'Dashboard', 'bdls-article-manager' ),
			'edit_posts',
			self::MENU_SLUG,
			array( $this->dashboard, 'render' )
		);

		add_submenu_page(
			self::MENU_SLUG,
			__( 'All Articles', 'bdls-article-manager' ),
			__( 'All Articles', 'bdls-article-manager' ),
			'edit_posts',
			'edit.php'
		);

		add_submenu_page(
			self::MENU_SLUG,
			__( 'Add New Article', 'bdls-article-manager' ),
			__( 'Add New Article', 'bdls-article-manager' ),
			'edit_posts',
			'post-new.php'
		);

		add_submenu_page(
			self::MENU_SLUG,
			__( 'Scheduled Articles', 'bdls-article-manager' ),
			__( 'Scheduled Articles', 'bdls-article-manager' ),
			'edit_posts',
			'edit.php?post_status=future&post_type=post'
		);

		add_submenu_page(
			self::MENU_SLUG,
			__( 'Drafts', 'bdls-article-manager' ),
			__( 'Drafts', 'bdls-article-manager' ),
			'edit_posts',
			'edit.php?post_status=draft&post_type=post'
		);

		add_submenu_page(
			self::MENU_SLUG,
			__( 'Published Articles', 'bdls-article-manager' ),
			__( 'Published Articles', 'bdls-article-manager' ),
			'edit_posts',
			'edit.php?post_status=publish&post_type=post'
		);

		add_submenu_page(
			self::MENU_SLUG,
			__( 'Media', 'bdls-article-manager' ),
			__( 'Media', 'bdls-article-manager' ),
			'upload_files',
			'upload.php'
		);

		add_submenu_page(
			self::MENU_SLUG,
			__( 'Settings', 'bdls-article-manager' ),
			__( 'Settings', 'bdls-article-manager' ),
			'manage_options',
			self::SETTINGS_SLUG,
			array( $this->settings, 'render' )
		);
	}
}
