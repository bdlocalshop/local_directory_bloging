<?php
/**
 * Single Article Template (`single.php`).
 *
 * @package BDLS_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

while ( have_posts() ) :
	the_post();
	$post_id      = get_the_ID();
	$categories   = get_the_category();
	$tags         = get_the_tags();
	$current_lang = bdls_theme_get_lang();
	$translations = bdls_theme_get_post_translations( $post_id );

	$related_args = array(
		'post_type'           => 'post',
		'post_status'         => 'publish',
		'posts_per_page'      => 3,
		'post__not_in'        => array( $post_id ),
		'ignore_sticky_posts' => true,
	);
	if ( bdls_theme_is_polylang_active() ) {
		$related_args['lang'] = $current_lang;
	}
	if ( ! empty( $categories ) && $categories[0] instanceof WP_Term ) {
		$related_args['cat'] = $categories[0]->term_id;
	}
	$related_query = new WP_Query( $related_args );
	?>
	<main id="primary">
		<div class="bdls-container">
			<div class="bdls-section" style="padding-bottom: 0;">
				<?php bdls_theme_breadcrumbs(); ?>

				<header class="bdls-article-header">
					<?php if ( ! empty( $categories ) ) : ?>
						<div class="bdls-card__badges">
							<?php foreach ( $categories as $cat ) : ?>
								<a class="bdls-badge" href="<?php echo esc_url( get_category_link( $cat->term_id ) ); ?>">
									<?php echo esc_html( $cat->name ); ?>
								</a>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>

					<h1 class="bdls-article-header__title"><?php the_title(); ?></h1>

					<div class="bdls-article-meta">
						<span><?php echo esc_html( get_the_author() ); ?></span>
						<span aria-hidden="true">&middot;</span>
						<time datetime="<?php echo esc_attr( get_the_date( DATE_W3C ) ); ?>">
							<?php echo esc_html( get_the_date() ); ?>
						</time>
						<span aria-hidden="true">&middot;</span>
						<span><?php echo esc_html( bdls_theme_reading_time( $post_id ) ); ?></span>

						<?php foreach ( $translations as $t_lang => $t_item ) : ?>
							<span aria-hidden="true">&middot;</span>
							<a href="<?php echo esc_url( $t_item['url'] ); ?>" hreflang="<?php echo esc_attr( $t_lang ); ?>">
								<?php echo esc_html( $t_item['label'] ); ?>
							</a>
						<?php endforeach; ?>
					</div>
				</header>

				<?php if ( has_post_thumbnail() ) : ?>
					<figure class="bdls-article-hero-img">
						<?php
						the_post_thumbnail(
							'bdls-hero',
							array(
								'fetchpriority' => 'high',
								'decoding'      => 'async',
								'sizes'         => '(max-width: 1023px) 100vw, 960px',
								'alt'           => bdls_theme_get_thumbnail_alt( $post_id ),
							)
						);
						$caption = get_the_post_thumbnail_caption();
						if ( $caption ) :
							?>
							<figcaption><?php echo esc_html( $caption ); ?></figcaption>
						<?php endif; ?>
					</figure>
				<?php endif; ?>
			</div>

			<div class="bdls-article-layout">
				<article id="post-<?php the_ID(); ?>" <?php post_class( 'bdls-article-main' ); ?>>
					<div class="bdls-prose entry-content">
						<?php
						the_content();
						wp_link_pages(
							array(
								'before' => '<div class="bdls-pagination">',
								'after'  => '</div>',
							)
						);
						?>
					</div>

					<?php if ( ! empty( $tags ) && ! is_wp_error( $tags ) ) : ?>
						<div class="bdls-tag-list" aria-label="<?php echo esc_attr( bdls_theme_t( 'ট্যাগসমূহ', 'Tags' ) ); ?>">
							<?php foreach ( $tags as $tag ) : ?>
								<a class="bdls-tag-pill" href="<?php echo esc_url( get_tag_link( $tag->term_id ) ); ?>">
									#<?php echo esc_html( $tag->name ); ?>
								</a>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>

					<div class="bdls-author-box">
						<?php echo get_avatar( get_the_author_meta( 'ID' ), 56 ); ?>
						<div>
							<strong><?php echo esc_html( get_the_author() ); ?></strong>
							<?php if ( get_the_author_meta( 'description' ) ) : ?>
								<p style="margin: 0.25rem 0 0;"><?php echo esc_html( get_the_author_meta( 'description' ) ); ?></p>
							<?php endif; ?>
						</div>
					</div>
				</article>

				<aside class="bdls-sidebar" aria-label="<?php echo esc_attr( bdls_theme_t( 'পার্শ্ববর্তী তথ্য', 'Article Sidebar' ) ); ?>">
					<?php get_template_part( 'template-parts/share-buttons' ); ?>

					<div class="bdls-sidebar-card">
						<h2 class="bdls-sidebar-card__title"><?php echo esc_html( bdls_theme_t( 'বিভাগসমূহ', 'Categories' ) ); ?></h2>
						<ul class="bdls-footer-links" style="color: var(--bdls-text-primary);">
							<?php
							$sidebar_cats = get_categories(
								array(
									'number'     => 6,
									'orderby'    => 'count',
									'order'      => 'DESC',
									'hide_empty' => false,
								)
							);
							foreach ( $sidebar_cats as $s_cat ) :
								?>
								<li>
									<a style="color: var(--bdls-navy-900);" href="<?php echo esc_url( get_category_link( $s_cat->term_id ) ); ?>">
										<?php echo esc_html( $s_cat->name ); ?> (<?php echo esc_html( (string) $s_cat->count ); ?>)
									</a>
								</li>
							<?php endforeach; ?>
						</ul>
					</div>

					<div class="bdls-sidebar-card" style="background-color: var(--bdls-green-50); border-color: #B7E4CE;">
						<h2 class="bdls-sidebar-card__title"><?php echo esc_html( bdls_theme_t( 'আপনার ব্যবসা প্রচার করুন', 'Promote Your Business' ) ); ?></h2>
						<p style="margin: 0 0 1rem; font-size: 0.95rem;">
							<?php echo esc_html( bdls_theme_t( 'BDLocalShop-এ আপনার স্থানীয় ব্যবসা ও সেবার গল্প প্রকাশ করুন।', 'Feature your local business story on BDLocalShop.' ) ); ?>
						</p>
						<a class="bdls-btn bdls-btn--primary" href="<?php echo esc_url( bdls_theme_get_template_page_url( 'page-templates/template-advertise.php' ) ); ?>">
							<?php echo esc_html( bdls_theme_t( 'বিস্তারিত জানুন', 'Learn More' ) ); ?>
						</a>
					</div>
				</aside>
			</div>

			<?php if ( $related_query->have_posts() ) : ?>
				<section class="bdls-section" style="padding-top: 0;">
					<div class="bdls-section-header">
						<h2 class="bdls-section-title"><?php echo esc_html( bdls_theme_t( 'সম্পর্কিত নিবন্ধ', 'Related Articles' ) ); ?></h2>
					</div>
					<div class="bdls-grid bdls-grid--3">
						<?php
						while ( $related_query->have_posts() ) :
							$related_query->the_post();
							get_template_part( 'template-parts/content-card' );
						endwhile;
						wp_reset_postdata();
						?>
					</div>
				</section>
			<?php endif; ?>
		</div>
	</main>
<?php
endwhile;

get_footer();
