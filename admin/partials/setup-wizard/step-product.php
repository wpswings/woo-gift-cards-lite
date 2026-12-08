<?php
/**
 * Setup wizard step: create the first gift card product.
 *
 * @package    woo-gift-cards-lite
 * @subpackage woo-gift-cards-lite/admin/partials/setup-wizard
 * @since      3.3.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

$wps_wgm_sw_symbol   = get_woocommerce_currency_symbol();
$wps_wgm_sw_has_card = Wps_Wgm_Setup_Wizard::has_gift_card_product();
$wps_wgm_sw_pricing  = array(
	'wps_wgm_default_price'  => array(
		'icon'        => 'dashicons-tag',
		'label'       => __( 'Fixed Price', 'woo-gift-cards-lite' ),
		'description' => __( 'One amount, for example 50.', 'woo-gift-cards-lite' ),
	),
	'wps_wgm_selected_price' => array(
		'icon'        => 'dashicons-editor-ol',
		'label'       => __( 'Selected Prices', 'woo-gift-cards-lite' ),
		'description' => __( 'The buyer picks one of your amounts.', 'woo-gift-cards-lite' ),
	),
	'wps_wgm_range_price'    => array(
		'icon'        => 'dashicons-leftright',
		'label'       => __( 'Price Range', 'woo-gift-cards-lite' ),
		'description' => __( 'The buyer enters any amount in a range.', 'woo-gift-cards-lite' ),
	),
);
?>
<h2><?php esc_html_e( 'Step 5: Your First Gift Card', 'woo-gift-cards-lite' ); ?></h2>
<p class="wps-wgm-sw-step-description"><?php esc_html_e( 'Create a gift card product that is ready to sell. You can change it, or add more, from Products at any time.', 'woo-gift-cards-lite' ); ?></p>

<div class="wps-wgm-sw-form-group">
	<label class="wps-wgm-sw-switch">
		<input type="checkbox" id="wps_wgm_sw_create_product" name="product[create]" value="1" data-wps-wgm-sw-toggles="#wps-wgm-sw-product-fields" <?php checked( ! $wps_wgm_sw_has_card ); ?>>
		<span class="wps-wgm-sw-slider"></span>
	</label>
	<label for="wps_wgm_sw_create_product"><?php esc_html_e( 'Create a gift card product for me', 'woo-gift-cards-lite' ); ?></label>
	<?php if ( $wps_wgm_sw_has_card ) : ?>
		<p class="wps-wgm-sw-field-description"><?php esc_html_e( 'Your store already has gift card products. Turn this on to add another one.', 'woo-gift-cards-lite' ); ?></p>
	<?php endif; ?>
</div>

<div id="wps-wgm-sw-product-fields">
	<div class="wps-wgm-sw-form-group">
		<label for="wps_wgm_sw_product_name"><?php esc_html_e( 'Product Name', 'woo-gift-cards-lite' ); ?></label>
		<input type="text" id="wps_wgm_sw_product_name" name="product[name]" value="<?php esc_attr_e( 'Gift Card', 'woo-gift-cards-lite' ); ?>" maxlength="200" class="wps-wgm-sw-input" required>
	</div>

	<fieldset class="wps-wgm-sw-form-group wps-wgm-sw-fieldset">
		<legend><?php esc_html_e( 'Pricing', 'woo-gift-cards-lite' ); ?></legend>
		<div class="wps-wgm-sw-template-grid">
			<?php foreach ( $wps_wgm_sw_pricing as $wps_wgm_sw_id => $wps_wgm_sw_info ) : ?>
				<?php $wps_wgm_sw_selected = 'wps_wgm_default_price' === $wps_wgm_sw_id; ?>
				<label class="wps-wgm-sw-template-card<?php echo $wps_wgm_sw_selected ? ' wps-wgm-sw-template-selected' : ''; ?>">
					<input type="radio" name="product[pricing]" value="<?php echo esc_attr( $wps_wgm_sw_id ); ?>" <?php checked( $wps_wgm_sw_selected ); ?>>
					<div class="wps-wgm-sw-template-preview">
						<div class="wps-wgm-sw-template-icon"><span class="dashicons <?php echo esc_attr( $wps_wgm_sw_info['icon'] ); ?>" aria-hidden="true"></span></div>
						<span><?php echo esc_html( $wps_wgm_sw_info['label'] ); ?></span>
						<p class="wps-wgm-sw-field-description"><?php echo esc_html( $wps_wgm_sw_info['description'] ); ?></p>
					</div>
				</label>
			<?php endforeach; ?>
		</div>
	</fieldset>

	<!-- Fixed price -->
	<div class="wps-wgm-sw-form-group wps-wgm-sw-pricing-group" data-pricing="wps_wgm_default_price">
		<label for="wps_wgm_sw_price"><?php esc_html_e( 'Gift Card Amount', 'woo-gift-cards-lite' ); ?></label>
		<div class="wps-wgm-sw-currency-row">
			<span><?php echo esc_html( $wps_wgm_sw_symbol ); ?></span>
			<input type="number" id="wps_wgm_sw_price" name="product[price]" value="50" min="0.01" step="0.01" class="wps-wgm-sw-input" style="width: 140px;" required>
		</div>
	</div>

	<!-- Selected prices -->
	<div class="wps-wgm-sw-form-group wps-wgm-sw-pricing-group" data-pricing="wps_wgm_selected_price">
		<label for="wps_wgm_sw_prices"><?php esc_html_e( 'Amounts to Choose From', 'woo-gift-cards-lite' ); ?></label>
		<input type="text" id="wps_wgm_sw_prices" name="product[prices]" value="25|50|100" pattern="\s*\d+(\.\d+)?(\s*\|\s*\d+(\.\d+)?)*\s*" data-error="<?php esc_attr_e( 'Enter amounts separated by |, for example 25|50|100 (numbers only).', 'woo-gift-cards-lite' ); ?>" class="wps-wgm-sw-input" required>
		<p class="wps-wgm-sw-field-description"><?php esc_html_e( 'Separate the amounts with |, for example 25|50|100.', 'woo-gift-cards-lite' ); ?></p>
	</div>

	<!-- Price range -->
	<div class="wps-wgm-sw-form-group wps-wgm-sw-pricing-group" data-pricing="wps_wgm_range_price">
		<label for="wps_wgm_sw_from"><?php esc_html_e( 'Amount Range', 'woo-gift-cards-lite' ); ?></label>
		<div class="wps-wgm-sw-currency-row">
			<span><?php echo esc_html( $wps_wgm_sw_symbol ); ?></span>
			<input type="number" id="wps_wgm_sw_from" name="product[from]" value="10" min="0.01" step="0.01" class="wps-wgm-sw-input" style="width: 120px;" required aria-label="<?php esc_attr_e( 'From', 'woo-gift-cards-lite' ); ?>">
			<span><?php esc_html_e( 'to', 'woo-gift-cards-lite' ); ?></span>
			<span><?php echo esc_html( $wps_wgm_sw_symbol ); ?></span>
			<input type="number" id="wps_wgm_sw_to" name="product[to]" value="500" min="0.01" step="0.01" class="wps-wgm-sw-input" style="width: 120px;" required aria-label="<?php esc_attr_e( 'To', 'woo-gift-cards-lite' ); ?>">
		</div>
		<p class="wps-wgm-sw-field-description"><?php esc_html_e( 'The buyer can enter any amount between these two values.', 'woo-gift-cards-lite' ); ?></p>
	</div>

	<div class="wps-wgm-sw-form-group">
		<label class="wps-wgm-sw-switch">
			<input type="checkbox" id="wps_wgm_sw_publish" name="product[publish]" value="1" checked>
			<span class="wps-wgm-sw-slider"></span>
		</label>
		<label for="wps_wgm_sw_publish"><?php esc_html_e( 'Publish it now', 'woo-gift-cards-lite' ); ?></label>
		<p class="wps-wgm-sw-field-description"><?php esc_html_e( 'Turn this off to save it as a draft and review it first.', 'woo-gift-cards-lite' ); ?></p>
	</div>
</div>

<div class="wps-wgm-sw-info-box">
	<strong><?php esc_html_e( 'Good to know:', 'woo-gift-cards-lite' ); ?></strong>
	<ul>
		<li><?php esc_html_e( 'The product uses your default gift card email template', 'woo-gift-cards-lite' ); ?></li>
		<li><?php esc_html_e( 'More pricing types (User Price, Variable Price) are available in the product editor', 'woo-gift-cards-lite' ); ?></li>
	</ul>
</div>
