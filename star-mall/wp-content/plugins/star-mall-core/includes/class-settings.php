<?php
/**
 * Platform settings (one option, `sm_settings`). Edited in /mall-management/settings.
 * Nothing here is invented: mall-level facts given in the brief are prefilled,
 * everything else starts empty and is hidden on the site until it is filled in.
 */

namespace StarMall;

defined( 'ABSPATH' ) || exit;

final class Settings {

	private const OPTION = 'sm_settings';
	private static ?array $cache = null;

	public static function defaults(): array {
		return array(
			// Identity & contact.
			'mall_name'          => 'STAR Mall',
			'operator'           => 'Deelite Group',
			'tagline_fr'         => "Le centre commercial le plus moderne de Yaoundé, où vous pouvez faire votre shopping, manger et vous détendre au même endroit.",
			'tagline_en'         => "Yaoundé's modern shopping destination, where shopping, dining and relaxation come together.",
			'address'            => 'Nouvelle Route Bastos, Yaoundé, Cameroun',
			'address_en'         => 'Nouvelle Route Bastos, Yaoundé, Cameroon',
			'phone'              => '+237650463636',
			'whatsapp'           => '+237650463636',
			'email'              => '',
			'map_query'          => 'STAR Mall, Nouvelle Route Bastos, Yaoundé',
			'latitude'           => '',
			'longitude'          => '',
			'directions_fr'      => '',
			'directions_en'      => '',
			'parking_fr'         => '',
			'parking_en'         => '',
			// Opening hours: rows of [days_fr, days_en, open, close]; shown only when confirmed.
			'hours'              => array(),
			'hours_confirmed'    => 0,
			'hours_note_fr'      => '',
			'hours_note_en'      => '',
			// Social.
			'social'             => array(
				'instagram' => '',
				'facebook'  => '',
				'tiktok'    => '',
				'youtube'   => '',
				'linkedin'  => '',
			),
			'social_gallery'     => array(),
		// Homepage.
			'hero_title_fr'      => "Bien plus que du shopping.\nUne expérience.",
			'hero_title_en'      => "More than shopping.\nIt's an experience.",
			'hero_text_fr'       => 'Bienvenue à STAR Mall, votre destination shopping, gastronomie et lifestyle au cœur de Yaoundé.',
			'hero_text_en'       => 'Welcome to STAR Mall, your shopping, dining and lifestyle destination in the heart of Yaoundé.',
			'hero_image_id'      => 0,
			'hero_image_is_render' => 1,
			'about_title_fr'     => 'Shopping, gastronomie et détente, au même endroit.',
			'about_title_en'     => 'Shopping, dining and relaxation, in one place.',
			'about_text_fr'      => "STAR Mall réunit sur la Nouvelle Route Bastos des enseignes de mode, d'électronique, d'alimentation et de restauration, pour que chaque visite combine achats, pause gourmande et moments de détente.",
			'about_text_en'      => 'On Nouvelle Route Bastos, STAR Mall brings fashion, electronics, grocery and dining brands together, so every visit can combine shopping, a good meal and time to relax.',
			'home_sections'      => array( 'discover' => 1, 'stores' => 1, 'promotions' => 1, 'events' => 1, 'dining' => 1, 'brands' => 1, 'visit' => 1, 'social' => 1, 'newsletter' => 1 ),
			// Notifications (no address hardcoded).
			'notify_emails'      => array(),
			'email_from_name'    => 'STAR Mall',
			'expiry_warning_days' => 3,
			// Tracking (all optional, loaded only after consent).
			'ga4_id'             => '',
			'meta_pixel_id'      => '',
			'gsc_verification'   => '',
			'consent_required'   => 1,
			// Workflow.
			'tenant_products_need_review' => 0,
			'demo_mode'          => 0,
			// Legal.
			'legal_fr'           => '',
			'legal_en'           => '',
			'privacy_fr'         => '',
			'privacy_en'         => '',
		);
	}

	public static function all(): array {
		if ( null === self::$cache ) {
			$stored      = get_option( self::OPTION, array() );
			self::$cache = array_replace( self::defaults(), is_array( $stored ) ? $stored : array() );
		}
		return self::$cache;
	}

	public static function get( string $key, $default = null ) {
		$all = self::all();
		return array_key_exists( $key, $all ) ? $all[ $key ] : $default;
	}

	public static function update( array $values ): void {
		$merged = array_replace( self::all(), $values );
		update_option( self::OPTION, $merged, true );
		self::$cache = null;
	}

	public static function ensure_defaults(): void {
		if ( false === get_option( self::OPTION ) ) {
			add_option( self::OPTION, self::defaults(), '', true );
		}
		self::$cache = null;
	}

	/** Localized setting: setting('hero_title') reads hero_title_fr / hero_title_en. */
	public static function localized( string $base ): string {
		$en = (string) self::get( $base . '_en', '' );
		if ( 'en' === sm_lang() && '' !== trim( $en ) ) {
			return $en;
		}
		return (string) self::get( $base . '_fr', '' );
	}

	/** Addresses that receive mall notifications (falls back to mall staff accounts). */
	public static function notify_recipients(): array {
		$list = array_filter( array_map( 'sanitize_email', (array) self::get( 'notify_emails', array() ) ) );
		if ( $list ) {
			return array_values( $list );
		}
		$users = get_users(
			array(
				'role__in' => array( 'sm_super_admin', 'sm_mall_manager' ),
				'fields'   => array( 'user_email' ),
			)
		);
		return array_values( array_filter( wp_list_pluck( $users, 'user_email' ) ) );
	}
}
