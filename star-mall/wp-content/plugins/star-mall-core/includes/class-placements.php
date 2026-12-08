<?php
/**
 * Scheduled promotional placements ("featured" slots) for stores, promotions
 * and events. A placement is a window of time on a slot; `sponsored` and
 * `package` mark paid placements so pricing can be introduced later without
 * any schema change. Nothing is charged by the platform.
 */

namespace StarMall;

defined( 'ABSPATH' ) || exit;

final class Placements {

	public static function slots(): array {
		return array(
			'home_hero'       => array( sm_t( "Accueil — mise en avant principale", 'Home — main highlight' ), array( 'promotion', 'event', 'store' ) ),
			'home_stores'     => array( sm_t( 'Accueil — boutiques à la une', 'Home — featured stores' ), array( 'store' ) ),
			'home_promotions' => array( sm_t( 'Accueil — offres à la une', 'Home — featured offers' ), array( 'promotion' ) ),
			'home_events'     => array( sm_t( 'Accueil — événements à la une', 'Home — featured events' ), array( 'event' ) ),
			'category'        => array( sm_t( "Catégorie — en tête de l'annuaire", 'Category — top of directory' ), array( 'store' ) ),
			'offers_top'      => array( sm_t( 'Page Offres — en tête', 'Offers page — top' ), array( 'promotion' ) ),
		);
	}

	public static function init(): void {}

	/** Object IDs currently placed on a slot (optionally for a store category). */
	public static function active_ids( string $slot, string $object_type, int $term_id = 0 ): array {
		global $wpdb;
		$now = current_time( 'mysql', true );
		$sql = 'SELECT object_id FROM ' . sm_table( 'placements' ) . ' WHERE slot = %s AND object_type = %s AND starts_at <= %s AND ends_at >= %s';
		$p   = array( $slot, $object_type, $now, $now );
		if ( $term_id ) {
			$sql .= ' AND term_id = %d';
			$p[]  = $term_id;
		}
		$sql .= ' ORDER BY sponsored DESC, priority ASC, id ASC';
		return array_map( 'intval', $wpdb->get_col( $wpdb->prepare( $sql, $p ) ) ); // phpcs:ignore
	}

	public static function all(): array {
		Stores::require_cap( 'sm_manage_campaigns' );
		global $wpdb;
		return $wpdb->get_results( 'SELECT * FROM ' . sm_table( 'placements' ) . ' WHERE ends_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 90 DAY) ORDER BY starts_at DESC' ); // phpcs:ignore
	}

	public static function save( array $in ): int {
		Stores::require_cap( 'sm_manage_campaigns' );
		$errors = array();
		$slots  = self::slots();
		$slot   = (string) ( $in['slot'] ?? '' );
		$type   = (string) ( $in['object_type'] ?? '' );
		if ( ! isset( $slots[ $slot ] ) || ! in_array( $type, $slots[ $slot ][1], true ) ) {
			$errors['slot'] = sm_t( 'Emplacement non compatible avec ce contenu.', 'Slot not compatible with this content.' );
		}
		$object_id = (int) ( $in['object_id'] ?? 0 );
		$map       = array( 'store' => Post_Types::STORE, 'promotion' => Post_Types::PROMOTION, 'event' => Post_Types::EVENT );
		if ( ! isset( $map[ $type ] ) || $map[ $type ] !== get_post_type( $object_id ) ) {
			$errors['object_id'] = sm_t( 'Choisissez un contenu.', 'Choose an item.' );
		}
		$term_id = 'category' === $slot ? Content_Form::term( $in, 'term_id', 'sm_store_cat', $errors ) : 0;
		$start   = sm_parse_local_datetime( (string) ( $in['start'] ?? '' ) );
		$end     = sm_parse_local_datetime( (string) ( $in['end'] ?? '' ) );
		if ( ! $start || ! $end || $end <= $start ) {
			$errors['end'] = sm_t( 'Période invalide.', 'Invalid period.' );
		}
		if ( $errors ) {
			throw new Validation_Error( $errors );
		}
		global $wpdb;
		$wpdb->insert(
			sm_table( 'placements' ),
			array(
				'slot'        => $slot,
				'object_type' => $type,
				'object_id'   => $object_id,
				'term_id'     => $term_id,
				'starts_at'   => gmdate( 'Y-m-d H:i:s', $start ),
				'ends_at'     => gmdate( 'Y-m-d H:i:s', $end ),
				'priority'    => max( 0, min( 99, (int) ( $in['priority'] ?? 10 ) ) ),
				'sponsored'   => empty( $in['sponsored'] ) ? 0 : 1,
				'package'     => sanitize_text_field( $in['package'] ?? '' ),
				'notes'       => sanitize_textarea_field( $in['notes'] ?? '' ),
				'created_by'  => get_current_user_id(),
				'created_at'  => current_time( 'mysql', true ),
			)
		);
		$id = (int) $wpdb->insert_id;
		Activity_Log::add( 'placement.saved', $type, $object_id, Tenancy::store_of( $object_id ), array( 'slot' => $slot ) );
		return $id;
	}

	public static function delete( int $id ): void {
		Stores::require_cap( 'sm_manage_campaigns' );
		global $wpdb;
		$wpdb->delete( sm_table( 'placements' ), array( 'id' => $id ) );
		Activity_Log::add( 'placement.deleted', 'placement', $id );
	}
}
