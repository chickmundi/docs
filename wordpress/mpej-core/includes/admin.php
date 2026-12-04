<?php
/**
 * Admin: MPEJ dashboard, inbox columns/filters, CSV export, WP dashboard widget.
 */

defined( 'ABSPATH' ) || exit;

function mpej_count_submissions( $type, $status = 'new' ) {
	$q = new WP_Query(
		array(
			'post_type'      => 'mpej_submission',
			'post_status'    => 'private',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'meta_query'     => array_filter(
				array(
					array( 'key' => '_mpej_type', 'value' => $type ),
					$status ? array( 'key' => '_mpej_status', 'value' => $status ) : null,
				)
			),
		)
	);
	return (int) $q->found_posts;
}

function mpej_render_dashboard_page() {
	$inbox = admin_url( 'edit.php?post_type=mpej_submission' );
	echo '<div class="wrap"><h1>Tableau de bord MPEJ</h1>';
	echo '<style>.mpej-cards{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:16px;margin:20px 0}.mpej-card{background:#fff;border:1px solid #e5d9cc;border-radius:12px;padding:18px}.mpej-card b{display:block;font-size:30px;line-height:1.1;color:#b8221b}.mpej-card a{text-decoration:none}</style>';
	echo '<h2>Boîte de réception (nouveaux)</h2><div class="mpej-cards">';
	foreach ( mpej_submission_types() as $type => $label ) {
		$n = 'newsletter' === $type ? mpej_count_submissions( $type, '' ) : mpej_count_submissions( $type );
		echo '<a class="mpej-card" href="' . esc_url( add_query_arg( 'mpej_type', $type, $inbox ) ) . '"><b>' . (int) $n . '</b>' . esc_html( $label ) . ( 'newsletter' === $type ? ' (total)' : '' ) . '</a>';
	}
	echo '</div>';

	echo '<h2>Événements à venir</h2><ul>';
	$ev = mpej_upcoming_events_query( 6, array( 'lang' => function_exists( 'pll_default_language' ) ? pll_default_language() : '' ) );
	if ( ! $ev->have_posts() ) {
		echo '<li>Aucun événement à venir.</li>';
	}
	foreach ( $ev->posts as $p ) {
		$start = mpej_event_date( $p->ID );
		$spots = mpej_event_spots( $p->ID );
		echo '<li><a href="' . esc_url( get_edit_post_link( $p->ID ) ) . '">' . esc_html( get_the_title( $p ) ) . '</a> — ' . esc_html( $start ? $start->format( 'Y-m-d H:i' ) : '' );
		if ( get_post_meta( $p->ID, '_mpej_registration', true ) ) {
			echo ' — ' . (int) get_post_meta( $p->ID, '_mpej_reg_count', true ) . ' inscrit(s)' . ( null !== $spots ? ', ' . (int) $spots . ' places restantes' : '' );
		}
		echo '</li>';
	}
	echo '</ul>';

	echo '<h2>Dernières prédications</h2><ul>';
	foreach ( get_posts( array( 'post_type' => 'mpej_sermon', 'numberposts' => 5, 'lang' => function_exists( 'pll_default_language' ) ? pll_default_language() : '' ) ) as $p ) {
		echo '<li><a href="' . esc_url( get_edit_post_link( $p->ID ) ) . '">' . esc_html( get_the_title( $p ) ) . '</a> — ' . esc_html( get_the_date( 'Y-m-d', $p ) ) . '</li>';
	}
	echo '</ul>';

	echo '<h2>Exporter (CSV)</h2><p>';
	foreach ( mpej_submission_types() as $type => $label ) {
		echo '<a class="button" style="margin:0 6px 6px 0" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=mpej_export&type=' . $type ), 'mpej_export' ) ) . '">' . esc_html( $label ) . '</a>';
	}
	echo '</p>';

	if ( current_user_can( 'manage_options' ) ) {
		$seeded = get_option( 'mpej_seeded' );
		echo '<h2>Contenu de départ</h2><p>' . ( $seeded ? 'Le contenu de départ a été importé le ' . esc_html( $seeded ) . '.' : 'Importez le contenu de départ (pages, horaires, ministères, événements, prédications, équipe et articles en français et en anglais).' ) . '</p>';
		if ( ! $seeded ) {
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mpej_seed">';
			wp_nonce_field( 'mpej_seed' );
			submit_button( 'Importer le contenu de départ', 'primary', 'submit', false );
			echo '</form>';
		}
	}
	echo '</div>';
}

/* Inbox list table. */
add_filter(
	'manage_mpej_submission_posts_columns',
	function () {
		return array(
			'cb'          => '<input type="checkbox">',
			'title'       => 'Message',
			'mpej_type'   => 'Type',
			'mpej_email'  => 'Courriel',
			'mpej_status' => 'Statut',
			'date'        => 'Reçu le',
		);
	}
);

add_action(
	'manage_mpej_submission_posts_custom_column',
	function ( $col, $post_id ) {
		if ( 'mpej_type' === $col ) {
			$t = get_post_meta( $post_id, '_mpej_type', true );
			echo esc_html( mpej_submission_types()[ $t ] ?? $t );
			if ( get_post_meta( $post_id, '_mpej_confidential', true ) ) {
				echo ' <strong style="color:#b8221b">• Confidentiel</strong>';
			}
		} elseif ( 'mpej_email' === $col ) {
			echo esc_html( get_post_meta( $post_id, '_mpej_email', true ) );
		} elseif ( 'mpej_status' === $col ) {
			$s = get_post_meta( $post_id, '_mpej_status', true );
			echo esc_html( mpej_submission_statuses()[ $s ] ?? $s );
		}
	},
	10,
	2
);

