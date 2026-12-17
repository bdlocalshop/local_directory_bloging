<?php
/**
 * Presentation template tags and bilingual UI helpers for BDLocalShop Theme.
 *
 * @package BDLS_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Check whether Polylang Free is active.
 *
 * @return bool
 */
function bdls_theme_is_polylang_active(): bool {
	return function_exists( 'pll_current_language' ) && function_exists( 'pll_the_languages' );
}

/**
 * Check whether Rank Math Free (or another major SEO plugin) is active.
 *
 * @return bool
 */
function bdls_theme_is_seo_plugin_active(): bool {
	return defined( 'RANK_MATH_VERSION' ) || class_exists( 'RankMath' ) || defined( 'WPSEO_VERSION' );
}

/**
 * Return Media Library alt text for a post's featured image, falling back to post title.
 *
 * @param int $post_id Post ID.
 * @return string
 */
function bdls_theme_get_thumbnail_alt( int $post_id ): string {
	$thumb_id = (int) get_post_thumbnail_id( $post_id );
	if ( $thumb_id > 0 ) {
		$alt = trim( (string) get_post_meta( $thumb_id, '_wp_attachment_image_alt', true ) );
		if ( '' !== $alt ) {
			return $alt;
		}
	}

	return trim( wp_strip_all_tags( (string) get_the_title( $post_id ) ) );
}

/**
 * Determine active presentation language ('bn' or 'en').
 *
 * Bangla ('bn') is always the default language.
 *
 * @return string
 */
function bdls_theme_get_lang(): string {
	if ( function_exists( 'pll_current_language' ) ) {
		$pll = pll_current_language( 'slug' );
		if ( in_array( $pll, array( 'bn', 'en' ), true ) ) {
			return $pll;
		}
	}

	$settings = function_exists( 'get_option' ) ? get_option( 'bdls_core_settings', array() ) : array();
	if ( is_array( $settings ) && ! empty( $settings['default_language'] ) && in_array( $settings['default_language'], array( 'bn', 'en' ), true ) ) {
		return (string) $settings['default_language'];
	}

	$locale = function_exists( 'determine_locale' ) ? determine_locale() : get_locale();
	if ( is_string( $locale ) && 0 === strpos( strtolower( $locale ), 'bn' ) ) {
		return 'bn';
	}

	return 'bn';
}

/**
 * Return Bangla or English UI label according to active presentation language.
 *
 * @param string $bn_text Bangla text.
 * @param string $en_text English text.
 * @return string
 */
function bdls_theme_t( string $bn_text, string $en_text ): string {
	return 'en' === bdls_theme_get_lang() ? $en_text : $bn_text;
}

/**
 * Return language-specific home URL when Polylang is active.
 *
 * @param string|null $lang Optional language code ('bn' or 'en').
 * @return string
 */
function bdls_theme_home_url( ?string $lang = null ): string {
	$target_lang = $lang ?? bdls_theme_get_lang();

	if ( function_exists( 'pll_home_url' ) ) {
		$url = pll_home_url( $target_lang );
		if ( is_string( $url ) && '' !== $url ) {
			return $url;
		}
	}

	return (string) home_url( '/' );
}

/**
 * Return official approved brand copy in the active language.
 *
 * @return array{name: string, slogan: string, motto: string, description: string}
 */
function bdls_theme_get_brand_copy(): array {
	if ( 'en' === bdls_theme_get_lang() ) {
		return array(
			'name'        => 'BDLocalShop',
			'slogan'      => 'Discover Local. Support Local.',
			'motto'       => 'Do Business with People You Know and Trust.',
			'description' => 'Promoting Local Businesses & Services Across Bangladesh.',
		);
	}

	return array(
		'name'        => 'BDLocalShop',
		'slogan'      => 'স্থানীয়কে জানুন, স্থানীয়কে এগিয়ে নিন।',
		'motto'       => 'চেনা মানুষের সাথে ব্যবসা করুন, বিশ্বাসের সাথে এগিয়ে চলুন।',
		'description' => 'বাংলাদেশজুড়ে স্থানীয় ব্যবসা ও সেবার প্রচার ও প্রসার।',
	);
}

/**
 * Build language switcher items using Polylang Free when active.
 *
 * @return array{available: bool, items: array<int, array<string, mixed>>}
 */
