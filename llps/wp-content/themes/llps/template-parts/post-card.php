<?php defined( 'ABSPATH' ) || exit; ?>
<article <?php post_class( 'post-card reveal' ); ?>>
	<a href="<?php the_permalink(); ?>" class="post-card__media" tabindex="-1" aria-hidden="true">
		<?php echo llps_image( get_post_thumbnail_id(), 'llps-card', array( 'alt' => '' ) ); // phpcs:ignore ?>
	</a>
	<div class="post-card__body">
		<p class="post-card__meta"><?php echo esc_html( get_the_date() ); ?><?php $c = get_the_category(); if ( $c ) { echo ' · ' . esc_html( $c[0]->name ); } ?></p>
		<h2 class="post-card__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
		<p><?php echo esc_html( get_the_excerpt() ); ?></p>
	</div>
</article>
