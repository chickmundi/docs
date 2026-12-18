<?php
/**
 * Instant snow removal estimate: [llps_snow_estimate]
 *
 * Visitors pick driveway size, sidewalks and plan, and see a price range.
 * Ranges are edited in LLPS › Business Info › Snow estimate. Modes:
 * off (hidden), demo (placeholder values with a visible "Demo prices" tag),
 * live (LLPS-approved ranges). The final price is always confirmed by the team.
 */

defined( 'ABSPATH' ) || exit;

class LLPS_Estimator {

	public static function init(): void {
		add_shortcode( 'llps_snow_estimate', array( __CLASS__, 'shortcode' ) );
	}

	public static function default_rates(): string {
		return "driveway | Single (1 car) | 95 | 125\n" .
			"driveway | Double (2 cars) | 125 | 165\n" .
			"driveway | Triple or extra wide | 160 | 210\n" .
			"driveway | Long or acreage driveway | 240 | 400\n" .
			"walk | No sidewalk | 0 | 0\n" .
			"walk | Front sidewalk | 15 | 25\n" .
			"walk | Front and side (corner lot) | 30 | 45\n" .
			"plan | Essential | 1 | 1\n" .
			"plan | Premium | 1.3 | 1.3";
	}

	/** @return array{driveway:array,walk:array,plan:array} */
	public static function rates(): array {
		$out = array( 'driveway' => array(), 'walk' => array(), 'plan' => array() );
		foreach ( preg_split( '/\r?\n/', (string) llps_get( 'estimate_rates' ) ) as $line ) {
			$p = array_map( 'trim', explode( '|', $line ) );
			if ( count( $p ) < 4 || ! isset( $out[ strtolower( $p[0] ) ] ) || '' === $p[1] ) {
				continue;
			}
			$min = (float) $p[2];
			$max = max( $min, (float) $p[3] );
			$out[ strtolower( $p[0] ) ][] = array( 'label' => $p[1], 'min' => $min, 'max' => $max );
		}
		return $out;
	}

	public static function mode(): string {
		$m = (string) llps_get( 'estimate_mode' );
		return in_array( $m, array( 'demo', 'live' ), true ) ? $m : 'off';
	}

	public static function shortcode( $atts = array() ): string {
		$mode  = self::mode();
		$rates = self::rates();
		if ( 'off' === $mode || ! $rates['driveway'] ) {
			return '';
		}
		if ( ! $rates['walk'] ) {
			$rates['walk'] = array( array( 'label' => __( 'No sidewalk', 'llps-core' ), 'min' => 0, 'max' => 0 ) );
		}
		if ( ! $rates['plan'] ) {
			$rates['plan'] = array( array( 'label' => __( 'Standard', 'llps-core' ), 'min' => 1, 'max' => 1 ) );
		}
		$atts  = shortcode_atts( array( 'title' => __( 'What will snow removal cost?', 'llps-core' ) ), $atts );
		$unit  = (string) llps_get( 'estimate_unit' ) ?: __( 'per month', 'llps-core' );
		$quote = add_query_arg( 'service', 'snow', home_url( '/contact/' ) );
		$demo  = 'demo' === $mode;
		static $n = 0;
		++$n;
		wp_enqueue_script( 'llps-estimate', LLPS_CORE_URL . 'assets/js/estimate.js', array(), LLPS_CORE_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );

		$labels = array(
			'driveway' => __( 'Driveway size', 'llps-core' ),
			'walk'     => __( 'Sidewalks', 'llps-core' ),
			'plan'     => __( 'Plan', 'llps-core' ),
		);
		$icons  = array(
			'driveway' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 20 8 4h8l4 16"/><path d="M12 6v2M12 11v2M12 16v2"/></svg>',
			'walk'     => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 19h18M5 19V9l7-5 7 5v10"/><path d="M3 15h18"/></svg>',
			'plan'     => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2v20M4 6.5l16 11M20 6.5l-16 11"/></svg>',
		);
		ob_start();
		?>
		<div class="llps-est<?php echo $demo ? ' is-demo' : ''; ?>" data-llps-est data-unit="<?php echo esc_attr( $unit ); ?>" data-quote="<?php echo esc_url( $quote ); ?>">
			<div class="llps-est__head">
				<p class="llps-est__kicker"><?php echo $icons['plan']; // phpcs:ignore ?> <?php esc_html_e( 'Instant estimate', 'llps-core' ); ?>
					<?php if ( $demo ) : ?><span class="llps-est__demo" title="<?php esc_attr_e( 'Placeholder prices for the preview site. Replace with LLPS-approved ranges before launch.', 'llps-core' ); ?>"><?php esc_html_e( 'Demo prices', 'llps-core' ); ?></span><?php endif; ?>
				</p>
				<h2 class="llps-est__title"><?php echo esc_html( $atts['title'] ); ?></h2>
				<p class="llps-est__lead"><?php esc_html_e( 'Pick your driveway, sidewalks and plan to see a typical price range for residential snow removal.', 'llps-core' ); ?></p>
			</div>
			<div class="llps-est__grid">
				<div class="llps-est__inputs">
					<?php foreach ( array( 'driveway', 'walk', 'plan' ) as $g ) : ?>
						<fieldset class="llps-est__group">
							<legend><span class="llps-est__icon"><?php echo $icons[ $g ]; // phpcs:ignore ?></span><?php echo esc_html( $labels[ $g ] ); ?></legend>
							<div class="llps-est__opts">
								<?php foreach ( $rates[ $g ] as $i => $r ) : ?>
									<label class="llps-est__opt">
										<input type="radio" name="est-<?php echo esc_attr( $g . '-' . $n ); ?>" value="<?php echo (int) $i; ?>" data-group="<?php echo esc_attr( $g ); ?>" data-label="<?php echo esc_attr( $r['label'] ); ?>" data-min="<?php echo esc_attr( $r['min'] ); ?>" data-max="<?php echo esc_attr( $r['max'] ); ?>" <?php checked( 'driveway' === $g ? 1 : 0, $i ); ?>>
										<span><?php echo esc_html( $r['label'] ); ?></span>
									</label>
								<?php endforeach; ?>
							</div>
						</fieldset>
					<?php endforeach; ?>
				</div>
				<div class="llps-est__result" aria-live="polite">
					<p class="llps-est__result-label"><?php esc_html_e( 'Typical range', 'llps-core' ); ?></p>
					<p class="llps-est__price"><span data-est-min>$0</span><span class="llps-est__dash">–</span><span data-est-max>$0</span></p>
					<p class="llps-est__unit"><?php echo esc_html( $unit ); ?>, <?php esc_html_e( 'before tax', 'llps-core' ); ?></p>
					<p class="llps-est__summary" data-est-summary></p>
					<a class="llps-est__cta" href="<?php echo esc_url( $quote . '#quote' ); ?>" data-est-cta><?php esc_html_e( 'Book snow removal', 'llps-core' ); ?> <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></a>
					<p class="llps-est__note"><?php esc_html_e( 'Estimate only. Your final price is confirmed after our team reviews your property. On-call and commercial clearing are quoted individually.', 'llps-core' ); ?></p>
				</div>
			</div>
			<noscript><p class="llps-est__note"><?php esc_html_e( 'Turn on JavaScript to see an estimate, or request a quote and our team will price your property.', 'llps-core' ); ?></p></noscript>
		</div>
		<?php
		return (string) ob_get_clean();
	}
}
