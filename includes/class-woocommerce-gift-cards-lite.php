<?php
/**
 * The file that defines the core plugin class.
 *
 * A class definition that includes attributes and functions used across both the
 * public-facing side of the site and the admin area.
 *
 * @link       https://wpswings.com/
 * @since      1.0.0
 *
 * @package    woo-gift-cards-lite
 * @subpackage woo-gift-cards-lite/includes
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The core plugin class.
 *
 * This is used to define internationalization, admin-specific hooks, and
 * public-facing site hooks.
 *
 * Also maintains the unique identifier of this plugin as well as the current
 * version of the plugin.
 *
 * @since      1.0.0
 * @package    woo-gift-cards-lite
 * @subpackage woo-gift-cards-lite/includes
 * @author     WP Swings <webmaster@wpswings.com>
 */
class Woocommerce_Gift_Cards_Lite {

	/**
	 * The loader that's responsible for maintaining and registering all hooks that power
	 * the plugin.
	 *
	 * @since    1.0.0
	 * @var      Woocommerce_Gift_Cards_Lite_Loader    $loader    Maintains and registers all hooks for the plugin.
	 */
	protected $loader;
	/**
	 * The onboard form data .
	 *
	 * @since    1.0.0
	 * @var      string    $onboard    onboard form data.
	 */
	protected $onboard;
	/**
	 * The unique identifier of this plugin.
	 *
	 * @since    1.0.0
	 * @var      string    $plugin_name    The string used to uniquely identify this plugin.
	 */
	protected $plugin_name;

	/**
	 * The current version of the plugin.
	 *
	 * @since    1.0.0
	 * @var      string    $version    The current version of the plugin.
	 */
	protected $version;

	/**
	 * Define the core functionality of the plugin.
	 *
	 * Set the plugin name and the plugin version that can be used throughout the plugin.
	 * Load the dependencies, define the locale, and set the hooks for the admin area and
	 * the public-facing side of the site.
	 *
	 * @since    1.0.0
	 */
	public function __construct() {
		if ( defined( 'WPS_WGC_VERSION' ) ) {
			$this->version = WPS_WGC_VERSION;
		} else {
			$this->version = '3.2.12';
		}
		$this->plugin_name = 'woo-gift-cards-lite';

		$this->load_dependencies();
		$this->set_locale();
		$this->define_admin_hooks();
		$this->define_public_hooks();
	}

	/**
	 * Load the required dependencies for this plugin.
	 *
	 * Include the following files that make up the plugin:
	 *
	 * - Woocommerce_Gift_Cards_Lite_Loader. Orchestrates the hooks of the plugin.
	 * - Woocommerce_Gift_Cards_Lite_I18n. Defines internationalization functionality.
	 * - Woocommerce_Gift_Cards_Lite_Admin. Defines all hooks for the admin area.
	 * - Woocommerce_Gift_Cards_Lite_Public. Defines all hooks for the public side of the site.
	 *
	 * Create an instance of the loader which will be used to register the hooks
	 * with WordPress.
	 *
	 * @since    1.0.0
	 */
	private function load_dependencies() {

		/**
		 * The class responsible for orchestrating the actions and filters of the
		 * core plugin.
		 */
		require_once plugin_dir_path( __DIR__ ) . 'includes/class-woocommerce-gift-cards-lite-loader.php';

		/**
		 * The class responsible for defining internationalization functionality
		 * of the plugin.
		 */
		require_once plugin_dir_path( __DIR__ ) . 'includes/class-woocommerce-gift-cards-lite-i18n.php';

		/**
		 * The class responsible for defining all actions that occur in the admin area.
		 */
		require_once plugin_dir_path( __DIR__ ) . 'admin/class-woocommerce-gift-cards-lite-admin.php';

		/**
		 * The class responsible for handling the admin Talk to an Expert form.
		 */
		require_once plugin_dir_path( __DIR__ ) . 'includes/class-woocommerce-gift-cards-lite-talk-to-expert-form.php';

		/**
		 * The class responsible for defining all actions that occur in the public-facing
		 * side of the site.
		 */
		require_once plugin_dir_path( __DIR__ ) . 'public/class-woocommerce-gift-cards-lite-public.php';

		/**
		 * The class responsible for the "My Gift Cards" tab on the My Account page.
		 */
		require_once plugin_dir_path( __DIR__ ) . 'public/class-wps-wgm-my-gift-cards.php';

		/**
		 * The class responsible for gift card expiry reminder emails.
		 */
		require_once plugin_dir_path( __DIR__ ) . 'includes/class-wps-wgm-expiry-reminder.php';

		/**
		 * The class responsible for the Gift Card AI Assistant (WordPress 7.0+ AI Client).
		 */
		require_once plugin_dir_path( __DIR__ ) . 'admin/class-wps-wgm-ai-assistant.php';

		/**
		 * The class responsible for the basic setup wizard (multi-step form shown after activation).
		 */
		require_once plugin_dir_path( __DIR__ ) . 'admin/class-wps-wgm-setup-wizard.php';

		/**
		 * The class responsible for tracking failed gift card operations.
		 */
		require_once plugin_dir_path( __DIR__ ) . 'includes/class-wps-gift-card-failure-tracker.php';

		/**
		 * The class responsible for the gift card transaction log (balance audit trail).
		 */
		require_once plugin_dir_path( __DIR__ ) . 'includes/class-wps-wgm-transactions.php';
		Wps_Wgm_Transactions::init();
		if ( is_admin() ) {
			require_once plugin_dir_path( __DIR__ ) . 'admin/class-wps-wgm-transactions-admin.php';
			Wps_Wgm_Transactions_Admin::init();
		}

		/**
		 * Polylang compatibility helper.
		 */
		require_once plugin_dir_path( __DIR__ ) . 'includes/class-wps-wgm-polylang.php';
		Wps_Wgm_Polylang::init();

		$this->loader = new Woocommerce_Gift_Cards_Lite_Loader();

		/**
		 * The class responsible for defining all actions that occur in the onboarding the site data
		 * in the admin side of the site.
		 */
		! class_exists( 'Makewebbetter_Onboarding_Helper' ) && require_once plugin_dir_path( __DIR__ ) . 'includes/class-makewebbetter-onboarding-helper.php';
			$this->onboard = new Makewebbetter_Onboarding_Helper();
	}

