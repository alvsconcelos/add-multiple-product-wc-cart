<?php
/**
 * Alvsamtw_Add_Multiple_To_Wc_Cart
 *
 * @package Alvsamtw_Add_Multiple_To_Wc_Cart
 * @since   1.0.0
 * @version 1.2.4
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Plugins main class.
 */
class Alvsamtw_Add_Multiple_To_Wc_Cart {
	const PRODUCT_QTY_MINIMUM          = 1;
	const PRODUCT_QTY_MAXIMUM          = 999;
	const PRODUCT_LIMIT                = 50;
	const PRODUCT_TYPE_WHITELIST       = array( 'simple', 'variable' );
	const OPTION_INSTALLED_AT          = 'alvsamtw_installed_at';
	const OPTION_UPDATED_AT            = 'alvsamtw_updated_at';
	const OPTION_VERSION               = 'alvsamtw_version';
	const ORDER_COUNT_TRANSIENT_PREFIX = 'alvsamtw_paid_order_count_';
	const ORDER_COUNT_CACHE_TTL        = 43200; // 12 hours.
	const PAID_ORDER_STATUSES          = array( 'processing', 'completed' );

	/**
	 * Initialize the plugin public actions.
	 */
	public static function init() {
		if ( ! function_exists( 'is_admin' ) || is_admin() ) {
			static::maybe_upgrade();
		}

		if ( static::is_woocommerce_activated() ) {
			add_action( 'wp_loaded', array( __CLASS__, 'add_to_cart_action' ), 21 );
		}

		$plugin_file = defined( 'ALVSAMTW_ADD_MULTIPLE_TO_WC_CART_URL_PLUGIN_FILE' )
			? ALVSAMTW_ADD_MULTIPLE_TO_WC_CART_URL_PLUGIN_FILE
			: dirname( __DIR__ ) . '/add-multiple-product-wc-cart.php';

		load_plugin_textdomain(
			'add-multiple-product-wc-cart',
			false,
			dirname( plugin_basename( $plugin_file ) ) . '/languages/'
		);

		if ( static::is_woocommerce_activated() && class_exists( 'Alvsamtw_Add_Multiple_To_Wc_Cart_Admin' ) ) {
			Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::init();
		}
	}

