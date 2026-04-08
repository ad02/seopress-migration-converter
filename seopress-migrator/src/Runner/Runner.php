<?php
/**
 * Migration Runner
 * Orchestrates the entire migration process
 *
 * @package SPM\Runner
 */

namespace SPM\Runner;

use SPM\Detect\Sources;
use SPM\Backup\Snapshot;
use SPM\Map\MetaMapper;
use SPM\Map\OptionsMapper;
use SPM\Map\RedirectsMapper;
use SPM\Util\Logger;
use SPM\Util\Config;

class Runner {

	/**
	 * Snapshot ID
	 *
	 * @var string
	 */
	private $snapshot_id;

	/**
	 * Logger instance
	 *
	 * @var Logger
	 */
	private $logger;

	/**
	 * Migration options
	 *
	 * @var array
	 */
	private $options = [
		'what'      => [ 'meta', 'settings', 'redirects' ],
		'overwrite' => 'fill-blanks',
		'prefer'    => 'seopress',
		'dry_run'   => false,
		'use_queue' => true,
	];

	/**
	 * Constructor
	 *
	 * @param string $snapshot_id Snapshot ID
	 * @param array  $options Migration options
	 */
	public function __construct( $snapshot_id = '', $options = [] ) {
		if ( empty( $snapshot_id ) ) {
			$snapshot_id = date( 'Ymd-His' ) . '-' . substr( md5( uniqid() ), 0, 8 );
		}

		$this->snapshot_id = $snapshot_id;
		$this->logger = new Logger( $snapshot_id );
		$this->options = array_merge( $this->options, $options );
	}

	/**
	 * Execute migration
	 *
	 * @return array Migration results
	 */
	public function execute() {
		$this->logger->log( 'Migration started', 'info', [
			'snapshot_id' => $this->snapshot_id,
			'options'     => $this->options,
		] );

		$results = [
			'snapshot_id'     => $this->snapshot_id,
			'status'          => 'running',
			'start_time'      => current_time( 'mysql', true ),
			'by_type'         => [],
			'queue_actions'   => [],
			'summary'         => [],
		];

		// Create pre-migration snapshot
		if ( ! $this->options['dry_run'] ) {
			$this->create_pre_snapshot();
		}

		// Detect available sources
		$detection = Sources::detect_all();
		if ( empty( $detection['summary']['sources_found'] ) ) {
			$this->logger->log( 'No data sources found', 'warning' );
			$results['status'] = 'no_data';
			return $results;
		}

		// Migrate data
		if ( in_array( 'meta', $this->options['what'], true ) ) {
			$results['by_type']['meta'] = $this->migrate_meta( $detection );
		}

		if ( in_array( 'settings', $this->options['what'], true ) ) {
			$results['by_type']['settings'] = $this->migrate_settings( $detection );
		}

		if ( in_array( 'redirects', $this->options['what'], true ) ) {
			$results['by_type']['redirects'] = $this->migrate_redirects( $detection );
		}

		// Create post-migration snapshot
		if ( ! $this->options['dry_run'] ) {
			$this->create_post_snapshot( $results );
			$this->logger->save_html_report();
		}

		$results['status'] = 'complete';
		$results['end_time'] = current_time( 'mysql', true );
		$results['summary'] = array_column( $results['by_type'], 'migrated' );

		return $results;
	}

	/**
	 * Migrate metadata
	 *
	 * @param array $detection Detection results
	 * @return array Migration results
	 */
	private function migrate_meta( $detection ) {
		$results = [
			'migrated' => 0,
			'skipped'  => 0,
			'errors'   => 0,
			'batches'  => [],
		];

		// Migrate Rank Math meta
		if ( in_array( 'rank_math', $detection['summary']['sources_found'], true ) ) {
			$result = $this->migrate_meta_vendor( 'rank_math' );
			$results['batches']['rank_math'] = $result;
			$results['migrated'] += $result['migrated'];
			$results['skipped'] += $result['skipped'];
			$results['errors'] += $result['errors'];
		}

		// Migrate Yoast meta
		if ( in_array( 'yoast', $detection['summary']['sources_found'], true ) ) {
			$result = $this->migrate_meta_vendor( 'yoast' );
			$results['batches']['yoast'] = $result;
			$results['migrated'] += $result['migrated'];
			$results['skipped'] += $result['skipped'];
			$results['errors'] += $result['errors'];
		}

		return $results;
	}

