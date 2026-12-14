<?php
/**
 * Domain rule resolver.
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
 * Builds the global, form and field domain lists and decides whether a domain
 * is allowed, blocked or has no rule.
 *
 * Scopes are checked from most to least specific: field, form, global. Within
 * a scope, an allowed domain wins over a blocked domain. The first explicit
 * decision is returned.
 *
 * The lists come from a provider callback, so each plugin can apply its own
 * hooks and settings:
 *
 *     function ( array $defaults, string $type, string $scope, int $form_id, string $field_key ): array
 *
 * `$type` is `allowed` or `blocked`; `$scope` is `field`, `form` or `global`.
 * `$defaults` is the predefined list for the global blocked list and empty
 * otherwise. If the provider returns something other than an array, the
 * defaults are used, so a coding mistake cannot unblock every domain.
 */
final class Domain_Rule_Resolver {

	const ALLOWED = 'allowed';
	const BLOCKED = 'blocked';
	const NO_RULE = 'no_rule';

	/**
	 * List provider.
	 *
	 * @var callable
	 */
	private $provider;

	/**
	 * Lookup tables built so far, keyed by cache key.
	 *
	 * @var array<string, array<string, true>>
	 */
	private $cache = array();

	/**
	 * Constructor.
	 *
	 * @param callable $provider List provider. See the class description.
	 */
	public function __construct( callable $provider ) {
		$this->provider = $provider;
	}

	/**
	 * Resolves the rule for a domain.
	 *
	 * @param string     $domain    Normalized domain.
	 * @param int        $form_id   Form ID.
	 * @param string|int $field_key Field name or ID.
	 * @return array{decision: string, scope: string, domain: string}
	 */
	public function resolve( $domain, $form_id, $field_key ) {
		$form_id   = (int) $form_id;
		$field_key = (string) $field_key;

		foreach ( array( 'field', 'form', 'global' ) as $scope ) {
			if ( isset( $this->get_list( self::ALLOWED, $scope, $form_id, $field_key )[ $domain ] ) ) {
				return self::result( self::ALLOWED, $scope, $domain );
			}

			if ( isset( $this->get_list( self::BLOCKED, $scope, $form_id, $field_key )[ $domain ] ) ) {
				return self::result( self::BLOCKED, $scope, $domain );
			}
		}

		return self::result( self::NO_RULE, 'none', $domain );
	}

	/**
	 * Clears the lists built so far.
	 *
	 * @return void
	 */
	public function reset() {
		$this->cache = array();
	}

	/**
	 * Returns the lookup table for one list, building it once.
	 *
	 * @param string $type      `allowed` or `blocked`.
	 * @param string $scope     `global`, `form` or `field`.
	 * @param int    $form_id   Form ID.
	 * @param string $field_key Field name or ID.
	 * @return array<string, true>
	 */
	private function get_list( $type, $scope, $form_id, $field_key ) {
		switch ( $scope ) {
			case 'field':
				$key = "field|{$type}|{$form_id}|{$field_key}";
				break;
			case 'form':
				$key = "form|{$type}|{$form_id}";
				break;
			default:
				$key = "global|{$type}";
		}

		if ( ! isset( $this->cache[ $key ] ) ) {
			$this->cache[ $key ] = $this->build_list( $type, $scope, $form_id, $field_key );
		}

		return $this->cache[ $key ];
	}

	/**
	 * Asks the provider for a list and returns a normalized lookup table.
	 *
	 * @param string $type      `allowed` or `blocked`.
	 * @param string $scope     `global`, `form` or `field`.
	 * @param int    $form_id   Form ID.
	 * @param string $field_key Field name or ID.
	 * @return array<string, true>
	 */
	private function build_list( $type, $scope, $form_id, $field_key ) {
		$is_default_blocked = ( 'global' === $scope && self::BLOCKED === $type );
		$defaults           = $is_default_blocked ? Blocked_Domains::get() : array();

		$domains = call_user_func( $this->provider, $defaults, $type, $scope, $form_id, $field_key );

		if ( ! is_array( $domains ) ) {
			$domains = $defaults;
		}

		// The predefined list is already normalized; skip the work if unchanged.
		if ( $is_default_blocked && $domains === $defaults ) {
			return array_fill_keys( $defaults, true );
		}

		return Domain_Validator::to_lookup( $domains );
	}

	/**
	 * Builds a resolver result.
	 *
	 * @param string $decision `allowed`, `blocked` or `no_rule`.
	 * @param string $scope    `field`, `form`, `global` or `none`.
	 * @param string $domain   Normalized domain.
	 * @return array{decision: string, scope: string, domain: string}
	 */
	private static function result( $decision, $scope, $domain ) {
		return array(
			'decision' => $decision,
			'scope'    => $scope,
			'domain'   => $domain,
		);
	}
}
