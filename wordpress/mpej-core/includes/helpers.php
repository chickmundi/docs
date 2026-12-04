<?php
/**
 * Data helpers used by the MPEJ theme (and any other theme).
 */

defined( 'ABSPATH' ) || exit;

/* ------------------------------------------------------------------ */
/* Settings                                                            */
/* ------------------------------------------------------------------ */

function mpej_settings_defaults() {
	return array(
		'short_name'       => 'MPEJ',
		'address'          => '13 Rue Baby, Joliette, QC J6E 2V4',
		'map_query'        => '13 Rue Baby, Joliette, QC J6E 2V4',
		'phone'            => '(514) 777-8279',
		'email'            => 'fgmlanaudiere@outlook.com',
		'notify_email'     => '',
		'facebook'         => '',
		'instagram'        => '',
		'youtube'          => '',
		'hero_kicker_fr'   => 'Mission du Plein Évangile de Joliette',
		'hero_kicker_en'   => 'Full Gospel Mission of Joliette',
		'hero_title_fr'    => 'Bienvenue à la Mission du Plein Évangile de Joliette',
		'hero_title_en'    => 'Welcome to the Full Gospel Mission of Joliette',
		'hero_text_fr'     => 'Une famille d’église chaleureuse à Joliette, unie pour grandir en Christ et servir notre communauté.',
		'hero_text_en'     => 'A warm church family in Joliette, united to grow in Christ and serve our community.',
		'hero_image'       => 0,
		'welcome_text_fr'  => "Que vous soyez de passage à Joliette, à la recherche d’une église ou simplement curieux, vous êtes chez vous ici. À la Mission du Plein Évangile de Joliette, nous croyons que Dieu agit encore aujourd’hui avec puissance — et qu’il a une place pour vous dans sa famille.\n\nVenez comme vous êtes : nous serons heureux de vous accueillir, de prier avec vous et de marcher ensemble dans la foi.",
		'welcome_text_en'  => "Whether you are visiting Joliette, looking for a church home or simply curious, you belong here. At the Full Gospel Mission of Joliette, we believe God still moves in power today — and that He has a place for you in His family.\n\nCome as you are: we would love to welcome you, pray with you and walk together in faith.",
		'pastor_name'      => 'Pasteur Jean Baptiste',
		'pastor_role_fr'   => 'Pasteur principal',
		'pastor_role_en'   => 'Senior Pastor',
		'pastor_image'     => 0,
		'vision_fr'        => 'Bâtir des familles profondément enracinées en Jésus-Christ, marchant dans la sainteté et vivant dans la puissance et la promesse du Saint-Esprit, unies pour influencer la région de Lanaudière, toucher le Québec et impacter le Canada pour la gloire de Dieu.',
		'vision_en'        => 'Building families deeply rooted in Jesus Christ, walking in holiness and living in the power and promise of the Holy Spirit, united to influence the Lanaudière region, reach Québec and impact Canada for the glory of God.',
		'verse_text_fr'    => 'Mais vous recevrez une puissance, le Saint-Esprit survenant sur vous, et vous serez mes témoins à Jérusalem, dans toute la Judée, dans la Samarie, et jusqu’aux extrémités de la terre.',
		'verse_ref_fr'     => 'Actes 1:8 (LSG)',
		'verse_text_en'    => 'But you will receive power when the Holy Spirit comes on you; and you will be my witnesses in Jerusalem, and in all Judea and Samaria, and to the ends of the earth.',
		'verse_ref_en'     => 'Acts 1:8 (NIV)',
		'interac_email'    => 'fgmlanaudiere@outlook.com',
		'interac_text_fr'  => 'Envoyez votre don par virement Interac à fgmlanaudiere@outlook.com. Question de sécurité : MPE — Réponse : Joliette. Merci de préciser votre nom dans le message pour que nous puissions vous envoyer un reçu.',
		'interac_text_en'  => 'Send your gift by Interac e-Transfer to fgmlanaudiere@outlook.com. Security question: MPE — Answer: Joliette. Please include your name in the message so we can send you a receipt.',
	);
}

function mpej_settings() {
	static $cache = null;
	if ( null === $cache ) {
		$saved = get_option( 'mpej_settings', array() );
		$cache = wp_parse_args( is_array( $saved ) ? $saved : array(), mpej_settings_defaults() );
	}
	return $cache;
}

