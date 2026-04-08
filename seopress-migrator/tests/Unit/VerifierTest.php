<?php
/**
 * Verifier Unit Tests
 * Tests post-migration verification system
 *
 * @package SPM\Tests\Unit
 */

namespace SPM\Tests\Unit;

use SPM\Verify\Verifier;
use SPM\Util\Logger;

class VerifierTest extends \SPM_TestCase {

	/**
	 * Verifier instance
	 *
	 * @var Verifier
	 */
	protected $verifier;

	/**
	 * Set up test
	 */
	protected function setUp(): void {
		parent::setUp();
		$this->verifier = new Verifier();
	}

	/**
	 * Test verifier initialization
	 */
	public function test_verifier_initialization() {
		$this->assertInstanceOf( Verifier::class, $this->verifier );
	}

	/**
	 * Test verifier with custom logger
	 */
	public function test_verifier_with_custom_logger() {
		$logger = new Logger( 'test-verify-' . time() );
		$verifier = new Verifier( $logger );
		$this->assertInstanceOf( Verifier::class, $verifier );
	}

	/**
	 * Test run_all returns array with correct structure
	 */
	public function test_run_all_returns_correct_structure() {
		$result = $this->verifier->run_all();

		$this->assertIsArray( $result );
		$this->assertArrayHasKey( 'timestamp', $result );
		$this->assertArrayHasKey( 'checks', $result );
		$this->assertArrayHasKey( 'sample_posts', $result );
		$this->assertArrayHasKey( 'sample_redirects', $result );
		$this->assertArrayHasKey( 'summary', $result );
	}

	/**
	 * Test checks array has required checks
	 */
	public function test_checks_array_has_required_checks() {
		$result = $this->verifier->run_all();

		$this->assertArrayHasKey( 'seopress_active', $result['checks'] );
		$this->assertArrayHasKey( 'seopress_version', $result['checks'] );
		$this->assertArrayHasKey( 'meta_presence', $result['checks'] );
		$this->assertArrayHasKey( 'options_saved', $result['checks'] );
		$this->assertArrayHasKey( 'redirects_created', $result['checks'] );
	}

	/**
	 * Test each check has required fields
	 */
	public function test_each_check_has_required_fields() {
		$result = $this->verifier->run_all();

		foreach ( $result['checks'] as $check_name => $check ) {
			$this->assertArrayHasKey( 'name', $check, "Check {$check_name} missing 'name'" );
			$this->assertArrayHasKey( 'passed', $check, "Check {$check_name} missing 'passed'" );
			$this->assertArrayHasKey( 'message', $check, "Check {$check_name} missing 'message'" );
		}
	}

	/**
	 * Test passed field is boolean
	 */
	public function test_passed_field_is_boolean() {
		$result = $this->verifier->run_all();

		foreach ( $result['checks'] as $check ) {
			$this->assertIsBool( $check['passed'], 'Passed field should be boolean' );
		}
	}

	/**
	 * Test summary has correct counts
	 */
	public function test_summary_has_correct_counts() {
		$result = $this->verifier->run_all();

		$summary = $result['summary'];
		$this->assertArrayHasKey( 'total_checks', $summary );
		$this->assertArrayHasKey( 'passed_checks', $summary );
		$this->assertArrayHasKey( 'failed_checks', $summary );
		$this->assertArrayHasKey( 'verified_posts', $summary );
		$this->assertArrayHasKey( 'verified_redirects', $summary );

		// Check totals match
		$total = $summary['passed_checks'] + $summary['failed_checks'];
		$this->assertEquals( $summary['total_checks'], $total );
	}

	/**
	 * Test sample_posts is array
	 */
	public function test_sample_posts_is_array() {
		$result = $this->verifier->run_all();
		$this->assertIsArray( $result['sample_posts'] );
	}

