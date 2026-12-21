<?php
use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;

class AdminDonationNoticeTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		$property = new ReflectionProperty( Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::class, 'pix_modal_rendered' );
		$property->setAccessible( true );
		$property->setValue( null, false );
	}

	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}

	private function make_notice_state( array $overrides = array() ) {
		$now = time();

		return (object) array_merge(
			array(
				'is_admin'           => true,
				'ajax'               => false,
				'network'            => false,
				'caps'               => array( 'manage_woocommerce' ),
				'screen_id'          => 'dashboard',
				'screen_base'        => 'dashboard',
				'user_id'            => 42,
				'dismissed'          => false,
				'woocommerce_active' => true,
				'installed_at'       => $now - ( 8 * 86400 ),
				'currency'           => 'BRL',
				'orders_total'       => 7,
			),
			$overrides
		);
	}

	private function stub_notice_environment( $state ) {
		Functions\when( 'is_admin' )->alias(
			function () use ( $state ) {
				return $state->is_admin;
			}
		);
		Functions\when( 'wp_doing_ajax' )->alias(
			function () use ( $state ) {
				return $state->ajax;
			}
		);
		Functions\when( 'is_network_admin' )->alias(
			function () use ( $state ) {
				return $state->network;
			}
		);
		Functions\when( 'current_user_can' )->alias(
			function ( $capability ) use ( $state ) {
				return in_array( $capability, $state->caps, true );
			}
		);
		Functions\when( 'get_current_screen' )->alias(
			function () use ( $state ) {
				return (object) array(
					'id'   => $state->screen_id,
					'base' => $state->screen_base,
				);
			}
		);
		Functions\when( 'get_current_user_id' )->alias(
			function () use ( $state ) {
				return $state->user_id;
			}
		);
		Functions\when( 'get_user_meta' )->alias(
			function () use ( $state ) {
				return $state->dismissed ? '1' : '';
			}
		);
		Functions\when( 'apply_filters' )->alias(
			function ( $hook, $value = null ) use ( $state ) {
				return 'alvsamtw_woocommerce_active' === $hook ? $state->woocommerce_active : $value;
			}
		);
		Functions\when( 'get_option' )->alias(
			function ( $name, $default = false ) use ( $state ) {
				if ( 'woocommerce_currency' === $name ) {
					return $state->currency;
				}
				if ( 'alvsamtw_installed_at' === $name ) {
					return null === $state->installed_at ? $default : $state->installed_at;
				}
				return $default;
			}
		);
		Functions\when( 'absint' )->alias(
			function ( $value ) {
				return abs( (int) $value );
			}
		);
		Functions\when( 'get_transient' )->justReturn( false );
		Functions\when( 'set_transient' )->justReturn( true );
		Functions\when( 'wc_get_orders' )->alias(
			function () use ( $state ) {
				return (object) array( 'total' => $state->orders_total );
			}
		);
	}

	private function stub_notice_render_dependencies( $total_orders, $currency = 'BRL', array $options_override = array() ) {
		$options = array_merge(
			array(
				'alvsamtw_installed_at' => time() - ( 8 * 86400 ),
				'woocommerce_currency'  => $currency,
			),
			$options_override
		);

		Functions\when( 'get_option' )->alias(
			function ( $name, $default = false ) use ( $options ) {
				return array_key_exists( $name, $options ) ? $options[ $name ] : $default;
			}
		);
		// A multi-currency switcher filter returning USD must never change the donation flow.
		Functions\when( 'get_woocommerce_currency' )->justReturn( 'USD' );
		Functions\when( 'absint' )->alias(
			function ( $value ) {
				return abs( (int) $value );
			}
		);
		Functions\when( 'get_transient' )->justReturn( false );
		Functions\when( 'set_transient' )->justReturn( true );
		Functions\when( 'wc_get_orders' )->alias(
			function () use ( $total_orders ) {
				return (object) array( 'total' => $total_orders );
			}
		);
		Functions\when( '__' )->returnArg();
		Functions\when( '_n' )->alias(
			function ( $single, $plural, $number ) {
				return 1 === (int) $number ? $single : $plural;
			}
		);
		Functions\when( 'esc_html__' )->returnArg();
		Functions\when( 'esc_attr__' )->returnArg();
		Functions\when( 'esc_html_e' )->echoArg();
		Functions\when( 'esc_attr_e' )->echoArg();
		Functions\when( 'esc_html' )->returnArg();
		Functions\when( 'esc_attr' )->returnArg();
		Functions\when( 'esc_url' )->returnArg();
		Functions\when( 'esc_textarea' )->returnArg();
		Functions\when( 'number_format_i18n' )->alias(
			function ( $number ) {
				return (string) $number;
			}
		);
		Functions\when( 'admin_url' )->alias(
			function ( $path = '' ) {
				return 'https://example.test/wp-admin/' . ltrim( $path, '/' );
			}
		);
		Functions\when( 'wp_create_nonce' )->justReturn( 'nonce123' );
		Functions\when( 'plugins_url' )->alias(
			function ( $path = '', $plugin = '' ) {
				return 'https://example.test/wp-content/plugins/add-multiple-product-wc-cart/' . ltrim( $path, '/' );
			}
		);
	}

	public function test_allowed_admin_screens_are_only_dashboard_plugins_and_woo_settings() {
		$state = $this->make_notice_state();
		$this->stub_notice_environment( $state );

		$this->assertTrue( Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::is_allowed_admin_screen() ); // Dashboard.

		$state->screen_id   = 'plugins';
		$state->screen_base = 'plugins';
		$this->assertTrue( Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::is_allowed_admin_screen() );

		$state->screen_id   = 'woocommerce_page_wc-settings';
		$state->screen_base = 'woocommerce_page_wc-settings';
		$this->assertTrue( Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::is_allowed_admin_screen() );

		$state->screen_id   = 'wc-settings';
		$state->screen_base = 'wc-settings';
		$this->assertTrue( Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::is_allowed_admin_screen() );

		foreach ( array(
			array( 'plugin-install', 'plugin-install' ),
			array( 'plugin-editor', 'plugin-editor' ),
			array( 'edit-product', 'edit-product' ),
			array( 'toplevel_page_woocommerce', 'toplevel_page_woocommerce' ),
			array( 'woocommerce_page_wc-orders', 'woocommerce_page_wc-orders' ),
			array( 'edit-post', 'edit' ),
		) as $disallowed ) {
			$state->screen_id   = $disallowed[0];
			$state->screen_base = $disallowed[1];
			$this->assertFalse( Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::is_allowed_admin_screen(), implode( '/', $disallowed ) . ' must not show the banner.' );
		}
	}

	public function test_notice_conditions_require_admin_capability_allowed_screen_and_not_dismissed() {
		$state = $this->make_notice_state();
		$this->stub_notice_environment( $state );
		$this->assertTrue( Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::should_show_donation_notice() );

		$state->caps = array( 'manage_options' );
		$this->assertTrue( Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::should_show_donation_notice() );

		$state->caps = array( 'edit_posts' );
		$this->assertFalse( Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::should_show_donation_notice() );

		$state->caps         = array( 'manage_woocommerce' );
		$state->screen_id    = 'edit-post';
		$state->screen_base  = 'edit';
		$this->assertFalse( Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::should_show_donation_notice() );

		$state->screen_id   = 'dashboard';
		$state->screen_base = 'dashboard';
		$state->is_admin    = false;
		$this->assertFalse( Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::should_show_donation_notice() );

		$state->is_admin = true;
		$state->network  = true;
		$this->assertFalse( Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::should_show_donation_notice() );

		$state->network = false;
		$state->ajax    = true;
		$this->assertFalse( Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::should_show_donation_notice() );

		$state->ajax      = false;
		$state->dismissed = true;
		$this->assertFalse( Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::should_show_donation_notice() );
	}

	public function test_banner_usage_requires_seven_days_or_at_least_one_paid_order() {
		$now = time();

		// Fresh install (< 7 days) with zero paid orders: no banner.
		$state = $this->make_notice_state( array( 'installed_at' => $now - 60, 'orders_total' => 0 ) );
		$this->stub_notice_environment( $state );
		$this->assertFalse( Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::should_show_donation_notice() );
		ob_start();
		Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::render_donation_notice();
		$this->assertSame( '', ob_get_clean() );

		// Fresh install with 1 paid order: banner appears.
		$state->orders_total = 1;
		$this->assertTrue( Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::should_show_donation_notice() );

		// Install >= 7 days old with zero paid orders: banner appears.
		$state->installed_at = $now - ( 7 * 86400 );
		$state->orders_total = 0;
		$this->assertTrue( Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::has_real_usage( $now ) );
		$this->assertTrue( Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::should_show_donation_notice() );

		// Legacy installation without installed_at uses floor(total / 2) as usage.
		$legacy = $this->make_notice_state( array( 'installed_at' => null, 'orders_total' => 3 ) );
		$this->stub_notice_environment( $legacy );
		$this->assertTrue( Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::should_show_donation_notice() );

		$legacy->orders_total = 1; // floor(1 / 2) = 0 -> no usage.
		$this->assertFalse( Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::should_show_donation_notice() );
	}

	public function test_render_notice_contains_pix_details_and_exact_order_count() {
		$state = $this->make_notice_state();
		$this->stub_notice_environment( $state );
		$this->stub_notice_render_dependencies( 12 );

		ob_start();
		Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::render_donation_notice();
		$html = ob_get_clean();

		$this->assertStringContainsString( 'notice notice-info is-dismissible alvsamtw-donation-notice', $html );
		$this->assertStringContainsString( 'id="alvsamtw-donation-notice"', $html );
		$this->assertStringContainsString( '<strong class="alvsamtw-highlight">free</strong>', $html );
		$this->assertStringContainsString( '<strong class="alvsamtw-highlight">12 orders</strong>', $html );
		$this->assertStringContainsString( 'I know this', $html );
		$this->assertStringContainsString( 'plugin has already helped your store — that’s', $html );
		$this->assertStringContainsString( 'along the way.', $html );
		$this->assertStringContainsString( '<strong class="alvsamtw-highlight">PIX</strong>', $html );
		$this->assertStringContainsString( 'Want to support the creator and maintainer with a coffee on', $html );
		$this->assertStringContainsString( 'Any amount helps. If now’s not a good time, no worries.', $html );
		$this->assertStringNotContainsString( 'more than', $html );
		$this->assertStringContainsString( 'data-nonce="nonce123"', $html );
		$this->assertStringContainsString( 'https://example.test/wp-admin/admin-ajax.php', $html );
		$this->assertStringContainsString( 'button-primary alvsamtw-pix-open', $html );
		$this->assertStringContainsString( 'aria-controls="alvsamtw-pix-modal"', $html );
		$this->assertStringContainsString( 'Send a PIX', $html );
		$this->assertStringContainsString( 'Don’t show again', $html );
		$this->assertStringNotContainsString( 'Prefere PayPal', $html );
		$this->assertStringNotContainsString( 'paypal', strtolower( $html ) );
		$this->assertStringNotContainsString( 'picpay', strtolower( $html ) );
		$this->assertStringNotContainsString( '<a ', $html );
		// The modal is printed once in the footer so it survives banner dismissal.
		$this->assertStringNotContainsString( 'id="alvsamtw-pix-modal"', $html );

		ob_start();
		Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::render_donation_modal();
		$modal_html = ob_get_clean();

		$this->assertStringContainsString( 'https://example.test/wp-content/plugins/add-multiple-product-wc-cart/assets/pix-qr.png', $modal_html );
		$this->assertStringContainsString( 'value="' . Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::PIX_KEY . '"', $modal_html );
		$this->assertStringContainsString( Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::PIX_EMV, $modal_html );
		$this->assertStringContainsString( 'id="alvsamtw-pix-modal"', $modal_html );
		$this->assertStringContainsString( '<h2 id="alvsamtw-pix-modal-title">Send a PIX</h2>', $modal_html );
		$this->assertStringContainsString( 'PIX key', $modal_html );
		$this->assertStringContainsString( 'Copy key', $modal_html );
		$this->assertStringContainsString( 'PIX copy-and-paste code', $modal_html );
		$this->assertStringContainsString( 'Copy PIX code', $modal_html );
		$this->assertStringContainsString( 'aria-label="Close"', $modal_html );
		$this->assertStringNotContainsString( 'paypal', strtolower( $modal_html ) );
		$this->assertStringNotContainsString( 'picpay', strtolower( $modal_html ) );
		$this->assertStringNotContainsString( '<a ', $modal_html );
	}

	public function test_render_notice_zero_orders_uses_neutral_copy_without_number() {
		$state = $this->make_notice_state();
		$this->stub_notice_environment( $state );
		$this->stub_notice_render_dependencies( 0 );

		ob_start();
		Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::render_donation_notice();
		$html = ob_get_clean();

		$this->assertStringContainsString( '<strong class="alvsamtw-highlight">free</strong>', $html );
		$this->assertStringContainsString( 'This', $html );
		$this->assertStringContainsString( 'plugin is here for your store.', $html );
		$this->assertStringContainsString( 'Want to support the creator and maintainer with a coffee on', $html );
		$this->assertStringContainsString( '<strong class="alvsamtw-highlight">PIX</strong>', $html );
		$this->assertStringContainsString( 'No pressure — if now’s not a good time, no worries.', $html );
		$this->assertStringContainsString( 'Send a PIX', $html );
		$this->assertStringNotContainsString( 'already helped', $html );
		$this->assertStringNotContainsString( 'more than', $html );
		$this->assertStringNotContainsString( '0 order', $html );
		$this->assertStringNotContainsString( 'Any amount helps', $html );
		$this->assertStringNotContainsString( 'along the way', $html );
	}

	public function test_render_notice_uses_paypal_for_non_brl_currency_with_exact_order_count() {
		foreach ( array( 'USD', 'EUR' ) as $currency ) {
			$state = $this->make_notice_state( array( 'currency' => $currency ) );
			$this->stub_notice_environment( $state );
			$this->stub_notice_render_dependencies( 12, $currency );

			ob_start();
			Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::render_donation_notice();
			$html = ob_get_clean();

			$this->assertStringContainsString( 'notice notice-info is-dismissible alvsamtw-donation-notice', $html );
			$this->assertStringContainsString( 'alvsamtw-donation-notice--paypal', $html );
			$this->assertStringContainsString( 'id="alvsamtw-donation-notice"', $html );
			$this->assertStringContainsString( '<strong class="alvsamtw-highlight">free</strong>', $html );
			$this->assertStringContainsString( '<strong class="alvsamtw-highlight">12 orders</strong>', $html );
			$this->assertStringContainsString( 'I know this', $html );
			$this->assertStringContainsString( 'plugin has already helped your store — that’s', $html );
			$this->assertStringContainsString( 'along the way.', $html );
			$this->assertStringContainsString( '<strong class="alvsamtw-highlight">PayPal</strong>', $html );
			$this->assertStringContainsString( 'Want to support the creator and maintainer with a coffee via', $html );
			$this->assertStringContainsString( 'Any amount helps. If now’s not a good time, no worries.', $html );
			$this->assertStringContainsString( 'Support with PayPal', $html );
			$this->assertStringContainsString( 'alvsamtw-paypal-button', $html );
			$this->assertStringContainsString( 'Don’t show again', $html );
			$this->assertStringContainsString( 'data-dismiss-error-label="Could not dismiss this notice right now. Please try again."', $html );
			$this->assertStringContainsString( 'data-nonce="nonce123"', $html );
			$this->assertStringContainsString( 'https://example.test/wp-admin/admin-ajax.php', $html );
			$this->assertStringContainsString( 'href="' . Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::PAYPAL_URL . '"', $html );
			$this->assertStringContainsString( 'target="_blank"', $html );
			$this->assertStringContainsString( 'rel="noopener noreferrer"', $html );
			$this->assertStringNotContainsString( 'pix', strtolower( $html ) );
			$this->assertStringNotContainsString( 'Send a PIX', $html );
			$this->assertStringNotContainsString( 'Copy key', $html );
			$this->assertStringNotContainsString( 'more than', $html );
			$this->assertStringNotContainsString( 'picpay', strtolower( $html ) );
		}
	}

	public function test_render_paypal_zero_orders_uses_neutral_copy_without_number() {
		$state = $this->make_notice_state( array( 'currency' => 'USD' ) );
		$this->stub_notice_environment( $state );
		$this->stub_notice_render_dependencies( 0, 'USD' );

		ob_start();
		Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::render_donation_notice();
		$html = ob_get_clean();

		$this->assertStringContainsString( '<strong class="alvsamtw-highlight">free</strong>', $html );
		$this->assertStringContainsString( 'plugin is here for your store.', $html );
		$this->assertStringContainsString( 'Want to support the creator and maintainer with a coffee via', $html );
		$this->assertStringContainsString( '<strong class="alvsamtw-highlight">PayPal</strong>', $html );
		$this->assertStringContainsString( 'No pressure — if now’s not a good time, no worries.', $html );
		$this->assertStringContainsString( 'Support with PayPal', $html );
		$this->assertStringContainsString( 'Don’t show again', $html );
		$this->assertStringNotContainsString( 'already helped', $html );
		$this->assertStringNotContainsString( 'more than', $html );
		$this->assertStringNotContainsString( 'Any amount helps', $html );
		$this->assertStringNotContainsString( 'along the way', $html );
		$this->assertStringNotContainsString( 'pix', strtolower( $html ) );
	}

	public function test_currency_detection_reads_woocommerce_option_directly() {
		Functions\expect( 'get_woocommerce_currency' )->never();

		$currency = 'BRL';
		Functions\when( 'get_option' )->alias(
			function ( $name, $default = false ) use ( &$currency ) {
				return 'woocommerce_currency' === $name ? $currency : $default;
			}
		);

		$this->assertTrue( Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::is_brazilian_store() );
		$this->assertTrue( Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::uses_pix_donation() );

		$currency = ' brl ';
		$this->assertTrue( Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::is_brazilian_store() );

		foreach ( array( 'USD', 'EUR', '', 'UNKNOWN' ) as $non_brl ) {
			$currency = $non_brl;
			$this->assertFalse( Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::is_brazilian_store(), $non_brl . ' must use PayPal.' );
			$this->assertFalse( Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::uses_pix_donation() );
		}
	}

	public function test_render_notice_does_nothing_for_unauthorized_or_dismissed_user() {
		$state = $this->make_notice_state( array( 'caps' => array( 'edit_posts' ) ) );
		$this->stub_notice_environment( $state );

		ob_start();
		Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::render_donation_notice();
		$this->assertSame( '', ob_get_clean() );

		$state->caps      = array( 'manage_woocommerce' );
		$state->dismissed = true;

		ob_start();
		Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::render_donation_notice();
		$this->assertSame( '', ob_get_clean() );
	}

	public function test_enqueue_assets_only_loads_local_assets_when_notice_is_visible() {
		$state = $this->make_notice_state();
		$this->stub_notice_environment( $state );
		Functions\when( 'plugins_url' )->alias(
			function ( $path = '', $plugin = '' ) {
				return 'https://example.test/wp-content/plugins/add-multiple-product-wc-cart/' . ltrim( $path, '/' );
			}
		);

		$styles = array();
		$scripts = array();
		Functions\when( 'wp_enqueue_style' )->alias(
			function ( $handle, $src = '', $deps = array(), $version = false ) use ( &$styles ) {
				$styles[ $handle ] = array( $src, $deps, $version );
			}
		);
		Functions\when( 'wp_enqueue_script' )->alias(
			function ( $handle, $src = '', $deps = array(), $version = false, $in_footer = false ) use ( &$scripts ) {
				$scripts[ $handle ] = array( $src, $deps, $version, $in_footer );
			}
		);

		Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::enqueue_assets();

		$this->assertSame( 'https://example.test/wp-content/plugins/add-multiple-product-wc-cart/assets/admin.css', $styles['alvsamtw-admin'][0] );
		$this->assertSame( '1.2.4', $styles['alvsamtw-admin'][2] );
		$this->assertSame( 'https://example.test/wp-content/plugins/add-multiple-product-wc-cart/assets/admin.js', $scripts['alvsamtw-admin'][0] );
		$this->assertSame( '1.2.4', $scripts['alvsamtw-admin'][2] );
		$this->assertTrue( $scripts['alvsamtw-admin'][3] );

		$styles  = array();
		$scripts = array();
		$state->dismissed = true;
		Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::enqueue_assets();

		$this->assertSame( array(), $styles );
		$this->assertSame( array(), $scripts );
	}

	public function test_plugin_action_links_add_pix_modal_trigger_for_brl_and_preserve_other_links() {
		$state = $this->make_notice_state( array( 'dismissed' => true ) );
		$this->stub_notice_environment( $state );
		Functions\when( 'esc_url' )->returnArg();
		Functions\when( 'esc_html__' )->returnArg();

		$this->assertFalse( Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::should_show_donation_notice() );

		$original = array( 'deactivate' => '<a href="#">Deactivate</a>' );
		$links    = Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::filter_plugin_action_links( $original );

		$this->assertCount( 2, $links );
		$first = $links[0];
		$this->assertStringContainsString( 'href="#alvsamtw-pix-modal"', $first );
		$this->assertStringContainsString( 'class="alvsamtw-plugin-action-donate alvsamtw-pix-open"', $first );
		$this->assertStringContainsString( 'aria-haspopup="dialog"', $first );
		$this->assertStringContainsString( 'aria-controls="alvsamtw-pix-modal"', $first );
		$this->assertStringContainsString( '>Donate</a>', $first );
		$this->assertStringNotContainsString( 'target="_blank"', $first );
		$this->assertStringNotContainsString( 'paypal.com', $first );
		$this->assertSame( '<a href="#">Deactivate</a>', $links['deactivate'] );
	}

	public function test_plugin_action_links_use_direct_paypal_url_for_non_brl() {
		foreach ( array( 'USD', 'EUR' ) as $currency ) {
			$this->stub_notice_environment( $this->make_notice_state( array( 'currency' => $currency ) ) );
			Functions\when( 'esc_url' )->returnArg();
			Functions\when( 'esc_html__' )->returnArg();

			$links = Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::filter_plugin_action_links( array( 'deactivate' => '<a href="#">Deactivate</a>' ) );
			$first = $links[0];

			$this->assertStringContainsString( 'href="' . Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::PAYPAL_URL . '"', $first );
			$this->assertStringContainsString( 'class="alvsamtw-plugin-action-donate alvsamtw-plugin-action-donate--paypal"', $first );
			$this->assertStringContainsString( 'target="_blank"', $first );
			$this->assertStringContainsString( 'rel="noopener noreferrer"', $first );
			$this->assertStringContainsString( '>Donate</a>', $first );
			$this->assertStringNotContainsString( 'alvsamtw-pix-open', $first );
			$this->assertStringNotContainsString( '#alvsamtw-pix-modal', $first );
		}
	}

	public function test_plugin_action_links_hidden_for_users_without_store_capability() {
		$state = $this->make_notice_state( array( 'caps' => array( 'edit_posts' ) ) );
		$this->stub_notice_environment( $state );
		Functions\when( 'esc_url' )->returnArg();
		Functions\when( 'esc_html__' )->returnArg();

		$original = array( 'deactivate' => '<a href="#">Deactivate</a>' );
		$links    = Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::filter_plugin_action_links( $original );

		$this->assertSame( $original, $links );
		$this->assertStringNotContainsString( 'Donate', implode( '', $links ) );
	}

	public function test_without_woocommerce_there_is_no_banner_modal_assets_or_donate_link() {
		$state = $this->make_notice_state( array( 'woocommerce_active' => false ) );
		$this->stub_notice_environment( $state );
		Functions\when( 'esc_url' )->returnArg();
		Functions\when( 'esc_html__' )->returnArg();
		Functions\when( 'plugins_url' )->returnArg();

		$styles  = array();
		$scripts = array();
		Functions\when( 'wp_enqueue_style' )->alias( function ( $handle ) use ( &$styles ) { $styles[] = $handle; } );
		Functions\when( 'wp_enqueue_script' )->alias( function ( $handle ) use ( &$scripts ) { $scripts[] = $handle; } );

		$this->assertFalse( Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::is_woocommerce_active() );
		$this->assertFalse( Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::should_show_donation_notice() );
		$this->assertFalse( Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::should_show_plugin_action_modal() );

		Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::enqueue_assets();
		$this->assertSame( array(), $styles );
		$this->assertSame( array(), $scripts );

		ob_start();
		Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::render_donation_notice();
		$this->assertSame( '', ob_get_clean() );

		ob_start();
		Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::render_donation_modal();
		$this->assertSame( '', ob_get_clean() );

		$original = array( 'deactivate' => '<a href="#">Deactivate</a>' );
		$this->assertSame( $original, Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::filter_plugin_action_links( $original ) );
	}

	public function test_plugin_action_modal_loads_on_plugins_screen_for_brl_even_when_banner_is_dismissed() {
		$state = $this->make_notice_state(
			array(
				'screen_id'   => 'plugins',
				'screen_base' => 'plugins',
				'dismissed'   => true,
				'orders_total' => 0,
			)
		);
		$this->stub_notice_environment( $state );
		$this->stub_notice_render_dependencies( 0, 'BRL' );

		$styles  = array();
		$scripts = array();
		Functions\when( 'wp_enqueue_style' )->alias(
			function ( $handle, $src = '', $deps = array(), $version = false ) use ( &$styles ) {
				$styles[ $handle ] = array( $src, $deps, $version );
			}
		);
		Functions\when( 'wp_enqueue_script' )->alias(
			function ( $handle, $src = '', $deps = array(), $version = false, $in_footer = false ) use ( &$scripts ) {
				$scripts[ $handle ] = array( $src, $deps, $version, $in_footer );
			}
		);

		$this->assertTrue( Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::should_show_plugin_action_modal() );
		Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::enqueue_assets();

		$this->assertArrayHasKey( 'alvsamtw-admin', $styles );
		$this->assertArrayHasKey( 'alvsamtw-admin', $scripts );

		ob_start();
		Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::render_donation_notice();
		$this->assertSame( '', ob_get_clean() );

		ob_start();
		Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::render_donation_modal();
		$html = ob_get_clean();

		$this->assertStringContainsString( 'id="alvsamtw-pix-modal"', $html );
		$this->assertStringContainsString( 'Send a PIX', $html );
		$this->assertStringContainsString( Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::PIX_KEY, $html );
		$this->assertStringContainsString( Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::PIX_EMV, $html );
		$this->assertStringContainsString( 'alvsamtw-pix-qr', $html );
		$this->assertStringNotContainsString( 'paypal', strtolower( $html ) );
	}

	public function test_plugin_action_modal_is_not_loaded_for_non_brl_or_outside_plugins_screen() {
		$this->stub_notice_environment( $this->make_notice_state( array( 'dismissed' => true, 'currency' => 'USD' ) ) );

		$styles  = array();
		$scripts = array();
		Functions\when( 'wp_enqueue_style' )->alias(
			function ( $handle ) use ( &$styles ) {
				$styles[] = $handle;
			}
		);
		Functions\when( 'wp_enqueue_script' )->alias(
			function ( $handle ) use ( &$scripts ) {
				$scripts[] = $handle;
			}
		);

		$this->assertFalse( Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::should_show_plugin_action_modal() );
		Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::enqueue_assets();
		$this->assertSame( array(), $styles );
		$this->assertSame( array(), $scripts );

		ob_start();
		Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::render_donation_modal();
		$this->assertSame( '', ob_get_clean() );

		// BRL on another screen does not need the action modal when the banner is dismissed.
		$this->stub_notice_environment( $this->make_notice_state( array( 'dismissed' => true, 'currency' => 'BRL' ) ) );
		$this->assertFalse( Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::should_show_plugin_action_modal() );
		ob_start();
		Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::render_donation_modal();
		$this->assertSame( '', ob_get_clean() );
	}

	public function test_init_hooks_plugin_action_links_with_dynamic_plugin_basename() {
		$hooks = array();
		Functions\when( 'apply_filters' )->alias( function ( $hook, $value = null ) { return 'alvsamtw_woocommerce_active' === $hook ? true : $value; } );
		Functions\when( 'plugin_basename' )->alias(
			function ( $file ) {
				return 'add-multiple-products-to-cart-via-url-for-woocommerce/' . basename( $file );
			}
		);
		Functions\when( 'add_action' )->alias(
			function ( $hook ) use ( &$hooks ) {
				$hooks[] = $hook;
				return true;
			}
		);

		Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::init();

		$this->assertContains(
			'plugin_action_links_add-multiple-products-to-cart-via-url-for-woocommerce/add-multiple-product-wc-cart.php',
			$hooks
		);
	}

	public function test_init_skips_admin_hooks_without_woocommerce() {
		$hooks = array();
		Functions\when( 'apply_filters' )->alias( function ( $hook, $value = null ) { return 'alvsamtw_woocommerce_active' === $hook ? false : $value; } );
		Functions\when( 'add_action' )->alias(
			function ( $hook ) use ( &$hooks ) {
				$hooks[] = $hook;
				return true;
			}
		);

		Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::init();

		$this->assertSame( array(), $hooks );
	}

	public function test_ajax_dismiss_saves_permanent_user_meta_for_authorized_user() {
		Functions\when( 'check_ajax_referer' )->alias(
			function ( $action, $query_arg = false, $stop = true ) {
				return 'alvsamtw_dismiss_donation_notice' === $action && 'nonce' === $query_arg && false === $stop;
			}
		);
		Functions\when( 'current_user_can' )->alias(
			function ( $capability ) {
				return 'manage_woocommerce' === $capability;
			}
		);
		Functions\when( 'get_current_user_id' )->justReturn( 42 );

		$updated = array();
		Functions\when( 'update_user_meta' )->alias(
			function ( $user_id, $key, $value ) use ( &$updated ) {
				$updated[] = array( $user_id, $key, $value );
				return true;
			}
		);
		$success = null;
		Functions\when( 'wp_send_json_success' )->alias(
			function ( $data = null ) use ( &$success ) {
				$success = $data;
			}
		);
		Functions\when( 'wp_send_json_error' )->alias(
			function () {
				throw new RuntimeException( 'Unexpected error response.' );
			}
		);

		Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::ajax_dismiss_donation_notice();

		$this->assertSame( array( array( 42, 'alvsamtw_donation_notice_dismissed', 1 ) ), $updated );
		$this->assertSame( array( 'dismissed' => true ), $success );
	}

	public function test_ajax_dismiss_rejects_invalid_nonce_with_english_message() {
		Functions\when( 'check_ajax_referer' )->justReturn( false );
		Functions\when( '__' )->returnArg();

		$error = null;
		Functions\when( 'wp_send_json_error' )->alias(
			function ( $data = null, $status = null ) use ( &$error ) {
				$error = array( $data, $status );
			}
		);
		Functions\when( 'update_user_meta' )->alias(
			function () {
				throw new RuntimeException( 'User meta must not be updated without a valid nonce.' );
			}
		);
		Functions\when( 'wp_send_json_success' )->alias(
			function () {
				throw new RuntimeException( 'Unexpected success response.' );
			}
		);

		Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::ajax_dismiss_donation_notice();

		$this->assertSame( 403, $error[1] );
		$this->assertSame( 'Session expired. Reload the page and try again.', $error[0]['message'] );
	}

	public function test_ajax_dismiss_rejects_user_without_store_capability_with_english_message() {
		Functions\when( 'check_ajax_referer' )->justReturn( true );
		Functions\when( 'current_user_can' )->justReturn( false );
		Functions\when( '__' )->returnArg();

		$error = null;
		Functions\when( 'wp_send_json_error' )->alias(
			function ( $data = null, $status = null ) use ( &$error ) {
				$error = array( $data, $status );
			}
		);
		Functions\when( 'update_user_meta' )->alias(
			function () {
				throw new RuntimeException( 'User meta must not be updated without permission.' );
			}
		);
		Functions\when( 'wp_send_json_success' )->alias(
			function () {
				throw new RuntimeException( 'Unexpected success response.' );
			}
		);

		Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::ajax_dismiss_donation_notice();

		$this->assertSame( 403, $error[1] );
		$this->assertSame( 'You do not have permission to dismiss this notice.', $error[0]['message'] );
	}

	public function test_language_files_are_english_sourced_with_pt_br_translations_and_compiled_mo() {
		$dir   = dirname( __DIR__ ) . '/trunk/languages';
		$files = glob( $dir . '/*.po' );
		$this->assertCount( 9, $files );

		$english_msgids = array(
			'Donate',
			'free',
			'%s order',
			'I know this %1$s plugin has already helped your store — that’s %2$s along the way.',
			'Want to support the creator and maintainer with a coffee on %s?',
			'Want to support the creator and maintainer with a coffee via %s?',
			'Any amount helps. If now’s not a good time, no worries.',
			'This %s plugin is here for your store.',
			'No pressure — if now’s not a good time, no worries.',
			'PayPal',
			'Support with PayPal',
			'Don’t show again',
			'Could not dismiss this notice right now. Please try again.',
			'Send a PIX',
			'Close',
			'Scan the QR code or use the PIX key or copy-and-paste code in your banking app. Any amount is welcome.',
			'PIX QR code for donation',
			'PIX key',
			'Copy key',
			'PIX copy-and-paste code',
			'Copy PIX code',
			'Session expired. Reload the page and try again.',
			'You do not have permission to dismiss this notice.',
			'User not identified.',
			'Copied!',
			'Could not copy. Select the text and copy it manually.',
			'PIX',
		);
		$old_portuguese_msgids = array(
			'mais de %s pedido',
			'gratuito',
			'Mandar um PIX',
			'Não mostrar novamente',
			'Fechar',
			'Sessão expirada. Recarregue a página e tente novamente.',
			'Copiado!',
		);

		$pot = file_get_contents( $dir . '/add-multiple-product-wc-cart.pot' );
		foreach ( $english_msgids as $msgid ) {
			$this->assertStringContainsString( 'msgid "' . $msgid . '"', $pot, 'POT should include English msgid: ' . $msgid );
		}
		$this->assertStringContainsString( 'msgid_plural "%s orders"', $pot );
		foreach ( $old_portuguese_msgids as $msgid ) {
			$this->assertStringNotContainsString( 'msgid "' . $msgid . '"', $pot, 'POT must not use Portuguese as source msgid: ' . $msgid );
		}
		foreach ( array( 'Prefere PayPal? Doe por lá', 'Também é possível doar pelo' ) as $removed_msgid ) {
			$this->assertStringNotContainsString( 'msgid "' . $removed_msgid . '"', $pot );
		}

		$donate_translations = array(
			'de_DE' => 'Spenden',
			'es_AR' => 'Donar',
			'es_CL' => 'Donar',
			'es_CO' => 'Donar',
			'es_ES' => 'Donar',
			'es_UY' => 'Donar',
			'fr_FR' => 'Faire un don',
			'pt_BR' => 'Doar',
			'pt_PT' => 'Doar',
		);

		foreach ( $files as $file ) {
			$content = file_get_contents( $file );
			$name    = basename( $file );
			$locale  = preg_replace( '/^add-multiple-product-wc-cart-(.+)\.po$/', '$1', $name );

			foreach ( $english_msgids as $msgid ) {
				if ( '%s order' === $msgid ) {
					continue; // Plural entry is checked below with its msgid_plural/msgstr[] lines.
				}
				$pattern = '/msgid "' . preg_quote( $msgid, '/' ) . '"\nmsgstr "([^"]+)"/u';
				$this->assertMatchesRegularExpression( $pattern, $content, $name . ' should translate non-empty: ' . $msgid );
			}
			$this->assertMatchesRegularExpression(
				'/msgid "%s order"\nmsgid_plural "%s orders"\nmsgstr\[0\] "[^"]+"\nmsgstr\[1\] "[^"]+"/u',
				$content,
				$name . ' should translate exact order count plural.'
			);
			$this->assertMatchesRegularExpression(
				'/msgid "Donate"\nmsgstr "' . preg_quote( $donate_translations[ $locale ], '/' ) . '"/u',
				$content,
				$name . ' should translate Donate.'
			);
			foreach ( $old_portuguese_msgids as $msgid ) {
				$this->assertStringNotContainsString( 'msgid "' . $msgid . '"', $content, $name . ' must not use Portuguese source.' );
			}

			$mo = $dir . '/' . preg_replace( '/\.po$/', '.mo', $name );
			$this->assertFileExists( $mo );
			$this->assertGreaterThan( 20, filesize( $mo ) );
			$this->assertSame( "\xde\x12\x04\x95", substr( file_get_contents( $mo ), 0, 4 ), $name . ' should be a compiled little-endian .mo file.' );
		}

		$pt_br = file_get_contents( $dir . '/add-multiple-product-wc-cart-pt_BR.po' );
		$pt_expected = array(
			'Donate' => 'Doar',
			'free' => 'gratuito',
			'Support with PayPal' => 'Apoiar com PayPal',
			'Don’t show again' => 'Não mostrar novamente',
			'Send a PIX' => 'Mandar um PIX',
			'Close' => 'Fechar',
			'Scan the QR code or use the PIX key or copy-and-paste code in your banking app. Any amount is welcome.' => 'Escaneie o QR Code ou use a chave PIX ou o código copia e cola no app do seu banco. Qualquer valor é bem-vindo.',
			'PIX QR code for donation' => 'QR Code PIX para doação',
			'PIX key' => 'Chave PIX',
			'Copy key' => 'Copiar chave',
			'PIX copy-and-paste code' => 'PIX copia e cola',
			'Copy PIX code' => 'Copiar código PIX',
			'Session expired. Reload the page and try again.' => 'Sessão expirada. Recarregue a página e tente novamente.',
			'You do not have permission to dismiss this notice.' => 'Você não tem permissão para fechar este aviso.',
			'User not identified.' => 'Usuário não identificado.',
			'Copied!' => 'Copiado!',
			'Could not copy. Select the text and copy it manually.' => 'Não foi possível copiar. Selecione o texto e copie manualmente.',
			'Could not dismiss this notice right now. Please try again.' => 'Não foi possível fechar o aviso agora. Tente novamente.',
			'This %s plugin is here for your store.' => 'Este plugin %s está aqui pra sua loja.',
			'Want to support the creator and maintainer with a coffee on %s?' => 'Que tal dar uma força pro criador e mantenedor com um cafezinho no %s?',
			'Want to support the creator and maintainer with a coffee via %s?' => 'Que tal dar uma força pro criador e mantenedor com um cafezinho via %s?',
			'I know this %1$s plugin has already helped your store — that’s %2$s along the way.' => 'Eu sei que esse plugin %1$s já ajudou sua loja — foram %2$s com ele no caminho.',
			'Any amount helps. If now’s not a good time, no worries.' => 'Qualquer valor já ajuda. Se agora não rolar, de boa.',
			'No pressure — if now’s not a good time, no worries.' => 'Sem pressão — se agora não rolar, de boa.',
		);
		foreach ( $pt_expected as $msgid => $msgstr ) {
			$this->assertStringContainsString( 'msgid "' . $msgid . '"' . "\n" . 'msgstr "' . $msgstr . '"', $pt_br );
		}
		$this->assertStringContainsString( "msgid \"%s order\"\nmsgid_plural \"%s orders\"\nmsgstr[0] \"%s pedido\"\nmsgstr[1] \"%s pedidos\"", $pt_br );
	}

	public function test_php_sources_use_english_ui_strings() {
		$source = file_get_contents( dirname( __DIR__ ) . '/trunk/includes/class-alvsamtw-add-multiple-to-wc-cart-admin.php' );
		foreach ( array( 'Mandar um PIX', 'Não mostrar novamente', 'Sessão expirada', 'Copiado!', 'mais de %s pedido', 'gratuito', 'Eu sei que esse plugin' ) as $portuguese ) {
			$this->assertStringNotContainsString( $portuguese, $source, 'PHP source must use English msgids, found: ' . $portuguese );
		}
		foreach ( array( 'Send a PIX', 'Don’t show again', 'Session expired. Reload the page and try again.', 'Copied!', '%s order', 'free', 'Donate' ) as $english ) {
			$this->assertStringContainsString( $english, $source, 'PHP source should contain English msgid: ' . $english );
		}
	}

	public function test_headers_and_readmes_declare_tested_runtime_versions() {
		$root = dirname( __DIR__ );
		foreach ( array(
			$root . '/trunk/add-multiple-product-wc-cart.php',
			$root . '/trunk/README.md',
			$root . '/trunk/readme.txt',
		) as $file ) {
			$content = file_get_contents( $file );
			$this->assertStringContainsString( 'Tested up to', $content, basename( $file ) . ' must declare the tested WordPress version.' );
			$this->assertStringContainsString( 'WC tested up to', $content, basename( $file ) . ' must declare the tested WooCommerce version.' );
			$this->assertStringContainsString( '7.2', $content, basename( $file ) . ' must mention WordPress 7.2.' );
			$this->assertStringContainsString( '11.4.1', $content, basename( $file ) . ' must mention WooCommerce 11.4.1.' );
			$this->assertStringNotContainsString( 'No live WordPress/WooCommerce runtime smoke test', $content, basename( $file ) . ' must not claim there was no live smoke test.' );
			$this->assertStringNotContainsString( 'describe requirements only', $content, basename( $file ) . ' must not claim headers describe requirements only.' );
		}
		$readme_md = file_get_contents( $root . '/README.md' );
		$this->assertStringContainsString( 'Tested with WordPress 7.2 and WooCommerce 11.4.1', $readme_md );
		$this->assertStringNotContainsString( 'No live WordPress/WooCommerce runtime smoke test', $readme_md );
		$this->assertStringNotContainsString( 'declare requirements only', $readme_md );
		$main = file_get_contents( $root . '/trunk/add-multiple-product-wc-cart.php' );
		$this->assertStringContainsString( 'Version: 1.2.4', $main );
		$this->assertStringContainsString( "define( 'ALVSAMTW_ADD_MULTIPLE_TO_WC_CART_URL_VERSION', '1.2.4' );", $main );
	}

	public function test_confirmed_pix_key_and_emv_are_configured() {
		$this->assertSame( '109de554-ca67-41d7-b046-59697fd801fe', Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::PIX_KEY );
		$this->assertSame(
			'00020126580014br.gov.bcb.pix0136109de554-ca67-41d7-b046-59697fd801fe5204000053039865802BR5918Alvaro Vasconcelos6009SAO PAULO62070503***630485CF',
			Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::PIX_EMV
		);
		$this->assertFileExists( dirname( __DIR__ ) . '/trunk/assets/pix-qr.png' );
		$this->assertFileExists( dirname( __DIR__ ) . '/trunk/assets/admin.css' );
		$this->assertFileExists( dirname( __DIR__ ) . '/trunk/assets/admin.js' );
	}
}
