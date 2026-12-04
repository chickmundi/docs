<?php
/**
 * Meta fields (registered for REST) and simple meta boxes.
 */

defined( 'ABSPATH' ) || exit;

function mpej_meta_fields() {
	$days = array();
	foreach ( range( 0, 6 ) as $d ) {
		$days[ $d ] = mpej_strings()[ 'day_' . $d ][0];
	}
	return array(
		'mpej_sermon'   => array(
			'speaker'   => array( 'label' => 'Orateur', 'type' => 'text' ),
			'scripture' => array( 'label' => 'Références bibliques (séparées par des virgules)', 'type' => 'text' ),
			'video_url' => array( 'label' => 'Lien vidéo (YouTube ou Vimeo)', 'type' => 'url' ),
			'audio_url' => array( 'label' => 'Fichier audio (MP3)', 'type' => 'file' ),
			'pdf_url'   => array( 'label' => 'Notes en PDF', 'type' => 'file' ),
		),
		'mpej_event'    => array(
			'start'        => array( 'label' => 'Début', 'type' => 'datetime' ),
			'end'          => array( 'label' => 'Fin', 'type' => 'datetime' ),
			'location'     => array( 'label' => 'Lieu', 'type' => 'text' ),
			'map_query'    => array( 'label' => 'Adresse pour la carte (si différente)', 'type' => 'text' ),
			'registration' => array( 'label' => 'Inscription requise / formulaire activé', 'type' => 'checkbox' ),
			'capacity'     => array( 'label' => 'Capacité (0 = illimitée)', 'type' => 'number' ),
			'reg_count'    => array( 'label' => 'Personnes inscrites (calculé automatiquement)', 'type' => 'number' ),
		),
		'mpej_ministry' => array(
			'leader'   => array( 'label' => 'Responsable', 'type' => 'text' ),
			'schedule' => array( 'label' => 'Horaire', 'type' => 'text' ),
			'gallery'  => array( 'label' => 'Galerie (images)', 'type' => 'gallery' ),
		),
		'mpej_service'  => array(
			'day'  => array( 'label' => 'Jour', 'type' => 'select', 'options' => $days ),
			'time' => array( 'label' => 'Heure', 'type' => 'time' ),
		),
		'mpej_team'     => array(
			'role' => array( 'label' => 'Rôle', 'type' => 'text' ),
		),
	);
}

add_action(
	'init',
	function () {
		foreach ( mpej_meta_fields() as $pt => $fields ) {
			foreach ( $fields as $key => $f ) {
				$type = in_array( $f['type'], array( 'number', 'select' ), true ) ? 'integer' : ( 'checkbox' === $f['type'] ? 'boolean' : 'string' );
				register_post_meta(
					$pt,
					'_mpej_' . $key,
					array(
						'type'          => $type,
						'single'        => true,
						'show_in_rest'  => true,
						'auth_callback' => function ( $allowed, $meta_key, $post_id ) {
							return current_user_can( 'edit_post', $post_id );
						},
					)
				);
			}
		}
	}
);

add_action(
	'add_meta_boxes',
	function () {
		foreach ( array_keys( mpej_meta_fields() ) as $pt ) {
			add_meta_box( 'mpej_details', 'Détails', 'mpej_render_meta_box', $pt, 'normal', 'high' );
		}
		add_meta_box( 'mpej_submission', 'Contenu reçu', 'mpej_render_submission_box', 'mpej_submission', 'normal', 'high' );
	}
);

