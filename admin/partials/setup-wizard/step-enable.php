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
$wps_wgm_sw_enabled = Wps_Wgm_Setup_Wizard::toggle_default( $wps_wgm_sw_general, 'wps_wgm_general_setting_enable', true );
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

<div class="wps-wgm-sw-info-box wps-wgm-sw-warning-box" id="wps-wgm-sw-disabled-warning" role="status" <?php echo $wps_wgm_sw_enabled ? 'hidden' : ''; ?>>
	<strong><?php esc_html_e( 'Gift cards will stay disabled', 'woo-gift-cards-lite' ); ?></strong>
	<p><?php esc_html_e( 'You can still go through the next steps: your choices are saved, and gift cards start working as soon as you enable them under Gift Cards → Settings → General.', 'woo-gift-cards-lite' ); ?></p>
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
