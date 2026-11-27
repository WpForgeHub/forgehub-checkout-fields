<?php
/**
 * Pro module: Conditional Logic custom checkout fields + Order Admin & Email display (HPOS compatible).
 *
 * @package ForgeHub_Checkout_Fields
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class WPFH_CF_Pro
 */
class WPFH_CF_Pro {

	/**
	 * Option name for Pro custom conditional fields.
	 *
	 * @var string
	 */
	const OPTION_NAME = 'wpfh_cf_custom_fields';

	/**
	 * Singleton instance.
	 *
	 * @var WPFH_CF_Pro|null
	 */
	private static $instance = null;

	/**
	 * Return singleton instance.
	 *
	 * @return WPFH_CF_Pro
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
		add_action( 'wpfh_cf_render_pro_tab', array( $this, 'render_pro_tab' ) );
		add_action( 'admin_post_wpfh_cf_save_custom_fields', array( $this, 'handle_save_custom_fields' ) );

		add_filter( 'woocommerce_checkout_fields', array( $this, 'inject_conditional_fields' ), 30 );
		add_action( 'woocommerce_checkout_process', array( $this, 'validate_conditional_fields' ) );
		add_action( 'woocommerce_checkout_create_order', array( $this, 'save_order_meta' ), 20, 2 );

		add_action( 'woocommerce_admin_order_data_after_billing_address', array( $this, 'render_admin_order_meta' ), 20 );
		add_filter( 'woocommerce_email_order_meta_fields', array( $this, 'add_email_order_meta_fields' ), 20, 3 );
		add_action( 'woocommerce_order_details_after_order_table', array( $this, 'render_thankyou_order_meta' ), 20 );
	}

	/**
	 * Retrieve saved custom conditional fields.
	 *
	 * @return array
	 */
	public static function get_custom_fields() {
		$saved = get_option( self::OPTION_NAME, array() );
		return is_array( $saved ) ? array_values( $saved ) : array();
	}

	/**
	 * Sanitize submitted custom fields array.
	 *
	 * @param array $raw Raw POST array.
	 * @return array
	 */
	public static function sanitize_custom_fields( $raw ) {
		if ( ! is_array( $raw ) ) {
			return array();
		}

		$allowed_sections   = array( 'billing', 'shipping', 'order' );
		$allowed_types      = array( 'text', 'textarea', 'select', 'checkbox' );
		$allowed_conditions = array( 'always', 'product_in_cart', 'category_in_cart', 'cart_subtotal_min' );

		$clean     = array();
		$used_keys = array();

		foreach ( $raw as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}

			$label = isset( $item['label'] ) ? sanitize_text_field( (string) $item['label'] ) : '';
			if ( '' === trim( $label ) ) {
				continue;
			}

			$raw_key = isset( $item['key'] ) ? (string) $item['key'] : '';
			$key     = sanitize_key( str_replace( '-', '_', $raw_key ) );
			if ( '' === $key ) {
				$key = sanitize_key( str_replace( '-', '_', sanitize_title( $label ) ) );
			}
			if ( '' === $key ) {
				continue;
			}
			if ( 0 !== strpos( $key, 'wpfh_cf_' ) ) {
				$key = 'wpfh_cf_' . $key;
			}

			$base_key = $key;
			$suffix   = 2;
			while ( isset( $used_keys[ $key ] ) ) {
				$key = $base_key . '_' . $suffix;
				++$suffix;
			}
			$used_keys[ $key ] = true;

			$section = isset( $item['section'] ) ? sanitize_key( (string) $item['section'] ) : 'billing';
			if ( ! in_array( $section, $allowed_sections, true ) ) {
				$section = 'billing';
			}

			$type = isset( $item['type'] ) ? sanitize_key( (string) $item['type'] ) : 'text';
			if ( ! in_array( $type, $allowed_types, true ) ) {
				$type = 'text';
			}

			$condition_type = isset( $item['condition_type'] ) ? sanitize_key( (string) $item['condition_type'] ) : 'always';
			if ( ! in_array( $condition_type, $allowed_conditions, true ) ) {
				$condition_type = 'always';
			}

			$condition_value = isset( $item['condition_value'] ) ? sanitize_text_field( (string) $item['condition_value'] ) : '';
			$options_raw     = isset( $item['options'] ) ? sanitize_textarea_field( (string) $item['options'] ) : '';

			$clean[] = array(
				'key'                 => $key,
				'section'             => $section,
				'type'                => $type,
				'label'               => $label,
				'placeholder'         => isset( $item['placeholder'] ) ? sanitize_text_field( (string) $item['placeholder'] ) : '',
				'options'             => $options_raw,
				'required'            => ! empty( $item['required'] ),
				'priority'            => isset( $item['priority'] ) ? max( 1, min( 999, absint( $item['priority'] ) ) ) : 120,
				'condition_type'      => $condition_type,
				'condition_value'     => $condition_value,
				'show_in_order_admin' => ! empty( $item['show_in_order_admin'] ),
				'show_in_emails'      => ! empty( $item['show_in_emails'] ),
				'show_in_thankyou'    => ! empty( $item['show_in_thankyou'] ),
			);
		}

