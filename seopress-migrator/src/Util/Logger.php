<?php
/**
 * Logger Utility
 * Handles JSONL logging and HTML summaries
 *
 * @package SPM\Util
 */

namespace SPM\Util;

class Logger {

	/**
	 * Log file path
	 *
	 * @var string
	 */
	private $log_file;

	/**
	 * Snapshot ID
	 *
	 * @var string
	 */
	private $snapshot_id;

	/**
	 * Constructor
	 *
	 * @param string $snapshot_id Snapshot ID for organizing logs
	 */
	public function __construct( $snapshot_id ) {
		$this->snapshot_id = $snapshot_id;
		$backup_dir        = SPM_UPLOAD_DIR . '/backups/' . $snapshot_id;
		$this->log_file    = $backup_dir . '/migration.jsonl';

		// Ensure directory exists
		if ( ! file_exists( $backup_dir ) ) {
			wp_mkdir_p( $backup_dir );
		}
	}

	/**
	 * Log a message
	 *
	 * @param string $message   Log message
	 * @param string $level     Log level (info, warning, error, success)
	 * @param array  $context   Additional context data
	 */
	public function log( $message, $level = 'info', $context = [] ) {
		$log_entry = [
			'timestamp' => current_time( 'mysql', true ),
			'level'     => $level,
			'message'   => $message,
			'context'   => $context,
		];

		$json_line = wp_json_encode( $log_entry ) . "\n";
		file_put_contents( $this->log_file, $json_line, FILE_APPEND | LOCK_EX );

		// Also trigger a hook for real-time logging if needed
		do_action( 'spm_log_entry', $log_entry );
	}

	/**
	 * Log a post meta migration
	 *
	 * @param int    $post_id      Post ID
	 * @param string $vendor       Vendor name (rank_math, yoast)
	 * @param string $from_key     Source meta key
	 * @param string $to_key       Destination meta key
	 * @param string $action       Action (migrated, skipped, failed, error)
	 * @param string $note         Optional note
	 */
	public function log_post_meta( $post_id, $vendor, $from_key, $to_key, $action, $note = '' ) {
		$this->log(
			"Post meta: {$action}",
			$action === 'error' ? 'error' : 'info',
			[
				'type'      => 'post_meta',
				'post_id'   => $post_id,
				'vendor'    => $vendor,
				'from_key'  => $from_key,
				'to_key'    => $to_key,
				'action'    => $action,
				'note'      => $note,
			]
		);
	}

	/**
	 * Log a term meta migration
	 *
	 * @param int    $term_id      Term ID
	 * @param string $vendor       Vendor name (rank_math, yoast)
	 * @param string $from_key     Source meta key
	 * @param string $to_key       Destination meta key
	 * @param string $action       Action (migrated, skipped, failed, error)
	 * @param string $note         Optional note
	 */
	public function log_term_meta( $term_id, $vendor, $from_key, $to_key, $action, $note = '' ) {
		$this->log(
			"Term meta: {$action}",
			$action === 'error' ? 'error' : 'info',
			[
				'type'      => 'term_meta',
				'term_id'   => $term_id,
				'vendor'    => $vendor,
				'from_key'  => $from_key,
				'to_key'    => $to_key,
				'action'    => $action,
				'note'      => $note,
			]
		);
	}

	/**
	 * Log an options migration
	 *
	 * @param string $option_name  Option name
	 * @param string $vendor       Vendor name
	 * @param string $action       Action (migrated, skipped, error)
	 * @param string $note         Optional note
	 */
	public function log_option( $option_name, $vendor, $action, $note = '' ) {
		$this->log(
			"Option: {$action}",
			$action === 'error' ? 'error' : 'info',
			[
				'type'          => 'option',
				'option_name'   => $option_name,
				'vendor'        => $vendor,
				'action'        => $action,
				'note'          => $note,
			]
		);
	}

	/**
	 * Log a redirect migration
	 *
	 * @param string $source       Redirect source URL
	 * @param string $destination  Redirect destination URL
	 * @param string $vendor       Vendor name (rank_math, redirection)
	 * @param string $action       Action (migrated, skipped, conflict, error)
	 * @param string $note         Optional note
	 */
	public function log_redirect( $source, $destination, $vendor, $action, $note = '' ) {
		$this->log(
			"Redirect: {$action}",
			$action === 'error' ? 'error' : 'warning',
			[
				'type'          => 'redirect',
				'source'        => $source,
				'destination'   => $destination,
				'vendor'        => $vendor,
				'action'        => $action,
				'note'          => $note,
			]
		);
	}

	/**
	 * Read and parse JSONL log file
	 *
	 * @return array Array of log entries
	 */
	public function get_entries() {
		if ( ! file_exists( $this->log_file ) ) {
			return [];
		}

		$entries = [];
		$file    = fopen( $this->log_file, 'r' );

		if ( ! $file ) {
			return [];
		}

		while ( ( $line = fgets( $file ) ) !== false ) {
			$line = trim( $line );
			if ( ! empty( $line ) ) {
				$entry = json_decode( $line, true );
				if ( $entry ) {
					$entries[] = $entry;
				}
			}
		}

		fclose( $file );
		return $entries;
	}

	/**
	 * Get summary statistics from logs
	 *
	 * @return array Summary statistics
	 */
	public function get_summary() {
		$entries = $this->get_entries();

		$summary = [
			'total_entries'  => count( $entries ),
			'by_level'       => [],
			'by_type'        => [],
			'errors'         => [],
			'warnings'       => [],
		];

		foreach ( $entries as $entry ) {
			$level = $entry['level'] ?? 'info';
			$type  = $entry['context']['type'] ?? 'other';

			// Count by level
			$summary['by_level'][ $level ] = ( $summary['by_level'][ $level ] ?? 0 ) + 1;

			// Count by type
			$summary['by_type'][ $type ] = ( $summary['by_type'][ $type ] ?? 0 ) + 1;

			// Collect errors and warnings
			if ( 'error' === $level ) {
				$summary['errors'][] = $entry;
			} elseif ( 'warning' === $level ) {
				$summary['warnings'][] = $entry;
			}
		}

		return $summary;
	}

