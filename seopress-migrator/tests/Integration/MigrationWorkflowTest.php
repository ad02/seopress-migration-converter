<?php
/**
 * Migration Workflow Integration Tests
 * Tests complete migration workflows end-to-end
 *
 * @package SPM\Tests\Integration
 */

namespace SPM\Tests\Integration;

use SPM\Runner\Runner;
use SPM\Detect\Sources;
use SPM\Backup\Snapshot;
use SPM\Util\Logger;

class MigrationWorkflowTest extends \SPM_TestCase {

	/**
	 * Test detect workflow
	 */
	public function test_detect_workflow() {
		$detection = Sources::detect_all();

		$this->assertIsArray( $detection );
		$this->assertArrayHasKey( 'summary', $detection );
		$this->assertArrayHasKey( 'sources_found', $detection['summary'] );
		$this->assertIsArray( $detection['summary']['sources_found'] );
	}

	/**
	 * Test detection includes expected keys
	 */
	public function test_detection_includes_expected_keys() {
		$detection = Sources::detect_all();

		$this->assertArrayHasKey( 'rank_math', $detection );
		$this->assertArrayHasKey( 'yoast', $detection );
		$this->assertArrayHasKey( 'redirection', $detection );
		$this->assertArrayHasKey( 'seopress', $detection );
		$this->assertArrayHasKey( 'action_scheduler', $detection );
	}

	/**
	 * Test detection returns correct structure for each source
	 */
	public function test_detection_returns_correct_structure() {
		$detection = Sources::detect_all();

		foreach ( [ 'rank_math', 'yoast', 'redirection', 'seopress' ] as $source ) {
			$this->assertArrayHasKey( 'installed', $detection[ $source ] );
			$this->assertArrayHasKey( 'active', $detection[ $source ] );
			$this->assertIsBool( $detection[ $source ]['installed'] );
			$this->assertIsBool( $detection[ $source ]['active'] );
		}
	}

	/**
	 * Test runner initialization
	 */
	public function test_runner_initialization() {
		$runner = new Runner();
		$this->assertInstanceOf( Runner::class, $runner );
		$this->assertNotEmpty( $runner->get_snapshot_id() );
	}

	/**
	 * Test runner initialization with custom snapshot ID
	 */
	public function test_runner_initialization_with_custom_snapshot_id() {
		$snapshot_id = 'test-' . time();
		$runner = new Runner( $snapshot_id );
		$this->assertEquals( $snapshot_id, $runner->get_snapshot_id() );
	}

	/**
	 * Test runner with custom options
	 */
	public function test_runner_with_custom_options() {
		$options = [
			'what'      => [ 'meta' ],
			'overwrite' => 'force',
			'dry_run'   => true,
		];
		$runner = new Runner( '', $options );
		$this->assertInstanceOf( Runner::class, $runner );
	}

	/**
	 * Test runner execute returns array with required keys
	 */
	public function test_runner_execute_returns_array() {
		$runner = new Runner( 'test-' . time(), [ 'dry_run' => true ] );
		$result = $runner->execute();

		$this->assertIsArray( $result );
		$this->assertArrayHasKey( 'snapshot_id', $result );
		$this->assertArrayHasKey( 'status', $result );
	}

	/**
	 * Test runner.get_logger returns logger instance
	 */
	public function test_runner_get_logger_returns_logger() {
		$runner = new Runner();
		$logger = $runner->get_logger();
		$this->assertInstanceOf( Logger::class, $logger );
	}

	/**
	 * Test snapshot creation
	 */
	public function test_snapshot_creation() {
		$result = Snapshot::create_pre_migration_snapshot( [
			'include_options' => true,
			'include_meta'    => true,
		] );

		$this->assertIsArray( $result );
		$this->assertArrayHasKey( 'success', $result );
		$this->assertIsBool( $result['success'] );
	}

	/**
	 * Test snapshot retrieval
	 */
	public function test_snapshot_retrieval() {
		// Create snapshot
		$create_result = Snapshot::create_pre_migration_snapshot( [
			'include_options' => true,
			'include_meta'    => true,
		] );

		if ( $create_result['success'] ) {
			$snapshot_id = $create_result['snapshot_id'] ?? null;
			if ( $snapshot_id ) {
				$snapshot = Snapshot::get_snapshot( $snapshot_id );
				$this->assertIsArray( $snapshot );
			}
		}
	}

	/**
	 * Test snapshot list
	 */
	public function test_snapshot_list() {
		$snapshots = Snapshot::list_snapshots();
		$this->assertIsArray( $snapshots );
	}

