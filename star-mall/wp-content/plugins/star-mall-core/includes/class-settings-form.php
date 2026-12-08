<?php
/**
 * Validation of the "Content & settings" screen.
 * Content fields need sm_manage_content; tracking, notification addresses and
 * workflow switches need sm_manage_platform.
 */

namespace StarMall;

defined( 'ABSPATH' ) || exit;

final class Settings_Form {

	public const TEXT = array( 'mall_name', 'operator', 'address', 'address_en', 'email', 'map_query', 'latitude', 'longitude', 'email_from_name' );
	public const TEXTAREA = array( 'tagline_fr', 'tagline_en', 'directions_fr', 'directions_en', 'parking_fr', 'parking_en', 'hours_note_fr', 'hours_note_en', 'hero_title_fr', 'hero_title_en', 'hero_text_fr', 'hero_text_en', 'about_title_fr', 'about_title_en', 'about_text_fr', 'about_text_en', 'legal_fr', 'legal_en', 'privacy_fr', 'privacy_en' );
	public const SECTIONS = array( 'discover', 'stores', 'promotions', 'events', 'dining', 'brands', 'visit', 'social', 'newsletter' );

	public static function save( array $in ): void {
		Stores::require_cap( 'sm_manage_content' );
		$errors = array();
		$out    = array();

		foreach ( self::TEXT as $k ) {
			$out[ $k ] = sanitize_text_field( $in[ $k ] ?? '' );
		}
		foreach ( self::TEXTAREA as $k ) {
			$out[ $k ] = sanitize_textarea_field( $in[ $k ] ?? '' );
		}
		if ( '' !== $out['email'] && ! is_email( $out['email'] ) ) {
			$errors['email'] = sm_t( 'Adresse e-mail invalide.', 'Invalid email address.' );
		}
		foreach ( array( 'latitude', 'longitude' ) as $k ) {
			if ( '' !== $out[ $k ] && ! is_numeric( $out[ $k ] ) ) {
				$errors[ $k ] = sm_t( 'Nombre décimal attendu.', 'Decimal number expected.' );
			}
		}
		foreach ( array( 'phone', 'whatsapp' ) as $k ) {
			$p = sm_normalize_phone( (string) ( $in[ $k ] ?? '' ) );
			if ( false === $p ) {
				$errors[ $k ] = sm_t( 'Numéro camerounais invalide.', 'Invalid Cameroon number.' );
			}
			$out[ $k ] = (string) $p;
		}

		// Opening hours, one row per line: "Lundi – Samedi | Monday – Saturday | 09:00 | 21:00".
		$rows = array();
		foreach ( preg_split( '/\r?\n/', (string) ( $in['hours_rows'] ?? '' ) ) as $n => $line ) {
			if ( '' === trim( $line ) ) {
				continue;
			}
			$p = array_map( 'trim', explode( '|', $line ) );
			if ( count( $p ) !== 4 || ! preg_match( '/^\d{2}:\d{2}$/', $p[2] ) || ! preg_match( '/^\d{2}:\d{2}$/', $p[3] ) ) {
				$errors['hours_rows'] = sprintf( sm_t( 'Ligne %d : format attendu « Jours FR | Days EN | 09:00 | 21:00 ».', 'Line %d: expected "Jours FR | Days EN | 09:00 | 21:00".' ), $n + 1 );
				break;
			}
			$rows[] = array_map( 'sanitize_text_field', $p );
		}
		$out['hours']           = $rows;
		$out['hours_confirmed'] = empty( $in['hours_confirmed'] ) ? 0 : 1;

		$social = array();
		foreach ( array_keys( (array) Settings::get( 'social', array() ) ) as $net ) {
			$url = trim( (string) ( $in['social'][ $net ] ?? '' ) );
			if ( '' !== $url && ! wp_http_validate_url( $url ) ) {
				$errors[ 'social_' . $net ] = sm_t( 'Adresse web invalide.', 'Invalid web address.' );
			}
			$social[ $net ] = esc_url_raw( $url );
		}
		$out['social'] = $social;

		$sections = array();
		foreach ( self::SECTIONS as $s ) {
			$sections[ $s ] = empty( $in['home_sections'][ $s ] ) ? 0 : 1;
		}
		$out['home_sections']        = $sections;
		$out['hero_image_is_render'] = empty( $in['hero_image_is_render'] ) ? 0 : 1;

		if ( current_user_can( 'sm_manage_platform' ) ) {
			$emails = array_filter( array_map( 'trim', preg_split( '/[\s,;]+/', (string) ( $in['notify_emails'] ?? '' ) ) ) );
			foreach ( $emails as $e ) {
				if ( ! is_email( $e ) ) {
					$errors['notify_emails'] = sprintf( sm_t( 'Adresse invalide : %s', 'Invalid address: %s' ), $e );
				}
			}
			$out['notify_emails'] = array_values( array_map( 'sanitize_email', $emails ) );
			$ga4                  = strtoupper( trim( (string) ( $in['ga4_id'] ?? '' ) ) );
			if ( '' !== $ga4 && ! preg_match( '/^G-[A-Z0-9]{4,15}$/', $ga4 ) ) {
				$errors['ga4_id'] = sm_t( 'Format attendu : G-XXXXXXX.', 'Expected format: G-XXXXXXX.' );
			}
			$out['ga4_id'] = $ga4;
			$pixel         = trim( (string) ( $in['meta_pixel_id'] ?? '' ) );
			if ( '' !== $pixel && ! preg_match( '/^\d{6,20}$/', $pixel ) ) {
				$errors['meta_pixel_id'] = sm_t( 'Identifiant numérique attendu.', 'Numeric ID expected.' );
			}
			$out['meta_pixel_id']               = $pixel;
			$out['gsc_verification']            = preg_replace( '/[^A-Za-z0-9_\-]/', '', (string) ( $in['gsc_verification'] ?? '' ) );
			$out['consent_required']            = empty( $in['consent_required'] ) ? 0 : 1;
			$out['tenant_products_need_review'] = empty( $in['tenant_products_need_review'] ) ? 0 : 1;
			$out['expiry_warning_days']         = max( 1, min( 14, (int) ( $in['expiry_warning_days'] ?? 3 ) ) );
		}

		if ( $errors ) {
			throw new Validation_Error( $errors );
		}

		// Social gallery: mall-owned images (with rights to publish), newest first, 12 max.
		$gallery = array_map( 'intval', (array) Settings::get( 'social_gallery', array() ) );
		$remove  = array_map( 'intval', (array) ( $in['social_remove'] ?? array() ) );
		$gallery = array_values( array_diff( $gallery, $remove ) );
		$gallery = array_slice( array_merge( Uploads::handle_multiple( 'social_images', 0, 12 ), $gallery ), 0, 12 );
		$out['social_gallery'] = $gallery;

		$hero = Uploads::handle( 'hero_image', 0, 'hero' );
		if ( $hero ) {
			$out['hero_image_id'] = $hero;
		}
		Settings::update( $out );
		Activity_Log::add( 'settings.updated', 'settings', 0, 0, array( 'keys' => count( $out ) ) );
	}
}
