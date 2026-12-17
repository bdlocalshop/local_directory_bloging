<?php
/**
 * Empty state template part when no articles match.
 *
 * @package BDLS_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<section class="bdls-info-card">
	<h2><?php echo esc_html( bdls_theme_t( 'কোনো নিবন্ধ পাওয়া যায়নি', 'No Articles Found' ) ); ?></h2>
	<p>
		<?php
		echo esc_html(
			bdls_theme_t(
				'আপনার অনুসন্ধান বা বিভাগে কোনো লেখা পাওয়া যায়নি। অনুগ্রহ করে ভিন্ন কীওয়ার্ড দিয়ে আবার চেষ্টা করুন।',
				'We could not find any articles matching your request. Please try another search keyword.'
			)
		);
		?>
	</p>
	<?php get_template_part( 'template-parts/search-form' ); ?>
</section>
