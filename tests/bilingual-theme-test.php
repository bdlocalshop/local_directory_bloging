<?php
/**
 * Bilingual compatibility tests for bdls-theme (Stage 3.3).
 */

declare(strict_types=1);

define( 'ABSPATH', dirname( __DIR__ ) . '/' );

$GLOBALS['bdls_lang']      = 'bn';
$GLOBALS['bdls_pll_on']    = true;
$GLOBALS['bdls_enqueued']  = array();
$GLOBALS['bdls_filters']   = array();
$GLOBALS['bdls_actions']   = array();

function get_template_directory(): string { return dirname( __DIR__ ) . '/wp-content/themes/bdls-theme'; }
function get_template_directory_uri(): string { return 'http://localhost/BDLocalShop/wp-content/themes/bdls-theme'; }
function get_stylesheet_uri(): string { return get_template_directory_uri() . '/style.css'; }
function add_action( string $tag, callable $cb, int $p = 10 ): void { $GLOBALS['bdls_actions'][ $tag ][] = $cb; }
function add_filter( string $tag, callable $cb, int $p = 10 ): void { $GLOBALS['bdls_filters'][ $tag ][] = $cb; }
function esc_attr( string $v ): string { return htmlspecialchars( $v, ENT_QUOTES, 'UTF-8' ); }
function esc_url( string $v ): string { return $v; }
function wp_json_encode( $d, int $f = 0 ) { return json_encode( $d, $f ); }
function is_singular( string $t = '' ): bool { return false; }
function is_category(): bool { return false; }
function is_tag(): bool { return false; }
function is_search(): bool { return false; }
function is_page(): bool { return false; }
function esc_html__( string $v, string $d = 'default' ): string { return $v; }
function __( string $v, string $d = 'default' ): string { return $v; }
function current_user_can( string $cap ): bool { return true; }
function home_url( string $path = '/' ): string { return 'http://localhost/BDLocalShop' . $path; }
function determine_locale(): string { return 'en' === $GLOBALS['bdls_lang'] ? 'en_US' : 'bn_BD'; }
function get_locale(): string { return determine_locale(); }
function get_option( string $name, $default = false ) { return $default; }
if ( ! class_exists( 'WP_Post' ) ) {
	class WP_Post {
		public int $ID = 0;
	}
}
function get_pages( array $args = array() ): array {
	$p = new WP_Post();
	$p->ID = 201;
	return array( $p );
}
function get_post_status( int $id ): string { return 'publish'; }
function get_permalink( int $id ): string {
	return 202 === $id ? 'http://localhost/BDLocalShop/en/about-us/' : 'http://localhost/BDLocalShop/about-us/';
}
function pll_current_language( string $field = 'slug' ) {
	return $GLOBALS['bdls_pll_on'] ? $GLOBALS['bdls_lang'] : false;
}
function pll_home_url( string $lang = '' ): string {
	if ( ! $GLOBALS['bdls_pll_on'] ) {
		return '';
	}
	return 'en' === $lang ? 'http://localhost/BDLocalShop/en/' : 'http://localhost/BDLocalShop/';
}
function pll_get_post( int $id, string $lang = '' ): int {
	return ( $GLOBALS['bdls_pll_on'] && 201 === $id && 'en' === $lang ) ? 202 : $id;
}
function pll_get_post_translations( int $id ): array {
	if ( ! $GLOBALS['bdls_pll_on'] ) {
		return array();
	}
	return array( 'bn' => 201, 'en' => 202 );
}
function pll_the_languages( array $args = array() ): array {
	if ( ! $GLOBALS['bdls_pll_on'] ) {
		return array();
	}
	return array(
		'bn' => array(
			'slug'           => 'bn',
			'name'           => 'বাংলা',
			'url'            => 'http://localhost/BDLocalShop/',
			'current_lang'   => 'bn' === $GLOBALS['bdls_lang'],
			'no_translation' => false,
		),
		'en' => array(
			'slug'           => 'en',
			'name'           => 'English',
			'url'            => 'http://localhost/BDLocalShop/en/',
			'current_lang'   => 'en' === $GLOBALS['bdls_lang'],
			'no_translation' => false,
		),
	);
}

function bdls_assert( bool $cond, string $msg ): void {
	if ( ! $cond ) {
		fwrite( STDERR, "[FAIL] {$msg}\n" );
		exit( 1 );
	}
	echo "[PASS] {$msg}\n";
}

require_once dirname( __DIR__ ) . '/wp-content/themes/bdls-theme/functions.php';
$theme = \BDLS\Theme\Theme::instance();

// 1. Default Bangla mode with Polylang active.
bdls_assert( 'bn' === bdls_theme_get_lang(), 'Default active language is bn' );
bdls_assert( 'http://localhost/BDLocalShop/' === bdls_theme_home_url(), 'Bangla home URL resolves cleanly' );
bdls_assert( 'lang="bn-BD"' === $theme->filter_language_attributes( 'lang="en-US"' ), 'HTML lang attribute normalizes to bn-BD in Bangla mode' );
bdls_assert( 'http://localhost/BDLocalShop/about-us/' === bdls_theme_get_template_page_url( 'page-templates/template-about.php' ), 'Bangla template page URL resolves to Bangla page' );

$switcher_bn = bdls_theme_get_language_switcher_items();
bdls_assert( $switcher_bn['available'] && 2 === count( $switcher_bn['items'] ) && $switcher_bn['items'][0]['current'], 'Language switcher marks Bangla active when bn is current' );

// 2. Secondary English mode with Polylang active.
$GLOBALS['bdls_lang'] = 'en';
bdls_assert( 'en' === bdls_theme_get_lang(), 'Active language switches to en' );
bdls_assert( 'http://localhost/BDLocalShop/en/' === bdls_theme_home_url(), 'English home URL resolves to /en/' );
bdls_assert( 'lang="en-US"' === $theme->filter_language_attributes( 'lang="bn-BD"' ), 'HTML lang attribute switches to en-US in English mode' );
bdls_assert( 'http://localhost/BDLocalShop/en/about-us/' === bdls_theme_get_template_page_url( 'page-templates/template-about.php' ), 'English template page URL resolves to translated English page' );

$translations = bdls_theme_get_post_translations( 202 );
bdls_assert( isset( $translations['bn'] ) && 'বাংলায় পড়ুন' === $translations['bn']['label'], 'Translated post link offers Bangla reading option when viewing English post' );

$brand_en = bdls_theme_get_brand_copy();
bdls_assert( 'Discover Local. Support Local.' === $brand_en['slogan'], 'English brand copy switches cleanly' );

ob_start();
$theme->output_language_metadata();
$meta_out = (string) ob_get_clean();
bdls_assert( false !== strpos( $meta_out, 'og:locale" content="en_US"' ) && false !== strpos( $meta_out, 'og:locale:alternate" content="bn_BD"' ), 'Language Open Graph locale metadata outputs accurately' );

// 3. Polylang unavailable fallback notice (no conflicting translation engine).
$GLOBALS['bdls_pll_on'] = false;
$GLOBALS['bdls_lang']   = 'bn';
$switcher_off = bdls_theme_get_language_switcher_items();
bdls_assert( false === $switcher_off['available'] && 'bn' === bdls_theme_get_lang(), 'Without Polylang, switcher reports unavailability and retains Bangla default' );

ob_start();
$theme->maybe_render_polylang_notice();
$notice = (string) ob_get_clean();
bdls_assert( false !== strpos( $notice, 'Polylang Free is not active' ), 'Admin notice clearly explains Polylang Free limitation' );

echo "\nAll Stage 3.3 bilingual compatibility tests passed.\n";
