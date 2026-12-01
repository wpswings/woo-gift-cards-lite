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
			'enable'   => __( 'Enable', 'woo-gift-cards-lite' ),
			'complete' => __( 'Complete', 'woo-gift-cards-lite' ),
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
					'validation_error' => __( 'Please fill all required fields.', 'woo-gift-cards-lite' ),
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

		update_option( 'wps_wgm_general_settings', $general );

		do_action( 'wps_wgm_wizard_saved', $wizard_data );
		return true;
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
