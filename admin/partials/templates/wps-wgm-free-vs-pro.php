<?php
/**
 * Free vs Pro comparison tab.
 *
 * Same layout as the Free vs Pro tab of Points and Rewards for WooCommerce.
 * A cell is true (included), false (not included) or a short text (included with a limit).
 *
 * @package    woo-gift-cards-lite
 * @subpackage woo-gift-cards-lite/admin/partials/templates
 * @since      3.3.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$wps_wgm_fvp_upgrade_url = 'https://wpswings.com/product/gift-cards-for-woocommerce-pro/?utm_source=wpswings-giftcards-pro&utm_medium=giftcards-org-backend&utm_campaign=free-vs-pro';
$wps_wgm_fvp_demo_url    = 'https://demo.wpswings.com/gift-cards-for-woocommerce-pro/?utm_source=wpswings-giftcards-demo&utm_medium=giftcards-org-backend&utm_campaign=free-vs-pro';

$wps_wgm_fvp_sections = array(
	array(
		'title'    => __( 'Selling Gift Cards', 'woo-gift-cards-lite' ),
		'features' => array(
			array( __( 'Gift Card Products', 'woo-gift-cards-lite' ), __( 'Sell gift cards with 5 pricing types: default, price range, selected prices, user price and variable price', 'woo-gift-cards-lite' ), true, true ),
			array( __( 'Gift Card Codes', 'woo-gift-cards-lite' ), __( 'Set the code prefix, length, expiry and number of uses', 'woo-gift-cards-lite' ), true, true ),
			array( __( 'Setup Wizard', 'woo-gift-cards-lite' ), __( 'Guided setup that creates your first gift card product', 'woo-gift-cards-lite' ), true, true ),
			array( __( 'Tax on Gift Cards', 'woo-gift-cards-lite' ), __( 'Apply your WooCommerce tax rates to gift card products', 'woo-gift-cards-lite' ), true, true ),
			array( __( 'Customizable Gift Card', 'woo-gift-cards-lite' ), __( 'Customers upload their own image and personalize the card', 'woo-gift-cards-lite' ), false, true ),
			array( __( 'Group Gifting', 'woo-gift-cards-lite' ), __( 'Friends and family contribute to one gift card', 'woo-gift-cards-lite' ), false, true ),
			array( __( 'Discount on Gift Cards', 'woo-gift-cards-lite' ), __( 'Sell gift cards at a discount, for example pay 90 and get 100', 'woo-gift-cards-lite' ), false, true ),
			array( __( 'ThankYou Coupons & Bonus Gift Cards', 'woo-gift-cards-lite' ), __( 'Reward orders with coupons or bonus gift cards, with campaign dates ("Buy 100, get 20")', 'woo-gift-cards-lite' ), false, true ),
			array( __( 'Expiry Extension Product', 'woo-gift-cards-lite' ), __( 'Let customers buy more days for a gift card', 'woo-gift-cards-lite' ), false, true ),
		),
	),
	array(
		'title'    => __( 'Design & Delivery', 'woo-gift-cards-lite' ),
		'features' => array(
			array( __( 'Email to Recipient & Downloadable', 'woo-gift-cards-lite' ), __( 'Email the gift card to the recipient, or let the buyer download it', 'woo-gift-cards-lite' ), true, true ),
			array( __( 'Gift Card Email Templates', 'woo-gift-cards-lite' ), __( 'Pre-loaded templates, your own template, logo, message and disclaimer', 'woo-gift-cards-lite' ), true, true ),
			array( __( '20+ Templates with PDF', 'woo-gift-cards-lite' ), __( 'Ready-made designs for every occasion, sent as a PDF attachment', 'woo-gift-cards-lite' ), false, true ),
			array( __( 'Scheduled Delivery', 'woo-gift-cards-lite' ), __( 'Customers choose the date the gift card is sent', 'woo-gift-cards-lite' ), false, true ),
			array( __( 'More Delivery Options', 'woo-gift-cards-lite' ), __( 'Ship a physical card, or let the customer choose the delivery method', 'woo-gift-cards-lite' ), false, true ),
			array( __( 'QR Code & Barcode', 'woo-gift-cards-lite' ), __( 'Add a QR code or barcode to gift cards for quick redemption in store', 'woo-gift-cards-lite' ), false, true ),
			array( __( 'SMS & WhatsApp', 'woo-gift-cards-lite' ), __( 'Send gift cards by SMS (Twilio) and share them on WhatsApp', 'woo-gift-cards-lite' ), false, true ),
		),
	),
	array(
		'title'    => __( 'Redemption', 'woo-gift-cards-lite' ),
		'features' => array(
			array( __( 'Redeem at Cart & Checkout', 'woo-gift-cards-lite' ), __( 'Use gift cards as coupons, with the balance kept for later orders', 'woo-gift-cards-lite' ), true, true ),
			array( __( 'Redemption Rules', 'woo-gift-cards-lite' ), __( 'Minimum/maximum spend, individual use, product and category exclusions, maximum % of an order, daily limit per user', 'woo-gift-cards-lite' ), true, true ),
			array( __( 'Balance Check', 'woo-gift-cards-lite' ), __( 'Customers check their balance with a shortcode or Gutenberg block', 'woo-gift-cards-lite' ), true, true ),
			array( __( 'Gifting Portal (Redeem & Recharge)', 'woo-gift-cards-lite' ), __( 'Redeem, recharge and look up gift cards in your physical store, with staff accounts', 'woo-gift-cards-lite' ), __( 'Up to 2 staff, 20 transactions a day', 'woo-gift-cards-lite' ), __( 'Unlimited', 'woo-gift-cards-lite' ) ),
		),
	),
	array(
		'title'    => __( 'Management & Reports', 'woo-gift-cards-lite' ),
		'features' => array(
			array( __( 'My Gift Cards Tab', 'woo-gift-cards-lite' ), __( 'Customers see their gift cards, balance and history in My Account', 'woo-gift-cards-lite' ), true, true ),
			array( __( 'Transaction Log', 'woo-gift-cards-lite' ), __( 'Every balance change recorded, with CSV export', 'woo-gift-cards-lite' ), true, true ),
			array( __( 'Gift Card Reports', 'woo-gift-cards-lite' ), __( 'Purchase date, amount, balance, sender, recipient and expiry of every card', 'woo-gift-cards-lite' ), true, true ),
			array( __( 'Expiry Reminders & Sender Notification', 'woo-gift-cards-lite' ), __( 'Remind recipients before cards expire, tell the sender when the card is used', 'woo-gift-cards-lite' ), true, true ),
			array( __( 'Offline Gift Cards', 'woo-gift-cards-lite' ), __( 'Create and send gift cards from the admin, without a purchase', 'woo-gift-cards-lite' ), false, true ),
			array( __( 'Import & Export', 'woo-gift-cards-lite' ), __( 'Import your own coupon codes and export gift cards as CSV', 'woo-gift-cards-lite' ), false, true ),
			array( __( 'Analytics & Liability Report', 'woo-gift-cards-lite' ), __( 'Sales and redemption dashboard, and outstanding gift card value for your accounts', 'woo-gift-cards-lite' ), false, true ),
		),
	),
	array(
		'title'    => __( 'Integrations', 'woo-gift-cards-lite' ),
		'features' => array(
			array( __( 'WPML & Polylang', 'woo-gift-cards-lite' ), __( 'Translate gift cards and send emails in the customer\'s language', 'woo-gift-cards-lite' ), true, true ),
			array( __( 'AI Assistant', 'woo-gift-cards-lite' ), __( 'Ask questions about your gift cards and get setup help (WordPress 7.0+)', 'woo-gift-cards-lite' ), true, true ),
			array( __( 'Multi-Currency (FOX Currency Switcher)', 'woo-gift-cards-lite' ), __( 'Sell and redeem gift cards in the shopper\'s currency', 'woo-gift-cards-lite' ), false, true ),
			array( __( 'REST API', 'woo-gift-cards-lite' ), __( 'Connect gift cards to other systems such as a POS or an app', 'woo-gift-cards-lite' ), __( 'Gifting portal endpoints: redeem, recharge and look up', 'woo-gift-cards-lite' ), __( 'Also create and send gift cards from other systems', 'woo-gift-cards-lite' ) ),
		),
	),
);
$wps_wgm_fvp_sections = apply_filters( 'wps_wgm_free_vs_pro_features', $wps_wgm_fvp_sections );

/**
 * Render one Free / Pro cell.
 *
 * @param bool|string $value True, false or a short text.
 * @return void
 */