	/**
	 * Generate HTML report
	 *
	 * @return string HTML report
	 */
	public function generate_html_report() {
		$summary = $this->get_summary();
		$entries = $this->get_entries();

		ob_start();
		?>
		<!DOCTYPE html>
		<html>
		<head>
			<meta charset="UTF-8">
			<title>SEOPress Migration Report - <?php echo esc_html( $this->snapshot_id ); ?></title>
			<style>
				body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; line-height: 1.6; color: #333; margin: 0; padding: 20px; background: #f5f5f5; }
				.container { max-width: 1200px; margin: 0 auto; background: white; padding: 20px; border-radius: 5px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
				h1 { color: #0073aa; border-bottom: 3px solid #0073aa; padding-bottom: 10px; }
				h2 { color: #23282d; margin-top: 30px; border-left: 4px solid #0073aa; padding-left: 10px; }
				.stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin: 20px 0; }
				.stat-box { background: #f9f9f9; padding: 15px; border-left: 4px solid #0073aa; border-radius: 3px; }
				.stat-box h3 { margin: 0 0 10px 0; color: #0073aa; }
				.stat-box .number { font-size: 24px; font-weight: bold; color: #23282d; }
				.error-box { background: #fee; border-left-color: #f00; }
				.warning-box { background: #fef3cd; border-left-color: #ff9800; }
				.success-box { background: #d4edda; border-left-color: #28a745; }
				table { width: 100%; border-collapse: collapse; margin: 20px 0; }
				th, td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
				th { background: #f9f9f9; font-weight: 600; color: #23282d; }
				tr:hover { background: #f5f5f5; }
				.error { color: #f00; }
				.warning { color: #ff9800; }
				.success { color: #28a745; }
				.timestamp { font-size: 12px; color: #999; }
			</style>
		</head>
		<body>
			<div class="container">
				<h1>SEOPress Migration Report</h1>
				<p>Snapshot ID: <code><?php echo esc_html( $this->snapshot_id ); ?></code></p>
				<p class="timestamp">Generated: <?php echo esc_html( current_time( 'F j, Y \a\t H:i:s T' ) ); ?></p>

				<h2>Summary Statistics</h2>
				<div class="stats">
					<div class="stat-box">
						<h3>Total Entries</h3>
						<div class="number"><?php echo esc_html( $summary['total_entries'] ); ?></div>
					</div>
					<div class="stat-box success-box">
						<h3>Successful</h3>
						<div class="number"><?php echo esc_html( $summary['by_level']['success'] ?? 0 ); ?></div>
					</div>
					<div class="stat-box warning-box">
						<h3>Warnings</h3>
						<div class="number"><?php echo esc_html( count( $summary['warnings'] ) ); ?></div>
					</div>
					<div class="stat-box error-box">
						<h3>Errors</h3>
						<div class="number"><?php echo esc_html( count( $summary['errors'] ) ); ?></div>
					</div>
				</div>

				<?php if ( ! empty( $summary['errors'] ) ) : ?>
					<h2>Errors</h2>
					<table>
						<thead>
							<tr>
								<th>Timestamp</th>
								<th>Message</th>
								<th>Details</th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $summary['errors'] as $error ) : ?>
								<tr>
									<td><span class="timestamp"><?php echo esc_html( $error['timestamp'] ); ?></span></td>
									<td><span class="error"><?php echo esc_html( $error['message'] ); ?></span></td>
									<td><code><?php echo esc_html( wp_json_encode( $error['context'] ) ); ?></code></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				<?php endif; ?>

				<?php if ( ! empty( $summary['warnings'] ) ) : ?>
					<h2>Warnings</h2>
					<table>
						<thead>
							<tr>
								<th>Timestamp</th>
								<th>Message</th>
								<th>Details</th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( array_slice( $summary['warnings'], 0, 50 ) as $warning ) : ?>
								<tr>
									<td><span class="timestamp"><?php echo esc_html( $warning['timestamp'] ); ?></span></td>
									<td><span class="warning"><?php echo esc_html( $warning['message'] ); ?></span></td>
									<td><code><?php echo esc_html( wp_json_encode( $warning['context'] ) ); ?></code></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
					<?php if ( count( $summary['warnings'] ) > 50 ) : ?>
						<p><em>... and <?php echo esc_html( count( $summary['warnings'] ) - 50 ); ?> more warnings (see JSONL log for details)</em></p>
					<?php endif; ?>
				<?php endif; ?>

				<h2>By Type</h2>
				<table>
					<thead>
						<tr>
							<th>Type</th>
							<th>Count</th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $summary['by_type'] as $type => $count ) : ?>
							<tr>
								<td><?php echo esc_html( $type ); ?></td>
								<td><?php echo esc_html( $count ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</body>
		</html>
		<?php
		return ob_get_clean();
	}

	/**
	 * Save HTML report to file
	 *
	 * @return string Path to saved report
	 */
	public function save_html_report() {
		$backup_dir = SPM_UPLOAD_DIR . '/backups/' . $this->snapshot_id;
		$report_file = $backup_dir . '/report.html';

		$html = $this->generate_html_report();
		file_put_contents( $report_file, $html, LOCK_EX );

		return $report_file;
	}

	/**
	 * Get log file path
	 *
	 * @return string Path to log file
	 */
	public function get_log_file_path() {
		return $this->log_file;
	}
}
