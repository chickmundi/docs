<?php
/**
 * Event row (in the loop).
 */
$eid   = get_the_ID();
$start = mpej_event_date( $eid );
$spots = mpej_event_spots( $eid );
$cats  = get_the_terms( $eid, 'mpej_event_cat' );
?>
<article class="event-row reveal">
	<a class="event-row__link" href="<?php the_permalink(); ?>">
		<?php echo mpej_date_badge( $start ); // phpcs:ignore ?>
		<span class="event-row__body">
			<?php if ( $cats && ! is_wp_error( $cats ) ) : ?>
				<span class="tag"><?php echo esc_html( $cats[0]->name ); ?></span>
			<?php endif; ?>
			<strong class="event-row__title"><?php the_title(); ?></strong>
			<span class="event-row__meta">
				<span><?php echo mpej_icon( 'calendar' ); // phpcs:ignore ?><?php echo esc_html( mpej_event_date_label( $eid ) ); ?></span>
				<span><?php echo mpej_icon( 'clock' ); // phpcs:ignore ?><?php echo esc_html( mpej_event_time_range( $eid ) ); ?></span>
				<?php if ( get_post_meta( $eid, '_mpej_location', true ) ) : ?>
					<span><?php echo mpej_icon( 'pin' ); // phpcs:ignore ?><?php echo esc_html( get_post_meta( $eid, '_mpej_location', true ) ); ?></span>
				<?php endif; ?>
			</span>
		</span>
		<span class="event-row__media">
			<?php if ( has_post_thumbnail() ) : ?>
				<?php the_post_thumbnail( 'mpej-card', array( 'loading' => 'lazy', 'alt' => '' ) ); ?>
			<?php endif; ?>
		</span>
		<span class="event-row__cta">
			<?php if ( get_post_meta( $eid, '_mpej_registration', true ) ) : ?>
				<span class="pill<?php echo ( null !== $spots && 0 === $spots ) ? ' pill--muted' : ''; ?>"><?php echo esc_html( null !== $spots && 0 === $spots ? mpej_t( 'event_full' ) : mpej_t( 'register' ) ); ?></span>
			<?php endif; ?>
			<span class="round-arrow"><?php echo mpej_icon( 'arrow' ); // phpcs:ignore ?></span>
		</span>
	</a>
</article>
