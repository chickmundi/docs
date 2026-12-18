<?php
/**
 * 301 redirects from the old Wix URLs (editable in LLPS → Business Info).
 */

defined( 'ABSPATH' ) || exit;

class LLPS_Redirects {

	public static function init(): void {
		add_action( 'template_redirect', array( __CLASS__, 'maybe_redirect' ), 1 );
	}

	public static function rules(): array {
		$rules = array();
		foreach ( LLPS_Meta_Boxes::pairs( (string) llps_get( 'redirects' ) ) as $pair ) {
			if ( '' !== $pair[0] && '' !== $pair[1] ) {
				$rules[ '/' . trim( $pair[0], '/' ) ] = $pair[1];
			}
		}
		return apply_filters( 'llps_redirects', $rules );
	}

	/** Resolve a request path to a target, or '' when no rule matches. */
	public static function match( string $path ): string {
		$path = '/' . trim( $path, '/' );
		foreach ( self::rules() as $from => $to ) {
			if ( str_ends_with( $from, '/*' ) ) {
				$prefix = substr( $from, 0, -1 );
				if ( str_starts_with( $path . '/', $prefix ) && strlen( $path ) >= strlen( $prefix ) ) {
					$rest = substr( $path, strlen( $prefix ) );
					return trailingslashit( str_replace( '*', $rest, $to ) );
				}
			} elseif ( strtolower( $from ) === strtolower( $path ) ) {
				return $to;
			}
		}
		return '';
	}

	public static function maybe_redirect(): void {
		if ( ! is_404() ) {
			return;
		}
		$req    = isset( $_SERVER['REQUEST_URI'] ) ? wp_parse_url( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ), PHP_URL_PATH ) : '';
		$home   = wp_parse_url( home_url( '/' ), PHP_URL_PATH ) ?: '/';
		$path   = '/' . ltrim( substr( (string) $req, strlen( rtrim( $home, '/' ) ) ), '/' );
		$target = self::match( $path );
		if ( $target ) {
			wp_safe_redirect( str_starts_with( $target, 'http' ) ? $target : home_url( $target ), 301, 'LLPS' );
			exit;
		}
	}
}
