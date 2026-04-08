<?php
/**
 * REST API Routes
 * Registers endpoints for the migration wizard and WP-CLI
 *
 * @package SPM\Api
 */

namespace SPM\Api;

use SPM\Detect\Sources;
use SPM\Backup\Snapshot;
use SPM\Map\MetaMapper;
use SPM\Map\OptionsMapper;
use SPM\Map\RedirectsMapper;
use SPM\Util\Logger;
use SPM\Util\Config;

class Routes {

	/**
	 * Register API routes
	 */
	public static function register() {
		add_action( 'rest_api_init', [ self::class, 'register_endpoints' ] );
	}

	/**
	 * Register all endpoints
	 */
	public static function register_endpoints() {
		// Detect sources
		register_rest_route(
			'spm/v1',
			'/detect',
			[
				'methods'             => 'GET',
				'callback'            => [ self::class, 'detect_endpoint' ],
				'permission_callback' => [ self::class, 'check_admin_permission' ],
			]
		);

		// Dry run migration
		register_rest_route(
			'spm/v1',
			'/dry-run',
			[
				'methods'             => 'POST',
				'callback'            => [ self::class, 'dry_run_endpoint' ],
				'permission_callback' => [ self::class, 'check_admin_permission' ],
			]
		);

		// Execute migration
		register_rest_route(
			'spm/v1',
			'/migrate',
			[
				'methods'             => 'POST',
				'callback'            => [ self::class, 'migrate_endpoint' ],
				'permission_callback' => [ self::class, 'check_admin_permission' ],
			]
		);

		// Verify migration
		register_rest_route(
			'spm/v1',
			'/verify',
			[
				'methods'             => 'POST',
				'callback'            => [ self::class, 'verify_endpoint' ],
				'permission_callback' => [ self::class, 'check_admin_permission' ],
			]
		);

		// Get migration report
		register_rest_route(
			'spm/v1',
			'/report/(?P<snapshot_id>[a-z0-9\-]+)',
			[
				'methods'             => 'GET',
				'callback'            => [ self::class, 'report_endpoint' ],
				'permission_callback' => [ self::class, 'check_admin_permission' ],
			]
		);

		// Get CSV export
		register_rest_route(
			'spm/v1',
			'/csv/(?P<snapshot_id>[a-z0-9\-]+)',
			[
				'methods'             => 'GET',
				'callback'            => [ self::class, 'csv_endpoint' ],
				'permission_callback' => [ self::class, 'check_admin_permission' ],
			]
		);

		// Run verification
		register_rest_route(
			'spm/v1',
			'/verify/(?P<snapshot_id>[a-z0-9\-]+)',
			[
				'methods'             => 'GET',
				'callback'            => [ self::class, 'verify_endpoint' ],
				'permission_callback' => [ self::class, 'check_admin_permission' ],
			]
		);

		// Rollback migration
		register_rest_route(
			'spm/v1',
			'/rollback/(?P<snapshot_id>[a-z0-9\-]+)',
			[
				'methods'             => 'POST',
				'callback'            => [ self::class, 'rollback_endpoint' ],
				'permission_callback' => [ self::class, 'check_admin_permission' ],
			]
		);

		// Direct import Rank Math redirects endpoint
		register_rest_route(
			'spm/v1',
			'/import-rank-math-redirects',
			[
				'methods'             => 'POST',
				'callback'            => [ self::class, 'import_rank_math_redirects_endpoint' ],
				'permission_callback' => [ self::class, 'check_admin_permission' ],
			]
		);

		// Direct import Redirection plugin redirects endpoint
		register_rest_route(
			'spm/v1',
			'/import-redirection-plugin-redirects',
			[
				'methods'             => 'POST',
				'callback'            => [ self::class, 'import_redirection_plugin_redirects_endpoint' ],
				'permission_callback' => [ self::class, 'check_admin_permission' ],
			]
		);
	}

