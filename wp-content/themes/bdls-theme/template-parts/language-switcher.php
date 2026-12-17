<?php
/**
 * Accessible Bangla / English language switcher pill.
 *
 * @package BDLS_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$switcher = bdls_theme_get_language_switcher_items();
?>
<nav class="bdls-lang-switch" aria-label="<?php echo esc_attr( bdls_theme_t( 'ভাষা নির্বাচন', 'Language Switcher' ) ); ?>">
	<?php foreach ( $switcher['items'] as $item ) : ?>
		<a
			href="<?php echo esc_url( $item['url'] ); ?>"
			class="bdls-lang-switch__item <?php echo $item['current'] ? 'is-active' : ''; ?>"
			lang="<?php echo esc_attr( $item['slug'] ); ?>"
			hreflang="<?php echo esc_attr( $item['slug'] ); ?>"
			<?php echo $item['current'] ? 'aria-current="true"' : ''; ?>
			<?php echo ( ! $switcher['available'] && ! $item['current'] ) ? 'title="' . esc_attr( bdls_theme_t( 'বহুভাষিক সমর্থনের জন্য Polylang সক্রিয় করুন', 'Activate Polylang for language switching' ) ) . '"' : ''; ?>
		>
			<?php echo esc_html( $item['label'] ); ?>
		</a>
	<?php endforeach; ?>
</nav>
