<?php
/**
 * Predefined blocked-domain list.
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
 * Loads the predefined list of free, personal and temporary email domains.
 *
 * The list is about 37,000 domains, so it is loaded only when a value is
 * validated, and once per request.
 */
final class Blocked_Domains {

	/**
	 * Loaded list.
	 *
	 * @var string[]|null
	 */
	private static $domains = null;

	/**
	 * Returns the list: normalized, unique and sorted.
	 *
	 * @return string[]
	 */
	public static function get() {
		if ( null === self::$domains ) {
			$domains       = require __DIR__ . '/data/blocked-domains.php';
			self::$domains = is_array( $domains ) ? $domains : array();
		}

		return self::$domains;
	}
}
