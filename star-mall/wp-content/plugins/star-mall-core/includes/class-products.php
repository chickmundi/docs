<?php
/**
 * Product & service listings (discovery, no checkout). Tenants publish their
 * own listings; the mall can hide any listing, and can require review for all
 * tenant listings with the `tenant_products_need_review` setting.
 */

namespace StarMall;

defined( 'ABSPATH' ) || exit;

final class Products {

	public const TYPE = Post_Types::PRODUCT;

	public static function for_store( int $store_id, int $limit = -1, bool $featured_first = true ): array {
		return get_posts(
			array(
				'post_type'      => self::TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => $limit,
				'meta_query'     => array( array( 'key' => '_sm_store_id', 'value' => $store_id ) ), // phpcs:ignore
				'orderby'        => $featured_first ? array( 'menu_order' => 'ASC', 'date' => 'DESC' ) : 'date',
				'no_found_rows'  => true,
			)
		);
	}

	public static function card( $post ): array {
		$post     = get_post( $post );
		$store_id = (int) get_post_meta( $post->ID, '_sm_store_id', true );
		return array(
			'id'           => $post->ID,
			'title'        => sm_field( $post, 'title' ),
			'excerpt'      => wp_strip_all_tags( sm_field( $post, 'excerpt' ) ),
			'url'          => get_permalink( $post ),
			'image'        => sm_img_url( get_post_thumbnail_id( $post ), 'medium_large' ),
			'price'        => (string) get_post_meta( $post->ID, '_sm_price', true ),
			'promo_price'  => (string) get_post_meta( $post->ID, '_sm_promo_price', true ),
			'availability' => (string) get_post_meta( $post->ID, '_sm_availability', true ),
			'kind'         => (string) get_post_meta( $post->ID, '_sm_kind', true ) ?: 'product',
			'store'        => $store_id ? array( 'name' => sm_field( $store_id, 'title' ), 'url' => get_permalink( $store_id ) ) : null,
		);
	}

	public static function availability_label( string $key ): string {
		$labels = array(
			'in_stock'  => array( 'Disponible en magasin', 'Available in store' ),
			'limited'   => array( 'Quantités limitées', 'Limited quantities' ),
			'on_order'  => array( 'Sur commande', 'Available to order' ),
			'out'       => array( 'Momentanément indisponible', 'Currently unavailable' ),
		);
		return isset( $labels[ $key ] ) ? sm_t( $labels[ $key ][0], $labels[ $key ][1] ) : '';
	}

	/* ---------------------------------------------------------------- Tenant */

	public static function tenant_list(): array {
		$store_id = Tenancy::current_store_id( 'sm_tenant_products' );
		return get_posts(
			array(
				'post_type'      => self::TYPE,
				'post_status'    => array( 'publish', 'draft', 'pending', 'sm_rejected' ),
				'posts_per_page' => 500,
				'meta_key'       => '_sm_store_id', // phpcs:ignore
				'meta_value'     => $store_id, // phpcs:ignore
				'orderby'        => 'modified',
			)
		);
	}

