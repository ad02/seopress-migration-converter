<?php
/**
 * Main Plugin Class
 *
 * @package SPM
 */

namespace SPM\Core;

class Plugin {

	/**
	 * Constructor - Bootstrap the plugin
	 */
	public function __construct() {
		$this->init_hooks();
	}

	/**
	 * Initialize hooks and actions
	 */
	private function init_hooks() {
		// Register REST API routes
		\SPM\Api\Routes::register();

		// Initialize task handlers for Action Scheduler
		\SPM\Runner\Tasks::init();

		// Admin initialization
		if ( is_admin() ) {
			add_action( 'admin_menu', [ $this, 'register_admin_menu' ] );
			add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_admin_assets' ] );
		}

		// WP-CLI initialization
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			add_action( 'init', [ $this, 'register_cli_commands' ] );
		}

		// Ensure Action Scheduler is available
		if ( ! function_exists( 'as_schedule_single_action' ) ) {
			if ( is_admin() ) {
				add_action( 'admin_notices', [ $this, 'action_scheduler_notice' ] );
			}
		}
	}

	/**
	 * Register admin menu
	 */
	public function register_admin_menu() {
		add_menu_page(
			__( 'SEOpress Migrator', 'seopress-migrator' ),
			__( 'SEOpress Migrator', 'seopress-migrator' ),
			'manage_options',
			'seopress-migrator',
			[ $this, 'render_wizard_page' ],
			'dashicons-migrate',
			76
		);

		// Add submenu for verification
		add_submenu_page(
			'seopress-migrator',
			__( 'Verify Redirects', 'seopress-migrator' ),
			__( 'Verify Redirects', 'seopress-migrator' ),
			'manage_options',
			'seopress-migrator-verify-redirects',
			[ $this, 'render_verify_redirects_page' ]
		);
	}

	/**
	 * Render the admin wizard page
	 */
	public function render_wizard_page() {
		\SPM\Admin\Wizard::render();
	}

	/**
	 * Render the verify redirects page
	 */
	public function render_verify_redirects_page() {
		global $wpdb;
		?>
		<div class="spm-container">
			<div class="spm-header">
				<h1><?php esc_html_e( 'SEOpress Migrator - Verify Redirects', 'seopress-migrator' ); ?></h1>
				<p><?php esc_html_e( 'Check if your redirects were successfully imported to the database', 'seopress-migrator' ); ?></p>
			</div>

			<div class="spm-content">
				<?php
				// Count total seopress_redirect posts
				$total_redirects = (int) $wpdb->get_var(
					"SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'seopress_redirect'"
				);

				// Count published ones
				$published_redirects = (int) $wpdb->get_var(
					"SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'seopress_redirect' AND post_status = 'publish'"
				);

				// Count by status
				$status_breakdown = $wpdb->get_results(
					"SELECT post_status, COUNT(*) as count FROM {$wpdb->posts} WHERE post_type = 'seopress_redirect' GROUP BY post_status"
				);

				// Get sample redirects with metadata
				$samples = $wpdb->get_results(
					"SELECT p.ID, p.post_title, p.post_status, pm1.meta_value as source, pm2.meta_value as destination, pm3.meta_value as code
					 FROM {$wpdb->posts} p
					 LEFT JOIN {$wpdb->postmeta} pm1 ON p.ID = pm1.post_id AND pm1.meta_key = '_seopress_redirections_value_from'
					 LEFT JOIN {$wpdb->postmeta} pm2 ON p.ID = pm2.post_id AND pm2.meta_key = '_seopress_redirections_value'
					 LEFT JOIN {$wpdb->postmeta} pm3 ON p.ID = pm3.post_id AND pm3.meta_key = '_seopress_redirections_code'
					 WHERE p.post_type = 'seopress_redirect'
					 ORDER BY p.ID DESC
					 LIMIT 20"
				);

				// Check Rank Math migration tracking
				$migrated_from_rm = (int) $wpdb->get_var(
					"SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE meta_key = '_spm_vendor_id' AND meta_value LIKE 'rank_math_%'"
				);
				?>

				<h2><?php esc_html_e( 'Database Summary', 'seopress-migrator' ); ?></h2>

				<div class="spm-status-grid">
					<div class="spm-status-card found">
						<h4><?php esc_html_e( 'Total Redirects', 'seopress-migrator' ); ?></h4>
						<p style="font-size: 32px; font-weight: bold; color: #28a745;"><?php echo intval( $total_redirects ); ?></p>
						<p style="margin: 10px 0 0 0;"><?php esc_html_e( 'seopress_redirect posts in database', 'seopress-migrator' ); ?></p>
					</div>

					<div class="spm-status-card found">
						<h4><?php esc_html_e( 'Published', 'seopress-migrator' ); ?></h4>
						<p style="font-size: 32px; font-weight: bold; color: #28a745;"><?php echo intval( $published_redirects ); ?></p>
						<p style="margin: 10px 0 0 0;"><?php esc_html_e( 'with post_status = publish', 'seopress-migrator' ); ?></p>
					</div>

					<div class="spm-status-card found">
						<h4><?php esc_html_e( 'From Rank Math', 'seopress-migrator' ); ?></h4>
						<p style="font-size: 32px; font-weight: bold; color: #28a745;"><?php echo intval( $migrated_from_rm ); ?></p>
						<p style="margin: 10px 0 0 0;"><?php esc_html_e( 'tracked with vendor ID', 'seopress-migrator' ); ?></p>
					</div>
				</div>

				<?php if ( ! empty( $status_breakdown ) ) : ?>
					<h3><?php esc_html_e( 'Status Breakdown', 'seopress-migrator' ); ?></h3>
					<div style="margin: 20px 0;">
						<?php foreach ( $status_breakdown as $row ) : ?>
							<div style="padding: 8px; background: #f5f5f5; margin-bottom: 8px; border-left: 3px solid #0073aa;">
								<strong><?php echo esc_html( $row->post_status ); ?>:</strong>
								<?php echo intval( $row->count ); ?>
							</div>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>

				<h2 style="margin-top: 40px;"><?php esc_html_e( 'Sample Redirects (first 20)', 'seopress-migrator' ); ?></h2>

				<?php if ( ! empty( $samples ) ) : ?>
					<table class="spm-summary-table">
						<thead>
							<tr>
								<th><?php esc_html_e( 'ID', 'seopress-migrator' ); ?></th>
								<th><?php esc_html_e( 'Status', 'seopress-migrator' ); ?></th>
								<th><?php esc_html_e( 'From URL', 'seopress-migrator' ); ?></th>
								<th><?php esc_html_e( 'To URL', 'seopress-migrator' ); ?></th>
								<th><?php esc_html_e( 'HTTP Code', 'seopress-migrator' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $samples as $redirect ) : ?>
								<tr>
									<td><?php echo intval( $redirect->ID ); ?></td>
									<td><?php echo esc_html( $redirect->post_status ); ?></td>
									<td><?php echo esc_html( $redirect->source ?: '(empty)' ); ?></td>
									<td><?php echo esc_html( $redirect->destination ?: '(empty)' ); ?></td>
									<td><?php echo esc_html( $redirect->code ?: '(not set)' ); ?></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				<?php else : ?>
					<div class="spm-alert warning">
						<h4><?php esc_html_e( 'No Redirects Found', 'seopress-migrator' ); ?></h4>
						<p><?php esc_html_e( 'No seopress_redirect posts were found in the database.', 'seopress-migrator' ); ?></p>
					</div>
				<?php endif; ?>

				<div style="margin-top: 40px; padding-top: 20px; border-top: 1px solid #ddd;">
					<h3><?php esc_html_e( 'Manual SQL Queries', 'seopress-migrator' ); ?></h3>
					<p><?php esc_html_e( 'You can verify the data directly in your database using these queries:', 'seopress-migrator' ); ?></p>
					<pre style="background: #f5f5f5; padding: 15px; border-radius: 4px; overflow-x: auto;"><code>-- Count all SEOPress redirects
SELECT COUNT(*) FROM wp_posts WHERE post_type = 'seopress_redirect';

-- See all redirects with config
SELECT p.ID, p.post_title, p.post_status,
       pm1.meta_value as 'FROM URL',
       pm2.meta_value as 'TO URL',
       pm3.meta_value as 'HTTP CODE'
FROM wp_posts p
LEFT JOIN wp_postmeta pm1 ON p.ID = pm1.post_id AND pm1.meta_key = '_seopress_redirections_value_from'
LEFT JOIN wp_postmeta pm2 ON p.ID = pm2.post_id AND pm2.meta_key = '_seopress_redirections_value'
LEFT JOIN wp_postmeta pm3 ON p.ID = pm3.post_id AND pm3.meta_key = '_seopress_redirections_code'
WHERE p.post_type = 'seopress_redirect'
ORDER BY p.ID DESC;</code></pre>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Enqueue admin assets
	 */
	public function enqueue_admin_assets( $hook ) {
		if ( strpos( $hook, 'seopress-migrator' ) === false ) {
			return;
		}

		wp_enqueue_style(
			'seopress-migrator-admin',
			SPM_URL . 'assets/admin.css',
			[],
			SPM_VERSION
		);

		wp_enqueue_script(
			'seopress-migrator-admin',
			SPM_URL . 'assets/admin.js',
			[ 'jquery', 'wp-api' ],
			SPM_VERSION,
			true
		);

		wp_localize_script(
			'seopress-migrator-admin',
			'spmConfig',
			[
				'restUrl'  => rest_url( 'spm/v1/' ),
				'nonce'    => wp_create_nonce( 'wp_rest' ),
				'i18n'     => [
					'detecting'    => __( 'Detecting sources...', 'seopress-migrator' ),
					'running'      => __( 'Migration in progress...', 'seopress-migrator' ),
					'complete'     => __( 'Migration complete!', 'seopress-migrator' ),
					'error'        => __( 'An error occurred', 'seopress-migrator' ),
				],
			]
		);
	}

	/**
	 * Register WP-CLI commands
	 */
	public function register_cli_commands() {
		\WP_CLI::add_command( 'seopress-migrate', 'SPM\CLI\Commands' );
	}

	/**
	 * Show notice if Action Scheduler is not available
	 */
	public function action_scheduler_notice() {
		if ( get_current_screen()->id !== 'toplevel_page_seopress-migrator' ) {
			return;
		}
		?>
		<div class="notice notice-warning is-dismissible">
			<p>
				<?php
				echo wp_kses_post(
					__( '<strong>SEOpress Migrator:</strong> Action Scheduler is required. Please install and activate the <a href="https://wordpress.org/plugins/action-scheduler/">Action Scheduler</a> plugin.', 'seopress-migrator' )
				);
				?>
			</p>
		</div>
		<?php
	}
}
