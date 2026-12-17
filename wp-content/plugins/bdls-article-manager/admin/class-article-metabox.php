<?php
/**
 * Gutenberg-compatible SEO & editorial metadata box for WordPress posts.
 *
 * @package BDLS_Article_Manager
 */

namespace BDLS\ArticleManager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Adds SEO Title and SEO Description fields to the native post editor (Gutenberg & Classic).
 */
final class Article_Metabox {

	public const NONCE_ACTION = 'bdls_save_article_seo';
	public const NONCE_NAME   = 'bdls_article_seo_nonce';

	/**
	 * Register WordPress editor hooks.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'register_rest_meta' ) );
		add_action( 'add_meta_boxes', array( $this, 'add_meta_boxes' ) );
		add_action( 'save_post_post', array( $this, 'save' ), 10, 2 );
	}

	/**
	 * Expose BDLS SEO post meta cleanly to Gutenberg REST requests with strict capability checks.
	 *
	 * @return void
	 */
	public function register_rest_meta(): void {
		if ( ! function_exists( 'register_post_meta' ) ) {
			return;
		}

		$auth_callback = static function ( bool $allowed, string $meta_key, int $post_id ): bool {
			return current_user_can( 'edit_post', $post_id );
		};

		register_post_meta(
			'post',
			'_bdls_seo_title',
			array(
				'type'              => 'string',
				'single'            => true,
				'show_in_rest'      => true,
				'sanitize_callback' => 'sanitize_text_field',
				'auth_callback'     => $auth_callback,
			)
		);

		register_post_meta(
			'post',
			'_bdls_seo_description',
			array(
				'type'              => 'string',
				'single'            => true,
				'show_in_rest'      => true,
				'sanitize_callback' => 'sanitize_textarea_field',
				'auth_callback'     => $auth_callback,
			)
		);
	}

	/**
	 * Register the BDLocalShop SEO & Article Info meta box on native posts.
	 *
	 * @return void
	 */
	public function add_meta_boxes(): void {
		add_meta_box(
			'bdls_article_seo_box',
			__( 'BDLocalShop SEO & Article Info', 'bdls-article-manager' ),
			array( $this, 'render' ),
			'post',
			'normal',
			'high'
		);
	}

	/**
	 * Render the meta box form fields.
	 *
	 * @param \WP_Post $post Current post object.
	 * @return void
	 */
	public function render( \WP_Post $post ): void {
		$core             = bdls_core();
		$seo              = $core->seo()->get_meta( (int) $post->ID );
		$polylang_active  = $core->languages()->is_polylang_active();
		$current_lang     = $core->languages()->get_post_language( (int) $post->ID );
		$rank_math_active = $core->seo()->is_rank_math_active();

		wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME );
		?>
		<div class="bdls-metabox">
			<p class="bdls-metabox__status">
				<strong><?php esc_html_e( 'Language:', 'bdls-article-manager' ); ?></strong>
				<?php
				if ( $polylang_active ) {
					echo esc_html( $current_lang ? strtoupper( $current_lang ) : __( 'Select language in Polylang panel', 'bdls-article-manager' ) );
				} else {
					esc_html_e( 'Polylang Free is not active (Bangla default)', 'bdls-article-manager' );
				}
				?>
				&nbsp;|&nbsp;
				<strong><?php esc_html_e( 'SEO Sync:', 'bdls-article-manager' ); ?></strong>
				<?php
				echo $rank_math_active
					? esc_html__( 'Synced with Rank Math Free', 'bdls-article-manager' )
					: esc_html__( 'Built-in BDLocalShop SEO', 'bdls-article-manager' );
				?>
			</p>

			<p>
				<label for="bdls_seo_title"><strong><?php esc_html_e( 'SEO Title (Optional)', 'bdls-article-manager' ); ?></strong></label><br>
				<input
					type="text"
					id="bdls_seo_title"
					name="bdls_seo_title"
					class="large-text"
					maxlength="160"
					value="<?php echo esc_attr( $seo['title'] ); ?>"
					placeholder="<?php esc_attr_e( 'Leave blank to use the article title', 'bdls-article-manager' ); ?>"
				>
			</p>

			<p>
				<label for="bdls_seo_description"><strong><?php esc_html_e( 'SEO Meta Description (Optional)', 'bdls-article-manager' ); ?></strong></label><br>
				<textarea
					id="bdls_seo_description"
					name="bdls_seo_description"
					class="large-text"
					rows="3"
					maxlength="320"
					placeholder="<?php esc_attr_e( 'Concise summary for search engines and social sharing', 'bdls-article-manager' ); ?>"
				><?php echo esc_textarea( $seo['description'] ); ?></textarea>
			</p>
		</div>
		<?php
	}

	/**
	 * Validate nonce and capability, then persist SEO fields via bdls-core SEO_Service.
	 *
	 * @param int      $post_id Post ID.
	 * @param \WP_Post $post    Post object.
	 * @return void
	 */
	public function save( int $post_id, \WP_Post $post ): void {
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		if ( function_exists( 'wp_is_post_revision' ) && wp_is_post_revision( $post_id ) ) {
			return;
		}

		if ( ! isset( $_POST[ self::NONCE_NAME ] ) ) {
			return;
		}

		$nonce = sanitize_text_field( wp_unslash( $_POST[ self::NONCE_NAME ] ) );
		if ( ! wp_verify_nonce( $nonce, self::NONCE_ACTION ) ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$seo_payload = array();
		if ( isset( $_POST['bdls_seo_title'] ) ) {
			$seo_payload['title'] = sanitize_text_field( wp_unslash( $_POST['bdls_seo_title'] ) );
		}
		if ( isset( $_POST['bdls_seo_description'] ) ) {
			$seo_payload['description'] = sanitize_textarea_field( wp_unslash( $_POST['bdls_seo_description'] ) );
		}

		if ( ! empty( $seo_payload ) ) {
			bdls_core()->seo()->save_meta( $post_id, $seo_payload );
		}
	}
}
