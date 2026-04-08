<?php
/**
 * WP-CLI Commands
 * Command-line interface for SEOPress Migrator
 *
 * @package SPM\CLI
 */

namespace SPM\CLI;

use SPM\Detect\Sources;
use SPM\Runner\Runner;
use SPM\Runner\Queue;
use SPM\Backup\Snapshot;
use SPM\Util\Logger;
use WP_CLI;

class Commands {

	/**
	 * Detect available SEO plugin sources and data
	 *
	 * ## EXAMPLES
	 *
	 *     wp seopress-migrate detect
	 *
	 * @when after_wp_load
	 */
	public function detect() {
		WP_CLI::log( '🔍 Detecting SEO plugin sources...' );

		$detection = Sources::detect_all();

		// Check if Action Scheduler available
		if ( ! function_exists( 'as_schedule_single_action' ) ) {
			WP_CLI::warning( '⚠️  Action Scheduler not installed. Install it to use batch processing.' );
		}

		WP_CLI::line( '' );
		WP_CLI::line( '📊 DETECTED SOURCES' );
		WP_CLI::line( str_repeat( '=', 50 ) );

		// SEOPress
		$status = $detection['seopress']['active'] ? '✅ ACTIVE' : '❌ NOT ACTIVE';
		WP_CLI::line( "SEOPress: {$status} (v{$detection['seopress']['version']})" );
		if ( $detection['seopress']['pro'] ) {
			WP_CLI::line( "  └─ PRO version detected" );
		}

		WP_CLI::line( '' );

		// Rank Math
		if ( in_array( 'rank_math', $detection['summary']['sources_found'], true ) ) {
			WP_CLI::success( "Rank Math: Found (v{$detection['rank_math']['version']})" );
			WP_CLI::line( "  └─ Meta: {$detection['rank_math']['meta_count']} posts/terms" );
			WP_CLI::line( "  └─ Redirects: {$detection['rank_math']['redirect_count']}" );
		} else {
			WP_CLI::line( "Rank Math: ❌ Not found or no data" );
		}

		WP_CLI::line( '' );

		// Yoast
		if ( in_array( 'yoast', $detection['summary']['sources_found'], true ) ) {
			WP_CLI::success( "Yoast SEO: Found (v{$detection['yoast']['version']})" );
			WP_CLI::line( "  └─ Meta: {$detection['yoast']['meta_count']} posts/terms" );
		} else {
			WP_CLI::line( "Yoast SEO: ❌ Not found or no data" );
		}

		WP_CLI::line( '' );

		// Redirection
		if ( in_array( 'redirection', $detection['summary']['sources_found'], true ) ) {
			WP_CLI::success( "Redirection Plugin: Found (v{$detection['redirection']['version']})" );
			WP_CLI::line( "  └─ Redirects: {$detection['redirection']['redirect_count']}" );
		} else {
			WP_CLI::line( "Redirection Plugin: ❌ Not found or no data" );
		}

		WP_CLI::line( '' );
		WP_CLI::line( str_repeat( '=', 50 ) );

		// Summary
		WP_CLI::line( '📈 MIGRATION SUMMARY' );
		WP_CLI::line( "Total sources found: {$detection['summary']['total_meta_count']} meta + {$detection['summary']['total_redirects']} redirects" );

		if ( ! $detection['summary']['has_data_to_migrate'] ) {
			WP_CLI::warning( 'No data found to migrate. Install and activate a supported SEO plugin.' );
			return;
		}

		WP_CLI::success( '✅ Ready to migrate! Run: wp seopress-migrate run --help' );
	}

