<?php
/** Services overview (/services/). */
defined( 'ABSPATH' ) || exit;
get_header();
get_template_part( 'template-parts/page-hero', null, array( 'title' => __( 'Our Services', 'llps' ), 'kicker' => __( 'Lawn · Snow · Landscaping · Construction', 'llps' ), 'lead' => __( 'Year-round property care and outdoor construction for homes, acreages and businesses in Sherwood Park, Edmonton and the surrounding area.', 'llps' ) ) );
$cats = get_terms( array( 'taxonomy' => 'llps_service_cat', 'hide_empty' => true ) );
?>
<nav class="wrap cat-jump" aria-label="<?php esc_attr_e( 'Service categories', 'llps' ); ?>">
	<?php foreach ( (array) $cats as $c ) : ?><a href="#<?php echo esc_attr( $c->slug ); ?>"><?php echo esc_html( $c->name ); ?></a><?php endforeach; ?>
</nav>
<?php foreach ( (array) $cats as $i => $c ) : ?>
	<section class="section <?php echo $i % 2 ? 'section--bone' : ''; ?>" id="<?php echo esc_attr( $c->slug ); ?>" aria-labelledby="cat-<?php echo esc_attr( $c->slug ); ?>">
		<div class="wrap">
			<div class="section-head reveal"><p class="eyebrow"><?php echo esc_html( sprintf( '%02d', $i + 1 ) ); ?></p><h2 class="section-title" id="cat-<?php echo esc_attr( $c->slug ); ?>"><?php echo esc_html( $c->name ); ?></h2></div>
			<div class="card-grid card-grid--3">
				<?php foreach ( llps_services( $c->slug ) as $s ) { get_template_part( 'template-parts/service-card', null, array( 'post' => $s ) ); } ?>
			</div>
		</div>
	</section>
<?php endforeach; ?>
<?php get_template_part( 'template-parts/cta' ); ?>
<?php get_footer(); ?>
