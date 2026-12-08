<?php
/**
 * Promotions workflow.
 *
 *   draft ──submit──▶ pending ──approve──▶ sm_approved (start in future) ──cron──▶ publish
 *                        │  └──approve (already started)─────────────────────────▶ publish
 *                        ├──request changes──▶ sm_changes ──edit+submit──▶ pending
 *                        └──reject──▶ sm_rejected
 *   publish ──end date passes (cron + query guard)──▶ sm_expired
 *   any approved/live/expired ──mall──▶ sm_archived
 *
 * Tenants can never approve: approval requires `sm_review_content`, which
 * tenant roles do not have. A tenant edit of an approved offer sends it back
 * to review.
 */

namespace StarMall;

defined( 'ABSPATH' ) || exit;

final class Promotions {

	public const TYPE = Post_Types::PROMOTION;

	public static function init(): void {
		// Public archive (/offers/) only lists live offers.
		add_action( 'pre_get_posts', array( __CLASS__, 'filter_archive' ) );
	}

	/* ---------------------------------------------------------------- Public */

	/** Live offers: approved, started, not ended, from an active store (or mall-wide). */
	public static function active( array $args = array() ): array {
		$now = time();
		$q   = array(
			'post_type'      => self::TYPE,
			'post_status'    => 'publish',
			'posts_per_page' => isset( $args['limit'] ) ? (int) $args['limit'] : -1,
			'meta_query'     => array( // phpcs:ignore
				'relation' => 'AND',
				'start'    => array( 'key' => '_sm_start', 'value' => $now, 'compare' => '<=', 'type' => 'NUMERIC' ),
				'end'      => array( 'key' => '_sm_end', 'value' => $now, 'compare' => '>=', 'type' => 'NUMERIC' ),
			),
			'orderby'        => array( 'end' => 'ASC' ),
			'no_found_rows'  => true,
		);
		if ( ! empty( $args['store_id'] ) ) {
			$q['meta_query'][] = array( 'key' => '_sm_store_id', 'value' => (int) $args['store_id'] );
		}
		if ( ! empty( $args['type'] ) ) {
			$q['tax_query'] = array( array( 'taxonomy' => 'sm_promo_type', 'field' => 'slug', 'terms' => sanitize_title( $args['type'] ) ) ); // phpcs:ignore
		}
		if ( ! empty( $args['featured'] ) ) {
			$q['meta_query'][] = array( 'key' => '_sm_featured', 'value' => '1' );
		}
		$posts = array_values( array_filter( get_posts( $q ), array( __CLASS__, 'store_is_active' ) ) );
		return $posts;
	}

	/** Recently ended offers for the public archive section. */
	public static function archived( int $limit = 12 ): array {
		return get_posts(
			array(
				'post_type'      => self::TYPE,
				'post_status'    => array( 'sm_expired', 'sm_archived' ),
				'posts_per_page' => $limit,
				'meta_key'       => '_sm_end', // phpcs:ignore
				'orderby'        => 'meta_value_num',
				'order'          => 'DESC',
				'meta_query'     => array( array( 'key' => '_sm_store_id', 'compare' => 'EXISTS' ) ), // phpcs:ignore
			)
		);
	}

	public static function is_live( $post ): bool {
		$post = get_post( $post );
		if ( ! $post || self::TYPE !== $post->post_type || 'publish' !== $post->post_status ) {
			return false;
		}
		$now = time();
		return (int) get_post_meta( $post->ID, '_sm_start', true ) <= $now
			&& (int) get_post_meta( $post->ID, '_sm_end', true ) >= $now
			&& self::store_is_active( $post );
	}

	public static function store_is_active( $post ): bool {
		$store_id = (int) get_post_meta( $post->ID, '_sm_store_id', true );
		return 0 === $store_id || 'publish' === get_post_status( $store_id );
	}

