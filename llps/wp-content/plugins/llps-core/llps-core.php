<?php
/**
 * Plugin Name:       LLPS Core
 * Description:       Business content types, lead management, smart quote form, AI assistant, SEO schema and redirects for Labrecque Landscaping & Property Services.
 * Version:           1.0.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Author:            LLPS
 * License:           GPL-2.0-or-later
 * Text Domain:       llps-core
 *
 * Functionality lives here (not in the theme) so the content, leads and
 * chatbot survive any future redesign.
 */

defined( 'ABSPATH' ) || exit;

define( 'LLPS_CORE_VERSION', '1.3.1' );
define( 'LLPS_CORE_FILE', __FILE__ );
define( 'LLPS_CORE_DIR', plugin_dir_path( __FILE__ ) );
define( 'LLPS_CORE_URL', plugin_dir_url( __FILE__ ) );

require_once LLPS_CORE_DIR . 'includes/helpers.php';
require_once LLPS_CORE_DIR . 'includes/class-settings.php';
require_once LLPS_CORE_DIR . 'includes/class-content-types.php';
require_once LLPS_CORE_DIR . 'includes/class-meta-boxes.php';
require_once LLPS_CORE_DIR . 'includes/class-leads.php';
require_once LLPS_CORE_DIR . 'includes/class-quote-form.php';
require_once LLPS_CORE_DIR . 'includes/class-knowledge-base.php';
require_once LLPS_CORE_DIR . 'includes/class-ai-providers.php';
require_once LLPS_CORE_DIR . 'includes/class-estimator.php';
require_once LLPS_CORE_DIR . 'includes/class-chat-flow.php';
require_once LLPS_CORE_DIR . 'includes/class-chatbot.php';
require_once LLPS_CORE_DIR . 'includes/class-chat-admin.php';
require_once LLPS_CORE_DIR . 'includes/class-seo.php';
require_once LLPS_CORE_DIR . 'includes/class-redirects.php';

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	require_once LLPS_CORE_DIR . 'includes/class-cli.php';
}

add_action(
	'plugins_loaded',
	static function () {
		LLPS_Settings::init();
		LLPS_Content_Types::init();
		LLPS_Meta_Boxes::init();
		LLPS_Leads::init();
		LLPS_Quote_Form::init();
		LLPS_Estimator::init();
		LLPS_Knowledge_Base::init();
		LLPS_Chatbot::init();
		LLPS_Chat_Admin::init();
		LLPS_SEO::init();
		LLPS_Redirects::init();
	}
);

register_activation_hook(
	__FILE__,
	static function () {
		LLPS_Content_Types::register();
		LLPS_Chatbot::install_tables();
		flush_rewrite_rules();
	}
);

register_deactivation_hook( __FILE__, 'flush_rewrite_rules' );
