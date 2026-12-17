<?php
/**
 * WordPress Media Library integration and validation for BDLocalShop Article Manager.
 *
 * @package BDLS_Article_Manager
 */

namespace BDLS\ArticleManager;

use BDLS\Core\Config;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Enforces JPG/JPEG/PNG/WebP + file size rules and provides native Media Library helpers.
 */
final class Media_Manager {

	public const NONCE_ACTION = 'bdls_save_article_media';
	public const NONCE_NAME   = 'bdls_article_media_nonce';

	/**
	 * Register WordPress Media Library and post editor media hooks.
	 *
	 * @return void
	 */
	public function register(): void {
		add_filter( 'wp_handle_upload_prefilter', array( $this, 'validate_media_upload' ) );
		add_filter( 'upload_mimes', array( $this, 'filter_upload_mimes' ) );
		add_action( 'add_meta_boxes', array( $this, 'add_meta_box' ) );
		add_action( 'save_post_post', array( $this, 'save' ), 10, 2 );
		add_filter( 'manage_media_columns', array( $this, 'add_media_columns' ) );
		add_action( 'manage_media_custom_column', array( $this, 'render_media_column' ), 10, 2 );
	}

	/**
	 * Restrict media uploads to supported image MIME types (JPG, JPEG, PNG, WebP).
	 *
	 * @param array<string, string> $mimes Allowed MIME types keyed by extension.
	 * @return array<string, string>
	 */
	public function filter_upload_mimes( array $mimes ): array {
		return array(
			'jpg|jpeg|jpe' => 'image/jpeg',
			'png'          => 'image/png',
			'webp'         => 'image/webp',
		);
	}

	/**
	 * Validate uploaded file type, extension, and size using bdls-core Media_Service.
	 *
	 * @param array<string, mixed> $file Upload file data passed by wp_handle_upload_prefilter.
	 * @return array<string, mixed>
	 */
	public function validate_media_upload( array $file ): array {
		if ( ! empty( $file['error'] ) && UPLOAD_ERR_OK !== (int) $file['error'] ) {
			return $file;
		}

		$result = bdls_core()->media()->validate_upload_array( $file );
		if ( is_wp_error( $result ) ) {
			$file['error'] = $result->get_error_message();
		}

		return $file;
	}

	/**
	 * Register the BDLocalShop Featured & Inline Media meta box on native posts.
	 *
	 * @return void
	 */
	public function add_meta_box(): void {
		add_meta_box(
			'bdls_article_media_box',
			__( 'BDLocalShop Media & Featured Image', 'bdls-article-manager' ),
			array( $this, 'render' ),
			'post',
			'side',
			'default'
		);
	}

	/**
	 * Render featured image preview, upload/replace/remove controls, alt/caption inputs, and inline inserter.
	 *
	 * @param \WP_Post $post Current post object.
	 * @return void
	 */
	public function render( \WP_Post $post ): void {
		$featured  = bdls_core()->media()->get_featured( (int) $post->ID );
		$media_id  = $featured ? (int) $featured['media_id'] : 0;
		$preview   = $featured ? (string) $featured['url'] : '';
		$alt_text  = $featured ? (string) $featured['alt_text'] : '';
		$caption   = $featured ? (string) $featured['caption'] : '';
		$max_mb    = (int) round( bdls_core()->media()->get_max_upload_bytes() / ( 1024 * 1024 ) );
		$has_image = $media_id > 0 && '' !== $preview;

		wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME );
		?>
		<div class="bdls-media-box" data-bdls-media-box>
			<input type="hidden" id="bdls_featured_media_id" name="bdls_featured_media_id" value="<?php echo esc_attr( (string) $media_id ); ?>">
			<input type="hidden" id="bdls_featured_media_dirty" name="bdls_featured_media_dirty" value="0">

			<div class="bdls-media-preview" <?php echo $has_image ? '' : 'hidden'; ?>>
				<img id="bdls_featured_preview_img" src="<?php echo esc_url( $preview ); ?>" alt="<?php echo esc_attr( $alt_text ); ?>">
			</div>

			<p class="description">
				<?php
				echo esc_html(
					sprintf(
						/* translators: %d: max upload size in MB */
						__( 'WordPress Media Library • Allowed: JPG, JPEG, PNG, WebP • Max %d MB', 'bdls-article-manager' ),
						$max_mb
					)
				);
				?>
			</p>

