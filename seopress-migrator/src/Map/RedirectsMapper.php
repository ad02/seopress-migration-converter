<?php
/**
 * Redirects Mapper
 * Transforms redirects from Rank Math and Redirection plugin to SEOPress
 *
 * @package SPM\Map
 */

namespace SPM\Map;

use SPM\Transform\Transformer;
use SPM\Util\Logger;

class RedirectsMapper {

	/**
	 * Logger instance
	 *
	 * @var Logger
	 */
	private $logger;

	/**
	 * Conflict resolution: prefer vendor or seopress
	 *
	 * @var string
	 */
	private $prefer = 'seopress';

	/**
	 * Constructor
	 *
	 * @param Logger $logger Logger instance
	 * @param string $prefer Prefer 'vendor' or 'seopress' on conflicts
	 */
	public function __construct( Logger $logger, $prefer = 'seopress' ) {
		$this->logger = $logger;
		$this->prefer = $prefer;
	}

	/**
	 * Get Rank Math redirects from database
	 *
	 * @param int $limit Limit number of redirects
	 * @return array Array of redirects
	 */
	public function get_rank_math_redirects( $limit = 999999 ) {
		global $wpdb;

		$table = $wpdb->prefix . 'rank_math_redirections';

		// Check if table exists
		if ( $wpdb->get_var( "SHOW TABLES LIKE '" . $table . "'" ) !== $table ) {
			return [];
		}

		// Get ALL redirects regardless of status (let migration logic filter if needed)
		// Note: Table name is not a placeholder, so we use direct string concatenation
		$results = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM " . $table . "
				 ORDER BY id DESC
				 LIMIT %d",
				$limit
			),
			ARRAY_A
		);

		return $results ?: [];
	}

	/**
	 * Get Redirection plugin redirects from database
	 *
	 * @param int $limit Limit number of redirects
	 * @return array Array of redirects
	 */
	public function get_redirection_redirects( $limit = 999999 ) {
		global $wpdb;

		$table = $wpdb->prefix . 'redirection_items';

		// Check if table exists
		if ( $wpdb->get_var( "SHOW TABLES LIKE '" . $table . "'" ) !== $table ) {
			return [];
		}

		// Get ALL redirects regardless of status (let migration logic filter if needed)
		// Note: Table name is not a placeholder, so we use direct string concatenation
		$results = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM " . $table . "
				 ORDER BY id DESC
				 LIMIT %d",
				$limit
			),
			ARRAY_A
		);

		return $results ?: [];
	}

	/**
	 * Transform Rank Math redirect to SEOPress format
	 *
	 * @param array $rm_redirect Rank Math redirect record
	 * @return array Transformed redirect ready for SEOPress
	 */
	public function transform_rank_math_redirect( $rm_redirect ) {
		// Handle sources - it's serialized data in Rank Math
		$source_url = '';
		if ( ! empty( $rm_redirect['sources'] ) ) {
			$sources = maybe_unserialize( $rm_redirect['sources'] );
			if ( is_array( $sources ) && ! empty( $sources ) ) {
				// Ensure the first element is a string, not an array
				$first = $sources[0];
				if ( is_array( $first ) ) {
					// If nested array, try to get the first value
					$first = reset( $first );
				}
				$source_url = (string) $first;
			} elseif ( is_string( $sources ) ) {
				$source_url = $sources;
			} else {
				// Handle other types (int, object, etc.)
				$source_url = (string) $sources;
			}
		}

		// Ensure post_title is always a string - WordPress will call trim() on it
		$post_title = ! empty( $source_url ) ? (string) $source_url : 'Imported redirect';

		$seopress_redirect = [
			'post_title'   => $post_title,
			'post_type'    => 'seopress_redirect',
			'post_status'  => 'publish',
			'post_content' => $this->build_redirect_description( $rm_redirect, 'rank_math' ),
			'meta_input'   => [
				'_spm_vendor_id' => 'rank_math_' . ( $rm_redirect['id'] ?? '' ),
				'_spm_vendor_hash' => md5( wp_json_encode( $rm_redirect ) ),
			],
		];

		// Map meta
		$seopress_redirect['meta_input']['_seopress_redirections_enabled'] = '1';
		$seopress_redirect['meta_input']['_seopress_redirections_type'] = 'redirect';

		// Handle source URLs (Rank Math uses 'sources' field, which is serialized)
		if ( ! empty( $source_url ) ) {
			$seopress_redirect['meta_input']['_seopress_redirections_value_from'] = $source_url;
		}

		// Handle destination URL (Rank Math uses 'url_to', not 'destination')
		if ( ! empty( $rm_redirect['url_to'] ) ) {
			$seopress_redirect['meta_input']['_seopress_redirections_value'] = $rm_redirect['url_to'];
		}

		// Handle HTTP status code (Rank Math uses 'header_code', not 'type')
		$code = $rm_redirect['header_code'] ?? 301;
		$seopress_redirect['meta_input']['_seopress_redirections_code'] = Transformer::normalize_redirect_code( $code );

		// Default to exact match since Rank Math stores matching type differently
		$seopress_redirect['meta_input']['_seopress_redirections_match'] = 'exact';

		return $seopress_redirect;
	}

	/**
	 * Transform Redirection plugin redirect to SEOPress format
	 *
	 * @param array $red_redirect Redirection plugin record
	 * @return array Transformed redirect ready for SEOPress
	 */
	public function transform_redirection_redirect( $red_redirect ) {
		// Ensure post_title is always a string - WordPress will call trim() on it
		$post_title = (string) ( $red_redirect['title'] ?? $red_redirect['url'] ?? 'Imported redirect' );

		$seopress_redirect = [
			'post_title'   => $post_title,
			'post_type'    => 'seopress_redirect',
			'post_status'  => 'publish',
			'post_content' => $this->build_redirect_description( $red_redirect, 'redirection' ),
			'meta_input'   => [
				'_spm_vendor_id' => 'redirection_' . ( $red_redirect['id'] ?? '' ),
				'_spm_vendor_hash' => md5( wp_json_encode( $red_redirect ) ),
			],
		];

		// Map meta
		$seopress_redirect['meta_input']['_seopress_redirections_enabled'] = '1';
		$seopress_redirect['meta_input']['_seopress_redirections_type'] = 'redirect';

		// Handle source URL
		if ( ! empty( $red_redirect['url'] ) ) {
			$seopress_redirect['meta_input']['_seopress_redirections_value_from'] = $red_redirect['url'];
		}

		// Handle destination URL
		if ( ! empty( $red_redirect['action_data'] ) ) {
			$seopress_redirect['meta_input']['_seopress_redirections_value'] = $red_redirect['action_data'];
		}

		// Handle regex
		if ( ! empty( $red_redirect['regex'] ) ) {
			$seopress_redirect['meta_input']['_seopress_redirections_regex'] = '1';
			$seopress_redirect['meta_input']['_seopress_redirections_match'] = 'regex';
		} else {
			$seopress_redirect['meta_input']['_seopress_redirections_match'] = 'exact';
		}

		// Handle HTTP status code from action_code
		$code = $red_redirect['action_code'] ?? 301;
		$seopress_redirect['meta_input']['_seopress_redirections_code'] = Transformer::normalize_redirect_code( $code );

		return $seopress_redirect;
	}

	/**
	 * Create SEOPress redirect post
	 *
	 * @param array $redirect_data Redirect data
	 * @return int|false Post ID on success, false on failure
	 */
	public function create_seopress_redirect( $redirect_data ) {
		// SEOPress stores redirects as custom posts (seopress_redirections CPT)
		// The source URL goes in post_title
		// The destination and settings go in post_meta

		// Verify we have required data
		$from = $redirect_data['meta_input']['_seopress_redirections_value_from'] ?? '';
		$to = $redirect_data['meta_input']['_seopress_redirections_value'] ?? '';

		if ( empty( $from ) || empty( $to ) ) {
			// Log validation failure with details
			$this->logger->log(
				'Redirect validation failed',
				'error',
				[
					'has_from' => ! empty( $from ),
					'has_to'   => ! empty( $to ),
					'from'     => $from ?: '(empty)',
					'to'       => $to ?: '(empty)',
				]
			);
			return false;
		}

		// Prepare post data - ensure post_title is always a string
		$post_data = [
			'post_title'   => (string) ( $redirect_data['post_title'] ?? $from ),
			'post_type'    => 'seopress_redirect', // Use the correct SEOPress CPT
			'post_status'  => 'publish',
			'post_content' => (string) ( $redirect_data['post_content'] ?? '' ),
		];

		// Insert the post
		$post_id = wp_insert_post( $post_data, true );

		if ( is_wp_error( $post_id ) ) {
			error_log( 'SPM: Failed to create redirect post: ' . $post_id->get_error_message() );
			return false;
		}

		// Add post meta fields for the redirect configuration
		if ( ! empty( $redirect_data['meta_input'] ) ) {
			foreach ( $redirect_data['meta_input'] as $key => $value ) {
				update_post_meta( $post_id, $key, $value );
			}
		}

		// Ensure redirect is enabled in SEOPress format
		update_post_meta( $post_id, '_seopress_redirections_enabled', 'yes' );

		// Ensure logged status is set
		if ( ! get_post_meta( $post_id, '_seopress_redirections_logged_status', true ) ) {
			update_post_meta( $post_id, '_seopress_redirections_logged_status', 'both' );
		}

		return $post_id;
	}

	/**
	 * Check if redirect already exists (by source URL)
	 *
	 * @param string $source_url Source URL to check
	 * @return int|false Post ID if exists, false otherwise
	 */
	public function redirect_exists( $source_url ) {
		// Check if redirect already exists in SEOPress custom posts
		global $wpdb;

		$post_id = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT post_id FROM {$wpdb->postmeta}
				 WHERE meta_key = '_seopress_redirections_value_from'
				 AND meta_value = %s
				 AND post_id IN (
					SELECT ID FROM {$wpdb->posts}
					WHERE post_type = 'seopress_redirect'
					AND post_status = 'publish'
				 )
				 LIMIT 1",
				$source_url
			)
		);

		return ! empty( $post_id );
	}

	/**
	 * Check if vendor redirect already imported
	 *
	 * @param string $vendor Vendor name
	 * @param string $vendor_id Vendor ID
	 * @return int|false Post ID if exists, false otherwise
	 */
	public function vendor_redirect_imported( $vendor, $vendor_id ) {
		// Check if vendor redirect already imported in SEOPress custom posts
		global $wpdb;

		$post_id = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT post_id FROM {$wpdb->postmeta}
				 WHERE meta_key = '_spm_vendor_id'
				 AND meta_value = %s
				 AND post_id IN (
					SELECT ID FROM {$wpdb->posts}
					WHERE post_type = 'seopress_redirect'
					AND post_status = 'publish'
				 )
				 LIMIT 1",
				$vendor . '_' . $vendor_id
			)
		);

		return ! empty( $post_id );
	}

	/**
	 * Migrate Rank Math redirects to SEOPress
	 *
	 * @param int $limit Limit redirects to migrate
	 * @return array Migration results
	 */
	public function migrate_rank_math_redirects( $limit = 999999 ) {
		$redirects = $this->get_rank_math_redirects( $limit );
		return $this->migrate_redirects_batch( $redirects, 'rank_math' );
	}

	/**
	 * Migrate Redirection plugin redirects to SEOPress
	 *
	 * @param int $limit Limit redirects to migrate
	 * @return array Migration results
	 */
	public function migrate_redirection_redirects( $limit = 999999 ) {
		$redirects = $this->get_redirection_redirects( $limit );
		return $this->migrate_redirects_batch( $redirects, 'redirection' );
	}

	/**
	 * Batch migrate redirects
	 *
	 * @param array  $redirects Redirects to migrate
	 * @param string $vendor Vendor name
	 * @return array Migration results
	 */
	private function migrate_redirects_batch( $redirects, $vendor ) {
		$migrated = 0;
		$skipped  = 0;
		$conflicts = 0;
		$errors   = 0;
		$details  = [];

		foreach ( $redirects as $redirect ) {
			try {
				// Check if already imported
				$vendor_id = $redirect['id'] ?? '';
				if ( $this->vendor_redirect_imported( $vendor, $vendor_id ) ) {
					$skipped++;
					$details[] = [
						'action' => 'skipped',
						'reason' => 'Already imported',
						'source' => $redirect['sources'] ?? $redirect['source'] ?? $redirect['url'] ?? '',
					];
					continue;
				}

				// Check for conflicts
				// Handle both Rank Math ('sources' - serialized) and Redirection ('url')
				$source_url = '';
				if ( 'rank_math' === $vendor ) {
					$sources = $redirect['sources'] ?? '';
					if ( ! empty( $sources ) ) {
						$sources_arr = maybe_unserialize( $sources );
						if ( is_array( $sources_arr ) && ! empty( $sources_arr ) ) {
							$source_url = $sources_arr[0];
						} elseif ( is_string( $sources_arr ) ) {
							$source_url = $sources_arr;
						}
					}
				} else {
					// Redirection plugin uses 'url'
					$source_url = $redirect['url'] ?? '';
				}

				$existing_id = $this->redirect_exists( $source_url );

				if ( $existing_id && 'vendor' === $this->prefer ) {
					$conflicts++;
					// Get destination URL based on vendor
					$dest_url = '';
					if ( 'rank_math' === $vendor ) {
						$dest_url = $redirect['url_to'] ?? '';
					} else {
						$dest_url = $redirect['action_data'] ?? '';
					}
					$this->logger->log_redirect(
						$source_url,
						$dest_url,
						$vendor,
						'skipped',
						'Already exists in SEOPress; prefer=vendor'
					);
					$details[] = [
						'action' => 'conflict',
						'reason' => 'Already exists',
						'source' => $source_url,
					];
					continue;
				}

				// Transform redirect
				if ( 'rank_math' === $vendor ) {
					$seopress_redirect = $this->transform_rank_math_redirect( $redirect );
				} elseif ( 'redirection' === $vendor ) {
					$seopress_redirect = $this->transform_redirection_redirect( $redirect );
				} else {
					continue;
				}

				// Create in SEOPress
				$post_id = $this->create_seopress_redirect( $seopress_redirect );

				if ( $post_id ) {
					$migrated++;
					$this->logger->log_redirect(
						$source_url,
						$seopress_redirect['meta_input']['_seopress_redirections_value'] ?? '',
						$vendor,
						'migrated'
					);
					$details[] = [
						'action'  => 'migrated',
						'post_id' => $post_id,
						'source'  => $source_url,
					];
				} else {
					$errors++;
					$details[] = [
						'action' => 'error',
						'reason' => 'Failed to create post',
						'source' => $source_url,
					];
				}
			} catch ( \Exception $e ) {
				$errors++;
				// Get source and destination based on vendor
				$src = '';
				$dst = '';
				if ( 'rank_math' === $vendor ) {
					$sources = $redirect['sources'] ?? '';
					if ( ! empty( $sources ) ) {
						$sources_arr = maybe_unserialize( $sources );
						if ( is_array( $sources_arr ) && ! empty( $sources_arr ) ) {
							$src = $sources_arr[0];
						} elseif ( is_string( $sources_arr ) ) {
							$src = $sources_arr;
						}
					}
					$dst = $redirect['url_to'] ?? '';
				} else {
					$src = $redirect['url'] ?? '';
					$dst = $redirect['action_data'] ?? '';
				}
				$this->logger->log_redirect(
					$src,
					$dst,
					$vendor,
					'error',
					$e->getMessage()
				);
			}
		}

		return [
			'migrated'  => $migrated,
			'skipped'   => $skipped,
			'conflicts' => $conflicts,
			'errors'    => $errors,
			'total'     => count( $redirects ),
			'details'   => $details,
		];
	}

	/**
	 * Build description for redirect post
	 *
	 * @param array  $redirect Redirect data
	 * @param string $vendor Vendor name
	 * @return string Description/notes for the redirect
	 */
	private function build_redirect_description( $redirect, $vendor ) {
		$parts = [];

		if ( 'rank_math' === $vendor ) {
			$parts[] = 'Imported from Rank Math';
			if ( ! empty( $redirect['category'] ) ) {
				$parts[] = 'Category: ' . $redirect['category'];
			}
		} elseif ( 'redirection' === $vendor ) {
			$parts[] = 'Imported from Redirection plugin';
		}

		if ( ! empty( $redirect['notes'] ) ) {
			$parts[] = 'Notes: ' . $redirect['notes'];
		}

		$parts[] = 'Imported at: ' . current_time( 'mysql', true );

		return implode( "\n", $parts );
	}

	/**
	 * Count total redirects from both sources
	 *
	 * @return array Count by source
	 */
	public function count_available_redirects() {
		return [
			'rank_math'    => count( $this->get_rank_math_redirects( 999999 ) ),
			'redirection'  => count( $this->get_redirection_redirects( 999999 ) ),
		];
	}

	/**
	 * Validate redirect before creation
	 *
	 * @param array $redirect Redirect data
	 * @return array Validation result
	 */
	public function validate_redirect( $redirect ) {
		$result = [
			'valid'  => true,
			'errors' => [],
		];

		// Check source
		if ( empty( $redirect['source'] ) && empty( $redirect['url'] ) ) {
			$result['valid'] = false;
			$result['errors'][] = 'No source URL specified';
		}

		// Check destination
		if ( empty( $redirect['destination'] ) && empty( $redirect['action_data'] ) ) {
			$result['valid'] = false;
			$result['errors'][] = 'No destination URL specified';
		}

		// Validate regex if present
		if ( ! empty( $redirect['regex'] ) || ! empty( $redirect['match_type'] ) === 'regex' ) {
			$pattern = $redirect['source'] ?? $redirect['url'] ?? '';
			$validation = Transformer::validate_redirect_regex( $pattern, true );
			if ( ! $validation['valid'] ) {
				$result['valid'] = false;
				$result['errors'][] = $validation['error'];
			}
		}

		return $result;
	}

	/**
	 * Get SEOPress redirect by vendor ID
	 *
	 * @param string $vendor Vendor name
	 * @param string $vendor_id Vendor ID
	 * @return int|false Post ID or false
	 */
	public function get_seopress_redirect_by_vendor_id( $vendor, $vendor_id ) {
		return $this->vendor_redirect_imported( $vendor, $vendor_id );
	}
}
