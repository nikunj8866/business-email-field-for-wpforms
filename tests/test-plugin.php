<?php
/**
 * Tests for Plugin and Field_Options.
 *
 * @package BusinessEmailFieldForWPForms
 */

use BusinessEmailFieldForWPForms\Field_Options;
use BusinessEmailFieldForWPForms\Plugin;
use PHPUnit\Framework\TestCase;

/**
 * Hook registration, class loading and builder options.
 */
class Test_Plugin extends TestCase {

	/**
	 * Resets hooks.
	 */
	protected function setUp(): void {
		befwpf_test_reset_hooks();
	}

	/**
	 * With WPForms active, the integration hooks are registered.
	 */
	public function test_registers_hooks() {
		Plugin::register();

		$hooks = $GLOBALS['befwpf_test_hooks'];

		$this->assertArrayHasKey( 10, $hooks['wpforms_field_options_bottom_basic-options'] );
		$this->assertArrayHasKey( 10, $hooks['wpforms_field_options_bottom_advanced-options'] );
		$this->assertArrayHasKey( 10, $hooks['wpforms_settings_defaults'] );
		$this->assertSame( 3, $hooks['wpforms_process_validate_email'][20][0][1] );
		$this->assertArrayNotHasKey( 'admin_notices', $hooks );
	}

	/**
	 * The autoloader loads plugin and core classes and ignores others.
	 */
	public function test_autoload() {
		$this->assertTrue( class_exists( 'BusinessEmailFieldForWPForms\Core\Email_Checker' ) );
		$this->assertTrue( class_exists( 'BusinessEmailFieldForWPForms\Messages' ) );
		$this->assertFalse( class_exists( 'BusinessEmailFieldForWPForms\Nope\Messages' ) );
		$this->assertFalse( class_exists( 'BusinessEmailFieldForWPForms\Missing_Class' ) );
		$this->assertFalse( class_exists( 'BusinessEmailFieldForWPForms\Core\..\Plugin' ) );
	}

	/**
	 * The dependency notice is escaped and shown only to users who can activate plugins.
	 */
	public function test_dependency_notice() {
		$GLOBALS['befwpf_test_can'] = false;
		ob_start();
		Plugin::dependency_notice();
		$this->assertSame( '', ob_get_clean() );

		$GLOBALS['befwpf_test_can'] = true;
		ob_start();
		Plugin::dependency_notice();
		$html                       = ob_get_clean();
		$GLOBALS['befwpf_test_can'] = false;

		$this->assertStringContainsString( 'requires WPForms version 1.9.1 or later. You have version 2.0.5.3.', $html );
		$this->assertStringStartsWith( '<div class="notice notice-error"><p>', $html );
	}

	/**
	 * The toggle is added to Email fields only, and reflects the saved value.
	 */
	public function test_basic_option_toggle() {
		$other = new WPForms_Test_Field( 'text' );
		Field_Options::render_basic( array( 'type' => 'text' ), $other );
		$this->assertSame( array(), $other->calls );

		$field = new WPForms_Test_Field( 'email' );
		ob_start();
		Field_Options::render_basic(
			array(
				'type'                 => 'email',
				'befwpf_business_only' => '1',
			),
			$field
		);
		$html = ob_get_clean();

		$this->assertSame( 'toggle', $field->calls[0][0] );
		$this->assertSame( 'befwpf_business_only', $field->calls[0][1]['slug'] );
		$this->assertSame( '1', $field->calls[0][1]['value'] );
		$this->assertFalse( $field->calls[0][2] );
		$this->assertSame( array( 'row', true ), array( $field->calls[1][0], $field->calls[1][2] ) );
		$this->assertStringContainsString( '<row data-slug="befwpf_business_only"><toggle', $html );

		$field = new WPForms_Test_Field( 'email' );
		ob_start();
		Field_Options::render_basic( array( 'type' => 'email' ), $field );
		ob_end_clean();
		$this->assertSame( '0', $field->calls[0][1]['value'] );
	}

	/**
	 * The advanced options escape saved values.
	 */
	public function test_advanced_options_escape_values() {
		$field = new WPForms_Test_Field( 'email' );
		ob_start();
		Field_Options::render_advanced(
			array(
				'type'                   => 'email',
				'befwpf_allowed_domains' => "gmail.com\n</textarea><script>",
				'befwpf_message'         => 'Work "only"',
			),
			$field
		);
		$html = ob_get_clean();

		$options = array_column( $field->calls, 0 );
		$this->assertSame( array( 'label', 'textarea', 'row', 'label', 'text', 'row' ), $options );
		$this->assertSame( "gmail.com\n&lt;/textarea&gt;&lt;script&gt;", $field->calls[1][1]['value'] );
		$this->assertSame( 'Work "only"', $field->calls[4][1]['value'] );
		$this->assertStringNotContainsString( '<script>', $html );
	}

	/**
	 * The "Go Pro" link is registered and added after the existing links.
	 */
	public function test_go_pro_link() {
		Plugin::register();
		$this->assertArrayHasKey( 'plugin_action_links_' . plugin_basename( BEFWPF_PLUGIN_FILE ), $GLOBALS['befwpf_test_hooks'] );

		$links = Plugin::action_links( array( 'deactivate' => '<a href="#">Deactivate</a>' ) );

		$this->assertCount( 2, $links );
		$this->assertSame( '<a href="#">Deactivate</a>', $links['deactivate'] );
		$this->assertSame(
			'<a href="' . Plugin::PRO_URL . '" target="_blank" rel="noopener noreferrer">Go Pro<span class="screen-reader-text"> (opens in a new tab)</span></a>',
			$links[0]
		);
		$this->assertSame( 'oops', Plugin::action_links( 'oops' ) );
	}

	/**
	 * Sites that already have Pro get no link.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_no_link_with_pro() {
		define( 'BEPRO_VERSION', '1.2.0' );

		$this->assertSame( array( 'a' ), Plugin::action_links( array( 'a' ) ) );
	}
}