	public static function filter_archive( \WP_Query $q ): void {
		if ( is_admin() || ! $q->is_main_query() ) {
			return;
		}
		if ( $q->is_post_type_archive( self::TYPE ) || $q->is_tax( 'sm_promo_type' ) ) {
			$now = time();
			$q->set( 'post_status', 'publish' );
			$q->set(
				'meta_query',
				array(
					array( 'key' => '_sm_start', 'value' => $now, 'compare' => '<=', 'type' => 'NUMERIC' ),
					array( 'key' => '_sm_end', 'value' => $now, 'compare' => '>=', 'type' => 'NUMERIC' ),
				)
			);
			$q->set( 'posts_per_page', 24 );
		}
	}

	/** Public data for cards and the REST API. */
	public static function card( $post ): array {
		$post     = get_post( $post );
		$store_id = (int) get_post_meta( $post->ID, '_sm_store_id', true );
		$type     = get_the_terms( $post, 'sm_promo_type' );
		return array(
			'id'        => $post->ID,
			'slug'      => $post->post_name,
			'title'     => sm_field( $post, 'title' ),
			'excerpt'   => wp_strip_all_tags( sm_field( $post, 'excerpt' ) ),
			'url'       => get_permalink( $post ),
			'image'     => sm_img_url( get_post_thumbnail_id( $post ), 'large' ),
			'highlight' => sm_field( $post, 'highlight' ),
			'type'      => $type && ! is_wp_error( $type ) ? sm_term_name( $type[0] ) : '',
			'start'     => (int) get_post_meta( $post->ID, '_sm_start', true ),
			'end'       => (int) get_post_meta( $post->ID, '_sm_end', true ),
			'store'     => $store_id ? array(
				'id'   => $store_id,
				'name' => sm_field( $store_id, 'title' ),
				'url'  => get_permalink( $store_id ),
				'logo' => sm_img_url( (int) get_post_meta( $store_id, '_sm_logo_id', true ), 'thumbnail' ),
			) : null,
		);
	}

	/* ---------------------------------------------------------------- Tenant */

	public static function tenant_list(): array {
		$store_id = Tenancy::current_store_id( 'sm_tenant_promotions' );
		return get_posts(
			array(
				'post_type'      => self::TYPE,
				'post_status'    => 'any',
				'posts_per_page' => 200,
				'meta_key'       => '_sm_store_id', // phpcs:ignore
				'meta_value'     => $store_id, // phpcs:ignore
				'orderby'        => 'modified',
			)
		);
	}

	/**
	 * Create or update a tenant promotion. `submit` sends it for approval,
	 * otherwise it is saved as a draft.
	 */
	public static function tenant_save( array $in, int $id = 0, bool $submit = false ): int {
		$store_id = Tenancy::current_store_id( 'sm_tenant_promotions' );
		if ( $id ) {
			$post = Tenancy::owned_post( $id, self::TYPE, 'sm_tenant_promotions' );
			if ( in_array( $post->post_status, array( 'sm_expired', 'sm_archived' ), true ) ) {
				throw new Access_Denied( sm_t( 'Une offre terminée ne peut plus être modifiée.', 'A finished offer can no longer be edited.' ) );
			}
		}
		$errors = array();
		$data   = self::validate( $in, $errors, $store_id, false );
		if ( $errors ) {
			throw new Validation_Error( $errors );
		}
		$status = $submit ? 'pending' : 'draft';
		$id     = self::persist( $data, $id, $status, $store_id );
		$image  = Uploads::handle( 'image', $store_id, 'promotion' );
		if ( $image ) {
			set_post_thumbnail( $id, $image );
		}
		Activity_Log::add( $submit ? 'promotion.submitted' : 'promotion.saved', 'promotion', $id, $store_id );
		if ( $submit ) {
			Notifications::to_mall(
				array(
					'type'     => 'promotion.submitted',
					'title_fr' => sprintf( '%s a soumis une promotion : %s', get_the_title( $store_id ), $data['post']['post_title'] ),
					'title_en' => sprintf( '%s submitted a promotion: %s', get_the_title( $store_id ), $data['post']['post_title'] ),
					'link'     => home_url( '/mall-management/promotions/' . $id . '/' ),
				)
			);
		}
		return $id;
	}

