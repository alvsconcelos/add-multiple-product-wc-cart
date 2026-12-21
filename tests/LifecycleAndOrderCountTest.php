<?php
use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;

class LifecycleAndOrderCountTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
	}

	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}

	private function stub_options( array &$options, array &$calls ) {
		Functions\when( 'get_option' )->alias(
			function ( $name, $default = false ) use ( &$options ) {
				return array_key_exists( $name, $options ) ? $options[ $name ] : $default;
			}
		);
		Functions\when( 'add_option' )->alias(
			function ( $name, $value = '', $deprecated = '', $autoload = 'yes' ) use ( &$options, &$calls ) {
				$calls[] = array(
					'function' => 'add_option',
					'name'     => $name,
					'value'    => $value,
					'autoload' => $autoload,
				);
				if ( ! array_key_exists( $name, $options ) ) {
					$options[ $name ] = $value;
				}
				return true;
			}
		);
		Functions\when( 'update_option' )->alias(
			function ( $name, $value, $autoload = null ) use ( &$options, &$calls ) {
				$calls[] = array(
					'function' => 'update_option',
					'name'     => $name,
					'value'    => $value,
					'autoload' => $autoload,
				);
				$options[ $name ] = $value;
				return true;
			}
		);
	}

	private function stub_order_query( $total, ?array &$captured = null ) {
		Functions\when( 'absint' )->alias(
			function ( $value ) {
				return abs( (int) $value );
			}
		);
		Functions\when( 'get_transient' )->justReturn( false );
		Functions\when( 'set_transient' )->justReturn( true );
		Functions\when( 'wc_get_orders' )->alias(
			function ( $args ) use ( $total, &$captured ) {
				$captured = $args;
				return (object) array( 'total' => $total );
			}
		);
	}

	public function test_fresh_activation_records_installed_at_and_update_options() {
		$options = array();
		$calls   = array();
		$this->stub_options( $options, $calls );

		Alvsamtw_Add_Multiple_To_Wc_Cart::on_activation( 1700000000 );

		$this->assertSame( 1700000000, $options['alvsamtw_installed_at'] );
		$this->assertSame( 1700000000, $options['alvsamtw_updated_at'] );
		$this->assertSame( '1.2.4', $options['alvsamtw_version'] );

		$by_name = array();
		foreach ( $calls as $call ) {
			$by_name[ $call['name'] ] = $call;
		}
		$this->assertSame( false, $by_name['alvsamtw_installed_at']['autoload'] );
		$this->assertSame( false, $by_name['alvsamtw_updated_at']['autoload'] );
		$this->assertSame( true, $by_name['alvsamtw_version']['autoload'], 'Version option must be autoloaded.' );
	}

	public function test_on_activation_with_false_hook_argument_records_current_time() {
		$options = array();
		$calls   = array();
		$this->stub_options( $options, $calls );

		$before = time();
		Alvsamtw_Add_Multiple_To_Wc_Cart::on_activation( false );
		$after = time();

		$this->assertGreaterThan( 0, $options['alvsamtw_installed_at'], 'Activation hook passes false; installed_at must not become 0.' );
		$this->assertGreaterThanOrEqual( $before, $options['alvsamtw_installed_at'] );
		$this->assertLessThanOrEqual( $after, $options['alvsamtw_installed_at'] );
		$this->assertGreaterThan( 0, $options['alvsamtw_updated_at'], 'Activation hook passes false; updated_at must not become 0.' );
		$this->assertGreaterThanOrEqual( $before, $options['alvsamtw_updated_at'] );
		$this->assertLessThanOrEqual( $after, $options['alvsamtw_updated_at'] );
		$this->assertSame( $options['alvsamtw_installed_at'], $options['alvsamtw_updated_at'] );
	}

	public function test_maybe_upgrade_with_empty_string_hook_argument_records_current_time() {
		$options = array();
		$calls   = array();
		$this->stub_options( $options, $calls );

		$before = time();
		Alvsamtw_Add_Multiple_To_Wc_Cart::maybe_upgrade( '' );
		$after = time();

		$this->assertArrayNotHasKey( 'alvsamtw_installed_at', $options );
		$this->assertGreaterThan( 0, $options['alvsamtw_updated_at'], 'plugins_loaded passes empty string; updated_at must not become 0.' );
		$this->assertGreaterThanOrEqual( $before, $options['alvsamtw_updated_at'] );
		$this->assertLessThanOrEqual( $after, $options['alvsamtw_updated_at'] );
		$this->assertSame( '1.2.4', $options['alvsamtw_version'] );
	}

	/**
	 * @dataProvider invalid_hook_timestamps
	 */
	public function test_record_lifecycle_falls_back_to_current_time_for_invalid_hook_arguments( $invalid_timestamp ) {
		$options = array();
		$calls   = array();
		$this->stub_options( $options, $calls );

		$before = time();
		Alvsamtw_Add_Multiple_To_Wc_Cart::record_lifecycle( $invalid_timestamp, true );
		$after = time();

		$this->assertGreaterThan( 0, $options['alvsamtw_installed_at'] );
		$this->assertGreaterThanOrEqual( $before, $options['alvsamtw_installed_at'] );
		$this->assertLessThanOrEqual( $after, $options['alvsamtw_installed_at'] );
		$this->assertGreaterThan( 0, $options['alvsamtw_updated_at'] );
		$this->assertGreaterThanOrEqual( $before, $options['alvsamtw_updated_at'] );
		$this->assertLessThanOrEqual( $after, $options['alvsamtw_updated_at'] );
	}

	public static function invalid_hook_timestamps() {
		return array(
			'false'        => array( false ),
			'true'         => array( true ),
			'empty string' => array( '' ),
			'null'         => array( null ),
			'zero'         => array( 0 ),
			'negative'     => array( -10 ),
		);
	}

	public function test_reactivation_preserves_existing_installed_at_and_refreshes_updated_at() {
		$options = array(
			'alvsamtw_installed_at' => 1600000000,
			'alvsamtw_updated_at'   => 1600000000,
			'alvsamtw_version'      => '1.1.0',
		);
		$calls   = array();
		$this->stub_options( $options, $calls );

		Alvsamtw_Add_Multiple_To_Wc_Cart::on_activation( 1700000000 );

		$this->assertSame( 1600000000, $options['alvsamtw_installed_at'] );
		$this->assertSame( 1700000000, $options['alvsamtw_updated_at'] );
		$this->assertSame( '1.2.4', $options['alvsamtw_version'] );
		$this->assertCount( 0, array_filter( $calls, fn( $call ) => 'alvsamtw_installed_at' === $call['name'] ), 'Existing installed_at must not be rewritten.' );
	}

	public function test_reactivation_of_legacy_install_without_installed_at_keeps_it_absent() {
		$options = array(
			'alvsamtw_updated_at' => 1600000000,
			'alvsamtw_version'    => '1.1.0',
		);
		$calls   = array();
		$this->stub_options( $options, $calls );

		Alvsamtw_Add_Multiple_To_Wc_Cart::on_activation( 1700000000 );

		$this->assertArrayNotHasKey( 'alvsamtw_installed_at', $options, 'Reactivating a legacy install must not invent an installation date.' );
		$this->assertSame( 1700000000, $options['alvsamtw_updated_at'] );
		$this->assertSame( '1.2.4', $options['alvsamtw_version'] );
	}

	public function test_maybe_upgrade_preserves_installed_at_and_only_runs_when_version_changes() {
		$options = array(
			'alvsamtw_installed_at' => 1600000000,
			'alvsamtw_updated_at'   => 1600000000,
			'alvsamtw_version'      => '1.1.0',
		);
		$calls   = array();
		$this->stub_options( $options, $calls );

		Alvsamtw_Add_Multiple_To_Wc_Cart::maybe_upgrade( 1700000000 );

		$this->assertSame( 1600000000, $options['alvsamtw_installed_at'] );
		$this->assertSame( 1700000000, $options['alvsamtw_updated_at'] );
		$this->assertSame( '1.2.4', $options['alvsamtw_version'] );

		$options['alvsamtw_updated_at'] = 1700000100;
		$calls                          = array();

		Alvsamtw_Add_Multiple_To_Wc_Cart::maybe_upgrade( 1700003600 );

		$this->assertSame( 1700000100, $options['alvsamtw_updated_at'] );
		$this->assertSame( array(), $calls );
	}

	public function test_upgrade_from_legacy_install_without_installed_at_does_not_backfill_it() {
		$options = array();
		$calls   = array();
		$this->stub_options( $options, $calls );

		Alvsamtw_Add_Multiple_To_Wc_Cart::maybe_upgrade( 1700000000 );

		$this->assertArrayNotHasKey( 'alvsamtw_installed_at', $options, 'Upgrade must not pretend the plugin was installed on update day.' );
		$this->assertSame( 1700000000, $options['alvsamtw_updated_at'] );
		$this->assertSame( '1.2.4', $options['alvsamtw_version'] );

		$by_name = array();
		foreach ( $calls as $call ) {
			$by_name[ $call['name'] ] = $call;
		}
		$this->assertSame( false, $by_name['alvsamtw_updated_at']['autoload'] );
		$this->assertSame( true, $by_name['alvsamtw_version']['autoload'] );
	}

	public function test_upgrade_without_installed_at_uses_half_total_order_fallback() {
		$options  = array();
		$calls    = array();
		$captured = array();
		$this->stub_options( $options, $calls );

		Alvsamtw_Add_Multiple_To_Wc_Cart::maybe_upgrade( 1700000000 );
		$this->assertArrayNotHasKey( 'alvsamtw_installed_at', $options );

		$this->stub_order_query( 9, $captured );

		$count = Alvsamtw_Add_Multiple_To_Wc_Cart::get_paid_orders_count();

		$this->assertSame( 4, $count, 'Legacy install count must be floor(total / 2).' );
		$this->assertArrayNotHasKey( 'date_created', $captured );
		$this->assertSame( array( 'processing', 'completed' ), $captured['status'] );
	}

	public function test_order_count_uses_installed_at_and_caches_for_12_hours() {
		$installed_at = 1700000000;
		$transient    = 'alvsamtw_paid_order_count_' . md5( 'installed_' . $installed_at );
		$options      = array( 'alvsamtw_installed_at' => $installed_at );
		$captured     = array();
		$stored       = array();

		Functions\when( 'get_option' )->alias(
			function ( $name, $default = false ) use ( $options ) {
				return array_key_exists( $name, $options ) ? $options[ $name ] : $default;
			}
		);
		Functions\when( 'absint' )->alias(
			function ( $value ) {
				return abs( (int) $value );
			}
		);
		Functions\when( 'get_transient' )->justReturn( false );
		Functions\when( 'set_transient' )->alias(
			function ( $key, $value, $ttl ) use ( &$stored ) {
				$stored[ $key ] = array(
					'value' => $value,
					'ttl'   => $ttl,
				);
				return true;
			}
		);
		Functions\when( 'wc_get_orders' )->alias(
			function ( $args ) use ( &$captured ) {
				$captured = $args;
				return (object) array( 'total' => 7 );
			}
		);

		$count = Alvsamtw_Add_Multiple_To_Wc_Cart::get_paid_orders_count();

		$this->assertSame( 7, $count );
		$this->assertSame( array( 'processing', 'completed' ), $captured['status'] );
		$this->assertSame( '>=' . $installed_at, $captured['date_created'] );
		$this->assertSame( 'ids', $captured['return'] );
		$this->assertSame( 1, $captured['limit'] );
		$this->assertTrue( $captured['paginate'] );
		$this->assertSame( 'none', $captured['orderby'] );
		$this->assertSame( 7, $stored[ $transient ]['value'] );
		$this->assertSame( 43200, $stored[ $transient ]['ttl'] );
	}

	public function test_order_count_reads_valid_cached_value_without_querying_orders() {
		$installed_at = 1700000000;
		$transient    = 'alvsamtw_paid_order_count_' . md5( 'installed_' . $installed_at );

		Functions\when( 'get_option' )->justReturn( $installed_at );
		Functions\when( 'absint' )->alias(
			function ( $value ) {
				return abs( (int) $value );
			}
		);
		Functions\when( 'get_transient' )->alias(
			function ( $key ) use ( $transient ) {
				return $key === $transient ? '9' : false;
			}
		);
		Functions\when( 'wc_get_orders' )->alias(
			function () {
				throw new RuntimeException( 'The cached count should be returned without querying orders.' );
			}
		);

		$this->assertSame( 9, Alvsamtw_Add_Multiple_To_Wc_Cart::get_paid_orders_count() );
	}

	public function test_order_count_zero_is_cached_and_never_invented() {
		$stored = array();

		Functions\when( 'get_option' )->justReturn( false );
		Functions\when( 'absint' )->alias(
			function ( $value ) {
				return abs( (int) $value );
			}
		);
		Functions\when( 'get_transient' )->justReturn( false );
		Functions\when( 'set_transient' )->alias(
			function ( $key, $value, $ttl ) use ( &$stored ) {
				$stored[ $key ] = $value;
				return true;
			}
		);
		Functions\when( 'wc_get_orders' )->alias(
			function () {
				return (object) array( 'total' => 1 );
			}
		);

		$this->assertSame( 0, Alvsamtw_Add_Multiple_To_Wc_Cart::get_paid_orders_count() );
		$this->assertSame( array( 0 ), array_values( $stored ) );
	}

	public function test_order_count_returns_zero_on_query_error_without_caching() {
		Functions\when( 'get_option' )->justReturn( 1700000000 );
		Functions\when( 'absint' )->alias(
			function ( $value ) {
				return abs( (int) $value );
			}
		);
		Functions\when( 'get_transient' )->justReturn( false );
		Functions\when( 'set_transient' )->alias(
			function () {
				throw new RuntimeException( 'Errors should not be cached.' );
			}
		);
		Functions\when( 'wc_get_orders' )->alias(
			function () {
				throw new RuntimeException( 'Database error.' );
			}
		);

		$this->assertSame( 0, Alvsamtw_Add_Multiple_To_Wc_Cart::get_paid_orders_count() );
	}
}
