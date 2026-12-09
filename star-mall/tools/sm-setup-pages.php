<?php
/**
 * One-shot: create any missing STAR Mall pages (e.g. "Louer un espace" / leasing)
 * with the plugin's own installer, flush rewrite rules, then delete itself.
 * Upload to wp-content/mu-plugins/ and load any page once.
 */
defined( 'ABSPATH' ) || exit;
add_action(
	'wp_loaded',
	static function () {
		if ( class_exists( '\StarMall\Installer' ) && ! get_transient( 'sm_setup_pages_lock' ) ) {
			set_transient( 'sm_setup_pages_lock', 1, 120 );
			\StarMall\Installer::seed_pages();
			flush_rewrite_rules( false );
			delete_transient( 'sm_setup_pages_lock' );
		}
		@unlink( __FILE__ ); // phpcs:ignore
	},
	99
);
