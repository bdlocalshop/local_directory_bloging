<?php
/**
 * Stage 3.4 Responsive CSS, Accessibility, Alt Text, and SEO Compatibility Tests.
 */

declare(strict_types=1);

define( 'ABSPATH', dirname( __DIR__ ) . '/' );

$GLOBALS['bdls_is_singular']     = false;
$GLOBALS['bdls_is_single_post']  = false;
$GLOBALS['bdls_post_meta']       = array();
$GLOBALS['bdls_theme_supports']  = array();

function get_template_directory(): string { return dirname( __DIR__ ) . '/wp-content/themes/bdls-theme'; }
function get_template_directory_uri(): string { return 'http://localhost/BDLocalShop/wp-content/themes/bdls-theme'; }
function get_stylesheet_uri(): string { return get_template_directory_uri() . '/style.css'; }
function add_action( string $t, callable $cb, int $p = 10 ): void {}
function add_filter( string $t, callable $cb, int $p = 10 ): void {}
function add_theme_support( string $f, $a = null ): void { $GLOBALS['bdls_theme_supports'][ $f ] = $a ?? true; }
function add_image_size( string $n, int $w, int $h, bool $c = false ): void {}
function register_nav_menus( array $l ): void {}
function load_theme_textdomain( string $d, string $p = '' ): bool { return true; }
function esc_attr( string $v ): string { return htmlspecialchars( $v, ENT_QUOTES, 'UTF-8' ); }
function esc_html( string $v ): string { return htmlspecialchars( $v, ENT_QUOTES, 'UTF-8' ); }
function esc_url( string $v ): string { return $v; }
function __( string $v, string $d = 'default' ): string { return $v; }
function wp_strip_all_tags( string $v ): string { return strip_tags( $v ); }
function wp_trim_words( string $t, int $len = 55, string $more = '...' ): string { return substr( $t, 0, 120 ); }
function wp_json_encode( $d, int $f = 0 ) { return json_encode( $d, $f ); }
function home_url( string $p = '/' ): string { return 'http://localhost/BDLocalShop' . $p; }
function determine_locale(): string { return 'bn_BD'; }
function get_locale(): string { return 'bn_BD'; }
function get_option( string $n, $d = false ) { return $d; }
function is_singular( string $type = '' ): bool {
	if ( 'post' === $type ) {
		return $GLOBALS['bdls_is_single_post'];
	}
	return $GLOBALS['bdls_is_singular'];
}
function is_category(): bool { return false; }
function is_tag(): bool { return false; }
function is_search(): bool { return false; }
function is_page(): bool { return false; }
function get_queried_object_id(): int { return $GLOBALS['bdls_is_singular'] ? 301 : 0; }
function get_permalink( int $id = 0 ): string { return 'http://localhost/BDLocalShop/sample-story/'; }
function get_the_title( int $id = 0 ): string { return 'Dhaka Handloom Cooperative'; }
function get_the_category(): array { return array(); }
function get_post_field( string $f, int $id ): string { return 'Supporting local weavers in Dhaka.'; }
function get_post_thumbnail_id( int $id ): int { return 301 === $id ? 901 : 0; }
function has_post_thumbnail( int $id = 0 ): bool { return 301 === $id; }
function get_the_post_thumbnail_url( int $id, string $size = 'full' ): string { return 301 === $id ? 'http://localhost/BDLocalShop/wp-content/uploads/handloom.webp' : ''; }
function get_post_meta( int $id, string $k, bool $s = false ) { return $GLOBALS['bdls_post_meta'][ $id ][ $k ] ?? ''; }
function get_the_date( string $f = '', int $id = 0 ): string { return '2026-12-17T20:00:00+06:00'; }
function get_the_modified_date( string $f = '', int $id = 0 ): string { return '2026-12-17T20:30:00+06:00'; }

function bdls_assert( bool $cond, string $msg ): void {
	if ( ! $cond ) {
		fwrite( STDERR, "[FAIL] {$msg}\n" );
		exit( 1 );
	}
	echo "[PASS] {$msg}\n";
}

require_once dirname( __DIR__ ) . '/wp-content/themes/bdls-theme/functions.php';
$theme = \BDLS\Theme\Theme::instance();
$theme->setup();

// 1. Rank Math breadcrumbs theme support registered.
bdls_assert( isset( $GLOBALS['bdls_theme_supports']['rank-math-breadcrumbs'] ), 'Theme registers rank-math-breadcrumbs support' );

// 2. Thumbnail alt text prefers Media Library alt and falls back to title.
$GLOBALS['bdls_post_meta'][901]['_wp_attachment_image_alt'] = 'Bangladeshi weaver working at traditional loom';
bdls_assert( 'Bangladeshi weaver working at traditional loom' === bdls_theme_get_thumbnail_alt( 301 ), 'Thumbnail alt helper returns Media Library alt text' );
bdls_assert( 'Dhaka Handloom Cooperative' === bdls_theme_get_thumbnail_alt( 302 ), 'Thumbnail alt helper falls back to post title when attachment alt is absent' );

