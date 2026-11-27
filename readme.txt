=== ForgeHub Smart Checkout Field Editor ===
Contributors: wpforgehub
Tags: woocommerce, checkout fields, billing fields, shipping fields, hpos
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Customize WooCommerce billing, shipping, and order checkout fields: rename labels, toggle required, hide, and reorder with HPOS support.

== Description ==

**ForgeHub Smart Checkout Field Editor** lets store owners tailor their WooCommerce checkout form without touching PHP snippets. Edit every standard billing, shipping, and order field from a clean settings screen with full High-Performance Order Storage (HPOS) compatibility and zero frontend script bloat.

### Key Features (Free Version)
* **Full Billing, Shipping & Order Field Control**: Customize all 21 standard WooCommerce checkout fields in one organized tabbed screen.
* **Rename Labels & Placeholders**: Clarify field labels and placeholders to match your local market and boost conversion.
* **Toggle Required & Hide Unused Fields**: Make phone or company fields optional, or hide unnecessary fields cleanly via `woocommerce_checkout_fields`.
* **Priority & One-Click Reordering**: Move fields up or down with instant priority numbering.
* **100% HPOS Compatible & Zero Frontend Bloat**: Declares full `custom_order_tables` compatibility and loads zero frontend CSS/JS in the Free version.
* **One-Click Reset**: Restore default WooCommerce fields safely at any time.

### Pro Features (Separate Commercial Plugin)
Need conditional custom fields and automatic order/invoice display? The separate commercial Pro edition is available at [WPForgeHub](https://wpforgehub.com/product/checkout-fields/) and is not bundled in this free plugin:
* **Conditional Logic Custom Fields**: Add custom text, textarea, select dropdown, or checkbox fields that appear only when specific Product IDs, Product Categories, or minimum Cart Subtotals are present.
* **Order Admin Details Integration**: Automatically display submitted custom field values inside the WooCommerce Order edit screen (HPOS-safe).
* **Invoice & Order Email Display**: Include custom checkout answers in WooCommerce customer and admin order emails.
* **Thank You & My Account Order View**: Show customer-entered custom details cleanly on the Order Received and My Account pages.

== Installation ==

1. Upload the `forgehub-checkout-fields` folder to the `/wp-content/plugins/` directory.
2. Activate the plugin through the **Plugins** menu.
3. Navigate to **Settings > Checkout Fields** to rename, reorder, hide, or toggle required checkout fields.

== Frequently Asked Questions ==

= Is this plugin compatible with WooCommerce HPOS? =
Yes. ForgeHub Smart Checkout Field Editor declares full `custom_order_tables` compatibility and uses WooCommerce CRUD APIs exclusively.

= Does it slow down my storefront checkout page? =
No. The Free edition loads zero frontend JavaScript or CSS and applies lightweight server-side filtering via `woocommerce_checkout_fields`.

= Can I restore WooCommerce default fields if I make a mistake? =
Yes. Click **Reset All Standard Fields to Defaults** on the settings screen to revert immediately.

= Does it send any customer or store data to external servers? =
Never. Everything runs 100% locally inside your WordPress installation.

== Screenshots ==

1. ForgeHub Smart Checkout Field Editor admin screen with Billing, Shipping, and Order tabs, label/placeholder inputs, Visible/Required toggles, and priority ordering.

== Changelog ==

= 1.0.0 =
* Initial stable release with WooCommerce billing, shipping, and order field editing (label, placeholder, visible, required, priority reordering), HPOS compatibility, one-click reset, and Pro Conditional Logic custom fields with Order Admin & Email display.
