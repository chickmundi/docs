<?php
/**
 * REST API (namespace starmall/v1).
 *
 * Public:  GET stores, stores/{slug}, promotions, events, categories; POST track, enquiries, newsletter.
 * Tenant:  GET/POST portal/promotions, GET/PATCH portal/promotions/{id} — cookie auth + REST nonce
 *          (or an application password). The store is always taken from the session; a record of
 *          another store answers 403.
 */

namespace StarMall;

defined( 'ABSPATH' ) || exit;

final class Rest {

	public const NS = 'starmall/v1';

	public static function init(): void {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
	}

	public static function routes(): void {
		$public = '__return_true';
		register_rest_route( self::NS, '/stores', array( 'methods' => 'GET', 'callback' => array( __CLASS__, 'stores' ), 'permission_callback' => $public ) );
		register_rest_route( self::NS, '/stores/(?P<slug>[a-z0-9-]+)', array( 'methods' => 'GET', 'callback' => array( __CLASS__, 'store' ), 'permission_callback' => $public ) );
		register_rest_route( self::NS, '/promotions', array( 'methods' => 'GET', 'callback' => array( __CLASS__, 'promotions' ), 'permission_callback' => $public ) );
		register_rest_route( self::NS, '/events', array( 'methods' => 'GET', 'callback' => array( __CLASS__, 'events' ), 'permission_callback' => $public ) );
		register_rest_route( self::NS, '/categories', array( 'methods' => 'GET', 'callback' => array( __CLASS__, 'categories' ), 'permission_callback' => $public ) );
		register_rest_route( self::NS, '/track', array( 'methods' => 'POST', 'callback' => array( __CLASS__, 'track' ), 'permission_callback' => $public ) );
		register_rest_route( self::NS, '/enquiries', array( 'methods' => 'POST', 'callback' => array( __CLASS__, 'enquiry' ), 'permission_callback' => $public ) );
		register_rest_route( self::NS, '/newsletter', array( 'methods' => 'POST', 'callback' => array( __CLASS__, 'newsletter' ), 'permission_callback' => $public ) );

		$tenant = static fn() => is_user_logged_in();
		register_rest_route(
			self::NS,
			'/portal/promotions',
			array(
				array( 'methods' => 'GET', 'callback' => array( __CLASS__, 'portal_promotions' ), 'permission_callback' => $tenant ),
				array( 'methods' => 'POST', 'callback' => array( __CLASS__, 'portal_promotion_create' ), 'permission_callback' => $tenant ),
			)
		);
		register_rest_route(
			self::NS,
			'/portal/promotions/(?P<id>\d+)',
			array(
				array( 'methods' => 'GET', 'callback' => array( __CLASS__, 'portal_promotion' ), 'permission_callback' => $tenant ),
				array( 'methods' => 'PATCH', 'callback' => array( __CLASS__, 'portal_promotion_update' ), 'permission_callback' => $tenant ),
			)
		);
		register_rest_route( self::NS, '/portal/me', array( 'methods' => 'GET', 'callback' => array( __CLASS__, 'portal_me' ), 'permission_callback' => $tenant ) );
	}

	/** Run a service call and map domain exceptions to HTTP errors. */
	private static function guard( callable $fn ) {
		try {
			return $fn();
		} catch ( Access_Denied $e ) {
			return new \WP_Error( 'forbidden', $e->getMessage(), array( 'status' => 403 ) );
		} catch ( Validation_Error $e ) {
			return new \WP_Error( 'validation_error', $e->getMessage(), array( 'status' => 422, 'fields' => $e->fields ) );
		}
	}

	private static function cached( $data ): \WP_REST_Response {
		$r = new \WP_REST_Response( $data );
		$r->header( 'Cache-Control', 'public, max-age=60' );
		return $r;
	}

	public static function stores( \WP_REST_Request $r ) {
		$list = Stores::query_public(
			array(
				'search'   => (string) $r->get_param( 'q' ),
				'category' => (string) $r->get_param( 'category' ),
				'brand'    => (string) $r->get_param( 'brand' ),
				'letter'   => (string) $r->get_param( 'letter' ),
			)
		);
		return self::cached( array( 'data' => array_map( array( Stores::class, 'card' ), $list ) ) );
	}

	public static function store( \WP_REST_Request $r ) {
		$store = get_page_by_path( (string) $r['slug'], OBJECT, Post_Types::STORE );
		if ( ! $store || 'publish' !== $store->post_status ) {
			return new \WP_Error( 'not_found', 'Not found', array( 'status' => 404 ) );
		}
		$card = Stores::card( $store );
		$id   = $store->ID;
		$card += array(
			'location'   => get_post_meta( $id, '_sm_location_verified', true ) ? sm_field( $id, 'location' ) : null,
			'phone'      => Stores::meta( $id, 'phone' ) ?: null,
			'whatsapp'   => Stores::meta( $id, 'whatsapp' ) ?: null,
			'website'    => Stores::meta( $id, 'website' ) ?: null,
			'hours'      => Stores::meta( $id, 'en' === sm_lang() && Stores::meta( $id, 'hours_en' ) ? 'hours_en' : 'hours_fr' ) ?: null,
			'promotions' => array_map( array( Promotions::class, 'card' ), Promotions::active( array( 'store_id' => $id ) ) ),
			'products'   => array_map( array( Products::class, 'card' ), Products::for_store( $id, 24 ) ),
		);
		return self::cached( array( 'data' => $card ) );
	}

	public static function promotions( \WP_REST_Request $r ) {
		$list = Promotions::active( array( 'type' => (string) $r->get_param( 'type' ) ) );
		return self::cached( array( 'data' => array_map( array( Promotions::class, 'card' ), $list ) ) );
	}

