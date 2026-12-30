<?php
/**
 * Helper functions for the gift card transaction log (Wps_Wgm_Transactions).
 *
 * @link       https://wpswings.com/
 * @since      3.3.0
 *
 * @package    woo-gift-cards-lite
 * @subpackage woo-gift-cards-lite/includes
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'wps_wgm_update_coupon_amount_with_context' ) ) {
	/**
	 * Update a gift card balance with a transaction-log label. Behaves exactly like
	 * update_post_meta() on coupon_amount; the label only names the change in the log.
	 *
	 * @param int    $coupon_id Coupon ID.
	 * @param mixed  $amount    New balance.
	 * @param string $type      Transaction type.
	 * @param string $source    Source.
	 * @param array  $args      Optional order_id, note, meta.
	 * @return void
	 */
	function wps_wgm_update_coupon_amount_with_context( $coupon_id, $amount, $type, $source = '', $args = array() ) {
		$args['coupon_id'] = $coupon_id;
		if ( $source ) {
			$args['source'] = $source;
		}
		Wps_Wgm_Transactions::set_context( $type, $args );
		try {
			update_post_meta( $coupon_id, 'coupon_amount', $amount );
		} finally {
			Wps_Wgm_Transactions::clear_context();
		}
	}
}

if ( ! function_exists( 'wps_wgm_log_transaction' ) ) {
	/**
	 * Write a gift card transaction row. See Wps_Wgm_Transactions::log() for the arguments.
	 *
	 * @param array $args Row data.
	 * @return int|false Row ID.
	 */
	function wps_wgm_log_transaction( $args ) {
		return Wps_Wgm_Transactions::log( $args );
	}
}
