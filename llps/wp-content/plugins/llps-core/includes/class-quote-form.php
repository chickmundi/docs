<?php
/**
 * Smart quote request form + simple contact form.
 *
 * Works without JavaScript (posts to admin-post.php) and is enhanced into a
 * multi-step form by assets/js/quote-form.js (posts to the REST endpoint).
 * Spam protection: honeypot, signed render timestamp, per-IP rate limit and a
 * `llps_quote_spam_check` filter for adding Turnstile/reCAPTCHA later.
 */

defined( 'ABSPATH' ) || exit;

class LLPS_Quote_Form {

	const MAX_FILES = 5;
	const MAX_BYTES = 8388608; // 8 MB per photo.

	public static function init(): void {
		add_shortcode( 'llps_quote_form', array( __CLASS__, 'shortcode' ) );
		add_shortcode( 'llps_contact_form', array( __CLASS__, 'contact_shortcode' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
		add_action( 'admin_post_nopriv_llps_quote', array( __CLASS__, 'fallback_post' ) );
		add_action( 'admin_post_llps_quote', array( __CLASS__, 'fallback_post' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ) );
	}

	public static function register_assets(): void {
		wp_register_style( 'llps-core', LLPS_CORE_URL . 'assets/css/llps-core.css', array(), LLPS_CORE_VERSION );
		wp_register_script( 'llps-quote-form', LLPS_CORE_URL . 'assets/js/quote-form.js', array(), LLPS_CORE_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
		wp_localize_script(
			'llps-quote-form',
			'LLPSQuote',
			array(
				'endpoint' => esc_url_raw( rest_url( 'llps/v1/quote' ) ),
				'maxFiles' => self::MAX_FILES,
				'maxBytes' => self::MAX_BYTES,
				'i18n'     => array(
					'next'      => __( 'Continue', 'llps-core' ),
					'back'      => __( 'Back', 'llps-core' ),
					'sending'   => __( 'Sending…', 'llps-core' ),
					'error'     => __( 'Something went wrong. Please call us or try again.', 'llps-core' ),
					'required'  => __( 'Please fill in the highlighted fields.', 'llps-core' ),
					'tooMany'   => __( 'Please attach up to 5 photos.', 'llps-core' ),
					'tooBig'    => __( 'Each photo must be under 8 MB.', 'llps-core' ),
					'edit'      => __( 'Edit', 'llps-core' ),
					'remove'    => __( 'Remove photo', 'llps-core' ),
					'none'      => __( 'Not specified', 'llps-core' ),
					'photos'    => __( 'photo(s) attached', 'llps-core' ),
					'sections'  => array(
						__( 'Service', 'llps-core' ),
						__( 'Property', 'llps-core' ),
						__( 'Details', 'llps-core' ),
						__( 'Contact', 'llps-core' ),
					),
				),
			)
		);
	}

	public static function upload_dir(): string {
		$u = wp_upload_dir( null, false );
		return trailingslashit( $u['basedir'] ) . 'llps-leads';
	}

	private static function token(): string {
		$t = (string) time();
		return $t . '.' . hash_hmac( 'sha256', $t, wp_salt( 'auth' ) );
	}

	private static function token_ok( string $token ): bool {
		$parts = explode( '.', $token );
		if ( 2 !== count( $parts ) || ! hash_equals( hash_hmac( 'sha256', $parts[0], wp_salt( 'auth' ) ), $parts[1] ) ) {
			return false;
		}
		$age = time() - (int) $parts[0];
		return $age >= 3 && $age <= DAY_IN_SECONDS;
	}

	/** Extra questions per service group. type: select|radio|checks|text */
	public static function conditional_fields(): array {
		return array(
			'lawn'         => array(
				'lot_size'  => array( __( 'Property size', 'llps-core' ), 'select', array( 'Standard city lot', 'Large or corner lot', 'Acreage', 'Commercial property', 'Not sure' ) ),
				'frequency' => array( __( 'How often?', 'llps-core' ), 'radio', array( 'One-time', 'Weekly', 'Bi-weekly', 'Full-season program' ) ),
				'bagging'   => array( __( 'Bag the clippings?', 'llps-core' ), 'radio', array( 'Mulch (included)', 'Bag them (add-on)', 'Not sure' ) ),
			),
			'snow'         => array(
				'surfaces'  => array( __( 'What needs clearing?', 'llps-core' ), 'checks', array( 'Driveway', 'Sidewalks', 'Parking lot', 'Acreage driveway', 'Walkways / steps' ) ),
				'package'   => array( __( 'Service type', 'llps-core' ), 'select', array( 'Seasonal / monthly', 'One-time or on-call', 'Not sure yet' ) ),
				'ice'       => array( __( 'Ice control (ice melt / gravel)?', 'llps-core' ), 'radio', array( 'Yes', 'No', 'Not sure' ) ),
			),
			'landscaping'  => array(
				'project'   => array( __( 'Project type', 'llps-core' ), 'checks', array( 'New landscape', 'Sod', 'Garden beds / rock / mulch', 'Trees & shrubs', 'Stone patio or walkway', 'Retaining wall', 'Lighting / water feature' ) ),
				'design'    => array( __( 'Do you have a design?', 'llps-core' ), 'radio', array( 'Yes, I have plans', 'I have ideas', 'I need design help' ) ),
				'size'      => array( __( 'Approximate area', 'llps-core' ), 'text', array( 'e.g. backyard 40 × 30 ft' ) ),
			),
			'construction' => array(
				'project'   => array( __( 'Project type', 'llps-core' ), 'checks', array( 'Driveway', 'Sidewalk / curb', 'Pad (deck, hot tub, garage)', 'Garage floor', 'Decorative finish', 'Deck', 'Fence / gate' ) ),
				'size'      => array( __( 'Approximate size', 'llps-core' ), 'text', array( 'e.g. 24 × 22 ft double driveway' ) ),
				'existing'  => array( __( 'Is there existing material to remove?', 'llps-core' ), 'radio', array( 'Yes', 'No', 'Not sure' ) ),
			),
			'earthwork'    => array(
				'project'   => array( __( 'Work needed', 'llps-core' ), 'checks', array( 'Rough grading', 'Final grading', 'Post holes / piles', 'Trenching', 'Earth removal', 'Lot / brush clearing' ) ),
				'access'    => array( __( 'Site access', 'llps-core' ), 'text', array( 'e.g. 8 ft gate on side of house' ) ),
			),
		);
	}

	/** Small inline icon set for the quote flow (kept here so the plugin works with any theme). */
	public static function icon( string $name ): string {
		$p = array(
			'lawn'         => '<path d="M3 14h13l3-6"/><circle cx="7" cy="18" r="2"/><circle cx="16" cy="18" r="2"/><path d="M19 8h2"/>',
			'snow'         => '<path d="M12 2v20M4 6.5l16 11M20 6.5l-16 11"/><path d="M9 3l3 3 3-3M9 21l3-3 3 3"/>',
			'landscaping'  => '<path d="M12 20v-8"/><path d="M12 12c0-4-3-6-7-6 0 4 3 6 7 6zM12 10c0-3 2-5 6-5 0 3-2 5-6 5z"/>',
			'construction' => '<path d="M14 6l4 4M4 20l9-9"/><path d="M12 4l4-1 5 5-1 4-3-3-3 1-2-2 1-3z"/>',
			'earthwork'    => '<path d="M3 17h10V9H7l-4 4z"/><circle cx="6" cy="18" r="2"/><circle cx="11" cy="18" r="2"/><path d="M13 12l5-4 3 1v6h-4"/>',
			'other'        => '<path d="M4 5h16v11H9l-5 4z"/><path d="M9 10h6"/>',
			'home'         => '<path d="M3 11l9-7 9 7"/><path d="M5 10v10h14V10"/><path d="M10 20v-5h4v5"/>',
			'building'     => '<rect x="4" y="3" width="16" height="18" rx="1"/><path d="M8 7h2M14 7h2M8 11h2M14 11h2M8 15h2M14 15h2"/>',
			'acreage'      => '<path d="M2 18c4-3 8-3 10-6s6-5 10-4"/><path d="M2 21h20"/><path d="M17 4v4M15 6h4"/>',
			'camera'       => '<path d="M4 8h3l2-3h6l2 3h3v11H4z"/><circle cx="12" cy="13" r="3.5"/>',
			'check'        => '<path d="M4 12l5 5L20 6"/>',
			'phone'        => '<path d="M5 3h4l2 5-2.5 1.5a11 11 0 005 5L15 12l5 2v4a2 2 0 01-2 2A16 16 0 013 5a2 2 0 012-2"/>',
			'text'         => '<path d="M4 5h16v11H9l-5 4z"/>',
			'mail'         => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>',
			'arrow'        => '<path d="M5 12h14M13 6l6 6-6 6"/>',
			'back'         => '<path d="M19 12H5M11 6l-6 6 6 6"/>',
			'edit'         => '<path d="M4 20h4L19 9l-4-4L4 16z"/>',
			'close'        => '<path d="M6 6l12 12M18 6L6 18"/>',
		);
		return '<svg class="lq-ico" viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . ( $p[ $name ] ?? $p['other'] ) . '</svg>';
	}

	/** Short descriptions for the service tiles. */
	private static function group_blurbs(): array {
		return array(
			'lawn'         => __( 'Mowing, clean-ups, weed control', 'llps-core' ),
			'snow'         => __( 'Driveways, walks, commercial lots', 'llps-core' ),
			'landscaping'  => __( 'Design, sod, patios, walls', 'llps-core' ),
			'construction' => __( 'Driveways, pads, decks, fences', 'llps-core' ),
			'earthwork'    => __( 'Grading, augering, trenching', 'llps-core' ),
			'other'        => __( 'Consulting, or not sure yet', 'llps-core' ),
		);
	}

	public static function shortcode( $atts ): string {
		$atts = shortcode_atts( array( 'service' => '' ), $atts, 'llps_quote_form' );
		wp_enqueue_script( 'llps-quote-form' );
		wp_enqueue_style( 'llps-core' );
		$groups = llps_service_groups();
		$pre    = sanitize_key( $atts['service'] );
		if ( ! $pre && isset( $_GET['service'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$pre = sanitize_key( wp_unslash( $_GET['service'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		}
		$pre    = isset( $groups[ $pre ] ) ? $pre : '';
		$winter = function_exists( 'llps_is_winter' ) && llps_is_winter();
		if ( $winter && isset( $groups['snow'] ) ) {
			$groups = array( 'snow' => $groups['snow'] ) + $groups;
		}
		$blurbs = self::group_blurbs();
		if ( isset( $_GET['quote'] ) && 'sent' === $_GET['quote'] ) { // phpcs:ignore WordPress.Security.NonceVerification
			return self::confirmation();
		}
		$steps = array(
			1 => __( 'Service', 'llps-core' ),
			2 => __( 'Property', 'llps-core' ),
			3 => __( 'Details', 'llps-core' ),
			4 => __( 'Contact', 'llps-core' ),
			5 => __( 'Review', 'llps-core' ),
		);
		$times = array( 'As soon as possible', 'Within a month', 'This season', 'Next season', 'Just planning' );
		ob_start();
		?>
		<form class="llps-form llps-quote" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data" novalidate data-llps-quote data-start="<?php echo $pre ? '1' : '0'; ?>">
			<input type="hidden" name="action" value="llps_quote">
			<input type="hidden" name="form_type" value="quote">
			<input type="hidden" name="token" value="<?php echo esc_attr( self::token() ); ?>">
			<input type="hidden" name="return" value="<?php echo esc_url( get_permalink() ?: home_url( '/' ) ); ?>">
			<div class="llps-hp" aria-hidden="true"><label>Company website<input type="text" name="company_website" tabindex="-1" autocomplete="off"></label></div>

			<div class="lq-head">
				<div class="lq-meter" aria-hidden="true"><span class="lq-meter__bar"></span></div>
				<ol class="llps-steps" aria-label="<?php esc_attr_e( 'Form progress', 'llps-core' ); ?>">
					<?php foreach ( $steps as $n => $label ) : ?>
						<li class="<?php echo 1 === $n ? 'is-active' : ''; ?>"><span class="lq-dot" aria-hidden="true"><span><?php echo (int) $n; ?></span><?php echo self::icon( 'check' ); // phpcs:ignore ?></span><span class="lq-step-label"><?php echo esc_html( $label ); ?></span></li>
					<?php endforeach; ?>
				</ol>
			</div>

			<div class="lq-stage">
			<fieldset class="llps-step is-active" data-step="1">
				<legend><span class="lq-kicker"><?php esc_html_e( 'Step 1 of 5', 'llps-core' ); ?></span><?php esc_html_e( 'What can we help you with?', 'llps-core' ); ?></legend>
				<div class="lq-tiles" role="radiogroup" aria-label="<?php esc_attr_e( 'Service type', 'llps-core' ); ?>">
					<?php foreach ( $groups as $key => $g ) : ?>
						<label class="lq-tile<?php echo ( $winter && 'snow' === $key ) ? ' lq-tile--season' : ''; ?>">
							<input type="radio" name="group" value="<?php echo esc_attr( $key ); ?>" data-label="<?php echo esc_attr( $g['label'] ); ?>" required <?php checked( $pre, $key ); ?>>
							<span class="lq-tile__card">
								<?php if ( $winter && 'snow' === $key ) : ?><span class="lq-badge"><?php esc_html_e( 'In season', 'llps-core' ); ?></span><?php endif; ?>
								<span class="lq-tile__icon"><?php echo self::icon( $key ); // phpcs:ignore ?></span>
								<strong><?php echo esc_html( $g['label'] ); ?></strong>
								<small><?php echo esc_html( $blurbs[ $key ] ?? '' ); ?></small>
								<span class="lq-tile__tick"><?php echo self::icon( 'check' ); // phpcs:ignore ?></span>
							</span>
						</label>
					<?php endforeach; ?>
				</div>
			</fieldset>

			<fieldset class="llps-step" data-step="2">
				<legend><span class="lq-kicker"><?php esc_html_e( 'Step 2 of 5', 'llps-core' ); ?></span><?php esc_html_e( 'Tell us about the property', 'llps-core' ); ?></legend>
				<div class="llps-field">
					<span class="llps-label" id="llps-ptype"><?php esc_html_e( 'Property type', 'llps-core' ); ?> <abbr title="required">*</abbr></span>
					<div class="lq-tiles lq-tiles--3" role="radiogroup" aria-labelledby="llps-ptype">
						<?php foreach ( array( 'Residential' => array( 'home', __( 'Home or townhouse', 'llps-core' ) ), 'Commercial' => array( 'building', __( 'Business, lot or complex', 'llps-core' ) ), 'Acreage' => array( 'acreage', __( 'Rural or large property', 'llps-core' ) ) ) as $val => $meta ) : ?>
							<label class="lq-tile lq-tile--compact">
								<input type="radio" name="property_type" value="<?php echo esc_attr( $val ); ?>" required>
								<span class="lq-tile__card">
									<span class="lq-tile__icon"><?php echo self::icon( $meta[0] ); // phpcs:ignore ?></span>
									<strong><?php echo esc_html( $val ); ?></strong>
									<small><?php echo esc_html( $meta[1] ); ?></small>
									<span class="lq-tile__tick"><?php echo self::icon( 'check' ); // phpcs:ignore ?></span>
								</span>
							</label>
						<?php endforeach; ?>
					</div>
				</div>
				<div class="llps-field lq-services">
					<span class="llps-label" id="llps-svc"><?php esc_html_e( 'Which service, specifically?', 'llps-core' ); ?> <span class="lq-opt"><?php esc_html_e( 'optional', 'llps-core' ); ?></span></span>
					<?php foreach ( $groups as $key => $g ) : ?>
						<div class="llps-inline llps-pills lq-svc-group" data-group="<?php echo esc_attr( $key ); ?>" role="radiogroup" aria-labelledby="llps-svc">
							<?php foreach ( $g['services'] as $s ) : ?>
								<label><input type="radio" name="service" value="<?php echo esc_attr( $s ); ?>"> <span><?php echo esc_html( $s ); ?></span></label>
							<?php endforeach; ?>
						</div>
					<?php endforeach; ?>
				</div>
			</fieldset>

			<fieldset class="llps-step" data-step="3">
				<legend><span class="lq-kicker"><?php esc_html_e( 'Step 3 of 5', 'llps-core' ); ?></span><?php esc_html_e( 'A few project details', 'llps-core' ); ?></legend>
				<?php foreach ( self::conditional_fields() as $group => $fields ) : ?>
					<div class="llps-conditional" data-for-group="<?php echo esc_attr( $group ); ?>">
						<?php foreach ( $fields as $name => $f ) : ?>
							<?php self::render_field( $group . '__' . $name, $f ); ?>
						<?php endforeach; ?>
					</div>
				<?php endforeach; ?>
				<div class="llps-field">
					<label for="llps-desc"><?php esc_html_e( 'Describe the job', 'llps-core' ); ?> <abbr title="required">*</abbr></label>
					<textarea id="llps-desc" name="description" rows="4" required maxlength="4000" aria-describedby="llps-desc-count" placeholder="<?php esc_attr_e( 'What would you like done? Anything we should know about the property?', 'llps-core' ); ?>"><?php echo isset( $_GET['estimate'] ) ? esc_textarea( mb_substr( sanitize_text_field( wp_unslash( $_GET['estimate'] ) ), 0, 300 ) . "\n" ) : ''; // phpcs:ignore WordPress.Security.NonceVerification ?></textarea>
					<p class="llps-help lq-count" id="llps-desc-count" aria-live="off"><span data-count>0</span> / 4000</p>
				</div>
				<div class="llps-field">
					<span class="llps-label" id="llps-time-l"><?php esc_html_e( 'When would you like it done?', 'llps-core' ); ?></span>
					<div class="llps-inline llps-pills" role="radiogroup" aria-labelledby="llps-time-l">
						<?php foreach ( $times as $i => $tf ) : ?>
							<label><input type="radio" name="timeframe" value="<?php echo esc_attr( $tf ); ?>" <?php checked( 0, $i ); ?>> <span><?php echo esc_html( $tf ); ?></span></label>
						<?php endforeach; ?>
					</div>
				</div>
				<div class="llps-field">
					<span class="llps-label" id="llps-photos-l"><?php esc_html_e( 'Photos', 'llps-core' ); ?> <span class="lq-opt"><?php esc_html_e( 'optional, but they help a lot', 'llps-core' ); ?></span></span>
					<label class="lq-drop" for="llps-photos" data-drop>
						<input id="llps-photos" type="file" name="photos[]" accept="image/jpeg,image/png,image/webp,image/heic" multiple aria-describedby="llps-photos-help" aria-labelledby="llps-photos-l">
						<span class="lq-drop__icon"><?php echo self::icon( 'camera' ); // phpcs:ignore ?></span>
						<span class="lq-drop__text"><strong><?php esc_html_e( 'Drop photos here or browse', 'llps-core' ); ?></strong><small id="llps-photos-help"><?php esc_html_e( 'Up to 5 photos, 8 MB each (JPG, PNG, WebP, HEIC)', 'llps-core' ); ?></small></span>
					</label>
					<ul class="lq-thumbs" data-thumbs aria-label="<?php esc_attr_e( 'Selected photos', 'llps-core' ); ?>"></ul>
				</div>
			</fieldset>

			<fieldset class="llps-step" data-step="4">
				<legend><span class="lq-kicker"><?php esc_html_e( 'Step 4 of 5', 'llps-core' ); ?></span><?php esc_html_e( 'How can we reach you?', 'llps-core' ); ?></legend>
				<div class="llps-row">
					<div class="llps-field"><label for="llps-name"><?php esc_html_e( 'Full name', 'llps-core' ); ?> <abbr title="required">*</abbr></label><input id="llps-name" name="name" autocomplete="name" required maxlength="120"></div>
					<div class="llps-field"><label for="llps-phone"><?php esc_html_e( 'Phone', 'llps-core' ); ?> <abbr title="required">*</abbr></label><input id="llps-phone" name="phone" type="tel" autocomplete="tel" required maxlength="40"></div>
				</div>
				<div class="llps-row">
					<div class="llps-field"><label for="llps-email"><?php esc_html_e( 'Email', 'llps-core' ); ?> <abbr title="required">*</abbr></label><input id="llps-email" name="email" type="email" autocomplete="email" required maxlength="190"></div>
					<div class="llps-field"><label for="llps-address"><?php esc_html_e( 'Property address', 'llps-core' ); ?> <abbr title="required">*</abbr></label><input id="llps-address" name="address" autocomplete="street-address" required maxlength="250"></div>
				</div>
				<div class="llps-field">
					<span class="llps-label" id="llps-cm"><?php esc_html_e( 'Best way to reach you', 'llps-core' ); ?></span>
					<div class="lq-tiles lq-tiles--3 lq-tiles--mini" role="radiogroup" aria-labelledby="llps-cm">
						<?php foreach ( array( 'Phone call' => 'phone', 'Text message' => 'text', 'Email' => 'mail' ) as $cm => $ic ) : ?>
							<label class="lq-tile lq-tile--mini"><input type="radio" name="contact_method" value="<?php echo esc_attr( $cm ); ?>" <?php checked( 'Phone call', $cm ); ?>><span class="lq-tile__card"><span class="lq-tile__icon"><?php echo self::icon( $ic ); // phpcs:ignore ?></span><strong><?php echo esc_html( $cm ); ?></strong></span></label>
						<?php endforeach; ?>
					</div>
				</div>
				<?php self::consent_field(); ?>
			</fieldset>

			<fieldset class="llps-step lq-review" data-step="5">
				<legend><span class="lq-kicker"><?php esc_html_e( 'Step 5 of 5', 'llps-core' ); ?></span><?php esc_html_e( 'Review and send', 'llps-core' ); ?></legend>
				<div class="lq-summary" data-summary></div>
				<p class="lq-note"><?php echo self::icon( 'check' ); // phpcs:ignore ?> <?php echo esc_html( 'yes' === llps_get( 'free_quotes' ) ? __( 'Free, no-obligation quote. We only use your details to respond to this request.', 'llps-core' ) : __( 'No obligation. We only use your details to respond to this request.', 'llps-core' ) ); ?></p>
			</fieldset>
			</div>

			<div class="llps-form-nav">
				<button type="button" class="llps-btn llps-btn--ghost" data-prev hidden><?php echo self::icon( 'back' ); // phpcs:ignore ?> <?php esc_html_e( 'Back', 'llps-core' ); ?></button>
				<button type="button" class="llps-btn" data-next hidden><?php esc_html_e( 'Continue', 'llps-core' ); ?> <?php echo self::icon( 'arrow' ); // phpcs:ignore ?></button>
				<button type="submit" class="llps-btn llps-btn--send" data-submit><span><?php esc_html_e( 'Send my request', 'llps-core' ); ?></span> <?php echo self::icon( 'arrow' ); // phpcs:ignore ?></button>
			</div>
			<p class="llps-form-status" role="status" aria-live="polite"></p>
		</form>
		<?php
		return (string) ob_get_clean();
	}

	public static function contact_shortcode(): string {
		wp_enqueue_script( 'llps-quote-form' );
		wp_enqueue_style( 'llps-core' );
		if ( isset( $_GET['quote'] ) && 'sent' === $_GET['quote'] ) { // phpcs:ignore WordPress.Security.NonceVerification
			return self::confirmation( true );
		}
		ob_start();
		?>
		<form class="llps-form llps-contact" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" novalidate data-llps-quote>
			<input type="hidden" name="action" value="llps_quote">
			<input type="hidden" name="form_type" value="contact">
			<input type="hidden" name="group" value="other">
			<input type="hidden" name="token" value="<?php echo esc_attr( self::token() ); ?>">
			<input type="hidden" name="return" value="<?php echo esc_url( get_permalink() ?: home_url( '/' ) ); ?>">
			<div class="llps-hp" aria-hidden="true"><label>Company website<input type="text" name="company_website" tabindex="-1" autocomplete="off"></label></div>
			<div class="llps-row">
				<div class="llps-field"><label for="llps-c-name"><?php esc_html_e( 'Name', 'llps-core' ); ?> <abbr title="required">*</abbr></label><input id="llps-c-name" name="name" autocomplete="name" required maxlength="120"></div>
				<div class="llps-field"><label for="llps-c-email"><?php esc_html_e( 'Email', 'llps-core' ); ?> <abbr title="required">*</abbr></label><input id="llps-c-email" name="email" type="email" autocomplete="email" required maxlength="190"></div>
			</div>
			<div class="llps-field"><label for="llps-c-phone"><?php esc_html_e( 'Phone', 'llps-core' ); ?></label><input id="llps-c-phone" name="phone" type="tel" autocomplete="tel" maxlength="40"></div>
			<div class="llps-field"><label for="llps-c-msg"><?php esc_html_e( 'Message', 'llps-core' ); ?> <abbr title="required">*</abbr></label><textarea id="llps-c-msg" name="description" rows="5" required maxlength="4000"></textarea></div>
			<?php self::consent_field(); ?>
			<div class="llps-form-nav"><button type="submit" class="llps-btn" data-submit><?php esc_html_e( 'Send message', 'llps-core' ); ?></button></div>
			<p class="llps-form-status" role="status" aria-live="polite"></p>
		</form>
		<?php
		return (string) ob_get_clean();
	}

	private static function consent_field(): void {
		$privacy = llps_get( 'privacy_page' ) ?: get_privacy_policy_url();
		echo '<div class="llps-field llps-consent"><label><input type="checkbox" name="consent" value="1" required> <span>';
		echo esc_html( sprintf( __( 'I agree that %s may contact me about this request. My information is used only to respond to me.', 'llps-core' ), llps_get( 'short_name' ) ) );
		if ( $privacy ) {
			echo ' <a href="' . esc_url( $privacy ) . '">' . esc_html__( 'Privacy policy', 'llps-core' ) . '</a>';
		}
		echo '</span>';
		echo ' <abbr title="required">*</abbr></label></div>';
	}

	private static function render_field( string $name, array $f ): void {
		[ $label, $type, $opts ] = $f;
		$id                      = 'llps-' . str_replace( '_', '-', $name );
		echo '<div class="llps-field">';
		if ( 'select' === $type ) {
			echo '<label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label><select id="' . esc_attr( $id ) . '" name="d[' . esc_attr( $name ) . ']"><option value="">' . esc_html__( 'Choose…', 'llps-core' ) . '</option>';
			foreach ( $opts as $o ) {
				echo '<option>' . esc_html( $o ) . '</option>';
			}
			echo '</select>';
		} elseif ( 'text' === $type ) {
			echo '<label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label><input id="' . esc_attr( $id ) . '" name="d[' . esc_attr( $name ) . ']" maxlength="200" placeholder="' . esc_attr( $opts[0] ?? '' ) . '">';
		} else {
			$input = 'checks' === $type ? 'checkbox' : 'radio';
			$arr   = 'checks' === $type ? '[]' : '';
			echo '<span class="llps-label" id="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</span><div class="llps-inline llps-pills" role="group" aria-labelledby="' . esc_attr( $id ) . '">';
			foreach ( $opts as $o ) {
				echo '<label><input type="' . esc_attr( $input ) . '" name="d[' . esc_attr( $name ) . ']' . esc_attr( $arr ) . '" value="' . esc_attr( $o ) . '"> <span>' . esc_html( $o ) . '</span></label>';
			}
			echo '</div>';
		}
		echo '</div>';
	}

	public static function confirmation( bool $contact = false ): string {
		$msg  = $contact ? __( 'Thanks, your message is on its way.', 'llps-core' ) : __( 'Thank you! Your request is in.', 'llps-core' );
		$html = '<div class="llps-confirm" role="status" tabindex="-1">';
		$html .= '<svg class="llps-confirm__check" viewBox="0 0 52 52" aria-hidden="true"><circle cx="26" cy="26" r="24" fill="none"/><path fill="none" d="M15 27l7 7 15-16"/></svg>';
		$html .= '<h3>' . esc_html( $msg ) . '</h3><p>' . esc_html( sprintf( __( 'A member of the %1$s team will review the details and contact you. Need to talk sooner? Call %2$s.', 'llps-core' ), llps_get( 'short_name' ), llps_get( 'phone' ) ) ) . '</p>';
		if ( ! $contact ) {
			$html .= '<ol class="llps-next"><li><strong>' . esc_html__( 'We review', 'llps-core' ) . '</strong><span>' . esc_html__( 'Your details and photos go straight to the right person.', 'llps-core' ) . '</span></li>';
			$html .= '<li><strong>' . esc_html__( 'We reach out', 'llps-core' ) . '</strong><span>' . esc_html__( 'By your preferred method, to ask anything we need.', 'llps-core' ) . '</span></li>';
			$html .= '<li><strong>' . esc_html__( 'You get a quote', 'llps-core' ) . '</strong><span>' . esc_html__( 'After a site visit if the job needs one.', 'llps-core' ) . '</span></li></ol>';
		}
		return $html . '</div>';
	}

	public static function routes(): void {
		register_rest_route(
			'llps/v1',
			'/quote',
			array(
				'methods'             => 'POST',
				'permission_callback' => '__return_true',
				'callback'            => static function ( WP_REST_Request $req ) {
					$result = self::process( $req->get_body_params(), $_FILES ); // phpcs:ignore WordPress.Security.NonceVerification
					if ( is_wp_error( $result ) ) {
						return new WP_REST_Response( array( 'ok' => false, 'message' => $result->get_error_message(), 'fields' => $result->get_error_data()['fields'] ?? array() ), $result->get_error_data()['status'] ?? 400 );
					}
					$contact = 'contact' === ( $req->get_param( 'form_type' ) ?? '' );
					return new WP_REST_Response( array( 'ok' => true, 'html' => self::confirmation( $contact ) ), 200 );
				},
			)
		);
	}

	public static function fallback_post(): void {
		$return = isset( $_POST['return'] ) ? esc_url_raw( wp_unslash( $_POST['return'] ) ) : home_url( '/' ); // phpcs:ignore WordPress.Security.NonceVerification
		$return = wp_validate_redirect( $return, home_url( '/' ) );
		$result = self::process( wp_unslash( $_POST ), $_FILES ); // phpcs:ignore WordPress.Security.NonceVerification
		if ( is_wp_error( $result ) ) {
			wp_die( esc_html( $result->get_error_message() ), esc_html__( 'Please check the form', 'llps-core' ), array( 'response' => 400, 'back_link' => true ) );
		}
		wp_safe_redirect( add_query_arg( 'quote', 'sent', $return ) );
		exit;
	}

	/**
	 * Validate, store and notify.
	 *
	 * @return int|WP_Error Lead ID.
	 */
	public static function process( array $p, array $files ) {
		if ( ! empty( $p['company_website'] ) || ! self::token_ok( (string) ( $p['token'] ?? '' ) ) ) {
			return new WP_Error( 'spam', __( 'Your request could not be sent. Please reload the page and try again.', 'llps-core' ), array( 'status' => 400 ) );
		}
		if ( ! llps_rate_limit( 'quote', 5, HOUR_IN_SECONDS ) ) {
			return new WP_Error( 'rate', __( 'Too many requests. Please call us instead.', 'llps-core' ), array( 'status' => 429 ) );
		}
		$spam = apply_filters( 'llps_quote_spam_check', false, $p );
		if ( $spam ) {
			return new WP_Error( 'spam', __( 'Your request could not be verified.', 'llps-core' ), array( 'status' => 400 ) );
		}

		$is_contact = 'contact' === ( $p['form_type'] ?? '' );
		$groups     = llps_service_groups();
		$group      = sanitize_key( $p['group'] ?? '' );
		$d          = array(
			'name'           => sanitize_text_field( $p['name'] ?? '' ),
			'email'          => sanitize_email( $p['email'] ?? '' ),
			'phone'          => sanitize_text_field( $p['phone'] ?? '' ),
			'address'        => sanitize_text_field( $p['address'] ?? '' ),
			'property_type'  => in_array( $p['property_type'] ?? '', array( 'Residential', 'Commercial', 'Acreage' ), true ) ? $p['property_type'] : '',
			'group'          => isset( $groups[ $group ] ) ? $group : '',
			'service'        => sanitize_text_field( $p['service'] ?? '' ),
			'description'    => sanitize_textarea_field( $p['description'] ?? '' ),
			'contact_method' => sanitize_text_field( $p['contact_method'] ?? '' ),
			'timeframe'      => sanitize_text_field( $p['timeframe'] ?? '' ),
			'consent'        => ! empty( $p['consent'] ) ? gmdate( 'c' ) : '',
			'details'        => array(),
		);

		$missing = array();
		$req     = $is_contact ? array( 'name', 'email', 'description' ) : array( 'name', 'email', 'phone', 'address', 'property_type', 'group', 'description' );
		foreach ( $req as $k ) {
			if ( '' === $d[ $k ] ) {
				$missing[] = $k;
			}
		}
		if ( $d['email'] && ! is_email( $d['email'] ) ) {
			$missing[] = 'email';
		}
		if ( ! $d['consent'] ) {
			$missing[] = 'consent';
		}
		if ( $missing ) {
			return new WP_Error( 'invalid', __( 'Please fill in the highlighted fields.', 'llps-core' ), array( 'status' => 422, 'fields' => array_values( array_unique( $missing ) ) ) );
		}
		if ( $d['service'] && $d['group'] && ! in_array( $d['service'], $groups[ $d['group'] ]['services'], true ) ) {
			$d['service'] = '';
		}

		// Only keep the conditional answers that belong to the chosen group.
		$cond = self::conditional_fields()[ $d['group'] ] ?? array();
		$raw  = is_array( $p['d'] ?? null ) ? $p['d'] : array();
		foreach ( $cond as $name => $f ) {
			$v = $raw[ $d['group'] . '__' . $name ] ?? '';
			if ( is_array( $v ) ) {
				$v = array_values( array_intersect( array_map( 'sanitize_text_field', $v ), $f[2] ) );
			} else {
				$v = sanitize_text_field( $v );
				if ( 'text' !== $f[1] && '' !== $v && ! in_array( $v, $f[2], true ) ) {
					$v = '';
				}
			}
			if ( ! empty( $v ) ) {
				$d['details'][ wp_strip_all_tags( $f[0] ) ] = $v;
			}
		}

		$saved = self::handle_uploads( $files['photos'] ?? null );
		if ( is_wp_error( $saved ) ) {
			return $saved;
		}
		$d['attachments'] = $saved;

		$id = LLPS_Leads::create( $d, $is_contact ? 'contact_form' : 'quote_form' );
		if ( ! $id ) {
			return new WP_Error( 'save', __( 'We could not save your request. Please call us.', 'llps-core' ), array( 'status' => 500 ) );
		}
		return $id;
	}

	/** @return array|WP_Error Saved absolute paths. */
	private static function handle_uploads( $f ) {
		if ( empty( $f ) || empty( $f['name'] ) ) {
			return array();
		}
		$names = (array) $f['name'];
		$count = count( array_filter( $names ) );
		if ( $count > self::MAX_FILES ) {
			return new WP_Error( 'files', __( 'Please attach up to 5 photos.', 'llps-core' ), array( 'status' => 422 ) );
		}
		$dir = self::upload_dir() . '/' . gmdate( 'Y/m' );
		if ( ! wp_mkdir_p( $dir ) ) {
			return array();
		}
		self::protect_dir( self::upload_dir() );
		$allowed = array( 'jpg|jpeg|jpe' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'heic' => 'image/heic' );
		$out     = array();
		foreach ( $names as $i => $name ) {
			if ( ! $name ) {
				continue;
			}
			$tmp  = (array) $f['tmp_name'];
			$err  = (array) $f['error'];
			$size = (array) $f['size'];
			if ( UPLOAD_ERR_OK !== (int) $err[ $i ] || ! is_uploaded_file( $tmp[ $i ] ) ) {
				continue;
			}
			if ( (int) $size[ $i ] > self::MAX_BYTES ) {
				return new WP_Error( 'files', __( 'Each photo must be under 8 MB.', 'llps-core' ), array( 'status' => 422 ) );
			}
			$check = wp_check_filetype_and_ext( $tmp[ $i ], $name, $allowed );
			$finfo = function_exists( 'finfo_open' ) ? finfo_file( finfo_open( FILEINFO_MIME_TYPE ), $tmp[ $i ] ) : '';
			if ( ! $check['ext'] || ( $finfo && ! in_array( $finfo, array_values( $allowed ), true ) ) ) {
				return new WP_Error( 'files', __( 'Photos must be JPG, PNG, WebP or HEIC images.', 'llps-core' ), array( 'status' => 422 ) );
			}
			$dest = $dir . '/' . wp_generate_password( 24, false ) . '.' . $check['ext'];
			if ( move_uploaded_file( $tmp[ $i ], $dest ) ) {
				chmod( $dest, 0640 ); // phpcs:ignore WordPress.WP.AlternativeFunctions
				$out[] = $dest;
			}
		}
		return $out;
	}

	private static function protect_dir( string $dir ): void {
		if ( ! file_exists( $dir . '/.htaccess' ) ) {
			file_put_contents( $dir . '/.htaccess', "Require all denied\nDeny from all\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		}
		if ( ! file_exists( $dir . '/index.php' ) ) {
			file_put_contents( $dir . '/index.php', "<?php // Silence.\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		}
	}
}