function mpej_setting( $key, $fallback = '' ) {
	$s = mpej_settings();
	return ( isset( $s[ $key ] ) && '' !== $s[ $key ] ) ? $s[ $key ] : $fallback;
}

/** Language-aware setting: reads {key}_fr / {key}_en with French fallback. */
function mpej_setting_l( $key ) {
	return mpej_pick( mpej_setting( $key . '_fr' ), mpej_setting( $key . '_en' ) );
}

function mpej_notify_email() {
	$e = mpej_setting( 'notify_email' );
	if ( ! is_email( $e ) ) {
		$e = mpej_setting( 'email' );
	}
	return is_email( $e ) ? $e : get_option( 'admin_email' );
}

function mpej_map_embed_url() {
	return 'https://www.google.com/maps?q=' . rawurlencode( mpej_setting( 'map_query', mpej_setting( 'address' ) ) ) . '&output=embed';
}

function mpej_directions_url( $query = '' ) {
	$q = $query ? $query : mpej_setting( 'map_query', mpej_setting( 'address' ) );
	return 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode( $q );
}

/* ------------------------------------------------------------------ */
/* Language-aware links                                                */
/* ------------------------------------------------------------------ */

/** Translate a post ID to the current language (Polylang). */
function mpej_tr_id( $id ) {
	if ( $id && function_exists( 'pll_get_post' ) ) {
		$t = pll_get_post( $id, mpej_lang() );
		if ( $t ) {
			return (int) $t;
		}
	}
	return (int) $id;
}

/** URL of a seeded page by key (about, history, vision, beliefs, team, blog, give, contact, visit). */
function mpej_page_id( $key ) {
	$map = get_option( 'mpej_pages', array() );
	return isset( $map[ $key ] ) ? mpej_tr_id( (int) $map[ $key ] ) : 0;
}

function mpej_page_url( $key ) {
	$id = mpej_page_id( $key );
	return $id ? get_permalink( $id ) : mpej_home_url();
}

function mpej_home_url() {
	return function_exists( 'pll_home_url' ) ? pll_home_url( mpej_lang() ) : home_url( '/' );
}

function mpej_archive_url( $post_type ) {
	$url = get_post_type_archive_link( $post_type );
	return $url ? $url : mpej_home_url();
}

/** Language switcher data: list of [slug, name, url, current]. */
function mpej_languages() {
	$out = array();
	if ( function_exists( 'pll_the_languages' ) ) {
		$langs = pll_the_languages( array( 'raw' => 1, 'hide_if_empty' => 0, 'hide_if_no_translation' => 0 ) );
		if ( is_array( $langs ) ) {
			foreach ( $langs as $l ) {
				$out[] = array(
					'slug'    => $l['slug'],
					'name'    => $l['name'],
					'url'     => $l['url'],
					'current' => ! empty( $l['current_lang'] ),
				);
			}
		}
	}
	return $out;
}

/* ------------------------------------------------------------------ */
/* Services                                                            */
/* ------------------------------------------------------------------ */

function mpej_services() {
	$posts = get_posts(
		array(
			'post_type'        => 'mpej_service',
			'numberposts'      => 20,
			'orderby'          => 'menu_order title',
			'order'            => 'ASC',
			'suppress_filters' => false,
		)
	);
	$out = array();
	foreach ( $posts as $p ) {
		$out[] = array(
			'id'    => $p->ID,
			'title' => get_the_title( $p ),
			'desc'  => $p->post_excerpt,
			'day'   => (int) get_post_meta( $p->ID, '_mpej_day', true ),
			'time'  => (string) get_post_meta( $p->ID, '_mpej_time', true ),
		);
	}
	return $out;
}

/** Next service occurrence: ['ts' => unix, 'title' => string, 'live' => bool] or null. */
function mpej_next_service() {
	$tz   = wp_timezone();
	$now  = new DateTimeImmutable( 'now', $tz );
	$best = null;
	foreach ( mpej_services() as $s ) {
		if ( ! preg_match( '/^(\d{1,2}):(\d{2})/', $s['time'], $m ) ) {
			continue;
		}
		$diff  = ( $s['day'] - (int) $now->format( 'w' ) + 7 ) % 7;
		$start = $now->setTime( (int) $m[1], (int) $m[2] )->modify( '+' . $diff . ' days' );
		$live  = false;
		if ( $start < $now ) {
			if ( $now->getTimestamp() - $start->getTimestamp() < 90 * MINUTE_IN_SECONDS ) {
				$live = true;
			} else {
				$start = $start->modify( '+7 days' );
			}
		}
		if ( null === $best || $live || ( ! $best['live'] && $start->getTimestamp() < $best['ts'] ) ) {
			$best = array(
				'ts'    => $start->getTimestamp(),
				'title' => $s['title'],
				'live'  => $live,
				'date'  => $start,
			);
			if ( $live ) {
				break;
			}
		}
	}
	return $best;
}