function bdls_theme_get_language_switcher_items(): array {
	if ( function_exists( 'pll_the_languages' ) ) {
		$raw = pll_the_languages(
			array(
				'raw'                    => 1,
				'hide_if_no_translation' => 0,
			)
		);
		if ( is_array( $raw ) && ! empty( $raw ) ) {
			$items = array();
			foreach ( $raw as $lang ) {
				$slug    = (string) ( $lang['slug'] ?? '' );
				$items[] = array(
					'slug'            => $slug,
					'label'           => 'bn' === $slug ? 'বাংলা' : 'EN',
					'name'            => (string) ( $lang['name'] ?? strtoupper( $slug ) ),
					'url'             => (string) ( $lang['url'] ?? bdls_theme_home_url( $slug ) ),
					'current'         => ! empty( $lang['current_lang'] ),
					'has_translation' => empty( $lang['no_translation'] ),
				);
			}
			return array(
				'available' => true,
				'items'     => $items,
			);
		}
	}

	$current = bdls_theme_get_lang();
	return array(
		'available' => false,
		'items'     => array(
			array(
				'slug'            => 'bn',
				'label'           => 'বাংলা',
				'name'            => 'বাংলা',
				'url'             => bdls_theme_home_url( 'bn' ),
				'current'         => 'bn' === $current,
				'has_translation' => false,
			),
			array(
				'slug'            => 'en',
				'label'           => 'EN',
				'name'            => 'English',
				'url'             => bdls_theme_home_url( 'en' ),
				'current'         => 'en' === $current,
				'has_translation' => false,
			),
		),
	);
}

/**
 * Retrieve published translation links for a post or page via Polylang.
 *
 * @param int $post_id Post or page ID.
 * @return array<string, array{id: int, url: string, label: string}>
 */
function bdls_theme_get_post_translations( int $post_id ): array {
	if ( ! function_exists( 'pll_get_post_translations' ) ) {
		return array();
	}

	$current      = bdls_theme_get_lang();
	$translations = pll_get_post_translations( $post_id );
	if ( ! is_array( $translations ) ) {
		return array();
	}

	$results = array();
	foreach ( $translations as $lang => $translated_id ) {
		$lang          = (string) $lang;
		$translated_id = (int) $translated_id;
		if ( $lang === $current || $translated_id <= 0 || 'publish' !== get_post_status( $translated_id ) ) {
			continue;
		}
		$results[ $lang ] = array(
			'id'    => $translated_id,
			'url'   => (string) get_permalink( $translated_id ),
			'label' => 'en' === $lang ? 'Read in English' : 'বাংলায় পড়ুন',
		);
	}

	return $results;
}

/**
 * Find the permalink of a published page using a specific page template in the active language.
 *
 * @param string $template_relative Relative template path (e.g. 'page-templates/template-about.php').
 * @return string
 */
function bdls_theme_get_template_page_url( string $template_relative ): string {
	$pages = get_pages(
		array(
			'meta_key'   => '_wp_page_template',
			'meta_value' => $template_relative,
			'number'     => 5,
		)
	);

	if ( ! empty( $pages ) && $pages[0] instanceof \WP_Post ) {
		$target_id = (int) $pages[0]->ID;
		if ( function_exists( 'pll_get_post' ) ) {
			$translated_id = (int) pll_get_post( $target_id, bdls_theme_get_lang() );
			if ( $translated_id > 0 && 'publish' === get_post_status( $translated_id ) ) {
				$target_id = $translated_id;
			}
		}
		return (string) get_permalink( $target_id );
	}

	return bdls_theme_home_url();
}

/**
 * Return language-aware Privacy Policy URL.
 *
 * @return string
 */
function bdls_theme_get_privacy_url(): string {
	$privacy_page_id = (int) get_option( 'wp_page_for_privacy_policy', 0 );
	if ( $privacy_page_id > 0 ) {
		if ( function_exists( 'pll_get_post' ) ) {
			$translated_id = (int) pll_get_post( $privacy_page_id, bdls_theme_get_lang() );
			if ( $translated_id > 0 && 'publish' === get_post_status( $translated_id ) ) {
				$privacy_page_id = $translated_id;
			}
		}
		if ( 'publish' === get_post_status( $privacy_page_id ) ) {
			return (string) get_permalink( $privacy_page_id );
		}
	}

	if ( function_exists( 'get_privacy_policy_url' ) && get_privacy_policy_url() ) {
		return (string) get_privacy_policy_url();
	}

	return rtrim( bdls_theme_home_url(), '/' ) . '/privacy-policy/';
}

/**
 * Return structured breadcrumb items for semantic navigation and JSON-LD fallback.
 *
 * @return array<int, array{label: string, url: string}>
 */
