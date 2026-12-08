<?php
/**
 * WP-CLI: `wp starmall <command>`.
 *
 *   wp starmall install                 Create tables, roles, terms, stores and pages (idempotent).
 *   wp starmall demo seed               Demonstration content, clearly labelled, and demo mode ON
 *                                       (noindex + "demonstration" banner). Never on a public site.
 *   wp starmall demo clean              Remove every demonstration record and turn demo mode OFF.
 *   wp starmall schedule                Run the hourly scheduler now (publish/expire offers).
 */

namespace StarMall;

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( '\WP_CLI' ) ) {
	return;
}

final class Cli {

	/** Create or repair the platform data. */
	public function install(): void {
		Installer::activate();
		\WP_CLI::success( 'STAR Mall installed (tables, roles, terms, stores, pages).' );
	}

	/** Run the scheduler (publication and expiry of offers, event archiving). */
	public function schedule(): void {
		Plugin::hourly();
		\WP_CLI::success( 'Scheduler ran.' );
	}

	/**
	 * Demonstration data.
	 *
	 * ## OPTIONS
	 *
	 * <action>
	 * : seed | clean
	 *
	 * [--password=<password>]
	 * : Password of the demo accounts. Defaults to the SM_DEMO_PASSWORD environment variable, else a random one that is printed once.
	 *
	 * [--yes]
	 * : Skip the confirmation.
	 */
	public function demo( array $args, array $assoc ): void {
		$admin = get_users( array( 'role' => 'administrator', 'number' => 1 ) );
		if ( ! $admin ) {
			\WP_CLI::error( 'An administrator account is required.' );
		}
		wp_set_current_user( $admin[0]->ID );
		if ( 'clean' === ( $args[0] ?? '' ) ) {
			$this->clean();
			return;
		}
		if ( 'seed' !== ( $args[0] ?? '' ) ) {
			\WP_CLI::error( 'Usage: wp starmall demo seed|clean' );
		}
		if ( get_option( 'blog_public' ) && empty( $assoc['yes'] ) ) {
			\WP_CLI::confirm( 'This site is visible to search engines. Demo content turns demo mode on (noindex + banner). Continue?' );
		}
		$password = (string) ( $assoc['password'] ?? getenv( 'SM_DEMO_PASSWORD' ) ?: '' );
		$printed  = false;
		if ( '' === $password ) {
			$password = wp_generate_password( 20, false );
			$printed  = true;
		}
		Settings::update( array( 'demo_mode' => 1 ) );

		$store = static fn( string $slug ): int => ( $p = get_page_by_path( $slug, OBJECT, Post_Types::STORE ) ) ? (int) $p->ID : 0;
		$term  = static fn( string $slug, string $tax ): int => ( $t = get_term_by( 'slug', $slug, $tax ) ) ? (int) $t->term_id : 0;
		$at    = static fn( string $rel ): string => sm_local_input( strtotime( $rel ) );

		// Accounts: one owner + one staff for SPAR, one owner for Maison Kayser, one mall team per role.
		$accounts = array(
			array( 'demo-owner-spar@example.test', 'Démo Gérant SPAR', 'sm_tenant_owner', $store( 'spar' ) ),
			array( 'demo-staff-spar@example.test', 'Démo Employé SPAR', 'sm_tenant_staff', $store( 'spar' ) ),
			array( 'demo-owner-kayser@example.test', 'Démo Gérant Maison Kayser', 'sm_tenant_owner', $store( 'maison-kayser' ) ),
			array( 'demo-manager@example.test', 'Démo Mall Manager', 'sm_mall_manager', 0 ),
			array( 'demo-marketing@example.test', 'Démo Marketing', 'sm_marketing_manager', 0 ),
			array( 'demo-superadmin@example.test', 'Démo Super Admin', 'sm_super_admin', 0 ),
		);
		foreach ( $accounts as $a ) {
			$user = get_user_by( 'email', $a[0] );
			$id   = $user ? $user->ID : wp_insert_user(
				array(
					'user_login'   => strstr( $a[0], '@', true ),
					'user_email'   => $a[0],
					'display_name' => $a[1],
					'user_pass'    => $password,
					'role'         => $a[2],
				)
			);
			if ( is_wp_error( $id ) ) {
				\WP_CLI::warning( $id->get_error_message() );
				continue;
			}
			wp_set_password( $password, $id );
			( new \WP_User( $id ) )->set_role( $a[2] );
			update_user_meta( $id, 'sm_status', 'active' );
			update_user_meta( $id, 'sm_demo', 1 );
			update_user_meta( $id, 'show_admin_bar_front', 'false' );
			if ( $a[3] ) {
				update_user_meta( $id, 'sm_store_id', $a[3] );
			}
		}

		// Content. Every title starts with [DÉMO] and every record is flagged _sm_demo.
		$promos = array(
			array( 'spar', 'percentage', '[DÉMO] Exemple de promotion supermarché', '[DEMO] Example supermarket offer', '-10 %', '-1 day', '+10 days', true ),
			array( 'defacto', 'new-arrivals', '[DÉMO] Exemple : nouvelle collection', '[DEMO] Example: new collection', '', '-2 days', '+20 days', false ),
			array( 'cold-stone', 'restaurant', '[DÉMO] Exemple d’offre dessert', '[DEMO] Example dessert offer', '', '-1 day', '+5 days', false ),
			array( 'lg', 'product', '[DÉMO] Exemple d’offre électroménager', '[DEMO] Example appliance offer', '', '+3 days', '+30 days', false ),
		);
		foreach ( $promos as $p ) {
			$sid = $store( $p[0] );
			if ( ! $sid ) {
				continue;
			}
			$id = Promotions::admin_save(
				array(
					'store_id'     => $sid,
					'title'        => $p[2],
					'title_en'     => $p[3],
					'excerpt'      => 'Contenu de démonstration : cette offre est fictive et n’engage pas la boutique.',
					'excerpt_en'   => 'Demonstration content: this offer is fictitious and does not commit the store.',
					'highlight'    => $p[4],
					'type_id'      => $term( $p[1], 'sm_promo_type' ),
					'start'        => $at( $p[5] ),
					'end'          => $at( $p[6] ),
					'terms'        => 'Démonstration uniquement.',
					'terms_en'     => 'Demonstration only.',
					'featured'     => $p[7] ? 1 : 0,
				),
				0,
				true
			);
			update_post_meta( $id, '_sm_demo', 1 );
		}
		// One pending offer so the review queue has something to show.
		$pending = Promotions::admin_save(
			array(
				'store_id'   => $store( 'maison-kayser' ),
				'title'      => '[DÉMO] Offre en attente de validation',
				'title_en'   => '[DEMO] Offer awaiting review',
				'excerpt'    => 'Contenu de démonstration.',
				'excerpt_en' => 'Demonstration content.',
				'type_id'    => $term( 'special-offer', 'sm_promo_type' ),
				'start'      => $at( '+1 day' ),
				'end'        => $at( '+15 days' ),
			)
		);
		wp_update_post( array( 'ID' => $pending, 'post_status' => 'pending' ) );
		update_post_meta( $pending, '_sm_demo', 1 );

		$events = array(
			array( 0, 'kids', '[DÉMO] Exemple d’animation enfants', '[DEMO] Example kids activity', '+4 days 14:00', '+4 days 17:00' ),
			array( 0, 'entertainment', '[DÉMO] Exemple de soirée musicale', '[DEMO] Example music evening', '+12 days 18:00', '+12 days 21:00' ),
			array( $store( 'censa-coffee' ), 'workshop', '[DÉMO] Exemple d’atelier dégustation', '[DEMO] Example tasting workshop', '-1 hour', '+2 hours' ),
		);
		foreach ( $events as $e ) {
			$id = Events::admin_save(
				array(
					'store_id'    => $e[0],
					'title'       => $e[2],
					'title_en'    => $e[3],
					'excerpt'     => 'Contenu de démonstration : cet événement est fictif.',
					'excerpt_en'  => 'Demonstration content: this event is fictitious.',
					'category_id' => $term( $e[1], 'sm_event_cat' ),
					'start'       => $at( $e[4] ),
					'end'         => $at( $e[5] ),
					'location'    => 'À préciser',
					'location_en' => 'To be confirmed',
				),
				0,
				true
			);
			update_post_meta( $id, '_sm_demo', 1 );
		}

		\WP_CLI::success( 'Demo content created. Demo mode is ON (noindex + banner).' );
		\WP_CLI::log( 'Demo accounts: ' . implode( ', ', wp_list_pluck( $accounts, 0 ) ) );
		if ( $printed ) {
			\WP_CLI::log( 'Demo password (shown once): ' . $password );
		}
	}

	private function clean(): void {
		$posts = get_posts(
			array(
				'post_type'      => array( Post_Types::PROMOTION, Post_Types::EVENT, Post_Types::PRODUCT ),
				'post_status'    => 'any',
				'posts_per_page' => -1,
				'meta_key'       => '_sm_demo', // phpcs:ignore
				'fields'         => 'ids',
			)
		);
		foreach ( $posts as $id ) {
			wp_delete_post( $id, true );
		}
		require_once ABSPATH . 'wp-admin/includes/user.php';
		$users = get_users( array( 'meta_key' => 'sm_demo', 'fields' => 'ids' ) ); // phpcs:ignore
		foreach ( $users as $uid ) {
			wp_delete_user( $uid );
		}
		Settings::update( array( 'demo_mode' => 0 ) );
		\WP_CLI::success( sprintf( 'Removed %d demo records and %d demo accounts. Demo mode is OFF.', count( $posts ), count( $users ) ) );
	}
}

\WP_CLI::add_command( 'starmall', Cli::class );
