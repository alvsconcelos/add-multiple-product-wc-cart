<?php
use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;

class AlvsamtwAddMultipleToWcCartTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
	}

	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}

	public function test_product_qty_minimum_is_one() {
		$this->assertSame( 1, Alvsamtw_Add_Multiple_To_Wc_Cart::PRODUCT_QTY_MINIMUM );
	}

	public function test_product_type_whitelist_contains_simple_and_variable() {
		$whitelist = Alvsamtw_Add_Multiple_To_Wc_Cart::PRODUCT_TYPE_WHITELIST;
		$this->assertContains( 'simple', $whitelist );
		$this->assertContains( 'variable', $whitelist );
	}

	public function test_add_to_cart_action_returns_early_when_param_missing() {
		$_REQUEST = [];
		$result   = Alvsamtw_Add_Multiple_To_Wc_Cart::add_to_cart_action();
		$this->assertNull( $result );
	}

	public function test_add_to_cart_action_returns_early_when_param_is_numeric() {
		$_REQUEST['add-to-cart'] = '123';
		$result                  = Alvsamtw_Add_Multiple_To_Wc_Cart::add_to_cart_action();
		$this->assertNull( $result );
		unset( $_REQUEST['add-to-cart'] );
	}

	public function test_add_to_cart_action_returns_early_on_invalid_characters() {
		$_REQUEST['add-to-cart'] = 'abc123';
		$result                  = Alvsamtw_Add_Multiple_To_Wc_Cart::add_to_cart_action();
		$this->assertNull( $result );
		unset( $_REQUEST['add-to-cart'] );
	}

	public function test_is_woocommerce_not_activated_without_wc_class() {
		// WooCommerce class is not present in test env — plugin should not hook actions.
		$this->assertFalse( class_exists( 'woocommerce' ) );
	}

	public function test_init_loads_text_domain_from_relative_plugin_languages_path() {
		$captured = null;
		$hooks    = array();

		Functions\when( 'is_admin' )->justReturn( true );
		Functions\when( 'get_option' )->justReturn( '1.2.4' );
		Functions\when( 'plugin_basename' )->alias(
			function ( $file ) {
				return 'add-multiple-products-to-cart-via-url-for-woocommerce/' . basename( $file );
			}
		);
		Functions\when( 'load_plugin_textdomain' )->alias(
			function ( $domain, $deprecated = false, $plugin_rel_path = false ) use ( &$captured ) {
				$captured = array( $domain, $deprecated, $plugin_rel_path );
				return true;
			}
		);
		Functions\when( 'add_action' )->alias(
			function ( $hook ) use ( &$hooks ) {
				$hooks[] = $hook;
				return true;
			}
		);

		Alvsamtw_Add_Multiple_To_Wc_Cart::init();

		$this->assertSame(
			array( 'add-multiple-product-wc-cart', false, 'add-multiple-products-to-cart-via-url-for-woocommerce/languages/' ),
			$captured
		);
		$this->assertStringStartsNotWith( '/', $captured[2], 'load_plugin_textdomain path must be relative to WP_PLUGIN_DIR.' );
		$this->assertStringNotContainsString( 'trunk/', $captured[2] );
		$this->assertSame( array(), $hooks, 'Without WooCommerce neither cart hooks nor admin donation hooks are registered.' );
	}

	public function test_init_does_not_run_lifecycle_upgrade_on_frontend_requests() {
		Functions\when( 'is_admin' )->justReturn( false );
		Functions\when( 'plugin_basename' )->alias(
			function ( $file ) {
				return 'add-multiple-products-to-cart-via-url-for-woocommerce/' . basename( $file );
			}
		);
		Functions\when( 'load_plugin_textdomain' )->justReturn( true );
		Functions\when( 'add_action' )->justReturn( true );
		Functions\expect( 'get_option' )->never();
		Functions\expect( 'update_option' )->never();

		Alvsamtw_Add_Multiple_To_Wc_Cart::init();

		$this->addToAssertionCount( 2 );
	}
}