// 3. Homepage fallback SEO metadata (canonical, description, Open Graph, Twitter).
ob_start();
$theme->output_language_metadata();
$home_head = (string) ob_get_clean();
bdls_assert( false !== strpos( $home_head, '<link rel="canonical" href="http://localhost/BDLocalShop/">' ), 'Homepage outputs canonical link when SEO plugin is absent' );
bdls_assert( false !== strpos( $home_head, '<meta name="description"' ) && false !== strpos( $home_head, 'og:type" content="website"' ), 'Homepage outputs description and Open Graph website tags' );

// 4. Single post SEO metadata + JSON-LD Article + BreadcrumbList + SEO title filter.
$GLOBALS['bdls_is_singular']    = true;
$GLOBALS['bdls_is_single_post'] = true;
$GLOBALS['bdls_post_meta'][301]['rank_math_title']       = 'Custom SEO Handloom Title';
$GLOBALS['bdls_post_meta'][301]['rank_math_description'] = 'Discover local handloom businesses in Dhaka.';

$title_parts = $theme->filter_document_title_parts( array( 'title' => 'Original' ) );
bdls_assert( 'Custom SEO Handloom Title' === $title_parts['title'], 'Document title filter applies custom SEO title when no SEO plugin is active' );

ob_start();
$theme->output_language_metadata();
$single_head = (string) ob_get_clean();
bdls_assert(
	false !== strpos( $single_head, 'og:type" content="article"' )
	&& false !== strpos( $single_head, 'og:image" content="http://localhost/BDLocalShop/wp-content/uploads/handloom.webp"' )
	&& false !== strpos( $single_head, 'twitter:card" content="summary_large_image"' )
	&& false === strpos( $single_head, '<link rel="canonical"' )
	&& false !== strpos( $single_head, '"@type":"Article"' )
	&& false !== strpos( $single_head, '"@type":"BreadcrumbList"' ),
	'Single post outputs Article/OG/Twitter/JSON-LD without duplicating WP core singular canonical'
);

// 5. Semantic breadcrumbs output.
ob_start();
bdls_theme_breadcrumbs();
$crumb_html = (string) ob_get_clean();
bdls_assert( false !== strpos( $crumb_html, '<nav class="bdls-breadcrumbs"' ) && false !== strpos( $crumb_html, 'aria-current="page"' ), 'Breadcrumbs render accessible nav and ol markup' );

// 6. When Rank Math is active, theme skips duplicate metadata output.
define( 'RANK_MATH_VERSION', '1.0.0' );
$skipped_title = $theme->filter_document_title_parts( array( 'title' => 'Original' ) );
ob_start();
$theme->output_language_metadata();
$rm_head = (string) ob_get_clean();
bdls_assert( 'Original' === $skipped_title['title'] && '' === $rm_head, 'Theme avoids duplicate SEO tags when Rank Math is active' );

// 7. CSS responsive breakpoints and template checks.
$css = (string) file_get_contents( get_template_directory() . '/assets/css/main.css' );
bdls_assert(
	false !== strpos( $css, '@media (min-width: 640px)' )
	&& false !== strpos( $css, '@media (min-width: 768px)' )
	&& false !== strpos( $css, '@media (min-width: 1024px)' )
	&& false !== strpos( $css, '@media (min-width: 1280px)' )
	&& false !== strpos( $css, '@media (prefers-reduced-motion: reduce)' )
	&& false !== strpos( $css, 'min-height: 44px' ),
	'CSS includes mobile, tablet, laptop, desktop, reduced-motion breakpoints and 44px touch targets'
);

$card_php   = (string) file_get_contents( get_template_directory() . '/template-parts/content-card.php' );
$single_php = (string) file_get_contents( get_template_directory() . '/single.php' );
$loop_php   = (string) file_get_contents( get_template_directory() . '/template-parts/archive-loop.php' );
$search_php = (string) file_get_contents( get_template_directory() . '/search.php' );

bdls_assert(
	false !== strpos( $card_php, "'sizes'" )
	&& false !== strpos( $card_php, 'bdls_theme_get_thumbnail_alt' )
	&& false !== strpos( $single_php, "'sizes'" )
	&& false !== strpos( $loop_php, "'heading_tag' => 'h2'" )
	&& false !== strpos( $search_php, "'heading_tag' => 'h2'" ),
	'Templates enforce responsive image sizes, alt helper, and non-skipping heading hierarchy'
);

echo "\nAll Stage 3.4 responsive and SEO tests passed.\n";
