<?php
/**
 * Source Detection Module
 * Detects installed SEO plugins and data availability
 *
 * @package SPM\Detect
 */

namespace SPM\Detect;

class Sources {

	/**
	 * Detect all available SEO plugin sources
	 *
	 * @return array Detection results with plugin status and data counts
	 */
	public static function detect_all() {
		global $wpdb;

		$results = [
			'timestamp'      => current_time( 'mysql', true ),
			'site_url'       => home_url(),
			'wp_version'     => get_bloginfo( 'version' ),
			'php_version'    => phpversion(),
			'seopress'       => self::detect_seopress(),
			'rank_math'      => self::detect_rank_math(),
			'yoast'          => self::detect_yoast(),
			'redirection'    => self::detect_redirection(),
			'action_scheduler' => self::detect_action_scheduler(),
			'summary'        => [],
		];

		// Build summary
		$results['summary'] = self::build_summary( $results );

		return $results;
	}

	/**
	 * Detect SEOPress plugin
	 *
	 * @return array Detection status and version
	 */
	private static function detect_seopress() {
		global $wpdb;

		$version  = '';
		$has_pro  = false;
		$active   = false;

		// Method 1: Check if SEOPress function exists (most reliable)
		if ( function_exists( 'seopress' ) ) {
			$active   = true;
			$version  = defined( 'SEOPRESS_VERSION' ) ? SEOPRESS_VERSION : 'unknown';
			$has_pro  = defined( 'SEOPRESS_PRO_VERSION' );
		} else {
			// Method 2: Check common plugin paths
			$common_paths = [
				'wp-seopress/wp-seopress.php',
				'seopress/wp-seopress.php',
				'seopress-free/wp-seopress.php',
			];

			$plugins = get_plugins();
			foreach ( $common_paths as $path ) {
				if ( isset( $plugins[ $path ] ) ) {
					$version = $plugins[ $path ]['Version'];
					$active  = is_plugin_active( $path );
					break;
				}
			}

			// Method 3: If still not found, check all installed plugins for SEOPress
			if ( empty( $version ) ) {
				foreach ( $plugins as $path => $plugin_data ) {
					if ( stripos( $plugin_data['Name'], 'seopress' ) !== false ) {
						$version = $plugin_data['Version'];
						$active  = is_plugin_active( $path );
						if ( ! empty( $version ) ) {
							break;
						}
					}
				}
			}
		}

		// Method 4: Check database for SEOPress data (even if plugin detection fails)
		if ( empty( $version ) ) {
			// Check for SEOPress postmeta
			$seopress_meta_count = (int) $wpdb->get_var(
				"SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE meta_key LIKE '_seopress_%' LIMIT 1"
			);

			// Check for SEOPress options
			$seopress_options_count = (int) $wpdb->get_var(
				"SELECT COUNT(*) FROM {$wpdb->options} WHERE option_name LIKE 'seopress_%' LIMIT 1"
			);

			// If SEOPress data exists, consider it installed/active
			if ( $seopress_meta_count > 0 || $seopress_options_count > 0 ) {
				$active   = true;
				$version  = 'unknown (detected from data)';
				$has_pro  = false;
			}
		}

		return [
			'active'    => $active,
			'installed' => ! empty( $version ),
			'version'   => $version,
			'pro'       => $has_pro,
			'meta_count' => self::count_seopress_meta(),
		];
	}

	/**
	 * Detect Rank Math plugin
	 *
	 * @return array Detection status and data counts
	 */
	private static function detect_rank_math() {
		global $wpdb;

		$active   = is_plugin_active( 'rank-math/rank-math.php' );
		$version  = '';
		$has_data = false;

		if ( function_exists( 'RankMath\\get_version' ) ) {
			$version = \RankMath\get_version();
		} else {
			$plugins = get_plugins();
			if ( isset( $plugins['rank-math/rank-math.php'] ) ) {
				$version = $plugins['rank-math/rank-math.php']['Version'];
			}
		}

		// Check for Rank Math data tables
		$table_redirects = $wpdb->prefix . 'rank_math_redirections';
		$redirects_exist = $wpdb->get_var( "SHOW TABLES LIKE '{$table_redirects}'" ) === $table_redirects;

		return [
			'active'      => $active,
			'installed'   => ! empty( $version ),
			'version'     => $version,
			'meta_count'  => $active ? self::count_vendor_meta( 'rank_math' ) : 0,
			'redirections_table' => $redirects_exist,
			'redirect_count' => $redirects_exist ? self::count_rank_math_redirects() : 0,
			'options_count' => $active ? self::count_vendor_options( 'rank-math' ) : 0,
		];
	}

	/**
	 * Detect Yoast SEO plugin
	 *
	 * @return array Detection status and data counts
	 */
	private static function detect_yoast() {
		$active   = is_plugin_active( 'wordpress-seo/wp-seo.php' ) ||
					is_plugin_active( 'wordpress-seo-premium/wp-seo-premium.php' );
		$version  = '';
		$has_data = false;

		if ( defined( 'WPSEO_VERSION' ) ) {
			$version = WPSEO_VERSION;
		} else {
			$plugins = get_plugins();
			if ( isset( $plugins['wordpress-seo/wp-seo.php'] ) ) {
				$version = $plugins['wordpress-seo/wp-seo.php']['Version'];
			} elseif ( isset( $plugins['wordpress-seo-premium/wp-seo-premium.php'] ) ) {
				$version = $plugins['wordpress-seo-premium/wp-seo-premium.php']['Version'];
			}
		}

		return [
			'active'      => $active,
			'installed'   => ! empty( $version ),
			'version'     => $version,
			'meta_count'  => $active ? self::count_vendor_meta( 'yoast' ) : 0,
			'options_count' => $active ? self::count_vendor_options( 'wpseo' ) : 0,
		];
	}

