<?php
/**
 * Front-end forms: contact, prayer, visit, ministry join, event registration, newsletter.
 * Spam protection: nonce, honeypot, minimum fill time, per-IP rate limit.
 * Every submission is stored in the MPEJ inbox and emailed to the church.
 */

defined( 'ABSPATH' ) || exit;

function mpej_submission_types() {
	return array(
		'contact'    => 'Message de contact',
		'prayer'     => 'Demande de prière',
		'visit'      => 'Visite planifiée',
		'ministry'   => 'Demande pour un ministère',
		'event'      => 'Inscription à un événement',
		'newsletter' => 'Abonné à l’infolettre',
	);
}

function mpej_submission_statuses() {
	return array(
		'new'      => 'Nouveau',
		'handled'  => 'Traité',
		'prayed'   => 'Prié pour / exaucé',
		'archived' => 'Archivé',
	);
}

/** Field definitions per form: key => [label key, type, required]. */
function mpej_form_fields( $type ) {
	$f = array(
		'contact'    => array(
			'name'    => array( 'name', 'text', true ),
			'email'   => array( 'email', 'email', true ),
			'phone'   => array( 'phone', 'tel', false ),
			'subject' => array( 'subject', 'text', false ),
			'message' => array( 'message', 'textarea', true ),
		),
		'prayer'     => array(
			'name'         => array( 'name', 'text', false ),
			'email'        => array( 'email', 'email', false ),
			'request'      => array( 'prayer_request', 'textarea', true ),
			'confidential' => array( 'confidential', 'checkbox', false ),
		),
		'visit'      => array(
			'name'     => array( 'name', 'text', true ),
			'email'    => array( 'email', 'email', true ),
			'phone'    => array( 'phone', 'tel', false ),
			'date'     => array( 'visit_date', 'date', true ),
			'adults'   => array( 'adults', 'number', false ),
			'children' => array( 'children', 'number', false ),
			'notes'    => array( 'notes_optional', 'textarea', false ),
		),
		'ministry'   => array(
			'name'    => array( 'name', 'text', true ),
			'email'   => array( 'email', 'email', true ),
			'phone'   => array( 'phone', 'tel', false ),
			'message' => array( 'message_optional', 'textarea', false ),
		),
		'event'      => array(
			'name'   => array( 'name', 'text', true ),
			'email'  => array( 'email', 'email', true ),
			'phone'  => array( 'phone', 'tel', false ),
			'people' => array( 'people_count', 'number', true ),
		),
		'newsletter' => array(
			'email' => array( 'newsletter_ph', 'email', true ),
		),
	);
	return $f[ $type ] ?? array();
}

function mpej_form_submit_label( $type ) {
	$map = array(
		'contact'    => 'send',
		'prayer'     => 'send_prayer',
		'visit'      => 'confirm_visit',
		'ministry'   => 'join_title',
		'event'      => 'register',
		'newsletter' => 'subscribe',
	);
	return mpej_t( $map[ $type ] ?? 'send' );
}

/** Next Sunday (Y-m-d) for the visit form default. */
function mpej_next_sunday() {
	$now  = new DateTimeImmutable( 'now', wp_timezone() );
	$diff = ( 7 - (int) $now->format( 'w' ) ) % 7;
	return $now->modify( '+' . $diff . ' days' )->format( 'Y-m-d' );
}

add_shortcode( 'mpej_form', 'mpej_form_shortcode' );

