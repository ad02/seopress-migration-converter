<?php
/**
 * Direct Redirect Importer
 * Bypasses async queue to directly import Rank Math redirects to SEOPress
 *
 * @package SPM\Import
 */

namespace SPM\Import;

use SPM\Util\Logger;

class DirectRedirectImporter {

	/**
	 * Logger instance
	 *
	 * @var Logger
	 */
	private $logger;

	/**
	 * Constructor
	 *
	 * @param Logger $logger Logger instance
	 */
	public function __construct( Logger $logger = null ) {
		if ( null === $logger ) {
			$logger = new Logger( 'direct-redirect-import' );
		}
		$this->logger = $logger;
	}

	/**
	 * Import Rank Math redirects directly to SEOPress
	 * Processes one batch at a time to avoid timeout/memory issues
	 *
	 * @param int $batch_size Number of redirects to process per batch (default: 50)
	 * @param int $batch_number Which batch to process (0-indexed, default: 0)
	 * @return array Import results with counts
	 */
	public function import_rank_math_redirects( $batch_size = 50, $batch_number = 0 ) {
		global $wpdb;

		$table = $wpdb->prefix . 'rank_math_redirections';

		// Check if Rank Math table exists
		if ( $wpdb->get_var( "SHOW TABLES LIKE '" . $table . "'" ) !== $table ) {
			$this->logger->log( 'Rank Math redirections table not found', 'error' );
			return [
				'migrated'  => 0,
				'skipped'   => 0,
				'errors'    => 1,
				'total'     => 0,
				'error_msg' => 'Rank Math redirections table not found',
			];
		}

		// Get total count
		$total_count = (int) $wpdb->get_var(
			"SELECT COUNT(*) FROM {$table} WHERE status = 'active'"
		);

		if ( $total_count === 0 ) {
			$this->logger->log( 'No active Rank Math redirects found', 'warning' );
			return [
				'migrated'  => 0,
				'skipped'   => 0,
				'errors'    => 0,
				'total'     => 0,
			];
		}

		// Calculate offset for this specific batch
		$offset = $batch_number * $batch_size;

		$this->logger->log( 'Starting batch ' . ( $batch_number + 1 ) . ' import of up to ' . $batch_size . ' redirects (total available: ' . $total_count . ')', 'info' );

		$migrated = 0;
		$skipped  = 0;
		$errors   = 0;

		// Get batch of redirects
		if ( $offset < $total_count ) {
			$this->logger->log( 'Processing batch ' . ( $batch_number + 1 ) . ': redirects ' . ( $offset + 1 ) . ' to ' . min( $offset + $batch_size, $total_count ), 'info' );

			// Get batch of redirects
			$redirects = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT * FROM {$table} WHERE status = 'active' ORDER BY id DESC LIMIT %d OFFSET %d",
					$batch_size,
					$offset
				),
				ARRAY_A
			);

