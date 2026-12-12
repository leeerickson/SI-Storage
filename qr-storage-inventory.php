<?php
/**
 * Plugin Name:       SI Storage
 * Description:       Know what's in every box. Give storage containers QR labels, scan them with your phone to see their contents, and manage everything from an installable phone app.
 * Version:           1.7.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            SI Storage
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       qr-storage-inventory
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'QRSI_VERSION', '1.7.0' );
define( 'QRSI_FILE', __FILE__ );
define( 'QRSI_DIR', plugin_dir_path( __FILE__ ) );
define( 'QRSI_URL', plugin_dir_url( __FILE__ ) );

require_once QRSI_DIR . 'includes/class-qrsi-items.php';
require_once QRSI_DIR . 'includes/class-qrsi-container.php';
require_once QRSI_DIR . 'includes/class-qrsi-activity.php';
require_once QRSI_DIR . 'includes/class-qrsi-locations.php';
require_once QRSI_DIR . 'includes/class-qrsi-shares.php';
require_once QRSI_DIR . 'includes/class-qrsi-ai.php';
require_once QRSI_DIR . 'includes/class-qrsi-insights.php';
require_once QRSI_DIR . 'includes/class-qrsi-access.php';
require_once QRSI_DIR . 'includes/class-qrsi-blank.php';
require_once QRSI_DIR . 'includes/class-qrsi-barcode.php';
require_once QRSI_DIR . 'includes/class-qrsi-qr.php';
require_once QRSI_DIR . 'includes/class-qrsi-search.php';
require_once QRSI_DIR . 'includes/class-qrsi-admin.php';
require_once QRSI_DIR . 'includes/class-qrsi-admin-ui.php';
require_once QRSI_DIR . 'includes/class-qrsi-frontend.php';
require_once QRSI_DIR . 'includes/class-qrsi-tools.php';
require_once QRSI_DIR . 'includes/class-qrsi-rest.php';
require_once QRSI_DIR . 'includes/class-qrsi-app.php';

QRSI_Container::init();
QRSI_Locations::init();
QRSI_Access::init();
QRSI_Frontend::init();
QRSI_REST::init();
QRSI_App::init();

if ( is_admin() ) {
	QRSI_Admin_UI::init();
	QRSI_Admin::init();
	QRSI_Tools::init();
	QRSI_Search::init();
}

register_activation_hook( __FILE__, 'qrsi_activate' );
register_deactivation_hook( __FILE__, 'flush_rewrite_rules' );

/**
 * Register the post type and URL rules, then flush so /storage/{code} and /storage-app/ work immediately.
 */
function qrsi_activate() {
	QRSI_Container::register_post_type();
	QRSI_Locations::register();
	QRSI_Access::register();
	QRSI_Frontend::add_rewrite_rule();
	QRSI_App::add_rewrite_rules();
	qrsi_upgrade();
	flush_rewrite_rules();
}

/**
 * Database and data updates, run on activation and after uploading a new version.
 */
function qrsi_upgrade() {
	QRSI_Activity::install();
	QRSI_Locations::migrate();
	update_option( 'qrsi_version', QRSI_VERSION );
}

/**
 * Uploading a new version over an old one doesn't run the activation hook,
 * so refresh URL rules once after an upgrade.
 */
add_action(
	'init',
	function () {
		if ( get_option( 'qrsi_version' ) !== QRSI_VERSION ) {
			qrsi_upgrade();
			flush_rewrite_rules();
		}
	},
	99
);
