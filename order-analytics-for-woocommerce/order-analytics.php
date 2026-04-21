<?php
/**
 * Plugin Name: Order Analytics for WooCommerce
 * Plugin URI:  https://showmikhassan.com
 * Description: WooCommerce order analytics dashboard with date filtering, charts, KPIs, and CSV export.
 * Version:     2.2.0
 * Author:      Showmik Hassan
 * Author URI:  https://showmikhassan.com
 * License:     GPL-2.0+
 * Text Domain: order-analytics
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Define Constants
define( 'OA_VERSION', '2.2.0' );
define( 'OA_PATH', plugin_dir_path( __FILE__ ) );
define( 'OA_URL', plugin_dir_url( __FILE__ ) );

// Includes
require_once OA_PATH . 'includes/class-oa-order-processor.php';
require_once OA_PATH . 'includes/class-oa-analytics.php';
require_once OA_PATH . 'includes/class-oa-ajax.php';
require_once OA_PATH . 'includes/class-oa-dashboard.php';
require_once OA_PATH . 'includes/class-oa-core.php';

/**
 * Initialize the plugin
 */
function oa_init() {
	if ( class_exists( 'OA_Dashboard' ) ) {
		new OA_Dashboard();
	}
	if ( class_exists( 'OA_Ajax' ) ) {
		new OA_Ajax();
	}
	if ( class_exists( 'OA_Core' ) ) {
		new OA_Core();
	}
}
add_action( 'plugins_loaded', 'oa_init' );