	public static function tenant_save( array $in, int $id = 0 ): int {
		$store_id = Tenancy::current_store_id( 'sm_tenant_products' );
		if ( $id ) {
			Tenancy::owned_post( $id, self::TYPE, 'sm_tenant_products' );
		}
		$errors              = array();
		list( $post, $meta ) = Content_Form::base( $in, $errors );
		$cat                 = Content_Form::term( $in, 'category_id', 'sm_product_cat', $errors, false );
		$price               = Content_Form::price( $in, 'price', $errors );
		$promo               = Content_Form::price( $in, 'promo_price', $errors );
		if ( $promo && ! $price ) {
			$errors['promo_price'] = sm_t( 'Indiquez aussi le prix normal.', 'Enter the regular price too.' );
		} elseif ( $promo && (int) $promo >= (int) $price ) {
			$errors['promo_price'] = sm_t( 'Le prix promotionnel doit être inférieur au prix normal.', 'The promotional price must be lower than the regular price.' );
		}
		$availability = in_array( $in['availability'] ?? '', array( 'in_stock', 'limited', 'on_order', 'out', '' ), true ) ? (string) ( $in['availability'] ?? '' ) : '';
		if ( $errors ) {
			throw new Validation_Error( $errors );
		}
		$visible = ! empty( $in['published'] );
		$status  = $visible ? ( Settings::get( 'tenant_products_need_review' ) ? 'pending' : 'publish' ) : 'draft';
		if ( $id && 'sm_rejected' === get_post_status( $id ) && $visible ) {
			$status = 'pending';
		}
		$post += array(
			'post_type'   => self::TYPE,
			'post_status' => $status,
			'menu_order'  => empty( $in['featured'] ) ? 10 : 0,
		);
		if ( $id ) {
			$post['ID'] = $id;
			wp_update_post( $post );
		} else {
			$post['post_name'] = sanitize_title( $post['post_title'] ) . '-' . wp_generate_password( 4, false, false );
			$id                = (int) wp_insert_post( $post );
		}
		$meta += array(
			'_sm_store_id'     => $store_id,
			'_sm_price'        => $price,
			'_sm_promo_price'  => $promo,
			'_sm_availability' => $availability,
			'_sm_kind'         => 'service' === ( $in['kind'] ?? '' ) ? 'service' : 'product',
			'_sm_featured'     => empty( $in['featured'] ) ? 0 : 1,
		);
		foreach ( $meta as $k => $v ) {
			update_post_meta( $id, $k, $v );
		}
		wp_set_object_terms( $id, $cat ? array( $cat ) : array(), 'sm_product_cat' );
		$image = Uploads::handle( 'image', $store_id, 'product' );
		if ( $image ) {
			set_post_thumbnail( $id, $image );
		}
		Activity_Log::add( 'product.saved', 'product', $id, $store_id );
		return $id;
	}

	public static function tenant_delete( int $id ): void {
		$post = Tenancy::owned_post( $id, self::TYPE, 'sm_tenant_products' );
		wp_trash_post( $post->ID );
		Activity_Log::add( 'product.deleted', 'product', $id, Tenancy::store_of( $post ) );
	}

	/* ------------------------------------------------------------------ Mall */

	public static function admin_list(): array {
		Stores::require_cap( 'sm_review_content' );
		return get_posts(
			array(
				'post_type'      => self::TYPE,
				'post_status'    => array( 'publish', 'pending', 'sm_rejected' ),
				'posts_per_page' => 500,
				'orderby'        => 'modified',
			)
		);
	}

	/** Mall moderation: publish | hide. */
	public static function moderate( int $id, string $action, string $note = '' ): void {
		Stores::require_cap( 'sm_review_content' );
		if ( self::TYPE !== get_post_type( $id ) ) {
			throw new Access_Denied();
		}
		$status = 'publish' === $action ? 'publish' : 'sm_rejected';
		wp_update_post( array( 'ID' => $id, 'post_status' => $status ) );
		update_post_meta( $id, '_sm_review_note', sanitize_textarea_field( $note ) );
		$store_id = Tenancy::store_of( $id );
		Activity_Log::add( 'product.moderated', 'product', $id, $store_id, array( 'action' => $action ) );
		if ( 'hide' === $action && $store_id ) {
			Notifications::to_store(
				$store_id,
				array(
					'type'     => 'product.hidden',
					'title_fr' => sprintf( 'Votre produit « %s » a été masqué par le mall', get_the_title( $id ) ),
					'title_en' => sprintf( 'Your product "%s" was hidden by the mall', get_the_title( $id ) ),
					'body_fr'  => $note,
					'body_en'  => $note,
					'link'     => home_url( '/tenant-portal/products/' . $id . '/' ),
				)
			);
		}
	}
}