	/**
	 * Migrate metadata for a vendor
	 *
	 * @param string $vendor Vendor name
	 * @return array Migration results
	 */
	private function migrate_meta_vendor( $vendor ) {
		$mapper = new MetaMapper( $this->logger, $this->options['overwrite'] );

		// Get posts with vendor meta
		$post_prefix = 'rank_math' === $vendor ? 'rank_math_' : '_yoast_wpseo_';
		$post_ids = $mapper->get_posts_with_vendor_meta( $post_prefix );

		if ( $this->options['use_queue'] && ! $this->options['dry_run'] ) {
			// Queue batches
			$action_ids = Queue::schedule_post_batches( $post_ids, $vendor, [
				'overwrite'  => $this->options['overwrite'],
				'snapshot_id' => $this->snapshot_id,
			] );

			$this->logger->log( "Queued " . count( $action_ids ) . " post meta batches for {$vendor}", 'info' );

			return [
				'migrated' => count( $post_ids ),
				'skipped'  => 0,
				'errors'   => 0,
				'queued'   => true,
				'action_ids' => $action_ids,
			];
		} else {
			// Process immediately
			$result = $mapper->batch_map_posts( $post_ids, $vendor );

			// Also process terms
			$term_prefix = 'rank_math' === $vendor ? 'rank_math_' : '_yoast_wpseo_';
			$term_ids = $mapper->get_terms_with_vendor_meta( $term_prefix );
			$term_result = $mapper->batch_map_terms( $term_ids, $vendor );

			return [
				'migrated' => $result['migrated'] + $term_result['migrated'],
				'skipped'  => $result['skipped'] + $term_result['skipped'],
				'errors'   => $result['errors'] + $term_result['errors'],
				'queued'   => false,
			];
		}
	}

	/**
	 * Migrate settings/options
	 *
	 * @param array $detection Detection results
	 * @return array Migration results
	 */
	private function migrate_settings( $detection ) {
		$mapper = new OptionsMapper( $this->logger, $this->options['overwrite'] );

		if ( $this->options['use_queue'] && ! $this->options['dry_run'] ) {
			// Queue options migration
			$action_id = Queue::schedule_options( [
				'vendors'    => $detection['summary']['sources_found'],
				'overwrite'  => $this->options['overwrite'],
				'snapshot_id' => $this->snapshot_id,
			] );

			$this->logger->log( 'Queued options migration batch', 'info' );

			return [
				'migrated'  => 0, // Will be counted after batch runs
				'skipped'   => 0,
				'errors'    => 0,
				'queued'    => true,
				'action_id' => $action_id,
			];
		} else {
			// Process immediately
			$result = $mapper->batch_migrate_options( $detection['summary']['sources_found'] );

			return [
				'migrated' => $result['total_migrated'],
				'skipped'  => $result['total_skipped'],
				'errors'   => $result['total_errors'],
				'queued'   => false,
			];
		}
	}

	/**
	 * Migrate redirects
	 *
	 * @param array $detection Detection results
	 * @return array Migration results
	 */
	private function migrate_redirects( $detection ) {
		$results = [
			'migrated'  => 0,
			'skipped'   => 0,
			'conflicts' => 0,
			'errors'    => 0,
			'batches'   => [],
		];

		// Migrate Rank Math redirects
		if ( in_array( 'rank_math', $detection['summary']['sources_found'], true ) ) {
			$result = $this->migrate_redirects_vendor( 'rank_math' );
			$results['batches']['rank_math'] = $result;
			$results['migrated'] += $result['migrated'];
			$results['skipped'] += $result['skipped'];
			$results['conflicts'] += $result['conflicts'];
			$results['errors'] += $result['errors'];
		}

		// Migrate Redirection plugin redirects
		if ( in_array( 'redirection', $detection['summary']['sources_found'], true ) ) {
			$result = $this->migrate_redirects_vendor( 'redirection' );
			$results['batches']['redirection'] = $result;
			$results['migrated'] += $result['migrated'];
			$results['skipped'] += $result['skipped'];
			$results['conflicts'] += $result['conflicts'];
			$results['errors'] += $result['errors'];
		}

		return $results;
	}

