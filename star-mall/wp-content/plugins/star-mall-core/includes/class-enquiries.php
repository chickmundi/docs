<?php
/**
 * Visitor enquiries to a store (product, service, event registration, contact)
 * or to the mall. A store only ever sees its own enquiries.
 */

namespace StarMall;

defined( 'ABSPATH' ) || exit;

final class Enquiries {

	public const STATUSES = array( 'new', 'in_progress', 'closed' );

	public static function status_label( string $s ): string {
		$l = array(
			'new'         => array( 'Nouvelle', 'New' ),
			'in_progress' => array( 'En cours', 'In progress' ),
			'closed'      => array( 'Traitée', 'Closed' ),
		);
		return isset( $l[ $s ] ) ? sm_t( $l[ $s ][0], $l[ $s ][1] ) : $s;
	}

	public static function type_label( string $t ): string {
		$l = array(
			'contact' => array( 'Contact', 'Contact' ),
			'product' => array( 'Produit', 'Product' ),
			'service' => array( 'Service', 'Service' ),
			'event'   => array( 'Inscription événement', 'Event registration' ),
			'promotion' => array( 'Promotion', 'Promotion' ),
			'order'   => array( 'Commande', 'Order' ),
			'booking' => array( 'Réservation', 'Booking' ),
			'leasing' => array( 'Location d’espace', 'Space leasing' ),
		);
		return isset( $l[ $t ] ) ? sm_t( $l[ $t ][0], $l[ $t ][1] ) : $t;
	}

	/** Public submission (validated, rate-limited by the caller). */
	public static function submit( array $in ): int {
		$errors = array();
		$name   = sanitize_text_field( $in['name'] ?? '' );
		$email  = sanitize_email( $in['email'] ?? '' );
		$phone  = sm_normalize_phone( sanitize_text_field( $in['phone'] ?? '' ) );
		$msg    = sanitize_textarea_field( $in['message'] ?? '' );
		if ( '' === $name ) {
			$errors['name'] = sm_t( 'Indiquez votre nom.', 'Enter your name.' );
		}
		if ( '' === $email && ! $phone ) {
			$errors['email'] = sm_t( 'Laissez un e-mail ou un numéro de téléphone.', 'Leave an email or a phone number.' );
		} elseif ( '' !== trim( (string) ( $in['email'] ?? '' ) ) && ! is_email( $email ) ) {
			$errors['email'] = sm_t( 'Adresse e-mail invalide.', 'Invalid email address.' );
		}
		if ( false === $phone ) {
			$errors['phone'] = sm_t( 'Numéro camerounais attendu.', 'Cameroon number expected.' );
		}
		$kind = in_array( $in['type'] ?? '', array( 'order', 'booking' ), true ) ? (string) $in['type'] : '';
		if ( 'leasing' === ( $in['type'] ?? '' ) ) {
			$in['store'] = '';
			$msg         = trim( Leasing::details( $in, $errors ) . ( '' !== $msg ? "\n\n" . sm_t( 'Message', 'Message' ) . ' : ' . $msg : '' ) );
		} elseif ( $kind ) {
			$details = self::request_details( $kind, $in, $errors );
			$msg     = trim( $details . ( '' !== $msg ? "\n\n" . $msg : '' ) );
		} elseif ( mb_strlen( $msg ) < 5 ) {
			$errors['message'] = sm_t( 'Écrivez votre message.', 'Write your message.' );
		}
		if ( empty( $in['consent'] ) ) {
			$errors['consent'] = sm_t( 'Votre accord est nécessaire pour traiter la demande.', 'Your consent is needed to handle the request.' );
		}
		// Target: a store (by slug) or the mall. Reference must match the store.
		$store_id = 0;
		if ( ! empty( $in['store'] ) ) {
			$store = get_page_by_path( sanitize_title( $in['store'] ), OBJECT, Post_Types::STORE );
			if ( ! $store || 'publish' !== $store->post_status ) {
				$errors['store'] = sm_t( 'Boutique introuvable.', 'Store not found.' );
			} else {
				$store_id = $store->ID;
			}
		}
		$ref_type = in_array( $in['ref_type'] ?? '', array( 'product', 'promotion', 'event' ), true ) ? $in['ref_type'] : '';
		$ref_id   = (int) ( $in['ref_id'] ?? 0 );
		if ( $ref_type && ( 'publish' !== get_post_status( $ref_id ) || Tenancy::store_of( $ref_id ) !== $store_id ) ) {
			$ref_type = '';
			$ref_id   = 0;
		}
		if ( $errors ) {
			throw new Validation_Error( $errors );
		}
		$type = in_array( $in['type'] ?? '', array( 'contact', 'product', 'service', 'event', 'promotion', 'order', 'booking', 'leasing' ), true ) ? $in['type'] : ( $ref_type ? $ref_type : 'contact' );
		if ( $kind && ! $store_id ) {
			$errors['store'] = sm_t( 'Boutique introuvable.', 'Store not found.' );
			throw new Validation_Error( $errors );
		}
		global $wpdb;
		$now = current_time( 'mysql', true );
		$wpdb->insert(
			sm_table( 'enquiries' ),
			array(
				'store_id'   => $store_id,
				'type'       => $type,
				'subject'    => sanitize_text_field( mb_substr( (string) ( $in['subject'] ?? '' ), 0, 190 ) ),
				'name'       => $name,
				'email'      => $email,
				'phone'      => $phone ? $phone : '',
				'message'    => $msg,
				'ref_type'   => $ref_type,
				'ref_id'     => $ref_id,
				'status'     => 'new',
				'locale'     => sm_lang(),
				'created_at' => $now,
				'updated_at' => $now,
			)
		);
		$id = (int) $wpdb->insert_id;
		Activity_Log::add( 'enquiry.received', 'enquiry', $id, $store_id );
		Stats::hit( 'enquiry', $store_id ? 'store' : 'mall', $store_id, $store_id );
		$msg_data = array(
			'type'     => 'enquiry.received',
			'title_fr' => 'Nouvelle demande de ' . $name,
			'title_en' => 'New enquiry from ' . $name,
			'body_fr'  => wp_trim_words( $msg, 40 ),
			'body_en'  => wp_trim_words( $msg, 40 ),
		);
		if ( $store_id ) {
			Notifications::to_store( $store_id, $msg_data + array( 'link' => home_url( '/tenant-portal/enquiries/' ) ) );
		} else {
			Notifications::to_mall( $msg_data + array( 'link' => home_url( '/mall-management/enquiries/' ) ) );
		}
		return $id;
	}

