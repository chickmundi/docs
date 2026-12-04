<?php
/**
 * Plugin Name:       MPEJ Core
 * Plugin URI:        https://www.fullgospelmissionlanaudiere.com
 * Description:       Fonctions de la Mission du Plein Évangile de Joliette : prédications, événements, ministères, horaires des cultes, équipe pastorale, formulaires (contact, prière, visite, inscriptions, infolettre), boîte de réception avec export CSV, données structurées et contenu bilingue FR/EN (avec Polylang).
 * Version:           1.0.0
 * Requires at least: 6.4
 * Requires PHP:      8.0
 * Author:            MPEJ
 * License:           GPL-2.0-or-later
 * Text Domain:       mpej-core
 */

defined( 'ABSPATH' ) || exit;

define( 'MPEJ_CORE_VERSION', '1.0.0' );
define( 'MPEJ_CORE_FILE', __FILE__ );
define( 'MPEJ_CORE_DIR', plugin_dir_path( __FILE__ ) );
define( 'MPEJ_CORE_URL', plugin_dir_url( __FILE__ ) );

foreach ( array( 'i18n', 'helpers', 'post-types', 'meta', 'settings', 'forms', 'admin', 'seo', 'calendar', 'shortcodes', 'seed' ) as $mpej_file ) {
	require_once MPEJ_CORE_DIR . 'includes/' . $mpej_file . '.php';
}

register_activation_hook( __FILE__, 'mpej_activate' );
function mpej_activate() {
	mpej_register_post_types();
	mpej_register_roles();
	flush_rewrite_rules();
}

register_deactivation_hook( __FILE__, 'flush_rewrite_rules' );
