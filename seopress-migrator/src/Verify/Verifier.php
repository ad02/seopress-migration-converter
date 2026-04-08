<?php
/**
 * Post-Migration Verification
 * Performs automated smoke tests after migration
 *
 * @package SPM\Verify
 */

namespace SPM\Verify;

use SPM\Util\Logger;

class Verifier {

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
			$logger = new Logger( 'verify-' . date( 'Ymd-His' ) );
		}
		$this->logger = $logger;
	}

	/**
	 * Run all verification checks
	 *
	 * @return array Verification results
	 */
	public function run_all() {
		$results = [
			'timestamp'        => current_time( 'mysql', true ),
			'checks'           => [],
			'sample_posts'     => [],
			'sample_redirects' => [],
			'summary'          => [],
		];

		// Run checks
		$results['checks']['seopress_active'] = $this->check_seopress_active();
		$results['checks']['seopress_version'] = $this->check_seopress_version();
		$results['checks']['meta_presence'] = $this->check_seopress_meta_present();
		$results['checks']['options_saved'] = $this->check_options_saved();
		$results['checks']['redirects_created'] = $this->check_redirects_created();

		// Sample posts
		$results['sample_posts'] = $this->verify_sample_posts( 10 );

		// Sample redirects
		$results['sample_redirects'] = $this->verify_sample_redirects( 5 );

		// Build summary
		$results['summary'] = [
			'total_checks'  => count( $results['checks'] ),
			'passed_checks' => count( array_filter( $results['checks'], function( $c ) {
				return ! empty( $c['passed'] );
			} ) ),
			'failed_checks' => count( array_filter( $results['checks'], function( $c ) {
				return empty( $c['passed'] );
			} ) ),
			'verified_posts'     => count( $results['sample_posts'] ),
			'verified_redirects' => count( $results['sample_redirects'] ),
		];

		return $results;
	}

	/**
	 * Check if SEOPress is active
	 *
	 * @return array Check result
	 */
	private function check_seopress_active() {
		$active = function_exists( 'seopress' );

		$this->logger->log(
			'SEOPress active check',
			$active ? 'success' : 'error',
			[ 'active' => $active ]
		);

		return [
			'name'    => 'SEOPress Plugin Active',
			'passed'  => $active,
			'message' => $active ? 'SEOPress is active' : 'SEOPress is not active',
		];
	}

	/**
	 * Check SEOPress version
	 *
	 * @return array Check result
	 */
	private function check_seopress_version() {
		$version = defined( 'SEOPRESS_VERSION' ) ? SEOPRESS_VERSION : null;

		$passed = ! empty( $version );

		$this->logger->log(
			'SEOPress version check',
			$passed ? 'success' : 'warning',
			[ 'version' => $version ]
		);

		return [
			'name'    => 'SEOPress Version Available',
			'passed'  => $passed,
			'message' => $passed ? "SEOPress v{$version}" : 'Version not available',
			'version' => $version,
		];
	}

	/**
	 * Check if SEOPress meta is present
	 *
	 * @return array Check result
	 */
	private function check_seopress_meta_present() {
		global $wpdb;

		$count = (int) $wpdb->get_var(
			"SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE meta_key LIKE '_seopress_%' LIMIT 1000"
		);

		$passed = $count > 0;

		$this->logger->log(
			'SEOPress meta presence check',
			$passed ? 'success' : 'warning',
			[ 'meta_count' => $count ]
		);

		return [
			'name'    => 'SEOPress Metadata Present',
			'passed'  => $passed,
			'message' => $passed ? "Found {$count} SEOPress meta entries" : 'No SEOPress meta found',
			'count'   => $count,
		];
	}

	/**
	 * Check if options were saved
	 *
	 * @return array Check result
	 */
	private function check_options_saved() {
		global $wpdb;

		$count = (int) $wpdb->get_var(
			"SELECT COUNT(*) FROM {$wpdb->options} WHERE option_name LIKE 'seopress_%' LIMIT 100"
		);

		$passed = $count > 0;

		$this->logger->log(
			'Options saved check',
			$passed ? 'success' : 'warning',
			[ 'options_count' => $count ]
		);

		return [
			'name'    => 'SEOPress Options Saved',
			'passed'  => $passed,
			'message' => $passed ? "Found {$count} SEOPress options" : 'No options found',
			'count'   => $count,
		];
	}

	/**
	 * Check if redirects were created
	 *
	 * @return array Check result
	 */
	private function check_redirects_created() {
		global $wpdb;

		$count = (int) $wpdb->get_var(
			"SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'seopress_redirect' AND post_status = 'publish'"
		);

		$passed = $count > 0;

		$this->logger->log(
			'Redirects created check',
			$passed ? 'success' : 'warning',
			[ 'redirects_count' => $count ]
		);

		return [
			'name'    => 'SEOPress Redirects Created',
			'passed'  => $passed,
			'message' => $passed ? "Found {$count} SEOPress redirects" : 'No redirects found',
			'count'   => $count,
		];
	}

	/**
	 * Verify sample of posts have SEOPress metadata
	 *
	 * @param int $sample_size Number of posts to sample
	 * @return array Verification results
	 */
	private function verify_sample_posts( $sample_size = 10 ) {
		global $wpdb;

		$results = [];

		// Get posts with SEOPress meta
		$posts = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT DISTINCT post_id FROM {$wpdb->postmeta}
				 WHERE meta_key LIKE '_seopress_%'
				 ORDER BY RAND()
				 LIMIT %d",
				$sample_size
			)
		);

		foreach ( $posts as $post_obj ) {
			$post_id = $post_obj->post_id;
			$post = get_post( $post_id );

			if ( ! $post ) {
				continue;
			}

			// Get SEOPress meta
			$title = get_post_meta( $post_id, '_seopress_titles_title', true );
			$desc = get_post_meta( $post_id, '_seopress_titles_desc', true );
			$canonical = get_post_meta( $post_id, '_seopress_robots_canonical', true );

			$verification = [
				'post_id'   => $post_id,
				'title'     => $post->post_title,
				'has_meta'  => ! empty( $title ) || ! empty( $desc ),
				'seo_title' => $title ?: '(not set)',
				'seo_desc'  => substr( $desc ?: '(not set)', 0, 50 ) . '...',
				'canonical' => $canonical ?: '(not set)',
			];

			$results[ $post_id ] = $verification;

			$this->logger->log(
				'Post verification',
				! empty( $title ) || ! empty( $desc ) ? 'success' : 'warning',
				$verification
			);
		}

		return $results;
	}

	/**
	 * Verify sample of redirects function correctly
	 *
	 * @param int $sample_size Number of redirects to sample
	 * @return array Verification results
	 */
	private function verify_sample_redirects( $sample_size = 5 ) {
		global $wpdb;

		$results = [];

		// Get SEOPress redirects
		$redirects = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT ID FROM {$wpdb->posts}
				 WHERE post_type = 'seopress_redirect'
				 AND post_status = 'publish'
				 ORDER BY RAND()
				 LIMIT %d",
				$sample_size
			)
		);

		foreach ( $redirects as $redirect_obj ) {
			$post_id = $redirect_obj->ID;
			$post = get_post( $post_id );

			// Get redirect meta
			$from = get_post_meta( $post_id, '_seopress_redirections_value_from', true );
			$to = get_post_meta( $post_id, '_seopress_redirections_value', true );
			$code = get_post_meta( $post_id, '_seopress_redirections_code', true );
			$is_regex = get_post_meta( $post_id, '_seopress_redirections_regex', true );

			$verification = [
				'redirect_id' => $post_id,
				'from'        => $from ?: '(not set)',
				'to'          => $to ?: '(not set)',
				'code'        => $code ?: '301',
				'is_regex'    => ! empty( $is_regex ),
				'post_title'  => $post->post_title,
			];

			$results[ $post_id ] = $verification;

			$this->logger->log(
				'Redirect verification',
				! empty( $from ) && ! empty( $to ) ? 'success' : 'warning',
				$verification
			);
		}

		return $results;
	}

	/**
	 * Check if specific post has SEOPress meta
	 *
	 * @param int $post_id Post ID
	 * @return array Check result
	 */
	public function check_post_meta( $post_id ) {
		$title = get_post_meta( $post_id, '_seopress_titles_title', true );
		$desc = get_post_meta( $post_id, '_seopress_titles_desc', true );
		$canonical = get_post_meta( $post_id, '_seopress_robots_canonical', true );

		$has_meta = ! empty( $title ) || ! empty( $desc ) || ! empty( $canonical );

		return [
			'post_id'   => $post_id,
			'has_title' => ! empty( $title ),
			'has_desc'  => ! empty( $desc ),
			'has_canonical' => ! empty( $canonical ),
			'complete'  => ! empty( $title ) && ! empty( $desc ),
		];
	}

	/**
	 * Test redirect response code
	 *
	 * @param int $redirect_id Redirect post ID
	 * @return array Test result
	 */
	public function test_redirect_response( $redirect_id ) {
		$from = get_post_meta( $redirect_id, '_seopress_redirections_value_from', true );
		$to = get_post_meta( $redirect_id, '_seopress_redirections_value', true );
		$code = (int) get_post_meta( $redirect_id, '_seopress_redirections_code', true );

		$result = [
			'redirect_id' => $redirect_id,
			'from'        => $from,
			'to'          => $to,
			'expected_code' => $code ?: 301,
			'tested'      => false,
			'actual_code' => null,
			'error'       => null,
		];

		// Only test if we have both URLs
		if ( empty( $from ) || empty( $to ) ) {
			$result['error'] = 'Missing from or to URL';
			return $result;
		}

		// Make test request
		$response = wp_remote_get( $from, [
			'redirection' => 0, // Don't follow redirects
			'sslverify'   => false,
		] );

		if ( is_wp_error( $response ) ) {
			$result['error'] = $response->get_error_message();
		} else {
			$result['tested'] = true;
			$result['actual_code'] = wp_remote_retrieve_response_code( $response );
		}

		return $result;
	}

	/**
	 * Get overall health status
	 *
	 * @return string 'healthy', 'warning', or 'error'
	 */
	public function get_health_status() {
		if ( ! function_exists( 'seopress' ) ) {
			return 'error';
		}

		global $wpdb;

		$meta_count = (int) $wpdb->get_var(
			"SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE meta_key LIKE '_seopress_%' LIMIT 1"
		);

		$options_count = (int) $wpdb->get_var(
			"SELECT COUNT(*) FROM {$wpdb->options} WHERE option_name LIKE 'seopress_%' LIMIT 1"
		);

		if ( $meta_count > 0 || $options_count > 0 ) {
			return 'healthy';
		}

		return 'warning';
	}
}