			<p class="bdls-media-buttons">
				<button type="button" class="button button-secondary" id="bdls_select_featured_btn">
					<?php
					echo $has_image
						? esc_html__( 'Replace Featured Image', 'bdls-article-manager' )
						: esc_html__( 'Select / Upload Featured Image', 'bdls-article-manager' );
					?>
				</button>
				<button type="button" class="button-link-delete" id="bdls_remove_featured_btn" <?php echo $has_image ? '' : 'hidden'; ?>>
					<?php esc_html_e( 'Remove', 'bdls-article-manager' ); ?>
				</button>
			</p>

			<p>
				<label for="bdls_featured_alt_text"><strong><?php esc_html_e( 'Featured Image Alt Text', 'bdls-article-manager' ); ?></strong></label><br>
				<input
					type="text"
					id="bdls_featured_alt_text"
					name="bdls_featured_alt_text"
					class="widefat"
					value="<?php echo esc_attr( $alt_text ); ?>"
					placeholder="<?php esc_attr_e( 'Accessible description of image', 'bdls-article-manager' ); ?>"
				>
			</p>

			<p>
				<label for="bdls_featured_caption"><strong><?php esc_html_e( 'Featured Image Caption', 'bdls-article-manager' ); ?></strong></label><br>
				<textarea
					id="bdls_featured_caption"
					name="bdls_featured_caption"
					class="widefat"
					rows="2"
					placeholder="<?php esc_attr_e( 'Optional image caption', 'bdls-article-manager' ); ?>"
				><?php echo esc_textarea( $caption ); ?></textarea>
			</p>

			<hr>

			<p>
				<button type="button" class="button" id="bdls_insert_inline_btn">
					<?php esc_html_e( 'Insert Inline Image', 'bdls-article-manager' ); ?>
				</button>
			</p>
		</div>
		<?php
	}

	/**
	 * Persist featured image selection/replacement and attachment alt/caption safely.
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

		$media_id = isset( $_POST['bdls_featured_media_id'] ) ? absint( $_POST['bdls_featured_media_id'] ) : 0;
		$is_dirty = isset( $_POST['bdls_featured_media_dirty'] ) && '1' === (string) $_POST['bdls_featured_media_dirty'];

		if ( $is_dirty ) {
			bdls_core()->media()->assign_featured( $post_id, $media_id );
		}

		$target_media_id = $media_id > 0 ? $media_id : (int) get_post_thumbnail_id( $post_id );
		if ( $target_media_id > 0 && current_user_can( 'edit_post', $target_media_id ) ) {
			$meta_update = array();
			if ( isset( $_POST['bdls_featured_alt_text'] ) ) {
				$meta_update['alt_text'] = sanitize_text_field( wp_unslash( $_POST['bdls_featured_alt_text'] ) );
			}
			if ( isset( $_POST['bdls_featured_caption'] ) ) {
				$meta_update['caption'] = sanitize_textarea_field( wp_unslash( $_POST['bdls_featured_caption'] ) );
			}
			if ( ! empty( $meta_update ) ) {
				bdls_core()->media()->update_metadata( $target_media_id, $meta_update );
			}
		}
	}

	/**
	 * Add Alt Text & Caption status column to Media Library list view.
	 *
	 * @param array<string, string> $columns Existing Media Library columns.
	 * @return array<string, string>
	 */
	public function add_media_columns( array $columns ): array {
		$columns['bdls_media_meta'] = __( 'Alt & Caption', 'bdls-article-manager' );
		return $columns;
	}

	/**
	 * Render Media Library Alt & Caption status cell safely.
	 *
	 * @param string $column  Column key.
	 * @param int    $media_id Attachment ID.
	 * @return void
	 */
	public function render_media_column( string $column, int $media_id ): void {
		if ( 'bdls_media_meta' !== $column ) {
			return;
		}

		$media = bdls_core()->media()->get( $media_id );
		if ( is_wp_error( $media ) ) {
			echo '<span class="bdls-badge-muted">&mdash;</span>';
			return;
		}

		$has_alt = '' !== $media['alt_text'];
		if ( $has_alt ) {
			echo '<span class="bdls-badge-ok">' . esc_html__( 'Alt Ready', 'bdls-article-manager' ) . '</span>';
		} else {
			echo '<span class="bdls-badge-partial">' . esc_html__( 'Missing Alt', 'bdls-article-manager' ) . '</span>';
		}
	}
}
