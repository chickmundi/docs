<?php
/**
 * Small HTML helpers for the portal and management templates. Every value is escaped here.
 */

namespace StarMall;

defined( 'ABSPATH' ) || exit;

final class View {

	/** Opening tag of an app form; $do is the action, $id the record. */
	public static function form( string $do, int $id = 0, bool $files = false, string $class = 'sm-form' ): string {
		$out  = '<form method="post" class="' . esc_attr( $class ) . '"' . ( $files ? ' enctype="multipart/form-data"' : '' ) . ' action="' . esc_url( Router::url( Router::$app, Router::$view, Router::$id ) ) . '">';
		$out .= wp_nonce_field( 'sm_' . Router::$app, '_sm_nonce', false, false );
		$out .= '<input type="hidden" name="sm_do" value="' . esc_attr( $do ) . '">';
		if ( $id ) {
			$out .= '<input type="hidden" name="id" value="' . (int) $id . '">';
		}
		return $out;
	}

	/** Value to show in a field: what the user just typed (after an error), else the stored value. */
	public static function val( string $name, $stored = '' ): string {
		$f = Flash::get( 'app' );
		if ( $f && isset( $f['old'][ $name ] ) && is_scalar( $f['old'][ $name ] ) ) {
			return (string) $f['old'][ $name ];
		}
		return is_scalar( $stored ) ? (string) $stored : '';
	}

	public static function error( string $name ): string {
		$msg = Flash::field_error( 'app', $name );
		return $msg ? '<p class="sm-field__error" id="err-' . esc_attr( $name ) . '">' . esc_html( $msg ) . '</p>' : '';
	}

	private static function wrap( string $name, string $label, string $control, string $hint = '', bool $required = false ): string {
		$err = self::error( $name );
		return '<div class="sm-field' . ( $err ? ' has-error' : '' ) . '"><label for="f-' . esc_attr( $name ) . '">' . esc_html( $label ) . ( $required ? ' <span aria-hidden="true">*</span>' : '' ) . '</label>'
			. $control
			. ( $hint ? '<p class="sm-field__hint">' . esc_html( $hint ) . '</p>' : '' )
			. $err . '</div>';
	}

	private static function aria( string $name ): string {
		return Flash::field_error( 'app', $name ) ? ' aria-invalid="true" aria-describedby="err-' . esc_attr( $name ) . '"' : '';
	}

	public static function input( string $name, string $label, $value = '', array $o = array() ): string {
		$type = $o['type'] ?? 'text';
		$attr = '';
		foreach ( array( 'maxlength', 'min', 'max', 'step', 'placeholder', 'autocomplete', 'inputmode', 'pattern' ) as $a ) {
			if ( isset( $o[ $a ] ) ) {
				$attr .= ' ' . $a . '="' . esc_attr( $o[ $a ] ) . '"';
			}
		}
		$attr   .= ! empty( $o['required'] ) ? ' required' : '';
		$v       = 'password' === $type ? '' : self::val( $name, $value );
		$control = '<input id="f-' . esc_attr( $name ) . '" type="' . esc_attr( $type ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $v ) . '"' . $attr . self::aria( $name ) . '>';
		return self::wrap( $name, $label, $control, $o['hint'] ?? '', ! empty( $o['required'] ) );
	}

	public static function textarea( string $name, string $label, $value = '', array $o = array() ): string {
		$control = '<textarea id="f-' . esc_attr( $name ) . '" name="' . esc_attr( $name ) . '" rows="' . (int) ( $o['rows'] ?? 4 ) . '"' . ( isset( $o['maxlength'] ) ? ' maxlength="' . (int) $o['maxlength'] . '"' : '' ) . ( ! empty( $o['required'] ) ? ' required' : '' ) . self::aria( $name ) . '>' . esc_textarea( self::val( $name, $value ) ) . '</textarea>';
		return self::wrap( $name, $label, $control, $o['hint'] ?? '', ! empty( $o['required'] ) );
	}

	/** @param array $options value => label */
	public static function select( string $name, string $label, array $options, $value = '', array $o = array() ): string {
		$v       = self::val( $name, $value );
		$control = '<select id="f-' . esc_attr( $name ) . '" name="' . esc_attr( $name ) . '"' . ( ! empty( $o['required'] ) ? ' required' : '' ) . self::aria( $name ) . '>';
		if ( isset( $o['empty'] ) ) {
			$control .= '<option value="">' . esc_html( $o['empty'] ) . '</option>';
		}
		foreach ( $options as $k => $l ) {
			$control .= '<option value="' . esc_attr( $k ) . '"' . selected( (string) $k, $v, false ) . '>' . esc_html( $l ) . '</option>';
		}
		$control .= '</select>';
		return self::wrap( $name, $label, $control, $o['hint'] ?? '', ! empty( $o['required'] ) );
	}