	/**
	 * Check admin permission
	 *
	 * @return bool|WP_Error True if user is admin and nonce is valid
	 */
	public static function check_admin_permission() {
		// Debug: Log permission check
		error_log( 'SPM Permission check called' );

		// Check if user is admin
		if ( ! current_user_can( 'manage_options' ) ) {
			error_log( 'SPM Permission Error: User is not admin' );
			return new \WP_Error(
				'spm_forbidden',
				__( 'You do not have permission to access this resource.', 'seopress-migrator' ),
				[ 'status' => 403 ]
			);
		}

		error_log( 'SPM User is admin' );

		// Get nonce from request headers
		$nonce = null;

		// Check X-WP-Nonce header (standard WordPress REST API header)
		if ( isset( $_SERVER['HTTP_X_WP_NONCE'] ) ) {
			$nonce = sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_WP_NONCE'] ) );
			error_log( 'SPM Nonce found in X-WP-Nonce header' );
		} elseif ( isset( $_SERVER['HTTP_X_WORDPRESS_NONCE'] ) ) {
			// Alternative header name for compatibility
			$nonce = sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_WORDPRESS_NONCE'] ) );
			error_log( 'SPM Nonce found in X-WORDPRESS-NONCE header' );
		} elseif ( isset( $_REQUEST['_wpnonce'] ) ) {
			// Fall back to _wpnonce parameter (form submission)
			$nonce = sanitize_text_field( wp_unslash( $_REQUEST['_wpnonce'] ) );
			error_log( 'SPM Nonce found in _wpnonce parameter' );
		}

		// Verify nonce
		if ( ! $nonce ) {
			error_log( 'SPM Permission Error: No nonce found' );
			return new \WP_Error(
				'spm_missing_nonce',
				__( 'Missing security token.', 'seopress-migrator' ),
				[ 'status' => 403 ]
			);
		}

		if ( ! wp_verify_nonce( $nonce, 'wp_rest' ) ) {
			error_log( 'SPM Permission Error: Invalid nonce' );
			return new \WP_Error(
				'spm_invalid_nonce',
				__( 'Invalid security token.', 'seopress-migrator' ),
				[ 'status' => 403 ]
			);
		}

		error_log( 'SPM Permission check passed' );
		return true;
	}

	/**
	 * Detect sources endpoint
	 *
	 * @return \WP_REST_Response Detection results
	 */
	public static function detect_endpoint() {
		$detection = Sources::detect_all();

		return new \WP_REST_Response( $detection, 200 );
	}

