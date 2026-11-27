<?php
/**
 * Admin settings screen for ForgeHub Smart Checkout Field Editor.
 *
 * @package ForgeHub_Checkout_Fields
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class WPFH_CF_Admin
 */
class WPFH_CF_Admin {

	/**
	 * Singleton instance.
	 *
	 * @var WPFH_CF_Admin|null
	 */
	private static $instance = null;

	/**
	 * Return singleton instance.
	 *
	 * @return WPFH_CF_Admin
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'admin_post_wpfh_cf_save_settings', array( $this, 'handle_save' ) );
		add_action( 'admin_post_wpfh_cf_reset_settings', array( $this, 'handle_reset' ) );
	}

	/**
	 * Register Settings submenu page.
	 *
	 * @return void
	 */
	public function register_menu() {
		add_options_page(
			__( 'Checkout Fields', 'forgehub-checkout-fields' ),
			__( 'Checkout Fields', 'forgehub-checkout-fields' ),
			'manage_options',
			'forgehub-checkout-fields',
			array( $this, 'render_page' )
		);
	}

	/**
	 * Enqueue admin CSS & JS with filemtime() cache busting.
	 *
	 * @param string $hook_suffix Current admin page hook.
	 * @return void
	 */
	public function enqueue_assets( $hook_suffix ) {
		if ( 'settings_page_forgehub-checkout-fields' !== $hook_suffix ) {
			return;
		}

		$css_path = WPFH_CF_PATH . 'assets/css/admin.css';
		$js_path  = WPFH_CF_PATH . 'assets/js/admin.js';

		if ( file_exists( $css_path ) ) {
			wp_enqueue_style(
				'wpfh-cf-admin',
				WPFH_CF_URL . 'assets/css/admin.css',
				array(),
				(string) filemtime( $css_path )
			);
		}

		if ( file_exists( $js_path ) ) {
			wp_enqueue_script(
				'wpfh-cf-admin',
				WPFH_CF_URL . 'assets/js/admin.js',
				array(),
				(string) filemtime( $js_path ),
				true
			);
		}
	}

