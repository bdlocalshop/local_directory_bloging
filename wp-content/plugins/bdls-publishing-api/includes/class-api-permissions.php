<?php
/**
 * Granular API permission definitions for BDLocalShop Publishing API.
 *
 * @package BDLS_Publishing_API
 */

namespace BDLS\PublishingAPI;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registry of supported API key permission scopes per PRD Section 9.4.
 */
final class API_Permissions {

	/**
	 * Return all valid permission scopes mapped to human-readable descriptions.
	 *
	 * @return array<string, string>
	 */
	public static function all(): array {
		return array(
			'articles:read'     => __( 'Read articles (including drafts and scheduled posts)', 'bdls-publishing-api' ),
			'articles:create'   => __( 'Create new articles (draft / pending)', 'bdls-publishing-api' ),
			'articles:update'   => __( 'Update existing articles', 'bdls-publishing-api' ),
			'articles:publish'  => __( 'Publish articles immediately', 'bdls-publishing-api' ),
			'articles:schedule' => __( 'Schedule future article publication', 'bdls-publishing-api' ),
			'articles:delete'   => __( 'Move articles to WordPress trash', 'bdls-publishing-api' ),
			'media:upload'      => __( 'Upload images to WordPress Media Library', 'bdls-publishing-api' ),
			'media:read'        => __( 'Retrieve Media Library details', 'bdls-publishing-api' ),
			'categories:read'   => __( 'Read article categories', 'bdls-publishing-api' ),
			'tags:read'         => __( 'Read article tags', 'bdls-publishing-api' ),
			'languages:read'    => __( 'Read supported language configuration', 'bdls-publishing-api' ),
		);
	}

	/**
	 * Filter and deduplicate an array of raw permission scopes against allowed values.
	 *
	 * @param mixed $raw Raw input scopes.
	 * @return string[]
	 */
	public static function sanitize( $raw ): array {
		if ( ! is_array( $raw ) ) {
			return array();
		}

		$allowed = array_keys( self::all() );
		$clean   = array();

		foreach ( $raw as $scope ) {
			$candidate = strtolower( trim( (string) $scope ) );
			if ( in_array( $candidate, $allowed, true ) ) {
				$clean[] = $candidate;
			}
		}

		return array_values( array_unique( $clean ) );
	}
}
