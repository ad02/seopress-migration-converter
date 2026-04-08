<?php
/**
 * Test Bootstrap
 * Initializes the test environment for PHPUnit
 *
 * @package SPM\Tests
 */

// Define test constants
define( 'TESTS_DIR', __DIR__ );
define( 'ROOT_DIR', dirname( TESTS_DIR ) );

// Load Composer autoloader
if ( file_exists( ROOT_DIR . '/vendor/autoload.php' ) ) {
	require_once ROOT_DIR . '/vendor/autoload.php';
}

// Set up WordPress test environment
if ( file_exists( '/tmp/wordpress-tests-lib/includes/functions.php' ) ) {
	require_once '/tmp/wordpress-tests-lib/includes/functions.php';
}

// Define WordPress directory
if ( ! defined( 'WP_TESTS_DIR' ) ) {
	define( 'WP_TESTS_DIR', '/tmp/wordpress-tests-lib/' );
}

// Load WordPress
if ( file_exists( WP_TESTS_DIR . '/includes/functions.php' ) ) {
	require_once WP_TESTS_DIR . '/includes/functions.php';
}

// Define required WordPress constants
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', WP_TESTS_DIR . '/includes/wp-load.php' );
}

if ( ! defined( 'WP_CONTENT_DIR' ) ) {
	define( 'WP_CONTENT_DIR', ROOT_DIR . '/wp-content' );
}

if ( ! defined( 'SPM_DIR' ) ) {
	define( 'SPM_DIR', ROOT_DIR );
}

if ( ! defined( 'SPM_URL' ) ) {
	define( 'SPM_URL', 'http://example.com/wp-content/plugins/seopress-migrator/' );
}

if ( ! defined( 'SPM_VERSION' ) ) {
	define( 'SPM_VERSION', '1.0.0' );
}

if ( ! defined( 'SPM_UPLOAD_DIR' ) ) {
	define( 'SPM_UPLOAD_DIR', WP_CONTENT_DIR . '/uploads/seopress-migrator' );
}

// Load the plugin
require_once ROOT_DIR . '/seopress-migrator.php';

// Set up test database
define( 'DB_NAME', 'wordpress_test' );
define( 'DB_USER', 'root' );
define( 'DB_PASSWORD', '' );
define( 'DB_HOST', 'localhost' );

// Mock WordPress functions if needed
if ( ! function_exists( 'seopress' ) ) {
	function seopress() {
		return true;
	}
}

if ( ! defined( 'SEOPRESS_VERSION' ) ) {
	define( 'SEOPRESS_VERSION', '7.5.0' );
}

/**
 * Test case base class
 */
abstract class SPM_TestCase extends \PHPUnit\Framework\TestCase {

	/**
	 * Set up test case
	 */
	protected function setUp(): void {
		parent::setUp();
		// Reset global state between tests
		global $wpdb;
		if ( $wpdb ) {
			$wpdb->query( 'START TRANSACTION' );
		}
	}

	/**
	 * Tear down test case
	 */
	protected function tearDown(): void {
		global $wpdb;
		if ( $wpdb ) {
			$wpdb->query( 'ROLLBACK' );
		}
		parent::tearDown();
	}
}
