=== Add multiple products to cart via url for Woocommerce ===
Contributors: alvsconcelos
Donate link: https://www.paypal.com/donate/?hosted_button_id=UUF8HHCVQNG6G
Tags: woocommerce, cart, products, add-to-cart, url
Requires at least: 5.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.2.4
License: GPLv3 or later
License URI: https://www.gnu.org/licenses/gpl-3.0.html
Requires Plugins: woocommerce
WC requires at least: 3.0
WC tested up to: 11.4.1

Add multiple products to WooCommerce cart with native add-to-cart parameters.

Tested with WordPress 7.2 and WooCommerce 11.4.1 (HPOS enabled).

== Description ==

This plugin allows adding multiple **simple** (not variable or grouped) products to the WooCommerce cart using URL parameters. While WooCommerce natively supports adding a single product to the cart via a URL parameter like `add-to-cart=product_id&quantity=quantity`, this plugin extends that functionality to support multiple products in a single URL.

### How it works:
- **URL Format:** `?add-to-cart=product_id:quantity,product_id:quantity,product_id:quantity`
- **Single Quantity:** If the quantity is not specified (eg. `?add-to-cart=product_id,product_id:quantity`), the product is added with a quantity of 1.

### Examples:
- Adding multiple products with specific quantities:
`example.com/cart/?add-to-cart=12:2,34:1,56:5`
- Adding multiple products with default quantity:
`example.com/cart/?add-to-cart=12,34:2,56`

== Installation ==

= Automatic installation =

1. In your WordPress dashboard, go to **Plugins → Add New**.
2. Search for `Add multiple products to cart via url`.
3. Click **Install Now** and then **Activate**.

= Manual installation =

1. Download the plugin `.zip` file.
2. In your WordPress dashboard, go to **Plugins → Add New → Upload Plugin**.
3. Select the `.zip` file and click **Install Now**, then **Activate**.

= After activation =

No configuration needed — the plugin works immediately after activation. Use the URL format described in the Description section to start adding multiple products to the cart.

== Configuration ==

The plugin works out of the box with no configuration required. However, you can optionally define the following constants in your `wp-config.php` to adjust the default limits:

**Maximum products per request (default: 50)**
`define( 'ADD_MULTIPLE_TO_WC_CART_PRODUCT_LIMIT', 50 );`
Limits how many product entries are processed in a single URL. Extra products beyond the limit are silently ignored.

**Maximum quantity per product (default: 999)**
`define( 'ADD_MULTIPLE_TO_WC_CART_QTY_MAXIMUM', 999 );`
Caps the quantity of each individual product. Any quantity above this value is clamped to the maximum.

Example — allow up to 10 products with a max qty of 100:
`define( 'ADD_MULTIPLE_TO_WC_CART_PRODUCT_LIMIT', 10 );`
`define( 'ADD_MULTIPLE_TO_WC_CART_QTY_MAXIMUM', 100 );`

== Frequently Asked Questions ==

= How do I add multiple products to the cart? =

Use the URL format: `?add-to-cart=product_id:quantity,product_id:quantity`

For example: `https://yourstore.com/cart/?add-to-cart=12:2,34:1,56:5` will add product 12 (qty 2), product 34 (qty 1), and product 56 (qty 5) to the cart in a single request.

= What happens if I don't specify a quantity? =

If no quantity is specified, the product will be added with a quantity of 1. Example: `?add-to-cart=12,34:2,56` adds products 12 and 56 with qty 1, and product 34 with qty 2.

= Does it work with variable or grouped products? =

The plugin supports **simple** and **variable** product types. Grouped products are not supported.

= Does it work with WooCommerce Blocks? =

The plugin hooks into WooCommerce's native `wp_loaded` action and works independently of the cart page template (classic or blocks).

= Is WooCommerce required? =

Yes, WooCommerce must be installed and active. The plugin will do nothing if WooCommerce is not detected.

== Screenshots ==

1. Example of URL format with multiple products.

== Changelog ==

= 1.2.4 =
* Donation flow follows the base WooCommerce store currency option: BRL stores get PIX only; every other, empty or unknown currency gets PayPal only.
* Removed the secondary PayPal link and copy from the BRL PIX notice and modal.
* Banner is shown only after real usage (installed for at least 7 days or at least 1 paid order); legacy installs without installed_at use the half-of-total paid order fallback.
* Banner screens restricted to dashboard, plugins and WooCommerce settings; order count shows the exact number and zero-order copy makes no claim that the plugin already helped the store.
* Added Donate/Doar action link for store managers, always visible even after dismissing the banner; BRL opens the PIX modal on the Plugins screen, other currencies open PayPal in a new tab.
* Added admin-only, per-user permanently dismissible donation notice with AJAX dismiss and local assets (CSS, JS, PIX QR code).
* Added PIX QR Code, PIX key, copy-and-paste code and copy buttons to the modal.
* Added lifecycle options (alvsamtw_installed_at, alvsamtw_updated_at, alvsamtw_version); fresh activation records installed_at, upgrades from legacy installs without it keep the fallback order count.
* Fixed lifecycle timestamps so WordPress hook arguments like false or an empty string fall back to the current time instead of being stored as 0.
* Added paid order counter (processing and completed, 12-hour cache) and HPOS compatibility declaration.
* Added English source strings with pt_BR and 8 additional locale translations; .pot, .po and compiled .mo files are included in the repository.
* Added uninstall cleanup for lifecycle options, dismiss user meta and paid order count transients.
* Security review for WordPress 7.2, WooCommerce 11.4.1 and PHP 8.x: AJAX dismiss remains nonce and capability gated (no nopriv); add-to-cart URL input stays allowlisted and sanitized; no unserialize, eval or remote-include paths.
* Compatibility verified with WordPress 7.2 and WooCommerce 11.4.1 (including HPOS).
* Add-to-cart URL parser behavior is unchanged.

= 1.1.0 =
* Tested and compatible with WordPress 6.9.4 and WooCommerce 10.x.
* Added `Requires Plugins: woocommerce` header (WordPress 6.5+ standard).
* Added configurable limit of 50 products per request (overridable via `wp-config.php`).
* Added configurable maximum quantity of 999 per product (overridable via `wp-config.php`).
* Fixed internal hook re-registration argument count.
* Improved readme with expanded Installation, FAQ, and Configuration sections.
* Added PHPUnit test suite (available in the GitHub repository).

= 1.0 =
* Initial release.

== Upgrade Notice ==

= 1.2.4 =
Adds the per-user dismissible donation notice, PIX/PayPal modal and Donate action link for store managers. BRL stores show PIX only; other currencies show PayPal only. Verified for security and compatibility with WordPress 7.2, WooCommerce 11.4.1 and PHP 8.x. Recommended for all users.

= 1.1.0 =
Compatibility update for WordPress 6.9.4 and WooCommerce 10.x. Recommended for all users.

= 1.0 =
Initial release of the plugin. Adds support for adding multiple simple and variable products to the WooCommerce cart via URL parameters.
