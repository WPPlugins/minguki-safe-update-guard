<?php
/**
 * Read-only WooCommerce Pre-Flight & Compatibility Scanner.
 *
 * @package Minguki_Woo_Preflight
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Minguki_Woo_Preflight_Scanner {

	/**
	 * Run the complete read-only compatibility scan.
	 *
	 * @return array Structured scan report.
	 */
	public function run_scan() {
		$environment = $this->check_environment();
		$hpos_plugins = $this->check_hpos_plugins();
		$checkout     = $this->check_checkout_architecture();
		$code_issues  = $this->scan_theme_files();

		$summary = $this->compute_summary( $environment, $hpos_plugins, $checkout, $code_issues );

		$report = array(
			'scanned_at'   => current_time( 'mysql' ),
			'summary'      => $summary,
			'environment'  => $environment,
			'hpos_plugins' => $hpos_plugins,
			'checkout'     => $checkout,
			'code_issues'  => $code_issues,
		);

		/**
		 * Allow Pro extensions to append additional checks (e.g., webhook health, cron queue).
		 */
		return apply_filters( 'minguki_woo_preflight_scan_report', $report );
	}

	/**
	 * Gather PHP, WordPress, WooCommerce, and HPOS runtime status.
	 *
	 * @return array
	 */
	private function check_environment() {
		$php_version = PHP_VERSION;
		$wc_version  = defined( 'WC_VERSION' ) ? WC_VERSION : 'Unknown';
		$wp_version  = get_bloginfo( 'version' );

		$hpos_enabled = false;
		if ( class_exists( \Automattic\WooCommerce\Utilities\OrderUtil::class ) ) {
			$hpos_enabled = \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled();
		}

		return array(
			'php_version'     => $php_version,
			'php_ok'          => version_compare( $php_version, '8.1', '>=' ),
			'wp_version'      => $wp_version,
			'wc_version'      => $wc_version,
			'hpos_enabled'    => $hpos_enabled,
			'active_theme'    => wp_get_theme()->get( 'Name' ),
			'is_child_theme'  => is_child_theme(),
		);
	}

	/**
	 * Audit active plugins for HPOS (custom_order_tables) compatibility declarations.
	 *
	 * @return array
	 */
	private function check_hpos_plugins() {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$all_plugins    = get_plugins();
		$active_plugins = (array) get_option( 'active_plugins', array() );

		$compatible_list   = array();
		$incompatible_list = array();

		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) && method_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class, 'get_compatible_plugins_for_feature' ) ) {
			$feature_data      = \Automattic\WooCommerce\Utilities\FeaturesUtil::get_compatible_plugins_for_feature( 'custom_order_tables', true );
			$compatible_list   = isset( $feature_data['compatible'] ) ? (array) $feature_data['compatible'] : array();
			$incompatible_list = isset( $feature_data['incompatible'] ) ? (array) $feature_data['incompatible'] : array();
		}

		$results = array(
			'compatible'   => array(),
			'incompatible' => array(),
			'undeclared'   => array(),
		);

		foreach ( $active_plugins as $plugin_file ) {
			if ( ! isset( $all_plugins[ $plugin_file ] ) ) {
				continue;
			}

			$meta = $all_plugins[ $plugin_file ];
			$name = $meta['Name'] ?? $plugin_file;
			$ver  = $meta['Version'] ?? '';

			// Focus on WooCommerce core/add-on plugins or plugins declaring WC dependency.
			$is_wc_related = (
				false !== stripos( $plugin_file, 'woo' ) ||
				false !== stripos( $name, 'woo' ) ||
				! empty( $meta['WC tested up to'] ) ||
				! empty( $meta['WC requires at least'] ) ||
				in_array( $plugin_file, $compatible_list, true ) ||
				in_array( $plugin_file, $incompatible_list, true )
			);

			if ( ! $is_wc_related ) {
				continue;
			}

			$item = array(
				'file'    => $plugin_file,
				'name'    => $name,
				'version' => $ver,
			);

			if ( in_array( $plugin_file, $compatible_list, true ) ) {
				$results['compatible'][] = $item;
			} elseif ( in_array( $plugin_file, $incompatible_list, true ) ) {
				$results['incompatible'][] = $item;
			} else {
				$results['undeclared'][] = $item;
			}
		}

		return $results;
	}

	/**
	 * Detect Checkout Blocks vs Classic Shortcode and warn about legacy checkout hooks.
	 *
	 * @return array
	 */
	private function check_checkout_architecture() {
		$checkout_page_id = function_exists( 'wc_get_page_id' ) ? wc_get_page_id( 'checkout' ) : 0;
		$mode             = 'unknown';
		$page_title       = '';

		if ( $checkout_page_id > 0 ) {
			$post = get_post( $checkout_page_id );
			if ( $post ) {
				$page_title = $post->post_title;
				if ( has_block( 'woocommerce/checkout', $post ) ) {
					$mode = 'blocks';
				} elseif ( has_shortcode( $post->post_content, 'woocommerce_checkout' ) ) {
					$mode = 'classic_shortcode';
				} else {
					$mode = 'custom';
				}
			}
		}

		// Detect legacy PHP checkout hooks registered by active plugins/theme.
		$legacy_hooks = array(
			'woocommerce_before_checkout_form',
			'woocommerce_checkout_before_customer_details',
			'woocommerce_after_checkout_billing_form',
			'woocommerce_checkout_order_review',
			'woocommerce_after_checkout_form',
			'woocommerce_checkout_fields',
		);

		global $wp_filter;
		$active_hook_listeners = array();

		foreach ( $legacy_hooks as $hook_name ) {
			if ( isset( $wp_filter[ $hook_name ] ) && ! empty( $wp_filter[ $hook_name ]->callbacks ) ) {
				$count = 0;
				foreach ( $wp_filter[ $hook_name ]->callbacks as $priority => $callbacks ) {
					$count += count( $callbacks );
				}
				if ( $count > 0 ) {
					$active_hook_listeners[] = array(
						'hook'      => $hook_name,
						'listeners' => $count,
					);
				}
			}
		}

		return array(
			'page_id'         => $checkout_page_id,
			'page_title'      => $page_title,
			'mode'            => $mode,
			'legacy_hooks'    => $active_hook_listeners,
			'blocks_conflict' => ( 'blocks' === $mode && ! empty( $active_hook_listeners ) ),
		);
	}

	/**
	 * Scan active theme and child theme PHP files for HPOS & deprecation risks.
	 *
	 * @return array
	 */
	private function scan_theme_files() {
		$dirs = array_unique(
			array(
				get_stylesheet_directory(),
				get_template_directory(),
			)
		);

		$patterns = array(
			array(
				'id'       => 'hpos_shop_order_query',
				'severity' => 'high',
				'regex'    => '/[\'"]shop_order[\'"]/',
				'label'    => __( 'Direct shop_order post-type reference (breaks under HPOS if querying wp_posts)', 'minguki-safe-update-guard' ),
			),
			array(
				'id'       => 'hpos_wp_posts_orders',
				'severity' => 'high',
				'regex'    => '/wp_posts.*shop_order|shop_order.*wp_posts/i',
				'label'    => __( 'Direct SQL reference to wp_posts for WooCommerce orders (incompatible with HPOS)', 'minguki-safe-update-guard' ),
			),
			array(
				'id'       => 'wc_deprecated_order_id',
				'severity' => 'medium',
				'regex'    => '/\$order->id\b/',
				'label'    => __( 'Direct $order->id property access (deprecated; use $order->get_id())', 'minguki-safe-update-guard' ),
			),
			array(
				'id'       => 'wc_deprecated_get_cart_url',
				'severity' => 'medium',
				'regex'    => '/->get_cart_url\s*\(|->get_checkout_url\s*\(/',
				'label'    => __( 'Deprecated Cart/Checkout URL method (use wc_get_cart_url() / wc_get_checkout_url())', 'minguki-safe-update-guard' ),
			),
			array(
				'id'       => 'wc_checkout_block_hook',
				'severity' => 'medium',
				'regex'    => '/add_action\s*\(\s*[\'"]woocommerce_(before|after)_checkout_/',
				'label'    => __( 'Classic PHP checkout hook in theme (ignored by WooCommerce Checkout Blocks)', 'minguki-safe-update-guard' ),
			),
			array(
				'id'       => 'php8_create_function',
				'severity' => 'high',
				'regex'    => '/\bcreate_function\s*\(/',
				'label'    => __( 'Removed PHP function create_function() (fatal error on PHP 8.0+)', 'minguki-safe-update-guard' ),
			),
		);

		$findings      = array();
		$files_scanned = 0;
		$max_files     = 400;

		foreach ( $dirs as $base_dir ) {
			if ( ! is_dir( $base_dir ) ) {
				continue;
			}

			$iterator = new RecursiveIteratorIterator(
				new RecursiveDirectoryIterator( $base_dir, RecursiveDirectoryIterator::SKIP_DOTS )
			);

			foreach ( $iterator as $file ) {
				if ( $files_scanned >= $max_files ) {
					break 2;
				}

				$path = $file->getPathname();
				if ( 'php' !== strtolower( $file->getExtension() ) ) {
					continue;
				}
				if ( false !== strpos( $path, DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR ) || false !== strpos( $path, DIRECTORY_SEPARATOR . 'node_modules' . DIRECTORY_SEPARATOR ) ) {
					continue;
				}

				if ( ! is_readable( $path ) ) {
					continue;
				}
				++$files_scanned;
				$lines = file( $path, FILE_IGNORE_NEW_LINES );
				if ( ! is_array( $lines ) ) {
					continue;
				}

				$theme_slug = basename( $base_dir );
				$sub_path   = ltrim( str_replace( array( $base_dir, '\\' ), array( '', '/' ), $path ), '/' );
				$rel_path   = $theme_slug . '/' . $sub_path;

				foreach ( $lines as $line_num => $line_text ) {
					foreach ( $patterns as $rule ) {
						if ( preg_match( $rule['regex'], $line_text ) ) {
							$findings[] = array(
								'file'     => $rel_path,
								'line'     => $line_num + 1,
								'severity' => $rule['severity'],
								'message'  => $rule['label'],
							);
						}
					}
				}
			}
		}

		return array(
			'files_scanned' => $files_scanned,
			'findings'      => $findings,
		);
	}

	/**
	 * Compute overall readiness score & status badge.
	 *
	 * @param array $environment  Environment check results.
	 * @param array $hpos_plugins HPOS plugin audit results.
	 * @param array $checkout     Checkout architecture results.
	 * @param array $code_issues  Theme code scan results.
	 * @return array
	 */
	private function compute_summary( $environment, $hpos_plugins, $checkout, $code_issues ) {
		$blockers = count( $hpos_plugins['incompatible'] );
		$warnings = count( $hpos_plugins['undeclared'] ) + count( $code_issues['findings'] );

		if ( ! $environment['php_ok'] ) {
			++$warnings;
		}
		if ( $checkout['blocks_conflict'] ) {
			++$warnings;
		}

		foreach ( $code_issues['findings'] as $f ) {
			if ( 'high' === $f['severity'] ) {
				++$blockers;
			}
		}

		if ( $blockers > 0 ) {
			$status = 'danger';
			$label  = __( 'Action Required Before Updating', 'minguki-safe-update-guard' );
		} elseif ( $warnings > 0 ) {
			$status = 'warning';
			$label  = __( 'Review Warnings on Staging First', 'minguki-safe-update-guard' );
		} else {
			$status = 'ready';
			$label  = __( 'Ready for Safe Staging Update', 'minguki-safe-update-guard' );
		}

		return array(
			'status'   => $status,
			'label'    => $label,
			'blockers' => $blockers,
			'warnings' => $warnings,
		);
	}
}