	/**
	 * Declare compatibility with WooCommerce High-Performance Order Storage (HPOS).
	 *
	 * @return void
	 */
	public static function declare_hpos_compatibility() {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			$plugin_file = defined( 'ALVSAMTW_ADD_MULTIPLE_TO_WC_CART_URL_PLUGIN_FILE' )
				? ALVSAMTW_ADD_MULTIPLE_TO_WC_CART_URL_PLUGIN_FILE
				: dirname( __DIR__ ) . '/add-multiple-product-wc-cart.php';

			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', $plugin_file, true );
		}
	}

	/**
	 * Record lifecycle options when the plugin is activated.
	 *
	 * A fresh activation records installed_at; reactivating an existing
	 * installation preserves the original installation timestamp.
	 *
	 * @param int|false|string|null $timestamp Optional positive Unix timestamp (int) for tests; other values use the current time.
	 * @return void
	 */
	public static function on_activation( $timestamp = null ) {
		static::record_lifecycle( $timestamp, true );
	}

	/**
	 * Record installation/update timestamps and the installed plugin version.
	 *
	 * Only activation ($mark_installed = true) may create installed_at. Upgrades
	 * of old installations without that option must leave it absent so the paid
	 * order fallback (half of total) remains in effect instead of pretending the
	 * plugin was installed on update day.
	 *
	 * @param int|false|string|null $timestamp      Optional positive Unix timestamp (int) for tests; other values use the current time.
	 * @param bool                  $mark_installed Whether this is an activation that may set installed_at.
	 * @return void
	 */
	public static function record_lifecycle( $timestamp = null, $mark_installed = false ) {
		$now = static::resolve_timestamp( $timestamp );

		$is_fresh_install = false === get_option( self::OPTION_INSTALLED_AT, false )
			&& false === get_option( self::OPTION_UPDATED_AT, false )
			&& false === get_option( self::OPTION_VERSION, false );

		if ( $mark_installed && $is_fresh_install ) {
			add_option( self::OPTION_INSTALLED_AT, $now, '', false );
		}

		update_option( self::OPTION_UPDATED_AT, $now, false );
		update_option( self::OPTION_VERSION, static::get_plugin_version(), true );
	}

	/**
	 * Normalize a lifecycle timestamp.
	 *
	 * WordPress hooks pass false (activation) or an empty string (plugins_loaded)
	 * to callbacks, so only an explicit positive integer is treated as a Unix
	 * timestamp; everything else falls back to the current time.
	 *
	 * @param mixed $timestamp Timestamp candidate.
	 * @return int
	 */
	private static function resolve_timestamp( $timestamp = null ) {
		if ( is_int( $timestamp ) && $timestamp > 0 ) {
			return $timestamp;
		}

		return time();
	}

	/**
	 * Run the upgrade routine when the stored plugin version differs from the current version.
	 *
	 * @param int|false|string|null $timestamp Optional positive Unix timestamp (int) for tests; other values use the current time.
	 * @return void
	 */
	public static function maybe_upgrade( $timestamp = null ) {
		$stored_version = get_option( self::OPTION_VERSION, '' );

		if ( static::get_plugin_version() !== (string) $stored_version ) {
			static::record_lifecycle( $timestamp, false );
		}
	}

	/**
	 * Return the current plugin version.
	 *
	 * @return string
	 */
	private static function get_plugin_version() {
		return defined( 'ALVSAMTW_ADD_MULTIPLE_TO_WC_CART_URL_VERSION' )
			? ALVSAMTW_ADD_MULTIPLE_TO_WC_CART_URL_VERSION
			: '1.2.4';
	}

	/**
	 * Count paid orders (processing and completed) created since installation.
	 *
	 * Uses WooCommerce's order query API, which works with both HPOS and legacy
	 * post-based order storage. If the installation timestamp is unavailable,
	 * falls back to half of the store's paid order total, rounded down.
	 *
	 * @return int
	 */
	public static function get_paid_orders_count() {
		if ( ! function_exists( 'wc_get_orders' ) ) {
			return 0;
		}

		$installed_at = absint( get_option( self::OPTION_INSTALLED_AT, 0 ) );
		$cache_mode   = $installed_at > 0 ? 'installed_' . $installed_at : 'total_half';
		$transient    = self::ORDER_COUNT_TRANSIENT_PREFIX . md5( $cache_mode );
		$cached       = get_transient( $transient );

		if ( false !== $cached ) {
			return max( 0, (int) $cached );
		}

		$args = array(
			'status'   => self::PAID_ORDER_STATUSES,
			'return'   => 'ids',
			'limit'    => 1,
			'paginate' => true,
			'orderby'  => 'none',
		);

		if ( $installed_at > 0 ) {
			$args['date_created'] = '>=' . $installed_at;
		}

		try {
			$result = wc_get_orders( $args );
		} catch ( \Throwable $exception ) {
			return 0;
		}

		$total = 0;
		if ( is_object( $result ) && isset( $result->total ) ) {
			$total = absint( $result->total );
		} elseif ( is_array( $result ) ) {
			$total = count( $result );
		}

		$count = $installed_at > 0 ? $total : (int) floor( $total / 2 );

		set_transient( $transient, $count, self::ORDER_COUNT_CACHE_TTL );

		return $count;
	}

	/**
	 * Returns if WooCommerce is activated
	 */
	private static function is_woocommerce_activated() {
		if ( class_exists( 'woocommerce' ) ) {
			return true;
		} else {
			return false; }
	}

	/**
	 * Process the add to cart url with multiple products
	 *
	 * @return void|false
	 */
	public static function add_to_cart_action() {
		if ( empty( $_REQUEST['add-to-cart'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			return;
		}

		// When WooCommerce doesnt want to process URL cause its not numeric, this class does.
		if ( is_numeric( $_REQUEST['add-to-cart'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			return;
		}

		$product_params = sanitize_text_field( wp_unslash( $_REQUEST['add-to-cart'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

		// If the params has characters or formatting not used by this extension, it doesnt execute the processing.
		if ( preg_match( '/[^\d\s,:]/', $product_params ) ) {
			return;
		}

		wc_nocache_headers();

		$product_params              = trim( $product_params );
		$added_to_cart               = array();
		$something_was_added_to_cart = false;
		$product_limit               = defined( 'ADD_MULTIPLE_TO_WC_CART_PRODUCT_LIMIT' )
			? absint( ADD_MULTIPLE_TO_WC_CART_PRODUCT_LIMIT )
			: static::PRODUCT_LIMIT;
		$qty_maximum                 = defined( 'ADD_MULTIPLE_TO_WC_CART_QTY_MAXIMUM' )
			? absint( ADD_MULTIPLE_TO_WC_CART_QTY_MAXIMUM )
			: static::PRODUCT_QTY_MAXIMUM;

		// Begins the product adding.
		if ( preg_match_all( '/(\d+)(?::(\d+))?/', $product_params, $products, PREG_SET_ORDER ) ) {
			if ( ! empty( $products ) ) {
				$products = array_slice( $products, 0, $product_limit );

				// Suppress total recalculation until finished.
				remove_action( 'woocommerce_add_to_cart', array( WC()->cart, 'calculate_totals' ), 20, 1 );

				foreach ( $products as $product_data ) {
					$product_id       = apply_filters( 'woocommerce_add_to_cart_product_id', absint( $product_data[1] ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Invoking WooCommerce filters to make possible an alteration the same way WC does.
					$product_qty      = static::PRODUCT_QTY_MINIMUM;
					$product_instance = wc_get_product( $product_id );

					if ( $product_instance && in_array( $product_instance->get_type(), static::PRODUCT_TYPE_WHITELIST, true ) ) {
						if ( ! empty( $product_data[2] ) ) {
							$product_qty = min( wc_stock_amount( absint( $product_data[2] ) ), $qty_maximum );
						}

						$add_to_cart_handler = apply_filters( 'add_multiple_to_cart_cart_handler', $product_instance->get_type(), $product_instance );

						if ( 'simple' === $add_to_cart_handler ) {
							$passed_validation = apply_filters( 'woocommerce_add_to_cart_validation', true, $product_id, $product_qty ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Invoking WooCommerce filters to make possible status alteration the same way WC does.

							if ( $passed_validation && ( false !== WC()->cart->add_to_cart( $product_id, $product_qty ) ) ) {
								$something_was_added_to_cart  = true;
								$added_to_cart[ $product_id ] = $product_qty;
							}
						} elseif ( has_action( 'add_multiple_to_cart_cart_handler_' . $add_to_cart_handler ) ) { // Adds the possibility to add a custom add handler for other product types.
							do_action( 'add_multiple_to_cart_cart_handler_' . $add_to_cart_handler, $product_id, $product_qty );

							if ( apply_filters( 'add_multiple_to_cart_has_added', false, $product_id ) ) {
								$something_was_added_to_cart = true;
							}
						}
					}
				}

				// Restabilish total recalculation cause its finished.
				add_action( 'woocommerce_add_to_cart', array( WC()->cart, 'calculate_totals' ), 20, 1 );

				if ( $something_was_added_to_cart ) {
					if ( apply_filters( 'add_multiple_to_cart_show_success_message', true, $added_to_cart ) ) {
						wc_add_to_cart_message( $added_to_cart, true );
					}

					WC()->cart->calculate_totals();

					$url = apply_filters( 'add_multiple_to_cart_after_add_redirect_url', null, $added_to_cart );

					if ( $url ) {
						wp_safe_redirect( $url );
						exit;
					} elseif ( 'yes' === get_option( 'woocommerce_cart_redirect_after_add' ) ) {
						wp_safe_redirect( wc_get_cart_url() );
						exit;
					}
				}
			}
		}
	}
}
