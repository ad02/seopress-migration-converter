<?php
/**
 * Configuration Loader
 * Loads and caches JSON config files
 *
 * @package SPM\Util
 */

namespace SPM\Util;

class Config {

	/**
	 * Config cache
	 *
	 * @var array
	 */
	private static $cache = [];

	/**
	 * Load a config file
	 *
	 * @param string $config_name Config file name (without .json extension)
	 * @return array Config data or empty array if not found
	 */
	public static function load( $config_name ) {
		// Return from cache if available
		if ( isset( self::$cache[ $config_name ] ) ) {
			return self::$cache[ $config_name ];
		}

		$config_file = SPM_DIR . '/config/' . $config_name . '.json';

		if ( ! file_exists( $config_file ) ) {
			return [];
		}

		$contents = file_get_contents( $config_file );
		$config   = json_decode( $contents, true );

		if ( null === $config ) {
			return [];
		}

		// Cache it
		self::$cache[ $config_name ] = $config;

		return $config;
	}

	/**
	 * Get meta mappings
	 *
	 * @return array Meta mappings (rank_math, yoast, etc.)
	 */
	public static function get_meta_mappings() {
		return self::load( 'mapping.meta' );
	}

	/**
	 * Get template variable mappings
	 *
	 * @return array Template mappings
	 */
	public static function get_template_mappings() {
		return self::load( 'mapping.templates' );
	}

	/**
	 * Get options mappings
	 *
	 * @return array Options mappings
	 */
	public static function get_options_mappings() {
		return self::load( 'mapping.options' );
	}

	/**
	 * Get mapping for a specific vendor and type
	 *
	 * @param string $vendor Vendor name (rank_math, yoast)
	 * @param string $type   Type (post, term, etc.)
	 * @return array Mapping for vendor/type combination
	 */
	public static function get_vendor_meta_mapping( $vendor, $type = 'post' ) {
		$mappings = self::get_meta_mappings();

		return $mappings[ $vendor ][ $type ] ?? [];
	}

	/**
	 * Get options mapping for a vendor
	 *
	 * @param string $vendor Vendor name (rank_math, yoast)
	 * @return array Options mapping for vendor
	 */
	public static function get_vendor_options_mapping( $vendor ) {
		$mappings = self::get_options_mappings();

		return $mappings[ $vendor ] ?? [];
	}

	/**
	 * Get template translations for a vendor
	 *
	 * @param string $vendor Vendor name (rank_math, yoast)
	 * @return array Template translations
	 */
	public static function get_vendor_templates( $vendor ) {
		$mappings = self::get_template_mappings();
		$key      = $vendor . '_to_seopress';

		return $mappings[ $key ] ?? [];
	}

	/**
	 * Clear cache (useful for testing)
	 */
	public static function clear_cache() {
		self::$cache = [];
	}
}
