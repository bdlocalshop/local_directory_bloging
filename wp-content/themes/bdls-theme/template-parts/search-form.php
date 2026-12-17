<?php
/**
 * Reusable accessible search form.
 *
 * @package BDLS_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$input_id    = isset( $args['input_id'] ) ? (string) $args['input_id'] : 'bdls-search-input';
$placeholder = bdls_theme_t( 'স্থানীয় ব্যবসা, গল্প বা বিষয় খুঁজুন...', 'Search local businesses, stories, or topics...' );
$btn_label   = bdls_theme_t( 'খুঁজুন', 'Search' );
?>
<form role="search" method="get" class="bdls-search-form" action="<?php echo esc_url( bdls_theme_home_url() ); ?>">
	<label class="bdls-sr-only" for="<?php echo esc_attr( $input_id ); ?>">
		<?php echo esc_html( bdls_theme_t( 'অনুসন্ধান করুন', 'Search BDLocalShop' ) ); ?>
	</label>
	<input
		id="<?php echo esc_attr( $input_id ); ?>"
		type="search"
		class="bdls-search-form__input"
		placeholder="<?php echo esc_attr( $placeholder ); ?>"
		value="<?php echo esc_attr( get_search_query() ); ?>"
		name="s"
	>
	<button type="submit" class="bdls-btn bdls-btn--primary"><?php echo esc_html( $btn_label ); ?></button>
</form>
