<?php
/**
 * Stores: public queries, tenant self-service profile edits (with mall
 * approval for sensitive fields) and mall administration.
 */

namespace StarMall;

defined( 'ABSPATH' ) || exit;

final class Stores {

	/** Fields a tenant changes freely. */
	public const OPEN_FIELDS = array( 'excerpt', 'excerpt_en', 'content', 'content_en', 'phone', 'whatsapp', 'email', 'website', 'instagram', 'facebook', 'tiktok', 'hours_fr', 'hours_en', 'services_fr', 'services_en', 'payment_fr', 'payment_en' );

	/** Fields that need mall approval when changed by a tenant. */
	public const SENSITIVE_FIELDS = array( 'name', 'location' );

	/* ---------------------------------------------------------------- Public */

	/** Active stores, with optional search / category / brand / letter filters. */
	public static function query_public( array $args = array() ): array {
		$q = array(
			'post_type'      => Post_Types::STORE,
			'post_status'    => 'publish',
			'posts_per_page' => isset( $args['limit'] ) ? (int) $args['limit'] : -1,
			'orderby'        => 'title',
			'order'          => 'ASC',
			'no_found_rows'  => true,
		);
		if ( ! empty( $args['search'] ) ) {
			$q['s'] = sanitize_text_field( $args['search'] );
		}
		$tax = array();
		if ( ! empty( $args['category'] ) ) {
			$tax[] = array(
				'taxonomy' => 'sm_store_cat',
				'field'    => 'slug',
				'terms'    => sanitize_title( $args['category'] ),
			);
		}
		if ( ! empty( $args['brand'] ) ) {
			$tax[] = array(
				'taxonomy' => 'sm_brand',
				'field'    => 'slug',
				'terms'    => sanitize_title( $args['brand'] ),
			);
		}
		if ( $tax ) {
			$q['tax_query'] = $tax; // phpcs:ignore
		}
		if ( ! empty( $args['featured'] ) ) {
			$q['meta_key']   = '_sm_featured_order'; // phpcs:ignore
			$q['orderby']    = array( 'meta_value_num' => 'ASC', 'title' => 'ASC' );
			$q['meta_query'] = array( array( 'key' => '_sm_featured', 'value' => '1' ) ); // phpcs:ignore
		}
		$posts = get_posts( $q );
		if ( ! empty( $args['letter'] ) ) {
			$letter = strtoupper( (string) $args['letter'] );
			$posts  = array_values(
				array_filter(
					$posts,
					static function ( $p ) use ( $letter ) {
						$first = strtoupper( remove_accents( mb_substr( ltrim( $p->post_title, "'’ " ), 0, 1 ) ) );
						return '#' === $letter ? ! ctype_alpha( $first ) : $first === $letter;
					}
				)
			);
		}
		if ( ! empty( $args['search'] ) ) {
			// Also match category names (e.g. "électronique" finds LG).
			$term_hits = get_terms(
				array(
					'taxonomy'   => 'sm_store_cat',
					'hide_empty' => true,
					'search'     => sanitize_text_field( $args['search'] ),
				)
			);
			if ( $term_hits && ! is_wp_error( $term_hits ) ) {
				$ids   = wp_list_pluck( $posts, 'ID' );
				$extra = get_posts(
					array(
						'post_type'      => Post_Types::STORE,
						'post_status'    => 'publish',
						'posts_per_page' => -1,
						'tax_query'      => array( array( 'taxonomy' => 'sm_store_cat', 'terms' => wp_list_pluck( $term_hits, 'term_id' ) ) ), // phpcs:ignore
						'post__not_in'   => $ids ? $ids : array( 0 ),
					)
				);
				$posts = array_merge( $posts, $extra );
			}
		}
		return $posts;
	}

	/** Primary category term of a store. */
	public static function category( $store ): ?\WP_Term {
		$terms = get_the_terms( $store, 'sm_store_cat' );
		return $terms && ! is_wp_error( $terms ) ? $terms[0] : null;
	}