	/**
	 * Run migration
	 *
	 * ## OPTIONS
	 *
	 * [--what=<types>]
	 * : What to migrate (comma-separated): meta,settings,redirects,xml
	 * ---
	 * default: meta,settings,redirects
	 *
	 * [--overwrite=<policy>]
	 * : Overwrite policy: fill-blanks (default) or force
	 * ---
	 * default: fill-blanks
	 *
	 * [--prefer=<source>]
	 * : On redirect conflicts, prefer: seopress (default) or vendor
	 * ---
	 * default: seopress
	 *
	 * [--batch-size=<number>]
	 * : Batch size (default: 50)
	 * ---
	 * default: 50
	 *
	 * [--dry-run]
	 * : Preview changes without making them
	 *
	 * [--no-queue]
	 * : Process immediately instead of using Action Scheduler
	 *
	 * [--wait-for-queue=<seconds>]
	 * : Wait for queued tasks to complete (default: 600)
	 * ---
	 * default: 600
	 *
	 * ## EXAMPLES
	 *
	 *     # Dry run all migration types
	 *     wp seopress-migrate run --dry-run
	 *
	 *     # Migrate only metadata (fill blanks only)
	 *     wp seopress-migrate run --what=meta --overwrite=fill-blanks
	 *
	 *     # Force overwrite all data
	 *     wp seopress-migrate run --what=meta,settings,redirects --overwrite=force
	 *
	 *     # Prefer existing SEOPress redirects over vendor
	 *     wp seopress-migrate run --what=redirects --prefer=seopress
	 *
	 * @when after_wp_load
	 */
	public function run( $args = [], $assoc_args = [] ) {
		$what = isset( $assoc_args['what'] ) ? explode( ',', $assoc_args['what'] ) : [ 'meta', 'settings', 'redirects' ];
		$what = array_map( 'trim', $what );
		$overwrite = isset( $assoc_args['overwrite'] ) ? $assoc_args['overwrite'] : 'fill-blanks';
		$prefer = isset( $assoc_args['prefer'] ) ? $assoc_args['prefer'] : 'seopress';
		$dry_run = isset( $assoc_args['dry-run'] );
		$use_queue = ! isset( $assoc_args['no-queue'] );
		$wait_timeout = isset( $assoc_args['wait-for-queue'] ) ? (int) $assoc_args['wait-for-queue'] : 600;

		// Validate options
		if ( ! in_array( $overwrite, [ 'fill-blanks', 'force' ], true ) ) {
			WP_CLI::error( "Invalid overwrite policy: {$overwrite}" );
		}

		if ( ! in_array( $prefer, [ 'vendor', 'seopress' ], true ) ) {
			WP_CLI::error( "Invalid prefer option: {$prefer}" );
		}

		// Check SEOPress
		if ( ! function_exists( 'seopress' ) ) {
			WP_CLI::error( 'SEOPress is not active. Please activate it first.' );
		}

		// Check Action Scheduler if using queue
		if ( $use_queue && ! function_exists( 'as_schedule_single_action' ) ) {
			WP_CLI::warning( '⚠️  Action Scheduler not available. Switching to immediate processing.' );
			$use_queue = false;
		}

		WP_CLI::log( '' );
		WP_CLI::line( '🚀 SEOPress Migration' );
		WP_CLI::line( str_repeat( '=', 50 ) );
		WP_CLI::line( "Types: " . implode( ', ', $what ) );
		WP_CLI::line( "Overwrite: {$overwrite}" );
		WP_CLI::line( "Redirect conflict: prefer {$prefer}" );
		WP_CLI::line( "Dry run: " . ( $dry_run ? 'YES' : 'NO' ) );
		WP_CLI::line( "Queue mode: " . ( $use_queue ? 'YES' : 'NO' ) );
		WP_CLI::line( str_repeat( '=', 50 ) );
		WP_CLI::line( '' );

		// Create runner
		$runner = new Runner( '', [
			'what'      => $what,
			'overwrite' => $overwrite,
			'prefer'    => $prefer,
			'dry_run'   => $dry_run,
			'use_queue' => $use_queue,
		] );

		// Execute
		WP_CLI::log( '⏳ Executing migration...' );
		$results = $runner->execute();

		// Display results
		$this->display_results( $results );

		// Wait for queue if needed
		if ( $use_queue && ! $dry_run ) {
			WP_CLI::log( '' );
			WP_CLI::log( '⏳ Waiting for batch queue to complete...' );
			if ( $runner->wait_for_completion( $wait_timeout ) ) {
				WP_CLI::success( '✅ Batch queue completed' );
			} else {
				WP_CLI::warning( '⚠️  Batch queue timeout. Some tasks may still be processing.' );
			}
		}

		// Generate report
		$logger = $runner->get_logger();
		$report_file = $logger->save_html_report();
		WP_CLI::log( '' );
		WP_CLI::success( "📊 Report saved: {$report_file}" );
		WP_CLI::success( "✅ Migration complete! Snapshot ID: {$runner->get_snapshot_id()}" );
	}

