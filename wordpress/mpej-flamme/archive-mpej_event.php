<?php
/**
 * Events: list of upcoming events, or a month calendar (?view=calendar&m=YYYY-MM).
 */
get_header();
mpej_page_hero( mpej_t( 'events' ), mpej_t( 'events_sub_page' ), mpej_t( 'events_title' ) );
// phpcs:disable WordPress.Security.NonceVerification
$view = ( isset( $_GET['view'] ) && 'calendar' === $_GET['view'] ) ? 'calendar' : 'list';
$base = mpej_archive_url( 'mpej_event' );
?>
<div class="section">
	<div class="container">
		<div class="view-switch reveal" role="tablist">
			<a class="view-switch__btn<?php echo 'list' === $view ? ' is-active' : ''; ?>" href="<?php echo esc_url( $base ); ?>" <?php echo 'list' === $view ? 'aria-current="page"' : ''; ?>><?php echo mpej_icon( 'menu' ); // phpcs:ignore ?><?php mpej_e( 'list_view' ); ?></a>
			<a class="view-switch__btn<?php echo 'calendar' === $view ? ' is-active' : ''; ?>" href="<?php echo esc_url( add_query_arg( 'view', 'calendar', $base ) ); ?>" <?php echo 'calendar' === $view ? 'aria-current="page"' : ''; ?>><?php echo mpej_icon( 'calendar' ); // phpcs:ignore ?><?php mpej_e( 'calendar_view' ); ?></a>
		</div>

		<?php if ( 'list' === $view ) : ?>
			<?php if ( have_posts() ) : ?>
				<div class="event-list">
					<?php
					while ( have_posts() ) :
						the_post();
						get_template_part( 'template-parts/event', 'row' );
					endwhile;
					?>
				</div>
				<?php mpej_pagination(); ?>
			<?php else : ?>
				<p class="empty"><?php mpej_e( 'no_events' ); ?></p>
			<?php endif; ?>
		<?php else : ?>
			<?php
			$tz    = wp_timezone();
			$m_raw = isset( $_GET['m'] ) ? sanitize_text_field( wp_unslash( $_GET['m'] ) ) : '';
			$first = preg_match( '/^\d{4}-\d{2}$/', $m_raw ) ? DateTimeImmutable::createFromFormat( '!Y-m-d', $m_raw . '-01', $tz ) : null;
			if ( ! $first ) {
				$first = ( new DateTimeImmutable( 'now', $tz ) )->modify( 'first day of this month' )->setTime( 0, 0 );
			}
			$next  = $first->modify( '+1 month' );
			$prev  = $first->modify( '-1 month' );
			$q     = new WP_Query(
				array(
					'post_type'        => 'mpej_event',
					'posts_per_page'   => 100,
					'no_found_rows'    => true,
					'meta_key'         => '_mpej_start', // phpcs:ignore WordPress.DB.SlowDBQuery
					'orderby'          => 'meta_value',
					'order'            => 'ASC',
					'meta_query'       => array( // phpcs:ignore WordPress.DB.SlowDBQuery
						array(
							'key'     => '_mpej_start',
							'value'   => array( $first->format( 'Y-m-d\T00:00' ), $next->modify( '-1 day' )->format( 'Y-m-d\T23:59' ) ),
							'compare' => 'BETWEEN',
						),
					),
					'mpej_skip_filter' => true,
				)
			);
			$by_day = array();
			foreach ( $q->posts as $p ) {
				$s = mpej_event_date( $p->ID );
				if ( $s ) {
					$by_day[ (int) $s->format( 'j' ) ][] = $p;
				}
			}
			$lead  = (int) $first->format( 'w' ); // Sunday-first weeks.
			$days  = (int) $first->format( 't' );
			$today = ( new DateTimeImmutable( 'now', $tz ) )->format( 'Y-m-j' );
			?>
			<div class="calendar reveal">
				<div class="calendar__head">
					<a class="icon-btn" href="<?php echo esc_url( add_query_arg( array( 'view' => 'calendar', 'm' => $prev->format( 'Y-m' ) ), $base ) ); ?>" aria-label="<?php echo esc_attr( mpej_t( 'prev_month' ) ); ?>"><?php echo mpej_icon( 'left' ); // phpcs:ignore ?></a>
					<h2 class="calendar__title"><?php echo esc_html( mpej_month_name( (int) $first->format( 'n' ) ) . ' ' . $first->format( 'Y' ) ); ?></h2>
					<a class="icon-btn" href="<?php echo esc_url( add_query_arg( array( 'view' => 'calendar', 'm' => $next->format( 'Y-m' ) ), $base ) ); ?>" aria-label="<?php echo esc_attr( mpej_t( 'next_month' ) ); ?>"><?php echo mpej_icon( 'right' ); // phpcs:ignore ?></a>
				</div>
				<div class="calendar__grid">
					<?php for ( $i = 0; $i < 7; $i++ ) : ?>
						<div class="calendar__dow"><?php echo esc_html( mb_substr( mpej_day_name( $i ), 0, 3 ) ); ?></div>
					<?php endfor; ?>
					<?php for ( $i = 0; $i < $lead; $i++ ) : ?>
						<div class="calendar__cell is-empty" aria-hidden="true"></div>
					<?php endfor; ?>
					<?php
					for ( $d = 1; $d <= $days; $d++ ) :
						$has = ! empty( $by_day[ $d ] );
						$cls = 'calendar__cell' . ( $has ? ' has-events' : '' ) . ( $today === $first->format( 'Y-m-' ) . $d ? ' is-today' : '' );
						?>
						<div class="<?php echo esc_attr( $cls ); ?>">
							<span class="calendar__day"><?php echo (int) $d; ?></span>
							<?php
							if ( $has ) :
								foreach ( $by_day[ $d ] as $p ) :
									$s = mpej_event_date( $p->ID );
									?>
									<a class="calendar__event" href="<?php echo esc_url( get_permalink( $p ) ); ?>">
										<span class="calendar__time"><?php echo esc_html( mpej_format_time( $s->format( 'H:i' ) ) ); ?></span>
										<?php echo esc_html( get_the_title( $p ) ); ?>
									</a>
									<?php
								endforeach;
							endif;
							?>
						</div>
					<?php endfor; ?>
				</div>
			</div>
			<?php if ( ! $q->posts ) : ?>
				<p class="empty"><?php mpej_e( 'no_events' ); ?></p>
			<?php endif; ?>
		<?php endif; ?>
		<?php // phpcs:enable ?>
	</div>
</div>
<?php
get_footer();
