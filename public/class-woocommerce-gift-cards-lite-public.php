<?php
/**
 * The public-facing functionality of the plugin.
 *
 * @link       https://wpswings.com/
 * @since      1.0.0
 *
 * @package    woo-gift-cards-lite
 * @subpackage woo-gift-cards-lite/public
 */

/**
 * The public-facing functionality of the plugin.
 *
 * Defines the plugin name, version, and two examples hooks for how to
 * enqueue the public-facing stylesheet and JavaScript.
 *
 * @package    woo-gift-cards-lite
 * @subpackage woo-gift-cards-lite/public
 * @author     WP Swings <webmaster@wpswings.com>
 */
use Automattic\WooCommerce\Utilities\OrderUtil;
use function WCML\functions\getClientCurrency;
use Automattic\WooCommerce\Blocks\Utils\CartCheckoutUtils;
/**
 * Public class .
 */
class Woocommerce_Gift_Cards_Lite_Public {

	/**
	 * The ID of this plugin.
	 *
	 * @since    1.0.0
	 * @var      string    $plugin_name    The ID of this plugin.
	 */
	private $plugin_name;

	/**
	 * The common function array.
	 *
	 * @since    1.0.0
	 * @var      string    $wps_common_fun    wps_common_fun.
	 */
	public $wps_common_fun;

	/**
	 * The version of this plugin.
	 *
	 * @since    1.0.0
	 * @var      string    $version    The current version of this plugin.
	 */
	private $version;

	/**
	 * Initialize the class and set its properties.
	 *
	 * @since    1.0.0
	 * @param      string $plugin_name       The name of the plugin.
	 * @param      string $version    The version of this plugin.
	 */
	public function __construct( $plugin_name, $version ) {

		$this->plugin_name = $plugin_name;
		$this->version     = $version;
		require_once WPS_WGC_DIRPATH . 'includes/class-woocommerce-gift-cards-common-function.php';
		$this->wps_common_fun = new Woocommerce_Gift_Cards_Common_Function();
	}

	/**
	 * Register the stylesheets for the public-facing side of the site.
	 *
	 * @since    1.0.0
	 */
	public function enqueue_styles() {

		/**
		 * This function is provided for demonstration purposes only.
		 *
		 * An instance of this class should be passed to the run() function
		 * defined in Woocommerce_Gift_Cards_Lite_Loader as all of the hooks are defined
		 * in that particular class.
		 *
		 * The Woocommerce_Gift_Cards_Lite_Loader will then create the relationship
		 * between the defined hooks and the functions defined in this
		 * class.
		 */

		if ( ! $this->wps_wgm_should_enqueue_frontend_assets() ) {
			return;
		}

		wp_enqueue_style( $this->plugin_name, plugin_dir_url( __FILE__ ) . 'css/woocommerce_gift_cards_lite-public.css', array(), $this->version, 'all' );
		wp_enqueue_style( 'thickbox' );
		$other_settings = get_option( 'wps_wgm_other_settings', array() );
		$wps_new_layout = $this->wps_common_fun->wps_wgm_get_template_data( $other_settings, 'wps_wgm_new_gift_card_page_layout' );

		if ( 'on' == $wps_new_layout && ! wps_uwgc_pro_active() ) {

			wp_enqueue_style( $this->plugin_name . 'single-page', plugin_dir_url( __FILE__ ) . 'css/woocommerce_gift_cards_lite-single-page.css', array(), $this->version, 'all' );
		}
	}

	/**
	 * Check whether current frontend view needs gift card assets.
	 *
	 * @return bool
	 */
	private function wps_wgm_should_enqueue_frontend_assets() {
		$other_settings         = get_option( 'wps_wgm_other_settings', array() );
		$wps_wgm_gc_custom_page = $this->wps_common_fun->wps_wgm_get_template_data( $other_settings, 'wps_wgm_render_product_custom_page' );

		global $post;
		$post_id      = isset( $post->ID ) ? $post->ID : '';
		$page_content = '';
		if ( ! empty( $post_id ) ) {
			$page         = get_post( $post->ID );
			$page_content = ! empty( $page->post_content ) ? $page->post_content : '';
		}

		// Auto-generated "Gift Card" page is a WP page that embeds the gift card
		// product category via [product_category category='wps_wgm_giftcard'].
		$is_giftcard_category_page = str_contains( $page_content, '[product_category' )
			&& str_contains( $page_content, 'wps_wgm_giftcard' );

		if ( str_contains( $page_content, 'wps_check_your_gift_card_balance' )
			|| ( function_exists( 'is_account_page' ) && is_account_page() )
			|| ( function_exists( 'is_shop' ) && is_shop() )
			|| ( function_exists( 'is_product_taxonomy' ) && is_product_taxonomy() )
			|| ( function_exists( 'is_cart' ) && is_cart() )
			|| ( function_exists( 'is_checkout' ) && is_checkout() )
			|| $is_giftcard_category_page ) {
			return true;
		}

		if ( ! is_product() && ! ( str_contains( $page_content, 'product_page id' ) && 'on' == $wps_wgm_gc_custom_page ) ) {
			return (bool) apply_filters( 'wps_wgm_load_product_script', false );
		}

		if ( str_contains( $page_content, 'product_page id' ) ) {
			$content = $post->post_content;
			if ( isset( ( explode( '=', explode( ']', $content )[0] ) )[1] ) ) {
				$array      = ( explode( '=', explode( ']', $content )[0] ) )[1];
				$product_id = intval( explode( '"', $array )[1] );
			} else {
				$product_id = $post->ID;
			}
		} else {
			$product_id = $post->ID;
		}

		$product_type       = WC_Product_Factory::get_product_type( $product_id );
		$sell_as_a_giftcard = get_post_meta( $product_id, '_sell_as_a_giftcard' );

		return 'wgm_gift_card' === $product_type || ( isset( $sell_as_a_giftcard[0] ) && 'yes' === $sell_as_a_giftcard[0] );
	}

	/**
	 * Function is used to compatible with price based on country.
	 *
	 * @since 1.0.0
	 * @name wps_wgm_price_based_country_giftcard()
	 * @param      array $array The array of product type.
	 * @return  $array
	 * @author WP Swings <webmaster@wpswings.com>
	 * @link https://www.wpswings.com/
	 */
	public function wps_wgm_price_based_country_giftcard( $array ) {
		$array[] = 'wgm_gift_card';
		return $array;
	}
	/**
	 * Register the JavaScript for the public-facing side of the site.
	 *
	 * @since    1.0.0
	 */
	public function enqueue_scripts() {
		$mail_settings           = get_option( 'wps_wgm_mail_settings', array() );
		$other_settings          = get_option( 'wps_wgm_other_settings', array() );
		$giftcard_message_length = $this->wps_common_fun->wps_wgm_get_template_data( $mail_settings, 'wps_wgm_mail_setting_giftcard_message_length' );
		if ( '' === $giftcard_message_length ) {
			$giftcard_message_length = 300;
		}
		$wps_wgm_gc_custom_page = $this->wps_common_fun->wps_wgm_get_template_data( $other_settings, 'wps_wgm_render_product_custom_page' );

		$wps_wgm = array(
			'ajaxurl'        => admin_url( 'admin-ajax.php' ),
			'wps_gc_nonce'   => wp_create_nonce( 'wps-gc-verify-nonce' ),
			'pricing_type'   => array(),
			'product_id'     => 0,
			/* translators: %s: seconds */
			'price_field'    => sprintf( __( 'Price: %sField is empty', 'woo-gift-cards-lite' ), '</b>' ),
			/* translators: %s: seconds */
			'to_empty'       => sprintf( __( 'Recipient Email: %sField is empty.', 'woo-gift-cards-lite' ), '</b>' ),
			/* translators: %s: seconds */
			'to_empty_name'  => sprintf( __( 'To: Name Field is empty.', 'woo-gift-cards-lite' ), '</b>' ),
			/* translators: %s: seconds */
			'to_invalid'     => sprintf( __( 'Recipient Email: Invalid email format.', 'woo-gift-cards-lite' ), '</b>' ),
			/* translators: %s: seconds */
			'from_empty'     => sprintf( __( 'From: %sField is empty.', 'woo-gift-cards-lite' ), '</b>' ),
			/* translators: %s: seconds */
			'msg_empty'      => sprintf( __( 'Message: %sField is empty.', 'woo-gift-cards-lite' ), '</b>' ),
			/* translators: %s: seconds */
			'msg_length_err' => sprintf( __( 'Message: %1$sMessage length cannot exceed %2$s characters.', 'woo-gift-cards-lite' ), '</b>', $giftcard_message_length ),
			'msg_length'     => $giftcard_message_length,
			/* translators: %s: seconds */
			'price_range'    => sprintf( __( 'Price Range: %sPlease enter price within Range.', 'woo-gift-cards-lite' ), '</b>' ),
			'min_user_price' => sprintf( __( 'Gift Card price should not be less than the minimum amount.', 'woo-gift-cards-lite' ), '</b>' ),
			'recipient_name' => sprintf( __( ' recipient names should be entered seperated by comma', 'woo-gift-cards-lite' ), '</b>' ),
			'is_pro_active'  => wps_uwgc_pro_active(),
		);
		global $post;
		$post_id      = isset( $post->ID ) ? $post->ID : '';
		$page_content = '';
		if ( ! empty( $post_id ) ) {
			$page         = get_post( $post->ID );
			$page_content = ! empty( $page->post_content ) ? $page->post_content : '';
		}

		if ( is_product() || ( str_contains( $page_content, 'product_page id' ) && 'on' == $wps_wgm_gc_custom_page ) ) {

			if ( str_contains( $page_content, 'product_page id' ) ) {
				$content = $post->post_content;
				if ( isset( ( explode( '=', explode( ']', $content )[0] ) )[1] ) ) {
					$array      = ( explode( '=', explode( ']', $content )[0] ) )[1];
					$product_id = intval( explode( '"', $array )[1] );
				} else {
					$product_id = $post->ID;
				}
			} else {
				$product_id = $post->ID;
			}
			$product_type       = WC_Product_Factory::get_product_type( $product_id );
			$sell_as_a_giftcard = get_post_meta( $product_id, '_sell_as_a_giftcard' );
			if ( 'wgm_gift_card' === $product_type || ( isset( $sell_as_a_giftcard[0] ) && 'yes' === $sell_as_a_giftcard[0] ) ) {
					// for price based on country.
					$wps_wgm_pricing = get_post_meta( $product_id, 'wps_wgm_pricing', true );
					// Product flags for the JS, set before the currency branches so every branch has them.
					$is_customizable         = get_post_meta( $product_id, 'woocommerce_customizable_giftware', true );
					$genaral_settings        = get_option( 'wps_wgm_general_settings', array() );
					$enable_sent_multiple_gc = $this->wps_common_fun->wps_wgm_get_template_data( $genaral_settings, 'wps_wgm_general_setting_enable_sent_multiple_giftcard' );
					$is_imported_product     = get_post_meta( $product_id, 'is_imported', true );
				if ( wps_wgm_mc_is_handled() ) {
					// Multi-currency: the range is typed in the shopper's currency.
					if ( isset( $wps_wgm_pricing['type'] ) && 'wps_wgm_range_price' === $wps_wgm_pricing['type'] ) {
						list( $wps_wgm_pricing['from'], $wps_wgm_pricing['to'] ) = wps_wgm_mc_range( $wps_wgm_pricing['from'], $wps_wgm_pricing['to'] );
					}
					if ( isset( $wps_wgm_pricing['type'], $wps_wgm_pricing['min_user_price'] ) && 'wps_wgm_user_price' === $wps_wgm_pricing['type'] && '' !== (string) $wps_wgm_pricing['min_user_price'] ) {
						// Rounded up, like the range minimum, so the minimum still holds in base.
						list( $wps_wgm_pricing['min_user_price'] ) = wps_wgm_mc_range( $wps_wgm_pricing['min_user_price'], $wps_wgm_pricing['min_user_price'] );
					}
				} elseif ( class_exists( 'WCPBC_Pricing_Zone' ) ) {
					if ( wcpbc_the_zone() !== null && wcpbc_the_zone() ) {
						if ( isset( $wps_wgm_pricing['type'] ) ) {
							$product_pricing_type = $wps_wgm_pricing['type'];
							if ( 'wps_wgm_range_price' === $product_pricing_type ) {
								$from_price              = $wps_wgm_pricing['from'];
								$to_price                = $wps_wgm_pricing['to'];
								$from_price              = wcpbc_the_zone()->get_exchange_rate_price( $from_price );
								$to_price                = wcpbc_the_zone()->get_exchange_rate_price( $to_price );
								$wps_wgm_pricing['from'] = $from_price;
								$wps_wgm_pricing['to']   = $to_price;
							}
						}
					}
				} elseif ( function_exists( 'wps_mmcsfw_admin_fetch_currency_rates_from_base_currency' ) ) {
					if ( isset( $wps_wgm_pricing['type'] ) ) {
						$product_pricing_type = $wps_wgm_pricing['type'];
						if ( 'wps_wgm_range_price' === $product_pricing_type ) {
							$from_price              = $wps_wgm_pricing['from'];
							$to_price                = $wps_wgm_pricing['to'];
							$from_price              = wps_mmcsfw_admin_fetch_currency_rates_from_base_currency( '', $from_price );
							$to_price                = wps_mmcsfw_admin_fetch_currency_rates_from_base_currency( '', $to_price );
							$wps_wgm_pricing['from'] = $from_price;
							$wps_wgm_pricing['to']   = $to_price;
						}
					}
				} elseif ( class_exists( 'WCML_Multi_Currency_Prices' ) && is_plugin_active( 'gc-addon/gc-addon.php' ) ) {
					$wps_wgm_pricing = apply_filters( 'wps_wgm_pricing_wcml', $wps_wgm_pricing );
				}
				$wps_wgm['ajaxurl'] = admin_url( 'admin-ajax.php' );

					$wps_wgm['pricing_type']            = $wps_wgm_pricing;
					$wps_wgm['product_id']              = $product_id;
					$wps_wgm['is_customizable']         = $is_customizable;
					$wps_wgm['enable_sent_multiple_gc'] = $enable_sent_multiple_gc;
					$wps_wgm['is_imported']             = $is_imported_product;
					$wps_wgm['decimal_separator']       = get_option( 'woocommerce_price_decimal_sep' );
					wp_enqueue_script( 'thickbox' );
					$wps_wgm['wps_wgm_nonce'] = wp_create_nonce( 'wps-wgc-verify-nonce' );
					wp_register_script( $this->plugin_name, plugin_dir_url( __FILE__ ) . 'js/woocommerce_gift_cards_lite-public.js', array( 'jquery' ), $this->version, true );
					wp_localize_script( $this->plugin_name, 'wps_wgm', $wps_wgm );
					wp_enqueue_script( $this->plugin_name );
			}
		}

		if ( str_contains( $page_content, 'wps_check_your_gift_card_balance' ) || ( function_exists( 'is_account_page' ) && is_account_page() ) ) {
			// Get dashboard color from settings (pro feature) with fallback.
			$general_settings = get_option( 'wps_wgm_general_settings', array() );
			$dashboard_color  = $this->wps_common_fun->wps_wgm_get_template_data( $general_settings, 'wps_wgm_giftcard_dashboard_color' );
			$button_color     = ! empty( $dashboard_color ) ? esc_attr( $dashboard_color ) : '#17a2b8';

			$wps_wgm_check_balance = array(
				'ajaxurl'         => admin_url( 'admin-ajax.php' ),
				'wps_nonce_check' => wp_create_nonce( 'wps-wgc-verify-nonce-check' ),
				'empty_msg'       => esc_html__( 'Fields cannot be empty!', 'woo-gift-cards-lite' ), // PAR Compatibility.
				'button_color'    => $button_color,
			);

			wp_register_script( $this->plugin_name . 'check_balance_page', plugin_dir_url( __FILE__ ) . 'js/woocommerce_gifr_cards_lite_check_balance.js', array( 'jquery' ), $this->version, true );
			wp_localize_script( $this->plugin_name . 'check_balance_page', 'wps_wgm_check_balance', $wps_wgm_check_balance );
			wp_enqueue_script( $this->plugin_name . 'check_balance_page' );
		}
	}
	/**
	 * Function to display the cart html.
	 *
	 * @since 1.0.0
	 * @name wps_wgm_woocommerce_before_add_to_cart_button().
	 * @param object $wps_product Object of product.
	 * @author WP Swings <webmaster@wpswings.com>
	 * @link https://www.wpswings.com/
	 */
	public function wps_wgm_woocommerce_before_add_to_cart_button( $wps_product ) {

		global $wp_query, $post;

		$other_settings         = get_option( 'wps_wgm_other_settings', array() );
		$wps_wgm_gc_custom_page = $this->wps_common_fun->wps_wgm_get_template_data( $other_settings, 'wps_wgm_render_product_custom_page' );

		if ( wps_uwgc_pro_active() && empty( $wps_wgm_gc_custom_page ) && ! $wp_query->is_main_query() ) {
			$allowed_tags = $this->wps_common_fun->wps_allowed_html_tags();
			echo wp_kses( $wps_product, $allowed_tags );
			return false;
		}

		if ( '' === $wps_product ) {
			global $product;
			$product_id = $product->get_id();
		} else {
			$product_id = $wps_product;
		}

		$product_type = WC_Product_Factory::get_product_type( $product_id );
		$product_type = $product_type ? $product_type : '';

		if ( 'wgm_gift_card' === $product_type ) {
			$wps_cart_html = $this->wps_wgm_before_cart_data( $wps_product );
		} else {
			$wps_cart_html = apply_filters( 'wps_wgm_enable_sell_as_a_gc', $wps_product );
		}
		$allowed_tags = $this->wps_common_fun->wps_allowed_html_tags();
		// @codingStandardsIgnoreStart.
		echo wp_kses( $wps_cart_html, $allowed_tags );
		// @codingStandardsIgnoreEnd.
	}

