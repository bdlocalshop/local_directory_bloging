<?php
/**
 * Bilingual language integration service (Polylang Free compatible).
 *
 * @package BDLS_Core
 */

namespace BDLS\Core\Services;

use BDLS\Core\Config;
use BDLS\Core\Errors;
use BDLS\Core\Logger;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Coordinates Bangla (bn) and English (en) language metadata and Polylang links.
 */
final class Language_Service {

	private const LANGUAGE_LABELS = array(
		'bn' => array(
			'code'   => 'bn',
			'name'   => 'বাংলা (Bangla)',
			'locale' => 'bn_BD',
		),
		'en' => array(
			'code'   => 'en',
			'name'   => 'English',
			'locale' => 'en_US',
		),
	);

	/**
	 * Determine whether Polylang Free APIs are active.
	 *
	 * @return bool
	 */
	public function is_polylang_active(): bool {
		return function_exists( 'pll_languages_list' ) && function_exists( 'pll_set_post_language' );
	}

	/**
	 * Return active Polylang language slugs, or empty array when unavailable.
	 *
	 * @return string[]
	 */
	public function get_polylang_slugs(): array {
		if ( ! $this->is_polylang_active() ) {
			return array();
		}

		$slugs = pll_languages_list( array( 'fields' => 'slug' ) );
		return is_array( $slugs ) ? array_values( array_map( 'strval', $slugs ) ) : array();
	}

	/**
	 * Return supported BDLocalShop language descriptors.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function get_supported_languages(): array {
		$polylang_active = $this->is_polylang_active();
		$polylang_slugs  = $this->get_polylang_slugs();
		$default_lang    = $polylang_active && function_exists( 'pll_default_language' )
			? (string) pll_default_language( 'slug' )
			: Config::DEFAULT_LANGUAGE;

		$languages = array();
		foreach ( Config::SUPPORTED_LANGUAGES as $code ) {
			$meta        = self::LANGUAGE_LABELS[ $code ];
			$languages[] = array(
				'code'       => $code,
				'name'       => $meta['name'],
				'locale'     => $meta['locale'],
				'is_default' => ( $code === $default_lang ),
				'configured' => $polylang_active ? in_array( $code, $polylang_slugs, true ) : false,
			);
		}

		return $languages;
	}

	/**
	 * Validate a language code against supported BDLocalShop and Polylang configuration.
	 *
	 * @param string $language Raw language code.
	 * @return string|\WP_Error Validated language slug or error.
	 */
	public function validate_language( string $language ) {
		$slug = strtolower( trim( sanitize_key( $language ) ) );

		if ( ! in_array( $slug, Config::SUPPORTED_LANGUAGES, true ) ) {
			return Errors::make(
				'bdls_invalid_language',
				sprintf( 'Unsupported language "%s". Allowed values: bn, en.', $language ),
				422
			);
		}

		if ( $this->is_polylang_active() ) {
			$configured = $this->get_polylang_slugs();
			if ( ! in_array( $slug, $configured, true ) ) {
				return Errors::make(
					'bdls_language_not_configured',
					sprintf( 'Language "%s" is not configured in Polylang.', $slug ),
					422
				);
			}
		}

		return $slug;
	}

	/**
	 * Assign a language to a post via Polylang when available.
	 *
	 * Does not create a conflicting custom translation storage when Polylang is absent.
	 *
	 * @param int    $post_id  WordPress post ID.
	 * @param string $language Language code ('bn' or 'en').
	 * @return bool|\WP_Error True if assigned via Polylang, false if Polylang unavailable, WP_Error on invalid input.
	 */
	public function set_post_language( int $post_id, string $language ) {
		$valid = $this->validate_language( $language );
		if ( is_wp_error( $valid ) ) {
			return $valid;
		}

		if ( ! $this->is_polylang_active() ) {
			Logger::warning(
				'Polylang is unavailable; language assignment skipped.',
				array(
					'post_id'  => $post_id,
					'language' => $valid,
				),
				'bdls-core'
			);
			return false;
		}

		pll_set_post_language( $post_id, $valid );
		return true;
	}

	/**
	 * Retrieve a post's assigned language slug from Polylang.
	 *
	 * @param int $post_id WordPress post ID.
	 * @return string|null Language slug or null when unavailable/unassigned.
	 */
	public function get_post_language( int $post_id ): ?string {
		if ( ! function_exists( 'pll_get_post_language' ) ) {
			return null;
		}

		$slug = pll_get_post_language( $post_id, 'slug' );
		if ( ! is_string( $slug ) || '' === $slug ) {
			return null;
		}

		return $slug;
	}

	/**
	 * Link translated versions of an article via Polylang.
	 *
	 * @param array<string, int> $translations Map of language slug => post ID.
	 * @return bool|\WP_Error
	 */
	public function link_translations( array $translations ) {
		if ( ! $this->is_polylang_active() || ! function_exists( 'pll_save_post_translations' ) ) {
			return Errors::make(
				'bdls_polylang_unavailable',
				'Polylang must be active to link article translations.',
				422
			);
		}

		$clean = array();
		foreach ( $translations as $lang => $post_id ) {
			$valid_lang = $this->validate_language( (string) $lang );
			if ( is_wp_error( $valid_lang ) ) {
				return $valid_lang;
			}

			$pid = absint( $post_id );
			if ( $pid <= 0 || ! get_post( $pid ) ) {
				return Errors::make(
					'bdls_invalid_translation_post',
					sprintf( 'Referenced translation article ID %d does not exist.', $pid ),
					422
				);
			}

			$clean[ $valid_lang ] = $pid;
		}

		if ( count( $clean ) < 2 ) {
			return Errors::make(
				'bdls_insufficient_translations',
				'At least two language post IDs are required to link translations.',
				422
			);
		}

		pll_save_post_translations( $clean );
		return true;
	}

	/**
	 * Retrieve linked translation post IDs from Polylang.
	 *
	 * @param int $post_id WordPress post ID.
	 * @return array<string, int>
	 */
	public function get_translations( int $post_id ): array {
		if ( ! function_exists( 'pll_get_post_translations' ) ) {
			return array();
		}

		$map = pll_get_post_translations( $post_id );
		if ( ! is_array( $map ) ) {
			return array();
		}

		$clean = array();
		foreach ( $map as $lang => $id ) {
			$clean[ (string) $lang ] = (int) $id;
		}
		return $clean;
	}
}
