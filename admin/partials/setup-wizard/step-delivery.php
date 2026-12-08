<?php
/**
 * Setup wizard step: Delivery method.
 *
 * @package    woo-gift-cards-lite
 * @subpackage woo-gift-cards-lite/admin/partials/setup-wizard
 * @since      3.3.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

$wps_wgm_sw_delivery = get_option( 'wps_wgm_delivery_settings', array() );
$wps_wgm_sw_method   = ( is_array( $wps_wgm_sw_delivery ) && ! empty( $wps_wgm_sw_delivery['wps_wgm_send_giftcard'] ) ) ? $wps_wgm_sw_delivery['wps_wgm_send_giftcard'] : 'Mail to recipient';
$wps_wgm_sw_methods  = Wps_Wgm_Setup_Wizard::get_delivery_methods();
?>
<h2><?php esc_html_e( 'Step 3: Delivery Method', 'woo-gift-cards-lite' ); ?></h2>
<p class="wps-wgm-sw-step-description"><?php esc_html_e( 'Choose how the gift card reaches the person it is for.', 'woo-gift-cards-lite' ); ?></p>

<fieldset class="wps-wgm-sw-form-group wps-wgm-sw-fieldset">
	<legend><?php esc_html_e( 'How should gift cards be delivered?', 'woo-gift-cards-lite' ); ?></legend>
	<div class="wps-wgm-sw-template-grid">
		<?php foreach ( $wps_wgm_sw_methods as $wps_wgm_sw_id => $wps_wgm_sw_info ) : ?>
			<?php $wps_wgm_sw_selected = $wps_wgm_sw_id === $wps_wgm_sw_method; ?>
			<label class="wps-wgm-sw-template-card<?php echo $wps_wgm_sw_selected ? ' wps-wgm-sw-template-selected' : ''; ?>">
				<input type="radio" name="delivery[method]" value="<?php echo esc_attr( $wps_wgm_sw_id ); ?>" <?php checked( $wps_wgm_sw_selected ); ?>>
				<div class="wps-wgm-sw-template-preview">
					<div class="wps-wgm-sw-template-icon"><span class="dashicons <?php echo esc_attr( $wps_wgm_sw_info['icon'] ); ?>" aria-hidden="true"></span></div>
					<span><?php echo esc_html( $wps_wgm_sw_info['label'] ); ?></span>
					<p class="wps-wgm-sw-field-description"><?php echo esc_html( $wps_wgm_sw_info['description'] ); ?></p>
				</div>
			</label>
		<?php endforeach; ?>
	</div>
	<?php if ( ! isset( $wps_wgm_sw_methods[ $wps_wgm_sw_method ] ) ) : ?>
		<p class="wps-wgm-sw-field-description"><?php esc_html_e( 'Your current delivery setting is kept unless you choose one of the options above.', 'woo-gift-cards-lite' ); ?></p>
	<?php endif; ?>
</fieldset>

<div class="wps-wgm-sw-info-box">
	<strong><?php esc_html_e( 'Good to know:', 'woo-gift-cards-lite' ); ?></strong>
	<ul>
		<li><?php esc_html_e( 'The gift card email uses the template chosen on the gift card product', 'woo-gift-cards-lite' ); ?></li>
		<li><?php esc_html_e( 'The buyer can add a message and the sender name on the product page', 'woo-gift-cards-lite' ); ?></li>
		<li><?php esc_html_e( 'You can change the delivery method later under Gift Cards → Settings → Delivery Method', 'woo-gift-cards-lite' ); ?></li>
	</ul>
</div>
