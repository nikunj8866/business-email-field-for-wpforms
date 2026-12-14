<?php
/**
 * Business email check.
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
 * Runs the validation sequence for one submitted value and returns a result
 * code. Each plugin turns the result into its form plugin's error message.
 *
 * Sequence: empty value (required or skipped), email syntax, domain rules,
 * then the optional policy callback.
 */
final class Email_Checker {

	const RESULT_VALID    = 'valid';
	const RESULT_REQUIRED = 'required';
	const RESULT_INVALID  = 'invalid';
	const RESULT_BLOCKED  = 'blocked';
	const RESULT_REJECTED = 'rejected';

	/**
	 * Domain rules.
	 *
	 * @var Domain_Rule_Resolver
	 */
	private $resolver;

	/**
	 * Options for Domain_Validator::get_email_domain().
	 *
	 * @var array{is_email?: callable, allow_idn?: bool}
	 */
	private $domain_options;

	/**
	 * Final say on a syntactically valid email, or null.
	 *
	 * @var callable|null
	 */
	private $policy;

	/**
	 * Constructor.
	 *
	 * @param Domain_Rule_Resolver $resolver Domain rules.
	 * @param array                $options  Options:
	 *        `is_email`  Email syntax check. Default: WordPress `is_email()`.
	 *        `allow_idn` Accept internationalized domains (converted to Punycode). Default false.
	 *        `policy`    Callback that gets the final say on a syntactically
	 *                    valid email: `function ( bool $is_valid, string $email,
	 *                    string $domain, int $form_id, string $field_key ): bool`.
	 */
	public function __construct( Domain_Rule_Resolver $resolver, array $options = array() ) {
		$this->resolver       = $resolver;
		$this->domain_options = array_intersect_key( $options, array_flip( array( 'is_email', 'allow_idn' ) ) );
		$this->policy         = isset( $options['policy'] ) && is_callable( $options['policy'] ) ? $options['policy'] : null;
	}

	/**
	 * Returns the domain rules.
	 *
	 * @return Domain_Rule_Resolver
	 */
	public function resolver() {
		return $this->resolver;
	}

	/**
	 * Checks a submitted value.
	 *
	 * @param mixed      $value       Submitted value.
	 * @param bool       $is_required Whether the field is required.
	 * @param int        $form_id     Form ID.
	 * @param string|int $field_key   Field name or ID.
	 * @return array{result: string, domain: string, email: string}|null
	 *         Null for an empty optional field. `domain` is empty for
	 *         `required` and `invalid`; `email` is the trimmed value when it
	 *         is a string.
	 */
	public function check( $value, $is_required, $form_id, $field_key ) {
		if ( null === $value || '' === $value || ( is_string( $value ) && '' === trim( $value ) ) ) {
			return $is_required ? self::outcome( self::RESULT_REQUIRED, '', '' ) : null;
		}

		$email  = is_string( $value ) ? trim( $value ) : '';
		$domain = Domain_Validator::get_email_domain( $value, $this->domain_options );

		if ( '' === $domain ) {
			return self::outcome( self::RESULT_INVALID, '', $email );
		}

		$form_id   = (int) $form_id;
		$field_key = (string) $field_key;
		$rule      = $this->resolver->resolve( $domain, $form_id, $field_key );
		$is_valid  = Domain_Rule_Resolver::BLOCKED !== $rule['decision'];

		if ( null !== $this->policy ) {
			$is_valid = (bool) call_user_func( $this->policy, $is_valid, $email, $domain, $form_id, $field_key );
		}

		if ( $is_valid ) {
			return self::outcome( self::RESULT_VALID, $domain, $email );
		}

		$result = Domain_Rule_Resolver::BLOCKED === $rule['decision'] ? self::RESULT_BLOCKED : self::RESULT_REJECTED;

		return self::outcome( $result, $domain, $email );
	}

	/**
	 * Builds a check outcome.
	 *
	 * @param string $result Result code.
	 * @param string $domain Normalized domain or empty string.
	 * @param string $email  Trimmed email or empty string.
	 * @return array{result: string, domain: string, email: string}
	 */
	private static function outcome( $result, $domain, $email ) {
		return array(
			'result' => $result,
			'domain' => $domain,
			'email'  => $email,
		);
	}
}
