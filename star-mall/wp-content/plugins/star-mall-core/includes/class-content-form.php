<?php
/**
 * Shared validation for bilingual content records (promotions, events, products).
 */

namespace StarMall;

defined( 'ABSPATH' ) || exit;

final class Content_Form {

	/**
	 * Common fields: title (required), title_en, excerpt, excerpt_en, content, content_en.
	 * Returns [post fields, meta fields].
	 */
	public static function base( array $in, array &$errors, int $title_max = 140 ): array {
		$title = sanitize_text_field( $in['title'] ?? '' );
		if ( '' === $title ) {
			$errors['title'] = sm_t( 'Le titre est obligatoire.', 'Title is required.' );
		} elseif ( mb_strlen( $title ) > $title_max ) {
			$errors['title'] = sm_t( "Titre trop long ({$title_max} caractères maximum).", "Title too long ({$title_max} characters maximum)." );
		}
		$post = array(
			'post_title'   => $title,
			'post_excerpt' => sanitize_textarea_field( $in['excerpt'] ?? '' ),
			'post_content' => wp_kses_post( $in['content'] ?? '' ),
		);
		$meta = array(
			'_sm_title_en'   => sanitize_text_field( $in['title_en'] ?? '' ),
			'_sm_excerpt_en' => sanitize_textarea_field( $in['excerpt_en'] ?? '' ),
			'_sm_content_en' => wp_kses_post( $in['content_en'] ?? '' ),
		);
		return array( $post, $meta );
	}

	/** Start/end datetime-local pair (Yaoundé time) → UTC timestamps. */
	public static function period( array $in, array &$errors, bool $allow_past_start = true ): array {
		$start = sm_parse_local_datetime( (string) ( $in['start'] ?? '' ) );
		$end   = sm_parse_local_datetime( (string) ( $in['end'] ?? '' ) );
		if ( ! $start ) {
			$errors['start'] = sm_t( 'Date de début obligatoire.', 'Start date is required.' );
		}
		if ( ! $end ) {
			$errors['end'] = sm_t( 'Date de fin obligatoire.', 'End date is required.' );
		}
		if ( $start && $end && $end <= $start ) {
			$errors['end'] = sm_t( 'La fin doit être après le début.', 'The end must be after the start.' );
		}
		if ( $end && $end < time() ) {
			$errors['end'] = sm_t( 'La date de fin est déjà passée.', 'The end date has already passed.' );
		}
		if ( $start && $end && $end - $start > 366 * DAY_IN_SECONDS ) {
			$errors['end'] = sm_t( 'Durée maximale : un an.', 'Maximum duration: one year.' );
		}
		return array( $start, $end );
	}

	/** Term ID that must exist in the taxonomy (0 when optional and empty). */
	public static function term( array $in, string $key, string $taxonomy, array &$errors, bool $required = true ): int {
		$id = (int) ( $in[ $key ] ?? 0 );
		if ( $id && term_exists( $id, $taxonomy ) ) {
			return $id;
		}
		if ( $required ) {
			$errors[ $key ] = sm_t( 'Choisissez une option.', 'Choose an option.' );
		}
		return 0;
	}

	public static function url( array $in, string $key, array &$errors ): string {
		$raw = trim( (string) ( $in[ $key ] ?? '' ) );
		if ( '' === $raw ) {
			return '';
		}
		$url = esc_url_raw( $raw, array( 'https', 'http' ) );
		if ( '' === $url ) {
			$errors[ $key ] = sm_t( 'Lien invalide (https://…).', 'Invalid link (https://…).' );
		}
		return $url;
	}

	public static function price( array $in, string $key, array &$errors ): string {
		$raw = preg_replace( '/[\s\x{202F}\x{00A0}]|FCFA|XAF/iu', '', (string) ( $in[ $key ] ?? '' ) );
		if ( '' === $raw ) {
			return '';
		}
		if ( ! ctype_digit( $raw ) || (int) $raw > 1000000000 ) {
			$errors[ $key ] = sm_t( 'Montant en FCFA, chiffres uniquement.', 'Amount in FCFA, digits only.' );
			return '';
		}
		return (string) (int) $raw;
	}
}
