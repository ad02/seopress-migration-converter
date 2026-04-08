<?php
/**
 * Batch Task Processors
 * Handles individual batch task execution
 *
 * @package SPM\Runner
 */

namespace SPM\Runner;

use SPM\Map\MetaMapper;
use SPM\Map\OptionsMapper;
use SPM\Map\RedirectsMapper;
use SPM\Util\Logger;

class Tasks {

	/**
	 * Initialize task processors
	 * Register Action Scheduler hooks
	 */
	public static function init() {
		add_action( 'init', [ self::class, 'register_task_handlers' ] );
	}

	/**
	 * Register task handlers with Action Scheduler
	 */
	public static function register_task_handlers() {
		if ( ! function_exists( 'add_action' ) ) {
			return;
		}

		add_action( Queue::ACTION_HOOK, [ self::class, 'process_batch' ] );
	}

	/**
	 * Process a batch task
	 *
	 * @param string $task_type Task type
	 * @param array  $config Task configuration
	 */
	public static function process_batch( $task_type, $config = [] ) {
		// Ensure we have valid task and config
		if ( empty( $task_type ) || empty( $config ) ) {
			return;
		}

		// Get snapshot ID for logging
		$snapshot_id = $config['snapshot_id'] ?? 'unknown';
		$logger = new Logger( $snapshot_id );

		try {
			switch ( $task_type ) {
				case 'post_meta':
					self::process_post_meta_batch( $config, $logger );
					break;

				case 'term_meta':
					self::process_term_meta_batch( $config, $logger );
					break;

				case 'options':
					self::process_options_batch( $config, $logger );
					break;

				case 'redirects':
					self::process_redirects_batch( $config, $logger );
					break;

				default:
					$logger->log( "Unknown task type: {$task_type}", 'warning' );
					break;
			}
		} catch ( \Exception $e ) {
			$logger->log( "Task processing error: " . $e->getMessage(), 'error', [
				'task_type' => $task_type,
				'trace'     => $e->getTraceAsString(),
			] );
		}
	}

	/**
	 * Process post meta batch
	 *
	 * @param array  $config Batch configuration
	 * @param Logger $logger Logger instance
	 */
	private static function process_post_meta_batch( $config, $logger ) {
		$vendor = $config['vendor'] ?? '';
		$post_ids = $config['post_ids'] ?? [];
		$overwrite = $config['overwrite'] ?? 'fill-blanks';

		if ( empty( $vendor ) || empty( $post_ids ) ) {
			$logger->log( 'Invalid post meta batch config', 'error' );
			return;
		}

		$mapper = new MetaMapper( $logger, $overwrite );
		$result = $mapper->batch_map_posts( $post_ids, $vendor );

		$logger->log(
			"Post meta batch completed for {$vendor}",
			'info',
			[
				'vendor'   => $vendor,
				'migrated' => $result['migrated'],
				'skipped'  => $result['skipped'],
				'errors'   => $result['errors'],
				'count'    => count( $post_ids ),
			]
		);
	}

	/**
	 * Process term meta batch
	 *
	 * @param array  $config Batch configuration
	 * @param Logger $logger Logger instance
	 */
	private static function process_term_meta_batch( $config, $logger ) {
		$vendor = $config['vendor'] ?? '';
		$term_ids = $config['term_ids'] ?? [];
		$overwrite = $config['overwrite'] ?? 'fill-blanks';

		if ( empty( $vendor ) || empty( $term_ids ) ) {
			$logger->log( 'Invalid term meta batch config', 'error' );
			return;
		}

		$mapper = new MetaMapper( $logger, $overwrite );
		$result = $mapper->batch_map_terms( $term_ids, $vendor );

		$logger->log(
			"Term meta batch completed for {$vendor}",
			'info',
			[
				'vendor'   => $vendor,
				'migrated' => $result['migrated'],
				'skipped'  => $result['skipped'],
				'errors'   => $result['errors'],
				'count'    => count( $term_ids ),
			]
		);
	}

