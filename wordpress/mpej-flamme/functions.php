<?php
/**
 * MPEJ Flamme — theme functions.
 */

defined( 'ABSPATH' ) || exit;

define( 'MPEJ_THEME_VERSION', '1.0.0' );

/* ------------------------------------------------------------------ */
/* Fallbacks when the MPEJ Core plugin is not active                    */
/* ------------------------------------------------------------------ */
if ( ! function_exists( 'mpej_t' ) ) {
	function mpej_lang() { return 'fr'; }
	function mpej_t( $k ) { return ucfirst( str_replace( '_', ' ', $k ) ); }
	function mpej_e( $k ) { echo esc_html( mpej_t( $k ) ); }
	function mpej_icon( $n, $c = '' ) { return ''; }
	function mpej_setting( $k, $f = '' ) { return $f; }
	function mpej_setting_l( $k ) { return ''; }
	function mpej_page_url( $k ) { return home_url( '/' ); }
	function mpej_page_id( $k ) { return 0; }
	function mpej_home_url() { return home_url( '/' ); }
	function mpej_archive_url( $pt ) { return home_url( '/' ); }
	function mpej_languages() { return array(); }
	function mpej_services() { return array(); }
	function mpej_format_time( $t ) { return $t; }
	function mpej_day_name( $d ) { return ''; }
	function mpej_directions_url( $q = '' ) { return '#'; }
}

function mpej_theme_has_core() {
	return defined( 'MPEJ_CORE_VERSION' );
}

/* ------------------------------------------------------------------ */
/* Setup                                                               */
/* ------------------------------------------------------------------ */
add_action(
	'after_setup_theme',
	function () {
		add_theme_support( 'title-tag' );
		add_theme_support( 'post-thumbnails' );
		add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script', 'navigation-widgets' ) );
		add_theme_support( 'responsive-embeds' );
		add_theme_support( 'align-wide' );
		add_theme_support( 'editor-styles' );
		add_editor_style( 'assets/editor.css' );
		add_theme_support(
			'editor-color-palette',
			array(
				array( 'name' => 'Encre', 'slug' => 'ink', 'color' => '#1d1315' ),
				array( 'name' => 'Vin', 'slug' => 'wine', 'color' => '#2b0d10' ),
				array( 'name' => 'Braise', 'slug' => 'ember', 'color' => '#a3171c' ),
				array( 'name' => 'Flamme', 'slug' => 'flame', 'color' => '#e2492f' ),
				array( 'name' => 'Ambre', 'slug' => 'amber', 'color' => '#f2a13b' ),
				array( 'name' => 'Sable', 'slug' => 'sand', 'color' => '#f7ebdd' ),
				array( 'name' => 'Crème', 'slug' => 'cream', 'color' => '#fff9f2' ),
			)
		);
		register_nav_menus(
			array(
				'primary' => 'Menu principal',
				'footer'  => 'Menu du pied de page',
			)
		);
		set_post_thumbnail_size( 1200, 800, true );
		add_image_size( 'mpej-card', 800, 560, true );
		add_image_size( 'mpej-tall', 640, 860, true );
		add_image_size( 'mpej-hero', 2200, 1300, false );
	}
);

add_action(
	'wp_enqueue_scripts',
	function () {
		wp_enqueue_style( 'mpej-fonts', 'https://fonts.bunny.net/css?family=bricolage-grotesque:500,600,700,800|figtree:400,500,600,700|instrument-serif:400,400i&display=swap', array(), null );
		$ver = function ( $rel ) {
			$file = get_stylesheet_directory() . $rel;
			return MPEJ_THEME_VERSION . ( file_exists( $file ) ? '.' . filemtime( $file ) : '' );
		};
		wp_enqueue_style( 'mpej-theme', get_stylesheet_uri(), array( 'mpej-fonts' ), $ver( '/style.css' ) );
		wp_enqueue_script( 'mpej-site', get_stylesheet_directory_uri() . '/assets/js/site.js', array(), $ver( '/assets/js/site.js' ), array( 'strategy' => 'defer', 'in_footer' => true ) );
	}
);

add_action(
	'wp_head',
	function () {
		echo '<link rel="preconnect" href="https://fonts.bunny.net" crossorigin>' . "\n";
		echo '<meta name="theme-color" content="#2b0d10">' . "\n";
	},
	1
);

add_filter( 'excerpt_length', fn() => 22 );
add_filter( 'excerpt_more', fn() => '…' );

