<?php
/**
 * Custom post types, taxonomies, roles and Polylang registration.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', 'mpej_register_post_types' );

function mpej_register_post_types() {
	$labels = function ( $plural, $singular ) {
		return array(
			'name'               => $plural,
			'singular_name'      => $singular,
			'add_new'            => 'Ajouter',
			'add_new_item'       => 'Ajouter : ' . $singular,
			'edit_item'          => 'Modifier : ' . $singular,
			'new_item'           => $singular,
			'view_item'          => 'Voir',
			'search_items'       => 'Rechercher',
			'not_found'          => 'Aucun élément',
			'not_found_in_trash' => 'Aucun élément dans la corbeille',
			'all_items'          => $plural,
			'menu_name'          => $plural,
		);
	};

	// Ministry leaders may create and edit only their own ministries and events.
	$leader_caps = array(
		'capability_type' => array( 'mpej_item', 'mpej_items' ),
		'map_meta_cap'    => true,
	);

	register_post_type(
		'mpej_sermon',
		array(
			'labels'        => $labels( 'Prédications', 'Prédication' ),
			'public'        => true,
			'has_archive'   => 'predications',
			'rewrite'       => array( 'slug' => 'predications', 'with_front' => false ),
			'menu_icon'     => 'dashicons-microphone',
			'menu_position' => 21,
			'supports'      => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions' ),
			'show_in_rest'  => true,
			'taxonomies'    => array( 'mpej_series', 'mpej_topic' ),
		)
	);

	register_post_type(
		'mpej_event',
		array_merge(
			array(
				'labels'        => $labels( 'Événements', 'Événement' ),
				'public'        => true,
				'has_archive'   => 'evenements',
				'rewrite'       => array( 'slug' => 'evenements', 'with_front' => false ),
				'menu_icon'     => 'dashicons-calendar-alt',
				'menu_position' => 22,
				'supports'      => array( 'title', 'editor', 'excerpt', 'thumbnail', 'author', 'revisions' ),
				'show_in_rest'  => true,
				'taxonomies'    => array( 'mpej_event_cat' ),
			),
			$leader_caps
		)
	);

	register_post_type(
		'mpej_ministry',
		array_merge(
			array(
				'labels'        => $labels( 'Ministères', 'Ministère' ),
				'public'        => true,
				'has_archive'   => 'ministeres',
				'rewrite'       => array( 'slug' => 'ministeres', 'with_front' => false ),
				'menu_icon'     => 'dashicons-groups',
				'menu_position' => 23,
				'supports'      => array( 'title', 'editor', 'excerpt', 'thumbnail', 'page-attributes', 'author', 'revisions' ),
				'show_in_rest'  => true,
			),
			$leader_caps
		)
	);

	register_post_type(
		'mpej_service',
		array(
			'labels'              => $labels( 'Horaires des cultes', 'Culte / rencontre' ),
			'public'              => false,
			'show_ui'             => true,
			'show_in_rest'        => true,
			'exclude_from_search' => true,
			'menu_icon'           => 'dashicons-clock',
			'menu_position'       => 24,
			'supports'            => array( 'title', 'excerpt', 'page-attributes' ),
		)
	);

	register_post_type(
		'mpej_team',
		array(
			'labels'              => $labels( 'Équipe pastorale', 'Membre de l’équipe' ),
			'public'              => false,
			'show_ui'             => true,
			'show_in_rest'        => true,
			'exclude_from_search' => true,
			'menu_icon'           => 'dashicons-businessperson',
			'menu_position'       => 25,
			'supports'            => array( 'title', 'editor', 'thumbnail', 'page-attributes' ),
		)
	);

	register_post_type(
		'mpej_submission',
		array(
			'labels'              => $labels( 'Boîte de réception', 'Message reçu' ),
			'public'              => false,
			'show_ui'             => true,
			'show_in_menu'        => 'mpej',
			'show_in_rest'        => false,
			'exclude_from_search' => true,
			'supports'            => array( 'title' ),
			'capability_type'     => 'post',
			'capabilities'        => array(
				'create_posts' => 'do_not_allow',
				'edit_posts'   => 'edit_others_posts',
			),
			'map_meta_cap'        => true,
		)
	);

	register_taxonomy(
		'mpej_series',
		'mpej_sermon',
		array(
			'labels'            => array( 'name' => 'Séries', 'singular_name' => 'Série', 'add_new_item' => 'Ajouter une série' ),
			'hierarchical'      => true,
			'show_in_rest'      => true,
			'show_admin_column' => true,
			'rewrite'           => array( 'slug' => 'serie' ),
		)
	);

	register_taxonomy(
		'mpej_topic',
		'mpej_sermon',
		array(
			'labels'            => array( 'name' => 'Sujets', 'singular_name' => 'Sujet', 'add_new_item' => 'Ajouter un sujet' ),
			'hierarchical'      => false,
			'show_in_rest'      => true,
			'show_admin_column' => true,
			'rewrite'           => array( 'slug' => 'sujet' ),
		)
	);

	register_taxonomy(
		'mpej_event_cat',
		'mpej_event',
		array(
			'labels'            => array( 'name' => 'Catégories d’événements', 'singular_name' => 'Catégorie' ),
			'hierarchical'      => true,
			'show_in_rest'      => true,
			'show_admin_column' => true,
			'rewrite'           => array( 'slug' => 'categorie-evenement' ),
		)
	);
}

/** Roles: Ministry Leader (own ministries & events only). Editors/admins get every MPEJ capability. */
function mpej_register_roles() {
	$all = array(
		'edit_mpej_item',
		'read_mpej_item',
		'delete_mpej_item',
		'edit_mpej_items',
		'edit_others_mpej_items',
		'publish_mpej_items',
		'read_private_mpej_items',
		'delete_mpej_items',
		'delete_private_mpej_items',
		'delete_published_mpej_items',
		'delete_others_mpej_items',
		'edit_private_mpej_items',
		'edit_published_mpej_items',
	);
	foreach ( array( 'administrator', 'editor' ) as $role_name ) {
		$role = get_role( $role_name );
		if ( $role ) {
			foreach ( $all as $cap ) {
				$role->add_cap( $cap );
			}
		}
	}
	if ( ! get_role( 'mpej_ministry_leader' ) ) {
		add_role(
			'mpej_ministry_leader',
			'Responsable de ministère',
			array(
				'read'                        => true,
				'upload_files'                => true,
				'edit_mpej_items'             => true,
				'edit_published_mpej_items'   => true,
				'publish_mpej_items'          => true,
				'delete_mpej_items'           => true,
				'delete_published_mpej_items' => true,
			)
		);
	}
}