	/** Withdraw (back to draft) a pending or approved offer. */
	public static function tenant_withdraw( int $id ): void {
		$post = Tenancy::owned_post( $id, self::TYPE, 'sm_tenant_promotions' );
		if ( ! in_array( $post->post_status, array( 'pending', 'sm_approved', 'publish', 'sm_changes' ), true ) ) {
			throw new Access_Denied();
		}
		wp_update_post( array( 'ID' => $id, 'post_status' => 'draft' ) );
		Activity_Log::add( 'promotion.withdrawn', 'promotion', $id, Tenancy::store_of( $post ) );
	}

	/* ------------------------------------------------------------------ Mall */

	public static function admin_list( string $status = '' ): array {
		Stores::require_cap( 'sm_review_content' );
		return get_posts(
			array(
				'post_type'      => self::TYPE,
				'post_status'    => $status ? $status : array( 'pending', 'sm_changes', 'sm_approved', 'publish', 'sm_rejected', 'sm_expired', 'sm_archived', 'draft' ),
				'posts_per_page' => 300,
				'orderby'        => 'modified',
			)
		);
	}

	public static function counts(): array {
		$c = wp_count_posts( self::TYPE );
		return (array) $c;
	}

	/** Mall create/edit (mall-wide offers, or corrections on a tenant offer). */
	public static function admin_save( array $in, int $id = 0, bool $publish = false ): int {
		Stores::require_cap( 'sm_manage_campaigns' );
		$store_id = (int) ( $in['store_id'] ?? 0 );
		if ( $id ) {
			$post = get_post( $id );
			if ( ! $post || self::TYPE !== $post->post_type ) {
				throw new Access_Denied();
			}
			$store_id = Tenancy::store_of( $post );
		} elseif ( $store_id && Post_Types::STORE !== get_post_type( $store_id ) ) {
			throw new Access_Denied();
		}
		$errors = array();
		$data   = self::validate( $in, $errors, $store_id, true );
		if ( $errors ) {
			throw new Validation_Error( $errors );
		}
		$status = $id ? get_post_status( $id ) : 'draft';
		if ( $publish ) {
			$status = self::approved_status( (int) $data['meta']['_sm_start'] );
		}
		$id    = self::persist( $data, $id, $status, $store_id );
		$image = Uploads::handle( 'image', $store_id, 'promotion' );
		if ( $image ) {
			set_post_thumbnail( $id, $image );
		}
		update_post_meta( $id, '_sm_featured', empty( $in['featured'] ) ? 0 : 1 );
		Activity_Log::add( $publish ? 'promotion.approved' : 'promotion.saved', 'promotion', $id, $store_id );
		return $id;
	}

	/** Review decision: approve | changes | reject. */
	public static function review( int $id, string $decision, string $note = '' ): void {
		Stores::require_cap( 'sm_review_content' );
		$post = get_post( $id );
		if ( ! $post || self::TYPE !== $post->post_type || ! in_array( $post->post_status, array( 'pending', 'sm_changes', 'sm_rejected', 'draft' ), true ) ) {
			throw new Access_Denied( sm_t( "Cette promotion n'est pas en attente de validation.", 'This promotion is not awaiting review.' ) );
		}
		$note = sanitize_textarea_field( $note );
		if ( in_array( $decision, array( 'changes', 'reject' ), true ) && '' === $note ) {
			throw new Validation_Error( array( 'note' => sm_t( 'Expliquez votre décision à la boutique.', 'Explain your decision to the store.' ) ) );
		}
		$store_id = Tenancy::store_of( $post );
		switch ( $decision ) {
			case 'approve':
				$end = (int) get_post_meta( $id, '_sm_end', true );
				if ( $end < time() ) {
					throw new Validation_Error( array( 'note' => sm_t( 'La date de fin est passée : demandez une correction.', 'The end date has passed: request a correction.' ) ) );
				}
				$status = self::approved_status( (int) get_post_meta( $id, '_sm_start', true ) );
				$action = 'promotion.approved';
				$fr     = 'Votre promotion « %s » a été approuvée';
				$en     = 'Your promotion "%s" was approved';
				break;
			case 'changes':
				$status = 'sm_changes';
				$action = 'promotion.changes';
				$fr     = 'Modifications demandées pour « %s »';
				$en     = 'Changes requested for "%s"';
				break;
			case 'reject':
				$status = 'sm_rejected';
				$action = 'promotion.rejected';
				$fr     = "Votre promotion « %s » n'a pas été retenue";
				$en     = 'Your promotion "%s" was not approved';
				break;
			default:
				throw new Access_Denied();
		}
		wp_update_post( array( 'ID' => $id, 'post_status' => $status ) );
		update_post_meta( $id, '_sm_review_note', $note );
		update_post_meta( $id, '_sm_reviewed_by', get_current_user_id() );
		update_post_meta( $id, '_sm_reviewed_at', time() );
		Activity_Log::add( $action, 'promotion', $id, $store_id, $note ? array( 'note' => $note ) : array() );
		if ( $store_id ) {
			Notifications::to_store(
				$store_id,
				array(
					'type'     => $action,
					'title_fr' => sprintf( $fr, $post->post_title ),
					'title_en' => sprintf( $en, $post->post_title ),
					'body_fr'  => $note,
					'body_en'  => $note,
					'link'     => home_url( '/tenant-portal/promotions/' . $id . '/' ),
				)
			);
		}
	}

