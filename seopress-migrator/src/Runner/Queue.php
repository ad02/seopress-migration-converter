<?php
/**
 * Action Scheduler Queue Manager
 * Manages batched task execution using Action Scheduler
 *
 * @package SPM\Runner
 */

namespace SPM\Runner;

class Queue {

	/**
	 * Batch size constants (optimized for 502 avoidance)
	 */
	const BATCH_POSTS = 50;
	const BATCH_TERMS = 50;
	const BATCH_REDIRECTS = 75;

	/**
	 * Action hook base
	 */
	const ACTION_HOOK = 'spm_process_batch';

	/**
	 * Schedule a batch job
	 *
	 * @param string $task_type Task type (post_meta, term_meta, options, redirects)
	 * @param array  $config Batch configuration
	 * @return int|false Action ID on success, false on failure
	 */
	public static function schedule_batch( $task_type, $config = [] ) {
		if ( ! function_exists( 'as_schedule_single_action' ) ) {
			return false;
		}

		$action_id = as_schedule_single_action(
			time(),
			self::ACTION_HOOK,
			[
				'task_type' => $task_type,
				'config'    => $config,
			],
			'seopress-migrator'
		);

		return $action_id;
	}

	/**
	 * Schedule multiple batches for posts
	 *
	 * @param array  $post_ids Post IDs to process
	 * @param string $vendor Vendor name (rank_math, yoast)
	 * @param array  $options Migration options
	 * @return array Scheduled action IDs
	 */
	public static function schedule_post_batches( $post_ids, $vendor, $options = [] ) {
		$batches = array_chunk( $post_ids, self::BATCH_POSTS );
		$action_ids = [];

		foreach ( $batches as $batch ) {
			$action_id = self::schedule_batch( 'post_meta', [
				'vendor'    => $vendor,
				'post_ids'  => $batch,
				'overwrite' => $options['overwrite'] ?? 'fill-blanks',
				'snapshot_id' => $options['snapshot_id'] ?? '',
			] );

			if ( $action_id ) {
				$action_ids[] = $action_id;
			}
		}

		return $action_ids;
	}

	/**
	 * Schedule multiple batches for terms
	 *
	 * @param array  $term_ids Term IDs to process
	 * @param string $vendor Vendor name (rank_math, yoast)
	 * @param array  $options Migration options
	 * @return array Scheduled action IDs
	 */
	public static function schedule_term_batches( $term_ids, $vendor, $options = [] ) {
		$batches = array_chunk( $term_ids, self::BATCH_TERMS );
		$action_ids = [];

		foreach ( $batches as $batch ) {
			$action_id = self::schedule_batch( 'term_meta', [
				'vendor'    => $vendor,
				'term_ids'  => $batch,
				'overwrite' => $options['overwrite'] ?? 'fill-blanks',
				'snapshot_id' => $options['snapshot_id'] ?? '',
			] );

			if ( $action_id ) {
				$action_ids[] = $action_id;
			}
		}

		return $action_ids;
	}

	/**
	 * Schedule redirect migration batches
	 *
	 * @param array $redirects Redirects to process
	 * @param string $vendor Vendor name (rank_math, redirection)
	 * @param array $options Migration options
	 * @return array Scheduled action IDs
	 */
	public static function schedule_redirect_batches( $redirects, $vendor, $options = [] ) {
		$batches = array_chunk( $redirects, self::BATCH_REDIRECTS );
		$action_ids = [];

		foreach ( $batches as $batch ) {
			$action_id = self::schedule_batch( 'redirects', [
				'vendor'       => $vendor,
				'redirects'    => $batch,
				'prefer'       => $options['prefer'] ?? 'seopress',
				'snapshot_id'  => $options['snapshot_id'] ?? '',
			] );

			if ( $action_id ) {
				$action_ids[] = $action_id;
			}
		}

		return $action_ids;
	}

	/**
	 * Schedule options migration
	 *
	 * @param array $options Migration options
	 * @return int|false Action ID
	 */
	public static function schedule_options( $options = [] ) {
		return self::schedule_batch( 'options', [
			'vendors'    => $options['vendors'] ?? [ 'rank_math', 'yoast' ],
			'overwrite'  => $options['overwrite'] ?? 'fill-blanks',
			'snapshot_id' => $options['snapshot_id'] ?? '',
		] );
	}

	/**
	 * Get pending action count
	 *
	 * @return int Number of pending actions
	 */
	public static function get_pending_count() {
		if ( ! function_exists( 'as_get_scheduled_actions' ) ) {
			return 0;
		}

		$actions = as_get_scheduled_actions( [
			'hook'    => self::ACTION_HOOK,
			'status'  => 'pending',
			'group'   => 'seopress-migrator',
		] );

		return count( $actions );
	}

