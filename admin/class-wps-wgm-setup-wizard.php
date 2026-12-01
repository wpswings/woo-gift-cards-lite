<?php
/**
 * Basic Setup Wizard.
 *
 * A guided multi-step form shown after the plugin is activated on a new store.
 * Same flow as the Points and Rewards setup wizard:
 * - a hidden admin page (Gift Cards → Setup Wizard, reached by URL)
 * - redirect to it once, right after activation, until it is completed or skipped
 * - every step is saved in one AJAX request when "Complete Setup" is clicked
 *
 * @package    woo-gift-cards-lite
 * @subpackage woo-gift-cards-lite/admin
 * @since      3.3.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Setup wizard handler.
 */
class Wps_Wgm_Setup_Wizard {

	/** Admin page slug. */
	const PAGE = 'wps-wgm-setup-wizard';

	/** Option: the wizard was completed or skipped. */
	const OPTION_COMPLETED = 'wps_wgm_wizard_completed';

	/** Option: the wizard was skipped. */
	const OPTION_SKIPPED = 'wps_wgm_wizard_skipped';

	/** Transient set on activation to redirect to the wizard once. */
	const TRANSIENT_REDIRECT = 'wps_wgm_activation_redirect';

	/** AJAX action and nonce. */
	const AJAX_ACTION = 'wps_wgm_save_wizard_settings';
	const NONCE       = 'wps_wgm_wizard_save';

	/**
	 * Plugin version.
	 *
	 * @var string
	 */
	private $version;

	/**
	 * Constructor.
	 *
	 * @param string $version Plugin version.
	 */
	public function __construct( $version ) {
		$this->version = $version;

		add_action( 'admin_menu', array( $this, 'register_wizard_menu' ), 99 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_wizard_assets' ) );
		add_action( 'wp_ajax_' . self::AJAX_ACTION, array( $this, 'save_wizard_settings' ) );
		add_action( 'admin_init', array( $this, 'maybe_redirect_to_wizard' ) );
		add_action( 'admin_init', array( $this, 'handle_skip_wizard' ) );
	}

	/**
	 * Wizard page URL.
	 *
	 * @return string
	 */
	public static function wizard_url() {
		return admin_url( 'admin.php?page=' . self::PAGE );
	}

	/**
	 * Gift card settings page URL.
	 *
	 * @return string
	 */
	public static function settings_url() {
		return admin_url( 'edit.php?post_type=giftcard&page=wps-wgc-setting-lite' );
	}

	/**
	 * Whether the wizard has been completed or skipped.
	 *
	 * @return bool
	 */
	public static function is_completed() {
		return (bool) get_option( self::OPTION_COMPLETED, false );
	}

	/**
	 * Whether this store already uses gift cards (gift card products or issued gift cards).
	 * Such stores are never redirected to the wizard, for example when they reactivate or update.
	 *
	 * @return bool
	 */
	public static function is_existing_store() {
		global $wpdb;

		$has_product = (bool) $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			"SELECT 1 FROM {$wpdb->term_relationships} tr
			INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id AND tt.taxonomy = 'product_type'
			INNER JOIN {$wpdb->terms} t ON t.term_id = tt.term_id AND t.slug = 'wgm_gift_card'
			LIMIT 1"
		);
		$has_card    = $has_product || (bool) $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			"SELECT 1 FROM {$wpdb->postmeta} WHERE meta_key = 'wps_wgm_giftcard_coupon' LIMIT 1"
		);