	/**
	 * Rollback a migration
	 *
	 * ## OPTIONS
	 *
	 * [--snapshot-id=<id>]
	 * : Snapshot ID to rollback (if not specified, rolls back latest)
	 *
	 * [--confirm]
	 * : Skip confirmation prompt
	 *
	 * ## EXAMPLES
	 *
	 *     wp seopress-migrate rollback
	 *
	 *     wp seopress-migrate rollback --snapshot-id=20241029-143022-abc12345
	 *
	 * @when after_wp_load
	 */
	public function rollback( $args = [], $assoc_args = [] ) {
		$snapshot_id = isset( $assoc_args['snapshot-id'] ) ? $assoc_args['snapshot-id'] : null;

		// Get snapshot ID if not provided
		if ( ! $snapshot_id ) {
			$snapshots = Snapshot::list_snapshots();
			if ( empty( $snapshots ) ) {
				WP_CLI::error( 'No snapshots found to rollback.' );
			}
			$snapshot_id = $snapshots[0]; // Most recent
		}

		// Get snapshot
		$snapshot = Snapshot::get_snapshot( $snapshot_id );
		if ( ! $snapshot ) {
			WP_CLI::error( "Snapshot not found: {$snapshot_id}" );
		}

		WP_CLI::line( '' );
		WP_CLI::line( '🔄 SEOPress Migration Rollback' );
		WP_CLI::line( str_repeat( '=', 50 ) );
		WP_CLI::line( "Snapshot ID: {$snapshot_id}" );
		WP_CLI::line( "Created: {$snapshot['timestamp']}" );
		WP_CLI::line( str_repeat( '=', 50 ) );
		WP_CLI::line( '' );

		// Confirmation
		if ( ! isset( $assoc_args['confirm'] ) ) {
			WP_CLI::warning( '⚠️  This will restore SEOPress data to pre-migration state.' );
			WP_CLI::line( 'Continue? [y/n] ' );
			$response = trim( fgets( STDIN ) );
			if ( 'y' !== strtolower( $response ) ) {
				WP_CLI::log( 'Rollback cancelled.' );
				return;
			}
		}

		WP_CLI::log( '⏳ Rolling back migration...' );

		// TODO: Implement rollback logic
		WP_CLI::warning( '🔧 Rollback functionality coming soon. For now, manually restore from database backup.' );

		WP_CLI::log( 'Rollback process complete.' );
	}

	/**
	 * List migration snapshots
	 *
	 * ## EXAMPLES
	 *
	 *     wp seopress-migrate list-snapshots
	 *
	 * @when after_wp_load
	 */
	public function list_snapshots() {
		$snapshots = Snapshot::list_snapshots();

		if ( empty( $snapshots ) ) {
			WP_CLI::line( 'No migration snapshots found.' );
			return;
		}

		WP_CLI::line( 'Migration Snapshots:' );
		WP_CLI::line( str_repeat( '=', 60 ) );

		foreach ( $snapshots as $snapshot_id ) {
			$snapshot = Snapshot::get_snapshot( $snapshot_id );
			if ( $snapshot ) {
				WP_CLI::line( "ID: {$snapshot_id}" );
				WP_CLI::line( "  Created: {$snapshot['timestamp']}" );
				WP_CLI::line( "  SEOPress Version: {$snapshot['seopress_version']}" );
				WP_CLI::line( '' );
			}
		}
	}

