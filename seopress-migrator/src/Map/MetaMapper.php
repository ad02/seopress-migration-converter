<?php
/**
 * Meta Mapper
 * Transforms post/term meta from Rank Math and Yoast to SEOPress
 *
 * @package SPM\Map
 */

namespace SPM\Map;

use SPM\Util\Config;
use SPM\Transform\Transformer;
use SPM\Util\Logger;

class MetaMapper {

	/**
	 * Logger instance
	 *
	 * @var Logger
	 */
	private $logger;

	/**
	 * Overwrite policy (fill-blanks or force)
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
		$this->logger            = $logger;
		$this->overwrite_policy  = $policy;
	}

	/**
	 * Map Rank Math post meta to SEOPress
	 *
	 * @param int $post_id Post ID
	 * @return array Mapped SEOPress meta
	 */
	public function map_rank_math_post( $post_id ) {
		$mappings     = Config::get_vendor_meta_mapping( 'rank_math', 'post' );
		$rank_math_meta = $this->get_post_vendor_meta( $post_id, 'rank_math_' );

		return $this->transform_meta( $post_id, $rank_math_meta, $mappings, 'rank_math', 'post' );
	}

	/**
	 * Map Rank Math term meta to SEOPress
	 *
	 * @param int $term_id Term ID
	 * @return array Mapped SEOPress meta
	 */
	public function map_rank_math_term( $term_id ) {
		$mappings    = Config::get_vendor_meta_mapping( 'rank_math', 'term' );
		$rank_math_meta = $this->get_term_vendor_meta( $term_id, 'rank_math_' );

		return $this->transform_meta( $term_id, $rank_math_meta, $mappings, 'rank_math', 'term' );
	}

	/**
	 * Map Yoast post meta to SEOPress
	 *
	 * @param int $post_id Post ID
	 * @return array Mapped SEOPress meta
	 */
	public function map_yoast_post( $post_id ) {
		$mappings = Config::get_vendor_meta_mapping( 'yoast', 'post' );
		$yoast_meta = $this->get_post_vendor_meta( $post_id, '_yoast_wpseo_' );

		return $this->transform_meta( $post_id, $yoast_meta, $mappings, 'yoast', 'post' );
	}

	/**
	 * Map Yoast term meta to SEOPress
	 *
	 * @param int $term_id Term ID
	 * @return array Mapped SEOPress meta
	 */
	public function map_yoast_term( $term_id ) {
		$mappings = Config::get_vendor_meta_mapping( 'yoast', 'term' );
		$yoast_meta = $this->get_term_vendor_meta( $term_id, '_yoast_wpseo_' );

		return $this->transform_meta( $term_id, $yoast_meta, $mappings, 'yoast', 'term' );
	}

	/**
	 * Get vendor-specific meta for a post
	 *
	 * @param int    $post_id Post ID
	 * @param string $prefix Meta key prefix (e.g., 'rank_math_', '_yoast_wpseo_')
	 * @return array Vendor meta key-value pairs
	 */
	private function get_post_vendor_meta( $post_id, $prefix ) {
		$all_meta = get_post_meta( $post_id );
		$vendor_meta = [];

		foreach ( $all_meta as $key => $values ) {
			if ( strpos( $key, $prefix ) === 0 ) {
				$vendor_meta[ $key ] = $values[0] ?? '';
			}
		}

		return $vendor_meta;
	}

	/**
	 * Get vendor-specific meta for a term
	 *
	 * @param int    $term_id Term ID
	 * @param string $prefix Meta key prefix
	 * @return array Vendor meta key-value pairs
	 */
	private function get_term_vendor_meta( $term_id, $prefix ) {
		$all_meta = get_term_meta( $term_id );
		$vendor_meta = [];

		foreach ( $all_meta as $key => $values ) {
			if ( strpos( $key, $prefix ) === 0 ) {
				$vendor_meta[ $key ] = $values[0] ?? '';
			}
		}

		return $vendor_meta;
	}

