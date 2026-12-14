<?php
/**
 * WPForms validation adapter.
 *
 * @package BusinessEmailFieldForWPForms
 */

namespace BusinessEmailFieldForWPForms;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Checks Email fields that have Business Email Only turned on, through
 * WPForms' `wpforms_process_validate_email` action.
 *
 * WPForms' own checks run first: required, email syntax, confirmation match
 * and its allowlist/denylist. This class skips a field that already has an
 * error, and empty values.
 */
final class Validation {

	const RESULT_VALID    = 'valid';
	const RESULT_INVALID  = 'invalid';
	const RESULT_BLOCKED  = 'blocked';
	const RESULT_REJECTED = 'rejected';

	/**
	 * Validates one Email field.
	 *
	 * @param int|string $field_id     Field ID.
	 * @param mixed      $field_submit Submitted value: a string, or an array with
	 *                                 `primary` and `secondary` when the field
	 *                                 has email confirmation.
	 * @param array      $form_data    Form data and settings.
	 * @return void
	 */
	public static function validate( $field_id, $field_submit, $form_data ) {
		if ( ! is_array( $form_data ) || empty( $form_data['fields'][ $field_id ] ) || ! is_array( $form_data['fields'][ $field_id ] ) ) {
			return;
		}

		$field = $form_data['fields'][ $field_id ];

		if ( empty( $field[ Field_Options::BUSINESS_ONLY ] ) ) {
			return;
		}

		$process = wpforms()->obj( 'process' );
		$form_id = isset( $form_data['id'] ) ? (int) $form_data['id'] : 0;

		if ( ! $process || ! empty( $process->errors[ $form_id ][ $field_id ] ) ) {
			return;
		}

		$value = is_array( $field_submit ) ? ( isset( $field_submit['primary'] ) ? $field_submit['primary'] : '' ) : $field_submit;
		$check = self::check( $value, $form_id, (int) $field_id, $field );

		if ( null === $check ) {
			return;
		}

		if ( '' !== $check['message'] ) {
			$process->errors[ $form_id ][ $field_id ] = esc_html( $check['message'] );
		}

		/**
		 * Fires once after an Email field with Business Email Only is checked.
		 *
		 * Does not fire for empty values or fields WPForms already rejected.
		 * Use it for logging or integrations; it cannot change the result. The
		 * submitted email address is never passed.
		 *
		 * @since 1.0.0
		 *
		 * @param string $domain   Normalized domain, or an empty string for `invalid`.
		 * @param string $status   `valid`, `invalid`, `blocked` or `rejected`.
		 * @param int    $form_id  Form ID.
		 * @param int    $field_id Field ID.
		 */
		do_action( 'befwpf_after_validate_business_email', $check['domain'], $check['result'], $form_id, (int) $field_id );
	}

	/**
	 * Runs the check for a submitted value.
	 *
	 * Independent of WPForms objects so it can be tested on its own.
	 *
	 * @param mixed $value    Submitted value.
	 * @param int   $form_id  Form ID.
	 * @param int   $field_id Field ID.
	 * @param array $field    Field settings.
	 * @return array{result: string, domain: string, message: string}|null
	 *         Null for an empty value. `message` is empty when valid.
	 */
	public static function check( $value, $form_id, $field_id, array $field ) {
		Domain_Rules::remember_field( $form_id, $field_id, $field );

		$check = Domain_Rules::checker()->check( $value, false, $form_id, $field_id );

		if ( null === $check ) {
			return null;
		}

		switch ( $check['result'] ) {
			case self::RESULT_VALID:
				return self::outcome( self::RESULT_VALID, $check['domain'], '' );

			case self::RESULT_INVALID:
				$type = Messages::INVALID;
				break;

			case self::RESULT_BLOCKED:
				$type = Messages::BLOCKED;
				break;

			default:
				$type = Messages::VALIDATION;
		}

		return self::outcome(
			$check['result'],
			$check['domain'],
			Messages::get( $type, $check['email'], $check['domain'], $form_id, $field_id, $field )
		);
	}

	/**
	 * Builds a check outcome.
	 *
	 * @param string $result  Result code.
	 * @param string $domain  Normalized domain or empty string.
	 * @param string $message Error message or empty string.
	 * @return array{result: string, domain: string, message: string}
	 */
	private static function outcome( $result, $domain, $message ) {
		return array(
			'result'  => $result,
			'domain'  => $domain,
			'message' => $message,
		);
	}
}
