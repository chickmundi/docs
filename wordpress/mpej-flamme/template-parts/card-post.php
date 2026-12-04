<?php
/**
 * Blog post card (in the loop).
 */
$cats = get_the_category();
?>
<article class="card reveal">
	<a class="card__media" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
		<?php if ( has_post_thumbnail() ) : ?>
			<?php the_post_thumbnail( 'mpej-card', array( 'loading' => 'lazy', 'alt' => '' ) ); ?>
		<?php else : ?>
			<span class="card__placeholder"><?php echo mpej_icon( 'flame' ); // phpcs:ignore ?></span>
		<?php endif; ?>
	</a>
	<div class="card__body">
		<p class="card__meta">
			<?php if ( $cats ) : ?>
				<span class="tag"><?php echo esc_html( $cats[0]->name ); ?></span>
			<?php endif; ?>
			<span><?php echo esc_html( mpej_post_date() ); ?></span>
		</p>
		<h3 class="card__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
		<p class="card__excerpt"><?php echo esc_html( get_the_excerpt() ); ?></p>
		<a class="link-arrow" href="<?php the_permalink(); ?>"><?php mpej_e( 'read_more' ); ?><?php echo mpej_icon( 'arrow' ); // phpcs:ignore ?><span class="screen-reader-text"> : <?php the_title(); ?></span></a>
	</div>
</article>
