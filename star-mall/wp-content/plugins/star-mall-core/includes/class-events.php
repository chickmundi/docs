<?php
/**
 * Events: mall-wide events (created and published by mall staff) and tenant
 * events (proposed by stores, published after approval).
 *
 *   tenant: draft ─▶ pending ─▶ publish | sm_changes | sm_rejected
 *   mall:   draft ─▶ publish
 *   publish ─(ended)─▶ shown as "past" automatically; mall may archive.
 */

namespace StarMall;

defined( 'ABSPATH' ) || exit;

final class Events {

	public const TYPE = Post_Types::EVENT;

	public static function init(): void {
		add_action( 'pre_get_posts', array( __CLASS__, 'filter_archive' ) );
	}

	/* ---------------------------------------------------------------- Public */

	/**
	 * @param string $when upcoming (default: not yet ended) | ongoing | past
	 * @param string $kind '' | mall | store
	 */
	public static function query( string $when = 'upcoming', string $kind = '', int $limit = -1, array $extra = array() ): array {
		$now  = time();
		$meta = array( 'relation' => 'AND' );
		if ( 'past' === $when ) {
			$meta['end'] = array( 'key' => '_sm_end', 'value' => $now, 'compare' => '<', 'type' => 'NUMERIC' );
		} elseif ( 'ongoing' === $when ) {
			$meta[]      = array( 'key' => '_sm_start', 'value' => $now, 'compare' => '<=', 'type' => 'NUMERIC' );
			$meta['end'] = array( 'key' => '_sm_end', 'value' => $now, 'compare' => '>=', 'type' => 'NUMERIC' );
		} else {
			$meta['end'] = array( 'key' => '_sm_end', 'value' => $now, 'compare' => '>=', 'type' => 'NUMERIC' );
		}
		$meta['start'] = array( 'key' => '_sm_start', 'compare' => 'EXISTS', 'type' => 'NUMERIC' );
		if ( 'mall' === $kind ) {
			$meta[] = array( 'key' => '_sm_store_id', 'value' => 0 );
		} elseif ( 'store' === $kind ) {
			$meta[] = array( 'key' => '_sm_store_id', 'value' => 0, 'compare' => '>', 'type' => 'NUMERIC' );
		}
		if ( ! empty( $extra['store_id'] ) ) {
			$meta[] = array( 'key' => '_sm_store_id', 'value' => (int) $extra['store_id'] );
		}
		if ( ! empty( $extra['featured'] ) ) {
			$meta[] = array( 'key' => '_sm_featured', 'value' => '1' );
		}
		$statuses = 'past' === $when ? array( 'publish', 'sm_archived' ) : array( 'publish' );
		$posts    = get_posts(
			array(
				'post_type'      => self::TYPE,
				'post_status'    => $statuses,
				'posts_per_page' => $limit,
				'meta_query'     => $meta, // phpcs:ignore
				'orderby'        => array( 'start' => 'past' === $when ? 'DESC' : 'ASC' ),
				'no_found_rows'  => true,
				'tax_query'      => ! empty( $extra['category'] ) ? array( array( 'taxonomy' => 'sm_event_cat', 'field' => 'slug', 'terms' => sanitize_title( $extra['category'] ) ) ) : array(), // phpcs:ignore
			)
		);
		return array_values( array_filter( $posts, array( Promotions::class, 'store_is_active' ) ) );
	}

	public static function filter_archive( \WP_Query $q ): void {
		if ( is_admin() || ! $q->is_main_query() || ! $q->is_post_type_archive( self::TYPE ) ) {
			return;
		}
		// The archive template renders its own filtered lists.
		$q->set( 'posts_per_page', 1 );
	}

	public static function phase( $post ): string {
		$now   = time();
		$start = (int) get_post_meta( $post->ID ?? $post, '_sm_start', true );
		$end   = (int) get_post_meta( $post->ID ?? $post, '_sm_end', true );
		if ( $end < $now ) {
			return 'past';
		}
		return $start <= $now ? 'ongoing' : 'upcoming';
	}

