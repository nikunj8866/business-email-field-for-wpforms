<?php
/**
 * Email field options in the form builder.
 *
 * @package BusinessEmailFieldForWPForms
 */

namespace BusinessEmailFieldForWPForms;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Adds the business email options to the WPForms Email field.
 *
 * WPForms stores them with the form, in the field's settings:
 *
 * - `befwpf_business_only`   '1' when the option is on; missing when off.
 * - `befwpf_allowed_domains` Domains to accept anyway, one per line.
 * - `befwpf_message`         Error message for this field; empty for the default.
 */
final class Field_Options {

	const BUSINESS_ONLY   = 'befwpf_business_only';
	const ALLOWED_DOMAINS = 'befwpf_allowed_domains';
	const MESSAGE         = 'befwpf_message';

	/**
	 * Adds the "Business Email Only" toggle to the General tab.
	 *
	 * Runs on `wpforms_field_options_bottom_basic-options`.
	 *
	 * @param array  $field     Field settings.
	 * @param object $field_obj WPForms field object.
	 * @return void
	 */
	public static function render_basic( $field, $field_obj ) {
		if ( ! self::is_email_field( $field, $field_obj ) ) {
			return;
		}

		$toggle = $field_obj->field_element(
			'toggle',
			$field,
			array(
				'slug'    => self::BUSINESS_ONLY,
				'value'   => empty( $field[ self::BUSINESS_ONLY ] ) ? '0' : '1',
				'desc'    => esc_html__( 'Business Email Only', 'business-email-field-for-wpforms' ),
				'tooltip' => esc_html__( 'Reject personal and temporary email addresses, such as Gmail, Yahoo, Outlook and Mailinator.', 'business-email-field-for-wpforms' ),
			),
			false
		);

		$field_obj->field_element(
			'row',
			$field,
			array(
				'slug'    => self::BUSINESS_ONLY,
				'content' => $toggle,
			)
		);
	}

	/**
	 * Adds the allowed domains and error message options to the Advanced tab.
	 *
	 * Runs on `wpforms_field_options_bottom_advanced-options`.
	 *
	 * @param array  $field     Field settings.
	 * @param object $field_obj WPForms field object.
	 * @return void
	 */
	public static function render_advanced( $field, $field_obj ) {
		if ( ! self::is_email_field( $field, $field_obj ) ) {
			return;
		}

		$label = $field_obj->field_element(
			'label',
			$field,
			array(
				'slug'    => self::ALLOWED_DOMAINS,
				'value'   => esc_html__( 'Business Email: Always Allow', 'business-email-field-for-wpforms' ),
				'tooltip' => esc_html__( 'Domains to accept even when Business Email Only would block them, one per line. For example: gmail.com', 'business-email-field-for-wpforms' ),
			),
			false
		);

		$textarea = $field_obj->field_element(
			'textarea',
			$field,
			array(
				'slug'  => self::ALLOWED_DOMAINS,
				'value' => esc_textarea( isset( $field[ self::ALLOWED_DOMAINS ] ) && is_string( $field[ self::ALLOWED_DOMAINS ] ) ? $field[ self::ALLOWED_DOMAINS ] : '' ),
			),
			false
		);

		$field_obj->field_element(
			'row',
			$field,
			array(
				'slug'    => self::ALLOWED_DOMAINS,
				'content' => $label . $textarea,
			)
		);

		$label = $field_obj->field_element(
			'label',
			$field,
			array(
				'slug'    => self::MESSAGE,
				'value'   => esc_html__( 'Business Email: Error Message', 'business-email-field-for-wpforms' ),
				'tooltip' => esc_html__( 'Shown when Business Email Only rejects an address. Leave empty to use the message in WPForms > Settings > Validation.', 'business-email-field-for-wpforms' ),
			),
			false
		);

		$text = $field_obj->field_element(
			'text',
			$field,
			array(
				'slug'  => self::MESSAGE,
				'value' => isset( $field[ self::MESSAGE ] ) && is_string( $field[ self::MESSAGE ] ) ? $field[ self::MESSAGE ] : '',
			),
			false
		);

		$field_obj->field_element(
			'row',
			$field,
			array(
				'slug'    => self::MESSAGE,
				'content' => $label . $text,
			)
		);
	}

	/**
	 * Whether the options are being rendered for an Email field.
	 *
	 * @param mixed $field     Field settings.
	 * @param mixed $field_obj WPForms field object.
	 * @return bool
	 */
	private static function is_email_field( $field, $field_obj ) {
		return is_array( $field )
			&& isset( $field['type'] )
			&& 'email' === $field['type']
			&& is_object( $field_obj )
			&& method_exists( $field_obj, 'field_element' );
	}
}
