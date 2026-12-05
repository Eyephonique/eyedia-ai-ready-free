/**
 * eyedia AI Ready — Admin Scripts
 *
 * UI/UX rules applied:
 * - §2 loading-buttons: disable + spinner during async
 * - §7 duration-timing: 200ms transitions
 * - §8 submit-feedback: loading → success/error state
 * - §8 toast-accessibility: aria-live for status messages
 */
(function ($) {
	'use strict';

	$(function () {
		// Tab handling via URL hash fallback.
		var hash = window.location.hash;
		if (hash && hash.indexOf('#tab-') === 0) {
			var tabName = hash.replace('#tab-', '');
			$('.eyedia-tab-content').removeClass('active');
			$('.eyedia-tab-content[data-tab="' + tabName + '"]').addClass('active');
			$('.nav-tab').removeClass('nav-tab-active').attr('aria-selected', 'false');
			$('#tab-' + tabName)
				.addClass('nav-tab-active')
				.attr('aria-selected', 'true');
		}

		/**
		 * Set button loading state.
		 */
		function setLoading($btn, $status, message) {
			$btn.prop('disabled', true);
			$status
				.html('<span class="eyedia-spinner"></span> ' + message)
				.removeClass('eyedia-status--success eyedia-status--error')
				.addClass('eyedia-status--loading');
		}

		/**
		 * Set button success state.
		 */
		function setSuccess($btn, $status, message) {
			$btn.prop('disabled', false);
			$status
				.text(message)
				.removeClass('eyedia-status--loading eyedia-status--error')
				.addClass('eyedia-status--success');
		}

		/**
		 * Set button error state.
		 */
		function setError($btn, $status, message) {
			$btn.prop('disabled', false);
			$status
				.text(message || 'Error')
				.removeClass('eyedia-status--loading eyedia-status--success')
				.addClass('eyedia-status--error');
		}

		// Regenerate button.
		$('#eyedia-regenerate').on('click', function () {
			var $btn = $(this);
			var $status = $('#eyedia-regenerate-status');

			setLoading($btn, $status, eyediaAiReady.regenerating);

			$.post(eyediaAiReady.ajaxUrl, {
				action: 'eyedia_ai_regenerate',
				nonce: eyediaAiReady.regenerateNonce,
			})
				.done(function () {
					setSuccess($btn, $status, eyediaAiReady.done);
					setTimeout(function () {
						window.location.reload();
					}, 1200);
				})
				.fail(function () {
					setError($btn, $status);
				});
		});

		// Activate license.
		$('#eyedia-activate-license').on('click', function () {
			var $btn = $(this);
			var $status = $('#eyedia-license-status');
			var key = $('#eyedia-license-key').val();

			if (!key) {
				setError($btn, $status, 'Please enter a license key.');
				return;
			}

			setLoading($btn, $status, eyediaAiReady.activating);

			$.post(eyediaAiReady.ajaxUrl, {
				action: 'eyedia_ai_activate_license',
				nonce: eyediaAiReady.licenseNonce,
				license_key: key,
			})
				.done(function (response) {
					if (response.success) {
						setSuccess($btn, $status, response.data.message);
						setTimeout(function () {
							window.location.reload();
						}, 1200);
					} else {
						setError($btn, $status, response.data || 'Activation failed.');
					}
				})
				.fail(function () {
					setError($btn, $status, 'Network error. Please try again.');
				});
		});

		// Deactivate license.
		$('#eyedia-deactivate-license').on('click', function () {
			var $btn = $(this);
			var $status = $('#eyedia-license-status');

			setLoading($btn, $status, eyediaAiReady.deactivating);

			$.post(eyediaAiReady.ajaxUrl, {
				action: 'eyedia_ai_deactivate_license',
				nonce: eyediaAiReady.licenseNonce,
			})
				.done(function () {
					setSuccess($btn, $status, 'License deactivated.');
					setTimeout(function () {
						window.location.reload();
					}, 1200);
				})
				.fail(function () {
					setError($btn, $status, 'Error');
				});
		});

		// ── Crawler Analytics ──

		/**
		 * Render a CSS bar chart from trend data.
		 */
		function renderChart(trends) {
			var $chart = $('#eyedia-analytics-chart');
			$chart.empty();

			if (!trends || !trends.length) {
				$chart.html(
					'<p class="description">No data for this period.</p>'
				);
				return;
			}

			var maxVal = Math.max.apply(
				null,
				trends.map(function (d) {
					return d.total;
				})
			);
			if (maxVal === 0) {
				maxVal = 1;
			}

			$.each(trends, function (i, day) {
				var heightPct = Math.max((day.total / maxVal) * 100, 2);
				var tooltip = day.date + ': ' + day.total + ' visits';
				$chart.append(
					'<div class="eyedia-chart-bar" style="height:' +
						heightPct +
						'%" data-tooltip="' +
						$('<span>').text(tooltip).html() +
						'" role="presentation"></div>'
				);
			});
		}

		/**
		 * Update analytics tables from AJAX response.
		 */
		function updateAnalyticsTables(data) {
			var summary = data.summary;
			var total = summary.total || 0;

			$('#eyedia-analytics-total').text(total.toLocaleString());
			$('#eyedia-analytics-bots-count').text(summary.by_bot.length);
			$('#eyedia-analytics-pages-count').text(summary.top_pages.length);

			// By-bot table.
			var $botBody = $('#eyedia-analytics-by-bot tbody');
			$botBody.empty();
			if (summary.by_bot.length) {
				$.each(summary.by_bot, function (i, bot) {
					var pct = total > 0 ? ((bot.visits / total) * 100).toFixed(1) : 0;
					$botBody.append(
						'<tr>' +
							'<td><strong>' +
							$('<span>').text(bot.bot_name).html() +
							'</strong></td>' +
							'<td style="text-align:right">' +
							Number(bot.visits).toLocaleString() +
							'</td>' +
							'<td><div class="eyedia-bar-wrap">' +
							'<div class="eyedia-bar" style="width:' +
							pct +
							'%"></div>' +
							'<span class="eyedia-bar-label">' +
							pct +
							'%</span></div></td>' +
							'</tr>'
					);
				});
			} else {
				$botBody.append(
					'<tr><td colspan="3">No visits recorded yet.</td></tr>'
				);
			}

			// Top pages table.
			var $pageBody = $('#eyedia-analytics-top-pages tbody');
			$pageBody.empty();
			if (summary.top_pages.length) {
				$.each(summary.top_pages, function (i, page) {
					var path = page.url.replace(/^https?:\/\/[^/]+/, '') || '/';
					$pageBody.append(
						'<tr>' +
							'<td class="eyedia-url-cell"><a href="' +
							$('<a>').attr('href', page.url).attr('href') +
							'" target="_blank" rel="noopener">' +
							$('<span>').text(path).html() +
							'</a></td>' +
							'<td style="text-align:right">' +
							Number(page.visits).toLocaleString() +
							'</td></tr>'
					);
				});
			} else {
				$pageBody.append(
					'<tr><td colspan="2">No visits recorded yet.</td></tr>'
				);
			}

			// Render chart.
			renderChart(data.trends);
		}

		// Analytics refresh.
		$('#eyedia-analytics-refresh').on('click', function () {
			var $btn = $(this);
			var $status = $('#eyedia-analytics-status');
			var days = $('#eyedia-analytics-days').val();

			setLoading($btn, $status, eyediaAiReady.loading);

			// Update export link with current days.
			var exportUrl = eyediaAiReady.ajaxUrl +
				'?action=eyedia_ai_crawler_export&nonce=' +
				eyediaAiReady.crawlerExportNonce +
				'&days=' + days;
			$('#eyedia-analytics-export').attr('href', exportUrl);

			$.post(eyediaAiReady.ajaxUrl, {
				action: 'eyedia_ai_crawler_analytics',
				nonce: eyediaAiReady.crawlerNonce,
				days: days,
			})
				.done(function (response) {
					if (response.success) {
						updateAnalyticsTables(response.data);
						setSuccess($btn, $status, eyediaAiReady.done);
					} else {
						setError($btn, $status);
					}
				})
				.fail(function () {
					setError($btn, $status);
				});
		});

		// Auto-load analytics when Pro tab with analytics is visible.
		if ($('#crawler-analytics').length && eyediaAiReady.isPro) {
			$('#eyedia-analytics-refresh').trigger('click');
		}

		// ── AI Checker ──

		// Run checker scan.
		$('#eyedia-run-checker').on('click', function () {
			var $btn = $(this);
			var $status = $('#eyedia-checker-status');

			setLoading($btn, $status, eyediaAiReady.scanning);

			$.post(eyediaAiReady.ajaxUrl, {
				action: 'eyedia_ai_run_checker',
				nonce: eyediaAiReady.checkerNonce,
			})
				.done(function (response) {
					if (response.success) {
						var data = response.data;
						setSuccess($btn, $status, eyediaAiReady.done);

						// Show results area.
						$('#eyedia-checker-results')
							.removeClass('hidden')
							.empty();

						// Score banner.
						var scoreColor =
							data.score >= 80
								? 'var(--eyedia-success)'
								: data.score >= 50
									? 'var(--eyedia-warning)'
									: 'var(--eyedia-error)';

						var bannerHtml =
							'<div class="eyedia-checker-score-banner">' +
							'<div class="eyedia-checker-score-circle" style="border-color:' +
							scoreColor +
							'">' +
							'<span>' +
							data.score +
							'</span>%</div>' +
							'<div class="eyedia-checker-score-meta">';

						if (data.grade) {
							bannerHtml +=
								'<div class="eyedia-checker-grade">Grade: <strong>' +
								$('<span>').text(data.grade).html() +
								'</strong></div>';
						}
						if (data.scanned_at) {
							bannerHtml +=
								'<div class="eyedia-checker-time">Scanned: ' +
								$('<span>').text(data.scanned_at).html() +
								'</div>';
						}
						if (data.summary) {
							bannerHtml +=
								'<p class="eyedia-checker-summary">' +
								$('<span>').text(data.summary).html() +
								'</p>';
						}

						bannerHtml += '</div></div>';
						$('#eyedia-checker-results').append(bannerHtml);

						// Checks table.
						if (data.checks && data.checks.length) {
							var tableHtml =
								'<table class="widefat striped eyedia-checker-table">' +
								'<thead><tr>' +
								'<th style="width:40px">Status</th>' +
								'<th>Check</th>' +
								'<th>Details</th>' +
								'<th style="width:60px">Action</th>' +
								'</tr></thead><tbody>';

							$.each(data.checks, function (i, check) {
								var icon = check.pass
									? '<span class="eyedia-check-pass" aria-label="Passed">&#10003;</span>'
									: '<span class="eyedia-check-fail" aria-label="Failed">&#10007;</span>';
								var fixBtn =
									!check.pass && check.fix_url
										? '<a href="' +
											$('<a>').attr('href', check.fix_url).attr('href') +
											'" class="button button-small">Fix</a>'
										: '';

								tableHtml +=
									'<tr>' +
									'<td class="eyedia-check-icon">' +
									icon +
									'</td>' +
									'<td>' +
									$('<span>').text(check.label).html() +
									'</td>' +
									'<td class="description">' +
									$('<span>').text(check.details || '').html() +
									'</td>' +
									'<td>' +
									fixBtn +
									'</td></tr>';
							});

							tableHtml += '</tbody></table>';
							$('#eyedia-checker-results').append(tableHtml);
						}

						// Show clear button.
						if (!$('#eyedia-clear-checker').length) {
							$btn.after(
								' <button type="button" class="button button-secondary" id="eyedia-clear-checker">Clear Results</button>'
							);
						}
					} else {
						setError(
							$btn,
							$status,
							response.data || 'Scan failed.'
						);
					}
				})
				.fail(function () {
					setError(
						$btn,
						$status,
						'Could not connect to AI Checker.'
					);
				});
		});

		// Clear checker results.
		$(document).on('click', '#eyedia-clear-checker', function () {
			var $btn = $(this);
			$.post(eyediaAiReady.ajaxUrl, {
				action: 'eyedia_ai_clear_checker',
				nonce: eyediaAiReady.checkerNonce,
			}).done(function () {
				$('#eyedia-checker-results').addClass('hidden').empty();
				$btn.remove();
			});
		});

		// ── Score ──

		// Recheck score button.
		$('#eyedia-recheck').on('click', function () {
			var $btn = $(this);
			var $status = $('#eyedia-recheck-status');

			setLoading($btn, $status, eyediaAiReady.rechecking);

			$.post(eyediaAiReady.ajaxUrl, {
				action: 'eyedia_ai_recheck_score',
				nonce: eyediaAiReady.recheckNonce,
			})
				.done(function (response) {
					if (response.success) {
						$('#eyedia-score-value').text(response.data.score);
						$('#eyedia-score-circle').css({
							'border-color': response.data.color,
							color: response.data.color,
						});

						// Update ARIA.
						$('#eyedia-score-circle').attr(
							'aria-valuenow',
							response.data.score
						);

						// Rebuild table body.
						var $tbody = $('#eyedia-score-table tbody');
						$tbody.empty();

						$.each(response.data.results, function (i, check) {
							var iconClass = check.pass
								? 'eyedia-check-pass'
								: 'eyedia-check-fail';
							var iconChar = check.pass ? '&#10003;' : '&#10007;';
							var iconLabel = check.pass ? 'Passed' : 'Failed';
							var fixLink =
								!check.pass && check.fix_url
									? '<a href="' +
										$('<a>').attr('href', check.fix_url).attr('href') +
										'">Fix</a>'
									: '';

							$tbody.append(
								'<tr>' +
									'<td class="eyedia-check-icon"><span class="' +
									iconClass +
									'" aria-label="' +
									iconLabel +
									'">' +
									iconChar +
									'</span></td>' +
									'<td>' +
									$('<span>').text(check.label).html() +
									'</td>' +
									'<td>' +
									fixLink +
									'</td>' +
									'</tr>'
							);
						});

						setSuccess($btn, $status, eyediaAiReady.done);
					} else {
						setError($btn, $status);
					}
				})
				.fail(function () {
					setError($btn, $status);
				});
		});
	});
})(jQuery);
