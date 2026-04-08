/**
 * SEOPress Migrator Admin JavaScript
 */

(function($) {
	'use strict';

	const SPM = {
		state: {
			currentStep: 1,
			totalSteps: 6,
			isDryRun: false,
			isRunning: false,
			snapshotId: null,
			migrationConfig: {},
		},

		init: function() {
			this.bindEvents();
			this.initializeWizard();
		},

		bindEvents: function() {
			$('.spm-button-next').on('click', this.nextStep.bind(this));
			$('.spm-button-prev').on('click', this.prevStep.bind(this));
			$('.spm-button-detect').on('click', this.detectSources.bind(this));
			$('.spm-button-dryrun').on('click', this.runDryRun.bind(this));
			$('.spm-button-migrate').on('click', this.runMigration.bind(this));
			$('.spm-button-verify').on('click', this.runVerification.bind(this));
			$('.spm-button-import-rankmath').on('click', this.runImportRankMathRedirects.bind(this));
		$('.spm-button-import-redirection').on('click', this.runImportRedirectionPluginRedirects.bind(this));
		},

		initializeWizard: function() {
			console.log('SEOPress Migrator wizard initialized');
			this.updateStepUI(1);
		},

		nextStep: function() {
			if (this.state.currentStep < this.state.totalSteps) {
				this.state.currentStep++;
				this.updateStepUI(this.state.currentStep);
			}
		},

		prevStep: function() {
			if (this.state.currentStep > 1) {
				this.state.currentStep--;
				this.updateStepUI(this.state.currentStep);
			}
		},

		updateStepUI: function(step) {
			// Update step indicators
			$('.spm-step').removeClass('active');
			$('.spm-step-' + step).addClass('active');

			// Update sections
			$('.spm-section').removeClass('active');
			$('.spm-section-' + step).addClass('active');

			// Update button visibility
			$('.spm-button-prev').toggle(step > 1);
			$('.spm-button-next').toggle(step < this.state.totalSteps && !this.state.isRunning);
		},

		detectSources: function(e) {
			e.preventDefault();

			// Check if spmConfig is available
			if (typeof spmConfig === 'undefined') {
				SPM.showAlert('error', 'Configuration Error', 'Plugin configuration not loaded. Please refresh the page.');
				return;
			}

			const $button = $('.spm-button-detect');
			const originalText = $button.html();

			$button.prop('disabled', true).html('<span class="spm-spinner"></span> Detecting...');

			$.ajax({
				url: spmConfig.restUrl + 'detect',
				type: 'GET',
				headers: {
					'X-WP-Nonce': spmConfig.nonce,
				},
				dataType: 'json',
				success: (response) => {
					this.renderDetectionResults(response);
					$button.prop('disabled', false).html(originalText);
				},
				error: (xhr) => {
					let errorMsg = 'Please try again';

					// Try to get error message from response
					if (xhr.responseJSON && xhr.responseJSON.message) {
						errorMsg = xhr.responseJSON.message;
					} else if (xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message) {
						errorMsg = xhr.responseJSON.data.message;
					} else if (xhr.status === 403) {
						errorMsg = 'Permission denied. Make sure you have admin access. If the issue persists, check your security token.';
					} else if (xhr.status === 404) {
						errorMsg = 'API endpoint not found. Please ensure the plugin is properly activated.';
					} else if (xhr.status >= 500) {
						errorMsg = 'Server error. Check the WordPress error log for details.';
					}

					SPM.showAlert('error', 'Detection failed', errorMsg);
					$button.prop('disabled', false).html(originalText);
					console.error('Detection error:', xhr);
				},
			});
		},

		renderDetectionResults: function(detection) {
			const $resultsContainer = $('.spm-detection-results');
			let html = '';

			// Check sources
			const sources = detection.summary.sources_found;
			const hasSources = sources.length > 0;

			if (detection.seopress.active) {
				html += this.createStatusCard(
					'SEOPress',
					`Version: ${detection.seopress.version}${detection.seopress.pro ? ' (PRO)' : ''}`,
					'found'
				);
			} else {
				html += this.createStatusCard(
					'SEOPress',
					'Not active - plugin required',
					'error'
				);
			}

			if (sources.includes('rank_math')) {
				html += this.createStatusCard(
					'Rank Math',
					`Version: ${detection.rank_math.version}<br>Meta: ${detection.rank_math.meta_count} posts<br>Redirects: ${detection.rank_math.redirect_count}`,
					'found'
				);
			}

			if (sources.includes('yoast')) {
				html += this.createStatusCard(
					'Yoast SEO',
					`Version: ${detection.yoast.version}<br>Meta: ${detection.yoast.meta_count} posts`,
					'found'
				);
			}

			if (sources.includes('redirection')) {
				html += this.createStatusCard(
					'Redirection',
					`Version: ${detection.redirection.version}<br>Redirects: ${detection.redirection.redirect_count}`,
					'found'
				);
			}

			if (!hasSources) {
				html += this.createStatusCard(
					'Data to Migrate',
					'No SEO data found from supported sources',
					'warning'
				);
			}

			if (!detection.action_scheduler.installed) {
				html += this.createStatusCard(
					'Action Scheduler',
					'Not installed - required for migration',
					'error'
				);
			}

			$resultsContainer.html(html);

			// Show summary
			if (hasSources && detection.action_scheduler.installed && detection.seopress.active) {
				SPM.showAlert('success', 'Detection complete', `Found ${sources.length} source(s) with data to migrate`);
			}
		},

		createStatusCard: function(title, description, status) {
			const classes = `spm-status-card ${status}`;
			return `<div class="${classes}"><h4>${title}</h4><p>${description}</p></div>`;
		},

		runDryRun: function(e) {
			e.preventDefault();
			this.state.isDryRun = true;
			this.runMigration(e, true);
		},

		runMigration: function(e, isDryRun = false) {
			e.preventDefault();

			// Gather config
			const config = {
				what: this.getSelectedMigrationOptions(),
				overwrite: $('input[name="overwrite_policy"]:checked').val() || 'fill-blanks',
				dry_run: isDryRun || false,
			};

			if (!config.what.length) {
				SPM.showAlert('warning', 'Please select what to migrate');
				return;
			}

			this.state.isRunning = true;
			this.state.migrationConfig = config;

			const $button = $('button[data-action="' + (isDryRun ? 'dryrun' : 'migrate') + '"]');
			const originalText = $button.html();

			$button.prop('disabled', true).html('<span class="spm-spinner"></span> ' + (isDryRun ? 'Running dry-run...' : 'Migrating...'));

			$.ajax({
				url: spmConfig.restUrl + 'migrate',
				type: 'POST',
				headers: {
					'X-WP-Nonce': spmConfig.nonce,
					'Content-Type': 'application/json',
				},
				data: JSON.stringify(config),
				dataType: 'json',
				success: (response) => {
					this.renderMigrationResults(response, isDryRun);
					$button.prop('disabled', false).html(originalText);
					this.state.isRunning = false;

					if (!isDryRun) {
						this.state.snapshotId = response.snapshot_id;
					}
				},
				error: (xhr) => {
					SPM.showAlert('error', 'Migration failed', xhr.responseJSON?.message || 'Please try again');
					$button.prop('disabled', false).html(originalText);
					this.state.isRunning = false;
				},
			});
		},

		getSelectedMigrationOptions: function() {
			const options = [];
			$('.spm-migration-checkbox:checked').each(function() {
				options.push($(this).val());
			});
			return options;
		},

		renderMigrationResults: function(results, isDryRun) {
			const $resultsContainer = $('.spm-migration-results');
			let html = '';

			if (isDryRun) {
				html += '<h3>Dry Run Preview</h3>';
				SPM.showAlert('info', 'Dry Run Results', `This shows what would be migrated without making changes`);
			} else {
				html += '<h3>Migration Complete</h3>';
				SPM.showAlert('success', 'Migration Complete', 'Data has been successfully migrated');
			}

			// Show summary table
			html += '<table class="spm-summary-table">';
			html += '<thead><tr><th>Type</th><th>Count</th><th>Status</th></tr></thead><tbody>';

			if (results.summary) {
				$.each(results.summary, function(type, count) {
					html += `<tr><td>${type}</td><td>${count}</td><td>✓</td></tr>`;
				});
			}

			html += '</tbody></table>';

			// Show conflicts if any
			if (results.conflicts && Object.keys(results.conflicts).length > 0) {
				html += '<h4>Conflicts Found</h4>';
				html += '<ul>';
				$.each(results.conflicts, function(idx, conflict) {
					html += `<li>${conflict.message}</li>`;
				});
				html += '</ul>';
			}

			$resultsContainer.html(html);
		},

		runVerification: function(e) {
			e.preventDefault();

			if (!this.state.snapshotId) {
				SPM.showAlert('warning', 'No migration snapshot found');
				return;
			}

			const $button = $('.spm-button-verify');
			const originalText = $button.html();

			$button.prop('disabled', true).html('<span class="spm-spinner"></span> Verifying...');

			$.ajax({
				url: spmConfig.restUrl + 'verify',
				type: 'POST',
				headers: {
					'X-WP-Nonce': spmConfig.nonce,
					'Content-Type': 'application/json',
				},
				data: JSON.stringify({
					snapshot_id: this.state.snapshotId,
				}),
				dataType: 'json',
				success: (response) => {
					this.renderVerificationResults(response);
					$button.prop('disabled', false).html(originalText);
				},
				error: (xhr) => {
					SPM.showAlert('error', 'Verification failed', xhr.responseJSON?.message || 'Please try again');
					$button.prop('disabled', false).html(originalText);
				},
			});
		},

		renderVerificationResults: function(results) {
			const $resultsContainer = $('.spm-verification-results');
			let html = '';

			html += '<h3>Verification Results</h3>';

			// Check results
			$.each(results.checks, function(check, result) {
				const status = result.passed ? 'success' : 'warning';
				html += `<div class="spm-alert ${status}"><h4>${check}</h4><p>${result.message}</p></div>`;
			});

			$resultsContainer.html(html);
		},

		runImportRankMathRedirects: function(e) {
			e.preventDefault();

			const $button = $('.spm-button-import-rankmath');
			const originalText = $button.html();
			const $resultsContainer = $('.spm-import-results');
			const batchSize = 50;
			let currentBatch = 0;
			let totalMigrated = 0;
			let totalSkipped = 0;
			let totalErrors = 0;

			$button.prop('disabled', true);
			$resultsContainer.html('<p style="color: #666;">Starting batch import process...</p>');

			// Process batches
			const processBatch = (batchNumber) => {
				$button.html(`<span class="spm-spinner"></span> Importing Batch ${batchNumber + 1}...`);
				$resultsContainer.html(`<p style="color: #666;">Processing batch ${batchNumber + 1} (up to ${batchSize} redirects per batch)...</p>`);

				$.ajax({
					url: spmConfig.restUrl + 'import-rank-math-redirects',
					type: 'POST',
					headers: {
						'X-WP-Nonce': spmConfig.nonce,
					},
					dataType: 'json',
					data: JSON.stringify({
						batch_number: batchNumber,
						batch_size: batchSize,
					}),
					contentType: 'application/json',
					timeout: 60000, // 60 second timeout per batch
					success: (response) => {
						if (response.status === 'success') {
							const results = response.results;
							totalMigrated += results.migrated || 0;
							totalSkipped += results.skipped || 0;
							totalErrors += results.errors || 0;

							// Check if there are more batches
							if (response.has_more_batches) {
								// Process next batch
								processBatch(batchNumber + 1);
							} else {
								// All batches complete
								showFinalResults();
							}
						} else {
							$resultsContainer.html(`<div class="spm-alert error"><p>Batch ${batchNumber + 1} failed: ${response.message}</p></div>`);
							SPM.showAlert('error', 'Import failed', response.message);
							$button.prop('disabled', false).html(originalText);
						}
					},
					error: (xhr) => {
						let errorMsg = 'Please try again';

						if (xhr.responseJSON && xhr.responseJSON.message) {
							errorMsg = xhr.responseJSON.message;
						} else if (xhr.status === 403) {
							errorMsg = 'Permission denied. Make sure you have admin access.';
						} else if (xhr.status === 404) {
							errorMsg = 'API endpoint not found. Plugin may not be properly activated.';
						} else if (xhr.status >= 500) {
							errorMsg = 'Server error. Check the WordPress error log.';
						} else if (xhr.statusText === 'timeout') {
							errorMsg = 'Request timeout. The server took too long to respond. Please try again.';
						}

						$resultsContainer.html(`<div class="spm-alert error"><p>Batch ${batchNumber + 1} error: ${errorMsg}</p></div>`);
						SPM.showAlert('error', 'Import failed', errorMsg);
						$button.prop('disabled', false).html(originalText);
						console.error('Import error:', xhr);
					},
				});
			};

			const showFinalResults = () => {
				let html = '<div class="spm-alert success"><h4>Batch Import Completed Successfully!</h4>';
				html += '<p><strong>Final Results:</strong></p>';
				html += '<ul style="margin: 10px 0 0 20px;">';
				html += `<li>✅ <strong>Total Migrated:</strong> ${totalMigrated} redirects</li>`;
				html += `<li>⏭️ <strong>Total Skipped:</strong> ${totalSkipped} (already exist)</li>`;
				html += `<li>❌ <strong>Total Errors:</strong> ${totalErrors}</li>`;
				html += `<li>📊 <strong>Grand Total:</strong> ${totalMigrated + totalSkipped + totalErrors}</li>`;
				html += '</ul>';
				html += '<p style="margin-top: 10px; color: #333;">You can now go to SEOPress → Redirections to see your imported redirects!</p>';
				html += '</div>';

				$resultsContainer.html(html);
				SPM.showAlert('success', 'Import Completed', `Successfully imported ${totalMigrated} redirects in batches!`);
				$button.prop('disabled', false).html(originalText);
			};

			// Start with batch 0
			processBatch(0);
		},

		runImportRedirectionPluginRedirects: function(e) {
			e.preventDefault();

			const $button = $('.spm-button-import-redirection');
			const originalText = $button.html();
			const $resultsContainer = $('.spm-import-results');
			const batchSize = 50;
			let currentBatch = 0;
			let totalMigrated = 0;
			let totalSkipped = 0;
			let totalErrors = 0;

			$button.prop('disabled', true);
			$resultsContainer.html('<p style="color: #666;">Starting batch import process...</p>');

			// Process batches
			const processBatch = (batchNumber) => {
				$button.html(`<span class="spm-spinner"></span> Importing Batch ${batchNumber + 1}...`);
				$resultsContainer.html(`<p style="color: #666;">Processing batch ${batchNumber + 1} (up to ${batchSize} redirects per batch)...</p>`);

				$.ajax({
					url: spmConfig.restUrl + 'import-redirection-plugin-redirects',
					type: 'POST',
					headers: {
						'X-WP-Nonce': spmConfig.nonce,
					},
					dataType: 'json',
					data: JSON.stringify({
						batch_number: batchNumber,
						batch_size: batchSize,
					}),
					contentType: 'application/json',
					timeout: 60000, // 60 second timeout per batch
					success: (response) => {
						if (response.status === 'success') {
							const results = response.results;
							totalMigrated += results.migrated || 0;
							totalSkipped += results.skipped || 0;
							totalErrors += results.errors || 0;

							// Check if there are more batches
							if (response.has_more_batches) {
								// Process next batch
								processBatch(batchNumber + 1);
							} else {
								// All batches complete
								showFinalResults();
							}
						} else {
							$resultsContainer.html(`<div class="spm-alert error"><p>Batch ${batchNumber + 1} failed: ${response.message}</p></div>`);
							SPM.showAlert('error', 'Import failed', response.message);
							$button.prop('disabled', false).html(originalText);
						}
					},
					error: (xhr) => {
						let errorMsg = 'Please try again';

						if (xhr.responseJSON && xhr.responseJSON.message) {
							errorMsg = xhr.responseJSON.message;
						} else if (xhr.status === 403) {
							errorMsg = 'Permission denied. Make sure you have admin access.';
						} else if (xhr.status === 404) {
							errorMsg = 'API endpoint not found. Plugin may not be properly activated.';
						} else if (xhr.status >= 500) {
							errorMsg = 'Server error. Check the WordPress error log.';
						} else if (xhr.statusText === 'timeout') {
							errorMsg = 'Request timeout. The server took too long to respond. Please try again.';
						}

						$resultsContainer.html(`<div class="spm-alert error"><p>Batch ${batchNumber + 1} error: ${errorMsg}</p></div>`);
						SPM.showAlert('error', 'Import failed', errorMsg);
						$button.prop('disabled', false).html(originalText);
						console.error('Import error:', xhr);
					},
				});
			};

			const showFinalResults = () => {
				let html = '<div class="spm-alert success"><h4>Batch Import Completed Successfully!</h4>';
				html += '<p><strong>Final Results:</strong></p>';
				html += '<ul style="margin: 10px 0 0 20px;">';
				html += `<li>✅ <strong>Total Migrated:</strong> ${totalMigrated} redirects</li>`;
				html += `<li>⏭️ <strong>Total Skipped:</strong> ${totalSkipped} (already exist)</li>`;
				html += `<li>❌ <strong>Total Errors:</strong> ${totalErrors}</li>`;
				html += `<li>📊 <strong>Grand Total:</strong> ${totalMigrated + totalSkipped + totalErrors}</li>`;
				html += '</ul>';
				html += '<p style="margin-top: 10px; color: #333;">You can now go to SEOPress → Redirections to see your imported redirects!</p>';
				html += '</div>';

				$resultsContainer.html(html);
				SPM.showAlert('success', 'Import Completed', `Successfully imported ${totalMigrated} redirects from Redirection plugin in batches!`);
				$button.prop('disabled', false).html(originalText);
			};

			// Start with batch 0
			processBatch(0);
		},

		showAlert: function(type, title, message) {
			const html = `
				<div class="spm-alert ${type}">
					<h4>${title}</h4>
					<p>${message}</p>
				</div>
			`;

			$('.spm-alerts-container').append(html);

			// Auto-remove after 5 seconds
			setTimeout(function() {
				$('.spm-alerts-container .spm-alert:last-child').fadeOut(function() {
					$(this).remove();
				});
			}, 5000);
		},
	};

	// Initialize when ready
	$(document).ready(function() {
		SPM.init();
	});

	// Expose globally for testing
	window.SPM = SPM;

})(jQuery);
