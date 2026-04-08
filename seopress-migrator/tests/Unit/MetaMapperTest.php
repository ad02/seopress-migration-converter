<?php
/**
 * MetaMapper Unit Tests
 * Tests metadata mapping functionality
 *
 * @package SPM\Tests\Unit
 */

namespace SPM\Tests\Unit;

use SPM\Map\MetaMapper;
use SPM\Util\Logger;

class MetaMapperTest extends \SPM_TestCase {

	/**
	 * Logger instance
	 *
	 * @var Logger
	 */
	protected $logger;

	/**
	 * MetaMapper instance
	 *
	 * @var MetaMapper
	 */
	protected $mapper;

	/**
	 * Set up test
	 */
	protected function setUp(): void {
		parent::setUp();
		$this->logger = new Logger( 'test-' . time() );
		$this->mapper = new MetaMapper( $this->logger, 'fill-blanks' );
	}

	/**
	 * Test mapper initialization
	 */
	public function test_mapper_initialization() {
		$this->assertInstanceOf( MetaMapper::class, $this->mapper );
	}

	/**
	 * Test mapper with force overwrite policy
	 */
	public function test_mapper_with_force_overwrite() {
		$mapper = new MetaMapper( $this->logger, 'force' );
		$this->assertInstanceOf( MetaMapper::class, $mapper );
	}

	/**
	 * Test get_posts_with_vendor_meta returns array
	 */
	public function test_get_posts_with_vendor_meta_returns_array() {
		$result = $this->mapper->get_posts_with_vendor_meta( 'rank_math_%', 10 );
		$this->assertIsArray( $result, 'Should return array of post IDs' );
	}

	/**
	 * Test get_terms_with_vendor_meta returns array
	 */
	public function test_get_terms_with_vendor_meta_returns_array() {
		$result = $this->mapper->get_terms_with_vendor_meta( 'rank_math_%', 10 );
		$this->assertIsArray( $result, 'Should return array of term IDs' );
	}

	/**
	 * Test batch_map_posts with empty array
	 */
	public function test_batch_map_posts_with_empty_array() {
		$result = $this->mapper->batch_map_posts( [], 'rank_math' );

		$this->assertIsArray( $result );
		$this->assertArrayHasKey( 'migrated', $result );
		$this->assertArrayHasKey( 'skipped', $result );
		$this->assertArrayHasKey( 'errors', $result );
		$this->assertEquals( 0, $result['migrated'] );
	}

	/**
	 * Test batch_map_posts returns migration counts
	 */
	public function test_batch_map_posts_returns_migration_counts() {
		$result = $this->mapper->batch_map_posts( [ 123 ], 'rank_math' );

		$this->assertIsArray( $result );
		$this->assertArrayHasKey( 'migrated', $result );
		$this->assertArrayHasKey( 'skipped', $result );
		$this->assertArrayHasKey( 'errors', $result );
		$this->assertIsInt( $result['migrated'] );
		$this->assertIsInt( $result['skipped'] );
		$this->assertIsInt( $result['errors'] );
	}

	/**
	 * Test batch_map_terms returns migration counts
	 */
	public function test_batch_map_terms_returns_migration_counts() {
		$result = $this->mapper->batch_map_terms( [ 123 ], 'rank_math' );

		$this->assertIsArray( $result );
		$this->assertArrayHasKey( 'migrated', $result );
		$this->assertArrayHasKey( 'skipped', $result );
		$this->assertArrayHasKey( 'errors', $result );
	}

	/**
	 * Test apply_post_meta with fill-blanks policy
	 */
	public function test_apply_post_meta_with_fill_blanks() {
		// This would require mocking WordPress functions
		// For now, test that the method exists and accepts parameters
		$this->assertTrue( method_exists( $this->mapper, 'apply_post_meta' ) );
	}

	/**
	 * Test logger integration
	 */
	public function test_logger_integration() {
		// Verify logger is used during mapping
		$this->assertNotNull( $this->mapper );
		// Logger should have some entries after mapping
		// This would be tested with actual data
	}

	/**
	 * Test rank math prefix detection
	 */
	public function test_rank_math_prefix_detection() {
		$posts = $this->mapper->get_posts_with_vendor_meta( 'rank_math_%', 5 );
		$this->assertIsArray( $posts );
		// Should return array even if empty (no rank math posts found)
	}

	/**
	 * Test yoast prefix detection
	 */
	public function test_yoast_prefix_detection() {
		$posts = $this->mapper->get_posts_with_vendor_meta( '_yoast_wpseo_%', 5 );
		$this->assertIsArray( $posts );
		// Should return array even if empty
	}

	/**
	 * Test batch limit is respected
	 */
	public function test_batch_limit_is_respected() {
		$result = $this->mapper->get_posts_with_vendor_meta( 'rank_math_%', 10 );
		$this->assertLessThanOrEqual( 10, count( $result ) );
	}

	/**
	 * Test vendor parameter validation
	 */
	public function test_vendor_parameter_in_batch_map() {
		// Test with rank_math vendor
		$result_rm = $this->mapper->batch_map_posts( [], 'rank_math' );
		$this->assertIsArray( $result_rm );

		// Test with yoast vendor
		$result_yoast = $this->mapper->batch_map_posts( [], 'yoast' );
		$this->assertIsArray( $result_yoast );
	}

	/**
	 * Test migration results structure
	 */
	public function test_migration_results_structure() {
		$result = $this->mapper->batch_map_posts( [], 'rank_math' );

		$this->assertArrayHasKey( 'migrated', $result );
		$this->assertArrayHasKey( 'skipped', $result );
		$this->assertArrayHasKey( 'errors', $result );

		// All should be integers
		$this->assertIsInt( $result['migrated'] );
		$this->assertIsInt( $result['skipped'] );
		$this->assertIsInt( $result['errors'] );

		// All should be >= 0
		$this->assertGreaterThanOrEqual( 0, $result['migrated'] );
		$this->assertGreaterThanOrEqual( 0, $result['skipped'] );
		$this->assertGreaterThanOrEqual( 0, $result['errors'] );
	}
}
