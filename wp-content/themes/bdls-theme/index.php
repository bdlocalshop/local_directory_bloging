<?php
/**
 * Main Template Fallback (`index.php`).
 *
 * @package BDLS_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

get_template_part(
	'template-parts/archive-loop',
	null,
	array(
		'title'       => bdls_theme_t( 'নিবন্ধসমূহ', 'Articles' ),
		'description' => '',
	)
);

get_footer();