	/**
	 * Get migration report
	 *
	 * ## OPTIONS
	 *
	 * [--snapshot-id=<id>]
	 * : Snapshot ID (if not specified, uses latest)
	 *
	 * [--format=<format>]
	 * : Output format: html or json
	 * ---
	 * default: html
	 *
	 * ## EXAMPLES
	 *
	 *     wp seopress-migrate report
	 *
	 *     wp seopress-migrate report --snapshot-id=20241029-143022-abc12345 --format=json
	 *
	 * @when after_wp_load
	 */
	public function report( $args = [], $assoc_args = [] ) {
		$snapshot_id = isset( $assoc_args['snapshot-id'] ) ? $assoc_args['snapshot-id'] : null;
		$format = isset( $assoc_args['format'] ) ? $assoc_args['format'] : 'html';

		// Get snapshot ID if not provided
		if ( ! $snapshot_id ) {
			$snapshots = Snapshot::list_snapshots();
			if ( empty( $snapshots ) ) {
				WP_CLI::error( 'No snapshots found.' );
			}
			$snapshot_id = $snapshots[0];
		}

		// Get logger
		$logger = new Logger( $snapshot_id );
		$entries = $logger->get_entries();

		if ( empty( $entries ) ) {
			WP_CLI::line( "No log entries for snapshot: {$snapshot_id}" );
			return;
		}

		if ( 'html' === $format ) {
			$report_file = $logger->save_html_report();
			WP_CLI::success( "Report saved: {$report_file}" );
		} elseif ( 'json' === $format ) {
			$summary = $logger->get_summary();
			WP_CLI::line( json_encode( $summary, JSON_PRETTY_PRINT ) );
		}
	}

	/**
	 * Queue status
	 *
	 * ## EXAMPLES
	 *
	 *     wp seopress-migrate queue-status
	 *
	 * @when after_wp_load
	 */
	public function queue_status() {
		if ( ! function_exists( 'as_get_scheduled_actions' ) ) {
			WP_CLI::error( 'Action Scheduler not installed.' );
		}

		$status = Queue::get_queue_status();

		WP_CLI::line( 'Action Scheduler Queue Status:' );
		WP_CLI::line( str_repeat( '=', 40 ) );
		WP_CLI::line( "Pending:     {$status['pending']}" );
		WP_CLI::line( "Processing:  {$status['processing']}" );
		WP_CLI::line( "Completed:   {$status['completed']}" );
		WP_CLI::line( "Failed:      {$status['failed']}" );
		WP_CLI::line( str_repeat( '=', 40 ) );

		// Show failed actions if any
		if ( $status['failed'] > 0 ) {
			WP_CLI::warning( '⚠️  Failed actions detected' );
			$failed = Queue::get_failed_actions();
			foreach ( $failed as $action ) {
				WP_CLI::line( "  ID: {$action['id']}, Created: {$action['created']}" );
			}
		}
	}

	/**
	 * Clear queue
	 *
	 * ## EXAMPLES
	 *
	 *     wp seopress-migrate clear-queue
	 *
	 * @when after_wp_load
	 */
	public function clear_queue() {
		if ( ! function_exists( 'as_unschedule_all_actions' ) ) {
			WP_CLI::error( 'Action Scheduler not installed.' );
		}

		WP_CLI::log( 'Clearing pending migration tasks...' );
		$cleared = Queue::clear_pending();
		WP_CLI::success( "Cleared {$cleared} pending actions." );
	}