	/**
	 * Order or table-booking request: validated details turned into the first lines
	 * of the message the store receives (no payment, the store confirms).
	 */
	private static function request_details( string $kind, array $in, array &$errors ): string {
		$tz    = new \DateTimeZone( 'Africa/Douala' );
		$date  = sanitize_text_field( $in['date'] ?? '' );
		$time  = sanitize_text_field( $in['time'] ?? '' );
		$when  = null;
		if ( '' === $date ) {
			$errors['date'] = 'booking' === $kind ? sm_t( 'Choisissez une date.', 'Choose a date.' ) : '';
		} else {
			$when = \DateTime::createFromFormat( 'Y-m-d H:i', $date . ' ' . ( preg_match( '/^\d{2}:\d{2}$/', $time ) ? $time : '12:00' ), $tz );
			$today = new \DateTime( 'today', $tz );
			if ( ! $when || $when < $today ) {
				$errors['date'] = sm_t( 'Choisissez une date à venir.', 'Choose an upcoming date.' );
			} elseif ( $when > ( clone $today )->modify( '+90 days' ) ) {
				$errors['date'] = sm_t( 'Date trop lointaine (90 jours maximum).', 'Date too far ahead (90 days maximum).' );
			}
		}
		if ( 'booking' === $kind && ! preg_match( '/^\d{2}:\d{2}$/', $time ) ) {
			$errors['time'] = sm_t( 'Choisissez une heure.', 'Choose a time.' );
		}
		$errors = array_filter( $errors );
		$lines  = array();
		$fmt    = static fn( \DateTime $d ): string => wp_date( 'l j F Y', $d->getTimestamp(), $d->getTimezone() );
		if ( 'booking' === $kind ) {
			$guests = (int) ( $in['guests'] ?? 0 );
			if ( $guests < 1 || $guests > 30 ) {
				$errors['guests'] = sm_t( 'Entre 1 et 30 personnes.', 'Between 1 and 30 people.' );
			}
			$lines[] = sm_t( 'Demande de réservation', 'Booking request' ) . ' : ' . sprintf( sm_t( '%d personne(s)', '%d guest(s)' ), max( 0, $guests ) );
		} else {
			$qty  = (int) ( $in['qty'] ?? 1 );
			$pid  = (int) ( $in['ref_id'] ?? 0 );
			$item = $pid && Post_Types::PRODUCT === get_post_type( $pid ) && 'publish' === get_post_status( $pid ) ? sm_field( $pid, 'title' ) : sanitize_text_field( $in['subject'] ?? '' );
			if ( $qty < 1 || $qty > 99 ) {
				$errors['qty'] = sm_t( 'Quantité entre 1 et 99.', 'Quantity between 1 and 99.' );
			}
			if ( '' === $item ) {
				$errors['ref_id'] = sm_t( 'Choisissez un article.', 'Choose an item.' );
			}
			$lines[] = sm_t( 'Demande de commande', 'Order request' ) . ' : ' . max( 0, $qty ) . ' × ' . $item;
		}
		if ( $when ) {
			$lines[] = ( 'booking' === $kind ? sm_t( 'Le', 'On' ) : sm_t( 'Retrait souhaité le', 'Pick-up wanted on' ) ) . ' ' . $fmt( $when ) . ( preg_match( '/^\d{2}:\d{2}$/', $time ) ? ' ' . sm_t( 'à', 'at' ) . ' ' . $time : '' );
		}
		return implode( "\n", $lines );
	}