		return $clean;
	}

	/**
	 * Save Pro conditional custom fields from admin form.
	 *
	 * @return void
	 */
	public function handle_save_custom_fields() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to manage custom checkout fields.', 'forgehub-checkout-fields' ) );
		}

		check_admin_referer( 'wpfh_cf_save_custom_fields', 'wpfh_cf_pro_nonce' );

		$raw = isset( $_POST['wpfh_cf_custom'] ) && is_array( $_POST['wpfh_cf_custom'] )
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			? wp_unslash( $_POST['wpfh_cf_custom'] )
			: array();

		$clean = self::sanitize_custom_fields( $raw );
		update_option( self::OPTION_NAME, $clean, false );

		$nudge = WPFH_Checkout_Fields::get_instance()->get_review_nudge();
		if ( $nudge ) {
			$nudge->record_success();
		}

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'    => 'forgehub-checkout-fields',
					'tab'     => 'conditional',
					'updated' => '1',
				),
				admin_url( 'options-general.php' )
			)
		);
		exit;
	}

	/**
	 * Evaluate whether a conditional field rule matches the current WooCommerce cart.
	 *
	 * @param array $field Custom field definition.
	 * @return bool
	 */
	public function matches_cart_condition( $field ) {
		$type  = isset( $field['condition_type'] ) ? (string) $field['condition_type'] : 'always';
		$value = isset( $field['condition_value'] ) ? trim( (string) $field['condition_value'] ) : '';

		if ( 'always' === $type || '' === $value ) {
			return true;
		}

		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			return false;
		}

		$cart_items = WC()->cart->get_cart();

		if ( 'cart_subtotal_min' === $type ) {
			$threshold = (float) $value;
			$subtotal  = (float) WC()->cart->get_subtotal();
			return ( $subtotal >= $threshold );
		}

		$targets = array_filter( array_map( 'trim', explode( ',', $value ) ) );
		if ( empty( $targets ) ) {
			return true;
		}

		if ( 'product_in_cart' === $type ) {
			$target_ids = array_map( 'absint', $targets );
			foreach ( $cart_items as $cart_item ) {
				$pid = isset( $cart_item['product_id'] ) ? absint( $cart_item['product_id'] ) : 0;
				$vid = isset( $cart_item['variation_id'] ) ? absint( $cart_item['variation_id'] ) : 0;
				if ( in_array( $pid, $target_ids, true ) || ( $vid > 0 && in_array( $vid, $target_ids, true ) ) ) {
					return true;
				}
			}
			return false;
		}

		if ( 'category_in_cart' === $type ) {
			foreach ( $cart_items as $cart_item ) {
				$pid = isset( $cart_item['product_id'] ) ? absint( $cart_item['product_id'] ) : 0;
				if ( $pid <= 0 ) {
					continue;
				}
				foreach ( $targets as $cat ) {
					$term_check = is_numeric( $cat ) ? absint( $cat ) : sanitize_title( $cat );
					if ( has_term( $term_check, 'product_cat', $pid ) ) {
						return true;
					}
				}
			}
			return false;
		}

		return true;
	}

	/**
	 * Parse newline or comma-separated select options.
	 *
	 * @param string $raw Raw options string.
	 * @return array
	 */
	private function parse_select_options( $raw ) {
		$lines   = preg_split( '/[\r\n,]+/', (string) $raw );
		$options = array( '' => __( 'Select an option...', 'forgehub-checkout-fields' ) );
		if ( is_array( $lines ) ) {
			foreach ( $lines as $line ) {
				$clean = trim( $line );
				if ( '' !== $clean ) {
					$options[ $clean ] = $clean;
				}
			}
		}
		return $options;
	}

	/**
	 * Inject matching Pro custom fields into WooCommerce checkout.
	 *
	 * @param array $fields Checkout fields array.
	 * @return array
	 */
	public function inject_conditional_fields( $fields ) {
		$custom_fields = self::get_custom_fields();
		if ( empty( $custom_fields ) ) {
			return $fields;
		}

		foreach ( $custom_fields as $cf ) {
			if ( ! $this->matches_cart_condition( $cf ) ) {
				continue;
			}

			$section = $cf['section'];
			if ( ! isset( $fields[ $section ] ) || ! is_array( $fields[ $section ] ) ) {
				$fields[ $section ] = array();
			}

			$wc_field = array(
				'type'        => $cf['type'],
				'label'       => $cf['label'],
				'placeholder' => $cf['placeholder'],
				'required'    => ! empty( $cf['required'] ),
				'priority'    => (int) $cf['priority'],
				'class'       => array( 'form-row-wide', 'wpfh-cf-custom-field' ),
			);

			if ( 'select' === $cf['type'] ) {
				$wc_field['options'] = $this->parse_select_options( $cf['options'] );
			}

			$fields[ $section ][ $cf['key'] ] = $wc_field;
		}

		return $fields;
	}

	/**
	 * Validate required Pro conditional fields during checkout submission.
	 *
	 * @return void
	 */
	public function validate_conditional_fields() {
		$custom_fields = self::get_custom_fields();
		if ( empty( $custom_fields ) ) {
			return;
		}

		foreach ( $custom_fields as $cf ) {
			if ( empty( $cf['required'] ) || ! $this->matches_cart_condition( $cf ) ) {
				continue;
			}

			$key = $cf['key'];
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified by WooCommerce checkout process.
			$val = isset( $_POST[ $key ] ) ? trim( sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) ) : '';
			if ( '' === $val ) {
				wc_add_notice(
					sprintf(
						/* translators: %s: custom checkout field label */
						__( '%s is a required field.', 'forgehub-checkout-fields' ),
						'<strong>' . esc_html( $cf['label'] ) . '</strong>'
					),
					'error'
				);
			}
		}
	}

	/**
	 * Save submitted Pro custom fields to order meta (HPOS-safe).
	 *
	 * @param WC_Order $order WooCommerce order object.
	 * @param array    $data  Posted checkout data.
	 * @return void
	 */
	public function save_order_meta( $order, $data ) {
		if ( ! is_object( $order ) || ! method_exists( $order, 'update_meta_data' ) ) {
			return;
		}

		$custom_fields = self::get_custom_fields();
		if ( empty( $custom_fields ) ) {
			return;
		}

		foreach ( $custom_fields as $cf ) {
			if ( ! $this->matches_cart_condition( $cf ) ) {
				continue;
			}
			$key = $cf['key'];
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified by WooCommerce checkout process.
			if ( ! isset( $_POST[ $key ] ) ) {
				continue;
			}

			if ( 'textarea' === $cf['type'] ) {
				// phpcs:ignore WordPress.Security.NonceVerification.Missing
				$val = sanitize_textarea_field( wp_unslash( $_POST[ $key ] ) );
			} elseif ( 'checkbox' === $cf['type'] ) {
				// phpcs:ignore WordPress.Security.NonceVerification.Missing
				$val = ! empty( $_POST[ $key ] ) ? __( 'Yes', 'forgehub-checkout-fields' ) : '';
			} else {
				// phpcs:ignore WordPress.Security.NonceVerification.Missing
				$val = sanitize_text_field( wp_unslash( $_POST[ $key ] ) );
			}

			if ( '' !== $val ) {
				$order->update_meta_data( '_' . $key, $val );
			}
		}
	}

	/**
	 * Display saved Pro custom fields inside WooCommerce Admin Order edit screen.
	 *
	 * @param WC_Order $order Order object.
	 * @return void
	 */
	public function render_admin_order_meta( $order ) {
		if ( ! is_object( $order ) || ! method_exists( $order, 'get_meta' ) ) {
			return;
		}

		$items = $this->collect_order_meta_rows( $order, 'show_in_order_admin' );
		if ( empty( $items ) ) {
			return;
		}

		echo '<div class="wpfh-cf-order-meta" style="margin-top:12px;">';
		echo '<h4>' . esc_html__( 'Custom Checkout Fields', 'forgehub-checkout-fields' ) . '</h4>';
		foreach ( $items as $item ) {
			echo '<p><strong>' . esc_html( $item['label'] ) . ':</strong> ' . esc_html( $item['value'] ) . '</p>';
		}
		echo '</div>';
	}

	/**
	 * Include saved Pro custom fields in WooCommerce order & invoice emails.
	 *
	 * @param array    $fields        Email meta fields.
	 * @param bool     $sent_to_admin Whether sent to admin.
	 * @param WC_Order $order         Order object.
	 * @return array
	 */
	public function add_email_order_meta_fields( $fields, $sent_to_admin, $order ) {
		if ( ! is_object( $order ) || ! method_exists( $order, 'get_meta' ) ) {
			return $fields;
		}

		$items = $this->collect_order_meta_rows( $order, 'show_in_emails' );
		foreach ( $items as $key => $item ) {
			$fields[ $key ] = array(
				'label' => $item['label'],
				'value' => $item['value'],
			);
		}

		return $fields;
	}

	/**
	 * Render saved Pro custom fields on Thank You and My Account Order View pages.
	 *
	 * @param WC_Order $order Order object.
	 * @return void
	 */
	public function render_thankyou_order_meta( $order ) {
		if ( ! is_object( $order ) || ! method_exists( $order, 'get_meta' ) ) {
			return;
		}

		$items = $this->collect_order_meta_rows( $order, 'show_in_thankyou' );
		if ( empty( $items ) ) {
			return;
		}

		echo '<section class="wpfh-cf-thankyou-meta">';
		echo '<h2>' . esc_html__( 'Additional Order Information', 'forgehub-checkout-fields' ) . '</h2>';
		echo '<table class="woocommerce-table shop_table"><tbody>';
		foreach ( $items as $item ) {
			echo '<tr><th>' . esc_html( $item['label'] ) . '</th><td>' . esc_html( $item['value'] ) . '</td></tr>';
		}
		echo '</tbody></table></section>';
	}

	/**
	 * Collect stored meta values for a given display context flag.
	 *
	 * @param WC_Order $order Order object.
	 * @param string   $flag  Flag name (show_in_order_admin, show_in_emails, show_in_thankyou).
	 * @return array
	 */
	private function collect_order_meta_rows( $order, $flag ) {
		$rows          = array();
		$custom_fields = self::get_custom_fields();

		foreach ( $custom_fields as $cf ) {
			if ( empty( $cf[ $flag ] ) ) {
				continue;
			}
			$val = $order->get_meta( '_' . $cf['key'], true );
			if ( '' !== (string) $val ) {
				$rows[ $cf['key'] ] = array(
					'label' => $cf['label'],
					'value' => (string) $val,
				);
			}
		}

		return $rows;
	}

	/**
	 * Render Pro Conditional Custom Fields management UI.
	 *
	 * @return void
	 */
	public function render_pro_tab() {
		$custom_fields = self::get_custom_fields();
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="wpfh-cf-form">
			<input type="hidden" name="action" value="wpfh_cf_save_custom_fields" />
			<?php wp_nonce_field( 'wpfh_cf_save_custom_fields', 'wpfh_cf_pro_nonce' ); ?>

			<div class="wpfh-cf-card">
				<div class="wpfh-cf-card-head">
					<div>
						<h2><?php esc_html_e( 'Conditional Custom Checkout Fields (Pro)', 'forgehub-checkout-fields' ); ?></h2>
						<p class="description">
							<?php esc_html_e( 'Add custom text, select, textarea, or checkbox fields that appear only when specific products, categories, or cart subtotals match. Values are stored HPOS-safely and displayed on Order Details and Invoice Emails.', 'forgehub-checkout-fields' ); ?>
						</p>
					</div>
					<button type="button" class="button button-secondary" id="wpfh-cf-add-custom-field">
						+ <?php esc_html_e( 'Add Conditional Field', 'forgehub-checkout-fields' ); ?>
					</button>
				</div>

				<div id="wpfh-cf-custom-list" class="wpfh-cf-custom-list">
					<?php
					if ( empty( $custom_fields ) ) {
						echo '<p class="wpfh-cf-empty-state" id="wpfh-cf-empty-state">' . esc_html__( 'No conditional custom fields configured yet. Click "Add Conditional Field" to create your first rule.', 'forgehub-checkout-fields' ) . '</p>';
					} else {
						foreach ( $custom_fields as $idx => $cf ) {
							$this->render_custom_field_card( $idx, $cf );
						}
					}
					?>
				</div>
			</div>

			<div class="wpfh-cf-actions">
				<button type="submit" class="button button-primary button-large" id="wpfh-cf-save-pro-btn">
					<?php esc_html_e( 'Save Conditional Fields', 'forgehub-checkout-fields' ); ?>
				</button>
			</div>
		</form>

		<template id="wpfh-cf-custom-template">
			<?php
			$this->render_custom_field_card(
				'__INDEX__',
				array(
					'key'                 => '',
					'section'             => 'billing',
					'type'                => 'text',
					'label'               => '',
					'placeholder'         => '',
					'options'             => '',
					'required'            => false,
					'priority'            => 120,
					'condition_type'      => 'always',
					'condition_value'     => '',
					'show_in_order_admin' => true,
					'show_in_emails'      => true,
					'show_in_thankyou'    => true,
				)
			);
			?>
		</template>
		<?php
	}

	/**
	 * Render a single custom conditional field editor card.
	 *
	 * @param int|string $idx Index or template placeholder.
	 * @param array      $cf  Field definition.
	 * @return void
	 */
	private function render_custom_field_card( $idx, $cf ) {
		$prefix = 'wpfh_cf_custom[' . $idx . ']';
		?>
		<div class="wpfh-cf-custom-item">
			<div class="wpfh-cf-custom-grid">
				<div>
					<label><?php esc_html_e( 'Field Label *', 'forgehub-checkout-fields' ); ?></label>
					<input type="text" class="regular-text" name="<?php echo esc_attr( $prefix . '[label]' ); ?>" value="<?php echo esc_attr( $cf['label'] ); ?>" placeholder="<?php esc_attr_e( 'e.g. VAT / Tax ID or Gift Note', 'forgehub-checkout-fields' ); ?>" required />
				</div>
				<div>
					<label><?php esc_html_e( 'Field Key (auto-prefixed)', 'forgehub-checkout-fields' ); ?></label>
					<input type="text" class="regular-text" name="<?php echo esc_attr( $prefix . '[key]' ); ?>" value="<?php echo esc_attr( $cf['key'] ); ?>" placeholder="<?php esc_attr_e( 'e.g. vat_number', 'forgehub-checkout-fields' ); ?>" />
				</div>
				<div>
					<label><?php esc_html_e( 'Section', 'forgehub-checkout-fields' ); ?></label>
					<select name="<?php echo esc_attr( $prefix . '[section]' ); ?>">
						<option value="billing" <?php selected( $cf['section'], 'billing' ); ?>><?php esc_html_e( 'Billing', 'forgehub-checkout-fields' ); ?></option>
						<option value="shipping" <?php selected( $cf['section'], 'shipping' ); ?>><?php esc_html_e( 'Shipping', 'forgehub-checkout-fields' ); ?></option>
						<option value="order" <?php selected( $cf['section'], 'order' ); ?>><?php esc_html_e( 'Order Notes', 'forgehub-checkout-fields' ); ?></option>
					</select>
				</div>
				<div>
					<label><?php esc_html_e( 'Field Type', 'forgehub-checkout-fields' ); ?></label>
					<select name="<?php echo esc_attr( $prefix . '[type]' ); ?>">
						<option value="text" <?php selected( $cf['type'], 'text' ); ?>><?php esc_html_e( 'Text', 'forgehub-checkout-fields' ); ?></option>
						<option value="textarea" <?php selected( $cf['type'], 'textarea' ); ?>><?php esc_html_e( 'Textarea', 'forgehub-checkout-fields' ); ?></option>
						<option value="select" <?php selected( $cf['type'], 'select' ); ?>><?php esc_html_e( 'Select Dropdown', 'forgehub-checkout-fields' ); ?></option>
						<option value="checkbox" <?php selected( $cf['type'], 'checkbox' ); ?>><?php esc_html_e( 'Checkbox', 'forgehub-checkout-fields' ); ?></option>
					</select>
				</div>
				<div>
					<label><?php esc_html_e( 'Placeholder', 'forgehub-checkout-fields' ); ?></label>
					<input type="text" class="regular-text" name="<?php echo esc_attr( $prefix . '[placeholder]' ); ?>" value="<?php echo esc_attr( $cf['placeholder'] ); ?>" />
				</div>
				<div>
					<label><?php esc_html_e( 'Priority', 'forgehub-checkout-fields' ); ?></label>
					<input type="number" min="1" max="999" class="small-text" name="<?php echo esc_attr( $prefix . '[priority]' ); ?>" value="<?php echo esc_attr( (string) (int) $cf['priority'] ); ?>" />
				</div>
				<div>
					<label><?php esc_html_e( 'Conditional Trigger', 'forgehub-checkout-fields' ); ?></label>
					<select name="<?php echo esc_attr( $prefix . '[condition_type]' ); ?>">
						<option value="always" <?php selected( $cf['condition_type'], 'always' ); ?>><?php esc_html_e( 'Always show', 'forgehub-checkout-fields' ); ?></option>
						<option value="product_in_cart" <?php selected( $cf['condition_type'], 'product_in_cart' ); ?>><?php esc_html_e( 'Specific Product ID(s) in Cart', 'forgehub-checkout-fields' ); ?></option>
						<option value="category_in_cart" <?php selected( $cf['condition_type'], 'category_in_cart' ); ?>><?php esc_html_e( 'Product Category Slug(s) in Cart', 'forgehub-checkout-fields' ); ?></option>
						<option value="cart_subtotal_min" <?php selected( $cf['condition_type'], 'cart_subtotal_min' ); ?>><?php esc_html_e( 'Cart Subtotal >= Amount', 'forgehub-checkout-fields' ); ?></option>
					</select>
				</div>
				<div>
					<label><?php esc_html_e( 'Condition Value (comma-separated)', 'forgehub-checkout-fields' ); ?></label>
					<input type="text" class="regular-text" name="<?php echo esc_attr( $prefix . '[condition_value]' ); ?>" value="<?php echo esc_attr( $cf['condition_value'] ); ?>" placeholder="<?php esc_attr_e( 'e.g. 42, 99 or gifts or 100', 'forgehub-checkout-fields' ); ?>" />
				</div>
				<div class="wpfh-cf-span-2">
					<label><?php esc_html_e( 'Select Options (comma or line-separated, for Select type only)', 'forgehub-checkout-fields' ); ?></label>
					<input type="text" class="large-text" name="<?php echo esc_attr( $prefix . '[options]' ); ?>" value="<?php echo esc_attr( $cf['options'] ); ?>" placeholder="<?php esc_attr_e( 'Option A, Option B, Option C', 'forgehub-checkout-fields' ); ?>" />
				</div>
			</div>
			<div class="wpfh-cf-custom-flags">
				<label><input type="checkbox" name="<?php echo esc_attr( $prefix . '[required]' ); ?>" value="1" <?php checked( ! empty( $cf['required'] ) ); ?> /> <?php esc_html_e( 'Required', 'forgehub-checkout-fields' ); ?></label>
				<label><input type="checkbox" name="<?php echo esc_attr( $prefix . '[show_in_order_admin]' ); ?>" value="1" <?php checked( ! empty( $cf['show_in_order_admin'] ) ); ?> /> <?php esc_html_e( 'Show in Admin Order Details', 'forgehub-checkout-fields' ); ?></label>
				<label><input type="checkbox" name="<?php echo esc_attr( $prefix . '[show_in_emails]' ); ?>" value="1" <?php checked( ! empty( $cf['show_in_emails'] ) ); ?> /> <?php esc_html_e( 'Show in Order & Invoice Emails', 'forgehub-checkout-fields' ); ?></label>
				<label><input type="checkbox" name="<?php echo esc_attr( $prefix . '[show_in_thankyou]' ); ?>" value="1" <?php checked( ! empty( $cf['show_in_thankyou'] ) ); ?> /> <?php esc_html_e( 'Show on Thank You / My Account', 'forgehub-checkout-fields' ); ?></label>
				<button type="button" class="button button-link-delete wpfh-cf-remove-custom"><?php esc_html_e( 'Remove', 'forgehub-checkout-fields' ); ?></button>
			</div>
		</div>
		<?php
	}
}
