<?php
/**
 * "LLPS" admin menu and the Business Information screen.
 */

defined( 'ABSPATH' ) || exit;

class LLPS_Settings {

	const OPTION = 'llps_settings';
	const MENU   = 'llps';

	/** Defaults are the facts published on llps.ca (audited 2026-12-18). */
	public static function defaults(): array {
		return array(
			'business_name'  => 'Labrecque Landscaping & Property Services',
			'short_name'     => 'LLPS',
			'tagline'        => 'Landscaping, lawn care, snow removal and outdoor construction in Sherwood Park & Edmonton',
			'phone'          => '587-988-8266',
			'phone_alt'      => '780-964-6974',
			'email_office'   => 'office@llps.ca',
			'email_sales'    => 'sales@llps.ca',
			'email_public'   => 'office@llps.ca',
			'email_override' => '',
			'street'         => '',
			'city'           => 'Sherwood Park',
			'region'         => 'AB',
			'postal'         => '',
			'country'        => 'CA',
			'hours'          => '',
			'service_areas'  => "Sherwood Park\nEdmonton\nFort Saskatchewan\nBeaumont\nArdrossan",
			'founded'        => '',
			'free_quotes'    => 'yes',
			'season'         => 'auto',
			'snow_popup'     => 'yes',
			'snow_popup_delay' => '8',
			'estimate_mode'  => 'off',
			'estimate_unit'  => 'per month',
			'estimate_rates' => class_exists( 'LLPS_Estimator' ) ? LLPS_Estimator::default_rates() : '',
			'concept_notice' => 'no',
			'concept_by'     => 'Chick Service',
			'concept_page'   => '',
			'review_badge'   => 'off',
			'review_rating'  => '4.9',
			'review_count'   => '',
			'gbp_url'        => '',
			'facebook'       => 'https://www.facebook.com/sherwoodparkllps/',
			'instagram'      => 'https://www.instagram.com/labrecquelandscaping/',
			'linkedin'       => 'https://www.linkedin.com/company/llps-labrecque-landscaping-property-services/',
			'twitter'        => 'https://twitter.com/LlpsLabrecque',
			'youtube'        => 'https://www.youtube.com/channel/UCNtbEdBx59lGMmQRNHmCCoA',
			'map_embed'      => '',
			'privacy_page'   => '',
			'lead_followup'  => 'no',
			'redirects'      => "/lawn-care | /services/lawn-care/\n/snow-removal | /services/snow-removal/\n/landscaping-hardscaping-skid-steer | /services/landscaping/\n/services-3 | /services/contractor-consulting/\n/post/* | /blog/*",
		);
	}

