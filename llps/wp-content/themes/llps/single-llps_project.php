<?php
defined( 'ABSPATH' ) || exit;
get_header();
while ( have_posts() ) :
	the_post();
	get_template_part( 'template-parts/page-hero', null, array( 'kicker' => llps_t_meta( 'location' ) ?: __( 'Project', 'llps' ) ) );
	?>
	<section class="section"><div class="wrap">
		<?php get_template_part( 'template-parts/before-after', null, array( 'post' => get_post() ) ); ?>
		<?php if ( has_post_thumbnail() ) : ?><figure class="project-feature"><?php the_post_thumbnail( 'llps-hero', array( 'class' => 'is-hero' ) ); ?></figure><?php endif; ?>
		<div class="prose wrap--narrow"><?php the_content(); ?></div>
		<?php $extra = array_filter( array_map( 'absint', explode( ',', (string) llps_t_meta( 'gallery' ) ) ) ); if ( $extra ) : ?>
			<div class="gallery-grid" data-lightbox-group><?php foreach ( $extra as $img ) : ?><a class="gallery-item" href="<?php echo esc_url( (string) wp_get_attachment_image_url( $img, 'full' ) ); ?>" data-lightbox><?php echo wp_get_attachment_image( $img, 'llps-card' ); ?></a><?php endforeach; ?></div>
		<?php endif; ?>
	</div></section>
	<?php get_template_part( 'template-parts/cta' ); ?>
<?php endwhile; get_footer();
