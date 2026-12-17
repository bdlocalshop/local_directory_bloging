<?php
/**
 * Presentation bootstrap class for BDLocalShop Theme.
 *
 * @package BDLS_Theme
 */

namespace BDLS\Theme;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers theme supports, navigation locations, customizer options, and frontend assets.
 */
final class Theme {

	private static ?Theme $instance = null;

	/**
	 * Return singleton instance.
	 *
	 * @return Theme
	 */
	public static function instance(): Theme {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Private constructor.
	 */
	private function __construct() {}

	/**
	 * Register WordPress theme hooks.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'after_setup_theme', array( $this, 'setup' ) );
		add_action( 'init', array( $this, 'register_polylang_strings' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'wp_head', array( $this, 'output_language_metadata' ), 5 );
		add_action( 'admin_notices', array( $this, 'maybe_render_polylang_notice' ) );
		add_action( 'customize_register', array( $this, 'register_customizer' ) );
		add_filter( 'body_class', array( $this, 'filter_body_class' ) );
		add_filter( 'language_attributes', array( $this, 'filter_language_attributes' ) );
		add_filter( 'document_title_parts', array( $this, 'filter_document_title_parts' ) );
	}

	/**
	 * Configure theme supports, image sizes, and navigation menus.
	 *
	 * @return void
	 */
	public function setup(): void {
		load_theme_textdomain( 'bdls-theme', BDLS_THEME_DIR . '/languages' );

		add_theme_support( 'title-tag' );
		add_theme_support( 'post-thumbnails' );
		add_theme_support( 'responsive-embeds' );
		add_theme_support( 'align-wide' );
		add_theme_support( 'wp-block-styles' );
		add_theme_support( 'automatic-feed-links' );
		add_theme_support( 'rank-math-breadcrumbs' );
		add_theme_support(
			'custom-logo',
			array(
				'height'      => 80,
				'width'       => 240,
				'flex-height' => true,
				'flex-width'  => true,
			)
		);
		add_theme_support(
			'html5',
			array(
				'search-form',
				'comment-form',
				'comment-list',
				'gallery',
				'caption',
				'style',
				'script',
			)
		);

		if ( function_exists( 'add_image_size' ) ) {
			add_image_size( 'bdls-card', 640, 360, true );
			add_image_size( 'bdls-hero', 1200, 675, true );
		}

		register_nav_menus(
			array(
				'primary' => __( 'Primary Navigation', 'bdls-theme' ),
				'utility' => __( 'Top Utility Navigation', 'bdls-theme' ),
				'footer'  => __( 'Footer Navigation', 'bdls-theme' ),
			)
		);
	}

	/**
	 * Enqueue frontend fonts, stylesheets, and lightweight vanilla JS.
	 *
	 * @return void
	 */
	public function enqueue_assets(): void {
		wp_enqueue_style(
			'bdls-google-fonts',
			'https://fonts.googleapis.com/css2?family=Noto+Sans+Bengali:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap',
			array(),
			null
		);

		wp_enqueue_style(
			'bdls-theme-style',
			get_stylesheet_uri(),
			array(),
			BDLS_THEME_VERSION
		);

		wp_enqueue_style(
			'bdls-theme-main',
			BDLS_THEME_URI . '/assets/css/main.css',
			array( 'bdls-theme-style' ),
			BDLS_THEME_VERSION
		);

		wp_enqueue_script(
			'bdls-theme-main',
			BDLS_THEME_URI . '/assets/js/main.js',
			array(),
			BDLS_THEME_VERSION,
			true
		);
	}

	/**
	 * Register lightweight presentation settings in WordPress Customizer.
	 *
	 * @param \WP_Customize_Manager $wp_customize Customizer manager instance.
	 * @return void
	 */
	public function register_customizer( $wp_customize ): void {
		$wp_customize->add_section(
			'bdls_homepage_section',
			array(
				'title'    => __( 'BDLocalShop Homepage & Contact', 'bdls-theme' ),
				'priority' => 30,
			)
		);

		$wp_customize->add_setting(
			'bdls_featured_category',
			array(
				'default'           => 0,
				'sanitize_callback' => 'absint',
			)
		);
		$wp_customize->add_control(
			'bdls_featured_category',
			array(
				'label'       => __( 'Featured Category ID (0 = sticky/latest)', 'bdls-theme' ),
				'section'     => 'bdls_homepage_section',
				'type'        => 'number',
				'input_attrs' => array( 'min' => 0 ),
			)
		);

		$wp_customize->add_setting(
			'bdls_stories_category',
			array(
				'default'           => 0,
				'sanitize_callback' => 'absint',
			)
		);
		$wp_customize->add_control(
			'bdls_stories_category',
			array(
				'label'       => __( 'Local Business Stories Category ID (0 = latest)', 'bdls-theme' ),
				'section'     => 'bdls_homepage_section',
				'type'        => 'number',
				'input_attrs' => array( 'min' => 0 ),
			)
		);

		$wp_customize->add_setting(
			'bdls_show_newsletter',
			array(
				'default'           => true,
				'sanitize_callback' => 'wp_validate_boolean',
			)
		);
		$wp_customize->add_control(
			'bdls_show_newsletter',
			array(
				'label'   => __( 'Show Newsletter Section on Homepage', 'bdls-theme' ),
				'section' => 'bdls_homepage_section',
				'type'    => 'checkbox',
			)
		);

		$wp_customize->add_setting(
			'bdls_contact_email',
			array(
				'default'           => 'info@bdlocalshop.com',
				'sanitize_callback' => 'sanitize_email',
			)
		);
		$wp_customize->add_control(
			'bdls_contact_email',
			array(
				'label'   => __( 'Public Contact Email', 'bdls-theme' ),
				'section' => 'bdls_homepage_section',
				'type'    => 'email',
			)
		);
	}

	/**
	 * Append active language class (`bdls-lang-bn` or `bdls-lang-en`) to body.
	 *
	 * @param string[] $classes Existing body classes.
	 * @return string[]
	 */
	public function filter_body_class( array $classes ): array {
		$lang      = function_exists( 'bdls_theme_get_lang' ) ? bdls_theme_get_lang() : 'bn';
		$classes[] = 'bdls-lang-' . $lang;
		return $classes;
	}

	/**
	 * Ensure `<html lang="...">` accurately reflects active Bangla (`bn-BD`) or English (`en-US`) language.
	 *
	 * @param string $output Existing HTML language attributes string.
	 * @return string
	 */
	public function filter_language_attributes( string $output ): string {
		$lang   = function_exists( 'bdls_theme_get_lang' ) ? bdls_theme_get_lang() : 'bn';
		$locale = ( 'en' === $lang ) ? 'en-US' : 'bn-BD';

		if ( preg_match( '/\blang="[^"]*"/', $output ) ) {
			return (string) preg_replace( '/\blang="[^"]*"/', 'lang="' . esc_attr( $locale ) . '"', $output, 1 );
		}

		return trim( $output . ' lang="' . esc_attr( $locale ) . '"' );
	}

	/**
	 * Register official theme strings with Polylang Free when active.
	 *
	 * @return void
	 */
	public function register_polylang_strings(): void {
		if ( ! function_exists( 'pll_register_string' ) ) {
			return;
		}

		pll_register_string( 'bdls_slogan_bn', 'স্থানীয়কে জানুন, স্থানীয়কে এগিয়ে নিন।', 'BDLocalShop' );
		pll_register_string( 'bdls_motto_bn', 'চেনা মানুষের সাথে ব্যবসা করুন, বিশ্বাসের সাথে এগিয়ে চলুন।', 'BDLocalShop' );
		pll_register_string( 'bdls_slogan_en', 'Discover Local. Support Local.', 'BDLocalShop' );
		pll_register_string( 'bdls_motto_en', 'Do Business with People You Know and Trust.', 'BDLocalShop' );
	}

	/**
	 * Apply optional custom SEO title on singular pages when no SEO plugin is active.
	 *
	 * @param array<string, string> $parts Document title parts.
	 * @return array<string, string>
	 */
	public function filter_document_title_parts( array $parts ): array {
		if ( function_exists( 'bdls_theme_is_seo_plugin_active' ) && bdls_theme_is_seo_plugin_active() ) {
			return $parts;
		}

		if ( function_exists( 'is_singular' ) && is_singular() ) {
			$post_id = (int) get_queried_object_id();
			if ( $post_id > 0 ) {
				$seo_title = trim( (string) get_post_meta( $post_id, 'rank_math_title', true ) );
				if ( '' === $seo_title ) {
					$seo_title = trim( (string) get_post_meta( $post_id, '_bdls_seo_title', true ) );
				}
				if ( '' !== $seo_title ) {
					$parts['title'] = $seo_title;
				}
			}
		}

		return $parts;
	}

	/**
	 * Output non-duplicative SEO, Open Graph, canonical, and language metadata in `<head>`.
	 *
	 * Defers SEO/Open Graph tags to Rank Math or Yoast when active.
	 *
	 * @return void
	 */
	public function output_language_metadata(): void {
		if ( function_exists( 'bdls_theme_is_seo_plugin_active' ) && bdls_theme_is_seo_plugin_active() ) {
			return;
		}

		$lang   = function_exists( 'bdls_theme_get_lang' ) ? bdls_theme_get_lang() : 'bn';
		$locale = ( 'en' === $lang ) ? 'en_US' : 'bn_BD';
		$brand  = function_exists( 'bdls_theme_get_brand_copy' )
			? bdls_theme_get_brand_copy()
			: array( 'name' => 'BDLocalShop', 'description' => '' );

		$title       = $brand['name'];
		$description = $brand['description'];
		$canonical   = function_exists( 'bdls_theme_home_url' ) ? bdls_theme_home_url() : home_url( '/' );
		$og_type     = 'website';
		$og_image    = '';

		if ( function_exists( 'is_singular' ) && is_singular() ) {
			$post_id = (int) get_queried_object_id();
			if ( $post_id > 0 ) {
				$og_type   = is_singular( 'post' ) ? 'article' : 'website';
				$canonical = (string) get_permalink( $post_id );

				$seo_title = trim( (string) get_post_meta( $post_id, 'rank_math_title', true ) );
				if ( '' === $seo_title ) {
					$seo_title = trim( (string) get_post_meta( $post_id, '_bdls_seo_title', true ) );
				}
				$title = '' !== $seo_title ? $seo_title : wp_strip_all_tags( (string) get_the_title( $post_id ) );

				$seo_desc = trim( (string) get_post_meta( $post_id, 'rank_math_description', true ) );
				if ( '' === $seo_desc ) {
					$seo_desc = trim( (string) get_post_meta( $post_id, '_bdls_seo_description', true ) );
				}
				if ( '' !== $seo_desc ) {
					$description = $seo_desc;
				} else {
					$excerpt     = wp_strip_all_tags( (string) get_post_field( 'post_excerpt', $post_id ) );
					$body_text   = wp_strip_all_tags( (string) get_post_field( 'post_content', $post_id ) );
					$description = wp_trim_words( '' !== $excerpt ? $excerpt : $body_text, 26, '...' );
				}

				if ( function_exists( 'has_post_thumbnail' ) && has_post_thumbnail( $post_id ) ) {
					$img_url = get_the_post_thumbnail_url( $post_id, 'bdls-hero' );
					if ( is_string( $img_url ) && '' !== $img_url ) {
						$og_image = $img_url;
					}
				}
			}
		} elseif ( function_exists( 'is_category' ) && is_category() ) {
			$title       = single_cat_title( '', false );
			$term_desc   = wp_strip_all_tags( (string) category_description() );
			$description = '' !== $term_desc ? $term_desc : $description;
			$term_id     = (int) get_queried_object_id();
			if ( $term_id > 0 ) {
				$canonical = (string) get_category_link( $term_id );
			}
		} elseif ( function_exists( 'is_tag' ) && is_tag() ) {
			$title       = single_tag_title( '', false );
			$term_desc   = wp_strip_all_tags( (string) tag_description() );
			$description = '' !== $term_desc ? $term_desc : $description;
			$term_id     = (int) get_queried_object_id();
			if ( $term_id > 0 ) {
				$canonical = (string) get_tag_link( $term_id );
			}
		}

		if ( '' !== $description ) {
			echo '<meta name="description" content="' . esc_attr( $description ) . '">' . "\n";
		}

		// WP core outputs rel="canonical" for singular posts/pages; provide canonical on homepage/archives.
		if ( ! ( function_exists( 'is_singular' ) && is_singular() ) && '' !== $canonical ) {
			echo '<link rel="canonical" href="' . esc_url( $canonical ) . '">' . "\n";
		}

		echo '<meta property="og:type" content="' . esc_attr( $og_type ) . '">' . "\n";
		echo '<meta property="og:site_name" content="' . esc_attr( $brand['name'] ) . '">' . "\n";
		echo '<meta property="og:title" content="' . esc_attr( $title ) . '">' . "\n";
		if ( '' !== $description ) {
			echo '<meta property="og:description" content="' . esc_attr( $description ) . '">' . "\n";
		}
		if ( '' !== $canonical ) {
			echo '<meta property="og:url" content="' . esc_url( $canonical ) . '">' . "\n";
		}
		if ( '' !== $og_image ) {
			echo '<meta property="og:image" content="' . esc_url( $og_image ) . '">' . "\n";
		}
		echo '<meta property="og:locale" content="' . esc_attr( $locale ) . '">' . "\n";

		if ( function_exists( 'bdls_theme_is_polylang_active' ) && bdls_theme_is_polylang_active() ) {
			$alt_locale = ( 'en' === $lang ) ? 'bn_BD' : 'en_US';
			echo '<meta property="og:locale:alternate" content="' . esc_attr( $alt_locale ) . '">' . "\n";
		}

		echo '<meta name="twitter:card" content="' . esc_attr( '' !== $og_image ? 'summary_large_image' : 'summary' ) . '">' . "\n";
		echo '<meta name="twitter:title" content="' . esc_attr( $title ) . '">' . "\n";
		if ( '' !== $description ) {
			echo '<meta name="twitter:description" content="' . esc_attr( $description ) . '">' . "\n";
		}
		if ( '' !== $og_image ) {
			echo '<meta name="twitter:image" content="' . esc_url( $og_image ) . '">' . "\n";
		}

		$this->output_structured_data( $title, $description, $canonical, $og_image );
	}

	/**
	 * Output lightweight JSON-LD BreadcrumbList and Article schema when no SEO plugin is active.
	 *
	 * @param string $title       Page or article title.
	 * @param string $description Page or article description.
	 * @param string $canonical   Canonical URL.
	 * @param string $image       Optional featured image URL.
	 * @return void
	 */
	private function output_structured_data( string $title, string $description, string $canonical, string $image ): void {
		if ( function_exists( 'bdls_theme_get_breadcrumb_items' ) ) {
			$crumbs = bdls_theme_get_breadcrumb_items();
			if ( count( $crumbs ) > 1 ) {
				$list_items = array();
				foreach ( $crumbs as $idx => $crumb ) {
					$item = array(
						'@type'    => 'ListItem',
						'position' => $idx + 1,
						'name'     => $crumb['label'],
					);
					if ( '' !== $crumb['url'] ) {
						$item['item'] = $crumb['url'];
					}
					$list_items[] = $item;
				}
				echo '<script type="application/ld+json">' . wp_json_encode(
					array(
						'@context'        => 'https://schema.org',
						'@type'           => 'BreadcrumbList',
						'itemListElement' => $list_items,
					),
					JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG
				) . '</script>' . "\n";
			}
		}

		if ( function_exists( 'is_singular' ) && is_singular( 'post' ) ) {
			$post_id = (int) get_queried_object_id();
			if ( $post_id > 0 ) {
				$schema = array(
					'@context'      => 'https://schema.org',
					'@type'         => 'Article',
					'headline'      => $title,
					'description'   => $description,
					'mainEntityOfPage' => $canonical,
					'datePublished' => get_the_date( DATE_W3C, $post_id ),
					'dateModified'  => get_the_modified_date( DATE_W3C, $post_id ),
					'publisher'     => array(
						'@type' => 'Organization',
						'name'  => 'BDLocalShop',
					),
				);
				if ( '' !== $image ) {
					$schema['image'] = array( $image );
				}
				echo '<script type="application/ld+json">' . wp_json_encode( $schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG ) . '</script>' . "\n";
			}
		}
	}

	/**
	 * Notify administrators when Polylang Free is unavailable instead of creating a conflicting system.
	 *
	 * @return void
	 */
	public function maybe_render_polylang_notice(): void {
		if (
			function_exists( 'bdls_theme_is_polylang_active' )
			&& bdls_theme_is_polylang_active()
			&& function_exists( 'pll_current_language' )
			&& false !== pll_current_language( 'slug' )
		) {
			return;
		}

		if ( function_exists( 'current_user_can' ) && ! current_user_can( 'manage_options' ) ) {
			return;
		}

		echo '<div class="notice notice-warning"><p>';
		echo esc_html__(
			'BDLocalShop is running with Bangla (bn) as the default language, but Polylang Free is not active. Install and activate Polylang Free to enable bilingual switching (/bn/ and /en/), translated menus, hreflang links, and translation relationships.',
			'bdls-theme'
		);
		echo '</p></div>';
	}
}
