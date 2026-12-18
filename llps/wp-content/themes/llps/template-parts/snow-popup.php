<?php
/**
 * Seasonal snow removal popup + floating chip.
 * Shown in winter only (LLPS › Business Info › Seasonal promotion), never on the
 * contact page or the snow service pages. Copy uses only facts published by LLPS.
 */

defined( 'ABSPATH' ) || exit;

$snow  = get_page_by_path( 'snow-removal', OBJECT, 'llps_service' );
$quote = add_query_arg( 'service', 'snow', llps_t_quote_url() );
$quote = preg_replace( '/#.*$/', '', $quote ) . '#quote';
$delay = max( 2, min( 120, (int) llps_t( 'snow_popup_delay', '8' ) ) );
?>
<dialog class="snow-pop" id="snow-pop" aria-labelledby="snow-pop-title" data-snow-pop data-delay="<?php echo (int) $delay; ?>">
	<div class="snow-pop__grid">
		<div class="snow-pop__media">
			<?php echo llps_image( $snow ? get_post_thumbnail_id( $snow ) : 0, 'llps-card', array( 'alt' => '', 'loading' => 'lazy' ), '' ); // phpcs:ignore ?>
			<span class="snow-pop__flakes" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i></span>
			<span class="snow-pop__stamp" aria-hidden="true">
				<svg class="snow-pop__ring" viewBox="0 0 134 134"><defs><path id="snow-ring" d="M67,67 m-56,0 a56,56 0 1,1 112,0 a56,56 0 1,1 -112,0"/></defs><text><textPath href="#snow-ring"><?php esc_html_e( 'Guaranteed · or next clearing free ·', 'llps' ); ?></textPath></text></svg>
				<span><strong>24</strong><?php esc_html_e( 'hours', 'llps' ); ?></span>
			</span>
		</div>
		<div class="snow-pop__body">
			<p class="snow-pop__kicker"><?php echo llps_icon( 'snow' ); // phpcs:ignore ?> <?php esc_html_e( 'Snow season is here', 'llps' ); ?></p>
			<h2 id="snow-pop-title"><?php esc_html_e( 'Wake up to a', 'llps' ); ?> <em><?php esc_html_e( 'clear driveway', 'llps' ); ?></em> <?php esc_html_e( 'all winter.', 'llps' ); ?></h2>
			<p><?php esc_html_e( 'Driveways and sidewalks cleared within 24 hours of a completed snowfall, guaranteed, or your next clearing is free.', 'llps' ); ?></p>
			<ul class="snow-pop__list">
				<li><?php echo llps_icon( 'check' ); // phpcs:ignore ?> <?php esc_html_e( 'Essential, Premium and on-call residential plans', 'llps' ); ?></li>
				<li><?php echo llps_icon( 'check' ); // phpcs:ignore ?> <?php esc_html_e( 'Commercial lots and acreages', 'llps' ); ?></li>
				<li><?php echo llps_icon( 'check' ); // phpcs:ignore ?> <?php echo esc_html( sprintf( __( 'Serving %s', 'llps' ), implode( ', ', array_slice( llps_t_areas(), 0, 3 ) ) . __( ' and area', 'llps' ) ) ); ?></li>
			</ul>
			<div class="snow-pop__actions">
				<a class="btn btn--primary" href="<?php echo esc_url( $quote ); ?>" data-snow-cta><?php esc_html_e( 'Get my snow removal quote', 'llps' ); ?> <?php echo llps_icon( 'arrow' ); // phpcs:ignore ?></a>
				<a class="btn btn--ghost" href="<?php echo esc_url( llps_t_tel() ); ?>"><?php echo llps_icon( 'phone' ); // phpcs:ignore ?> <?php echo esc_html( llps_t( 'phone', '587-988-8266' ) ); ?></a>
				<button type="button" class="snow-pop__no" data-snow-close><?php esc_html_e( 'Maybe later', 'llps' ); ?></button>
			</div>
		</div>
	</div>
	<button type="button" class="snow-pop__close" data-snow-close aria-label="<?php esc_attr_e( 'Close', 'llps' ); ?>"><?php echo llps_icon( 'close' ); // phpcs:ignore ?></button>
</dialog>
<a class="snow-chip" href="<?php echo esc_url( $quote ); ?>" data-snow-chip hidden><?php echo llps_icon( 'snow' ); // phpcs:ignore ?> <?php esc_html_e( 'Snow removal quote', 'llps' ); ?></a>
