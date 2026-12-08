<?php
/**
 * Global helpers shared by the plugin and the theme.
 */

defined( 'ABSPATH' ) || exit;

/** Current public language: 'fr' (default) or 'en'. */
function sm_lang(): string {
	return \StarMall\I18n::lang();
}

/** Inline bilingual string: sm_t( 'Bonjour', 'Hello' ). Escape on output as usual. */
function sm_t( string $fr, string $en ): string {
	return 'en' === sm_lang() ? $en : $fr;
}

/** Echo an escaped bilingual string. */
function sm_e( string $fr, string $en ): void {
	echo esc_html( sm_t( $fr, $en ) );
}

/**
 * Localized field of a post. French lives in the native fields (title, excerpt, content)
 * or in `_sm_{field}`; English in `_sm_{field}_en`, falling back to French.
 */
function sm_field( $post, string $field ): string {
	$post = get_post( $post );
	if ( ! $post ) {
		return '';
	}
	if ( 'en' === sm_lang() ) {
		$en = (string) get_post_meta( $post->ID, '_sm_' . $field . '_en', true );
		if ( '' !== trim( $en ) ) {
			return $en;
		}
	}
	switch ( $field ) {
		case 'title':
			return get_the_title( $post );
		case 'excerpt':
			return (string) $post->post_excerpt;
		case 'content':
			return (string) $post->post_content;
		default:
			return (string) get_post_meta( $post->ID, '_sm_' . $field, true );
	}
}

/** Localized term name (English name stored in term meta `name_en`). */
function sm_term_name( $term ): string {
	$term = get_term( $term );
	if ( ! $term || is_wp_error( $term ) ) {
		return '';
	}
	if ( 'en' === sm_lang() ) {
		$en = (string) get_term_meta( $term->term_id, 'name_en', true );
		if ( '' !== $en ) {
			return $en;
		}
	}
	return $term->name;
}

/** Prefixed custom table name. */
function sm_table( string $name ): string {
	global $wpdb;
	return $wpdb->prefix . 'sm_' . $name;
}

/** Store (sm_store post ID) assigned to a user, or 0. */
function sm_user_store_id( $user_id = 0 ): int {
	$user_id = $user_id ? (int) $user_id : get_current_user_id();
	return $user_id ? (int) get_user_meta( $user_id, 'sm_store_id', true ) : 0;
}

/** True for the two tenant roles. */
function sm_is_tenant_user( $user = null ): bool {
	$user = $user ? $user : wp_get_current_user();
	return $user && $user->exists() && (bool) array_intersect( array( 'sm_tenant_owner', 'sm_tenant_staff' ), (array) $user->roles );
}

/** Platform settings (see Settings::defaults()). */
function sm_setting( string $key, $default = null ) {
	return \StarMall\Settings::get( $key, $default );
}

/** Amount in XAF: "25 000 FCFA". */
function sm_format_xaf( $amount ): string {
	if ( '' === $amount || null === $amount ) {
		return '';
	}
	return number_format( (float) $amount, 0, ',', "\u{202F}" ) . "\u{00A0}FCFA";
}

/** Cameroon phone display: +237 6 50 46 36 36. */
function sm_format_phone( ?string $e164 ): string {
	$e164 = (string) $e164;
	if ( preg_match( '/^\+237(\d)(\d{2})(\d{2})(\d{2})(\d{2})$/', $e164, $m ) ) {
		return "+237 {$m[1]} {$m[2]} {$m[3]} {$m[4]} {$m[5]}";
	}
	return $e164;
}

/**
 * Normalise a Cameroon phone number to E.164 (+2376XXXXXXXX / +2372XXXXXXXX).
 * Returns '' for empty input and false when it cannot be read as a Cameroon number.
 *
 * @return string|false
 */
