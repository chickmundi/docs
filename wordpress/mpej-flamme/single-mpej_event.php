<?php
/**
 * Single event.
 */
get_header();
while ( have_posts() ) :
	the_post();
	$eid      = get_the_ID();
	$start    = mpej_event_date( $eid );
	$location = get_post_meta( $eid, '_mpej_location', true );
	$mapq     = get_post_meta( $eid, '_mpej_map_query', true );
	$reg      = (bool) get_post_meta( $eid, '_mpej_registration', true );
	$spots    = mpej_event_spots( $eid );
	$past     = $start && $start->getTimestamp() < time();
	$cats     = get_the_terms( $eid, 'mpej_event_cat' );
	$img      = get_the_post_thumbnail_url( $eid, 'mpej-hero' );
	?>
	<article class="event-single">
		<header class="page-hero page-hero--event<?php echo $img ? ' page-hero--image' : ''; ?>">
			<?php if ( $img ) : ?>
				<div class="page-hero__bg" style="background-image:url('<?php echo esc_url( $img ); ?>')" aria-hidden="true"></div>
			<?php endif; ?>
			<div class="page-hero__glow" aria-hidden="true"></div>
			<div class="container page-hero__inner reveal">
				<a class="back-link" href="<?php echo esc_url( mpej_archive_url( 'mpej_event' ) ); ?>"><?php echo mpej_icon( 'left' ); // phpcs:ignore ?><?php mpej_e( 'events' ); ?></a>
				<div class="event-single__title-row">
					<?php echo mpej_date_badge( $start ); // phpcs:ignore ?>
					<div>
						<?php if ( $cats && ! is_wp_error( $cats ) ) : ?>
							<p class="kicker kicker--light"><span class="kicker-dot"></span><?php echo esc_html( $cats[0]->name ); ?></p>
						<?php endif; ?>
						<h1 class="page-hero__title"><?php the_title(); ?></h1>
					</div>
				</div>
			</div>
		</header>

		<div class="section">
			<div class="container event-single__grid">
				<div class="event-single__main">
					<?php if ( $past ) : ?>
						<p class="notice-box"><?php mpej_e( 'past_event' ); ?></p>
					<?php endif; ?>
					<div class="prose reveal"><?php the_content(); ?></div>

					<?php if ( $location ) : ?>
						<div class="mpej-map reveal">
							<iframe title="<?php echo esc_attr( $location ); ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade" src="<?php echo esc_url( 'https://www.google.com/maps?q=' . rawurlencode( $mapq ? $mapq : $location ) . '&output=embed' ); ?>"></iframe>
						</div>
					<?php endif; ?>

					<div class="event-single__form" id="inscription">
						<?php if ( $reg && mpej_event_registration_open( $eid ) ) : ?>
							<div class="form-card reveal">
								<h2 class="form-card__title"><?php mpej_e( 'registration_title' ); ?></h2>
								<?php if ( null !== $spots ) : ?>
									<p class="pill"><?php echo esc_html( $spots . ' ' . mpej_t( 'spots_left' ) ); ?></p>
								<?php endif; ?>
								<?php echo do_shortcode( '[mpej_form type="event" related="' . (int) $eid . '"]' ); ?>
							</div>
						<?php elseif ( $reg && ! $past ) : ?>
							<p class="notice-box"><?php echo esc_html( null !== $spots && 0 === $spots ? mpej_t( 'event_full' ) : mpej_t( 'registration_closed' ) ); ?></p>
						<?php elseif ( ! $reg && ! $past ) : ?>
							<p class="notice-box notice-box--soft"><?php echo mpej_icon( 'check' ); // phpcs:ignore ?><?php mpej_e( 'free_entry' ); ?></p>
						<?php endif; ?>
					</div>
				</div>

				<aside class="event-single__aside">
					<dl class="facts reveal">
						<div><dt><?php echo mpej_icon( 'calendar' ); // phpcs:ignore ?><?php mpej_e( 'date' ); ?></dt><dd><?php echo esc_html( mpej_event_date_label( $eid ) ); ?></dd></div>
						<div><dt><?php echo mpej_icon( 'clock' ); // phpcs:ignore ?><?php mpej_e( 'time' ); ?></dt><dd><?php echo esc_html( mpej_event_time_range( $eid ) ); ?></dd></div>
						<?php if ( $location ) : ?>
							<div><dt><?php echo mpej_icon( 'pin' ); // phpcs:ignore ?><?php mpej_e( 'location' ); ?></dt><dd><?php echo esc_html( $location ); ?><br><a class="link-arrow" target="_blank" rel="noopener" href="<?php echo esc_url( mpej_directions_url( $mapq ? $mapq : $location ) ); ?>"><?php mpej_e( 'directions' ); ?></a></dd></div>
						<?php endif; ?>
					</dl>
					<?php if ( $reg && mpej_event_registration_open( $eid ) ) : ?>
						<a class="btn btn--fire btn--block" href="#inscription"><?php mpej_e( 'register' ); ?></a>
					<?php endif; ?>
					<?php if ( ! $past ) : ?>
						<div class="add-cal reveal">
							<p class="add-cal__label"><?php mpej_e( 'add_calendar' ); ?></p>
							<a class="btn btn--outline btn--sm" href="<?php echo esc_url( mpej_google_calendar_url( $eid ) ); ?>" target="_blank" rel="noopener"><?php mpej_e( 'google_calendar' ); ?></a>
							<a class="btn btn--outline btn--sm" href="<?php echo esc_url( mpej_ics_url( $eid ) ); ?>"><?php mpej_e( 'apple_calendar' ); ?></a>
						</div>
					<?php endif; ?>
					<?php mpej_share_links( get_permalink(), get_the_title() ); ?>
				</aside>
			</div>
		</div>
	</article>
	<?php
endwhile;
get_footer();
