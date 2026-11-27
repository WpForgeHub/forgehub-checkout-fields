<?php
/**
 * Settings repository and default checkout field schema for ForgeHub Smart Checkout Field Editor.
 *
 * @package ForgeHub_Checkout_Fields
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class WPFH_CF_Settings
 */
class WPFH_CF_Settings {

	/**
	 * Option name for standard checkout field overrides.
	 *
	 * @var string
	 */
	const OPTION_NAME = 'wpfh_cf_settings';

	/**
	 * Return default field definitions grouped by section.
	 *
	 * @return array
	 */
	public static function get_default_sections() {
		return array(
			'billing'  => array(
				'billing_first_name' => array(
					'label'       => __( 'First name', 'forgehub-checkout-fields' ),
					'placeholder' => '',
					'required'    => true,
					'enabled'     => true,
					'priority'    => 10,
				),
				'billing_last_name'  => array(
					'label'       => __( 'Last name', 'forgehub-checkout-fields' ),
					'placeholder' => '',
					'required'    => true,
					'enabled'     => true,
					'priority'    => 20,
				),
				'billing_company'    => array(
					'label'       => __( 'Company name', 'forgehub-checkout-fields' ),
					'placeholder' => '',
					'required'    => false,
					'enabled'     => true,
					'priority'    => 30,
				),
				'billing_country'    => array(
					'label'       => __( 'Country / Region', 'forgehub-checkout-fields' ),
					'placeholder' => '',
					'required'    => true,
					'enabled'     => true,
					'priority'    => 40,
				),
				'billing_address_1'  => array(
					'label'       => __( 'Street address', 'forgehub-checkout-fields' ),
					'placeholder' => __( 'House number and street name', 'forgehub-checkout-fields' ),
					'required'    => true,
					'enabled'     => true,
					'priority'    => 50,
				),
				'billing_address_2'  => array(
					'label'       => __( 'Apartment, suite, unit, etc.', 'forgehub-checkout-fields' ),
					'placeholder' => __( 'Apartment, suite, unit, etc. (optional)', 'forgehub-checkout-fields' ),
					'required'    => false,
					'enabled'     => true,
					'priority'    => 60,
				),
				'billing_city'       => array(
					'label'       => __( 'Town / City', 'forgehub-checkout-fields' ),
					'placeholder' => '',
					'required'    => true,
					'enabled'     => true,
					'priority'    => 70,
				),
				'billing_state'      => array(
					'label'       => __( 'State / County', 'forgehub-checkout-fields' ),
					'placeholder' => '',
					'required'    => true,
					'enabled'     => true,
					'priority'    => 80,
				),
				'billing_postcode'   => array(
					'label'       => __( 'Postcode / ZIP', 'forgehub-checkout-fields' ),
					'placeholder' => '',
					'required'    => true,
					'enabled'     => true,
					'priority'    => 90,
				),
				'billing_phone'      => array(
					'label'       => __( 'Phone', 'forgehub-checkout-fields' ),
					'placeholder' => '',
					'required'    => true,
					'enabled'     => true,
					'priority'    => 100,
				),
				'billing_email'      => array(
					'label'       => __( 'Email address', 'forgehub-checkout-fields' ),
					'placeholder' => '',
					'required'    => true,
					'enabled'     => true,
					'priority'    => 110,
				),
			),
			'shipping' => array(
				'shipping_first_name' => array(
					'label'       => __( 'First name', 'forgehub-checkout-fields' ),
					'placeholder' => '',
					'required'    => true,
					'enabled'     => true,
					'priority'    => 10,
				),
				'shipping_last_name'  => array(
					'label'       => __( 'Last name', 'forgehub-checkout-fields' ),
					'placeholder' => '',
					'required'    => true,
					'enabled'     => true,
					'priority'    => 20,
				),
				'shipping_company'    => array(
					'label'       => __( 'Company name', 'forgehub-checkout-fields' ),
					'placeholder' => '',
					'required'    => false,
					'enabled'     => true,
					'priority'    => 30,
				),
				'shipping_country'    => array(
					'label'       => __( 'Country / Region', 'forgehub-checkout-fields' ),
					'placeholder' => '',
					'required'    => true,
					'enabled'     => true,
					'priority'    => 40,
				),
				'shipping_address_1'  => array(
					'label'       => __( 'Street address', 'forgehub-checkout-fields' ),
					'placeholder' => __( 'House number and street name', 'forgehub-checkout-fields' ),
					'required'    => true,
					'enabled'     => true,
					'priority'    => 50,
				),
				'shipping_address_2'  => array(
					'label'       => __( 'Apartment, suite, unit, etc.', 'forgehub-checkout-fields' ),
					'placeholder' => __( 'Apartment, suite, unit, etc. (optional)', 'forgehub-checkout-fields' ),
					'required'    => false,
					'enabled'     => true,
					'priority'    => 60,
				),
				'shipping_city'       => array(
					'label'       => __( 'Town / City', 'forgehub-checkout-fields' ),
					'placeholder' => '',
					'required'    => true,
					'enabled'     => true,
					'priority'    => 70,
				),
				'shipping_state'      => array(
					'label'       => __( 'State / County', 'forgehub-checkout-fields' ),
					'placeholder' => '',
					'required'    => true,
					'enabled'     => true,
					'priority'    => 80,
				),
				'shipping_postcode'   => array(
					'label'       => __( 'Postcode / ZIP', 'forgehub-checkout-fields' ),
					'placeholder' => '',
					'required'    => true,
					'enabled'     => true,
					'priority'    => 90,
				),
			),
			'order'    => array(
				'order_comments' => array(
					'label'       => __( 'Order notes', 'forgehub-checkout-fields' ),
					'placeholder' => __( 'Notes about your order, e.g. special notes for delivery.', 'forgehub-checkout-fields' ),
					'required'    => false,
					'enabled'     => true,
					'priority'    => 10,
				),
			),
		);
	}

