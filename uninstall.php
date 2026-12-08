<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 *
 * Nothing is removed unless the store owner ticked "Delete data on uninstall"
 * (Gift Cards → Settings → General). The transaction log is an audit trail, so
 * it is kept by default.
 *
 * Even when the option is on, gift card coupons, gift card products and orders
 * are never touched: cards that were already sold keep working as WooCommerce
 * coupons.
 *
 * @package woo-gift-cards-lite
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Whether the Pro plugin (Ultimate Gift Cards) is still installed. Pro uses the
 * same settings, designs and transaction table, so nothing is removed while it
 * is on the site.
 *
 * @return bool
 */
function wps_wgm_uninstall_pro_installed() {
	return file_exists( WP_PLUGIN_DIR . '/giftware/giftware.php' );
}

/**
 * Remove this plugin's data from the current site, if the owner asked for it.
 *
 * @return void
 */
function wps_wgm_uninstall_site() {
	global $wpdb;

	$general = get_option( 'wps_wgm_general_settings', array() );
	if ( ! is_array( $general ) || empty( $general['wps_wgm_general_setting_delete_data_on_uninstall'] ) || 'on' !== $general['wps_wgm_general_setting_delete_data_on_uninstall'] ) {
		return;
	}

	// Scheduled events.
	foreach ( array(
		'wps_wgm_check_for_notification_update',
		'wps_daily_giftcard_reminder_event',
		'wps_reset_gifting_request',
		'wps_wgm_transactions_backfill',
		'wps_wgm_transactions_expiry_check',
	) as $hook ) {
		wp_unschedule_hook( $hook );
	}

	// Tables (transaction log and failed-operation log).
	foreach ( array( 'wps_gc_transactions', 'wps_gift_card_failures' ) as $table ) {
		$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}{$table}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery
	}

	// Gift card designs (post type "giftcard"). The default designs are created again on the next install.
	$design_ids = get_posts(
		array(
			'post_type'      => 'giftcard',
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'fields'         => 'ids',
		)
	);
	foreach ( $design_ids as $design_id ) {
		wp_delete_post( $design_id, true );
	}

	// The "Gift Card Balance" page this plugin created.
	$balance_page = (int) get_option( 'giftcard_balance' );
	if ( $balance_page && 'page' === get_post_type( $balance_page ) ) {
		wp_delete_post( $balance_page, true );
	}

	// Options and transients.
	foreach ( array( 'check_balance_page_created_org', 'giftcard_balance', 'wps_banner_type', 'wps_gw_new_gift_card_page_layout_yes' ) as $option ) {
		delete_option( $option );
	}
	$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		"DELETE FROM {$wpdb->options}
		WHERE option_name LIKE 'wps\\_wgm\\_%'
			OR option_name LIKE 'wps\\_wgc\\_%'
			OR option_name LIKE '\\_transient\\_wps\\_wgm\\_%'
			OR option_name LIKE '\\_transient\\_timeout\\_wps\\_wgm\\_%'"
	);

	wp_cache_flush();
}

if ( wps_wgm_uninstall_pro_installed() ) {
	return;
}

if ( is_multisite() ) {
	foreach ( get_sites( array( 'fields' => 'ids' ) ) as $wps_wgm_site_id ) {
		switch_to_blog( $wps_wgm_site_id );
		wps_wgm_uninstall_site();
		restore_current_blog();
	}
} else {
	wps_wgm_uninstall_site();
}
