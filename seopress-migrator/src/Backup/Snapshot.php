<?php
/**
 * Backup & Snapshot System
 * Creates JSON snapshots of plugin data for backup and rollback
 *
 * @package SPM\Backup
 */

namespace SPM\Backup;

class Snapshot {

	/**
	 * Create a snapshot of current state before migration
	 *
	 * @param array $config Configuration for what to snapshot
	 * @return array Snapshot ID and file path
	 */
	public static function create_pre_migration_snapshot( $config = [] ) {
		$snapshot_id   = self::generate_snapshot_id();
		$snapshot_dir  = self::get_snapshot_directory( $snapshot_id );
		$snapshot_file = $snapshot_dir . 'pre-migration.json';

		// Create directory
		if ( ! file_exists( $snapshot_dir ) ) {
			wp_mkdir_p( $snapshot_dir );
		}

		$snapshot_data = [
			'id'            => $snapshot_id,
			'timestamp'     => current_time( 'mysql', true ),
			'site_url'      => home_url(),
			'wp_version'    => get_bloginfo( 'version' ),
			'seopress_version' => defined( 'SEOPRESS_VERSION' ) ? SEOPRESS_VERSION : 'unknown',
			'migration_config' => $config,
			'data'          => [],
		];

		// Backup SEOPress options
		if ( ! empty( $config['include_options'] ) ) {
			$snapshot_data['data']['options'] = self::snapshot_seopress_options();
		}

		// Backup sample of SEOPress post meta
		if ( ! empty( $config['include_meta'] ) ) {
			$snapshot_data['data']['post_meta_sample'] = self::snapshot_seopress_meta_sample();
		}

		// Backup sample of SEOPress term meta
		if ( ! empty( $config['include_meta'] ) ) {
			$snapshot_data['data']['term_meta_sample'] = self::snapshot_seopress_term_meta_sample();
		}

		// Write to file
		$result = file_put_contents(
			$snapshot_file,
			wp_json_encode( $snapshot_data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ),
			LOCK_EX
		);

		if ( false === $result ) {
			return [
				'success' => false,
				'error'   => 'Failed to write snapshot file',
			];
		}

		return [
			'success' => true,
			'snapshot_id' => $snapshot_id,
			'file_path' => $snapshot_file,
			'data_summary' => self::summarize_snapshot_data( $snapshot_data ),
		];
	}

	/**
	 * Create post-migration snapshot for comparison
	 *
	 * @param string $snapshot_id The original snapshot ID
	 * @param array  $migration_results Results from the migration
	 * @return array Result of snapshot creation
	 */
	public static function create_post_migration_snapshot( $snapshot_id, $migration_results = [] ) {
		$snapshot_dir  = self::get_snapshot_directory( $snapshot_id );
		$snapshot_file = $snapshot_dir . 'post-migration.json';

		$snapshot_data = [
			'id'            => $snapshot_id,
			'timestamp'     => current_time( 'mysql', true ),
			'migration_results' => $migration_results,
			'data'          => [],
		];

		// Snapshot post-migration meta
		$snapshot_data['data']['post_meta_sample'] = self::snapshot_seopress_meta_sample();
		$snapshot_data['data']['term_meta_sample'] = self::snapshot_seopress_term_meta_sample();

		$result = file_put_contents(
			$snapshot_file,
			wp_json_encode( $snapshot_data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ),
			LOCK_EX
		);

		if ( false === $result ) {
			return [
				'success' => false,
				'error'   => 'Failed to write post-migration snapshot',
			];
		}

		return [
			'success' => true,
			'file_path' => $snapshot_file,
		];
	}

	/**
	 * Snapshot all SEOPress options
	 *
	 * @return array SEOPress options
	 */
	private static function snapshot_seopress_options() {
		global $wpdb;

		$options = [];

		// Get all SEOPress options
		$results = $wpdb->get_results(
			"SELECT option_name, option_value FROM {$wpdb->options} WHERE option_name LIKE 'seopress_%' LIMIT 1000"
		);

		if ( ! empty( $results ) ) {
			foreach ( $results as $row ) {
				$options[ $row->option_name ] = maybe_unserialize( $row->option_value );
			}
		}

		return $options;
	}

