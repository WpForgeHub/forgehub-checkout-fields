<?php
/**
 * Plugin Name:       ForgeHub Smart Checkout Field Editor
 * Plugin URI:        https://wpforgehub.com/product/checkout-fields/
 * Description:       Customize WooCommerce billing, shipping, and order checkout fields: rename labels, toggle required, hide, and reorder with HPOS support.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            WPForgeHub
 * Author URI:        https://wpforgehub.com
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       forgehub-checkout-fields
 * Domain Path:       /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WPFH_CF_VERSION', '1.0.0' );
define( 'WPFH_CF_FILE', __FILE__ );
define( 'WPFH_CF_PATH', plugin_dir_path( __FILE__ ) );
define( 'WPFH_CF_URL', plugin_dir_url( __FILE__ ) );

// <wpfh-pro-only>
/**
 * Freemius SDK helper wrapper (included only in the Pro build).
 *
 * @return object
 */
if ( ! function_exists( 'wpfh_cf_fs' ) ) {
	function wpfh_cf_fs() {
		global $wpfh_cf_fs;

		if ( ! isset( $wpfh_cf_fs ) ) {
			$fs_config = apply_filters(
				'wpfh_cf_fs_config',
				array(
					'id'         => get_option( 'wpfh_cf_fs_id', '' ),
					'public_key' => get_option( 'wpfh_cf_fs_public_key', '' ),
				)
			);
			$force_pro = defined( 'WPFH_CF_FORCE_PRO' ) && WPFH_CF_FORCE_PRO;
			$fs_path   = WPFH_CF_PATH . 'freemius/start.php';

			if ( ! $force_pro && ! empty( $fs_config['id'] ) && ! empty( $fs_config['public_key'] ) && file_exists( $fs_path ) ) {
				require_once $fs_path;
				$wpfh_cf_fs = fs_dynamic_init(
					array(
						'id'             => (string) $fs_config['id'],
						'slug'           => 'forgehub-checkout-fields',
						'type'           => 'plugin',
						'public_key'     => (string) $fs_config['public_key'],
						'is_premium'     => false,
						'has_addons'     => false,
						'has_paid_plans' => true,
						'menu'           => array(
							'slug'       => 'forgehub-checkout-fields',
							'first-path' => 'options-general.php?page=forgehub-checkout-fields',
							'parent'     => array(
								'slug' => 'options-general.php',
							),
						),
					)
				);
				$wpfh_cf_fs->add_action( 'after_uninstall', 'wpfh_cf_uninstall_cleanup' );
			} else {
				$wpfh_cf_fs = new class( $force_pro ) {
					private $force_pro;

					public function __construct( $force_pro = false ) {
						$this->force_pro = (bool) $force_pro;
					}

					public function can_use_premium_code() {
						if ( $this->force_pro ) {
							return true;
						}
						// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
						return (bool) apply_filters( 'fs_can_use_premium_code__forgehub-checkout-fields', false );
					}

					public function is__premium_only() {
						return $this->can_use_premium_code();
					}

					public function is_plan( $plan ) {
						// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
						return (bool) apply_filters( 'fs_is_plan__forgehub-checkout-fields', false, $plan );
					}

					public function get_upgrade_url() {
						return 'https://wpforgehub.com/product/checkout-fields/#pricing';
					}
				};
			}
		}

		return $wpfh_cf_fs;
	}

	wpfh_cf_fs();
}

/**
 * Cleanup plugin data on uninstall (Pro build via after_uninstall hook).
 *
 * @return void
 */
function wpfh_cf_uninstall_cleanup() {
	delete_option( 'wpfh_cf_settings' );
	delete_option( 'wpfh_cf_custom_fields' );
	delete_option( 'wpfh_cf_review_nudge' );
}
// </wpfh-pro-only>

/**
 * Return the canonical upgrade URL.
 *
 * @return string
 */
function wpfh_cf_get_upgrade_url() {
	$url = 'https://wpforgehub.com/product/checkout-fields/#pricing';
	// <wpfh-pro-only>
	if ( function_exists( 'wpfh_cf_fs' ) ) {
		$url = wpfh_cf_fs()->get_upgrade_url();
	}
	// </wpfh-pro-only>
	return $url;
}

/**
 * Check whether Pro features are available and licensed.
 *
 * @return bool
 */