function sm_normalize_phone( string $raw ) {
	$digits = preg_replace( '/\D+/', '', $raw );
	if ( '' === $digits ) {
		return '';
	}
	if ( str_starts_with( $digits, '00237' ) ) {
		$digits = substr( $digits, 5 );
	} elseif ( str_starts_with( $digits, '237' ) && strlen( $digits ) === 12 ) {
		$digits = substr( $digits, 3 );
	}
	if ( preg_match( '/^[26]\d{8}$/', $digits ) ) {
		return '+237' . $digits;
	}
	return false;
}

/** wa.me link for an E.164 number. */
function sm_whatsapp_url( string $e164, string $text = '' ): string {
	$url = 'https://wa.me/' . preg_replace( '/\D+/', '', $e164 );
	return $text ? $url . '?text=' . rawurlencode( $text ) : $url;
}

/**
 * Format a UTC timestamp in Yaoundé time. Month and weekday names come from
 * built-in FR/EN tables, so dates read correctly without WordPress language packs.
 * Tokens: d (day), M (month name), Y (year), W (weekday name), H:i (time).
 */
function sm_date( $timestamp, string $pattern = 'd M Y' ): string {
	if ( ! $timestamp ) {
		return '';
	}
	$dt     = ( new DateTimeImmutable( '@' . (int) $timestamp ) )->setTimezone( new DateTimeZone( 'Africa/Douala' ) );
	$months = 'en' === sm_lang()
		? array( 'January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December' )
		: array( 'janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre' );
	$days   = 'en' === sm_lang()
		? array( 'Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday' )
		: array( 'dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi' );
	$map    = array(
		'd'   => $dt->format( 'j' ) . ( 'fr' === sm_lang() && '1' === $dt->format( 'j' ) ? 'er' : '' ),
		'M'   => $months[ (int) $dt->format( 'n' ) - 1 ],
		'm3'  => mb_substr( $months[ (int) $dt->format( 'n' ) - 1 ], 0, 3 ),
		'Y'   => $dt->format( 'Y' ),
		'W'   => $days[ (int) $dt->format( 'w' ) ],
		'H:i' => $dt->format( 'H:i' ),
	);
	return strtr( $pattern, $map );
}

/** Time only (24h) in Yaoundé time. */
function sm_time( $timestamp ): string {
	return $timestamp ? wp_date( 'H:i', (int) $timestamp, new DateTimeZone( 'Africa/Douala' ) ) : '';
}

/** Convert a datetime-local value (Yaoundé time) to a UTC timestamp; 0 if invalid. */
function sm_parse_local_datetime( string $value ): int {
	$value = trim( $value );
	if ( '' === $value ) {
		return 0;
	}
	try {
		$dt = new DateTimeImmutable( $value, new DateTimeZone( 'Africa/Douala' ) );
		return $dt->getTimestamp();
	} catch ( Exception $e ) {
		return 0;
	}
}

/** UTC timestamp to a datetime-local input value (Yaoundé time). */
function sm_local_input( $timestamp ): string {
	return $timestamp ? wp_date( 'Y-m-d\TH:i', (int) $timestamp, new DateTimeZone( 'Africa/Douala' ) ) : '';
}

/** Image URL for an attachment ID at a size, '' when missing. */
function sm_img_url( $attachment_id, string $size = 'large' ): string {
	if ( ! $attachment_id ) {
		return '';
	}
	$src = wp_get_attachment_image_url( (int) $attachment_id, $size );
	return $src ? $src : '';
}

/** Client IP used for rate limiting (not stored in clear). */
function sm_client_ip(): string {
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '0.0.0.0';
	return $ip;
}

/**
 * Fixed-window rate limit backed by transients.
 * Returns true when the action is allowed.
 */
function sm_rate_limit( string $bucket, int $max, int $window_seconds ): bool {
	$key   = 'sm_rl_' . md5( $bucket . '|' . sm_client_ip() );
	$count = (int) get_transient( $key );
	if ( $count >= $max ) {
		return false;
	}
	set_transient( $key, $count + 1, $window_seconds );
	return true;
}
