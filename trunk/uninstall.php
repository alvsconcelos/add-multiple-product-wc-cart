<?php
/**
 * Uninstall cleanup for Add Multiple Products to Cart via URL for WooCommerce.
 *
 * Removes lifecycle options, the per-user donation dismiss flag and all paid
 * order count transients created by the plugin.
 *
 * @package Alvsamtw_Add_Multiple_To_Wc_Cart
 * @since   1.2.4
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$alvsamtw_options = array(
	'alvsamtw_installed_at',
	'alvsamtw_updated_at',
	'alvsamtw_version',
);

foreach ( $alvsamtw_options as $alvsamtw_option ) {
	delete_option( $alvsamtw_option );
}

// Remove the dismiss user meta for every user.
if ( function_exists( 'delete_metadata' ) ) {
	delete_metadata( 'user', 0, 'alvsamtw_donation_notice_dismissed', '', true );
}

// Remove all count transients (current installed_at mode, total_half and any legacy ones).
global $wpdb;

if ( isset( $wpdb ) && is_object( $wpdb ) && isset( $wpdb->options ) && method_exists( $wpdb, 'esc_like' ) && method_exists( $wpdb, 'prepare' ) ) {
	$alvsamtw_transient_like  = $wpdb->esc_like( '_transient_alvsamtw_paid_order_count_' ) . '%';
	$alvsamtw_timeout_like    = $wpdb->esc_like( '_transient_timeout_alvsamtw_paid_order_count_' ) . '%';

	$wpdb->query(
		$wpdb->prepare(
			"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
			$alvsamtw_transient_like,
			$alvsamtw_timeout_like
		)
	);
}