	/**
	 * Dry run endpoint
	 *
	 * @param \WP_REST_Request $request Request object
	 * @return \WP_REST_Response Dry run results
	 */
	public static function dry_run_endpoint( \WP_REST_Request $request ) {
		try {
			$params = $request->get_json_params();

			$what = $params['what'] ?? [ 'meta', 'settings', 'redirects' ];
			$what = array_intersect( (array) $what, [ 'meta', 'settings', 'redirects', 'xml' ] );

			if ( empty( $what ) ) {
				return new \WP_REST_Response(
					[ 'error' => 'No migration types selected' ],
					400
				);
			}

			$snapshot_id = 'dry-run-' . date( 'Ymd-His' ) . '-' . substr( md5( uniqid() ), 0, 8 );

			$logger = new Logger( $snapshot_id );

			// Preview what would be migrated
			$preview = [
				'meta'        => 0,
				'settings'    => 0,
				'redirects'   => 0,
				'samples'     => [],
			];

			if ( in_array( 'meta', $what, true ) ) {
				try {
					$meta_mapper = new MetaMapper( $logger );
					$rm_posts = $meta_mapper->get_posts_with_vendor_meta( 'rank_math_%', 10 );
					$yoast_posts = $meta_mapper->get_posts_with_vendor_meta( '_yoast_wpseo_%', 10 );
					$preview['meta'] = count( $rm_posts ) + count( $yoast_posts );
					$preview['samples']['meta'] = array_slice( $rm_posts, 0, 5 );
				} catch ( \Exception $e ) {
					error_log( 'SPM Dry-run Meta Error: ' . $e->getMessage() );
					$preview['meta'] = 'error';
				}
			}

			if ( in_array( 'settings', $what, true ) ) {
				try {
					$options_mapper = new OptionsMapper( $logger );
					$rm_options = $options_mapper->discover_vendor_options( 'rank-math' );
					$yoast_options = $options_mapper->discover_vendor_options( 'wpseo' );
					$preview['settings'] = count( $rm_options ) + count( $yoast_options );
				} catch ( \Exception $e ) {
					error_log( 'SPM Dry-run Options Error: ' . $e->getMessage() );
					$preview['settings'] = 'error';
				}
			}

			if ( in_array( 'redirects', $what, true ) ) {
				try {
					global $wpdb;
					// Direct database count to debug
					$rm_table = $wpdb->prefix . 'rank_math_redirections';
					$rm_exists = $wpdb->get_var( "SHOW TABLES LIKE '" . $rm_table . "'" ) === $rm_table;

					$redirects_mapper = new RedirectsMapper( $logger );
					// Get actual redirects using mapper (more reliable than raw SQL)
					$rm_redirects = $rm_exists ? $redirects_mapper->get_rank_math_redirects( 999999 ) : [];
					$red_redirects = $redirects_mapper->get_redirection_redirects( 999999 );
					$total_redirects = count( $rm_redirects ) + count( $red_redirects );

					// Log for debugging
					error_log( 'SPM Dry-run Debug: RM table exists=' . ( $rm_exists ? 'yes' : 'no' ) . ', RM count=' . count( $rm_redirects ) . ', Red count=' . count( $red_redirects ) . ', Total=' . $total_redirects );

					$preview['redirects'] = $total_redirects;
					if ( $total_redirects > 0 ) {
						$preview['samples']['redirects'] = array_slice( array_merge( $rm_redirects, $red_redirects ), 0, 5 );
					}
				} catch ( \Exception $e ) {
					error_log( 'SPM Dry-run Redirects Error: ' . $e->getMessage() . ' - ' . $e->getFile() . ':' . $e->getLine() );
					$preview['redirects'] = 'error';
				}
			}

			// Return in same format as migrate_endpoint so JavaScript can render it
			return new \WP_REST_Response( [
				'snapshot_id' => $snapshot_id,
				'summary'     => [
					'post_meta'  => $preview['meta'] ?? 0,
					'options'    => $preview['settings'] ?? 0,
					'redirects'  => $preview['redirects'] ?? 0,
					'total'      => ( $preview['meta'] ?? 0 ) + ( $preview['settings'] ?? 0 ) + ( $preview['redirects'] ?? 0 ),
				],
				'preview'     => $preview,
				'what'        => $what,
				'message'     => 'Preview generated successfully',
				'status'      => 'success',
			], 200 );

		} catch ( \Exception $e ) {
			error_log( 'SPM Dry-run Error: ' . $e->getMessage() . ' - ' . $e->getFile() . ':' . $e->getLine() );

			return new \WP_REST_Response( [
				'error' => 'Dry-run failed: ' . $e->getMessage(),
				'file'  => $e->getFile(),
				'line'  => $e->getLine(),
			], 500 );
		}
	}