	/**
	 * Transform vendor meta to SEOPress format
	 *
	 * @param int    $object_id Post or term ID
	 * @param array  $vendor_meta Vendor meta data
	 * @param array  $mappings Mapping configuration
	 * @param string $vendor Vendor name (rank_math, yoast)
	 * @param string $type Type (post, term)
	 * @return array Mapped SEOPress meta
	 */
	private function transform_meta( $object_id, $vendor_meta, $mappings, $vendor, $type ) {
		$seopress_meta = [];
		$skipped_count = 0;
		$error_count = 0;

		foreach ( $mappings as $from_key => $mapping_config ) {
			// Skip if source data doesn't exist
			if ( ! isset( $vendor_meta[ $from_key ] ) || Transformer::is_empty_value( $vendor_meta[ $from_key ] ) ) {
				$skipped_count++;
				continue;
			}

			$source_value = $vendor_meta[ $from_key ];
			$to_keys      = (array) $mapping_config['to'];
			$data_type    = $mapping_config['type'] ?? 'string';
			$transform_fn = $mapping_config['transform'] ?? null;

			try {
				// Apply transformation if specified
				if ( $transform_fn && method_exists( Transformer::class, $transform_fn ) ) {
					$transformed_value = call_user_func(
						[ Transformer::class, $transform_fn ],
						$source_value
					);
				} else {
					$transformed_value = $source_value;
				}

				// Handle single or multiple destination keys
				if ( is_array( $transformed_value ) && count( $to_keys ) > 1 ) {
					// Multiple keys from single source (e.g., robots flags)
					$values = array_values( $transformed_value ); // Convert to numeric keys
					foreach ( $to_keys as $idx => $to_key ) {
						$value = $values[ $idx ] ?? null;
						if ( ! Transformer::is_empty_value( $value ) ) {
							$seopress_meta[ $to_key ] = Transformer::sanitize_meta_value( $value );
							$this->logger->log_post_meta(
								$object_id,
								$vendor,
								$from_key,
								$to_key,
								'migrated'
							);
						}
					}
				} else {
					// Single destination key
					$to_key = $to_keys[0];
					if ( ! Transformer::is_empty_value( $transformed_value ) ) {
						$seopress_meta[ $to_key ] = Transformer::sanitize_meta_value( $transformed_value );
						$this->logger->log_post_meta(
							$object_id,
							$vendor,
							$from_key,
							$to_key,
							'migrated'
						);
					}
				}
			} catch ( \Exception $e ) {
				$error_count++;
				$this->logger->log_post_meta(
					$object_id,
					$vendor,
					$from_key,
					implode( ',', $to_keys ),
					'error',
					$e->getMessage()
				);
			}
		}

		return [
			'meta'          => $seopress_meta,
			'migrated'      => count( $seopress_meta ),
			'skipped'       => $skipped_count,
			'errors'        => $error_count,
		];
	}

	/**
	 * Apply mapped meta to post
	 *
	 * @param int   $post_id Post ID
	 * @param array $meta_data Meta data to apply
	 * @return int Number of meta values saved
	 */
	public function apply_post_meta( $post_id, $meta_data ) {
		if ( empty( $meta_data ) ) {
			return 0;
		}

		$saved = 0;

		foreach ( $meta_data as $key => $value ) {
			// Check if should overwrite
			$existing = get_post_meta( $post_id, $key, true );

			if ( ! Transformer::should_overwrite( $existing, $value, $this->overwrite_policy ) ) {
				continue;
			}

			if ( update_post_meta( $post_id, $key, $value ) ) {
				$saved++;
			}
		}

		// Mark as migrated
		update_post_meta( $post_id, '_spm_migrated', current_time( 'mysql', true ) );

		return $saved;
	}

	/**
	 * Apply mapped meta to term
	 *
	 * @param int   $term_id Term ID
	 * @param array $meta_data Meta data to apply
	 * @return int Number of meta values saved
	 */
	public function apply_term_meta( $term_id, $meta_data ) {
		if ( empty( $meta_data ) ) {
			return 0;
		}

		$saved = 0;

		foreach ( $meta_data as $key => $value ) {
			// Check if should overwrite
			$existing = get_term_meta( $term_id, $key, true );

			if ( ! Transformer::should_overwrite( $existing, $value, $this->overwrite_policy ) ) {
				continue;
			}

			if ( update_term_meta( $term_id, $key, $value ) ) {
				$saved++;
			}
		}

		// Mark as migrated
		update_term_meta( $term_id, '_spm_migrated', current_time( 'mysql', true ) );

		return $saved;
	}

