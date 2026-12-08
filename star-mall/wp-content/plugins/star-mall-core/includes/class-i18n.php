<?php
/**
 * Bilingual routing (French default, English under /en/).
 *
 * Design: one record per item with English fields stored beside the French ones
 * (`_sm_title_en`, `_sm_content_en`…), so a promotion or a store profile is
 * reviewed and approved once, whatever the language. The /en prefix is removed
 * from the request before WordPress parses it and added back to generated links.
 */

namespace StarMall;

defined( 'ABSPATH' ) || exit;

final class I18n {

	private static string $lang = 'fr';

	/** Path of the site root ("/" or "/subdir/"). */
	private static function base_path(): string {
		$home = (string) get_option( 'home' );
		$path = (string) wp_parse_url( $home, PHP_URL_PATH );
		return trailingslashit( '/' . ltrim( $path, '/' ) );
	}

	public static function boot(): void {
		if ( ( defined( 'WP_CLI' ) && WP_CLI ) || ( defined( 'DOING_CRON' ) && DOING_CRON ) ) {
			return;
		}
		$uri  = isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '/'; // phpcs:ignore
		$base = self::base_path();
		$rest = substr( $uri, strlen( $base ) );
		if ( str_starts_with( $uri, $base ) && preg_match( '#^en(/|\?|$)#', $rest ) ) {
			self::$lang             = 'en';
			$_SERVER['REQUEST_URI'] = $base . ltrim( substr( $rest, 2 ), '/' );
		} elseif ( wp_doing_ajax() || ( isset( $_SERVER['REQUEST_URI'] ) && str_contains( $uri, 'wp-json/' ) ) ) {
			// API and AJAX calls carry the language explicitly.
			$req = isset( $_REQUEST['lang'] ) ? sanitize_key( wp_unslash( $_REQUEST['lang'] ) ) : ''; // phpcs:ignore
			if ( 'en' === $req ) {
				self::$lang = 'en';
			}
		}

		if ( 'en' === self::$lang ) {
			add_filter( 'home_url', array( __CLASS__, 'filter_home_url' ), 10, 2 );
			add_filter( 'redirect_canonical', '__return_false' );
		}
		add_filter( 'locale', array( __CLASS__, 'filter_locale' ) );
		add_filter( 'language_attributes', array( __CLASS__, 'html_lang' ) );
	}

	public static function lang(): string {
		return self::$lang;
	}

	/** Force a language (used by WP-CLI, notifications and tests). */
	public static function set( string $lang ): void {
		self::$lang = 'en' === $lang ? 'en' : 'fr';
	}

	public static function filter_locale( $locale ) {
		if ( is_admin() && ! wp_doing_ajax() ) {
			return $locale;
		}
		return 'en' === self::$lang ? 'en_GB' : 'fr_FR';
	}

	public static function html_lang( $output ) {
		return preg_replace( '/lang="[^"]*"/', 'lang="' . ( 'en' === self::$lang ? 'en' : 'fr' ) . '"', $output );
	}

	/** Prefix public URLs with /en, leaving system paths untouched. */
	public static function filter_home_url( $url, $path ) {
		$path = ltrim( (string) $path, '/' );
		if ( preg_match( '#^(wp-|xmlrpc|feed)#', $path ) ) {
			return $url;
		}
		$base = untrailingslashit( (string) get_option( 'home' ) );
		if ( str_starts_with( $url, $base . '/en/' ) || $url === $base . '/en' ) {
			return $url;
		}
		return $base . '/en' . substr( $url, strlen( $base ) );
	}

	/** The current page in the other (or given) language. */
	public static function switch_url( string $to ): string {
		$base = untrailingslashit( (string) get_option( 'home' ) );
		$uri  = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : '/'; // phpcs:ignore
		$path = substr( $uri, strlen( (string) wp_parse_url( $base, PHP_URL_PATH ) ) );
		$path = '/' . ltrim( $path, '/' );
		return esc_url_raw( $base . ( 'en' === $to ? '/en' : '' ) . $path );
	}

	/** Absolute URL of a public path in a language: url_for( 'stores/', 'en' ). */
	public static function url_for( string $path, string $lang ): string {
		$base = untrailingslashit( (string) get_option( 'home' ) );
		return $base . ( 'en' === $lang ? '/en' : '' ) . '/' . ltrim( $path, '/' );
	}
}
