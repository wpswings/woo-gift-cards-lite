<?php
/**
 * Setup wizard step: Gift card rules (expiry, code, usage).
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

$wps_wgm_sw_value = static function ( $key, $fallback ) use ( $wps_wgm_sw_general ) {
	return ( isset( $wps_wgm_sw_general[ $key ] ) && '' !== $wps_wgm_sw_general[ $key ] ) ? $wps_wgm_sw_general[ $key ] : $fallback;
};
?>
<h2><?php esc_html_e( 'Step 1: Gift Card Rules', 'woo-gift-cards-lite' ); ?></h2>
<p class="wps-wgm-sw-step-description"><?php esc_html_e( 'Decide how long gift cards last, what their codes look like and how they can be used.', 'woo-gift-cards-lite' ); ?></p>

<div class="wps-wgm-sw-form-group">
	<label for="wps_wgm_sw_expiry"><?php esc_html_e( 'Gift Card Expiry After Days', 'woo-gift-cards-lite' ); ?></label>
	<input type="number" id="wps_wgm_sw_expiry" name="rules[expiry]" value="<?php echo esc_attr( absint( $wps_wgm_sw_value( 'wps_wgm_general_setting_giftcard_expiry', 0 ) ) ); ?>" min="0" step="1" class="wps-wgm-sw-input wps-wgm-sw-input-small" required>
	<p class="wps-wgm-sw-field-description"><?php esc_html_e( 'Number of days after the order is completed. Use 0 for gift cards that never expire.', 'woo-gift-cards-lite' ); ?></p>
</div>

<div class="wps-wgm-sw-form-group">
	<label for="wps_wgm_sw_prefix"><?php esc_html_e( 'Gift Card Code', 'woo-gift-cards-lite' ); ?></label>
	<div class="wps-wgm-sw-currency-row">
		<input type="text" id="wps_wgm_sw_prefix" name="rules[prefix]" value="<?php echo esc_attr( $wps_wgm_sw_value( 'wps_wgm_general_setting_giftcard_prefix', '' ) ); ?>" maxlength="10" pattern="[A-Za-z0-9_\-]*" placeholder="<?php esc_attr_e( 'Prefix (optional)', 'woo-gift-cards-lite' ); ?>" class="wps-wgm-sw-input" style="width: 180px;">
		<span><?php esc_html_e( '+', 'woo-gift-cards-lite' ); ?></span>
		<input type="number" id="wps_wgm_sw_length" name="rules[length]" value="<?php echo esc_attr( min( 10, max( 5, absint( $wps_wgm_sw_value( 'wps_wgm_general_setting_giftcard_coupon_length', 5 ) ) ) ) ); ?>" min="5" max="10" step="1" class="wps-wgm-sw-input" style="width: 90px;" required>
		<span class="wps-wgm-sw-currency-unit"><?php esc_html_e( 'random characters', 'woo-gift-cards-lite' ); ?></span>
	</div>
	<p class="wps-wgm-sw-field-description"><?php esc_html_e( 'For example, prefix "GIFT-" and 8 characters gives codes like GIFT-A1B2C3D4. The prefix can use letters, numbers, - and _ (up to 10); the random part is 5 to 10 characters.', 'woo-gift-cards-lite' ); ?></p>
</div>

<div class="wps-wgm-sw-form-group">
	<label for="wps_wgm_sw_usage"><?php esc_html_e( 'Number of Times a Gift Card Can Be Used', 'woo-gift-cards-lite' ); ?></label>
	<input type="number" id="wps_wgm_sw_usage" name="rules[usage]" value="<?php echo esc_attr( absint( $wps_wgm_sw_value( 'wps_wgm_general_setting_giftcard_use', 0 ) ) ); ?>" min="0" step="1" class="wps-wgm-sw-input wps-wgm-sw-input-small" required>
	<p class="wps-wgm-sw-field-description"><?php esc_html_e( 'Use 0 for unlimited, so the balance can be spent over several orders.', 'woo-gift-cards-lite' ); ?></p>
</div>

<div class="wps-wgm-sw-form-group">
	<label class="wps-wgm-sw-switch">
		<input type="checkbox" id="wps_wgm_sw_individual" name="rules[individual_use]" value="1" <?php checked( 'on', $wps_wgm_sw_value( 'wps_wgm_general_setting_giftcard_individual_use', '' ) ); ?>>
		<span class="wps-wgm-sw-slider"></span>
	</label>
	<label for="wps_wgm_sw_individual"><?php esc_html_e( 'Individual Use Only', 'woo-gift-cards-lite' ); ?></label>
	<p class="wps-wgm-sw-field-description"><?php esc_html_e( 'The gift card cannot be used together with other coupons or gift cards.', 'woo-gift-cards-lite' ); ?></p>
</div>

<div class="wps-wgm-sw-form-group">
	<label class="wps-wgm-sw-switch">
		<input type="checkbox" id="wps_wgm_sw_freeshipping" name="rules[free_shipping]" value="1" <?php checked( 'on', $wps_wgm_sw_value( 'wps_wgm_general_setting_giftcard_freeshipping', '' ) ); ?>>
		<span class="wps-wgm-sw-slider"></span>
	</label>
	<label for="wps_wgm_sw_freeshipping"><?php esc_html_e( 'Grant Free Shipping', 'woo-gift-cards-lite' ); ?></label>
	<p class="wps-wgm-sw-field-description"><?php esc_html_e( 'Orders paid with a gift card get free shipping. A Free Shipping method that requires "a valid free shipping coupon" must be set up in your shipping zone.', 'woo-gift-cards-lite' ); ?></p>
</div>