$wps_wgm_fvp_cell = static function ( $value, $column ) {
	if ( true === $value ) {
		/* translators: %s: Free or Pro. */
		echo '<span class="wps-free-vs-pro__icon wps-free-vs-pro__icon--yes dashicons dashicons-yes-alt" aria-hidden="true"></span><span class="screen-reader-text">' . esc_html( sprintf( __( '%s: included', 'woo-gift-cards-lite' ), $column ) ) . '</span>';
	} elseif ( false === $value || '' === $value ) {
		/* translators: %s: Free or Pro. */
		echo '<span class="wps-free-vs-pro__icon wps-free-vs-pro__icon--no dashicons dashicons-minus" aria-hidden="true"></span><span class="screen-reader-text">' . esc_html( sprintf( __( '%s: not included', 'woo-gift-cards-lite' ), $column ) ) . '</span>';
	} else {
		echo '<span class="wps-free-vs-pro__icon wps-free-vs-pro__icon--yes dashicons dashicons-yes-alt" aria-hidden="true"></span><span class="screen-reader-text">' . esc_html( $column ) . ': </span><span class="wps-free-vs-pro__limit">' . esc_html( $value ) . '</span>';
	}
};
?>
<div class="wps-free-vs-pro__wrapper">
	<section class="wps-free-vs-pro__hero">
		<div class="wps-free-vs-pro__hero-content">
			<span class="wps-free-vs-pro__badge"><?php esc_html_e( 'UPGRADE', 'woo-gift-cards-lite' ); ?></span>
			<h2><?php esc_html_e( 'Unlock the Full Power of Gift Cards', 'woo-gift-cards-lite' ); ?></h2>
			<p><?php esc_html_e( 'Sell more gift cards with PDF templates, scheduling, QR codes, group gifting, analytics and more.', 'woo-gift-cards-lite' ); ?></p>
			<div class="wps-free-vs-pro__hero-actions wp-core-ui">
				<a href="<?php echo esc_url( $wps_wgm_fvp_upgrade_url ); ?>" target="_blank" rel="noopener noreferrer" class="button button-primary button-hero wps-free-vs-pro__button">
					<?php esc_html_e( 'Upgrade to Pro', 'woo-gift-cards-lite' ); ?>
				</a>
				<a href="<?php echo esc_url( $wps_wgm_fvp_demo_url ); ?>" target="_blank" rel="noopener noreferrer" class="button button-primary button-hero wps-free-vs-pro__button">
					<?php esc_html_e( 'View Live Demo', 'woo-gift-cards-lite' ); ?>
				</a>
			</div>
		</div>
	</section>

	<section class="wps-free-vs-pro__comparison">
		<div class="wps-free-vs-pro__table-wrapper">
			<table class="wps-free-vs-pro__table wp-list-table widefat fixed">
				<thead>
					<tr>
						<th class="wps-free-vs-pro__feature-col" scope="col"><?php esc_html_e( 'Feature', 'woo-gift-cards-lite' ); ?></th>
						<th class="wps-free-vs-pro__free-col" scope="col">
							<span class="wps-free-vs-pro__version-badge wps-free-vs-pro__version-badge--free"><?php esc_html_e( 'Free', 'woo-gift-cards-lite' ); ?></span>
						</th>
						<th class="wps-free-vs-pro__pro-col" scope="col">
							<span class="wps-free-vs-pro__version-badge wps-free-vs-pro__version-badge--pro"><?php esc_html_e( 'Pro', 'woo-gift-cards-lite' ); ?></span>
						</th>
					</tr>
				</thead>
				<?php foreach ( $wps_wgm_fvp_sections as $wps_wgm_fvp_section ) : ?>
					<tbody>
						<tr class="wps-free-vs-pro__section-row">
							<th colspan="3" scope="colgroup"><?php echo esc_html( $wps_wgm_fvp_section['title'] ); ?></th>
						</tr>
						<?php foreach ( $wps_wgm_fvp_section['features'] as $wps_wgm_fvp_feature ) : ?>
							<?php list( $wps_wgm_fvp_name, $wps_wgm_fvp_desc, $wps_wgm_fvp_free, $wps_wgm_fvp_pro ) = $wps_wgm_fvp_feature; ?>
							<tr class="<?php echo false === $wps_wgm_fvp_free ? 'wps-free-vs-pro__row--pro-only' : ''; ?>">
								<th class="wps-free-vs-pro__feature-cell" scope="row">
									<strong><?php echo esc_html( $wps_wgm_fvp_name ); ?></strong>
									<span class="wps-free-vs-pro__feature-desc"><?php echo esc_html( $wps_wgm_fvp_desc ); ?></span>
								</th>
								<td class="wps-free-vs-pro__status-cell"><?php $wps_wgm_fvp_cell( $wps_wgm_fvp_free, __( 'Free', 'woo-gift-cards-lite' ) ); ?></td>
								<td class="wps-free-vs-pro__status-cell"><?php $wps_wgm_fvp_cell( $wps_wgm_fvp_pro, __( 'Pro', 'woo-gift-cards-lite' ) ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				<?php endforeach; ?>
			</table>
		</div>
	</section>

	<section class="wps-free-vs-pro__cta">
		<div class="wps-free-vs-pro__cta-content">
			<h3><?php esc_html_e( 'Ready to Sell More Gift Cards?', 'woo-gift-cards-lite' ); ?></h3>
			<p><?php esc_html_e( 'Upgrade to Pro and keep everything you have set up: your gift cards, products and settings carry over.', 'woo-gift-cards-lite' ); ?></p>
			<a href="<?php echo esc_url( $wps_wgm_fvp_upgrade_url ); ?>" target="_blank" rel="noopener noreferrer" class="button button-primary button-hero wps-free-vs-pro__button">
				<?php esc_html_e( 'Get Pro Now', 'woo-gift-cards-lite' ); ?>
			</a>
		</div>
		<div class="wps-free-vs-pro__cta-features">
			<ul>
				<li><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span> <?php esc_html_e( 'Works with your existing gift cards', 'woo-gift-cards-lite' ); ?></li>
				<li><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span> <?php esc_html_e( '20+ ready-made gift card templates', 'woo-gift-cards-lite' ); ?></li>
				<li><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span> <?php esc_html_e( 'Unlimited gifting portal for your store', 'woo-gift-cards-lite' ); ?></li>
				<li><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span> <?php esc_html_e( 'Premium support and regular updates', 'woo-gift-cards-lite' ); ?></li>
			</ul>
		</div>
	</section>
</div>