	public static function card( $post ): array {
		$post     = get_post( $post );
		$store_id = (int) get_post_meta( $post->ID, '_sm_store_id', true );
		$cat      = get_the_terms( $post, 'sm_event_cat' );
		return array(
			'id'        => $post->ID,
			'title'     => sm_field( $post, 'title' ),
			'excerpt'   => wp_strip_all_tags( sm_field( $post, 'excerpt' ) ),
			'url'       => get_permalink( $post ),
			'image'     => sm_img_url( get_post_thumbnail_id( $post ), 'large' ),
			'start'     => (int) get_post_meta( $post->ID, '_sm_start', true ),
			'end'       => (int) get_post_meta( $post->ID, '_sm_end', true ),
			'phase'     => self::phase( $post ),
			'category'  => $cat && ! is_wp_error( $cat ) ? sm_term_name( $cat[0] ) : '',
			'organizer' => $store_id ? sm_field( $store_id, 'title' ) : Settings::get( 'mall_name' ),
			'store_url' => $store_id ? get_permalink( $store_id ) : '',
			'location'  => sm_field( $post, 'location' ),
		);
	}

	/* ---------------------------------------------------------------- Tenant */

	public static function tenant_list(): array {
		$store_id = Tenancy::current_store_id( 'sm_tenant_events' );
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

	public static function tenant_save( array $in, int $id = 0, bool $submit = false ): int {
		$store_id = Tenancy::current_store_id( 'sm_tenant_events' );
		if ( $id ) {
			$post = Tenancy::owned_post( $id, self::TYPE, 'sm_tenant_events' );
			if ( 'sm_archived' === $post->post_status ) {
				throw new Access_Denied();
			}
		}
		$errors = array();
		$data   = self::validate( $in, $errors );
		if ( $errors ) {
			throw new Validation_Error( $errors );
		}
		$id    = self::persist( $data, $id, $submit ? 'pending' : 'draft', $store_id );
		$image = Uploads::handle( 'image', $store_id, 'event' );
		if ( $image ) {
			set_post_thumbnail( $id, $image );
		}
		Activity_Log::add( $submit ? 'event.submitted' : 'event.saved', 'event', $id, $store_id );
		if ( $submit ) {
			Notifications::to_mall(
				array(
					'type'     => 'event.submitted',
					'title_fr' => sprintf( '%s propose un événement : %s', get_the_title( $store_id ), $data['post']['post_title'] ),
					'title_en' => sprintf( '%s proposed an event: %s', get_the_title( $store_id ), $data['post']['post_title'] ),
					'link'     => home_url( '/mall-management/events/' . $id . '/' ),
				)
			);
		}
		return $id;
	}

	/* ------------------------------------------------------------------ Mall */

	public static function admin_list(): array {
		Stores::require_cap( 'sm_review_content' );
		return get_posts(
			array(
				'post_type'      => self::TYPE,
				'post_status'    => array( 'pending', 'draft', 'publish', 'sm_changes', 'sm_rejected', 'sm_archived' ),
				'posts_per_page' => 300,
				'meta_key'       => '_sm_start', // phpcs:ignore
				'orderby'        => 'meta_value_num',
				'order'          => 'DESC',
			)
		);
	}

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
		$data   = self::validate( $in, $errors );
		if ( $errors ) {
			throw new Validation_Error( $errors );
		}
		$status = $publish ? 'publish' : ( $id ? get_post_status( $id ) : 'draft' );
		$id     = self::persist( $data, $id, $status, $store_id );
		$image  = Uploads::handle( 'image', $store_id, 'event' );
		if ( $image ) {
			set_post_thumbnail( $id, $image );
		}
		$gallery = Uploads::handle_multiple( 'gallery', $store_id, 12 );
		if ( $gallery ) {
			$current = (array) get_post_meta( $id, '_sm_gallery', true );
			update_post_meta( $id, '_sm_gallery', array_values( array_filter( array_merge( $current, $gallery ) ) ) );
		}
		update_post_meta( $id, '_sm_featured', empty( $in['featured'] ) ? 0 : 1 );
		Activity_Log::add( $publish ? 'event.approved' : 'event.saved', 'event', $id, $store_id );
		return $id;
	}

