<?php
/**
 * Content types, taxonomies and workflow statuses.
 *
 * The wp-admin screens for these types are limited to platform administrators;
 * mall staff and tenants work through /mall-management/ and /tenant-portal/,
 * which apply the approval workflow and tenant isolation.
 */

namespace StarMall;

defined( 'ABSPATH' ) || exit;

final class Post_Types {

	public const STORE     = 'sm_store';
	public const PRODUCT   = 'sm_product';
	public const PROMOTION = 'sm_promotion';
	public const EVENT     = 'sm_event';

	/** Workflow statuses (in addition to draft, pending and publish). */
	public const STATUSES = array(
		'sm_changes'   => array( 'Modifications demandées', 'Changes requested' ),
		'sm_rejected'  => array( 'Refusé', 'Rejected' ),
		'sm_approved'  => array( 'Approuvé (programmé)', 'Approved (scheduled)' ),
		'sm_expired'   => array( 'Expiré', 'Expired' ),
		'sm_archived'  => array( 'Archivé', 'Archived' ),
		'sm_suspended' => array( 'Suspendu', 'Suspended' ),
	);

	public static function init(): void {
		add_action( 'init', array( __CLASS__, 'register' ), 5 );
		add_action( 'init', array( __CLASS__, 'priority_rules' ), 6 );
	}

	/**
	 * /stores/category/{slug}/ must win over the store type's attachment rule
	 * (stores/{store}/{attachment}/), which would otherwise match it first.
	 */
	public static function priority_rules(): void {
		add_rewrite_rule( '^stores/category/([^/]+)/page/?([0-9]{1,})/?$', 'index.php?sm_store_cat=$matches[1]&paged=$matches[2]', 'top' );
		add_rewrite_rule( '^stores/category/([^/]+)/?$', 'index.php?sm_store_cat=$matches[1]', 'top' );
		add_rewrite_rule( '^offers/type/([^/]+)/?$', 'index.php?sm_promo_type=$matches[1]', 'top' );
	}

