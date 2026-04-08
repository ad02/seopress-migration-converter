<?php
/**
 * CSV Report Generator
 * Exports migration results as CSV format
 *
 * @package SPM\Report
 */

namespace SPM\Report;

class CsvReporter {

	/**
	 * Generate CSV report from migration results
	 *
	 * @param string $snapshot_id Snapshot ID
	 * @param string $output_file Output file path (optional)
	 * @return string CSV output or file path
	 */
	public static function generate( $snapshot_id, $output_file = null ) {
		$logger = new \SPM\Util\Logger( $snapshot_id );
		$entries = $logger->get_entries();

		if ( empty( $entries ) ) {
			return '';
		}

		// Determine output file
		if ( null === $output_file ) {
			$backup_dir = SPM_UPLOAD_DIR . '/backups/' . $snapshot_id;
			$output_file = $backup_dir . '/migration-report.csv';
		}

		// Create CSV file
		$fp = fopen( $output_file, 'w' );

		// Write header
		$headers = [ 'Timestamp', 'Level', 'Message', 'Type', 'Object ID', 'Vendor', 'Action', 'Note' ];
		fputcsv( $fp, $headers );

		// Write entries
		foreach ( $entries as $entry ) {
			$context = $entry['context'] ?? [];

			$row = [
				$entry['timestamp'] ?? '',
				$entry['level'] ?? 'info',
				$entry['message'] ?? '',
				$context['type'] ?? '',
				$context['post_id'] ?? $context['term_id'] ?? $context['option_name'] ?? '',
				$context['vendor'] ?? '',
				$context['action'] ?? '',
				$context['note'] ?? '',
			];

			fputcsv( $fp, $row );
		}

		fclose( $fp );

		return $output_file;
	}

	/**
	 * Get CSV string instead of file
	 *
	 * @param string $snapshot_id Snapshot ID
	 * @return string CSV content
	 */
	public static function get_csv_string( $snapshot_id ) {
		$logger = new \SPM\Util\Logger( $snapshot_id );
		$entries = $logger->get_entries();

		if ( empty( $entries ) ) {
			return '';
		}

		// Build CSV in memory
		$output = '';

		// Headers
		$headers = [ 'Timestamp', 'Level', 'Message', 'Type', 'Object ID', 'Vendor', 'Action', 'Note' ];
		$output .= implode( ',', array_map( [ self::class, 'escape_csv' ], $headers ) ) . "\n";

		// Entries
		foreach ( $entries as $entry ) {
			$context = $entry['context'] ?? [];

			$row = [
				$entry['timestamp'] ?? '',
				$entry['level'] ?? 'info',
				$entry['message'] ?? '',
				$context['type'] ?? '',
				$context['post_id'] ?? $context['term_id'] ?? $context['option_name'] ?? '',
				$context['vendor'] ?? '',
				$context['action'] ?? '',
				$context['note'] ?? '',
			];

			$output .= implode( ',', array_map( [ self::class, 'escape_csv' ], $row ) ) . "\n";
		}

		return $output;
	}

	/**
	 * Escape CSV field
	 *
	 * @param string $field Field value
	 * @return string Escaped value
	 */
	private static function escape_csv( $field ) {
		if ( empty( $field ) ) {
			return '';
		}

		// Check if needs escaping
		if ( strpos( $field, '"' ) !== false || strpos( $field, ',' ) !== false || strpos( $field, "\n" ) !== false ) {
			$field = '"' . str_replace( '"', '""', $field ) . '"';
		}

		return $field;
	}

	/**
	 * Generate migration summary CSV
	 *
	 * @param string $snapshot_id Snapshot ID
	 * @return string CSV content
	 */
	public static function generate_summary( $snapshot_id ) {
		$logger = new \SPM\Util\Logger( $snapshot_id );
		$summary = $logger->get_summary();

		$output = "Migration Summary for {$snapshot_id}\n";
		$output .= "Generated: " . current_time( 'mysql', true ) . "\n";
		$output .= "\n";

		// By level
		$output .= "By Level\n";
		$output .= "Level,Count\n";
		foreach ( $summary['by_level'] as $level => $count ) {
			$output .= "{$level},{$count}\n";
		}

		$output .= "\n";

		// By type
		$output .= "By Type\n";
		$output .= "Type,Count\n";
		foreach ( $summary['by_type'] as $type => $count ) {
			$output .= "{$type},{$count}\n";
		}

		$output .= "\n";

		// Summary stats
		$output .= "Summary\n";
		$output .= "Metric,Value\n";
		$output .= "Total Entries," . $summary['total_entries'] . "\n";
		$output .= "Errors," . count( $summary['errors'] ) . "\n";
		$output .= "Warnings," . count( $summary['warnings'] ) . "\n";

		return $output;
	}

	/**
	 * Export CSV with download headers
	 *
	 * @param string $snapshot_id Snapshot ID
	 */
	public static function download( $snapshot_id ) {
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="seopress-migration-' . $snapshot_id . '.csv"' );
		header( 'Pragma: no-cache' );
		header( 'Expires: 0' );

		echo self::get_csv_string( $snapshot_id );
		exit;
	}
}