	/**
	 * Snapshot sample of SEOPress post meta
	 *
	 * @param int $sample_size Number of posts to sample
	 * @return array Sample of post meta
	 */
	private static function snapshot_seopress_meta_sample( $sample_size = 50 ) {
		global $wpdb;

		$sample = [];

		// Get posts with SEOPress meta
		$results = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT DISTINCT post_id FROM {$wpdb->postmeta}
				 WHERE meta_key LIKE '_seopress_%'
				 ORDER BY post_id DESC
				 LIMIT %d",
				$sample_size
			)
		);

		if ( ! empty( $results ) ) {
			foreach ( $results as $row ) {
				$post_id = $row->post_id;
				$post    = get_post( $post_id );

				if ( $post ) {
					$meta = [
						'post_id'   => $post_id,
						'post_type' => $post->post_type,
						'post_title' => $post->post_title,
						'meta'      => self::get_post_meta_values( $post_id ),
					];

					$sample[ $post_id ] = $meta;
				}
			}
		}

		return $sample;
	}

	/**
	 * Snapshot sample of SEOPress term meta
	 *
	 * @param int $sample_size Number of terms to sample
	 * @return array Sample of term meta
	 */
	private static function snapshot_seopress_term_meta_sample( $sample_size = 30 ) {
		global $wpdb;

		$sample = [];

		// Get terms with SEOPress meta
		$results = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT DISTINCT term_id FROM {$wpdb->termmeta}
				 WHERE meta_key LIKE '_seopress_%'
				 ORDER BY term_id DESC
				 LIMIT %d",
				$sample_size
			)
		);

		if ( ! empty( $results ) ) {
			foreach ( $results as $row ) {
				$term_id = $row->term_id;
				$term    = get_term( $term_id );

				if ( $term ) {
					$meta = [
						'term_id'  => $term_id,
						'taxonomy' => $term->taxonomy,
						'name'     => $term->name,
						'meta'     => self::get_term_meta_values( $term_id ),
					];

					$sample[ $term_id ] = $meta;
				}
			}
		}

		return $sample;
	}

	/**
	 * Get all meta values for a post
	 *
	 * @param int $post_id Post ID
	 * @return array Meta key-value pairs
	 */
	private static function get_post_meta_values( $post_id ) {
		$meta = [];

		// Get all meta for this post
		$all_meta = get_post_meta( $post_id );

		foreach ( $all_meta as $key => $values ) {
			// Only include SEOPress keys
			if ( strpos( $key, '_seopress_' ) === 0 ) {
				$meta[ $key ] = $values[0] ?? '';
			}
		}

		return $meta;
	}

	/**
	 * Get all meta values for a term
	 *
	 * @param int $term_id Term ID
	 * @return array Meta key-value pairs
	 */
	private static function get_term_meta_values( $term_id ) {
		$meta = [];

		// Get all meta for this term
		$all_meta = get_term_meta( $term_id );

		foreach ( $all_meta as $key => $values ) {
			// Only include SEOPress keys
			if ( strpos( $key, '_seopress_' ) === 0 ) {
				$meta[ $key ] = $values[0] ?? '';
			}
		}

		return $meta;
	}

	/**
	 * Generate a unique snapshot ID
	 *
	 * @return string Unique snapshot ID (YYYYMMDD-HHMMSS-hash)
	 */
	private static function generate_snapshot_id() {
		return date( 'Ymd-His' ) . '-' . substr( md5( uniqid() ), 0, 8 );
	}

	/**
	 * Get snapshot directory
	 *
	 * @param string $snapshot_id Snapshot ID
	 * @return string Path to snapshot directory
	 */
	private static function get_snapshot_directory( $snapshot_id ) {
		return SPM_UPLOAD_DIR . '/backups/' . $snapshot_id . '/';
	}

	/**
	 * Summarize snapshot data
	 *
	 * @param array $snapshot_data Snapshot data
	 * @return array Summary
	 */
	private static function summarize_snapshot_data( $snapshot_data ) {
		$summary = [
			'options_count'      => count( $snapshot_data['data']['options'] ?? [] ),
			'post_meta_sample'   => count( $snapshot_data['data']['post_meta_sample'] ?? [] ),
			'term_meta_sample'   => count( $snapshot_data['data']['term_meta_sample'] ?? [] ),
		];

		return $summary;
	}

	/**
	 * List all snapshots
	 *
	 * @return array List of snapshot IDs
	 */
	public static function list_snapshots() {
		$backup_dir = SPM_UPLOAD_DIR . '/backups/';

		if ( ! file_exists( $backup_dir ) ) {
			return [];
		}

		$snapshots = [];
		$items     = scandir( $backup_dir );

		foreach ( $items as $item ) {
			if ( $item !== '.' && $item !== '..' && is_dir( $backup_dir . $item ) ) {
				$snapshots[] = $item;
			}
		}

		return array_reverse( $snapshots ); // Most recent first
	}

	/**
	 * Get snapshot details
	 *
	 * @param string $snapshot_id Snapshot ID
	 * @return array Snapshot details or null
	 */
	public static function get_snapshot( $snapshot_id ) {
		$snapshot_file = self::get_snapshot_directory( $snapshot_id ) . 'pre-migration.json';

		if ( ! file_exists( $snapshot_file ) ) {
			return null;
		}

		$contents = file_get_contents( $snapshot_file );
		return json_decode( $contents, true );
	}
}
