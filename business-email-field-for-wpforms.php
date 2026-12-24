<?php
/**
 * Plugin Name:       Business Email Field for WPForms
 * Description:       Require a business or work email in WPForms. Blocks Gmail, Yahoo, Outlook and other free and disposable email domains.
 * Version:           1.0.0
 * Requires at least: 6.6
 * Requires PHP:      7.4
 * Author:            Nikunj Hatkar
 * Author URI:        https://profiles.wordpress.org/nikunj8866/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       business-email-field-for-wpforms
 *
 * @package BusinessEmailFieldForWPForms
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'BEFWPF_VERSION', '1.0.0' );
define( 'BEFWPF_PLUGIN_FILE', __FILE__ );
define( 'BEFWPF_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'BEFWPF_MIN_WPFORMS_VERSION', '1.9.1' );

require_once BEFWPF_PLUGIN_DIR . 'includes/class-plugin.php';

\BusinessEmailFieldForWPForms\Plugin::init();