	/**
	 * Migrate endpoint
	 *
	 * @param \WP_REST_Request $request Request object
	 * @return \WP_REST_Response Migration results
	 */
	public static function migrate_endpoint( \WP_REST_Request $request ) {
		try {
			$params = $request->get_json_params();

			$what = $params['what'] ?? [ 'meta', 'settings', 'redirects' ];
			$what = array_intersect( (array) $what, [ 'meta', 'settings', 'redirects', 'xml' ] );
			$overwrite = $params['overwrite'] ?? 'fill-blanks';
			$dry_run = ! empty( $params['dry_run'] );

			if ( empty( $what ) ) {
				return new \WP_REST_Response(
					[ 'error' => 'No migration types selected' ],
					400
				);
			}

			// If dry_run is true, redirect to the dry-run endpoint instead
			if ( $dry_run ) {
				return self::dry_run_endpoint( $request );
			}

			$snapshot_id = date( 'Ymd-His' ) . '-' . substr( md5( uniqid() ), 0, 8 );

			$logger = new Logger( $snapshot_id );
			$results = [
				'snapshot_id' => $snapshot_id,
				'summary'     => [
					'post_meta'  => 0,
					'options'    => 0,
					'redirects'  => 0,
					'total'      => 0,
				],
				'by_type'     => [],
				'status'      => 'success',
			];

			// Migrate metadata
			if ( in_array( 'meta', $what, true ) ) {
				try {
					if ( class_exists( '\\SPM\\Map\\MetaMapper' ) ) {
						$meta_mapper = new MetaMapper( $logger, $overwrite );

						// Rank Math posts
						$rm_posts = $meta_mapper->get_posts_with_vendor_meta( 'rank_math_%' );
						if ( ! empty( $rm_posts ) ) {
							$rm_result = $meta_mapper->batch_map_posts( $rm_posts, 'rank_math' );
							$results['by_type']['rank_math_meta'] = $rm_result;
							$results['summary']['post_meta'] += ( $rm_result['migrated'] ?? 0 );
						}

						// Yoast posts
						$yoast_posts = $meta_mapper->get_posts_with_vendor_meta( '_yoast_wpseo_%' );
						if ( ! empty( $yoast_posts ) ) {
							$yoast_result = $meta_mapper->batch_map_posts( $yoast_posts, 'yoast' );
							$results['by_type']['yoast_meta'] = $yoast_result;
							$results['summary']['post_meta'] += ( $yoast_result['migrated'] ?? 0 );
						}
					}
				} catch ( \Exception $e ) {
					error_log( 'SPM Migration Meta Error: ' . $e->getMessage() );
					$results['by_type']['meta_error'] = $e->getMessage();
				}
			}

			// Migrate settings/options
			if ( in_array( 'settings', $what, true ) ) {
				try {
					if ( class_exists( '\\SPM\\Map\\OptionsMapper' ) ) {
						$options_mapper = new OptionsMapper( $logger, $overwrite );
						$options_result = $options_mapper->batch_migrate_options( [ 'rank_math', 'yoast' ] );
						$results['by_type']['options'] = $options_result;
						$results['summary']['options'] = $options_result['total_migrated'] ?? 0;
					}
				} catch ( \Exception $e ) {
					error_log( 'SPM Migration Options Error: ' . $e->getMessage() );
					$results['by_type']['options_error'] = $e->getMessage();
				}
			}

			// Migrate redirects
			if ( in_array( 'redirects', $what, true ) ) {
				try {
					if ( class_exists( '\\SPM\\Map\\RedirectsMapper' ) ) {
						$redirects_mapper = new RedirectsMapper( $logger, $overwrite );

						// Rank Math redirects (migrate all, not just 75)
						$rm_redirects = $redirects_mapper->get_rank_math_redirects( 999999 );
						if ( ! empty( $rm_redirects ) ) {
							$rm_result = $redirects_mapper->migrate_rank_math_redirects( 999999 );
							$results['by_type']['rank_math_redirects'] = $rm_result;
							$results['summary']['redirects'] += ( $rm_result['migrated'] ?? 0 );
						}

						// Redirection plugin redirects (migrate all, not just 75)
						$red_redirects = $redirects_mapper->get_redirection_redirects( 999999 );
						if ( ! empty( $red_redirects ) ) {
							$red_result = $redirects_mapper->migrate_redirection_redirects( 999999 );
							$results['by_type']['redirection_redirects'] = $red_result;
							$results['summary']['redirects'] += ( $red_result['migrated'] ?? 0 );
						}
					}
				} catch ( \Exception $e ) {
					error_log( 'SPM Migration Redirects Error: ' . $e->getMessage() );
					$results['by_type']['redirects_error'] = $e->getMessage();
				}
			}

			$results['summary']['total'] = $results['summary']['post_meta'] + $results['summary']['options'] + $results['summary']['redirects'];

			return new \WP_REST_Response( $results, 200 );

		} catch ( \Exception $e ) {
			error_log( 'SPM Migration Error: ' . $e->getMessage() . ' - ' . $e->getFile() . ':' . $e->getLine() );

			return new \WP_REST_Response( [
				'error' => 'Migration failed: ' . $e->getMessage(),
				'file'  => $e->getFile(),
				'line'  => $e->getLine(),
				'status' => 'error',
			], 500 );
		}
	}

	/**
	 * Verify endpoint
	 *
	 * @param \WP_REST_Request $request Request object
	 * @return \WP_REST_Response Verification results
	 */
	public static function verify_endpoint( \WP_REST_Request $request ) {
		$snapshot_id = $request->get_param( 'snapshot_id' );

		if ( empty( $snapshot_id ) ) {
			return new \WP_REST_Response(
				[ 'error' => 'No snapshot ID provided' ],
				400
			);
		}

		$verifier = new \SPM\Verify\Verifier();
		$results = $verifier->run_all();

		return new \WP_REST_Response( $results, 200 );
	}