	public static function check( string $name, string $label, $checked = false, string $hint = '' ): string {
		$f = Flash::get( 'app' );
		if ( $f && isset( $f['old'] ) ) {
			$checked = ! empty( $f['old'][ $name ] );
		}
		return '<div class="sm-check"><label><input type="checkbox" name="' . esc_attr( $name ) . '" value="1"' . checked( (bool) $checked, true, false ) . '> ' . esc_html( $label ) . '</label>'
			. ( $hint ? '<p class="sm-field__hint">' . esc_html( $hint ) . '</p>' : '' ) . self::error( $name ) . '</div>';
	}

	public static function file( string $name, string $label, string $hint = '', bool $multiple = false, int $current = 0 ): string {
		$preview = $current ? '<img class="sm-thumb" src="' . esc_url( sm_img_url( $current, 'thumbnail' ) ) . '" alt="">' : '';
		$control = $preview . '<input id="f-' . esc_attr( $name ) . '" type="file" name="' . esc_attr( $name . ( $multiple ? '[]' : '' ) ) . '" accept="image/jpeg,image/png,image/webp"' . ( $multiple ? ' multiple' : '' ) . self::aria( $name ) . '>';
		return self::wrap( $name, $label, $control, $hint ? $hint : sm_t( 'JPEG, PNG ou WebP, 5 Mo maximum.', 'JPEG, PNG or WebP, 5 MB maximum.' ) );
	}

	/** Localized options of a taxonomy (term_id => name). */
	public static function terms( string $taxonomy ): array {
		$out = array();
		foreach ( get_terms( array( 'taxonomy' => $taxonomy, 'hide_empty' => false ) ) as $t ) {
			$out[ $t->term_id ] = sm_term_name( $t );
		}
		return $out;
	}

	public static function badge( string $status, string $type = '' ): string {
		return '<span class="sm-badge sm-badge--' . esc_attr( sanitize_html_class( $status ) ) . '">' . esc_html( Post_Types::status_label( $status, $type ) ) . '</span>';
	}

	public static function date( $ts, bool $time = false ): string {
		return esc_html( sm_date( $ts, $time ? 'd m3 Y, H:i' : 'd m3 Y' ) );
	}

	/** MySQL UTC datetime → readable local date. */
	public static function mysql_date( string $dt, bool $time = true ): string {
		return $dt ? self::date( strtotime( $dt . ' UTC' ), $time ) : '';
	}

	public static function empty_state( string $text, string $cta_label = '', string $cta_url = '' ): string {
		return '<div class="sm-empty"><p>' . esc_html( $text ) . '</p>' . ( $cta_label ? '<a class="sm-btn" href="' . esc_url( $cta_url ) . '">' . esc_html( $cta_label ) . '</a>' : '' ) . '</div>';
	}

	public static function flash(): string {
		$f = Flash::get( 'app' );
		if ( ! $f ) {
			return '';
		}
		if ( ! empty( $f['error'] ) ) {
			$list = '';
			foreach ( (array) ( $f['fields'] ?? array() ) as $msg ) {
				$list .= '<li>' . esc_html( $msg ) . '</li>';
			}
			return '<div class="sm-notice sm-notice--error" role="alert"><p>' . esc_html( $f['error'] ) . '</p>' . ( $list ? '<ul>' . $list . '</ul>' : '' ) . '</div>';
		}
		return '<div class="sm-notice sm-notice--ok" role="status"><p>' . esc_html( is_string( $f['ok'] ?? null ) ? $f['ok'] : sm_t( 'Enregistré.', 'Saved.' ) ) . '</p></div>';
	}

	public static function link( string $view, int $id = 0, array $args = array() ): string {
		return esc_url( Router::url( Router::$app, $view, $id, $args ) );
	}

	/** Bilingual pair of inputs: French + English side by side. */
	public static function pair( string $kind, string $name, string $label, $fr, $en, array $o = array() ): string {
		$a = 'textarea' === $kind ? self::textarea( $name, $label . ' (FR)', $fr, $o ) : self::input( $name, $label . ' (FR)', $fr, $o );
		unset( $o['required'] );
		$en_name = str_ends_with( $name, '_fr' ) ? substr( $name, 0, -3 ) . '_en' : $name . '_en';
		$b       = 'textarea' === $kind ? self::textarea( $en_name, $label . ' (EN)', $en, $o ) : self::input( $en_name, $label . ' (EN)', $en, $o );
		return '<div class="sm-pair">' . $a . $b . '</div>';
	}
}
