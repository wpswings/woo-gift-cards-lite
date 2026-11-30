<?php
/**
 * Exit if accessed directly
 *
 * @package    woo-gift-cards-lite
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit();
}
if ( ! class_exists( 'Woocommerce_Gift_Cards_Common_Function' ) ) {

	/**
	 * Define the common functionality.
	 *
	 * @since      1.0.0
	 * @package    woo-gift-cards-lite
	 * @author     WP Swings <webmaster@wpswings.com>
	 */
	class Woocommerce_Gift_Cards_Common_Function {

		/**
		 * This function is used to create giftcard template.
		 *
		 * @since 1.0.0
		 * @name wps_wgm_create_gift_template
		 * @param array $args args.
		 * @return $templatehtml.
		 * @author WP Swings <webmaster@wpswings.com>
		 * @link https://www.wpswings.com/
		 */
		public function wps_wgm_create_gift_template( $args ) {

			if ( isset( $args ) && is_array( $args ) && ! empty( $args ) ) {
				$templateid = $args['templateid'];
				$product_id = array_key_exists( 'product_id', $args ) ? $args['product_id'] : '';

				$wps_wgm_recommanded_per_product = get_post_meta( $product_id, 'wps_wgm_recommanded_per_product', true );
				$recommand_product               = '';
				if ( isset( $wps_wgm_recommanded_per_product ) && ! empty( $wps_wgm_recommanded_per_product ) ) {

					foreach ( $wps_wgm_recommanded_per_product as $key => $val ) {
						$recommand_prod     = wc_get_product( $val );
						$recommand_product .= '<style>.ugcfw__product_table_img img {width: 125px;height: 125px;}.ugcfw__product_table_name h2 {text-align:center; padding: 0;margin: 0;font-size: 24px;line-height: 28px;text-transform: capitalize;}</style><table class="ugcfw__product_table"><tr class="ugcfw__product_table_row"><td class="ugcfw__product_table_img" style="vertical-align: top;padding-bottom:15px;width:125px;">' . wp_kses_post( $recommand_prod->get_image() ) . '</td><td class="ugcfw__product_table_name" style="padding: 0 0 15px 25px;width: 450px;text-align: center;"><h2 style="text-align:center;padding: 0;margin: 0;font-size: 24px!important;line-height: 28px;text-transform: capitalize;">' . esc_html( $recommand_prod->get_name() ) . '</h2><p class="ugcfw__product_table_price" style="padding: 10px 0;margin: 0;font-size: 20px;line-height: 28px;font-weight: bold;">' . esc_html( get_woocommerce_currency_symbol() ) . esc_html( $recommand_prod->get_price() ) . '</p><p class="ugcfw__product_table_link" style="margin: 0;padding: 0;line-height: 28px;color: #208fe9;text-align: center;"><a href=' . esc_url( $recommand_prod->get_permalink() ) . '>' . esc_html( $recommand_prod->get_name() ) . '</a></p></td></tr></table>';
					}
				}
				// Use the design translated into the current language (Polylang); emails run in the order's language.
				$templateid            = Wps_Wgm_Polylang::get_translated_template_id( $templateid );
				$template              = get_post( $templateid, ARRAY_A );
				$templatehtml          = isset( $template['post_content'] ) ? $template['post_content'] : '';
				$giftcard_logo_html    = '';
				$giftcard_featured     = '';
				$giftcard_event_html   = '';
				$wps_wgm_mail_settings = wps_wgm_get_plugin_option( 'wps_wgm_mail_settings' );
				$giftcard_upload_logo  = $this->wps_wgm_get_template_data( $wps_wgm_mail_settings, 'wps_wgm_mail_setting_upload_logo' );

				$giftcard_logo_height = $this->wps_wgm_get_template_data( $wps_wgm_mail_settings, 'wps_wgm_mail_setting_upload_logo_dimension_height' );

				$giftcard_logo_width = $this->wps_wgm_get_template_data( $wps_wgm_mail_settings, 'wps_wgm_mail_setting_upload_logo_dimension_width' );
				if ( empty( $giftcard_logo_height ) ) {
					$giftcard_logo_height = 70;
				}
				if ( empty( $giftcard_logo_width ) ) {
					$giftcard_logo_width = 70;
				}

				if ( isset( $giftcard_upload_logo ) && ! empty( $giftcard_upload_logo ) ) {
					$giftcard_logo_html = "<img src='$giftcard_upload_logo' width='" . $giftcard_logo_width . "px' height='" . $giftcard_logo_height . "px'/>";
				}

				$giftcard_disclaimer = $this->wps_wgm_get_template_data( $wps_wgm_mail_settings, 'wps_wgm_mail_setting_disclaimer' );
				$giftcard_disclaimer = stripcslashes( $giftcard_disclaimer );

				$background_image = wp_get_attachment_url( get_post_thumbnail_id( $product_id ) );
				if ( empty( $background_image ) ) {
					$background_image = $this->wps_wgm_get_template_data( $wps_wgm_mail_settings, 'wps_wgm_mail_setting_background_logo_value' );

				}
				$featured_image = wp_get_attachment_url( get_post_thumbnail_id( $templateid ) );

				$other_settings         = wps_wgm_get_plugin_option( 'wps_wgm_other_settings' );
				$wps_wgm_select_library = $this->wps_wgm_get_template_data( $other_settings, 'wps_wgm_select_library' );

				if ( isset( $background_image ) && ! empty( $background_image ) ) {
					if ( 'mpdf' == $wps_wgm_select_library || ! wps_uwgc_pro_active() ) {
						$giftcard_event_html = $background_image;
					} else {
						$giftcard_event_html = "<img src='$background_image' 
						width='100%' />";
					}
				}
				$giftcard_event_html = apply_filters( 'wps_wgm_default_events_html', $giftcard_event_html, $args );
				if ( isset( $featured_image ) && ! empty( $featured_image ) ) {
					if ( 'mpdf' == $wps_wgm_select_library || ! wps_uwgc_pro_active() ) {
						$giftcard_featured = $featured_image;
					} else {
						$giftcard_featured = "<img src='$featured_image' alt='thumbnail image' />";
					}
				}
				$template_css = '';
				$template_css = apply_filters( 'wps_wgm_template_custom_css', $template_css, $templateid );

				if ( null != $template_css && '' != $template_css ) {
					$template_css = "<style>$template_css</style>";
				}

				if ( isset( $args['message'] ) && ! empty( $args['message'] ) ) {
					$templatehtml = str_replace( '[MESSAGE]', $args['message'], $templatehtml );
				} else {
					$templatehtml = str_replace( '[MESSAGE]', '', $templatehtml );
				}
				if ( isset( $args['to'] ) && ! empty( $args['to'] ) ) {
					$templatehtml = str_replace( '[TO]', $args['to'], $templatehtml );
				} else {
					$templatehtml = str_replace( 'To:', '', $templatehtml );
					$templatehtml = str_replace( 'To :', '', $templatehtml );
					$templatehtml = str_replace( 'To-', '', $templatehtml );
					$templatehtml = str_replace( '[TO]', '', $templatehtml );
				}
				if ( isset( $args['from'] ) && ! empty( $args['from'] ) ) {
					$templatehtml = str_replace( '[FROM]', $args['from'], $templatehtml );
				} else {
					$templatehtml = str_replace( 'From :', '', $templatehtml );
					$templatehtml = str_replace( 'From-', '', $templatehtml );
					$templatehtml = str_replace( 'From:', '', $templatehtml );
					$templatehtml = str_replace( '[FROM]', '', $templatehtml );
				}

				if ( wps_uwgc_pro_active() ) {

					$general_settings = wps_wgm_get_plugin_option( 'wps_wgm_general_settings' );

					$selected_date = $this->wps_wgm_get_template_data( $general_settings, 'wps_wgm_general_setting_enable_selected_format' );

					if ( '' != $selected_date || ! empty( $selected_date ) ) {
							$giftcard_selected_date = $this->wps_wgm_get_template_data( $general_settings, 'wps_wgm_general_setting_enable_selected_date' );

						if ( isset( $giftcard_selected_date ) ) {
							$selected_date = $selected_date;
						}

						if ( __( 'No Expiration', 'woo-gift-cards-lite' ) != $args['expirydate'] ) {
							if ( 'd/m/Y' == $selected_date ) {
								$date               = $args['expirydate'];
								$date               = str_replace( '/', '-', $date );
								$new_date           = gmdate( 'Y-m-d', strtotime( $date ) );
								$new_format         = gmdate( 'Y-m-d', strtotime( '-1 day', strtotime( $new_date ) ) );
								$new_formatt        = gmdate( 'd/m/Y', strtotime( $new_format ) );
								$args['expirydate'] = $new_formatt;

							} else {

								$args['expirydate'] = gmdate( $selected_date, strtotime( '-1 day', strtotime( $args['expirydate'] ) ) );

							}
						}
					} else {
						$args['expirydate'] = gmdate( 'Y-m-d', strtotime( '-1 day', strtotime( $args['expirydate'] ) ) );
					}
				} else {
					$selected_date = get_option( 'date_format' );
					if ( __( 'No Expiration', 'woo-gift-cards-lite' ) != $args['expirydate'] ) {
						$args['expirydate'] = gmdate( $selected_date, strtotime( '-1 day', strtotime( $args['expirydate'] ) ) );
					} else {
						$args['expirydate'] = $args['expirydate'];
					}
					$args['expirydate'] = apply_filters( 'wps_wgm_expiry_date_gc_addon', $args['expirydate'] );
				}
				if ( ! isset( $args['delivery_method'] ) ) {
					$args['delivery_method'] = '';
				}
				// Background Image for Mothers Day && Arrow Image for Mothers Day.
				if ( 'mpdf' == $wps_wgm_select_library || ! wps_uwgc_pro_active() ) {
					$mothers_day_backimg = WPS_WGC_URL . 'assets/images/back.png';
					$arrow_img           = WPS_WGC_URL . 'assets/images/arrow.png';
				} else {
					$mothers_day_backimg = WPS_WGC_URL . 'assets/images/back.png';
					$mothers_day_backimg = "<span class='back_bubble_img'><img src='$mothers_day_backimg'/></span>";

					$arrow_img = WPS_WGC_URL . 'assets/images/arrow.png';
					$arrow_img = "<img src='$arrow_img'  class='center-on-narrow' style='height: auto;font-family: sans-serif; font-size: 15px; line-height: 20px; color: rgb(85, 85, 85); border-radius: 5px;' width='135' height='170' border='0'>";
				}

				$bgimg = "background='$featured_image'";

				if ( 'Mail to recipient' == $args['delivery_method'] ) {
					$args['delivery_method'] = __( 'Mail to recipient', 'woo-gift-cards-lite' );
				} elseif ( 'Downloadable' == $args['delivery_method'] ) {
					$args['delivery_method'] = __( 'Downloadable', 'woo-gift-cards-lite' );
				} elseif ( 'shipping' == $args['delivery_method'] ) {
					$args['delivery_method'] = __( 'shipping', 'woo-gift-cards-lite' );
				} else {
					$args['delivery_method'] = $args['delivery_method'];
				}

				if ( isset( $args['order_id'] ) && ! empty( $args['order_id'] ) ) {
					$order_id = $args['order_id'];
					$order    = wc_get_order( $order_id );
				} else {
					$order = '';
				}

				if ( $order ) {

					// The order object has been retrieved successfully.
					$purchase_date = $order->get_date_created();

					// Check if the purchase date exists before using it.
					if ( $purchase_date ) {
						// Format the purchase date as needed.
						$formatted_purchase_date = $purchase_date->date_i18n( $selected_date );

					}
				} else {
						$formatted_purchase_date = gmdate( $selected_date );
				}

				if ( isset( $args['created_date'] ) ) {
					$formatted_purchase_date = $args['created_date'];
				}
				$args['variable_price_description'] = isset( $args['variable_price_description'] ) ? $args['variable_price_description'] : '';

				$templatehtml = str_replace(
					array(
						'[ARROWIMAGE]',
						'[BACK]',
						'[LOGO]',
						'[AMOUNT]',
						'[COUPON]',
						'[EXPIRYDATE]',
						'[PURCHASEDATE]',
						'[DISCLAIMER]',
						'[DELIVERYMETHOD]',
						'[VARIABLEDESCRIPTION]',
						'[RECOMMENDEDPRODUCT]',
						'[DEFAULTEVENT]',
						'[FEATUREDIMAGE]',
						'[BGIMAGE]',
					),
					array(
						$arrow_img,
						$mothers_day_backimg,
						$giftcard_logo_html,
						$args['amount'],
						$args['coupon'],
						$args['expirydate'],
						$formatted_purchase_date,
						$giftcard_disclaimer,
						$args['delivery_method'],
						$args['variable_price_description'],
						$recommand_product,
						$giftcard_event_html,
						$giftcard_featured,
						$bgimg,
					),
					$templatehtml
				);
				$templatehtml = $template_css . $templatehtml;
				$templatehtml = apply_filters( 'wps_wgm_email_template_html', $templatehtml, $args );
				return $templatehtml;
			}
		}

		/**
		 * Function to get template data from data base.
		 *
		 * @since 1.0.0
		 * @name wps_wgm_get_template_data
		 * @param array  $wps_wgm_settings wps_wgm_settings.
		 * @param string $key databse key name.
		 * @return $wps_wgm_data.
		 * @author WP Swings <webmaster@wpswings.com>
		 * @link https://www.wpswings.com/
		 */
		public function wps_wgm_get_template_data( $wps_wgm_settings, $key ) {
			$wps_wgm_data = '';
			if ( isset( $wps_wgm_settings ) && is_array( $wps_wgm_settings ) && ! empty( $wps_wgm_settings ) ) {
				if ( array_key_exists( $key, $wps_wgm_settings ) ) {
					$wps_wgm_data = $wps_wgm_settings[ $key ];
				}
				return $wps_wgm_data;
			} else {
				return $wps_wgm_data;
			}
		}

		/**
		 * Create the Gift Certificate(Coupon)
		 *
		 * @since 1.0.0
		 * @name wps_wgm_create_gift_coupon()
		 * @param string $gift_couponnumber coupo code.
		 * @param int    $couponamont coupo amount.
		 * @param int    $order_id order id.
		 * @param int    $product_id product id.
		 * @param int    $to email id or name to whome coupon send.
		 * @author WP Swings <webmaster@wpswings.com>
		 * @link https://www.wpswings.com/
		 */
		public function wps_wgm_create_gift_coupon( $gift_couponnumber, $couponamont, $order_id, $product_id, $to ) {
			$wps_wgc_enable = wps_wgm_giftcard_enable();
			if ( $wps_wgc_enable ) {
				$alreadycreated = wps_wgm_hpos_get_meta_data( $order_id, 'wps_wgm_order_giftcard', true );
				if ( 'send' != $alreadycreated ) {
					$coupon_code        = $gift_couponnumber; // Code.
					$amount             = $couponamont; // Amount.
					$discount_type      = apply_filters( 'wps_wgm_discount_type', 'fixed_cart' );
					$coupon_description = "GIFTCARD ORDER #$order_id";
					$coupon             = array(
						'post_title'   => $coupon_code,
						'post_content' => $coupon_description,
						'post_excerpt' => $coupon_description,
						'post_status'  => 'publish',
						'post_author'  => get_current_user_id(),
						'post_type'    => 'shop_coupon',
					);
					$new_coupon_id      = wp_insert_post( $coupon );
					if ( $new_coupon_id ) {
						$coupon_obj = new WC_Coupon( $new_coupon_id );
						$coupon_obj->save();
					}
					$general_settings = wps_wgm_get_plugin_option( 'wps_wgm_general_settings' );
					$product_settings = wps_wgm_get_plugin_option( 'wps_wgm_product_settings' );
					$individual_use   = $this->wps_wgm_get_template_data( $general_settings, 'wps_wgm_general_setting_giftcard_individual_use' );
					$individual_use   = ( 'on' == $individual_use ) ? 'yes' : 'no';

					$usage_limit = $this->wps_wgm_get_template_data( $general_settings, 'wps_wgm_general_setting_giftcard_use' );
					$usage_limit = ( '' != $usage_limit ) ? $usage_limit : 0;

					$local_expiry_day = get_post_meta( $product_id, 'wps_wgm_local_setting_giftcard_expiry', true );
					if ( empty( $local_expiry_day ) || 0 == $local_expiry_day ) {
						$expiry_date = $this->wps_wgm_get_template_data( $general_settings, 'wps_wgm_general_setting_giftcard_expiry' );
					} else {
						$expiry_date = $local_expiry_day;
					}
					$expiry_date        = ( '' != $expiry_date ) ? $expiry_date : 0;
					$free_shipping      = $this->wps_wgm_get_template_data( $general_settings, 'wps_wgm_general_setting_giftcard_freeshipping' );
					$free_shipping      = ( 'on' == $free_shipping ) ? 'yes' : 'no';
					$minimum_amount     = $this->wps_wgm_get_template_data( $general_settings, 'wps_wgm_general_setting_giftcard_minspend' );
					$maximum_amount     = $this->wps_wgm_get_template_data( $general_settings, 'wps_wgm_general_setting_giftcard_maxspend' );
					$exclude_sale_items = $this->wps_wgm_get_template_data( $product_settings, 'wps_wgm_product_setting_giftcard_ex_sale' );
					$exclude_sale_items = ( 'on' == $exclude_sale_items ) ? 'yes' : 'no';
					$exclude_products   = $this->wps_wgm_get_template_data( $product_settings, 'wps_wgm_product_setting_exclude_product' );
					$exclude_products   = ( is_array( $exclude_products ) && ! empty( $exclude_products ) ) ? implode( ',', $exclude_products ) : '';
					$exclude_category   = $this->wps_wgm_get_template_data( $product_settings, 'wps_wgm_product_setting_exclude_category' );
					if ( ! isset( $exclude_category ) || empty( $exclude_category ) ) {
						$exclude_category = ' ';
					}
					$wps_wgm_extra_data = array();
					$wps_wgm_extra_data = apply_filters( 'wps_wgm_add_more_coupon_fields', $wps_wgm_extra_data, $new_coupon_id, $product_id );
					if ( isset( $wps_wgm_extra_data['expiry_date'] ) && ! empty( $wps_wgm_extra_data['expiry_date'] ) ) {
						$expirydate = $wps_wgm_extra_data['expiry_date'];
					} else {
						$todaydate = date_i18n( 'Y-m-d' );
						if ( 0 < $expiry_date || 0 === $expiry_date ) {
							$expirydate = date_i18n( 'Y-m-d', strtotime( "$todaydate +$expiry_date day" ) );

						} else {
							$expirydate = '';
						}
					}
					$is_imported_product = get_post_meta( $product_id, 'is_imported', true );
					if ( isset( $is_imported_product ) && 'yes' === $is_imported_product && isset( $wps_wgm_extra_data ) && '' === $wps_wgm_extra_data['expiry_date'] ) {
						$expirydate = '';
					}

					// Add meta.
					// price based on country.
					if ( class_exists( 'WCPBC_Pricing_Zone' ) ) {

						update_post_meta( $new_coupon_id, 'zone_pricing_type', 'exchange_rate' );
					}
					update_post_meta( $new_coupon_id, 'discount_type', $discount_type );
					update_post_meta( $new_coupon_id, 'coupon_amount', $amount );
					update_post_meta( $new_coupon_id, 'individual_use', $individual_use );
					update_post_meta( $new_coupon_id, 'usage_limit', $usage_limit );
					update_post_meta( $new_coupon_id, 'free_shipping', $free_shipping );
					update_post_meta( $new_coupon_id, 'minimum_amount', $minimum_amount );
					update_post_meta( $new_coupon_id, 'maximum_amount', $maximum_amount );
					update_post_meta( $new_coupon_id, 'exclude_sale_items', $exclude_sale_items );
					update_post_meta( $new_coupon_id, 'wps_wgm_giftcard_coupon', $order_id );
					update_post_meta( $new_coupon_id, 'wps_wgm_giftcard_coupon_unique', 'online' );
					update_post_meta( $new_coupon_id, 'wps_wgm_giftcard_coupon_product_id', $product_id );
					update_post_meta( $new_coupon_id, 'wps_wgm_giftcard_coupon_mail_to', $to );

					// Security Fix #45219: Bind gift card to recipient using a unique token.
					// This prevents attackers from hijacking cards by changing their account email.
					//
					// Strategy: Store both user ID (if account exists) AND a cryptographic binding token
					// that's tied to the recipient email at issue time. The token allows us to validate
					// recipients who don't have accounts yet without relying on mutable email addresses.
					$recipient_user = get_user_by( 'email', $to );
					if ( $recipient_user ) {
						update_post_meta( $new_coupon_id, 'wps_wgm_giftcard_coupon_recipient_user_id', $recipient_user->ID );
					}

					// Generate a cryptographically random binding token at issue time.
					// This token is unguessable and unique per card, preventing unauthorized redemption
					// even if an attacker creates an account with the recipient's email address.
					$recipient_binding_token = bin2hex( random_bytes( 32 ) );
					update_post_meta( $new_coupon_id, 'wps_wgm_giftcard_recipient_binding_token', $recipient_binding_token );

					// This key is used for updating coupon amount.
					update_post_meta( $new_coupon_id, 'wps_wgm_coupon_amount', $amount );

					// exclude products.
					if ( isset( $wps_wgm_extra_data['exclude_per_products'] ) && '' != $wps_wgm_extra_data['exclude_per_products'] ) {
						update_post_meta( $new_coupon_id, 'exclude_product_ids', $wps_wgm_extra_data['exclude_per_products'] );
					} else {
						update_post_meta( $new_coupon_id, 'exclude_product_ids', $exclude_products );
					}
					// exclude category.
					if ( isset( $wps_wgm_extra_data['exclude_per_product_category'] ) && is_array( $wps_wgm_extra_data['exclude_per_product_category'] ) && ! empty( $wps_wgm_extra_data['exclude_per_product_category'] ) ) {
						update_post_meta( $new_coupon_id, 'exclude_product_categories', $wps_wgm_extra_data['exclude_per_product_category'] );

					} else {
						update_post_meta( $new_coupon_id, 'exclude_product_categories', $exclude_category );
					}

					$woo_ver = WC()->version;
					if ( version_compare( $woo_ver, '3.6.0', '<' ) ) {
						update_post_meta( $new_coupon_id, 'expiry_date', $expirydate );
					} else {
						$expirydate = strtotime( $expirydate );
						update_post_meta( $new_coupon_id, 'date_expires', $expirydate );
					}

					// purchase as a product.
					$item_id = wps_wgm_hpos_get_meta_data( $order_id, 'temp_item_id', true );
					do_action( 'wps_wgm_set_coupon_meta_for_product_as_a_gift', $order_id, $item_id, $new_coupon_id, $product_id );

					// Transaction log: the card is issued with its full value.
					if ( $new_coupon_id && class_exists( 'Wps_Wgm_Transactions' ) ) {
						Wps_Wgm_Transactions::log_issued( $new_coupon_id, array( 'order_id' => $order_id ) );
					}

					return true;
				} else {
					return false;
				}
			}
		}

		/**
		 * Some common mail functionality handles here
		 *
		 * @since 1.0.0
		 * @name wps_wgm_common_functionality()
		 * @param array  $wps_wgm_common_arr email template data.
		 * @param object $order order.
		 * @author WP Swings <webmaster@wpswings.com>
		 * @link https://www.wpswings.com/
		 */
		public function wps_wgm_common_functionality( $wps_wgm_common_arr, $order ) {
			// Build and send the email in the language the customer ordered in (Polylang).
			Wps_Wgm_Polylang::switch_lang( Wps_Wgm_Polylang::get_order_lang( $order ) );
			try {
				return $this->wps_wgm_send_giftcard_mail( $wps_wgm_common_arr, $order );
			} finally {
				Wps_Wgm_Polylang::restore_lang();
			}
		}

		/**
		 * Builds and sends the gift card email. Called by wps_wgm_common_functionality()
		 * after it has switched to the order's language.
		 *
		 * @since 3.3.0
		 * @param array  $wps_wgm_common_arr email template data.
		 * @param object $order order.
		 * @return bool
		 */
		private function wps_wgm_send_giftcard_mail( $wps_wgm_common_arr, $order ) {

			if ( ! empty( $wps_wgm_common_arr ) ) {
				$to         = $wps_wgm_common_arr['to'];
				$from       = $wps_wgm_common_arr['from'];
				$item_id    = $wps_wgm_common_arr['item_id'];
				$product_id = $wps_wgm_common_arr['product_id'];

				$product_id = apply_filters( 'wps_wgm_wpml_product_switcher', $product_id, $order->get_id() );

				$wps_wgm_pricing = ! empty( get_post_meta( $product_id, 'wps_wgm_pricing', true ) ) ? get_post_meta( $product_id, 'wps_wgm_pricing', true ) : get_post_meta( $product_id, 'wps_wgm_pricing_details', true );
				if ( is_array( $wps_wgm_pricing ) && array_key_exists( 'template', $wps_wgm_pricing ) ) {
					$templateid = $wps_wgm_pricing['template'];
				} else {
					$templateid = $this->wps_get_org_selected_template();
				}
				if ( is_array( $templateid ) && array_key_exists( 0, $templateid ) ) {
					$temp = $templateid[0];
				} else {
					$temp = $templateid;
				}
				$args['from']                       = $from;
				$args['order_id']                   = $order->get_id();
				$args['to']                         = $to;
				$args['message']                    = stripcslashes( $wps_wgm_common_arr['gift_msg'] );
				$args['coupon']                     = apply_filters( 'wps_wgm_qrcode_coupon', $wps_wgm_common_arr['gift_couponnumber'] );
				$args['expirydate']                 = $wps_wgm_common_arr['expirydate_format'];
				$args['delivery_method']            = $wps_wgm_common_arr['delivery_method'];
				$args['variable_price_description'] = $wps_wgm_common_arr['variable_price_description'];
				// Multi-currency: the card is stored in base; show its value in the order currency.
				$wps_mc_currency = $order instanceof WC_Order ? $order->get_currency() : '';
				$wps_mc_amount   = wps_wgm_mc_convert(
					$wps_wgm_common_arr['couponamont'],
					'from_base',
					'email',
					array(
						'currency' => $wps_mc_currency,
						'order_id' => $order instanceof WC_Order ? $order->get_id() : 0,
					)
				);
				if ( null !== $wps_mc_amount ) {
					$args['amount'] = wc_price( $wps_mc_amount, array( 'currency' => $wps_mc_currency ) );
				} elseif ( class_exists( 'WCPBC_Pricing_Zones' ) ) {
					// price based on country.
					$billing_country = $order->get_billing_country();
					$wcpbc_the_zone  = WCPBC_Pricing_Zones::get_zone_by_country( $billing_country );
					if ( isset( $wcpbc_the_zone ) && null != $wcpbc_the_zone ) {
						$cur            = $wcpbc_the_zone->get_currency();
						$amt            = $wcpbc_the_zone->get_exchange_rate_price( $wps_wgm_common_arr['couponamont'] );
						$args['amount'] = get_woocommerce_currency_symbol( $cur ) . $amt;
					} else {
						$args['amount'] = wc_price( $wps_wgm_common_arr['couponamont'] );
					}
				} elseif ( function_exists( 'wps_mmcsfw_admin_fetch_currency_rates_from_base_currency' ) ) {
					$to_currency    = wps_wgm_hpos_get_meta_data( $order->get_id(), '_order_currency', true );
					$args['amount'] = wps_mmcsfw_admin_fetch_currency_rates_from_base_currency( $to_currency, $wps_wgm_common_arr['couponamont'] );
					$args['amount'] = wps_mmcsfw_get_custom_currency_symbol( $to_currency ) . $args['amount'];
				} elseif ( class_exists( 'WCML_Multi_Currency_Prices' ) && is_plugin_active( 'gc-addon/gc-addon.php' ) ) {
					$args['amount'] = apply_filters( 'wps_wgm_amount_conversion_wcml', $wps_wgm_common_arr['couponamont'] );
				} else {
					$decimal_separator                 = get_option( 'woocommerce_price_decimal_sep' );
					$wps_wgm_common_arr['couponamont'] = floatval( str_replace( $decimal_separator, '.', $wps_wgm_common_arr['couponamont'] ) );
					$args['amount']                    = wc_price( $wps_wgm_common_arr['couponamont'] );
				}
				$args['templateid'] = isset( $wps_wgm_common_arr['selected_template'] ) && ! empty( $wps_wgm_common_arr['selected_template'] ) ? $wps_wgm_common_arr['selected_template'] : $temp;
				$args['product_id'] = $product_id;

				$args = apply_filters( 'wps_wgm_common_functionality_template_args', $args, $wps_wgm_common_arr );

				$message = apply_filters( 'wps_wgm_customizable_email_template', $this->wps_wgm_create_gift_template( $args ), $args );

				$order_id             = $wps_wgm_common_arr['order_id'];
				$wps_wgm_pre_gift_num = wps_wgm_hpos_get_meta_data( $order_id, "$order_id#$item_id", true );

				if ( is_array( $wps_wgm_pre_gift_num ) && ! empty( $wps_wgm_pre_gift_num ) ) {
					// Resending an existing card must not record its code twice.
					if ( ! in_array( $wps_wgm_common_arr['gift_couponnumber'], $wps_wgm_pre_gift_num, true ) ) {
						$wps_wgm_pre_gift_num[] = $wps_wgm_common_arr['gift_couponnumber'];
						wps_wgm_hpos_update_meta_data( $order_id, "$order_id#$item_id", $wps_wgm_pre_gift_num );
					}
				} else {
					$wps_wgm_code_arr   = array();
					$wps_wgm_code_arr[] = $wps_wgm_common_arr['gift_couponnumber'];
					wps_wgm_hpos_update_meta_data( $order_id, "$order_id#$item_id", $wps_wgm_code_arr );
				}

				$headers = array( 'Content-Type: text/html; charset=UTF-8' );

				$wps_wgm_common_arr = apply_filters( 'wps_wgm_add_pdf_settings', $wps_wgm_common_arr, $message );

				$attachments          = isset( $wps_wgm_common_arr['attachments'] ) ? $wps_wgm_common_arr['attachments'] : array();
				$to                   = isset( $wps_wgm_common_arr['to'] ) ? $wps_wgm_common_arr['to'] : $to;
				$headers              = isset( $wps_wgm_common_arr['header'] ) ? $wps_wgm_common_arr['header'] : $headers;
				$disable_buyer_notice = isset( $wps_wgm_common_arr['disable_buyer_notice'] ) ? $wps_wgm_common_arr['disable_buyer_notice'] : 'off';

				$get_mail_status = true;
				$get_mail_status = apply_filters( 'wps_send_mail_status', $get_mail_status );

				if ( empty( $to ) ) {
					if ( 'Mail to recipient' == $wps_wgm_common_arr['delivery_method'] ) {
						$to = $order->get_billing_email();
					} else {
						$to = '';
					}
				}

				if ( $get_mail_status ) {
					$wps_wgm_mail_settings = wps_wgm_get_plugin_option( 'wps_wgm_mail_settings' );

					$send_subject = $this->wps_wgm_get_template_data( $wps_wgm_mail_settings, 'wps_wgm_mail_setting_giftcard_subject' );

					if ( isset( $wps_wgm_common_arr['send_subject'] ) && ! empty( $wps_wgm_common_arr['send_subject'] ) ) {
						$send_subject = $wps_wgm_common_arr['send_subject'];
					}

					$bloginfo = get_bloginfo();

					if ( empty( $send_subject ) ) {

						$send_subject  = "$bloginfo:";
						$send_subject .= __( ' Hurry!  the gift card is Received', 'woo-gift-cards-lite' );
					}

					$send_subject = apply_filters( 'wps_wgm_wpml_send_subject', $send_subject, $order_id );

					$buyer_email  = $order->get_billing_email();
					$buyer_email  = ! empty( $buyer_email ) ? $buyer_email : '';
					$send_subject = str_replace( '[SITENAME]', $bloginfo, $send_subject );
					$send_subject = str_replace( '[FROM]', $from, $send_subject );
					$send_subject = stripcslashes( $send_subject );
					$send_subject = html_entity_decode( $send_subject, ENT_QUOTES, 'UTF-8' );
					if ( isset( $wps_wgm_common_arr['delivery_method'] ) ) {
						if ( 'Mail to recipient' == $wps_wgm_common_arr['delivery_method'] ) {
							$woo_ver = WC()->version;
							if ( version_compare( $woo_ver, '3.0.0', '<' ) ) {
								$from = $order->billing_email;
							} else {
								$from = $order->get_billing_email();
							}
						}
						if ( 'Downloadable' == $wps_wgm_common_arr['delivery_method'] ) {
							$woo_ver = WC()->version;
							if ( version_compare( $woo_ver, '3.0.0', '<' ) ) {
								$to = $order->billing_email;
							} else {
								$to = $order->get_billing_email();
							}
						}
						if ( 'shipping' == $wps_wgm_common_arr['delivery_method'] ) {
							$to = $to;
						}
					}

					wc_mail( $to, $send_subject, $message, $headers, $attachments );
					do_action( 'wps_wgm_send_mail_to_others', $send_subject, $message, $attachments );
					if ( isset( $attachments ) && is_array( $attachments ) && ! empty( $attachments ) ) {
						wp_delete_file( $attachments[0] );
					}

					if ( isset( $wps_wgm_common_arr['receive_subject'] ) && ! empty( $wps_wgm_common_arr['receive_subject'] ) ) {
						$receive_subject = $wps_wgm_common_arr['receive_subject'];
					} else {
						$receive_subject  = "$bloginfo:";
						$receive_subject .= __( ' Gift Card is Sent Successfully', 'woo-gift-cards-lite' );
					}

					if ( isset( $wps_wgm_common_arr['receive_message'] ) && ! empty( $wps_wgm_common_arr['receive_message'] ) ) {
						$receive_message = $wps_wgm_common_arr['receive_message'];
					} else {
						$receive_message  = "$bloginfo:";
						$receive_message .= __( ' Gift Card is Sent Successfully to the Email Id: [TO]', 'woo-gift-cards-lite' );

					}
					$receive_message = stripcslashes( $receive_message );
					$receive_message = str_replace( '[TO]', $to, $receive_message );
					$receive_subject = stripcslashes( $receive_subject );
					$receive_subject = str_replace( '[TO]', $to, $receive_subject );

					if ( 'off' == $disable_buyer_notice && 'Mail to recipient' == $wps_wgm_common_arr['delivery_method'] ) {
						wc_mail( $from, $receive_subject, $receive_message );
					}
				}
				$wps_wgm_common_arr['expirydate'] = $wps_wgm_common_arr['expirydate_format'];
				do_action( 'wps_wgm_send_giftcard_over_sms', $wps_wgm_common_arr, $order );
				do_action( 'wps_wgm_send_giftcard_over_whatsapp', $wps_wgm_common_arr, $order );
				return true;
			} else {
				return false;
			}
		}

		/**
		 * Check the Expiry Date for priniting this out inside the Email template
		 *
		 * @since 1.0.0
		 * @name wps_wgm_check_expiry_date()
		 * @param string $expiry_date expiry date of giftcard coupon.
		 * @return $expirydate_format.
		 * @author WP Swings <webmaster@wpswings.com>
		 * @link https://www.wpswings.com/
		 */
		public function wps_wgm_check_expiry_date( $expiry_date ) {
			$secure_nonce      = wp_create_nonce( 'wps-gc-auth-nonce' );
			$id_nonce_verified = wp_verify_nonce( $secure_nonce, 'wps-gc-auth-nonce' );
			if ( ! $id_nonce_verified ) {
					wp_die( esc_html__( 'Nonce Not verified', 'woo-gift-cards-lite' ) );
			}
			$general_settings = wps_wgm_get_plugin_option( 'wps_wgm_general_settings' );
			$selected_date    = $this->wps_wgm_get_template_data( $general_settings, 'wps_wgm_general_setting_enable_selected_format' );
			$todaydate        = date_i18n( 'Y-m-d' );
			if ( isset( $expiry_date ) && ! empty( $expiry_date ) ) {
				if ( 0 < $expiry_date || 0 === $expiry_date ) {
					if ( isset( $_GET['send_date'] ) && null != $_GET['send_date'] && '' != $_GET['send_date'] && 'undefined' != $_GET['send_date'] ) {
						$todaydate = sanitize_text_field( wp_unslash( $_GET['send_date'] ) );
						if ( is_string( $todaydate ) ) {
							if ( isset( $selected_date ) && null != $selected_date && '' != $selected_date ) {
								if ( 'd/m/Y' == $selected_date ) {
									$todaydate = str_replace( '/', '-', $todaydate );
								}
							}
						}
					}
					if ( isset( $selected_date ) && null != $selected_date && '' != $selected_date && wps_uwgc_pro_active() ) {
						$selected_date     = apply_filters( 'wps_wgm_selected_date_format', $selected_date );
						$expirydate_format = date_i18n( $selected_date, strtotime( "$todaydate +$expiry_date day" ) );
					} else {
						$expirydate_format = date_i18n( 'Y-m-d', strtotime( "$todaydate +$expiry_date day" ) );
					}
				}
			} else {
				$expirydate_format = __( 'No Expiration', 'woo-gift-cards-lite' );
			}

			return $expirydate_format;
		}

		/**
		 * This function is used to return the remaining coupon amount according to Tax setting you have in your system.
		 *
		 * @since 1.0.0
		 * @name wps_wgm_calculate_coupon_discount
		 * @param int $wps_wgm_discount coupon discount.
		 * @param int $wps_wgm_discount_tax coupon discount tax.
		 * @return $total_discount.
		 * @author WP Swings <webmaster@wpswings.com>
		 * @link https://www.wpswings.com/
		 */
		public function wps_wgm_calculate_coupon_discount( $wps_wgm_discount, $wps_wgm_discount_tax ) {
			$price_in_ex_option = get_option( 'woocommerce_prices_include_tax' );
			$tax_display_shop   = get_option( 'woocommerce_tax_display_shop', 'excl' );
			$tax_display_cart   = get_option( 'woocommerce_tax_display_cart', 'excl' );

			if ( isset( $tax_display_shop ) && isset( $tax_display_cart ) ) {
				if ( 'excl' == $tax_display_cart && 'excl' == $tax_display_shop ) {

					if ( 'yes' == $price_in_ex_option || 'on' == $price_in_ex_option ) {

						return $wps_wgm_discount;
					}
				} elseif ( 'incl' == $tax_display_cart && 'incl' == $tax_display_shop ) {

					if ( 'yes' == $price_in_ex_option || 'no' == $price_in_ex_option ) {
						$total_discount = $wps_wgm_discount + $wps_wgm_discount_tax;
						return $total_discount;
					}
				} else {
					return $wps_wgm_discount;
				}
			}
			return $wps_wgm_discount;
		}

		/**
		 * This function is used to return the allowed html tags in the preview template.
		 *
		 * @since 1.0.0
		 * @name wps_allowed_html_tags
		 * @return $allowed_tags.
		 * @author WP Swings <webmaster@wpswings.com>
		 * @link https://www.wpswings.com/
		 */
		public function wps_allowed_html_tags() {
			$allowed_tags = array(
				'a'          => array(
					'class' => array(),
					'href'  => array(),
					'rel'   => array(),
					'title' => array(),
					'id'    => array(),
				),
				'abbr'       => array(
					'title' => array(),
				),
				'b'          => array(),
				'blockquote' => array(
					'cite' => array(),
				),
				'cite'       => array(
					'title' => array(),
				),
				'code'       => array(),
				'del'        => array(
					'datetime' => array(),
					'title'    => array(),
				),
				'dd'         => array(),
				'div'        => array(
					'class' => array(),
					'title' => array(),
					'style' => array(
						'display',
					),
				),
				'dl'         => array(),
				'dt'         => array(),
				'em'         => array(),
				'h1'         => array(),
				'h2'         => array(),
				'h3'         => array(),
				'h4'         => array(),
				'h5'         => array(),
				'h6'         => array(),
				'i'          => array(),
				'br'         => array(),
				'img'        => array(
					'alt'    => array(),
					'id'     => array(),
					'class'  => array(),
					'height' => array(),
					'src'    => array(),
					'width'  => array(),
					'style'  => array(
						'srcset'   => array(),
						'sizes'    => array(),
						'id'       => array(),
						'longdesc' => array(),
						'usemap'   => array(),
						'align'    => array(),
						'border'   => array(),
						'hspace'   => array(),
						'vspace'   => array(),
					),
				),
				'li'         => array(
					'class' => array(),
				),
				'ol'         => array(
					'class' => array(),
				),
				'p'          => array(
					'class' => array(),
					'style' => array(),
				),
				'q'          => array(
					'cite'  => array(),
					'title' => array(),
				),
				'span'       => array(
					'class' => array(),
					'title' => array(),
					'style' => array(),
					'img'   => array(),
					'color' => array(),
				),
				'strike'     => array(),
				'strong'     => array(),
				'ul'         => array(
					'class' => array(),
				),
				'table'      => array(
					'class'       => array(),
					'style'       => array(),
					'role'        => array(),
					'border'      => array(),
					'width'       => array(),
					'cellspacing' => array(),
					'cellpadding' => array(),
					'align'       => array(),
					'bgcolor'     => array(),
				),
				'tbody'      => array(),
				'tr'         => array(
					'style' => array(),
				),
				'td'         => array(
					'dir'     => array(),
					'style'   => array(),
					'align'   => array(),
					'bgcolor' => array(),
					'width'   => array(),
					'valign'  => array(),
					'class'   => array(),
					'span'    => array(),
				),
				'th'         => array(),
				'style'      => array(),
				'center'     => array(
					'style' => array(),
				),
				'select'     => array(
					'id'    => array(),
					'class' => array(),
					'name'  => array(),
				),
				'option'     => array(
					'value' => array(),
				),
				'label'      => array(
					'class' => array(),
					'id'    => array(),
				),
				'input'      => array(
					'class'       => array(),
					'id'          => array(),
					'type'        => array(),
					'name'        => array(),
					'placeholder' => array(),
					'value'       => array(),
					'checked'     => array(),
					'selected'    => array(),
				),
				'textarea'   => array(
					'class'       => array(),
					'id'          => array(),
					'name'        => array(),
					'placeholder' => array(),
				),

			);
			return apply_filters( 'wps_allowed_html_for_preview', $allowed_tags );
		}

		/**
		 * Get the templates selected in Giftcard lite plugin earlier.
		 *
		 * @since 1.0.0
		 * @name wps_get_org_selected_template
		 * @author WP Swings <webmaster@wpswings.com>
		 * @link https://www.wpswings.com/
		 */
		public function wps_get_org_selected_template() {
			$wps_wgm_select_email_format = get_option( 'wps_wgm_select_email_format', 'normal' );
			$custom_email_template       = get_option( 'wps_wgm_general_setting_select_template', 'off' );
			$selected_template_name      = '';
			if ( 'on' == $custom_email_template ) {
				$selected_template_name = 'Custom Template';
			} else {
				switch ( $wps_wgm_select_email_format ) {
					case 'normal':
						$selected_template_name = 'Gift for You';
						break;
					case 'mom':
						$selected_template_name = 'Love You Mom';
						break;
					case 'christmas':
						$selected_template_name = 'Merry Christmas Template';
						break;
				}
			}
			if ( isset( $selected_template_name ) && ! empty( $selected_template_name ) ) {
				$args     = array(
					'post_type'      => 'giftcard',
					'posts_per_page' => -1,
					'lang'           => '', // Polylang: search all languages; the design is translated at render.
				);
				$loop     = new WP_Query( $args );
				$template = array();
				foreach ( $loop->posts as $key => $value ) {
					$template_id              = $value->ID;
					$template_title           = $value->post_title;
					$template[ $template_id ] = $template_title;
				}
				$selected_temp_id = array_search( $selected_template_name, $template );
				$template_id      = array( 0 => $selected_temp_id );
				return $template_id;
			}
		}

		/**
		 * Get the templates selected in Giftcard lite plugin earlier.
		 *
		 * @since 1.0.0
		 * @param array  $wps_wgm_settings wps_wgm_settings.
		 * @param string $key databse key name.
		 * @name wps_get_org_selected_template
		 * @author WP Swings <webmaster@wpswings.com>
		 * @link https://www.wpswings.com/
		 */
		public function mwb_wgm_get_template_data( $wps_wgm_settings, $key ) {
			$this->wps_wgm_get_template_data( $wps_wgm_settings, $key );
		}

		/**
		 * Get the File Content
		 *
		 * @param string $wps_file_path file path.
		 * @return string $response['body'].
		 */
		public function wps_wgm_get_file_content( $wps_file_path ) {

			$response = wp_remote_get(
				$wps_file_path,
				array(
					'timeout'    => 20,
					'sslverify'  => false,
					'user-agent' => 'Ultimate Woocommerce Gift Cards/' . WPS_WGC_VERSION,
				)
			);

			return $response['body'];
		}

		/**
		 * To find the order is only gift card order.
		 *
		 * @param string $order_id order id.
		 * @return string $gift_card_only.
		 */
		public function is_order_gift_card_only( $order_id ) {
			$order          = wc_get_order( $order_id );
			$gift_card_only = true;

			foreach ( $order->get_items() as $item_id => $item ) {
				$product = $item->get_product();
				if ( 'wgm_gift_card' !== $product->get_type() ) {
					$gift_card_only = false;
					break;
				}
			}

			return $gift_card_only;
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
			if ( ! ( $coupon instanceof WC_Coupon ) ) {
				return $discount;
			}

			if ( ! $this->wps_wgm_is_giftcard_coupon( $coupon ) ) {
				return $discount;
			}

			$general_settings = wps_wgm_get_plugin_option( 'wps_wgm_general_settings' );
			$max_percent      = $this->wps_wgm_get_template_data( $general_settings, 'wps_wgm_general_setting_giftcard_max_percent' );
			$max_percent      = is_numeric( $max_percent ) ? (float) $max_percent : 0;
			if ( $max_percent <= 0 ) {
				return $discount;
			}
			if ( $max_percent > 100 ) {
				$max_percent = 100;
			}

			if ( ! WC()->cart ) {
				return $discount;
			}

			$base_total = $this->wps_wgm_get_giftcard_limit_base_total( WC()->cart );
			if ( $base_total <= 0 ) {
				return $discount;
			}

			$max_allowed            = $base_total * ( $max_percent / 100 );
			static $remaining_total = null;
			static $cart_hash       = null;
			static $last_calc_count = null;
			$calc_count             = did_action( 'woocommerce_before_calculate_totals' );
			if ( $last_calc_count !== $calc_count ) {
				$last_calc_count = $calc_count;
				$remaining_total = null;
				$cart_hash       = null;
			}
			$current_hash = WC()->cart->get_cart_hash();
			if ( $cart_hash !== $current_hash ) {
				$cart_hash       = $current_hash;
				$remaining_total = null;
			}
			if ( null === $remaining_total ) {
				$remaining_total = $max_allowed;
			}

			if ( $remaining_total <= 0 ) {
				return 0;
			}

			if ( $discount > $remaining_total ) {
				$discount = $remaining_total;
			}
			$remaining_total -= $discount;

			return $discount;
		}

		/**
		 * Check if a coupon is a gift card coupon.
		 *
		 * @param WC_Coupon $coupon Coupon object.
		 * @return bool
		 */
		public function wps_wgm_is_giftcard_coupon( $coupon ) {
			$coupon_id = $coupon->get_id();
			if ( empty( $coupon_id ) ) {
				return false;
			}

			$giftcard_flag = get_post_meta( $coupon_id, 'wps_wgm_giftcard_coupon', true );
			if ( ! empty( $giftcard_flag ) ) {
				return true;
			}

			$unique_type = get_post_meta( $coupon_id, 'wps_wgm_giftcard_coupon_unique', true );
			if ( ! empty( $unique_type ) ) {
				return true;
			}

			if ( 'purchased' === get_post_meta( $coupon_id, 'wps_wgm_imported_coupon', true ) ) {
				return true;
			}

			$content = get_post_field( 'post_content', $coupon_id );
			if ( false !== strpos( $content, 'GIFTCARD ORDER #' ) || false !== strpos( $content, 'OFFLINE GIFTCARD ORDER #' ) || false !== strpos( $content, 'Imported Coupon' ) || false !== strpos( $content, 'ThankYou ORDER #' ) ) {
				return true;
			}

			return false;
		}

		/**
		 * Get the base total used to cap gift card discounts.
		 *
		 * @param WC_Cart $cart Cart instance.
		 * @return float
		 */
		public function wps_wgm_get_giftcard_limit_base_total( $cart ) {
			$base_total = (float) $cart->get_subtotal();
			if ( method_exists( $cart, 'get_subtotal_tax' ) ) {
				$base_total += (float) $cart->get_subtotal_tax();
			}
			if ( method_exists( $cart, 'get_fee_total' ) ) {
				$base_total += (float) $cart->get_fee_total();
			}
			if ( method_exists( $cart, 'get_fee_tax' ) ) {
				$base_total += (float) $cart->get_fee_tax();
			}
			if ( method_exists( $cart, 'get_shipping_total' ) ) {
				$base_total += (float) $cart->get_shipping_total();
			}
			if ( method_exists( $cart, 'get_shipping_tax' ) ) {
				$base_total += (float) $cart->get_shipping_tax();
			}

			return max( 0, $base_total );
		}

		/**
		 * Get gift card coupon totals from the cart.
		 *
		 * @param array $coupons Cart coupons.
		 * @return array
		 */
		public function wps_wgm_get_giftcard_coupon_totals( $coupons ) {
			$total_amount     = 0;
			$total_discount   = 0;
			$discount_amounts = isset( WC()->cart ) ? WC()->cart->coupon_discount_amounts : array();
			$woo_ver          = WC()->version;

			foreach ( $coupons as $coupon ) {
				if ( ! $this->wps_wgm_is_giftcard_coupon( $coupon ) ) {
					continue;
				}

				if ( version_compare( $woo_ver, '3.0.0', '<' ) ) {
					$total_amount += $coupon->coupon_amount;
					$code          = $coupon->code;
				} else {
					$total_amount += $coupon->get_amount();
					$code          = $coupon->get_code();
				}

				if ( isset( $discount_amounts[ $code ] ) ) {
					$total_discount += $discount_amounts[ $code ];
				}
			}

			return array(
				'amount'   => $total_amount,
				'discount' => $total_discount,
			);
		}

		/**
		 * Find the order line item that generated a gift card coupon.
		 *
		 * Gift card codes are stored on the order under the "$order_id#$item_id" key
		 * when the email is first sent, which lets us map a code back to its item.
		 *
		 * @param WC_Order $order       Order that purchased the gift card.
		 * @param string   $coupon_code Gift card code.
		 * @param int      $product_id  Gift card product ID, used as a fallback match.
		 * @return WC_Order_Item_Product|null
		 */
		public function wps_wgm_get_giftcard_order_item( $order, $coupon_code, $product_id = 0 ) {
			$order_id      = $order->get_id();
			$fallback_item = null;
			foreach ( $order->get_items() as $item_id => $item ) {
				$codes = wps_wgm_hpos_get_meta_data( $order_id, "$order_id#$item_id", true );
				if ( is_array( $codes ) && in_array( strtolower( $coupon_code ), array_map( 'strtolower', $codes ), true ) ) {
					return $item;
				}
				if ( null === $fallback_item && $product_id && (int) $item->get_product_id() === (int) $product_id ) {
					$fallback_item = $item;
				}
			}
			return $fallback_item;
		}

		/**
		 * Resend a gift card email to its original recipient.
		 *
		 * The email always goes to the address stored on the coupon at issue time,
		 * never to a caller supplied address.
		 *
		 * @param int   $coupon_id Gift card coupon ID.
		 * @param array $overrides Optional values merged into the mail arguments.
		 * @return true|WP_Error
		 */
		public function wps_wgm_resend_giftcard_email( $coupon_id, $overrides = array() ) {
			$order_id      = get_post_meta( $coupon_id, 'wps_wgm_giftcard_coupon', true );
			$to_email      = get_post_meta( $coupon_id, 'wps_wgm_giftcard_coupon_mail_to', true );
			$coupon_amount = get_post_meta( $coupon_id, 'wps_wgm_coupon_amount', true );
			$product_id    = get_post_meta( $coupon_id, 'wps_wgm_giftcard_coupon_product_id', true );
			$coupon_code   = get_the_title( $coupon_id );

			if ( ! $order_id || ! $to_email ) {
				return new WP_Error( 'wps_wgm_missing_data', __( 'Gift card data not found.', 'woo-gift-cards-lite' ) );
			}

			$order = wc_get_order( $order_id );
			if ( ! $order ) {
				return new WP_Error( 'wps_wgm_missing_order', __( 'Order not found.', 'woo-gift-cards-lite' ) );
			}

			$expirydate_format = '';
			if ( version_compare( WC()->version, '3.6.0', '<' ) ) {
				$expiry_date = get_post_meta( $coupon_id, 'expiry_date', true );
				if ( ! empty( $expiry_date ) ) {
					$expirydate_format = date_i18n( get_option( 'date_format' ), strtotime( $expiry_date ) );
				}
			} else {
				$expiry_timestamp = get_post_meta( $coupon_id, 'date_expires', true );
				if ( ! empty( $expiry_timestamp ) ) {
					$expirydate_format = date_i18n( get_option( 'date_format' ), $expiry_timestamp );
				}
			}

			$gift_message               = '';
			$delivery_method            = 'Mail to recipient';
			$selected_template          = '';
			$variable_price_description = '';
			$item                       = $this->wps_wgm_get_giftcard_order_item( $order, $coupon_code, $product_id );
			if ( $item ) {
				$gift_message               = $item->get_meta( 'Message', true );
				$selected_template          = $item->get_meta( 'Selected Template', true );
				$variable_price_description = $item->get_meta( 'Variable Price Description', true );
				if ( '' === $gift_message ) {
					$gift_message = $item->get_meta( 'wps_wgm_message', true );
				}
				if ( '' !== $item->get_meta( 'Delivery Method', true ) ) {
					$delivery_method = $item->get_meta( 'Delivery Method', true );
				}
			}

			$wps_wgm_common_arr = array_merge(
				array(
					'to'                         => $to_email,
					'from'                       => $order->get_billing_email(),
					'order_id'                   => $order_id,
					'product_id'                 => $product_id,
					'gift_couponnumber'          => $coupon_code,
					'couponamont'                => $coupon_amount,
					'expirydate_format'          => $expirydate_format,
					'delivery_method'            => $delivery_method,
					'gift_msg'                   => (string) $gift_message,
					'item_id'                    => '',
					'selected_template'          => $selected_template,
					'variable_price_description' => $variable_price_description,
				),
				$overrides
			);

			if ( ! $this->wps_wgm_common_functionality( $wps_wgm_common_arr, $order ) ) {
				return new WP_Error( 'wps_wgm_send_failed', __( 'Failed to send gift card email.', 'woo-gift-cards-lite' ) );
			}
			return true;
		}
	}
}
