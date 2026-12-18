<?php
/**
 * Customizer: homepage hero, light logo and social share image.
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'customize_register',
	static function ( WP_Customize_Manager $c ) {
		$c->add_section( 'llps_home', array( 'title' => __( 'LLPS Homepage', 'llps' ), 'priority' => 30 ) );

		$text = array(
			'llps_hero_kicker'   => array( __( 'Hero eyebrow', 'llps' ), 'Sherwood Park · Edmonton · Surrounding communities' ),
			'llps_hero_title'    => array( __( 'Hero headline', 'llps' ), 'Exceptional outdoor spaces. Professional property solutions.' ),
			'llps_hero_text'     => array( __( 'Hero supporting text', 'llps' ), 'Family-owned landscaping, lawn care, snow removal and outdoor construction for homes, acreages and businesses. One local team, year-round.' ),
			'llps_intro_title'   => array( __( 'Introduction headline', 'llps' ), 'Consistent details. Real customer service. Great results.' ),
		);
		foreach ( $text as $id => $t ) {
			$c->add_setting( $id, array( 'default' => $t[1], 'sanitize_callback' => 'sanitize_text_field' ) );
			$c->add_control( $id, array( 'label' => $t[0], 'section' => 'llps_home', 'type' => 'llps_hero_text' === $id ? 'textarea' : 'text' ) );
		}

		foreach ( array(
			'llps_hero_image' => __( 'Hero photo (use an authentic LLPS project photo)', 'llps' ),
			'llps_intro_image' => __( 'Introduction photo', 'llps' ),
			'llps_logo_light' => __( 'Logo for dark backgrounds', 'llps' ),
		) as $id => $label ) {
			$c->add_setting( $id, array( 'sanitize_callback' => 'absint' ) );
			$c->add_control( new WP_Customize_Media_Control( $c, $id, array( 'label' => $label, 'section' => 'llps_home', 'mime_type' => 'image' ) ) );
		}

		$c->add_setting( 'llps_og_image', array( 'sanitize_callback' => 'esc_url_raw' ) );
		$c->add_control( new WP_Customize_Image_Control( $c, 'llps_og_image', array( 'label' => __( 'Default social share image', 'llps' ), 'section' => 'llps_home' ) ) );
	}
);