/* ------------------------------------------------------------------ */
/* Template helpers                                                    */
/* ------------------------------------------------------------------ */

/** Logo mark (flame in a gradient tile). */
function mpej_logo_mark() {
	return '<span class="logo-mark" aria-hidden="true"><svg viewBox="0 0 40 40" width="40" height="40"><defs><linearGradient id="mpejFire" x1="0" y1="1" x2="1" y2="0"><stop offset="0" stop-color="#a3171c"/><stop offset=".55" stop-color="#e2492f"/><stop offset="1" stop-color="#f2a13b"/></linearGradient></defs><rect width="40" height="40" rx="12" fill="url(#mpejFire)"/><path d="M20 33c5.2 0 8.3-3.4 8.3-7.8 0-3.9-2.6-6.4-4.3-9-.5 2.3-1.7 3.8-3.3 4.5.8-4.6-1.2-8.5-4.3-11.4.4 4.1-1.9 6.6-3.9 9-1.7 2-1.2 4-1.2 6.9C11.3 29.6 14.8 33 20 33Z" fill="#fff"/><path d="M20 33c-2.1 0-3.6-1.5-3.6-3.6 0-2.2 1.9-3.6 2.7-5.4 1.1 1.2 1.7 2 1.9 3.4.7-.5 1.2-1.1 1.4-1.9.7 1.1 1.1 2.1 1.1 3.4 0 2.5-1.4 4.1-3.5 4.1Z" fill="#f2a13b"/></svg></span>';
}

/** Highlight part of a title with the serif-italic fire style. */
function mpej_accent( $text, $words = array( 'Plein Évangile', 'Full Gospel', 'Saint-Esprit', 'Holy Spirit', 'famille', 'family' ) ) {
	$text = esc_html( $text );
	foreach ( $words as $w ) {
		$ew = esc_html( $w );
		if ( false !== mb_stripos( $text, $ew ) ) {
			return preg_replace( '/(' . preg_quote( $ew, '/' ) . ')/iu', '<em class="accent">$1</em>', $text, 1 );
		}
	}
	return $text;
}

/** Fallback navigation (used until a menu is assigned to "Menu principal"). */
function mpej_nav_items() {
	$items = array(
		array( 'label' => mpej_t( 'home' ), 'url' => mpej_home_url() ),
		array(
			'label'    => mpej_t( 'about' ),
			'url'      => mpej_page_url( 'about' ),
			'children' => array(
				array( 'label' => mpej_t( 'history' ), 'url' => mpej_page_url( 'history' ) ),
				array( 'label' => mpej_t( 'vision' ), 'url' => mpej_page_url( 'vision' ) ),
				array( 'label' => mpej_t( 'beliefs' ), 'url' => mpej_page_url( 'beliefs' ) ),
				array( 'label' => mpej_t( 'team' ), 'url' => mpej_page_url( 'team' ) ),
			),
		),
		array( 'label' => mpej_t( 'sermons' ), 'url' => mpej_archive_url( 'mpej_sermon' ) ),
		array( 'label' => mpej_t( 'events' ), 'url' => mpej_archive_url( 'mpej_event' ) ),
	);
	$min = array();
	if ( post_type_exists( 'mpej_ministry' ) ) {
		foreach ( get_posts( array( 'post_type' => 'mpej_ministry', 'numberposts' => 20, 'orderby' => 'menu_order title', 'order' => 'ASC', 'suppress_filters' => false ) ) as $m ) {
			$min[] = array( 'label' => get_the_title( $m ), 'url' => get_permalink( $m ) );
		}
	}
	$min[]   = array( 'label' => mpej_t( 'all_ministries' ), 'url' => mpej_archive_url( 'mpej_ministry' ), 'class' => 'is-all' );
	$items[] = array( 'label' => mpej_t( 'ministries' ), 'url' => mpej_archive_url( 'mpej_ministry' ), 'children' => $min );
	$items[] = array( 'label' => mpej_t( 'blog' ), 'url' => mpej_page_url( 'blog' ) );
	$items[] = array( 'label' => mpej_t( 'contact' ), 'url' => mpej_page_url( 'contact' ) );
	return $items;
}

function mpej_current_url() {
	global $wp;
	return trailingslashit( home_url( $wp->request ) );
}

