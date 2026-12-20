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
* Removed the secondary PayPal link from the BRL PIX notice and modal. BRL stores now show PIX only; other currencies show PayPal only.

### 1.2.3 ###
* Added a Donate link to the plugin action links, always visible even after dismissing the banner.
* BRL stores open the PIX donation modal from the plugins list; other currencies open PayPal directly.

### 1.2.2 ###
* Added dual donation notice by WooCommerce store currency: BRL stores keep PIX; any other currency gets a PayPal notice.
* Added PayPal copy in English with translations for every bundled language (.pot, .po and compiled .mo).

### 1.2.1 ###
* Donation notice wording made more informal and conversational (Brazilian Portuguese).

### 1.2.0 ###
* Tested and compatible with WordPress 7.2 and WooCommerce 11.4.1 (HPOS and legacy order storage).
* Added lifecycle options for first installation, last update, and installed plugin version.
* Added an admin-only, permanently dismissible PIX donation notice for store managers.
* Added a cached order counter based on paid orders (processing and completed) since installation.
* Added PIX QR Code, PIX key, copy-and-paste code, and an optional PayPal donation link to the notice.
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
BRL stores now show PIX only (no secondary PayPal link); other currencies show PayPal only.

### 1.2.3 ###
Adds a Donate action link on the Plugins screen. BRL stores open PIX; other currencies open PayPal.

### 1.2.2 ###
Donation notice now supports non-BRL stores via PayPal while BRL stores keep PIX. Includes updated translations.

### 1.2.1 ###
Donation notice copy updated to a more informal Brazilian Portuguese tone. No functional changes.

### 1.2.0 ###
Compatibility update for WordPress 7.2 and WooCommerce 11.4.1. Adds lifecycle options and the optional admin PIX donation notice. Recommended for all users.

### 1.0 ###
Initial release of the plugin. Adds support for adding multiple **simple** (not variable or grouped) products to the WooCommerce cart via URL parameters.