function mpej_form_shortcode( $atts ) {
	$atts = shortcode_atts( array( 'type' => 'contact', 'related' => 0, 'class' => '' ), $atts, 'mpej_form' );
	$type = sanitize_key( $atts['type'] );
	if ( ! isset( mpej_submission_types()[ $type ] ) ) {
		return '';
	}
	$related = (int) $atts['related'];
	if ( ! $related && in_array( $type, array( 'event', 'ministry' ), true ) ) {
		$related = (int) get_the_ID();
	}
	$id     = 'mpej-form-' . $type;
	$notice = '';
	// phpcs:disable WordPress.Security.NonceVerification
	if ( isset( $_GET['mpej_form'] ) && sanitize_key( $_GET['mpej_form'] ) === $type && isset( $_GET['mpej_status'] ) ) {
		$code   = sanitize_key( $_GET['mpej_status'] );
		$ok     = 'ok' === $code;
		$notice = '<div class="mpej-notice ' . ( $ok ? 'is-success' : 'is-error' ) . '" role="status">' . ( $ok ? mpej_icon( 'check' ) : '' ) . '<span>' . esc_html( mpej_t( $ok ? 'ok_' . $type : 'err_' . $code ) ) . '</span></div>';
	}
	// phpcs:enable
	ob_start();
	echo '<form id="' . esc_attr( $id ) . '" class="mpej-form mpej-form--' . esc_attr( $type ) . ' ' . esc_attr( $atts['class'] ) . '" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
	echo $notice; // phpcs:ignore WordPress.Security.EscapeOutput -- built above with escaping.
	echo '<input type="hidden" name="action" value="mpej_form">';
	echo '<input type="hidden" name="mpej_type" value="' . esc_attr( $type ) . '">';
	echo '<input type="hidden" name="mpej_related" value="' . esc_attr( $related ) . '">';
	echo '<input type="hidden" name="mpej_lang" value="' . esc_attr( mpej_lang() ) . '">';
	echo '<input type="hidden" name="mpej_ts" value="' . esc_attr( time() . '.' . wp_hash( 'mpej' . time() ) ) . '">';
	echo '<input type="hidden" name="mpej_back" value="' . esc_url( get_permalink() ? get_permalink() : home_url( add_query_arg( array() ) ) ) . '">';
	wp_nonce_field( 'mpej_form_' . $type, 'mpej_nonce' );
	echo '<div class="mpej-hp" aria-hidden="true"><label>Website <input type="text" name="mpej_website" tabindex="-1" autocomplete="off"></label></div>';
	echo '<div class="mpej-form__grid">';
	foreach ( mpej_form_fields( $type ) as $key => $f ) {
		list( $label_key, $ftype, $req ) = $f;
		$fid   = $id . '-' . $key;
		$label = mpej_t( $label_key );
		$req_a = $req ? ' required' : '';
		$wide  = in_array( $ftype, array( 'textarea', 'checkbox' ), true ) ? ' is-wide' : '';
		if ( 'checkbox' === $ftype ) {
			echo '<label class="mpej-field mpej-check' . esc_attr( $wide ) . '"><input type="checkbox" name="mpej[' . esc_attr( $key ) . ']" value="1"> <span>' . esc_html( $label ) . '</span></label>';
			continue;
		}
		echo '<div class="mpej-field' . esc_attr( $wide ) . '"><label for="' . esc_attr( $fid ) . '">' . esc_html( $label ) . ( $req ? ' <span class="req" aria-hidden="true">*</span>' : '' ) . '</label>';
		if ( 'textarea' === $ftype ) {
			echo '<textarea id="' . esc_attr( $fid ) . '" name="mpej[' . esc_attr( $key ) . ']" rows="5"' . $req_a . '></textarea>'; // phpcs:ignore WordPress.Security.EscapeOutput
		} else {
			$extra = '';
			if ( 'number' === $ftype ) {
				$extra = ' min="' . ( 'children' === $key ? '0' : '1' ) . '" max="50" value="' . ( 'children' === $key ? '0' : '1' ) . '"';
			} elseif ( 'date' === $ftype ) {
				$extra = ' min="' . esc_attr( wp_date( 'Y-m-d' ) ) . '" value="' . esc_attr( mpej_next_sunday() ) . '"';
			} elseif ( 'email' === $ftype ) {
				$extra = ' autocomplete="email"' . ( 'newsletter' === $type ? ' placeholder="' . esc_attr( $label ) . '"' : '' );
			} elseif ( 'name' === $key ) {
				$extra = ' autocomplete="name"';
			} elseif ( 'tel' === $ftype ) {
				$extra = ' autocomplete="tel"';
			}
			echo '<input id="' . esc_attr( $fid ) . '" type="' . esc_attr( $ftype ) . '" name="mpej[' . esc_attr( $key ) . ']"' . $extra . $req_a . '>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo '</div>';
	}
	echo '</div>';
	echo '<button type="submit" class="mpej-btn mpej-btn--flame">' . esc_html( mpej_form_submit_label( $type ) ) . mpej_icon( 'arrow' ) . '</button>'; // phpcs:ignore WordPress.Security.EscapeOutput
	echo '</form>';
	return ob_get_clean();
}

add_action( 'admin_post_nopriv_mpej_form', 'mpej_handle_form' );
add_action( 'admin_post_mpej_form', 'mpej_handle_form' );

function mpej_handle_form() {
	$type = isset( $_POST['mpej_type'] ) ? sanitize_key( $_POST['mpej_type'] ) : '';
	$back = isset( $_POST['mpej_back'] ) ? esc_url_raw( wp_unslash( $_POST['mpej_back'] ) ) : home_url( '/' );
	$back = wp_validate_redirect( $back, home_url( '/' ) );

	$done = function ( $status ) use ( $type, $back ) {
		wp_safe_redirect( add_query_arg( array( 'mpej_form' => $type, 'mpej_status' => $status ), $back ) . '#mpej-form-' . $type );
		exit;
	};

	if ( ! isset( mpej_submission_types()[ $type ] ) ) {
		$done( 'generic' );
	}
	if ( ! isset( $_POST['mpej_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['mpej_nonce'] ), 'mpej_form_' . $type ) ) {
		$done( 'generic' );
	}
	// Honeypot.
	if ( ! empty( $_POST['mpej_website'] ) ) {
		$done( 'ok' ); // Pretend success for bots.
	}
	// Minimum fill time (3 s) with a signed timestamp.
	$ts_raw = isset( $_POST['mpej_ts'] ) ? sanitize_text_field( wp_unslash( $_POST['mpej_ts'] ) ) : '';
	list( $ts, $sig ) = array_pad( explode( '.', $ts_raw, 2 ), 2, '' );
	if ( ! $ts || ! hash_equals( wp_hash( 'mpej' . $ts ), $sig ) || time() - (int) $ts < 3 ) {
		$done( 'spam' );
	}
	// Rate limit: 6 submissions per 10 minutes per IP.
	$ip_key = 'mpej_rl_' . md5( isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'x' );
	$count  = (int) get_transient( $ip_key );
	if ( $count >= 6 ) {
		$done( 'spam' );
	}
	set_transient( $ip_key, $count + 1, 10 * MINUTE_IN_SECONDS );

	$raw    = isset( $_POST['mpej'] ) ? (array) wp_unslash( $_POST['mpej'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$data   = array();
	$labels = array();
	foreach ( mpej_form_fields( $type ) as $key => $f ) {
		list( $label_key, $ftype, $req ) = $f;
		$v = $raw[ $key ] ?? '';
		switch ( $ftype ) {
			case 'email':
				$v = sanitize_email( $v );
				if ( '' !== $v && ! is_email( $v ) ) {
					$done( 'email' );
				}
				break;
			case 'number':
				$v = (string) min( 50, absint( $v ) );
				break;
			case 'checkbox':
				$v = empty( $v ) ? '' : '1';
				break;
			case 'textarea':
				$v = sanitize_textarea_field( $v );
				break;
			default:
				$v = sanitize_text_field( $v );
		}
		if ( $req && ( '' === $v || '0' === $v && 'number' === $ftype ) ) {
			$done( 'required' );
		}
		$data[ $key ]   = $v;
		$labels[ $key ] = mpej_strings()[ $label_key ][0] ?? $key;
	}

	$related = isset( $_POST['mpej_related'] ) ? absint( $_POST['mpej_related'] ) : 0;
	$lang    = isset( $_POST['mpej_lang'] ) && 'en' === $_POST['mpej_lang'] ? 'en' : 'fr';

	// Event capacity.
	if ( 'event' === $type ) {
		if ( ! $related || 'mpej_event' !== get_post_type( $related ) || ! mpej_event_registration_open( $related ) ) {
			$done( 'full' );
		}
		$spots = mpej_event_spots( $related );
		if ( null !== $spots && (int) $data['people'] > $spots ) {
			$done( 'full' );
		}
	}
	if ( 'ministry' === $type && ( ! $related || 'mpej_ministry' !== get_post_type( $related ) ) ) {
		$related = 0;
	}

	// Newsletter: no duplicates.
	if ( 'newsletter' === $type ) {
		$exists = get_posts(
			array(
				'post_type'   => 'mpej_submission',
				'post_status' => 'any',
				'numberposts' => 1,
				'fields'      => 'ids',
				'meta_query'  => array(
					array( 'key' => '_mpej_type', 'value' => 'newsletter' ),
					array( 'key' => '_mpej_email', 'value' => $data['email'] ),
				),
			)
		);
		if ( $exists ) {
			$done( 'ok' );
		}
	}

	$who   = $data['name'] ?? '' ? $data['name'] : ( $data['email'] ?? '' ? $data['email'] : 'Anonyme' );
	$title = mpej_submission_types()[ $type ] . ' — ' . $who . ( $related ? ' — ' . get_the_title( $related ) : '' );
	$named = array();
	foreach ( $data as $k => $v ) {
		$named[ $labels[ $k ] ] = ( 'confidential' === $k ) ? ( $v ? 'Oui' : 'Non' ) : $v;
	}
	if ( $related ) {
		$named['Lié à'] = get_the_title( $related );
	}
	$named['Langue'] = strtoupper( $lang );

	$post_id = wp_insert_post(
		array(
			'post_type'   => 'mpej_submission',
			'post_status' => 'private',
			'post_title'  => wp_strip_all_tags( $title ),
		),
		true
	);
	if ( is_wp_error( $post_id ) ) {
		$done( 'generic' );
	}
	update_post_meta( $post_id, '_mpej_type', $type );
	update_post_meta( $post_id, '_mpej_fields', $named );
	update_post_meta( $post_id, '_mpej_status', 'new' );
	update_post_meta( $post_id, '_mpej_email', $data['email'] ?? '' );
	update_post_meta( $post_id, '_mpej_related', $related );
	if ( ! empty( $data['confidential'] ) ) {
		update_post_meta( $post_id, '_mpej_confidential', 1 );
	}

	if ( 'event' === $type ) {
		$master = mpej_event_master_id( $related );
		update_post_meta( $master, '_mpej_reg_count', (int) get_post_meta( $master, '_mpej_reg_count', true ) + (int) $data['people'] );
	}

	// Email the church (newsletter sign-ups are only stored).
	if ( 'newsletter' !== $type ) {
		$body = '';
		foreach ( $named as $k => $v ) {
			$body .= $k . " :\n" . $v . "\n\n";
		}
		$body   .= 'Voir dans l’administration : ' . admin_url( 'post.php?post=' . $post_id . '&action=edit' );
		$subject = ( ! empty( $data['confidential'] ) ? '[CONFIDENTIEL] ' : '' ) . '[' . mpej_setting( 'short_name', 'MPEJ' ) . '] ' . wp_strip_all_tags( $title );
		$headers = array();
		if ( ! empty( $data['email'] ) ) {
			$headers[] = 'Reply-To: ' . ( $data['name'] ?? '' ) . ' <' . $data['email'] . '>';
		}
		wp_mail( mpej_notify_email(), $subject, $body, $headers );
	}

	$done( 'ok' );
}
