<?php
/** Project gallery (/gallery/): filter, lightbox, before/after. */
defined( 'ABSPATH' ) || exit;
get_header();
get_template_part( 'template-parts/page-hero', null, array( 'title' => __( 'Project Gallery', 'llps' ), 'kicker' => __( 'Our work', 'llps' ), 'lead' => __( 'Real LLPS projects from around Sherwood Park and the Edmonton area.', 'llps' ) ) );
$terms    = get_terms( array( 'taxonomy' => 'llps_project_cat', 'hide_empty' => true ) );
$projects = llps_projects( '', 200 );
$ba       = llps_projects( '', 12, true );
?>
<section class="section">
	<div class="wrap">
		<?php if ( $terms && ! is_wp_error( $terms ) ) : ?>
			<div class="filter-bar" role="group" aria-label="<?php esc_attr_e( 'Filter projects', 'llps' ); ?>" data-filter>
				<button type="button" class="is-active" aria-pressed="true" data-filter-value="*"><?php esc_html_e( 'All', 'llps' ); ?></button>
				<?php foreach ( $terms as $t ) : ?><button type="button" aria-pressed="false" data-filter-value="<?php echo esc_attr( $t->slug ); ?>"><?php echo esc_html( $t->name ); ?></button><?php endforeach; ?>
			</div>
		<?php endif; ?>
		<?php if ( $projects ) : ?>
			<div class="gallery-grid gallery-grid--masonry" data-filter-target data-lightbox-group>
				<?php foreach ( $projects as $p ) : $img = get_post_thumbnail_id( $p ); if ( ! $img ) { continue; } $slugs = wp_get_post_terms( $p->ID, 'llps_project_cat', array( 'fields' => 'slugs' ) ); ?>
					<a class="gallery-item" href="<?php echo esc_url( (string) wp_get_attachment_image_url( $img, 'full' ) ); ?>" data-lightbox data-cats="<?php echo esc_attr( implode( ' ', (array) $slugs ) ); ?>" data-caption="<?php echo esc_attr( get_the_title( $p ) . ( $p->post_excerpt ? ' — ' . $p->post_excerpt : '' ) ); ?>">
						<?php echo wp_get_attachment_image( $img, 'llps-card', false, array( 'alt' => get_the_title( $p ) ) ); ?>
						<span class="gallery-item__cap"><?php echo esc_html( get_the_title( $p ) ); ?></span>
					</a>
				<?php endforeach; ?>
			</div>
		<?php else : ?>
			<p class="empty-note"><?php esc_html_e( 'Project photos are on their way. In the meantime, follow our latest work on Instagram.', 'llps' ); ?> <a href="<?php echo esc_url( llps_t( 'instagram' ) ); ?>">Instagram</a></p>
		<?php endif; ?>
	</div>
</section>
<?php if ( $ba ) : ?>
<section class="section section--bone">
	<div class="wrap">
		<div class="section-head"><p class="eyebrow"><?php esc_html_e( 'Transformations', 'llps' ); ?></p><h2 class="section-title"><?php esc_html_e( 'Before & after', 'llps' ); ?></h2></div>
		<div class="card-grid card-grid--2"><?php foreach ( $ba as $p ) { get_template_part( 'template-parts/before-after', null, array( 'post' => $p ) ); } ?></div>
	</div>
</section>
<?php endif; ?>
<?php get_template_part( 'template-parts/cta', null, array( 'title' => __( 'Want results like these?', 'llps' ) ) ); ?>
<?php get_footer(); ?>