function mpej_render_meta_box( $post ) {
	$fields = mpej_meta_fields()[ $post->post_type ] ?? array();
	wp_nonce_field( 'mpej_meta', 'mpej_meta_nonce' );
	echo '<table class="form-table mpej-meta"><tbody>';
	foreach ( $fields as $key => $f ) {
		$name = 'mpej_meta[' . $key . ']';
		$val  = get_post_meta( $post->ID, '_mpej_' . $key, true );
		echo '<tr><th><label for="mpej-' . esc_attr( $key ) . '">' . esc_html( $f['label'] ) . '</label></th><td>';
		switch ( $f['type'] ) {
			case 'checkbox':
				echo '<input type="hidden" name="' . esc_attr( $name ) . '" value="0"><label><input type="checkbox" id="mpej-' . esc_attr( $key ) . '" name="' . esc_attr( $name ) . '" value="1" ' . checked( (bool) $val, true, false ) . '> Oui</label>';
				break;
			case 'select':
				echo '<select id="mpej-' . esc_attr( $key ) . '" name="' . esc_attr( $name ) . '">';
				foreach ( $f['options'] as $ov => $ol ) {
					echo '<option value="' . esc_attr( $ov ) . '" ' . selected( (string) $val, (string) $ov, false ) . '>' . esc_html( $ol ) . '</option>';
				}
				echo '</select>';
				break;
			case 'datetime':
				echo '<input type="datetime-local" id="mpej-' . esc_attr( $key ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $val ) . '">';
				break;
			case 'time':
				echo '<input type="time" id="mpej-' . esc_attr( $key ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $val ) . '">';
				break;
			case 'number':
				echo '<input type="number" min="0" id="mpej-' . esc_attr( $key ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $val ) . '" class="small-text">';
				break;
			case 'file':
				echo '<input type="url" class="regular-text" id="mpej-' . esc_attr( $key ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $val ) . '"> <button type="button" class="button mpej-pick" data-target="mpej-' . esc_attr( $key ) . '" data-mode="url">Choisir un fichier</button>';
				break;
			case 'gallery':
				echo '<input type="text" class="regular-text" id="mpej-' . esc_attr( $key ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $val ) . '" placeholder="ID des images, séparés par des virgules"> <button type="button" class="button mpej-pick" data-target="mpej-' . esc_attr( $key ) . '" data-mode="ids" data-multiple="1">Choisir des images</button>';
				$ids = array_filter( array_map( 'absint', explode( ',', (string) $val ) ) );
				if ( $ids ) {
					echo '<p class="mpej-thumbs">';
					foreach ( $ids as $id ) {
						echo wp_get_attachment_image( $id, array( 60, 60 ) );
					}
					echo '</p>';
				}
				break;
			default:
				echo '<input type="' . ( 'url' === $f['type'] ? 'url' : 'text' ) . '" class="regular-text" id="mpej-' . esc_attr( $key ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $val ) . '">';
		}
		echo '</td></tr>';
	}
	echo '</tbody></table>';
}

add_action(
	'save_post',
	function ( $post_id, $post ) {
		if ( ! isset( $_POST['mpej_meta_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['mpej_meta_nonce'] ), 'mpej_meta' ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$fields = mpej_meta_fields()[ $post->post_type ] ?? array();
		$input  = isset( $_POST['mpej_meta'] ) ? (array) wp_unslash( $_POST['mpej_meta'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		foreach ( $fields as $key => $f ) {
			if ( ! array_key_exists( $key, $input ) ) {
				continue;
			}
			$v = $input[ $key ];
			switch ( $f['type'] ) {
				case 'checkbox':
					$v = (bool) $v;
					break;
				case 'number':
				case 'select':
					$v = absint( $v );
					break;
				case 'url':
				case 'file':
					$v = esc_url_raw( $v );
					break;
				case 'gallery':
					$v = implode( ',', array_filter( array_map( 'absint', explode( ',', $v ) ) ) );
					break;
				default:
					$v = sanitize_text_field( $v );
			}
			update_post_meta( $post_id, '_mpej_' . $key, $v );
		}
	},
	10,
	2
);

function mpej_render_submission_box( $post ) {
	$fields = (array) get_post_meta( $post->ID, '_mpej_fields', true );
	$type   = get_post_meta( $post->ID, '_mpej_type', true );
	echo '<p><strong>Type :</strong> ' . esc_html( mpej_submission_types()[ $type ] ?? $type ) . '</p>';
	if ( get_post_meta( $post->ID, '_mpej_confidential', true ) ) {
		echo '<p style="color:#b8221b"><strong>CONFIDENTIEL</strong> — réservé aux pasteurs.</p>';
	}
	echo '<table class="widefat striped"><tbody>';
	foreach ( $fields as $k => $v ) {
		echo '<tr><th style="width:200px">' . esc_html( $k ) . '</th><td>' . nl2br( esc_html( $v ) ) . '</td></tr>';
	}
	echo '</tbody></table>';
	$status = get_post_meta( $post->ID, '_mpej_status', true );
	echo '<p><label><strong>Statut :</strong> <select name="mpej_status">';
	foreach ( mpej_submission_statuses() as $k => $l ) {
		echo '<option value="' . esc_attr( $k ) . '" ' . selected( $status, $k, false ) . '>' . esc_html( $l ) . '</option>';
	}
	echo '</select></label></p>';
	wp_nonce_field( 'mpej_status', 'mpej_status_nonce' );
}

add_action(
	'save_post_mpej_submission',
	function ( $post_id ) {
		if ( isset( $_POST['mpej_status_nonce'], $_POST['mpej_status'] ) && wp_verify_nonce( sanitize_key( $_POST['mpej_status_nonce'] ), 'mpej_status' ) && current_user_can( 'edit_post', $post_id ) ) {
			$s = sanitize_key( $_POST['mpej_status'] );
			if ( isset( mpej_submission_statuses()[ $s ] ) ) {
				update_post_meta( $post_id, '_mpej_status', $s );
			}
		}
	}
);

add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		if ( in_array( $hook, array( 'post.php', 'post-new.php', 'toplevel_page_mpej', 'mpej_page_mpej-settings' ), true ) ) {
			wp_enqueue_media();
			wp_enqueue_script( 'mpej-admin', MPEJ_CORE_URL . 'assets/admin.js', array( 'jquery' ), MPEJ_CORE_VERSION, true );
		}
	}
);
