<?php
/**
 * Setup wizard step: Enable gift cards.
 *
 * @package    woo-gift-cards-lite
 * @subpackage woo-gift-cards-lite/admin/partials/setup-wizard
 * @since      3.3.0
 *
 * @var array $wps_wgm_sw_general Saved general settings.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

// On by default on a new store.
$wps_wgm_sw_enabled = ! array_key_exists( 'wps_wgm_general_setting_enable', $wps_wgm_sw_general ) || 'on' === $wps_wgm_sw_general['wps_wgm_general_setting_enable'];
?>
<h2><?php esc_html_e( 'Welcome! Enable Gift Cards', 'woo-gift-cards-lite' ); ?></h2>
<p class="wps-wgm-sw-step-description"><?php esc_html_e( 'Enable gift cards for your WooCommerce store.', 'woo-gift-cards-lite' ); ?></p>

<div class="wps-wgm-sw-form-group wps-wgm-sw-master-enable">
	<label class="wps-wgm-sw-switch wps-wgm-sw-switch-large">
		<input type="checkbox" id="wps_wgm_sw_plugin_enable" name="enable[plugin_enable]" value="1" <?php checked( $wps_wgm_sw_enabled ); ?>>
		<span class="wps-wgm-sw-slider"></span>
	</label>
	<label for="wps_wgm_sw_plugin_enable"><strong><?php esc_html_e( 'Enable Ultimate Gift Cards for WooCommerce', 'woo-gift-cards-lite' ); ?></strong></label>
</div>

<div class="wps-wgm-sw-info-box">
	<strong><?php esc_html_e( 'What happens when enabled?', 'woo-gift-cards-lite' ); ?></strong>
	<ul>
		<li><?php esc_html_e( 'You can create gift card products and sell them in your shop', 'woo-gift-cards-lite' ); ?></li>
		<li><?php esc_html_e( 'A gift card code is emailed to the recipient after purchase', 'woo-gift-cards-lite' ); ?></li>
		<li><?php esc_html_e( 'Customers redeem gift cards as coupons at cart and checkout', 'woo-gift-cards-lite' ); ?></li>
		<li><?php esc_html_e( 'Every balance change is recorded in the gift card transaction log', 'woo-gift-cards-lite' ); ?></li>
	</ul>
</div>
