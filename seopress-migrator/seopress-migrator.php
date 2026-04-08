<?php
/**
 * Plugin Name: SEOpress Migrator (Rank Math / Yoast + Redirection)
 * Description: Migrate metadata, settings, XML sitemap config, and redirects to SEOpress.
 * Version: 0.1.14
 * Author: SEOpress Migration Team
 * License: GPL v2 or later
 * Text Domain: seopress-migrator
 * Domain Path: /languages
 * Requires PHP: 7.4
 * Requires WP: 5.9
 */

namespace SPM;

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Define constants
define( 'SPM_VERSION', '0.1.14' );
define( 'SPM_DIR', __DIR__ );
define( 'SPM_URL', plugins_url( '/', __FILE__ ) );
define( 'SPM_BASENAME', plugin_basename( __FILE__ ) );

// Get upload directory for backups
$upload_dir = wp_upload_dir();
define( 'SPM_UPLOAD_DIR', $upload_dir['basedir'] . '/seopress-migrator' );
define( 'SPM_UPLOAD_URL', $upload_dir['baseurl'] . '/seopress-migrator' );

/**
 * Autoloader for PSR-4 namespaced classes
 */
spl_autoload_register( function ( $class ) {
	$prefix   = 'SPM\\';
	$base_dir = SPM_DIR . '/src/';

	$len = strlen( $prefix );
	if ( strncmp( $prefix, $class, $len ) !== 0 ) {
		return;
	}

	$relative_class = substr( $class, $len );
	$file           = $base_dir . str_replace( '\\', '/', $relative_class ) . '.php';

	if ( file_exists( $file ) ) {
		require_once $file;
	}
} );

/**
 * Initialize plugin
 */
add_action( 'plugins_loaded', function () {
	// Load text domain for translations
	load_plugin_textdomain( 'seopress-migrator', false, dirname( SPM_BASENAME ) . '/languages' );

	// Initialize core classes
	new \SPM\Core\Plugin();
} );

/**
 * Register activation hook
 */
register_activation_hook( __FILE__, function () {
	// Create upload directory for backups
	if ( ! file_exists( SPM_UPLOAD_DIR ) ) {
		wp_mkdir_p( SPM_UPLOAD_DIR );
	}

	// Create version flag
	update_option( 'spm_plugin_version', SPM_VERSION );
	update_option( 'spm_activated_at', current_time( 'mysql', true ) );
} );

/**
 * Register deactivation hook
 */
register_deactivation_hook( __FILE__, function () {
	// Clean up any pending Action Scheduler jobs
	if ( function_exists( 'as_unschedule_all_actions' ) ) {
		as_unschedule_all_actions( 'spm_process_batch' );
	}
} );