function wpfh_cf_is_pro() {
	$is_pro = false;
	// <wpfh-pro-only>
	$is_pro = file_exists( WPFH_CF_PATH . 'includes/pro/class-wpfh-cf-pro.php' )
		&& function_exists( 'wpfh_cf_fs' )
		&& wpfh_cf_fs()->can_use_premium_code();
	// </wpfh-pro-only>
	return $is_pro;
}

/**
 * Main Plugin Bootstrap Class.
 */
final class WPFH_Checkout_Fields {

	/**
	 * Singleton instance.
	 *
	 * @var WPFH_Checkout_Fields|null
	 */
	private static $instance = null;

	/**
	 * Review nudge instance.
	 *
	 * @var WPFH_Review_Nudge|null
	 */
	private $review_nudge = null;

	/**
	 * Return singleton instance.
	 *
	 * @return WPFH_Checkout_Fields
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
		add_action( 'before_woocommerce_init', array( $this, 'declare_hpos_compatibility' ) );
		add_action( 'plugins_loaded', array( $this, 'init' ), 10 );
		add_filter( 'plugin_action_links_' . plugin_basename( WPFH_CF_FILE ), array( $this, 'action_links' ) );
		register_activation_hook( WPFH_CF_FILE, array( $this, 'on_activate' ) );
	}

	/**
	 * Declare WooCommerce High-Performance Order Storage (HPOS) compatibility.
	 *
	 * @return void
	 */
	public function declare_hpos_compatibility() {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', WPFH_CF_FILE, true );
		}
	}

	/**
	 * Initialize default options on first activation.
	 *
	 * @return void
	 */
	public function on_activate() {
		require_once WPFH_CF_PATH . 'includes/class-wpfh-cf-settings.php';
		if ( false === get_option( WPFH_CF_Settings::OPTION_NAME, false ) ) {
			add_option( WPFH_CF_Settings::OPTION_NAME, WPFH_CF_Settings::get_defaults() );
		}
	}

	/**
	 * Initialize plugin modules.
	 *
	 * @return void
	 */
	public function init() {
		require_once WPFH_CF_PATH . 'includes/class-wpfh-review-nudge.php';
		require_once WPFH_CF_PATH . 'includes/class-wpfh-cf-settings.php';
		require_once WPFH_CF_PATH . 'includes/class-wpfh-cf-frontend.php';
		require_once WPFH_CF_PATH . 'includes/class-wpfh-cf-admin.php';

		$this->review_nudge = new WPFH_Review_Nudge(
			array(
				'plugin_slug'   => 'forgehub-checkout-fields',
				'plugin_name'   => 'ForgeHub Smart Checkout Field Editor',
				'option_prefix' => 'wpfh_cf',
				'github_url'    => 'https://github.com/WpForgeHub/forgehub-checkout-fields',
				'min_actions'   => 5,
				'min_days'      => 7,
				'trigger_mode'  => 'or',
				'screens'       => array( 'settings_page_forgehub-checkout-fields' ),
			)
		);
		$this->review_nudge->register();

		WPFH_CF_Frontend::get_instance();
		WPFH_CF_Admin::get_instance();

		// <wpfh-pro-only>
		if ( wpfh_cf_is_pro() ) {
			$pro_file = WPFH_CF_PATH . 'includes/pro/class-wpfh-cf-pro.php';
			if ( file_exists( $pro_file ) ) {
				require_once $pro_file;
				WPFH_CF_Pro::get_instance();
			}
		}
		// </wpfh-pro-only>
	}

	/**
	 * Return review nudge instance.
	 *
	 * @return WPFH_Review_Nudge|null
	 */
	public function get_review_nudge() {
		return $this->review_nudge;
	}

	/**
	 * Add Settings and calm Priority Support & Pro links to the Plugins screen.
	 *
	 * @param array $links Existing action links.
	 * @return array
	 */
	public function action_links( $links ) {
		$settings_url = admin_url( 'options-general.php?page=forgehub-checkout-fields' );
		$custom_links = array(
			'<a href="' . esc_url( $settings_url ) . '">' . esc_html__( 'Settings', 'forgehub-checkout-fields' ) . '</a>',
		);

		if ( ! wpfh_cf_is_pro() ) {
			$custom_links[] = '<a href="' . esc_url( wpfh_cf_get_upgrade_url() ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Priority Support & Pro', 'forgehub-checkout-fields' ) . '</a>';
		}

		return array_merge( $custom_links, $links );
	}
}

WPFH_Checkout_Fields::get_instance();
