<?php
/**
 * Plugin Name:       STAR Mall Core
 * Description:       Store directory, tenant portal, mall management, promotions, events, approvals, enquiries, notifications and activity log for STAR Mall Yaoundé.
 * Version:           1.0.0
 * Requires at least: 6.4
 * Requires PHP:      8.1
 * Author:            STAR Mall / Deelite Group
 * Text Domain:       star-mall-core
 * License:           Proprietary
 */

defined( 'ABSPATH' ) || exit;

define( 'SM_VERSION', '1.0.0' );
define( 'SM_DB_VERSION', '1' );
define( 'SM_FILE', __FILE__ );
define( 'SM_DIR', plugin_dir_path( __FILE__ ) );
define( 'SM_URL', plugin_dir_url( __FILE__ ) );

require_once SM_DIR . 'includes/helpers.php';
require_once SM_DIR . 'includes/class-i18n.php';
// These files define more than one class (exceptions, Flash), so load them up front.
require_once SM_DIR . 'includes/class-tenancy.php';
require_once SM_DIR . 'includes/class-forms.php';

// Language must be resolved before WordPress parses the request (strips the /en prefix).
StarMall\I18n::boot();

spl_autoload_register(
	static function ( $class ) {
		if ( ! str_starts_with( $class, 'StarMall\\' ) ) {
			return;
		}
		$name = strtolower( str_replace( '_', '-', substr( $class, 9 ) ) );
		$file = SM_DIR . 'includes/class-' . $name . '.php';
		if ( is_readable( $file ) ) {
			require_once $file;
		}
	}
);

register_activation_hook( __FILE__, array( 'StarMall\\Installer', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'StarMall\\Installer', 'deactivate' ) );

add_action( 'plugins_loaded', array( 'StarMall\\Plugin', 'init' ) );

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	require_once SM_DIR . 'includes/class-cli.php';
}
