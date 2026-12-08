<?php
/**
 * wp-admin hardening and login behaviour.
 *
 * - Suspended accounts cannot sign in (checked at authentication, not in the UI).
 * - Tenants and mall staff without sm_manage_platform never see wp-admin: they use
 *   the front-end apps. The native screens of the STAR Mall content types are
 *   restricted to platform administrators by the post-type capabilities.
 * - Failed sign-ins are rate-limited per IP.
 */

namespace StarMall;

defined( 'ABSPATH' ) || exit;

final class Admin {

	public static function init(): void {
		add_filter( 'authenticate', array( __CLASS__, 'block_suspended' ), 99 );
		add_filter( 'authenticate', array( __CLASS__, 'throttle' ), 1, 1 );
		add_action( 'wp_login_failed', array( __CLASS__, 'login_failed' ) );
		add_action( 'wp_login', array( __CLASS__, 'logged_in' ), 10, 2 );
		add_action( 'admin_init', array( __CLASS__, 'keep_out_of_admin' ), 1 );
		add_filter( 'show_admin_bar', array( __CLASS__, 'admin_bar' ) );
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_filter( 'xmlrpc_enabled', '__return_false' );
		add_filter( 'rest_endpoints', array( __CLASS__, 'hide_user_endpoints' ) );
		add_action( 'login_enqueue_scripts', array( __CLASS__, 'login_style' ) );
		add_filter( 'login_headerurl', static fn() => home_url( '/' ) );
		add_filter( 'login_headertext', static fn() => 'STAR Mall' );
	}

	public static function block_suspended( $user ) {
		if ( $user instanceof \WP_User && 'suspended' === Tenancy::user_status( $user->ID ) ) {
			Activity_Log::add( 'security.denied', 'user', $user->ID, sm_user_store_id( $user->ID ), array( 'reason' => 'suspended_login' ) );
			return new \WP_Error( 'sm_suspended', sm_t( 'Ce compte est suspendu. Contactez l’équipe STAR Mall.', 'This account is suspended. Contact the STAR Mall team.' ) );
		}
		return $user;
	}

	/** At most 10 failed sign-ins per IP per 15 minutes. */
	public static function throttle( $user ) {
		$key = 'sm_rl_login_' . md5( sm_client_ip() . wp_salt( 'nonce' ) );
		if ( (int) get_transient( $key ) >= 10 ) {
			return new \WP_Error( 'sm_throttled', sm_t( 'Trop de tentatives de connexion. Réessayez dans 15 minutes.', 'Too many sign-in attempts. Try again in 15 minutes.' ) );
		}
		return $user;
	}

	public static function login_failed(): void {
		$key = 'sm_rl_login_' . md5( sm_client_ip() . wp_salt( 'nonce' ) );
		set_transient( $key, (int) get_transient( $key ) + 1, 15 * MINUTE_IN_SECONDS );
	}

	public static function logged_in( $login, $user ): void {
		if ( $user instanceof \WP_User && ( sm_is_tenant_user( $user ) || user_can( $user, 'sm_access_management' ) ) ) {
			Activity_Log::add( 'auth.login', 'user', $user->ID, sm_user_store_id( $user->ID ) );
		}
	}

	public static function keep_out_of_admin(): void {
		if ( wp_doing_ajax() || ! is_user_logged_in() ) {
			return;
		}
		global $pagenow;
		if ( in_array( $pagenow, array( 'admin-post.php', 'async-upload.php' ), true ) ) {
			return;
		}
		$user = wp_get_current_user();
		if ( sm_is_tenant_user( $user ) ) {
			wp_safe_redirect( Router::url( 'portal' ) );
			exit;
		}
		if ( user_can( $user, 'sm_access_management' ) && ! user_can( $user, 'sm_manage_platform' ) ) {
			wp_safe_redirect( Router::url( 'management' ) );
			exit;
		}
	}

	public static function admin_bar( $show ) {
		return current_user_can( 'sm_manage_platform' ) ? $show : false;
	}

	public static function menu(): void {
		add_menu_page( 'STAR Mall', 'STAR Mall', 'sm_access_management', 'star-mall', array( __CLASS__, 'redirect_page' ), 'dashicons-store', 3 );
	}

	public static function redirect_page(): void {
		echo '<div class="wrap"><h1>STAR Mall</h1><p>';
		echo esc_html( sm_t( 'La gestion du mall se fait dans l’espace dédié :', 'Mall management happens in its own workspace:' ) );
		echo ' <a class="button button-primary" href="' . esc_url( Router::url( 'management' ) ) . '">' . esc_html( sm_t( 'Ouvrir la gestion du mall', 'Open mall management' ) ) . '</a></p></div>';
	}

	/** Do not expose the user list to anonymous visitors (user enumeration). */
	public static function hide_user_endpoints( $endpoints ) {
		if ( ! current_user_can( 'list_users' ) ) {
			unset( $endpoints['/wp/v2/users'], $endpoints['/wp/v2/users/(?P<id>[\d]+)'] );
		}
		return $endpoints;
	}

	public static function login_style(): void {
		echo '<style>body.login{background:#f5f2ec}.login h1 a{background:none!important;text-indent:0!important;width:auto!important;height:auto!important;font:600 28px/1.2 Georgia,serif;color:#141414;letter-spacing:.08em}.wp-core-ui .button-primary{background:#141414;border-color:#141414}</style>';
	}
}
