<?php
/**
 * Basic Setup Wizard page.
 *
 * Each step's fields live in admin/partials/setup-wizard/step-{key}.php and are named
 * "{key}[field]". The last step ("complete") shows a summary below the navigation.
 *
 * @package    woo-gift-cards-lite
 * @subpackage woo-gift-cards-lite/admin/partials
 * @since      3.3.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

$wps_wgm_sw_general = get_option( 'wps_wgm_general_settings', array() );
$wps_wgm_sw_general = is_array( $wps_wgm_sw_general ) ? $wps_wgm_sw_general : array();
$wps_wgm_sw_steps   = Wps_Wgm_Setup_Wizard::get_steps();
$wps_wgm_sw_count   = count( $wps_wgm_sw_steps ) - 1; // Steps before "Complete".
?>
<div class="wrap wps-wgm-sw-setup-wizard-wrap">
	<div class="wps-wgm-sw-wizard-header">
		<div class="wps-wgm-sw-wizard-logo">
			<h1><?php esc_html_e( 'Welcome to Ultimate Gift Cards for WooCommerce!', 'woo-gift-cards-lite' ); ?></h1>
			<p>
				<?php
				/* translators: %d: number of setup steps. */
				echo esc_html( sprintf( _n( "Let's set up gift cards for your store in just %d quick step.", "Let's set up gift cards for your store in just %d quick steps.", $wps_wgm_sw_count, 'woo-gift-cards-lite' ), $wps_wgm_sw_count ) );
				?>
			</p>
		</div>
		<a href="<?php echo esc_url( Wps_Wgm_Setup_Wizard::skip_url() ); ?>" class="wps-wgm-sw-skip-wizard" data-confirm="<?php esc_attr_e( 'Skip the setup wizard? Nothing will be changed. You can run it later from Gift Cards → Settings (Run Setup Wizard).', 'woo-gift-cards-lite' ); ?>">
			<?php esc_html_e( 'Skip Setup', 'woo-gift-cards-lite' ); ?>
		</a>
	</div>

	<!-- Progress -->
	<nav class="wps-wgm-sw-wizard-progress" aria-label="<?php esc_attr_e( 'Setup steps', 'woo-gift-cards-lite' ); ?>">
		<div class="wps-wgm-sw-progress-bar" aria-hidden="true">
			<div class="wps-wgm-sw-progress-fill" style="width: 0%"></div>
		</div>
		<p class="wps-wgm-sw-progress-compact"></p>
		<ol class="wps-wgm-sw-progress-steps">
			<?php
			$wps_wgm_sw_index = 0;
			foreach ( $wps_wgm_sw_steps as $wps_wgm_sw_key => $wps_wgm_sw_label ) :
				$wps_wgm_sw_is_last = 'complete' === $wps_wgm_sw_key;
				?>
				<li>
					<button type="button" class="wps-wgm-sw-progress-step" data-step="<?php echo esc_attr( $wps_wgm_sw_index ); ?>" data-label="<?php echo esc_attr( $wps_wgm_sw_label ); ?>" <?php disabled( 0 !== $wps_wgm_sw_index ); ?>>
						<span class="wps-wgm-sw-step-number" aria-hidden="true">
							<?php if ( $wps_wgm_sw_is_last ) : ?>
								<span class="dashicons dashicons-flag"></span>
							<?php else : ?>
								<?php echo esc_html( $wps_wgm_sw_index + 1 ); ?>
							<?php endif; ?>
						</span>
						<span class="wps-wgm-sw-step-name"><?php echo esc_html( $wps_wgm_sw_label ); ?></span>
					</button>
				</li>
				<?php
				++$wps_wgm_sw_index;
			endforeach;
			?>
		</ol>
	</nav>

	<!-- Messages (announced to screen readers) -->
	<div class="wps-wgm-sw-message" role="alert" aria-live="assertive" hidden></div>

	<!-- Wizard Content -->
	<div class="wps-wgm-sw-wizard-content">
		<form id="wps-wgm-sw-wizard-form" method="post" novalidate>
			<?php
			$wps_wgm_sw_index = 0;
			foreach ( $wps_wgm_sw_steps as $wps_wgm_sw_key => $wps_wgm_sw_label ) :
				$wps_wgm_sw_file = WPS_WGC_DIRPATH . 'admin/partials/setup-wizard/step-' . sanitize_key( $wps_wgm_sw_key ) . '.php';
				?>
				<div class="wps-wgm-sw-wizard-step<?php echo 0 === $wps_wgm_sw_index ? ' wps-wgm-sw-wizard-step-active' : ''; ?>" data-step="<?php echo esc_attr( $wps_wgm_sw_index ); ?>" data-step-key="<?php echo esc_attr( $wps_wgm_sw_key ); ?>">
					<?php
					if ( file_exists( $wps_wgm_sw_file ) ) {
						include $wps_wgm_sw_file;
					}
					do_action( 'wps_wgm_wizard_step_' . $wps_wgm_sw_key, $wps_wgm_sw_general );
					?>
				</div>
				<?php
				++$wps_wgm_sw_index;
			endforeach;
			?>

			<!-- Wizard Navigation (below every step, the summary included) -->
			<div class="wps-wgm-sw-wizard-navigation">
				<button type="button" class="wps-wgm-sw-btn wps-wgm-sw-btn-secondary wps-wgm-sw-btn-prev" style="display: none;">
					<?php esc_html_e( 'Previous', 'woo-gift-cards-lite' ); ?>
				</button>
				<button type="button" class="wps-wgm-sw-btn wps-wgm-sw-btn-primary wps-wgm-sw-btn-next">
					<?php esc_html_e( 'Next Step', 'woo-gift-cards-lite' ); ?>
				</button>
				<button type="submit" class="wps-wgm-sw-btn wps-wgm-sw-btn-success wps-wgm-sw-btn-finish" style="display: none;">
					<?php esc_html_e( 'Complete Setup', 'woo-gift-cards-lite' ); ?>
				</button>
			</div>
		</form>
	</div>
</div>
