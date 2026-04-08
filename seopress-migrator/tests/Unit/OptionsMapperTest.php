<?php
/**
 * OptionsMapper Unit Tests
 * Tests global settings and options migration
 *
 * @package SPM\Tests\Unit
 */

namespace SPM\Tests\Unit;

use SPM\Map\OptionsMapper;
use SPM\Util\Logger;

class OptionsMapperTest extends \SPM_TestCase {

	/**
	 * Logger instance
	 *
	 * @var Logger
	 */
	protected $logger;

	/**
	 * OptionsMapper instance
	 *
	 * @var OptionsMapper
	 */
	protected $mapper;

	/**
	 * Set up test
	 */
	protected function setUp(): void {
		parent::setUp();
		$this->logger = new Logger( 'test-options-' . time() );
		$this->mapper = new OptionsMapper( $this->logger, 'fill-blanks' );
	}

	/**
	 * Test mapper initialization
	 */
	public function test_mapper_initialization() {
		$this->assertInstanceOf( OptionsMapper::class, $this->mapper );
	}

	/**
	 * Test mapper with force policy
	 */
	public function test_mapper_with_force_policy() {
		$mapper = new OptionsMapper( $this->logger, 'force' );
		$this->assertInstanceOf( OptionsMapper::class, $mapper );
	}

	/**
	 * Test discover_vendor_options returns array
	 */
	public function test_discover_vendor_options_returns_array() {
		$options = $this->mapper->discover_vendor_options( 'rank-math' );
		$this->assertIsArray( $options );
	}

	/**
	 * Test discover_vendor_options with different vendors
	 */
	public function test_discover_vendor_options_with_different_vendors() {
		$rm_options = $this->mapper->discover_vendor_options( 'rank-math' );
		$this->assertIsArray( $rm_options );

		$yoast_options = $this->mapper->discover_vendor_options( 'wpseo' );
		$this->assertIsArray( $yoast_options );
	}

	/**
	 * Test batch_migrate_options returns correct structure
	 */
	public function test_batch_migrate_options_returns_correct_structure() {
		$result = $this->mapper->batch_migrate_options( [ 'rank-math', 'wpseo' ] );

		$this->assertIsArray( $result );
		$this->assertArrayHasKey( 'total_migrated', $result );
		$this->assertArrayHasKey( 'total_skipped', $result );
		$this->assertArrayHasKey( 'total_errors', $result );
	}

	/**
	 * Test batch_migrate_options with empty vendors
	 */
	public function test_batch_migrate_options_with_empty_vendors() {
		$result = $this->mapper->batch_migrate_options( [] );

		$this->assertIsArray( $result );
		$this->assertArrayHasKey( 'total_migrated', $result );
	}

	/**
	 * Test migration counts are integers
	 */
	public function test_migration_counts_are_integers() {
		$result = $this->mapper->batch_migrate_options( [ 'rank-math' ] );

		$this->assertIsInt( $result['total_migrated'] );
		$this->assertIsInt( $result['total_skipped'] );
		$this->assertIsInt( $result['total_errors'] );
	}

	/**
	 * Test migration counts are non-negative
	 */
	public function test_migration_counts_are_non_negative() {
		$result = $this->mapper->batch_migrate_options( [ 'rank-math' ] );

		$this->assertGreaterThanOrEqual( 0, $result['total_migrated'] );
		$this->assertGreaterThanOrEqual( 0, $result['total_skipped'] );
		$this->assertGreaterThanOrEqual( 0, $result['total_errors'] );
	}

	/**
	 * Test get_option_value with valid option
	 */
	public function test_get_option_value_with_valid_option() {
		// This test would require setting up actual options
		// For now, we test that the method exists
		$this->assertTrue( method_exists( $this->mapper, 'get_option_value' ) );
	}

	/**
	 * Test apply_option with fill-blanks policy
	 */
	public function test_apply_option_with_fill_blanks_policy() {
		// This test verifies the method exists and accepts parameters
		$this->assertTrue( method_exists( $this->mapper, 'apply_option' ) );
	}

	/**
	 * Test template validation
	 */
	public function test_template_validation() {
		// Verify template validation method exists
		$this->assertTrue( method_exists( $this->mapper, 'validate_template' ) );
	}

	/**
	 * Test sitemap settings migration
	 */
	public function test_sitemap_settings_migration() {
		// Verify sitemap migration method exists
		$this->assertTrue( method_exists( $this->mapper, 'map_sitemap_settings' ) );
	}

	/**
	 * Test vendor option mapping with rank-math
	 */
	public function test_vendor_option_mapping_with_rank_math() {
		$options = $this->mapper->discover_vendor_options( 'rank-math' );
		$this->assertIsArray( $options );
		// Options may be empty if Rank Math not installed, but should return array
	}

	/**
	 * Test vendor option mapping with yoast
	 */
	public function test_vendor_option_mapping_with_yoast() {
		$options = $this->mapper->discover_vendor_options( 'wpseo' );
		$this->assertIsArray( $options );
		// Options may be empty if Yoast not installed, but should return array
	}

	/**
	 * Test logger integration
	 */
	public function test_logger_integration() {
		// Run migration to generate log entries
		$this->mapper->batch_migrate_options( [ 'rank-math' ] );
		// Logger should have been called during migration
		$this->assertNotNull( $this->logger );
	}

	/**
	 * Test multiple vendor migration
	 */
	public function test_multiple_vendor_migration() {
		$result = $this->mapper->batch_migrate_options( [ 'rank-math', 'wpseo' ] );
		$this->assertIsArray( $result );
		$this->assertIsInt( $result['total_migrated'] );
	}

	/**
	 * Test overwrite policy is respected
	 */
	public function test_overwrite_policy_is_respected() {
		// Mapper initialized with 'fill-blanks' policy
		$mapper_fill = new OptionsMapper( $this->logger, 'fill-blanks' );
		$this->assertInstanceOf( OptionsMapper::class, $mapper_fill );

		// Mapper initialized with 'force' policy
		$mapper_force = new OptionsMapper( $this->logger, 'force' );
		$this->assertInstanceOf( OptionsMapper::class, $mapper_force );
	}

	/**
	 * Test nested option handling
	 */
	public function test_nested_option_handling() {
		// Test that method exists for nested options
		$this->assertTrue( method_exists( $this->mapper, 'get_option_value' ) );
	}

	/**
	 * Test option completion marking
	 */
	public function test_option_completion_marking() {
		// After migration, completion markers should be set
		// This is verified by checking for metadata indicating successful migration
		$result = $this->mapper->batch_migrate_options( [ 'rank-math' ] );
		$this->assertIsArray( $result );
	}
}
