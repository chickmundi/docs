<?php
/**
 * Starter content import (French + English, linked as Polylang translations).
 * Run from MPEJ → Tableau de bord, or POST /wp-json/mpej/v1/seed (administrators).
 * Images are imported in small batches: POST /wp-json/mpej/v1/seed?step=images.
 */

defined( 'ABSPATH' ) || exit;

require_once MPEJ_CORE_DIR . 'includes/seed-data.php';

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'mpej/v1',
			'/seed',
			array(
				'methods'             => 'POST',
				'permission_callback' => function () {
					return current_user_can( 'manage_options' );
				},
				'callback'            => function ( WP_REST_Request $r ) {
					$step = $r->get_param( 'step' ) ? sanitize_key( $r->get_param( 'step' ) ) : 'content';
					if ( 'images' === $step ) {
						return rest_ensure_response( mpej_seed_images( (int) ( $r->get_param( 'batch' ) ? $r->get_param( 'batch' ) : 4 ) ) );
					}
					if ( 'languages' === $step ) {
						return rest_ensure_response( mpej_seed_languages() );
					}
					return rest_ensure_response( mpej_seed_content( (bool) $r->get_param( 'force' ) ) );
				},
			)
		);
	}
);

add_action(
	'admin_post_mpej_seed',
	function () {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'mpej_seed' ) ) {
			wp_die( 'Accès refusé.' );
		}
		mpej_seed_languages();
		mpej_seed_content( false );
		// Import images in a few batches within this request.
		for ( $i = 0; $i < 10; $i++ ) {
			$res = mpej_seed_images( 4 );
			if ( empty( $res['remaining'] ) ) {
				break;
			}
		}
		wp_safe_redirect( admin_url( 'admin.php?page=mpej' ) );
		exit;
	}
);