	/**
	 * Returns cart html to display.
	 *
	 * @since 1.0.0
	 * @name wps_wgm_before_cart_data().
	 * @param object $wps_product Object of product.
	 * @author WP Swings <webmaster@wpswings.com>
	 * @link https://www.wpswings.com/
	 */
	public function wps_wgm_before_cart_data( $wps_product ) {
		if ( '' === $wps_product ) {
			global $product;
			$product = $product;
		} else {
			$product = $wps_product;
		}
		if ( isset( $product ) && ! empty( $product ) ) {
			$wps_wgc_enable = wps_wgm_giftcard_enable();
			if ( $wps_wgc_enable ) {
				$product_id = $product->get_id();
				if ( isset( $product_id ) && ! empty( $product_id ) ) {
					$product_type = $product->get_type();
					if ( 'wgm_gift_card' === $product_type ) {
						$cart_html              = '';
						$wps_additional_section = '';
						$product_pricing        = get_post_meta( $product_id, 'wps_wgm_pricing', true );
						if ( isset( $product_pricing ) && ! empty( $product_pricing ) ) {

							$other_settings = wps_wgm_get_plugin_option( 'wps_wgm_other_settings' );

							$use_new_page_layout     = $this->wps_common_fun->wps_wgm_get_template_data( $other_settings, 'wps_wgm_new_gift_card_page_layout' );
							$wps_wgm_preview_disable = $this->wps_common_fun->wps_wgm_get_template_data( $other_settings, 'wps_wgm_additional_preview_disable' );
							if ( 'on' == $use_new_page_layout ) {
								$cart_html .= '<div class="wps_wgm_added_wrapper wps-gc_lay-2">';
							} else {
								$cart_html .= '<div class="wps_wgm_added_wrapper">';
							}

							wp_nonce_field( 'wps_wgm_single_nonce', 'wps_wgm_single_nonce_field' );
							$genaral_settings        = get_option( 'wps_wgm_general_settings', array() );
							$is_group_product        = get_post_meta( $product_id, 'wps_wgm_is_group_gift', true );
							$enable_sent_multiple_gc = $this->wps_common_fun->wps_wgm_get_template_data( $genaral_settings, 'wps_wgm_general_setting_enable_sent_multiple_giftcard' );

							$is_imported_product = get_post_meta( $product_id, 'is_imported', true );
							if ( isset( $product_pricing['type'] ) ) {
								$product_pricing_type = $product_pricing['type'];
								if ( 'wps_wgm_range_price' === $product_pricing_type ) {
									$default_price  = $product_pricing['default_price'];
									$from_price     = $product_pricing['from'];
									$to_price       = $product_pricing['to'];
									$text_box_price = ( $default_price >= $from_price && $default_price <= $to_price ) ? $default_price : $from_price;
										// hooks for discount features.
									do_action( 'wps_wgm_range_price_discount', $product, $product_pricing, $text_box_price );

									if ( wps_wgm_mc_is_handled() ) {
										// Multi-currency: show the range in the shopper's currency.
										list( $from_price, $to_price ) = wps_wgm_mc_range( $from_price, $to_price );
										$default_price                 = round( (float) wps_wgm_mc_amount( $default_price, 'input' ), wc_get_price_decimals() );
										$wps_new_price                 = ( $default_price >= $from_price && $default_price <= $to_price ) ? $default_price : $from_price;
										$cart_html    .= '<p class="wps_wgm_section selected_price_type">
											<label>' . __( 'Enter Price Within Above Range', 'woo-gift-cards-lite' ) . '</label>	
											<input type="text" class="input-text wps_wgm_price" id="wps_wgm_price" name="wps_wgm_price" value="' . esc_attr( wc_format_decimal( $wps_new_price, wc_get_price_decimals() ) ) . '" max="' . esc_attr( wc_format_decimal( $to_price, wc_get_price_decimals() ) ) . '" min="' . esc_attr( wc_format_decimal( $from_price, wc_get_price_decimals() ) ) . '">
											</p>';
									} elseif ( class_exists( 'WCPBC_Pricing_Zone' ) ) {
										if ( wcpbc_the_zone() !== null && wcpbc_the_zone() ) {
											$default_price = wcpbc_the_zone()->get_exchange_rate_price( $default_price );
											$to_price      = wcpbc_the_zone()->get_exchange_rate_price( $to_price );
											$from_price    = wcpbc_the_zone()->get_exchange_rate_price( $from_price );
										}
										$wps_new_price = ( $default_price >= $from_price && $default_price <= $to_price ) ? $default_price : $from_price;
										$cart_html    .= '<p class="wps_wgm_section selected_price_type">
											<label>' . __( 'Enter Price Within Above Range', 'woo-gift-cards-lite' ) . '</label>	
											<input type="text" class="input-text wps_wgm_price" id="wps_wgm_price" name="wps_wgm_price" value="' . $wps_new_price . '" max="' . $to_price . '" min="' . $from_price . '">
											</p>';
									} elseif ( function_exists( 'wps_mmcsfw_admin_fetch_currency_rates_from_base_currency' ) ) {
										$default_price = wps_mmcsfw_admin_fetch_currency_rates_from_base_currency( '', $default_price );
										$to_price      = wps_mmcsfw_admin_fetch_currency_rates_from_base_currency( '', $to_price );
										$from_price    = wps_mmcsfw_admin_fetch_currency_rates_from_base_currency( '', $from_price );
										$wps_new_price = ( $default_price >= $from_price && $default_price <= $to_price ) ? $default_price : $from_price;
										$cart_html    .= '<p class="wps_wgm_section selected_price_type">
											<label>' . __( 'Enter Price Within Above Range', 'woo-gift-cards-lite' ) . '</label>	
											<input type="text" class="input-text wps_wgm_price" id="wps_wgm_price" name="wps_wgm_price" value="' . $wps_new_price . '" max="' . $to_price . '" min="' . $from_price . '">
											</p>';
									} elseif ( class_exists( 'WCML_Multi_Currency_Prices' ) && is_plugin_active( 'gc-addon/gc-addon.php' ) ) {
										$cart_html .= apply_filters( 'wps_wgm_cart_html_wcml', $cart_html, $default_price, $to_price, $from_price );
									} else {
										$wps_new_price = ( $default_price >= $from_price && $default_price <= $to_price ) ? $default_price : $from_price;
										$cart_html    .= '<p class="wps_wgm_section selected_price_type">
											<label>' . __( 'Enter Price Within Above Range', 'woo-gift-cards-lite' ) . '</label>	
											<input type="text" class="input-text wps_wgm_price" id="wps_wgm_price" name="wps_wgm_price" value="' . $wps_new_price . '" max="' . $to_price . '" min="' . $from_price . '">
											</p>';
									}
								}
								if ( 'wps_wgm_default_price' === $product_pricing_type ) {
									$default_price = $product_pricing['default_price'];
									if ( ! wps_wgm_mc_is_handled() && class_exists( 'WCML_Multi_Currency_Prices' ) && is_plugin_active( 'gc-addon/gc-addon.php' ) ) {
										$default_price = apply_filters( 'wps_wgm_price_conversion_wcml', $default_price );
									}
									$cart_html .= '<input type="hidden" class="wps_wgm_price" id="wps_wgm_price" name="wps_wgm_price" value="' . $default_price . '">';
										// hooks for discount features.
									do_action( 'wps_wgm_default_price_discount', $product, $product_pricing );
								}
								if ( 'wps_wgm_selected_price' === $product_pricing_type ) {
									$default_price  = $product_pricing['default_price'];
									$selected_price = $product_pricing['price'];
									if ( ! empty( $selected_price ) ) {
										$label           = __( 'Choose Gift Card Selected Price ', 'woo-gift-cards-lite' );
										$cart_html      .= '<p class="wps_wgm_section selected_price_type">
													<label class="wps_wgc_label">' . $label . '</label><br/>';
										$selected_prices = explode( '|', $selected_price );
										if ( isset( $selected_prices ) && ! empty( $selected_prices ) ) {
											$cart_html .= '<select name="wps_wgm_price" class="wps_wgm_price" id="wps_wgm_price" >';
											foreach ( $selected_prices as $price ) {
												if ( wps_wgm_mc_is_handled() ) {
													$prices = floatval( str_replace( get_option( 'woocommerce_price_decimal_sep' ), '.', $price ) );
													$prices = ( 'incl' === get_option( 'woocommerce_tax_display_shop' ) ) ? wc_get_price_including_tax( $product, array( 'qty' => 1, 'price' => $prices ) ) : wc_get_price_excluding_tax( $product, array( 'qty' => 1, 'price' => $prices ) ); // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound
													$cart_html .= '<option value="' . esc_attr( $price ) . '"' . ( $price == $default_price ? ' selected' : '' ) . '>' . wc_price( wps_wgm_mc_amount( $prices ) ) . '</option>';
												} elseif ( class_exists( 'WCPBC_Pricing_Zone' ) ) {

													if ( wcpbc_the_zone() != null && wcpbc_the_zone() ) {
														$default_price = wcpbc_the_zone()->get_exchange_rate_price( $default_price );
														$prices        = wcpbc_the_zone()->get_exchange_rate_price( $price );
														if ( $prices === $default_price ) {
															$cart_html .= '<option  value="' . $price . '" selected>' . wc_price( $prices ) . '</option>';
														} else {
															$cart_html .= '<option  value="' . $price . '" selected>' . wc_price( $prices ) . '</option>';
														}
													} elseif ( $price == $default_price ) {
															$cart_html .= '<option  value="' . $price . '" selected>' . wc_price( $price ) . '</option>';
													} else {
														$cart_html .= '<option  value="' . $price . '" selected>' . wc_price( $price ) . '</option>';
													}
												} elseif ( function_exists( 'wps_mmcsfw_admin_fetch_currency_rates_from_base_currency' ) ) {
													$default_price = wps_mmcsfw_admin_fetch_currency_rates_from_base_currency( '', $default_price );
													$prices        = wps_mmcsfw_admin_fetch_currency_rates_from_base_currency( '', $price );
													if ( $prices === $default_price ) {
														$cart_html .= '<option  value="' . $price . '" selected>' . wc_price( $prices ) . '</option>';
													} else {
														$cart_html .= '<option  value="' . $price . '" selected>' . wc_price( $prices ) . '</option>';
													}
												} elseif ( class_exists( 'WCML_Multi_Currency_Prices' ) && is_plugin_active( 'gc-addon/gc-addon.php' ) ) {
													$cart_html = apply_filters( 'wps_wgm_cart_html_selected_wcml', $cart_html, $default_price, $price );
												} else {
													$decimal_separator = get_option( 'woocommerce_price_decimal_sep' );
													$prices            = floatval( str_replace( $decimal_separator, '.', $price ) );
													$prices            = ( 'incl' === get_option( 'woocommerce_tax_display_shop' ) ) ?
													wc_get_price_including_tax(
														$product,
														array(
															'qty'   => 1,
															'price' => $prices,
														)
													) :
													wc_get_price_excluding_tax(
														$product,
														array(
															'qty'   => 1,
															'price' => $prices,
														)
													);

													if ( $price == $default_price ) {
														$cart_html .= '<option  value="' . $price . '" selected>' . wc_price( $prices ) . '</option>';
													} else {
														$cart_html .= '<option  value="' . $price . '">' . wc_price( $prices ) . '</option>';
													}
												}
											}
											$cart_html .= '</select>';
										}
											$cart_html .= '</p>';
									}
								}
								if ( 'wps_wgm_user_price' === $product_pricing_type ) {
									$default_price  = $product_pricing['default_price'];
									$min_user_price = $product_pricing['min_user_price'];
										// hooks for discount features.
									do_action( 'wps_wgm_user_price_discount', $product, $product_pricing );
									if ( wps_wgm_mc_is_handled() ) {
										// Multi-currency: the shopper types the amount in their currency.
										$default_price  = wc_format_decimal( wps_wgm_mc_amount( $product_pricing['default_price'], 'input' ), wc_get_price_decimals() );
										$min_user_price = '' !== (string) $min_user_price ? wc_format_decimal( current( wps_wgm_mc_range( $min_user_price, $min_user_price ) ), wc_get_price_decimals() ) : $min_user_price;
										$cart_html     .= '<p class="wps_wgm_section selected_price_type"">
											<label class="wps_wgc_label">' . __( 'Enter Gift Card Price ', 'woo-gift-cards-lite' ) . '</label>	
											<input type="text" class="wps_wgm_price" id="wps_wgm_price" name="wps_wgm_price" min="1" value = ' . esc_attr( $default_price ) . '>
											<span class="wps_wgm_min_user_price">' . __( 'Minimum Price is : ', 'woo-gift-cards-lite' ) . esc_html( $min_user_price ) . '</span></p>';
									} elseif ( class_exists( 'WCPBC_Pricing_Zone' ) ) {
										// price based on country.
										$default_price = $product_pricing['default_price'];
										if ( wcpbc_the_zone() != null && wcpbc_the_zone() ) {
											$default_price = wcpbc_the_zone()->get_exchange_rate_price( $default_price );
										}
										$cart_html .= '<p class="wps_wgm_section selected_price_type"">
											<label class="wps_wgc_label">' . __( 'Enter Gift Card Price ', 'woo-gift-cards-lite' ) . '</label>	
											<input type="text" class="wps_wgm_price" id="wps_wgm_price" name="wps_wgm_price" min="1" value = ' . $default_price . '>
											<span class="wps_wgm_min_user_price">' . __( 'Minimum Price is : ', 'woo-gift-cards-lite' ) . $min_user_price . '</span></p>';
									} elseif ( function_exists( 'wps_mmcsfw_admin_fetch_currency_rates_from_base_currency' ) ) {
										$default_price = $product_pricing['default_price'];
										$default_price = wps_mmcsfw_admin_fetch_currency_rates_from_base_currency( '', $default_price );
										$cart_html    .= '<p class="wps_wgm_section selected_price_type"">
											<label class="wps_wgc_label">' . __( 'Enter Gift Card Price ', 'woo-gift-cards-lite' ) . '</label>	
											<input type="text" class="wps_wgm_price" id="wps_wgm_price" name="wps_wgm_price" min="1" value = ' . $default_price . '>
											<span class="wps_wgm_min_user_price">' . __( 'Minimum Price is : ', 'woo-gift-cards-lite' ) . $min_user_price . '</span></p>';
									} elseif ( class_exists( 'WCML_Multi_Currency_Prices' ) && is_plugin_active( 'gc-addon/gc-addon.php' ) ) {
										$cart_html .= apply_filters( 'wps_wgm_cart_html_user_wcml', $cart_html, $default_price, $min_user_price );
									} else {
										$cart_html .= '<p class="wps_wgm_section selected_price_type"">
											<label class="wps_wgc_label">' . __( 'Enter Gift Card Price ', 'woo-gift-cards-lite' ) . '</label>	
											<input type="text" class="wps_wgm_price" id="wps_wgm_price" name="wps_wgm_price" min="1" value = ' . $default_price . '>
											<span class="wps_wgm_min_user_price">' . __( 'Minimum Price is : ', 'woo-gift-cards-lite' ) . $min_user_price . '</span></p>';
									}
								}
								if ( 'wps_wgm_variable_price' === $product_pricing_type ) {
									?>
									<?php
									$variation_amount = $product_pricing['wps_wgm_variation_price'];
									$varable_text     = $product_pricing['wps_wgm_variation_text'];

									if ( isset( $variation_amount ) && is_array( $variation_amount ) && ! empty( $variation_amount ) ) {
										$wps_price = ( '' != $variation_amount[0] ) ? $variation_amount[0] : 0;
										if ( wps_wgm_mc_is_handled() ) {
											$wps_price = wps_wgm_mc_amount( floatval( str_replace( get_option( 'woocommerce_price_decimal_sep' ), '.', $wps_price ) ) );
										} elseif ( class_exists( 'WCPBC_Pricing_Zone' ) ) {
											if ( wcpbc_the_zone() != null && wcpbc_the_zone() ) {
												$wps_price = wcpbc_the_zone()->get_exchange_rate_price( $wps_price );
											}
										} elseif ( class_exists( 'WCML_Multi_Currency_Prices' ) && is_plugin_active( 'gc-addon/gc-addon.php' ) ) {
											$wps_price = apply_filters( 'wps_wgm_price_conversion_wcml', $wps_price );
										}
										$decimal_separator = get_option( 'woocommerce_price_decimal_sep' );
										$wps_price         = floatval( str_replace( $decimal_separator, '.', $wps_price ) );
										?>
									<p class="wps_wgm_section">
										<span id="wps_wgm_text" class="wps_variable_currency"><?php echo wp_kses( wc_price( $wps_price ), $this->wps_common_fun->wps_allowed_html_tags() ); ?></span>
									</p>
									<p class="wps_wgm_section">
										<select name="wps_wgm_price" class="wps_wgm_price" id="wps_wgm_price">
											<?php
											foreach ( $variation_amount as $key => $value ) {
												if ( isset( $value ) && ! empty( $value ) ) {
													if ( ! wps_wgm_mc_is_handled() && class_exists( 'WCML_Multi_Currency_Prices' ) && is_plugin_active( 'gc-addon/gc-addon.php' ) ) {
														$value = apply_filters( 'wps_wgm_price_conversion_wcml', $value );
													}
													?>
													<option value="<?php echo esc_html( $value ); ?>"><?php echo esc_html( $varable_text[ $key ] ); ?></option>
													<?php
												}
											}
											?>
										</select>
										<input type="hidden" id="wps_wgm_variable_price_description" name="wps_wgm_variable_price_description" value="<?php echo isset( $varable_text[0] ) ? esc_html( $varable_text[0] ) : ''; ?>">
									</p>
										<?php
									}
								}
								$cart_html .= apply_filters( 'wps_wgm_add_price_types', $wps_additional_section, $product, $product_pricing );
							}
							// new layout setting ///////////////////////////////.
							if ( 'on' == $use_new_page_layout ) {
								$wps_display_thumbnail = apply_filters( 'wps_wgm_display_thumbnail', $wps_additional_section, $product_id );
								if ( '' !== $wps_display_thumbnail ) {
									$cart_html   .= $wps_display_thumbnail['html'];
									$choosed_temp = $wps_display_thumbnail['choosen_temp_id'];
								}
							}

							if ( '' == $use_new_page_layout ) {
								$cart_html .= apply_filters( 'wps_wgm_select_date', $wps_additional_section, $product_id );
								$cart_html .= '<p class="wps_wgm_section wps_from">
									<label class="wps_wgc_label">' . __( 'From', 'woo-gift-cards-lite' ) . '</label>	
									<input type="text"  name="wps_wgm_from_name" id="wps_wgm_from_name" class="wps_wgm_from_name" placeholder="' . __( 'Enter the sender name', 'woo-gift-cards-lite' ) . '" required="required">
									</p>';
							}
							if ( 'on' == $use_new_page_layout ) {
								$cart_html .= "<div class='wps_wgm_new_layout_for_from_select' >";
								$cart_html .= apply_filters( 'wps_wgm_select_date', $wps_additional_section, $product_id );
								$cart_html .= '<p class="wps_wgm_section wps_from">
									<label class="wps_wgc_label">' . __( 'From', 'woo-gift-cards-lite' ) . '</label>	
									<input type="text"  name="wps_wgm_from_name" id="wps_wgm_from_name" class="wps_wgm_from_name" placeholder="' . __( 'Enter the sender name', 'woo-gift-cards-lite' ) . '" required="required">
									</p>';
								$cart_html .= '</div>';

							}
							$mail_settings            = get_option( 'wps_wgm_mail_settings', array() );
							$default_giftcard_message = $this->wps_common_fun->wps_wgm_get_template_data( $mail_settings, 'wps_wgm_mail_setting_default_message' );
							$cart_html               .= '<p class="wps_wgm_section wps_message">
							<label class="wps_wgc_label">' . __( 'Gift Message ', 'woo-gift-cards-lite' ) . '</label>	
							<textarea name="wps_wgm_message" id="wps_wgm_message" class="wps_wgm_message">' . $default_giftcard_message . '</textarea>';
							$giftcard_message_length  = $this->wps_common_fun->wps_wgm_get_template_data( $mail_settings, 'wps_wgm_mail_setting_giftcard_message_length' );
							if ( '' == $giftcard_message_length ) {
								$giftcard_message_length = 300;
							}
							$cart_html .= '<span class = "wps_wgm_message_length" >';
							$cart_html .= __( 'Characters: ( ', 'woo-gift-cards-lite' ) . '<span class="wps_box_char">0</span>/' . $giftcard_message_length . ')</span>
							</p>';

							$cart_html                      .= apply_filters( 'wps_wgm_add_notiication_section', $wps_additional_section, $product_id );
							$delivery_settings               = get_option( 'wps_wgm_delivery_settings', true );
							$wps_wgm_delivery_setting_method = $this->wps_common_fun->wps_wgm_get_template_data( $delivery_settings, 'wps_wgm_send_giftcard' );
							if ( ! wps_uwgc_pro_active() ) {
								if ( 'customer_choose' == $wps_wgm_delivery_setting_method || 'shipping' == $wps_wgm_delivery_setting_method ) {
									$wps_wgm_delivery_setting_method = 'Mail to recipient';
								}
							}
								$cart_html     .= '<div class="wps_wgm_section wps_delivery_method">';
									$cart_html .= '<label class = "wps_wgc_label">' . __( 'Delivery Method', 'woo-gift-cards-lite' ) . '</label>';
							if ( ( isset( $wps_wgm_delivery_setting_method ) && 'Mail to recipient' == $wps_wgm_delivery_setting_method ) || ( '' == $wps_wgm_delivery_setting_method ) ) {
								$html       = ( wps_uwgc_pro_active() && 'on' === $enable_sent_multiple_gc && 'yes' !== $is_group_product && 'yes' !== $is_imported_product ) ? '<span class= "wps_wgm_msg_info_multiple_email">' . __( 'Separate multiple addresses with a comma', 'woo-gift-cards-lite' ) . '</span>' : '';
								$cart_html .= '<div class="wps_wgm_delivery_method ">
											<input type="radio" name="wps_wgm_send_giftcard" value="Mail to recipient" class="wps_wgm_send_giftcard" checked="checked" id="wps_wgm_to_email_send" >
											<span class="wps_wgm_method">' . __( 'Mail To Recipient', 'woo-gift-cards-lite' ) . '</span>
											<div class="wps_wgm_delivery_via_email">
												<input type="text"  name="wps_wgm_to_email" id="wps_wgm_to_email" class="wps_wgm_to_email" placeholder="' . __( 'Enter the Recipient Email', 'woo-gift-cards-lite' ) . '">
												' . $html . '
												<input type="text"  name="wps_wgm_to_name_optional" id="wps_wgm_to_name_optional" class="wps_wgm_to_email" placeholder="' . __( 'Enter the Recipient Name', 'woo-gift-cards-lite' ) . '">
												<span class= "wps_wgm_msg_info">' . __( 'We will send it to the recipient\'s email address', 'woo-gift-cards-lite' ) . '</span>
												<span class= "wps_wgm_msg_info_multiple_name"></span>
											</div>
										</div>';
							}
							if ( isset( $wps_wgm_delivery_setting_method ) && 'Downloadable' == $wps_wgm_delivery_setting_method ) {
								$cart_html .= '<div class="wps_wgm_delivery_method">
											<input type="radio" name="wps_wgm_send_giftcard" value="Downloadable" class="wps_wgm_send_giftcard" checked="checked" id="wps_wgm_send_giftcard_download">
											<span class="wps_wgm_method">' . __( 'You Print & Give To Recipient', 'woo-gift-cards-lite' ) . '</span>
											<div class="wps_wgm_delivery_via_buyer">
												<input type="text"  name="wps_wgm_to_email_name" id="wps_wgm_to_download" class="wps_wgm_to_email" placeholder="' . __( 'Enter the Recipient Name', 'woo-gift-cards-lite' ) . '">
												<span class= "wps_wgm_msg_info">' . __( 'After Checkout, you can print your gift card', 'woo-gift-cards-lite' ) . '</span>
											</div>
										</div>';
							}
							$cart_html      .= apply_filters( 'wps_wgm_add_delivery_method', $wps_additional_section, $product_id );
							$cart_html      .= '</div>';
							$cart_html      .= apply_filters( 'wps_wgm_add_section_after_delivery', $wps_additional_section, $product_id );
							$wps_wgm_pricing = get_post_meta( $product_id, 'wps_wgm_pricing', true );
							if ( array_key_exists( 'template', $wps_wgm_pricing ) ) {
								$templateid = $wps_wgm_pricing['template'];
							} else {
								$templateid = $this->wps_common_fun->wps_get_org_selected_template();
							}
							$choosed_temp = '';
							if ( ! wps_uwgc_pro_active() ) {
								if ( '1' < count( $templateid ) ) {
									$wps_get_pro_templates = get_option( 'wps_uwgc_templateid', array() );
									if ( ! empty( $wps_get_pro_templates ) ) {
										$wps_get_lite_temp = array_diff( $templateid, $wps_get_pro_templates );
										if ( ! empty( $wps_get_lite_temp ) ) {
											$wps_index = array_keys( $wps_get_lite_temp )[0];
											if ( 0 !== count( $wps_get_lite_temp ) ) {
												$choosed_temp = $wps_get_lite_temp[ $wps_index ];
											}
										} else {
											$args     = array(
												'post_type' => 'giftcard',
												'posts_per_page' => -1,
												'lang'      => '', // Polylang: all languages; the design is translated at render.
											);
											$loop     = new WP_Query( $args );
											$template = array();
											foreach ( $loop->posts as $key => $value ) {
												$template_id              = $value->ID;
												$template_title           = $value->post_title;
												$template[ $template_id ] = $template_title;
											}
											if ( ! empty( $template ) ) {
												$wps_get_lite_temp = array_diff( array_keys( $template ), $wps_get_pro_templates );
												$wps_index         = array_keys( $wps_get_lite_temp )[0];
												if ( 0 !== count( $wps_get_lite_temp ) ) {
													$choosed_temp = $wps_get_lite_temp[ $wps_index ];
												}
											}
										}
									} else {
										$choosed_temp = $templateid[0];
									}
								} else {
									$choosed_temp = $templateid[0];
								}
							}
							// old layout setting //////////////////////////////////////.

							if ( '' == $use_new_page_layout ) {
								$wps_display_thumbnail = apply_filters( 'wps_wgm_display_thumbnail', $wps_additional_section, $product_id );
								if ( '' !== $wps_display_thumbnail ) {
									$cart_html   .= $wps_display_thumbnail['html'];
									$choosed_temp = $wps_display_thumbnail['choosen_temp_id'];
								}
							}
							// old layout setting //////////////////////////////////////.
							$cart_html .= '<input name="add-to-cart" value="' . $product_id . '" type="hidden" class="wps_wgm_hidden_pro_id">';
							if ( is_array( $templateid ) && ! empty( $templateid ) ) {
								$cart_html .= '<input name="wps_wgm_selected_temp" id="wps_wgm_selected_temp" value="' . $choosed_temp . '" type="hidden">';
							}

							if ( empty( $wps_wgm_preview_disable ) ) {
								$cart_html .= '<span class="mwg_wgm_preview_email"><a id="mwg_wgm_preview_email">' . __( 'PREVIEW', 'woo-gift-cards-lite' ) . '</a></span>';
							}
							$cart_html .= apply_filters( 'wps_wgm_after_preview_section', $wps_additional_section, $product_id );
							$cart_html .= '</div>';
						}
						return $cart_html;
					}
				}
			}
		}
	}

	/**
	 * Sanitize customer-supplied gift card text (To / From / Message / Price description).
	 *
	 * The value is later stored as visible order item meta, which WooCommerce prints through
	 * wp_kses_post(). sanitize_text_field() alone lets through fragments such as "< div ...>"
	 * that kses turns back into real markup, so angle brackets (literal or entity-encoded)
	 * are removed entirely.
	 *
	 * @since 3.2.15
	 * @param string $value      Raw (unslashed) value.
	 * @param int    $max_length Optional maximum length. 0 for no limit.
	 * @return string
	 */
	public function wps_wgm_sanitize_gift_text( $value, $max_length = 0 ) {
		if ( ! is_scalar( $value ) ) {
			return '';
		}
		$value = html_entity_decode( (string) $value, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$value = sanitize_text_field( $value );
		$value = str_ireplace( array( '<', '>', '&lt;', '&gt;' ), '', $value );
		$value = trim( $value );
		if ( $max_length > 0 ) {
			$value = function_exists( 'mb_substr' ) ? mb_substr( $value, 0, $max_length ) : substr( $value, 0, $max_length );
		}
		return $value;
	}

	/**
	 * Get the configured gift card message length limit.
	 *
	 * @since 3.2.15
	 * @return int
	 */
	public function wps_wgm_get_message_max_length() {
		$mail_settings = get_option( 'wps_wgm_mail_settings', array() );
		$length        = $this->wps_common_fun->wps_wgm_get_template_data( $mail_settings, 'wps_wgm_mail_setting_giftcard_message_length' );
		$length        = absint( $length );
		return $length > 0 ? $length : 300;
	}

	/**
	 * Delivery methods a gift card can be sent with.
	 *
	 * @since 3.2.15
	 * @return array
	 */
	public function wps_wgm_get_allowed_delivery_methods() {
		return (array) apply_filters( 'wps_wgm_allowed_delivery_methods', array( 'Mail to recipient', 'Downloadable', 'shipping' ) );
	}

	/**
	 * Check a delivery method against the allowlist.
	 *
	 * @since 3.2.15
	 * @param mixed $method Delivery method.
	 * @return bool
	 */
	public function wps_wgm_is_allowed_delivery_method( $method ) {
		return is_string( $method ) && in_array( $method, $this->wps_wgm_get_allowed_delivery_methods(), true );
	}

	/**
	 * Adds the meta data into the Cart Item.
	 *
	 * @since 1.0.0
	 * @name wps_wgm_woocommerce_add_cart_item_data()
	 * @param   array $the_cart_data  The array of Cart Data.
	 * @param   array $product_id  product Id.
	 * @param   array $variation_id  variation_id.
	 * @return  $the_cart_data
	 * @throws Exception When the gift card amount is invalid or the nonce fails.
	 * @author WP Swings <webmaster@wpswings.com>
	 * @link https://www.wpswings.com/
	 */
	public function wps_wgm_woocommerce_add_cart_item_data( $the_cart_data, $product_id, $variation_id ) {

		$wps_wgc_enable = wps_wgm_giftcard_enable();

		if ( $wps_wgc_enable ) {
			$product_type = WC_Product_Factory::get_product_type( $product_id );
			if ( 'wgm_gift_card' === $product_type || ( isset( $_POST['wps_gift_this_product'] ) && 'on' === $_POST['wps_gift_this_product'] ) ) {
					$wps_field_nonce = isset( $_POST['wps_wgm_single_nonce_field'] ) ? stripcslashes( sanitize_text_field( wp_unslash( $_POST['wps_wgm_single_nonce_field'] ) ) ) : '';
				if ( ! wp_verify_nonce( $wps_field_nonce, 'wps_wgm_single_nonce' ) ) {
					echo '';
				} else {

					// for price based on country.
					$_pricing_raw    = get_post_meta( $product_id, 'wps_wgm_pricing', true );
					$product_pricing = ! empty( $_pricing_raw ) ? $_pricing_raw : get_post_meta( $product_id, 'wps_wgm_pricing_details', true );

					// Multi-currency: store the gift card price in the base currency.
					$wps_mc_price = null;
					if ( isset( $_POST['wps_wgm_price'] ) && '' !== $_POST['wps_wgm_price'] ) {
						$wps_mc_price = wps_wgm_mc_convert(
							sanitize_text_field( wp_unslash( $_POST['wps_wgm_price'] ) ),
							'to_base',
							'add_to_cart',
							array(
								'product_id'   => $product_id,
								'pricing_type' => is_array( $product_pricing ) && isset( $product_pricing['type'] ) ? $product_pricing['type'] : '',
							)
						);
					}
					if ( null !== $wps_mc_price ) {
						$_POST['wps_wgm_price'] = $wps_mc_price;
					} elseif ( class_exists( 'WCPBC_Pricing_Zone' ) ) {
						if ( wcpbc_the_zone() != null && wcpbc_the_zone() ) {
							$product_pricing_type = $product_pricing['type'];
							if ( isset( $_POST['wps_wgm_price'] ) && ! empty( $_POST['wps_wgm_price'] ) ) {
								if ( 'wps_wgm_range_price' == $product_pricing_type || 'wps_wgm_user_price' == $product_pricing_type ) {
									$exchange_rate          = wcpbc_the_zone()->get_exchange_rate();
									$wps_price              = sanitize_text_field( wp_unslash( $_POST['wps_wgm_price'] ) );
									$_POST['wps_wgm_price'] = floatval( $wps_price / $exchange_rate );
								}
							}
						}
					} elseif ( function_exists( 'wps_mmcsfw_admin_fetch_currency_rates_to_base_currency' ) ) {
						$product_pricing_type = $product_pricing['type'];
						$is_customizable      = get_post_meta( $product_id, 'woocommerce_customizable_giftware', true );
						if ( isset( $_POST['wps_wgm_price'] ) && ! empty( $_POST['wps_wgm_price'] ) ) {
							if ( 'wps_wgm_range_price' == $product_pricing_type || 'wps_wgm_user_price' == $product_pricing_type ) {
								$_POST['wps_wgm_price'] = wps_mmcsfw_admin_fetch_currency_rates_to_base_currency( '', sanitize_text_field( wp_unslash( $_POST['wps_wgm_price'] ) ) );
							} elseif ( 'yes' === $is_customizable && 'wps_wgm_selected_price' == $product_pricing_type ) {
								$_POST['wps_wgm_price'] = wps_mmcsfw_admin_fetch_currency_rates_to_base_currency( '', sanitize_text_field( wp_unslash( $_POST['wps_wgm_price'] ) ) );
							}
						}
					} elseif ( class_exists( 'WCML_Multi_Currency_Prices' ) && is_plugin_active( 'gc-addon/gc-addon.php' ) ) {
						$_POST['wps_wgm_price'] = apply_filters( 'wps_wgm_cart_price_wcml', sanitize_text_field( wp_unslash( $_POST['wps_wgm_price'] ) ), $product_id );
						$is_customizable        = get_post_meta( $product_id, 'woocommerce_customizable_giftware', true );
					}
					if ( isset( $_POST['wps_wgm_send_giftcard'] ) && ! empty( $_POST['wps_wgm_send_giftcard'] ) ) {
						if ( isset( $product_pricing ) && ! empty( $product_pricing ) ) {

							if ( isset( $_POST['wps_wgm_to_email'] ) && ! empty( $_POST['wps_wgm_to_email'] ) ) {

								$item_meta['wps_wgm_to_email'] = $this->wps_wgm_sanitize_gift_text( wp_unslash( $_POST['wps_wgm_to_email'] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
							}
							if ( isset( $_POST['wps_wgm_to_email_name'] ) && ! empty( $_POST['wps_wgm_to_email_name'] ) ) {

								$item_meta['wps_wgm_to_email'] = $this->wps_wgm_sanitize_gift_text( wp_unslash( $_POST['wps_wgm_to_email_name'] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
							}
							if ( isset( $_POST['wps_wgm_from_name'] ) && ! empty( $_POST['wps_wgm_from_name'] ) ) {

								$item_meta['wps_wgm_from_name'] = $this->wps_wgm_sanitize_gift_text( wp_unslash( $_POST['wps_wgm_from_name'] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
							}
							if ( isset( $_POST['wps_wgm_message'] ) && ! empty( $_POST['wps_wgm_message'] ) ) {
								$item_meta['wps_wgm_message'] = $this->wps_wgm_sanitize_gift_text( wp_unslash( $_POST['wps_wgm_message'] ), $this->wps_wgm_get_message_max_length() ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
							}
							if ( isset( $_POST['wps_wgm_variable_price_description'] ) && ! empty( $_POST['wps_wgm_variable_price_description'] ) ) {
								$item_meta['wps_wgm_variable_price_description'] = $this->wps_wgm_sanitize_gift_text( wp_unslash( $_POST['wps_wgm_variable_price_description'] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
							}
							if ( isset( $_POST['wps_wgm_send_giftcard'] ) && ! empty( $_POST['wps_wgm_send_giftcard'] ) ) {
								$wps_delivery_method = sanitize_text_field( wp_unslash( $_POST['wps_wgm_send_giftcard'] ) );
								if ( ! $this->wps_wgm_is_allowed_delivery_method( $wps_delivery_method ) ) {
									throw new Exception( esc_html__( 'Invalid gift card delivery method.', 'woo-gift-cards-lite' ) );
								}
								$item_meta['delivery_method'] = $wps_delivery_method;
							}
							if ( isset( $_POST['wps_wgm_price'] ) ) {

								// Normalize locale decimal separators (e.g. "104,70" -> "104.70") so stores using "," as decimal separator work.
								$wps_wgm_price = wc_format_decimal( sanitize_text_field( wp_unslash( $_POST['wps_wgm_price'] ) ) );
								if ( is_array( $product_pricing ) ) {
									foreach ( array( 'default_price', 'from', 'to', 'min_user_price' ) as $wps_price_key ) {
										if ( isset( $product_pricing[ $wps_price_key ] ) && '' !== $product_pricing[ $wps_price_key ] ) {
											$product_pricing[ $wps_price_key ] = wc_format_decimal( $product_pricing[ $wps_price_key ] );
										}
									}
								}

								if ( isset( $product_pricing['type'] ) && 'wps_wgm_default_price' == $product_pricing['type'] ) {
									if ( isset( $product_pricing['default_price'] ) && (float) $product_pricing['default_price'] === (float) $wps_wgm_price ) {
										$item_meta['wps_wgm_price'] = $wps_wgm_price;
									} elseif ( isset( $product_type ) && 'variable' == $product_type ) {
										$item_meta['wps_wgm_price'] = $wps_wgm_price;
									} else {
										$item_meta['wps_wgm_price'] = $product_pricing['default_price'];
									}
								} elseif ( isset( $product_pricing['type'] ) && 'wps_wgm_selected_price' == $product_pricing['type'] ) {

									$price = $product_pricing['price'];
									$price = array_map( 'wc_format_decimal', array_map( 'trim', explode( '|', $price ) ) );
									if ( isset( $price ) && is_array( $price ) ) {
										if ( in_array( (float) $wps_wgm_price, array_map( 'floatval', $price ), true ) ) {
											$item_meta['wps_wgm_price'] = $wps_wgm_price;
										} else {
											$item_meta['wps_wgm_price'] = $product_pricing['default_price'];
										}
									}
								} elseif ( isset( $product_pricing['type'] ) && 'wps_wgm_range_price' == $product_pricing['type'] ) {

									if ( ! is_numeric( $wps_wgm_price ) || (float) $wps_wgm_price > (float) $product_pricing['to'] || (float) $wps_wgm_price < (float) $product_pricing['from'] ) {
										$item_meta['wps_wgm_price'] = $product_pricing['default_price'];
									} else {
										$item_meta['wps_wgm_price'] = $wps_wgm_price;
									}
								} elseif ( isset( $product_pricing['type'] ) && 'wps_wgm_user_price' == $product_pricing['type'] ) {
									// Validate the user defined price server-side: numeric, > 0 and not below the configured minimum.
									$min_user_price = isset( $product_pricing['min_user_price'] ) && is_numeric( $product_pricing['min_user_price'] ) ? floatval( $product_pricing['min_user_price'] ) : 0;
									if ( ! is_numeric( $wps_wgm_price ) || floatval( $wps_wgm_price ) <= 0 || floatval( $wps_wgm_price ) < $min_user_price ) {
										// WC_Cart::add_to_cart() catches this and shows it as an error notice.
										throw new Exception( esc_html__( 'Gift Card price should not be less than the minimum amount.', 'woo-gift-cards-lite' ) );
									}
									$item_meta['wps_wgm_price'] = $wps_wgm_price;
								} else {
									$item_meta['wps_wgm_price'] = $wps_wgm_price;
								}

								// Never allow a non-numeric, zero or negative gift card amount into the cart.
								if ( ! is_numeric( $item_meta['wps_wgm_price'] ) || floatval( $item_meta['wps_wgm_price'] ) <= 0 ) {
									throw new Exception( esc_html__( 'Invalid gift card amount.', 'woo-gift-cards-lite' ) );
								}
							}
							if ( isset( $_POST['wps_wgm_selected_temp'] ) ) {
								$item_meta['wps_wgm_selected_temp'] = absint( wp_unslash( $_POST['wps_wgm_selected_temp'] ) );
							}
							$item_meta                      = apply_filters( 'wps_wgm_add_cart_item_data', $item_meta, $the_cart_data, $product_id, $variation_id );
							$the_cart_data ['product_meta'] = array( 'meta_data' => $item_meta );
						}
					}
				}
			}
		}
		if ( get_option( 'wps_gccoupon_rechargeable_product_id' ) == $product_id ) {
			$recharge_code                          = WC()->session->get( 'gc_recharge_code' );
			$item_meta['recharge_coupon_key_field'] = $recharge_code;
			$the_cart_data['product_meta']          = array( 'meta_data' => $item_meta );
		}
		if ( get_option( 'contributor_product_id' ) == $product_id ) {
			$recharge_code = WC()->session->get( 'gc_recharge_code' );
			if ( isset( $_POST['wps_main_order_id'] ) ) {
				$item_meta['wps_main_order_id'] = absint( wp_unslash( $_POST['wps_main_order_id'] ) );
			}
			if ( isset( $_POST['wps_main_prod_id'] ) ) {
				$item_meta['wps_main_prod_id'] = absint( wp_unslash( $_POST['wps_main_prod_id'] ) );
			}

			$the_cart_data['product_meta'] = array( 'meta_data' => $item_meta );
		}
		return $the_cart_data;
	}
	/**
	 * Nonce verified fucntion.
	 *
	 * @throws Exception If order is invalid.
	 * @param  array $cart_item_key cart_item_key.
	 * @param  int   $product_id product_id.
	 */
	public function wps_nonce_not_verify_add_to_cart( $cart_item_key, $product_id ) {

		$referer = isset( $_SERVER['HTTP_REFERER'] ) ? esc_url( sanitize_text_field( wp_unslash( $_SERVER['HTTP_REFERER'] ) ) ) : '';

		if ( ! $referer || strpos( $referer, get_permalink( $product_id ) ) === false ) {
			return false;
		}

		$product_type = WC_Product_Factory::get_product_type( $product_id );

		if ( 'wgm_gift_card' === $product_type || ( isset( $_POST['wps_gift_this_product'] ) && 'on' === $_POST['wps_gift_this_product'] ) ) {
			$wps_field_nonce = isset( $_POST['wps_wgm_single_nonce_field'] ) ? stripcslashes( sanitize_text_field( wp_unslash( $_POST['wps_wgm_single_nonce_field'] ) ) ) : '';
			if ( ! wp_verify_nonce( $wps_field_nonce, 'wps_wgm_single_nonce' ) ) {
				throw new Exception( esc_html__( 'Sorry, your nonce not verify. Please try again !', 'woo-gift-cards-lite' ) );

			}
		}
	}

	/**
	 * List out the Meta Data into the Cart Items.
	 *
	 * @since 1.0.0
	 * @name wps_wgm_woocommerce_get_item_data()
	 * @param   array $item_meta  New Item Meta.
	 * @param   array $existing_item_meta  existing_item_meta.
	 * @return  $item_meta
	 * @author WP Swings <webmaster@wpswings.com>
	 * @link https://www.wpswings.com/
	 */
	public function wps_wgm_woocommerce_get_item_data( $item_meta, $existing_item_meta ) {

		$wps_wgc_enable = wps_wgm_giftcard_enable();
		if ( $wps_wgc_enable ) {
			if ( isset( $existing_item_meta ['product_meta']['meta_data'] ) ) {
				foreach ( $existing_item_meta['product_meta'] ['meta_data'] as $key => $val ) {

					if ( 'wps_wgm_to_email' == $key ) {
						$item_meta [] = array(
							'name'  => esc_html__( 'To', 'woo-gift-cards-lite' ),
							'value' => esc_html( $this->wps_wgm_sanitize_gift_text( stripslashes( $val ) ) ),
						);
					}
					if ( 'wps_wgm_from_name' == $key ) {
						$item_meta [] = array(
							'name'  => esc_html__( 'From', 'woo-gift-cards-lite' ),
							'value' => esc_html( $this->wps_wgm_sanitize_gift_text( stripslashes( $val ) ) ),
						);
					}
					if ( 'wps_wgm_message' == $key ) {
						$item_meta [] = array(
							'name'  => esc_html__( 'Gift Message', 'woo-gift-cards-lite' ),
							'value' => esc_html( $this->wps_wgm_sanitize_gift_text( stripslashes( $val ) ) ),
						);
					}
					if ( 'delivery_method' == $key ) {
						if ( 'Mail to recipient' == $val ) {
							$val = __( 'Mail to recipient', 'woo-gift-cards-lite' );

						} elseif ( 'Downloadable' == $val ) {
							$val = __( 'Downloadable', 'woo-gift-cards-lite' );
						} elseif ( 'shipping' == $val ) {
							$val = __( 'shipping', 'woo-gift-cards-lite' );

						} else {
							$val = $val;
						}
						$item_meta [] = array(
							'name'  => esc_html__( 'Delivery Method', 'woo-gift-cards-lite' ),
							'value' => stripslashes( $val ),
						);
					}
					if ( 'recharge_coupon_key_field' == $key ) {
						$item_meta[] = array(
							'key'   => __( 'Coupon code', 'woo-gift-cards-lite' ),
							'value' => stripslashes( $val ),
						);
					}
					if ( 'wps_main_order_id' == $key ) {
						$item_meta[] = array(
							'key'   => __( 'Original order', 'woo-gift-cards-lite' ),
							'value' => stripslashes( $val ),
						);
					}
					if ( 'wps_main_prod_id' == $key ) {
						$item_meta[] = array(
							'key'   => __( 'Original product', 'woo-gift-cards-lite' ),
							'value' => stripslashes( $val ),
						);
					}
					$item_meta = apply_filters( 'wps_wgm_get_item_meta', $item_meta, $key, $val );
				}
			}
		}

		return $item_meta;
	}

	/**
	 * Set the Gift Card Price into Cart.
	 *
	 * @since 1.0.0
	 * @name wps_wgm_woocommerce_before_calculate_totals()
	 * @param object $cart  Cart Data.
	 * @author WP Swings <webmaster@wpswings.com>
	 * @link https://www.wpswings.com/
	 */
	public function wps_wgm_woocommerce_before_calculate_totals( $cart ) {
		$wps_wgc_enable = wps_wgm_giftcard_enable();
		if ( $wps_wgc_enable ) {
			if ( isset( $cart ) && ! empty( $cart ) ) {
				foreach ( $cart->cart_contents as $key => $value ) {
					$product_id = $value['product_id'];
					$pro_quant  = $value['quantity'];
					if ( isset( $value['product_meta']['meta_data'] ) ) {
						if ( isset( $value['product_meta']['meta_data']['wps_wgm_price'] ) ) {
							$gift_price = $value['product_meta']['meta_data']['wps_wgm_price'];

							// Multi-currency: the handler decides if the cart line needs converting
							// (the switcher may convert cart prices itself).
							$wps_mc_price = wps_wgm_mc_convert(
								$gift_price,
								'from_base',
								'cart_price',
								array( 'product_id' => $product_id )
							);
							if ( null !== $wps_mc_price ) {
								$gift_price = $wps_mc_price;
							} elseif ( class_exists( 'WCPBC_Pricing_Zone' ) ) {
								if ( wcpbc_the_zone() != null && wcpbc_the_zone() ) {
									$gift_price = wcpbc_the_zone()->get_exchange_rate_price( $gift_price );
								}
							} elseif ( class_exists( 'WCML_Multi_Currency_Prices' ) && is_plugin_active( 'gc-addon/gc-addon.php' ) ) {
								$gift_price = apply_filters( 'wps_wgm_price_conversion_wcml', $gift_price );
							}
							$gift_price = apply_filters( 'wps_wgm_before_calculate_totals', $gift_price, $value );
							// A gift card line must never carry a negative price.
							$gift_price = is_numeric( $gift_price ) ? max( 0, floatval( $gift_price ) ) : 0;
							$value['data']->set_price( $gift_price );
						}
					}
				}
			}
		}
	}

	/**
	 * Displays the Different Price type for Gift Cards into single product page
	 *
	 * @since 1.0.0
	 * @name wps_wgm_woocommerce_get_price_html()
	 * @param string $price_html price.
	 * @param object $product product.
	 * @return $price_html.
	 * @author WP Swings <webmaster@wpswings.com>
	 * @link https://www.wpswings.com/
	 */
	public function wps_wgm_woocommerce_get_price_html( $price_html, $product ) {
		$wps_wgc_enable = wps_wgm_giftcard_enable();
		if ( $wps_wgc_enable ) {
			$product_id   = $product->get_id();
			$product_type = $product->get_type();
			if ( isset( $product_id ) ) {
				if ( 'wgm_gift_card' == $product_type ) {
						$_pricing_raw    = get_post_meta( $product_id, 'wps_wgm_pricing', true );
						$product_pricing = ! empty( $_pricing_raw ) ? $_pricing_raw : get_post_meta( $product_id, 'wps_wgm_pricing_details', true );
					if ( isset( $product_pricing ) && ! empty( $product_pricing ) ) {
						if ( isset( $product_pricing['type'] ) ) {
							$product_pricing_type = $product_pricing['type'];
							$decimal_separator    = get_option( 'woocommerce_price_decimal_sep' );
							if ( 'wps_wgm_default_price' == $product_pricing_type ) {
								$new_price     = '';
								$default_price = $product_pricing['default_price'];
								if ( wps_wgm_mc_is_handled() ) {
									// Multi-currency: keep WooCommerce's price HTML; the switcher converts it.
									$price_html = $price_html;
								} elseif ( ! is_admin() && function_exists( 'wps_mmcsfw_admin_fetch_currency_rates_from_base_currency' ) ) {
									$default_price = wps_mmcsfw_admin_fetch_currency_rates_from_base_currency( '', $default_price );
									$price_html    = wps_mmcsfw_get_custom_currency_symbol( '' ) . $default_price;
								} else {
									$price_html = $price_html;
								}
							}
							if ( 'wps_wgm_range_price' == $product_pricing_type ) {
								$price_html = '';
								$from_price = $product_pricing['from'];
								$from_price = floatval( str_replace( $decimal_separator, '.', $from_price ) );
								$to_price   = $product_pricing['to'];
								$to_price   = floatval( str_replace( $decimal_separator, '.', $to_price ) );

								if ( wps_wgm_mc_is_handled() ) {
									$price_html .= '<ins><span class="woocommerce-Price-amount amount">' . wc_price( wps_wgm_mc_amount( $from_price ) ) . ' - ' . wc_price( wps_wgm_mc_amount( $to_price ) ) . '</span></ins>';
								} elseif ( class_exists( 'WCPBC_Pricing_Zone' ) ) {
									// price based on country.
									if ( wcpbc_the_zone() != null && wcpbc_the_zone() ) {
										$from_price = wcpbc_the_zone()->get_exchange_rate_price( $from_price );
										$to_price   = wcpbc_the_zone()->get_exchange_rate_price( $to_price );
									}
									$price_html .= '<ins><span class="woocommerce-Price-amount amount">' . wc_price( $from_price ) . ' - ' . wc_price( $to_price ) . '</span></ins>';
								} elseif ( ! is_admin() && function_exists( 'wps_mmcsfw_admin_fetch_currency_rates_from_base_currency' ) ) {
									$from_price  = wps_mmcsfw_admin_fetch_currency_rates_from_base_currency( '', $from_price );
									$to_price    = wps_mmcsfw_admin_fetch_currency_rates_from_base_currency( '', $to_price );
									$price_html .= '<ins><span class="woocommerce-Price-amount amount">' . wps_mmcsfw_get_custom_currency_symbol( '' ) . ( $from_price ) . ' - ' . wps_mmcsfw_get_custom_currency_symbol( '' ) . ( $to_price ) . '</span></ins>';
								} elseif ( class_exists( 'WCML_Multi_Currency_Prices' ) && is_plugin_active( 'gc-addon/gc-addon.php' ) ) {
									$price_html .= apply_filters( 'wps_wgm_price_html_wcml', $price_html, $from_price, $to_price );
								} else {
									$price_html .= '<ins><span class="woocommerce-Price-amount amount">' . wc_price( $from_price ) . ' - ' . wc_price( $to_price ) . '</span></ins>';
								}
							}
							if ( 'wps_wgm_selected_price' == $product_pricing_type ) {
								$selected_price = $product_pricing['price'];
								if ( ! empty( $selected_price ) ) {
									$selected_prices = explode( '|', $selected_price );
									$selected_prices = str_replace( $decimal_separator, '.', $selected_prices );
									if ( isset( $selected_prices ) && ! empty( $selected_prices ) ) {
										$price_html  = '';
										$price_html .= '<ins><span class="woocommerce-Price-amount amount">';
										$last_range  = end( $selected_prices );
										if ( wps_wgm_mc_is_handled() ) {
											$wps_tax_incl = ( 'incl' === get_option( 'woocommerce_tax_display_shop' ) );
											$wps_first    = $wps_tax_incl ? wc_get_price_including_tax( $product, array( 'qty' => 1, 'price' => $selected_prices[0] ) ) : wc_get_price_excluding_tax( $product, array( 'qty' => 1, 'price' => $selected_prices[0] ) ); // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound
											$wps_last     = $wps_tax_incl ? wc_get_price_including_tax( $product, array( 'qty' => 1, 'price' => $last_range ) ) : wc_get_price_excluding_tax( $product, array( 'qty' => 1, 'price' => $last_range ) ); // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound
											$price_html  .= wc_price( wps_wgm_mc_amount( $wps_first ) ) . '-' . wc_price( wps_wgm_mc_amount( $wps_last ) ); /* phpcs:ignore WordPress.XSS.EscapeOutput.OutputNotEscaped */
										} elseif ( class_exists( 'WCPBC_Pricing_Zone' ) ) {
											// price based on country.

											if ( wcpbc_the_zone() != null && wcpbc_the_zone() ) {
												$last_range         = wcpbc_the_zone()->get_exchange_rate_price( $last_range );
												$selected_prices[0] = wcpbc_the_zone()->get_exchange_rate_price( $selected_prices[0] );
											}
											$price_html .= wc_price( $selected_prices[0] ) . '-' . wc_price( $last_range ); /* phpcs:ignore WordPress.XSS.EscapeOutput.OutputNotEscaped */
										} elseif ( ! is_admin() && function_exists( 'wps_mmcsfw_admin_fetch_currency_rates_from_base_currency' ) ) {
											$last_range         = wps_mmcsfw_admin_fetch_currency_rates_from_base_currency( '', $last_range );
											$selected_prices[0] = wps_mmcsfw_admin_fetch_currency_rates_from_base_currency( '', $selected_prices[0] );
											$price_html        .= wps_mmcsfw_get_custom_currency_symbol( '' ) . ( $selected_prices[0] ) . '-' . wps_mmcsfw_get_custom_currency_symbol( '' ) . ( $last_range ); /* phpcs:ignore WordPress.XSS.EscapeOutput.OutputNotEscaped */
										} elseif ( class_exists( 'WCML_Multi_Currency_Prices' ) && is_plugin_active( 'gc-addon/gc-addon.php' ) ) {
											$price_html .= apply_filters( 'wps_wgm_price_html_selected', $price_html, $last_range, $selected_prices[0] );
										} else {
											$selected_prices[0] = ( 'incl' === get_option( 'woocommerce_tax_display_shop' ) ) ?
											wc_get_price_including_tax(
												$product,
												array(
													'qty' => 1,
													'price' => $selected_prices[0],
												)
											) :
											wc_get_price_excluding_tax(
												$product,
												array(
													'qty' => 1,
													'price' => $selected_prices[0],
												)
											);

											$last_range = ( 'incl' === get_option( 'woocommerce_tax_display_shop' ) ) ?
											wc_get_price_including_tax(
												$product,
												array(
													'qty' => 1,
													'price' => $last_range,
												)
											) :
											wc_get_price_excluding_tax(
												$product,
												array(
													'qty' => 1,
													'price' => $last_range,
												)
											);

											$price_html .= wc_price( $selected_prices[0] ) . '-' . wc_price( $last_range ); /* phpcs:ignore WordPress.XSS.EscapeOutput.OutputNotEscaped */
										}
										$price_html .= '</span></ins>';
									}
								}
							}
							if ( 'wps_wgm_user_price' === $product_pricing_type ) {
								$price_html = apply_filters( 'wps_wgm_user_price_text', '' );
							}
							if ( 'wps_wgm_variable_price' === $product_pricing_type ) {
								$wps_variation_price = $product_pricing['wps_wgm_variation_price'];
								$decimal_separator   = get_option( 'woocommerce_price_decimal_sep' );
								foreach ( $wps_variation_price as $key => $value ) {
									$value                       = floatval( str_replace( $decimal_separator, '.', $value ) );
									$wps_variation_price[ $key ] = $value;
								}
								if ( isset( $wps_variation_price ) && ! empty( $wps_variation_price ) && is_array( $wps_variation_price ) ) {
									$start_price = min( $wps_variation_price );
									$end_price   = ( max( $wps_variation_price ) == '' ) ? $start_price : max( $wps_variation_price );
									if ( wps_wgm_mc_is_handled() ) {
										$start_price = wps_wgm_mc_amount( $start_price );
										$end_price   = wps_wgm_mc_amount( $end_price );
									} elseif ( class_exists( 'WCPBC_Pricing_Zone' ) ) {
										if ( wcpbc_the_zone() !== null && wcpbc_the_zone() ) {
											$start_price = wcpbc_the_zone()->get_exchange_rate_price( $start_price );
											$end_price   = wcpbc_the_zone()->get_exchange_rate_price( $end_price );
										}
									} elseif ( class_exists( 'WCML_Multi_Currency_Prices' ) && is_plugin_active( 'gc-addon/gc-addon.php' ) ) {
										$start_price = apply_filters( 'wps_wgm_price_conversion_wcml', $start_price );
										$end_price   = apply_filters( 'wps_wgm_price_conversion_wcml', $end_price );
									}
									$start_price = floatval( str_replace( $decimal_separator, '.', $start_price ) );
									$end_price   = floatval( str_replace( $decimal_separator, '.', $end_price ) );

									$start_price = ( 'incl' === get_option( 'woocommerce_tax_display_shop' ) ) ?
									wc_get_price_including_tax(
										$product,
										array(
											'qty'   => 1,
											'price' => $start_price,
										)
									) :
									wc_get_price_excluding_tax(
										$product,
										array(
											'qty'   => 1,
											'price' => $start_price,
										)
									);

									$end_price = ( 'incl' === get_option( 'woocommerce_tax_display_shop' ) ) ?
									wc_get_price_including_tax(
										$product,
										array(
											'qty'   => 1,
											'price' => $end_price,
										)
									) :
									wc_get_price_excluding_tax(
										$product,
										array(
											'qty'   => 1,
											'price' => $end_price,
										)
									);

									$price_html = '<span>' . wc_price( $start_price ) . ' - ' . wc_price( $end_price ) . '</span>';
								}
							}
							if ( 'wps_wgm_selected_with_price_range' === $product_pricing_type ) {
								$price_html = '';
								$from_price = $product_pricing['from'];
								$to_price   = $product_pricing['to'];
								if ( wps_wgm_mc_is_handled() ) {
									$price_html .= '<ins><span class="woocommerce-Price-amount amount">' . wc_price( wps_wgm_mc_amount( $from_price ) ) . ' - ' . wc_price( wps_wgm_mc_amount( $to_price ) ) . '</span></ins>';
								} elseif ( class_exists( 'WCPBC_Pricing_Zone' ) ) {
									// price based on country.
									if ( wcpbc_the_zone() != null && wcpbc_the_zone() ) {
										$from_price = wcpbc_the_zone()->get_exchange_rate_price( $from_price );
										$to_price   = wcpbc_the_zone()->get_exchange_rate_price( $to_price );
									}
									$price_html .= '<ins><span class="woocommerce-Price-amount amount">' . wc_price( $from_price ) . ' - ' . wc_price( $to_price ) . '</span></ins>';
								} elseif ( ! is_admin() && function_exists( 'wps_mmcsfw_admin_fetch_currency_rates_from_base_currency' ) ) {
									$from_price  = wps_mmcsfw_admin_fetch_currency_rates_from_base_currency( '', $from_price );
									$to_price    = wps_mmcsfw_admin_fetch_currency_rates_from_base_currency( '', $to_price );
									$price_html .= '<ins><span class="woocommerce-Price-amount amount">' . wps_mmcsfw_get_custom_currency_symbol( '' ) . ( $from_price ) . ' - ' . wps_mmcsfw_get_custom_currency_symbol( '' ) . ( $to_price ) . '</span></ins>';
								} elseif ( class_exists( 'WCML_Multi_Currency_Prices' ) && is_plugin_active( 'gc-addon/gc-addon.php' ) ) {
									$price_html .= apply_filters( 'wps_wgm_price_html_price_range', $price_html, $from_price, $to_price );
								} else {
									$decimal_separator = get_option( 'woocommerce_price_decimal_sep' );
									$from_price        = floatval( str_replace( $decimal_separator, '.', $from_price ) );
									$to_price          = floatval( str_replace( $decimal_separator, '.', $to_price ) );
									$price_html       .= '<ins><span class="woocommerce-Price-amount amount">' . wc_price( $from_price ) . ' - ' . wc_price( $to_price ) . '</span></ins>';
								}
							}
						}
					}
						$price_html = apply_filters( 'wps_wgm_pricing_html', $price_html, $product, $product_pricing );
				}
			}
		}
		$product_id_to_hide = get_option( 'contributor_product_id' ); // Replace with your actual product ID.

		// Group Gifting contri product price hide ///////.
		if ( $product->get_id() == $product_id_to_hide || get_option( 'gc_expiry_extension_product_id' ) == $product->get_id() ) {

			$price = ''; // Empty string will hide the price.
			return $price;
		}
		return $price_html;
	}

	/**
	 * Handles Coupon Generation process on the order Status Changed process.
	 *
	 * @since 1.0.0
	 * @name wps_wgm_woocommerce_order_status_changed()
	 * @param int    $order_id order Id.
	 * @param string $old_status old status.
	 * @param string $new_status new status.
	 * @author WP Swings <webmaster@wpswings.com>
	 * @link https://www.wpswings.com/
	 */
	public function wps_wgm_woocommerce_order_status_changed( $order_id, $old_status, $new_status ) {

		$order                  = new WC_Order( $order_id );
		$items                  = $order->get_items();
		$coupon_amount_deducted = wps_wgm_hpos_get_meta_data( $order_id, 'wps_wgm_coupon_amount_deducted', true );
		if ( 'deduct' !== $coupon_amount_deducted ) {
			foreach ( $order->get_items( 'coupon' ) as $item_id => $item ) {
				$this->wps_wgm_woocommerce_new_order_item( $item_id, $item, $order_id );
				wps_wgm_hpos_update_meta_data( $order_id, 'wps_wgm_coupon_amount_deducted', 'deduct' );
			}
		}

		foreach ( $items as $item ) {

			$product_id = $item['product_id'];

			$prod_name = $item['name'];
			if ( get_option( 'wps_gccoupon_rechargeable_product_id' ) == $product_id ) {
				$this->wps_add_fund_to_existing_coupon( $order_id, $old_status, $new_status );
			}
			if ( get_option( 'gc_expiry_extension_product_id' ) == $product_id ) {
				$gc_expiry_extension_already = wps_wgm_hpos_get_meta_data( $order_id, 'wps_wgm_expiry_extension_already', true );
				if ( 'send' != $gc_expiry_extension_already ) {
					do_action( 'wps_wgm_expiry_extend_to_existing_coupon', $order_id, $old_status, $new_status );
				}
			}
		}

		$wps_wgm_mail_template_data = array();
		$wps_wgc_enable             = wps_wgm_giftcard_enable();
		if ( $wps_wgc_enable ) {
			if ( $old_status != $new_status ) {
				if ( 'completed' == $new_status || 'processing' == $new_status ) {
					$is_gift_card    = false;
					$datecheck       = true;
					$order_datecheck = true;
					$order           = wc_get_order( $order_id );

					foreach ( $order->get_items() as $item_id => $item ) {
						$product = $item->get_product();
						// for contribution product.
						$ord_product_id = $item->get_product_id();
						$conti_prod_id  = get_option( 'contributor_product_id' );
						if ( $ord_product_id == $conti_prod_id ) {
							$alredaygenerated    = wps_wgm_hpos_get_meta_data( $order_id, 'wps_wgm_order_giftcard', true );
							$alreadygenrated_old = wps_wgm_hpos_get_meta_data( $order_id, 'wps_gw_order_giftcard', true );
							if ( 'send' !== $alredaygenerated || 'send' !== $alreadygenrated_old ) {
								$this->wps_wgm_gc_send_payment_link_to_contributors( $order_id, $old_status, $new_status );
							}
						}
						$wps_gift_product = apply_filters( 'wps_wgm_update_item_meta_as_a_gift', $item, $item_id, $order_id );

						if ( ( isset( $product ) && ! empty( $product ) && is_object( $product ) && $product->is_type( 'wgm_gift_card' ) ) || 'on' === $wps_gift_product ) {
							$is_gift_card = true;
						}
					}
					if ( ! $is_gift_card ) {
						return;
					}

					$mailalreadysend     = wps_wgm_hpos_get_meta_data( $order_id, 'wps_wgm_order_giftcard', true );
					$mailalreadysend_old = wps_wgm_hpos_get_meta_data( $order_id, 'wps_gw_order_giftcard', true );
					if ( 'send' == $mailalreadysend || 'send' == $mailalreadysend_old ) {
						return;
					} else {
						$general_setting        = get_option( 'wps_wgm_general_settings', array() );
						$giftcard_selected_date = $this->wps_common_fun->wps_wgm_get_template_data( $general_setting, 'wps_wgm_general_setting_enable_selected_date' );
						if ( 'on' == $giftcard_selected_date ) {
							wps_wgm_hpos_update_meta_data( $order_id, 'wps_wgm_order_giftcard', 'notsend' );
						}
					}

					$gift_msg                   = '';
					$to                         = '';
					$from                       = '';
					$gift_order                 = false;
					$selected_template          = '';
					$original_price             = 0;
					$variable_price_description = 0;
					$delivery_method            = '';
					$order                      = wc_get_order( $order_id );
					foreach ( $order->get_items() as $item_id => $item ) {
						$mailsend        = false;
						$to_name         = '';
						$woo_ver         = WC()->version;
						$gift_img_name   = '';
						$item_quantity   = wc_get_order_item_meta( $item_id, '_qty', true );
						$product         = $item->get_product();
						$pro_id          = $product->get_id();
						$item_meta_data  = $item->get_meta_data();
						$gift_date_check = false;
						$gift_date       = '';
						$original_price  = 0;

						foreach ( $item_meta_data as $key => $value ) {
							if ( isset( $value->key ) && 'To' == $value->key && ! empty( $value->value ) ) {
								$mailsend = true;
								$to       = $value->value;
							}
							if ( isset( $value->key ) && 'From' == $value->key && ! empty( $value->value ) ) {
								$mailsend = true;
								$from     = $value->value;
							}
							if ( isset( $value->key ) && 'Message' == $value->key && ! empty( $value->value ) ) {
								$mailsend = true;
								$gift_msg = $value->value;
							}
							if ( isset( $value->key ) && 'Delivery Method' == $value->key && ! empty( $value->value ) ) {
								$mailsend        = true;
								$delivery_method = $value->value;
							}
							if ( isset( $value->key ) && 'Original Price' == $value->key && ! empty( $value->value ) ) {
								$mailsend       = true;
								$original_price = $value->value;
							}
							if ( isset( $value->key ) && 'Selected Template' == $value->key && ! empty( $value->value ) ) {
								$mailsend          = true;
								$selected_template = $value->value;
							}
							if ( isset( $value->key ) && 'Variable Price Description' == $value->key && ! empty( $value->value ) ) {
								$mailsend                   = true;
								$variable_price_description = $value->value;
							}
							if ( isset( $value->key ) && ! empty( $value->value ) ) {
								do_action( 'wps_wgm_add_additional_meta', $key, $value );
							}
							if ( isset( $value->key ) && 'Contributor' == $value->key && ! empty( $value->value ) ) {

								$pro_id = $product->get_id();
								wps_wgm_hpos_update_meta_data( $order_id, 'gifting#order', $order_id );

								$order_subtotal = $order->get_subtotal(); // Subtotal including taxes and discounts.

								$group_gift_amt = intval( $order_subtotal );
								$values         = explode( ',', $value->value );

								foreach ( $values  as $value->value ) {
											$conti_prod_id   = get_option( 'contributor_product_id' );
											$conti_prod_link = get_permalink( $conti_prod_id );

											$subject  = 'Contribute your share';
											$message  = "Hello,\n\n";
											$message .= "You are receiving this email to contribute for this  group gift product: : $prod_name.\n";

											$message      .= $conti_prod_link . '?order_id=' . $order_id . '&prod_id=' . $pro_id;
											$copy_link     = $conti_prod_link . '?order_id=' . $order_id . '&prod_id=' . $pro_id;
											$whatsapp_url  = 'https://api.whatsapp.com/send?';
											$whatsapp_url .= 'text=' . urlencode( $copy_link );
											wps_wgm_hpos_update_meta_data( $order_id, 'share#link', $whatsapp_url );
											wps_wgm_hpos_update_meta_data( $order_id, 'copy#link', $copy_link );
											wc_mail( $value->value, $subject, $message );

								}
								wps_wgm_hpos_update_meta_data( $order_id, 'suborder#amttotal', $group_gift_amt );
							}
						}
						$wps_wgm_mail_template_data = array(
							'to'                         => $to,
							'from'                       => $from,
							'gift_msg'                   => $gift_msg,
							'delivery_method'            => $delivery_method,
							'original_price'             => $original_price,
							'selected_template'          => $selected_template,
							'mail_send'                  => $mailsend,
							'product_id'                 => $pro_id,
							'item_id'                    => $item_id,
							'item_quantity'              => $item_quantity,
							'datecheck'                  => $datecheck,
							'variable_price_description' => $variable_price_description,
						);
						wps_wgm_hpos_update_meta_data( $order_id, 'temp_item_id', $item_id );
						$wps_wgm_mail_template_data = apply_filters( 'wps_wgm_mail_templates_data_set', $wps_wgm_mail_template_data, $order->get_items(), $order_id );

						if ( isset( $wps_wgm_mail_template_data['datecheck'] ) && ! $wps_wgm_mail_template_data['datecheck'] ) {
							$order_datecheck = false;
							continue;
						}
						if ( isset( $wps_wgm_mail_template_data['mail_send'] ) && $wps_wgm_mail_template_data['mail_send'] ) {
							$gift_order     = true;
							$inc_tax_status = get_option( 'woocommerce_prices_include_tax', false );
							if ( 'yes' == $inc_tax_status ) {
								$inc_tax_status = true;
							} else {
								$inc_tax_status = false;
							}
							$couponamont = $original_price;

							$wps_wgm_lite = true;
							$wps_wgm_lite = apply_filters( 'wps_wgm_check_coupon_creation_mails', $wps_wgm_mail_template_data, $order_id, $item, $wps_wgm_lite );

							if ( $wps_wgm_lite ) {
								$general_setting        = get_option( 'wps_wgm_general_settings', array() );
								$giftcard_coupon_length = $this->wps_common_fun->wps_wgm_get_template_data( $general_setting, 'wps_wgm_general_setting_giftcard_coupon_length' );
								if ( '' == $giftcard_coupon_length ) {
									$giftcard_coupon_length = 5;
								}
								if ( ! empty( $to ) && ( 'Mail to recipient' == $delivery_method ) ) {
									$recipients = preg_split( '/[\s,]+/', $to, -1, PREG_SPLIT_NO_EMPTY );
								}
								for ( $i = 1; $i <= $item_quantity; $i++ ) {
									if ( isset( $recipients ) && ! empty( $recipients ) ) {
										$to = trim( array_shift( $recipients ) );
									}

									$gift_couponnumber = wps_wgm_coupon_generator( $giftcard_coupon_length );

									if ( $this->wps_common_fun->wps_wgm_create_gift_coupon( $gift_couponnumber, $couponamont, $order_id, $item['product_id'], $to ) ) {
										$todaydate = date_i18n( 'Y-m-d' );

																				$local_expiry_day = get_post_meta( $pro_id, 'wps_wgm_local_setting_giftcard_expiry', true );
										if ( empty( $local_expiry_day ) || 0 == $local_expiry_day ) {
											$expiry_date = $this->wps_common_fun->wps_wgm_get_template_data( $general_setting, 'wps_wgm_general_setting_giftcard_expiry' );
										} else {
											$expiry_date = $local_expiry_day;
										}

										$expirydate_format                                = $this->wps_common_fun->wps_wgm_check_expiry_date( $expiry_date );
										$wps_wgm_common_arr['order_id']                   = $order_id;
										$wps_wgm_common_arr['product_id']                 = $item['product_id'];
										$wps_wgm_common_arr['to']                         = $to;
										$wps_wgm_common_arr['from']                       = $from;
										$wps_wgm_common_arr['gift_couponnumber']          = $gift_couponnumber;
										$wps_wgm_common_arr['gift_msg']                   = $gift_msg;
										$wps_wgm_common_arr['expirydate_format']          = $expirydate_format;
										$wps_wgm_common_arr['couponamont']                = $couponamont;
										$wps_wgm_common_arr['selected_template']          = isset( $selected_template ) ? $selected_template : '';
										$wps_wgm_common_arr['delivery_method']            = $delivery_method;
										$wps_wgm_common_arr['variable_price_description'] = $variable_price_description;
										$wps_wgm_common_arr['item_id']                    = $item_id;
										$wps_wgm_common_arr                               = apply_filters( 'wps_wgm_common_arr_data', $wps_wgm_common_arr, $item, $order );

										$wps_wgm_coupon_code = $this->wps_common_fun->wps_wgm_common_functionality( $wps_wgm_common_arr, $order );
									}
								}
							}
						}
					}

					if ( $gift_order && $order_datecheck ) {
						wps_wgm_hpos_update_meta_data( $order_id, 'wps_wgm_order_giftcard', 'send' );
						$other_settings                               = get_option( 'wps_wgm_other_settings', array() );
						$wps_wgm_enable_auto_complete_gift_card_order = $this->wps_common_fun->wps_wgm_get_template_data( $other_settings, 'wps_wgm_enable_auto_complete_gift_card_order' );
						if ( wps_uwgc_pro_active() && 'on' === $wps_wgm_enable_auto_complete_gift_card_order && $this->wps_common_fun->is_order_gift_card_only( $order_id ) && empty( $order->get_shipping_method() ) ) {
							$order_detail = new WC_Order( $order_id );
							$order_detail->update_status( 'wc-completed', 'Auto Completed via Gift Card.' );
						}
					}
					do_action( 'wps_wgm_action_on_order_status_changed', $order_id, $old_status, $new_status, $wps_wgm_mail_template_data );
				}
			}
		}
	}
	/**
	 * Payment link to contributors.
	 *
	 * @param int    $order_id order_id .
	 * @param string $old_status $old_status.
	 * @param string $new_status $new_status.
	 */
	public function wps_wgm_gc_send_payment_link_to_contributors( $order_id, $old_status, $new_status ) {

		$order = wc_get_order( $order_id );

		foreach ( $order->get_items() as $items => $item_key ) {

			foreach ( $item_key->get_meta_data() as $item_id => $item ) {

				if ( 'Main Product id' == $item->key ) {
					$main_prod_id = $item->value;
				}
				if ( 'Main order id' == $item->key ) {
					$main_ord_id = $item->value;
					$m_key       = 'suborder#' . $main_ord_id;

					wps_wgm_hpos_update_meta_data( $order_id, $m_key, $main_ord_id );
					//
					// Get the order object.
					$current_ord = wc_get_order( $main_ord_id );
					$order       = wc_get_order();

					$meta_key = 'suborder#' . $main_ord_id;
					if ( OrderUtil::custom_orders_table_usage_is_enabled() ) {
						// HPOS Enabled.
						$orders = wc_get_orders(
							array(
								'limit'    => -1,
								'status'   => array_keys( wc_get_order_statuses() ),
								'meta_key' => $meta_key, // Replace with your custom field key.
								'type'     => wc_get_order_types(),
							)
						);
					} else {
						$args   = array(
							'post_type'      => 'shop_order',
							'post_status'    => 'any',
							'posts_per_page' => -1,
							'meta_key'       => $meta_key, // Replace with your custom field key.
						);
						$orders = get_posts( $args );
					}
					$main_pord_ord = wc_get_order( $main_ord_id );
					$main_prod_amt = intval( $main_pord_ord->get_subtotal() );

					$total_suborder_amout = 0;
					// Loop through the orders and display relevant data.

					foreach ( $orders as $order ) {
						if ( OrderUtil::custom_orders_table_usage_is_enabled() ) {
							$order_sub_id = $order->get_id();
						} else {
							$order_sub_id = $order->ID;
						}
						$ord            = wc_get_order( $order_sub_id );
						$product_amount = $ord->get_subtotal();
						if ( $product_amount ) {

							$total_suborder_amout = $total_suborder_amout + $product_amount;
						}
					}
					wps_wgm_hpos_update_meta_data( $main_ord_id, 'suborder#amttotal', intval( $total_suborder_amout ) + intval( $main_prod_amt ) );

				}
			}
		}
	}

	/**
	 * Adding fund to copon .
	 *
	 * @param int    $order_id order Id.
	 * @param string $old_status old status.
	 * @param string $new_status new status.
	 */
	public function wps_add_fund_to_existing_coupon( $order_id, $old_status, $new_status ) {

		if ( $old_status != $new_status ) {

			if ( 'completed' == $new_status || 'processing' == $new_status ) {
				$order = wc_get_order( $order_id );

				foreach ( $order->get_items() as $item => $value ) {
					foreach ( $value->get_meta_data() as $key => $data ) {
						$coupon_code = $data->value;

						// Get the coupon object.
						$coupon = new WC_Coupon( $coupon_code );

						// Recharge-only validity: existence, expiry, usage limit, enabled flag.
						$wps_coupon_id   = $coupon->get_id();
						$wps_expires_at  = $coupon->get_date_expires();
						$wps_usage_limit = (int) $coupon->get_usage_limit();
						$wps_usage_count = (int) $coupon->get_usage_count();
						$wps_enabled     = get_post_meta( $wps_coupon_id, '_wps_giftcard_enabled', true );

						$wps_is_rechargeable = ( $wps_coupon_id > 0 )
							&& ( ! $wps_expires_at || $wps_expires_at->getTimestamp() > time() )
							&& ( 0 === $wps_usage_limit || $wps_usage_count < $wps_usage_limit )
							&& ( 'no' !== $wps_enabled );

						// Multi-currency: the amount paid is in the order currency; the balance is in base.
						$wps_mc_topup = $wps_is_rechargeable ? wps_wgm_mc_convert(
							max( 0, $value->get_total() ),
							'to_base',
							'recharge',
							array(
								'currency'  => $order->get_currency(),
								'order_id'  => $order_id,
								'coupon_id' => $wps_coupon_id,
							)
						) : null;

						if ( $wps_is_rechargeable && null !== $wps_mc_topup ) {
							// The loaded coupon may hold amounts the switcher converted to the shopper's
							// currency, so add to the stored base balance and save only that.
							$wps_balance = (float) str_replace( wc_get_price_decimal_separator(), '.', (string) get_post_meta( $wps_coupon_id, 'coupon_amount', true ) );
							wps_wgm_update_coupon_amount_with_context(
								$wps_coupon_id,
								round( $wps_balance + $wps_mc_topup, wc_get_price_decimals() ),
								'recharge',
								'checkout',
								array( 'order_id' => $order_id )
							);
						} elseif ( $wps_is_rechargeable ) {

							// Security Fix CVE-2026-19436: Use actual amount paid, not pre-discount subtotal.
							// Calculate recharge amount from actual item total after discounts.
							$item_total = $value->get_total(); // Actual amount paid after all discounts.
							$total      = max( 0, $item_total ) + $coupon->get_amount();
							$coupon->set_amount( $total );
							// Transaction log: label the top-up as a recharge.
							$wps_wgm_tx_context = class_exists( 'Wps_Wgm_Transactions' );
							if ( $wps_wgm_tx_context ) {
								Wps_Wgm_Transactions::set_context(
									'recharge',
									array(
										'coupon_id' => $wps_coupon_id,
										'order_id'  => $order_id,
										'source'    => 'checkout',
									)
								);
							}
							try {
								// Save the changes.
								$coupon->save();
							} finally {
								if ( $wps_wgm_tx_context ) {
									Wps_Wgm_Transactions::clear_context();
								}
							}
						} else {
							/* translators: %s: coupon_code */
							echo esc_html( sprintf( __( 'Coupon %s is not available.', 'woo-gift-cards-lite' ), $coupon_code ) );
						}
					}
				}
			}
		}
	}
	/**
	 * Hide coupon feilds from cart page if only giftcard products are there
	 *
	 * @since 1.0.0
	 * @name wps_wgm_hidding_coupon_field_on_cart
	 * @param bool $enabled boolean return.
	 * @return $enabled.
	 * @author WP Swings <webmaster@wpswings.com>
	 * @link https://www.wpswings.com/
	 */
	public function wps_wgm_hidding_coupon_field_on_cart( $enabled ) {
		$bool        = false;
		$bool2       = false;
		$is_checkout = false;
		if ( is_cart() || is_checkout() ) {
			if ( ! empty( WC()->cart ) ) {
				foreach ( WC()->cart->get_cart() as $cart_item_key => $cart_item ) {
					$_product = wc_get_product( $cart_item['product_id'] );
					if ( $_product->is_type( 'wgm_gift_card' ) ) {
						$bool = true;
					} else {
						$bool2 = true;
					}
				}
			}
		}
		if ( $bool && is_cart() && ! $bool2 ) {
			$enabled = false;
		} elseif ( ! $bool && $bool2 && is_cart() ) {
			$enabled = true;
		} elseif ( $bool && $bool2 ) {
			$enabled = true;
		} elseif ( $bool && is_checkout() && ! $bool2 ) {
			$enabled = false;
		} elseif ( ! $bool && $bool2 && is_checkout() ) {
			$enabled = true;
		}
		return $enabled;
	}

	/**
	 * Hide order meta fields from thankyou page and email template.
	 *
	 * @since 1.0.0
	 * @name wps_wgm_woocommerce_hide_order_metafields()
	 * @param array $formatted_meta formatted_meta.
	 * @return $temp_metas.
	 * @author WP Swings <webmaster@wpswings.com>
	 * @link https://www.wpswings.com/
	 */
	public function wps_wgm_woocommerce_hide_order_metafields( $formatted_meta ) {
		$temp_metas = array();
		if ( isset( $formatted_meta ) && ! empty( $formatted_meta ) && is_array( $formatted_meta ) ) {
			foreach ( $formatted_meta as $key => $meta ) {
				if ( isset( $meta->key ) && ! in_array( $meta->key, array( 'Original Price', 'Selected Template' ) ) ) {

					$temp_metas[ $key ] = $meta;
				}
			}
			$temp_metas = apply_filters( 'wps_wgm_hide_order_metafields', $temp_metas, $formatted_meta );
			return $temp_metas;
		} else {
			return $formatted_meta;
		}
	}

	/**
	 * Adds the Order-item-meta inside the each gift card orders.
	 *
	 * @since 1.0.0
	 * @name wps_wgm_woocommerce_checkout_create_order_line_item()
	 * @param object $item item object.
	 * @param string $cart_key cart key.
	 * @param array  $values cart values.
	 * @author WP Swings <webmaster@wpswings.com>
	 * @link https://www.wpswings.com/
	 */
	public function wps_wgm_woocommerce_checkout_create_order_line_item( $item, $cart_key, $values ) {

		$wps_wgc_enable = wps_wgm_giftcard_enable();

		if ( $wps_wgc_enable ) {
			if ( isset( $values ['product_meta'] ) ) {
				foreach ( $values ['product_meta'] ['meta_data'] as $key => $val ) {

					if ( $val ) {
						if ( 'wps_wgm_to_email' == $key ) {
							$item->add_meta_data( 'To', $this->wps_wgm_sanitize_gift_text( stripslashes( $val ) ) );
						}
						if ( 'wps_wgm_from_name' == $key ) {
							$item->add_meta_data( 'From', $this->wps_wgm_sanitize_gift_text( stripslashes( $val ) ) );
						}
						if ( 'wps_wgm_message' == $key ) {
							$item->add_meta_data( 'Message', $this->wps_wgm_sanitize_gift_text( stripslashes( $val ), $this->wps_wgm_get_message_max_length() ) );
						}
						if ( 'wps_wgm_price' == $key ) {
							$item->add_meta_data( 'Original Price', wc_format_decimal( stripslashes( $val ) ) );
						}
						if ( 'delivery_method' == $key && $this->wps_wgm_is_allowed_delivery_method( $val ) ) {
							$item->add_meta_data( 'Delivery Method', $val );
						}
						if ( 'wps_wgm_selected_temp' == $key ) {
							$item->add_meta_data( 'Selected Template', absint( $val ) );
						}
						if ( 'wps_wgm_variable_price_description' == $key ) {
							$item->add_meta_data( 'Variable Price Description', $this->wps_wgm_sanitize_gift_text( stripslashes( $val ) ) );
						}
						if ( 'recharge_coupon_key_field' == $key ) {
							$item->add_meta_data( 'Coupon code', stripslashes( $val ) );
						}
						if ( 'wps_main_order_id' == $key ) {
							$item->add_meta_data( 'Main order id', absint( $val ) );
						}
						if ( 'wps_main_prod_id' == $key ) {
							$item->add_meta_data( 'Main Product id', absint( $val ) );
						}
						do_action( 'wps_wgm_checkout_create_order_line_item', $item, $key, $val );
					}
				}
			}
		}
	}

	/**
	 * Removes Add to cart button and Adds View Card Button.
	 *
	 * @since 1.0.0
	 * @name wps_wgm_woocommerce_loop_add_to_cart_link()
	 * @param string $link add link.
	 * @param object $product product.
	 * @return $link.
	 * @author WP Swings <webmaster@wpswings.com>
	 * @link https://www.wpswings.com/
	 */
	public function wps_wgm_woocommerce_loop_add_to_cart_link( $link, $product ) {
		$wps_wgc_enable = wps_wgm_giftcard_enable();
		if ( $wps_wgc_enable ) {
			$product_id   = $product->get_id();
			$product_type = $product->get_type();
			if ( isset( $product_id ) ) {
				if ( 'wgm_gift_card' == $product_type ) {
					$product_pricing = get_post_meta( $product_id, 'wps_wgm_pricing', true );
					if ( isset( $product_pricing ) && ! empty( $product_pricing ) ) {
						$link = sprintf(
							'<a rel="nofollow" href="%s" class="%s">%s</a>',
							esc_url( get_the_permalink() ),
							esc_attr( isset( $class ) ? $class : 'button wps_gc_button' ),
							esc_html( apply_filters( 'wps_wgm_view_card_text', __( 'VIEW CARD', 'woo-gift-cards-lite' ) ) )
						);
					}
					$link = apply_filters( 'wps_wgm_loop_add_to_cart_link', $link, $product );
				} elseif ( get_option( 'gc_expiry_extension_product_id' ) == $product_id ) {
					$link = sprintf(
						'<a rel="nofollow" href="%s" class="%s">%s</a>',
						esc_url( get_the_permalink() ),
						esc_attr( isset( $class ) ? $class : 'button wps_gc_button' ),
						esc_html( apply_filters( 'wps_wgm_view_card_text', __( 'VIEW CARD', 'woo-gift-cards-lite' ) ) )
					);
				}
			}
		}
		return $link;
	}

	/**
	 * Enable the Taxes for Gift Card if the required setting is enabled
	 *
	 * @since 1.0.0
	 * @name wps_wgm_woocommerce_product_is_taxable()
	 * @param bool   $taxable taxable.
	 * @param object $product product.
	 * @return $taxable.
	 * @author WP Swings <webmaster@wpswings.com>
	 * @link https://www.wpswings.com/
	 */
	public function wps_wgm_woocommerce_product_is_taxable( $taxable, $product ) {
		$wps_wgc_enable = wps_wgm_giftcard_enable();
		if ( $wps_wgc_enable ) {
			$genaral_settings        = get_option( 'wps_wgm_general_settings', array() );
			$giftcard_tax_cal_enable = $this->wps_common_fun->wps_wgm_get_template_data( $genaral_settings, 'wps_wgm_general_setting_tax_cal_enable' );
			if ( ! isset( $giftcard_tax_cal_enable ) || empty( $giftcard_tax_cal_enable ) ) {
				$giftcard_tax_cal_enable = 'off';
			}
			if ( 'off' == $giftcard_tax_cal_enable ) {
				$product_id   = $product->get_id();
				$product_type = $product->get_type();
				if ( 'wgm_gift_card' == $product_type ) {
					$taxable = false;
				}
			}
		}
		return $taxable;
	}

	/**
	 * Set the error notice div on single product page
	 *
	 * @since 1.0.0
	 * @name wps_wgm_woocommerce_before_main_content()
	 * @author WP Swings <webmaster@wpswings.com>
	 * @link https://www.wpswings.com/
	 */
	public function wps_wgm_woocommerce_before_main_content() {
		global $post;
		if ( isset( $post->ID ) ) {
			$product_id         = $post->ID;
			$product_type       = WC_Product_Factory::get_product_type( $product_id );
			$sell_as_a_giftcard = get_post_meta( $product_id, '_sell_as_a_giftcard' );
			if ( 'wgm_gift_card' === $product_type || ( isset( $sell_as_a_giftcard[0] ) && 'yes' === $sell_as_a_giftcard[0] ) ) {
				?>
				<div class="woocommerce-error" id="wps_wgm_error_notice" style="display:none;"></div>
				<?php
			}
		}
	}

	/**
	 * Show/Hide Gift Card product from shop page depending upon the required setting.
	 *
	 * @since 1.0.0
	 * @name wps_wgm_woocommerce_product_query()
	 * @param object $query query.
	 * @param object $query_object query object.
	 * @author WP Swings <webmaster@wpswings.com>
	 * @link https://www.wpswings.com/
	 */
	public function wps_wgm_woocommerce_product_query( $query, $query_object ) {
		$wps_wgc_enable = wps_wgm_giftcard_enable();
		if ( $wps_wgc_enable ) {
			$genaral_settings   = get_option( 'wps_wgm_general_settings', array() );
			$giftcard_shop_page = $this->wps_common_fun->wps_wgm_get_template_data( $genaral_settings, 'wps_wgm_general_setting_shop_page_enable' );
			if ( ! isset( $giftcard_shop_page ) || empty( $giftcard_shop_page ) ) {
				$giftcard_shop_page = 'off';
			}
			if ( 'on' != $giftcard_shop_page ) {
				if ( is_shop() ) {
					$args          = array(
						'post_type'      => 'product',
						'posts_per_page' => -1,
						'meta_key'       => 'wps_wgm_pricing',
					);
					$gift_products = array();
					$loop          = new WP_Query( $args );
					if ( $loop->have_posts() ) :
						while ( $loop->have_posts() ) :
							$loop->the_post();
							global $product;
							$product_id   = $loop->post->ID;
							$product_type = WC_Product_Factory::get_product_type( $product_id );
							if ( 'wgm_gift_card' == $product_type ) {
								$gift_products[] = $product_id;
							}
						endwhile;
					endif;
					$query->set( 'post__not_in', $gift_products );
				}
			}
		}
	}

	/**
	 * Adjust the Gift Card Amount, when it has been applied to any product for getting discount
	 *
	 * @since 1.0.0
	 * @name wps_wgm_woocommerce_new_order_item()
	 * @param  int    $item_id item_id.
	 * @param  object $item item.
	 * @param  int    $order_id order_id.
	 * @author WP Swings <webmaster@wpswings.com>
	 * @link https://www.wpswings.com/
	 */
	public function wps_wgm_woocommerce_new_order_item( $item_id, $item, $order_id ) {

		if ( get_class( $item ) == 'WC_Order_Item_Coupon' ) {

			$coupon_code = $item->get_code();
			$the_coupon  = new WC_Coupon( $coupon_code );
			$coupon_id   = $the_coupon->get_id();
			if ( isset( $coupon_id ) ) {
				$rate = 1;
				// price based on country.
				if ( class_exists( 'WCPBC_Pricing_Zone' ) ) {

					if ( wcpbc_the_zone() != null && wcpbc_the_zone() ) {

						$rate = wcpbc_the_zone()->get_exchange_rate();
					}
				}
				$giftcardcoupon = get_post_meta( $coupon_id, 'wps_wgm_giftcard_coupon', true );
				// Transaction log: label the deduction below (and Pro's offline-card deduction) as a redemption.
				$wps_wgm_tx_context = class_exists( 'Wps_Wgm_Transactions' );
				if ( $wps_wgm_tx_context ) {
					Wps_Wgm_Transactions::set_context(
						'redeemed',
						array(
							'coupon_id' => $coupon_id,
							'order_id'  => $order_id,
							'source'    => 'checkout',
						)
					);
				}
				try {
					if ( ! empty( $giftcardcoupon ) ) {

						if ( apply_filters( 'wps_wgm_subscription_renewal_order_coupon', false, $order_id, $the_coupon ) ) {
							return;
						}
						$wps_wgm_discount     = $item->get_discount();
						$wps_wgm_discount_tax = $item->get_discount_tax();
						$amount               = get_post_meta( $coupon_id, 'coupon_amount', true );
						$decimal_separator    = get_option( 'woocommerce_price_decimal_sep' );
						$amount               = floatval( str_replace( $decimal_separator, '.', $amount ) );

						$total_discount = $this->wps_common_fun->wps_wgm_calculate_coupon_discount( $wps_wgm_discount, $wps_wgm_discount_tax );

						// Multi-currency: the discount is in the order currency; the balance is in base.
						$wps_mc_discount = wps_wgm_mc_convert(
							$total_discount,
							'to_base',
							'redeem',
							array(
								'currency'  => wps_wgm_get_order_currency( $order_id ),
								'order_id'  => $order_id,
								'coupon_id' => $coupon_id,
							)
						);
						if ( null !== $wps_mc_discount ) {
							$total_discount = $wps_mc_discount;
						} else {
							$total_discount = $total_discount / $rate;

							if ( function_exists( 'wps_mmcsfw_admin_fetch_currency_rates_to_base_currency' ) ) {
								$from_currency  = wps_wgm_get_order_currency( $order_id );
								$total_discount = wps_mmcsfw_admin_fetch_currency_rates_to_base_currency( $from_currency, $total_discount );
							}
						}

						if ( $amount < $total_discount ) {
							$remaining_amount = 0;
						} else {
							$remaining_amount = $amount - $total_discount;
							$remaining_amount = round( $remaining_amount, 2 );
						}
						update_post_meta( $coupon_id, 'coupon_amount', $remaining_amount );
						// Remember exactly what was taken, in base currency, so a cancel or refund gives
						// back the same amount whatever the exchange rate is by then (giftware#724).
						wc_update_order_item_meta( $item_id, '_wps_wgm_base_deducted', wc_format_decimal( max( 0, $amount - $remaining_amount ), 4 ) );
						do_action( 'wps_wgm_send_mail_remaining_amount', $coupon_id, $remaining_amount );
						do_action( 'wps_wgm_send_mail_to_sender', $coupon_code, $the_coupon, $order_id );
					} else {
						do_action( 'wps_wgm_offline_giftcard_coupon', $coupon_id, $item );
					}
					do_action( 'wps_wgm_coupon_reporting_with_order', $coupon_id, $item, $total_discount, $remaining_amount );
				} finally {
					if ( $wps_wgm_tx_context ) {
						Wps_Wgm_Transactions::clear_context();
					}
				}
			}
		}
	}

	/**
	 * Disable the Shipping fee if there is only Gift Card Product
	 *
	 * @since 1.0.0
	 * @name wps_wgm_wc_shipping_enabled()
	 * @param bool $enable enable.
	 * @return $enable.
	 * @author WP Swings <webmaster@wpswings.com>
	 * @link https://www.wpswings.com/
	 */
	public function wps_wgm_wc_shipping_enabled( $enable ) {
		$wps_wgc_enable = wps_wgm_giftcard_enable();

		if ( CartCheckoutUtils::is_cart_block_default() || CartCheckoutUtils::is_checkout_block_default() ) {
			if ( ( true ) && $wps_wgc_enable ) {
				global $woocommerce;
				$gift_bool      = false;
				$other_bool     = false;
				$gift_bool_ship = false;
				if ( $enable ) {
					if ( isset( WC()->cart ) && ! empty( WC()->cart ) ) {

						foreach ( WC()->cart->get_cart() as $cart_item_key => $cart_item ) {

							$_product     = apply_filters( 'woocommerce_cart_item_product', $cart_item['data'], $cart_item, $cart_item_key );
							$product_id   = apply_filters( 'woocommerce_cart_item_product_id', $cart_item['product_id'], $cart_item, $cart_item_key );
							$product_type = $_product->get_type();
							if ( isset( $cart_item['product_meta'] ) ) {
								if ( 'wgm_gift_card' == $product_type || ( isset( $cart_item['product_meta']['meta_data']['sell_as_a_gc'] ) && 'on' === $cart_item['product_meta']['meta_data']['sell_as_a_gc'] ) ) {
									if ( 'Mail to recipient' == $cart_item['product_meta']['meta_data']['delivery_method'] || 'Downloadable' == $cart_item['product_meta']['meta_data']['delivery_method'] ) {
										$gift_bool = true;
									} elseif ( 'shipping' == $cart_item['product_meta']['meta_data']['delivery_method'] ) {
										$gift_bool_ship = true;
									}
								} elseif ( ! $cart_item['data']->is_virtual() ) {
									$other_bool = true;
								}
							} elseif ( ! $cart_item['data']->is_virtual() ) {
								$other_bool = true;
							}
						}

						if ( $gift_bool && ! $gift_bool_ship && ! $other_bool ) {
							$enable = false;
						} else {
							$enable = true;
						}
					}
				}
			}
		} elseif ( ( is_cart() || is_checkout() ) && $wps_wgc_enable ) {
				global $woocommerce;
				$gift_bool      = false;
				$other_bool     = false;
				$gift_bool_ship = false;
			if ( $enable ) {
				if ( isset( WC()->cart ) && ! empty( WC()->cart ) ) {
					foreach ( WC()->cart->get_cart() as $cart_item_key => $cart_item ) {
						$_product     = apply_filters( 'woocommerce_cart_item_product', $cart_item['data'], $cart_item, $cart_item_key );
						$product_id   = apply_filters( 'woocommerce_cart_item_product_id', $cart_item['product_id'], $cart_item, $cart_item_key );
						$product_type = $_product->get_type();
						if ( isset( $cart_item['product_meta'] ) ) {
							if ( 'wgm_gift_card' == $product_type || ( isset( $cart_item['product_meta']['meta_data']['sell_as_a_gc'] ) && 'on' === $cart_item['product_meta']['meta_data']['sell_as_a_gc'] ) ) {
								if ( 'Mail to recipient' == $cart_item['product_meta']['meta_data']['delivery_method'] || 'Downloadable' == $cart_item['product_meta']['meta_data']['delivery_method'] ) {
									$gift_bool = true;
								} elseif ( 'shipping' == $cart_item['product_meta']['meta_data']['delivery_method'] ) {
									$gift_bool_ship = true;
								}
							} elseif ( ! $cart_item['data']->is_virtual() ) {
								$other_bool = true;
							}
						} elseif ( ! $cart_item['data']->is_virtual() ) {
							$other_bool = true;
						}
					}
					if ( $gift_bool && ! $gift_bool_ship && ! $other_bool ) {
						$enable = false;
					} else {
						$enable = true;
					}
				}
			}
		}
		return $enable;
	}

	/**
	 * Create the Thickbox Query
	 *
	 * @since 1.0.0
	 * @name wps_wgm_preview_thickbox_rqst
	 * @author WP Swings <webmaster@wpswings.com>
	 * @link https://www.wpswings.com/
	 */
	public function wps_wgm_preview_thickbox_rqst() {
		check_ajax_referer( 'wps-wgc-verify-nonce', 'wps_nonce' );
		$_POST['wps_wgc_preview_email'] = 'wps_wgm_single_page_popup';
		$_POST['tempId']                = isset( $_POST['tempId'] ) ? stripcslashes( sanitize_text_field( wp_unslash( $_POST['tempId'] ) ) ) : '';
		$_POST                          = apply_filters( 'wps_wgm_upload_giftcard_image', $_POST );
		$_POST['message']               = isset( $_POST['message'] ) ? stripcslashes( sanitize_text_field( wp_unslash( $_POST['message'] ) ) ) : '';
		$_POST['width']                 = '630';
		$_POST['height']                = '530';
		$_POST['TB_iframe']             = true;
		$query                          = http_build_query( wp_unslash( $_POST ) );
		$ajax_url                       = home_url( "?$query" );
		echo esc_attr( $ajax_url );
		wp_die();
	}
	/**
	 * Show the Preview Email Template for SIngle Product Page inside the thickbox
	 *
	 * @since 1.0.0
	 * @name wps_wgc_preview_email
	 * @author WP Swings <webmaster@wpswings.com>
	 * @link https://www.wpswings.com/
	 */
	public function wps_wgm_preview_email_on_single_page() {
		$secure_nonce      = wp_create_nonce( 'wps-gc-auth-nonce' );
		$id_nonce_verified = wp_verify_nonce( $secure_nonce, 'wps-gc-auth-nonce' );
		if ( ! $id_nonce_verified ) {
				wp_die( esc_html__( 'Nonce Not verified', 'woo-gift-cards-lite' ) );
		}
		if ( isset( $_GET['wps_wgc_preview_email'] ) && 'wps_wgm_single_page_popup' == $_GET['wps_wgc_preview_email'] ) {

			$product_id                     = isset( $_GET['product_id'] ) ? sanitize_text_field( wp_unslash( $_GET['product_id'] ) ) : '';
			$_pricing_raw                   = get_post_meta( $product_id, 'wps_wgm_pricing', true );
			$product_pricing                = ! empty( $_pricing_raw ) ? $_pricing_raw : get_post_meta( $product_id, 'wps_wgm_pricing_details', true );
			$product_pricing_type           = $product_pricing['type'];
			$general_setting                = get_option( 'wps_wgm_general_settings', array() );
			$giftcard_coupon_length_display = $this->wps_common_fun->wps_wgm_get_template_data( $general_setting, 'wps_wgm_general_setting_giftcard_coupon_length' );
			if ( '' == $giftcard_coupon_length_display ) {
				$giftcard_coupon_length_display = 5;
			}
			$password = '';
			for ( $i = 0;$i < $giftcard_coupon_length_display;$i++ ) {
				$password .= 'x';
			}
			$giftcard_prefix = $general_setting['wps_wgm_general_setting_giftcard_prefix'];
			$coupon          = $giftcard_prefix . $password;

			$local_expiry_day = get_post_meta( $product_id, 'wps_wgm_local_setting_giftcard_expiry', true );
			if ( empty( $local_expiry_day ) || 0 == $local_expiry_day ) {
				$expiry_date = $general_setting['wps_wgm_general_setting_giftcard_expiry'];
			} else {
				$expiry_date = $local_expiry_day;
			}

			$is_imported_product = get_post_meta( $product_id, 'is_imported', true );
			if ( isset( $is_imported_product ) && 'yes' === $is_imported_product ) {
				$expiry_date = get_post_meta( $product_id, 'expiry_after_days', true );
			}

			$expirydate_format = $this->wps_common_fun->wps_wgm_check_expiry_date( $expiry_date );
			$wps_temp_id       = isset( $_GET['tempId'] ) ? sanitize_text_field( wp_unslash( $_GET['tempId'] ) ) : '';
			if ( array_key_exists( 'template', $product_pricing ) ) {
				$templateid = $product_pricing['template'];
			} else {
				$templateid = $this->wps_common_fun->wps_get_org_selected_template();
			}
			if ( is_array( $templateid ) && array_key_exists( 0, $templateid ) ) {
				$temp = $templateid[0];
			} else {
				$temp = $templateid;
			}

			if ( isset( $_GET['delivery_method'] ) ) {
				if ( 'Mail to recipient' == $_GET['delivery_method'] ) {
					$h = __( 'Mail to recipient', 'woo-gift-cards-lite' );
				} elseif ( 'Downloadable' == $_GET['delivery_method'] ) {
					$h = __( 'Downloadable', 'woo-gift-cards-lite' );
				} elseif ( 'shipping' == $_GET['delivery_method'] ) {
					$h = __( 'shipping', 'woo-gift-cards-lite' );

				} else {
					$h = sanitize_text_field( wp_unslash( $_GET['delivery_method'] ) );

				}
			}

			$args['to']                         = isset( $_GET['to'] ) ? sanitize_text_field( wp_unslash( $_GET['to'] ) ) : '';
			$args['from']                       = isset( $_GET['from'] ) ? sanitize_text_field( wp_unslash( $_GET['from'] ) ) : '';
			$args['message']                    = isset( $_GET['message'] ) ? sanitize_text_field( wp_unslash( $_GET['message'] ) ) : '';
			$args['coupon']                     = apply_filters( 'wps_wgm_qrcode_coupon', $coupon );
			$args['expirydate']                 = $expirydate_format;
			$args['delivery_method']            = isset( $_GET['delivery_method'] ) ? sanitize_text_field( wp_unslash( $h ) ) : '';
			$args['variable_price_description'] = isset( $_GET['variable_price_desc'] ) ? sanitize_text_field( wp_unslash( $_GET['variable_price_desc'] ) ) : '';
			$args                               = apply_filters( 'wps_wgm_add_preview_template_fields', $args );

			if ( wps_wgm_mc_is_handled() ) {
				// Multi-currency: typed amounts are in the shopper's currency, picked ones in base.
				$amt            = isset( $_GET['price'] ) ? sanitize_text_field( wp_unslash( $_GET['price'] ) ) : '';
				$wps_base       = wps_wgm_mc_convert( $amt, 'to_base', 'add_to_cart', array( 'product_id' => $product_id, 'pricing_type' => isset( $product_pricing_type ) ? $product_pricing_type : '' ) ); // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound
				$args['amount'] = wc_price( wps_wgm_mc_amount( null !== $wps_base ? $wps_base : $amt ) );
			} elseif ( class_exists( 'WCPBC_Pricing_Zone' ) ) {  // Added for price based on country.
				if ( wcpbc_the_zone() != null && wcpbc_the_zone() ) {
					if ( isset( $product_pricing_type ) && 'wps_wgm_range_price' == $product_pricing_type ) {
						$amt = isset( $_GET['price'] ) ? sanitize_text_field( wp_unslash( $_GET['price'] ) ) : '';
					} elseif ( isset( $product_pricing_type ) && 'wps_wgm_user_price' == $product_pricing_type ) {
						$amt = isset( $_GET['price'] ) ? sanitize_text_field( wp_unslash( $_GET['price'] ) ) : '';
					} else {
						$amt = isset( $_GET['price'] ) ? sanitize_text_field( wp_unslash( $_GET['price'] ) ) : '';
						$amt = wcpbc_the_zone()->get_exchange_rate_price( $amt );
					}
					$args['amount'] = wc_price( $amt );
				} else {
					$amt            = isset( $_GET['price'] ) ? sanitize_text_field( wp_unslash( $_GET['price'] ) ) : '';
					$args['amount'] = wc_price( $amt );
				}
			} elseif ( function_exists( 'wps_mmcsfw_admin_fetch_currency_rates_from_base_currency' ) ) {
				if ( isset( $product_pricing_type ) && 'wps_wgm_range_price' == $product_pricing_type ) {
					$amt = isset( $_GET['price'] ) ? sanitize_text_field( wp_unslash( $_GET['price'] ) ) : '';
				} elseif ( isset( $product_pricing_type ) && 'wps_wgm_user_price' == $product_pricing_type ) {
					$amt = isset( $_GET['price'] ) ? sanitize_text_field( wp_unslash( $_GET['price'] ) ) : '';
				} else {
					$amt = isset( $_GET['price'] ) ? sanitize_text_field( wp_unslash( $_GET['price'] ) ) : '';
					$amt = wps_mmcsfw_admin_fetch_currency_rates_from_base_currency( '', $amt );
				}
				$args['amount'] = wps_mmcsfw_get_custom_currency_symbol( '' ) . ( $amt );
			} else {
				$amt               = isset( $_GET['price'] ) ? sanitize_text_field( wp_unslash( $_GET['price'] ) ) : '';
				$decimal_separator = get_option( 'woocommerce_price_decimal_sep' );
				$amt               = floatval( str_replace( $decimal_separator, '.', $amt ) );
				$args['amount']    = wc_price( $amt );
			}
			$args['templateid'] = isset( $wps_temp_id ) && ! empty( $wps_temp_id ) ? $wps_temp_id : $temp;
			$args['product_id'] = $product_id;
			$message            = $this->wps_common_fun->wps_wgm_create_gift_template( $args );
			if ( wps_uwgc_pro_active() ) {
					do_action( 'preview_email_template_for_pro', $message );
			} else {
				$allowed_tags = $this->wps_common_fun->wps_allowed_html_tags();
				// @codingStandardsIgnoreStart.
				echo wp_kses( $message, $allowed_tags );
				wp_die();
				// @codingStandardsIgnoreEnd.
			}
		}
	}

	/**
	 * Need to remove hold coupon time.
	 *
	 * @since 1.0.0
	 * @name wps_wgm_apply_already_created_giftcard_coupons
	 * @author WP Swings <webmaster@wpswings.com>
	 * @link https://www.wpswings.com/
	 */
	public function wps_wgm_apply_already_created_giftcard_coupons() {
		return false;
	}

	/**
	 * Compatible with flatsome minicart price issue
	 *
	 * @since 2.0.6
	 * @param string $html html.
	 * @param string $cart_item cart_item.
	 * @param string $cart_item_key cart_item_key.
	 * @name wps_mini_cart_product_price
	 * @author WP Swings <webmaster@wpswings.com>
	 * @link https://www.wpswings.com/
	 */
	public function wps_mini_cart_product_price( $html, $cart_item, $cart_item_key ) {
		if ( isset( $cart_item['product_meta']['meta_data']['wps_wgm_price'] ) && ! empty( $cart_item['product_meta']['meta_data']['wps_wgm_price'] ) ) {
			$product_price = $cart_item['product_meta']['meta_data']['wps_wgm_price'];
			$html          = apply_filters( 'wps_wgm_updated_minicart_price', $product_price, $cart_item, $cart_item_key );
			if ( ! wps_uwgc_pro_active() ) {
				if ( class_exists( 'WCPBC_Pricing_Zone' ) ) {
					if ( wcpbc_the_zone() != null && wcpbc_the_zone() ) {
						$html = wcpbc_the_zone()->get_exchange_rate_price( $html );
					}
				} elseif ( function_exists( 'wps_mmcsfw_admin_fetch_currency_rates_from_base_currency' ) ) {
					$html = wps_mmcsfw_admin_fetch_currency_rates_from_base_currency( '', $html );
				} elseif ( class_exists( 'WCML_Multi_Currency_Prices' ) && is_plugin_active( 'gc-addon/gc-addon.php' ) ) {
					$html = apply_filters( 'wps_wgm_price_conversion_wcml', $html );
				}
				$html = str_replace( ',', '.', $html );
				$html = wc_price( $html );
			}
		}
		return $html;
	}

	/**
	 * Comapatibilty with currency switcher.
	 *
	 * @param string $custom_product_type custom_product_type.
	 * @param int    $product_id id.
	 * @return $product_type
	 */
	public function wps_currency_switcher_get_custom_product_type( $custom_product_type, $product_id ) {
		$product_pricing = get_post_meta( $product_id, 'wps_wgm_pricing', true );
		if ( ! empty( $product_pricing ) ) {
			$product_pricing_type = $product_pricing['type'];
			if ( ! empty( $product_pricing_type ) ) {
				if ( 'wps_wgm_default_price' === $product_pricing_type ) {
					return 'simple';
				} else {
					return 'variable';
				}
			} else {
				return '';
			}
		}
	}

	/**
	 * This function is used to manage coupon amount when order status will be cancelled or failed.
	 *
	 * @param int    $order_id id.
	 * @param string $old_status old status.
	 * @param string $new_status new status.
	 * @return void
	 */
	public function wps_wgm_manage_coupon_amount_on_refund( $order_id, $old_status, $new_status ) {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}

		$restore_statuses = apply_filters( 'wps_wgm_restore_gift_card_statuses', array( 'cancelled', 'failed', 'refunded' ), $order );
		$active_statuses  = array( 'pending', 'processing', 'on-hold', 'completed' );
		$legacy_used      = wps_wgm_hpos_get_meta_data( $order_id, 'coupon_used', true );
		$first            = true;

		// Every gift card used in the order, each with its own amount (#291).
		foreach ( $order->get_items( 'coupon' ) as $item ) {
			$the_coupon = new WC_Coupon( $item->get_code() );
			$coupon_id  = $the_coupon->get_id();
			$is_first   = $first;
			$first      = false;
			if ( ! $coupon_id || '' === (string) get_post_meta( $coupon_id, 'wps_wgm_giftcard_coupon', true ) ) {
				continue;
			}
			if ( apply_filters( 'wps_wgm_subscription_renewal_order_coupon', false, $order_id, $the_coupon ) ) {
				continue;
			}

			// Per card: "yes" = the order has used the balance, "no" = it was given back.
			// Orders from before this change kept one flag for the first card only.
			$state_key = 'wps_wgm_gc_used_' . $coupon_id;
			$used      = wps_wgm_hpos_get_meta_data( $order_id, $state_key, true );
			if ( '' === (string) $used ) {
				$used = ( $is_first && 'no' === $legacy_used ) ? 'no' : 'yes';
				wps_wgm_hpos_update_meta_data( $order_id, $state_key, $used );
			}

			if ( in_array( $new_status, (array) $restore_statuses, true ) && 'yes' === $used ) {
				// Give back exactly what this order took from this card (#291), never more.
				$restore = class_exists( 'Wps_Wgm_Transactions' ) ? Wps_Wgm_Transactions::net_deducted( $coupon_id, $order_id ) : null;
				if ( null === $restore ) {
					$restore = $this->wps_wgm_order_giftcard_amount_in_base( $order, $item, $coupon_id );
					$original = (float) get_post_meta( $coupon_id, 'wps_wgm_coupon_amount', true );
					$balance  = (float) get_post_meta( $coupon_id, 'coupon_amount', true );
					if ( $original > 0 ) {
						$restore = min( $restore, max( 0, $original - $balance ) );
					}
				}

				if ( $restore > 0 ) {
					$balance = (float) get_post_meta( $coupon_id, 'coupon_amount', true );
					$this->wps_wgm_update_amount_with_context(
						$coupon_id,
						round( $balance + $restore, 2 ),
						'refunded' === $new_status ? 'refund_restore' : 'cancelled_restore', // #290: refunds restore too.
						array(
							'order_id' => $order_id,
							'source'   => 'order',
							'note'     => sprintf( 'Order %s', $new_status ),
						)
					);
				}
				wps_wgm_hpos_update_meta_data( $order_id, $state_key, 'no' );

			} elseif ( in_array( $new_status, $active_statuses, true ) && 'no' === $used ) {
				// Order reinstated: take this card's amount again (never more than its balance).
				$balance = (float) get_post_meta( $coupon_id, 'coupon_amount', true );
				$take    = min( $balance, $this->wps_wgm_order_giftcard_amount_in_base( $order, $item, $coupon_id ) );
				wc_update_order_item_meta( $item->get_id(), '_wps_wgm_base_deducted', wc_format_decimal( max( 0, $take ), 4 ) );
				$this->wps_wgm_update_amount_with_context(
					$coupon_id,
					round( $balance - $take, 2 ),
					'redeemed',
					array(
						'order_id' => $order_id,
						'source'   => 'order',
						'note'     => sprintf( 'Order reinstated as %s', $new_status ),
					)
				);
				wps_wgm_hpos_update_meta_data( $order_id, $state_key, 'yes' );
			}
		}
	}

	/**
	 * Amount one gift card covered in an order (its own coupon line), in the store's base currency.
	 *
	 * @param WC_Order             $order     Order.
	 * @param WC_Order_Item_Coupon $item      Coupon line.
	 * @param int                  $coupon_id Coupon ID.
	 * @return float
	 */
	private function wps_wgm_order_giftcard_amount_in_base( $order, $item, $coupon_id ) {
		// The base amount stored when the card was redeemed: no new conversion, so a later
		// exchange-rate change cannot inflate or drain the card (giftware#724).
		$stored = $item->get_meta( '_wps_wgm_base_deducted', true );
		if ( '' !== (string) $stored ) {
			return max( 0, round( (float) $stored, 4 ) );
		}

		$amount = (float) $item->get_discount();
		if ( wc_prices_include_tax() ) {
			$amount += (float) $item->get_discount_tax();
		}

		// Multi-currency: the discount is in the order currency; the balance is in base.
		$converted = wps_wgm_mc_convert(
			$amount,
			'to_base',
			'restore',
			array(
				'currency'  => wps_wgm_get_order_currency( $order ),
				'order_id'  => $order->get_id(),
				'coupon_id' => $coupon_id,
			)
		);
		if ( null !== $converted ) {
			$amount = (float) $converted;
		} elseif ( function_exists( 'wps_mmcsfw_admin_fetch_currency_rates_to_base_currency' ) ) {
			$amount = (float) wps_mmcsfw_admin_fetch_currency_rates_to_base_currency( wps_wgm_get_order_currency( $order ), $amount );
		}
		return max( 0, round( $amount, 4 ) );
	}

	/**
	 * Add endpoint for wallet plugin.
	 *
	 * @return void
	 */
	public function wps_wgm_add_wallet_register_endpoint() {
		add_rewrite_endpoint( 'wallet-giftcard', EP_PERMALINK | EP_PAGES );
	}

	/**
	 * Add Tab in wallet plugin for recharge wallet by coupon.
	 *
	 * @param array $wallet_tabs wallet tabs.
	 * @return array $wallet_tabs
	 */
	public function wps_wgm_add_wallet_tabs( $wallet_tabs ) {
		$giftcard_url                   = wc_get_endpoint_url( 'wps-wallet', 'wallet-giftcard' );
		$wallet_tabs['wallet_giftcard'] = array(
			'title'     => esc_html__( 'Recharge via Gift Card', 'woo-gift-cards-lite' ),
			'url'       => $giftcard_url,
			'icon'      => '<svg width="33" height="32" viewBox="0 0 33 32" fill="none" xmlns="http://www.w3.org/2000/svg">
			<rect x="3" y="8" width="28" height="21" rx="1.5" stroke="#1D201F" stroke-width="2.5" stroke-linejoin="round"/>
			<circle cx="14.1304" cy="5" r="3" stroke="#1D201F" stroke-width="2.5"/>
			<path d="M23.913 5C23.913 6.65685 22.5699 8 20.913 8C19.2562 8 17.913 6.65685 17.913 5C17.913 3.34315 19.2562 2 20.913 2C22.5699 2 23.913 3.34315 23.913 5Z" stroke="#1D201F" stroke-width="2.5"/>
			<path d="M17.913 6.52173L10.913 13.5217" stroke="#1D201F" stroke-width="2.5" stroke-linecap="round"/>
			<path d="M16.7826 6.52173L23.7826 13.5217" stroke="#1D201F" stroke-width="2.5" stroke-linecap="round"/>
			<path d="M1.99994 23.3478H30.826" stroke="#1D201F" stroke-width="2.5"/>
			</svg>',
			'file-path' => plugin_dir_path( __FILE__ ) . 'partials/wallet-system-for-woocommerce-wallet-giftcard.php',
		);
		return $wallet_tabs;
	}

	/**
	 * Recharge wallet via giftcard.
	 *
	 * @return void.
	 */
	public function wps_recharge_wallet_via_giftcard() {
		check_ajax_referer( 'wps-wgc-verify-nonce', 'wps_wgm_nonce' );
		$wps_giftcard_code      = ( ! empty( sanitize_text_field( wp_unslash( $_POST['wps_gc_code'] ) ) ) ? sanitize_text_field( wp_unslash( $_POST['wps_gc_code'] ) ) : '' );
		$coupon                 = new WC_Coupon( $wps_giftcard_code );
		$coupon_id              = $coupon->get_id();
		$wallet_payment_gateway = new Wallet_System_For_Woocommerce();

		if ( $coupon->get_id() !== 0 ) {
			// Security Fix #45219: Verify current user is the intended recipient.
			// This prevents attackers from hijacking cards by changing their account email.
			$current_user_id         = get_current_user_id();
			$current_user            = get_user_by( 'id', $current_user_id );
			$recipient_user_id       = get_post_meta( $coupon_id, 'wps_wgm_giftcard_coupon_recipient_user_id', true );
			$recipient_email         = get_post_meta( $coupon_id, 'wps_wgm_giftcard_coupon_mail_to', true );
			$recipient_binding_token = get_post_meta( $coupon_id, 'wps_wgm_giftcard_recipient_binding_token', true );

			// Validate recipient authorization using the most secure method available.
			// Priority: binding token > user ID > email (legacy only for old cards).
			$is_authorized = false;

			if ( ! empty( $recipient_binding_token ) ) {
				// Most secure: validate using the random binding token delivered with the card.
				// The token must be provided by the recipient as proof of card possession.
				$provided_token = ! empty( $_POST['wps_gc_token'] ) ? sanitize_text_field( wp_unslash( $_POST['wps_gc_token'] ) ) : '';
				if ( ! empty( $provided_token ) ) {
					$is_authorized = hash_equals( $recipient_binding_token, $provided_token );
				}
			} elseif ( ! empty( $recipient_user_id ) ) {
				// Fallback: validate by user ID (for cards issued between fix attempts).
				$is_authorized = ( $current_user && $current_user_id === (int) $recipient_user_id );
			} elseif ( ! empty( $recipient_email ) ) {
				// Legacy: validate by email (ONLY for old cards created before any fix).
				// This path is vulnerable but maintained for backwards compatibility.
				$is_authorized = ( $current_user && $current_user->user_email === $recipient_email );
			} else {
				// No recipient information available; treat as authorized.
				$is_authorized = true; // Allow redemption if no recipient info is set (legacy behavior).
			}

			if ( ! $is_authorized ) {
				$response = array(
					'status'  => 'failed',
					'message' => __( 'You are not authorized to redeem this gift card. This gift card was sent to a different recipient.', 'woo-gift-cards-lite' ),
				);
				echo wp_json_encode( $response );
				wp_die();
			}

			if ( str_contains( $coupon->get_description(), 'GIFTCARD ORDER #' ) || str_contains( $coupon->get_description(), 'Imported Coupon' ) || str_contains( $coupon->get_description(), 'Imported Offline Coupon' ) ) {
				if ( 'fixed_cart' == $coupon->get_discount_type() ) {
					$coupon_amount         = $coupon->get_amount();
					$expiry_date_timestamp = $coupon->get_date_expires();

					if ( empty( $expiry_date_timestamp ) ) {
						$expirydiff = 1;
					} else {
						$expiry_date_timestamp = strtotime( $expiry_date_timestamp );
						$timestamp             = strtotime( gmdate( 'Y-m-d' ) );
						$expirydiff            = $expiry_date_timestamp - $timestamp;
					}

					// Atomically claim the coupon balance so concurrent requests cannot redeem it twice.
					if ( ! empty( $coupon_amount ) && 0 < $expirydiff ) {
						$coupon_amount = $this->wps_wgm_claim_coupon_amount( $coupon_id, 'wallet' );
					}

					if ( ! empty( $coupon_amount ) && 0 < $expirydiff ) {
						$coupon->set_amount( 0 );
						$user_id = get_current_user_id();
						$coupon->save();

						$walletamount  = get_user_meta( $user_id, 'wps_wallet', true );
						$walletamount  = empty( $walletamount ) ? 0 : $walletamount;
						$walletamount += $coupon_amount;
						update_user_meta( $user_id, 'wps_wallet', $walletamount );
						if ( '' !== $coupon_id && 0 !== $coupon_id ) {

							$coupon_usage_count = get_post_meta( $coupon_id, 'usage_count', true );
							$coupon_usage_count = ++$coupon_usage_count;
							update_post_meta( $coupon_id, 'usage_count', $coupon_usage_count );
						}
										$wallet_user = get_user_by( 'id', $user_id );
						$send_email_enable           = get_option( 'wps_wsfw_enable_email_notification_for_wallet_update', '' );

						if ( isset( $send_email_enable ) && 'on' === $send_email_enable ) {
							$user_name  = $wallet_user->first_name . ' ' . $wallet_user->last_name;
							$mail_text  = sprintf( 'Hello %s,<br/>', $user_name );
							$mail_text .= __( 'Wallet credited by ', 'woo-gift-cards-lite' ) . wc_price( $coupon_amount, array( 'currency' => get_woocommerce_currency() ) ) . __( ' through Gift Card', 'woo-gift-cards-lite' );
							$to         = $wallet_user->user_email;
							$from       = get_option( 'admin_email' );
							$subject    = __( 'Wallet updating notification', 'woo-gift-cards-lite' );
							$headers    = 'MIME-Version: 1.0' . "\r\n";
							$headers   .= 'Content-Type: text/html;  charset=UTF-8' . "\r\n";
							$headers   .= 'From: ' . $from . "\r\n" .
								'Reply-To: ' . $to . "\r\n";

							$wallet_payment_gateway->send_mail_on_wallet_updation( $to, $subject, $mail_text, $headers );

						}

						$transaction_type = __( 'Wallet credited through Gift Card Code : ', 'woo-gift-cards-lite' ) . $wps_giftcard_code;
						$transaction_data = array(
							'user_id'          => $user_id,
							'amount'           => $coupon_amount,
							'currency'         => ( class_exists( 'WCML_Multi_Currency_Prices' ) && is_plugin_active( 'gc-addon/gc-addon.php' ) ) ? getClientCurrency() : get_woocommerce_currency(),
							'payment_method'   => 'Gift Card Redeem',
							'transaction_type' => htmlentities( $transaction_type ),
						);

						$wallet_payment_gateway->insert_transaction_data_in_table( $transaction_data );

						$response = array(
							'status'  => 'success',
							'message' => apply_filters( 'wps_wgm_price_conversion_wcml', $coupon_amount ),
						);
					} else {
						$response = array(
							'status'  => 'failed',
							'message' => __( 'Coupon Already used or expired', 'woo-gift-cards-lite' ),
						);
					}
				} else {
					$response = array(
						'status'  => 'failed',
						'message' => __( 'Invalid Discount type coupon', 'woo-gift-cards-lite' ),
					);
				}
			} else {
				$response = array(
					'status'  => 'failed',
					'message' => __( 'Enter Valid Gift Card coupon', 'woo-gift-cards-lite' ),
				);
			}
		} else {
			$response = array(
				'status'  => 'failed',
				'message' => __( 'Enter Valid Gift Card Code', 'woo-gift-cards-lite' ),
			);
		}
		echo wp_json_encode( $response );
		wp_die();
	}

	/**
	 * This function is to append variable price in front end.
	 *
	 * @return void
	 */
	public function wps_wgm_append_variable_price() {
		check_ajax_referer( 'wps-wgc-verify-nonce', 'wps_nonce' );
		$response['result'] = false;
		$wps_wgm_price      = isset( $_POST['wps_wgm_price'] ) ? sanitize_text_field( wp_unslash( $_POST['wps_wgm_price'] ) ) : '';
		$product_id         = isset( $_POST['product_id'] ) ? sanitize_text_field( wp_unslash( $_POST['product_id'] ) ) : '';
		$product            = wc_get_product( $product_id );
		$decimal_separator  = get_option( 'woocommerce_price_decimal_sep' );
		$wps_wgm_price      = floatval( str_replace( $decimal_separator, '.', $wps_wgm_price ) );

		if ( isset( $wps_wgm_price ) && ! empty( $wps_wgm_price ) ) {
			if ( wps_wgm_mc_is_handled() ) {
				$wps_wgm_price = wps_wgm_mc_amount( $wps_wgm_price );
			} elseif ( class_exists( 'WCPBC_Pricing_Zone' ) ) {
				// for price based on country.
				if ( wcpbc_the_zone() != null && wcpbc_the_zone() ) {
					$wps_wgm_price = wcpbc_the_zone()->get_exchange_rate_price( $wps_wgm_price );
				}
			}
			$wps_wgm_price = ( 'incl' === get_option( 'woocommerce_tax_display_shop' ) ) ?
			wc_get_price_including_tax(
				$product,
				array(
					'qty'   => 1,
					'price' => $wps_wgm_price,
				)
			) :
			wc_get_price_excluding_tax(
				$product,
				array(
					'qty'   => 1,
					'price' => $wps_wgm_price,
				)
			);

			$response['result']    = true;
			$response['new_price'] = wc_price( $wps_wgm_price );
			echo wp_json_encode( $response );
			wp_die();
		} else {
			echo wp_json_encode( $response );
			wp_die();
		}
	}




	/**
	 * This is function is used to create shortcode to check giftcard balance.
	 *
	 * @name wps_uwgc_add_short_code_giftcard_balance
	 * @author WP Swings <webmaster@wpswings.com>
	 * @link http://www.wpswings.com/
	 */
	public function wps_uwgc_add_short_code_giftcard_balance_org() {
		add_shortcode( 'wps_check_your_gift_card_balance', array( $this, 'wps_uwgc_gift_card_balance_org' ) );
	}

	/**
	 * This is function is used to display giftcard remaining balance.
	 *
	 * @name wps_uwgc_gift_card_balance
	 * @author WP Swings <webmaster@wpswings.com>
	 * @link http://www.wpswings.com/
	 */
	public function wps_uwgc_gift_card_balance_org() {
		ob_start();

		// Get dashboard color from settings.
		$general_settings = get_option( 'wps_wgm_general_settings', array() );
		$dashboard_color  = $this->wps_common_fun->wps_wgm_get_template_data( $general_settings, 'wps_wgm_giftcard_dashboard_color' );
		$primary_color    = ! empty( $dashboard_color ) ? esc_attr( $dashboard_color ) : '#663399';

		$html  = '<div class="wps-gift-card-balance-shortcode">';
		$html .= '<div class="wps-shortcode-balance-form">';
		$html .= '<p>';
		$html .= '<label for="wps_shortcode_gift_card_email">' . esc_html__( 'Email Address:', 'woo-gift-cards-lite' ) . '</label>';
		$html .= '<input type="email" id="wps_shortcode_gift_card_email" class="wps-shortcode-input" placeholder="' . esc_attr__( 'Enter your email', 'woo-gift-cards-lite' ) . '" required />';
		$html .= '</p>';
		$html .= '<p>';
		$html .= '<label for="wps_shortcode_gift_card_code">' . esc_html__( 'Gift Card Code:', 'woo-gift-cards-lite' ) . '</label>';
		$html .= '<input type="text" id="wps_shortcode_gift_card_code" class="wps-shortcode-input" placeholder="' . esc_attr__( 'Enter gift card code', 'woo-gift-cards-lite' ) . '" required />';
		$html .= '</p>';
		$html .= '<p>';
		$html .= '<button type="button" id="wps_shortcode_check_balance" class="button wps-shortcode-button" style="background-color: ' . esc_attr( $primary_color ) . '; color: #fff; border: none; padding: 10px 20px; cursor: pointer; width: 100%; border-radius: 3px;">';
		$html .= esc_html__( 'Check Balance', 'woo-gift-cards-lite' );
		$html .= '</button>';
		$html .= '</p>';
		$html .= '<div id="wps_shortcode_loader" style="display: none; text-align: center; margin: 10px 0;">';
		$html .= '<span class="wps-shortcode-spinner" style="display: inline-block; width: 20px; height: 20px; border: 3px solid ' . esc_attr( $primary_color ) . '; border-top-color: transparent; border-radius: 50%; animation: wps-spin 1s linear infinite;"></span>';
		$html .= '<span>' . esc_html__( 'Checking...', 'woo-gift-cards-lite' ) . '</span>';
		$html .= '</div>';
		$html .= '<div id="wps_shortcode_balance_result" style="margin-top: 15px;"></div>';
		$html .= '</div>';
		$html .= '</div>';

		// Add inline styles.
		$html .= '<style>';
		$html .= '.wps-gift-card-balance-shortcode .wps-shortcode-input {';
		$html .= 'width: 100%;';
		$html .= 'padding: 8px;';
		$html .= 'border: 1px solid #ddd;';
		$html .= 'border-radius: 3px;';
		$html .= 'box-sizing: border-box;';
		$html .= '}';
		$html .= '.wps-gift-card-balance-shortcode label {';
		$html .= 'display: block;';
		$html .= 'margin-bottom: 5px;';
		$html .= 'font-weight: 600;';
		$html .= '}';
		$html .= '.wps-gift-card-balance-shortcode p {';
		$html .= 'margin-bottom: 15px;';
		$html .= '}';
		$html .= '.wps-gift-card-balance-shortcode .wps-shortcode-button:hover {';
		$html .= 'opacity: 0.9;';
		$html .= '}';
		$html .= '@keyframes wps-spin {';
		$html .= 'to { transform: rotate(360deg); }';
		$html .= '}';
		$html .= '#wps_shortcode_balance_result .wps-balance-info {';
		$html .= 'background: #f8f9fa;';
		$html .= 'padding: 15px;';
		$html .= 'border-radius: 5px;';
		$html .= 'border-left: 4px solid ' . esc_attr( $primary_color ) . ';';
		$html .= '}';
		$html .= '#wps_shortcode_balance_result .wps-error {';
		$html .= 'color: #d63638;';
		$html .= 'padding: 10px;';
		$html .= 'background: #ffe6e6;';
		$html .= 'border-radius: 3px;';
		$html .= 'border-left: 4px solid #d63638;';
		$html .= '}';
		$html .= '</style>';

		// Add inline JavaScript.
		$html .= '<script type="text/javascript">';
		$html .= 'jQuery(document).ready(function($) {';
		$html .= '$("#wps_shortcode_check_balance").on("click", function() {';
		$html .= 'var email = $("#wps_shortcode_gift_card_email").val().trim();';
		$html .= 'var code = $("#wps_shortcode_gift_card_code").val().trim();';
		$html .= 'if (!email || !code) {';
		$html .= '$("#wps_shortcode_balance_result").html("<div class=\"wps-error\">' . esc_js( __( 'Please enter both email and gift card code.', 'woo-gift-cards-lite' ) ) . '</div>");';
		$html .= 'return;';
		$html .= '}';
		$html .= '$("#wps_shortcode_loader").show();';
		$html .= '$("#wps_shortcode_balance_result").html("");';
		$html .= '$("#wps_shortcode_check_balance").prop("disabled", true);';
		$html .= '$.ajax({';
		$html .= 'url: "' . esc_url( admin_url( 'admin-ajax.php' ) ) . '",';
		$html .= 'type: "POST",';
		$html .= 'data: {';
		$html .= 'action: "wps_uwgc_check_gift_balance_org",';
		$html .= 'email: email,';
		$html .= 'coupon: code,';
		$html .= 'wps_wgm_nonce_check: "' . esc_js( wp_create_nonce( 'wps-wgc-verify-nonce-check' ) ) . '"';
		$html .= '},';
		$html .= 'dataType: "json",';
		$html .= 'success: function(response) {';
		$html .= '$("#wps_shortcode_loader").hide();';
		$html .= '$("#wps_shortcode_check_balance").prop("disabled", false);';
		$html .= 'if (response.result === true) {';
		$html .= '$("#wps_shortcode_balance_result").html("<div class=\"wps-balance-info\">" + response.html + "</div>");';
		$html .= 'setTimeout(function() {';
		$html .= 'initializeShortcodeCopyButtons();';
		$html .= '}, 100);';
		$html .= '} else {';
		$html .= '$("#wps_shortcode_balance_result").html("<div class=\"wps-error\">" + response.message + "</div>");';
		$html .= '}';
		$html .= '},';
		$html .= 'error: function() {';
		$html .= '$("#wps_shortcode_loader").hide();';
		$html .= '$("#wps_shortcode_check_balance").prop("disabled", false);';
		$html .= '$("#wps_shortcode_balance_result").html("<div class=\"wps-error\">' . esc_js( __( 'An error occurred. Please try again.', 'woo-gift-cards-lite' ) ) . '</div>");';
		$html .= '}';
		$html .= '});';
		$html .= '});';
		$html .= '$("#wps_shortcode_gift_card_email, #wps_shortcode_gift_card_code").on("keypress", function(e) {';
		$html .= 'if (e.which === 13) {';
		$html .= '$("#wps_shortcode_check_balance").click();';
		$html .= '}';
		$html .= '});';
		$html .= 'function initializeShortcodeCopyButtons() {';
		$html .= '$(".wps-copy-balance-btn").off("click").on("click", function() {';
		$html .= 'var button = $(this);';
		$html .= 'var couponCode = button.attr("data-coupon");';
		$html .= 'var originalText = button.text();';
		$html .= 'var buttonColor = "' . esc_js( $primary_color ) . '";';
		$html .= 'if (navigator.clipboard && navigator.clipboard.writeText) {';
		$html .= 'navigator.clipboard.writeText(couponCode).then(function() {';
		$html .= 'button.text("' . esc_js( __( 'Copied!', 'woo-gift-cards-lite' ) ) . '");';
		$html .= 'button.css("background", "#28a745");';
		$html .= 'setTimeout(function() {';
		$html .= 'button.text(originalText);';
		$html .= 'button.css("background", buttonColor);';
		$html .= '}, 2000);';
		$html .= '}).catch(function(err) {';
		$html .= 'console.error("Failed to copy:", err);';
		$html .= '});';
		$html .= '} else {';
		$html .= 'var textArea = document.createElement("textarea");';
		$html .= 'textArea.value = couponCode;';
		$html .= 'textArea.style.position = "fixed";';
		$html .= 'textArea.style.left = "-999999px";';
		$html .= 'document.body.appendChild(textArea);';
		$html .= 'textArea.select();';
		$html .= 'try {';
		$html .= 'document.execCommand("copy");';
		$html .= 'button.text("' . esc_js( __( 'Copied!', 'woo-gift-cards-lite' ) ) . '");';
		$html .= 'button.css("background", "#28a745");';
		$html .= 'setTimeout(function() {';
		$html .= 'button.text(originalText);';
		$html .= 'button.css("background", buttonColor);';
		$html .= '}, 2000);';
		$html .= '} catch (err) {';
		$html .= 'console.error("Failed to copy:", err);';
		$html .= '}';
		$html .= 'document.body.removeChild(textArea);';
		$html .= '}';
		$html .= '});';
		$html .= '}';
		$html .= '});';
		$html .= '</script>';

		ob_get_clean();
		return $html;
	}

	/**
	 * This is function is used to check giftcard balance on Ajax Call.
	 *
	 * @name wps_uwgc_check_gift_balance
	 * @author WP Swings <webmaster@wpswings.com>
	 * @link http://www.wpswings.com/
	 */
	public function wps_uwgc_check_gift_balance_org() {

		check_ajax_referer( 'wps-wgc-verify-nonce-check', 'wps_wgm_nonce_check' );
		$response['result']  = false;
		$response['message'] = __( 'Balance cannot be checked yet, Please Try again later!', 'woo-gift-cards-lite' );
		$wps_check_email     = isset( $_POST['email'] ) ? sanitize_text_field( wp_unslash( $_POST['email'] ) ) : '';
		$coupon              = isset( $_POST['coupon'] ) ? sanitize_text_field( wp_unslash( $_POST['coupon'] ) ) : '';

		// Get dashboard color from settings (pro feature) with fallback.
		$general_settings = get_option( 'wps_wgm_general_settings', array() );
		$dashboard_color  = $this->wps_common_fun->wps_wgm_get_template_data( $general_settings, 'wps_wgm_giftcard_dashboard_color' );
		$coupon_color     = ! empty( $dashboard_color ) ? esc_attr( $dashboard_color ) : '#663399';
		$button_color     = ! empty( $dashboard_color ) ? esc_attr( $dashboard_color ) : '#17a2b8';
		if ( isset( $coupon ) && ! empty( $coupon ) && isset( $wps_check_email ) && ! empty( $wps_check_email ) ) {
			$the_coupon = new WC_Coupon( $coupon );
			if ( isset( $the_coupon ) && ! empty( $coupon ) ) {
				$coupon_id = $the_coupon->get_id();
				if ( isset( $coupon_id ) && ! empty( $coupon_id ) && 0 != $coupon_id ) {
					$left_amount = $the_coupon->get_amount();
					$coupon_type = get_post_meta( $coupon_id, 'wps_wgm_giftcard_coupon_unique', true );
					$user_email  = get_post_meta( $coupon_id, 'wps_wgm_giftcard_coupon_mail_to', true );
					if ( 'offline' === $coupon_type ) {
						if ( isset( $user_email ) && ! empty( $user_email ) ) {
							if ( $user_email == $wps_check_email ) {
								$html                = '<div class="amount_wrapper">';
								$html               .= '<div><strong style="color: #666; font-size: 14px;">' . __( 'Balance:', 'woo-gift-cards-lite' ) . '</strong> <span style="font-size: 16px; font-weight: 600;">' . wc_price( $left_amount ) . '</span></div>';
								$html               .= '</div>';
								$response['result']  = true;
								$response['html']    = $html;
								$response['message'] = __( 'Data Match Successfully!!', 'woo-gift-cards-lite' );
							} else {
								$response['result']  = false;
								$response['message'] = __( 'Recipient Email should be correct!!', 'woo-gift-cards-lite' );
							}
						}
					} elseif ( 'online' === $coupon_type ) {
						$order_id = get_post_meta( $coupon_id, 'wps_wgm_giftcard_coupon', true );
						if ( empty( $order_id ) ) {
							if ( in_array( $wps_check_email, $user_email ) ) {
								$html                = '<div class="amount_wrapper">';
								$html               .= '<div><strong style="color: #666; font-size: 14px;">' . __( 'Balance:', 'woo-gift-cards-lite' ) . '</strong> <span style="font-size: 16px; font-weight: 600;">' . wc_price( $left_amount ) . '</span></div>';
								$html               .= '</div>';
								$response['result']  = true;
								$response['html']    = $html;
								$response['message'] = __( 'Data Match Successfully!!', 'woo-gift-cards-lite' );
							}
						} elseif ( isset( $order_id ) && ! empty( $order_id ) ) {
							$order           = wc_get_order( $order_id );
							$sender_email    = $order->get_billing_email();
							$user_id         = $order->get_user_id();
							$wps_user_name   = get_userdata( $user_id );
							$wps_sender_name = $wps_user_name->first_name . ' ' . $wps_user_name->last_name;
							if ( ( isset( $user_email ) && ! empty( $user_email ) ) || ( isset( $sender_email ) && ! empty( $sender_email ) ) ) {
								if ( $user_email == $wps_check_email ) {
									$html                = '<div class="amount_wrapper">';
									$html               .= '<div><strong style="color: #666; font-size: 14px;">' . __( 'Balance:', 'woo-gift-cards-lite' ) . '</strong> <span style="font-size: 16px; font-weight: 600;">' . wc_price( $left_amount ) . '</span></div>';
									$html               .= '</div>';
									$response['result']  = true;
									$response['html']    = $html;
									$response['message'] = __( 'Data Match Successfully!!', 'woo-gift-cards-lite' );
								} elseif ( $sender_email == $wps_check_email ) {
									$html                = '<div class="amount_wrapper">';
									$html               .= '<div><strong style="color: #666; font-size: 14px;">' . __( 'Balance:', 'woo-gift-cards-lite' ) . '</strong> <span style="font-size: 16px; font-weight: 600;">' . wc_price( $left_amount ) . '</span></div>';
									$html               .= '</div>';
									$response['result']  = true;
									$response['html']    = $html;
									$response['message'] = __( 'Data Match Successfully!!', 'woo-gift-cards-lite' );
								} elseif ( $wps_sender_name == $wps_check_email ) {
									$html                = '<div class="amount_wrapper">';
									$html               .= '<div><strong style="color: #666; font-size: 14px;">' . __( 'Balance:', 'woo-gift-cards-lite' ) . '</strong> <span style="font-size: 16px; font-weight: 600;">' . wc_price( $left_amount ) . '</span></div>';
									$html               .= '</div>';
									$response['result']  = true;
									$response['html']    = $html;
									$response['message'] = __( 'Data Match Successfully!!', 'woo-gift-cards-lite' );
								} else {
									$response['result']  = false;
									$response['message'] = __( 'Recipient Email or Sender Email|Name should be correct!!', 'woo-gift-cards-lite' );
								}
							}
						}
					} else {
						$response['result']  = false;
						$response['message'] = __( 'Balance cannot be checked for this coupon.', 'woo-gift-cards-lite' );
					}
				} else {
					$response['result']  = false;
					$response['message'] = __( 'Coupon is Invalid!', 'woo-gift-cards-lite' );
				}
			}
		} else {
			$response['result']  = false;
			$response['message'] = __( 'Fields cannot be empty!', 'woo-gift-cards-lite' );
		}
		echo wp_json_encode( $response );
		wp_die();
	}

	/**
	 * Preview thumbnail forlayout 2 function.
	 */
	public function wps_wgm_preview_below_thumbnail() {

		global $product, $wp_query;

		$other_settings         = get_option( 'wps_wgm_other_settings', array() );
		$wps_wgm_gc_custom_page = $this->wps_common_fun->wps_wgm_get_template_data( $other_settings, 'wps_wgm_render_product_custom_page' );

		if ( wps_uwgc_pro_active() && empty( $wps_wgm_gc_custom_page ) && ! $wp_query->is_main_query() ) {
			return false;
		}

		$use_new_page_layout = $this->wps_common_fun->wps_wgm_get_template_data( $other_settings, 'wps_wgm_new_gift_card_page_layout' );

		$product_settings       = get_option( 'wps_wgm_product_settings', array() );
		$disable_from_field     = $this->wps_common_fun->wps_wgm_get_template_data( $product_settings, 'wps_wgm_from_field' );
		$disable_message_field  = $this->wps_common_fun->wps_wgm_get_template_data( $product_settings, 'wps_wgm_message_field' );
		$disable_to_email_field = $this->wps_common_fun->wps_wgm_get_template_data( $product_settings, 'wps_wgm_to_email_field' );

		if ( 'on' == $use_new_page_layout ) {
			$prod_id = wc_get_product( $product->get_id() );

			$prod_type  = $prod_id->get_type();
			$prod_title = $prod_id->get_title();

			$html = '';

			if ( 'wgm_gift_card' == $prod_type ) {

				$price_preview_html = '<span id="wps_wgm_price_preview"></span>';
				$currency_symbol    = get_woocommerce_currency_symbol();
				$currency_position  = get_option( 'woocommerce_currency_pos', 'left' );

				if ( 'left' === $currency_position || 'left_space' === $currency_position ) {
					$price_preview_html = ( 'left_space' === $currency_position ? $currency_symbol . ' ' : $currency_symbol ) . $price_preview_html;
				} else {
					$price_preview_html .= ( 'right_space' === $currency_position ? ' ' . $currency_symbol : $currency_symbol );
				}

				$html .= '<div class="wps_wgm_wrapper_for_preview"> 
						  <h2>' . $prod_title . '<span>' . $price_preview_html . '</span></h2>';
				if ( 'on' != $disable_from_field ) {
					$html .= '<p >' . __( 'From', 'woo-gift-cards-lite' ) . ' : <span class="wps_text_style" id="wps_from_preview"> ' . __( 'xyz test', 'woo-gift-cards-lite' ) . '</span> </p>';
				}
				if ( 'on' != $disable_to_email_field ) {
					$html .= '<p >' . __( 'To', 'woo-gift-cards-lite' ) . ' : <span class="wps_text_style" id="wps_to_preview">' . __( 'xyz@gmail.com', 'woo-gift-cards-lite' ) . '</span></p>';
				}
				if ( 'on' != $disable_message_field ) {
					$html .= '<p >' . __( 'Message', 'woo-gift-cards-lite' ) . ' : <span class="wps_text_style" id="wps_message_preview">' . __( 'Write your message gift card receiver', 'woo-gift-cards-lite' ) . '</span></p>';
				}
					$html .= '</div>';
			}
			echo wp_kses_post( $html );
		}
	}

	// PAR Compatibility.

	/**
	 * This function is used to display coupon redeem option on My Account page.
	 *
	 * @param  int $user_id user_id.
	 * @return void
	 */
	public function wps_wgm_coupon_redeem_option( $user_id ) {

		$wps_wgm_other_settings                    = get_option( 'wps_wgm_other_settings', array() );
		$wps_wgm_other_settings                    = ! empty( $wps_wgm_other_settings ) && is_array( $wps_wgm_other_settings ) ? $wps_wgm_other_settings : array();
		$wps_wgm_enable_coupon_conversion_settings = ! empty( $wps_wgm_other_settings['wps_wgm_enable_coupon_conversion_settings'] ) ? $wps_wgm_other_settings['wps_wgm_enable_coupon_conversion_settings'] : 'off';
		$wps_wgm_enter_points_rate                 = ! empty( $wps_wgm_other_settings['wps_wgm_enter_points_rate'] ) ? $wps_wgm_other_settings['wps_wgm_enter_points_rate'] : 1;
		$wps_wgm_enter_price_rate                  = ! empty( $wps_wgm_other_settings['wps_wgm_enter_price_rate'] ) ? $wps_wgm_other_settings['wps_wgm_enter_price_rate'] : 1;
		if ( 'on' === $wps_wgm_enable_coupon_conversion_settings ) {
			?>
			<div class="wps_wpr_wallet_conversion_wrap wps_wpr_main_section_all_wrap">
				<p class="wps_wpr_heading"><?php echo esc_html__( 'Convert gift coupons into points.', 'woo-gift-cards-lite' ); ?></p>
				<fieldset class="wps_wpr_each_section">
					<p>
						<?php echo esc_html__( 'Coupon Redeem rate : ', 'woo-gift-cards-lite' ); ?>
						<?php echo wp_kses( wc_price( $wps_wgm_enter_price_rate ), $this->wps_common_fun->wps_allowed_html_tags() ) . ' = ' . esc_html( $wps_wgm_enter_points_rate ) . esc_html__( ' Points', 'woo-gift-cards-lite' ); ?>
					</p>
					<form id="points_wallet" enctype="multipart/form-data" action="" method="post">
						<p class="woocommerce-FormRow woocommerce-FormRow--wide form-row form-row-wide">
							<label for="wps_custom_wallet_text">
								<?php esc_html_e( 'Enter your Coupon :', 'woo-gift-cards-lite' ); ?>
							</label>
						</p>
						<p class="wps-wpr_enter-points-wrap">
							<input type="text" placeholder="<?php esc_html_e( 'Enter Coupon', 'woo-gift-cards-lite' ); ?>" class="woocommerce-Input woocommerce-Input--number input-number" id="wps_wgm_coupon_redeem_value" style="width: 160px;">
							<input type="button" id= "wps_wgm_redeem_coupon" class="button" value="<?php esc_html_e( 'Redeem Coupon', 'woo-gift-cards-lite' ); ?>" data-id="<?php echo esc_html( $user_id ); ?>">
							<img class="wps_wgm_coupon_redeem_loader" src="<?php echo esc_html( WPS_WGC_URL . 'assets/images/loading.gif' ); ?>" width="30">
						</p>
						<div id="wps_wgm_coupon_redeem_notify"></div>
					</form>
				</fieldset>
			</div>
			<?php
		}
	}

	/**
	 * Atomically set a coupon's amount to zero and return the amount it held.
	 *
	 * Uses a conditional UPDATE so that, among concurrent requests, only the one
	 * whose update actually changes the row receives the balance.
	 *
	 * @param int    $coupon_id coupon_id.
	 * @param string $source    Where the balance goes (wallet, points), for the transaction log.
	 * @return float Claimed amount, or 0 if the coupon was already emptied.
	 */
	public function wps_wgm_claim_coupon_amount( $coupon_id, $source = 'unknown' ) {
		global $wpdb;

		$coupon_id = absint( $coupon_id );
		if ( empty( $coupon_id ) ) {
			return 0;
		}

		// Read directly from the database to bypass any stale object cache.
		$raw_amount = $wpdb->get_var( $wpdb->prepare( "SELECT meta_value FROM {$wpdb->postmeta} WHERE post_id = %d AND meta_key = 'coupon_amount' LIMIT 1", $coupon_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		if ( null === $raw_amount || ! is_numeric( $raw_amount ) || 0 >= (float) $raw_amount ) {
			return 0;
		}

		$updated = $wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->postmeta} SET meta_value = '0' WHERE post_id = %d AND meta_key = 'coupon_amount' AND meta_value = %s", $coupon_id, $raw_amount ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		clean_post_cache( $coupon_id );

		if ( empty( $updated ) ) {
			return 0;
		}

		// Transaction log: this write bypasses the meta API, so log it here.
		if ( class_exists( 'Wps_Wgm_Transactions' ) ) {
			Wps_Wgm_Transactions::log(
				array(
					'coupon_id'      => $coupon_id,
					'type'           => 'redeemed',
					'balance_before' => (float) $raw_amount,
					'balance_after'  => 0,
					'source'         => $source,
				)
			);
		}

		return (float) $raw_amount;
	}

	/**
	 * Update a gift card balance with a transaction-log label. Behaves exactly like
	 * update_post_meta() on coupon_amount; the label only names the change in the log.
	 *
	 * @param int    $coupon_id Coupon ID.
	 * @param mixed  $amount    New balance.
	 * @param string $type      Transaction type.
	 * @param array  $args      Label: order_id, source, note.
	 * @return void
	 */
	public function wps_wgm_update_amount_with_context( $coupon_id, $amount, $type, $args = array() ) {
		if ( function_exists( 'wps_wgm_update_coupon_amount_with_context' ) ) {
			wps_wgm_update_coupon_amount_with_context( $coupon_id, $amount, $type, '', $args );
		} else {
			update_post_meta( $coupon_id, 'coupon_amount', $amount );
		}
	}

	/**
	 * This function is used to redeem coupon amount.
	 *
	 * @return void
	 */
	public function wps_wgm_redeem_gift_card_coupon() {
		check_ajax_referer( 'wps-wgc-verify-nonce-check', 'wps_wgm_nonce_check' );

		$user_id     = get_current_user_id();
		$coupon_code = ! empty( $_POST['coupon_code'] ) ? sanitize_text_field( wp_unslash( $_POST['coupon_code'] ) ) : '';
		$response    = array();
		if ( ! empty( $coupon_code ) && ! empty( $user_id ) ) {

			$coupon = new WC_Coupon( $coupon_code );
			if ( ! empty( $coupon ) && is_object( $coupon ) ) {

				$coupon_id = $coupon->get_id();
				if ( ! empty( $coupon_id ) ) {

					// Security Fix #45219: Verify current user is the intended recipient.
					// This prevents attackers from hijacking cards by changing their account email.
					$current_user            = get_user_by( 'id', $user_id );
					$recipient_user_id       = get_post_meta( $coupon_id, 'wps_wgm_giftcard_coupon_recipient_user_id', true );
					$recipient_email         = get_post_meta( $coupon_id, 'wps_wgm_giftcard_coupon_mail_to', true );
					$recipient_binding_token = get_post_meta( $coupon_id, 'wps_wgm_giftcard_recipient_binding_token', true );

					// Validate recipient authorization using the most secure method available.
					// Priority: binding token > user ID > email (legacy only for old cards).
					$is_authorized = false;

					if ( ! empty( $recipient_binding_token ) ) {
						// Most secure: validate using the random binding token delivered with the card.
						// The token must be provided by the recipient as proof of card possession.
						$provided_token = ! empty( $_POST['wps_gc_token'] ) ? sanitize_text_field( wp_unslash( $_POST['wps_gc_token'] ) ) : '';
						if ( ! empty( $provided_token ) ) {
							$is_authorized = hash_equals( $recipient_binding_token, $provided_token );
						}
					} elseif ( ! empty( $recipient_user_id ) ) {
						// Fallback: validate by user ID (for cards issued between fix attempts).
						$is_authorized = ( $current_user && $user_id === (int) $recipient_user_id );
					} elseif ( ! empty( $recipient_email ) ) {
						// Legacy: validate by email (ONLY for old cards created before any fix).
						// This path is vulnerable but maintained for backwards compatibility.
						$is_authorized = ( $current_user && $current_user->user_email === $recipient_email );
					}

					if ( ! $is_authorized ) {
						$response = array(
							'result' => false,
							'msg'    => __( 'You are not authorized to redeem this gift card. This gift card was sent to a different recipient.', 'woo-gift-cards-lite' ),
						);
						wp_send_json( $response );
						wp_die();
					}

					$coupon_amount = $coupon->get_amount();
					if ( $coupon->is_valid() ) {
						// Atomically claim the coupon balance before crediting points.
						if ( $coupon_amount > 0 ) {
							$coupon_amount = $this->wps_wgm_claim_coupon_amount( $coupon_id, 'points' );
						}
						if ( $coupon_amount > 0 ) {

							$coupon->set_amount( 0 );
							$coupon->save();
							$this->wps_wgm_updating_par_points( $user_id, $coupon_amount, $coupon );
							do_action( 'wps_wgm_send_mail_remaining_amount', $coupon_id, 0 );
							$response['result'] = true;
							$response['msg']    = esc_html__( 'Coupon redeem successfully...', 'woo-gift-cards-lite' );
						} else {

							$response['result'] = false;
							$response['msg']    = esc_html__( 'The coupon has already been redeemed', 'woo-gift-cards-lite' );
						}
					} else {
						$response['result'] = false;
						$response['msg']    = esc_html__( 'Expired Coupon', 'woo-gift-cards-lite' );
					}
				} else {

					$response['result'] = false;
					$response['msg']    = esc_html__( 'Invalid Coupon', 'woo-gift-cards-lite' );
				}
			} else {

				$response['result'] = false;
				$response['msg']    = esc_html__( 'Invalid Coupon', 'woo-gift-cards-lite' );
			}
		} else {

			$response['result'] = false;
			$response['msg']    = esc_html__( 'Please enter values', 'woo-gift-cards-lite' );
		}
		wp_send_json( $response );
		wp_die();
	}

	/**
	 * This function is used to rewards points to user.
	 *
	 * @param int    $user_id       user_id.
	 * @param int    $coupon_amount coupon_amount.
	 * @param object $coupon        coupon.
	 * @return void
	 */
	public function wps_wgm_updating_par_points( $user_id, $coupon_amount, $coupon ) {

		// get conversion rate.
		$wps_wgm_other_settings    = get_option( 'wps_wgm_other_settings', array() );
		$wps_wgm_other_settings    = ! empty( $wps_wgm_other_settings ) && is_array( $wps_wgm_other_settings ) ? $wps_wgm_other_settings : array();
		$wps_wgm_enter_points_rate = ! empty( $wps_wgm_other_settings['wps_wgm_enter_points_rate'] ) ? $wps_wgm_other_settings['wps_wgm_enter_points_rate'] : 1;
		$wps_wgm_enter_price_rate  = ! empty( $wps_wgm_other_settings['wps_wgm_enter_price_rate'] ) ? $wps_wgm_other_settings['wps_wgm_enter_price_rate'] : 1;

		// get points and details.
		$get_points            = get_user_meta( $user_id, 'wps_wpr_points', true );
		$get_points            = ! empty( $get_points ) ? $get_points : 0;
		$coupon_redeem_details = get_user_meta( $user_id, 'points_details', true );
		$coupon_redeem_details = ! empty( $coupon_redeem_details ) && is_array( $coupon_redeem_details ) ? $coupon_redeem_details : array();
		$calculated_points     = (int) ( $coupon_amount * $wps_wgm_enter_points_rate / $wps_wgm_enter_price_rate );
		$updated_points        = (int) $get_points + $calculated_points;

		if ( isset( $coupon_redeem_details['gift_coupon_redeem_details'] ) && ! empty( $coupon_redeem_details['gift_coupon_redeem_details'] ) ) {

			$arr = array(
				'date'                       => date_i18n( 'Y-m-d h:i:sa' ),
				'gift_coupon_redeem_details' => $calculated_points,
				'coupon_name'                => $coupon->get_code(),
			);
			$coupon_redeem_details['gift_coupon_redeem_details'][] = $arr;
		} else {

			$arr = array(
				'date'                       => date_i18n( 'Y-m-d h:i:sa' ),
				'gift_coupon_redeem_details' => $calculated_points,
				'coupon_name'                => $coupon->get_code(),
			);
			$coupon_redeem_details['gift_coupon_redeem_details'][] = $arr;
		}

		// updating values.
		update_user_meta( $user_id, 'wps_wpr_points', $updated_points );
		update_user_meta( $user_id, 'points_details', $coupon_redeem_details );

		$wps_wpr_notificatin_array  = get_option( 'wps_wpr_notificatin_array', true );
		$wps_wpr_notificatin_enable = isset( $wps_wpr_notificatin_array['wps_wpr_notification_setting_enable'] ) ? intval( $wps_wpr_notificatin_array['wps_wpr_notification_setting_enable'] ) : 0;

		if ( 1 == $wps_wpr_notificatin_enable ) {
			$user    = get_user_by( 'id', $user_id );
			$subject = 'Updated Points Notification';
			$message = 'Your coupon has been successfully redeemed, ' . $calculated_points . ' points are successfully added to your account. Your Points are updated to ' . $updated_points;

			wc_mail( $user->user_email, $subject, $message );
		}
	}

	/**
	 * This function is used to create coupon redeem log on user end.
	 *
	 * @param  array $point_log point_log.
	 * @return void
	 */
	public function wps_wgm_user_end_points_log( $point_log ) {

		if ( array_key_exists( 'gift_coupon_redeem_details', $point_log ) ) {
			?>
			<div class="wps_wpr_slide_toggle">
				<p class="wps_wpr_view_log_notice wps_wpr_common_slider"><?php esc_html_e( 'Gift Coupon Redeem Points', 'woo-gift-cards-lite' ); ?><a class ="wps_wpr_open_toggle"  href="javascript:;"></a></p>
				<div class="wps_wpr_points_view">
					<table class="wps_wpr_common_table">
						<thead>
							<tr>
								<th class="wps-wpr-view-log-Date">
									<span class="wps_wpr_nobr"><?php echo esc_html__( 'Date', 'woo-gift-cards-lite' ); ?></span>
								</th>
								<th class="wps-wpr-view-log-Status">
									<span class="wps_wpr_nobr"><?php echo esc_html__( 'Point Status', 'woo-gift-cards-lite' ); ?></span>
								</th>
								<th class="wps-wpr-view-log-Status">
									<span class="wps_wpr_nobr"><?php echo esc_html__( 'Coupon Name', 'woo-gift-cards-lite' ); ?></span>
								</th>
							</tr>
						</thead>
						<?php
						foreach ( $point_log['gift_coupon_redeem_details'] as $key => $value ) {
							?>
							<tr>
								<td><?php echo esc_html( wps_wpr_set_the_wordpress_date_format( $value['date'] ) ); ?></td>
								<td><?php echo '+' . esc_html( $value['gift_coupon_redeem_details'] ); ?></td>
								<td><?php echo esc_html( $value['coupon_name'] ); ?></td>
							</tr>
							<?php
						}
						?>
					</table>
				</div>
			</div>
			<?php
		}
	}

	/**
	 * This function is used to send mail to sender on receiver.
	 *
	 * @param  array $coupon_code coupon_code.
	 * @param  array $the_coupon the_coupon.
	 * @param  array $order_id order_id.
	 * @return void
	 */
	public function wps_wgm_send_mail_to_sender_on_reciever( $coupon_code, $the_coupon, $order_id ) {

		if ( empty( $coupon_code ) || empty( $the_coupon ) || empty( $order_id ) ) {
			return;
		}

		$mail_settings   = get_option( 'wps_wgm_mail_settings', array() );
		$enable_reminder = $this->wps_common_fun->wps_wgm_get_template_data( $mail_settings, 'wps_wgm_mail_setting_enable_notify_sender' );

		if ( 'on' !== $enable_reminder ) {
			return;
		}

		$coupon_id = $the_coupon->get_id();
		$order     = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}

		$content     = $the_coupon->get_description();
		$is_giftcard = false;

		if ( strpos( $content, 'GIFTCARD ORDER #' ) !== false ) {
			$is_giftcard = true;
		} elseif (
			strpos( $content, 'Imported Coupon' ) !== false &&
			get_post_meta( $coupon_id, 'wps_wgm_imported_coupon', true ) === 'purchased'
		) {
			$is_giftcard = true;
		}

		if ( $is_giftcard ) {
			$order_id_generated = get_post_meta( $coupon_id, 'wps_wgm_giftcard_coupon', true );
			if ( ! empty( $order_id_generated ) ) {
				$order_generated = wc_get_order( $order_id_generated );
				if ( $order_generated instanceof WC_Order ) {
					$sender_email = $order_generated->get_billing_email();

					$recipient_email = get_post_meta( $coupon_id, 'wps_wgm_giftcard_coupon_mail_to', true );

					if ( $sender_email && is_email( $sender_email ) ) {
						// Write to the sender in the language they bought the card in (Polylang).
						Wps_Wgm_Polylang::switch_lang( Wps_Wgm_Polylang::get_order_lang( $order_generated ) );
						try {
							$site_name = get_bloginfo( 'name' );
							// translators: %s: Site name.
							$subject = sprintf( __( 'Your gift card has been used – %s', 'woo-gift-cards-lite' ), $site_name );

							// translators: %1$s: Coupon code, %2$s: Recipient email, %3$s: Site name.
							$message = sprintf( __( 'Hello, your gift card (code: %1$s) sent to %2$s was recently used on %3$s.', 'woo-gift-cards-lite' ), $coupon_code, $recipient_email, $site_name );

							wc_mail( $sender_email, $subject, $message );
						} finally {
							// Always switch back, even if a mail plugin throws (#298).
							Wps_Wgm_Polylang::restore_lang();
						}
					}
				}
			}
		}
	}

	/**
	 * This function is used to disable gift card on order status change.
	 *
	 * @param int $order_id order_id.
	 * @return void
	 */
	public function wps_disable_giftcard_on_order_status( $order_id ) {

		$wps_wgc_enable = wps_wgm_giftcard_enable();
		if ( $wps_wgc_enable ) {
			$order = wc_get_order( $order_id );
			if ( ! $order ) {
				return;
			}

			// Label the transaction log rows written when the cards are disabled (#295).
			$wps_wgm_tx = class_exists( 'Wps_Wgm_Transactions' );
			if ( $wps_wgm_tx ) {
				Wps_Wgm_Transactions::set_context(
					'disabled',
					array(
						'order_id' => $order_id,
						'source'   => 'order',
						/* translators: %s: order status. */
						'note'     => sprintf( 'Purchase order %s: gift card disabled', $order->get_status() ),
					)
				);
			}
			try {
				foreach ( $order->get_items() as $item_id => $item ) {
					$giftcoupon = wps_wgm_hpos_get_meta_data( $order_id, "$order_id#$item_id", true );
					if ( isset( $giftcoupon ) && ! empty( $giftcoupon ) ) {
						foreach ( $giftcoupon as $key => $value ) {
							$coupon_data = new WC_Coupon( $value );
							$coupon_id   = $coupon_data->get_id();
							update_post_meta( $coupon_id, '_wps_giftcard_enabled', 'no' );
						}
					}
				}
			} finally {
				if ( $wps_wgm_tx ) {
					Wps_Wgm_Transactions::clear_context();
				}
			}
		}
	}

	/**
	 * Limit how much of an order can be paid with gift card coupons.
	 *
	 * @param float     $discount Discount to apply.
	 * @param float     $discounting_amount Amount being discounted.
	 * @param array     $cart_item Cart item data.
	 * @param bool      $single Whether the coupon is applied to a single item.
	 * @param WC_Coupon $coupon Coupon object.
	 * @return float
	 */
	public function wps_wgm_limit_giftcard_discount_amount( $discount, $discounting_amount, $cart_item, $single, $coupon ) {
		return $this->wps_common_fun->wps_wgm_limit_giftcard_discount_amount(
			$discount,
			$discounting_amount,
			$cart_item,
			$single,
			$coupon
		);
	}

	/**
	 * This function is used to disable specific coupon conditionally.
	 *
	 * @throws Exception If coupon is disabled.
	 * @param bool   $is_valid is_valid.
	 * @param object $coupon coupon.
	 * @return bool
	 */
	public function wps_disable_specific_coupon_conditionally( $is_valid, $coupon ) {
		$coupon_id = $coupon->get_id();

		$enabled = get_post_meta( $coupon_id, '_wps_giftcard_enabled', true );

		if ( 'no' === $enabled ) {
			throw new Exception( esc_html__( 'This gift card has been disabled.', 'woo-gift-cards-lite' ) );
		}

		// CVE-2026-19436 Fix: Prevent discount coupons from being applied to gift card purchases.
		// Gift cards should always be sold at face value to prevent exploitation where a customer
		// buys a discounted gift card but receives the full pre-discount value as spendable credit.
		if ( ! $this->wps_common_fun->wps_wgm_is_giftcard_coupon( $coupon ) ) {
			// This is a regular discount coupon, check if cart contains gift card products.
			if ( ! empty( WC()->cart ) ) {
				foreach ( WC()->cart->get_cart() as $cart_item ) {
					$_product = wc_get_product( $cart_item['product_id'] );
					if ( $_product && $_product->is_type( 'wgm_gift_card' ) ) {
						throw new Exception( esc_html__( 'Discount coupons cannot be applied to gift card purchases. Please remove gift cards from your cart to use this coupon.', 'woo-gift-cards-lite' ) );
					}
				}
			}
		}

		return $is_valid;
	}

	/**
	 * Validate coupon usage restriction based on daily redemption limits per user.
	 *
	 * @param bool      $is_valid Whether the coupon is valid.
	 * @param WC_Coupon $coupon The coupon object.
	 * @return bool
	 * @throws Exception If the daily redemption limit is exceeded.
	 */
	public function wps_wgm_validate_daily_redemption_limit( $is_valid, $coupon ) {
		$general_settings = wps_wgm_get_plugin_option( 'wps_wgm_general_settings' );
		$limit            = $this->wps_common_fun->wps_wgm_get_template_data( $general_settings, 'wps_wgm_general_setting_daily_redemption_limit' );
		$limit            = is_numeric( $limit ) ? absint( $limit ) : 0;
		$limit            = (int) apply_filters( 'wps_wgm_daily_redemption_limit', $limit, $coupon );

		if ( $limit <= 0 ) {
			return $is_valid;
		}

		if ( ! $this->wps_common_fun->wps_wgm_is_giftcard_coupon( $coupon ) ) {
			return $is_valid;
		}

		$user_id       = get_current_user_id();
		$billing_email = '';
		if ( $user_id > 0 ) {
			$user = get_userdata( $user_id );
			if ( $user && ! empty( $user->user_email ) ) {
				$billing_email = $user->user_email;
			}
		}

		if ( empty( $billing_email ) && function_exists( 'WC' ) && WC()->customer ) {
			$billing_email = WC()->customer->get_billing_email();
			if ( empty( $billing_email ) ) {
				$billing_email = WC()->customer->get_email();
			}
		}

		$posted_nonce_verified = false;
		$checkout_nonce        = filter_input( INPUT_POST, 'woocommerce-process-checkout-nonce', FILTER_UNSAFE_RAW );
		if ( ! empty( $checkout_nonce ) ) {
			$checkout_nonce        = sanitize_text_field( $checkout_nonce );
			$posted_nonce_verified = wp_verify_nonce( $checkout_nonce, 'woocommerce-process_checkout' );
		}

		if ( ! $posted_nonce_verified ) {
			$cart_nonce = filter_input( INPUT_POST, 'woocommerce-cart-nonce', FILTER_UNSAFE_RAW );
			if ( ! empty( $cart_nonce ) ) {
				$cart_nonce            = sanitize_text_field( $cart_nonce );
				$posted_nonce_verified = wp_verify_nonce( $cart_nonce, 'woocommerce-cart' );
			}
		}

		if ( ! $posted_nonce_verified ) {
			$security_nonce = filter_input( INPUT_POST, 'security', FILTER_UNSAFE_RAW );
			if ( ! empty( $security_nonce ) ) {
				$security_nonce = sanitize_text_field( $security_nonce );
				if ( wp_verify_nonce( $security_nonce, 'update-order-review' ) || wp_verify_nonce( $security_nonce, 'apply-coupon' ) ) {
					$posted_nonce_verified = true;
				}
			}
		}

		if ( $posted_nonce_verified && empty( $billing_email ) ) {
			$billing_email_post = filter_input( INPUT_POST, 'billing_email', FILTER_UNSAFE_RAW );
			if ( ! empty( $billing_email_post ) ) {
				$billing_email = sanitize_email( $billing_email_post );
			}
		}

		if ( $posted_nonce_verified && empty( $billing_email ) ) {
			$post_data     = array();
			$post_data_raw = filter_input( INPUT_POST, 'post_data', FILTER_UNSAFE_RAW );
			if ( ! empty( $post_data_raw ) ) {
				$post_data_raw = sanitize_text_field( $post_data_raw );
				parse_str( $post_data_raw, $post_data );
				if ( isset( $post_data['billing_email'] ) ) {
					$billing_email = sanitize_email( $post_data['billing_email'] );
				}
			}
		}

		if ( empty( $user_id ) && ! empty( $billing_email ) ) {
			$user = get_user_by( 'email', $billing_email );
			if ( $user && isset( $user->ID ) ) {
				$user_id = (int) $user->ID;
			}
		}

		if ( empty( $user_id ) && empty( $billing_email ) ) {
			return $is_valid;
		}

		$order_statuses = apply_filters(
			'wps_wgm_daily_redemption_order_statuses',
			array( 'processing', 'completed', 'on-hold', 'pending' )
		);

		$today_date = date_i18n( 'Y-m-d', current_time( 'timestamp' ) );
		$start_time = $today_date . ' 00:00:00';
		$end_time   = $today_date . ' 23:59:59';

		$query_args = array(
			'limit'        => -1,
			'status'       => $order_statuses,
			'date_created' => $start_time . '...' . $end_time,
		);

		if ( ! empty( $billing_email ) ) {
			$query_args['billing_email'] = $billing_email;
		} else {
			$query_args['customer_id'] = $user_id;
		}

		$orders           = wc_get_orders( $query_args );
		$redemption_count = 0;

		if ( ! empty( $orders ) ) {
			foreach ( $orders as $order ) {
				if ( ! $order instanceof WC_Order ) {
					continue;
				}
				$coupon_codes = $order->get_coupon_codes();
				if ( empty( $coupon_codes ) ) {
					continue;
				}
				foreach ( $coupon_codes as $code ) {
					$order_coupon = new WC_Coupon( $code );
					if ( $this->wps_common_fun->wps_wgm_is_giftcard_coupon( $order_coupon ) ) {
						++$redemption_count;
					}
				}
			}
		}

		$cart_count = 0;
		if ( function_exists( 'WC' ) && WC()->cart ) {
			$applied_coupons = WC()->cart->get_applied_coupons();
			if ( is_array( $applied_coupons ) && ! empty( $applied_coupons ) ) {
				foreach ( $applied_coupons as $code ) {
					$cart_coupon = new WC_Coupon( $code );
					if ( $this->wps_common_fun->wps_wgm_is_giftcard_coupon( $cart_coupon ) ) {
						++$cart_count;
					}
				}
			}

			if ( ! in_array( $coupon->get_code(), $applied_coupons, true ) ) {
				++$cart_count;
			}
		} else {
			$cart_count = 1;
		}

		if ( ( $redemption_count + $cart_count ) > $limit ) {
			// translators: %d is the maximum number of redemptions allowed per day.
			throw new Exception( sprintf( esc_html__( 'Daily gift card redemption limit reached. You can redeem up to %d gift card(s) per day.', 'woo-gift-cards-lite' ), absint( $limit ) ) );
		}

		return $is_valid;
	}
		/**
		 * Check if product is a gift card.
		 *
		 * @param int $product_id Product ID.
		 * @return bool Whether the product is a gift card.
		 * @since 3.2.10
		 */
	private function wps_wgc_is_gift_card_product( $product_id ) {
		$product = wc_get_product( $product_id );
		if ( ! $product ) {
			return false;
		}

		// Check if product type is gift card.
		return 'wgm_gift_card' === $product->get_type();
	}

	/**
	 * Exclude gift card amounts from free shipping calculation.
	 * Filters the cart subtotal used by WC_Shipping_Free_Shipping.
	 *
	 * @param array $packages Shipping packages.
	 * @return array Modified packages with adjusted totals.
	 * @since 3.2.10
	 */
	public function wps_wgc_exclude_gc_from_free_shipping( $packages ) {
		if ( ! WC()->cart || WC()->cart->is_empty() ) {
			return $packages;
		}

		foreach ( $packages as $package_key => $package ) {
			$gc_total = 0;

			// Calculate total of gift card items.
			foreach ( $package['contents'] as $item_key => $item ) {
				if ( isset( $item['data'] ) && $this->wps_wgc_is_gift_card_product( $item['data']->get_id() ) ) {
					$gc_total += $item['line_total'];
				}
			}

			// Adjust package contents_cost to exclude gift cards.
			if ( $gc_total > 0 && isset( $packages[ $package_key ]['contents_cost'] ) ) {
				$packages[ $package_key ]['contents_cost'] = max( 0, $packages[ $package_key ]['contents_cost'] - $gc_total );
			}
		}

		return $packages;
	}

	/**
	 * Generate fallback gift card messages based on occasion.
	 *
	 * @param string $occasion The occasion for the gift card.
	 * @param string $recipient_name The recipient's name (optional).
	 * @return array Array of 3 fallback messages.
	 */
	private function wps_gc_get_fallback_messages( $occasion, $recipient_name = '' ) {
		$name_prefix = ! empty( $recipient_name ) ? $recipient_name . ', ' : '';

		$messages = array();

		switch ( strtolower( $occasion ) ) {
			case 'birthday':
				$messages = array(
					$name_prefix . 'Wishing you a fantastic birthday filled with joy and laughter!',
					$name_prefix . 'Happy Birthday! May your special day be as wonderful as you are.',
					$name_prefix . 'Celebrate big today! Sending you warmest birthday wishes.',
				);
				break;

			case 'christmas':
			case 'xmas':
				$messages = array(
					$name_prefix . 'Merry Christmas! Wishing you peace, joy, and happiness this holiday season.',
					$name_prefix . 'May your Christmas be filled with warmth, love, and cherished moments.',
					$name_prefix . 'Sending you holiday cheer and best wishes for a Merry Christmas!',
				);
				break;

			case 'anniversary':
				$messages = array(
					$name_prefix . 'Happy Anniversary! Here\'s to many more years of happiness together.',
					$name_prefix . 'Congratulations on your special day! Wishing you continued love and joy.',
					$name_prefix . 'Celebrating your love today and always. Happy Anniversary!',
				);
				break;

			case 'wedding':
				$messages = array(
					$name_prefix . 'Congratulations on your wedding! Wishing you a lifetime of love and happiness.',
					$name_prefix . 'Best wishes on your special day and for a wonderful life together!',
					$name_prefix . 'May your marriage be filled with love, laughter, and endless joy.',
				);
				break;

			case 'thank you':
				$messages = array(
					$name_prefix . 'Thank you for everything! Your kindness means the world to me.',
					$name_prefix . 'I\'m so grateful for you. Thank you for being amazing!',
					$name_prefix . 'A heartfelt thank you for your thoughtfulness and generosity.',
				);
				break;

			case 'congratulations':
				$messages = array(
					$name_prefix . 'Congratulations! You deserve all the success coming your way.',
					$name_prefix . 'Well done! Your hard work and dedication have paid off.',
					$name_prefix . 'So proud of you! Congratulations on this amazing achievement!',
				);
				break;

			case 'valentine\'s day':
			case 'valentine':
				$messages = array(
					$name_prefix . 'Happy Valentine\'s Day! You make my heart smile every day.',
					$name_prefix . 'Sending you all my love on this special day. Happy Valentine\'s!',
					$name_prefix . 'You\'re my favorite person. Happy Valentine\'s Day, sweetheart!',
				);
				break;

			case 'new year':
				$messages = array(
					$name_prefix . 'Happy New Year! May this year bring you joy, success, and prosperity.',
					$name_prefix . 'Wishing you a fantastic new year filled with wonderful opportunities!',
					$name_prefix . 'Cheers to new beginnings! Happy New Year!',
				);
				break;

			case 'graduation':
				$messages = array(
					$name_prefix . 'Congratulations on your graduation! The future is bright!',
					$name_prefix . 'You did it! Wishing you success in your next chapter.',
					$name_prefix . 'So proud of your achievement! Congratulations, graduate!',
				);
				break;

			default: // special occasion.
				$messages = array(
					$name_prefix . 'Enjoy this special gift! Wishing you happiness and joy.',
					$name_prefix . 'Thinking of you and sending warm wishes your way!',
					$name_prefix . 'Hope this brings a smile to your face. You deserve it!',
				);
				break;
		}

		return $messages;
	}

	/**
	 * AI-powered message suggestion handler.
	 *
	 * @name wps_gc_ai_suggest_message.
	 * @author WP Swings <webmaster@wpswings.com>
	 * @link http://www.wpswings.com/
	 */
	public function wps_gc_ai_suggest_message() {
		check_ajax_referer( 'wps-wgc-verify-nonce', 'wps_wgm_nonce_check' );

		$occasion       = isset( $_POST['occasion'] ) ? sanitize_text_field( wp_unslash( $_POST['occasion'] ) ) : 'special occasion';
		$recipient_name = isset( $_POST['recipient_name'] ) ? sanitize_text_field( wp_unslash( $_POST['recipient_name'] ) ) : '';
		$relationship   = isset( $_POST['relationship'] ) ? sanitize_text_field( wp_unslash( $_POST['relationship'] ) ) : '';
		$template_id    = isset( $_POST['template_id'] ) ? sanitize_text_field( wp_unslash( $_POST['template_id'] ) ) : '';
		$product_id     = isset( $_POST['product_id'] ) ? absint( wp_unslash( $_POST['product_id'] ) ) : 0;

		// Get template information to determine occasion.
		$template_occasion = 'special occasion';
		if ( ! empty( $template_id ) ) {
			// Get template name/title to determine the occasion.
			$template_post = get_post( $template_id );
			if ( $template_post ) {
				$template_title = strtolower( $template_post->post_title );

				// Detect occasion from template name.
				if ( strpos( $template_title, 'birthday' ) !== false ) {
					$template_occasion = 'birthday';
				} elseif ( strpos( $template_title, 'christmas' ) !== false || strpos( $template_title, 'xmas' ) !== false ) {
					$template_occasion = 'Christmas';
				} elseif ( strpos( $template_title, 'anniversary' ) !== false ) {
					$template_occasion = 'anniversary';
				} elseif ( strpos( $template_title, 'wedding' ) !== false ) {
					$template_occasion = 'wedding';
				} elseif ( strpos( $template_title, 'thank' ) !== false ) {
					$template_occasion = 'thank you';
				} elseif ( strpos( $template_title, 'congratulation' ) !== false ) {
					$template_occasion = 'congratulations';
				} elseif ( strpos( $template_title, 'valentine' ) !== false ) {
					$template_occasion = 'Valentine\'s Day';
				} elseif ( strpos( $template_title, 'new year' ) !== false ) {
					$template_occasion = 'New Year';
				} elseif ( strpos( $template_title, 'graduation' ) !== false ) {
					$template_occasion = 'graduation';
				}
			}
		}

		// Use template-detected occasion, or fall back to passed occasion.
		$occasion = ! empty( $template_occasion ) ? $template_occasion : $occasion;

		// Get API key from settings.
		$customizable_settings = get_option( 'wps_wgm_customizable_settings', array() );
		$api_key               = isset( $customizable_settings['wps_gc_claude_api_key'] ) ? $customizable_settings['wps_gc_claude_api_key'] : '';

		// Check if API key is set.
		if ( empty( $api_key ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'AI service is not configured. Please contact the administrator.', 'woo-gift-cards-lite' ),
				)
			);
			return;
		}

		// Build context for Claude.
		$context = "Write 3 short gift card messages (maximum 25 words each) for a {$occasion} gift";
		if ( ! empty( $recipient_name ) ) {
			$context .= " to {$recipient_name}";
		}
		if ( ! empty( $relationship ) ) {
			$context .= " (recipient is my {$relationship})";
		}
		$context .= '. Return only a JSON array of strings like: ["message 1", "message 2", "message 3"]. No additional text.';

		// Call Claude API.
		$response = wp_remote_post(
			'https://api.anthropic.com/v1/messages',
			array(
				'headers' => array(
					'x-api-key'         => $api_key,
					'anthropic-version' => '2023-06-01',
					'content-type'      => 'application/json',
				),
				'body'    => wp_json_encode(
					array(
						'model'      => 'claude-3-5-sonnet-20241022',
						'max_tokens' => 300,
						'messages'   => array(
							array(
								'role'    => 'user',
								'content' => $context,
							),
						),
					)
				),
				'timeout' => 30,
			)
		);

		// Handle API errors - use fallback messages.
		if ( is_wp_error( $response ) ) {
			$fallback_suggestions = $this->wps_gc_get_fallback_messages( $occasion, $recipient_name );
			wp_send_json_success(
				array(
					'suggestions' => $fallback_suggestions,
					'fallback'    => true,
				)
			);
			return;
		}

		$response_code = wp_remote_retrieve_response_code( $response );
		if ( 200 !== $response_code ) {
			$fallback_suggestions = $this->wps_gc_get_fallback_messages( $occasion, $recipient_name );
			wp_send_json_success(
				array(
					'suggestions' => $fallback_suggestions,
					'fallback'    => true,
				)
			);
			return;
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( ! isset( $body['content'] ) || ! isset( $body['content'][0] ) || ! isset( $body['content'][0]['text'] ) ) {
			$fallback_suggestions = $this->wps_gc_get_fallback_messages( $occasion, $recipient_name );
			wp_send_json_success(
				array(
					'suggestions' => $fallback_suggestions,
					'fallback'    => true,
				)
			);
			return;
		}

		// Extract the suggestions from Claude's response.
		$text = $body['content'][0]['text'];

		// Try to parse as JSON array.
		$suggestions = json_decode( $text, true );

		// If not valid JSON, try to extract array from markdown code blocks.
		if ( ! is_array( $suggestions ) ) {
			// Remove markdown code blocks.
			$text        = preg_replace( '/```json\s*/', '', $text );
			$text        = preg_replace( '/```\s*/', '', $text );
			$suggestions = json_decode( trim( $text ), true );
		}

		// Fallback: split by newlines if still not an array.
		if ( ! is_array( $suggestions ) ) {
			$lines       = explode( "\n", $text );
			$suggestions = array();
			foreach ( $lines as $line ) {
				$line = trim( $line );
				// Remove bullet points, numbers, quotes.
				$line = preg_replace( '/^[\d\-\*\.\)]+\s*/', '', $line );
				$line = trim( $line, '"' );
				if ( ! empty( $line ) && strlen( $line ) > 10 ) {
					$suggestions[] = $line;
					if ( count( $suggestions ) >= 3 ) {
						break;
					}
				}
			}
		}

		// Ensure we have exactly 3 suggestions.
		$suggestions = array_slice( array_filter( $suggestions ), 0, 3 );

		if ( empty( $suggestions ) ) {
			$fallback_suggestions = $this->wps_gc_get_fallback_messages( $occasion, $recipient_name );
			wp_send_json_success(
				array(
					'suggestions' => $fallback_suggestions,
					'fallback'    => true,
				)
			);
			return;
		}

		wp_send_json_success(
			array(
				'suggestions' => $suggestions,
			)
		);
	}

	/**
	 * Display gift card details on the Thank You page.
	 *
	 * @since 1.0.0
	 * @param int $order_id The order ID.
	 * @author WP Swings <webmaster@wpswings.com>
	 * @link https://www.wpswings.com/
	 */
	public function wps_wgm_display_gift_cards_on_thankyou_page( $order_id ) {
		$wps_wgc_enable = wps_wgm_giftcard_enable();

		if ( ! $wps_wgc_enable ) {
			return;
		}

		$order = wc_get_order( $order_id );

		if ( ! $order ) {
			return;
		}

		// Get dashboard color from settings (pro feature) with fallback.
		$general_settings = get_option( 'wps_wgm_general_settings', array() );
		$dashboard_color  = $this->wps_common_fun->wps_wgm_get_template_data( $general_settings, 'wps_wgm_giftcard_dashboard_color' );

		// Fallback colors if setting doesn't exist.
		$coupon_color = ! empty( $dashboard_color ) ? esc_attr( $dashboard_color ) : '#663399';
		$button_color = ! empty( $dashboard_color ) ? esc_attr( $dashboard_color ) : '#17a2b8';
		$button_hover = ! empty( $dashboard_color ) ? $this->adjust_brightness( $dashboard_color, -20 ) : '#138496';

		$gift_cards_found = false;
		$gift_card_data   = array();

		// Loop through order items to find gift card products.
		foreach ( $order->get_items() as $item_id => $item ) {
			$product_id = $item->get_product_id();
			$product    = $item->get_product();

			if ( ! $product ) {
				continue;
			}

			$product_type = $product->get_type();

			// Check if this is a gift card product.
			if ( 'wgm_gift_card' === $product_type ) {
				$gift_cards_found = true;

				// Get gift card details from item meta.
				$to_email       = $item->get_meta( 'To', true );
				$from_name      = $item->get_meta( 'From', true );
				$message        = $item->get_meta( 'Message', true );
				$original_price = $item->get_meta( 'Original Price', true );

				// Get associated coupons for this order.
				$args = array(
					'posts_per_page' => -1,
					'post_type'      => 'shop_coupon',
					'post_status'    => 'publish',
					'meta_query'     => array(
						array(
							'key'     => 'wps_wgm_giftcard_coupon',
							'value'   => $order_id,
							'compare' => '=',
						),
					),
				);

				$coupons = get_posts( $args );

				foreach ( $coupons as $coupon_post ) {
					$coupon_code = $coupon_post->post_title;
					$coupon_id   = $coupon_post->ID;

					// Get coupon details.
					$coupon          = new WC_Coupon( $coupon_code );
					$coupon_amount   = $coupon->get_amount();
					$coupon_expiry   = $coupon->get_date_expires();
					$recipient_email = get_post_meta( $coupon_id, 'wps_wgm_giftcard_coupon_mail_to', true );

					// Store gift card data.
					$gift_card_data[] = array(
						'coupon_code' => $coupon_code,
						'amount'      => $coupon_amount,
						'balance'     => $coupon_amount,
						'expiry_date' => $coupon_expiry ? $coupon_expiry->date( 'F j, Y' ) : __( 'No Expiry', 'woo-gift-cards-lite' ),
						'recipient'   => $recipient_email ? $recipient_email : $to_email,
						'from'        => $from_name,
						'message'     => $message,
					);
				}
			}
		}

		// Display gift card details if found.
		if ( $gift_cards_found && ! empty( $gift_card_data ) ) {
			?>
			<section class="wps-wgm-thankyou-giftcards">
				<h2 class="woocommerce-order-details__title"><?php esc_html_e( 'Your Gift Card Details', 'woo-gift-cards-lite' ); ?></h2>
				<p><?php esc_html_e( 'Your gift card(s) have been generated successfully. Here are the details:', 'woo-gift-cards-lite' ); ?></p>

				<?php foreach ( $gift_card_data as $gift_card ) : ?>
					<div class="wps-wgm-giftcard-box" style="border: 2px solid #ddd; padding: 20px; margin: 15px 0; background-color: #f9f9f9; border-radius: 5px;">
						<h3 style="margin-top: 0; color: #333;"><?php esc_html_e( 'Gift Card', 'woo-gift-cards-lite' ); ?></h3>

						<table class="wps-wgm-giftcard-details" style="width: 100%; margin-bottom: 10px;">
							<tbody>
								<tr>
									<td style="padding: 8px 0; font-weight: bold; width: 30%;">
										<?php esc_html_e( 'Coupon Code:', 'woo-gift-cards-lite' ); ?>
									</td>
									<td style="padding: 8px 0;">
										<div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;padding:0 10px;">
											<strong style="font-size: 18px; color: <?php echo esc_attr( $coupon_color ); ?>; background: #fff; padding: 5px 10px; border: 1px dashed <?php echo esc_attr( $coupon_color ); ?>; border-radius: 3px; display: inline-block;" class="wps-giftcard-code">
												<?php echo esc_html( $gift_card['coupon_code'] ); ?>
											</strong>
											<button type="button" class="wps-copy-coupon-btn" data-coupon="<?php echo esc_attr( $gift_card['coupon_code'] ); ?>" style="background: <?php echo esc_attr( $button_color ); ?>; color: #fff; border: none; padding: 8px 15px; border-radius: 3px; cursor: pointer; font-size: 14px; transition: background 0.3s ease; margin:0;">
												<?php esc_html_e( 'Copy Code', 'woo-gift-cards-lite' ); ?>
											</button>
										</div>
									</td>
								</tr>
								<tr>
									<td style="padding: 8px 0; font-weight: bold;">
										<?php esc_html_e( 'Amount:', 'woo-gift-cards-lite' ); ?>
									</td>
									<td style="padding: 8px 0;">
										<?php echo wp_kses_post( wc_price( $gift_card['amount'] ) ); ?>
									</td>
								</tr>
								<tr>
									<td style="padding: 8px 0; font-weight: bold;">
										<?php esc_html_e( 'Expiry Date:', 'woo-gift-cards-lite' ); ?>
									</td>
									<td style="padding: 8px 0;">
										<?php echo esc_html( $gift_card['expiry_date'] ); ?>
									</td>
								</tr>
								<?php if ( ! empty( $gift_card['recipient'] ) ) : ?>
									<tr>
										<td style="padding: 8px 0; font-weight: bold;">
											<?php esc_html_e( 'Recipient:', 'woo-gift-cards-lite' ); ?>
										</td>
										<td style="padding: 8px 0;">
											<?php echo esc_html( $gift_card['recipient'] ); ?>
										</td>
									</tr>
								<?php endif; ?>
								<?php if ( ! empty( $gift_card['from'] ) ) : ?>
									<tr>
										<td style="padding: 8px 0; font-weight: bold;">
											<?php esc_html_e( 'From:', 'woo-gift-cards-lite' ); ?>
										</td>
										<td style="padding: 8px 0;">
											<?php echo esc_html( $gift_card['from'] ); ?>
										</td>
									</tr>
								<?php endif; ?>
								<?php if ( ! empty( $gift_card['message'] ) ) : ?>
									<tr>
										<td style="padding: 8px 0; font-weight: bold; vertical-align: top;">
											<?php esc_html_e( 'Message:', 'woo-gift-cards-lite' ); ?>
										</td>
										<td style="padding: 8px 0;">
											<?php echo esc_html( $gift_card['message'] ); ?>
										</td>
									</tr>
								<?php endif; ?>
							</tbody>
						</table>

						<p style="margin: 10px 0 0 0; color: #666; font-size: 13px;">
							<?php esc_html_e( 'You can use this coupon code during checkout to redeem your gift card.', 'woo-gift-cards-lite' ); ?>
						</p>
					</div>
				<?php endforeach; ?>

				<style>
					.wps-wgm-thankyou-giftcards {
						margin: 30px 0;
					}
					.wps-wgm-thankyou-giftcards h2 {
						margin-bottom: 15px;
					}
					.wps-wgm-giftcard-box {
						animation: fadeIn 0.5s ease-in;
					}
					.wps-copy-coupon-btn:hover {
						background: <?php echo esc_attr( $button_hover ); ?> !important;
					}
					.wps-copy-coupon-btn:active {
						transform: scale(0.95);
					}
					.wps-copy-coupon-btn.copied {
						background: #28a745 !important;
					}
					@keyframes fadeIn {
						from { opacity: 0; transform: translateY(10px); }
						to { opacity: 1; transform: translateY(0); }
					}
					@media print {
						.wps-wgm-giftcard-box {
							page-break-inside: avoid;
						}
						.wps-copy-coupon-btn {
							display: none;
						}
					}
				</style>

				<script>
				document.addEventListener('DOMContentLoaded', function() {
					const copyButtons = document.querySelectorAll('.wps-copy-coupon-btn');

					copyButtons.forEach(function(button) {
						button.addEventListener('click', function() {
							const couponCode = this.getAttribute('data-coupon');
							const originalText = this.textContent;

							// Modern clipboard API.
							if (navigator.clipboard && navigator.clipboard.writeText) {
								navigator.clipboard.writeText(couponCode).then(function() {
									button.textContent = '<?php echo esc_js( __( 'Copied!', 'woo-gift-cards-lite' ) ); ?>';
									button.classList.add('copied');

									setTimeout(function() {
										button.textContent = originalText;
										button.classList.remove('copied');
									}, 2000);
								}).catch(function(err) {
									console.error('Failed to copy:', err);
								});
							} else {
								// Fallback for older browsers.
								const textArea = document.createElement('textarea');
								textArea.value = couponCode;
								textArea.style.position = 'fixed';
								textArea.style.left = '-999999px';
								document.body.appendChild(textArea);
								textArea.select();

								try {
									document.execCommand('copy');
									button.textContent = '<?php echo esc_js( __( 'Copied!', 'woo-gift-cards-lite' ) ); ?>';
									button.classList.add('copied');

									setTimeout(function() {
										button.textContent = originalText;
										button.classList.remove('copied');
									}, 2000);
								} catch (err) {
									console.error('Failed to copy:', err);
								}

								document.body.removeChild(textArea);
							}
						});
					});
				});
				</script>
			</section>
			<?php
		}
	}

	/**
	 * Adjust color brightness for hover effects.
	 *
	 * @since 1.0.0
	 * @param string $hex Hex color code.
	 * @param int    $steps Steps to adjust brightness (positive or negative).
	 * @return string Adjusted hex color.
	 */
	private function adjust_brightness( $hex, $steps ) {
		// Remove # if present.
		$hex = str_replace( '#', '', $hex );

		// Convert to RGB.
		$r = hexdec( substr( $hex, 0, 2 ) );
		$g = hexdec( substr( $hex, 2, 2 ) );
		$b = hexdec( substr( $hex, 4, 2 ) );

		// Adjust brightness.
		$r = max( 0, min( 255, $r + $steps ) );
		$g = max( 0, min( 255, $g + $steps ) );
		$b = max( 0, min( 255, $b + $steps ) );

		// Convert back to hex.
		return sprintf( '#%02x%02x%02x', $r, $g, $b );
	}
}