	public static function init(): void {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 5 );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
	}

	public static function menu(): void {
		add_menu_page( 'LLPS', 'LLPS', 'edit_posts', self::MENU, array( __CLASS__, 'dashboard' ), 'dashicons-palmtree', 3 );
		add_submenu_page( self::MENU, __( 'LLPS Dashboard', 'llps-core' ), __( 'Dashboard', 'llps-core' ), 'edit_posts', self::MENU, array( __CLASS__, 'dashboard' ) );
		add_submenu_page( self::MENU, __( 'Business Information', 'llps-core' ), __( 'Business Info', 'llps-core' ), 'manage_options', 'llps-business', array( __CLASS__, 'render' ) );
	}

	public static function register(): void {
		register_setting(
			'llps_business',
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
			)
		);
	}

	public static function sanitize( $input ): array {
		$out  = array();
		$urls = array( 'concept_page', 'gbp_url', 'facebook', 'instagram', 'linkedin', 'twitter', 'youtube' );
		$mail = array( 'email_office', 'email_sales', 'email_public', 'email_override' );
		$long = array( 'hours', 'service_areas', 'redirects', 'estimate_rates' );
		foreach ( self::defaults() as $key => $default ) {
			$val = isset( $input[ $key ] ) ? wp_unslash( $input[ $key ] ) : '';
			if ( in_array( $key, $urls, true ) ) {
				$out[ $key ] = esc_url_raw( $val );
			} elseif ( in_array( $key, $mail, true ) ) {
				$out[ $key ] = sanitize_email( $val );
			} elseif ( in_array( $key, $long, true ) ) {
				$out[ $key ] = sanitize_textarea_field( $val );
			} elseif ( 'estimate_mode' === $key ) {
				$out[ $key ] = in_array( $val, array( 'off', 'demo', 'live' ), true ) ? $val : 'off';
			} elseif ( 'review_badge' === $key ) {
				$out[ $key ] = in_array( $val, array( 'off', 'demo', 'live' ), true ) ? $val : 'off';
			} elseif ( 'review_rating' === $key ) {
				$num         = (float) str_replace( ',', '.', $val );
				$out[ $key ] = ( $num >= 1 && $num <= 5 ) ? number_format( $num, 1, '.', '' ) : '';
			} elseif ( 'review_count' === $key ) {
				$out[ $key ] = '' === trim( (string) $val ) ? '' : (string) absint( $val );
			} elseif ( 'map_embed' === $key ) {
				// Only a Google Maps embed URL is accepted, never raw HTML.
				$out[ $key ] = preg_match( '#^https://www\.google\.com/maps/embed\?#', $val ) ? esc_url_raw( $val ) : '';
			} else {
				$out[ $key ] = sanitize_text_field( $val );
			}
		}
		return $out;
	}

	private static function field( string $key, string $label, string $type = 'text', string $help = '' ): void {
		$val  = llps_get( $key );
		$name = self::OPTION . '[' . $key . ']';
		echo '<tr><th scope="row"><label for="llps-' . esc_attr( $key ) . '">' . esc_html( $label ) . '</label></th><td>';
		if ( 'textarea' === $type ) {
			echo '<textarea class="large-text" rows="5" id="llps-' . esc_attr( $key ) . '" name="' . esc_attr( $name ) . '">' . esc_textarea( $val ) . '</textarea>';
		} elseif ( 'yesno' === $type ) {
			echo '<select id="llps-' . esc_attr( $key ) . '" name="' . esc_attr( $name ) . '">';
			foreach ( array( 'yes' => __( 'Yes', 'llps-core' ), 'no' => __( 'No', 'llps-core' ) ) as $k => $l ) {
				echo '<option value="' . esc_attr( $k ) . '"' . selected( $val, $k, false ) . '>' . esc_html( $l ) . '</option>';
			}
			echo '</select>';
		} elseif ( 'season' === $type ) {
			echo '<select id="llps-' . esc_attr( $key ) . '" name="' . esc_attr( $name ) . '">';
			foreach ( array( 'auto' => __( 'Automatic (winter Nov to mid-Apr, spring to May, summer Jun to Aug, fall Sep to Oct)', 'llps-core' ), 'winter' => __( 'Always winter', 'llps-core' ), 'spring' => __( 'Always spring', 'llps-core' ), 'summer' => __( 'Always summer', 'llps-core' ), 'fall' => __( 'Always fall', 'llps-core' ) ) as $k => $l ) {
				echo '<option value="' . esc_attr( $k ) . '"' . selected( $val, $k, false ) . '>' . esc_html( $l ) . '</option>';
			}
			echo '</select>';
		} elseif ( 'estimate_mode' === $type ) {
			echo '<select id="llps-' . esc_attr( $key ) . '" name="' . esc_attr( $name ) . '">';
			foreach ( array( 'off' => __( 'Hidden', 'llps-core' ), 'demo' => __( 'Demo prices (shows a "Demo prices" tag)', 'llps-core' ), 'live' => __( 'Live: LLPS-approved prices', 'llps-core' ) ) as $k => $l ) {
				echo '<option value="' . esc_attr( $k ) . '"' . selected( $val, $k, false ) . '>' . esc_html( $l ) . '</option>';
			}
			echo '</select>';
		} elseif ( 'review_badge' === $type ) {
			echo '<select id="llps-' . esc_attr( $key ) . '" name="' . esc_attr( $name ) . '">';
			foreach ( array( 'off' => __( 'Hidden', 'llps-core' ), 'demo' => __( 'Demo placeholder (shows a "Demo" tag)', 'llps-core' ), 'live' => __( 'Live: real Google rating', 'llps-core' ) ) as $k => $l ) {
				echo '<option value="' . esc_attr( $k ) . '"' . selected( $val, $k, false ) . '>' . esc_html( $l ) . '</option>';
			}
			echo '</select>';
		} else {
			echo '<input class="regular-text" type="' . esc_attr( $type ) . '" id="llps-' . esc_attr( $key ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $val ) . '">';
		}
		if ( $help ) {
			echo '<p class="description">' . esc_html( $help ) . '</p>';
		}
		echo '</td></tr>';
	}

	public static function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		echo '<div class="wrap"><h1>' . esc_html__( 'Business Information', 'llps-core' ) . '</h1>';
		echo '<p>' . esc_html__( 'Used across the website header, footer, contact page, search-engine data and by the AI assistant. Leave a field empty to hide it.', 'llps-core' ) . '</p>';
		echo '<form method="post" action="options.php">';
		settings_fields( 'llps_business' );
		echo '<h2>' . esc_html__( 'Company', 'llps-core' ) . '</h2><table class="form-table">';
		self::field( 'business_name', __( 'Legal / display name', 'llps-core' ) );
		self::field( 'short_name', __( 'Short name', 'llps-core' ) );
		self::field( 'tagline', __( 'Tagline', 'llps-core' ) );
		self::field( 'founded', __( 'Year founded', 'llps-core' ), 'text', __( 'llps.ca says both 2014 and 2015. Enter the confirmed year; it stays hidden while empty.', 'llps-core' ) );
		self::field( 'free_quotes', __( 'Advertise free quotes?', 'llps-core' ), 'yesno', __( 'Controls whether buttons say "Request a Free Quote".', 'llps-core' ) );
		echo '</table><h2>' . esc_html__( 'Unofficial concept notice (demo only)', 'llps-core' ) . '</h2><table class="form-table">';
		self::field( 'concept_notice', __( 'Show the concept notice?', 'llps-core' ), 'yesno', __( 'For a design concept shown before LLPS has approved the site: a notice bar on every page, a disclaimer line in the footer, and no business schema. Switch it off at launch.', 'llps-core' ) );
		self::field( 'concept_by', __( 'Concept made by', 'llps-core' ) );
		self::field( 'concept_page', __( 'Disclaimer page URL', 'llps-core' ), 'url', __( 'Leave empty to use the page with the slug "disclaimer".', 'llps-core' ) );
		echo '</table><h2>' . esc_html__( 'Seasonal promotion', 'llps-core' ) . '</h2><table class="form-table">';
		self::field( 'season', __( 'Season', 'llps-core' ), 'season', __( 'Switches the homepage hero, featured services, top bar and popup. Winter also features snow removal in the menu and the quote form. Preview any season on the demo with ?llps_season=spring.', 'llps-core' ) );
		self::field( 'snow_popup', __( 'Show the seasonal popup?', 'llps-core' ), 'yesno', __( 'Snow removal in winter, clean-ups in spring and fall, lawn care in summer. Shown once per visitor (again after 7 days), never on the contact page or the featured service\'s own page.', 'llps-core' ) );
		self::field( 'snow_popup_delay', __( 'Popup delay (seconds)', 'llps-core' ), 'number' );
		echo '</table><h2>' . esc_html__( 'Snow estimate (instant price range)', 'llps-core' ) . '</h2><table class="form-table">';
		self::field( 'estimate_mode', __( 'Snow estimate', 'llps-core' ), 'estimate_mode', __( 'Shown on the snow removal page and on the homepage in fall and winter. Use "Live" only with price ranges LLPS has approved.', 'llps-core' ) );
		self::field( 'estimate_unit', __( 'Price unit', 'llps-core' ), 'text', __( 'For example "per month" or "per season".', 'llps-core' ) );
		self::field( 'estimate_rates', __( 'Price ranges', 'llps-core' ), 'textarea', __( 'One option per line: group | label | low | high. Groups: driveway (base price), walk (added to the base), plan (multiplier, e.g. 1.3). The total is rounded to the nearest $5.', 'llps-core' ) );
		echo '</table><h2>' . esc_html__( 'Google rating badge (homepage hero)', 'llps-core' ) . '</h2><table class="form-table">';
		self::field( 'review_badge', __( 'Rating badge', 'llps-core' ), 'review_badge', __( 'Only choose "Live" with LLPS\'s real Google Business Profile figures. "Demo" is for the preview site and must be switched off or made live before launch.', 'llps-core' ) );
		self::field( 'review_rating', __( 'Star rating (1.0 to 5.0)', 'llps-core' ) );
		self::field( 'review_count', __( 'Number of Google reviews', 'llps-core' ), 'number', __( 'Live mode shows this next to the stars. Leave empty to hide the count.', 'llps-core' ) );
		echo '</table><h2>' . esc_html__( 'Contact', 'llps-core' ) . '</h2><table class="form-table">';
		self::field( 'phone', __( 'Main phone', 'llps-core' ) );
		self::field( 'phone_alt', __( 'Office / billing phone', 'llps-core' ) );
		self::field( 'email_public', __( 'Public email', 'llps-core' ), 'email' );
		self::field( 'email_office', __( 'Property services leads go to', 'llps-core' ), 'email', __( 'Lawn, snow and general inquiries.', 'llps-core' ) );
		self::field( 'email_sales', __( 'Construction & landscaping leads go to', 'llps-core' ), 'email' );
		self::field( 'email_override', __( 'Testing: send ALL lead emails to', 'llps-core' ), 'email', __( 'Leave empty on the live site. Use it on a demo or staging copy so test leads do not reach LLPS.', 'llps-core' ) );
		self::field( 'street', __( 'Street address', 'llps-core' ), 'text', __( 'Optional. Not published on llps.ca today.', 'llps-core' ) );
		self::field( 'city', __( 'City', 'llps-core' ) );
		self::field( 'region', __( 'Province', 'llps-core' ) );
		self::field( 'postal', __( 'Postal code', 'llps-core' ) );
		self::field( 'hours', __( 'Business hours', 'llps-core' ), 'textarea', __( 'One line per row, e.g. "Mon–Fri | 8:00 am – 5:00 pm". Hidden while empty.', 'llps-core' ) );
		self::field( 'service_areas', __( 'Service areas', 'llps-core' ), 'textarea', __( 'One community per line.', 'llps-core' ) );
		self::field( 'map_embed', __( 'Google Maps embed URL', 'llps-core' ), 'url', __( 'Optional. Paste the src of a Google Maps embed (https://www.google.com/maps/embed?...).', 'llps-core' ) );
		echo '</table><h2>' . esc_html__( 'Online profiles', 'llps-core' ) . '</h2><table class="form-table">';
		self::field( 'gbp_url', __( 'Google Business Profile URL', 'llps-core' ), 'url' );
		foreach ( array( 'facebook', 'instagram', 'linkedin', 'twitter', 'youtube' ) as $s ) {
			self::field( $s, ucfirst( $s ), 'url' );
		}
		echo '</table><h2>' . esc_html__( 'Leads', 'llps-core' ) . '</h2><table class="form-table">';
		self::field( 'lead_followup', __( 'Send customers an automatic confirmation email?', 'llps-core' ), 'yesno', __( 'A short thank-you that repeats what they asked for. It never promises a response time.', 'llps-core' ) );
		self::field( 'privacy_page', __( 'Privacy policy URL', 'llps-core' ), 'url' );
		echo '</table><h2>' . esc_html__( 'Old website links (301 redirects)', 'llps-core' ) . '</h2><table class="form-table">';
		self::field( 'redirects', __( 'Redirects', 'llps-core' ), 'textarea', __( 'One per line: /old-path | /new-path/. A trailing * copies the rest of the path. Keeps Google rankings and old links working after launch.', 'llps-core' ) );
		echo '</table>';
		submit_button();
		echo '</form></div>';
	}

	/** Simple landing screen for non-technical staff. */
	public static function dashboard(): void {
		$new    = LLPS_Leads::count_by_status( 'new' );
		$counts = wp_count_posts( 'llps_lead' );
		$total  = isset( $counts->private ) ? (int) $counts->private : 0;
		$links  = array(
			array( admin_url( 'edit.php?post_type=llps_lead' ), __( 'Leads & quote requests', 'llps-core' ), sprintf( _n( '%d new lead', '%d new leads', $new, 'llps-core' ), $new ) . ' · ' . sprintf( __( '%d total', 'llps-core' ), $total ) ),
			array( admin_url( 'edit.php?post_type=llps_service' ), __( 'Services', 'llps-core' ), __( 'Edit service pages, FAQs and photos', 'llps-core' ) ),
			array( admin_url( 'edit.php?post_type=llps_project' ), __( 'Project gallery', 'llps-core' ), __( 'Add completed work and before/after photos', 'llps-core' ) ),
			array( admin_url( 'edit.php?post_type=llps_testimonial' ), __( 'Testimonials', 'llps-core' ), __( 'Only real, approved customer reviews', 'llps-core' ) ),
			array( admin_url( 'edit.php?post_type=llps_faq' ), __( 'FAQs', 'llps-core' ), __( 'Shown on pages and used by the AI assistant', 'llps-core' ) ),
			array( admin_url( 'edit.php?post_type=llps_area' ), __( 'Service areas', 'llps-core' ), __( 'Communities LLPS serves', 'llps-core' ) ),
			array( admin_url( 'admin.php?page=llps-assistant' ), __( 'AI assistant', 'llps-core' ), __( 'Settings, knowledge, conversations and testing', 'llps-core' ) ),
			array( admin_url( 'admin.php?page=llps-business' ), __( 'Business info', 'llps-core' ), __( 'Phone, email, hours, areas, social links', 'llps-core' ) ),
		);
		echo '<div class="wrap"><h1>' . esc_html__( 'LLPS website', 'llps-core' ) . '</h1><div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:16px;margin-top:16px">';
		foreach ( $links as $l ) {
			echo '<a href="' . esc_url( $l[0] ) . '" style="display:block;background:#fff;border:1px solid #dcdcde;border-radius:8px;padding:20px;text-decoration:none"><strong style="font-size:15px;color:#1F3D2B">' . esc_html( $l[1] ) . '</strong><br><span style="color:#50575e">' . esc_html( $l[2] ) . '</span></a>';
		}
		echo '</div></div>';
	}
}
