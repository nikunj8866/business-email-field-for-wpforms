<?php
/**
 * Validation error messages.
 *
 * @package BusinessEmailFieldForWPForms
 */

namespace BusinessEmailFieldForWPForms;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Provides error messages, adds the business email message to
 * WPForms > Settings > Validation and applies the message filters.
 *
 * Message order for a rejected address: the field's own message, then the
 * Settings > Validation message, then the built-in default, then the filter.
 * For a malformed address: WPForms' own email message, then the filter.
 */
final class Messages {

	const INVALID    = 'invalid';
	const BLOCKED    = 'blocked';
	const VALIDATION = 'validation';

	/**
	 * WPForms setting ID (Settings > Validation).
	 */
	const SETTING = 'befwpf-validation-business-email';

	/**
	 * Adds the business email message to WPForms > Settings > Validation,
	 * after WPForms' "Email Restricted" message.
	 *
	 * Runs on the `wpforms_settings_defaults` filter. WPForms saves the value
	 * in its own settings.
	 *
	 * @param array $defaults WPForms settings definitions, by tab.
	 * @return array
	 */
	public static function register_setting( $defaults ) {
		if ( ! is_array( $defaults ) || ! isset( $defaults['validation'] ) || ! is_array( $defaults['validation'] ) ) {
			return $defaults;
		}

		$setting = array(
			self::SETTING => array(
				'id'      => self::SETTING,
				'name'    => esc_html__( 'Business Email', 'business-email-field-for-wpforms' ),
				'desc'    => esc_html__( 'Shown when an Email field with Business Email Only turned on rejects a personal or temporary address.', 'business-email-field-for-wpforms' ),
				'type'    => 'text',
				'default' => self::get_default(),
			),
		);

		$position = array_search( 'validation-email-restricted', array_keys( $defaults['validation'] ), true );

		if ( false === $position ) {
			$defaults['validation'] += $setting;
		} else {
			$defaults['validation'] = array_slice( $defaults['validation'], 0, $position + 1, true )
				+ $setting
				+ array_slice( $defaults['validation'], $position + 1, null, true );
		}

		return $defaults;
	}

	/**
	 * Returns the error message for a failed validation.
	 *
	 * Applies one filter, once.
	 *
	 * @param string $type     One of the class constants.
	 * @param string $email    Submitted email address.
	 * @param string $domain   Normalized domain, or empty string for invalid errors.
	 * @param int    $form_id  Form ID.
	 * @param int    $field_id Field ID.
	 * @param array  $field    Field settings.
	 * @return string Plain-text message.
	 */
	public static function get( $type, $email, $domain, $form_id, $field_id, array $field ) {
		$base = self::get_base_message( $type, $field );

		switch ( $type ) {
			case self::INVALID:
				/**
				 * Filters the message shown when the value passes WPForms' email
				 * check but is not an address this plugin can check, for
				 * example a domain without a top-level domain.
				 *
				 * @since 1.0.0
				 *
				 * @param string $message  Message.
				 * @param string $email    Submitted value.
				 * @param string $domain   Always an empty string.
				 * @param int    $form_id  Form ID.
				 * @param int    $field_id Field ID.
				 */
				$message = apply_filters( 'befwpf_invalid_email_message', $base, $email, $domain, $form_id, $field_id );
				break;

			case self::BLOCKED:
				/**
				 * Filters the message shown when a domain rule blocks the domain.
				 *
				 * @since 1.0.0
				 *
				 * @param string $message  Message.
				 * @param string $email    Submitted email address.
				 * @param string $domain   Normalized domain.
				 * @param int    $form_id  Form ID.
				 * @param int    $field_id Field ID.
				 */
				$message = apply_filters( 'befwpf_blocked_domain_message', $base, $email, $domain, $form_id, $field_id );
				break;

			default:
				/**
				 * Filters the message shown when `befwpf_validate_business_email`
				 * rejects a domain that no rule blocked.
				 *
				 * @since 1.0.0
				 *
				 * @param string $message  Message.
				 * @param string $email    Submitted email address.
				 * @param string $domain   Normalized domain.
				 * @param int    $form_id  Form ID.
				 * @param int    $field_id Field ID.
				 */
				$message = apply_filters( 'befwpf_validation_message', $base, $email, $domain, $form_id, $field_id );
		}

		if ( ! is_string( $message ) ) {
			return $base;
		}

		$message = trim( wp_strip_all_tags( $message ) );

		return '' === $message ? $base : $message;
	}

	/**
	 * Returns the message before filters: the field's message, then the
	 * WPForms setting, then the default.
	 *
	 * @param string $type  One of the class constants.
	 * @param array  $field Field settings.
	 * @return string
	 */
	public static function get_base_message( $type, array $field ) {
		if ( self::INVALID === $type ) {
			$fallback = __( 'Please enter a valid email address.', 'business-email-field-for-wpforms' );

			return self::clean( function_exists( 'wpforms_setting' ) ? wpforms_setting( 'validation-email', $fallback ) : '', $fallback );
		}

		$default = self::get_default();
		$own     = isset( $field[ Field_Options::MESSAGE ] ) ? self::clean( $field[ Field_Options::MESSAGE ], '' ) : '';

		if ( '' !== $own ) {
			return $own;
		}

		return self::clean( function_exists( 'wpforms_setting' ) ? wpforms_setting( self::SETTING, $default ) : '', $default );
	}

	/**
	 * Returns the default message for a rejected address.
	 *
	 * @return string
	 */
	public static function get_default() {
		return __( 'Please use your business email address. Personal email providers are not accepted.', 'business-email-field-for-wpforms' );
	}

	/**
	 * Returns a message as plain text, or the fallback when it is empty.
	 *
	 * @param mixed  $message  Message.
	 * @param string $fallback Fallback.
	 * @return string
	 */
	private static function clean( $message, $fallback ) {
		if ( ! is_string( $message ) ) {
			return $fallback;
		}

		$message = trim( wp_strip_all_tags( $message ) );

		return '' === $message ? $fallback : $message;
	}
}
