<?php
/**
 * Tests for Validation and Domain_Rules.
 *
 * @package BusinessEmailFieldForWPForms
 */

use BusinessEmailFieldForWPForms\Domain_Rules;
use BusinessEmailFieldForWPForms\Validation;
use PHPUnit\Framework\TestCase;

/**
 * Submission checks through the wpforms_process_validate_email action.
 */
class Test_Validation extends TestCase {

	const BLOCKED_MESSAGE = 'Please use your business email address. Personal email providers are not accepted.';

	/**
	 * Resets hooks, WPForms state and cached lists.
	 */
	protected function setUp(): void {
		befwpf_test_reset_hooks();
		befwpf_test_reset_wpforms();
		Domain_Rules::reset();
	}

	/**
	 * Builds form data with one Email field.
	 *
	 * @param array $settings Extra field settings.
	 * @return array
	 */
	private function form( array $settings = array( 'befwpf_business_only' => '1' ) ) {
		return array(
			'id'     => 42,
			'fields' => array(
				3 => array_merge(
					array(
						'id'   => '3',
						'type' => 'email',
					),
					$settings
				),
			),
		);
	}

	/**
	 * Runs validation and returns the field error, or null.
	 *
	 * @param mixed $value     Submitted value.
	 * @param array $form_data Form data.
	 * @return string|null
	 */
	private function submit( $value, $form_data = null ) {
		Validation::validate( '3', $value, $form_data ?? $this->form() );

		return wpforms()->process->errors[42]['3'] ?? null;
	}

	/**
	 * Personal and temporary domains get the error; business domains pass.
	 */
	public function test_blocks_personal_domains_only() {
		$this->assertSame( self::BLOCKED_MESSAGE, $this->submit( 'jane@gmail.com' ) );

		befwpf_test_reset_wpforms();
		$this->assertSame( self::BLOCKED_MESSAGE, $this->submit( 'x@MAILINATOR.com' ) );

		befwpf_test_reset_wpforms();
		$this->assertNull( $this->submit( 'jane@acme.example' ) );
	}

	/**
	 * Fields without the option, and other fields, are not checked.
	 */
	public function test_ignores_fields_without_the_option() {
		$this->assertNull( $this->submit( 'jane@gmail.com', $this->form( array() ) ) );
		$this->assertNull( $this->submit( 'jane@gmail.com', $this->form( array( 'befwpf_business_only' => '' ) ) ) );

		Validation::validate( '9', 'jane@gmail.com', $this->form() );
		$this->assertSame( array(), wpforms()->process->errors );
		$this->assertSame( array(), befwpf_test_calls( 'befwpf_after_validate_business_email' ) );
	}

	/**
	 * An error WPForms already set is kept, and nothing else runs.
	 */
	public function test_keeps_existing_wpforms_error() {
		wpforms()->process->errors[42]['3'] = 'The provided emails do not match.';

		$this->assertSame( 'The provided emails do not match.', $this->submit( 'jane@gmail.com' ) );
		$this->assertSame( array(), befwpf_test_calls( 'befwpf_after_validate_business_email' ) );
	}

	/**
	 * Empty values are left to WPForms' required check.
	 */
	public function test_empty_value_is_skipped() {
		$this->assertNull( $this->submit( '' ) );
		$this->assertNull( $this->submit( array( 'primary' => '' ) ) );
		$this->assertSame( array(), befwpf_test_calls( 'befwpf_after_validate_business_email' ) );
	}

	/**
	 * With email confirmation, the primary value is checked.
	 */
	public function test_confirmation_field_uses_primary() {
		$this->assertSame(
			self::BLOCKED_MESSAGE,
			$this->submit(
				array(
					'primary'   => 'jane@gmail.com',
					'secondary' => 'jane@gmail.com',
				)
			)
		);
	}

