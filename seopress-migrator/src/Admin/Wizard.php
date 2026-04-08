<?php
/**
 * Admin Wizard
 * Guided migration interface for WordPress admin
 *
 * @package SPM\Admin
 */

namespace SPM\Admin;

class Wizard {

	/**
	 * Render the admin wizard page
	 */
	public static function render() {
		?>
		<div class="spm-container">
			<div class="spm-header">
				<h1><?php esc_html_e( 'SEOpress Migrator', 'seopress-migrator' ); ?></h1>
				<p><?php esc_html_e( 'Migrate your SEO metadata and settings from Rank Math or Yoast to SEOPress', 'seopress-migrator' ); ?></p>
			</div>

			<div class="spm-content">
				<!-- Steps indicator -->
				<div class="spm-steps">
					<div class="spm-step spm-step-1 active">
						<div class="spm-step-number">1</div>
						<div class="spm-step-label"><?php esc_html_e( 'Detect', 'seopress-migrator' ); ?></div>
					</div>
					<div class="spm-step spm-step-2">
						<div class="spm-step-number">2</div>
						<div class="spm-step-label"><?php esc_html_e( 'Configure', 'seopress-migrator' ); ?></div>
					</div>
					<div class="spm-step spm-step-3">
						<div class="spm-step-number">3</div>
						<div class="spm-step-label"><?php esc_html_e( 'Preview', 'seopress-migrator' ); ?></div>
					</div>
					<div class="spm-step spm-step-4">
						<div class="spm-step-number">4</div>
						<div class="spm-step-label"><?php esc_html_e( 'Migrate', 'seopress-migrator' ); ?></div>
					</div>
					<div class="spm-step spm-step-5">
						<div class="spm-step-number">5</div>
						<div class="spm-step-label"><?php esc_html_e( 'Verify', 'seopress-migrator' ); ?></div>
					</div>
					<div class="spm-step spm-step-6">
						<div class="spm-step-number">6</div>
						<div class="spm-step-label"><?php esc_html_e( 'Import Redirects', 'seopress-migrator' ); ?></div>
					</div>
				</div>

				<!-- Alerts container -->
				<div class="spm-alerts-container"></div>

				<!-- Step 1: Detect -->
				<div class="spm-section spm-section-1 active">
					<h2><?php esc_html_e( 'Step 1: Detect Sources', 'seopress-migrator' ); ?></h2>
					<p><?php esc_html_e( 'First, let\'s scan your site to see what SEO plugins and data are available.', 'seopress-migrator' ); ?></p>

					<button class="spm-button spm-button-detect">
						<span class="dashicons dashicons-image-filter"></span>
						<?php esc_html_e( 'Detect Sources', 'seopress-migrator' ); ?>
					</button>

					<div class="spm-detection-results" style="margin-top: 20px;"></div>
				</div>

				<!-- Step 2: Configure -->
				<div class="spm-section spm-section-2">
					<h2><?php esc_html_e( 'Step 2: Configure Migration', 'seopress-migrator' ); ?></h2>
					<p><?php esc_html_e( 'Choose what to migrate and how to handle conflicts.', 'seopress-migrator' ); ?></p>

					<h3><?php esc_html_e( 'What to Migrate', 'seopress-migrator' ); ?></h3>
					<div class="spm-field-checkbox-group">
						<label>
							<input type="checkbox" class="spm-migration-checkbox" value="meta" checked>
							<?php esc_html_e( 'Metadata (titles, descriptions, robots)', 'seopress-migrator' ); ?>
						</label>
						<label>
							<input type="checkbox" class="spm-migration-checkbox" value="settings" checked>
							<?php esc_html_e( 'Settings & Options (templates, defaults)', 'seopress-migrator' ); ?>
						</label>
						<label>
							<input type="checkbox" class="spm-migration-checkbox" value="xml">
							<?php esc_html_e( 'XML Sitemap Settings', 'seopress-migrator' ); ?>
						</label>
					</div>

					<h3><?php esc_html_e( 'Overwrite Policy', 'seopress-migrator' ); ?></h3>
					<div class="spm-field-radio-group">
						<label>
							<input type="radio" name="overwrite_policy" value="fill-blanks" checked>
							<?php esc_html_e( 'Fill Blanks Only (recommended)', 'seopress-migrator' ); ?>
							<p class="spm-help-text"><?php esc_html_e( 'Only overwrite SEOPress fields that are empty', 'seopress-migrator' ); ?></p>
						</label>
						<label>
							<input type="radio" name="overwrite_policy" value="force">
							<?php esc_html_e( 'Force Overwrite', 'seopress-migrator' ); ?>
							<p class="spm-help-text"><?php esc_html_e( 'Replace all existing SEOPress values', 'seopress-migrator' ); ?></p>
						</label>
					</div>
				</div>

				<!-- Step 3: Preview -->
				<div class="spm-section spm-section-3">
					<h2><?php esc_html_e( 'Step 3: Preview Migration', 'seopress-migrator' ); ?></h2>
					<p><?php esc_html_e( 'Review what will be migrated before making changes.', 'seopress-migrator' ); ?></p>

					<button class="spm-button spm-button-dryrun" data-action="dryrun">
						<span class="dashicons dashicons-visibility"></span>
						<?php esc_html_e( 'Run Preview', 'seopress-migrator' ); ?>
					</button>

					<div class="spm-migration-results" style="margin-top: 20px;"></div>
				</div>

				<!-- Step 4: Migrate -->
				<div class="spm-section spm-section-4">
					<h2><?php esc_html_e( 'Step 4: Execute Migration', 'seopress-migrator' ); ?></h2>
					<p><?php esc_html_e( 'All set! Click below to start the migration. This may take a few moments.', 'seopress-migrator' ); ?></p>

					<div class="spm-alert warning">
						<h4><?php esc_html_e( 'Before you proceed:', 'seopress-migrator' ); ?></h4>
						<ul>
							<li><?php esc_html_e( 'Make sure you have a recent database backup', 'seopress-migrator' ); ?></li>
							<li><?php esc_html_e( 'Keep SEO plugins active during migration', 'seopress-migrator' ); ?></li>
							<li><?php esc_html_e( 'Don\'t close this page during migration', 'seopress-migrator' ); ?></li>
						</ul>
					</div>

					<button class="spm-button spm-button-migrate" data-action="migrate">
						<span class="dashicons dashicons-migrate"></span>
						<?php esc_html_e( 'Start Migration', 'seopress-migrator' ); ?>
					</button>

					<div class="spm-progress" style="display: none; margin-top: 20px;">
						<div class="spm-progress-bar">
							<div class="spm-progress-fill" style="width: 0%;"></div>
						</div>
						<div class="spm-progress-text"></div>
					</div>
				</div>

				<!-- Step 5: Verify -->
				<div class="spm-section spm-section-5">
					<h2><?php esc_html_e( 'Step 5: Verify Migration', 'seopress-migrator' ); ?></h2>
					<p><?php esc_html_e( 'Let\'s verify that everything migrated correctly.', 'seopress-migrator' ); ?></p>

					<button class="spm-button spm-button-verify" data-action="verify">
						<span class="dashicons dashicons-yes"></span>
						<?php esc_html_e( 'Run Verification', 'seopress-migrator' ); ?>
					</button>

					<div class="spm-verification-results" style="margin-top: 20px;"></div>

					<div style="margin-top: 40px; padding-top: 20px; border-top: 1px solid #ddd;">
						<h3><?php esc_html_e( 'Next Steps', 'seopress-migrator' ); ?></h3>
						<ol>
							<li><?php esc_html_e( 'Review the migration report', 'seopress-migrator' ); ?></li>
							<li><?php esc_html_e( 'Test your site in the frontend', 'seopress-migrator' ); ?></li>
							<li><?php esc_html_e( 'Check a few posts to verify SEO titles/descriptions appear', 'seopress-migrator' ); ?></li>
							<li><?php esc_html_e( 'Optionally disable old SEO plugins', 'seopress-migrator' ); ?></li>
						</ol>
					</div>
				</div>

				<!-- Step 6: Import Redirects -->
				<div class="spm-section spm-section-6">
					<h2><?php esc_html_e( 'Step 6: Import Redirects', 'seopress-migrator' ); ?></h2>
					<p><?php esc_html_e( 'Import redirects from Rank Math or Redirection plugin directly to SEOPress with batch processing.', 'seopress-migrator' ); ?></p>

					<div style="background: #f8f9fa; padding: 15px; border-radius: 4px; margin: 20px 0;">
						<strong><?php esc_html_e( 'What this does:', 'seopress-migrator' ); ?></strong>
						<ul style="margin: 10px 0 0 20px;">
							<li><?php esc_html_e( 'Reads all active redirects from your chosen source plugin', 'seopress-migrator' ); ?></li>
							<li><?php esc_html_e( 'Processes redirects in batches (50 per batch) to prevent timeouts', 'seopress-migrator' ); ?></li>
							<li><?php esc_html_e( 'Creates SEOPress redirect posts with correct configuration', 'seopress-migrator' ); ?></li>
							<li><?php esc_html_e( 'Prevents duplicate imports', 'seopress-migrator' ); ?></li>
							<li><?php esc_html_e( 'Preserves HTTP status codes (301, 302, etc.)', 'seopress-migrator' ); ?></li>
							<li><?php esc_html_e( 'Logs all operations for review', 'seopress-migrator' ); ?></li>
						</ul>
					</div>

					<h3 style="margin-top: 30px;"><?php esc_html_e( 'Choose Redirect Source:', 'seopress-migrator' ); ?></h3>

					<div style="margin: 20px 0;">
						<button class="spm-button spm-button-import-rankmath" data-action="import-rank-math-redirects" style="margin-right: 10px;">
							<span class="dashicons dashicons-arrow-right"></span>
							<?php esc_html_e( 'Import from Rank Math', 'seopress-migrator' ); ?>
						</button>

						<button class="spm-button spm-button-import-redirection" data-action="import-redirection-plugin-redirects">
							<span class="dashicons dashicons-arrow-right"></span>
							<?php esc_html_e( 'Import from Redirection Plugin', 'seopress-migrator' ); ?>
						</button>
					</div>

					<div class="spm-import-results" style="margin-top: 30px;"></div>
				</div>

				<!-- Navigation buttons -->
				<div class="spm-buttons" style="margin-top: 30px;">
					<button class="spm-button-secondary spm-button-prev" style="display: none;">
						<?php esc_html_e( '← Previous', 'seopress-migrator' ); ?>
					</button>
					<button class="spm-button-secondary spm-button-next">
						<?php esc_html_e( 'Next →', 'seopress-migrator' ); ?>
					</button>
				</div>
			</div>
		</div>
		<?php
	}
}
