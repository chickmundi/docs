<?php
/**
 * Single ministry.
 */
get_header();
while ( have_posts() ) :
	the_post();
	$mid      = get_the_ID();
	$leader   = get_post_meta( $mid, '_mpej_leader', true );
	$schedule = get_post_meta( $mid, '_mpej_schedule', true );
	$gallery  = array_filter( array_map( 'absint', explode( ',', (string) get_post_meta( $mid, '_mpej_gallery', true ) ) ) );
	mpej_page_hero( get_the_title(), has_excerpt() ? get_the_excerpt() : '', mpej_t( 'ministries' ), get_the_post_thumbnail_url( $mid, 'mpej-hero' ) );
	?>
	<div class="section">
		<div class="container ministry-single__grid">
			<div class="ministry-single__main">
				<div class="prose reveal"><?php the_content(); ?></div>
				<?php if ( $gallery ) : ?>
					<h2 class="section-title section-title--sm"><?php mpej_e( 'gallery' ); ?></h2>
					<div class="gallery-grid">
						<?php foreach ( $gallery as $gid ) : ?>
							<a class="gallery-grid__item reveal" href="<?php echo esc_url( wp_get_attachment_image_url( $gid, 'full' ) ); ?>" target="_blank" rel="noopener"><?php echo wp_get_attachment_image( $gid, 'mpej-card', false, array( 'loading' => 'lazy' ) ); ?></a>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</div>
			<aside class="ministry-single__aside">
				<dl class="facts reveal">
					<?php if ( $leader ) : ?>
						<div><dt><?php echo mpej_icon( 'users' ); // phpcs:ignore ?><?php mpej_e( 'leader' ); ?></dt><dd><?php echo esc_html( $leader ); ?></dd></div>
					<?php endif; ?>
					<?php if ( $schedule ) : ?>
						<div><dt><?php echo mpej_icon( 'clock' ); // phpcs:ignore ?><?php mpej_e( 'schedule' ); ?></dt><dd><?php echo esc_html( $schedule ); ?></dd></div>
					<?php endif; ?>
				</dl>
				<div class="form-card reveal" id="rejoindre">
					<h2 class="form-card__title"><?php mpej_e( 'join_title' ); ?></h2>
					<p class="form-card__sub"><?php mpej_e( 'join_sub' ); ?></p>
					<?php echo do_shortcode( '[mpej_form type="ministry" related="' . (int) $mid . '"]' ); ?>
				</div>
			</aside>
		</div>
	</div>
	<?php
	$others = get_posts( array( 'post_type' => 'mpej_ministry', 'numberposts' => 3, 'post__not_in' => array( $mid ), 'orderby' => 'rand', 'suppress_filters' => false ) );
	if ( $others ) :
		?>
		<section class="section section--sand">
			<div class="container">
				<?php mpej_section_head( '', mpej_t( 'ministries_title' ), '', mpej_archive_url( 'mpej_ministry' ), mpej_t( 'all_ministries' ) ); ?>
				<div class="ministry-grid">
					<?php foreach ( $others as $o ) : ?>
						<a class="ministry-card ministry-card--grid reveal" href="<?php echo esc_url( get_permalink( $o ) ); ?>">
							<span class="ministry-card__media"><?php echo get_the_post_thumbnail( $o, 'mpej-tall', array( 'loading' => 'lazy', 'alt' => '' ) ); ?></span>
							<span class="ministry-card__body"><strong class="ministry-card__title"><?php echo esc_html( get_the_title( $o ) ); ?></strong><span class="link-arrow"><?php mpej_e( 'discover' ); ?><?php echo mpej_icon( 'arrow' ); // phpcs:ignore ?></span></span>
						</a>
					<?php endforeach; ?>
				</div>
			</div>
		</section>
		<?php
	endif;
endwhile;
get_footer();