	/** Enquiries of the current tenant's store. */
	public static function for_tenant( string $status = '' ): array {
		$store_id = Tenancy::current_store_id( 'sm_tenant_enquiries' );
		return self::list( $store_id, $status );
	}

	/** Mall view: its own enquiries (store 0) or all. */
	public static function for_mall( string $scope = 'mall', string $status = '' ): array {
		Stores::require_cap( 'sm_manage_enquiries' );
		return self::list( 'all' === $scope ? -1 : 0, $status );
	}

	private static function list( int $store_id, string $status ): array {
		global $wpdb;
		$where  = array( '1=1' );
		$params = array();
		if ( $store_id >= 0 ) {
			$where[]  = 'store_id = %d';
			$params[] = $store_id;
		}
		if ( in_array( $status, self::STATUSES, true ) ) {
			$where[]  = 'status = %s';
			$params[] = $status;
		}
		$params[] = 300;
		return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . sm_table( 'enquiries' ) . ' WHERE ' . implode( ' AND ', $where ) . ' ORDER BY id DESC LIMIT %d', $params ) ); // phpcs:ignore
	}

	/** Update status/note; the caller's scope decides which rows it may touch. */
	public static function update( int $id, string $status, string $note, bool $as_mall ): void {
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . sm_table( 'enquiries' ) . ' WHERE id = %d', $id ) ); // phpcs:ignore
		if ( ! $row ) {
			throw new Access_Denied();
		}
		if ( $as_mall ) {
			Stores::require_cap( 'sm_manage_enquiries' );
		} elseif ( (int) $row->store_id !== Tenancy::current_store_id( 'sm_tenant_enquiries' ) ) {
			Activity_Log::add( 'security.denied', 'enquiry', $id );
			throw new Access_Denied();
		}
		if ( ! in_array( $status, self::STATUSES, true ) ) {
			throw new Validation_Error( array( 'status' => 'invalid' ) );
		}
		$wpdb->update(
			sm_table( 'enquiries' ),
			array(
				'status'        => $status,
				'internal_note' => sanitize_textarea_field( $note ),
				'updated_at'    => current_time( 'mysql', true ),
			),
			array( 'id' => $id )
		);
		Activity_Log::add( 'enquiry.updated', 'enquiry', $id, (int) $row->store_id, array( 'status' => $status ) );
	}

	public static function count_new( int $store_id ): int {
		global $wpdb;
		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . sm_table( 'enquiries' ) . " WHERE store_id = %d AND status = 'new'", $store_id ) ); // phpcs:ignore
	}
}
