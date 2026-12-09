<?php
/**
 * One-shot importer for shop profiles (STAR Mall).
 *
 * Upload to wp-content/mu-plugins/ together with wp-content/sm-import/shops.json
 * (and optionally wp-content/sm-import/img/{slug}-logo.(png|webp|jpg|svg),
 * {slug}-cover.(jpg|webp|png) and credits.json { "{slug}-cover": "Photo: …" }).
 * On the next page load it imports, writes a report to sm-import/report.json,
 * then deletes itself. Safe to run again: stores are updated, products are
 * matched by an import key, images are imported once per file.
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'wp_loaded',
	static function () {
		if ( ! class_exists( '\StarMall\Stores' ) ) {
			return;
		}
		$dir  = WP_CONTENT_DIR . '/sm-import';
		$file = $dir . '/shops.json';
		if ( ! is_readable( $file ) ) {
			@unlink( __FILE__ ); // phpcs:ignore
			return;
		}
		// Single run even with concurrent requests.
		if ( get_transient( 'sm_import_lock' ) ) {
			return;
		}
		set_transient( 'sm_import_lock', 1, 300 );

		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$data    = json_decode( (string) file_get_contents( $file ), true ); // phpcs:ignore
		$credits = is_readable( $dir . '/img/credits.json' ) ? (array) json_decode( (string) file_get_contents( $dir . '/img/credits.json' ), true ) : array(); // phpcs:ignore
		$report  = array( 'ran_at' => gmdate( 'c' ), 'stores' => array() );

		$attach = static function ( string $path, int $parent, string $title ) {
			$hash = md5_file( $path );
			$old  = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'meta_key' => '_sm_import_hash', 'meta_value' => $hash, 'fields' => 'ids', 'numberposts' => 1 ) ); // phpcs:ignore
			if ( $old ) {
				return (int) $old[0];
			}
			$tmp = wp_tempnam( basename( $path ) );
			copy( $path, $tmp );
			$id = media_handle_sideload( array( 'name' => basename( $path ), 'tmp_name' => $tmp ), $parent, $title );
			if ( is_wp_error( $id ) ) {
				@unlink( $tmp ); // phpcs:ignore
				return 0;
			}
			update_post_meta( $id, '_sm_import_hash', $hash );
			return (int) $id;
		};
		$find = static function ( string $base ) use ( $dir ) {
			foreach ( array( 'webp', 'png', 'jpg', 'jpeg', 'svg' ) as $ext ) {
				if ( is_readable( "$dir/img/$base.$ext" ) ) {
					return "$dir/img/$base.$ext";
				}
			}
			return '';
		};

		foreach ( (array) ( $data['stores'] ?? array() ) as $slug => $s ) {
			$store = get_page_by_path( (string) $slug, OBJECT, \StarMall\Post_Types::STORE );
			if ( ! $store ) {
				$report['stores'][ $slug ] = 'not found';
				continue;
			}
			$sid = $store->ID;
			wp_update_post(
				array(
					'ID'           => $sid,
					'post_excerpt' => (string) $s['excerpt'],
					'post_content' => wp_kses_post( (string) $s['content'] ),
				)
			);
			update_post_meta( $sid, '_sm_excerpt_en', (string) $s['excerpt_en'] );
			update_post_meta( $sid, '_sm_content_en', wp_kses_post( (string) $s['content_en'] ) );
			update_post_meta( $sid, '_sm_services_fr', (string) ( $s['services'] ?? '' ) );
			update_post_meta( $sid, '_sm_services_en', (string) ( $s['services_en'] ?? '' ) );
			update_post_meta( $sid, '_sm_order_mode', in_array( $s['mode'] ?? '', array( 'order', 'book', 'both', 'none' ), true ) ? $s['mode'] : 'order' );
			update_post_meta( $sid, '_sm_catalogue', 1 );

			$imgs = array();
			$logo = $find( $slug . '-logo' );
			if ( $logo ) {
				$lid = $attach( $logo, $sid, get_the_title( $sid ) . ' logo' );
				if ( $lid ) {
					update_post_meta( $sid, '_sm_logo_id', $lid );
					$imgs[] = 'logo';
				}
			}
			$cover = $find( $slug . '-cover' );
			if ( $cover ) {
				$cid = $attach( $cover, $sid, get_the_title( $sid ) );
				if ( $cid ) {
					set_post_thumbnail( $sid, $cid );
					update_post_meta( $sid, '_sm_cover_credit', sanitize_text_field( (string) ( $credits[ $slug . '-cover' ] ?? '' ) ) );
					$imgs[] = 'cover';
				}
			}

			$n = 0;
			foreach ( (array) ( $s['products'] ?? array() ) as $i => $p ) {
				list( $t_fr, $t_en, $d_fr, $d_en, $kind ) = array_pad( (array) $p, 5, '' );
				$key = $slug . '|' . sanitize_title( $t_en );
				$ex  = get_posts( array( 'post_type' => \StarMall\Post_Types::PRODUCT, 'post_status' => 'any', 'meta_key' => '_sm_import_key', 'meta_value' => $key, 'fields' => 'ids', 'numberposts' => 1 ) ); // phpcs:ignore
				$arr = array(
					'post_type'    => \StarMall\Post_Types::PRODUCT,
					'post_status'  => 'publish',
					'post_title'   => $t_fr,
					'post_excerpt' => $d_fr,
					'menu_order'   => $i,
				);
				if ( $ex ) {
					$arr['ID'] = (int) $ex[0];
					$pid       = wp_update_post( $arr );
				} else {
					$arr['post_name'] = sanitize_title( $slug . '-' . $t_fr );
					$pid              = wp_insert_post( $arr );
				}
				if ( ! $pid || is_wp_error( $pid ) ) {
					continue;
				}
				update_post_meta( $pid, '_sm_import_key', $key );
				update_post_meta( $pid, '_sm_store_id', $sid );
				update_post_meta( $pid, '_sm_title_en', $t_en );
				update_post_meta( $pid, '_sm_excerpt_en', $d_en );
				update_post_meta( $pid, '_sm_kind', 'service' === $kind ? 'service' : 'product' );
				update_post_meta( $pid, '_sm_featured', $i < 3 ? 1 : 0 );
				$pimg = $find( $slug . '-p' . ( $i + 1 ) );
				if ( $pimg ) {
					$aid = $attach( $pimg, $pid, $t_fr );
					if ( $aid ) {
						set_post_thumbnail( $pid, $aid );
						update_post_meta( $pid, '_sm_image_credit', sanitize_text_field( (string) ( $credits[ $slug . '-p' . ( $i + 1 ) ] ?? '' ) ) );
					}
				}
				++$n;
			}
			clean_post_cache( $sid );
			$report['stores'][ $slug ] = array( 'products' => $n, 'images' => $imgs );
		}

		file_put_contents( $dir . '/report.json', wp_json_encode( $report, JSON_PRETTY_PRINT ) ); // phpcs:ignore
		delete_transient( 'sm_import_lock' );
		@unlink( __FILE__ ); // phpcs:ignore
	},
	99
);