	/**
	 * Internationalized domains are checked as Punycode.
	 */
	public function test_internationalized_domain() {
		if ( ! function_exists( 'idn_to_ascii' ) ) {
			$this->markTestSkipped( 'Needs the intl extension.' );
		}

		$this->assertNull( $this->submit( 'jane@bücher.example' ) );
		$this->assertSame( array( 'xn--bcher-kva.example', 'valid', 42, 3 ), befwpf_test_calls( 'befwpf_after_validate_business_email' )[0] );
	}

	/**
	 * The field's Always Allow list accepts blocked domains.
	 */
	public function test_field_always_allow_setting() {
		$form = $this->form(
			array(
				'befwpf_business_only'   => '1',
				'befwpf_allowed_domains' => "Gmail.com\nnot a domain, partner.example",
			)
		);

		$this->assertNull( $this->submit( 'jane@gmail.com', $form ) );
		$this->assertSame( self::BLOCKED_MESSAGE, $this->submit( 'jane@yahoo.com', $form ) );
		$this->assertSame( array( array( 'gmail.com', 'partner.example' ), 42, 3 ), befwpf_test_calls( 'befwpf_field_allowed_domains' )[0] );
	}

	/**
	 * Domain list filters receive the documented arguments and change the result.
	 */
	public function test_domain_list_filters() {
		add_filter(
			'befwpf_form_allowed_domains',
			function ( $domains, $form_id ) {
				return 42 === $form_id ? array( 'yahoo.com' ) : $domains;
			},
			10,
			2
		);
		add_filter(
			'befwpf_field_blocked_domains',
			function () {
				return array( 'acme.example' );
			}
		);

		$this->assertNull( $this->submit( 'jane@yahoo.com' ) );

		befwpf_test_reset_wpforms();
		$this->assertSame( self::BLOCKED_MESSAGE, $this->submit( 'jane@acme.example' ) );

		$this->assertSame( array( array(), 42, 3 ), befwpf_test_calls( 'befwpf_field_blocked_domains' )[0] );
		$this->assertSame( array( array(), 42 ), befwpf_test_calls( 'befwpf_form_allowed_domains' )[0] );
	}

	/**
	 * The policy filter can reject an unblocked domain, with its own message.
	 */
	public function test_policy_filter_rejects() {
		add_filter(
			'befwpf_validate_business_email',
			function ( $is_valid, $email, $domain ) {
				return 'acme.example' !== $domain && $is_valid;
			},
			10,
			3
		);

		$this->assertSame( self::BLOCKED_MESSAGE, $this->submit( 'jane@acme.example' ) );
		$this->assertCount( 1, befwpf_test_calls( 'befwpf_validation_message' ) );
		$this->assertSame( array( 'rejected' ), array_column( befwpf_test_calls( 'befwpf_after_validate_business_email' ), 1 ) );
		$this->assertSame( array( true, 'jane@acme.example', 'acme.example', 42, 3 ), befwpf_test_calls( 'befwpf_validate_business_email' )[0] );
	}

	/**
	 * A value WPForms accepted but the core cannot parse gets the email message.
	 */
	public function test_unparseable_value_gets_invalid_message() {
		$GLOBALS['befwpf_test_settings']['validation-email'] = 'Custom invalid.';

		$this->assertSame( 'Custom invalid.', $this->submit( 'jane@localhost' ) );
		$this->assertSame( array( array( '', 'invalid', 42, 3 ) ), befwpf_test_calls( 'befwpf_after_validate_business_email' ) );
	}

	/**
	 * The after-validate action never receives the email address.
	 */
	public function test_action_receives_domain_not_email() {
		$this->submit( 'jane@gmail.com' );

		$this->assertSame( array( array( 'gmail.com', 'blocked', 42, 3 ) ), befwpf_test_calls( 'befwpf_after_validate_business_email' ) );
	}

	/**
	 * Messages are escaped for WPForms' error output.
	 */
	public function test_message_is_escaped() {
		add_filter(
			'befwpf_blocked_domain_message',
			function () {
				return 'Use a work address & "company" domain';
			}
		);

		$this->assertSame( 'Use a work address &amp; &quot;company&quot; domain', $this->submit( 'jane@gmail.com' ) );
	}
}
