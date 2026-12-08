<?php
/**
 * Setup wizard step: Customer experience (My Account tab, shop listing, tax).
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

// Recommended for a new store: My Gift Cards tab and shop listing on, tax off.
$wps_wgm_sw_is_on = static function ( $key, $recommended ) use ( $wps_wgm_sw_general ) {
	return Wps_Wgm_Setup_Wizard::toggle_default( $wps_wgm_sw_general, $key, $recommended );
};
?>
<h2><?php esc_html_e( 'Step 4: Customer Experience', 'woo-gift-cards-lite' ); ?></h2>
<p class="wps-wgm-sw-step-description"><?php esc_html_e( 'Choose where customers find gift cards and how they are priced.', 'woo-gift-cards-lite' ); ?></p>

<div class="wps-wgm-sw-form-group">
	<label class="wps-wgm-sw-switch">
		<input type="checkbox" id="wps_wgm_sw_my_account" name="experience[my_account_tab]" value="1" <?php checked( $wps_wgm_sw_is_on( 'wps_wgm_general_setting_enable_my_account_tab', true ) ); ?>>
		<span class="wps-wgm-sw-slider"></span>
	</label>
	<label for="wps_wgm_sw_my_account"><?php esc_html_e( 'My Gift Cards Tab in My Account', 'woo-gift-cards-lite' ); ?></label>
	<p class="wps-wgm-sw-field-description"><?php esc_html_e( 'Customers see the gift cards they bought and received, with balance, expiry and usage history.', 'woo-gift-cards-lite' ); ?></p>
</div>

<div class="wps-wgm-sw-form-group">
	<label class="wps-wgm-sw-switch">
		<input type="checkbox" id="wps_wgm_sw_shop_page" name="experience[shop_page]" value="1" <?php checked( $wps_wgm_sw_is_on( 'wps_wgm_general_setting_shop_page_enable', true ) ); ?>>
		<span class="wps-wgm-sw-slider"></span>
	</label>
	<label for="wps_wgm_sw_shop_page"><?php esc_html_e( 'Show Gift Cards on the Shop Page', 'woo-gift-cards-lite' ); ?></label>
	<p class="wps-wgm-sw-field-description"><?php esc_html_e( 'List gift card products on the shop page together with your other products.', 'woo-gift-cards-lite' ); ?></p>
</div>

<div class="wps-wgm-sw-form-group">
	<label class="wps-wgm-sw-switch">
		<input type="checkbox" id="wps_wgm_sw_tax" name="experience[tax]" value="1" <?php checked( $wps_wgm_sw_is_on( 'wps_wgm_general_setting_tax_cal_enable', false ) ); ?>>
		<span class="wps-wgm-sw-slider"></span>
	</label>
	<label for="wps_wgm_sw_tax"><?php esc_html_e( 'Charge Tax on Gift Cards', 'woo-gift-cards-lite' ); ?></label>
	<p class="wps-wgm-sw-field-description"><?php esc_html_e( 'Apply your WooCommerce tax rates to gift card products. Most stores leave this off, because tax is charged when the gift card is spent.', 'woo-gift-cards-lite' ); ?></p>
</div>

<div class="wps-wgm-sw-info-box">
	<strong><?php esc_html_e( 'Tip:', 'woo-gift-cards-lite' ); ?></strong>
	<p><?php esc_html_e( 'The My Gift Cards tab lets customers check balances and resend gift card emails themselves, which saves you support time.', 'woo-gift-cards-lite' ); ?></p>
</div>