	/** Public, verified data for templates and the REST API. */
	public static function card( $store ): array {
		$store = get_post( $store );
		$cat   = self::category( $store );
		$logo  = (int) get_post_meta( $store->ID, '_sm_logo_id', true );
		return array(
			'id'          => $store->ID,
			'slug'        => $store->post_name,
			'name'        => sm_field( $store, 'title' ),
			'url'         => get_permalink( $store ),
			'category'    => $cat ? sm_term_name( $cat ) : '',
			'category_slug' => $cat ? $cat->slug : '',
			'excerpt'     => wp_strip_all_tags( sm_field( $store, 'excerpt' ) ),
			'logo'        => sm_img_url( $logo, 'medium' ),
			'cover'       => sm_img_url( get_post_thumbnail_id( $store ), 'large' ),
			'featured'    => (bool) get_post_meta( $store->ID, '_sm_featured', true ),
		);
	}

	public static function meta( int $store_id, string $key ): string {
		return (string) get_post_meta( $store_id, '_sm_' . $key, true );
	}

	public static function socials( int $store_id ): array {
		$out = array();
		foreach ( array( 'instagram', 'facebook', 'tiktok' ) as $k ) {
			$v = self::meta( $store_id, $k );
			if ( $v ) {
				$out[ $k ] = $v;
			}
		}
		return $out;
	}

	/** Completion score shown on the tenant dashboard. */
	public static function completion( int $store_id ): array {
		$checks = array(
			'logo'        => array( (bool) get_post_meta( $store_id, '_sm_logo_id', true ), sm_t( 'Logo', 'Logo' ) ),
			'cover'       => array( has_post_thumbnail( $store_id ), sm_t( 'Image de couverture', 'Cover image' ) ),
			'excerpt'     => array( '' !== trim( (string) get_post_field( 'post_excerpt', $store_id ) ), sm_t( 'Description courte', 'Short description' ) ),
			'content'     => array( '' !== trim( (string) get_post_field( 'post_content', $store_id ) ), sm_t( 'Description complète', 'Full description' ) ),
			'english'     => array( '' !== self::meta( $store_id, 'excerpt_en' ), sm_t( 'Description en anglais', 'English description' ) ),
			'contact'     => array( '' !== self::meta( $store_id, 'phone' ) || '' !== self::meta( $store_id, 'whatsapp' ), sm_t( 'Téléphone ou WhatsApp', 'Phone or WhatsApp' ) ),
			'hours'       => array( '' !== self::meta( $store_id, 'hours_fr' ), sm_t( "Horaires d'ouverture", 'Opening hours' ) ),
			'gallery'     => array( count( self::gallery( $store_id ) ) >= 2, sm_t( 'Galerie (2 photos minimum)', 'Gallery (at least 2 photos)' ) ),
		);
		$done   = count( array_filter( wp_list_pluck( $checks, 0 ) ) );
		return array(
			'percent' => (int) round( 100 * $done / count( $checks ) ),
			'missing' => array_values( wp_list_pluck( array_filter( $checks, static fn( $c ) => ! $c[0] ), 1 ) ),
		);
	}

	public static function gallery( int $store_id ): array {
		$ids = get_post_meta( $store_id, '_sm_gallery', true );
		return is_array( $ids ) ? array_values( array_filter( array_map( 'intval', $ids ), static fn( $id ) => 'attachment' === get_post_type( $id ) ) ) : array();
	}

	/* ---------------------------------------------------------------- Tenant */