function mpej_render_nav( $items, $id = 'nav' ) {
	$cur = mpej_current_url();
	echo '<ul class="nav-list">';
	foreach ( $items as $i => $it ) {
		$active = trailingslashit( $it['url'] ) === $cur;
		if ( ! empty( $it['children'] ) ) {
			foreach ( $it['children'] as $c ) {
				if ( trailingslashit( $c['url'] ) === $cur ) {
					$active = true;
				}
			}
			$sid = $id . '-sub-' . $i;
			echo '<li class="nav-item has-sub' . ( $active ? ' is-active' : '' ) . '">';
			echo '<button type="button" class="nav-link nav-toggle" aria-expanded="false" aria-controls="' . esc_attr( $sid ) . '">' . esc_html( $it['label'] ) . mpej_icon( 'chevron', 'chev' ) . '</button>'; // phpcs:ignore WordPress.Security.EscapeOutput
			echo '<ul class="sub" id="' . esc_attr( $sid ) . '">';
			foreach ( $it['children'] as $c ) {
				echo '<li><a class="' . esc_attr( $c['class'] ?? '' ) . '" href="' . esc_url( $c['url'] ) . '"' . ( trailingslashit( $c['url'] ) === $cur ? ' aria-current="page"' : '' ) . '>' . esc_html( $c['label'] ) . '</a></li>';
			}
			echo '</ul></li>';
		} else {
			echo '<li class="nav-item' . ( $active ? ' is-active' : '' ) . '"><a class="nav-link" href="' . esc_url( $it['url'] ) . '"' . ( $active ? ' aria-current="page"' : '' ) . '>' . esc_html( $it['label'] ) . '</a></li>';
		}
	}
	echo '</ul>';
}

function mpej_primary_nav( $id = 'nav' ) {
	if ( has_nav_menu( 'primary' ) ) {
		wp_nav_menu(
			array(
				'theme_location' => 'primary',
				'container'      => false,
				'menu_class'     => 'nav-list wp-menu',
				'depth'          => 2,
			)
		);
		return;
	}
	mpej_render_nav( mpej_nav_items(), $id );
}

function mpej_lang_switch( $class = '' ) {
	$langs = mpej_languages();
	if ( count( $langs ) < 2 ) {
		return;
	}
	echo '<nav class="lang-switch ' . esc_attr( $class ) . '" aria-label="' . esc_attr( mpej_t( 'language' ) ) . '">';
	foreach ( $langs as $l ) {
		echo '<a href="' . esc_url( $l['url'] ) . '" hreflang="' . esc_attr( $l['slug'] ) . '" lang="' . esc_attr( $l['slug'] ) . '"' . ( $l['current'] ? ' aria-current="true" class="is-current"' : '' ) . ' title="' . esc_attr( $l['name'] ) . '">' . esc_html( strtoupper( $l['slug'] ) ) . '</a>';
	}
	echo '</nav>';
}

