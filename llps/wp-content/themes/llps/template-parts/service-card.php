<?php
defined( 'ABSPATH' ) || exit;
$s = $args['post'];
?>
<article class="service-card reveal">
	<a class="service-card__link" href="<?php echo esc_url( get_permalink( $s ) ); ?>">
		<div class="service-card__top">
			<div class="service-card__media">
				<?php echo llps_image( get_post_thumbnail_id( $s ), 'llps-card', array( 'class' => 'service-card__img', 'alt' => '' ), $s->post_title ); // phpcs:ignore ?>
			</div>
			<span class="service-card__icon"><?php echo llps_icon( (string) llps_t_meta( 'icon', $s->ID ) ); // phpcs:ignore ?></span>
		</div>
		<div class="service-card__body">
			<h3><?php echo esc_html( $s->post_title ); ?></h3>
			<p><?php echo esc_html( wp_strip_all_tags( $s->post_excerpt ) ); ?></p>
			<span class="service-card__more"><?php esc_html_e( 'Learn more', 'llps' ); ?> <?php echo llps_icon( 'arrow' ); // phpcs:ignore ?></span>
		</div>
	</a>
</article>