function bdls_theme_get_breadcrumb_items(): array {
	$crumbs = array(
		array(
			'label' => bdls_theme_t( 'হোম', 'Home' ),
			'url'   => bdls_theme_home_url(),
		),
	);

	if ( is_singular( 'post' ) ) {
		$categories = get_the_category();
		if ( ! empty( $categories ) && $categories[0] instanceof \WP_Term ) {
			$crumbs[] = array(
				'label' => $categories[0]->name,
				'url'   => get_category_link( $categories[0]->term_id ),
			);
		}
		$crumbs[] = array(
			'label' => get_the_title(),
			'url'   => (string) get_permalink(),
		);
	} elseif ( is_category() ) {
		$crumbs[] = array(
			'label' => single_cat_title( '', false ),
			'url'   => '',
		);
	} elseif ( is_tag() ) {
		$crumbs[] = array(
			'label' => single_tag_title( '', false ),
			'url'   => '',
		);
	} elseif ( is_search() ) {
		$crumbs[] = array(
			'label' => bdls_theme_t( 'অনুসন্ধান ফলাফল', 'Search Results' ),
			'url'   => '',
		);
	} elseif ( is_page() ) {
		$crumbs[] = array(
			'label' => get_the_title(),
			'url'   => (string) get_permalink(),
		);
	}

	return $crumbs;
}

/**
 * Render accessible breadcrumb navigation (deferring to Rank Math when enabled).
 *
 * @return void
 */
function bdls_theme_breadcrumbs(): void {
	if ( function_exists( 'rank_math_the_breadcrumbs' ) ) {
		echo '<div class="bdls-breadcrumbs">';
		rank_math_the_breadcrumbs();
		echo '</div>';
		return;
	}

	$crumbs = bdls_theme_get_breadcrumb_items();

	if ( count( $crumbs ) <= 1 ) {
		return;
	}

	echo '<nav class="bdls-breadcrumbs" aria-label="' . esc_attr( bdls_theme_t( 'ব্রেডক্রাম্ব', 'Breadcrumb' ) ) . '"><ol>';
	foreach ( $crumbs as $index => $crumb ) {
		$is_last = ( $index === count( $crumbs ) - 1 );
		echo '<li>';
		if ( ! $is_last && '' !== $crumb['url'] ) {
			echo '<a href="' . esc_url( $crumb['url'] ) . '">' . esc_html( $crumb['label'] ) . '</a>';
		} else {
			echo '<span aria-current="page">' . esc_html( $crumb['label'] ) . '</span>';
		}
		echo '</li>';
	}
	echo '</ol></nav>';
}

/**
 * Estimate reading time in Bangla or English.
 *
 * @param int $post_id Post ID.
 * @return string
 */
function bdls_theme_reading_time( int $post_id ): string {
	$content = wp_strip_all_tags( (string) get_post_field( 'post_content', $post_id ) );
	$words   = preg_split( '/\s+/u', trim( $content ), -1, PREG_SPLIT_NO_EMPTY );
	$count   = is_array( $words ) ? count( $words ) : 0;
	$minutes = max( 1, (int) ceil( $count / 180 ) );

	if ( 'en' === bdls_theme_get_lang() ) {
		return sprintf( '%d min read', $minutes );
	}

	return sprintf( '%d মিনিট পাঠ', $minutes );
}

/**
 * Build lightweight social share URLs for a post.
 *
 * @param int $post_id Post ID.
 * @return array<int, array{label: string, url: string}>
 */
function bdls_theme_social_share_links( int $post_id ): array {
	$url   = rawurlencode( (string) get_permalink( $post_id ) );
	$title = rawurlencode( (string) get_the_title( $post_id ) );

	return array(
		array(
			'label' => 'Facebook',
			'url'   => 'https://www.facebook.com/sharer/sharer.php?u=' . $url,
		),
		array(
			'label' => 'WhatsApp',
			'url'   => 'https://wa.me/?text=' . $title . '%20' . $url,
		),
		array(
			'label' => 'LinkedIn',
			'url'   => 'https://www.linkedin.com/sharing/share-offsite/?url=' . $url,
		),
	);
}

/**
 * Render archive pagination consistently.
 *
 * @return void
 */
function bdls_theme_pagination(): void {
	$pagination = get_the_posts_pagination(
		array(
			'mid_size'  => 2,
			'prev_text' => bdls_theme_t( '← পূর্ববর্তী', '← Previous' ),
			'next_text' => bdls_theme_t( 'পরবর্তী →', 'Next →' ),
		)
	);

	if ( $pagination ) {
		echo '<div class="bdls-pagination">' . $pagination . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}
