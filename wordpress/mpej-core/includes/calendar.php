<?php
/**
 * Calendar helpers: .ics download and Google Calendar links for events.
 */

defined( 'ABSPATH' ) || exit;

function mpej_ics_url( $id ) {
	return add_query_arg( 'mpej_ics', (int) $id, home_url( '/' ) );
}

function mpej_google_calendar_url( $id ) {
	$start = mpej_event_date( $id );
	if ( ! $start ) {
		return '';
	}
	$end = mpej_event_date( $id, 'end' );
	$end = $end ? $end : $start->modify( '+2 hours' );
	$utc = new DateTimeZone( 'UTC' );
	return add_query_arg(
		array(
			'action'   => 'TEMPLATE',
			'text'     => rawurlencode( get_the_title( $id ) ),
			'dates'    => $start->setTimezone( $utc )->format( 'Ymd\THis\Z' ) . '/' . $end->setTimezone( $utc )->format( 'Ymd\THis\Z' ),
			'details'  => rawurlencode( wp_strip_all_tags( get_the_excerpt( $id ) ) . "\n" . get_permalink( $id ) ),
			'location' => rawurlencode( get_post_meta( $id, '_mpej_map_query', true ) ? get_post_meta( $id, '_mpej_map_query', true ) : mpej_setting( 'address' ) ),
		),
		'https://calendar.google.com/calendar/render'
	);
}

add_action(
	'template_redirect',
	function () {
		if ( empty( $_GET['mpej_ics'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		$id = absint( $_GET['mpej_ics'] ); // phpcs:ignore WordPress.Security.NonceVerification
		if ( 'mpej_event' !== get_post_type( $id ) || 'publish' !== get_post_status( $id ) ) {
			return;
		}
		$start = mpej_event_date( $id );
		if ( ! $start ) {
			return;
		}
		$end = mpej_event_date( $id, 'end' );
		$end = $end ? $end : $start->modify( '+2 hours' );
		$utc = new DateTimeZone( 'UTC' );
		$esc = function ( $s ) {
			return str_replace( array( '\\', ';', ',', "\r\n", "\n" ), array( '\\\\', '\;', '\,', '\n', '\n' ), wp_strip_all_tags( (string) $s ) );
		};
		$lines = array(
			'BEGIN:VCALENDAR',
			'VERSION:2.0',
			'PRODID:-//MPEJ//Events//FR',
			'CALSCALE:GREGORIAN',
			'BEGIN:VEVENT',
			'UID:mpej-event-' . $id . '@' . wp_parse_url( home_url(), PHP_URL_HOST ),
			'DTSTAMP:' . gmdate( 'Ymd\THis\Z' ),
			'DTSTART:' . $start->setTimezone( $utc )->format( 'Ymd\THis\Z' ),
			'DTEND:' . $end->setTimezone( $utc )->format( 'Ymd\THis\Z' ),
			'SUMMARY:' . $esc( get_the_title( $id ) ),
			'DESCRIPTION:' . $esc( get_the_excerpt( $id ) . "\n" . get_permalink( $id ) ),
			'LOCATION:' . $esc( get_post_meta( $id, '_mpej_map_query', true ) ? get_post_meta( $id, '_mpej_map_query', true ) : mpej_setting( 'address' ) ),
			'URL:' . get_permalink( $id ),
			'END:VEVENT',
			'END:VCALENDAR',
		);
		nocache_headers();
		header( 'Content-Type: text/calendar; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=evenement-' . $id . '.ics' );
		echo implode( "\r\n", $lines ); // phpcs:ignore WordPress.Security.EscapeOutput
		exit;
	}
);
