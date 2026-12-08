<?php
/**
 * Tenant isolation.
 *
 * A tenant user is bound to exactly one store through the `sm_store_id` user
 * meta, which only mall staff can set. Every tenant operation resolves the
 * store from the logged-in user (never from request input) and every record
 * the tenant touches must carry that same store ID.
 */

namespace StarMall;

defined( 'ABSPATH' ) || exit;

final class Tenancy {

	/**
	 * Store of the current tenant user after checking a capability.
	 *
	 * @throws Access_Denied When the user is not an active tenant with the capability.
	 */
	public static function current_store_id( string $cap ): int {
		$user = wp_get_current_user();
		if ( ! $user->exists() || ! sm_is_tenant_user( $user ) || ! user_can( $user, $cap ) ) {
			throw new Access_Denied();
		}
		if ( 'active' !== self::user_status( $user->ID ) ) {
			throw new Access_Denied( sm_t( 'Votre compte est suspendu.', 'Your account is suspended.' ) );
		}
		$store_id = sm_user_store_id( $user->ID );
		$store    = $store_id ? get_post( $store_id ) : null;
		if ( ! $store || Post_Types::STORE !== $store->post_type || 'trash' === $store->post_status ) {
			throw new Access_Denied( sm_t( "Aucune boutique n'est associée à ce compte.", 'No store is linked to this account.' ) );
		}
		return $store_id;
	}

	/** Store a record belongs to (stores belong to themselves). */
	public static function store_of( $post ): int {
		$post = get_post( $post );
		if ( ! $post ) {
			return 0;
		}
		if ( Post_Types::STORE === $post->post_type ) {
			return (int) $post->ID;
		}
		return (int) get_post_meta( $post->ID, '_sm_store_id', true );
	}

	/**
	 * Load a record of the given type that belongs to the current tenant.
	 *
	 * @throws Access_Denied When it does not exist, has another type, or belongs to another store.
	 */
	public static function owned_post( int $post_id, string $type, string $cap ): \WP_Post {
		$store_id = self::current_store_id( $cap );
		$post     = get_post( $post_id );
		if ( ! $post || $type !== $post->post_type || 'trash' === $post->post_status || self::store_of( $post ) !== $store_id ) {
			throw new Access_Denied();
		}
		return $post;
	}

	/** Account status: active | suspended | pending. */
	public static function user_status( int $user_id ): string {
		$status = (string) get_user_meta( $user_id, 'sm_status', true );
		return '' === $status ? 'active' : $status;
	}

	/** Users of a store. */
	public static function store_users( int $store_id ): array {
		return get_users(
			array(
				'meta_key'   => 'sm_store_id', // phpcs:ignore
				'meta_value' => $store_id, // phpcs:ignore
				'role__in'   => array( 'sm_tenant_owner', 'sm_tenant_staff' ),
				'orderby'    => 'registered',
			)
		);
	}
}

/** Raised when an action is not permitted. */
class Access_Denied extends \RuntimeException {
	public function __construct( string $message = '' ) {
		parent::__construct( $message ? $message : sm_t( 'Accès refusé.', 'Access denied.' ), 403 );
	}
}

/** Raised on invalid input; carries field-level messages. */
class Validation_Error extends \RuntimeException {
	public array $fields;
	public function __construct( array $fields, string $message = '' ) {
		$this->fields = $fields;
		parent::__construct( $message ? $message : sm_t( 'Certains champs sont à corriger.', 'Some fields need correcting.' ), 422 );
	}
}
