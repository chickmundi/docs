<?php
/**
 * Seasonal homepage: hero copy and photo, featured services, top bar link and
 * popup switch automatically with the season (LLPS › Business Info › Season).
 *
 * Summer uses the regular homepage hero settings. Winter, spring and fall have
 * their own headline, text and photo in Appearance › Customize › LLPS Homepage.
 * All default copy repeats only what LLPS publishes about its services.
 */

defined( 'ABSPATH' ) || exit;

function llps_t_season(): string {
	return function_exists( 'llps_season' ) ? llps_season() : 'summer';
}

/** Everything that changes with the season. */
function llps_season_data( string $season = '' ): array {
	$season = $season ?: llps_t_season();
	$all    = array(
		'winter' => array(
			'label'    => __( 'Winter', 'llps' ),
			'icon'     => 'snow',
			'title'    => __( 'Snow cleared within 24 hours. Guaranteed.', 'llps' ),
			'text'     => __( 'Residential and commercial snow removal across Sherwood Park, Edmonton and surrounding communities. Driveways and sidewalks cleared within 24 hours of a completed snowfall, or your next clearing is free.', 'llps' ),
			'cta'      => __( 'Get a snow removal quote', 'llps' ),
			'group'    => 'snow',
			'service'  => 'snow-removal',
			'featured' => array( 'snow-removal', 'commercial-snow-removal', 'landscaping' ),
			'topbar'   => __( 'Snow season: 24-hour clearing guarantee', 'llps' ),
			'skip'     => array( 'snow-removal', 'commercial-snow-removal' ),
		),
		'spring' => array(
			'label'    => __( 'Spring', 'llps' ),
			'icon'     => 'sprout',
			'title'    => __( 'Spring clean-ups that wake up your yard.', 'llps' ),
			'text'     => __( 'Power raking, aeration and fertilizer to get your lawn growing, plus landscaping projects planned and built for the season ahead.', 'llps' ),
			'cta'      => __( 'Book a spring clean-up', 'llps' ),
			'group'    => 'lawn',
			'service'  => 'seasonal-clean-ups',
			'featured' => array( 'seasonal-clean-ups', 'weed-control-fertilizer', 'landscaping' ),
			'topbar'   => __( 'Spring clean-up season is here', 'llps' ),
			'skip'     => array( 'seasonal-clean-ups' ),
		),
		'summer' => array(
			'label'    => __( 'Summer', 'llps' ),
			'icon'     => 'mower',
			'title'    => '',
			'text'     => '',
			'cta'      => '',
			'group'    => 'lawn',
			'service'  => 'lawn-care',
			'featured' => array( 'lawn-care', 'snow-removal', 'landscaping' ),
			'topbar'   => __( 'Weekly and bi-weekly lawn mowing', 'llps' ),
			'skip'     => array( 'lawn-care' ),
		),
		'fall'   => array(
			'label'    => __( 'Fall', 'llps' ),
			'icon'     => 'leaf',
			'title'    => __( 'Get your yard ready for winter.', 'llps' ),
			'text'     => __( 'Fall clean-ups, final mows and snow removal plans for the season ahead, all from one local, family-owned team.', 'llps' ),
			'cta'      => __( 'Book a fall clean-up', 'llps' ),
			'group'    => 'lawn',
			'service'  => 'seasonal-clean-ups',
			'featured' => array( 'seasonal-clean-ups', 'snow-removal', 'lawn-care' ),
			'topbar'   => __( 'Fall clean-ups and snow removal plans now booking', 'llps' ),
			'skip'     => array( 'seasonal-clean-ups' ),
		),
	);
	$d        = $all[ $season ] ?? $all['summer'];
	$d['key'] = $season;
	if ( 'summer' === $season ) {
		$d['title'] = get_theme_mod( 'llps_hero_title', 'Exceptional outdoor spaces. Professional property solutions.' );
		$d['text']  = get_theme_mod( 'llps_hero_text', 'Family-owned landscaping, lawn care, snow removal and outdoor construction for homes, acreages and businesses. One local team, year-round.' );
		$d['image'] = (int) get_theme_mod( 'llps_hero_image' );
	} else {
		$d['title'] = get_theme_mod( "llps_hero_{$season}_title", $d['title'] );
		$d['text']  = get_theme_mod( "llps_hero_{$season}_text", $d['text'] );
		$d['image'] = (int) get_theme_mod( "llps_hero_{$season}_image" ) ?: (int) get_theme_mod( 'llps_hero_image' );
	}
	$d['url'] = home_url( '/services/' . $d['service'] . '/' );
	$quote    = add_query_arg( 'service', $d['group'], llps_t_quote_url() );
	$d['quote'] = preg_replace( '/#.*$/', '', $quote ) . '#quote';
	return (array) apply_filters( 'llps_season_data', $d, $season );
}

add_action(
	'customize_register',
	static function ( WP_Customize_Manager $c ) {
		foreach ( array( 'winter', 'spring', 'fall' ) as $s ) {
			$d = llps_season_data( $s );
			$c->add_setting( "llps_hero_{$s}_title", array( 'default' => $d['title'], 'sanitize_callback' => 'sanitize_text_field' ) );
			/* translators: %s: season */
			$c->add_control( "llps_hero_{$s}_title", array( 'label' => sprintf( __( '%s hero headline', 'llps' ), $d['label'] ), 'section' => 'llps_home' ) );
			$c->add_setting( "llps_hero_{$s}_text", array( 'default' => $d['text'], 'sanitize_callback' => 'sanitize_textarea_field' ) );
			$c->add_control( "llps_hero_{$s}_text", array( 'label' => sprintf( __( '%s hero text', 'llps' ), $d['label'] ), 'section' => 'llps_home', 'type' => 'textarea' ) );
			$c->add_setting( "llps_hero_{$s}_image", array( 'sanitize_callback' => 'absint' ) );
			$c->add_control( new WP_Customize_Media_Control( $c, "llps_hero_{$s}_image", array( 'label' => sprintf( __( '%s hero photo', 'llps' ), $d['label'] ), 'section' => 'llps_home', 'mime_type' => 'image' ) ) );
		}
	},
	20
);
