<?php
/**
 * Alvsamtw_Add_Multiple_To_Wc_Cart_Admin
 *
 * @package Alvsamtw_Add_Multiple_To_Wc_Cart
 * @since   1.2.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin notices and donation banner.
 */
class Alvsamtw_Add_Multiple_To_Wc_Cart_Admin {
	const AJAX_ACTION                = 'alvsamtw_dismiss_donation_notice';
	const NONCE_ACTION               = 'alvsamtw_dismiss_donation_notice';
	const USER_META_DISMISSED        = 'alvsamtw_donation_notice_dismissed';
	const PIX_KEY                    = '109de554-ca67-41d7-b046-59697fd801fe';
	const PIX_EMV                    = '00020126580014br.gov.bcb.pix0136109de554-ca67-41d7-b046-59697fd801fe5204000053039865802BR5918Alvaro Vasconcelos6009SAO PAULO62070503***630485CF';
	const PAYPAL_URL                 = 'https://www.paypal.com/donate/?hosted_button_id=UUF8HHCVQNG6G';
	const DONATION_MIN_INSTALL_AGE   = 604800; // 7 days in seconds.

	/**
	 * Whether the PIX modal was already printed in the current request.
	 *
	 * @var bool
	 */
	private static $pix_modal_rendered = false;

	/**
	 * Register admin hooks.
	 *
	 * @return void
	 */
	public static function init() {
		if ( ! static::is_woocommerce_active() ) {
			return;
		}

		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		add_action( 'admin_notices', array( __CLASS__, 'render_donation_notice' ) );
		add_action( 'admin_footer', array( __CLASS__, 'render_donation_modal' ) );
		add_action( 'wp_ajax_' . self::AJAX_ACTION, array( __CLASS__, 'ajax_dismiss_donation_notice' ) );
		add_action( 'plugin_action_links_' . plugin_basename( static::get_plugin_file() ), array( __CLASS__, 'filter_plugin_action_links' ) );
	}

	/**
	 * Whether WooCommerce is active.
	 *
	 * Without WooCommerce the plugin never renders a donation banner, modal or
	 * action link (so it never assumes a PayPal fallback just because the store
	 * currency option is missing).
	 *
	 * @return bool
	 */
	public static function is_woocommerce_active() {
		$active = class_exists( 'WooCommerce' ) || class_exists( 'woocommerce' ) || function_exists( 'WC' );

		return (bool) apply_filters( 'alvsamtw_woocommerce_active', $active );
	}

	/**
	 * Enqueue the small admin notice assets when the notice or the PIX action modal can be shown.
	 *
	 * @return void
	 */
	public static function enqueue_assets() {
		if ( ! static::should_show_donation_notice() && ! static::should_show_plugin_action_modal() ) {
			return;
		}

		$version     = defined( 'ALVSAMTW_ADD_MULTIPLE_TO_WC_CART_URL_VERSION' )
			? ALVSAMTW_ADD_MULTIPLE_TO_WC_CART_URL_VERSION
			: '1.2.4';
		$plugin_file = static::get_plugin_file();

		wp_enqueue_style(
			'alvsamtw-admin',
			plugins_url( 'assets/admin.css', $plugin_file ),
			array(),
			$version
		);

		wp_enqueue_script(
			'alvsamtw-admin',
			plugins_url( 'assets/admin.js', $plugin_file ),
			array(),
			$version,
			true
		);
	}

	/**
	 * Whether the current user can manage the store.
	 *
	 * @return bool
	 */
	public static function can_manage_store() {
		return current_user_can( 'manage_woocommerce' ) || current_user_can( 'manage_options' );
	}

	/**
	 * Whether the store currency is Brazilian Real (BRL).
	 *
	 * Reads the base store currency directly from the WooCommerce option, never
	 * through get_woocommerce_currency() (which multi-currency switchers can
	 * filter per session) and never through the admin user locale. Empty or
	 * unknown currencies are treated as non-BRL (PayPal).
	 *
	 * @return bool
	 */
	public static function is_brazilian_store() {
		$currency = function_exists( 'get_option' ) ? get_option( 'woocommerce_currency', '' ) : '';

		if ( ! is_string( $currency ) ) {
			return false;
		}

		return 'BRL' === strtoupper( trim( $currency ) );
	}

