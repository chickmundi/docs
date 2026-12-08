<?php
/**
 * Newsletter subscriptions with recorded consent and a one-click unsubscribe
 * token. Sending is left to the mall's email tool: subscribers are exported as
 * CSV (with unsubscribe links) from /mall-management/newsletter/.
 */

namespace StarMall;

defined( 'ABSPATH' ) || exit;

final class Newsletter {

	public const TOPICS = array( 'promotions', 'events', 'stores', 'news' );

	public static function topic_label( string $t ): string {
		$l = array(
			'promotions' => array( 'Promotions', 'Promotions' ),
			'events'     => array( 'Événements', 'Events' ),
			'stores'     => array( 'Nouvelles boutiques', 'New stores' ),
			'news'       => array( 'Actualités shopping', 'Shopping news' ),
		);
		return isset( $l[ $t ] ) ? sm_t( $l[ $t ][0], $l[ $t ][1] ) : $t;
	}

	public static function consent_text(): string {
		return sm_t(
			"J'accepte de recevoir les actualités de STAR Mall par e-mail. Je peux me désabonner à tout moment grâce au lien présent dans chaque message.",
			'I agree to receive STAR Mall news by email. I can unsubscribe at any time using the link in every message.'
		);
	}

	public static function subscribe( array $in ): void {
		$email = sanitize_email( $in['email'] ?? '' );
		if ( ! is_email( $email ) ) {
			throw new Validation_Error( array( 'email' => sm_t( 'Adresse e-mail invalide.', 'Invalid email address.' ) ) );
		}
		if ( empty( $in['consent'] ) ) {
			throw new Validation_Error( array( 'consent' => sm_t( 'Cochez la case de consentement.', 'Tick the consent box.' ) ) );
		}
		$topics = array_values( array_intersect( self::TOPICS, (array) ( $in['topics'] ?? self::TOPICS ) ) );
		global $wpdb;
		$table    = sm_table( 'subscribers' );
		$existing = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE email = %s", $email ) ); // phpcs:ignore
		$token    = $existing ? $existing->token : bin2hex( random_bytes( 20 ) );
		$data     = array(
			'email'           => $email,
			'locale'          => sm_lang(),
			'topics'          => implode( ',', $topics ? $topics : self::TOPICS ),
			'consent_text'    => self::consent_text(),
			'consent_at'      => current_time( 'mysql', true ),
			'token'           => $token,
			'status'          => 'active',
			'unsubscribed_at' => null,
		);
		if ( $existing ) {
			$wpdb->update( $table, $data, array( 'id' => $existing->id ) );
		} else {
			$data['created_at'] = current_time( 'mysql', true );
			$wpdb->insert( $table, $data );
		}
		Notifications::to_email(
			$email,
			sm_lang(),
			array(
				'title_fr' => 'Bienvenue dans la newsletter STAR Mall',
				'title_en' => 'Welcome to the STAR Mall newsletter',
				'body_fr'  => "Merci ! Vous recevrez nos promotions, événements et nouveautés.\n\nSe désabonner : " . self::unsubscribe_url( $token, 'fr' ),
				'body_en'  => "Thank you! You will receive our promotions, events and news.\n\nUnsubscribe: " . self::unsubscribe_url( $token, 'en' ),
			)
		);
	}

	public static function unsubscribe_url( string $token, string $lang ): string {
		return I18n::url_for( 'newsletter/unsubscribe/?token=' . rawurlencode( $token ), $lang );
	}

	public static function find_by_token( string $token ): ?object {
		if ( ! preg_match( '/^[a-f0-9]{40}$/', $token ) ) {
			return null;
		}
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . sm_table( 'subscribers' ) . ' WHERE token = %s', $token ) ) ?: null; // phpcs:ignore
	}

	public static function unsubscribe( string $token ): bool {
		$row = self::find_by_token( $token );
		if ( ! $row ) {
			return false;
		}
		global $wpdb;
		$wpdb->update(
			sm_table( 'subscribers' ),
			array( 'status' => 'unsubscribed', 'unsubscribed_at' => current_time( 'mysql', true ) ),
			array( 'id' => $row->id )
		);
		return true;
	}

	public static function list( string $status = 'active' ): array {
		Stores::require_cap( 'sm_manage_newsletter' );
		global $wpdb;
		return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . sm_table( 'subscribers' ) . ' WHERE status = %s ORDER BY id DESC', $status ) ); // phpcs:ignore
	}

	/** CSV export; cells that could be read as formulas are neutralised. */
	public static function export_csv(): void {
		$rows = self::list( 'active' );
		$safe = static function ( $v ) {
			$v = (string) $v;
			return preg_match( '/^[=+\-@\t\r]/', $v ) ? "'" . $v : $v;
		};
		nocache_headers();
		header( 'Content-Type: text/csv; charset=UTF-8' );
		header( 'Content-Disposition: attachment; filename="starmall-newsletter-' . gmdate( 'Y-m-d' ) . '.csv"' );
		$out = fopen( 'php://output', 'w' );
		fwrite( $out, "\xEF\xBB\xBF" );
		fputcsv( $out, array( 'email', 'locale', 'topics', 'consent_at_utc', 'unsubscribe_url' ) );
		foreach ( $rows as $r ) {
			fputcsv( $out, array_map( $safe, array( $r->email, $r->locale, $r->topics, $r->consent_at, self::unsubscribe_url( $r->token, $r->locale ) ) ) );
		}
		fclose( $out );
		Activity_Log::add( 'newsletter.exported', 'newsletter', 0, 0, array( 'count' => count( $rows ) ) );
		exit;
	}
}
