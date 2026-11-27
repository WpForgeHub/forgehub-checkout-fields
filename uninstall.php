<?php
/**
 * Uninstall cleanup for ForgeHub Smart Checkout Field Editor.
 *
 * @package ForgeHub_Checkout_Fields
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'wpfh_cf_settings' );
delete_option( 'wpfh_cf_custom_fields' );
delete_option( 'wpfh_cf_review_nudge' );