	public static function register(): void {
		$caps = static function ( string $singular, string $plural ): array {
			// Only platform administrators reach the native editor screens.
			return array(
				'edit_post'              => 'sm_manage_platform',
				'read_post'              => 'read',
				'delete_post'            => 'sm_manage_platform',
				'edit_posts'             => 'sm_manage_platform',
				'edit_others_posts'      => 'sm_manage_platform',
				'publish_posts'          => 'sm_manage_platform',
				'read_private_posts'     => 'sm_manage_platform',
				'delete_posts'           => 'sm_manage_platform',
				'delete_others_posts'    => 'sm_manage_platform',
				'delete_published_posts' => 'sm_manage_platform',
				'edit_published_posts'   => 'sm_manage_platform',
				'create_posts'           => 'sm_manage_platform',
			);
		};

		register_post_type(
			self::STORE,
			array(
				'labels'        => self::labels( 'Boutique', 'Boutiques' ),
				'public'        => true,
				'has_archive'   => 'stores',
				'rewrite'       => array( 'slug' => 'stores', 'with_front' => false ),
				'menu_icon'     => 'dashicons-store',
				'supports'      => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions' ),
				'capabilities'  => $caps( 'store', 'stores' ),
				'map_meta_cap'  => false,
				'show_in_rest'  => false,
				'menu_position' => 25,
			)
		);
		register_post_type(
			self::PRODUCT,
			array(
				'labels'       => self::labels( 'Produit', 'Produits' ),
				'public'       => true,
				'has_archive'  => 'products',
				'rewrite'      => array( 'slug' => 'products', 'with_front' => false ),
				'menu_icon'    => 'dashicons-products',
				'supports'     => array( 'title', 'editor', 'excerpt', 'thumbnail' ),
				'capabilities' => $caps( 'product', 'products' ),
				'map_meta_cap' => false,
				'show_in_rest' => false,
			)
		);
		register_post_type(
			self::PROMOTION,
			array(
				'labels'       => self::labels( 'Promotion', 'Promotions' ),
				'public'       => true,
				'has_archive'  => 'offers',
				'rewrite'      => array( 'slug' => 'offers', 'with_front' => false ),
				'menu_icon'    => 'dashicons-megaphone',
				'supports'     => array( 'title', 'editor', 'excerpt', 'thumbnail' ),
				'capabilities' => $caps( 'promotion', 'promotions' ),
				'map_meta_cap' => false,
				'show_in_rest' => false,
			)
		);
		register_post_type(
			self::EVENT,
			array(
				'labels'       => self::labels( 'Événement', 'Événements' ),
				'public'       => true,
				'has_archive'  => 'events',
				'rewrite'      => array( 'slug' => 'events', 'with_front' => false ),
				'menu_icon'    => 'dashicons-calendar-alt',
				'supports'     => array( 'title', 'editor', 'excerpt', 'thumbnail' ),
				'capabilities' => $caps( 'event', 'events' ),
				'map_meta_cap' => false,
				'show_in_rest' => false,
			)
		);

		$tax_caps = array(
			'manage_terms' => 'sm_manage_platform',
			'edit_terms'   => 'sm_manage_platform',
			'delete_terms' => 'sm_manage_platform',
			'assign_terms' => 'sm_manage_platform',
		);
		register_taxonomy(
			'sm_store_cat',
			self::STORE,
			array(
				'label'        => 'Catégories de boutiques',
				'hierarchical' => true,
				'public'       => true,
				'rewrite'      => array( 'slug' => 'stores/category', 'with_front' => false ),
				'capabilities' => $tax_caps,
				'show_admin_column' => true,
			)
		);
		register_taxonomy(
			'sm_brand',
			self::STORE,
			array(
				'label'        => 'Marques',
				'hierarchical' => false,
				'public'       => true,
				'rewrite'      => array( 'slug' => 'brands', 'with_front' => false ),
				'capabilities' => $tax_caps,
			)
		);
		register_taxonomy(
			'sm_product_cat',
			self::PRODUCT,
			array(
				'label'        => 'Catégories de produits',
				'hierarchical' => true,
				'public'       => true,
				'rewrite'      => array( 'slug' => 'products/category', 'with_front' => false ),
				'capabilities' => $tax_caps,
			)
		);
		register_taxonomy(
			'sm_promo_type',
			self::PROMOTION,
			array(
				'label'        => 'Types de promotion',
				'hierarchical' => true,
				'public'       => true,
				'rewrite'      => array( 'slug' => 'offers/type', 'with_front' => false ),
				'capabilities' => $tax_caps,
			)
		);
		register_taxonomy(
			'sm_event_cat',
			self::EVENT,
			array(
				'label'        => "Catégories d'événements",
				'hierarchical' => true,
				'public'       => true,
				'rewrite'      => array( 'slug' => 'events/category', 'with_front' => false ),
				'capabilities' => $tax_caps,
			)
		);

		foreach ( self::STATUSES as $status => $labels ) {
			register_post_status(
				$status,
				array(
					'label'                     => $labels[0],
					'public'                    => false,
					'protected'                 => true,
					'exclude_from_search'       => true,
					'show_in_admin_all_list'    => true,
					'show_in_admin_status_list' => true,
					/* translators: %s: count */
					'label_count'               => _n_noop( $labels[0] . ' <span class="count">(%s)</span>', $labels[0] . ' <span class="count">(%s)</span>' ),
				)
			);
		}
	}

	private static function labels( string $singular, string $plural ): array {
		return array(
			'name'          => $plural,
			'singular_name' => $singular,
			'add_new_item'  => $singular . ' — ajouter',
			'edit_item'     => $singular . ' — modifier',
			'all_items'     => $plural,
			'search_items'  => 'Rechercher',
		);
	}

	/** Label of a status in the current language (native statuses included). */
	public static function status_label( string $status, string $type = '' ): string {
		$native = array(
			'draft'   => array( 'Brouillon', 'Draft' ),
			'pending' => array( 'En attente de validation', 'Pending approval' ),
			'publish' => self::PROMOTION === $type ? array( 'Publiée', 'Published' ) : array( 'Publié', 'Published' ),
			'future'  => array( 'Programmé', 'Scheduled' ),
			'trash'   => array( 'Supprimé', 'Deleted' ),
		);
		$all    = $native + self::STATUSES;
		if ( self::STORE === $type && 'publish' === $status ) {
			return sm_t( 'Active', 'Active' );
		}
		if ( self::STORE === $type && 'draft' === $status ) {
			return sm_t( 'Inactive', 'Inactive' );
		}
		return isset( $all[ $status ] ) ? sm_t( $all[ $status ][0], $all[ $status ][1] ) : $status;
	}
}
