<?php
/**
 * Removes this plugin's message from WPForms > Settings > Validation.
 *
 * The plugin stores nothing else. Field options stay in the saved forms and
 * are ignored once the plugin is gone.
 *
 * @package BusinessEmailFieldForWPForms
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$befwpf_settings = get_option( 'wpforms_settings' );

if ( is_array( $befwpf_settings ) && array_key_exists( 'befwpf-validation-business-email', $befwpf_settings ) ) {
	unset( $befwpf_settings['befwpf-validation-business-email'] );
	update_option( 'wpforms_settings', $befwpf_settings );
}