/* ------------------------------------------------------------------ */
/* Events                                                              */
/* ------------------------------------------------------------------ */

function mpej_event_date( $id, $which = 'start' ) {
	$raw = (string) get_post_meta( $id, '_mpej_' . $which, true );
	if ( '' === $raw ) {
		return null;
	}
	try {
		return new DateTimeImmutable( str_replace( 'T', ' ', $raw ), wp_timezone() );
	} catch ( Exception $e ) {
		return null;
	}
}

function mpej_now_key() {
	return wp_date( 'Y-m-d\TH:i' );
}

function mpej_upcoming_events_query( $count = 3, $extra = array() ) {
	return new WP_Query(
		array_merge(
			array(
				'post_type'      => 'mpej_event',
				'posts_per_page' => $count,
				'meta_key'       => '_mpej_start',
				'orderby'        => 'meta_value',
				'order'          => 'ASC',
				'meta_query'     => array(
					array(
						'key'     => '_mpej_start',
						'value'   => wp_date( 'Y-m-d\T00:00' ),
						'compare' => '>=',
					),
				),
			),
			$extra
		)
	);
}

/** Remaining spots or null when unlimited. */
function mpej_event_spots( $id ) {
	$cap = (int) get_post_meta( $id, '_mpej_capacity', true );
	if ( $cap <= 0 ) {
		return null;
	}
	return max( 0, $cap - (int) get_post_meta( mpej_event_master_id( $id ), '_mpej_reg_count', true ) );
}

/** Registrations are counted on the French (default-language) post so both translations share one count. */
function mpej_event_master_id( $id ) {
	if ( function_exists( 'pll_get_post' ) && function_exists( 'pll_default_language' ) ) {
		$m = pll_get_post( $id, pll_default_language() );
		if ( $m ) {
			return (int) $m;
		}
	}
	return (int) $id;
}

function mpej_event_registration_open( $id ) {
	if ( ! get_post_meta( $id, '_mpej_registration', true ) ) {
		return false;
	}
	$start = mpej_event_date( $id );
	if ( $start && $start->getTimestamp() < time() ) {
		return false;
	}
	$spots = mpej_event_spots( $id );
	return null === $spots || $spots > 0;
}

/* ------------------------------------------------------------------ */
/* Media                                                               */
/* ------------------------------------------------------------------ */

function mpej_video_embed_url( $url ) {
	$url = trim( (string) $url );
	if ( '' === $url ) {
		return '';
	}
	if ( preg_match( '~(?:youtube\.com/(?:watch\?v=|embed/|live/|shorts/)|youtu\.be/)([A-Za-z0-9_-]{11})~', $url, $m ) ) {
		return 'https://www.youtube-nocookie.com/embed/' . $m[1];
	}
	if ( preg_match( '~vimeo\.com/(?:video/)?(\d+)~', $url, $m ) ) {
		return 'https://player.vimeo.com/video/' . $m[1];
	}
	return '';
}

function mpej_image_url( $attachment_id, $size = 'large' ) {
	$src = $attachment_id ? wp_get_attachment_image_url( (int) $attachment_id, $size ) : '';
	return $src ? $src : '';
}

/* ------------------------------------------------------------------ */
/* Icons (inline SVG, 24px grid, stroke style)                         */
/* ------------------------------------------------------------------ */