	/**
	 * Detect Redirection plugin
	 *
	 * @return array Detection status and redirect counts
	 */
	private static function detect_redirection() {
		global $wpdb;

		$active   = is_plugin_active( 'redirection/redirection.php' );
		$version  = '';

		if ( defined( 'REDIRECTION_VERSION' ) ) {
			$version = REDIRECTION_VERSION;
		} else {
			$plugins = get_plugins();
			if ( isset( $plugins['redirection/redirection.php'] ) ) {
				$version = $plugins['redirection/redirection.php']['Version'];
			}
		}

		// Check for Redirection data tables
		$table_items = $wpdb->prefix . 'redirection_items';
		$table_404   = $wpdb->prefix . 'redirection_404';

		$items_exist = $wpdb->get_var( "SHOW TABLES LIKE '{$table_items}'" ) === $table_items;
		$logs_exist  = $wpdb->get_var( "SHOW TABLES LIKE '{$table_404}'" ) === $table_404;

		return [
			'active'      => $active,
			'installed'   => ! empty( $version ),
			'version'     => $version,
			'items_table' => $items_exist,
			'logs_table'  => $logs_exist,
			'redirect_count' => $items_exist ? self::count_redirection_redirects() : 0,
		];
	}

	/**
	 * Detect Action Scheduler availability
	 *
	 * @return array Action Scheduler status
	 */
	private static function detect_action_scheduler() {
		return [
			'installed'  => function_exists( 'as_schedule_single_action' ),
			'version'    => defined( 'ACTION_SCHEDULER_VERSION' ) ? ACTION_SCHEDULER_VERSION : 'unknown',
		];
	}

	/**
	 * Count SEOPress meta entries
	 *
	 * @return int Count of SEOPress meta keys
	 */
	private static function count_seopress_meta() {
		global $wpdb;

		return (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE meta_key LIKE %s",
				'_seopress_%'
			)
		);
	}

	/**
	 * Count vendor meta entries
	 *
	 * @param string $vendor Vendor name (rank_math, yoast)
	 * @return int Count of vendor meta keys
	 */
	private static function count_vendor_meta( $vendor ) {
		global $wpdb;

		$pattern = '';
		switch ( $vendor ) {
			case 'rank_math':
				$pattern = 'rank_math_%';
				break;
			case 'yoast':
				$pattern = '_yoast_wpseo_%';
				break;
			default:
				return 0;
		}

		return (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(DISTINCT post_id) FROM {$wpdb->postmeta} WHERE meta_key LIKE %s",
				$pattern
			)
		);
	}

	/**
	 * Count vendor option entries
	 *
	 * @param string $vendor Vendor prefix
	 * @return int Count of vendor options
	 */
	private static function count_vendor_options( $vendor ) {
		global $wpdb;

		return (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$wpdb->options} WHERE option_name LIKE %s",
				$vendor . '%'
			)
		);
	}

	/**
	 * Count Rank Math redirects
	 *
	 * @return int Count of redirects
	 */
	private static function count_rank_math_redirects() {
		global $wpdb;

		$table = $wpdb->prefix . 'rank_math_redirections';
		if ( $wpdb->get_var( "SHOW TABLES LIKE '{$table}'" ) !== $table ) {
			return 0;
		}

		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" );
	}

	/**
	 * Count Redirection plugin redirects
	 *
	 * @return int Count of redirects
	 */
	private static function count_redirection_redirects() {
		global $wpdb;

		$table = $wpdb->prefix . 'redirection_items';
		if ( $wpdb->get_var( "SHOW TABLES LIKE '{$table}'" ) !== $table ) {
			return 0;
		}

		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table} WHERE status = 'enabled'" );
	}

	/**
	 * Build detection summary
	 *
	 * @param array $results Detection results
	 * @return array Summary of findings
	 */
	private static function build_summary( $results ) {
		$summary = [
			'sources_found'       => [],
			'action_scheduler_ok' => $results['action_scheduler']['installed'],
			'seopress_ready'      => $results['seopress']['active'] && $results['seopress']['version'],
			'total_meta_count'    => 0,
			'total_redirects'     => 0,
			'has_data_to_migrate' => false,
		];

		// Check which sources are available
		if ( $results['rank_math']['meta_count'] > 0 || $results['rank_math']['redirect_count'] > 0 ) {
			$summary['sources_found'][] = 'rank_math';
		}

		if ( $results['yoast']['meta_count'] > 0 ) {
			$summary['sources_found'][] = 'yoast';
		}

		if ( $results['redirection']['redirect_count'] > 0 ) {
			$summary['sources_found'][] = 'redirection';
		}

		// Count totals
		$summary['total_meta_count'] = $results['rank_math']['meta_count'] + $results['yoast']['meta_count'];
		$summary['total_redirects']  = $results['rank_math']['redirect_count'] + $results['redirection']['redirect_count'];
		$summary['has_data_to_migrate'] = ! empty( $summary['sources_found'] );

		return $summary;
	}
}