/** Create FR (default) + EN languages in Polylang and configure /fr/ /en/ URLs. */
function mpej_seed_languages() {
	if ( ! function_exists( 'PLL' ) || ! function_exists( 'pll_languages_list' ) ) {
		return array( 'polylang' => false );
	}
	// Pretty permalinks first, so the language home URLs are built as /fr/ and /en/.
	if ( ! get_option( 'permalink_structure' ) ) {
		update_option( 'permalink_structure', '/%postname%/' );
		$GLOBALS['wp_rewrite']->init();
	}
	$log      = array();
	$existing = pll_languages_list( array( 'fields' => 'slug' ) );
	$model    = PLL()->model;
	$defs     = array(
		array( 'name' => 'Français', 'slug' => 'fr', 'locale' => 'fr_CA', 'rtl' => 0, 'term_group' => 0, 'flag' => 'quebec' ),
		array( 'name' => 'English', 'slug' => 'en', 'locale' => 'en_CA', 'rtl' => 0, 'term_group' => 1, 'flag' => 'ca' ),
	);
	foreach ( $defs as $def ) {
		if ( in_array( $def['slug'], (array) $existing, true ) ) {
			continue;
		}
		$res = null;
		if ( isset( $model->languages ) && is_object( $model->languages ) && method_exists( $model->languages, 'add' ) ) {
			$res = $model->languages->add( $def );
		} elseif ( method_exists( $model, 'add_language' ) ) {
			$res = $model->add_language( $def );
		}
		if ( is_wp_error( $res ) && 'quebec' === $def['flag'] ) {
			$def['flag'] = 'fr';
			$res         = isset( $model->languages ) && method_exists( $model->languages, 'add' ) ? $model->languages->add( $def ) : $model->add_language( $def );
		}
		$log[] = $def['slug'] . ': ' . ( is_wp_error( $res ) ? $res->get_error_message() : 'ok' );
	}
	if ( method_exists( $model, 'clean_languages_cache' ) ) {
		$model->clean_languages_cache();
	}
	if ( isset( $model->languages ) && is_object( $model->languages ) && method_exists( $model->languages, 'clean_cache' ) ) {
		$model->languages->clean_cache();
	}

	// URL settings: language as a directory for every language (/fr/, /en/), no browser redirect.
	$wanted = array(
		'force_lang'    => 1,
		'hide_default'  => false,
		'rewrite'       => true,
		'browser'       => false,
		'redirect_lang' => true,
	);
	$cpts   = array( 'mpej_sermon', 'mpej_event', 'mpej_ministry', 'mpej_service', 'mpej_team' );
	$taxes  = array( 'mpej_series', 'mpej_topic', 'mpej_event_cat' );
	$popt   = isset( PLL()->options ) ? PLL()->options : null;
	if ( $popt instanceof ArrayAccess ) {
		foreach ( $wanted as $k => $v ) {
			try {
				$popt[ $k ] = $v;
			} catch ( Throwable $e ) {
				$log[] = 'option ' . $k . ': ' . $e->getMessage();
			}
		}
		try {
			$popt['post_types'] = array_values( array_unique( array_merge( (array) $popt['post_types'], $cpts ) ) );
			$popt['taxonomies'] = array_values( array_unique( array_merge( (array) $popt['taxonomies'], $taxes ) ) );
		} catch ( Throwable $e ) {
			$log[] = 'cpt options: ' . $e->getMessage();
		}
		if ( method_exists( $popt, 'save' ) ) {
			$popt->save();
		}
	} else {
		$opt               = get_option( 'polylang', array() );
		$opt               = array_merge( is_array( $opt ) ? $opt : array(), $wanted );
		$opt['post_types'] = array_values( array_unique( array_merge( (array) ( $opt['post_types'] ?? array() ), $cpts ) ) );
		$opt['taxonomies'] = array_values( array_unique( array_merge( (array) ( $opt['taxonomies'] ?? array() ), $taxes ) ) );
		update_option( 'polylang', $opt );
	}

	// Content created before Polylang gets the default language.
	if ( method_exists( $model, 'get_objects_with_no_lang' ) && method_exists( $model, 'set_language_in_mass' ) ) {
		$nolang = $model->get_objects_with_no_lang( 1000 );
		if ( ! empty( $nolang['posts'] ) ) {
			$model->set_language_in_mass( 'post', $nolang['posts'], 'fr' );
		}
		if ( ! empty( $nolang['terms'] ) ) {
			$model->set_language_in_mass( 'term', $nolang['terms'], 'fr' );
		}
	}
	flush_rewrite_rules();
	return array(
		'polylang'  => true,
		'log'       => $log,
		'languages' => pll_languages_list( array( 'fields' => 'slug' ) ),
	);
}

function mpej_pll_ready() {
	return function_exists( 'pll_set_post_language' ) && function_exists( 'pll_languages_list' ) && count( (array) pll_languages_list() ) >= 2;
}

/** Insert a FR/EN pair of posts and link them. Returns ['fr' => id, 'en' => id]. */
function mpej_seed_pair( $post_type, $fr, $en, $meta = array(), $meta_lang = array() ) {
	$ids  = array();
	$pll  = mpej_pll_ready();
	$langs = $pll ? array( 'fr' => $fr, 'en' => $en ) : array( 'fr' => $fr );
	foreach ( $langs as $lang => $args ) {
		$args = wp_parse_args(
			$args,
			array(
				'post_type'   => $post_type,
				'post_status' => 'publish',
				'post_author' => get_current_user_id() ? get_current_user_id() : 1,
			)
		);
		$id = wp_insert_post( wp_slash( $args ), true );
		if ( is_wp_error( $id ) ) {
			continue;
		}
		foreach ( $meta as $k => $v ) {
			update_post_meta( $id, '_mpej_' . $k, $v );
		}
		foreach ( (array) ( $meta_lang[ $lang ] ?? array() ) as $k => $v ) {
			update_post_meta( $id, '_mpej_' . $k, $v );
		}
		if ( $pll ) {
			pll_set_post_language( $id, $lang );
		}
		$ids[ $lang ] = $id;
	}
	if ( $pll && count( $ids ) > 1 ) {
		pll_save_post_translations( $ids );
	}
	return $ids;
}