			if ( ! empty( $redirects ) ) {

			// Process this batch
			foreach ( $redirects as $redirect ) {
				try {
					// Extract source URL from serialized sources field
					$sources = $redirect['sources'] ?? '';
					$source_url = '';

					if ( ! empty( $sources ) ) {
						$sources_arr = maybe_unserialize( $sources );

						if ( is_array( $sources_arr ) && ! empty( $sources_arr ) ) {
							// Get the pattern from first source
							$first_source = $sources_arr[0];
							if ( is_array( $first_source ) && isset( $first_source['pattern'] ) ) {
								$source_url = $first_source['pattern'];
							} elseif ( is_string( $first_source ) ) {
								$source_url = $first_source;
							}
						} elseif ( is_string( $sources_arr ) ) {
							$source_url = $sources_arr;
						}
					}

					$destination_url = $redirect['url_to'] ?? '';

					// Skip if missing required fields
					if ( empty( $source_url ) || empty( $destination_url ) ) {
						$skipped++;
						$this->logger->log(
							'Skipping redirect ' . $redirect['id'],
							'warning',
							[
								'reason' => 'Missing source or destination',
								'source' => $source_url ?: '(empty)',
								'dest'   => $destination_url ?: '(empty)',
							]
						);
						continue;
					}

					// Check if redirect already exists in SEOPress
					$existing = $wpdb->get_var(
						$wpdb->prepare(
							"SELECT post_id FROM {$wpdb->postmeta}
							 WHERE meta_key = '_seopress_redirections_value_from'
							 AND meta_value = %s
							 AND post_id IN (
								SELECT ID FROM {$wpdb->posts}
								WHERE post_type = 'seopress_404'
								AND post_status = 'publish'
							 )
							 LIMIT 1",
							$source_url
						)
					);

					if ( ! empty( $existing ) ) {
						$skipped++;
						$this->logger->log( 'Redirect already exists: ' . $source_url, 'info' );
						continue;
					}

					// Create SEOPress redirect post
					$post_id = wp_insert_post(
						[
							'post_title'   => $source_url,
							'post_type'    => 'seopress_404',
							'post_status'  => 'publish',
							'post_content' => 'Migrated from Rank Math on ' . current_time( 'mysql', true ),
						],
						true
					);

					if ( is_wp_error( $post_id ) ) {
						$errors++;
						$this->logger->log(
							'Failed to create post for redirect',
							'error',
							[
								'error'   => $post_id->get_error_message(),
								'source'  => $source_url,
								'dest'    => $destination_url,
							]
						);
						continue;
					}

					// Add redirect metadata
					$redirect_code = $redirect['header_code'] ?? 301;

					// Normalize status code
					if ( $redirect_code === 'regex' ) {
						$redirect_code = 301;
					}

					$meta_fields = [
						'_seopress_redirections_enabled'      => 'yes',
						'_seopress_redirections_type'         => absint( $redirect_code ),
						'_seopress_redirections_value_from'   => $source_url,
						'_seopress_redirections_value'        => $destination_url,
						'_seopress_redirections_code'         => absint( $redirect_code ),
						'_seopress_redirections_match'        => 'exact',
						'_seopress_redirections_logged_status' => 'both',
						'_spm_vendor_id'                      => 'rank_math_' . $redirect['id'],
						'_spm_vendor_hash'                    => md5( wp_json_encode( $redirect ) ),
					];

					foreach ( $meta_fields as $key => $value ) {
						update_post_meta( $post_id, $key, $value );
					}

					$migrated++;
					$this->logger->log(
						'Imported redirect successfully',
						'success',
						[
							'post_id' => $post_id,
							'source'  => $source_url,
							'dest'    => $destination_url,
						]
					);

				} catch ( \Exception $e ) {
					$errors++;
					$this->logger->log(
						'Exception during redirect import',
						'error',
						[
							'error'   => $e->getMessage(),
							'file'    => $e->getFile(),
							'line'    => $e->getLine(),
						]
					);
				}
			} // End foreach redirect in batch
			} // End if redirects found
		}

		// Register all redirects in SEOPress central index
		$this->register_redirects_in_seopress_index();

		$this->logger->log(
			'Direct redirect import completed',
			'info',
			[
				'migrated' => $migrated,
				'skipped'  => $skipped,
				'errors'   => $errors,
				'total'    => $total_count,
			]
		);

		return [
			'migrated' => $migrated,
			'skipped'  => $skipped,
			'errors'   => $errors,
			'total'    => $total_count,
		];
	}

	/**
	 * Register redirects in SEOPress central index (seopress_redirects option)
	 * This makes them visible in the SEOPress admin Redirections UI
	 *
	 * NOTE: SEOPress stores redirects as an array in wp_options, not as custom posts
	 */
	private function register_redirects_in_seopress_index() {
		global $wpdb;

		// Get all Rank Math redirects to build the proper SEOPress format
		$table = $wpdb->prefix . 'rank_math_redirections';

		$rank_math_redirects = $wpdb->get_results(
			"SELECT * FROM {$table} WHERE status = 'active'",
			ARRAY_A
		);

		if ( empty( $rank_math_redirects ) ) {
			$this->logger->log( 'No Rank Math redirects found for SEOPress indexing', 'warning' );
			return;
		}

		// Get existing SEOPress redirects from the option
		$existing_redirects = get_option( 'seopress_redirects', [] );
		if ( ! is_array( $existing_redirects ) ) {
			$existing_redirects = [];
		}

		$this->logger->log( 'Found ' . count( $existing_redirects ) . ' existing SEOPress redirects in option', 'info' );

		// Build the redirect list in SEOPress format
		$redirect_list = $existing_redirects;
		$added = 0;

		foreach ( $rank_math_redirects as $redirect ) {
			// Extract source URL from serialized sources field
			$sources = $redirect['sources'] ?? '';
			$source_url = '';

			if ( ! empty( $sources ) ) {
				$sources_arr = maybe_unserialize( $sources );

				if ( is_array( $sources_arr ) && ! empty( $sources_arr ) ) {
					$first_source = $sources_arr[0];
					if ( is_array( $first_source ) && isset( $first_source['pattern'] ) ) {
						$source_url = $first_source['pattern'];
					} elseif ( is_string( $first_source ) ) {
						$source_url = $first_source;
					}
				} elseif ( is_string( $sources_arr ) ) {
					$source_url = $sources_arr;
				}
			}

			$destination_url = $redirect['url_to'] ?? '';

			// Skip if missing required fields
			if ( empty( $source_url ) || empty( $destination_url ) ) {
				continue;
			}

			// Check if this redirect already exists in SEOPress option
			$redirect_code = $redirect['header_code'] ?? 301;
			if ( $redirect_code === 'regex' ) {
				$redirect_code = 301;
			}

			$exists = false;
			foreach ( $redirect_list as $existing ) {
				if ( isset( $existing['from']['pattern'] ) && $existing['from']['pattern'] === $source_url ) {
					$exists = true;
					break;
				}
			}

			if ( ! $exists ) {
				// Create SEOPress redirect entry in the correct format
				// This matches the exact format SEOPress expects
				$redirect_entry = [
					'from'       => [
						'ignore'     => '',
						'pattern'    => $source_url,
						'comparison' => 'exact',
					],
					'to'         => $destination_url,
					'code'       => absint( $redirect_code ),
					'regex'      => '0',
					'match'      => 'exact',
					'title'      => [
						'ignore'     => '',
						'pattern'    => $source_url,
						'comparison' => 'exact',
					],
					'enabled'    => '1',
					'vendor'     => 'rank_math_' . $redirect['id'],
				];

				$redirect_list[] = $redirect_entry;
				$added++;
			}
		}

		// Update the seopress_redirects option with the full list
		update_option( 'seopress_redirects', $redirect_list );

		$this->logger->log(
			'Registered Rank Math redirects in SEOPress option',
			'success',
			[
				'total_in_option'  => count( $redirect_list ),
				'newly_added'      => $added,
				'previously_exist' => count( $existing_redirects ),
			]
		);
	}

	/**
	 * Import Redirection plugin redirects directly to SEOPress
	 * Processes one batch at a time to avoid timeout/memory issues
	 *
	 * @param int $batch_size Number of redirects to process per batch (default: 50)
	 * @param int $batch_number Which batch to process (0-indexed, default: 0)
	 * @return array Import results with counts
	 */
	public function import_redirection_plugin_redirects( $batch_size = 50, $batch_number = 0 ) {
		global $wpdb;

		$table = $wpdb->prefix . 'redirection_items';

		// Check if Redirection table exists
		if ( $wpdb->get_var( "SHOW TABLES LIKE '" . $table . "'" ) !== $table ) {
			$this->logger->log( 'Redirection plugin table not found', 'error' );
			return [
				'migrated' => 0,
				'skipped'  => 0,
				'errors'   => 1,
				'total'    => 0,
			];
		}

		// Get total count of enabled redirects
		$total_count = (int) $wpdb->get_var(
			"SELECT COUNT(*) FROM {$table} WHERE status = 'enabled'"
		);

		if ( 0 === $total_count ) {
			$this->logger->log( 'No enabled Redirection plugin redirects found', 'info' );
			return [
				'migrated' => 0,
				'skipped'  => 0,
				'errors'   => 0,
				'total'    => 0,
			];
		}

		// Calculate offset for this batch
		$offset = $batch_number * $batch_size;

		$this->logger->log( 'Starting batch ' . ( $batch_number + 1 ) . ' import of up to ' . $batch_size . ' Redirection plugin redirects (total available: ' . $total_count . ')', 'info' );

		$migrated = 0;
		$skipped  = 0;
		$errors   = 0;

		// Only process if we haven't exceeded the total
		if ( $offset < $total_count ) {
			$this->logger->log( 'Processing batch ' . ( $batch_number + 1 ) . ': redirects ' . ( $offset + 1 ) . ' to ' . min( $offset + $batch_size, $total_count ), 'info' );

			// Fetch this batch of redirects
			$redirects = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT * FROM {$table} WHERE status = 'enabled' ORDER BY id DESC LIMIT %d OFFSET %d",
					$batch_size,
					$offset
				),
				ARRAY_A
			);

			if ( ! empty( $redirects ) ) {
				foreach ( $redirects as $redirect ) {
					try {
						// Get source URL
						$source_url = $redirect['url'] ?? '';
						if ( empty( $source_url ) ) {
							$errors++;
							continue;
						}

						// Get destination URL from action_data
						$dest_url = $redirect['action_data'] ?? '';
						if ( empty( $dest_url ) ) {
							$errors++;
							continue;
						}

						// Get HTTP code from action_code
						$redirect_code = $redirect['action_code'] ?? 301;

						// Check if this redirect already exists
						$existing = $wpdb->get_var(
							$wpdb->prepare(
								"SELECT ID FROM {$wpdb->posts}
								 WHERE post_type = 'seopress_404'
								 AND ID IN (
									 SELECT post_id FROM {$wpdb->postmeta}
									 WHERE meta_key = '_seopress_redirections_value_from'
									 AND meta_value = %s
								 )
								 LIMIT 1",
								$source_url
							)
						);

						if ( $existing ) {
							$skipped++;
							continue;
						}

						// Create SEOPress redirect post
						$post_id = wp_insert_post(
							[
								'post_title'   => $source_url,
								'post_type'    => 'seopress_404',
								'post_status'  => 'publish',
								'post_content' => 'Migrated from Redirection plugin on ' . current_time( 'mysql', true ),
							],
							true
						);

						if ( is_wp_error( $post_id ) ) {
							$errors++;
							$this->logger->log(
								'Failed to create redirect post',
								'error',
								[
									'source' => $source_url,
									'error'  => $post_id->get_error_message(),
								]
							);
							continue;
						}

						// Add all required metadata
						$meta_fields = [
							'_seopress_redirections_value_from'   => $source_url,
							'_seopress_redirections_value'        => $dest_url,
							'_seopress_redirections_type'         => absint( $redirect_code ),
							'_seopress_redirections_enabled'      => 'yes',
							'_seopress_redirections_logged'       => 'yes',
						];

						// Add regex flag if applicable (Redirection uses regex field)
						if ( ! empty( $redirect['regex'] ) && $redirect['regex'] == 1 ) {
							$meta_fields['_seopress_redirections_regex'] = 'yes';
						}

						// Store all metadata
						foreach ( $meta_fields as $key => $value ) {
							update_post_meta( $post_id, $key, $value );
						}

						$migrated++;

						$this->logger->log(
							'Imported Redirection plugin redirect',
							'success',
							[
								'post_id' => $post_id,
								'from'    => $source_url,
								'to'      => $dest_url,
								'code'    => $redirect_code,
							]
						);

					} catch ( \Exception $e ) {
						$errors++;
						$this->logger->log(
							'Exception during Redirection plugin import',
							'error',
							[
								'error'   => $e->getMessage(),
								'file'    => $e->getFile(),
								'line'    => $e->getLine(),
							]
						);
					}
				}
			}
		}

		$this->logger->log(
			'Direct Redirection plugin import completed',
			'info',
			[
				'migrated' => $migrated,
				'skipped'  => $skipped,
				'errors'   => $errors,
				'total'    => $total_count,
			]
		);

		return [
			'migrated' => $migrated,
			'skipped'  => $skipped,
			'errors'   => $errors,
			'total'    => $total_count,
		];
	}
}
