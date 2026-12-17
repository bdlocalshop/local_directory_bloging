<?php
/**
 * Reusable article card component.
 *
 * @package BDLS_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$is_featured = isset( $args['featured'] ) && (bool) $args['featured'];
$heading_tag = ( isset( $args['heading_tag'] ) && in_array( $args['heading_tag'], array( 'h2', 'h3' ), true ) ) ? $args['heading_tag'] : 'h3';
$categories  = get_the_category();
$primary_cat = ( ! empty( $categories ) && $categories[0] instanceof WP_Term ) ? $categories[0] : null;
$img_alt     = bdls_theme_get_thumbnail_alt( get_the_ID() );
?>
<article id="post-<?php the_ID(); ?>" <?php post_class( 'bdls-card' ); ?>>
	<a class="bdls-card__media" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
		<?php if ( has_post_thumbnail() ) : ?>
			<?php
			the_post_thumbnail(
				$is_featured ? 'bdls-hero' : 'bdls-card',
				array(
					'loading'  => $is_featured ? 'eager' : 'lazy',
					'decoding' => 'async',
					'sizes'    => $is_featured
						? '(max-width: 1023px) 100vw, 720px'
						: '(max-width: 639px) 100vw, (max-width: 1023px) 50vw, 380px',
					'alt'      => $img_alt,
				)
			);
			?>
		<?php else : ?>
			<span class="bdls-card__placeholder"><?php echo esc_html( get_bloginfo( 'name' ) ); ?></span>
		<?php endif; ?>
	</a>

	<div class="bdls-card__body">
		<div class="bdls-card__badges">
			<?php if ( $is_featured ) : ?>
				<span class="bdls-badge bdls-badge--featured"><?php echo esc_html( bdls_theme_t( 'নির্বাচিত', 'Featured' ) ); ?></span>
			<?php endif; ?>
			<?php if ( $primary_cat ) : ?>
				<a class="bdls-badge" href="<?php echo esc_url( get_category_link( $primary_cat->term_id ) ); ?>">
					<?php echo esc_html( $primary_cat->name ); ?>
				</a>
			<?php endif; ?>
		</div>

		<<?php echo tag_escape( $heading_tag ); ?> class="bdls-card__title">
			<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
		</<?php echo tag_escape( $heading_tag ); ?>>

		<p class="bdls-card__excerpt"><?php echo esc_html( wp_trim_words( get_the_excerpt(), 22, '...' ) ); ?></p>

		<div class="bdls-card__meta">
			<time datetime="<?php echo esc_attr( get_the_date( DATE_W3C ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time>
			<span aria-hidden="true">&middot;</span>
			<span><?php echo esc_html( bdls_theme_reading_time( get_the_ID() ) ); ?></span>
		</div>
	</div>
</article>