/** Create a FR/EN pair of terms. Returns ['fr' => term_id, 'en' => term_id]. */
function mpej_seed_term_pair( $taxonomy, $fr_name, $en_name, $fr_slug = '', $en_slug = '' ) {
	$ids  = array();
	$pll  = mpej_pll_ready() && function_exists( 'pll_set_term_language' );
	$defs = $pll ? array( 'fr' => array( $fr_name, $fr_slug ), 'en' => array( $en_name, $en_slug ) ) : array( 'fr' => array( $fr_name, $fr_slug ) );
	foreach ( $defs as $lang => $d ) {
		$slug = $d[1] ? $d[1] : sanitize_title( $d[0] );
		if ( $pll && 'en' === $lang && sanitize_title( $fr_name ) === $slug ) {
			$slug .= '-en';
		}
		$existing = get_term_by( 'slug', $slug, $taxonomy );
		if ( $existing ) {
			$ids[ $lang ] = (int) $existing->term_id;
		} else {
			$t = wp_insert_term( $d[0], $taxonomy, array( 'slug' => $slug ) );
			if ( is_wp_error( $t ) ) {
				continue;
			}
			$ids[ $lang ] = (int) $t['term_id'];
		}
		if ( $pll ) {
			pll_set_term_language( $ids[ $lang ], $lang );
		}
	}
	if ( $pll && count( $ids ) > 1 && function_exists( 'pll_save_term_translations' ) ) {
		pll_save_term_translations( $ids );
	}
	return $ids;
}

function mpej_seed_queue_image( &$queue, $url, $ids, $target = 'thumb', $alt = '' ) {
	$queue[] = array(
		'url'    => $url,
		'ids'    => array_values( array_filter( (array) $ids ) ),
		'target' => $target,
		'alt'    => $alt,
	);
}