	public static function archive( int $id ): void {
		Stores::require_cap( 'sm_manage_campaigns' );
		$post = get_post( $id );
		if ( ! $post || self::TYPE !== $post->post_type ) {
			throw new Access_Denied();
		}
		wp_update_post( array( 'ID' => $id, 'post_status' => 'sm_archived' ) );
		Activity_Log::add( 'promotion.archived', 'promotion', $id, Tenancy::store_of( $post ) );
	}

	public static function set_featured( int $id, bool $featured ): void {
		Stores::require_cap( 'sm_manage_campaigns' );
		if ( self::TYPE !== get_post_type( $id ) ) {
			throw new Access_Denied();
		}
		update_post_meta( $id, '_sm_featured', $featured ? 1 : 0 );
	}

	/* -------------------------------------------------------------- Schedule */

	/** Publish approved offers whose start has come; expire ended ones. */
	public static function run_schedule(): void {
		$now = time();
		$due = get_posts(
			array(
				'post_type'      => self::TYPE,
				'post_status'    => 'sm_approved',
				'posts_per_page' => -1,
				'meta_query'     => array( array( 'key' => '_sm_start', 'value' => $now, 'compare' => '<=', 'type' => 'NUMERIC' ) ), // phpcs:ignore
			)
		);
		foreach ( $due as $p ) {
			wp_update_post( array( 'ID' => $p->ID, 'post_status' => 'publish' ) );
			Activity_Log::add( 'promotion.published', 'promotion', $p->ID, Tenancy::store_of( $p ) );
		}
		$ended = get_posts(
			array(
				'post_type'      => self::TYPE,
				'post_status'    => array( 'publish', 'sm_approved', 'pending', 'sm_changes' ),
				'posts_per_page' => -1,
				'meta_query'     => array( array( 'key' => '_sm_end', 'value' => $now, 'compare' => '<', 'type' => 'NUMERIC' ) ), // phpcs:ignore
			)
		);
		foreach ( $ended as $p ) {
			wp_update_post( array( 'ID' => $p->ID, 'post_status' => 'sm_expired' ) );
			Activity_Log::add( 'promotion.expired', 'promotion', $p->ID, Tenancy::store_of( $p ) );
		}
	}