	/**
	 * Whether the donation notice should use the PIX flow (BRL stores only).
	 *
	 * @return bool
	 */
	public static function uses_pix_donation() {
		return static::is_brazilian_store();
	}

	/**
	 * Whether the current admin screen is one where the notice may appear.
	 *
	 * Allowed screens: dashboard (index.php), plugins (plugins.php) and the
	 * real WooCommerce settings screens (wc-settings). Generic WooCommerce
	 * screens, plugin-install and plugin-editor are intentionally excluded.
	 *
	 * @return bool
	 */
	public static function is_allowed_admin_screen() {
		if ( ! function_exists( 'get_current_screen' ) ) {
			return false;
		}

		$screen = get_current_screen();

		if ( ! is_object( $screen ) ) {
			return false;
		}

		$screen_id   = isset( $screen->id ) ? (string) $screen->id : '';
		$screen_base = isset( $screen->base ) ? (string) $screen->base : '';
		$allowed     = array( 'dashboard', 'plugins', 'woocommerce_page_wc-settings', 'wc-settings' );

		if ( in_array( $screen_id, $allowed, true ) || in_array( $screen_base, $allowed, true ) ) {
			return true;
		}

		return 0 === strpos( $screen_id, 'woocommerce_page_wc-settings' )
			|| 0 === strpos( $screen_base, 'woocommerce_page_wc-settings' );
	}

	/**
	 * Whether the store has real usage to justify showing the donation banner.
	 *
	 * Shown only when the plugin was installed for at least 7 days (with a
	 * recorded installed_at) OR when there is at least 1 paid order. Old
	 * installs without installed_at count as usage through the paid order
	 * fallback count (floor(total / 2)).
	 *
	 * @param int|null $now Optional Unix timestamp (UTC) for tests or callers.
	 * @return bool
	 */
	public static function has_real_usage( $now = null ) {
		$now          = null === $now ? time() : (int) $now;
		$installed_at = absint( get_option( Alvsamtw_Add_Multiple_To_Wc_Cart::OPTION_INSTALLED_AT, 0 ) );

		if ( $installed_at > 0 && ( $now - $installed_at ) >= self::DONATION_MIN_INSTALL_AGE ) {
			return true;
		}

		return Alvsamtw_Add_Multiple_To_Wc_Cart::get_paid_orders_count() >= 1;
	}

	/**
	 * Whether the donation notice should be displayed for the current request/user.
	 *
	 * @return bool
	 */
	public static function should_show_donation_notice() {
		if ( ! is_admin() ) {
			return false;
		}

		if ( function_exists( 'wp_doing_ajax' ) && wp_doing_ajax() ) {
			return false;
		}

		if ( function_exists( 'is_network_admin' ) && is_network_admin() ) {
			return false;
		}

		if ( ! static::is_woocommerce_active() ) {
			return false;
		}

		if ( ! static::can_manage_store() ) {
			return false;
		}

		if ( ! static::is_allowed_admin_screen() ) {
			return false;
		}

		$user_id = function_exists( 'get_current_user_id' ) ? (int) get_current_user_id() : 0;

		if ( $user_id <= 0 ) {
			return false;
		}

		if ( get_user_meta( $user_id, self::USER_META_DISMISSED, true ) ) {
			return false;
		}

		if ( ! apply_filters( 'alvsamtw_show_donation_notice', true ) ) {
			return false;
		}

		return static::has_real_usage();
	}

	/**
	 * Whether the current admin screen is the plugins list.
	 *
	 * @return bool
	 */
	public static function is_plugin_list_screen() {
		if ( ! function_exists( 'get_current_screen' ) ) {
			return false;
		}

		$screen = get_current_screen();

		if ( ! is_object( $screen ) ) {
			return false;
		}

		$screen_id   = isset( $screen->id ) ? (string) $screen->id : '';
		$screen_base = isset( $screen->base ) ? (string) $screen->base : '';

		return 'plugins' === $screen_id || 'plugins' === $screen_base;
	}