	/**
	 * Test dry-run migration
	 */
	public function test_dry_run_migration() {
		$runner = new Runner( 'dry-run-' . time(), [
			'dry_run'  => true,
			'what'     => [ 'meta', 'settings', 'redirects' ],
		] );

		$result = $runner->execute();

		$this->assertIsArray( $result );
		$this->assertArrayHasKey( 'snapshot_id', $result );
		// Dry run should not create actual changes
		$this->assertArrayHasKey( 'status', $result );
	}

	/**
	 * Test migration with meta only
	 */
	public function test_migration_with_meta_only() {
		$runner = new Runner( 'meta-only-' . time(), [
			'dry_run' => true,
			'what'    => [ 'meta' ],
		] );

		$result = $runner->execute();
		$this->assertIsArray( $result );
	}

	/**
	 * Test migration with settings only
	 */
	public function test_migration_with_settings_only() {
		$runner = new Runner( 'settings-only-' . time(), [
			'dry_run' => true,
			'what'    => [ 'settings' ],
		] );

		$result = $runner->execute();
		$this->assertIsArray( $result );
	}

	/**
	 * Test migration with redirects only
	 */
	public function test_migration_with_redirects_only() {
		$runner = new Runner( 'redirects-only-' . time(), [
			'dry_run' => true,
			'what'    => [ 'redirects' ],
		] );

		$result = $runner->execute();
		$this->assertIsArray( $result );
	}

	/**
	 * Test migration with fill-blanks policy
	 */
	public function test_migration_with_fill_blanks_policy() {
		$runner = new Runner( 'fill-blanks-' . time(), [
			'dry_run'   => true,
			'overwrite' => 'fill-blanks',
		] );

		$result = $runner->execute();
		$this->assertIsArray( $result );
	}

	/**
	 * Test migration with force policy
	 */
	public function test_migration_with_force_policy() {
		$runner = new Runner( 'force-' . time(), [
			'dry_run'   => true,
			'overwrite' => 'force',
		] );

		$result = $runner->execute();
		$this->assertIsArray( $result );
	}

	/**
	 * Test migration with queue disabled
	 */
	public function test_migration_with_queue_disabled() {
		$runner = new Runner( 'no-queue-' . time(), [
			'dry_run'   => true,
			'use_queue' => false,
		] );

		$result = $runner->execute();
		$this->assertIsArray( $result );
	}

	/**
	 * Test runner.get_queue_status
	 */
	public function test_runner_get_queue_status() {
		$runner = new Runner();
		$status = $runner->get_queue_status();
		$this->assertIsArray( $status );
	}

	/**
	 * Test logger creates entries
	 */
	public function test_logger_creates_entries() {
		$logger = new Logger( 'test-log-' . time() );
		$logger->log( 'Test message', 'info', [ 'test' => true ] );

		$entries = $logger->get_entries();
		$this->assertIsArray( $entries );
	}

	/**
	 * Test logger generates HTML report
	 */
	public function test_logger_generates_html_report() {
		$logger = new Logger( 'test-html-' . time() );
		$logger->log( 'Test message', 'info' );

		$html = $logger->generate_html_report();
		$this->assertIsString( $html );
		$this->assertNotEmpty( $html );
		$this->assertStringContainsString( '<html', strtolower( $html ) );
	}

	/**
	 * Test complete workflow sequence
	 */
	public function test_complete_workflow_sequence() {
		// 1. Detect
		$detection = Sources::detect_all();
		$this->assertNotEmpty( $detection );

		// 2. Create runner
		$runner = new Runner( 'workflow-test-' . time(), [
			'dry_run' => true,
		] );
		$this->assertNotEmpty( $runner->get_snapshot_id() );

		// 3. Execute migration
		$result = $runner->execute();
		$this->assertIsArray( $result );
		$this->assertArrayHasKey( 'snapshot_id', $result );

		// 4. Get logger
		$logger = $runner->get_logger();
		$this->assertInstanceOf( Logger::class, $logger );

		// 5. Generate report
		$html_report = $logger->generate_html_report();
		$this->assertNotEmpty( $html_report );
	}

	/**
	 * Test workflow with multiple options
	 */
	public function test_workflow_with_multiple_options() {
		$runner = new Runner( 'multi-option-' . time(), [
			'what'      => [ 'meta', 'settings' ],
			'overwrite' => 'fill-blanks',
			'prefer'    => 'seopress',
			'dry_run'   => true,
			'use_queue' => false,
		] );

		$result = $runner->execute();
		$this->assertIsArray( $result );
		$this->assertArrayHasKey( 'snapshot_id', $result );
	}
}
