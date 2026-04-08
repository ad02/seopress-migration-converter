<?php
/**
 * Options Mapper
 * Transforms global settings from Rank Math and Yoast to SEOPress
 *
 * @package SPM\Map
 */

namespace SPM\Map;

use SPM\Util\Config;
use SPM\Transform\Transformer;
use SPM\Util\Logger;

class OptionsMapper {

	/**
	 * Logger instance
	 *
	 * @var Logger
	 */
	private $logger;

	/**
	 * Overwrite policy
	 *
	 * @var string
	 */
	private $overwrite_policy = 'fill-blanks';

	/**
	 * Constructor
	 *
	 * @param Logger $logger Logger instance
	 * @param string $policy Overwrite policy
	 */
	public function __construct( Logger $logger, $policy = 'fill-blanks' ) {
		$this->logger           = $logger;
		$this->overwrite_policy = $policy;
	}

	/**
	 * Map all Rank Math options to SEOPress
	 *
	 * @return array Mapped options and results
	 */
	public function map_rank_math_options() {
		$mappings = Config::get_vendor_options_mapping( 'rank_math' );
		return $this->map_vendor_options( $mappings, 'rank_math' );
	}

	/**
	 * Map all Yoast options to SEOPress
	 *
	 * @return array Mapped options and results
	 */
	public function map_yoast_options() {
		$mappings = Config::get_vendor_options_mapping( 'yoast' );
		return $this->map_vendor_options( $mappings, 'yoast' );
	}

	/**
	 * Map vendor options to SEOPress
	 *
	 * @param array  $mappings Option mappings from config
	 * @param string $vendor Vendor name
	 * @return array Results with mapped options
	 */
	private function map_vendor_options( $mappings, $vendor ) {
		$seopress_options = [];
		$migrated_count   = 0;
		$skipped_count    = 0;
		$error_count      = 0;

		foreach ( $mappings as $config_key => $mapping_config ) {
			try {
				$from_option = $mapping_config['from'];
				$from_key    = $mapping_config['from_key'] ?? null;
				$to_option   = $mapping_config['to'];
				$data_type   = $mapping_config['type'] ?? 'string';
				$transform_fn = $mapping_config['transform'] ?? null;

				// Get source value
				$source_value = $this->get_option_value( $from_option, $from_key );

				if ( Transformer::is_empty_value( $source_value ) ) {
					$skipped_count++;
					continue;
				}

				// Apply transformation
				$transformed_value = $source_value;
				if ( $transform_fn && method_exists( Transformer::class, $transform_fn ) ) {
					// For template translation, pass the template mappings
					if ( 'translate_template_variables' === $transform_fn ) {
						$template_mappings = Config::get_vendor_templates( $vendor );
						$transformed_value = Transformer::translate_template_variables( $source_value, $template_mappings );
					} else {
						$transformed_value = call_user_func(
							[ Transformer::class, $transform_fn ],
							$source_value
						);
					}
				}

				if ( ! Transformer::is_empty_value( $transformed_value ) ) {
					$seopress_options[ $to_option ] = $transformed_value;
					$migrated_count++;

					$this->logger->log_option( $to_option, $vendor, 'migrated' );
				}
			} catch ( \Exception $e ) {
				$error_count++;
				$this->logger->log_option(
					$mapping_config['to'],
					$vendor,
					'error',
					$e->getMessage()
				);
			}
		}

		return [
			'options'   => $seopress_options,
			'migrated'  => $migrated_count,
			'skipped'   => $skipped_count,
			'errors'    => $error_count,
		];
	}

	/**
	 * Get option value, handling nested keys
	 *
	 * @param string $option_name Option name
	 * @param string $key Optional nested key
	 * @return mixed Option value
	 */
	private function get_option_value( $option_name, $key = null ) {
		$value = get_option( $option_name );

		if ( null === $key ) {
			return $value;
		}

		// Handle nested arrays/objects
		if ( is_array( $value ) && isset( $value[ $key ] ) ) {
			return $value[ $key ];
		}

		if ( is_object( $value ) && isset( $value->{$key} ) ) {
			return $value->{$key};
		}

		// Try dot notation (e.g., 'titles.homepage')
		if ( strpos( $key, '.' ) !== false ) {
			$keys = explode( '.', $key );
			$current = $value;

			foreach ( $keys as $k ) {
				if ( is_array( $current ) && isset( $current[ $k ] ) ) {
					$current = $current[ $k ];
				} elseif ( is_object( $current ) && isset( $current->{$k} ) ) {
					$current = $current->{$k};
				} else {
					return null;
				}
			}

			return $current;
		}

		return null;
	}

	/**
	 * Apply mapped options to SEOPress
	 *
	 * @param array $options Options to apply
	 * @return int Number of options saved
	 */
	public function apply_options( $options ) {
		if ( empty( $options ) ) {
			return 0;
		}

		$saved = 0;

		foreach ( $options as $option_name => $value ) {
			// Check if should overwrite
			$existing = get_option( $option_name );

			if ( ! Transformer::should_overwrite( $existing, $value, $this->overwrite_policy ) ) {
				continue;
			}

			if ( update_option( $option_name, $value ) ) {
				$saved++;
			}
		}

		// Mark options as migrated
		update_option( 'spm_migrated_options_version', SPM_VERSION );
		update_option( 'spm_migrated_options_time', current_time( 'mysql', true ) );

		return $saved;
	}