	/**
	 * Whether the PIX modal must be available for the plugin actions link.
	 *
	 * On BRL stores the plugins.php action opens the PIX modal even when the
	 * banner was dismissed or hidden by a filter.
	 *
	 * @return bool
	 */
	public static function should_show_plugin_action_modal() {
		if ( ! static::uses_pix_donation() || ! static::is_woocommerce_active() ) {
			return false;
		}

		if ( ! is_admin() ) {
			return false;
		}

		if ( function_exists( 'wp_doing_ajax' ) && wp_doing_ajax() ) {
			return false;
		}

		if ( function_exists( 'is_network_admin' ) && is_network_admin() ) {
			return false;
		}

		if ( ! static::can_manage_store() ) {
			return false;
		}

		return static::is_plugin_list_screen();
	}

	/**
	 * Add the Donate link to the plugin action links.
	 *
	 * Always present for users who can manage the store, regardless of the
	 * banner dismiss state. Users without that capability do not get the link.
	 * BRL stores open the PIX modal locally; other currencies open PayPal in a
	 * new tab.
	 *
	 * @param array $links Existing plugin action links.
	 * @return array
	 */
	public static function filter_plugin_action_links( $links ) {
		if ( ! is_array( $links ) ) {
			$links = array();
		}

		if ( ! static::is_woocommerce_active() || ! static::can_manage_store() ) {
			return $links;
		}

		$label = esc_html__( 'Donate', 'add-multiple-product-wc-cart' );

		if ( static::uses_pix_donation() ) {
			$donate_link = '<a href="#alvsamtw-pix-modal" class="alvsamtw-plugin-action-donate alvsamtw-pix-open" aria-haspopup="dialog" aria-controls="alvsamtw-pix-modal">' . $label . '</a>';
		} else {
			$donate_link = '<a href="' . esc_url( self::PAYPAL_URL ) . '" class="alvsamtw-plugin-action-donate alvsamtw-plugin-action-donate--paypal" target="_blank" rel="noopener noreferrer">' . $label . '</a>';
		}

		array_unshift( $links, $donate_link );

		return $links;
	}

	/**
	 * Render the admin notice for the store currency.
	 *
	 * BRL stores get the PIX flow; all other currencies get the PayPal flow.
	 *
	 * @return void
	 */
	public static function render_donation_notice() {
		if ( ! static::should_show_donation_notice() ) {
			return;
		}

		$order_count = Alvsamtw_Add_Multiple_To_Wc_Cart::get_paid_orders_count();

		if ( static::uses_pix_donation() ) {
			static::render_pix_notice( $order_count );
		} else {
			static::render_paypal_notice( $order_count );
		}
	}

