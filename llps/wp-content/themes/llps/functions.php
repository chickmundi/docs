<?php
/**
 * LLPS theme setup. Presentation only: business logic lives in the LLPS Core plugin.
 */

defined( 'ABSPATH' ) || exit;

define( 'LLPS_THEME_VERSION', '1.3.0' );

require_once get_template_directory() . '/inc/template-tags.php';
require_once get_template_directory() . '/inc/customizer.php';
require_once get_template_directory() . '/inc/mega-menu.php';
require_once get_template_directory() . '/inc/seasons.php';

add_action(
	'after_setup_theme',
	static function () {
		load_theme_textdomain( 'llps', get_template_directory() . '/languages' );
		add_theme_support( 'title-tag' );
		add_theme_support( 'post-thumbnails' );
		add_theme_support( 'responsive-embeds' );
		add_theme_support( 'editor-styles' );
		add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script', 'navigation-widgets' ) );
		add_theme_support( 'custom-logo', array( 'height' => 80, 'width' => 240, 'flex-height' => true, 'flex-width' => true ) );
		remove_theme_support( 'core-block-patterns' );
		register_nav_menus(
			array(
				'primary' => __( 'Primary menu', 'llps' ),
				'footer'  => __( 'Footer menu', 'llps' ),
			)
		);
		add_image_size( 'llps-hero', 2400, 1400, true );
		add_image_size( 'llps-card', 960, 720, true );
		add_image_size( 'llps-tall', 900, 1200, true );
		add_editor_style( 'assets/css/editor.css' );
	}
);

add_action(
	'wp_enqueue_scripts',
	static function () {
		$dir = get_template_directory_uri();
		wp_enqueue_style( 'llps', $dir . '/assets/css/main.css', array(), LLPS_THEME_VERSION );
		wp_enqueue_style( 'llps-premium', $dir . '/assets/css/premium.css', array( 'llps' ), LLPS_THEME_VERSION );
		wp_enqueue_script( 'llps', $dir . '/assets/js/main.js', array(), LLPS_THEME_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
		// Block library CSS is only needed where the editor content renders.
		if ( is_front_page() || is_post_type_archive() ) {
			wp_dequeue_style( 'wp-block-library' );
			wp_dequeue_style( 'global-styles' );
			wp_dequeue_style( 'classic-theme-styles' );
		}
	},
	20
);

/** Preload the two variable fonts used above the fold. */
add_action(
	'wp_head',
	static function () {
		$dir = get_template_directory_uri() . '/assets/fonts/';
		echo '<link rel="preload" href="' . esc_url( $dir . 'fraunces.woff2' ) . '" as="font" type="font/woff2" crossorigin>' . "\n";
		echo '<link rel="preload" href="' . esc_url( $dir . 'manrope.woff2' ) . '" as="font" type="font/woff2" crossorigin>' . "\n";
		echo '<meta name="theme-color" content="#1E3A2B">' . "\n";
	},
	1
);

/** Fetch priority for the hero image; lazy elsewhere (WP core already lazy-loads). */
add_filter(
	'wp_get_attachment_image_attributes',
	static function ( $attr ) {
		if ( ! empty( $attr['class'] ) && str_contains( $attr['class'], 'is-hero' ) ) {
			$attr['fetchpriority'] = 'high';
			$attr['loading']       = 'eager';
			$attr['decoding']      = 'async';
		}
		return $attr;
	}
);

/** Remove emoji scripts and other head clutter. */
add_action(
	'init',
	static function () {
		remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
		remove_action( 'wp_print_styles', 'print_emoji_styles' );
		remove_action( 'wp_head', 'wp_generator' );
		remove_action( 'wp_head', 'wlwmanifest_link' );
		remove_action( 'wp_head', 'rsd_link' );
	}
);

add_filter( 'excerpt_length', static fn() => 24 );
add_filter( 'excerpt_more', static fn() => '…' );

/** Admin notice if the companion plugin is missing. */
add_action(
	'admin_notices',
	static function () {
		if ( ! defined( 'LLPS_CORE_VERSION' ) && current_user_can( 'activate_plugins' ) ) {
			echo '<div class="notice notice-warning"><p>' . esc_html__( 'The LLPS theme needs the LLPS Core plugin for services, the quote form and the AI assistant. Please activate it.', 'llps' ) . '</p></div>';
		}
	}
);

/** Body classes for header styling over dark heroes. */
add_filter(
	'body_class',
	static function ( $classes ) {
		if ( is_front_page() || is_singular( 'llps_service' ) || is_page_template( array( 'page-about.php' ) ) ) {
			$classes[] = 'has-dark-hero';
		}
		$classes[] = 'season-' . llps_t_season();
		return $classes;
	}
);
