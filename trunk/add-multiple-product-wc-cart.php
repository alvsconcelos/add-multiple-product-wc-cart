<?php
/**
 * Plugin Name: Add Multiple Products to Cart via URL for WooCommerce
 * Description: Add multiple products to WooCommerce cart with native add-to-cart parameters.
 * Version: 1.2.4
 * Requires at least: 5.0
 * Tested up to: 7.2
 * Requires PHP: 7.4
 * Requires Plugins: woocommerce
 * WC requires at least: 3.0
 * WC tested up to: 11.4.1
 * Author: Alvaro Vasconcelos <contact@alvsconcelos.dev>
 * Author URI: https://alvsconcelos.dev
 * License: GPLv3
 * License URI: https://www.gnu.org/licenses/gpl-3.0.html
 * Text Domain: add-multiple-product-wc-cart
 * Domain Path: /languages
 *
 * @package         Add_Multiple_Product_Wc_Cart
 */

defined( 'ABSPATH' ) || exit;

define( 'ALVSAMTW_ADD_MULTIPLE_TO_WC_CART_URL_VERSION', '1.2.4' );
define( 'ALVSAMTW_ADD_MULTIPLE_TO_WC_CART_URL_PLUGIN_FILE', __FILE__ );
define( 'ALVSAMTW_ADD_MULTIPLE_TO_WC_CART_URL_PLUGIN_PATH', plugin_dir_path( __FILE__ ) );

if ( ! class_exists( 'Alvsamtw_Add_Multiple_To_Wc_Cart' ) ) {
	include_once __DIR__ . '/includes/class-alvsamtw-add-multiple-to-wc-cart.php';
	include_once __DIR__ . '/includes/class-alvsamtw-add-multiple-to-wc-cart-admin.php';

	register_activation_hook( __FILE__, array( 'Alvsamtw_Add_Multiple_To_Wc_Cart', 'on_activation' ) );
	add_action( 'before_woocommerce_init', array( 'Alvsamtw_Add_Multiple_To_Wc_Cart', 'declare_hpos_compatibility' ) );
	add_action( 'plugins_loaded', array( 'Alvsamtw_Add_Multiple_To_Wc_Cart', 'init' ) );
}