	/**
	 * Process options batch
	 *
	 * @param array  $config Batch configuration
	 * @param Logger $logger Logger instance
	 */
	private static function process_options_batch( $config, $logger ) {
		$vendors = $config['vendors'] ?? [ 'rank_math', 'yoast' ];
		$overwrite = $config['overwrite'] ?? 'fill-blanks';

		if ( empty( $vendors ) ) {
			$logger->log( 'Invalid options batch config', 'error' );
			return;
		}

		$mapper = new OptionsMapper( $logger, $overwrite );
		$result = $mapper->batch_migrate_options( (array) $vendors );

		$logger->log(
			'Options batch completed',
			'info',
			[
				'vendors'          => implode( ',', (array) $vendors ),
				'total_migrated'   => $result['total_migrated'],
				'total_skipped'    => $result['total_skipped'],
				'total_errors'     => $result['total_errors'],
			]
		);
	}

	/**
	 * Process redirects batch
	 *
	 * @param array  $config Batch configuration
	 * @param Logger $logger Logger instance
	 */
	private static function process_redirects_batch( $config, $logger ) {
		$vendor = $config['vendor'] ?? '';
		$redirects = $config['redirects'] ?? [];
		$prefer = $config['prefer'] ?? 'seopress';

		if ( empty( $vendor ) || empty( $redirects ) ) {
			$logger->log( 'Invalid redirects batch config', 'error' );
			return;
		}

		$mapper = new RedirectsMapper( $logger, $prefer );
		$result = self::migrate_redirects_batch_internal( $mapper, $redirects, $vendor );

		$logger->log(
			"Redirects batch completed for {$vendor}",
			'info',
			[
				'vendor'    => $vendor,
				'migrated'  => $result['migrated'],
				'skipped'   => $result['skipped'],
				'conflicts' => $result['conflicts'],
				'errors'    => $result['errors'],
				'count'     => count( $redirects ),
			]
		);
	}

	/**
	 * Internal redirect batch migration
	 * Processes redirects and creates SEOPress redirect posts
	 *
	 * @param RedirectsMapper $mapper Redirects mapper
	 * @param array          $redirects Redirects to process
	 * @param string         $vendor Vendor name
	 * @return array Migration results
	 */
	private static function migrate_redirects_batch_internal( $mapper, $redirects, $vendor ) {
		$migrated = 0;
		$skipped = 0;
		$conflicts = 0;
		$errors = 0;

		foreach ( $redirects as $redirect ) {
			try {
				$vendor_id = $redirect['id'] ?? '';

				// Check if already imported
				if ( $mapper->vendor_redirect_imported( $vendor, $vendor_id ) ) {
					$skipped++;
					continue;
				}

				// Transform and create
				if ( 'rank_math' === $vendor ) {
					$seopress_redirect = $mapper->transform_rank_math_redirect( $redirect );
				} elseif ( 'redirection' === $vendor ) {
					$seopress_redirect = $mapper->transform_redirection_redirect( $redirect );
				} else {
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

				if ( $mapper->redirect_exists( $source_url ) ) {
					$conflicts++;
					continue;
				}

				// Create redirect
				$post_id = $mapper->create_seopress_redirect( $seopress_redirect );
				if ( $post_id ) {
					$migrated++;
				} else {
					$errors++;
				}
			} catch ( \Exception $e ) {
				$errors++;
			}
		}

		return [
			'migrated'  => $migrated,
			'skipped'   => $skipped,
			'conflicts' => $conflicts,
			'errors'    => $errors,
		];
	}

	/**
	 * Get task summary from logger
	 *
	 * @param string $snapshot_id Snapshot ID
	 * @return array Task summary
	 */
	public static function get_task_summary( $snapshot_id ) {
		$logger = new Logger( $snapshot_id );
		$summary = $logger->get_summary();

		return [
			'total_entries'   => $summary['total_entries'],
			'by_level'        => $summary['by_level'],
			'by_type'         => $summary['by_type'],
			'error_count'     => count( $summary['errors'] ),
			'warning_count'   => count( $summary['warnings'] ),
		];
	}
}