	/**
	 * Migrate redirects for a vendor
	 *
	 * @param string $vendor Vendor name
	 * @return array Migration results
	 */
	private function migrate_redirects_vendor( $vendor ) {
		$mapper = new RedirectsMapper( $this->logger, $this->options['prefer'] );

		// Get redirects
		if ( 'rank_math' === $vendor ) {
			$redirects = $mapper->get_rank_math_redirects();
		} else {
			$redirects = $mapper->get_redirection_redirects();
		}

		if ( empty( $redirects ) ) {
			return [
				'migrated'  => 0,
				'skipped'   => 0,
				'conflicts' => 0,
				'errors'    => 0,
			];
		}

		if ( $this->options['use_queue'] && ! $this->options['dry_run'] ) {
			// Queue batches
			$action_ids = Queue::schedule_redirect_batches( $redirects, $vendor, [
				'prefer'      => $this->options['prefer'],
				'snapshot_id' => $this->snapshot_id,
			] );

			$this->logger->log( "Queued " . count( $action_ids ) . " redirect batches for {$vendor}", 'info' );

			return [
				'migrated'  => count( $redirects ),
				'skipped'   => 0,
				'conflicts' => 0,
				'errors'    => 0,
				'queued'    => true,
				'action_ids' => $action_ids,
			];
		} else {
			// Process immediately
			if ( 'rank_math' === $vendor ) {
				return $mapper->migrate_rank_math_redirects();
			} else {
				return $mapper->migrate_redirection_redirects();
			}
		}
	}

	/**
	 * Create pre-migration snapshot
	 */
	private function create_pre_snapshot() {
		$result = Snapshot::create_pre_migration_snapshot( [
			'include_options' => in_array( 'settings', $this->options['what'], true ),
			'include_meta'    => in_array( 'meta', $this->options['what'], true ),
		] );

		if ( $result['success'] ) {
			$this->logger->log( 'Pre-migration snapshot created', 'info' );
		} else {
			$this->logger->log( 'Failed to create pre-migration snapshot', 'error' );
		}
	}

	/**
	 * Create post-migration snapshot
	 *
	 * @param array $results Migration results
	 */
	private function create_post_snapshot( $results ) {
		Snapshot::create_post_migration_snapshot( $this->snapshot_id, $results );
		$this->logger->log( 'Post-migration snapshot created', 'info' );
	}

	/**
	 * Get snapshot ID
	 *
	 * @return string Snapshot ID
	 */
	public function get_snapshot_id() {
		return $this->snapshot_id;
	}

	/**
	 * Get logger
	 *
	 * @return Logger Logger instance
	 */
	public function get_logger() {
		return $this->logger;
	}

	/**
	 * Wait for queued batches to complete
	 *
	 * @param int $timeout Timeout in seconds
	 * @return bool True if completed, false if timeout
	 */
	public function wait_for_completion( $timeout = 600 ) {
		if ( ! $this->options['use_queue'] ) {
			return true; // Already completed
		}

		$this->logger->log( "Waiting for batch queue to drain (timeout: {$timeout}s)", 'info' );
		$completed = Queue::wait_for_completion( $timeout );

		if ( $completed ) {
			$this->logger->log( 'Batch queue completed', 'info' );
		} else {
			$this->logger->log( 'Batch queue timeout', 'warning' );
		}

		return $completed;
	}

	/**
	 * Get queue status
	 *
	 * @return array Queue status
	 */
	public function get_queue_status() {
		return Queue::get_queue_status();
	}
}
