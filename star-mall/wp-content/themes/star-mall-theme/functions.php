<?php
/**
 * STAR Mall theme: presentation only. Data comes from the STAR Mall Core plugin.
 */

defined( 'ABSPATH' ) || exit;

define( 'SMT_VERSION', '1.4.1' );
define( 'SMT_DIR', get_template_directory() );
define( 'SMT_URL', get_template_directory_uri() );

/** The theme needs the plugin; show a clear message instead of fatal errors. */
function smt_core_ready(): bool {
	return function_exists( 'sm_t' ) && class_exists( '\StarMall\Stores' );
}

if ( ! smt_core_ready() ) {
	add_action(
		'admin_notices',
		static function () {
			echo '<div class="notice notice-error"><p>STAR Mall: activate the <strong>STAR Mall Core</strong> plugin. The theme displays nothing without it.</p></div>';
		}
	);
	add_action(
		'template_redirect',
		static function () {
			if ( ! is_admin() ) {
				wp_die( 'STAR Mall Core plugin is not active.', 'STAR Mall', array( 'response' => 503 ) );
			}
		}
	);
	return;
}

require SMT_DIR . '/inc/template-tags.php';
require SMT_DIR . '/inc/consent.php';

add_action(
	'after_setup_theme',
	static function () {
		add_theme_support( 'title-tag' );
		add_theme_support( 'post-thumbnails' );
		add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script' ) );
		add_theme_support( 'responsive-embeds' );
		add_image_size( 'sm-card', 800, 600, true );
		add_image_size( 'sm-wide', 1600, 900, true );
		register_nav_menus(
			array(
				'primary' => 'Menu principal',
				'footer'  => 'Pied de page',
			)
		);
	}
);

add_action(
	'wp_enqueue_scripts',
	static function () {
		wp_enqueue_style( 'smt-main', SMT_URL . '/assets/css/main.css', array(), SMT_VERSION );
		wp_enqueue_script( 'smt-main', SMT_URL . '/assets/js/main.js', array(), SMT_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
		wp_localize_script(
			'smt-main',
			'SMT',
			array(
				'track' => esc_url_raw( rest_url( 'starmall/v1/track' ) ),
				'lang'  => sm_lang(),
			)
		);
		// No block library CSS: the theme does not use blocks on the front end.
		wp_dequeue_style( 'wp-block-library' );
		wp_dequeue_style( 'global-styles' );
		wp_dequeue_style( 'classic-theme-styles' );
	}
);

add_action(
	'wp_head',
	static function () {
		echo '<link rel="preload" href="' . esc_url( SMT_URL . '/assets/fonts/bricolage-grotesque-var.woff2' ) . '" as="font" type="font/woff2" crossorigin>' . "\n";
		echo '<link rel="preload" href="' . esc_url( SMT_URL . '/assets/fonts/instrument-sans-var.woff2' ) . '" as="font" type="font/woff2" crossorigin>' . "\n";
		echo '<meta name="theme-color" content="#1c1d22">' . "\n";
	},
	2
);

// Quieter <head>.
remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'wp_print_styles', 'print_emoji_styles' );
remove_action( 'wp_head', 'rsd_link' );
remove_action( 'wp_head', 'wlwmanifest_link' );
remove_action( 'wp_head', 'rest_output_link_wp_head' );
remove_action( 'wp_head', 'feed_links_extra', 3 );

add_filter(
	'body_class',
	static function ( array $classes ) {
		$classes[] = 'lang-' . sm_lang();
		if ( is_front_page() ) {
			$classes[] = 'has-hero';
		}
		return $classes;
	}
);

// Products have no public page of their own: they live on their store page.
add_action(
	'template_redirect',
	static function () {
		if ( is_singular( 'sm_product' ) ) {
			$store = (int) get_post_meta( get_queried_object_id(), '_sm_store_id', true );
			wp_safe_redirect( $store ? get_permalink( $store ) . '#products' : home_url( '/stores/' ), 301 );
			exit;
		}
	}
);

// Search covers stores, offers and events only.
add_action(
	'pre_get_posts',
	static function ( WP_Query $q ) {
		if ( ! is_admin() && $q->is_main_query() && $q->is_search() ) {
			$q->set( 'post_type', array( 'sm_store', 'sm_promotion', 'sm_event', 'page' ) );
			$q->set( 'post_status', 'publish' );
		}
	}
);
