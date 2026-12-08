<?php
/**
 * First-party interaction counters (no cookies, no personal data): daily
 * totals of profile/promotion/event views and contact clicks per object.
 * These feed the tenant and mall dashboards; Google Analytics / Meta Pixel are
 * optional and only load after consent (see the theme).
 */

namespace StarMall;

defined( 'ABSPATH' ) || exit;

final class Stats {

	public const EVENTS = array(
		'view'            => array( 'Vues', 'Views' ),
		'promo_click'     => array( 'Clics sur promotions', 'Promotion clicks' ),
		'whatsapp_click'  => array( 'Clics WhatsApp', 'WhatsApp clicks' ),
		'phone_click'     => array( 'Appels', 'Calls' ),
		'website_click'   => array( 'Clics site web', 'Website clicks' ),
		'directions_click'=> array( 'Itinéraires', 'Directions' ),
		'enquiry'         => array( 'Demandes', 'Enquiries' ),
		'registration'    => array( 'Demandes de compte', 'Account applications' ),
		'chat'            => array( 'Questions à l’assistant', 'Assistant questions' ),
	);

	public static function init(): void {}

	public static function hit( string $event, string $object_type, int $object_id, int $store_id = 0 ): void {
		if ( ! isset( self::EVENTS[ $event ] ) || ! in_array( $object_type, array( 'store', 'promotion', 'event', 'product', 'mall' ), true ) ) {
			return;
		}
		global $wpdb;
		$day = wp_date( 'Y-m-d', null, new \DateTimeZone( 'Africa/Douala' ) );
		$wpdb->query(
			$wpdb->prepare(
				'INSERT INTO ' . sm_table( 'stats' ) . ' (day, event, object_type, object_id, store_id, hits) VALUES (%s, %s, %s, %d, %d, 1) ON DUPLICATE KEY UPDATE hits = hits + 1', // phpcs:ignore
				$day,
				$event,
				$object_type,
				$object_id,
				$store_id
			)
		);
	}

	/** Totals per event for a store (or the whole mall when $store_id is null) over N days. */
	public static function totals( ?int $store_id, int $days = 30 ): array {
		global $wpdb;
		$since = wp_date( 'Y-m-d', time() - $days * DAY_IN_SECONDS, new \DateTimeZone( 'Africa/Douala' ) );
		if ( null === $store_id ) {
			$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT event, SUM(hits) n FROM ' . sm_table( 'stats' ) . ' WHERE day >= %s GROUP BY event', $since ) ); // phpcs:ignore
		} else {
			$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT event, SUM(hits) n FROM ' . sm_table( 'stats' ) . ' WHERE day >= %s AND store_id = %d GROUP BY event', $since, $store_id ) ); // phpcs:ignore
		}
		$out = array_fill_keys( array_keys( self::EVENTS ), 0 );
		foreach ( $rows as $r ) {
			$out[ $r->event ] = (int) $r->n;
		}
		return $out;
	}

	/** Daily views and clicks for a chart. */
	public static function daily( ?int $store_id, int $days = 30 ): array {
		global $wpdb;
		$tz    = new \DateTimeZone( 'Africa/Douala' );
		$since = wp_date( 'Y-m-d', time() - ( $days - 1 ) * DAY_IN_SECONDS, $tz );
		$where = null === $store_id ? '' : $wpdb->prepare( ' AND store_id = %d', $store_id );
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT day, SUM(CASE WHEN event='view' THEN hits ELSE 0 END) v, SUM(CASE WHEN event<>'view' THEN hits ELSE 0 END) c FROM " . sm_table( 'stats' ) . " WHERE day >= %s {$where} GROUP BY day", $since ) ); // phpcs:ignore
		$map   = array();
		foreach ( $rows as $r ) {
			$map[ $r->day ] = array( (int) $r->v, (int) $r->c );
		}
		$out = array();
		for ( $i = $days - 1; $i >= 0; $i-- ) {
			$d     = wp_date( 'Y-m-d', time() - $i * DAY_IN_SECONDS, $tz );
			$out[] = array( 'day' => $d, 'views' => $map[ $d ][0] ?? 0, 'clicks' => $map[ $d ][1] ?? 0 );
		}
		return $out;
	}

	/** Top objects by views. */
	public static function top( string $object_type, int $days = 30, int $limit = 5 ): array {
		global $wpdb;
		$since = wp_date( 'Y-m-d', time() - $days * DAY_IN_SECONDS, new \DateTimeZone( 'Africa/Douala' ) );
		return $wpdb->get_results( $wpdb->prepare( 'SELECT object_id, SUM(hits) n FROM ' . sm_table( 'stats' ) . " WHERE day >= %s AND object_type = %s AND event = 'view' GROUP BY object_id ORDER BY n DESC LIMIT %d", $since, $object_type, $limit ) ); // phpcs:ignore
	}

	public static function prune(): void {
		global $wpdb;
		$wpdb->query( $wpdb->prepare( 'DELETE FROM ' . sm_table( 'stats' ) . ' WHERE day < %s', gmdate( 'Y-m-d', time() - 400 * DAY_IN_SECONDS ) ) ); // phpcs:ignore
	}
}