	/**
	 * Render the PIX donation notice for BRL stores.
	 *
	 * @param int $order_count Paid order count.
	 * @return void
	 */
	private static function render_pix_notice( $order_count ) {
		$orders_text = '';

		if ( $order_count > 0 ) {
			$orders_text = sprintf(
				/* translators: %s: exact number of paid orders. */
				_n(
					'%s order',
					'%s orders',
					$order_count,
					'add-multiple-product-wc-cart'
				),
				number_format_i18n( $order_count )
			);
		}

		$free_highlight   = '<strong class="alvsamtw-highlight">' . esc_html__( 'free', 'add-multiple-product-wc-cart' ) . '</strong>';
		$pix_highlight    = '<strong class="alvsamtw-highlight">' . esc_html__( 'PIX', 'add-multiple-product-wc-cart' ) . '</strong>';
		$orders_highlight = '<strong class="alvsamtw-highlight">' . esc_html( $orders_text ) . '</strong>';
		?>
		<div id="alvsamtw-donation-notice"
			class="notice notice-info is-dismissible alvsamtw-donation-notice"
			data-ajax-url="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>"
			data-nonce="<?php echo esc_attr( wp_create_nonce( self::NONCE_ACTION ) ); ?>"
			data-copied-label="<?php echo esc_attr__( 'Copied!', 'add-multiple-product-wc-cart' ); ?>"
			data-copy-error-label="<?php echo esc_attr__( 'Could not copy. Select the text and copy it manually.', 'add-multiple-product-wc-cart' ); ?>"
			data-dismiss-error-label="<?php echo esc_attr__( 'Could not dismiss this notice right now. Please try again.', 'add-multiple-product-wc-cart' ); ?>">
			<p class="alvsamtw-donation-copy">
				<?php if ( $order_count > 0 ) : ?>
					<?php
					printf(
						/* translators: 1: highlighted "free", 2: highlighted exact paid order count. */
						esc_html__( 'I know this %1$s plugin has already helped your store — that’s %2$s along the way.', 'add-multiple-product-wc-cart' ),
						$free_highlight, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped when built above.
						$orders_highlight // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped when built above.
					);
					echo '<br />';
					printf(
						/* translators: %s: highlighted "PIX". */
						esc_html__( 'Want to support the creator and maintainer with a coffee on %s?', 'add-multiple-product-wc-cart' ),
						$pix_highlight // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped when built above.
					);
					echo '<br />';
					esc_html_e( 'Any amount helps. If now’s not a good time, no worries.', 'add-multiple-product-wc-cart' );
					?>
				<?php else : ?>
					<?php
					printf(
						/* translators: %s: highlighted "free". */
						esc_html__( 'This %s plugin is here for your store.', 'add-multiple-product-wc-cart' ),
						$free_highlight // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped when built above.
					);
					echo '<br />';
					printf(
						/* translators: %s: highlighted "PIX". */
						esc_html__( 'Want to support the creator and maintainer with a coffee on %s?', 'add-multiple-product-wc-cart' ),
						$pix_highlight // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped when built above.
					);
					echo '<br />';
					esc_html_e( 'No pressure — if now’s not a good time, no worries.', 'add-multiple-product-wc-cart' );
					?>
				<?php endif; ?>
			</p>

			<div class="alvsamtw-donation-actions">
				<button type="button"
					class="button button-primary alvsamtw-pix-open"
					aria-haspopup="dialog"
					aria-controls="alvsamtw-pix-modal">
					<?php esc_html_e( 'Send a PIX', 'add-multiple-product-wc-cart' ); ?>
				</button>
				<button type="button" class="button-link alvsamtw-donation-dismiss">
					<?php esc_html_e( 'Don’t show again', 'add-multiple-product-wc-cart' ); ?>
				</button>
			</div>

		</div>
		<?php
	}

	/**
	 * Render the PIX modal in the footer when the notice or plugin action link may use it.
	 *
	 * Kept outside the dismissible notice so the plugin action link still opens
	 * the PIX modal after the banner is dismissed.
	 *
	 * @return void
	 */
	public static function render_donation_modal() {
		if ( ! static::uses_pix_donation() || ! static::is_woocommerce_active() || static::$pix_modal_rendered ) {
			return;
		}

		if ( ! is_admin() ) {
			return;
		}

		if ( function_exists( 'wp_doing_ajax' ) && wp_doing_ajax() ) {
			return;
		}

		if ( function_exists( 'is_network_admin' ) && is_network_admin() ) {
			return;
		}

		if ( ! static::can_manage_store() ) {
			return;
		}

		if ( ! static::should_show_donation_notice() && ! static::should_show_plugin_action_modal() ) {
			return;
		}

		static::render_pix_modal();
	}

