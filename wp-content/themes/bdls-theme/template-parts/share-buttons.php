<?php
/**
 * Lightweight social share links template part.
 *
 * @package BDLS_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$post_id = get_the_ID();
$links   = bdls_theme_social_share_links( $post_id );
?>
<div class="bdls-sidebar-card">
	<h2 class="bdls-sidebar-card__title"><?php echo esc_html( bdls_theme_t( 'শেয়ার করুন', 'Share This Article' ) ); ?></h2>
	<div class="bdls-share-list">
		<?php foreach ( $links as $link ) : ?>
			<a
				class="bdls-share-btn"
				href="<?php echo esc_url( $link['url'] ); ?>"
				target="_blank"
				rel="noopener noreferrer"
			>
				<?php echo esc_html( $link['label'] ); ?>
			</a>
		<?php endforeach; ?>
		<button
			type="button"
			class="bdls-share-btn"
			data-bdls-copy-url="<?php echo esc_url( get_permalink( $post_id ) ); ?>"
			data-bdls-copied-label="<?php echo esc_attr( bdls_theme_t( 'কপি হয়েছে', 'Copied' ) ); ?>"
		>
			<?php echo esc_html( bdls_theme_t( 'লিংক কপি', 'Copy Link' ) ); ?>
		</button>
	</div>
</div>
