<?php
/**
 * Domain rules for WPForms forms.
 *
 * @package BusinessEmailFieldForWPForms
 */

namespace BusinessEmailFieldForWPForms;

use BusinessEmailFieldForWPForms\Core\Domain_Rule_Resolver;
use BusinessEmailFieldForWPForms\Core\Domain_Validator;
use BusinessEmailFieldForWPForms\Core\Email_Checker;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Connects the shared domain rules and email check to this plugin's hooks and
 * field settings.
 *
 * Scopes are checked from most to least specific: field, form, global. Within
 * a scope, an allowed domain wins over a blocked domain. Lists are built once
 * per request.
 */
final class Domain_Rules {

	/**
	 * Checker built for this request.
	 *
	 * @var Email_Checker|null
	 */
	private static $checker = null;

	/**
	 * "Always allow" domains from field settings, keyed "form_id|field_id".
	 *
	 * @var array<string, string[]>
	 */
	private static $field_allowed = array();

	/**
	 * Returns the email checker, building it on first use.
	 *
	 * @return Email_Checker
	 */
	public static function checker() {
		if ( null === self::$checker ) {
			self::$checker = new Email_Checker(
				new Domain_Rule_Resolver( array( __CLASS__, 'get_domains' ) ),
				array(
					// WPForms accepts internationalized domains and checks them as Punycode.
					'allow_idn' => true,
					'policy'    => array( __CLASS__, 'apply_policy' ),
				)
			);
		}

		return self::$checker;
	}

	/**
	 * Stores a field's "always allow" setting for the field-scope list.
	 *
	 * Call before checking a value of that field.
	 *
	 * @param int   $form_id  Form ID.
	 * @param int   $field_id Field ID.
	 * @param array $field    Field settings.
	 * @return void
	 */
	public static function remember_field( $form_id, $field_id, array $field ) {
		$text = isset( $field[ Field_Options::ALLOWED_DOMAINS ] ) ? $field[ Field_Options::ALLOWED_DOMAINS ] : '';

		self::$field_allowed[ (int) $form_id . '|' . (int) $field_id ] = Domain_Validator::parse_list( $text );
	}

	/**
	 * Resolves the rule for a domain.
	 *
	 * @param string $domain   Normalized domain.
	 * @param int    $form_id  Form ID.
	 * @param int    $field_id Field ID.
	 * @return array{decision: string, scope: string, domain: string}
	 */
	public static function resolve( $domain, $form_id, $field_id ) {
		return self::checker()->resolver()->resolve( $domain, $form_id, $field_id );
	}

	/**
	 * Clears lists and field settings stored during this request.
	 *
	 * Intended for tests and long-running processes.
	 *
	 * @return void
	 */
	public static function reset() {
		self::$checker       = null;
		self::$field_allowed = array();
	}

	/**
	 * Supplies a domain list through this plugin's settings and filters.
	 *
	 * @param string[] $defaults  Predefined list for the global blocked list, empty otherwise.
	 * @param string   $type      `allowed` or `blocked`.
	 * @param string   $scope     `field`, `form` or `global`.
	 * @param int      $form_id   Form ID.
	 * @param string   $field_key Field ID as a string.
	 * @return mixed Filtered list. The resolver ignores non-array values.
	 */
	public static function get_domains( $defaults, $type, $scope, $form_id, $field_key ) {
		$blocked  = ( Domain_Rule_Resolver::BLOCKED === $type );
		$field_id = (int) $field_key;

		switch ( $scope ) {
			case 'field':
				if ( $blocked ) {
					/**
					 * Filters the blocked domains for one field of one form.
					 *
					 * Runs once per request, form and field, during validation.
					 *
					 * @since 1.0.0
					 *
					 * @param string[] $domains  Domains. Empty by default.
					 * @param int      $form_id  Form ID.
					 * @param int      $field_id Field ID.
					 */
					return apply_filters( 'befwpf_field_blocked_domains', $defaults, $form_id, $field_id );
				}

				$key      = $form_id . '|' . $field_id;
				$defaults = isset( self::$field_allowed[ $key ] ) ? self::$field_allowed[ $key ] : array();

				/**
				 * Filters the allowed domains for one field of one form.
				 *
				 * Runs once per request, form and field, during validation.
				 *
				 * @since 1.0.0
				 *
				 * @param string[] $domains  Domains from the field's "Always Allow" setting.
				 * @param int      $form_id  Form ID.
				 * @param int      $field_id Field ID.
				 */
				return apply_filters( 'befwpf_field_allowed_domains', $defaults, $form_id, $field_id );

			case 'form':
				if ( $blocked ) {
					/**
					 * Filters the blocked domains for one form.
					 *
					 * Runs once per request and form, during validation.
					 *
					 * @since 1.0.0
					 *
					 * @param string[] $domains Domains. Empty by default.
					 * @param int      $form_id Form ID.
					 */
					return apply_filters( 'befwpf_form_blocked_domains', $defaults, $form_id );
				}

				/**
				 * Filters the allowed domains for one form.
				 *
				 * Runs once per request and form, during validation.
				 *
				 * @since 1.0.0
				 *
				 * @param string[] $domains Domains. Empty by default.
				 * @param int      $form_id Form ID.
				 */
				return apply_filters( 'befwpf_form_allowed_domains', $defaults, $form_id );

			default:
				if ( $blocked ) {
					/**
					 * Filters the global blocked domains: the predefined list of
					 * free, personal and temporary email domains.
					 *
					 * Runs once per request, during validation.
					 *
					 * @since 1.0.0
					 *
					 * @param string[] $domains Domains.
					 */
					return apply_filters( 'befwpf_blocked_domains', $defaults );
				}

				/**
				 * Filters the global allowed domains.
				 *
				 * Runs once per request, during validation.
				 *
				 * @since 1.0.0
				 *
				 * @param string[] $domains Domains. Empty by default.
				 */
				return apply_filters( 'befwpf_allowed_domains', $defaults );
		}
	}

	/**
	 * Gives the `befwpf_validate_business_email` filter the final say on a
	 * syntactically valid email.
	 *
	 * @param bool   $is_valid  Result of the domain rules.
	 * @param string $email     Submitted email address.
	 * @param string $domain    Normalized domain.
	 * @param int    $form_id   Form ID.
	 * @param string $field_key Field ID as a string.
	 * @return bool
	 */
	public static function apply_policy( $is_valid, $email, $domain, $form_id, $field_key ) {
		/**
		 * Filters the domain-policy result for a syntactically valid email.
		 *
		 * Runs after the domain rules are resolved, only for fields with
		 * Business Email Only turned on. It does not run for empty or
		 * malformed values, so it cannot make them valid.
		 *
		 * @since 1.0.0
		 *
		 * @param bool   $is_valid Result of the domain rules.
		 * @param string $email    Submitted email address.
		 * @param string $domain   Normalized domain.
		 * @param int    $form_id  Form ID.
		 * @param int    $field_id Field ID.
		 */
		return (bool) apply_filters( 'befwpf_validate_business_email', $is_valid, $email, $domain, $form_id, (int) $field_key );
	}
}