	/**
	 * Tenant profile update. Open fields are saved immediately; a new name or
	 * in-mall location becomes a change request for the mall to approve.
	 *
	 * @return array Field keys sent for approval.
	 */
	public static function tenant_update_profile( array $in ): array {
		$store_id = Tenancy::current_store_id( 'sm_tenant_profile' );
		$errors   = array();
		$clean    = self::clean_contact_fields( $in, $errors );
		if ( $errors ) {
			throw new Validation_Error( $errors );
		}

		$logo  = Uploads::handle( 'logo', $store_id, 'logo' );
		$cover = Uploads::handle( 'cover', $store_id, 'cover' );

		wp_update_post(
			array(
				'ID'           => $store_id,
				'post_excerpt' => sanitize_textarea_field( $in['excerpt'] ?? '' ),
				'post_content' => wp_kses_post( $in['content'] ?? '' ),
			)
		);
		foreach ( $clean as $k => $v ) {
			update_post_meta( $store_id, '_sm_' . $k, $v );
		}
		update_post_meta( $store_id, '_sm_excerpt_en', sanitize_textarea_field( $in['excerpt_en'] ?? '' ) );
		update_post_meta( $store_id, '_sm_content_en', wp_kses_post( $in['content_en'] ?? '' ) );
		foreach ( array( 'hours_fr', 'hours_en', 'services_fr', 'services_en', 'payment_fr', 'payment_en' ) as $k ) {
			update_post_meta( $store_id, '_sm_' . $k, sanitize_textarea_field( $in[ $k ] ?? '' ) );
		}
		if ( $logo ) {
			update_post_meta( $store_id, '_sm_logo_id', $logo );
		}
		if ( $cover ) {
			set_post_thumbnail( $store_id, $cover );
		}

		$pending = array();
		$current = get_post( $store_id );
		$name    = sanitize_text_field( $in['name'] ?? '' );
		if ( '' !== $name && $name !== $current->post_title ) {
			self::request_change( $store_id, 'name', $current->post_title, $name );
			$pending[] = 'name';
		}
		$location = sanitize_text_field( $in['location'] ?? '' );
		if ( $location !== self::meta( $store_id, 'location' ) && '' !== $location ) {
			self::request_change( $store_id, 'location', self::meta( $store_id, 'location' ), $location );
			$pending[] = 'location';
		}

		Activity_Log::add( 'store.profile_updated', 'store', $store_id, $store_id );
		if ( $pending ) {
			Notifications::to_mall(
				array(
					'type'     => 'store.change_requested',
					'title_fr' => sprintf( '%s demande une modification de sa fiche', $current->post_title ),
					'title_en' => sprintf( '%s requested a profile change', $current->post_title ),
					'body_fr'  => 'Champs concernés : ' . implode( ', ', $pending ),
					'body_en'  => 'Fields: ' . implode( ', ', $pending ),
					'link'     => home_url( '/mall-management/changes/' ),
				)
			);
		}
		return $pending;
	}

	public static function tenant_add_gallery(): int {
		$store_id = Tenancy::current_store_id( 'sm_tenant_profile' );
		$ids      = Uploads::handle_multiple( 'gallery', $store_id, 10 );
		$gallery  = array_slice( array_merge( self::gallery( $store_id ), $ids ), 0, 24 );
		update_post_meta( $store_id, '_sm_gallery', $gallery );
		Activity_Log::add( 'store.profile_updated', 'store', $store_id, $store_id, array( 'gallery_added' => count( $ids ) ) );
		return count( $ids );
	}

	public static function tenant_remove_gallery( int $attachment_id ): void {
		$store_id = Tenancy::current_store_id( 'sm_tenant_profile' );
		$gallery  = array_values( array_diff( self::gallery( $store_id ), array( $attachment_id ) ) );
		update_post_meta( $store_id, '_sm_gallery', $gallery );
		if ( Uploads::owned_by_store( $attachment_id, $store_id ) ) {
			wp_delete_attachment( $attachment_id, true );
		}
	}