	/**
	 * Define the locale for this plugin for internationalization.
	 *
	 * Uses the Woocommerce_Gift_Cards_Lite_I18n class in order to set the domain and to register the hook
	 * with WordPress.
	 *
	 * @since    1.0.0
	 */
	private function set_locale() {

		$plugin_i18n = new Woocommerce_Gift_Cards_Lite_I18n();

		$this->loader->add_action( 'plugins_loaded', $plugin_i18n, 'load_plugin_textdomain' );
	}

	/**
	 * Register all of the hooks related to the admin area functionality
	 * of the plugin.
	 *
	 * @since    1.0.0
	 */
	private function define_admin_hooks() {

		$plugin_admin   = new Woocommerce_Gift_Cards_Lite_Admin( $this->get_plugin_name(), $this->get_version() );
		$talk_to_expert = new Woocommerce_Gift_Cards_Lite_Talk_To_Expert_Form();
		if ( is_admin() ) {
			new Wps_Wgm_Setup_Wizard( $this->get_version() );
		}

		$this->loader->add_action( 'admin_enqueue_scripts', $plugin_admin, 'wps_wgm_enqueue_styles' );
		$this->loader->add_action( 'admin_enqueue_scripts', $plugin_admin, 'wps_wgm_enqueue_scripts' );
		$this->loader->add_action( 'admin_menu', $plugin_admin, 'wps_wgm_admin_menu', 10, 2 );
		$this->loader->add_action( 'admin_init', $plugin_admin, 'wps_wgm_redirect_old_premium_page' );
		// The old page is no longer registered, so WordPress refuses it before admin_init: redirect there too.
		$this->loader->add_action( 'admin_page_access_denied', $plugin_admin, 'wps_wgm_redirect_old_premium_page' );
		$this->loader->add_filter( 'submenu_file', $plugin_admin, 'wps_wgm_highlight_free_vs_pro_menu' );
		$this->loader->add_filter( 'product_type_selector', $plugin_admin, 'wps_wgm_gift_card_product' );
		$this->loader->add_action( 'woocommerce_product_options_general_product_data', $plugin_admin, 'wps_wgm_woocommerce_product_options_general_product_data' );
		$this->loader->add_action( 'save_post', $plugin_admin, 'wps_wgm_save_post' );
		$this->loader->add_action( 'woocommerce_product_data_tabs', $plugin_admin, 'wps_wgm_woocommerce_product_data_tabs' );
		$this->loader->add_action( 'woocommerce_after_order_itemmeta', $plugin_admin, 'wps_wgm_woocommerce_after_order_itemmeta', 10, 3 );
		$this->loader->add_filter( 'woocommerce_hidden_order_itemmeta', $plugin_admin, 'wps_wgm_woocommerce_hidden_order_itemmeta' );
		$this->loader->add_action( 'admin_notices', $plugin_admin, 'wps_wgm_setting_notice_on_activation' );

		// Added new Actions and Filters.
		$this->loader->add_action( 'init', $plugin_admin, 'wps_wgm_giftcard_custom_post' );
		$this->loader->add_action( 'edit_form_after_title', $plugin_admin, 'wps_wgm_edit_form_after_title', 10, 1 );
		// include Gift card Template.
		$this->loader->add_action( 'init', $plugin_admin, 'wps_wgm_mothers_day_template', 10 );
		$this->loader->add_action( 'init', $plugin_admin, 'wps_wgm_new_template', 10 );
		$this->loader->add_action( 'init', $plugin_admin, 'wps_wgm_insert_custom_template', 10 );
		$this->loader->add_action( 'init', $plugin_admin, 'wps_wgm_insert_christmas_template', 10 );
		$this->loader->add_filter( 'post_row_actions', $plugin_admin, 'wps_wgm_preview_gift_template', 10, 2 );
		$this->loader->add_action( 'init', $plugin_admin, 'wps_wgm_preview_email_template' );
		$this->loader->add_filter( 'plugin_row_meta', $plugin_admin, 'wps_custom_plugin_row_meta', 10, 2 );

		/*cron for notification*/
		$this->loader->add_action( 'admin_init', $plugin_admin, 'wps_wgm_set_cron_for_plugin_notification' );
		$this->loader->add_action( 'wps_wgm_check_for_notification_update', $plugin_admin, 'wps_wgm_save_notice_message' );
		$this->loader->add_action( 'admin_notices', $plugin_admin, 'wps_wgm_display_notification_bar' );
		$this->loader->add_action( 'wp_ajax_wps_wgm_dismiss_notice', $plugin_admin, 'wps_wgm_dismiss_notice' );
		$this->loader->add_action( 'wp_ajax_wps_wgm_dismiss_notice_banner', $plugin_admin, 'wps_wgm_dismiss_notice_banner' );
		$this->loader->add_action( 'wp_ajax_' . Woocommerce_Gift_Cards_Lite_Talk_To_Expert_Form::AJAX_ACTION, $talk_to_expert, 'wps_wgm_handle_ajax_submission' );
		// Add your screen.
		$this->loader->add_filter( 'wps_helper_valid_frontend_screens', $plugin_admin, 'add_wps_frontend_screens' );
		// Add Deactivation screen.
		$this->loader->add_filter( 'wps_deactivation_supported_slug', $plugin_admin, 'add_wps_deactivation_screens' );
		// Disable Quick Edit option.
		$this->loader->add_filter( 'post_row_actions', $plugin_admin, 'wps_wgm_remove_row_actions', 10, 2 );

		$this->loader->add_action( 'wp_ajax_wgm_ajax_callbacks', $plugin_admin, 'wps_wgm_ajax_callbacks' );
		$this->loader->add_action( 'admin_menu', $plugin_admin, 'wps_wgm_import_template_org', 5, 2 );

		// Hide specific product from product listing page in WooCommerce backend.
		$this->loader->add_action( 'pre_get_posts', $plugin_admin, 'wps_wgm_hide_specific_product_from_backend' );

		// PAR compatibility.
		if ( $this->wps_wgm_is_par_active() && $this->wps_wgm_is_par_enable() ) {

			$this->loader->add_filter( 'wps_wgm_other_setting', $plugin_admin, 'wps_wgm_par_compatibility_settings', 10, 1 );
			$this->loader->add_action( 'wps_points_admin_table_log', $plugin_admin, 'wps_wgm_admin_end_points_log', 10, 1 );
		}

		// Gifting Portal Consumer Key and Secret.
		$offline_giftcard_redeem_details = get_option( 'giftcard_offline_redeem_link' );
		$wps_wgm_gifting_api_keys        = get_option( 'wps_wgm_gifting_api_keys' );
		if ( isset( $offline_giftcard_redeem_details ) && ! empty( $offline_giftcard_redeem_details ) && empty( $wps_wgm_gifting_api_keys ) ) {
			$this->loader->add_action( 'init', $plugin_admin, 'wps_wgm_generate_gifting_api_key_and_secret' );
		}
		$this->loader->add_action( 'wps_reset_gifting_request', $plugin_admin, 'wps_reset_gifting_request' );

		// Reporting.
		$this->loader->add_action( 'wp_before_admin_bar_render', $plugin_admin, 'wps_wgm_admin_toolbar' );
		$this->loader->add_action( 'woocommerce_admin_reports', $plugin_admin, 'wps_wgm_report' );
		$this->loader->add_action( 'init', $plugin_admin, 'wps_wgm_preview_report_details' );
		$this->loader->add_action( 'wp_ajax_wps_uwgc_gift_card_details', $plugin_admin, 'wps_wgm_gift_card_details' );
		$this->loader->add_action( 'wp_ajax_nopriv_wps_uwgc_gift_card_details', $plugin_admin, 'wps_wgm_gift_card_details' );
		$this->loader->add_action( 'wp_ajax_wps_uwgc_resend_gift_card_email', $plugin_admin, 'wps_uwgc_resend_gift_card_email' );
		$this->loader->add_action( 'wps_wgm_coupon_reporting_with_order', $plugin_admin, 'wps_wgm_coupon_reporting_with_order_id', 10, 4 );

		// Add Disable/Enable coupon bulk actions.
		$this->loader->add_filter( 'bulk_actions-edit-shop_coupon', $plugin_admin, 'wps_add_custom_coupon_bulk_actions' );
		$this->loader->add_filter( 'handle_bulk_actions-edit-shop_coupon', $plugin_admin, 'wps_handle_custom_coupon_bulk_actions', 10, 3 );
		$this->loader->add_action( 'admin_notices', $plugin_admin, 'wps_custom_coupon_bulk_action_notices' );

		// to show Disable/Enable column.
		$this->loader->add_filter( 'manage_edit-shop_coupon_columns', $plugin_admin, 'add_enable_disable_column' );
		$this->loader->add_action( 'manage_shop_coupon_posts_custom_column', $plugin_admin, 'populate_enable_disable_column', 10, 2 );

		$this->loader->add_action( 'wp_dashboard_setup', $plugin_admin, 'wps_wgm_add_gift_card_dashboard_widget' );
		$this->loader->add_action( 'wp_ajax_wps_wgm_lookup_gift_card', $plugin_admin, 'wps_wgm_lookup_gift_card' );

		$this->loader->add_action( 'wp_ajax_wps_migrate_smart_coupons_to_giftcards', $plugin_admin, 'wps_wgm_migrate_smart_coupons_to_giftcards' );
		$this->loader->add_action( 'wp_ajax_nopriv_wps_migrate_smart_coupons_to_giftcards', $plugin_admin, 'wps_wgm_migrate_smart_coupons_to_giftcards' );
	}
	/**
	 * Register all of the hooks related to the public-facing functionality
	 * of the plugin.
	 *
	 * @since    1.0.0
	 */
	private function define_public_hooks() {

		$plugin_public = new Woocommerce_Gift_Cards_Lite_Public( $this->get_plugin_name(), $this->get_version() );

		$this->loader->add_action( 'wp_enqueue_scripts', $plugin_public, 'enqueue_styles' );
		$this->loader->add_action( 'wp_enqueue_scripts', $plugin_public, 'enqueue_scripts' );
		$this->loader->add_filter( 'woocommerce_get_price_html', $plugin_public, 'wps_wgm_woocommerce_get_price_html', 10, 2 );
		$this->loader->add_action( 'woocommerce_before_add_to_cart_button', $plugin_public, 'wps_wgm_woocommerce_before_add_to_cart_button' );
		$this->loader->add_filter( 'woocommerce_add_cart_item_data', $plugin_public, 'wps_wgm_woocommerce_add_cart_item_data', 10, 3 );
		$this->loader->add_filter( 'woocommerce_get_item_data', $plugin_public, 'wps_wgm_woocommerce_get_item_data', 10, 2 );
		$this->loader->add_action( 'woocommerce_before_calculate_totals', $plugin_public, 'wps_wgm_woocommerce_before_calculate_totals' );
		$this->loader->add_action( 'woocommerce_order_status_changed', $plugin_public, 'wps_wgm_woocommerce_order_status_changed', 10, 3 );
		$this->loader->add_action( 'woocommerce_checkout_create_order_line_item', $plugin_public, 'wps_wgm_woocommerce_checkout_create_order_line_item', 10, 3 );
		add_action( 'woocommerce_wgm_gift_card_add_to_cart', 'woocommerce_simple_add_to_cart', 30 );
		$this->loader->add_filter( 'woocommerce_loop_add_to_cart_link', $plugin_public, 'wps_wgm_woocommerce_loop_add_to_cart_link', 10, 2 );
		$this->loader->add_filter( 'woocommerce_product_is_taxable', $plugin_public, 'wps_wgm_woocommerce_product_is_taxable', 10, 2 );
		$this->loader->add_action( 'woocommerce_before_single_product', $plugin_public, 'wps_wgm_woocommerce_before_main_content' );
		$this->loader->add_action( 'woocommerce_product_query', $plugin_public, 'wps_wgm_woocommerce_product_query', 10, 2 );
		$this->loader->add_filter( 'wc_shipping_enabled', $plugin_public, 'wps_wgm_wc_shipping_enabled' );
		$this->loader->add_action( 'wp_ajax_wps_wgc_preview_thickbox_rqst', $plugin_public, 'wps_wgm_preview_thickbox_rqst' );
		$this->loader->add_action( 'wp_ajax_nopriv_wps_wgc_preview_thickbox_rqst', $plugin_public, 'wps_wgm_preview_thickbox_rqst' );
		$this->loader->add_action( 'init', $plugin_public, 'wps_wgm_preview_email_on_single_page' );
		// shortcode for check balance .
		$this->loader->add_action( 'init', $plugin_public, 'wps_uwgc_add_short_code_giftcard_balance_org' );
		$this->loader->add_action( 'wp_ajax_wps_uwgc_check_gift_balance_org', $plugin_public, 'wps_uwgc_check_gift_balance_org' );
		$this->loader->add_action( 'wp_ajax_nopriv_wps_uwgc_check_gift_balance_org', $plugin_public, 'wps_uwgc_check_gift_balance_org' );
		// AI-powered message suggestions.
		$this->loader->add_action( 'wp_ajax_wps_gc_ai_suggest', $plugin_public, 'wps_gc_ai_suggest_message' );
		$this->loader->add_action( 'wp_ajax_nopriv_wps_gc_ai_suggest', $plugin_public, 'wps_gc_ai_suggest_message' );
				$other_setting = get_option( 'wps_wgm_other_settings', array() );
		if ( is_array( $other_setting ) && ! empty( $other_setting ) && array_key_exists( 'wps_wgm_additional_apply_coupon_disable', $other_setting ) ) {
			$wps_wgm_apply_coupon_disable = $other_setting['wps_wgm_additional_apply_coupon_disable'];
			if ( 'on' == $wps_wgm_apply_coupon_disable ) {
				$this->loader->add_filter( 'woocommerce_coupons_enabled', $plugin_public, 'wps_wgm_hidding_coupon_field_on_cart', 10, 1 );
			}
		}
		$this->loader->add_filter( 'woocommerce_order_item_get_formatted_meta_data', $plugin_public, 'wps_wgm_woocommerce_hide_order_metafields', 10, 1 );
		$this->loader->add_filter( 'wc_price_based_country_product_types_overriden', $plugin_public, 'wps_wgm_price_based_country_giftcard' );
		$this->loader->add_filter( 'woocommerce_hold_stock_for_checkout', $plugin_public, 'wps_wgm_apply_already_created_giftcard_coupons' );
		// Exclude gift cards from free shipping calculation.
		$this->loader->add_filter( 'woocommerce_cart_shipping_packages', $plugin_public, 'wps_wgc_exclude_gc_from_free_shipping', 10, 1 );
		// Compatibility with Flatsome theme minicart price issue.
		$this->loader->add_filter( 'woocommerce_cart_item_price', $plugin_public, 'wps_mini_cart_product_price', 10, 3 );
		// Compatibilty with WPS Currency Switcher.
		$this->loader->add_filter( 'wps_currency_switcher_get_custom_product_type', $plugin_public, 'wps_currency_switcher_get_custom_product_type', 10, 2 );
		$this->loader->add_action( 'woocommerce_order_status_changed', $plugin_public, 'wps_wgm_manage_coupon_amount_on_refund', 10, 3 );
		$this->loader->add_action( 'woocommerce_order_status_cancelled', $plugin_public, 'wps_disable_giftcard_on_order_status' );
		$this->loader->add_action( 'woocommerce_order_status_refunded', $plugin_public, 'wps_disable_giftcard_on_order_status' );
		$this->loader->add_filter( 'woocommerce_coupon_is_valid', $plugin_public, 'wps_disable_specific_coupon_conditionally', 10, 2 );
		$this->loader->add_filter( 'woocommerce_coupon_is_valid', $plugin_public, 'wps_wgm_validate_daily_redemption_limit', 20, 2 );
		$this->loader->add_filter( 'woocommerce_coupon_get_discount_amount', $plugin_public, 'wps_wgm_limit_giftcard_discount_amount', 10, 5 );

		// Compatible with Wallet.
		$this->loader->add_action( 'wps_wsfw_add_wallet_register_endpoint', $plugin_public, 'wps_wgm_add_wallet_register_endpoint', 10 );
		$this->loader->add_filter( 'wps_wsfw_add_wallet_tabs', $plugin_public, 'wps_wgm_add_wallet_tabs', 10, 1 );
		$this->loader->add_action( 'wp_ajax_wps_recharge_wallet_via_giftcard', $plugin_public, 'wps_recharge_wallet_via_giftcard' );
		$this->loader->add_action( 'wp_ajax_nopriv_wps_recharge_wallet_via_giftcard', $plugin_public, 'wps_recharge_wallet_via_giftcard' );

		// Add variable pricing type.
		$this->loader->add_action( 'wp_ajax_wps_wgm_append_variable_price', $plugin_public, 'wps_wgm_append_variable_price' );
		$this->loader->add_action( 'wp_ajax_nopriv_wps_wgm_append_variable_price', $plugin_public, 'wps_wgm_append_variable_price' );
		// for the new layout.
		$this->loader->add_action( 'woocommerce_product_thumbnails', $plugin_public, 'wps_wgm_preview_below_thumbnail', 10, 1 );

		$this->loader->add_action( 'woocommerce_add_to_cart', $plugin_public, 'wps_nonce_not_verify_add_to_cart', 10, 2 );

		// Display gift card details on Thank You page.
		$this->loader->add_action( 'woocommerce_thankyou', $plugin_public, 'wps_wgm_display_gift_cards_on_thankyou_page', 10, 1 );

		// Display gift card details on My Account order details page.
		$this->loader->add_action( 'woocommerce_view_order', $plugin_public, 'wps_wgm_display_gift_cards_on_thankyou_page', 10, 1 );
		$this->loader->add_action( 'woocommerce_order_details_after_order_table', $plugin_public, 'wps_wgm_display_gift_cards_on_thankyou_page', 10, 1 );

		// PAR compatibility.
		if ( $this->wps_wgm_is_par_active() && $this->wps_wgm_is_par_enable() ) {

			$this->loader->add_action( 'wps_extend_point_tab_section', $plugin_public, 'wps_wgm_coupon_redeem_option', 10, 1 );
			$this->loader->add_action( 'wp_ajax_redeem_gift_card_coupon', $plugin_public, 'wps_wgm_redeem_gift_card_coupon' );
			$this->loader->add_action( 'wps_points_on_first_order', $plugin_public, 'wps_wgm_user_end_points_log', 10, 1 );
		}

		$this->loader->add_action( 'wps_wgm_send_mail_to_sender', $plugin_public, 'wps_wgm_send_mail_to_sender_on_reciever', 10, 3 );

		// My Account > My Gift Cards tab.
		$my_gift_cards = new Wps_Wgm_My_Gift_Cards();
		$this->loader->add_filter( 'woocommerce_get_query_vars', $my_gift_cards, 'wps_wgm_add_query_var' );
		$this->loader->add_action( 'init', $my_gift_cards, 'wps_wgm_maybe_flush_rewrite_rules', 99 );
		$this->loader->add_filter( 'woocommerce_account_menu_items', $my_gift_cards, 'wps_wgm_add_menu_item' );
		$this->loader->add_filter( 'woocommerce_endpoint_' . $my_gift_cards->get_endpoint() . '_title', $my_gift_cards, 'wps_wgm_endpoint_title' );
		$this->loader->add_action( 'woocommerce_account_' . $my_gift_cards->get_endpoint() . '_endpoint', $my_gift_cards, 'wps_wgm_render_endpoint' );
		$this->loader->add_action( 'wp_enqueue_scripts', $my_gift_cards, 'wps_wgm_enqueue_assets' );
		$this->loader->add_action( 'wp_ajax_wps_wgm_my_account_resend_giftcard', $my_gift_cards, 'wps_wgm_ajax_resend' );

		// Gift card expiry reminder emails. Priority 20 runs after Giftware, which older releases used to supply this.
		$expiry_reminder = new Wps_Wgm_Expiry_Reminder();
		$this->loader->add_action( 'init', $expiry_reminder, 'wps_wgm_schedule_event' );
		$this->loader->add_action( Wps_Wgm_Expiry_Reminder::CRON_HOOK, $expiry_reminder, 'wps_wgm_send_reminders', 20 );
		$this->loader->add_filter( 'wps_wgm_mail_template_settings', $expiry_reminder, 'wps_wgm_add_settings', 20 );
		$this->loader->add_action( 'wps_wgm_addtional_mail_settings', $expiry_reminder, 'wps_wgm_render_settings', 20, 2 );

		// Gift Card AI Assistant. Only does anything on WordPress 7.0+ with AI support.
		if ( function_exists( 'wp_register_ability' ) ) {
			$ai_assistant = new Wps_Wgm_Ai_Assistant();
			$this->loader->add_action( 'admin_menu', $ai_assistant, 'wps_wgm_add_menu', 20 );
			$this->loader->add_action( 'admin_enqueue_scripts', $ai_assistant, 'wps_wgm_enqueue_assets' );
			$this->loader->add_action( 'wp_abilities_api_categories_init', $ai_assistant, 'wps_wgm_register_category' );
			$this->loader->add_action( 'wp_abilities_api_init', $ai_assistant, 'wps_wgm_register_abilities' );
			$this->loader->add_action( 'wp_ajax_wps_wgm_ai_chat', $ai_assistant, 'wps_wgm_ajax_chat' );
			$this->loader->add_action( 'wp_ajax_wps_wgm_ai_decide', $ai_assistant, 'wps_wgm_ajax_decide' );
			$this->loader->add_action( 'wp_ajax_wps_wgm_ai_reset', $ai_assistant, 'wps_wgm_ajax_reset' );
		}
	}