// Make sure capabilities exist after plugin updates too.
add_action(
	'admin_init',
	function () {
		if ( get_option( 'mpej_roles_version' ) !== MPEJ_CORE_VERSION ) {
			mpej_register_roles();
			update_option( 'mpej_roles_version', MPEJ_CORE_VERSION );
		}
	}
);

/* Polylang: translate our content types and taxonomies. */
add_filter(
	'pll_get_post_types',
	function ( $types ) {
		foreach ( array( 'mpej_sermon', 'mpej_event', 'mpej_ministry', 'mpej_service', 'mpej_team' ) as $t ) {
			$types[ $t ] = $t;
		}
		return $types;
	}
);
add_filter(
	'pll_get_taxonomies',
	function ( $taxes ) {
		foreach ( array( 'mpej_series', 'mpej_topic', 'mpej_event_cat' ) as $t ) {
			$taxes[ $t ] = $t;
		}
		return $taxes;
	}
);

/* Archives: order sermons by date, ministries by menu order, events chronologically. */
add_action(
	'pre_get_posts',
	function ( $q ) {
		if ( is_admin() || ! $q->is_main_query() ) {
			return;
		}
		if ( $q->is_post_type_archive( 'mpej_ministry' ) ) {
			$q->set( 'orderby', 'menu_order title' );
			$q->set( 'order', 'ASC' );
			$q->set( 'posts_per_page', 50 );
		}
		if ( $q->is_post_type_archive( 'mpej_event' ) ) {
			$q->set( 'meta_key', '_mpej_start' );
			$q->set( 'orderby', 'meta_value' );
			$q->set( 'order', 'ASC' );
			$q->set( 'posts_per_page', 100 );
			if ( empty( $_GET['view'] ) || 'calendar' !== $_GET['view'] ) { // phpcs:ignore WordPress.Security.NonceVerification
				$q->set(
					'meta_query',
					array(
						array(
							'key'     => '_mpej_start',
							'value'   => wp_date( 'Y-m-d\T00:00' ),
							'compare' => '>=',
						),
					)
				);
			}
		}
		if ( $q->is_post_type_archive( 'mpej_sermon' ) || $q->is_tax( array( 'mpej_series', 'mpej_topic' ) ) ) {
			$q->set( 'posts_per_page', 12 );
			// phpcs:disable WordPress.Security.NonceVerification
			if ( ! empty( $_GET['q'] ) ) {
				$q->set( 's', sanitize_text_field( wp_unslash( $_GET['q'] ) ) );
			}
			$tax = array();
			if ( ! empty( $_GET['series'] ) ) {
				$tax[] = array( 'taxonomy' => 'mpej_series', 'field' => 'slug', 'terms' => sanitize_title( wp_unslash( $_GET['series'] ) ) );
			}
			if ( ! empty( $_GET['topic'] ) ) {
				$tax[] = array( 'taxonomy' => 'mpej_topic', 'field' => 'slug', 'terms' => sanitize_title( wp_unslash( $_GET['topic'] ) ) );
			}
			if ( $tax ) {
				$q->set( 'tax_query', $tax );
			}
			if ( ! empty( $_GET['speaker'] ) ) {
				$q->set(
					'meta_query',
					array(
						array(
							'key'   => '_mpej_speaker',
							'value' => sanitize_text_field( wp_unslash( $_GET['speaker'] ) ),
						),
					)
				);
			}
			// phpcs:enable
		}
	}
);

/** Distinct sermon speakers (for the filter). */
function mpej_sermon_speakers() {
	global $wpdb;
	return $wpdb->get_col( "SELECT DISTINCT meta_value FROM {$wpdb->postmeta} pm JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE pm.meta_key = '_mpej_speaker' AND p.post_status = 'publish' AND meta_value <> '' ORDER BY meta_value" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
}