add_action(
	'restrict_manage_posts',
	function ( $post_type ) {
		if ( 'mpej_submission' !== $post_type ) {
			return;
		}
		$cur = isset( $_GET['mpej_type'] ) ? sanitize_key( $_GET['mpej_type'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		echo '<select name="mpej_type"><option value="">Tous les types</option>';
		foreach ( mpej_submission_types() as $k => $l ) {
			echo '<option value="' . esc_attr( $k ) . '" ' . selected( $cur, $k, false ) . '>' . esc_html( $l ) . '</option>';
		}
		echo '</select>';
		if ( $cur ) {
			echo ' <a class="button" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=mpej_export&type=' . $cur ), 'mpej_export' ) ) . '">Exporter en CSV</a>';
		}
	}
);

add_action(
	'pre_get_posts',
	function ( $q ) {
		if ( ! is_admin() || ! $q->is_main_query() || 'mpej_submission' !== $q->get( 'post_type' ) ) {
			return;
		}
		if ( ! empty( $_GET['mpej_type'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$q->set( 'meta_query', array( array( 'key' => '_mpej_type', 'value' => sanitize_key( $_GET['mpej_type'] ) ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
		}
	}
);

/* Hide confidential prayer requests from users who cannot manage options (pastors = administrators). */
add_action(
	'pre_get_posts',
	function ( $q ) {
		if ( is_admin() && 'mpej_submission' === $q->get( 'post_type' ) && ! current_user_can( 'manage_options' ) ) {
			$mq   = (array) $q->get( 'meta_query' );
			$mq[] = array( 'key' => '_mpej_confidential', 'compare' => 'NOT EXISTS' );
			$q->set( 'meta_query', $mq );
		}
	}
);

/* CSV export. */
add_action(
	'admin_post_mpej_export',
	function () {
		if ( ! current_user_can( 'edit_others_posts' ) || ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_key( $_GET['_wpnonce'] ), 'mpej_export' ) ) {
			wp_die( 'Accès refusé.' );
		}
		$type  = isset( $_GET['type'] ) ? sanitize_key( $_GET['type'] ) : 'contact';
		$meta  = array( array( 'key' => '_mpej_type', 'value' => $type ) );
		if ( ! current_user_can( 'manage_options' ) ) {
			$meta[] = array( 'key' => '_mpej_confidential', 'compare' => 'NOT EXISTS' );
		}
		$posts = get_posts(
			array(
				'post_type'   => 'mpej_submission',
				'post_status' => 'private',
				'numberposts' => -1,
				'meta_query'  => $meta,
			)
		);
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=mpej-' . $type . '-' . gmdate( 'Y-m-d' ) . '.csv' );
		$out = fopen( 'php://output', 'w' );
		fwrite( $out, "\xEF\xBB\xBF" ); // UTF-8 BOM for Excel.
		$cols = array();
		$rows = array();
		foreach ( $posts as $p ) {
			$f = (array) get_post_meta( $p->ID, '_mpej_fields', true );
			$f = array( 'Date' => get_the_date( 'Y-m-d H:i', $p ) ) + $f + array( 'Statut' => mpej_submission_statuses()[ get_post_meta( $p->ID, '_mpej_status', true ) ] ?? '' );
			$cols = array_unique( array_merge( $cols, array_keys( $f ) ) );
			$rows[] = $f;
		}
		fputcsv( $out, $cols );
		foreach ( $rows as $r ) {
			$line = array();
			foreach ( $cols as $c ) {
				$v = (string) ( $r[ $c ] ?? '' );
				// Neutralise spreadsheet formulas.
				$line[] = preg_match( '/^[=+\-@]/', $v ) ? "'" . $v : $v;
			}
			fputcsv( $out, $line );
		}
		fclose( $out );
		exit;
	}
);

/* WordPress dashboard widget. */
add_action(
	'wp_dashboard_setup',
	function () {
		if ( current_user_can( 'edit_others_posts' ) ) {
			wp_add_dashboard_widget(
				'mpej_widget',
				'MPEJ — nouveaux messages',
				function () {
					echo '<ul>';
					foreach ( mpej_submission_types() as $type => $label ) {
						if ( 'newsletter' === $type ) {
							continue;
						}
						echo '<li><a href="' . esc_url( admin_url( 'edit.php?post_type=mpej_submission&mpej_type=' . $type ) ) . '">' . esc_html( $label ) . '</a> : <strong>' . (int) mpej_count_submissions( $type ) . '</strong></li>';
					}
					echo '</ul><p><a class="button" href="' . esc_url( admin_url( 'admin.php?page=mpej' ) ) . '">Tableau de bord MPEJ</a></p>';
				}
			);
		}
	}
);

/* Notice until the starter content is imported. */
add_action(
	'admin_notices',
	function () {
		if ( current_user_can( 'manage_options' ) && ! get_option( 'mpej_seeded' ) ) {
			echo '<div class="notice notice-info"><p><strong>MPEJ Core :</strong> importez le contenu de départ depuis <a href="' . esc_url( admin_url( 'admin.php?page=mpej' ) ) . '">MPEJ → Tableau de bord</a>.' . ( function_exists( 'pll_languages_list' ) ? '' : ' Activez d’abord <em>Polylang</em> pour le contenu bilingue.' ) . '</p></div>';
		}
	}
);