	/**
	 * Return full default settings structure.
	 *
	 * @return array
	 */
	public static function get_defaults() {
		return array(
			'active'   => true,
			'sections' => self::get_default_sections(),
		);
	}

	/**
	 * Read saved settings merged with defaults and sorted by priority.
	 *
	 * @return array
	 */
	public static function get_settings() {
		$defaults = self::get_defaults();
		$saved    = get_option( self::OPTION_NAME, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}

		$result = array(
			'active'   => isset( $saved['active'] ) ? (bool) $saved['active'] : true,
			'sections' => array(),
		);

		foreach ( $defaults['sections'] as $section_key => $default_fields ) {
			$saved_section = ( isset( $saved['sections'][ $section_key ] ) && is_array( $saved['sections'][ $section_key ] ) )
				? $saved['sections'][ $section_key ]
				: array();

			$merged = array();
			foreach ( $default_fields as $field_key => $field_def ) {
				$raw = isset( $saved_section[ $field_key ] ) && is_array( $saved_section[ $field_key ] )
					? $saved_section[ $field_key ]
					: array();

				$merged[ $field_key ] = array(
					'label'       => isset( $raw['label'] ) && '' !== trim( (string) $raw['label'] ) ? (string) $raw['label'] : $field_def['label'],
					'placeholder' => isset( $raw['placeholder'] ) ? (string) $raw['placeholder'] : $field_def['placeholder'],
					'required'    => isset( $raw['required'] ) ? (bool) $raw['required'] : (bool) $field_def['required'],
					'enabled'     => isset( $raw['enabled'] ) ? (bool) $raw['enabled'] : (bool) $field_def['enabled'],
					'priority'    => isset( $raw['priority'] ) ? max( 1, (int) $raw['priority'] ) : (int) $field_def['priority'],
				);
			}

			uasort(
				$merged,
				function ( $a, $b ) {
					return (int) $a['priority'] <=> (int) $b['priority'];
				}
			);

			$result['sections'][ $section_key ] = $merged;
		}

		return $result;
	}

	/**
	 * Sanitize submitted settings payload.
	 *
	 * @param array $raw Raw POST data.
	 * @return array
	 */
	public static function sanitize_settings( $raw ) {
		$defaults = self::get_defaults();
		$clean    = array(
			'active'   => ! empty( $raw['active'] ),
			'sections' => array(),
		);

		$submitted_sections = ( isset( $raw['sections'] ) && is_array( $raw['sections'] ) ) ? $raw['sections'] : array();

		foreach ( $defaults['sections'] as $section_key => $default_fields ) {
			$clean['sections'][ $section_key ] = array();
			$section_input                     = isset( $submitted_sections[ $section_key ] ) && is_array( $submitted_sections[ $section_key ] )
				? $submitted_sections[ $section_key ]
				: array();

			foreach ( $default_fields as $field_key => $field_def ) {
				$row = isset( $section_input[ $field_key ] ) && is_array( $section_input[ $field_key ] )
					? $section_input[ $field_key ]
					: array();

				$label = isset( $row['label'] ) ? sanitize_text_field( (string) $row['label'] ) : $field_def['label'];
				if ( '' === trim( $label ) ) {
					$label = $field_def['label'];
				}

				$clean['sections'][ $section_key ][ $field_key ] = array(
					'label'       => $label,
					'placeholder' => isset( $row['placeholder'] ) ? sanitize_text_field( (string) $row['placeholder'] ) : '',
					'required'    => ! empty( $row['required'] ),
					'enabled'     => ! empty( $row['enabled'] ),
					'priority'    => isset( $row['priority'] ) ? max( 1, min( 999, absint( $row['priority'] ) ) ) : (int) $field_def['priority'],
				);
			}
		}

		return $clean;
	}

	/**
	 * Reset settings to factory defaults.
	 *
	 * @return bool
	 */
	public static function reset_defaults() {
		return (bool) update_option( self::OPTION_NAME, self::get_defaults(), false );
	}
}
