<?php
/**
 * "Lease a space" requests: the options shown by the leasing wizard and the
 * validation that turns a submission into the enquiry the mall team receives.
 *
 * Units and budgets are demonstration values: edit them here (or through the
 * `sm_leasing_options` filter) once the mall confirms its real offer.
 */

namespace StarMall;

defined( 'ABSPATH' ) || exit;

final class Leasing {

	/** All choices, localized. */
	public static function options(): array {
		$o = array(
			'business' => array(
				'fashion'     => array( sm_t( 'Mode & accessoires', 'Fashion & accessories' ), 'bag' ),
				'food'        => array( sm_t( 'Restaurant & café', 'Restaurant & café' ), 'chat' ),
				'beauty'      => array( sm_t( 'Beauté & bien-être', 'Beauty & wellness' ), 'sparkle' ),
				'electronics' => array( sm_t( 'Électronique & téléphonie', 'Electronics & phones' ), 'globe' ),
				'services'    => array( sm_t( 'Services (banque, agence…)', 'Services (bank, agency…)' ), 'mail' ),
				'leisure'     => array( sm_t( 'Loisirs & enfants', 'Leisure & kids' ), 'sparkle' ),
				'popup'       => array( sm_t( 'Pop-up / stand éphémère', 'Pop-up / temporary stand' ), 'clock' ),
				'other'       => array( sm_t( 'Autre activité', 'Other activity' ), 'pin' ),
			),
			// [label, m², description, plan width ratio, plan depth ratio]
			'units'    => array(
				'kiosk'    => array( sm_t( 'Kiosque', 'Kiosk' ), 9, sm_t( 'Îlot dans l’allée centrale, idéal pour un pop-up ou un service.', 'Island in the main aisle, ideal for a pop-up or a service.' ), 3, 3 ),
				'shop-s'   => array( sm_t( 'Boutique S', 'Shop S' ), 30, sm_t( 'Une vitrine sur l’allée, parfaite pour une enseigne spécialisée.', 'One shop window on the aisle, perfect for a specialist brand.' ), 5, 6 ),
				'shop-m'   => array( sm_t( 'Boutique M', 'Shop M' ), 60, sm_t( 'Le format standard d’une enseigne de mode ou d’électronique.', 'The standard format for a fashion or electronics brand.' ), 7.5, 8 ),
				'shop-l'   => array( sm_t( 'Boutique L', 'Shop L' ), 120, sm_t( 'Grande surface de vente avec réserve.', 'Large sales floor with a stockroom.' ), 10, 12 ),
				'food'     => array( sm_t( 'Restauration', 'Food & beverage' ), 90, sm_t( 'Avec arrivée d’eau, extraction et espace salle.', 'With water supply, extraction and seating area.' ), 9, 10 ),
				'flagship' => array( sm_t( 'Flagship', 'Flagship' ), 250, sm_t( 'Emplacement premium en façade, double hauteur.', 'Premium frontage location, double height.' ), 15, 16.5 ),
			),
			'levels'   => array(
				'ground' => sm_t( 'Rez-de-chaussée', 'Ground floor' ),
				'first'  => sm_t( '1er étage', '1st floor' ),
				'second' => sm_t( '2e étage', '2nd floor' ),
				'any'    => sm_t( 'Pas de préférence', 'No preference' ),
			),
			'duration' => array(
				'popup' => sm_t( 'Éphémère (1 à 3 mois)', 'Pop-up (1 to 3 months)' ),
				'1y'    => sm_t( '1 an', '1 year' ),
				'3y'    => sm_t( '3 ans', '3 years' ),
				'6y'    => sm_t( '6 ans et plus', '6 years or more' ),
			),
			// Monthly in-mall marketing budget tiers, in FCFA.
			'budget'   => array(
				0       => sm_t( 'Pas de budget pour l’instant', 'No budget yet' ),
				100000  => '100 000 FCFA',
				250000  => '250 000 FCFA',
				500000  => '500 000 FCFA',
				1000000 => '1 000 000 FCFA',
				2000000 => sm_t( '2 000 000 FCFA et plus', '2,000,000 FCFA or more' ),
			),
			'marketing' => array(
				'screens'    => sm_t( 'Écrans digitaux du mall', 'Mall digital screens' ),
				'social'     => sm_t( 'Réseaux sociaux de STAR Mall', 'STAR Mall social media' ),
				'newsletter' => sm_t( 'Newsletter STAR Mall', 'STAR Mall newsletter' ),
				'events'     => sm_t( 'Animations & lancements', 'Events & launches' ),
				'atrium'     => sm_t( 'Stand dans l’atrium', 'Atrium stand' ),
				'website'    => sm_t( 'Mise en avant sur le site', 'Featured on the website' ),
			),
			'needs'     => array(
				'water'      => sm_t( 'Arrivée d’eau', 'Water supply' ),
				'extraction' => sm_t( 'Extraction / cuisine', 'Extraction / kitchen' ),
				'storage'    => sm_t( 'Réserve', 'Stockroom' ),
				'frontage'   => sm_t( 'Vitrine sur l’allée', 'Aisle frontage' ),
				'power'      => sm_t( 'Puissance électrique renforcée', 'Extra electrical power' ),
			),
		);
		return (array) apply_filters( 'sm_leasing_options', $o );
	}