	/**
	 * Run the loader to execute all of the hooks with WordPress.
	 *
	 * @since    1.0.0
	 */
	public function run() {
		$this->loader->run();
	}

	/**
	 * The name of the plugin used to uniquely identify it within the context of
	 * WordPress and to define internationalization functionality.
	 *
	 * @since     1.0.0
	 * @return    string    The name of the plugin.
	 */
	public function get_plugin_name() {
		return $this->plugin_name;
	}

	/**
	 * The reference to the class that orchestrates the hooks with the plugin.
	 *
	 * @since     1.0.0
	 * @return    Woocommerce_Gift_Cards_Lite_Loader    Orchestrates the hooks of the plugin.
	 */
	public function get_loader() {
		return $this->loader;
	}

	/**
	 * Retrieve the version number of the plugin.
	 *
	 * @since     1.0.0
	 * @return    string    The version number of the plugin.
	 */
	public function get_version() {
		return $this->version;
	}

	// PAR compatibility.

	/**
	 * Check whether points and rewards is active.
	 *
	 * @return bool
	 */
	public function wps_wgm_is_par_active() {

		static $flag = null;
		if ( null !== $flag ) {
			return $flag;
		}
		$flag           = false;
		$active_plugins = (array) get_option( 'active_plugins', array() );
		if ( in_array( 'points-and-rewards-for-woocommerce/points-rewards-for-woocommerce.php', $active_plugins ) ) {
			$flag = true;
		}
		return $flag;
	}

	/**
	 * Check whether par plugin is enable.
	 *
	 * @return bool
	 */
	public function wps_wgm_is_par_enable() {

		static $flag = null;
		if ( null !== $flag ) {
			return $flag;
		}
		$flag             = false;
		$general_settings = get_option( 'wps_wpr_settings_gallery', true );
		$general_settings = ! empty( $general_settings ) && is_array( $general_settings ) ? $general_settings : array();
		$wps_wpr_enable   = ! empty( $general_settings['wps_wpr_general_setting_enable'] ) ? $general_settings['wps_wpr_general_setting_enable'] : 0;
		if ( '1' == $wps_wpr_enable ) {
			$flag = true;
		}
		return $flag;
	}
}
