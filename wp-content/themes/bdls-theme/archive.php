<?php
/**
 * General Archive Template (`archive.php`).
 *
 * @package BDLS_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

get_template_part( 'template-parts/archive-loop' );

get_footer();
