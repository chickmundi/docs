<?php
/**
 * Analytics consent. GA4 and the Meta Pixel are configured in mall settings and are
 * injected by assets/js/main.js only after the visitor accepts (or immediately when
 * consent is disabled in settings). First-party counters (no cookie) always run.
 */

use StarMall\Settings;

defined( 'ABSPATH' ) || exit;

function smt_tracking_config(): array {
	return array(
		'ga4'      => (string) Settings::get( 'ga4_id' ),
		'pixel'    => (string) Settings::get( 'meta_pixel_id' ),
		'required' => (bool) Settings::get( 'consent_required' ),
	);
}

add_action(
	'wp_footer',
	static function () {
		$cfg = smt_tracking_config();
		if ( get_query_var( 'sm_app' ) || ( '' === $cfg['ga4'] && '' === $cfg['pixel'] ) ) {
			return;
		}
		echo '<script id="smt-tracking" type="application/json">' . wp_json_encode( $cfg ) . '</script>';
		if ( ! $cfg['required'] ) {
			return;
		}
		$privacy = get_page_by_path( 'privacy-policy' );
		?>
		<div class="consent-bar" role="dialog" aria-live="polite" aria-label="<?php sm_e( 'Mesure d’audience', 'Audience measurement' ); ?>" hidden data-consent-bar>
			<p><?php sm_e( 'Nous aimerions mesurer l’audience du site avec Google Analytics et Meta afin de l’améliorer. Vous pouvez refuser : le site fonctionne de la même façon.', 'We would like to measure site traffic with Google Analytics and Meta to improve it. You can decline: the site works the same way.' ); ?>
			<?php if ( $privacy ) : ?><a href="<?php echo esc_url( get_permalink( $privacy ) ); ?>"><?php sm_e( 'En savoir plus', 'Learn more' ); ?></a><?php endif; ?></p>
			<div class="consent-bar__actions">
				<button class="btn" type="button" data-consent="denied"><?php sm_e( 'Refuser', 'Decline' ); ?></button>
				<button class="btn btn--primary" type="button" data-consent="granted"><?php sm_e( 'Accepter', 'Accept' ); ?></button>
			</div>
		</div>
		<?php
	}
);