	public static function events( \WP_REST_Request $r ) {
		$when = in_array( $r->get_param( 'when' ), array( 'upcoming', 'ongoing', 'past' ), true ) ? $r->get_param( 'when' ) : 'upcoming';
		$kind = in_array( $r->get_param( 'kind' ), array( 'mall', 'store' ), true ) ? $r->get_param( 'kind' ) : '';
		return self::cached( array( 'data' => array_map( array( Events::class, 'card' ), Events::query( $when, $kind, 50 ) ) ) );
	}

	public static function categories() {
		$terms = get_terms( array( 'taxonomy' => 'sm_store_cat', 'hide_empty' => false ) );
		$out   = array();
		foreach ( $terms as $t ) {
			$out[] = array( 'slug' => $t->slug, 'name' => sm_term_name( $t ), 'stores' => (int) $t->count );
		}
		return self::cached( array( 'data' => $out ) );
	}

	/** Beacon from the theme: {event, type, id}. Only public objects are counted. */
	public static function track( \WP_REST_Request $r ) {
		if ( ! sm_rate_limit( 'track', 600, HOUR_IN_SECONDS ) ) {
			return new \WP_REST_Response( null, 204 );
		}
		$event = sanitize_key( (string) $r->get_param( 'event' ) );
		$type  = sanitize_key( (string) $r->get_param( 'type' ) );
		$id    = (int) $r->get_param( 'id' );
		$map   = array( 'store' => Post_Types::STORE, 'promotion' => Post_Types::PROMOTION, 'event' => Post_Types::EVENT, 'product' => Post_Types::PRODUCT );
		if ( 'mall' === $type ) {
			Stats::hit( $event, 'mall', 0 );
		} elseif ( isset( $map[ $type ] ) && $map[ $type ] === get_post_type( $id ) && 'publish' === get_post_status( $id ) ) {
			Stats::hit( $event, $type, $id, Tenancy::store_of( $id ) );
		}
		return new \WP_REST_Response( null, 204 );
	}

	public static function enquiry( \WP_REST_Request $r ) {
		if ( ! sm_rate_limit( 'sm_enquiry', 8, HOUR_IN_SECONDS ) ) {
			return new \WP_Error( 'rate_limited', 'Too many requests', array( 'status' => 429 ) );
		}
		return self::guard( static fn() => new \WP_REST_Response( array( 'id' => Enquiries::submit( (array) $r->get_json_params() ) ), 201 ) );
	}

	public static function newsletter( \WP_REST_Request $r ) {
		if ( ! sm_rate_limit( 'sm_newsletter', 10, HOUR_IN_SECONDS ) ) {
			return new \WP_Error( 'rate_limited', 'Too many requests', array( 'status' => 429 ) );
		}
		return self::guard(
			static function () use ( $r ) {
				Newsletter::subscribe( (array) $r->get_json_params() );
				return new \WP_REST_Response( array( 'ok' => true ), 201 );
			}
		);
	}

	/* --------------------------------------------------------------- Tenant */

	private static function tenant_view( \WP_Post $p ): array {
		return array(
			'id'          => $p->ID,
			'title'       => $p->post_title,
			'status'      => $p->post_status,
			'start'       => (int) get_post_meta( $p->ID, '_sm_start', true ),
			'end'         => (int) get_post_meta( $p->ID, '_sm_end', true ),
			'review_note' => (string) get_post_meta( $p->ID, '_sm_review_note', true ),
			'store_id'    => Tenancy::store_of( $p ),
		);
	}

	public static function portal_me() {
		return self::guard(
			static function () {
				$store_id = Tenancy::current_store_id( 'sm_tenant_access' );
				$u        = wp_get_current_user();
				return array( 'name' => $u->display_name, 'roles' => $u->roles, 'store' => array( 'id' => $store_id, 'name' => get_the_title( $store_id ) ) );
			}
		);
	}

	public static function portal_promotions() {
		return self::guard( static fn() => array( 'data' => array_map( array( __CLASS__, 'tenant_view' ), Promotions::tenant_list() ) ) );
	}

	public static function portal_promotion( \WP_REST_Request $r ) {
		return self::guard( static fn() => array( 'data' => self::tenant_view( Tenancy::owned_post( (int) $r['id'], Post_Types::PROMOTION, 'sm_tenant_promotions' ) ) ) );
	}

	/** JSON body: title, excerpt, type_id, start, end (YYYY-MM-DDTHH:MM, Yaoundé time), submit (bool). */
	public static function portal_promotion_create( \WP_REST_Request $r ) {
		$in = (array) $r->get_json_params();
		return self::guard( static fn() => new \WP_REST_Response( array( 'id' => Promotions::tenant_save( $in, 0, ! empty( $in['submit'] ) ) ), 201 ) );
	}

	public static function portal_promotion_update( \WP_REST_Request $r ) {
		$in = (array) $r->get_json_params();
		return self::guard(
			static function () use ( $r, $in ) {
				$post = Tenancy::owned_post( (int) $r['id'], Post_Types::PROMOTION, 'sm_tenant_promotions' );
				$cur  = array(
					'title'   => $post->post_title,
					'excerpt' => $post->post_excerpt,
					'content' => $post->post_content,
					'type_id' => ( wp_get_object_terms( $post->ID, 'sm_promo_type', array( 'fields' => 'ids' ) ) ?: array( 0 ) )[0],
					'start'   => sm_local_input( get_post_meta( $post->ID, '_sm_start', true ) ),
					'end'     => sm_local_input( get_post_meta( $post->ID, '_sm_end', true ) ),
				);
				Promotions::tenant_save( array_merge( $cur, $in ), $post->ID, ! empty( $in['submit'] ) );
				return array( 'ok' => true );
			}
		);
	}
}
