<?php
/**
 * Notifications: an in-app inbox (tenant store or mall staff) plus delivery
 * channels. Email is implemented with wp_mail(); further channels (WhatsApp,
 * SMS) register through the `sm_notification_channels` filter and receive the
 * same message array, so no caller changes when a channel is added.
 */

namespace StarMall;

defined( 'ABSPATH' ) || exit;

final class Notifications {

	/**
	 * Notify a store's users.
	 *
	 * @param array $msg { type, title_fr, title_en, body_fr, body_en, link }
	 */
	public static function to_store( int $store_id, array $msg ): void {
		self::store_inbox( 'store', $store_id, $msg );
		$emails = array();
		foreach ( Tenancy::store_users( $store_id ) as $u ) {
			if ( 'active' === Tenancy::user_status( $u->ID ) ) {
				$emails[ $u->user_email ] = (string) get_user_meta( $u->ID, 'sm_locale', true ) ?: 'fr';
			}
		}
		foreach ( $emails as $email => $locale ) {
			self::deliver( $email, $locale, $msg );
		}
	}

	/** Notify mall management (inbox + configured addresses). */
	public static function to_mall( array $msg ): void {
		self::store_inbox( 'mall', 0, $msg );
		foreach ( Settings::notify_recipients() as $email ) {
			self::deliver( $email, 'fr', $msg );
		}
	}

	/** Direct email to one address (e.g. an applicant without an account yet). */
	public static function to_email( string $email, string $locale, array $msg ): void {
		self::deliver( $email, $locale, $msg );
	}

	private static function store_inbox( string $audience, int $store_id, array $msg ): void {
		global $wpdb;
		$wpdb->insert(
			sm_table( 'notifications' ),
			array(
				'audience'   => $audience,
				'store_id'   => $store_id,
				'type'       => $msg['type'] ?? 'info',
				'title'      => wp_json_encode( array( 'fr' => $msg['title_fr'] ?? '', 'en' => $msg['title_en'] ?? '' ) ),
				'body'       => wp_json_encode( array( 'fr' => $msg['body_fr'] ?? '', 'en' => $msg['body_en'] ?? '' ) ),
				'link'       => $msg['link'] ?? '',
				'read_by'    => '',
				'created_at' => current_time( 'mysql', true ),
			)
		);
	}

	private static function deliver( string $email, string $locale, array $msg ): void {
		$channels = apply_filters(
			'sm_notification_channels',
			array( 'email' => array( __CLASS__, 'send_email' ) )
		);
		foreach ( $channels as $callback ) {
			if ( is_callable( $callback ) ) {
				call_user_func( $callback, $email, $locale, $msg );
			}
		}
	}

	public static function send_email( string $email, string $locale, array $msg ): void {
		if ( ! is_email( $email ) ) {
			return;
		}
		$en      = 'en' === $locale;
		$title   = $en ? ( $msg['title_en'] ?? $msg['title_fr'] ) : $msg['title_fr'];
		$body    = $en ? ( $msg['body_en'] ?? $msg['body_fr'] ?? '' ) : ( $msg['body_fr'] ?? '' );
		$link    = ! empty( $msg['link'] ) ? I18n::url_for( ltrim( wp_make_link_relative( $msg['link'] ), '/' ), $en ? 'en' : 'fr' ) : '';
		$name    = (string) Settings::get( 'email_from_name', 'STAR Mall' );
		$text    = $body . ( $link ? "\n\n" . $link : '' ) . "\n\n— " . $name;
		$headers = array( 'Content-Type: text/plain; charset=UTF-8' );
		wp_mail( $email, '[' . $name . '] ' . $title, $text, $headers );
	}

	/** Inbox for the current user (their store, or the mall when staff). */
	public static function inbox( string $audience, int $store_id, int $limit = 30 ): array {
		global $wpdb;
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT * FROM ' . sm_table( 'notifications' ) . ' WHERE audience = %s AND store_id = %d ORDER BY id DESC LIMIT %d', // phpcs:ignore
				$audience,
				$store_id,
				$limit
			)
		);
		$uid  = get_current_user_id();
		foreach ( $rows as $r ) {
			$t         = json_decode( $r->title, true ) ?: array();
			$b         = json_decode( (string) $r->body, true ) ?: array();
			$r->title  = 'en' === sm_lang() && ! empty( $t['en'] ) ? $t['en'] : ( $t['fr'] ?? '' );
			$r->body   = 'en' === sm_lang() && ! empty( $b['en'] ) ? $b['en'] : ( $b['fr'] ?? '' );
			$r->unread = ! in_array( (string) $uid, explode( ',', (string) $r->read_by ), true );
		}
		return $rows;
	}

	public static function unread_count( string $audience, int $store_id ): int {
		global $wpdb;
		$uid = (string) get_current_user_id();
		return (int) $wpdb->get_var(
			$wpdb->prepare(
				'SELECT COUNT(*) FROM ' . sm_table( 'notifications' ) . " WHERE audience = %s AND store_id = %d AND created_at > DATE_SUB(UTC_TIMESTAMP(), INTERVAL 60 DAY) AND FIND_IN_SET(%s, read_by) = 0", // phpcs:ignore
				$audience,
				$store_id,
				$uid
			)
		);
	}

	public static function mark_all_read( string $audience, int $store_id ): void {
		global $wpdb;
		$uid = (string) get_current_user_id();
		$wpdb->query(
			$wpdb->prepare(
				'UPDATE ' . sm_table( 'notifications' ) . " SET read_by = TRIM(BOTH ',' FROM CONCAT(read_by, ',', %s)) WHERE audience = %s AND store_id = %d AND FIND_IN_SET(%s, read_by) = 0", // phpcs:ignore
				$uid,
				$audience,
				$store_id,
				$uid
			)
		);
	}
}