	private static function request_change( int $store_id, string $field, string $old, string $new ): void {
		global $wpdb;
		// Replace an older pending request for the same field.
		$wpdb->delete( sm_table( 'changes' ), array( 'store_id' => $store_id, 'field' => $field, 'status' => 'pending' ) );
		$wpdb->insert(
			sm_table( 'changes' ),
			array(
				'store_id'   => $store_id,
				'user_id'    => get_current_user_id(),
				'field'      => $field,
				'old_value'  => $old,
				'new_value'  => $new,
				'status'     => 'pending',
				'created_at' => current_time( 'mysql', true ),
			)
		);
		Activity_Log::add( 'store.change_requested', 'store', $store_id, $store_id, array( 'field' => $field ) );
	}

	public static function pending_changes( int $store_id = 0 ): array {
		global $wpdb;
		if ( $store_id ) {
			return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . sm_table( 'changes' ) . " WHERE store_id = %d AND status = 'pending' ORDER BY id DESC", $store_id ) ); // phpcs:ignore
		}
		return $wpdb->get_results( 'SELECT * FROM ' . sm_table( 'changes' ) . " WHERE status = 'pending' ORDER BY id ASC" ); // phpcs:ignore
	}

	public static function review_change( int $change_id, bool $approve, string $note = '' ): void {
		self::require_cap( 'sm_manage_tenants' );
		global $wpdb;
		$c = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . sm_table( 'changes' ) . ' WHERE id = %d', $change_id ) ); // phpcs:ignore
		if ( ! $c || 'pending' !== $c->status ) {
			throw new Access_Denied();
		}
		if ( $approve ) {
			if ( 'name' === $c->field ) {
				wp_update_post( array( 'ID' => $c->store_id, 'post_title' => $c->new_value ) );
			} elseif ( 'location' === $c->field ) {
				update_post_meta( $c->store_id, '_sm_location', $c->new_value );
				update_post_meta( $c->store_id, '_sm_location_verified', 1 );
			}
		}
		$wpdb->update(
			sm_table( 'changes' ),
			array(
				'status'      => $approve ? 'approved' : 'rejected',
				'note'        => sanitize_textarea_field( $note ),
				'reviewed_by' => get_current_user_id(),
				'reviewed_at' => current_time( 'mysql', true ),
			),
			array( 'id' => $change_id )
		);
		Activity_Log::add( $approve ? 'store.change_approved' : 'store.change_rejected', 'store', (int) $c->store_id, (int) $c->store_id, array( 'field' => $c->field ) );
		Notifications::to_store(
			(int) $c->store_id,
			array(
				'type'     => 'store.change_reviewed',
				'title_fr' => $approve ? 'Votre modification de fiche a été approuvée' : "Votre modification de fiche n'a pas été retenue",
				'title_en' => $approve ? 'Your profile change was approved' : 'Your profile change was not approved',
				'body_fr'  => ( 'name' === $c->field ? 'Nom : ' : 'Emplacement : ' ) . $c->new_value . ( $note ? "\n" . $note : '' ),
				'body_en'  => ( 'name' === $c->field ? 'Name: ' : 'Location: ' ) . $c->new_value . ( $note ? "\n" . $note : '' ),
				'link'     => home_url( '/tenant-portal/profile/' ),
			)
		);
	}

	/* ------------------------------------------------------------------ Mall */

	/** Create or update a store from the mall side (all fields, no approval). */
	public static function admin_save( array $in, int $store_id = 0 ): int {
		self::require_cap( 'sm_manage_tenants' );
		$errors = array();
		$name   = sanitize_text_field( $in['name'] ?? '' );
		if ( '' === $name ) {
			$errors['name'] = sm_t( 'Le nom est obligatoire.', 'Name is required.' );
		}
		$cat = (int) ( $in['category_id'] ?? 0 );
		if ( ! $cat || ! term_exists( $cat, 'sm_store_cat' ) ) {
			$errors['category_id'] = sm_t( 'Choisissez une catégorie.', 'Choose a category.' );
		}
		$clean = self::clean_contact_fields( $in, $errors );
		if ( $errors ) {
			throw new Validation_Error( $errors );
		}
		$data = array(
			'post_type'    => Post_Types::STORE,
			'post_title'   => $name,
			'post_excerpt' => sanitize_textarea_field( $in['excerpt'] ?? '' ),
			'post_content' => wp_kses_post( $in['content'] ?? '' ),
		);
		if ( $store_id ) {
			$existing = get_post( $store_id );
			if ( ! $existing || Post_Types::STORE !== $existing->post_type ) {
				throw new Access_Denied();
			}
			$data['ID'] = $store_id;
			wp_update_post( $data );
		} else {
			$data['post_status'] = 'publish';
			$slug                = sanitize_title( $in['slug'] ?? $name );
			$data['post_name']   = $slug;
			$store_id            = (int) wp_insert_post( $data );
			Activity_Log::add( 'store.created', 'store', $store_id, $store_id );
		}
		wp_set_object_terms( $store_id, array( $cat ), 'sm_store_cat' );
		$brands = array_filter( array_map( 'trim', explode( ',', sanitize_text_field( $in['brands'] ?? '' ) ) ) );
		wp_set_object_terms( $store_id, $brands, 'sm_brand' );
		foreach ( $clean as $k => $v ) {
			update_post_meta( $store_id, '_sm_' . $k, $v );
		}
		foreach ( array( 'title_en', 'excerpt_en', 'hours_fr', 'hours_en', 'services_fr', 'services_en', 'payment_fr', 'payment_en', 'location' ) as $k ) {
			update_post_meta( $store_id, '_sm_' . $k, sanitize_textarea_field( $in[ $k ] ?? '' ) );
		}
		update_post_meta( $store_id, '_sm_content_en', wp_kses_post( $in['content_en'] ?? '' ) );
		update_post_meta( $store_id, '_sm_location_verified', empty( $in['location_verified'] ) ? 0 : 1 );
		update_post_meta( $store_id, '_sm_payment_verified', empty( $in['payment_verified'] ) ? 0 : 1 );
		update_post_meta( $store_id, '_sm_catalogue', empty( $in['catalogue'] ) ? 0 : 1 );

		$logo  = Uploads::handle( 'logo', $store_id, 'logo' );
		$cover = Uploads::handle( 'cover', $store_id, 'cover' );
		if ( $logo ) {
			update_post_meta( $store_id, '_sm_logo_id', $logo );
		}
		if ( $cover ) {
			set_post_thumbnail( $store_id, $cover );
		}
		if ( ! empty( $in['remove_logo'] ) ) {
			delete_post_meta( $store_id, '_sm_logo_id' );
		}
		if ( ! empty( $in['remove_cover'] ) ) {
			delete_post_thumbnail( $store_id );
		}
		Activity_Log::add( 'store.updated', 'store', $store_id, $store_id );
		return $store_id;
	}

	public static function set_status( int $store_id, string $status ): void {
		self::require_cap( 'sm_manage_tenants' );
		$map = array( 'active' => 'publish', 'inactive' => 'draft', 'suspended' => 'sm_suspended' );
		if ( ! isset( $map[ $status ] ) || Post_Types::STORE !== get_post_type( $store_id ) ) {
			throw new Access_Denied();
		}
		wp_update_post( array( 'ID' => $store_id, 'post_status' => $map[ $status ] ) );
		// Suspending a store suspends its accounts; reactivating restores them.
		foreach ( Tenancy::store_users( $store_id ) as $u ) {
			if ( 'suspended' === $status ) {
				update_user_meta( $u->ID, 'sm_status', 'suspended' );
				\WP_Session_Tokens::get_instance( $u->ID )->destroy_all();
			} elseif ( 'active' === $status && 'suspended' === Tenancy::user_status( $u->ID ) ) {
				update_user_meta( $u->ID, 'sm_status', 'active' );
			}
		}
		Activity_Log::add( 'store.status', 'store', $store_id, $store_id, array( 'status' => $status ) );
	}

	public static function set_featured( array $ordered_ids ): void {
		self::require_cap( 'sm_manage_campaigns' );
		$ordered_ids = array_values( array_filter( array_map( 'intval', $ordered_ids ) ) );
		$all         = get_posts( array( 'post_type' => Post_Types::STORE, 'post_status' => 'any', 'posts_per_page' => -1, 'fields' => 'ids' ) );
		foreach ( $all as $id ) {
			$pos = array_search( $id, $ordered_ids, true );
			update_post_meta( $id, '_sm_featured', false !== $pos ? 1 : 0 );
			update_post_meta( $id, '_sm_featured_order', false !== $pos ? $pos : 99 );
		}
		Activity_Log::add( 'store.featured', 'store', 0, 0, array( 'ids' => $ordered_ids ) );
	}

	public static function delete( int $store_id ): void {
		self::require_cap( 'sm_manage_tenants' );
		if ( Post_Types::STORE !== get_post_type( $store_id ) ) {
			throw new Access_Denied();
		}
		$name = get_the_title( $store_id );
		foreach ( array( Post_Types::PRODUCT, Post_Types::PROMOTION, Post_Types::EVENT ) as $type ) {
			$ids = get_posts( array( 'post_type' => $type, 'post_status' => 'any', 'posts_per_page' => -1, 'fields' => 'ids', 'meta_key' => '_sm_store_id', 'meta_value' => $store_id ) ); // phpcs:ignore
			foreach ( $ids as $id ) {
				wp_trash_post( $id );
			}
		}
		foreach ( Tenancy::store_users( $store_id ) as $u ) {
			update_user_meta( $u->ID, 'sm_status', 'suspended' );
			delete_user_meta( $u->ID, 'sm_store_id' );
			\WP_Session_Tokens::get_instance( $u->ID )->destroy_all();
		}
		wp_trash_post( $store_id );
		Activity_Log::add( 'store.deleted', 'store', $store_id, $store_id, array( 'name' => $name ) );
	}

	/* --------------------------------------------------------------- Helpers */

	/** Validate and normalise contact fields shared by tenant and mall forms. */
	private static function clean_contact_fields( array $in, array &$errors ): array {
		$out = array();
		foreach ( array( 'phone', 'whatsapp' ) as $k ) {
			$raw = sanitize_text_field( $in[ $k ] ?? '' );
			$n   = sm_normalize_phone( $raw );
			if ( false === $n ) {
				$errors[ $k ] = sm_t( 'Numéro camerounais attendu, ex. +237 6 50 46 36 36.', 'Cameroon number expected, e.g. +237 6 50 46 36 36.' );
			} else {
				$out[ $k ] = $n;
			}
		}
		$email = sanitize_email( $in['email'] ?? '' );
		if ( '' !== trim( (string) ( $in['email'] ?? '' ) ) && ! is_email( $email ) ) {
			$errors['email'] = sm_t( 'Adresse e-mail invalide.', 'Invalid email address.' );
		}
		$out['email'] = $email;
		foreach ( array( 'website', 'instagram', 'facebook', 'tiktok' ) as $k ) {
			$raw = trim( (string) ( $in[ $k ] ?? '' ) );
			$url = esc_url_raw( $raw, array( 'https', 'http' ) );
			if ( '' !== $raw && '' === $url ) {
				$errors[ $k ] = sm_t( 'Lien invalide (https://…).', 'Invalid link (https://…).' );
			}
			$out[ $k ] = $url;
		}
		return $out;
	}

	public static function require_cap( string $cap ): void {
		if ( ! current_user_can( $cap ) ) {
			Activity_Log::add( 'security.denied', 'cap', 0, 0, array( 'cap' => $cap ) );
			throw new Access_Denied();
		}
	}
}
