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
		return (object) array_merge(
			array(
				'is_admin'    => true,
				'ajax'        => false,
				'network'     => false,
				'caps'        => array( 'manage_woocommerce' ),
				'screen_id'   => 'dashboard',
				'screen_base' => 'dashboard',
				'wc_screens'  => array( 'woocommerce_page_wc-settings', 'edit-product', 'toplevel_page_woocommerce' ),
				'user_id'     => 42,
				'dismissed'   => false,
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
		Functions\when( 'wc_get_screen_ids' )->alias(
			function () use ( $state ) {
				return $state->wc_screens;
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
			function ( $hook, $value = null ) {
				return $value;
			}
		);
	}

	private function stub_notice_render_dependencies( $total_orders, $currency = 'BRL' ) {
		$options = array( 'alvsamtw_installed_at' => 1700000000 );

		Functions\when( 'get_option' )->alias(
			function ( $name, $default = false ) use ( $options ) {
				return array_key_exists( $name, $options ) ? $options[ $name ] : $default;
			}
		);
		Functions\when( 'get_woocommerce_currency' )->justReturn( $currency );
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

	public function test_allowed_admin_screens_cover_dashboard_plugins_and_woocommerce_only() {
		$state = $this->make_notice_state();
		$this->stub_notice_environment( $state );

		$this->assertTrue( Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::is_allowed_admin_screen() ); // Dashboard.

		$state->screen_id   = 'plugins';
		$state->screen_base = 'plugins';
		$this->assertTrue( Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::is_allowed_admin_screen() );

		$state->screen_id   = 'plugin-install';
		$state->screen_base = 'plugin-install';
		$this->assertTrue( Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::is_allowed_admin_screen() );

		$state->screen_id   = 'woocommerce_page_wc-settings';
		$state->screen_base = 'woocommerce_page_wc-settings';
		$this->assertTrue( Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::is_allowed_admin_screen() );

		$state->screen_id   = 'edit-product';
		$state->screen_base = 'edit-product';
		$this->assertTrue( Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::is_allowed_admin_screen() );

		$state->screen_id   = 'toplevel_page_woocommerce';
		$state->screen_base = 'toplevel_page_woocommerce';
		$this->assertTrue( Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::is_allowed_admin_screen() );

		$state->screen_id   = 'edit-post';
		$state->screen_base = 'edit';
		$this->assertFalse( Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::is_allowed_admin_screen() );
	}

	public function test_notice_conditions_require_admin_capability_allowed_screen_and_not_dismissed() {
		$state = $this->make_notice_state();
		$this->stub_notice_environment( $state );
		$this->assertTrue( Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::should_show_donation_notice() );

		$state->caps = array( 'manage_options' );
		$this->assertTrue( Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::should_show_donation_notice() );

		$state->caps = array( 'edit_posts' );
		$this->assertFalse( Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::should_show_donation_notice() );

		$state->caps               = array( 'manage_woocommerce' );
		$state->screen_id          = 'edit-post';
		$state->screen_base        = 'edit';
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

	public function test_render_notice_contains_pix_details_and_order_count() {
		$state = $this->make_notice_state();
		$this->stub_notice_environment( $state );
		$this->stub_notice_render_dependencies( 12 );

		ob_start();
		Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::render_donation_notice();
		$html = ob_get_clean();

		$this->assertStringContainsString( 'notice notice-info is-dismissible alvsamtw-donation-notice', $html );
		$this->assertStringContainsString( 'id="alvsamtw-donation-notice"', $html );
		$this->assertStringContainsString( '<strong class="alvsamtw-highlight">gratuito</strong>', $html );
		$this->assertStringContainsString( '<strong class="alvsamtw-highlight">mais de 12 pedidos</strong>', $html );
		$this->assertStringContainsString( 'Eu sei que esse plugin', $html );
		$this->assertStringContainsString( 'já ajudou sua loja — foram', $html );
		$this->assertStringContainsString( 'com ele no caminho.', $html );
		$this->assertStringContainsString( '<strong class="alvsamtw-highlight">PIX</strong>', $html );
		$this->assertStringContainsString( 'Que tal dar uma força pro criador e mantenedor com um cafezinho no', $html );
		$this->assertStringContainsString( 'Qualquer valor já ajuda. Se agora não rolar, de boa.', $html );
		$this->assertStringNotContainsString( '100% gratuito', $html );
		$this->assertStringNotContainsString( 'Esse plugin é', $html );
		$this->assertStringNotContainsString( 'existe pra facilitar o dia a dia da sua loja', $html );
		$this->assertStringNotContainsString( 'Sem pressão — se agora não rolar, de boa.', $html );
		$this->assertStringContainsString( 'data-nonce="nonce123"', $html );
		$this->assertStringContainsString( 'https://example.test/wp-admin/admin-ajax.php', $html );
		$this->assertStringContainsString( 'button-primary alvsamtw-pix-open', $html );
		$this->assertStringContainsString( 'aria-controls="alvsamtw-pix-modal"', $html );
		$this->assertStringContainsString( 'Mandar um PIX', $html );
		$this->assertStringContainsString( 'Não mostrar novamente', $html );
		$this->assertStringNotContainsString( 'Apoiar com PIX', $html );
		$this->assertStringNotContainsString( 'Doar via PIX', $html );
		$this->assertStringNotContainsString( 'Prefere PayPal', $html );
		$this->assertStringNotContainsString( 'paypal', strtolower( $html ) );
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
		$this->assertStringContainsString( '<h2 id="alvsamtw-pix-modal-title">Mandar um PIX</h2>', $modal_html );
		$this->assertStringNotContainsString( 'Também é possível doar pelo', $modal_html );
		$this->assertStringNotContainsString( 'alvsamtw-modal-secondary', $modal_html );
		$this->assertStringNotContainsString( 'paypal', strtolower( $modal_html ) );
		$this->assertStringNotContainsString( '<a ', $modal_html );
	}

	public function test_render_notice_omits_number_when_count_is_zero() {
		$state = $this->make_notice_state();
		$this->stub_notice_environment( $state );
		$this->stub_notice_render_dependencies( 0 );

		ob_start();
		Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::render_donation_notice();
		$html = ob_get_clean();

		$this->assertStringContainsString( '<strong class="alvsamtw-highlight">gratuito</strong>', $html );
		$this->assertStringContainsString( 'Eu sei que esse plugin', $html );
		$this->assertStringContainsString( 'já ajudou sua loja.', $html );
		$this->assertStringContainsString( 'Que tal dar uma força pro criador e mantenedor com um cafezinho no', $html );
		$this->assertStringContainsString( '<strong class="alvsamtw-highlight">PIX</strong>', $html );
		$this->assertStringContainsString( 'Sem pressão — se agora não rolar, de boa.', $html );
		$this->assertStringContainsString( 'Mandar um PIX', $html );
		$this->assertStringNotContainsString( '100% gratuito', $html );
		$this->assertStringNotContainsString( 'mais de 0', $html );
		$this->assertStringNotContainsString( 'com ele no caminho', $html );
		$this->assertStringNotContainsString( 'Qualquer valor já ajuda', $html );
		$this->assertStringNotContainsString( 'mais de 0 pedidos', $html );
	}

	public function test_render_notice_uses_paypal_for_non_brl_currency_with_order_count() {
		foreach ( array( 'USD', 'EUR' ) as $currency ) {
			$state = $this->make_notice_state();
			$this->stub_notice_environment( $state );
			$this->stub_notice_render_dependencies( 12, $currency );

			ob_start();
			Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::render_donation_notice();
			$html = ob_get_clean();

			$this->assertStringContainsString( 'notice notice-info is-dismissible alvsamtw-donation-notice', $html );
			$this->assertStringContainsString( 'alvsamtw-donation-notice--paypal', $html );
			$this->assertStringContainsString( 'id="alvsamtw-donation-notice"', $html );
			$this->assertStringContainsString( '<strong class="alvsamtw-highlight">free</strong>', $html );
			$this->assertStringContainsString( '<strong class="alvsamtw-highlight">more than 12 orders</strong>', $html );
			$this->assertStringContainsString( 'I know this', $html );
			$this->assertStringContainsString( 'has already helped your store — that’s', $html );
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
			$this->assertStringNotContainsString( 'Mandar um PIX', $html );
			$this->assertStringNotContainsString( 'Copiar chave', $html );
			$this->assertStringNotContainsString( 'Não mostrar novamente', $html );
			$this->assertStringNotContainsString( 'No pressure', $html );
		}
	}

	public function test_render_notice_uses_paypal_without_number_when_count_is_zero() {
		$state = $this->make_notice_state();
		$this->stub_notice_environment( $state );
		$this->stub_notice_render_dependencies( 0, 'USD' );

		ob_start();
		Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::render_donation_notice();
		$html = ob_get_clean();

		$this->assertStringContainsString( '<strong class="alvsamtw-highlight">free</strong>', $html );
		$this->assertStringContainsString( 'I know this', $html );
		$this->assertStringContainsString( 'has already helped your store.', $html );
		$this->assertStringContainsString( 'Want to support the creator and maintainer with a coffee via', $html );
		$this->assertStringContainsString( '<strong class="alvsamtw-highlight">PayPal</strong>', $html );
		$this->assertStringContainsString( 'No pressure — if now’s not a good time, no worries.', $html );
		$this->assertStringContainsString( 'Support with PayPal', $html );
		$this->assertStringContainsString( 'Don’t show again', $html );
		$this->assertStringNotContainsString( 'more than', $html );
		$this->assertStringNotContainsString( 'Any amount helps', $html );
		$this->assertStringNotContainsString( 'along the way', $html );
		$this->assertStringNotContainsString( 'pix', strtolower( $html ) );
	}

	public function test_currency_detection_depends_only_on_woocommerce_store_currency() {
		Functions\when( 'get_woocommerce_currency' )->justReturn( 'BRL' );
		$this->assertTrue( Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::is_brazilian_store() );
		$this->assertTrue( Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::uses_pix_donation() );

		Functions\when( 'get_woocommerce_currency' )->justReturn( 'USD' );
		$this->assertFalse( Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::is_brazilian_store() );
		$this->assertFalse( Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::uses_pix_donation() );

		Functions\when( 'get_woocommerce_currency' )->justReturn( 'EUR' );
		$this->assertFalse( Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::is_brazilian_store() );

		// Empty/unknown currency falls back to the WooCommerce option; still empty means PayPal.
		Functions\when( 'get_woocommerce_currency' )->justReturn( '' );
		Functions\when( 'get_option' )->justReturn( 'BRL' );
		$this->assertTrue( Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::is_brazilian_store() );

		Functions\when( 'get_option' )->justReturn( '' );
		$this->assertFalse( Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::uses_pix_donation() );

		Functions\when( 'get_option' )->justReturn( 'USD' );
		$this->assertFalse( Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::uses_pix_donation() );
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
		Functions\when( 'get_woocommerce_currency' )->justReturn( 'BRL' );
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
		Functions\when( 'get_woocommerce_currency' )->justReturn( 'BRL' );
		Functions\when( 'esc_url' )->returnArg();
		Functions\when( 'esc_html__' )->alias(
			function ( $text, $domain = '' ) {
				return 'Donate' === $text ? 'Doar' : $text;
			}
		);

		$this->assertFalse( Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::should_show_donation_notice() );

		$original = array( 'deactivate' => '<a href="#">Desativar</a>' );
		$links    = Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::filter_plugin_action_links( $original );

		$this->assertCount( 2, $links );
		$first = $links[0];
		$this->assertStringContainsString( 'href="#alvsamtw-pix-modal"', $first );
		$this->assertStringContainsString( 'class="alvsamtw-plugin-action-donate alvsamtw-pix-open"', $first );
		$this->assertStringContainsString( 'aria-haspopup="dialog"', $first );
		$this->assertStringContainsString( 'aria-controls="alvsamtw-pix-modal"', $first );
		$this->assertStringContainsString( '>Doar</a>', $first );
		$this->assertStringNotContainsString( 'target="_blank"', $first );
		$this->assertStringNotContainsString( 'paypal.com', $first );
		$this->assertSame( '<a href="#">Desativar</a>', $links['deactivate'] );
	}

	public function test_plugin_action_links_use_direct_paypal_url_for_non_brl() {
		foreach ( array( 'USD', 'EUR' ) as $currency ) {
			$this->stub_notice_environment( $this->make_notice_state() );
			Functions\when( 'get_woocommerce_currency' )->justReturn( $currency );
			Functions\when( 'esc_url' )->returnArg();
			Functions\when( 'esc_html__' )->alias(
				function ( $text, $domain = '' ) {
					return 'Donate' === $text ? 'Donate' : $text;
				}
			);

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

	public function test_plugin_action_modal_loads_on_plugins_screen_for_brl_even_when_banner_is_dismissed() {
		$state = $this->make_notice_state(
			array(
				'screen_id'   => 'plugins',
				'screen_base' => 'plugins',
				'dismissed'   => true,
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
		$this->assertStringContainsString( 'Mandar um PIX', $html );
		$this->assertStringContainsString( Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::PIX_KEY, $html );
		$this->assertStringContainsString( Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::PIX_EMV, $html );
		$this->assertStringContainsString( 'alvsamtw-pix-qr', $html );
		$this->assertStringNotContainsString( 'Também é possível doar pelo', $html );
		$this->assertStringNotContainsString( 'paypal', strtolower( $html ) );
	}

	public function test_plugin_action_modal_is_not_loaded_for_non_brl_or_outside_plugins_screen() {
		$this->stub_notice_environment( $this->make_notice_state( array( 'dismissed' => true ) ) );
		Functions\when( 'get_woocommerce_currency' )->justReturn( 'USD' );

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
		$this->stub_notice_environment( $this->make_notice_state( array( 'dismissed' => true ) ) );
		Functions\when( 'get_woocommerce_currency' )->justReturn( 'BRL' );
		$this->assertFalse( Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::should_show_plugin_action_modal() );
		ob_start();
		Alvsamtw_Add_Multiple_To_Wc_Cart_Admin::render_donation_modal();
		$this->assertSame( '', ob_get_clean() );
	}

	public function test_init_hooks_plugin_action_links_with_dynamic_plugin_basename() {
		$hooks = array();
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

	public function test_ajax_dismiss_rejects_invalid_nonce() {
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
	}

	public function test_ajax_dismiss_rejects_user_without_store_capability() {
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
	}

	public function test_language_files_include_paypal_translations_and_keep_pix_strings() {
		$dir   = dirname( __DIR__ ) . '/trunk/languages';
		$files = glob( $dir . '/*.po' );
		$this->assertCount( 9, $files );

		$paypal_strings = array(
			'free',
			'I know this %1$s plugin has already helped your store — that’s %2$s along the way.',
			'Want to support the creator and maintainer with a coffee via %s?',
			'Any amount helps. If now’s not a good time, no worries.',
			'I know this %s plugin has already helped your store.',
			'No pressure — if now’s not a good time, no worries.',
			'PayPal',
			'Support with PayPal',
			'Don’t show again',
			'Could not dismiss this notice right now. Please try again.',
		);
		$pix_strings    = array(
			'mais de %s pedido',
			'gratuito',
			'PIX',
			'Eu sei que esse plugin %1$s já ajudou sua loja — foram %2$s com ele no caminho.',
			'Que tal dar uma força pro criador e mantenedor com um cafezinho no %s?',
			'Qualquer valor já ajuda. Se agora não rolar, de boa.',
			'Eu sei que esse plugin %s já ajudou sua loja.',
			'Sem pressão — se agora não rolar, de boa.',
			'Mandar um PIX',
			'Não mostrar novamente',
			'Fechar',
			'Escaneie o QR Code ou use a chave PIX ou o código copia e cola no app do seu banco. Qualquer valor é bem-vindo.',
			'QR Code PIX para doação',
			'Chave PIX',
			'Copiar chave',
			'PIX copia e cola',
			'Copiar código PIX',
			'Sessão expirada. Recarregue a página e tente novamente.',
			'Você não tem permissão para fechar este aviso.',
			'Usuário não identificado.',
			'Copiado!',
			'Não foi possível copiar. Selecione o texto e copie manualmente.',
			'Não foi possível fechar o aviso agora. Tente novamente.',
		);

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

		$pot = file_get_contents( $dir . '/add-multiple-product-wc-cart.pot' );
		foreach ( array_merge( $paypal_strings, $pix_strings, array( 'Donate' ) ) as $msgid ) {
			$this->assertStringContainsString( 'msgid "' . $msgid . '"', $pot, 'POT should include: ' . $msgid );
		}
		foreach ( array( 'Prefere PayPal? Doe por lá', 'Também é possível doar pelo' ) as $removed_msgid ) {
			$this->assertStringNotContainsString( 'msgid "' . $removed_msgid . '"', $pot, 'POT should not include orphan string: ' . $removed_msgid );
		}
		$this->assertStringContainsString( 'msgid "more than %s order"', $pot );
		$this->assertStringContainsString( 'msgid_plural "more than %s orders"', $pot );

		foreach ( $files as $file ) {
			$content = file_get_contents( $file );
			$name    = basename( $file );
			$locale  = preg_replace( '/^add-multiple-product-wc-cart-(.+)\.po$/', '$1', $name );

			foreach ( $paypal_strings as $msgid ) {
				$pattern = '/msgid "' . preg_quote( $msgid, '/' ) . '"\nmsgstr "([^"]+)"/u';
				$this->assertMatchesRegularExpression( $pattern, $content, $name . ' should translate: ' . $msgid );
			}

			$this->assertMatchesRegularExpression(
				'/msgid "more than %s order"\nmsgid_plural "more than %s orders"\nmsgstr\[0\] "[^"]+"\nmsgstr\[1\] "[^"]+"/u',
				$content,
				$name . ' should translate plural PayPal order count.'
			);

			$this->assertMatchesRegularExpression(
				'/msgid "Donate"\nmsgstr "' . preg_quote( $donate_translations[ $locale ], '/' ) . '"/u',
				$content,
				$name . ' should translate the Donate action label.'
			);

			foreach ( $pix_strings as $msgid ) {
				$this->assertStringContainsString( 'msgid "' . $msgid . '"', $content, $name . ' should keep PIX string: ' . $msgid );
			}
			foreach ( array( 'Prefere PayPal? Doe por lá', 'Também é possível doar pelo' ) as $removed_msgid ) {
				$this->assertStringNotContainsString( 'msgid "' . $removed_msgid . '"', $content, $name . ' should not include orphan string: ' . $removed_msgid );
			}
		}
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
