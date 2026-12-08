<?php
/**
 * Front-end applications: /tenant-portal/ and /mall-management/ (+ /newsletter/unsubscribe/).
 *
 * Every request: login required → active account → area capability → view capability.
 * Every POST: nonce for the area → action capability (inside the service) → PRG redirect
 * with a flash message. Hidden buttons are never the only protection.
 */

namespace StarMall;

defined( 'ABSPATH' ) || exit;

final class Router {

	public const APPS = array(
		'tenant-portal'   => 'portal',
		'mall-management' => 'management',
	);

	/** view => capability. The first entry is the default view. */
	public const VIEWS = array(
		'portal'     => array(
			'dashboard'     => 'sm_tenant_access',
			'profile'       => 'sm_tenant_profile',
			'products'      => 'sm_tenant_products',
			'product'       => 'sm_tenant_products',
			'promotions'    => 'sm_tenant_promotions',
			'promotion'     => 'sm_tenant_promotions',
			'events'        => 'sm_tenant_events',
			'event'         => 'sm_tenant_events',
			'enquiries'     => 'sm_tenant_enquiries',
			'team'          => 'sm_tenant_team',
			'account'       => 'sm_tenant_access',
			'notifications' => 'sm_tenant_access',
		),
		'management' => array(
			'dashboard'     => 'sm_access_management',
			'tenants'       => 'sm_manage_tenants',
			'tenant'        => 'sm_manage_tenants',
			'applications'  => 'sm_manage_tenants',
			'changes'       => 'sm_manage_tenants',
			'promotions'    => 'sm_review_content',
			'promotion'     => 'sm_review_content',
			'events'        => 'sm_review_content',
			'event'         => 'sm_review_content',
			'products'      => 'sm_review_content',
			'enquiries'     => 'sm_manage_enquiries',
			'placements'    => 'sm_manage_campaigns',
			'newsletter'    => 'sm_manage_newsletter',
			'reports'       => 'sm_view_reports',
			'users'         => 'sm_manage_platform',
			'activity'      => 'sm_view_audit',
			'settings'      => 'sm_manage_content',
			'account'       => 'sm_access_management',
			'notifications' => 'sm_access_management',
		),
	);

	public static string $app  = '';
	public static string $view = '';
	public static int $id      = 0;

	public static function init(): void {
		add_action( 'init', array( __CLASS__, 'add_rules' ) );
		add_filter( 'query_vars', array( __CLASS__, 'query_vars' ) );
		add_action( 'template_redirect', array( __CLASS__, 'dispatch' ), 1 );
		add_filter( 'login_redirect', array( __CLASS__, 'login_redirect' ), 10, 3 );
	}

	public static function add_rules(): void {
		add_rewrite_rule( '^(tenant-portal|mall-management)/?$', 'index.php?sm_app=$matches[1]', 'top' );
		add_rewrite_rule( '^(tenant-portal|mall-management)/([a-z-]+)/?$', 'index.php?sm_app=$matches[1]&sm_view=$matches[2]', 'top' );
		add_rewrite_rule( '^(tenant-portal|mall-management)/([a-z-]+)/(\d+)/?$', 'index.php?sm_app=$matches[1]&sm_view=$matches[2]&sm_id=$matches[3]', 'top' );
		add_rewrite_rule( '^newsletter/unsubscribe/?$', 'index.php?sm_app=unsubscribe', 'top' );
	}

	public static function query_vars( array $vars ): array {
		return array_merge( $vars, array( 'sm_app', 'sm_view', 'sm_id' ) );
	}

	public static function url( string $app, string $view = '', int $id = 0, array $args = array() ): string {
		$slug = array_search( $app, self::APPS, true );
		$path = '/' . $slug . '/' . ( $view ? $view . '/' : '' ) . ( $id ? $id . '/' : '' );
		return add_query_arg( $args, home_url( $path ) );
	}

	/** After wp-login, send each kind of user to their own area. */
	public static function login_redirect( $to, $requested, $user ) {
		if ( ! $user instanceof \WP_User ) {
			return $to;
		}
		$requested = (string) $requested;
		if ( $requested && ! str_contains( $requested, 'wp-admin' ) ) {
			return $to;
		}
		if ( sm_is_tenant_user( $user ) ) {
			return self::url( 'portal' );
		}
		if ( user_can( $user, 'sm_access_management' ) && ! user_can( $user, 'sm_manage_platform' ) ) {
			return self::url( 'management' );
		}
		return $to;
	}

