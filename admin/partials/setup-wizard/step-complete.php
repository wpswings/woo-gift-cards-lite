<?php
/**
 * Setup wizard: last step ("Complete") – review the choices, then save.
 *
 * Summary values are filled in by the wizard script from the form, using
 * data-wps-wgm-sw-summary="{step}.{field}".
 *
 * @package    woo-gift-cards-lite
 * @subpackage woo-gift-cards-lite/admin/partials/setup-wizard
 * @since      3.3.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

$wps_wgm_sw_on  = __( 'Enabled', 'woo-gift-cards-lite' );
$wps_wgm_sw_off = __( 'Disabled', 'woo-gift-cards-lite' );
$wps_wgm_sw_yes = __( 'Yes', 'woo-gift-cards-lite' );
$wps_wgm_sw_no  = __( 'No', 'woo-gift-cards-lite' );
?>
<!-- Review (nothing is saved until "Complete Setup" is clicked) -->
<div class="wps-wgm-sw-hero" data-hero-disabled-title="<?php esc_attr_e( 'Review Your Setup', 'woo-gift-cards-lite' ); ?>" data-hero-disabled-text="<?php esc_attr_e( 'Gift cards are switched off. "Complete Setup" saves your choices; enable gift cards when you are ready.', 'woo-gift-cards-lite' ); ?>">
	<div class="wps-wgm-sw-hero-icon"><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span></div>
	<h2><?php esc_html_e( 'Almost Done! Review Your Setup', 'woo-gift-cards-lite' ); ?></h2>
	<p><?php esc_html_e( 'Check your choices below, then click "Complete Setup" to save them.', 'woo-gift-cards-lite' ); ?></p>
</div>

<!-- Configuration summary -->
<h3 class="wps-wgm-sw-section-title"><?php esc_html_e( 'Your Configuration', 'woo-gift-cards-lite' ); ?></h3>
<div class="wps-wgm-sw-summary-grid">
	<div class="wps-wgm-sw-summary-card">
		<div class="wps-wgm-sw-summary-icon"><span class="dashicons dashicons-admin-generic" aria-hidden="true"></span></div>
		<h3><?php esc_html_e( 'Gift Cards', 'woo-gift-cards-lite' ); ?></h3>
		<p class="wps-wgm-sw-summary-value" data-wps-wgm-sw-summary="enable.plugin_enable" data-on="<?php echo esc_attr( $wps_wgm_sw_on ); ?>" data-off="<?php echo esc_attr( $wps_wgm_sw_off ); ?>"></p>
	</div>
	<div class="wps-wgm-sw-summary-card">
		<div class="wps-wgm-sw-summary-icon"><span class="dashicons dashicons-clock" aria-hidden="true"></span></div>
		<h3><?php esc_html_e( 'Expiry & Use', 'woo-gift-cards-lite' ); ?></h3>
		<p class="wps-wgm-sw-summary-value" data-wps-wgm-sw-summary="rules.expiry" data-labels="<?php echo esc_attr( wp_json_encode( array( '0' => __( 'Never expires', 'woo-gift-cards-lite' ) ) ) ); ?>" data-prefix="<?php esc_attr_e( 'After ', 'woo-gift-cards-lite' ); ?>" data-suffix="<?php esc_attr_e( ' days', 'woo-gift-cards-lite' ); ?>"></p>
		<p class="wps-wgm-sw-summary-detail">
			<?php esc_html_e( 'Uses:', 'woo-gift-cards-lite' ); ?>
			<span data-wps-wgm-sw-summary="rules.usage" data-labels="<?php echo esc_attr( wp_json_encode( array( '0' => __( 'Unlimited', 'woo-gift-cards-lite' ) ) ) ); ?>"></span>
		</p>
		<p class="wps-wgm-sw-summary-detail">
			<?php esc_html_e( 'Individual use only:', 'woo-gift-cards-lite' ); ?>
			<span data-wps-wgm-sw-summary="rules.individual_use" data-on="<?php echo esc_attr( $wps_wgm_sw_yes ); ?>" data-off="<?php echo esc_attr( $wps_wgm_sw_no ); ?>"></span>
		</p>
		<p class="wps-wgm-sw-summary-detail">
			<?php esc_html_e( 'Free shipping:', 'woo-gift-cards-lite' ); ?>
			<span data-wps-wgm-sw-summary="rules.free_shipping" data-on="<?php echo esc_attr( $wps_wgm_sw_yes ); ?>" data-off="<?php echo esc_attr( $wps_wgm_sw_no ); ?>"></span>
		</p>
	</div>
	<div class="wps-wgm-sw-summary-card">
		<div class="wps-wgm-sw-summary-icon"><span class="dashicons dashicons-admin-network" aria-hidden="true"></span></div>
		<h3><?php esc_html_e( 'Gift Card Code', 'woo-gift-cards-lite' ); ?></h3>
		<p class="wps-wgm-sw-summary-value" data-wps-wgm-sw-summary="rules.prefix" data-empty="<?php esc_attr_e( 'No prefix', 'woo-gift-cards-lite' ); ?>" data-prefix="<?php esc_attr_e( 'Prefix ', 'woo-gift-cards-lite' ); ?>"></p>
		<p class="wps-wgm-sw-summary-detail">
			<span data-wps-wgm-sw-summary="rules.length" data-suffix="<?php esc_attr_e( ' random characters', 'woo-gift-cards-lite' ); ?>"></span>
		</p>
	</div>
	<div class="wps-wgm-sw-summary-card">
		<div class="wps-wgm-sw-summary-icon"><span class="dashicons dashicons-email-alt" aria-hidden="true"></span></div>
		<h3><?php esc_html_e( 'Delivery', 'woo-gift-cards-lite' ); ?></h3>
		<p class="wps-wgm-sw-summary-value" data-wps-wgm-sw-summary="delivery.method" data-empty="<?php esc_attr_e( 'Current setting kept', 'woo-gift-cards-lite' ); ?>" data-labels="<?php echo esc_attr( wp_json_encode( wp_list_pluck( Wps_Wgm_Setup_Wizard::get_delivery_methods(), 'label' ) ) ); ?>"></p>
	</div>
	<div class="wps-wgm-sw-summary-card">
		<div class="wps-wgm-sw-summary-icon"><span class="dashicons dashicons-admin-users" aria-hidden="true"></span></div>
		<h3><?php esc_html_e( 'Customer Experience', 'woo-gift-cards-lite' ); ?></h3>
		<p class="wps-wgm-sw-summary-detail">
			<?php esc_html_e( 'My Gift Cards tab:', 'woo-gift-cards-lite' ); ?>
			<span data-wps-wgm-sw-summary="experience.my_account_tab" data-on="<?php echo esc_attr( $wps_wgm_sw_on ); ?>" data-off="<?php echo esc_attr( $wps_wgm_sw_off ); ?>"></span>
		</p>
		<p class="wps-wgm-sw-summary-detail">
			<?php esc_html_e( 'Shop page:', 'woo-gift-cards-lite' ); ?>
			<span data-wps-wgm-sw-summary="experience.shop_page" data-on="<?php esc_attr_e( 'Listed', 'woo-gift-cards-lite' ); ?>" data-off="<?php esc_attr_e( 'Hidden', 'woo-gift-cards-lite' ); ?>"></span>
		</p>
		<p class="wps-wgm-sw-summary-detail">
			<?php esc_html_e( 'Tax on gift cards:', 'woo-gift-cards-lite' ); ?>
			<span data-wps-wgm-sw-summary="experience.tax" data-on="<?php echo esc_attr( $wps_wgm_sw_yes ); ?>" data-off="<?php echo esc_attr( $wps_wgm_sw_no ); ?>"></span>
		</p>
	</div>
	<div class="wps-wgm-sw-summary-card">
		<div class="wps-wgm-sw-summary-icon"><span class="dashicons dashicons-products" aria-hidden="true"></span></div>
		<h3><?php esc_html_e( 'Gift Card Product', 'woo-gift-cards-lite' ); ?></h3>
		<p class="wps-wgm-sw-summary-value" data-wps-wgm-sw-summary="product.name" data-if="product.create" data-if-off="<?php esc_attr_e( 'Not created', 'woo-gift-cards-lite' ); ?>"></p>
		<p class="wps-wgm-sw-summary-detail">
			<span data-wps-wgm-sw-product-amount data-if="product.create" data-if-off="<?php esc_attr_e( 'Create one later from Products', 'woo-gift-cards-lite' ); ?>"></span>
		</p>
	</div>
	<?php do_action( 'wps_wgm_wizard_summary_cards' ); ?>
</div>

<!-- What happens next -->
<div class="wps-wgm-sw-next-box">
	<h3><span class="dashicons dashicons-flag" aria-hidden="true"></span><?php esc_html_e( 'What Happens Next?', 'woo-gift-cards-lite' ); ?></h3>
	<ul>
		<li class="wps-wgm-sw-next-product" data-show-if="product.create">
			<strong><?php esc_html_e( 'Your gift card product:', 'woo-gift-cards-lite' ); ?></strong>
			<?php esc_html_e( 'it is created when you click "Complete Setup". The next screen links to it so you can edit or view it.', 'woo-gift-cards-lite' ); ?>
		</li>
		<li class="wps-wgm-sw-next-product" data-show-if-off="product.create">
			<strong><?php esc_html_e( 'Create gift card products:', 'woo-gift-cards-lite' ); ?></strong>
			<?php esc_html_e( 'Products → Add New, then choose the "Gift Card" product type.', 'woo-gift-cards-lite' ); ?>
		</li>
		<li><strong><?php esc_html_e( 'Customers buy and send:', 'woo-gift-cards-lite' ); ?></strong> <?php esc_html_e( 'the recipient gets the gift card code by email after the order is complete.', 'woo-gift-cards-lite' ); ?></li>
		<li><strong><?php esc_html_e( 'Track balances:', 'woo-gift-cards-lite' ); ?></strong> <?php esc_html_e( 'see when each gift card is issued and used, and every balance change, under Gift Cards → Transactions.', 'woo-gift-cards-lite' ); ?></li>
		<li><strong><?php esc_html_e( 'Change anything later:', 'woo-gift-cards-lite' ); ?></strong> <?php esc_html_e( 'all settings are under Gift Cards → Settings, where you can also run this wizard again.', 'woo-gift-cards-lite' ); ?></li>
	</ul>
</div>

<?php do_action( 'wps_wgm_wizard_complete_after_next' ); ?>

<?php if ( ! wps_uwgc_pro_active() ) : ?>
	<!-- Pro features -->
	<div class="wps-wgm-sw-pro-box">
		<div class="wps-wgm-sw-pro-head">
			<div class="wps-wgm-sw-hero-icon"><span class="dashicons dashicons-star-filled" aria-hidden="true"></span></div>
			<h3><?php esc_html_e( 'Want More? Upgrade to Pro!', 'woo-gift-cards-lite' ); ?></h3>
			<p><?php esc_html_e( 'Unlock powerful features to sell more gift cards', 'woo-gift-cards-lite' ); ?></p>
		</div>
		<div class="wps-wgm-sw-pro-grid">
			<div class="wps-wgm-sw-pro-item">
				<div><span class="dashicons dashicons-art" aria-hidden="true"></span></div>
				<strong><?php esc_html_e( '20+ Templates with PDF', 'woo-gift-cards-lite' ); ?></strong>
				<span><?php esc_html_e( 'Ready-made designs for every occasion, or create your own', 'woo-gift-cards-lite' ); ?></span>
			</div>
			<div class="wps-wgm-sw-pro-item">
				<div><span class="dashicons dashicons-calendar-alt" aria-hidden="true"></span></div>
				<strong><?php esc_html_e( 'Scheduled Delivery', 'woo-gift-cards-lite' ); ?></strong>
				<span><?php esc_html_e( 'Customers choose the date the gift card is sent', 'woo-gift-cards-lite' ); ?></span>
			</div>
			<div class="wps-wgm-sw-pro-item">
				<div><span class="dashicons dashicons-screenoptions" aria-hidden="true"></span></div>
				<strong><?php esc_html_e( 'QR Code & Barcode', 'woo-gift-cards-lite' ); ?></strong>
				<span><?php esc_html_e( 'Secure gift cards that are easy to scan in store', 'woo-gift-cards-lite' ); ?></span>
			</div>
			<div class="wps-wgm-sw-pro-item">
				<div><span class="dashicons dashicons-groups" aria-hidden="true"></span></div>
				<strong><?php esc_html_e( 'Group Gift Cards', 'woo-gift-cards-lite' ); ?></strong>
				<span><?php esc_html_e( 'Friends and family contribute to one gift card', 'woo-gift-cards-lite' ); ?></span>
			</div>
		</div>
		<div class="wps-wgm-sw-pro-cta">
			<a href="https://wpswings.com/product/gift-cards-for-woocommerce-pro/?utm_source=wpswings-giftcards-pro&utm_medium=giftcards-org-backend&utm_campaign=setup-wizard" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'View Pro Features', 'woo-gift-cards-lite' ); ?> <span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'woo-gift-cards-lite' ); ?></span></a>
		</div>
	</div>
<?php endif; ?>

<!-- Help links -->
<div class="wps-wgm-sw-help-links">
	<a href="https://docs.wpswings.com/woo-gift-cards-lite/?utm_source=wpswings-giftcards-doc&utm_medium=giftcards-org-backend&utm_campaign=setup-wizard" target="_blank" rel="noopener noreferrer"><span class="dashicons dashicons-book" aria-hidden="true"></span> <?php esc_html_e( 'Documentation', 'woo-gift-cards-lite' ); ?></a>
	<span aria-hidden="true">|</span>
	<a href="https://wpswings.com/contact-us/?utm_source=wpswings-giftcards-contact&utm_medium=giftcards-org-backend&utm_campaign=setup-wizard" target="_blank" rel="noopener noreferrer"><span class="dashicons dashicons-format-chat" aria-hidden="true"></span> <?php esc_html_e( 'Need Help?', 'woo-gift-cards-lite' ); ?></a>
</div>
