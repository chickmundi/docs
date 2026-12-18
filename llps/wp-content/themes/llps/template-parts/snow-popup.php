<?php
/**
 * Seasonal popup + floating chip: snow removal in winter, clean-ups in spring
 * and fall, lawn care in summer (LLPS › Business Info › Seasonal promotion).
 * Never shown on the contact page or the featured service's own page.
 * Copy uses only facts published by LLPS.
 */

defined( 'ABSPATH' ) || exit;

$sd    = llps_season_data();
$key   = $sd['key'];
$svc   = get_page_by_path( $sd['service'], OBJECT, 'llps_service' );
$quote = $sd['quote'];
$delay = max( 2, min( 120, (int) llps_t( 'snow_popup_delay', '8' ) ) );
$areas = implode( ', ', array_slice( llps_t_areas(), 0, 3 ) ) . __( ' and area', 'llps' );
$copy  = array(
	'winter' => array(
		'kicker' => __( 'Snow season is here', 'llps' ),
		'title'  => array( __( 'Wake up to a', 'llps' ), __( 'clear driveway', 'llps' ), __( 'all winter.', 'llps' ) ),
		'text'   => __( 'Driveways and sidewalks cleared within 24 hours of a completed snowfall, guaranteed, or your next clearing is free.', 'llps' ),
		'list'   => array( __( 'Essential, Premium and on-call residential plans', 'llps' ), __( 'Commercial lots and acreages', 'llps' ) ),
		'cta'    => __( 'Get my snow removal quote', 'llps' ),
		'ring'   => __( 'Guaranteed · or next clearing free ·', 'llps' ),
		'chip'   => __( 'Snow removal quote', 'llps' ),
	),
	'spring' => array(
		'kicker' => __( 'Spring clean-up season', 'llps' ),
		'title'  => array( __( 'Give your lawn a', 'llps' ), __( 'fresh start', 'llps' ), __( 'this spring.', 'llps' ) ),
		'text'   => __( 'Spring packages with power raking, aeration and fertilizer, plus licensed weed control and overseeding.', 'llps' ),
		'list'   => array( __( 'Starter, Advanced and Premium spring packages', 'llps' ), __( 'Licensed weed control & fertilizer', 'llps' ) ),
		'cta'    => __( 'Book my spring clean-up', 'llps' ),
		'ring'   => __( 'Rake · Aerate · Fertilize · Grow ·', 'llps' ),
		'chip'   => __( 'Spring clean-up quote', 'llps' ),
	),
	'summer' => array(
		'kicker' => __( 'Lawn season', 'llps' ),
		'title'  => array( __( 'A sharp lawn,', 'llps' ), __( 'every week', 'llps' ), __( 'of summer.', 'llps' ) ),
		'text'   => __( 'Weekly, bi-weekly or one-time mowing for homes, acreages and businesses, with mulching included.', 'llps' ),
		'list'   => array( __( 'Weekly, bi-weekly or one-time visits', 'llps' ), __( 'Weed control & fertilizer programs', 'llps' ) ),
		'cta'    => __( 'Get my lawn care quote', 'llps' ),
		'ring'   => __( 'Mow · Trim · Mulch · Repeat ·', 'llps' ),
		'chip'   => __( 'Lawn care quote', 'llps' ),
	),
	'fall'   => array(
		'kicker' => __( 'Fall clean-up season', 'llps' ),
		'title'  => array( __( 'Leave the leaves', 'llps' ), __( 'to us', 'llps' ), __( 'this fall.', 'llps' ) ),
		'text'   => __( 'Fall clean-ups that get your yard ready for winter, and snow removal plans with our 24-hour clearing guarantee.', 'llps' ),
		'list'   => array( __( 'Fall clean-ups for homes and acreages', 'llps' ), __( 'Snow removal plans for the season ahead', 'llps' ) ),
		'cta'    => __( 'Book my fall clean-up', 'llps' ),
		'ring'   => __( 'Rake · Bag · Haul · Ready for winter ·', 'llps' ),
		'chip'   => __( 'Fall clean-up quote', 'llps' ),
	),
);
$c = $copy[ $key ] ?? $copy['summer'];
?>
<dialog class="snow-pop snow-pop--<?php echo esc_attr( $key ); ?>" id="snow-pop" aria-labelledby="snow-pop-title" data-snow-pop data-season="<?php echo esc_attr( $key ); ?>" data-delay="<?php echo (int) $delay; ?>">
	<div class="snow-pop__grid">
		<div class="snow-pop__media">
			<?php echo llps_image( $svc ? get_post_thumbnail_id( $svc ) : 0, 'llps-card', array( 'alt' => '', 'loading' => 'lazy' ), '' ); // phpcs:ignore ?>
			<?php if ( 'summer' !== $key ) : ?><span class="snow-pop__flakes" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i></span><?php endif; ?>
			<span class="snow-pop__stamp" aria-hidden="true">
				<svg class="snow-pop__ring" viewBox="0 0 134 134"><defs><path id="snow-ring" d="M67,67 m-56,0 a56,56 0 1,1 112,0 a56,56 0 1,1 -112,0"/></defs><text><textPath href="#snow-ring" textLength="350" lengthAdjust="spacing"><?php echo esc_html( $c['ring'] ); ?></textPath></text></svg>
				<?php if ( 'winter' === $key ) : ?>
					<span><strong>24</strong><?php esc_html_e( 'hours', 'llps' ); ?></span>
				<?php else : ?>
					<span class="snow-pop__stamp-icon"><?php echo llps_icon( $sd['icon'] ); // phpcs:ignore ?></span>
				<?php endif; ?>
			</span>
		</div>
		<div class="snow-pop__body">
			<p class="snow-pop__kicker"><?php echo llps_icon( $sd['icon'] ); // phpcs:ignore ?> <?php echo esc_html( $c['kicker'] ); ?></p>
			<h2 id="snow-pop-title"><?php echo esc_html( $c['title'][0] ); ?> <em><?php echo esc_html( $c['title'][1] ); ?></em> <?php echo esc_html( $c['title'][2] ); ?></h2>
			<p><?php echo esc_html( $c['text'] ); ?></p>
			<ul class="snow-pop__list">
				<?php foreach ( $c['list'] as $li ) : ?>
					<li><?php echo llps_icon( 'check' ); // phpcs:ignore ?> <?php echo esc_html( $li ); ?></li>
				<?php endforeach; ?>
				<li><?php echo llps_icon( 'check' ); // phpcs:ignore ?> <?php echo esc_html( sprintf( __( 'Serving %s', 'llps' ), $areas ) ); ?></li>
			</ul>
			<div class="snow-pop__actions">
				<a class="btn btn--primary" href="<?php echo esc_url( $quote ); ?>" data-snow-cta><?php echo esc_html( $c['cta'] ); ?> <?php echo llps_icon( 'arrow' ); // phpcs:ignore ?></a>
				<a class="btn btn--ghost" href="<?php echo esc_url( llps_t_tel() ); ?>"><?php echo llps_icon( 'phone' ); // phpcs:ignore ?> <?php echo esc_html( llps_t( 'phone', '587-988-8266' ) ); ?></a>
				<button type="button" class="snow-pop__no" data-snow-close><?php esc_html_e( 'Maybe later', 'llps' ); ?></button>
			</div>
		</div>
	</div>
	<button type="button" class="snow-pop__close" data-snow-close aria-label="<?php esc_attr_e( 'Close', 'llps' ); ?>"><?php echo llps_icon( 'close' ); // phpcs:ignore ?></button>
</dialog>
<a class="snow-chip snow-chip--<?php echo esc_attr( $key ); ?>" href="<?php echo esc_url( $quote ); ?>" data-snow-chip hidden><?php echo llps_icon( $sd['icon'] ); // phpcs:ignore ?> <?php echo esc_html( $c['chip'] ); ?></a>