	/**
	 * Handle saving standard field settings.
	 *
	 * @return void
	 */
	public function handle_save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to manage these settings.', 'forgehub-checkout-fields' ) );
		}

		check_admin_referer( 'wpfh_cf_save_settings', 'wpfh_cf_nonce' );

		$raw = isset( $_POST['wpfh_cf'] ) && is_array( $_POST['wpfh_cf'] )
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			? wp_unslash( $_POST['wpfh_cf'] )
			: array();

		$clean = WPFH_CF_Settings::sanitize_settings( $raw );
		update_option( WPFH_CF_Settings::OPTION_NAME, $clean, false );

		$nudge = WPFH_Checkout_Fields::get_instance()->get_review_nudge();
		if ( $nudge ) {
			$nudge->record_success();
		}

		$active_tab = isset( $_POST['wpfh_cf_tab'] ) ? sanitize_key( wp_unslash( $_POST['wpfh_cf_tab'] ) ) : 'billing';
		if ( ! in_array( $active_tab, array( 'billing', 'shipping', 'order', 'conditional' ), true ) ) {
			$active_tab = 'billing';
		}

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'    => 'forgehub-checkout-fields',
					'tab'     => $active_tab,
					'updated' => '1',
				),
				admin_url( 'options-general.php' )
			)
		);
		exit;
	}

	/**
	 * Handle resetting standard field settings to defaults.
	 *
	 * @return void
	 */
	public function handle_reset() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to reset these settings.', 'forgehub-checkout-fields' ) );
		}

		check_admin_referer( 'wpfh_cf_reset_settings', 'wpfh_cf_reset_nonce' );
		WPFH_CF_Settings::reset_defaults();

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'  => 'forgehub-checkout-fields',
					'reset' => '1',
				),
				admin_url( 'options-general.php' )
			)
		);
		exit;
	}

	/**
	 * Render admin settings page.
	 *
	 * @return void
	 */
	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$settings   = WPFH_CF_Settings::get_settings();
		$is_pro     = wpfh_cf_is_pro();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$active_tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'billing';
		$valid_tabs = $is_pro ? array( 'billing', 'shipping', 'order', 'conditional' ) : array( 'billing', 'shipping', 'order' );
		if ( ! in_array( $active_tab, $valid_tabs, true ) ) {
			$active_tab = 'billing';
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$saved_notice = isset( $_GET['updated'] ) && '1' === sanitize_text_field( wp_unslash( $_GET['updated'] ) );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$reset_notice = isset( $_GET['reset'] ) && '1' === sanitize_text_field( wp_unslash( $_GET['reset'] ) );

		$section_labels = array(
			'billing'  => __( 'Billing Fields', 'forgehub-checkout-fields' ),
			'shipping' => __( 'Shipping Fields', 'forgehub-checkout-fields' ),
			'order'    => __( 'Order Fields', 'forgehub-checkout-fields' ),
		);
		?>
		<div class="wrap wpfh-cf-wrap">
			<div class="wpfh-cf-header">
				<div>
					<h1><?php esc_html_e( 'ForgeHub Smart Checkout Field Editor', 'forgehub-checkout-fields' ); ?></h1>
					<p class="wpfh-cf-subtitle">
						<?php esc_html_e( 'Customize WooCommerce billing, shipping, and order checkout fields: rename labels, toggle required status, hide unused fields, and change display order. 100% HPOS compatible.', 'forgehub-checkout-fields' ); ?>
					</p>
				</div>
				<div class="wpfh-cf-badges">
					<span class="wpfh-cf-badge wpfh-cf-badge-hpos"><?php esc_html_e( 'HPOS Ready', 'forgehub-checkout-fields' ); ?></span>
					<?php if ( $is_pro ) : ?>
						<span class="wpfh-cf-badge wpfh-cf-badge-pro"><?php esc_html_e( 'Pro Active', 'forgehub-checkout-fields' ); ?></span>
					<?php endif; ?>
				</div>
			</div>

			<?php if ( ! class_exists( 'WooCommerce' ) ) : ?>
				<div class="notice notice-warning">
					<p><?php esc_html_e( 'WooCommerce is not currently active. Your field configuration will be saved and applied automatically once WooCommerce is activated.', 'forgehub-checkout-fields' ); ?></p>
				</div>
			<?php endif; ?>

			<?php if ( $saved_notice ) : ?>
				<div class="notice notice-success is-dismissible">
					<p><?php esc_html_e( 'Checkout field settings saved.', 'forgehub-checkout-fields' ); ?></p>
				</div>
			<?php endif; ?>

			<?php if ( $reset_notice ) : ?>
				<div class="notice notice-info is-dismissible">
					<p><?php esc_html_e( 'Standard checkout fields restored to WooCommerce defaults.', 'forgehub-checkout-fields' ); ?></p>
				</div>
			<?php endif; ?>

			<nav class="nav-tab-wrapper wpfh-cf-tabs" aria-label="<?php esc_attr_e( 'Checkout field sections', 'forgehub-checkout-fields' ); ?>">
				<?php foreach ( $section_labels as $tab_key => $tab_label ) : ?>
					<a
						href="<?php echo esc_url( add_query_arg( array( 'page' => 'forgehub-checkout-fields', 'tab' => $tab_key ), admin_url( 'options-general.php' ) ) ); ?>"
						class="nav-tab <?php echo ( $active_tab === $tab_key ) ? 'nav-tab-active' : ''; ?>"
						data-wpfh-tab="<?php echo esc_attr( $tab_key ); ?>"
					>
						<?php echo esc_html( $tab_label ); ?>
					</a>
				<?php endforeach; ?>
				<?php if ( $is_pro ) : ?>
					<a
						href="<?php echo esc_url( add_query_arg( array( 'page' => 'forgehub-checkout-fields', 'tab' => 'conditional' ), admin_url( 'options-general.php' ) ) ); ?>"
						class="nav-tab <?php echo ( 'conditional' === $active_tab ) ? 'nav-tab-active' : ''; ?>"
						data-wpfh-tab="conditional"
					>
						<?php esc_html_e( 'Conditional Custom Fields (Pro)', 'forgehub-checkout-fields' ); ?>
					</a>
				<?php endif; ?>
			</nav>

			<?php if ( 'conditional' === $active_tab && $is_pro ) : ?>
				<?php do_action( 'wpfh_cf_render_pro_tab' ); ?>
			<?php else : ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="wpfh-cf-form">
					<input type="hidden" name="action" value="wpfh_cf_save_settings" />
					<input type="hidden" name="wpfh_cf_tab" id="wpfh-cf-active-tab-input" value="<?php echo esc_attr( $active_tab ); ?>" />
					<?php wp_nonce_field( 'wpfh_cf_save_settings', 'wpfh_cf_nonce' ); ?>

					<div class="wpfh-cf-card wpfh-cf-master-toggle">
						<label class="wpfh-cf-checkbox-label" for="wpfh-cf-active">
							<input
								type="checkbox"
								id="wpfh-cf-active"
								name="wpfh_cf[active]"
								value="1"
								<?php checked( ! empty( $settings['active'] ) ); ?>
							/>
							<strong><?php esc_html_e( 'Enable custom checkout field rules on WooCommerce Checkout', 'forgehub-checkout-fields' ); ?></strong>
						</label>
					</div>

					<?php foreach ( $section_labels as $section_key => $section_label ) : ?>
						<?php $section_fields = isset( $settings['sections'][ $section_key ] ) ? $settings['sections'][ $section_key ] : array(); ?>
						<div
							class="wpfh-cf-section-panel <?php echo ( $active_tab === $section_key ) ? 'is-active' : ''; ?>"
							data-wpfh-panel="<?php echo esc_attr( $section_key ); ?>"
						>
							<div class="wpfh-cf-card">
								<h2><?php echo esc_html( $section_label ); ?></h2>
								<table class="widefat striped wpfh-cf-table">
									<thead>
										<tr>
											<th scope="col"><?php esc_html_e( 'Field Key', 'forgehub-checkout-fields' ); ?></th>
											<th scope="col"><?php esc_html_e( 'Label', 'forgehub-checkout-fields' ); ?></th>
											<th scope="col"><?php esc_html_e( 'Placeholder', 'forgehub-checkout-fields' ); ?></th>
											<th scope="col" class="wpfh-cf-col-center"><?php esc_html_e( 'Visible', 'forgehub-checkout-fields' ); ?></th>
											<th scope="col" class="wpfh-cf-col-center"><?php esc_html_e( 'Required', 'forgehub-checkout-fields' ); ?></th>
											<th scope="col" class="wpfh-cf-col-priority"><?php esc_html_e( 'Priority', 'forgehub-checkout-fields' ); ?></th>
											<th scope="col" class="wpfh-cf-col-order"><?php esc_html_e( 'Order', 'forgehub-checkout-fields' ); ?></th>
										</tr>
									</thead>
									<tbody class="wpfh-cf-sortable-body">
										<?php foreach ( $section_fields as $field_key => $field ) : ?>
											<tr class="wpfh-cf-row" data-field-key="<?php echo esc_attr( $field_key ); ?>">
												<td>
													<code class="wpfh-cf-key"><?php echo esc_html( $field_key ); ?></code>
												</td>
												<td>
													<input
														type="text"
														class="regular-text wpfh-cf-input"
														name="wpfh_cf[sections][<?php echo esc_attr( $section_key ); ?>][<?php echo esc_attr( $field_key ); ?>][label]"
														value="<?php echo esc_attr( $field['label'] ); ?>"
														aria-label="<?php echo esc_attr( sprintf( /* translators: %s: WooCommerce field key */ __( 'Label for %s', 'forgehub-checkout-fields' ), $field_key ) ); ?>"
													/>
												</td>
												<td>
													<input
														type="text"
														class="regular-text wpfh-cf-input"
														name="wpfh_cf[sections][<?php echo esc_attr( $section_key ); ?>][<?php echo esc_attr( $field_key ); ?>][placeholder]"
														value="<?php echo esc_attr( $field['placeholder'] ); ?>"
														aria-label="<?php echo esc_attr( sprintf( /* translators: %s: WooCommerce field key */ __( 'Placeholder for %s', 'forgehub-checkout-fields' ), $field_key ) ); ?>"
													/>
												</td>
												<td class="wpfh-cf-col-center">
													<input
														type="checkbox"
														name="wpfh_cf[sections][<?php echo esc_attr( $section_key ); ?>][<?php echo esc_attr( $field_key ); ?>][enabled]"
														value="1"
														<?php checked( ! empty( $field['enabled'] ) ); ?>
														aria-label="<?php echo esc_attr( sprintf( /* translators: %s: WooCommerce field key */ __( 'Show %s', 'forgehub-checkout-fields' ), $field_key ) ); ?>"
													/>
												</td>
												<td class="wpfh-cf-col-center">
													<input
														type="checkbox"
														name="wpfh_cf[sections][<?php echo esc_attr( $section_key ); ?>][<?php echo esc_attr( $field_key ); ?>][required]"
														value="1"
														<?php checked( ! empty( $field['required'] ) ); ?>
														aria-label="<?php echo esc_attr( sprintf( /* translators: %s: WooCommerce field key */ __( 'Require %s', 'forgehub-checkout-fields' ), $field_key ) ); ?>"
													/>
												</td>
												<td class="wpfh-cf-col-priority">
													<input
														type="number"
														min="1"
														max="999"
														step="1"
														class="small-text wpfh-cf-priority-input"
														name="wpfh_cf[sections][<?php echo esc_attr( $section_key ); ?>][<?php echo esc_attr( $field_key ); ?>][priority]"
														value="<?php echo esc_attr( (string) (int) $field['priority'] ); ?>"
														aria-label="<?php echo esc_attr( sprintf( /* translators: %s: WooCommerce field key */ __( 'Priority for %s', 'forgehub-checkout-fields' ), $field_key ) ); ?>"
													/>
												</td>
												<td class="wpfh-cf-col-order">
													<button type="button" class="button button-small wpfh-cf-move-up" title="<?php esc_attr_e( 'Move up', 'forgehub-checkout-fields' ); ?>">&uarr;</button>
													<button type="button" class="button button-small wpfh-cf-move-down" title="<?php esc_attr_e( 'Move down', 'forgehub-checkout-fields' ); ?>">&darr;</button>
												</td>
											</tr>
										<?php endforeach; ?>
									</tbody>
								</table>
							</div>
						</div>
					<?php endforeach; ?>

					<div class="wpfh-cf-actions">
						<button type="submit" class="button button-primary button-large" id="wpfh-cf-save-btn">
							<?php esc_html_e( 'Save Checkout Fields', 'forgehub-checkout-fields' ); ?>
						</button>
					</div>
				</form>

				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="wpfh-cf-reset-form">
					<input type="hidden" name="action" value="wpfh_cf_reset_settings" />
					<?php wp_nonce_field( 'wpfh_cf_reset_settings', 'wpfh_cf_reset_nonce' ); ?>
					<button type="submit" class="button button-secondary" id="wpfh-cf-reset-btn">
						<?php esc_html_e( 'Reset All Standard Fields to Defaults', 'forgehub-checkout-fields' ); ?>
					</button>
				</form>
			<?php endif; ?>

			<div class="wpfh-cf-footer">
				<span>
					<?php
					echo esc_html(
						sprintf(
							/* translators: %s: plugin version */
							__( 'ForgeHub Smart Checkout Field Editor v%s', 'forgehub-checkout-fields' ),
							WPFH_CF_VERSION
						)
					);
					?>
				</span>
				<?php if ( ! $is_pro ) : ?>
					<span> &middot; </span>
					<a href="<?php echo esc_url( wpfh_cf_get_upgrade_url() ); ?>" target="_blank" rel="noopener noreferrer">
						<?php esc_html_e( 'Priority Support & Pro (Conditional Logic + Order & Invoice Meta)', 'forgehub-checkout-fields' ); ?>
					</a>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}
}
