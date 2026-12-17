<?php
/**
 * Homepage Template (`front-page.php`).
 *
 * Implements the PRD Section 6.3 editorial homepage layout.
 *
 * @package BDLS_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$brand            = bdls_theme_get_brand_copy();
$featured_cat_id  = absint( get_theme_mod( 'bdls_featured_category', 0 ) );
$stories_cat_id   = absint( get_theme_mod( 'bdls_stories_category', 0 ) );
$show_newsletter  = (bool) get_theme_mod( 'bdls_show_newsletter', true );
$popular_cats     = get_categories(
	array(
		'orderby'    => 'count',
		'order'      => 'DESC',
		'number'     => 6,
		'hide_empty' => false,
	)
);

$current_lang     = bdls_theme_get_lang();
$featured_args    = array(
	'post_type'           => 'post',
	'post_status'         => 'publish',
	'posts_per_page'      => 3,
	'ignore_sticky_posts' => false,
);
if ( bdls_theme_is_polylang_active() ) {
	$featured_args['lang'] = $current_lang;
}
if ( $featured_cat_id > 0 ) {
	$featured_args['cat'] = $featured_cat_id;
} else {
	$sticky = get_option( 'sticky_posts' );
	if ( is_array( $sticky ) && ! empty( $sticky ) ) {
		$featured_args['post__in']            = array_slice( array_map( 'absint', $sticky ), 0, 3 );
		$featured_args['ignore_sticky_posts'] = true;
	}
}
$featured_query = new WP_Query( $featured_args );
$featured_ids   = wp_list_pluck( $featured_query->posts, 'ID' );

$latest_args = array(
	'post_type'           => 'post',
	'post_status'         => 'publish',
	'posts_per_page'      => 6,
	'post__not_in'        => $featured_ids,
	'ignore_sticky_posts' => true,
);
if ( bdls_theme_is_polylang_active() ) {
	$latest_args['lang'] = $current_lang;
}
$latest_query = new WP_Query( $latest_args );

$stories_args = array(
	'post_type'           => 'post',
	'post_status'         => 'publish',
	'posts_per_page'      => 3,
	'ignore_sticky_posts' => true,
);
if ( bdls_theme_is_polylang_active() ) {
	$stories_args['lang'] = $current_lang;
}
if ( $stories_cat_id > 0 ) {
	$stories_args['cat'] = $stories_cat_id;
} else {
	$stories_args['post__not_in'] = array_merge( $featured_ids, wp_list_pluck( $latest_query->posts, 'ID' ) );
}
$stories_query = new WP_Query( $stories_args );

$posts_page_id  = (int) get_option( 'page_for_posts' );
if ( $posts_page_id > 0 && function_exists( 'pll_get_post' ) ) {
	$translated_blog = (int) pll_get_post( $posts_page_id, $current_lang );
	if ( $translated_blog > 0 && 'publish' === get_post_status( $translated_blog ) ) {
		$posts_page_id = $translated_blog;
	}
}
$blog_url       = $posts_page_id > 0 ? get_permalink( $posts_page_id ) : bdls_theme_home_url();
$advertise_url  = bdls_theme_get_template_page_url( 'page-templates/template-advertise.php' );
?>
<main id="primary">
	<section class="bdls-hero">
		<div class="bdls-container">
			<div class="bdls-hero__inner">
				<span class="bdls-hero__eyebrow"><?php echo esc_html( $brand['motto'] ); ?></span>
				<h1 class="bdls-hero__title"><?php echo esc_html( $brand['slogan'] ); ?></h1>
				<p class="bdls-hero__subtitle"><?php echo esc_html( $brand['description'] ); ?></p>
				<?php get_template_part( 'template-parts/search-form', null, array( 'input_id' => 'bdls-hero-search-input' ) ); ?>

				<?php if ( ! empty( $popular_cats ) && ! is_wp_error( $popular_cats ) ) : ?>
					<div class="bdls-hero__chips" aria-label="<?php echo esc_attr( bdls_theme_t( 'জনপ্রিয় বিভাগসমূহ', 'Popular Categories' ) ); ?>">
						<?php foreach ( array_slice( $popular_cats, 0, 5 ) as $cat ) : ?>
							<a class="bdls-chip" href="<?php echo esc_url( get_category_link( $cat->term_id ) ); ?>">
								<?php echo esc_html( $cat->name ); ?>
							</a>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</div>
		</div>
	</section>

	<?php if ( $featured_query->have_posts() ) : ?>
		<section class="bdls-section">
			<div class="bdls-container">
				<div class="bdls-section-header">
					<h2 class="bdls-section-title"><?php echo esc_html( bdls_theme_t( 'নির্বাচিত নিবন্ধ', 'Featured Articles' ) ); ?></h2>
					<a class="bdls-section-link" href="<?php echo esc_url( $blog_url ); ?>">
						<?php echo esc_html( bdls_theme_t( 'সব লেখা দেখুন →', 'View All →' ) ); ?>
					</a>
				</div>

				<div class="bdls-featured-grid">
					<?php
					$idx = 0;
					while ( $featured_query->have_posts() ) :
						$featured_query->the_post();
						if ( 0 === $idx ) :
							get_template_part( 'template-parts/content-card', null, array( 'featured' => true ) );
							echo '<div class="bdls-featured-grid__side">';
						else :
							get_template_part( 'template-parts/content-card', null, array( 'featured' => false ) );
						endif;
						++$idx;
					endwhile;
					echo '</div>';
					wp_reset_postdata();
					?>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( ! empty( $popular_cats ) && ! is_wp_error( $popular_cats ) ) : ?>
		<section class="bdls-section bdls-section--surface">
			<div class="bdls-container">
				<div class="bdls-section-header">
					<h2 class="bdls-section-title"><?php echo esc_html( bdls_theme_t( 'জনপ্রিয় বিভাগসমূহ', 'Popular Categories' ) ); ?></h2>
				</div>
				<div class="bdls-category-grid">
					<?php foreach ( $popular_cats as $cat ) : ?>
						<a class="bdls-category-tile" href="<?php echo esc_url( get_category_link( $cat->term_id ) ); ?>">
							<span class="bdls-category-tile__name"><?php echo esc_html( $cat->name ); ?></span>
							<span class="bdls-category-tile__count">
								<?php
								echo esc_html(
									sprintf(
										bdls_theme_t( '%dটি নিবন্ধ', '%d articles' ),
										(int) $cat->count
									)
								);
								?>
							</span>
						</a>
					<?php endforeach; ?>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<section class="bdls-section">
		<div class="bdls-container">
			<div class="bdls-section-header">
				<h2 class="bdls-section-title"><?php echo esc_html( bdls_theme_t( 'সর্বশেষ নিবন্ধ', 'Latest Articles' ) ); ?></h2>
				<a class="bdls-section-link" href="<?php echo esc_url( $blog_url ); ?>">
					<?php echo esc_html( bdls_theme_t( 'আরও পড়ুন →', 'Explore Blog →' ) ); ?>
				</a>
			</div>

			<?php if ( $latest_query->have_posts() ) : ?>
				<div class="bdls-grid bdls-grid--3">
					<?php
					while ( $latest_query->have_posts() ) :
						$latest_query->the_post();
						get_template_part( 'template-parts/content-card' );
					endwhile;
					wp_reset_postdata();
					?>
				</div>
			<?php else : ?>
				<?php get_template_part( 'template-parts/content-none' ); ?>
			<?php endif; ?>
		</div>
	</section>

	<?php if ( $stories_query->have_posts() ) : ?>
		<section class="bdls-section bdls-section--surface">
			<div class="bdls-container">
				<div class="bdls-section-header">
					<h2 class="bdls-section-title"><?php echo esc_html( bdls_theme_t( 'স্থানীয় ব্যবসার গল্প', 'Local Business Stories' ) ); ?></h2>
				</div>
				<div class="bdls-grid bdls-grid--3">
					<?php
					while ( $stories_query->have_posts() ) :
						$stories_query->the_post();
						get_template_part( 'template-parts/content-card' );
					endwhile;
					wp_reset_postdata();
					?>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<section class="bdls-section">
		<div class="bdls-container">
			<div class="bdls-promo-banner">
				<div>
					<h2><?php echo esc_html( bdls_theme_t( 'আপনার স্থানীয় ব্যবসা সারা বাংলাদেশের কাছে তুলে ধরুন', 'Promote Your Local Business Across Bangladesh' ) ); ?></h2>
					<p>
						<?php
						echo esc_html(
							bdls_theme_t(
								'চেনা মানুষের সাথে বিশ্বাসযোগ্য সম্পর্ক গড়ে তুলুন। BDLocalShop-এ আপনার ব্যবসার গল্প ও সেবা প্রকাশ করতে আমাদের সাথে যোগাযোগ করুন।',
								'Build lasting trust with customers in your community. Feature your business story and services on BDLocalShop.'
							)
						);
						?>
					</p>
				</div>
				<a class="bdls-btn bdls-btn--primary" href="<?php echo esc_url( $advertise_url ); ?>">
					<?php echo esc_html( bdls_theme_t( 'আমাদের সাথে প্রচার করুন', 'Advertise With Us' ) ); ?>
				</a>
			</div>
		</div>
	</section>

	<?php if ( $show_newsletter ) : ?>
		<section class="bdls-section">
			<div class="bdls-container">
				<div class="bdls-newsletter-box">
					<div>
						<h2><?php echo esc_html( bdls_theme_t( 'স্থানীয় ব্যবসার আপডেট পান', 'Stay Updated on Local Stories' ) ); ?></h2>
						<p>
							<?php
							echo esc_html(
								bdls_theme_t(
									'নতুন উদ্যোক্তা, স্থানীয় সেবা ও ব্যবসায়িক পরামর্শের খবর সরাসরি জানুন।',
									'Receive updates on local entrepreneurs, trusted services, and business guides.'
								)
							);
							?>
						</p>
					</div>
					<form class="bdls-newsletter-form" action="<?php echo esc_url( bdls_theme_get_template_page_url( 'page-templates/template-contact.php' ) ); ?>" method="get">
						<label class="bdls-sr-only" for="bdls-newsletter-email"><?php echo esc_html( bdls_theme_t( 'ইমেইল ঠিকানা', 'Email address' ) ); ?></label>
						<input id="bdls-newsletter-email" type="email" name="newsletter_email" placeholder="<?php echo esc_attr( bdls_theme_t( 'আপনার ইমেইল লিখুন', 'Enter your email' ) ); ?>" required>
						<button type="submit" class="bdls-btn bdls-btn--secondary"><?php echo esc_html( bdls_theme_t( 'যুক্ত হন', 'Subscribe' ) ); ?></button>
					</form>
				</div>
			</div>
		</section>
	<?php endif; ?>
</main>
<?php
get_footer();