	/**
	 * Map sitemap settings
	 *
	 * @param string $vendor Vendor name (rank_math, yoast)
	 * @return array Sitemap configuration
	 */
	public function map_sitemap_settings( $vendor ) {
		$sitemap_config = [];

		if ( 'rank_math' === $vendor ) {
			$rm_sitemap = get_option( 'rank-math-options-sitemap' );

			if ( is_array( $rm_sitemap ) ) {
				// Enable sitemap
				if ( ! empty( $rm_sitemap['enabled'] ) ) {
					$sitemap_config['seopress_xml_sitemap_enabled'] = '1';
				}

				// Post types
				if ( ! empty( $rm_sitemap['post_types'] ) ) {
					$sitemap_config['seopress_xml_sitemap_post_types'] = $rm_sitemap['post_types'];
				}

				// Taxonomies
				if ( ! empty( $rm_sitemap['taxonomies'] ) ) {
					$sitemap_config['seopress_xml_sitemap_taxonomies'] = $rm_sitemap['taxonomies'];
				}
			}
		} elseif ( 'yoast' === $vendor ) {
			$yoast_xml = get_option( 'wpseo_xml' );

			if ( is_array( $yoast_xml ) ) {
				// Enable sitemap
				if ( ! empty( $yoast_xml['enablexmlsitemap'] ) ) {
					$sitemap_config['seopress_xml_sitemap_enabled'] = '1';
				}
			}
		}

		// Always enable sitemap if we found any config
		if ( ! empty( $sitemap_config ) ) {
			$sitemap_config['seopress_xml_sitemap_enabled'] = '1';
		}

		return $sitemap_config;
	}

	/**
	 * Get all vendor options (discovery)
	 *
	 * @param string $vendor_option_prefix Option name prefix (e.g., 'rank-math', 'wpseo')
	 * @return array All options matching prefix
	 */
	public function discover_vendor_options( $vendor_option_prefix ) {
		global $wpdb;

		$results = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT option_name, option_value FROM {$wpdb->options}
				 WHERE option_name LIKE %s
				 LIMIT 100",
				$vendor_option_prefix . '%'
			)
		);

		$options = [];
		foreach ( $results as $row ) {
			$options[ $row->option_name ] = maybe_unserialize( $row->option_value );
		}

		return $options;
	}

	/**
	 * Check if options have been migrated
	 *
	 * @return bool True if options already migrated
	 */
	public function are_options_migrated() {
		return ! empty( get_option( 'spm_migrated_options_version' ) );
	}

	/**
	 * Get migration timestamp for options
	 *
	 * @return string|null Migration timestamp or null
	 */
	public function get_migration_timestamp() {
		return get_option( 'spm_migrated_options_time' );
	}

	/**
	 * Validate template variable translations
	 *
	 * @param string $template Template string
	 * @param string $vendor Vendor name
	 * @return array Validation result with unknown tokens
	 */
	public function validate_template( $template, $vendor ) {
		$mappings = Config::get_vendor_templates( $vendor );
		$seopress_vars = Config::load( 'mapping.templates' )['seopress_variables'] ?? [];

		$unknown_tokens = [];
		$known_tokens = array_values( $mappings );

		// Find variables in template
		if ( 'rank_math' === $vendor ) {
			// Rank Math uses %variable%
			preg_match_all( '/%([a-zA-Z_]+)%/', $template, $matches );
		} else {
			// Yoast uses %%variable%%
			preg_match_all( '/%%([a-zA-Z_]+)%%/', $template, $matches );
		}

		// Check if all found tokens are in our mappings
		foreach ( $matches[0] as $token ) {
			if ( ! in_array( $token, array_keys( $mappings ), true ) ) {
				$unknown_tokens[] = $token;
			}
		}

		return [
			'valid'          => empty( $unknown_tokens ),
			'unknown_tokens' => $unknown_tokens,
			'translated'     => Transformer::translate_template_variables( $template, $mappings ),
		];
	}

	/**
	 * Get all mapped option keys for a vendor
	 *
	 * @param string $vendor Vendor name
	 * @return array List of mapped option keys
	 */
	public function get_mapped_option_keys( $vendor ) {
		$mappings = Config::get_vendor_options_mapping( $vendor );
		return array_keys( $mappings );
	}

	/**
	 * Batch migrate options
	 *
	 * @param array $vendors Array of vendor names to migrate
	 * @return array Complete migration results
	 */
	public function batch_migrate_options( $vendors = [ 'rank_math', 'yoast' ] ) {
		$all_options = [];
		$all_results = [
			'total_migrated' => 0,
			'total_skipped'  => 0,
			'total_errors'   => 0,
			'by_vendor'      => [],
		];

		foreach ( $vendors as $vendor ) {
			if ( 'rank_math' === $vendor ) {
				$result = $this->map_rank_math_options();
			} elseif ( 'yoast' === $vendor ) {
				$result = $this->map_yoast_options();
			} else {
				continue;
			}

			// Merge options
			$all_options = array_merge( $all_options, $result['options'] );

			// Track by vendor
			$all_results['by_vendor'][ $vendor ] = [
				'migrated' => $result['migrated'],
				'skipped'  => $result['skipped'],
				'errors'   => $result['errors'],
			];

			// Add to totals
			$all_results['total_migrated'] += $result['migrated'];
			$all_results['total_skipped']  += $result['skipped'];
			$all_results['total_errors']   += $result['errors'];
		}

		// Apply all options
		$saved = $this->apply_options( $all_options );

		$all_results['applied'] = $saved;
		$all_results['options'] = $all_options;

		return $all_results;
	}
}
