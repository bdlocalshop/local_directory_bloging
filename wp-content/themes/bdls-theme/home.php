<?php
/**
 * Blog Archive Template (`home.php`).
 *
 * @package BDLS_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$posts_page_id = (int) get_option( 'page_for_posts' );
$title         = $posts_page_id > 0 ? get_the_title( $posts_page_id ) : bdls_theme_t( 'সকল নিবন্ধ', 'All Articles' );
$desc          = bdls_theme_t( 'বাংলাদেশজুড়ে স্থানীয় ব্যবসা ও উদ্যোক্তাদের গল্প এবং তথ্য।', 'Stories, insights, and guides on local businesses across Bangladesh.' );

get_template_part(
	'template-parts/archive-loop',
	null,
	array(
		'title'       => $title,
		'description' => $desc,
	)
);

get_footer();