/** Section heading block. */
function mpej_section_head( $kicker, $title, $sub = '', $link = '', $link_label = '', $class = '' ) {
	echo '<header class="section-head ' . esc_attr( $class ) . '"><div>';
	if ( $kicker ) {
		echo '<p class="kicker"><span class="kicker-dot"></span>' . esc_html( $kicker ) . '</p>';
	}
	echo '<h2 class="section-title">' . wp_kses( $title, array( 'em' => array( 'class' => true ), 'br' => array() ) ) . '</h2>';
	if ( $sub ) {
		echo '<p class="section-sub">' . esc_html( $sub ) . '</p>';
	}
	echo '</div>';
	if ( $link ) {
		echo '<a class="btn btn--ghost" href="' . esc_url( $link ) . '">' . esc_html( $link_label ) . mpej_icon( 'arrow' ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}
	echo '</header>';
}

/** Inner page hero. */
function mpej_page_hero( $title, $sub = '', $kicker = '', $image_url = '' ) {
	get_template_part(
		'template-parts/page-hero',
		null,
		array(
			'title'  => $title,
			'sub'    => $sub,
			'kicker' => $kicker,
			'image'  => $image_url,
		)
	);
}

/** Date badge for events. */
function mpej_date_badge( $dt ) {
	if ( ! $dt ) {
		return '';
	}
	$month = mb_substr( mpej_month_name( (int) $dt->format( 'n' ) ), 0, 3 );
	return '<span class="date-badge"><span class="date-badge__d">' . esc_html( $dt->format( 'j' ) ) . '</span><span class="date-badge__m">' . esc_html( $month ) . '</span></span>';
}

function mpej_event_time_range( $id ) {
	$s = function_exists( 'mpej_event_date' ) ? mpej_event_date( $id ) : null;
	$e = function_exists( 'mpej_event_date' ) ? mpej_event_date( $id, 'end' ) : null;
	if ( ! $s ) {
		return '';
	}
	$out = mpej_format_time( $s->format( 'H:i' ) );
	if ( $e && $e->format( 'Y-m-d' ) === $s->format( 'Y-m-d' ) ) {
		$out .= ' – ' . mpej_format_time( $e->format( 'H:i' ) );
	}
	return $out;
}

function mpej_event_date_label( $id ) {
	$s = mpej_event_date( $id );
	$e = mpej_event_date( $id, 'end' );
	if ( ! $s ) {
		return '';
	}
	$label = mpej_format_date( $s );
	if ( $e && $e->format( 'Y-m-d' ) !== $s->format( 'Y-m-d' ) ) {
		$label .= ' → ' . mpej_format_date( $e );
	}
	return $label;
}

/** Post date in the current language. */
function mpej_post_date( $post = null ) {
	$ts = get_post_timestamp( $post );
	if ( ! $ts || ! function_exists( 'mpej_format_date' ) ) {
		return get_the_date( '', $post );
	}
	return mpej_format_date( ( new DateTimeImmutable( '@' . $ts ) )->setTimezone( wp_timezone() ), false );
}

/** Share links. */
function mpej_share_links( $url, $title ) {
	$u = rawurlencode( $url );
	$t = rawurlencode( $title );
	echo '<div class="share"><span class="share__label">' . esc_html( mpej_t( 'share' ) ) . '</span>';
	echo '<a class="icon-btn" target="_blank" rel="noopener" href="https://www.facebook.com/sharer/sharer.php?u=' . esc_attr( $u ) . '" aria-label="Facebook">' . mpej_icon( 'facebook' ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput
	echo '<a class="icon-btn" target="_blank" rel="noopener" href="https://wa.me/?text=' . esc_attr( $t . '%20' . $u ) . '" aria-label="WhatsApp">' . mpej_icon( 'share' ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput
	echo '<a class="icon-btn" href="mailto:?subject=' . esc_attr( $t ) . '&amp;body=' . esc_attr( $u ) . '" aria-label="Email">' . mpej_icon( 'mail' ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput
	echo '<button type="button" class="icon-btn mpej-copy" data-copy="' . esc_attr( $url ) . '" data-copied="' . esc_attr( mpej_t( 'copied' ) ) . '" aria-label="' . esc_attr( mpej_t( 'copy_link' ) ) . '">' . mpej_icon( 'link' ) . '</button>'; // phpcs:ignore WordPress.Security.EscapeOutput
	echo '</div>';
}

/** Social icon links from the church settings. */
function mpej_socials() {
	$out = '';
	foreach ( array( 'facebook', 'instagram', 'youtube' ) as $n ) {
		$url = mpej_setting( $n );
		if ( $url ) {
			$out .= '<a class="icon-btn" href="' . esc_url( $url ) . '" target="_blank" rel="noopener" aria-label="' . esc_attr( ucfirst( $n ) ) . '">' . mpej_icon( $n ) . '</a>';
		}
	}
	return $out ? '<div class="socials">' . $out . '</div>' : '';
}

/** Key of a seeded page (about, give, contact…) for the current page, in any language. */
function mpej_page_key( $id ) {
	$map = get_option( 'mpej_pages', array() );
	foreach ( (array) $map as $key => $fr_id ) {
		if ( (int) $fr_id === (int) $id || ( function_exists( 'mpej_tr_id' ) && mpej_tr_id( $fr_id ) === (int) $id ) ) {
			return $key;
		}
	}
	return '';
}

/** Pagination in the current language. */
function mpej_pagination() {
	$links = paginate_links(
		array(
			'type'      => 'array',
			'prev_text' => mpej_icon( 'left' ) . '<span class="screen-reader-text">' . esc_html( mpej_t( 'newer_posts' ) ) . '</span>',
			'next_text' => mpej_icon( 'right' ) . '<span class="screen-reader-text">' . esc_html( mpej_t( 'older_posts' ) ) . '</span>',
		)
	);
	if ( $links ) {
		echo '<nav class="pagination" aria-label="Pagination">' . implode( '', $links ) . '</nav>'; // phpcs:ignore
	}
}