	/**
	 * Get all posts with vendor meta
	 *
	 * @param string $prefix Meta key prefix (rank_math_, _yoast_wpseo_)
	 * @param int    $limit Limit results
	 * @return array Post IDs
	 */
	public function get_posts_with_vendor_meta( $prefix, $limit = 999999 ) {
		global $wpdb;

		$results = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT DISTINCT post_id FROM {$wpdb->postmeta}
				 WHERE meta_key LIKE %s AND post_id > 0
				 ORDER BY post_id DESC
				 LIMIT %d",
				$prefix . '%',
				$limit
			)
		);

		return wp_list_pluck( $results, 'post_id' );
	}

	/**
	 * Get all terms with vendor meta
	 *
	 * @param string $prefix Meta key prefix
	 * @param int    $limit Limit results
	 * @return array Term IDs
	 */
	public function get_terms_with_vendor_meta( $prefix, $limit = 999999 ) {
		global $wpdb;

		$results = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT DISTINCT term_id FROM {$wpdb->termmeta}
				 WHERE meta_key LIKE %s AND term_id > 0
				 ORDER BY term_id DESC
				 LIMIT %d",
				$prefix . '%',
				$limit
			)
		);

		return wp_list_pluck( $results, 'term_id' );
	}

	/**
	 * Batch map posts
	 *
	 * @param array  $post_ids Post IDs to map
	 * @param string $vendor Vendor name (rank_math, yoast)
	 * @return array Results with counts
	 */
	public function batch_map_posts( $post_ids, $vendor ) {
		$total_migrated = 0;
		$total_skipped  = 0;
		$total_errors   = 0;

		foreach ( $post_ids as $post_id ) {
			if ( 'rank_math' === $vendor ) {
				$result = $this->map_rank_math_post( $post_id );
			} elseif ( 'yoast' === $vendor ) {
				$result = $this->map_yoast_post( $post_id );
			} else {
				continue;
			}

			$this->apply_post_meta( $post_id, $result['meta'] );

			$total_migrated += $result['migrated'];
			$total_skipped  += $result['skipped'];
			$total_errors   += $result['errors'];
		}

		return [
			'migrated' => $total_migrated,
			'skipped'  => $total_skipped,
			'errors'   => $total_errors,
		];
	}

	/**
	 * Batch map terms
	 *
	 * @param array  $term_ids Term IDs to map
	 * @param string $vendor Vendor name (rank_math, yoast)
	 * @return array Results with counts
	 */
	public function batch_map_terms( $term_ids, $vendor ) {
		$total_migrated = 0;
		$total_skipped  = 0;
		$total_errors   = 0;

		foreach ( $term_ids as $term_id ) {
			if ( 'rank_math' === $vendor ) {
				$result = $this->map_rank_math_term( $term_id );
			} elseif ( 'yoast' === $vendor ) {
				$result = $this->map_yoast_term( $term_id );
			} else {
				continue;
			}

			$this->apply_term_meta( $term_id, $result['meta'] );

			$total_migrated += $result['migrated'];
			$total_skipped  += $result['skipped'];
			$total_errors   += $result['errors'];
		}

		return [
			'migrated' => $total_migrated,
			'skipped'  => $total_skipped,
			'errors'   => $total_errors,
		];
	}

	/**
	 * Check if post has been migrated
	 *
	 * @param int $post_id Post ID
	 * @return bool True if already migrated
	 */
	public function is_post_migrated( $post_id ) {
		return ! empty( get_post_meta( $post_id, '_spm_migrated', true ) );
	}

	/**
	 * Check if term has been migrated
	 *
	 * @param int $term_id Term ID
	 * @return bool True if already migrated
	 */
	public function is_term_migrated( $term_id ) {
		return ! empty( get_term_meta( $term_id, '_spm_migrated', true ) );
	}
}
