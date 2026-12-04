<?php
/**
 * "MPEJ" admin menu: church settings (bilingual fields).
 */

defined( 'ABSPATH' ) || exit;

function mpej_settings_schema() {
	return array(
		'Église'             => array(
			'short_name'   => array( 'Nom court', 'text' ),
			'address'      => array( 'Adresse', 'text' ),
			'map_query'    => array( 'Adresse utilisée pour la carte Google', 'text' ),
			'phone'        => array( 'Téléphone', 'text' ),
			'email'        => array( 'Courriel public', 'email' ),
			'notify_email' => array( 'Courriel qui reçoit les formulaires (vide = courriel public)', 'email' ),
			'facebook'     => array( 'Facebook (URL)', 'url' ),
			'instagram'    => array( 'Instagram (URL)', 'url' ),
			'youtube'      => array( 'YouTube (URL)', 'url' ),
		),
		'Page d’accueil'     => array(
			'hero_kicker'  => array( 'Surtitre de la bannière', 'text', true ),
			'hero_title'   => array( 'Titre de la bannière', 'text', true ),
			'hero_text'    => array( 'Texte de la bannière', 'textarea', true ),
			'hero_image'   => array( 'Image de la bannière', 'image' ),
			'welcome_text' => array( 'Message de bienvenue du pasteur', 'textarea', true ),
			'pastor_name'  => array( 'Nom du pasteur', 'text' ),
			'pastor_role'  => array( 'Rôle du pasteur', 'text', true ),
			'pastor_image' => array( 'Photo du pasteur', 'image' ),
			'vision'       => array( 'Énoncé de vision', 'textarea', true ),
			'verse_text'   => array( 'Verset de la semaine', 'textarea', true ),
			'verse_ref'    => array( 'Référence du verset', 'text', true ),
		),
		'Dons'               => array(
			'interac_email' => array( 'Courriel Interac', 'email' ),
			'interac_text'  => array( 'Instructions Interac', 'textarea', true ),
		),
	);
}

add_action(
	'admin_menu',
	function () {
		add_menu_page( 'MPEJ', 'MPEJ', 'edit_others_posts', 'mpej', 'mpej_render_dashboard_page', 'dashicons-heart', 3 );
		add_submenu_page( 'mpej', 'Tableau de bord MPEJ', 'Tableau de bord', 'edit_others_posts', 'mpej', 'mpej_render_dashboard_page' );
		add_submenu_page( 'mpej', 'Réglages de l’église', 'Réglages', 'manage_options', 'mpej-settings', 'mpej_render_settings_page' );
	}
);

add_action(
	'admin_init',
	function () {
		register_setting(
			'mpej_settings',
			'mpej_settings',
			array(
				'type'              => 'array',
				'sanitize_callback' => 'mpej_sanitize_settings',
			)
		);
	}
);

function mpej_sanitize_settings( $input ) {
	$out = get_option( 'mpej_settings', array() );
	$out = is_array( $out ) ? $out : array();
	foreach ( mpej_settings_schema() as $fields ) {
		foreach ( $fields as $key => $f ) {
			$keys = ! empty( $f[2] ) ? array( $key . '_fr', $key . '_en' ) : array( $key );
			foreach ( $keys as $k ) {
				if ( ! isset( $input[ $k ] ) ) {
					continue;
				}
				$v = $input[ $k ];
				switch ( $f[1] ) {
					case 'email':
						$v = sanitize_email( $v );
						break;
					case 'url':
						$v = esc_url_raw( $v );
						break;
					case 'image':
						$v = absint( $v );
						break;
					case 'textarea':
						$v = sanitize_textarea_field( $v );
						break;
					default:
						$v = sanitize_text_field( $v );
				}
				$out[ $k ] = $v;
			}
		}
	}
	return $out;
}

function mpej_render_settings_page() {
	$s = mpej_settings();
	echo '<div class="wrap"><h1>Réglages de l’église</h1>';
	echo '<p>Les champs marqués FR / EN s’affichent selon la langue du visiteur. Si l’anglais est vide, le français est utilisé.</p>';
	echo '<form method="post" action="options.php">';
	settings_fields( 'mpej_settings' );
	foreach ( mpej_settings_schema() as $section => $fields ) {
		echo '<h2>' . esc_html( $section ) . '</h2><table class="form-table"><tbody>';
		foreach ( $fields as $key => $f ) {
			$keys = ! empty( $f[2] ) ? array( $key . '_fr' => 'FR', $key . '_en' => 'EN' ) : array( $key => '' );
			echo '<tr><th>' . esc_html( $f[0] ) . '</th><td>';
			foreach ( $keys as $k => $tag ) {
				$name = 'mpej_settings[' . $k . ']';
				$val  = $s[ $k ] ?? '';
				echo '<div style="margin-bottom:8px">';
				if ( $tag ) {
					echo '<strong style="display:inline-block;width:28px">' . esc_html( $tag ) . '</strong>';
				}
				if ( 'textarea' === $f[1] ) {
					echo '<textarea name="' . esc_attr( $name ) . '" rows="4" class="large-text" style="max-width:640px">' . esc_textarea( $val ) . '</textarea>';
				} elseif ( 'image' === $f[1] ) {
					echo '<input type="number" id="mpej-set-' . esc_attr( $k ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $val ) . '" class="small-text"> <button type="button" class="button mpej-pick" data-target="mpej-set-' . esc_attr( $k ) . '" data-mode="ids">Choisir une image</button> ';
					if ( $val ) {
						echo wp_get_attachment_image( (int) $val, array( 80, 80 ), false, array( 'style' => 'vertical-align:middle' ) );
					}
				} else {
					echo '<input type="' . esc_attr( 'email' === $f[1] ? 'email' : ( 'url' === $f[1] ? 'url' : 'text' ) ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $val ) . '" class="regular-text" style="width:100%;max-width:640px">';
				}
				echo '</div>';
			}
			echo '</td></tr>';
		}
		echo '</tbody></table>';
	}
	submit_button( 'Enregistrer' );
	echo '</form></div>';
}
