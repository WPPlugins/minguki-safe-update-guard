=== Minguki Safe Update Guard for WooCommerce ===
Contributors: mingukisystems
Tags: woocommerce, hpos, checkout blocks, compatibility, update scanner
Requires at least: 6.2
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Read-only WooCommerce pre-update scanner. Check HPOS plugin support, Checkout Blocks hook conflicts, and theme code risks before updating.

== Description ==

Updating a live WooCommerce store without checking compatibility first can break payment gateways, hide custom checkout fields, or trigger database errors under High-Performance Order Storage (HPOS).

**Minguki Safe Update Guard for WooCommerce** gives store owners and agencies a clean, read-only compatibility check inside `wp-admin` **before** clicking Update:

* **HPOS Plugin Compatibility Audit:** Lists active WooCommerce extensions that are incompatible or have not declared `custom_order_tables` support.
* **Checkout Blocks vs. Classic Shortcode Detection:** Identifies whether your checkout uses React Checkout Blocks or the classic shortcode and warns if legacy PHP checkout hooks are registered.
* **Active Theme & Snippet Code Scan:** Scans active theme/child-theme PHP files for direct `shop_order` / `wp_posts` queries, deprecated WooCommerce order properties, and removed PHP 8.x functions with exact file and line numbers.
* **Safe & Local Diagnostics:** Runs only when you click **Run Safe Update Scan** inside **WooCommerce → Safe Update Guard**, with zero external API calls, zero frontend impact, and no changes to your theme files or WooCommerce store orders. The most recent scan summary is cached in a temporary 24-hour WordPress transient and removed automatically on uninstall.

== Installation ==

1. Upload the `minguki-safe-update-guard` folder to `/wp-content/plugins/` or upload `minguki-safe-update-guard.zip` via **Plugins → Add New → Upload Plugin**.
2. Activate the plugin through the **Plugins** menu in WordPress (requires WooCommerce).
3. Go to **WooCommerce → Safe Update Guard** and click **Run Safe Update Scan**.

== Frequently Asked Questions ==

= Does this plugin modify my theme files or WooCommerce orders? =
No. It inspects plugin metadata, checkout page blocks, active hooks, and theme PHP files without modifying your theme files, plugins, or store orders. Only the latest scan summary is cached in a temporary 24-hour WordPress transient (`minguki_woo_preflight_last_report`) so the dashboard loads quickly, and that transient is deleted when you uninstall the plugin.

= Does it send any store data to external servers? =
No. All scans run locally inside your WordPress installation. The last scan summary is cached in a temporary WordPress transient and automatically deleted if you uninstall the plugin.

= Is it compatible with HPOS and Checkout Blocks? =
Yes. Minguki Safe Update Guard explicitly declares compatibility with both `custom_order_tables` (HPOS) and `cart_checkout_blocks`.

== Screenshots ==

1. Safe Update Guard dashboard showing Update Readiness verdict, KPI cards, and segmented diagnostic tabs.
2. Detailed HPOS plugin compatibility and Checkout Blocks hook conflict audit tables.

== Changelog ==

= 1.0.0 =
* Initial Free release: HPOS plugin audit, Checkout Blocks hook conflict detector, active theme PHP scanner, and clean uninstall support.

== Upgrade Notice ==

= 1.0.0 =
Initial release of Minguki Safe Update Guard for WooCommerce.
