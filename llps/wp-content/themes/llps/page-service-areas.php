<?php
/**
 * Template Name: Service Areas
 */
defined( 'ABSPATH' ) || exit;
get_header();
get_template_part( 'template-parts/page-hero', null, array( 'kicker' => __( 'Where we work', 'llps' ), 'lead' => __( 'Lawn care, snow removal, landscaping and construction across Sherwood Park, Edmonton and nearby communities.', 'llps' ) ) );
$areas    = get_posts( array( 'post_type' => 'llps_area', 'post_status' => 'publish', 'numberposts' => 50, 'orderby' => 'menu_order', 'order' => 'ASC' ) );
$services = llps_services();
$map      = llps_t( 'map_embed' );
?>
<section class="section">
	<div class="wrap areas-layout">
		<div class="area-list">
			<?php foreach ( $areas as $a ) : ?>
				<?php $limit = llps_t_lines( llps_t_meta( 'services', $a->ID ) ); ?>
				<article class="area-card reveal" id="<?php echo esc_attr( $a->post_name ); ?>">
					<h2><?php echo llps_icon( 'pin' ); // phpcs:ignore ?> <?php echo esc_html( $a->post_title ); ?></h2>
					<?php echo wp_kses_post( apply_filters( 'the_content', $a->post_content ) ); ?>
					<ul class="tag-list">
						<?php foreach ( $services as $s ) : if ( $limit && ! in_array( $s->post_name, $limit, true ) ) { continue; } ?>
							<li><a href="<?php echo esc_url( get_permalink( $s ) ); ?>"><?php echo esc_html( $s->post_title ); ?></a></li>
						<?php endforeach; ?>
					</ul>
				</article>
			<?php endforeach; ?>
		</div>
		<aside class="areas-aside">
			<div class="areas-aside__inner">
				<?php if ( $map ) : ?>
					<iframe class="map-embed" src="<?php echo esc_url( $map ); ?>" title="<?php esc_attr_e( 'Map of LLPS service areas', 'llps' ); ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
				<?php else : ?>
					<div class="area-map" aria-hidden="true">
						<?php foreach ( llps_t_areas() as $i => $name ) : ?><span class="area-map__dot area-map__dot--<?php echo (int) $i; ?>"><i></i><?php echo esc_html( $name ); ?></span><?php endforeach; ?>
					</div>
				<?php endif; ?>
				<h2><?php esc_html_e( 'Not on the list?', 'llps' ); ?></h2>
				<p><?php esc_html_e( 'If you\'re nearby, send us your address and project details. We\'ll let you know if we can help.', 'llps' ); ?></p>
				<a class="btn btn--primary btn--block" href="<?php echo esc_url( llps_t_quote_url() ); ?>"><?php echo esc_html( llps_t_quote_label() ); ?></a>
			</div>
		</aside>
	</div>
</section>
<?php get_template_part( 'template-parts/cta' ); ?>
<?php get_footer(); ?>
