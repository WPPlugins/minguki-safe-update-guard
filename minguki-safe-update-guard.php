<?php
/**
 * Plugin Name:       Minguki Safe Update Guard for WooCommerce
 * Plugin URI:        https://mingukiitsolutions.com.ph/plugins/minguki-safe-update-guard/
 * Description:       Read-only pre-update compatibility scanner for WooCommerce stores. Checks HPOS plugin readiness, Checkout Blocks hook conflicts, and deprecated theme code before you update.
 * Version:           1.0.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            Minguki IT Solutions
 * Author URI:        https://mingukiitsolutions.com.ph/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       minguki-safe-update-guard
 * Requires Plugins:  woocommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'MINGUKI_WOO_PREFLIGHT_VERSION', '1.0.0' );
define( 'MINGUKI_WOO_PREFLIGHT_FILE', __FILE__ );
define( 'MINGUKI_WOO_PREFLIGHT_DIR', plugin_dir_path( __FILE__ ) );
define( 'MINGUKI_WOO_PREFLIGHT_URL', plugin_dir_url( __FILE__ ) );

/**
 * Declare HPOS (Custom Order Tables) and Cart/Checkout Blocks compatibility for this plugin itself.
 */
add_action(
	'before_woocommerce_init',
	function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
		}
	}
);

/**
 * Initialize plugin only when WooCommerce is active.
 */
add_action(
	'plugins_loaded',
	function () {
		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action( 'admin_notices', 'minguki_woo_preflight_missing_wc_notice' );
			return;
		}

		require_once MINGUKI_WOO_PREFLIGHT_DIR . 'includes/class-scanner.php';
		require_once MINGUKI_WOO_PREFLIGHT_DIR . 'includes/class-admin-page.php';

		$admin_page = new Minguki_Woo_Preflight_Admin_Page();
		$admin_page->register();

		/**
		 * Extension hook for Pro add-on modules.
		 */
		do_action( 'minguki_woo_preflight_loaded' );
	}
);

/**
 * Admin notice if WooCommerce is not active.
 */
function minguki_woo_preflight_missing_wc_notice() {
	if ( ! current_user_can( 'activate_plugins' ) ) {
		return;
	}
	echo '<div class="notice notice-warning"><p>';
	echo esc_html__( 'Minguki Safe Update Guard for WooCommerce requires WooCommerce to be installed and active.', 'minguki-safe-update-guard' );
	echo '</p></div>';
}

/**
 * Add quick action link on the Plugins list table.
 */
add_filter(
	'plugin_action_links_' . plugin_basename( __FILE__ ),
	function ( $links ) {
		$scan_link = sprintf(
			'<a href="%s">%s</a>',
			esc_url( admin_url( 'admin.php?page=minguki-woo-preflight' ) ),
			esc_html__( 'Safe Update Scan', 'minguki-safe-update-guard' )
		);
		array_unshift( $links, $scan_link );
		return $links;
	}
);
