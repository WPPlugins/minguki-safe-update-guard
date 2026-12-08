<?php
/**
 * Admin UI for Minguki Safe Update Guard for WooCommerce.
 *
 * @package Minguki_Woo_Preflight
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Minguki_Woo_Preflight_Admin_Page {

	const TRANSIENT_KEY = 'minguki_woo_preflight_last_report';

	/**
	 * Hook menu and form submission handlers.
	 */
	public function register() {
		add_action( 'admin_menu', array( $this, 'add_submenu' ), 99 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'admin_post_minguki_woo_preflight_scan', array( $this, 'handle_scan_request' ) );
	}

	/**
	 * Enqueue plugin admin styles and scripts only on the Safe Update Guard page.
	 *
	 * @param string $hook_suffix Current admin page hook suffix.
	 */
	public function enqueue_assets( $hook_suffix ) {
		if ( 'woocommerce_page_minguki-woo-preflight' !== $hook_suffix ) {
			return;
		}

		wp_enqueue_style(
			'minguki-woo-preflight-admin',
			MINGUKI_WOO_PREFLIGHT_URL . 'assets/css/admin.css',
			array(),
			MINGUKI_WOO_PREFLIGHT_VERSION
		);

		wp_enqueue_script(
			'minguki-woo-preflight-admin',
			MINGUKI_WOO_PREFLIGHT_URL . 'assets/js/admin.js',
			array(),
			MINGUKI_WOO_PREFLIGHT_VERSION,
			true
		);
	}

	/**
	 * Register submenu under WooCommerce.
	 */
	public function add_submenu() {
		add_submenu_page(
			'woocommerce',
			__( 'Safe Update Guard', 'minguki-safe-update-guard' ),
			__( 'Safe Update Guard', 'minguki-safe-update-guard' ),
			'manage_woocommerce',
			'minguki-safe-update-guard',
			array( $this, 'render_page' )
		);
	}

	/**
	 * Handle the one-click Safe Update Scan form submission.
	 */
	public function handle_scan_request() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You do not have permission to run this scan.', 'minguki-safe-update-guard' ) );
		}

		check_admin_referer( 'minguki_woo_preflight_run_scan' );

		$scanner = new Minguki_Woo_Preflight_Scanner();
		$report  = $scanner->run_scan();

		set_transient( self::TRANSIENT_KEY, $report, DAY_IN_SECONDS );

		wp_safe_redirect( admin_url( 'admin.php?page=minguki-woo-preflight&scanned=1' ) );
		exit;
	}

	/**
	 * Render the admin dashboard page.
	 */
	public function render_page() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		$report = get_transient( self::TRANSIENT_KEY );
		?>
		<div class="wrap minguki-pf-wrap">

			<!-- Top Hero Header -->
			<div class="mpf-topbar">
				<div>
					<div class="mpf-brand-row">
						<span class="mpf-pill-tag"><?php esc_html_e( 'Minguki Safe Update Guard', 'minguki-safe-update-guard' ); ?></span>
						<span class="mpf-safe-tag"><span class="dashicons dashicons-shield" aria-hidden="true"></span> <?php esc_html_e( '100% Read-Only', 'minguki-safe-update-guard' ); ?></span>
					</div>
					<h1><?php esc_html_e( 'WooCommerce Update Readiness & Compatibility', 'minguki-safe-update-guard' ); ?></h1>
					<p><?php esc_html_e( 'Inspect HPOS plugin support, Checkout Blocks hook conflicts, and custom theme code before updating your live store.', 'minguki-safe-update-guard' ); ?></p>
				</div>
				<div class="mpf-topbar-actions">
					<?php if ( $report ) : ?>
						<button type="button" class="mpf-btn-secondary" id="mpf-copy-summary">
							<?php esc_html_e( 'Copy Report Summary', 'minguki-safe-update-guard' ); ?>
						</button>
					<?php endif; ?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin:0;">
						<input type="hidden" name="action" value="minguki_woo_preflight_scan" />
						<?php wp_nonce_field( 'minguki_woo_preflight_run_scan' ); ?>
						<button type="submit" class="mpf-btn-primary">
							<?php if ( $report ) : ?>
								<span class="dashicons dashicons-update" aria-hidden="true"></span>
								<?php esc_html_e( 'Re-Run Safe Update Scan', 'minguki-safe-update-guard' ); ?>
							<?php else : ?>
								<span class="dashicons dashicons-search" aria-hidden="true"></span>
								<?php esc_html_e( 'Run Safe Update Scan', 'minguki-safe-update-guard' ); ?>
							<?php endif; ?>
						</button>
					</form>
				</div>
			</div>

			<?php if ( isset( $_GET['scanned'] ) && '1' === sanitize_text_field( wp_unslash( $_GET['scanned'] ) ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
				<div class="notice notice-success is-dismissible" style="margin:0 0 16px;">
					<p><?php esc_html_e( 'Safe Update scan complete. Your theme files and store orders were not modified.', 'minguki-safe-update-guard' ); ?></p>
				</div>
			<?php endif; ?>

			<?php if ( ! $report ) : ?>
				<!-- Empty / First-Run Onboarding State -->
				<div class="mpf-panel">
					<div class="mpf-panel-head">
						<div>
							<h2><?php esc_html_e( 'Check store compatibility before you click Update', 'minguki-safe-update-guard' ); ?></h2>
							<p><?php esc_html_e( 'Click "Run Safe Update Scan" in the top right to audit your WooCommerce environment in under 2 seconds.', 'minguki-safe-update-guard' ); ?></p>
						</div>
					</div>
					<div class="mpf-empty-grid">
						<div class="mpf-feature-box">
							<h3>1. <?php esc_html_e( 'HPOS Plugin Audit', 'minguki-safe-update-guard' ); ?></h3>
							<p><?php esc_html_e( 'Identifies WooCommerce plugins that are incompatible or missing High-Performance Order Storage declarations.', 'minguki-safe-update-guard' ); ?></p>
						</div>
						<div class="mpf-feature-box">
							<h3>2. <?php esc_html_e( 'Checkout Blocks vs. Hooks', 'minguki-safe-update-guard' ); ?></h3>
							<p><?php esc_html_e( 'Detects whether your checkout uses React Blocks or Classic Shortcode and warns when legacy PHP hooks conflict.', 'minguki-safe-update-guard' ); ?></p>
						</div>
						<div class="mpf-feature-box">
							<h3>3. <?php esc_html_e( 'Theme & Snippet Scanner', 'minguki-safe-update-guard' ); ?></h3>
							<p><?php esc_html_e( 'Flags direct wp_posts order queries, deprecated WooCommerce properties, and removed PHP 8.x functions with exact line numbers.', 'minguki-safe-update-guard' ); ?></p>
						</div>
					</div>
				</div>
			<?php else : ?>
				<?php
				$summary  = $report['summary'];
				$env      = $report['environment'];
				$plugins  = $report['hpos_plugins'];
				$checkout = $report['checkout'];
				$code     = $report['code_issues'];

				$hpos_issue_count = count( $plugins['incompatible'] ) + count( $plugins['undeclared'] );
				$hook_count       = count( $checkout['legacy_hooks'] );
				$code_count       = count( $code['findings'] );
				$total_findings   = $hpos_issue_count + $code_count + ( $checkout['blocks_conflict'] ? 1 : 0 );

				$plain_summary = sprintf(
					"Minguki Safe Update Guard Report (%s)\nStatus: %s (%d blockers, %d warnings)\nPHP: %s | WP: %s | Woo: %s | HPOS: %s | Checkout: %s\nHPOS Issues: %d incompatible, %d undeclared\nCheckout Hooks: %d active (%s)\nTheme Code Findings: %d",
					$report['scanned_at'],
					$summary['label'],
					(int) $summary['blockers'],
					(int) $summary['warnings'],
					$env['php_version'],
					$env['wp_version'],
					$env['wc_version'],
					$env['hpos_enabled'] ? 'Enabled' : 'Legacy wp_posts',
					$checkout['mode'],
					count( $plugins['incompatible'] ),
					count( $plugins['undeclared'] ),
					$hook_count,
					$checkout['blocks_conflict'] ? 'CONFLICT' : 'OK',
					$code_count
				);
				?>

				<textarea id="mpf-summary-text" style="position:absolute;left:-9999px;" readonly><?php echo esc_textarea( $plain_summary ); ?></textarea>

				<!-- Verdict Status Banner -->
				<div class="mpf-status-banner <?php echo esc_attr( $summary['status'] ); ?>">
					<div>
						<div class="mpf-status-title">
							<span class="mpf-badge <?php echo esc_attr( $summary['status'] ); ?>">
								<?php echo esc_html( $summary['label'] ); ?>
							</span>
						</div>
						<p class="mpf-status-desc">
							<?php
							if ( 'danger' === $summary['status'] ) {
								esc_html_e( 'Critical blockers were detected. Do not update live production until incompatible plugins or high-severity theme code are resolved on staging.', 'minguki-safe-update-guard' );
							} elseif ( 'warning' === $summary['status'] ) {
								esc_html_e( 'No hard blockers, but warnings were found. Test your updates in a staging clone before deploying to live shoppers.', 'minguki-safe-update-guard' );
							} else {
								esc_html_e( 'Your runtime, HPOS plugin declarations, checkout hooks, and theme code look clean. Proceed with a standard backup and staging check.', 'minguki-safe-update-guard' );
							}
							?>
						</p>
					</div>
					<div class="mpf-timestamp">
						<?php
						printf(
							/* translators: %s: timestamp */
							esc_html__( 'Last scanned: %s', 'minguki-safe-update-guard' ),
							esc_html( $report['scanned_at'] )
						);
						?>
					</div>
				</div>

				<!-- 4 KPI Cards -->
				<div class="mpf-kpi-grid">
					<div class="mpf-kpi-card">
						<div class="mpf-kpi-label"><?php esc_html_e( 'Runtime Stack', 'minguki-safe-update-guard' ); ?></div>
						<div class="mpf-kpi-value">PHP <?php echo esc_html( $env['php_version'] ); ?></div>
						<p class="mpf-kpi-sub">
							WP <?php echo esc_html( $env['wp_version'] ); ?> · Woo <?php echo esc_html( $env['wc_version'] ); ?>
							<?php if ( ! $env['php_ok'] ) : ?>
								<br /><span class="mpf-badge warning" style="margin-top:6px;"><?php esc_html_e( 'PHP 8.1+ Recommended', 'minguki-safe-update-guard' ); ?></span>
							<?php endif; ?>
						</p>
					</div>

					<div class="mpf-kpi-card">
						<div class="mpf-kpi-label"><?php esc_html_e( 'Order Storage (HPOS)', 'minguki-safe-update-guard' ); ?></div>
						<div class="mpf-kpi-value"><?php echo $env['hpos_enabled'] ? esc_html__( 'HPOS Active', 'minguki-safe-update-guard' ) : esc_html__( 'Legacy wp_posts', 'minguki-safe-update-guard' ); ?></div>
						<p class="mpf-kpi-sub">
							<?php
							printf(
								/* translators: 1: compatible, 2: incompatible, 3: undeclared */
								esc_html__( '%1$d compatible · %2$d incompatible · %3$d undeclared', 'minguki-safe-update-guard' ),
								count( $plugins['compatible'] ),
								count( $plugins['incompatible'] ),
								count( $plugins['undeclared'] )
							);
							?>
						</p>
					</div>

					<div class="mpf-kpi-card">
						<div class="mpf-kpi-label"><?php esc_html_e( 'Checkout Architecture', 'minguki-safe-update-guard' ); ?></div>
						<div class="mpf-kpi-value">
							<?php
							if ( 'blocks' === $checkout['mode'] ) {
								esc_html_e( 'Checkout Blocks', 'minguki-safe-update-guard' );
							} elseif ( 'classic_shortcode' === $checkout['mode'] ) {
								esc_html_e( 'Classic Shortcode', 'minguki-safe-update-guard' );
							} else {
								esc_html_e( 'Custom Template', 'minguki-safe-update-guard' );
							}
							?>
						</div>
						<p class="mpf-kpi-sub">
							<?php
							printf(
								/* translators: %d: hook count */
								esc_html__( '%d legacy PHP hook(s) active', 'minguki-safe-update-guard' ),
								(int) $hook_count
							);
							?>
						</p>
					</div>

					<div class="mpf-kpi-card">
						<div class="mpf-kpi-label"><?php esc_html_e( 'Theme Code Scan', 'minguki-safe-update-guard' ); ?></div>
						<div class="mpf-kpi-value">
							<?php
							printf(
								/* translators: %d: finding count */
								esc_html__( '%d Finding(s)', 'minguki-safe-update-guard' ),
								(int) $code_count
							);
							?>
						</div>
						<p class="mpf-kpi-sub">
							<?php
							printf(
								/* translators: 1: files scanned, 2: theme name */
								esc_html__( '%1$d PHP files in %2$s', 'minguki-safe-update-guard' ),
								(int) $code['files_scanned'],
								esc_html( $env['active_theme'] )
							);
							?>
						</p>
					</div>
				</div>

				<!-- Segmented Tab Navigation -->
				<div class="mpf-tabs" role="tablist">
					<button type="button" class="mpf-tab-btn is-active" data-tab="all" role="tab">
						<?php esc_html_e( 'All Checks', 'minguki-safe-update-guard' ); ?>
						<span class="mpf-tab-count"><?php echo (int) $total_findings; ?></span>
					</button>
					<button type="button" class="mpf-tab-btn" data-tab="hpos" role="tab">
						<?php esc_html_e( 'HPOS Plugins', 'minguki-safe-update-guard' ); ?>
						<span class="mpf-tab-count"><?php echo (int) $hpos_issue_count; ?></span>
					</button>
					<button type="button" class="mpf-tab-btn" data-tab="checkout" role="tab">
						<?php esc_html_e( 'Checkout & Hooks', 'minguki-safe-update-guard' ); ?>
						<span class="mpf-tab-count"><?php echo (int) $hook_count; ?></span>
					</button>
					<button type="button" class="mpf-tab-btn" data-tab="code" role="tab">
						<?php esc_html_e( 'Theme Code', 'minguki-safe-update-guard' ); ?>
						<span class="mpf-tab-count"><?php echo (int) $code_count; ?></span>
					</button>
					<button type="button" class="mpf-tab-btn" data-tab="pro" role="tab">
						<?php esc_html_e( 'Pro Roadmap', 'minguki-safe-update-guard' ); ?>
						<span class="mpf-badge pro">Pro</span>
					</button>
				</div>

				<!-- Panel 1: HPOS Plugins -->
				<div class="mpf-panel mpf-tab-panel is-active" data-panel="hpos">
					<div class="mpf-panel-head">
						<div>
							<h2><?php esc_html_e( '1. WooCommerce Plugin HPOS Compatibility', 'minguki-safe-update-guard' ); ?></h2>
							<p><?php esc_html_e( 'Plugins querying wp_posts directly instead of WooCommerce CRUD orders can break or return empty orders under HPOS.', 'minguki-safe-update-guard' ); ?></p>
						</div>
						<?php if ( 0 === $hpos_issue_count ) : ?>
							<span class="mpf-badge ready"><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span> <?php esc_html_e( 'All Compatible', 'minguki-safe-update-guard' ); ?></span>
						<?php endif; ?>
					</div>
					<?php if ( 0 === $hpos_issue_count ) : ?>
						<p style="margin:0;color:var(--mpf-muted);"><?php esc_html_e( 'All detected WooCommerce extensions officially declare HPOS compatibility.', 'minguki-safe-update-guard' ); ?></p>
					<?php else : ?>
						<table class="mpf-table">
							<thead>
								<tr>
									<th><?php esc_html_e( 'Plugin Name', 'minguki-safe-update-guard' ); ?></th>
									<th><?php esc_html_e( 'Version', 'minguki-safe-update-guard' ); ?></th>
									<th><?php esc_html_e( 'Status', 'minguki-safe-update-guard' ); ?></th>
									<th><?php esc_html_e( 'Recommended Action', 'minguki-safe-update-guard' ); ?></th>
								</tr>
							</thead>
							<tbody>
								<?php foreach ( $plugins['incompatible'] as $item ) : ?>
									<tr>
										<td><strong><?php echo esc_html( $item['name'] ); ?></strong></td>
										<td><span class="mpf-code"><?php echo esc_html( $item['version'] ); ?></span></td>
										<td><span class="mpf-badge danger"><?php esc_html_e( 'Incompatible', 'minguki-safe-update-guard' ); ?></span></td>
										<td><?php esc_html_e( 'Update or replace plugin before enabling HPOS.', 'minguki-safe-update-guard' ); ?></td>
									</tr>
								<?php endforeach; ?>
								<?php foreach ( $plugins['undeclared'] as $item ) : ?>
									<tr>
										<td><strong><?php echo esc_html( $item['name'] ); ?></strong></td>
										<td><span class="mpf-code"><?php echo esc_html( $item['version'] ); ?></span></td>
										<td><span class="mpf-badge warning"><?php esc_html_e( 'Undeclared', 'minguki-safe-update-guard' ); ?></span></td>
										<td><?php esc_html_e( 'Check plugin changelog and test order creation on staging.', 'minguki-safe-update-guard' ); ?></td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					<?php endif; ?>
				</div>

				<!-- Panel 2: Checkout Blocks & Legacy Hooks -->
				<div class="mpf-panel mpf-tab-panel is-active" data-panel="checkout">
					<div class="mpf-panel-head">
						<div>
							<h2><?php esc_html_e( '2. Checkout Blocks vs. Classic PHP Hooks', 'minguki-safe-update-guard' ); ?></h2>
							<p><?php esc_html_e( 'React Checkout Blocks ignore traditional PHP form hooks. Custom fields, delivery dates, or extra fees may silently disappear.', 'minguki-safe-update-guard' ); ?></p>
						</div>
						<?php if ( $checkout['blocks_conflict'] ) : ?>
							<span class="mpf-badge warning"><span class="dashicons dashicons-warning" aria-hidden="true"></span> <?php esc_html_e( 'Potential Hook Conflict', 'minguki-safe-update-guard' ); ?></span>
						<?php else : ?>
							<span class="mpf-badge ready"><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span> <?php esc_html_e( 'Clean', 'minguki-safe-update-guard' ); ?></span>
						<?php endif; ?>
					</div>

					<?php if ( empty( $checkout['legacy_hooks'] ) ) : ?>
						<p style="margin:0;color:var(--mpf-muted);"><?php esc_html_e( 'No legacy PHP checkout hooks were detected in active plugins or your theme.', 'minguki-safe-update-guard' ); ?></p>
					<?php else : ?>
						<table class="mpf-table">
							<thead>
								<tr>
									<th><?php esc_html_e( 'Registered PHP Hook', 'minguki-safe-update-guard' ); ?></th>
									<th><?php esc_html_e( 'Active Callbacks', 'minguki-safe-update-guard' ); ?></th>
									<th><?php esc_html_e( 'Impact Note', 'minguki-safe-update-guard' ); ?></th>
								</tr>
							</thead>
							<tbody>
								<?php foreach ( $checkout['legacy_hooks'] as $hook ) : ?>
									<tr>
										<td><span class="mpf-code"><?php echo esc_html( $hook['hook'] ); ?></span></td>
										<td><?php echo (int) $hook['listeners']; ?></td>
										<td>
											<?php
											if ( 'blocks' === $checkout['mode'] ) {
												esc_html_e( 'Ignored by Checkout Blocks—verify custom fields still appear.', 'minguki-safe-update-guard' );
											} else {
												esc_html_e( 'Works on Classic Shortcode—test before switching to Blocks.', 'minguki-safe-update-guard' );
											}
											?>
										</td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					<?php endif; ?>
				</div>

				<!-- Panel 3: Theme & Custom Code -->
				<div class="mpf-panel mpf-tab-panel is-active" data-panel="code">
					<div class="mpf-panel-head">
						<div>
							<h2><?php esc_html_e( '3. Active Theme & Custom Code Scan', 'minguki-safe-update-guard' ); ?></h2>
							<p>
								<?php
								printf(
									/* translators: 1: file count, 2: theme name */
									esc_html__( 'Inspected %1$d PHP files in %2$s for direct shop_order queries, deprecated WooCommerce helpers, and PHP 8.x risks.', 'minguki-safe-update-guard' ),
									(int) $code['files_scanned'],
									esc_html( $env['active_theme'] )
								);
								?>
							</p>
						</div>
						<?php if ( 0 === $code_count ) : ?>
							<span class="mpf-badge ready"><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span> <?php esc_html_e( 'Clean Code', 'minguki-safe-update-guard' ); ?></span>
						<?php endif; ?>
					</div>

					<?php if ( empty( $code['findings'] ) ) : ?>
						<p style="margin:0;color:var(--mpf-muted);"><?php esc_html_e( 'No direct shop_order queries or deprecated WooCommerce/PHP patterns were found in your active theme.', 'minguki-safe-update-guard' ); ?></p>
					<?php else : ?>
						<table class="mpf-table">
							<thead>
								<tr>
									<th><?php esc_html_e( 'File & Line', 'minguki-safe-update-guard' ); ?></th>
									<th><?php esc_html_e( 'Severity', 'minguki-safe-update-guard' ); ?></th>
									<th><?php esc_html_e( 'Finding', 'minguki-safe-update-guard' ); ?></th>
								</tr>
							</thead>
							<tbody>
								<?php foreach ( $code['findings'] as $finding ) : ?>
									<tr>
										<td><span class="mpf-code"><?php echo esc_html( $finding['file'] . ':' . $finding['line'] ); ?></span></td>
										<td>
											<span class="mpf-badge <?php echo 'high' === $finding['severity'] ? 'danger' : 'warning'; ?>">
												<?php echo 'high' === $finding['severity'] ? esc_html__( 'Blocker', 'minguki-safe-update-guard' ) : esc_html__( 'Warning', 'minguki-safe-update-guard' ); ?>
											</span>
										</td>
										<td><?php echo esc_html( $finding['message'] ); ?></td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					<?php endif; ?>
				</div>

				<!-- Panel 4: Pro Roadmap (Planned) -->
				<div class="mpf-panel mpf-tab-panel" data-panel="pro">
					<div class="mpf-panel-head">
						<div>
							<h2><?php esc_html_e( 'Coming Soon in Safe Update Guard Pro', 'minguki-safe-update-guard' ); ?></h2>
							<p><?php esc_html_e( 'Automated continuous protection for high-revenue WooCommerce stores and agencies.', 'minguki-safe-update-guard' ); ?></p>
						</div>
					</div>
					<div class="mpf-pro-grid">
						<div class="mpf-pro-card">
							<span class="mpf-badge pro">Pro</span>
							<h4><?php esc_html_e( 'Post-Update Checkout Smoke Test', 'minguki-safe-update-guard' ); ?></h4>
							<p><?php esc_html_e( 'Automatically runs a headless add-to-cart and gateway readiness check right after any WooCommerce or plugin update.', 'minguki-safe-update-guard' ); ?></p>
						</div>
						<div class="mpf-pro-card">
							<span class="mpf-badge pro">Pro</span>
							<h4><?php esc_html_e( 'Payment & Shipping Webhook Monitor', 'minguki-safe-update-guard' ); ?></h4>
							<p><?php esc_html_e( 'Instant Slack or email alerts if Stripe, PayPal, or shipping carrier webhooks begin failing with 4xx/5xx responses.', 'minguki-safe-update-guard' ); ?></p>
						</div>
						<div class="mpf-pro-card">
							<span class="mpf-badge pro">Pro</span>
							<h4><?php esc_html_e( 'Scheduled Compatibility Digests', 'minguki-safe-update-guard' ); ?></h4>
							<p><?php esc_html_e( 'Weekly automated scans and white-label PDF reports ready to send to store owners or agency clients.', 'minguki-safe-update-guard' ); ?></p>
						</div>
					</div>
				</div>

			<?php endif; ?>

			<!-- Minguki Engineering Support CTA -->
			<div class="mpf-cta-banner">
				<div>
					<h3><?php esc_html_e( 'Need a Safe Staging Upgrade or Custom Code Fix?', 'minguki-safe-update-guard' ); ?></h3>
					<p><?php esc_html_e( 'Minguki clones your WooCommerce store to an isolated staging server, resolves HPOS and Checkout Block conflicts, and deploys updates with zero lost orders.', 'minguki-safe-update-guard' ); ?></p>
				</div>
				<a class="mpf-btn-primary" href="<?php echo esc_url( 'https://mingukiitsolutions.com.ph/contact/' ); ?>" target="_blank" rel="noopener noreferrer">
					<?php esc_html_e( 'Book a 20-Min Discovery Call', 'minguki-safe-update-guard' ); ?>
					<span class="dashicons dashicons-external" aria-hidden="true"></span>
				</a>
			</div>
		</div>
		<?php
	}
}