	public static function review( int $id, string $decision, string $note = '' ): void {
		Stores::require_cap( 'sm_review_content' );
		$post = get_post( $id );
		if ( ! $post || self::TYPE !== $post->post_type || ! in_array( $post->post_status, array( 'pending', 'sm_changes', 'sm_rejected' ), true ) ) {
			throw new Access_Denied( sm_t( "Cet événement n'est pas en attente de validation.", 'This event is not awaiting review.' ) );
		}
		$note = sanitize_textarea_field( $note );
		if ( in_array( $decision, array( 'changes', 'reject' ), true ) && '' === $note ) {
			throw new Validation_Error( array( 'note' => sm_t( 'Expliquez votre décision à la boutique.', 'Explain your decision to the store.' ) ) );
		}
		$map = array(
			'approve' => array( 'publish', 'event.approved', 'Votre événement « %s » est publié', 'Your event "%s" is published' ),
			'changes' => array( 'sm_changes', 'event.rejected', 'Modifications demandées pour « %s »', 'Changes requested for "%s"' ),
			'reject'  => array( 'sm_rejected', 'event.rejected', "Votre événement « %s » n'a pas été retenu", 'Your event "%s" was not approved' ),
		);
		if ( ! isset( $map[ $decision ] ) ) {
			throw new Access_Denied();
		}
		list( $status, $action, $fr, $en ) = $map[ $decision ];
		if ( 'approve' === $decision && (int) get_post_meta( $id, '_sm_end', true ) < time() ) {
			throw new Validation_Error( array( 'note' => sm_t( "L'événement est déjà terminé.", 'The event has already ended.' ) ) );
		}
		wp_update_post( array( 'ID' => $id, 'post_status' => $status ) );
		update_post_meta( $id, '_sm_review_note', $note );
		$store_id = Tenancy::store_of( $post );
		Activity_Log::add( $action, 'event', $id, $store_id, array( 'decision' => $decision ) );
		if ( $store_id ) {
			Notifications::to_store(
				$store_id,
				array(
					'type'     => 'event.' . $decision,
					'title_fr' => sprintf( $fr, $post->post_title ),
					'title_en' => sprintf( $en, $post->post_title ),
					'body_fr'  => $note,
					'body_en'  => $note,
					'link'     => home_url( '/tenant-portal/events/' . $id . '/' ),
				)
			);
		}
	}

	public static function archive( int $id ): void {
		Stores::require_cap( 'sm_manage_campaigns' );
		if ( self::TYPE !== get_post_type( $id ) ) {
			throw new Access_Denied();
		}
		wp_update_post( array( 'ID' => $id, 'post_status' => 'sm_archived' ) );
		Activity_Log::add( 'event.archived', 'event', $id, Tenancy::store_of( $id ) );
	}

	/** Pending proposals for events that have already ended are closed automatically. */
	public static function run_schedule(): void {
		$stale = get_posts(
			array(
				'post_type'      => self::TYPE,
				'post_status'    => array( 'pending', 'sm_changes' ),
				'posts_per_page' => -1,
				'meta_query'     => array( array( 'key' => '_sm_end', 'value' => time(), 'compare' => '<', 'type' => 'NUMERIC' ) ), // phpcs:ignore
			)
		);
		foreach ( $stale as $p ) {
			wp_update_post( array( 'ID' => $p->ID, 'post_status' => 'sm_archived' ) );
			Activity_Log::add( 'event.archived', 'event', $p->ID, Tenancy::store_of( $p ), array( 'reason' => 'ended before review' ) );
		}
	}

	private static function validate( array $in, array &$errors ): array {
		list( $post, $meta ) = Content_Form::base( $in, $errors );
		list( $start, $end ) = Content_Form::period( $in, $errors );
		$cat                 = Content_Form::term( $in, 'category_id', 'sm_event_cat', $errors );
		$meta               += array(
			'_sm_start'            => $start,
			'_sm_end'              => $end,
			'_sm_location'         => sanitize_text_field( $in['location'] ?? '' ),
			'_sm_location_en'      => sanitize_text_field( $in['location_en'] ?? '' ),
			'_sm_registration_url' => Content_Form::url( $in, 'registration_url', $errors ),
			'_sm_registration'     => empty( $in['registration'] ) ? 0 : 1,
		);
		return array( 'post' => $post, 'meta' => $meta, 'cat' => $cat );
	}

	private static function persist( array $data, int $id, string $status, int $store_id ): int {
		$post = $data['post'] + array( 'post_type' => self::TYPE, 'post_status' => $status );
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
		if ( $data['cat'] ) {
			wp_set_object_terms( $id, array( $data['cat'] ), 'sm_event_cat' );
		}
		return $id;
	}
}
