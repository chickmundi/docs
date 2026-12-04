<?php
/**
 * Content shortcodes usable in any page: [mpej_services] [mpej_team] [mpej_interac] [mpej_map] [mpej_subpages] [mpej_contact_info]
 */

defined( 'ABSPATH' ) || exit;

add_shortcode(
	'mpej_services',
	function () {
		$services = mpej_services();
		if ( ! $services ) {
			return '';
		}
		$html = '<div class="mpej-services">';
		foreach ( $services as $s ) {
			$html .= '<article class="mpej-service">';
			$html .= '<p class="mpej-service__day">' . esc_html( mpej_day_name( $s['day'] ) ) . '</p>';
			$html .= '<p class="mpej-service__time">' . esc_html( mpej_format_time( $s['time'] ) ) . '</p>';
			$html .= '<h3 class="mpej-service__title">' . esc_html( $s['title'] ) . '</h3>';
			if ( $s['desc'] ) {
				$html .= '<p class="mpej-service__desc">' . esc_html( $s['desc'] ) . '</p>';
			}
			$html .= '</article>';
		}
		return $html . '</div>';
	}
);

add_shortcode(
	'mpej_team',
	function () {
		$people = get_posts(
			array(
				'post_type'        => 'mpej_team',
				'numberposts'      => 50,
				'orderby'          => 'menu_order title',
				'order'            => 'ASC',
				'suppress_filters' => false,
			)
		);
		if ( ! $people ) {
			return '';
		}
		$html = '<div class="mpej-team">';
		foreach ( $people as $p ) {
			$html .= '<article class="mpej-person">';
			$html .= '<div class="mpej-person__photo">' . ( has_post_thumbnail( $p ) ? get_the_post_thumbnail( $p, 'medium_large', array( 'loading' => 'lazy' ) ) : mpej_icon( 'users' ) ) . '</div>';
			$html .= '<div class="mpej-person__body"><h3>' . esc_html( get_the_title( $p ) ) . '</h3>';
			$role  = get_post_meta( $p->ID, '_mpej_role', true );
			if ( $role ) {
				$html .= '<p class="mpej-person__role">' . esc_html( $role ) . '</p>';
			}
			$html .= wp_kses_post( wpautop( $p->post_content ) ) . '</div></article>';
		}
		return $html . '</div>';
	}
);

add_shortcode(
	'mpej_interac',
	function () {
		$email = mpej_setting( 'interac_email' );
		$html  = '<div class="mpej-interac">';
		$html .= '<div class="mpej-interac__head">' . mpej_icon( 'mail' ) . '<h3>' . esc_html( mpej_t( 'interac_title' ) ) . '</h3></div>';
		if ( $email ) {
			$html .= '<p class="mpej-interac__label">' . esc_html( mpej_t( 'interac_email' ) ) . '</p>';
			$html .= '<p class="mpej-interac__email"><span data-copy-text>' . esc_html( $email ) . '</span> <button type="button" class="mpej-copy" data-copy="' . esc_attr( $email ) . '" data-copied="' . esc_attr( mpej_t( 'copied' ) ) . '">' . mpej_icon( 'link' ) . '<span>' . esc_html( 'en' === mpej_lang() ? 'Copy' : 'Copier' ) . '</span></button></p>';
		}
		$html .= '<p class="mpej-interac__text">' . esc_html( mpej_setting_l( 'interac_text' ) ) . '</p>';
		return $html . '</div>';
	}
);

add_shortcode(
	'mpej_map',
	function () {
		return '<div class="mpej-map"><iframe title="' . esc_attr( mpej_setting( 'address' ) ) . '" src="' . esc_url( mpej_map_embed_url() ) . '" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe></div>';
	}
);

add_shortcode(
	'mpej_contact_info',
	function () {
		$html  = '<ul class="mpej-contact-info">';
		$html .= '<li>' . mpej_icon( 'pin' ) . '<span><strong>' . esc_html( mpej_t( 'address' ) ) . '</strong><a href="' . esc_url( mpej_directions_url() ) . '" target="_blank" rel="noopener">' . esc_html( mpej_setting( 'address' ) ) . '</a></span></li>';
		if ( mpej_setting( 'phone' ) ) {
			$html .= '<li>' . mpej_icon( 'phone' ) . '<span><strong>' . esc_html( mpej_t( 'phone_label' ) ) . '</strong><a href="tel:' . esc_attr( preg_replace( '/[^0-9+]/', '', mpej_setting( 'phone' ) ) ) . '">' . esc_html( mpej_setting( 'phone' ) ) . '</a></span></li>';
		}
		if ( mpej_setting( 'email' ) ) {
			$html .= '<li>' . mpej_icon( 'mail' ) . '<span><strong>' . esc_html( mpej_t( 'email_label' ) ) . '</strong><a href="mailto:' . esc_attr( antispambot( mpej_setting( 'email' ) ) ) . '">' . esc_html( antispambot( mpej_setting( 'email' ) ) ) . '</a></span></li>';
		}
		return $html . '</ul>';
	}
);

add_shortcode(
	'mpej_subpages',
	function () {
		$cards = array(
			'history' => 'book',
			'vision'  => 'flame',
			'beliefs' => 'heart',
			'team'    => 'users',
		);
		$html = '<div class="mpej-subpages">';
		foreach ( $cards as $key => $icon ) {
			$id = mpej_page_id( $key );
			if ( ! $id ) {
				continue;
			}
			$html .= '<a class="mpej-subpage" href="' . esc_url( get_permalink( $id ) ) . '">' . mpej_icon( $icon ) . '<span>' . esc_html( get_the_title( $id ) ) . '</span>' . mpej_icon( 'arrow' ) . '</a>';
		}
		return $html . '</div>';
	}
);