	/**
	 * CSV export endpoint
	 *
	 * @param \WP_REST_Request $request Request object
	 * @return \WP_REST_Response CSV content
	 */
	public static function csv_endpoint( \WP_REST_Request $request ) {
		$snapshot_id = $request->get_param( 'snapshot_id' );

		if ( empty( $snapshot_id ) ) {
			return new \WP_REST_Response(
				[ 'error' => 'No snapshot ID provided' ],
				400
			);
		}

		$csv_content = \SPM\Report\CsvReporter::get_csv_string( $snapshot_id );

		// Return with proper headers for CSV
		$response = new \WP_REST_Response( [
			'csv' => $csv_content,
			'filename' => "seopress-migration-{$snapshot_id}.csv",
		], 200 );

		$response->header( 'Content-Type', 'text/csv; charset=utf-8' );
		$response->header( 'Content-Disposition', "attachment; filename=\"seopress-migration-{$snapshot_id}.csv\"" );

		return $response;
	}

	/**
	 * Report endpoint
	 *
	 * @param \WP_REST_Request $request Request object
	 * @return \WP_REST_Response HTML report
	 */
	public static function report_endpoint( \WP_REST_Request $request ) {
		$snapshot_id = $request->get_param( 'snapshot_id' );

		if ( empty( $snapshot_id ) ) {
			return new \WP_REST_Response(
				[ 'error' => 'No snapshot ID provided' ],
				400
			);
		}

		$logger = new Logger( $snapshot_id );
		$html_report = $logger->generate_html_report();

		return new \WP_REST_Response( [
			'html' => $html_report,
		], 200 );
	}

	/**
	 * Rollback endpoint
	 *
	 * @param \WP_REST_Request $request Request object
	 * @return \WP_REST_Response Rollback results
	 */
	public static function rollback_endpoint( \WP_REST_Request $request ) {
		$snapshot_id = $request->get_param( 'snapshot_id' );

		if ( empty( $snapshot_id ) ) {
			return new \WP_REST_Response(
				[ 'error' => 'No snapshot ID provided' ],
				400
			);
		}

		// Get pre-migration snapshot
		$pre_snapshot = Snapshot::get_snapshot( $snapshot_id );

		if ( ! $pre_snapshot ) {
			return new \WP_REST_Response(
				[ 'error' => 'Snapshot not found' ],
				404
			);
		}

		// TODO: Implement rollback logic
		// This would restore options and delete migrated posts/meta

		return new \WP_REST_Response( [
			'status' => 'Rollback not yet implemented',
			'snapshot_id' => $snapshot_id,
		], 200 );
	}

	/**
	 * Direct import Rank Math redirects endpoint
	 *
	 * @param \WP_REST_Request $request Request object
	 * @return \WP_REST_Response Import results
	 */
	public static function import_rank_math_redirects_endpoint( \WP_REST_Request $request ) {
		global $wpdb;

		// Get batch parameters
		$batch_number = intval( $request->get_param( 'batch_number' ) ) ?? 0;
		$batch_size = intval( $request->get_param( 'batch_size' ) ) ?? 50;

		// Ensure batch size is reasonable (min 10, max 100)
		$batch_size = max( 10, min( 100, $batch_size ) );

		error_log( "SPM Import endpoint called - Batch: $batch_number, Size: $batch_size" );

		// Check if we can write to SEOPress (check for plugin or existing data)
		$seopress_active = function_exists( 'seopress' ) || defined( 'SEOPRESS_VERSION' );

		// If SEOPress isn't active via function, check if plugin is installed/active
		if ( ! $seopress_active ) {
			$plugins = get_plugins();
			foreach ( $plugins as $path => $plugin_data ) {
				if ( stripos( $plugin_data['Name'], 'seopress' ) !== false && is_plugin_active( $path ) ) {
					$seopress_active = true;
					break;
				}
			}
		}

		if ( ! $seopress_active ) {
			error_log( 'SPM Import Error: SEOPress not active' );
			return new \WP_REST_Response(
				[ 'error' => 'SEOPress plugin must be active to import redirects.' ],
				400
			);
		}

		error_log( 'SPM Import: SEOPress detected as active' );

		try {
			$snapshot_id = 'direct-import-' . date( 'Ymd-His' ) . '-' . substr( md5( uniqid() ), 0, 8 );
			$logger = new Logger( $snapshot_id );

			// Import redirects directly with batch support
			require_once SPM_DIR . '/src/Import/DirectRedirectImporter.php';

			$importer = new \SPM\Import\DirectRedirectImporter( $logger );
			$result = $importer->import_rank_math_redirects( $batch_size, $batch_number );

			// Check if there are more batches
			$table = $wpdb->prefix . 'rank_math_redirections';
			$total_count = $wpdb->get_var( "SELECT COUNT(*) FROM {$table} WHERE status = 'active'" );
			$processed = ( $batch_number + 1 ) * $batch_size;
			$has_more = $processed < $total_count;

			error_log( "SPM Import Batch $batch_number Success: " . json_encode( $result ) );

			return new \WP_REST_Response( [
				'status' => 'success',
				'message' => 'Batch imported successfully',
				'results' => $result,
				'snapshot_id' => $snapshot_id,
				'has_more_batches' => $has_more,
				'batch_number' => $batch_number,
				'total_count' => $total_count,
				'processed' => $processed,
			], 200 );

		} catch ( \Exception $e ) {
			error_log( 'SPM Direct Import Error: ' . $e->getMessage() . ' at ' . $e->getFile() . ':' . $e->getLine() );

			return new \WP_REST_Response( [
				'status' => 'error',
				'message' => 'Failed to import batch: ' . $e->getMessage(),
				'error' => $e->getMessage(),
				'file' => $e->getFile(),
				'line' => $e->getLine(),
				'batch_number' => $batch_number,
			], 500 );
		}
	}

