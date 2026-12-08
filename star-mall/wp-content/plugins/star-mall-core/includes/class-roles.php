<?php
/**
 * Roles and capabilities. Every privileged action checks one of these
 * capabilities on the server; tenant actions additionally check ownership
 * through Tenancy::assert_owns().
 */

namespace StarMall;

defined( 'ABSPATH' ) || exit;

final class Roles {

	/** Mall-side capabilities. */
	public const MALL_CAPS = array(
		'sm_access_management', // open /mall-management/
		'sm_manage_platform',   // platform settings, staff accounts, roles
		'sm_manage_tenants',    // applications, stores, tenant users, suspensions, profile changes
		'sm_manage_categories',
		'sm_review_content',    // approve / reject promotions and events
		'sm_manage_campaigns',  // mall promotions & events, placements, featured stores
		'sm_manage_content',    // homepage, mall info, social gallery, featured brands
		'sm_manage_enquiries',
		'sm_manage_newsletter',
		'sm_view_reports',
		'sm_view_audit',
	);

	/** Tenant-side capabilities (always combined with store ownership). */
	public const TENANT_CAPS = array(
		'sm_tenant_access',
		'sm_tenant_profile',
		'sm_tenant_products',
		'sm_tenant_promotions',
		'sm_tenant_events',
		'sm_tenant_enquiries',
		'sm_tenant_team',
	);

	public static function definitions(): array {
		$all_mall = array_fill_keys( self::MALL_CAPS, true );
		return array(
			'sm_super_admin'       => array(
				'label' => 'Mall Super Administrator',
				'caps'  => array( 'read' => true, 'upload_files' => true ) + $all_mall,
			),
			'sm_mall_manager'      => array(
				'label' => 'Mall Manager',
				'caps'  => array(
					'read'                 => true,
					'upload_files'         => true,
					'sm_access_management' => true,
					'sm_manage_tenants'    => true,
					'sm_manage_categories' => true,
					'sm_review_content'    => true,
					'sm_manage_campaigns'  => true,
					'sm_manage_content'    => true,
					'sm_manage_enquiries'  => true,
					'sm_manage_newsletter' => true,
					'sm_view_reports'      => true,
					'sm_view_audit'        => true,
				),
			),
			'sm_marketing_manager' => array(
				'label' => 'Marketing Manager',
				'caps'  => array(
					'read'                 => true,
					'upload_files'         => true,
					'sm_access_management' => true,
					'sm_review_content'    => true,
					'sm_manage_campaigns'  => true,
					'sm_manage_content'    => true,
					'sm_manage_newsletter' => true,
					'sm_view_reports'      => true,
				),
			),
			'sm_tenant_owner'      => array(
				'label' => 'Tenant Owner',
				'caps'  => array( 'read' => true ) + array_fill_keys( self::TENANT_CAPS, true ),
			),
			'sm_tenant_staff'      => array(
				'label' => 'Tenant Staff',
				'caps'  => array( 'read' => true ) + array_fill_keys( array_diff( self::TENANT_CAPS, array( 'sm_tenant_team' ) ), true ),
			),
		);
	}

	/** Create or refresh roles; administrators receive every mall capability. */
	public static function install(): void {
		foreach ( self::definitions() as $role => $def ) {
			remove_role( $role );
			add_role( $role, $def['label'], $def['caps'] );
		}
		$admin = get_role( 'administrator' );
		if ( $admin ) {
			foreach ( self::MALL_CAPS as $cap ) {
				$admin->add_cap( $cap );
			}
		}
	}

	public static function uninstall(): void {
		foreach ( array_keys( self::definitions() ) as $role ) {
			remove_role( $role );
		}
		$admin = get_role( 'administrator' );
		if ( $admin ) {
			foreach ( self::MALL_CAPS as $cap ) {
				$admin->remove_cap( $cap );
			}
		}
	}

	/** Human label for a role, in the current language. */
	public static function label( string $role ): string {
		$labels = array(
			'administrator'        => array( 'Administrateur WordPress', 'WordPress administrator' ),
			'sm_super_admin'       => array( 'Super administrateur', 'Super administrator' ),
			'sm_mall_manager'      => array( 'Gestionnaire du mall', 'Mall manager' ),
			'sm_marketing_manager' => array( 'Responsable marketing', 'Marketing manager' ),
			'sm_tenant_owner'      => array( 'Gérant de boutique', 'Store owner' ),
			'sm_tenant_staff'      => array( 'Employé de boutique', 'Store staff' ),
		);
		return isset( $labels[ $role ] ) ? sm_t( $labels[ $role ][0], $labels[ $role ][1] ) : $role;
	}

	/** Roles a given user may assign to staff accounts. */
	public static function assignable_mall_roles(): array {
		return array( 'sm_super_admin', 'sm_mall_manager', 'sm_marketing_manager' );
	}
}
