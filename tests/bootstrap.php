<?php
/**
 * PHPUnit bootstrap with minimal WordPress and WPForms stand-ins.
 *
 * These stubs let the plugin's classes run without a WordPress install. They
 * implement only what the plugin calls.
 *
 * @package BusinessEmailFieldForWPForms
 */


define( 'ABSPATH', __DIR__ . '/' );
define( 'BEFWPF_PLUGIN_DIR', dirname( __DIR__ ) . '/' );
define( 'BEFWPF_PLUGIN_FILE', dirname( __DIR__ ) . '/business-email-field-for-wpforms.php' );
define( 'BEFWPF_MIN_WPFORMS_VERSION', '1.9.1' );

require_once __DIR__ . '/../vendor/autoload.php';

/*
 * Hooks.
 */

$GLOBALS['befwpf_test_hooks'] = array();
$GLOBALS['befwpf_test_calls'] = array();

function add_filter( $hook, $callback, $priority = 10, $accepted_args = 1 ) {
	$GLOBALS['befwpf_test_hooks'][ $hook ][ $priority ][] = array( $callback, $accepted_args );
	return true;
}

function add_action( $hook, $callback, $priority = 10, $accepted_args = 1 ) {
	return add_filter( $hook, $callback, $priority, $accepted_args );
}

function apply_filters( $hook, $value, ...$args ) {
	$GLOBALS['befwpf_test_calls'][ $hook ][] = array_merge( array( $value ), $args );

	if ( empty( $GLOBALS['befwpf_test_hooks'][ $hook ] ) ) {
		return $value;
	}

	$callbacks = $GLOBALS['befwpf_test_hooks'][ $hook ];
	ksort( $callbacks );

	foreach ( $callbacks as $list ) {
		foreach ( $list as $item ) {
			list( $callback, $accepted ) = $item;
			$value = call_user_func_array( $callback, array_slice( array_merge( array( $value ), $args ), 0, $accepted ) );
		}
	}

	return $value;
}

function do_action( $hook, ...$args ) {
	$GLOBALS['befwpf_test_calls'][ $hook ][] = $args;

	if ( empty( $GLOBALS['befwpf_test_hooks'][ $hook ] ) ) {
		return;
	}

	foreach ( $GLOBALS['befwpf_test_hooks'][ $hook ] as $list ) {
		foreach ( $list as $item ) {
			list( $callback, $accepted ) = $item;
			call_user_func_array( $callback, array_slice( $args, 0, $accepted ) );
		}
	}
}

/**
 * Removes all hooks and recorded calls.
 */
function befwpf_test_reset_hooks() {
	$GLOBALS['befwpf_test_hooks'] = array();
	$GLOBALS['befwpf_test_calls'] = array();
}

/**
 * Returns the recorded calls of a hook.
 *
 * @param string $hook Hook name.
 * @return array[]
 */
function befwpf_test_calls( $hook ) {
	return $GLOBALS['befwpf_test_calls'][ $hook ] ?? array();
}

/*
 * WordPress functions.
 */

function __( $text, $domain = 'default' ) {
	return $text;
}

function esc_attr( $text ) {
	return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
}

function esc_html( $text ) {
	return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
}

function esc_url( $url ) {
	return $url;
}

function plugin_basename( $file ) {
	return basename( dirname( $file ) ) . '/' . basename( $file );
}

function esc_html__( $text, $domain = 'default' ) {
	return esc_html( $text );
}

function esc_textarea( $text ) {
	return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
}

function esc_html_e( $text, $domain = 'default' ) {
	echo esc_html( $text );
}

function wp_strip_all_tags( $text ) {
	$text = preg_replace( '@<(script|style)[^>]*?>.*?</\\1>@si', '', $text );
	return trim( strip_tags( $text ) );
}

function current_user_can( $capability ) {
	return ! empty( $GLOBALS['befwpf_test_can'] );
}

/**
 * Simplified copy of WordPress is_email().
 *
 * @param string $email Email.
 * @return string|false
 */
function is_email( $email ) {
	if ( strlen( $email ) < 6 || strpos( $email, '@', 1 ) === false ) {
		return false;
	}

	list( $local, $domain ) = explode( '@', $email, 2 );

	if ( ! preg_match( '/^[a-zA-Z0-9!#$%&\'*+\/=?^_`{|}~\.-]+$/', $local ) ) {
		return false;
	}

	if ( preg_match( '/\.{2,}/', $domain ) || trim( $domain, " \t\n\r\0\x0B." ) !== $domain ) {
		return false;
	}

	$subs = explode( '.', $domain );

	if ( 2 > count( $subs ) ) {
		return false;
	}

	foreach ( $subs as $sub ) {
		if ( trim( $sub, " \t\n\r\0\x0B-" ) !== $sub || ! preg_match( '/^[a-z0-9-]+$/i', $sub ) ) {
			return false;
		}
	}

	return $email;
}


/*
 * WPForms functions and classes.
 */

/**
 * Stand-in for the WPForms form processor.
 */
class WPForms_Process {

	/**
	 * Errors by form ID and field ID.
	 *
	 * @var array
	 */
	public $errors = array();
}

/**
 * Stand-in for the main WPForms object.
 */
class WPForms_Test_Main {

	/**
	 * Processor.
	 *
	 * @var WPForms_Process
	 */
	public $process;

	public function __construct() {
		$this->process = new WPForms_Process();
	}

	public function obj( string $name ) {
		return 'process' === $name ? $this->process : null;
	}
}

function wpforms() {
	if ( empty( $GLOBALS['befwpf_test_wpforms'] ) ) {
		$GLOBALS['befwpf_test_wpforms'] = new WPForms_Test_Main();
	}

	return $GLOBALS['befwpf_test_wpforms'];
}

function wpforms_setting( $key, $default_value = false ) {
	return $GLOBALS['befwpf_test_settings'][ $key ] ?? $default_value;
}

/**
 * Stand-in for a WPForms field object in the builder. Records the elements it
 * is asked to build and returns simplified markup.
 */
class WPForms_Test_Field {

	/**
	 * Field type.
	 *
	 * @var string
	 */
	public $type;

	/**
	 * Recorded calls: [ option, args, do_echo ].
	 *
	 * @var array[]
	 */
	public $calls = array();

	public function __construct( $type ) {
		$this->type = $type;
	}

	public function field_element( $option, $field, $args = array(), $do_echo = true ) {
		$this->calls[] = array( $option, $args, $do_echo );

		$output = sprintf( '<%s data-slug="%s">%s</%s>', $option, $args['slug'] ?? '', $args['content'] ?? ( $args['value'] ?? '' ), $option );

		if ( ! $do_echo ) {
			return $output;
		}

		echo $output;
	}
}

/**
 * Resets WPForms state between tests.
 */
function befwpf_test_reset_wpforms() {
	$GLOBALS['befwpf_test_wpforms']  = null;
	$GLOBALS['befwpf_test_settings'] = array();
}

define( 'WPFORMS_VERSION', '2.0.5.3' );

require_once BEFWPF_PLUGIN_DIR . 'includes/class-plugin.php';

spl_autoload_register( array( 'BusinessEmailFieldForWPForms\Plugin', 'autoload' ) );