	/**
	 * Direct import Redirection plugin redirects endpoint
	 *
	 * @param \WP_REST_Request $request Request object
	 * @return \WP_REST_Response Import results
	 */
	public static function import_redirection_plugin_redirects_endpoint( \WP_REST_Request $request ) {
		global $wpdb;

		// Get batch parameters
		$batch_number = intval( $request->get_param( 'batch_number' ) ) ?? 0;
		$batch_size = intval( $request->get_param( 'batch_size' ) ) ?? 50;

		// Ensure batch size is reasonable (min 10, max 100)
		$batch_size = max( 10, min( 100, $batch_size ) );

		error_log( "SPM Redirection Import endpoint called - Batch: $batch_number, Size: $batch_size" );

		// Check if we can write to SEOPress
		$seopress_active = function_exists( 'seopress' ) || defined( 'SEOPRESS_VERSION' );

		if ( ! $seopress_active ) {
			$plugins = get_plugins();
			foreach ( $plugins as $path => $plugin_data ) {
				if ( stripos( $plugin_data['Name'], 'seopress' ) !== false && is_plugin_active( $path ) ) {
					$seopress_active = true;
					break;
				}
			}
		}

		if ( ! $seopress_active ) {
			error_log( 'SPM Redirection Import Error: SEOPress not active' );
			return new \WP_REST_Response(
				[ 'error' => 'SEOPress plugin must be active to import redirects.' ],
				400
			);
		}

		error_log( 'SPM Redirection Import: SEOPress detected as active' );

		try {
			$snapshot_id = 'redirection-import-' . date( 'Ymd-His' ) . '-' . substr( md5( uniqid() ), 0, 8 );
			$logger = new Logger( $snapshot_id );

			// Import redirects directly with batch support
			require_once SPM_DIR . '/src/Import/DirectRedirectImporter.php';

			$importer = new \SPM\Import\DirectRedirectImporter( $logger );
			$result = $importer->import_redirection_plugin_redirects( $batch_size, $batch_number );

			// Check if there are more batches
			$table = $wpdb->prefix . 'redirection_items';
			$total_count = $wpdb->get_var( "SELECT COUNT(*) FROM {$table} WHERE status = 'enabled'" );
			$processed = ( $batch_number + 1 ) * $batch_size;
			$has_more = $processed < $total_count;

			error_log( "SPM Redirection Import Batch $batch_number Success: " . json_encode( $result ) );

			return new \WP_REST_Response( [
				'status' => 'success',
				'message' => 'Batch imported successfully',
				'results' => $result,
				'snapshot_id' => $snapshot_id,
				'has_more_batches' => $has_more,
				'batch_number' => $batch_number,
				'total_count' => $total_count,
				'processed' => $processed,
			], 200 );

		} catch ( \Exception $e ) {
			error_log( 'SPM Redirection Import Error: ' . $e->getMessage() . ' at ' . $e->getFile() . ':' . $e->getLine() );

			return new \WP_REST_Response( [
				'status' => 'error',
				'message' => 'Failed to import batch: ' . $e->getMessage(),
				'error' => $e->getMessage(),
				'file' => $e->getFile(),
				'line' => $e->getLine(),
				'batch_number' => $batch_number,
			], 500 );
		}
	}
}
