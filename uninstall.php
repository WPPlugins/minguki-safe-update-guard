<?php
/**
 * Fired when the plugin is uninstalled.
 *
 * @package Minguki_Woo_Preflight
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_transient( 'minguki_woo_preflight_last_report' );
