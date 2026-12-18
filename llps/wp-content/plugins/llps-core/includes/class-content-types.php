<?php
/**
 * Structured content: services, projects, testimonials, FAQs, service areas,
 * knowledge entries and leads.
 */

defined( 'ABSPATH' ) || exit;

class LLPS_Content_Types {

	public static function init(): void {
		add_action( 'init', array( __CLASS__, 'register' ) );
	}

	private static function labels( string $singular, string $plural ): array {
		return array(
			'name'               => $plural,
			'singular_name'      => $singular,
			'add_new_item'       => sprintf( __( 'Add %s', 'llps-core' ), $singular ),
			'edit_item'          => sprintf( __( 'Edit %s', 'llps-core' ), $singular ),
			'new_item'           => sprintf( __( 'New %s', 'llps-core' ), $singular ),
			'view_item'          => sprintf( __( 'View %s', 'llps-core' ), $singular ),
			'search_items'       => sprintf( __( 'Search %s', 'llps-core' ), $plural ),
			'not_found'          => sprintf( __( 'No %s found', 'llps-core' ), strtolower( $plural ) ),
			'all_items'          => $plural,
			'menu_name'          => $plural,
		);
	}

	public static function register(): void {
		register_post_type(
			'llps_service',
			array(
				'labels'        => self::labels( __( 'Service', 'llps-core' ), __( 'Services', 'llps-core' ) ),
				'public'        => true,
				'show_in_rest'  => true,
				'show_in_menu'  => LLPS_Settings::MENU,
				'menu_icon'     => 'dashicons-hammer',
				'has_archive'   => 'services',
				'rewrite'       => array( 'slug' => 'services', 'with_front' => false ),
				'hierarchical'  => false,
				'supports'      => array( 'title', 'editor', 'excerpt', 'thumbnail', 'page-attributes', 'revisions' ),
			)
		);
		register_taxonomy(
			'llps_service_cat',
			array( 'llps_service' ),
			array(
				'labels'            => self::labels( __( 'Service Category', 'llps-core' ), __( 'Service Categories', 'llps-core' ) ),
				'public'            => false,
				'show_ui'           => true,
				'show_in_rest'      => true,
				'show_admin_column' => true,
				'hierarchical'      => true,
			)
		);

		register_post_type(
			'llps_project',
			array(
				'labels'       => self::labels( __( 'Project', 'llps-core' ), __( 'Projects', 'llps-core' ) ),
				'public'       => true,
				'show_in_rest' => true,
				'show_in_menu' => LLPS_Settings::MENU,
				'has_archive'  => 'gallery',
				'rewrite'      => array( 'slug' => 'projects', 'with_front' => false ),
				'supports'     => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions' ),
			)
		);
		register_taxonomy(
			'llps_project_cat',
			array( 'llps_project' ),
			array(
				'labels'            => self::labels( __( 'Project Category', 'llps-core' ), __( 'Project Categories', 'llps-core' ) ),
				'public'            => false,
				'show_ui'           => true,
				'show_in_rest'      => true,
				'show_admin_column' => true,
				'hierarchical'      => true,
			)
		);

		register_post_type(
			'llps_testimonial',
			array(
				'labels'       => self::labels( __( 'Testimonial', 'llps-core' ), __( 'Testimonials', 'llps-core' ) ),
				'public'       => false,
				'show_ui'      => true,
				'show_in_rest' => true,
				'show_in_menu' => LLPS_Settings::MENU,
				'supports'     => array( 'title', 'editor' ),
			)
		);

		register_post_type(
			'llps_faq',
			array(
				'labels'       => self::labels( __( 'FAQ', 'llps-core' ), __( 'FAQs', 'llps-core' ) ),
				'public'       => false,
				'show_ui'      => true,
				'show_in_rest' => true,
				'show_in_menu' => LLPS_Settings::MENU,
				'supports'     => array( 'title', 'editor', 'page-attributes' ),
			)
		);
		register_taxonomy(
			'llps_faq_topic',
			array( 'llps_faq' ),
			array(
				'labels'            => self::labels( __( 'FAQ Topic', 'llps-core' ), __( 'FAQ Topics', 'llps-core' ) ),
				'public'            => false,
				'show_ui'           => true,
				'show_in_rest'      => true,
				'show_admin_column' => true,
				'hierarchical'      => true,
			)
		);

		// Areas are listed on one rich Service Areas page instead of thin per-city pages.
		register_post_type(
			'llps_area',
			array(
				'labels'       => self::labels( __( 'Service Area', 'llps-core' ), __( 'Service Areas', 'llps-core' ) ),
				'public'       => false,
				'show_ui'      => true,
				'show_in_rest' => true,
				'show_in_menu' => LLPS_Settings::MENU,
				'supports'     => array( 'title', 'editor', 'page-attributes' ),
			)
		);

		register_post_type(
			'llps_knowledge',
			array(
				'labels'       => self::labels( __( 'Knowledge Entry', 'llps-core' ), __( 'AI Knowledge', 'llps-core' ) ),
				'public'       => false,
				'show_ui'      => true,
				'show_in_rest' => false,
				'show_in_menu' => LLPS_Settings::MENU,
				'supports'     => array( 'title', 'editor', 'revisions' ),
			)
		);

		register_post_type(
			'llps_lead',
			array(
				'labels'          => self::labels( __( 'Lead', 'llps-core' ), __( 'Leads', 'llps-core' ) ),
				'public'          => false,
				'show_ui'         => true,
				'show_in_rest'    => false,
				'show_in_menu'    => LLPS_Settings::MENU,
				'supports'        => array( 'title' ),
				'capability_type' => 'post',
				'capabilities'    => array( 'create_posts' => 'do_not_allow' ),
				'map_meta_cap'    => true,
			)
		);
	}
}
