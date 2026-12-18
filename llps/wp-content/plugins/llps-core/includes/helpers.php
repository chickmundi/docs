<?php
/**
 * Shared helpers. Theme templates call these too, guarded by function_exists().
 */

defined( 'ABSPATH' ) || exit;

/**
 * Read one business setting (see LLPS_Settings::defaults()).
 */
function llps_get( string $key, $fallback = '' ) {
	$opts = get_option( LLPS_Settings::OPTION, array() );
	$defs = LLPS_Settings::defaults();
	if ( isset( $opts[ $key ] ) && '' !== $opts[ $key ] ) {
		return $opts[ $key ];
	}
	return $defs[ $key ] ?? $fallback;
}

/** E.164-ish tel: href from a display phone number. */
function llps_tel( string $phone ): string {
	$digits = preg_replace( '/\D+/', '', $phone );
	if ( 10 === strlen( $digits ) ) {
		$digits = '1' . $digits;
	}
	return 'tel:+' . $digits;
}

/** Service areas as an array of names. */
function llps_areas(): array {
	$raw = (string) llps_get( 'service_areas' );
	return array_values( array_filter( array_map( 'trim', preg_split( '/[\n,]+/', $raw ) ) ) );
}

/** Business hours as array of [label, value] rows; empty when not published. */
function llps_hours(): array {
	$raw  = trim( (string) llps_get( 'hours' ) );
	$rows = array();
	foreach ( array_filter( array_map( 'trim', explode( "\n", $raw ) ) ) as $line ) {
		$parts  = array_map( 'trim', explode( '|', $line, 2 ) );
		$rows[] = array( $parts[0], $parts[1] ?? '' );
	}
	return $rows;
}

/** Whether "Free" may be used in quote CTAs (setting, defaults on because llps.ca offers free quotes). */
function llps_quote_label(): string {
	return llps_get( 'free_quotes' ) === 'yes' ? __( 'Request a Free Quote', 'llps-core' ) : __( 'Request a Quote', 'llps-core' );
}

/**
 * Service groups drive the conditional quote-form fields, lead routing and
 * the chatbot's understanding of what LLPS offers.
 */
function llps_service_groups(): array {
	return array(
		'lawn'         => array(
			'label'    => __( 'Lawn care & maintenance', 'llps-core' ),
			'services' => array( 'Lawn mowing', 'Spring or fall clean-up', 'Weed control & fertilizer', 'Overseeding / aeration', 'Full-season lawn program', 'Acreage maintenance' ),
			'route'    => 'office',
		),
		'snow'         => array(
			'label'    => __( 'Snow removal', 'llps-core' ),
			'services' => array( 'Residential snow removal', 'Commercial snow removal', 'Acreage snow removal', 'Skid steer snow clearing', 'Snow haul-away' ),
			'route'    => 'office',
		),
		'landscaping'  => array(
			'label'    => __( 'Landscaping & hardscaping', 'llps-core' ),
			'services' => array( 'Landscape design', 'Sod installation', 'Garden beds, rock & mulch', 'Trees & shrubs', 'Stone patio / walkway', 'Retaining wall', 'Landscape lighting / water feature' ),
			'route'    => 'sales',
		),
		'construction' => array(
			'label'    => __( 'Concrete & construction', 'llps-core' ),
			'services' => array( 'Concrete driveway / sidewalk', 'Concrete pad (deck, hot tub, garage)', 'Decorative concrete', 'Deck', 'Fence or gate', 'Other construction' ),
			'route'    => 'sales',
		),
		'earthwork'    => array(
			'label'    => __( 'Skid steer & earthwork', 'llps-core' ),
			'services' => array( 'Grading', 'Auger / post holes / piles', 'Trenching', 'Earth removal', 'Lot or brush clearing' ),
			'route'    => 'sales',
		),
		'other'        => array(
			'label'    => __( 'Something else / not sure', 'llps-core' ),
			'services' => array( 'Contractor consulting', 'Other' ),
			'route'    => 'office',
		),
	);
}

/** Salted hash of the visitor IP. Raw IPs are never stored. */
function llps_ip_hash(): string {
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '0.0.0.0';
	return hash_hmac( 'sha256', $ip, wp_salt( 'nonce' ) );
}

/**
 * Sliding-window rate limit backed by transients.
 *
 * @return bool True when the request is allowed.
 */
function llps_rate_limit( string $bucket, int $max, int $window ): bool {
	$key   = 'llps_rl_' . md5( $bucket . llps_ip_hash() );
	$count = (int) get_transient( $key );
	if ( $count >= $max ) {
		return false;
	}
	set_transient( $key, $count + 1, $window );
	return true;
}

/** Notification address for a service group. */
function llps_route_email( string $group ): string {
	$groups = llps_service_groups();
	$route  = $groups[ $group ]['route'] ?? 'office';
	$email  = 'sales' === $route ? llps_get( 'email_sales' ) : llps_get( 'email_office' );
	$test   = (string) llps_get( 'email_override' );
	if ( is_email( $test ) ) {
		$email = $test;
	}
	$email = (string) apply_filters( 'llps_lead_notify_email', $email, $group );
	return is_email( $email ) ? $email : get_option( 'admin_email' );
}

/** Whether the site is in winter (snow) mode. */
function llps_is_winter(): bool {
	$mode = (string) llps_get( 'season' );
	if ( 'winter' === $mode ) {
		return true;
	}
	if ( 'summer' === $mode ) {
		return false;
	}
	$m = (int) wp_date( 'n' );
	return (bool) apply_filters( 'llps_is_winter', $m >= 11 || $m <= 4 );
}
