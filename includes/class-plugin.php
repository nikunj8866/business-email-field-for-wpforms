<?php
/**
 * Plugin bootstrap.
 *
 * @package BusinessEmailFieldForWPForms
 */

namespace BusinessEmailFieldForWPForms;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Checks dependencies, loads classes on demand and registers hooks.
 *
 * On ordinary requests this class only registers hooks. Validation classes and
 * the blocked-domain list load only when a business email value is validated.
 * The shared code in includes/core/ is a copy of business-email-core.
 *
 * There is no `Requires Plugins` header: WPForms Lite and WPForms Pro have
 * different slugs, and the header can name only one of them.
 */
final class Plugin {

	/**
	 * Page about Business Email Pro, linked from the Plugins screen.
	 */
	const PRO_URL = 'https://nikunj8866.github.io/business-email/';

	/**
	 * Starts the plugin.
	 *
	 * @return void
	 */
	public static function init() {
		spl_autoload_register( array( __CLASS__, 'autoload' ) );

		add_action( 'plugins_loaded', array( __CLASS__, 'register' ) );
	}

	/**
	 * Loads a plugin class file when the class is first used.
	 *
	 * `Validation` loads includes/class-validation.php and `Core\Email_Checker`
	 * loads includes/core/class-email-checker.php.
	 *
	 * @param string $class_name Fully qualified class name.
	 * @return void
	 */
	public static function autoload( $class_name ) {
		$prefix = __NAMESPACE__ . '\\';

		if ( 0 !== strpos( $class_name, $prefix ) ) {
			return;
		}

		$parts = explode( '\\', substr( $class_name, strlen( $prefix ) ) );
		$class = array_pop( $parts );

		$is_core = ( array( 'Core' ) === $parts );

		if ( ! preg_match( '/^[A-Za-z0-9_]+$/', $class ) || ( array() !== $parts && ! $is_core ) ) {
			return;
		}

		$dir  = $is_core ? '/core/' : '/';
		$file = __DIR__ . $dir . 'class-' . strtolower( str_replace( '_', '-', $class ) ) . '.php';

		if ( is_readable( $file ) ) {
			require_once $file;
		}
	}

	/**
	 * Registers the WPForms integration when a compatible WPForms is active.
	 *
	 * Runs on `plugins_loaded`, after WPForms has defined its constants.
	 *
	 * @return void
	 */
	public static function register() {
		add_filter( 'plugin_action_links_' . plugin_basename( BEFWPF_PLUGIN_FILE ), array( __CLASS__, 'action_links' ) );

		if ( ! self::is_wpforms_compatible() ) {
			add_action( 'admin_notices', array( __CLASS__, 'dependency_notice' ) );
			return;
		}

		add_action( 'wpforms_field_options_bottom_basic-options', array( Field_Options::class, 'render_basic' ), 10, 2 );
		add_action( 'wpforms_field_options_bottom_advanced-options', array( Field_Options::class, 'render_advanced' ), 10, 2 );

		add_filter( 'wpforms_settings_defaults', array( Messages::class, 'register_setting' ) );

		// After WPForms' own email checks (priority 10), so its errors come first.
		add_action( 'wpforms_process_validate_email', array( Validation::class, 'validate' ), 20, 3 );
	}

	/**
	 * Adds a "Go Pro" link to the plugin's row on the Plugins screen, unless
	 * Business Email Pro is already installed.
	 *
	 * @param mixed $links Action links.
	 * @return mixed
	 */
	public static function action_links( $links ) {
		if ( ! is_array( $links ) || defined( 'BEPRO_VERSION' ) ) {
			return $links;
		}

		$links[] = sprintf(
			'<a href="%1$s" target="_blank" rel="noopener noreferrer">%2$s<span class="screen-reader-text"> %3$s</span></a>',
			esc_url( self::PRO_URL ),
			esc_html__( 'Go Pro', 'business-email-field-for-wpforms' ),
			/* translators: Accessibility text. */
			esc_html__( '(opens in a new tab)', 'business-email-field-for-wpforms' )
		);

		return $links;
	}

	/**
	 * Whether a compatible version of WPForms (Lite or Pro) is active.
	 *
	 * @return bool
	 */
	public static function is_wpforms_compatible() {
		return defined( 'WPFORMS_VERSION' )
			&& function_exists( 'wpforms' )
			&& version_compare( WPFORMS_VERSION, BEFWPF_MIN_WPFORMS_VERSION, '>=' );
	}

	/**
	 * Shows an admin notice when WPForms is missing or too old.
	 *
	 * @return void
	 */
	public static function dependency_notice() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		if ( defined( 'WPFORMS_VERSION' ) ) {
			$message = sprintf(
				/* translators: 1: Required WPForms version. 2: Installed WPForms version. */
				__( 'Business Email Field for WPForms requires WPForms version %1$s or later. You have version %2$s.', 'business-email-field-for-wpforms' ),
				BEFWPF_MIN_WPFORMS_VERSION,
				WPFORMS_VERSION
			);
		} else {
			$message = __( 'Business Email Field for WPForms requires WPForms (Lite or Pro) to be installed and active.', 'business-email-field-for-wpforms' );
		}

		printf(
			'<div class="notice notice-error"><p>%s</p></div>',
			esc_html( $message )
		);
	}
}
