<?php
/**
 * Post list table columns enhancement for BDLocalShop Article Manager.
 *
 * @package BDLS_Article_Manager
 */

namespace BDLS\ArticleManager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Displays SEO readiness and language status in WordPress All Articles table.
 */
final class Admin_Columns {

	/**
	 * Register post column filters.
	 *
	 * @return void
	 */
	public function register(): void {
		add_filter( 'manage_post_posts_columns', array( $this, 'add_columns' ) );
		add_action( 'manage_post_posts_custom_column', array( $this, 'render_column' ), 10, 2 );
	}

	/**
	 * Add BDLocalShop columns to native posts table.
	 *
	 * @param array<string, string> $columns Existing columns.
	 * @return array<string, string>
	 */
	public function add_columns( array $columns ): array {
		if ( ! bdls_core()->languages()->is_polylang_active() ) {
			$columns['bdls_lang'] = __( 'Language', 'bdls-article-manager' );
		}
		$columns['bdls_seo'] = __( 'SEO Metadata', 'bdls-article-manager' );
		return $columns;
	}

	/**
	 * Render custom column cells safely.
	 *
	 * @param string $column  Column key.
	 * @param int    $post_id Post ID.
	 * @return void
	 */
	public function render_column( string $column, int $post_id ): void {
		if ( 'bdls_lang' === $column ) {
			$lang = bdls_core()->languages()->get_post_language( $post_id );
			echo esc_html( $lang ? strtoupper( $lang ) : __( 'BN (Default)', 'bdls-article-manager' ) );
			return;
		}

		if ( 'bdls_seo' === $column ) {
			$seo       = bdls_core()->seo()->get_meta( $post_id );
			$has_title = '' !== $seo['title'];
			$has_desc  = '' !== $seo['description'];

			if ( $has_title && $has_desc ) {
				echo '<span class="bdls-badge-ok">' . esc_html__( 'Complete', 'bdls-article-manager' ) . '</span>';
			} elseif ( $has_title || $has_desc ) {
				echo '<span class="bdls-badge-partial">' . esc_html__( 'Partial', 'bdls-article-manager' ) . '</span>';
			} else {
				echo '<span class="bdls-badge-muted">' . esc_html__( 'Default', 'bdls-article-manager' ) . '</span>';
			}
		}
	}
}