		return (bool) apply_filters( 'wps_wgm_wizard_is_existing_store', $has_card );
	}

	/**
	 * Called on plugin activation: ask for a one-time redirect to the wizard on a new store,
	 * or mark the wizard as done on a store that already uses gift cards.
	 *
	 * @param bool $network_wide Network activation.
	 * @return void
	 */
	public static function on_activation( $network_wide = false ) {
		if ( $network_wide || self::is_completed() ) {
			return;
		}
		if ( self::is_existing_store() ) {
			update_option( self::OPTION_COMPLETED, true );
			return;
		}
		set_transient( self::TRANSIENT_REDIRECT, true, 30 );
	}

	/**
	 * Register the hidden wizard page (no menu entry; reached by URL).
	 *
	 * @return void
	 */
	public function register_wizard_menu() {
		add_submenu_page(
			'',
			__( 'Gift Cards Setup Wizard', 'woo-gift-cards-lite' ),
			__( 'Gift Cards Setup Wizard', 'woo-gift-cards-lite' ),
			'manage_options',
			self::PAGE,
			array( $this, 'render_wizard_page' )
		);
	}

	/**
	 * Render the wizard page.
	 *
	 * @return void
	 */
	public function render_wizard_page() {
		include WPS_WGC_DIRPATH . 'admin/partials/wps-wgm-setup-wizard.php';
	}

	/**
	 * Wizard steps: key => label. The key is used for the step's form fields (step key[field]).
	 *
	 * @return array
	 */
	public static function get_steps() {
		$steps = array(
			'enable'     => __( 'Enable', 'woo-gift-cards-lite' ),
			'rules'      => __( 'Rules', 'woo-gift-cards-lite' ),
			'delivery'   => __( 'Delivery', 'woo-gift-cards-lite' ),
			'experience' => __( 'Experience', 'woo-gift-cards-lite' ),
			'complete'   => __( 'Complete', 'woo-gift-cards-lite' ),
		);
		return apply_filters( 'wps_wgm_wizard_steps', $steps );
	}

	/**
	 * Enqueue wizard styles and script on the wizard page only.
	 *
	 * @param string $hook Current admin page hook.
	 * @return void
	 */
	public function enqueue_wizard_assets( $hook ) {
		if ( 'admin_page_' . self::PAGE !== $hook ) {
			return;
		}

		wp_enqueue_style( 'wps-wgm-setup-wizard', WPS_WGC_URL . 'admin/css/wps-wgm-setup-wizard.css', array(), $this->version );
		wp_enqueue_script( 'wps-wgm-setup-wizard', WPS_WGC_URL . 'admin/js/wps-wgm-setup-wizard.js', array( 'jquery' ), $this->version, true );
		wp_localize_script(
			'wps-wgm-setup-wizard',
			'wps_wgm_wizard_obj',
			array(
				'ajax_url'     => admin_url( 'admin-ajax.php' ),
				'action'       => self::AJAX_ACTION,
				'nonce'        => wp_create_nonce( self::NONCE ),
				'settings_url' => self::settings_url(),
				'i18n'         => array(
					'saving'           => __( 'Saving...', 'woo-gift-cards-lite' ),
					'success'          => __( 'Settings saved successfully!', 'woo-gift-cards-lite' ),
					'error'            => __( 'Failed to save settings. Please try again.', 'woo-gift-cards-lite' ),
					'validation_error' => __( 'Please check the highlighted fields.', 'woo-gift-cards-lite' ),
				),
			)
		);
	}

	/**
	 * AJAX: save every step, mark the wizard completed.
	 *
	 * @return void
	 */
	public function save_wizard_settings() {
		check_ajax_referer( self::NONCE, 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to perform this action.', 'woo-gift-cards-lite' ) ), 403 );
		}

		$wizard_data = isset( $_POST['wizard_data'] ) && is_array( $_POST['wizard_data'] ) ? map_deep( wp_unslash( $_POST['wizard_data'] ), 'sanitize_text_field' ) : array();
		if ( empty( $wizard_data ) ) {
			wp_send_json_error( array( 'message' => __( 'No data received. Please try again.', 'woo-gift-cards-lite' ) ) );
		}

		$result = $this->process_wizard_data( $wizard_data );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		update_option( self::OPTION_COMPLETED, true );
		delete_option( self::OPTION_SKIPPED );

		wp_send_json_success(
			array(
				'message'      => __( 'Settings saved successfully!', 'woo-gift-cards-lite' ),
				'redirect_url' => self::settings_url(),
			)
		);
	}

	/**
	 * Save the wizard data into the plugin's settings. Only the keys the wizard shows are
	 * changed; every other saved setting is kept.
	 *
	 * @param array $wizard_data Sanitized data, keyed by step.
	 * @return true|WP_Error
	 */
	public function process_wizard_data( $wizard_data ) {
		$general = get_option( 'wps_wgm_general_settings', array() );
		$general = is_array( $general ) ? $general : array();

		// Step: Enable.
		if ( isset( $wizard_data['enable'] ) && is_array( $wizard_data['enable'] ) ) {
			$general['wps_wgm_general_setting_enable'] = self::is_on( $wizard_data['enable'], 'plugin_enable' ) ? 'on' : '';
		}

		// Step: Gift card rules.
		if ( isset( $wizard_data['rules'] ) && is_array( $wizard_data['rules'] ) ) {
			$rules = $wizard_data['rules'];
			if ( isset( $rules['expiry'] ) ) {
				$general['wps_wgm_general_setting_giftcard_expiry'] = max( 0, (int) $rules['expiry'] );
			}
			if ( isset( $rules['prefix'] ) ) {
				$general['wps_wgm_general_setting_giftcard_prefix'] = substr( preg_replace( '/[^A-Za-z0-9_\-]/', '', (string) $rules['prefix'] ), 0, 10 );
			}
			if ( isset( $rules['length'] ) ) {
				$general['wps_wgm_general_setting_giftcard_coupon_length'] = min( 10, max( 5, (int) $rules['length'] ) );
			}
			if ( isset( $rules['usage'] ) ) {
				$general['wps_wgm_general_setting_giftcard_use'] = max( 0, (int) $rules['usage'] );
			}
			$general['wps_wgm_general_setting_giftcard_individual_use'] = self::is_on( $rules, 'individual_use' ) ? 'on' : '';
			$general['wps_wgm_general_setting_giftcard_freeshipping']   = self::is_on( $rules, 'free_shipping' ) ? 'on' : '';
		}

		// Step: Customer experience.
		if ( isset( $wizard_data['experience'] ) && is_array( $wizard_data['experience'] ) ) {
			$experience = $wizard_data['experience'];
			$general['wps_wgm_general_setting_enable_my_account_tab'] = self::is_on( $experience, 'my_account_tab' ) ? 'on' : '';
			$general['wps_wgm_general_setting_shop_page_enable']      = self::is_on( $experience, 'shop_page' ) ? 'on' : '';
			$general['wps_wgm_general_setting_tax_cal_enable']        = self::is_on( $experience, 'tax' ) ? 'on' : '';
		}

		update_option( 'wps_wgm_general_settings', $general );

		// Step: Delivery. Only a listed method is saved; otherwise the current setting is kept.
		if ( isset( $wizard_data['delivery']['method'] ) && array_key_exists( $wizard_data['delivery']['method'], self::get_delivery_methods() ) ) {
			$delivery = get_option( 'wps_wgm_delivery_settings', array() );
			$delivery = is_array( $delivery ) ? $delivery : array();

			$delivery['wps_wgm_send_giftcard'] = $wizard_data['delivery']['method'];
			update_option( 'wps_wgm_delivery_settings', $delivery );
		}

		do_action( 'wps_wgm_wizard_saved', $wizard_data );
		return true;
	}

	/**
	 * Initial state of an on/off setting in the wizard. A setting that is "on" shows on.
	 * Otherwise, the first time (wizard not completed yet) the recommended state is shown,
	 * because a new install saves these settings as empty; after that the saved state is shown.
	 *
	 * @param array  $settings    Saved settings array.
	 * @param string $key         Setting key.
	 * @param bool   $recommended Recommended state for a new store.
	 * @return bool
	 */
	public static function toggle_default( $settings, $key, $recommended ) {
		if ( isset( $settings[ $key ] ) && 'on' === $settings[ $key ] ) {
			return true;
		}
		return self::is_completed() ? false : (bool) $recommended;
	}

	/**
	 * Delivery methods offered in the wizard: value saved in wps_wgm_send_giftcard => display data.
	 *
	 * @return array
	 */
	public static function get_delivery_methods() {
		$methods = array(
			'Mail to recipient' => array(
				'icon'        => '📧',
				'label'       => __( 'Email to Recipient', 'woo-gift-cards-lite' ),
				'description' => __( 'The gift card is emailed to the recipient the buyer enters.', 'woo-gift-cards-lite' ),
			),
			'Downloadable'      => array(
				'icon'        => '📥',
				'label'       => __( 'Downloadable', 'woo-gift-cards-lite' ),
				'description' => __( 'The buyer downloads the gift card and gives it in person.', 'woo-gift-cards-lite' ),
			),
		);
		return apply_filters( 'wps_wgm_wizard_delivery_methods', $methods );
	}

	/**
	 * Whether a checkbox field in a step is on.
	 *
	 * @param array  $step  Step data.
	 * @param string $field Field name.
	 * @return bool
	 */
	public static function is_on( $step, $field ) {
		return isset( $step[ $field ] ) && '1' === (string) $step[ $field ];
	}

	/**
	 * Redirect to the wizard once after activation, if it was not completed.
	 *
	 * @return void
	 */
	public function maybe_redirect_to_wizard() {
		if ( ! get_transient( self::TRANSIENT_REDIRECT ) ) {
			return;
		}
		if ( wp_doing_ajax() || is_network_admin() || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		delete_transient( self::TRANSIENT_REDIRECT );

		// Activating several plugins at once: don't hijack the bulk action.
		if ( isset( $_GET['activate-multi'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}
		if ( self::is_completed() ) {
			return;
		}

		wp_safe_redirect( self::wizard_url() );
		exit;
	}

	/**
	 * "Skip Setup": mark the wizard completed and skipped, go to the settings page.
	 *
	 * @return void
	 */
	public function handle_skip_wizard() {
		if ( ! isset( $_GET['wps_wgm_skip_wizard'] ) || ! current_user_can( 'manage_options' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}
		check_admin_referer( 'wps_wgm_skip_wizard' );

		update_option( self::OPTION_COMPLETED, true );
		update_option( self::OPTION_SKIPPED, true );

		wp_safe_redirect( self::settings_url() );
		exit;
	}

	/**
	 * Skip link (with nonce).
	 *
	 * @return string
	 */
	public static function skip_url() {
		return wp_nonce_url( add_query_arg( 'wps_wgm_skip_wizard', '1', self::settings_url() ), 'wps_wgm_skip_wizard' );
	}
}
