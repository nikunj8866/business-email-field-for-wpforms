<?php
/**
 * Tests for Messages.
 *
 * @package BusinessEmailFieldForWPForms
 */

use BusinessEmailFieldForWPForms\Messages;
use PHPUnit\Framework\TestCase;

/**
 * Message order, the Settings > Validation entry and message filters.
 */
class Test_Messages extends TestCase {

	/**
	 * Resets hooks and settings.
	 */
	protected function setUp(): void {
		befwpf_test_reset_hooks();
		befwpf_test_reset_wpforms();
	}

	/**
	 * The setting is added right after WPForms' Email Restricted message.
	 */
	public function test_setting_is_added_after_email_restricted() {
		$defaults = array(
			'general'    => array( 'a' => array() ),
			'validation' => array(
				'validation-email'            => array(),
				'validation-email-restricted' => array(),
				'validation-number'           => array(),
			),
		);

		$result = Messages::register_setting( $defaults );

		$this->assertSame(
			array( 'validation-email', 'validation-email-restricted', 'befwpf-validation-business-email', 'validation-number' ),
			array_keys( $result['validation'] )
		);
		$this->assertSame( 'text', $result['validation']['befwpf-validation-business-email']['type'] );
		$this->assertSame( Messages::get_default(), $result['validation']['befwpf-validation-business-email']['default'] );
		$this->assertSame( $defaults['general'], $result['general'] );
	}

	/**
	 * Without Email Restricted, the setting goes last; odd input is returned as is.
	 */
	public function test_setting_fallbacks() {
		$result = Messages::register_setting( array( 'validation' => array( 'x' => array() ) ) );
		$this->assertSame( array( 'x', 'befwpf-validation-business-email' ), array_keys( $result['validation'] ) );

		$this->assertSame( array( 'general' => array() ), Messages::register_setting( array( 'general' => array() ) ) );
		$this->assertSame( 'oops', Messages::register_setting( 'oops' ) );
	}

	/**
	 * Field message, then setting, then default.
	 */
	public function test_message_order() {
		$this->assertSame( Messages::get_default(), Messages::get_base_message( Messages::BLOCKED, array() ) );

		$GLOBALS['befwpf_test_settings']['befwpf-validation-business-email'] = ' Site <b>message</b> ';
		$this->assertSame( 'Site message', Messages::get_base_message( Messages::BLOCKED, array() ) );
		$this->assertSame( 'Site message', Messages::get_base_message( Messages::BLOCKED, array( 'befwpf_message' => '   ' ) ) );
		$this->assertSame( 'Field message', Messages::get_base_message( Messages::VALIDATION, array( 'befwpf_message' => 'Field message' ) ) );

		$GLOBALS['befwpf_test_settings']['befwpf-validation-business-email'] = '';
		$this->assertSame( Messages::get_default(), Messages::get_base_message( Messages::BLOCKED, array() ) );
	}

	/**
	 * Malformed values use WPForms' own email message.
	 */
	public function test_invalid_uses_wpforms_email_message() {
		$this->assertSame( 'Please enter a valid email address.', Messages::get_base_message( Messages::INVALID, array( 'befwpf_message' => 'Field message' ) ) );

		$GLOBALS['befwpf_test_settings']['validation-email'] = 'Bad email.';
		$this->assertSame( 'Bad email.', Messages::get_base_message( Messages::INVALID, array() ) );
	}

	/**
	 * Each type applies its own filter once, with the documented arguments.
	 */
	public function test_each_type_applies_its_filter() {
		$hooks = array(
			Messages::INVALID    => 'befwpf_invalid_email_message',
			Messages::BLOCKED    => 'befwpf_blocked_domain_message',
			Messages::VALIDATION => 'befwpf_validation_message',
		);

		foreach ( $hooks as $type => $hook ) {
			befwpf_test_reset_hooks();
			Messages::get( $type, 'jane@gmail.com', 'gmail.com', 42, 3, array() );

			foreach ( $hooks as $other ) {
				$this->assertCount( $other === $hook ? 1 : 0, befwpf_test_calls( $other ), "{$type}: {$other}" );
			}

			$this->assertSame( array( 'jane@gmail.com', 'gmail.com', 42, 3 ), array_slice( befwpf_test_calls( $hook )[0], 1 ) );
		}
	}

	/**
	 * Filter results are stripped of HTML; unusable results keep the base message.
	 */
	public function test_filter_results_are_cleaned() {
		$results = array(
			'<em>Work</em> email only' => 'Work email only',
			''                         => Messages::get_default(),
			'<b></b>'                  => Messages::get_default(),
		);

		foreach ( $results as $returned => $expected ) {
			befwpf_test_reset_hooks();
			add_filter(
				'befwpf_blocked_domain_message',
				function () use ( $returned ) {
					return $returned;
				}
			);

			$this->assertSame( $expected, Messages::get( Messages::BLOCKED, 'a@gmail.com', 'gmail.com', 1, 1, array() ) );
		}

		befwpf_test_reset_hooks();
		add_filter(
			'befwpf_blocked_domain_message',
			function () {
				return array( 'x' );
			}
		);
		$this->assertSame( Messages::get_default(), Messages::get( Messages::BLOCKED, 'a@gmail.com', 'gmail.com', 1, 1, array() ) );
	}
}