	/**
	 * Validate a submission and build the first lines of the enquiry message.
	 *
	 * @param array $errors Collected field errors (by reference).
	 */
	public static function details( array $in, array &$errors ): string {
		$o    = self::options();
		$pick = static fn( string $k, array $list ) => isset( $in[ $k ], $list[ $in[ $k ] ] ) ? (string) $in[ $k ] : '';

		$business = $pick( 'business', $o['business'] );
		$brand    = sanitize_text_field( (string) ( $in['brand'] ?? '' ) );
		$company  = sanitize_text_field( (string) ( $in['company'] ?? '' ) );
		$activity = sanitize_textarea_field( (string) ( $in['activity'] ?? '' ) );
		$web      = esc_url_raw( (string) ( $in['website'] ?? '' ) );
		$unit     = $pick( 'unit', $o['units'] );
		$level    = $pick( 'level', $o['levels'] );
		$duration = $pick( 'duration', $o['duration'] );
		$budget   = isset( $in['budget'] ) && array_key_exists( (int) $in['budget'], $o['budget'] ) ? (int) $in['budget'] : -1;
		$opening  = sanitize_text_field( (string) ( $in['opening'] ?? '' ) );
		$stores   = max( 0, min( 9999, (int) ( $in['stores_count'] ?? 0 ) ) );
		$role     = sanitize_text_field( (string) ( $in['role'] ?? '' ) );
		$multi    = static fn( string $k, array $list ) => array_values( array_intersect( array_map( 'strval', (array) ( $in[ $k ] ?? array() ) ), array_keys( $list ) ) );
		$mkt      = $multi( 'marketing', $o['marketing'] );
		$needs    = $multi( 'needs', $o['needs'] );

		if ( '' === $business ) {
			$errors['business'] = sm_t( 'Choisissez votre type d’activité.', 'Choose your type of business.' );
		}
		if ( '' === $brand ) {
			$errors['brand'] = sm_t( 'Indiquez le nom de votre enseigne.', 'Enter your brand name.' );
		}
		if ( mb_strlen( $activity ) < 10 ) {
			$errors['activity'] = sm_t( 'Décrivez votre activité en quelques mots.', 'Describe your business in a few words.' );
		}
		if ( '' === $unit ) {
			$errors['unit'] = sm_t( 'Choisissez une surface.', 'Choose a space.' );
		}
		if ( '' === $duration ) {
			$errors['duration'] = sm_t( 'Choisissez une durée.', 'Choose a lease length.' );
		}
		$month = null;
		if ( ! preg_match( '/^(\d{4})-(\d{2})$/', $opening, $m ) || (int) $m[2] < 1 || (int) $m[2] > 12 ) {
			$errors['opening'] = sm_t( 'Choisissez le mois d’ouverture souhaité.', 'Choose the opening month you want.' );
		} else {
			$month = (int) $m[1] * 12 + (int) $m[2];
			$now   = (int) wp_date( 'Y' ) * 12 + (int) wp_date( 'n' );
			if ( $month < $now || $month > $now + 36 ) {
				$errors['opening'] = sm_t( 'Choisissez un mois dans les 3 prochaines années.', 'Choose a month within the next 3 years.' );
			}
		}
		if ( $budget < 0 ) {
			$errors['budget'] = sm_t( 'Indiquez votre budget marketing.', 'Tell us your marketing budget.' );
		}
		if ( '' === $company ) {
			$errors['company'] = sm_t( 'Indiquez votre société.', 'Enter your company.' );
		}

		$u     = $unit ? $o['units'][ $unit ] : null;
		$lines = array(
			sm_t( 'DEMANDE DE LOCATION D’ESPACE', 'SPACE LEASING REQUEST' ),
			sm_t( 'Enseigne', 'Brand' ) . ' : ' . $brand . ( $company ? ' (' . $company . ')' : '' ),
			sm_t( 'Activité', 'Business' ) . ' : ' . ( $business ? $o['business'][ $business ][0] : '' ),
			sm_t( 'Description', 'Description' ) . ' : ' . $activity,
		);
		if ( $web ) {
			$lines[] = sm_t( 'Site / réseaux', 'Website / social' ) . ' : ' . $web;
		}
		if ( $stores ) {
			$lines[] = sm_t( 'Points de vente existants', 'Existing stores' ) . ' : ' . $stores;
		}
		$lines[] = sm_t( 'Surface souhaitée', 'Space wanted' ) . ' : ' . ( $u ? $u[0] . ' — ' . $u[1] . ' m²' : '' ) . ( $level ? ' · ' . $o['levels'][ $level ] : '' );
		if ( $needs ) {
			$lines[] = sm_t( 'Besoins techniques', 'Technical needs' ) . ' : ' . implode( ', ', array_map( static fn( $k ) => $o['needs'][ $k ], $needs ) );
		}
		$lines[] = sm_t( 'Ouverture souhaitée', 'Opening wanted' ) . ' : ' . ( $month ? wp_date( 'F Y', (int) strtotime( $opening . '-01' ) ) : '' );
		$lines[] = sm_t( 'Durée', 'Lease length' ) . ' : ' . ( $duration ? $o['duration'][ $duration ] : '' );
		$lines[] = sm_t( 'Budget marketing / mois', 'Marketing budget / month' ) . ' : ' . ( $budget >= 0 ? $o['budget'][ $budget ] : '' );
		if ( $mkt ) {
			$lines[] = sm_t( 'Leviers marketing', 'Marketing channels' ) . ' : ' . implode( ', ', array_map( static fn( $k ) => $o['marketing'][ $k ], $mkt ) );
		}
		if ( $role ) {
			$lines[] = sm_t( 'Fonction du contact', 'Contact’s role' ) . ' : ' . $role;
		}
		return implode( "\n", $lines );
	}
}
