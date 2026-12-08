<?php
/**
 * Activation: tables, roles, taxonomies, initial tenants, pages, cron.
 * Safe to run repeatedly (upgrades keep existing data).
 */

namespace StarMall;

defined( 'ABSPATH' ) || exit;

final class Installer {

	public static function activate(): void {
		update_option( 'timezone_string', 'Africa/Douala' );
		self::create_tables();
		Roles::install();
		Post_Types::register();
		Router::add_rules();
		self::seed_terms();
		self::seed_stores();
		self::seed_pages();
		Settings::ensure_defaults();
		if ( ! wp_next_scheduled( 'sm_hourly' ) ) {
			wp_schedule_event( time() + 60, 'hourly', 'sm_hourly' );
		}
		if ( ! wp_next_scheduled( 'sm_daily' ) ) {
			wp_schedule_event( time() + 300, 'daily', 'sm_daily' );
		}
		update_option( 'sm_db_version', SM_DB_VERSION );
		flush_rewrite_rules();
	}

	public static function deactivate(): void {
		wp_clear_scheduled_hook( 'sm_hourly' );
		wp_clear_scheduled_hook( 'sm_daily' );
		flush_rewrite_rules();
	}

	/** Runs on every load: applies schema upgrades after a plugin update. */
	public static function maybe_upgrade(): void {
		if ( get_option( 'sm_db_version' ) !== SM_DB_VERSION ) {
			self::create_tables();
			Roles::install();
			update_option( 'sm_db_version', SM_DB_VERSION );
		}
	}

	public static function create_tables(): void {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$c = $wpdb->get_charset_collate();

		$sql = array();

		$sql[] = 'CREATE TABLE ' . sm_table( 'applications' ) . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			business_name varchar(190) NOT NULL,
			contact_name varchar(190) NOT NULL,
			email varchar(190) NOT NULL,
			phone varchar(32) NOT NULL DEFAULT '',
			category_id bigint(20) unsigned NOT NULL DEFAULT 0,
			description text NULL,
			logo_id bigint(20) unsigned NOT NULL DEFAULT 0,
			info text NULL,
			locale varchar(5) NOT NULL DEFAULT 'fr',
			status varchar(20) NOT NULL DEFAULT 'pending',
			note text NULL,
			store_id bigint(20) unsigned NOT NULL DEFAULT 0,
			user_id bigint(20) unsigned NOT NULL DEFAULT 0,
			created_at datetime NOT NULL,
			reviewed_at datetime NULL,
			reviewed_by bigint(20) unsigned NOT NULL DEFAULT 0,
			PRIMARY KEY  (id),
			KEY status (status),
			KEY email (email)
		) $c;";