	/**
	 * Test sample_redirects is array
	 */
	public function test_sample_redirects_is_array() {
		$result = $this->verifier->run_all();
		$this->assertIsArray( $result['sample_redirects'] );
	}

	/**
	 * Test check_post_meta returns correct structure
	 */
	public function test_check_post_meta_returns_correct_structure() {
		$result = $this->verifier->check_post_meta( 1 );

		$this->assertIsArray( $result );
		$this->assertArrayHasKey( 'post_id', $result );
		$this->assertArrayHasKey( 'has_title', $result );
		$this->assertArrayHasKey( 'has_desc', $result );
		$this->assertArrayHasKey( 'has_canonical', $result );
		$this->assertArrayHasKey( 'complete', $result );
	}

	/**
	 * Test test_redirect_response returns correct structure
	 */
	public function test_test_redirect_response_returns_correct_structure() {
		$result = $this->verifier->test_redirect_response( 1 );

		$this->assertIsArray( $result );
		$this->assertArrayHasKey( 'redirect_id', $result );
		$this->assertArrayHasKey( 'from', $result );
		$this->assertArrayHasKey( 'to', $result );
		$this->assertArrayHasKey( 'expected_code', $result );
		$this->assertArrayHasKey( 'tested', $result );
		$this->assertArrayHasKey( 'actual_code', $result );
		$this->assertArrayHasKey( 'error', $result );
	}

	/**
	 * Test get_health_status returns valid status
	 */
	public function test_get_health_status_returns_valid_status() {
		$status = $this->verifier->get_health_status();
		$this->assertIsString( $status );
		$this->assertContains( $status, [ 'healthy', 'warning', 'error' ] );
	}

	/**
	 * Test seopress_active check
	 */
	public function test_seopress_active_check() {
		$result = $this->verifier->run_all();
		$check = $result['checks']['seopress_active'];

		$this->assertArrayHasKey( 'passed', $check );
		$this->assertIsBool( $check['passed'] );
	}

	/**
	 * Test seopress_version check
	 */
	public function test_seopress_version_check() {
		$result = $this->verifier->run_all();
		$check = $result['checks']['seopress_version'];

		$this->assertArrayHasKey( 'passed', $check );
		$this->assertArrayHasKey( 'version', $check );
	}

	/**
	 * Test meta_presence check
	 */
	public function test_meta_presence_check() {
		$result = $this->verifier->run_all();
		$check = $result['checks']['meta_presence'];

		$this->assertArrayHasKey( 'passed', $check );
		$this->assertArrayHasKey( 'count', $check );
		$this->assertIsInt( $check['count'] );
	}

	/**
	 * Test options_saved check
	 */
	public function test_options_saved_check() {
		$result = $this->verifier->run_all();
		$check = $result['checks']['options_saved'];

		$this->assertArrayHasKey( 'passed', $check );
		$this->assertArrayHasKey( 'count', $check );
		$this->assertIsInt( $check['count'] );
	}

	/**
	 * Test redirects_created check
	 */
	public function test_redirects_created_check() {
		$result = $this->verifier->run_all();
		$check = $result['checks']['redirects_created'];

		$this->assertArrayHasKey( 'passed', $check );
		$this->assertArrayHasKey( 'count', $check );
		$this->assertIsInt( $check['count'] );
	}

	/**
	 * Test verification timestamp is present
	 */
	public function test_verification_timestamp_is_present() {
		$result = $this->verifier->run_all();
		$this->assertNotEmpty( $result['timestamp'] );
	}

	/**
	 * Test sample post size limit
	 */
	public function test_sample_post_size_limit() {
		$result = $this->verifier->run_all();
		$this->assertLessThanOrEqual( 10, count( $result['sample_posts'] ) );
	}

	/**
	 * Test sample redirect size limit
	 */
	public function test_sample_redirect_size_limit() {
		$result = $this->verifier->run_all();
		$this->assertLessThanOrEqual( 5, count( $result['sample_redirects'] ) );
	}
}
