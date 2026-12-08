<?php
/**
 * Image uploads for the portals and public forms.
 *
 * - Only JPEG, PNG and WebP, checked from the file content (not the name).
 * - Size limit (default 5 MB) and dimension sanity checks.
 * - Each attachment records the store that uploaded it; a tenant can only
 *   attach images of their own store.
 */

namespace StarMall;

defined( 'ABSPATH' ) || exit;

final class Uploads {

	public const MAX_BYTES = 5242880;
	public const ALLOWED   = array(
		'jpg|jpeg|jpe' => 'image/jpeg',
		'png'          => 'image/png',
		'webp'         => 'image/webp',
	);

	/** Non-administrators may only upload the allowed image types anywhere in WordPress. */
	public static function restrict_mimes( $mimes, $user = null ) {
		if ( current_user_can( 'manage_options' ) ) {
			return $mimes;
		}
		return self::ALLOWED;
	}

	/**
	 * Handle one uploaded file from $_FILES[$field].
	 *
	 * @return int Attachment ID, 0 when no file was sent.
	 * @throws Validation_Error On invalid files.
	 */
	public static function handle( string $field, int $store_id, string $label = '' ): int {
		if ( empty( $_FILES[ $field ] ) || ! isset( $_FILES[ $field ]['error'] ) ) { // phpcs:ignore
			return 0;
		}
		$file = $_FILES[ $field ]; // phpcs:ignore
		if ( UPLOAD_ERR_NO_FILE === (int) $file['error'] ) {
			return 0;
		}
		$fail = static function ( string $fr, string $en ) use ( $field ) {
			throw new Validation_Error( array( $field => sm_t( $fr, $en ) ) );
		};
		if ( UPLOAD_ERR_OK !== (int) $file['error'] ) {
			$fail( "Le fichier n'a pas pu être envoyé.", 'The file could not be uploaded.' );
		}
		if ( (int) $file['size'] > self::MAX_BYTES ) {
			$fail( 'Image trop lourde (5 Mo maximum).', 'Image too large (5 MB maximum).' );
		}
		$check = wp_check_filetype_and_ext( $file['tmp_name'], $file['name'], self::ALLOWED );
		$info  = @getimagesize( $file['tmp_name'] ); // phpcs:ignore
		if ( empty( $check['type'] ) || ! in_array( $check['type'], self::ALLOWED, true ) || ! $info || ! in_array( $info['mime'], self::ALLOWED, true ) ) {
			$fail( 'Format non accepté : JPEG, PNG ou WebP uniquement.', 'Unsupported format: JPEG, PNG or WebP only.' );
		}
		if ( $info[0] < 200 || $info[1] < 200 || $info[0] > 8000 || $info[1] > 8000 ) {
			$fail( "Dimensions de l'image non valides (200 à 8000 px).", 'Invalid image dimensions (200 to 8000 px).' );
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$overrides = array(
			'test_form' => false,
			'mimes'     => self::ALLOWED,
		);
		$_FILES[ $field ]['name'] = sanitize_file_name( wp_basename( $file['name'] ) ); // phpcs:ignore
		$attachment_id            = media_handle_upload( $field, 0, array( 'post_title' => $label ? $label : sanitize_file_name( pathinfo( $file['name'], PATHINFO_FILENAME ) ) ), $overrides );
		if ( is_wp_error( $attachment_id ) ) {
			$fail( "Le fichier n'a pas pu être enregistré.", 'The file could not be saved.' );
		}
		update_post_meta( $attachment_id, '_sm_store_id', $store_id );
		return (int) $attachment_id;
	}

	/** Several files from a multiple input ($_FILES[$field][...][]). */
	public static function handle_multiple( string $field, int $store_id, int $max = 10 ): array {
		if ( empty( $_FILES[ $field ]['name'] ) || ! is_array( $_FILES[ $field ]['name'] ) ) { // phpcs:ignore
			return array();
		}
		$ids   = array();
		$files = $_FILES[ $field ]; // phpcs:ignore
		$count = min( $max, count( $files['name'] ) );
		for ( $i = 0; $i < $count; $i++ ) {
			$key            = $field . '__' . $i;
			$_FILES[ $key ] = array(
				'name'     => $files['name'][ $i ],
				'type'     => $files['type'][ $i ],
				'tmp_name' => $files['tmp_name'][ $i ],
				'error'    => $files['error'][ $i ],
				'size'     => $files['size'][ $i ],
			);
			$id = self::handle( $key, $store_id );
			if ( $id ) {
				$ids[] = $id;
			}
		}
		return $ids;
	}

	/** A tenant may only reference images uploaded for their own store. */
	public static function owned_by_store( int $attachment_id, int $store_id ): bool {
		return $attachment_id > 0
			&& 'attachment' === get_post_type( $attachment_id )
			&& (int) get_post_meta( $attachment_id, '_sm_store_id', true ) === $store_id;
	}
}