	/** Warn stores N days before a live offer ends (once per offer). */
	public static function send_expiry_warnings(): void {
		$days = max( 1, (int) Settings::get( 'expiry_warning_days', 3 ) );
		$soon = get_posts(
			array(
				'post_type'      => self::TYPE,
				'post_status'    => array( 'publish', 'sm_approved' ),
				'posts_per_page' => -1,
				'meta_query'     => array( // phpcs:ignore
					array( 'key' => '_sm_end', 'value' => array( time(), time() + $days * DAY_IN_SECONDS ), 'compare' => 'BETWEEN', 'type' => 'NUMERIC' ),
					array( 'key' => '_sm_expiry_warned', 'compare' => 'NOT EXISTS' ),
				),
			)
		);
		foreach ( $soon as $p ) {
			$store_id = Tenancy::store_of( $p );
			update_post_meta( $p->ID, '_sm_expiry_warned', 1 );
			if ( ! $store_id ) {
				continue;
			}
			$end = (int) get_post_meta( $p->ID, '_sm_end', true );
			I18n::set( 'fr' );
			$fr_date = sm_date( $end, 'd M Y à H:i' );
			I18n::set( 'en' );
			$en_date = sm_date( $end, 'd M Y, H:i' );
			I18n::set( 'fr' );
			Notifications::to_store(
				$store_id,
				array(
					'type'     => 'promotion.expiring',
					'title_fr' => sprintf( 'Votre promotion « %s » se termine bientôt', $p->post_title ),
					'title_en' => sprintf( 'Your promotion "%s" ends soon', $p->post_title ),
					'body_fr'  => 'Fin prévue le ' . $fr_date . '.',
					'body_en'  => 'Ends on ' . $en_date . '.',
					'link'     => home_url( '/tenant-portal/promotions/' . $p->ID . '/' ),
				)
			);
		}
	}

	/* --------------------------------------------------------------- Helpers */

	private static function approved_status( int $start ): string {
		return $start > time() ? 'sm_approved' : 'publish';
	}

	private static function validate( array $in, array &$errors, int $store_id, bool $mall ): array {
		list( $post, $meta ) = Content_Form::base( $in, $errors );
		if ( '' === trim( $post['post_excerpt'] ) ) {
			$errors['excerpt'] = sm_t( 'Décrivez brièvement l\'offre.', 'Briefly describe the offer.' );
		}
		list( $start, $end ) = Content_Form::period( $in, $errors );
		$type                = Content_Form::term( $in, 'type_id', 'sm_promo_type', $errors );
		$meta               += array(
			'_sm_start'        => $start,
			'_sm_end'          => $end,
			'_sm_highlight'    => sanitize_text_field( mb_substr( (string) ( $in['highlight'] ?? '' ), 0, 24 ) ),
			'_sm_highlight_en' => sanitize_text_field( mb_substr( (string) ( $in['highlight_en'] ?? '' ), 0, 24 ) ),
			'_sm_terms'        => sanitize_textarea_field( $in['terms'] ?? '' ),
			'_sm_terms_en'     => sanitize_textarea_field( $in['terms_en'] ?? '' ),
			'_sm_cta_label'    => sanitize_text_field( $in['cta_label'] ?? '' ),
			'_sm_cta_label_en' => sanitize_text_field( $in['cta_label_en'] ?? '' ),
			'_sm_cta_url'      => Content_Form::url( $in, 'cta_url', $errors ),
		);
		// Linked products must belong to the same store.
		$products = array_map( 'intval', (array) ( $in['product_ids'] ?? array() ) );
		$products = array_values(
			array_filter(
				$products,
				static fn( $pid ) => Post_Types::PRODUCT === get_post_type( $pid ) && (int) get_post_meta( $pid, '_sm_store_id', true ) === $store_id
			)
		);
		$meta['_sm_product_ids'] = $products;
		return array(
			'post' => $post,
			'meta' => $meta,
			'type' => $type,
		);
	}

	private static function persist( array $data, int $id, string $status, int $store_id ): int {
		$post = $data['post'] + array(
			'post_type'   => self::TYPE,
			'post_status' => $status,
		);
		if ( $id ) {
			$post['ID'] = $id;
			wp_update_post( $post );
		} else {
			$post['post_name'] = sanitize_title( $post['post_title'] ) . '-' . wp_generate_password( 4, false, false );
			$id                = (int) wp_insert_post( $post );
		}
		foreach ( $data['meta'] as $k => $v ) {
			update_post_meta( $id, $k, $v );
		}
		update_post_meta( $id, '_sm_store_id', $store_id );
		delete_post_meta( $id, '_sm_expiry_warned' );
		if ( $data['type'] ) {
			wp_set_object_terms( $id, array( $data['type'] ), 'sm_promo_type' );
		}
		return $id;
	}
}
