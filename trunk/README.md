# Add multiple products to cart via url for Woocommerce #
**Contributors:** alvsconcelos  
**Donate link:** https://www.paypal.com/donate/?hosted_button_id=UUF8HHCVQNG6G  
**Tags:** woocommerce, cart, products, add-to-cart, url  
**Requires at least:** 5.0  
**Tested up to:** 7.2  
**Requires PHP:** 7.4  
**Stable tag:** 1.2.4  
**License:** GPLv3 or later  
**License URI:** https://www.gnu.org/licenses/gpl-3.0.html  
**Requires Plugins:** woocommerce  
**WC requires at least:** 3.0  
**WC tested up to:** 11.4.1  

Add multiple products to WooCommerce cart with native add-to-cart parameters.

Tested with WordPress 7.2 and WooCommerce 11.4.1 (HPOS enabled).

## Description ##

This plugin allows adding multiple **simple** (not variable or grouped) products to the WooCommerce cart using URL parameters. While WooCommerce natively supports adding a single product to the cart via a URL parameter like `add-to-cart=product_id&quantity=quantity`, this plugin extends that functionality to support multiple products in a single URL.

### How it works:
- **URL Format:** `?add-to-cart=product_id:quantity,product_id:quantity,product_id:quantity`
- **Single Quantity:** If the quantity is not specified (eg. `?add-to-cart=product_id,product_id:quantity`), the product is added with a quantity of 1.

### Examples:
- Adding multiple products with specific quantities:
`example.com/cart/?add-to-cart=12:2,34:1,56:5`
- Adding multiple products with default quantity:
`example.com/cart/?add-to-cart=12,34:2,56`

## Installation ##

This section describes how to install the plugin and get it working.

1. Upload `add-multiple-product-wc-cart.zip` to the `/wp-content/plugins/` directory.
2. Activate the plugin through the 'Plugins' menu in WordPress.
3. Use the provided URL format to add multiple products to the cart.

## Frequently Asked Questions ##

### How do I add multiple products to the cart? ###

Use the URL format: `?add-to-cart=product_id:quantity,product_id:quantity`

### What happens if I don't specify a quantity? ###

If no quantity is specified, the product will be added with a quantity of 1.

## Screenshots ##

### 1. Example of URL format with multiple products. ###
![Example of URL format with multiple products.](http://ps.w.org/add-multiple-products-to-cart-via-url-for-woocommerce/assets/screenshot-1.png)


## Changelog ##

### 1.2.4 ###
* Donation flow follows the base WooCommerce store currency option: BRL stores get PIX only; every other, empty or unknown currency gets PayPal only.
* Removed the secondary PayPal link and copy from the BRL PIX notice and modal.
* Banner is shown only after real usage (installed for at least 7 days or at least 1 paid order); legacy installs without `installed_at` use the half-of-total paid order fallback.
* Banner screens restricted to dashboard, plugins and WooCommerce settings; order count shows the exact number and zero-order copy makes no claim that the plugin already helped the store.
* Added Donate/Doar action link for store managers, always visible even after dismissing the banner; BRL opens the PIX modal on the Plugins screen, other currencies open PayPal in a new tab.
* Added admin-only, per-user permanently dismissible donation notice with AJAX dismiss and local assets (CSS, JS, PIX QR code).
* Added PIX QR Code, PIX key, copy-and-paste code and copy buttons to the modal.
* Added lifecycle options (`alvsamtw_installed_at`, `alvsamtw_updated_at`, `alvsamtw_version`); fresh activation records `installed_at`, upgrades from legacy installs without it keep the fallback order count.
* Fixed lifecycle timestamps so WordPress hook arguments like false or an empty string fall back to the current time instead of being stored as 0.
* Added paid order counter (processing and completed, 12-hour cache) and HPOS compatibility declaration.
* Added English source strings with pt_BR and 8 additional locale translations; `.pot`, `.po` and compiled `.mo` files are included in the repository.
* Added uninstall cleanup for lifecycle options, dismiss user meta and paid order count transients.
* Security review for WordPress 7.2, WooCommerce 11.4.1 and PHP 8.x: AJAX dismiss remains nonce and capability gated (no nopriv); add-to-cart URL input stays allowlisted and sanitized; no unserialize, eval or remote-include paths.
* Compatibility verified with WordPress 7.2 and WooCommerce 11.4.1 (including HPOS).
* Add-to-cart URL parser behavior is unchanged.

### 1.1.0 ###
* Tested and compatible with WordPress 6.9.4 and WooCommerce 10.x.
* Added `Requires Plugins: woocommerce` header (WordPress 6.5+ standard).
* Added configurable product limit per request and maximum quantity per product.
* Improved readme with expanded Installation, FAQ, and Configuration sections.
* Added PHPUnit test suite (available in the GitHub repository).

### 1.0 ###
* Initial release.

## Upgrade Notice ##

### 1.2.4 ###
Adds the per-user dismissible donation notice, PIX/PayPal modal and Donate action link for store managers. BRL stores show PIX only; other currencies show PayPal only. Verified for security and compatibility with WordPress 7.2, WooCommerce 11.4.1 and PHP 8.x. Recommended for all users.

### 1.0 ###
Initial release of the plugin. Adds support for adding multiple **simple** (not variable or grouped) products to the WooCommerce cart via URL parameters.
