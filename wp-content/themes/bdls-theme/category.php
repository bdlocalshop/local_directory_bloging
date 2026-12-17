<?php
/**
 * Category Archive Template (`category.php`).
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
		'title'       => single_cat_title( '', false ),
		'description' => category_description(),
	)
);

get_footer();