	/**
	 * Import Rank Math redirects directly (bypasses queue)
	 *
	 * ## EXAMPLES
	 *
	 *     wp seopress-migrate import-rank-math-redirects
	 *
	 * @when after_wp_load
	 */
	public function import_rank_math_redirects() {
		WP_CLI::log( '🔄 Starting direct import of Rank Math redirects...' );

		// Check SEOPress is active
		if ( ! function_exists( 'seopress' ) ) {
			WP_CLI::error( 'SEOPress plugin must be active to import redirects.' );
		}

		// Import redirects directly
		require_once SPM_DIR . '/src/Import/DirectRedirectImporter.php';

		$importer = new \SPM\Import\DirectRedirectImporter();
		$result = $importer->import_rank_math_redirects();

		WP_CLI::line( '' );
		WP_CLI::line( '📊 IMPORT RESULTS' );
		WP_CLI::line( str_repeat( '=', 50 ) );
		WP_CLI::line( "Total redirects: {$result['total']}" );
		WP_CLI::success( "✅ Migrated: {$result['migrated']}" );
		WP_CLI::warning( "⏭️  Skipped: {$result['skipped']}" );
		if ( $result['errors'] > 0 ) {
			WP_CLI::error( "❌ Errors: {$result['errors']}" );
		}
		WP_CLI::line( str_repeat( '=', 50 ) );

		if ( $result['migrated'] > 0 ) {
			WP_CLI::success( "✅ Successfully imported {$result['migrated']} redirects!" );
		}
	}

	/**
	 * Verify SEOPress redirects were created
	 *
	 * ## EXAMPLES
	 *
	 *     wp seopress-migrate verify-redirects
	 *
	 * @when after_wp_load
	 */
	public function verify_redirects() {
		global $wpdb;

		WP_CLI::log( '🔍 Checking SEOPress redirects in database...' );

		// Count total seopress_redirect posts
		$total_redirects = (int) $wpdb->get_var(
			"SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'seopress_redirect'"
		);

		// Count published ones
		$published_redirects = (int) $wpdb->get_var(
			"SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'seopress_redirect' AND post_status = 'publish'"
		);

		// Get sample redirects with their metadata
		$samples = $wpdb->get_results(
			"SELECT p.ID, p.post_title, pm1.meta_value as source, pm2.meta_value as destination, pm3.meta_value as code
			 FROM {$wpdb->posts} p
			 LEFT JOIN {$wpdb->postmeta} pm1 ON p.ID = pm1.post_id AND pm1.meta_key = '_seopress_redirections_value_from'
			 LEFT JOIN {$wpdb->postmeta} pm2 ON p.ID = pm2.post_id AND pm2.meta_key = '_seopress_redirections_value'
			 LEFT JOIN {$wpdb->postmeta} pm3 ON p.ID = pm3.post_id AND pm3.meta_key = '_seopress_redirections_code'
			 WHERE p.post_type = 'seopress_redirect'
			 LIMIT 10"
		);

		WP_CLI::line( '' );
		WP_CLI::line( '📊 SEOPRESS REDIRECTS DATABASE CHECK' );
		WP_CLI::line( str_repeat( '=', 70 ) );
		WP_CLI::success( "Total seopress_redirect posts: {$total_redirects}" );
		WP_CLI::line( "Published: {$published_redirects}" );
		WP_CLI::line( '' );

		if ( ! empty( $samples ) ) {
			WP_CLI::line( '📋 Sample Redirects (first 10):' );
			WP_CLI::line( str_repeat( '-', 70 ) );

			foreach ( $samples as $redirect ) {
				$code = $redirect->code ?: 'N/A';
				WP_CLI::line( sprintf(
					"ID: %d | FROM: %s | TO: %s | CODE: %s",
					$redirect->ID,
					$redirect->source ?: '(empty)',
					$redirect->destination ?: '(empty)',
					$code
				) );
			}
		} else {
			WP_CLI::warning( 'No SEOPress redirects found in database!' );
		}

		WP_CLI::line( str_repeat( '=', 70 ) );
	}

	/**
	 * Display migration results
	 *
	 * @param array $results Migration results
	 */
	private function display_results( $results ) {
		WP_CLI::line( '' );
		WP_CLI::line( '📊 MIGRATION RESULTS' );
		WP_CLI::line( str_repeat( '=', 50 ) );

		if ( isset( $results['by_type'] ) ) {
			foreach ( $results['by_type'] as $type => $type_result ) {
				if ( isset( $type_result['migrated'] ) ) {
					WP_CLI::line( "{$type}: {$type_result['migrated']} migrated, {$type_result['skipped']} skipped, {$type_result['errors']} errors" );
				}
			}
		}

		WP_CLI::line( str_repeat( '=', 50 ) );
	}
}