		$sql[] = 'CREATE TABLE ' . sm_table( 'enquiries' ) . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			store_id bigint(20) unsigned NOT NULL DEFAULT 0,
			type varchar(20) NOT NULL DEFAULT 'contact',
			subject varchar(190) NOT NULL DEFAULT '',
			name varchar(190) NOT NULL,
			email varchar(190) NOT NULL DEFAULT '',
			phone varchar(32) NOT NULL DEFAULT '',
			message text NOT NULL,
			ref_type varchar(20) NOT NULL DEFAULT '',
			ref_id bigint(20) unsigned NOT NULL DEFAULT 0,
			status varchar(20) NOT NULL DEFAULT 'new',
			internal_note text NULL,
			locale varchar(5) NOT NULL DEFAULT 'fr',
			created_at datetime NOT NULL,
			updated_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY store_status (store_id,status)
		) $c;";

		$sql[] = 'CREATE TABLE ' . sm_table( 'activity' ) . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			user_id bigint(20) unsigned NOT NULL DEFAULT 0,
			user_label varchar(190) NOT NULL DEFAULT '',
			action varchar(60) NOT NULL,
			object_type varchar(30) NOT NULL DEFAULT '',
			object_id bigint(20) unsigned NOT NULL DEFAULT 0,
			store_id bigint(20) unsigned NOT NULL DEFAULT 0,
			details text NULL,
			created_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY created (created_at),
			KEY store (store_id),
			KEY action (action)
		) $c;";

		$sql[] = 'CREATE TABLE ' . sm_table( 'notifications' ) . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			audience varchar(10) NOT NULL DEFAULT 'store',
			store_id bigint(20) unsigned NOT NULL DEFAULT 0,
			type varchar(60) NOT NULL,
			title varchar(255) NOT NULL,
			body text NULL,
			link varchar(255) NOT NULL DEFAULT '',
			read_by text NULL,
			created_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY audience_store (audience,store_id),
			KEY created (created_at)
		) $c;";

		$sql[] = 'CREATE TABLE ' . sm_table( 'placements' ) . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			slot varchar(30) NOT NULL,
			object_type varchar(20) NOT NULL,
			object_id bigint(20) unsigned NOT NULL,
			term_id bigint(20) unsigned NOT NULL DEFAULT 0,
			starts_at datetime NOT NULL,
			ends_at datetime NOT NULL,
			priority int(11) NOT NULL DEFAULT 10,
			sponsored tinyint(1) NOT NULL DEFAULT 0,
			package varchar(60) NOT NULL DEFAULT '',
			notes text NULL,
			created_by bigint(20) unsigned NOT NULL DEFAULT 0,
			created_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY slot_window (slot,starts_at,ends_at),
			KEY object (object_type,object_id)
		) $c;";

		$sql[] = 'CREATE TABLE ' . sm_table( 'stats' ) . " (
			day date NOT NULL,
			event varchar(30) NOT NULL,
			object_type varchar(20) NOT NULL,
			object_id bigint(20) unsigned NOT NULL DEFAULT 0,
			store_id bigint(20) unsigned NOT NULL DEFAULT 0,
			hits int(10) unsigned NOT NULL DEFAULT 0,
			PRIMARY KEY  (day,event,object_type,object_id),
			KEY store_day (store_id,day)
		) $c;";

		$sql[] = 'CREATE TABLE ' . sm_table( 'subscribers' ) . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			email varchar(190) NOT NULL,
			locale varchar(5) NOT NULL DEFAULT 'fr',
			topics varchar(255) NOT NULL DEFAULT '',
			consent_text text NOT NULL,
			consent_at datetime NOT NULL,
			token char(40) NOT NULL,
			status varchar(20) NOT NULL DEFAULT 'active',
			created_at datetime NOT NULL,
			unsubscribed_at datetime NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY email (email),
			KEY token (token)
		) $c;";

		$sql[] = 'CREATE TABLE ' . sm_table( 'changes' ) . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			store_id bigint(20) unsigned NOT NULL,
			user_id bigint(20) unsigned NOT NULL,
			field varchar(40) NOT NULL,
			old_value text NULL,
			new_value text NULL,
			status varchar(20) NOT NULL DEFAULT 'pending',
			note text NULL,
			created_at datetime NOT NULL,
			reviewed_by bigint(20) unsigned NOT NULL DEFAULT 0,
			reviewed_at datetime NULL,
			PRIMARY KEY  (id),
			KEY store_status (store_id,status)
		) $c;";

		$sql[] = 'CREATE TABLE ' . sm_table( 'social' ) . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			image_id bigint(20) unsigned NOT NULL DEFAULT 0,
			url varchar(255) NOT NULL DEFAULT '',
			network varchar(20) NOT NULL DEFAULT 'instagram',
			caption_fr varchar(255) NOT NULL DEFAULT '',
			caption_en varchar(255) NOT NULL DEFAULT '',
			sort int(11) NOT NULL DEFAULT 10,
			active tinyint(1) NOT NULL DEFAULT 1,
			created_at datetime NOT NULL,
			PRIMARY KEY  (id)
		) $c;";

		foreach ( $sql as $statement ) {
			dbDelta( $statement );
		}
	}

	/** [slug, FR name, EN name] */
	public const STORE_CATEGORIES = array(
		array( 'fashion', 'Mode & vêtements', 'Fashion & clothing' ),
		array( 'shoes-sportswear', 'Chaussures & sport', 'Shoes & sportswear' ),
		array( 'supermarket', 'Supermarché & alimentation', 'Supermarket & grocery' ),
		array( 'electronics', 'Électronique & technologie', 'Electronics & technology' ),
		array( 'restaurants', 'Restaurants & cuisine', 'Food & restaurants' ),
		array( 'coffee-desserts', 'Cafés & desserts', 'Coffee & desserts' ),
		array( 'travel-accessories', 'Voyage & accessoires', 'Travel & accessories' ),
		array( 'lifestyle-services', 'Lifestyle & services', 'Lifestyle & services' ),
	);

	public const PROMO_TYPES = array(
		array( 'percentage', 'Remise en pourcentage', 'Percentage discount' ),
		array( 'special-offer', 'Offre spéciale', 'Special offer' ),
		array( 'new-arrivals', 'Nouveautés', 'New arrivals' ),
		array( 'seasonal', 'Collection saisonnière', 'Seasonal collection' ),
		array( 'product', 'Promotion produit', 'Product promotion' ),
		array( 'restaurant', 'Offre restaurant', 'Restaurant offer' ),
		array( 'limited-time', 'Offre limitée dans le temps', 'Limited-time offer' ),
		array( 'flash', 'Vente flash', 'Flash sale' ),
		array( 'mall-campaign', 'Campagne STAR Mall', 'STAR Mall campaign' ),
	);

	public const EVENT_CATS = array(
		array( 'fashion-show', 'Défilé de mode', 'Fashion show' ),
		array( 'product-launch', 'Lancement de produit', 'Product launch' ),
		array( 'kids', 'Animations enfants', "Children's activities" ),
		array( 'celebration', 'Fêtes & célébrations', 'Holiday celebration' ),
		array( 'entertainment', 'Divertissement', 'Live entertainment' ),
		array( 'food', 'Expérience culinaire', 'Food experience' ),
		array( 'shopping-campaign', 'Campagne shopping', 'Shopping campaign' ),
		array( 'brand-activation', 'Activation de marque', 'Brand activation' ),
		array( 'workshop', 'Atelier & démonstration', 'Workshop & demonstration' ),
		array( 'community', 'Communauté', 'Community' ),
	);

	public const PRODUCT_CATS = array(
		array( 'clothing', 'Vêtements', 'Clothing' ),
		array( 'shoes', 'Chaussures', 'Shoes' ),
		array( 'accessories', 'Accessoires', 'Accessories' ),
		array( 'luggage', 'Bagagerie', 'Luggage' ),
		array( 'groceries', 'Alimentation', 'Groceries' ),
		array( 'appliances', 'Électroménager', 'Home appliances' ),
		array( 'electronics', 'Électronique', 'Electronics' ),
		array( 'bakery', 'Boulangerie & pâtisserie', 'Bakery & pastry' ),
		array( 'drinks', 'Cafés & boissons', 'Coffee & drinks' ),
		array( 'desserts', 'Glaces & desserts', 'Ice cream & desserts' ),
		array( 'services', 'Services', 'Services' ),
	);

	public static function seed_terms(): void {
		$sets = array(
			'sm_store_cat'   => self::STORE_CATEGORIES,
			'sm_promo_type'  => self::PROMO_TYPES,
			'sm_event_cat'   => self::EVENT_CATS,
			'sm_product_cat' => self::PRODUCT_CATS,
		);
		foreach ( $sets as $tax => $terms ) {
			foreach ( $terms as $i => $t ) {
				if ( term_exists( $t[0], $tax ) ) {
					continue;
				}
				$r = wp_insert_term( $t[1], $tax, array( 'slug' => $t[0] ) );
				if ( ! is_wp_error( $r ) ) {
					update_term_meta( $r['term_id'], 'name_en', $t[2] );
					update_term_meta( $r['term_id'], 'order', $i );
				}
			}
		}
	}

	/**
	 * The initial directory. Only names and categories are set: descriptions,
	 * contacts, hours and in-mall locations stay empty until the mall or the
	 * tenant enters verified information.
	 */
	public const INITIAL_STORES = array(
		array( 'spar', 'SPAR', 'supermarket' ),
		array( 'defacto', 'DeFacto', 'fashion' ),
		array( 'ds-damat', "D'S Damat", 'fashion' ),
		array( 'delsey-paris', 'DELSEY PARIS', 'travel-accessories' ),
		array( '361', '361°', 'shoes-sportswear' ),
		array( 'lg', 'LG', 'electronics' ),
		array( 'spar-electromenager', 'SPAR Électroménager', 'electronics' ),
		array( 'censa-coffee', 'Censa Coffee', 'coffee-desserts' ),
		array( 'waccao', 'Waccao', 'coffee-desserts' ),
		array( 'cold-stone', 'Cold Stone', 'coffee-desserts' ),
		array( 'maison-kayser', 'Maison Kayser', 'restaurants' ),
	);

	public static function seed_stores(): void {
		if ( get_option( 'sm_initial_stores_seeded' ) ) {
			return;
		}
		$featured = array( 'spar', 'defacto', 'lg', 'maison-kayser', 'cold-stone', 'censa-coffee' );
		foreach ( self::INITIAL_STORES as $i => $s ) {
			$existing = get_page_by_path( $s[0], OBJECT, Post_Types::STORE );
			if ( $existing ) {
				continue;
			}
			$id = wp_insert_post(
				array(
					'post_type'   => Post_Types::STORE,
					'post_status' => 'publish',
					'post_title'  => $s[1],
					'post_name'   => $s[0],
				),
				true
			);
			if ( is_wp_error( $id ) ) {
				continue;
			}
			// Purely numeric slugs (361) are allowed for this type.
			global $wpdb;
			$wpdb->update( $wpdb->posts, array( 'post_name' => $s[0] ), array( 'ID' => $id ) );
			wp_set_object_terms( $id, $s[2], 'sm_store_cat' );
			update_post_meta( $id, '_sm_location_verified', 0 );
			update_post_meta( $id, '_sm_catalogue', in_array( $s[2], array( 'electronics', 'travel-accessories', 'restaurants', 'coffee-desserts', 'fashion', 'shoes-sportswear', 'supermarket' ), true ) ? 1 : 0 );
			$pos = array_search( $s[0], $featured, true );
			update_post_meta( $id, '_sm_featured', false !== $pos ? 1 : 0 );
			update_post_meta( $id, '_sm_featured_order', false !== $pos ? $pos : 99 );
			clean_post_cache( $id );
		}
		update_option( 'sm_initial_stores_seeded', 1 );
	}

	/** [slug, FR title, EN title, page template] */
	public const PAGES = array(
		array( 'home', 'Accueil', 'Home', '' ),
		array( 'about', 'À propos de STAR Mall', 'About STAR Mall', 'templates/page-about.php' ),
		array( 'dining', 'Restaurants & cafés', 'Dining', 'templates/page-dining.php' ),
		array( 'visit', 'Préparer votre visite', 'Plan your visit', 'templates/page-visit.php' ),
		array( 'contact', 'Contact', 'Contact', 'templates/page-contact.php' ),
		array( 'privacy-policy', 'Politique de confidentialité', 'Privacy policy', 'templates/page-legal.php' ),
		array( 'legal-notice', 'Mentions légales', 'Legal notice', 'templates/page-legal.php' ),
	);

	public static function seed_pages(): void {
		foreach ( self::PAGES as $p ) {
			$page = get_page_by_path( $p[0] );
			if ( ! $page ) {
				$id = wp_insert_post(
					array(
						'post_type'   => 'page',
						'post_status' => 'publish',
						'post_title'  => $p[1],
						'post_name'   => $p[0],
					)
				);
			} else {
				$id = $page->ID;
				// WordPress ships a draft privacy page with the same slug: publish it.
				if ( 'publish' !== $page->post_status ) {
					wp_update_post( array( 'ID' => $id, 'post_status' => 'publish', 'post_title' => $p[1] ) );
				}
			}
			if ( $id && ! is_wp_error( $id ) ) {
				update_post_meta( $id, '_sm_title_en', $p[2] );
				if ( $p[3] ) {
					update_post_meta( $id, '_wp_page_template', $p[3] );
				}
				if ( 'home' === $p[0] ) {
					update_option( 'show_on_front', 'page' );
					update_option( 'page_on_front', $id );
				}
				if ( 'privacy-policy' === $p[0] ) {
					update_option( 'wp_page_for_privacy_policy', $id );
				}
			}
		}
		update_option( 'permalink_structure', '/%postname%/' );
	}
}