	/**
	 * Render the reusable PIX donation modal for BRL stores.
	 *
	 * @return void
	 */
	private static function render_pix_modal() {
		static::$pix_modal_rendered = true;

		$plugin_file = static::get_plugin_file();
		$qr_url      = plugins_url( 'assets/pix-qr.png', $plugin_file );
		?>
		<dialog id="alvsamtw-pix-modal"
			class="alvsamtw-modal"
			aria-labelledby="alvsamtw-pix-modal-title"
			data-copied-label="<?php echo esc_attr__( 'Copied!', 'add-multiple-product-wc-cart' ); ?>"
			data-copy-error-label="<?php echo esc_attr__( 'Could not copy. Select the text and copy it manually.', 'add-multiple-product-wc-cart' ); ?>">
			<div class="alvsamtw-modal-header">
				<h2 id="alvsamtw-pix-modal-title"><?php esc_html_e( 'Send a PIX', 'add-multiple-product-wc-cart' ); ?></h2>
				<button type="button"
					class="alvsamtw-modal-close"
					aria-label="<?php esc_attr_e( 'Close', 'add-multiple-product-wc-cart' ); ?>">
					<span aria-hidden="true">&times;</span>
				</button>
			</div>

			<div class="alvsamtw-modal-body">
				<p><?php esc_html_e( 'Scan the QR code or use the PIX key or copy-and-paste code in your banking app. Any amount is welcome.', 'add-multiple-product-wc-cart' ); ?></p>

				<div class="alvsamtw-pix-qr">
					<img src="<?php echo esc_url( $qr_url ); ?>"
						alt="<?php esc_attr_e( 'PIX QR code for donation', 'add-multiple-product-wc-cart' ); ?>"
						width="200"
						height="200" />
				</div>

				<div class="alvsamtw-field">
					<label for="alvsamtw-pix-key"><?php esc_html_e( 'PIX key', 'add-multiple-product-wc-cart' ); ?></label>
					<div class="alvsamtw-copy-row">
						<input type="text"
							id="alvsamtw-pix-key"
							class="alvsamtw-code-input"
							readonly
							value="<?php echo esc_attr( self::PIX_KEY ); ?>" />
						<button type="button"
							class="button alvsamtw-copy-button"
							data-copy-target="alvsamtw-pix-key">
							<?php esc_html_e( 'Copy key', 'add-multiple-product-wc-cart' ); ?>
						</button>
					</div>
				</div>

				<div class="alvsamtw-field">
					<label for="alvsamtw-pix-emv"><?php esc_html_e( 'PIX copy-and-paste code', 'add-multiple-product-wc-cart' ); ?></label>
					<textarea id="alvsamtw-pix-emv"
						class="alvsamtw-code-input"
						rows="3"
						readonly><?php echo esc_textarea( self::PIX_EMV ); ?></textarea>
					<button type="button"
						class="button alvsamtw-copy-button"
						data-copy-target="alvsamtw-pix-emv">
						<?php esc_html_e( 'Copy PIX code', 'add-multiple-product-wc-cart' ); ?>
					</button>
				</div>

				<p class="alvsamtw-copy-status" role="status" aria-live="polite"></p>
			</div>
		</dialog>
		<?php
	}