function mpej_seed_content( $force = false ) {
	if ( get_option( 'mpej_seeded' ) && ! $force ) {
		return array( 'status' => 'already_seeded', 'date' => get_option( 'mpej_seeded' ) );
	}
	if ( function_exists( 'set_time_limit' ) ) {
		@set_time_limit( 120 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	}
	$data  = mpej_seed_data();
	$queue = array();
	$map   = array();
	$log   = array();

	// Site basics.
	$tz = get_option( 'timezone_string' );
	if ( ! $tz || 'UTC' === $tz ) {
		update_option( 'timezone_string', 'America/Toronto' );
	}
	if ( ! get_option( 'permalink_structure' ) ) {
		update_option( 'permalink_structure', '/%postname%/' );
	}
	update_option( 'blogdescription', 'Une famille enracinée en Christ, remplie de l’Esprit' );
	if ( ! get_option( 'mpej_settings' ) ) {
		update_option( 'mpej_settings', mpej_settings_defaults() );
	}

	// Trash the untouched WordPress samples ("Hello world!" and "Sample Page").
	foreach ( array( 1 => 'post', 2 => 'page' ) as $sid => $stype ) {
		$p = get_post( $sid );
		if ( $p && $stype === $p->post_type && in_array( $p->post_name, array( 'hello-world', 'sample-page', 'bonjour-tout-le-monde', 'page-d-exemple' ), true ) ) {
			wp_trash_post( $sid );
			$log[] = 'trashed sample ' . $stype;
		}
	}

	// Pages (parents first).
	$order = 0;
	foreach ( $data['pages'] as $key => $def ) {
		$parent = array( 'fr' => 0, 'en' => 0 );
		if ( ! empty( $def['parent'] ) && isset( $map[ $def['parent'] ] ) ) {
			$parent = $map[ $def['parent'] ];
		}
		$ids = mpej_seed_pair(
			'page',
			array( 'post_title' => $def['fr'][0], 'post_content' => mpej_md_blocks( $def['fr'][1] ), 'post_parent' => $parent['fr'] ?? 0, 'menu_order' => $order ),
			array( 'post_title' => $def['en'][0], 'post_content' => mpej_md_blocks( $def['en'][1] ), 'post_parent' => $parent['en'] ?? 0, 'menu_order' => $order, 'post_name' => sanitize_title( $def['en'][0] ) . ( $def['en'][0] === $def['fr'][0] ? '-en' : '' ) )
		);
		$map[ $key ] = $ids;
		++$order;
	}
	$pages = array();
	foreach ( $map as $key => $ids ) {
		$pages[ $key ] = $ids['fr'] ?? 0;
	}
	update_option( 'mpej_pages', $pages );
	update_option( 'show_on_front', 'page' );
	update_option( 'page_on_front', $pages['home'] );
	update_option( 'page_for_posts', $pages['blog'] );
	$log[] = 'pages: ' . count( $pages );

	// Services.
	foreach ( $data['services'] as $i => $s ) {
		mpej_seed_pair(
			'mpej_service',
			array( 'post_title' => $s['fr'][0], 'post_excerpt' => $s['fr'][1], 'menu_order' => $i ),
			array( 'post_title' => $s['en'][0], 'post_excerpt' => $s['en'][1], 'menu_order' => $i ),
			array( 'day' => $s['day'], 'time' => $s['time'] )
		);
	}
	$log[] = 'services: ' . count( $data['services'] );

	// Ministries.
	foreach ( $data['ministries'] as $i => $m ) {
		$ids = mpej_seed_pair(
			'mpej_ministry',
			array( 'post_title' => $m['fr'][0], 'post_name' => $m['slug'], 'post_excerpt' => $m['fr'][1], 'post_content' => mpej_md_blocks( $m['fr'][1] ), 'menu_order' => $i ),
			array( 'post_title' => $m['en'][0], 'post_name' => sanitize_title( $m['en'][0] ), 'post_excerpt' => $m['en'][1], 'post_content' => mpej_md_blocks( $m['en'][1] ), 'menu_order' => $i ),
			array( 'leader' => $m['leader'] ),
			array( 'fr' => array( 'schedule' => $m['fr'][2] ), 'en' => array( 'schedule' => $m['en'][2] ) )
		);
		mpej_seed_queue_image( $queue, mpej_unsplash( $m['img'] ), $ids, 'thumb', $m['fr'][0] );
		foreach ( $m['gallery'] as $g ) {
			mpej_seed_queue_image( $queue, mpej_unsplash( $g, 1200 ), $ids, 'gallery', $m['fr'][0] );
		}
	}
	$log[] = 'ministries: ' . count( $data['ministries'] );

	// Events.
	$cats = array();
	foreach ( $data['event_cats'] as $k => $names ) {
		$cats[ $k ] = mpej_seed_term_pair( 'mpej_event_cat', $names[0], $names[1] );
	}
	foreach ( $data['events'] as $e ) {
		$ids = mpej_seed_pair(
			'mpej_event',
			array( 'post_title' => $e['fr'][0], 'post_excerpt' => $e['fr'][1], 'post_content' => mpej_md_blocks( $e['fr'][1] ) ),
			array( 'post_title' => $e['en'][0], 'post_excerpt' => $e['en'][1], 'post_content' => mpej_md_blocks( $e['en'][1] ) ),
			array(
				'start'        => $e['start'],
				'end'          => $e['end'],
				'location'     => $e['location'],
				'map_query'    => $e['map'] ?? '13 Rue Baby, Joliette, QC J6E 2V4',
				'registration' => $e['reg'],
				'capacity'     => $e['cap'],
				'reg_count'    => 0,
			)
		);
		foreach ( $ids as $lang => $id ) {
			if ( isset( $cats[ $e['cat'] ][ $lang ] ) ) {
				wp_set_object_terms( $id, array( $cats[ $e['cat'] ][ $lang ] ), 'mpej_event_cat' );
			}
		}
		mpej_seed_queue_image( $queue, mpej_unsplash( $e['img'] ), $ids, 'thumb', $e['fr'][0] );
	}
	$log[] = 'events: ' . count( $data['events'] );

	// Sermons.
	$series = array();
	foreach ( $data['series'] as $k => $names ) {
		$series[ $k ] = mpej_seed_term_pair( 'mpej_series', $names[0], $names[1] );
	}
	foreach ( $data['sermons'] as $s ) {
		$date = $s['date'] . ' 10:00:00';
		$ids  = mpej_seed_pair(
			'mpej_sermon',
			array( 'post_title' => $s['fr'][0], 'post_excerpt' => $s['fr'][2], 'post_content' => mpej_md_blocks( $s['fr'][2] ), 'post_date' => $date ),
			array( 'post_title' => $s['en'][0], 'post_excerpt' => $s['en'][2], 'post_content' => mpej_md_blocks( $s['en'][2] ), 'post_date' => $date ),
			array( 'speaker' => $s['speaker'], 'video_url' => '', 'audio_url' => '', 'pdf_url' => '' ),
			array( 'fr' => array( 'scripture' => $s['fr'][1] ), 'en' => array( 'scripture' => $s['en'][1] ) )
		);
		foreach ( $ids as $lang => $id ) {
			if ( isset( $series[ $s['series'] ][ $lang ] ) ) {
				wp_set_object_terms( $id, array( $series[ $s['series'] ][ $lang ] ), 'mpej_series' );
			}
			$topic_ids = array();
			foreach ( $s['topics'] as $t ) {
				$pair = mpej_seed_term_pair( 'mpej_topic', $t[0], $t[1], sanitize_title( $t[0] ), sanitize_title( $t[1] ) );
				if ( isset( $pair[ $lang ] ) ) {
					$topic_ids[] = $pair[ $lang ];
				}
			}
			wp_set_object_terms( $id, $topic_ids, 'mpej_topic' );
		}
		if ( $s['img'] ) {
			mpej_seed_queue_image( $queue, mpej_unsplash( $s['img'] ), $ids, 'thumb', $s['fr'][0] );
		}
	}
	$log[] = 'sermons: ' . count( $data['sermons'] );

	// Team.
	foreach ( $data['team'] as $i => $t ) {
		$ids = mpej_seed_pair(
			'mpej_team',
			array( 'post_title' => $t['name'], 'post_content' => $t['fr'][1], 'menu_order' => $i ),
			array( 'post_title' => $t['name'], 'post_content' => $t['en'][1], 'menu_order' => $i, 'post_name' => sanitize_title( $t['name'] ) . '-en' ),
			array(),
			array( 'fr' => array( 'role' => $t['fr'][0] ), 'en' => array( 'role' => $t['en'][0] ) )
		);
		mpej_seed_queue_image( $queue, mpej_unsplash( $t['img'], 900 ), $ids, 'thumb', $t['name'] );
		if ( 0 === $i ) {
			mpej_seed_queue_image( $queue, mpej_unsplash( $t['img'], 900 ), array(), 'setting:pastor_image', $t['name'] );
		}
	}
	$log[] = 'team: ' . count( $data['team'] );

	// Blog posts.
	$cats = array();
	foreach ( $data['categories'] as $k => $names ) {
		$cats[ $k ] = mpej_seed_term_pair( 'category', $names[0], $names[1] );
	}
	foreach ( $data['posts'] as $p ) {
		$ids = mpej_seed_pair(
			'post',
			array( 'post_title' => $p['fr'][0], 'post_excerpt' => $p['fr'][1], 'post_content' => mpej_md_blocks( $p['fr'][2] ), 'post_date' => $p['date'] ),
			array( 'post_title' => $p['en'][0], 'post_excerpt' => $p['en'][1], 'post_content' => mpej_md_blocks( $p['en'][2] ), 'post_date' => $p['date'] ),
			array( 'author_name' => $p['author'] )
		);
		foreach ( $ids as $lang => $id ) {
			if ( isset( $cats[ $p['cat'] ][ $lang ] ) ) {
				wp_set_post_categories( $id, array( $cats[ $p['cat'] ][ $lang ] ) );
			}
		}
		mpej_seed_queue_image( $queue, mpej_unsplash( $p['img'] ), $ids, 'thumb', $p['fr'][0] );
	}
	$log[] = 'posts: ' . count( $data['posts'] );

	// Hero image: the congregation photo from the original site.
	array_unshift(
		$queue,
		array(
			'url'    => 'https://hercules-cdn.com/file_YEJpoOrB6CNm3oAEsEHOpG7f',
			'ids'    => array(),
			'target' => 'setting:hero_image',
			'alt'    => 'Assemblée de la Mission du Plein Évangile de Joliette',
			'ext'    => 'png',
		)
	);

	update_option( 'mpej_seed_queue', $queue, false );
	update_option( 'mpej_seeded', wp_date( 'Y-m-d H:i' ) );
	flush_rewrite_rules();
	mpej_seed_refresh_language_urls();

	return array(
		'status'          => 'ok',
		'polylang'        => mpej_pll_ready(),
		'log'             => $log,
		'pages'           => $pages,
		'images_queued'   => count( $queue ),
	);
}

/** Download queued images (a few per call) and attach them. */
function mpej_seed_images( $batch = 4 ) {
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	if ( function_exists( 'set_time_limit' ) ) {
		@set_time_limit( 120 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	}
	$queue  = (array) get_option( 'mpej_seed_queue', array() );
	$done   = array();
	$errors = array();
	$batch  = max( 1, min( 10, $batch ) );
	while ( $queue && $batch-- > 0 ) {
		$item = array_shift( $queue );
		$tmp  = download_url( $item['url'], 60 );
		if ( is_wp_error( $tmp ) ) {
			$errors[] = $item['url'] . ' — ' . $tmp->get_error_message();
			continue;
		}
		$file = array(
			'name'     => sanitize_title( $item['alt'] ? $item['alt'] : 'mpej' ) . '-' . wp_generate_password( 4, false ) . '.' . ( $item['ext'] ?? 'jpg' ),
			'tmp_name' => $tmp,
		);
		$att = media_handle_sideload( $file, $item['ids'][0] ?? 0, $item['alt'] );
		if ( is_wp_error( $att ) ) {
			wp_delete_file( $tmp );
			$errors[] = $item['url'] . ' — ' . $att->get_error_message();
			continue;
		}
		if ( $item['alt'] ) {
			update_post_meta( $att, '_wp_attachment_image_alt', $item['alt'] );
		}
		if ( str_starts_with( $item['target'], 'setting:' ) ) {
			$s                                    = (array) get_option( 'mpej_settings', array() );
			$s[ substr( $item['target'], 8 ) ]   = $att;
			update_option( 'mpej_settings', $s );
		} else {
			foreach ( $item['ids'] as $pid ) {
				if ( 'gallery' === $item['target'] ) {
					$g   = array_filter( explode( ',', (string) get_post_meta( $pid, '_mpej_gallery', true ) ) );
					$g[] = $att;
					update_post_meta( $pid, '_mpej_gallery', implode( ',', $g ) );
				} else {
					set_post_thumbnail( $pid, $att );
				}
			}
		}
		$done[] = $att;
		update_option( 'mpej_seed_queue', $queue, false );
	}
	update_option( 'mpej_seed_queue', $queue, false );
	return array(
		'imported'  => count( $done ),
		'remaining' => count( $queue ),
		'errors'    => $errors,
	);
}

/**
 * Polylang caches each language's home URL when the language is created.
 * If pretty permalinks were switched on afterwards, those cached URLs keep the
 * "?lang=fr" form, so the cache is cleared once permalinks are in place.
 */
function mpej_seed_refresh_language_urls() {
	if ( ! function_exists( 'PLL' ) || ! PLL() || empty( PLL()->model ) ) {
		return;
	}
	global $wp_rewrite;
	if ( $wp_rewrite instanceof WP_Rewrite ) {
		$wp_rewrite->init();
	}
	if ( method_exists( PLL()->model, 'clean_languages_cache' ) ) {
		PLL()->model->clean_languages_cache();
	}
	if ( isset( PLL()->model->languages ) && is_object( PLL()->model->languages ) && method_exists( PLL()->model->languages, 'clean_cache' ) ) {
		PLL()->model->languages->clean_cache();
	}
	delete_transient( 'pll_languages_list' );
}

