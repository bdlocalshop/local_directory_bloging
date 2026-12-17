<?php
/**
 * Tag Archive Template (`tag.php`).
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
		'title'       => sprintf( '#%s', single_tag_title( '', false ) ),
		'description' => tag_description(),
	)
);

get_footer();