function mpej_icon( $name, $class = '' ) {
	$paths = array(
		'flame'      => '<path d="M12 22c4.4 0 7-2.9 7-6.6 0-3.3-2.2-5.4-3.6-7.6-.4 1.9-1.4 3.2-2.8 3.8.7-3.9-1-7.2-3.6-9.6.3 3.5-1.6 5.6-3.3 7.6C4.6 11.2 5 12.9 5 15.4 5 19.1 7.6 22 12 22Z"/><path d="M12 22c-1.8 0-3-1.3-3-3 0-1.9 1.6-3 2.3-4.6.9 1 1.4 1.7 1.6 2.9.6-.4 1-.9 1.2-1.6.6.9.9 1.8.9 2.9 0 2.1-1.2 3.4-3 3.4Z"/>',
		'clock'      => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
		'pin'        => '<path d="M12 21s-7-6.1-7-11.5A7 7 0 0 1 19 9.5C19 14.9 12 21 12 21Z"/><circle cx="12" cy="9.5" r="2.5"/>',
		'phone'      => '<path d="M5 4h3.2l1.6 4-2 1.3a11 11 0 0 0 4.9 4.9l1.3-2 4 1.6V17a2 2 0 0 1-2 2A15 15 0 0 1 3 6a2 2 0 0 1 2-2Z"/>',
		'mail'       => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3.5 6.5 8.5 6.5 8.5-6.5"/>',
		'calendar'   => '<rect x="3.5" y="5" width="17" height="15.5" rx="2"/><path d="M3.5 10h17M8 3v4M16 3v4"/>',
		'arrow'      => '<path d="M5 12h14M13 6l6 6-6 6"/>',
		'arrow-up'   => '<path d="M7 17 17 7M8 7h9v9"/>',
		'play'       => '<path d="M8 5.5v13l11-6.5-11-6.5Z"/>',
		'headphones' => '<path d="M4 15v-3a8 8 0 0 1 16 0v3"/><rect x="3" y="14" width="4.5" height="6.5" rx="1.5"/><rect x="16.5" y="14" width="4.5" height="6.5" rx="1.5"/>',
		'download'   => '<path d="M12 4v11M7 10l5 5 5-5M5 20h14"/>',
		'users'      => '<circle cx="9" cy="8.5" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><path d="M16 5.2a3.5 3.5 0 0 1 0 6.6M18 14.2A6.5 6.5 0 0 1 21.5 20"/>',
		'menu'       => '<path d="M4 7h16M4 12h16M4 17h10"/>',
		'close'      => '<path d="M6 6l12 12M18 6 6 18"/>',
		'chevron'    => '<path d="m6 9 6 6 6-6"/>',
		'left'       => '<path d="m15 6-6 6 6 6"/>',
		'right'      => '<path d="m9 6 6 6-6 6"/>',
		'search'     => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
		'share'      => '<circle cx="18" cy="5.5" r="2.5"/><circle cx="6" cy="12" r="2.5"/><circle cx="18" cy="18.5" r="2.5"/><path d="m8.2 10.8 7.6-4.1M8.2 13.2l7.6 4.1"/>',
		'link'       => '<path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1"/><path d="M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/>',
		'check'      => '<path d="m5 12.5 4.5 4.5L19 7.5"/>',
		'book'       => '<path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v15H6.5A2.5 2.5 0 0 0 4 20.5v-15Z"/><path d="M4 20.5A2.5 2.5 0 0 0 6.5 23H20v-5"/>',
		'heart'      => '<path d="M12 20s-7.5-4.6-7.5-10.2A4.3 4.3 0 0 1 12 7.2a4.3 4.3 0 0 1 7.5 2.6C19.5 15.4 12 20 12 20Z"/>',
		'facebook'   => '<path d="M14 8.5V7c0-.8.5-1.2 1.2-1.2H17V2.5h-2.6C11.6 2.5 10.5 4.3 10.5 7v1.5H8V12h2.5v9.5H14V12h2.6l.4-3.5h-3Z" fill="currentColor" stroke="none"/>',
		'instagram'  => '<rect x="3.5" y="3.5" width="17" height="17" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.3" cy="6.7" r="1" fill="currentColor" stroke="none"/>',
		'youtube'    => '<path d="M21.6 7.2a2.6 2.6 0 0 0-1.8-1.8C18.2 5 12 5 12 5s-6.2 0-7.8.4A2.6 2.6 0 0 0 2.4 7.2 27 27 0 0 0 2 12a27 27 0 0 0 .4 4.8 2.6 2.6 0 0 0 1.8 1.8C5.8 19 12 19 12 19s6.2 0 7.8-.4a2.6 2.6 0 0 0 1.8-1.8A27 27 0 0 0 22 12a27 27 0 0 0-.4-4.8Z"/><path d="m10 15 5.2-3L10 9v6Z" fill="currentColor" stroke="none"/>',
	);
	if ( ! isset( $paths[ $name ] ) ) {
		return '';
	}
	return '<svg class="mpej-icon ' . esc_attr( $class ) . '" viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $paths[ $name ] . '</svg>';
}
