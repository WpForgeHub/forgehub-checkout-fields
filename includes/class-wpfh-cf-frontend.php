<?php
/**
 * Frontend WooCommerce checkout field filter handler.
 *
 * @package ForgeHub_Checkout_Fields
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class WPFH_CF_Frontend
 */
class WPFH_CF_Frontend {

	/**
	 * Singleton instance.
	 *
	 * @var WPFH_CF_Frontend|null
	 */
	private static $instance = null;

	/**
	 * Return singleton instance.
	 *
	 * @return WPFH_CF_Frontend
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
		add_filter( 'woocommerce_checkout_fields', array( $this, 'filter_checkout_fields' ), 20 );
	}

	/**
	 * Apply saved label, placeholder, required, visibility, and priority overrides.
	 *
	 * @param array $fields WooCommerce checkout fields grouped by section.
	 * @return array
	 */
	public function filter_checkout_fields( $fields ) {
		if ( ! is_array( $fields ) ) {
			return $fields;
		}

		$settings = WPFH_CF_Settings::get_settings();
		if ( empty( $settings['active'] ) ) {
			return $fields;
		}

		foreach ( $settings['sections'] as $section_key => $section_rules ) {
			if ( empty( $fields[ $section_key ] ) || ! is_array( $fields[ $section_key ] ) ) {
				continue;
			}

			foreach ( $section_rules as $field_key => $rule ) {
				if ( ! isset( $fields[ $section_key ][ $field_key ] ) ) {
					continue;
				}

				if ( empty( $rule['enabled'] ) ) {
					unset( $fields[ $section_key ][ $field_key ] );
					continue;
				}

				if ( '' !== trim( (string) $rule['label'] ) ) {
					$fields[ $section_key ][ $field_key ]['label'] = $rule['label'];
				}

				$fields[ $section_key ][ $field_key ]['placeholder'] = (string) $rule['placeholder'];
				$fields[ $section_key ][ $field_key ]['required']    = (bool) $rule['required'];
				$fields[ $section_key ][ $field_key ]['priority']    = (int) $rule['priority'];
			}
		}

		return $fields;
	}
}