	/**
	 * Render the PayPal donation notice for non-BRL stores.
	 *
	 * @param int $order_count Paid order count.
	 * @return void
	 */
	private static function render_paypal_notice( $order_count ) {
		$orders_text = '';

		if ( $order_count > 0 ) {
			$orders_text = sprintf(
				/* translators: %s: exact number of paid orders. */
				_n(
					'%s order',
					'%s orders',
					$order_count,
					'add-multiple-product-wc-cart'
				),
				number_format_i18n( $order_count )
			);
		}

		$free_highlight   = '<strong class="alvsamtw-highlight">' . esc_html__( 'free', 'add-multiple-product-wc-cart' ) . '</strong>';
		$paypal_highlight = '<strong class="alvsamtw-highlight">' . esc_html__( 'PayPal', 'add-multiple-product-wc-cart' ) . '</strong>';
		$orders_highlight = '<strong class="alvsamtw-highlight">' . esc_html( $orders_text ) . '</strong>';
		?>
		<div id="alvsamtw-donation-notice"
			class="notice notice-info is-dismissible alvsamtw-donation-notice alvsamtw-donation-notice--paypal"
			data-ajax-url="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>"
			data-nonce="<?php echo esc_attr( wp_create_nonce( self::NONCE_ACTION ) ); ?>"
			data-dismiss-error-label="<?php echo esc_attr__( 'Could not dismiss this notice right now. Please try again.', 'add-multiple-product-wc-cart' ); ?>">
			<p class="alvsamtw-donation-copy">
				<?php if ( $order_count > 0 ) : ?>
					<?php
					printf(
						/* translators: 1: highlighted "free", 2: highlighted exact paid order count. */
						esc_html__( 'I know this %1$s plugin has already helped your store — that’s %2$s along the way.', 'add-multiple-product-wc-cart' ),
						$free_highlight, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped when built above.
						$orders_highlight // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped when built above.
					);
					echo '<br />';
					printf(
						/* translators: %s: highlighted "PayPal". */
						esc_html__( 'Want to support the creator and maintainer with a coffee via %s?', 'add-multiple-product-wc-cart' ),
						$paypal_highlight // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped when built above.
					);
					echo '<br />';
					esc_html_e( 'Any amount helps. If now’s not a good time, no worries.', 'add-multiple-product-wc-cart' );
					?>
				<?php else : ?>
					<?php
					printf(
						/* translators: %s: highlighted "free". */
						esc_html__( 'This %s plugin is here for your store.', 'add-multiple-product-wc-cart' ),
						$free_highlight // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped when built above.
					);
					echo '<br />';
					printf(
						/* translators: %s: highlighted "PayPal". */
						esc_html__( 'Want to support the creator and maintainer with a coffee via %s?', 'add-multiple-product-wc-cart' ),
						$paypal_highlight // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped when built above.
					);
					echo '<br />';
					esc_html_e( 'No pressure — if now’s not a good time, no worries.', 'add-multiple-product-wc-cart' );
					?>
				<?php endif; ?>
			</p>

			<div class="alvsamtw-donation-actions">
				<a class="button button-primary alvsamtw-paypal-button"
					href="<?php echo esc_url( self::PAYPAL_URL ); ?>"
					target="_blank"
					rel="noopener noreferrer">
					<?php esc_html_e( 'Support with PayPal', 'add-multiple-product-wc-cart' ); ?>
				</a>
				<button type="button" class="button-link alvsamtw-donation-dismiss">
					<?php esc_html_e( 'Don’t show again', 'add-multiple-product-wc-cart' ); ?>
				</button>
			</div>
		</div>
		<?php
	}

	/**
	 * AJAX handler that permanently dismisses the notice for the current user.
	 *
	 * @return void
	 */
	public static function ajax_dismiss_donation_notice() {
		if ( ! check_ajax_referer( self::NONCE_ACTION, 'nonce', false ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Session expired. Reload the page and try again.', 'add-multiple-product-wc-cart' ) ),
				403
			);
			return;
		}

		if ( ! static::can_manage_store() ) {
			wp_send_json_error(
				array( 'message' => __( 'You do not have permission to dismiss this notice.', 'add-multiple-product-wc-cart' ) ),
				403
			);
			return;
		}

		$user_id = (int) get_current_user_id();

		if ( $user_id <= 0 ) {
			wp_send_json_error(
				array( 'message' => __( 'User not identified.', 'add-multiple-product-wc-cart' ) ),
				403
			);
			return;
		}

		update_user_meta( $user_id, self::USER_META_DISMISSED, 1 );

		wp_send_json_success( array( 'dismissed' => true ) );
	}

	/**
	 * Return the main plugin file path.
	 *
	 * @return string
	 */
	private static function get_plugin_file() {
		return defined( 'ALVSAMTW_ADD_MULTIPLE_TO_WC_CART_URL_PLUGIN_FILE' )
			? ALVSAMTW_ADD_MULTIPLE_TO_WC_CART_URL_PLUGIN_FILE
			: dirname( __DIR__ ) . '/add-multiple-product-wc-cart.php';
	}
}
