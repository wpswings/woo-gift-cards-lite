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
		add_action( 'admin_head', array( $this, 'hide_wizard_menu_item' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_wizard_assets' ) );
		add_action( 'wp_ajax_' . self::AJAX_ACTION, array( $this, 'save_wizard_settings' ) );
		add_action( 'admin_init', array( $this, 'redirect_old_wizard_url' ), 1 );
		add_action( 'admin_init', array( $this, 'maybe_redirect_to_wizard' ) );
		add_action( 'admin_init', array( $this, 'handle_skip_wizard' ) );
		add_action( 'admin_init', array( $this, 'handle_dismiss_wizard_notice' ) );
		add_action( 'admin_notices', array( $this, 'show_completed_notice' ) );
		add_action( 'admin_notices', array( $this, 'show_setup_notice' ) );
		add_filter( 'wps_helper_valid_frontend_screens', array( $this, 'hold_back_signup_popup' ), 99 );
	}

	/** Option: the "finish setting up" notice was dismissed. */
	const OPTION_NOTICE_DISMISSED = 'wps_wgm_wizard_notice_dismissed';

	/** Parent menu the wizard page is registered under (hidden from the menu). */
	const PARENT = 'edit.php?post_type=giftcard';

	/** Screen id / page hook of the wizard page. */
	const SCREEN = 'giftcard_page_wps-wgm-setup-wizard';

	/**
	 * Whether the "setup complete" notice was shown in this request.
	 *
	 * @var bool
	 */
	private static $completed_notice_shown = false;

	/**
	 * Wizard page URL.
	 *
	 * @return string
	 */
	public static function wizard_url() {
		return admin_url( self::PARENT . '&page=' . self::PAGE );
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

		$has_card = self::has_gift_card_product() || (bool) $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			"SELECT 1 FROM {$wpdb->postmeta} WHERE meta_key = 'wps_wgm_giftcard_coupon' LIMIT 1"
		);

		return (bool) apply_filters( 'wps_wgm_wizard_is_existing_store', $has_card );
	}

	/**
	 * Whether the store has at least one gift card product (any status except trash).
	 *
	 * @return bool
	 */
	public static function has_gift_card_product() {
		global $wpdb;

		return (bool) $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			"SELECT 1 FROM {$wpdb->term_relationships} tr
			INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id AND tt.taxonomy = 'product_type'
			INNER JOIN {$wpdb->terms} t ON t.term_id = tt.term_id AND t.slug = 'wgm_gift_card'
			INNER JOIN {$wpdb->posts} p ON p.ID = tr.object_id AND p.post_type = 'product' AND p.post_status <> 'trash'
			LIMIT 1"
		);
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
		// Registered under Gift Cards (so the page has a title and the menu is highlighted),
		// then removed from the visible submenu in hide_wizard_menu_item().
		add_submenu_page(
			self::PARENT,
			__( 'Gift Cards Setup Wizard', 'woo-gift-cards-lite' ),
			__( 'Gift Cards Setup Wizard', 'woo-gift-cards-lite' ),
			'manage_options',
			self::PAGE,
			array( $this, 'render_wizard_page' )
		);
	}

	/**
	 * Hide the wizard from the Gift Cards submenu. Runs on admin_head: after the page title
	 * has been worked out and before the menu is printed.
	 *
	 * @return void
	 */
	public function hide_wizard_menu_item() {
		remove_submenu_page( self::PARENT, self::PAGE );
	}

	/**
	 * Old wizard links (admin.php?page=wps-wgm-setup-wizard) go to the current URL.
	 *
	 * @return void
	 */
	public function redirect_old_wizard_url() {
		global $pagenow;
		if ( 'admin.php' === $pagenow && isset( $_GET['page'] ) && self::PAGE === $_GET['page'] && ! wp_doing_ajax() ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			wp_safe_redirect( self::wizard_url() );
			exit;
		}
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
			'product'    => __( 'Gift Card', 'woo-gift-cards-lite' ),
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
		if ( self::SCREEN !== $hook ) {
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
					'validation_error' => __( 'Please fix the highlighted fields.', 'woo-gift-cards-lite' ),
					'required'         => __( 'This field is required.', 'woo-gift-cards-lite' ),
					/* translators: 1: minimum, 2: maximum. */
					'range'            => __( 'Enter a number from %1$s to %2$s.', 'woo-gift-cards-lite' ),
					/* translators: %s: minimum. */
					'min'              => __( 'Enter %s or more.', 'woo-gift-cards-lite' ),
					'whole_number'     => __( 'Enter a whole number.', 'woo-gift-cards-lite' ),
					'number'           => __( 'Enter a valid number.', 'woo-gift-cards-lite' ),
					'invalid'          => __( 'Please check this value.', 'woo-gift-cards-lite' ),
					/* translators: 1: current step number, 2: number of steps, 3: step name. */
					'step_of'          => __( 'Step %1$s of %2$s: %3$s', 'woo-gift-cards-lite' ),
					'review'           => __( 'Review and save', 'woo-gift-cards-lite' ),
					/* translators: %s: amount. */
					'pricing_fixed'    => __( 'Fixed price: %s', 'woo-gift-cards-lite' ),
					/* translators: %s: list of amounts. */
					'pricing_selected' => __( 'Amounts: %s', 'woo-gift-cards-lite' ),
					/* translators: 1: from amount, 2: to amount. */
					'pricing_range'    => __( 'Any amount from %1$s to %2$s', 'woo-gift-cards-lite' ),
				),
				'currency'     => html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' ),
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

		// Show "setup complete" (and the new product) once on the settings page.
		set_transient( 'wps_wgm_wizard_notice_' . get_current_user_id(), array( 'product_id' => self::$created_product_id ), 10 * MINUTE_IN_SECONDS );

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
		// Step: First gift card product. Done first: if its details are invalid, nothing is saved.
		self::$created_product_id = 0;
		if ( isset( $wizard_data['product'] ) && is_array( $wizard_data['product'] ) && self::is_on( $wizard_data['product'], 'create' ) ) {
			$product_id = $this->create_gift_card_product( $wizard_data['product'] );
			if ( is_wp_error( $product_id ) ) {
				return $product_id;
			}
			self::$created_product_id = $product_id;
		}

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
				// Saved as text, like the settings page does ("0" = never expires).
				$general['wps_wgm_general_setting_giftcard_expiry'] = (string) max( 0, (int) $rules['expiry'] );
			}
			if ( isset( $rules['prefix'] ) ) {
				// Same rules as the settings page (sanitized text, no other limits).
				$general['wps_wgm_general_setting_giftcard_prefix'] = trim( (string) $rules['prefix'] );
			}
			if ( isset( $rules['length'] ) ) {
				$general['wps_wgm_general_setting_giftcard_coupon_length'] = (string) min( 10, max( 5, (int) $rules['length'] ) );
			}
			if ( isset( $rules['usage'] ) ) {
				$general['wps_wgm_general_setting_giftcard_use'] = (string) max( 0, (int) $rules['usage'] );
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
	 * Product created by the last save (0 when none).
	 *
	 * @var int
	 */
	private static $created_product_id = 0;

	/**
	 * Create a gift card product the same way the product editor saves one.
	 *
	 * @param array $data Sanitized product step data.
	 * @return int|WP_Error Product id.
	 */
	public function create_gift_card_product( $data ) {
		$name    = isset( $data['name'] ) ? trim( wp_strip_all_tags( $data['name'] ) ) : '';
		$name    = '' !== $name ? substr( $name, 0, 200 ) : __( 'Gift Card', 'woo-gift-cards-lite' );
		$type    = isset( $data['pricing'] ) ? $data['pricing'] : 'wps_wgm_default_price';
		$pricing = array();

		switch ( $type ) {
			case 'wps_wgm_selected_price':
				$prices = array();
				foreach ( explode( '|', isset( $data['prices'] ) ? (string) $data['prices'] : '' ) as $price ) {
					$price = (float) wc_format_decimal( trim( $price ) );
					if ( $price > 0 ) {
						$prices[] = wc_format_decimal( $price, wc_get_price_decimals() );
					}
				}
				$prices = array_values( array_unique( $prices ) );
				if ( empty( $prices ) ) {
					return new WP_Error( 'wps_wgm_wizard_price', __( 'Please enter at least one gift card amount greater than 0.', 'woo-gift-cards-lite' ) );
				}
				$default          = $prices[0];
				$pricing['price'] = implode( '|', $prices );
				break;

			case 'wps_wgm_range_price':
				$from = (float) wc_format_decimal( isset( $data['from'] ) ? $data['from'] : 0 );
				$to   = (float) wc_format_decimal( isset( $data['to'] ) ? $data['to'] : 0 );
				if ( $from <= 0 || $to <= 0 ) {
					return new WP_Error( 'wps_wgm_wizard_price', __( 'Please enter a gift card amount range greater than 0.', 'woo-gift-cards-lite' ) );
				}
				if ( $from > $to ) {
					list( $from, $to ) = array( $to, $from );
				}
				$default         = wc_format_decimal( $from, wc_get_price_decimals() );
				$pricing['from'] = $default;
				$pricing['to']   = wc_format_decimal( $to, wc_get_price_decimals() );
				break;

			default:
				$type  = 'wps_wgm_default_price';
				$price = (float) wc_format_decimal( isset( $data['price'] ) ? $data['price'] : 0 );
				if ( $price <= 0 ) {
					return new WP_Error( 'wps_wgm_wizard_price', __( 'Please enter a gift card amount greater than 0.', 'woo-gift-cards-lite' ) );
				}
				$default = wc_format_decimal( $price, wc_get_price_decimals() );
		}

		$product = new WC_Product_Simple();
		$product->set_name( $name );
		$product->set_status( self::is_on( $data, 'publish' ) ? 'publish' : 'draft' );
		$product->set_regular_price( $default );
		$product->set_price( $default );
		$product->set_virtual( true );
		$product_id = $product->save();
		if ( ! $product_id ) {
			return new WP_Error( 'wps_wgm_wizard_product', __( 'The gift card product could not be created. Please try again.', 'woo-gift-cards-lite' ) );
		}

		// Same as saving a gift card product in the product editor.
		wp_set_object_terms( $product_id, 'wgm_gift_card', 'product_type' );
		WC_Cache_Helper::invalidate_cache_group( 'product_' . $product_id );

		$general = get_option( 'wps_wgm_general_settings', array() );
		if ( is_array( $general ) && isset( $general['wps_wgm_general_setting_categ_enable'] ) && 'on' === $general['wps_wgm_general_setting_categ_enable'] ) {
			$term = term_exists( 'wps_wgm_giftcard', 'product_cat' );
			if ( ! $term ) {
				$term = wp_insert_term( __( 'Gift Card', 'woo-gift-cards-lite' ), 'product_cat', array( 'slug' => 'wps_wgm_giftcard' ) );
			}
			if ( ! is_wp_error( $term ) ) {
				wp_set_post_terms( $product_id, array( (int) $term['term_id'] ), 'product_cat', true );
			}
		}

		$template = self::get_default_template_id();

		$pricing = array_merge(
			array(
				'default_price' => $default,
				'type'          => $type,
			),
			$template ? array(
				'template'       => array( $template ),
				'by_default_tem' => array( $template ),
			) : array(),
			$pricing
		);
		$pricing = apply_filters( 'wps_wgm_product_pricing', $pricing );
		update_post_meta( $product_id, 'wps_wgm_pricing', $pricing );

		wc_delete_product_transients( $product_id );
		do_action( 'wps_wgm_wizard_product_created', $product_id, $data );

		return (int) $product_id;
	}

	/**
	 * Default email template for a new gift card product: the same choice the product editor
	 * makes when no template is picked (newest template; Pro-only templates skipped without Pro).
	 *
	 * @return int Template id, 0 when there is none.
	 */
	public static function get_default_template_id() {
		$args = array(
			'post_type'      => 'giftcard',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'fields'         => 'ids',
		);
		// Polylang: always pick from the default language, not from the language being viewed in the admin.
		if ( function_exists( 'pll_default_language' ) && pll_default_language() ) {
			$args['lang'] = pll_default_language();
		}
		$templates = get_posts( $args );
		if ( empty( $templates ) && isset( $args['lang'] ) ) {
			$args['lang'] = '';
			$templates    = get_posts( $args );
		}
		$pro_templates = get_option( 'wps_uwgc_templateid', array() );
		if ( ! wps_uwgc_pro_active() && is_array( $pro_templates ) && ! empty( $pro_templates ) ) {
			$templates = array_values( array_diff( $templates, array_map( 'intval', $pro_templates ) ) );
		}
		return ! empty( $templates ) ? (int) $templates[0] : 0;
	}

	/**
	 * After the wizard is completed: a one-time notice on the gift card settings page,
	 * with links to the product it created.
	 *
	 * @return void
	 */
	public function show_completed_notice() {
		$key    = 'wps_wgm_wizard_notice_' . get_current_user_id();
		$notice = get_transient( $key );
		if ( false === $notice || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		delete_transient( $key );
		self::$completed_notice_shown = true;

		$product_id = isset( $notice['product_id'] ) ? absint( $notice['product_id'] ) : 0;
		$product    = $product_id ? wc_get_product( $product_id ) : false;
		?>
		<div class="notice notice-success is-dismissible wps-wgm-sw-completed-notice">
			<p>
				<strong><?php esc_html_e( 'Gift card setup is complete.', 'woo-gift-cards-lite' ); ?></strong>
				<?php if ( $product ) : ?>
					<?php
					/* translators: %s: product name. */
					echo esc_html( sprintf( __( 'Your gift card product "%s" has been created.', 'woo-gift-cards-lite' ), $product->get_name() ) );
					?>
					<a href="<?php echo esc_url( get_edit_post_link( $product_id ) ); ?>"><?php esc_html_e( 'Edit product', 'woo-gift-cards-lite' ); ?></a>
					<?php if ( 'publish' === $product->get_status() ) : ?>
						| <a href="<?php echo esc_url( get_permalink( $product_id ) ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'View in shop', 'woo-gift-cards-lite' ); ?></a>
					<?php endif; ?>
				<?php else : ?>
					<?php esc_html_e( 'You can change every option here at any time.', 'woo-gift-cards-lite' ); ?>
				<?php endif; ?>
			</p>
		</div>
		<?php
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
		return ( self::is_completed() || self::is_existing_store() ) ? false : (bool) $recommended;
	}

	/**
	 * Delivery methods offered in the wizard: value saved in wps_wgm_send_giftcard => display data.
	 *
	 * @return array
	 */
	public static function get_delivery_methods() {
		$methods = array(
			'Mail to recipient' => array(
				'icon'        => 'dashicons-email-alt',
				'label'       => __( 'Email to Recipient', 'woo-gift-cards-lite' ),
				'description' => __( 'The gift card is emailed to the recipient the buyer enters.', 'woo-gift-cards-lite' ),
			),
			'Downloadable'      => array(
				'icon'        => 'dashicons-download',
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
	 * Don't show the WP Swings sign-up popup on top of the "setup complete" notice,
	 * nor on the wizard page itself.
	 *
	 * @param array $screens Screen ids the popup may show on.
	 * @return array
	 */
	public function hold_back_signup_popup( $screens ) {
		if ( ! is_array( $screens ) ) {
			return $screens;
		}
		$pending = self::$completed_notice_shown || false !== get_transient( 'wps_wgm_wizard_notice_' . get_current_user_id() );
		$remove  = $pending ? array( 'giftcard_page_wps-wgc-setting-lite', self::SCREEN ) : array( self::SCREEN );
		return array_values( array_diff( $screens, $remove ) );
	}

	/**
	 * Whether the "finish setting up" notice should be shown: a new store that has not
	 * completed, skipped or dismissed the wizard (for example after a bulk activation).
	 *
	 * @return bool
	 */
	public static function needs_setup_notice() {
		return ! self::is_completed() && ! get_option( self::OPTION_NOTICE_DISMISSED ) && ! self::is_existing_store();
	}

	/**
	 * "Finish setting up gift cards" notice on the dashboard, plugins and Gift Cards screens.
	 *
	 * @return void
	 */
	public function show_setup_notice() {
		if ( ! current_user_can( 'manage_options' ) || ! self::needs_setup_notice() ) {
			return;
		}
		$screen = get_current_screen();
		$id     = $screen ? $screen->id : '';
		if ( self::SCREEN === $id || ! ( in_array( $id, array( 'dashboard', 'plugins' ), true ) || ( $screen && 'giftcard' === $screen->post_type ) ) ) {
			return;
		}
		$dismiss = wp_nonce_url( add_query_arg( 'wps_wgm_dismiss_wizard_notice', '1' ), 'wps_wgm_dismiss_wizard_notice' );
		?>
		<div class="notice notice-info wps-wgm-sw-setup-notice">
			<p>
				<strong><?php esc_html_e( 'Ultimate Gift Cards for WooCommerce is not set up yet.', 'woo-gift-cards-lite' ); ?></strong>
				<?php esc_html_e( 'The setup wizard takes about two minutes and can create your first gift card product.', 'woo-gift-cards-lite' ); ?>
			</p>
			<p>
				<a class="button button-primary" href="<?php echo esc_url( self::wizard_url() ); ?>"><?php esc_html_e( 'Run the setup wizard', 'woo-gift-cards-lite' ); ?></a>
				<a class="button-link" href="<?php echo esc_url( $dismiss ); ?>" style="margin-left:8px;"><?php esc_html_e( 'Dismiss', 'woo-gift-cards-lite' ); ?></a>
			</p>
		</div>
		<?php
	}

	/**
	 * Dismiss the "finish setting up" notice. The wizard stays reachable from the settings page.
	 *
	 * @return void
	 */
	public function handle_dismiss_wizard_notice() {
		if ( ! isset( $_GET['wps_wgm_dismiss_wizard_notice'] ) || ! current_user_can( 'manage_options' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}
		check_admin_referer( 'wps_wgm_dismiss_wizard_notice' );
		update_option( self::OPTION_NOTICE_DISMISSED, true );
		wp_safe_redirect( remove_query_arg( array( 'wps_wgm_dismiss_wizard_notice', '_wpnonce' ) ) );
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
