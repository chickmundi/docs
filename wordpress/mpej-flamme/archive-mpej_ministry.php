<?php
/**
 * Ministries overview.
 */
get_header();
mpej_page_hero( mpej_t( 'ministries' ), mpej_t( 'ministries_sub_page' ), mpej_t( 'ministries_title' ) );
?>
<div class="section">
	<div class="container">
		<?php if ( have_posts() ) : ?>
			<div class="ministry-grid">
				<?php
				$i = 0;
				while ( have_posts() ) :
					the_post();
					$leader   = get_post_meta( get_the_ID(), '_mpej_leader', true );
					$schedule = get_post_meta( get_the_ID(), '_mpej_schedule', true );
					?>
					<a class="ministry-card ministry-card--grid reveal" style="--d:<?php echo (int) ( $i++ % 3 ); ?>" href="<?php the_permalink(); ?>">
						<span class="ministry-card__media">
							<?php if ( has_post_thumbnail() ) : ?>
								<?php the_post_thumbnail( 'mpej-tall', array( 'loading' => 'lazy', 'alt' => '' ) ); ?>
							<?php endif; ?>
						</span>
						<span class="ministry-card__body">
							<strong class="ministry-card__title"><?php the_title(); ?></strong>
							<?php if ( has_excerpt() ) : ?>
								<span class="ministry-card__text"><?php echo esc_html( get_the_excerpt() ); ?></span>
							<?php endif; ?>
							<span class="ministry-card__meta">
								<?php if ( $schedule ) : ?>
									<span><?php echo mpej_icon( 'clock' ); // phpcs:ignore ?><?php echo esc_html( $schedule ); ?></span>
								<?php endif; ?>
								<?php if ( $leader ) : ?>
									<span><?php echo mpej_icon( 'users' ); // phpcs:ignore ?><?php echo esc_html( $leader ); ?></span>
								<?php endif; ?>
							</span>
							<span class="link-arrow"><?php mpej_e( 'discover' ); ?><?php echo mpej_icon( 'arrow' ); // phpcs:ignore ?></span>
						</span>
					</a>
				<?php endwhile; ?>
			</div>
		<?php endif; ?>
	</div>
</div>
<?php
get_footer();
