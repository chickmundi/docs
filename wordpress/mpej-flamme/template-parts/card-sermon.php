<?php
/**
 * Sermon card (in the loop).
 */
$sid    = get_the_ID();
$series = get_the_terms( $sid, 'mpej_series' );
$has_v  = (bool) get_post_meta( $sid, '_mpej_video_url', true );
$has_a  = (bool) get_post_meta( $sid, '_mpej_audio_url', true );
?>
<article class="card card--sermon reveal">
	<a class="card__media" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
		<?php if ( has_post_thumbnail() ) : ?>
			<?php the_post_thumbnail( 'mpej-card', array( 'loading' => 'lazy', 'alt' => '' ) ); ?>
		<?php else : ?>
			<span class="card__placeholder card__placeholder--type"><span><?php echo esc_html( get_post_meta( $sid, '_mpej_scripture', true ) ); ?></span></span>
		<?php endif; ?>
		<span class="card__play"><?php echo mpej_icon( $has_a && ! $has_v ? 'headphones' : 'play' ); // phpcs:ignore ?></span>
	</a>
	<div class="card__body">
		<p class="card__meta">
			<?php if ( $series && ! is_wp_error( $series ) ) : ?>
				<span class="tag"><?php echo esc_html( $series[0]->name ); ?></span>
			<?php endif; ?>
			<span><?php echo esc_html( mpej_post_date() ); ?></span>
		</p>
		<h3 class="card__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
		<p class="card__speaker"><?php echo esc_html( get_post_meta( $sid, '_mpej_speaker', true ) ); ?></p>
		<?php if ( get_post_meta( $sid, '_mpej_scripture', true ) ) : ?>
			<p class="scripture"><?php echo mpej_icon( 'book' ); // phpcs:ignore ?><?php echo esc_html( get_post_meta( $sid, '_mpej_scripture', true ) ); ?></p>
		<?php endif; ?>
	</div>
</article>
