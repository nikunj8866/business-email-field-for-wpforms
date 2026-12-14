<?php
/**
 * Email and domain syntax checks.
 *
 * Copied from business-email-core 1.0.0 by its bin/sync.php. Do not edit
 * this copy; change business-email-core and sync again.
 *
 * @package BusinessEmailFieldForWPForms
 */

namespace BusinessEmailFieldForWPForms\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Validates email and domain syntax, normalizes domains and sanitizes domain
 * lists. Knows nothing about forms, rules or messages.
 */
final class Domain_Validator {

	/**
	 * Maximum length of an email address.
	 */
	const MAX_EMAIL_LENGTH = 254;

	/**
	 * Maximum length of a domain name.
	 */
	const MAX_DOMAIN_LENGTH = 253;

	/**
	 * Pattern for a lowercase ASCII domain name: two or more dot-separated
	 * labels of 1-63 letters, digits or inner hyphens, with a top-level
	 * domain that contains a letter.
	 */
	const DOMAIN_PATTERN = '/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+(?=[a-z0-9-]*[a-z])[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?$/D';

	/**
	 * Returns the normalized domain of a submitted email address.
	 *
	 * Checks, in order: type, length, non-ASCII characters in the domain,
	 * email syntax, and domain format.
	 *
	 * @param mixed                                        $email   Submitted value.
	 * @param array{is_email?: callable, allow_idn?: bool} $options Options:
	 *        `is_email`  Email syntax check. Default: WordPress `is_email()`.
	 *        `allow_idn` Convert an internationalized domain to Punycode when
	 *                    the intl extension is available, instead of treating
	 *                    it as invalid. Default false.
	 * @return string Normalized domain, or an empty string when the value is invalid.
	 */
	public static function get_email_domain( $email, array $options = array() ) {
		if ( ! is_string( $email ) || strlen( $email ) > self::MAX_EMAIL_LENGTH ) {
			return '';
		}

		$email = trim( $email );
		$at    = strrpos( $email, '@' );

		if ( false === $at ) {
			return '';
		}

		$domain = substr( $email, $at + 1 );

		if ( preg_match( '/[^\x00-\x7F]/', $domain ) ) {
			$domain = empty( $options['allow_idn'] ) ? '' : self::to_ascii( $domain );

			if ( '' === $domain ) {
				return '';
			}

			$email = substr( $email, 0, $at + 1 ) . $domain;

			if ( strlen( $email ) > self::MAX_EMAIL_LENGTH ) {
				return '';
			}
		}

		$is_email = isset( $options['is_email'] ) && is_callable( $options['is_email'] ) ? $options['is_email'] : 'is_email';

		if ( ! call_user_func( $is_email, $email ) ) {
			return '';
		}

		return self::normalize_domain( $domain );
	}

	/**
	 * Normalizes a domain and checks its format.
	 *
	 * Accepts ASCII domains only. Internationalized domains must be given in
	 * Punycode (`xn--`) form.
	 *
	 * @param mixed $domain Domain name.
	 * @return string Lowercase domain, or an empty string when the format is invalid.
	 */
	public static function normalize_domain( $domain ) {
		if ( ! is_string( $domain ) ) {
			return '';
		}

		$domain = strtolower( trim( $domain ) );

		if ( '' === $domain || strlen( $domain ) > self::MAX_DOMAIN_LENGTH ) {
			return '';
		}

		if ( ! preg_match( self::DOMAIN_PATTERN, $domain ) ) {
			return '';
		}

		return $domain;
	}

	/**
	 * Turns a list of domains into a lookup table keyed by normalized domain.
	 *
	 * Invalid and non-string entries are ignored.
	 *
	 * @param array<mixed> $domains Domain names.
	 * @return array<string, true>
	 */
	public static function to_lookup( array $domains ) {
		$lookup = array();

		foreach ( $domains as $domain ) {
			$domain = self::normalize_domain( $domain );

			if ( '' !== $domain ) {
				$lookup[ $domain ] = true;
			}
		}

		return $lookup;
	}

	/**
	 * Splits text with one domain per line (commas and spaces also separate
	 * entries) into a list of normalized domains. Invalid entries are dropped.
	 *
	 * Use it for domain lists that site owners type into a settings box.
	 *
	 * @param mixed $text Text.
	 * @return string[]
	 */
	public static function parse_list( $text ) {
		if ( ! is_string( $text ) ) {
			return array();
		}

		$entries = preg_split( '/[\s,;]+/', $text, -1, PREG_SPLIT_NO_EMPTY );

		return array_keys( self::to_lookup( false === $entries ? array() : $entries ) );
	}

	/**
	 * Converts an internationalized domain to Punycode.
	 *
	 * @param string $domain Domain with non-ASCII characters.
	 * @return string Punycode domain, or an empty string when it cannot be converted.
	 */
	private static function to_ascii( $domain ) {
		if ( ! function_exists( 'idn_to_ascii' ) || ! defined( 'INTL_IDNA_VARIANT_UTS46' ) ) {
			return '';
		}

		$ascii = idn_to_ascii( $domain, IDNA_NONTRANSITIONAL_TO_ASCII, INTL_IDNA_VARIANT_UTS46 );

		return is_string( $ascii ) ? $ascii : '';
	}
}