	/**
	 * Get processing action count
	 *
	 * @return int Number of processing actions
	 */
	public static function get_processing_count() {
		if ( ! function_exists( 'as_get_scheduled_actions' ) ) {
			return 0;
		}

		$actions = as_get_scheduled_actions( [
			'hook'    => self::ACTION_HOOK,
			'status'  => 'in-progress',
			'group'   => 'seopress-migrator',
		] );

		return count( $actions );
	}

	/**
	 * Get completed action count
	 *
	 * @return int Number of completed actions
	 */
	public static function get_completed_count() {
		if ( ! function_exists( 'as_get_scheduled_actions' ) ) {
			return 0;
		}

		$actions = as_get_scheduled_actions( [
			'hook'    => self::ACTION_HOOK,
			'status'  => 'complete',
			'group'   => 'seopress-migrator',
		] );

		return count( $actions );
	}

	/**
	 * Get failed action count
	 *
	 * @return int Number of failed actions
	 */
	public static function get_failed_count() {
		if ( ! function_exists( 'as_get_scheduled_actions' ) ) {
			return 0;
		}

		$actions = as_get_scheduled_actions( [
			'hook'    => self::ACTION_HOOK,
			'status'  => 'failed',
			'group'   => 'seopress-migrator',
		] );

		return count( $actions );
	}

	/**
	 * Get queue status summary
	 *
	 * @return array Status counts
	 */
	public static function get_queue_status() {
		return [
			'pending'   => self::get_pending_count(),
			'processing' => self::get_processing_count(),
			'completed' => self::get_completed_count(),
			'failed'    => self::get_failed_count(),
		];
	}

	/**
	 * Clear all pending actions
	 *
	 * @return int Number of cleared actions
	 */
	public static function clear_pending() {
		if ( ! function_exists( 'as_unschedule_all_actions' ) ) {
			return 0;
		}

		return as_unschedule_all_actions( self::ACTION_HOOK, [], 'seopress-migrator' );
	}

	/**
	 * Wait for queue to drain with timeout
	 *
	 * @param int $timeout Timeout in seconds
	 * @param int $check_interval Check interval in seconds
	 * @return bool True if queue drained, false if timeout
	 */
	public static function wait_for_completion( $timeout = 600, $check_interval = 5 ) {
		$start_time = time();
		$last_status = null;

		while ( true ) {
			$status = self::get_queue_status();

			// Check if queue is empty
			if ( 0 === $status['pending'] && 0 === $status['processing'] ) {
				return true;
			}

			// Check timeout
			if ( time() - $start_time > $timeout ) {
				return false;
			}

			// Output progress
			if ( $last_status !== $status ) {
				echo "Queue status: pending=" . $status['pending'] . ", processing=" . $status['processing'] . ", completed=" . $status['completed'] . ", failed=" . $status['failed'] . "\n";
				$last_status = $status;
			}

			sleep( $check_interval );
		}
	}

	/**
	 * Get failed action details
	 *
	 * @return array Failed actions with details
	 */
	public static function get_failed_actions() {
		if ( ! function_exists( 'as_get_scheduled_actions' ) ) {
			return [];
		}

		$actions = as_get_scheduled_actions( [
			'hook'    => self::ACTION_HOOK,
			'status'  => 'failed',
			'group'   => 'seopress-migrator',
		] );

		$details = [];
		foreach ( $actions as $action ) {
			$details[] = [
				'id'       => $action->get_id(),
				'args'     => $action->get_args(),
				'created'  => $action->get_date( 'created' ),
				'failed'   => $action->get_date( 'failed' ),
			];
		}

		return $details;
	}

	/**
	 * Retry failed action
	 *
	 * @param int $action_id Action ID
	 * @return int|false New action ID on success
	 */
	public static function retry_failed_action( $action_id ) {
		if ( ! function_exists( 'as_get_scheduled_action' ) ) {
			return false;
		}

		$action = as_get_scheduled_action( $action_id );

		if ( ! $action || 'failed' !== $action->get_status() ) {
			return false;
		}

		// Schedule new action with same args
		return as_schedule_single_action(
			time() + 60, // Retry after 60 seconds
			self::ACTION_HOOK,
			$action->get_args(),
			'seopress-migrator'
		);
	}

	/**
	 * Cancel a scheduled action
	 *
	 * @param int $action_id Action ID
	 * @return bool True on success
	 */
	public static function cancel_action( $action_id ) {
		if ( ! function_exists( 'as_unschedule_action' ) ) {
			return false;
		}

		as_unschedule_action( self::ACTION_HOOK, [], $action_id, 'seopress-migrator' );
		return true;
	}

	/**
	 * Get current batch configuration from action args
	 *
	 * @param array $args Action scheduler args
	 * @return array Batch configuration
	 */
	public static function parse_batch_config( $args ) {
		return [
			'task_type'   => $args[0]['task_type'] ?? '',
			'task_config' => $args[0]['config'] ?? [],
		];
	}
}