	public static function dispatch(): void {
		$slug = (string) get_query_var( 'sm_app' );
		if ( '' === $slug ) {
			return;
		}
		nocache_headers();
		header( 'X-Frame-Options: SAMEORIGIN' );
		header( 'Referrer-Policy: same-origin' );

		if ( 'unsubscribe' === $slug ) {
			self::render_public( 'unsubscribe' );
		}
		if ( ! isset( self::APPS[ $slug ] ) ) {
			return;
		}
		self::$app  = self::APPS[ $slug ];
		$views      = self::VIEWS[ self::$app ];
		self::$view = (string) get_query_var( 'sm_view' ) ?: array_key_first( $views );
		self::$id   = (int) get_query_var( 'sm_id' );

		if ( ! is_user_logged_in() ) {
			self::render_public( 'login' );
		}
		$user      = wp_get_current_user();
		$area_cap  = 'portal' === self::$app ? 'sm_tenant_access' : 'sm_access_management';
		$suspended = 'active' !== Tenancy::user_status( $user->ID );
		if ( $suspended || ! user_can( $user, $area_cap ) || ( 'portal' === self::$app && ! sm_is_tenant_user( $user ) ) ) {
			if ( ! $suspended && 'management' === self::$app && sm_is_tenant_user( $user ) ) {
				wp_safe_redirect( self::url( 'portal' ) );
				exit;
			}
			if ( ! $suspended && 'portal' === self::$app && user_can( $user, 'sm_access_management' ) ) {
				wp_safe_redirect( self::url( 'management' ) );
				exit;
			}
			if ( $user->ID ) {
				Activity_Log::add( 'security.denied', self::$app, 0, sm_user_store_id(), array( 'view' => self::$view ) );
			}
			self::render_public( 'denied', 403 );
		}
		if ( 'portal' === self::$app ) {
			try {
				Tenancy::current_store_id( 'sm_tenant_access' );
			} catch ( Access_Denied $e ) {
				self::render_public( 'denied', 403, $e->getMessage() );
			}
		}
		if ( ! isset( $views[ self::$view ] ) ) {
			status_header( 404 );
			self::$view = 'not-found';
		} elseif ( ! current_user_can( $views[ self::$view ] ) ) {
			Activity_Log::add( 'security.denied', self::$app, 0, sm_user_store_id(), array( 'view' => self::$view ) );
			status_header( 403 );
			self::$view = 'forbidden';
		}

		if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) { // phpcs:ignore
			self::handle_post();
		}
		self::render_app();
	}

	/* ---------------------------------------------------------------- POST */

	private static function handle_post(): void {
		$back = remove_query_arg( 'sm_flash', self::url( self::$app, 'not-found' === self::$view ? '' : self::$view, self::$id ) );
		if ( ! isset( $_POST['_sm_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_sm_nonce'] ) ), 'sm_' . self::$app ) ) {
			self::flash_redirect( $back, array( 'error' => sm_t( 'La session a expiré. Rechargez la page et réessayez.', 'Your session expired. Reload the page and try again.' ) ) );
		}
		$do = isset( $_POST['sm_do'] ) ? sanitize_key( wp_unslash( $_POST['sm_do'] ) ) : '';
		$in = wp_unslash( $_POST ); // phpcs:ignore -- every service sanitizes the fields it reads.
		$id = (int) ( $in['id'] ?? self::$id );
		if ( ! sm_rate_limit( 'app_post_' . get_current_user_id(), 120, HOUR_IN_SECONDS ) ) {
			self::flash_redirect( $back, array( 'error' => sm_t( 'Trop de requêtes. Réessayez dans quelques minutes.', 'Too many requests. Try again in a few minutes.' ) ) );
		}
		try {
			$result = 'portal' === self::$app ? Portal_Actions::run( $do, $in, $id ) : Management_Actions::run( $do, $in, $id );
			$to     = $result['redirect'] ?? $back;
			self::flash_redirect( $to, array( 'ok' => $result['message'] ?? sm_t( 'Enregistré.', 'Saved.' ) ) );
		} catch ( Validation_Error $e ) {
			self::flash_redirect( $back, array( 'error' => $e->getMessage(), 'fields' => $e->fields, 'old' => self::keep_input( $in ) ) );
		} catch ( Access_Denied $e ) {
			Activity_Log::add( 'security.denied', self::$app, $id, sm_user_store_id(), array( 'action' => $do ) );
			self::flash_redirect( $back, array( 'error' => $e->getMessage() ) );
		}
	}

	private static function keep_input( array $in ): array {
		unset( $in['_sm_nonce'], $in['pass1'], $in['pass2'], $in['current_password'] );
		return array_map( static fn( $v ) => is_scalar( $v ) ? mb_substr( (string) $v, 0, 5000 ) : $v, $in );
	}

	private static function flash_redirect( string $to, array $data ): void {
		$token = Flash::set( 'app', $data );
		wp_safe_redirect( add_query_arg( 'sm_flash', $token, $to ), 303 );
		exit;
	}

	/* -------------------------------------------------------------- Render */

	private static function render_public( string $template, int $status = 200, string $message = '' ): void {
		status_header( $status );
		$sm_message = $message;
		include SM_DIR . 'templates/parts/public-' . $template . '.php';
		exit;
	}

	private static function render_app(): void {
		$view = self::$view;
		$file = in_array( $view, array( 'not-found', 'forbidden' ), true )
			? SM_DIR . 'templates/parts/app-' . $view . '.php'
			: SM_DIR . 'templates/' . self::$app . '/' . $view . '.php';
		if ( ! is_readable( $file ) ) {
			$file = SM_DIR . 'templates/parts/app-not-found.php';
		}
		ob_start();
		try {
			include $file;
		} catch ( Access_Denied $e ) {
			ob_clean();
			status_header( 403 );
			include SM_DIR . 'templates/parts/app-forbidden.php';
		}
		$sm_body = ob_get_clean();
		include SM_DIR . 'templates/parts/app-shell.php';
		exit;
	}

	/** Navigation of an area, filtered by capability. */
	public static function nav(): array {
		$u = wp_get_current_user();
		if ( 'portal' === self::$app ) {
			$sid   = sm_user_store_id();
			$items = array(
				'dashboard'  => array( sm_t( 'Tableau de bord', 'Dashboard' ), 'sm_tenant_access', 0 ),
				'profile'    => array( sm_t( 'Ma boutique', 'My store' ), 'sm_tenant_profile', 0 ),
				'products'   => array( sm_t( 'Produits & services', 'Products & services' ), 'sm_tenant_products', 0 ),
				'promotions' => array( sm_t( 'Promotions', 'Promotions' ), 'sm_tenant_promotions', 0 ),
				'events'     => array( sm_t( 'Animations', 'Activities' ), 'sm_tenant_events', 0 ),
				'enquiries'  => array( sm_t( 'Demandes', 'Enquiries' ), 'sm_tenant_enquiries', static fn() => Enquiries::count_new( $sid ) ),
				'team'       => array( sm_t( 'Équipe', 'Team' ), 'sm_tenant_team', 0 ),
			);
		} else {
			$items = array(
				'dashboard'    => array( sm_t( 'Tableau de bord', 'Dashboard' ), 'sm_access_management', 0 ),
				'tenants'      => array( sm_t( 'Boutiques', 'Stores' ), 'sm_manage_tenants', 0 ),
				'applications' => array( sm_t( 'Candidatures', 'Applications' ), 'sm_manage_tenants', static fn() => count( Accounts::applications( 'pending' ) ) ),
				'changes'      => array( sm_t( 'Modifications', 'Change requests' ), 'sm_manage_tenants', static fn() => count( Stores::pending_changes() ) ),
				'promotions'   => array( sm_t( 'Promotions', 'Promotions' ), 'sm_review_content', static fn() => (int) ( Promotions::counts()['pending'] ?? 0 ) ),
				'events'       => array( sm_t( 'Événements', 'Events' ), 'sm_review_content', 0 ),
				'products'     => array( sm_t( 'Produits', 'Products' ), 'sm_review_content', 0 ),
				'enquiries'    => array( sm_t( 'Demandes', 'Enquiries' ), 'sm_manage_enquiries', 0 ),
				'placements'   => array( sm_t( 'Mises en avant', 'Placements' ), 'sm_manage_campaigns', 0 ),
				'newsletter'   => array( sm_t( 'Newsletter', 'Newsletter' ), 'sm_manage_newsletter', 0 ),
				'reports'      => array( sm_t( 'Statistiques', 'Reports' ), 'sm_view_reports', 0 ),
				'users'        => array( sm_t( 'Utilisateurs', 'Users' ), 'sm_manage_platform', 0 ),
				'activity'     => array( sm_t( "Journal d'activité", 'Activity log' ), 'sm_view_audit', 0 ),
				'settings'     => array( sm_t( 'Contenu & réglages', 'Content & settings' ), 'sm_manage_content', 0 ),
			);
		}
		// Counts are computed only for sections this user may open: the services
		// behind them enforce their own capability and refuse everyone else.
		$items = array_filter( $items, static fn( $i ) => user_can( $u, $i[1] ) );
		foreach ( $items as $k => $i ) {
			$items[ $k ][2] = is_callable( $i[2] ) ? (int) call_user_func( $i[2] ) : (int) $i[2];
		}
		return $items;
	}
}
