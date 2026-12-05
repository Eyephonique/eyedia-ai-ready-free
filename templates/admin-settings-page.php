<?php
/**
 * Admin settings page template.
 *
 * @package Eyedia\AiReady
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$options     = \Eyedia\AiReady\Plugin::get_option();
$post_types  = isset( $options['post_types'] ) ? $options['post_types'] : array( 'post', 'page' );
$schema_type = isset( $options['schema_type'] ) ? $options['schema_type'] : 'Organization';
$bots        = isset( $options['bots'] ) ? $options['bots'] : array();
$bot_list    = \Eyedia\AiReady\Robots_Manager::get_bot_list();

// SEO plugin detection.
$eyedia_plugin = \Eyedia\AiReady\Plugin::get_instance();
$seo_plugin    = $eyedia_plugin->schema->get_active_seo_plugin_name();

// Score data.
$score_results = $eyedia_plugin->score->run_checks();
$score_value   = $eyedia_plugin->score->calculate_score( $score_results );
$score_color   = $eyedia_plugin->score->get_color( $score_value );

$active_tab = isset( $_GET['tab'] ) ? sanitize_text_field( wp_unslash( $_GET['tab'] ) ) : 'discovery'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
?>

<div class="wrap eyedia-ai-ready-wrap">
	<h1><?php esc_html_e( 'eyedia AI Ready', 'eyedia-ai-ready' ); ?></h1>
	<p class="description"><?php esc_html_e( 'Make your WordPress site AI-ready. Configure discovery files, bot access, and structured data.', 'eyedia-ai-ready' ); ?></p>

	<nav class="nav-tab-wrapper" role="tablist" aria-label="<?php esc_attr_e( 'Settings sections', 'eyedia-ai-ready' ); ?>">
		<a href="?page=eyedia-ai-ready&tab=discovery"
			class="nav-tab <?php echo 'discovery' === $active_tab ? 'nav-tab-active' : ''; ?>"
			id="tab-discovery"
			role="tab"
			aria-selected="<?php echo 'discovery' === $active_tab ? 'true' : 'false'; ?>"
			aria-controls="panel-discovery">
			<?php esc_html_e( 'Discovery', 'eyedia-ai-ready' ); ?>
		</a>
		<a href="?page=eyedia-ai-ready&tab=bots"
			class="nav-tab <?php echo 'bots' === $active_tab ? 'nav-tab-active' : ''; ?>"
			id="tab-bots"
			role="tab"
			aria-selected="<?php echo 'bots' === $active_tab ? 'true' : 'false'; ?>"
			aria-controls="panel-bots">
			<?php esc_html_e( 'Bot Management', 'eyedia-ai-ready' ); ?>
		</a>
		<a href="?page=eyedia-ai-ready&tab=schema"
			class="nav-tab <?php echo 'schema' === $active_tab ? 'nav-tab-active' : ''; ?>"
			id="tab-schema"
			role="tab"
			aria-selected="<?php echo 'schema' === $active_tab ? 'true' : 'false'; ?>"
			aria-controls="panel-schema">
			<?php esc_html_e( 'Schema', 'eyedia-ai-ready' ); ?>
		</a>
		<a href="?page=eyedia-ai-ready&tab=score"
			class="nav-tab <?php echo 'score' === $active_tab ? 'nav-tab-active' : ''; ?>"
			id="tab-score"
			role="tab"
			aria-selected="<?php echo 'score' === $active_tab ? 'true' : 'false'; ?>"
			aria-controls="panel-score">
			<?php esc_html_e( 'Score', 'eyedia-ai-ready' ); ?>
		</a>
		<a href="?page=eyedia-ai-ready&tab=pro"
			class="nav-tab <?php echo 'pro' === $active_tab ? 'nav-tab-active' : ''; ?>"
			id="tab-pro"
			role="tab"
			aria-selected="<?php echo 'pro' === $active_tab ? 'true' : 'false'; ?>"
			aria-controls="panel-pro">
			<?php esc_html_e( 'Pro Features', 'eyedia-ai-ready' ); ?>
			<?php if ( ! \Eyedia\AiReady\License_Manager::is_pro() ) : ?>
				<span class="eyedia-pro-badge">PRO</span>
			<?php endif; ?>
		</a>
		<a href="?page=eyedia-ai-ready&tab=license"
			class="nav-tab <?php echo 'license' === $active_tab ? 'nav-tab-active' : ''; ?>"
			id="tab-license"
			role="tab"
			aria-selected="<?php echo 'license' === $active_tab ? 'true' : 'false'; ?>"
			aria-controls="panel-license">
			<?php esc_html_e( 'License', 'eyedia-ai-ready' ); ?>
		</a>
	</nav>

	<form method="post" action="options.php">
		<?php settings_fields( 'eyedia_ai_ready_settings' ); ?>

		<!-- Discovery Tab -->
		<div class="eyedia-tab-content <?php echo 'discovery' === $active_tab ? 'active' : ''; ?>"
			data-tab="discovery"
			id="panel-discovery"
			role="tabpanel"
			aria-labelledby="tab-discovery">

			<h2><?php esc_html_e( 'Discovery Files', 'eyedia-ai-ready' ); ?></h2>

			<table class="form-table" role="presentation">
				<tr>
					<th scope="row">
						<label><?php esc_html_e( 'Include Post Types', 'eyedia-ai-ready' ); ?></label>
					</th>
					<td>
						<fieldset>
							<legend class="screen-reader-text"><?php esc_html_e( 'Select post types to include in llms.txt', 'eyedia-ai-ready' ); ?></legend>
							<div class="eyedia-checkbox-list">
								<?php
								$available_types = get_post_types( array( 'public' => true ), 'objects' );
								foreach ( $available_types as $pt ) :
									if ( 'attachment' === $pt->name ) {
										continue;
									}
									?>
									<label>
										<input type="checkbox"
											name="eyedia_ai_ready[post_types][]"
											value="<?php echo esc_attr( $pt->name ); ?>"
											<?php checked( in_array( $pt->name, $post_types, true ) ); ?>>
										<?php echo esc_html( $pt->labels->name ); ?>
										<code><?php echo esc_html( $pt->name ); ?></code>
									</label>
								<?php endforeach; ?>
							</div>
						</fieldset>
					</td>
				</tr>
			</table>

			<h3>
				<label for="eyedia-llms-preview"><?php esc_html_e( 'llms.txt Preview', 'eyedia-ai-ready' ); ?></label>
			</h3>
			<textarea id="eyedia-llms-preview" readonly rows="12" class="large-text code" aria-describedby="eyedia-llms-desc"><?php echo esc_textarea( $eyedia_plugin->llms->generate() ); ?></textarea>
			<p id="eyedia-llms-desc" class="description"><?php esc_html_e( 'Auto-generated preview of your llms.txt file.', 'eyedia-ai-ready' ); ?></p>

			<div class="eyedia-preview-links">
				<a href="<?php echo esc_url( home_url( '/llms.txt' ) ); ?>" target="_blank" rel="noopener" class="button button-secondary">
					<?php esc_html_e( 'View llms.txt', 'eyedia-ai-ready' ); ?>
					<span class="screen-reader-text"><?php esc_html_e( '(opens in new tab)', 'eyedia-ai-ready' ); ?></span>
				</a>
				<a href="<?php echo esc_url( home_url( '/llms-full.txt' ) ); ?>" target="_blank" rel="noopener" class="button button-secondary">
					<?php esc_html_e( 'View llms-full.txt', 'eyedia-ai-ready' ); ?>
					<span class="screen-reader-text"><?php esc_html_e( '(opens in new tab)', 'eyedia-ai-ready' ); ?></span>
				</a>
			</div>

			<h3>
				<label for="eyedia-agents-preview"><?php esc_html_e( 'agents.json Preview', 'eyedia-ai-ready' ); ?></label>
			</h3>
			<textarea id="eyedia-agents-preview" readonly rows="12" class="large-text code" aria-describedby="eyedia-agents-desc"><?php echo esc_textarea( $eyedia_plugin->agents->generate() ); ?></textarea>
			<p id="eyedia-agents-desc" class="description"><?php esc_html_e( 'Auto-generated preview of your agents.json file.', 'eyedia-ai-ready' ); ?></p>

			<div class="eyedia-preview-links">
				<a href="<?php echo esc_url( home_url( '/.well-known/agents.json' ) ); ?>" target="_blank" rel="noopener" class="button button-secondary">
					<?php esc_html_e( 'View agents.json', 'eyedia-ai-ready' ); ?>
					<span class="screen-reader-text"><?php esc_html_e( '(opens in new tab)', 'eyedia-ai-ready' ); ?></span>
				</a>
			</div>

			<div class="eyedia-button-group" style="margin-top:24px">
				<button type="button" class="button button-primary" id="eyedia-regenerate">
					<?php esc_html_e( 'Regenerate Now', 'eyedia-ai-ready' ); ?>
				</button>
				<span id="eyedia-regenerate-status" class="eyedia-status" role="status" aria-live="polite"></span>
			</div>
		</div>

		<!-- Bot Management Tab -->
		<div class="eyedia-tab-content <?php echo 'bots' === $active_tab ? 'active' : ''; ?>"
			data-tab="bots"
			id="panel-bots"
			role="tabpanel"
			aria-labelledby="tab-bots">

			<h2><?php esc_html_e( 'AI Bot Management', 'eyedia-ai-ready' ); ?></h2>
			<p class="description"><?php esc_html_e( 'Control which AI bots can access your content via robots.txt rules. "Allow" means the bot can crawl your site.', 'eyedia-ai-ready' ); ?></p>

			<div class="eyedia-bot-grid">
				<?php foreach ( $bot_list as $bot_key => $bot_label ) : ?>
					<?php
					$bot_status = isset( $bots[ $bot_key ] ) ? $bots[ $bot_key ] : 'allow';
					// Split label into name and company.
					$parts   = explode( '(', $bot_label );
					$name    = trim( $parts[0] );
					$company = isset( $parts[1] ) ? trim( $parts[1], ' )' ) : '';
					?>
					<div class="eyedia-bot-card">
						<div>
							<div class="eyedia-bot-name"><?php echo esc_html( $name ); ?></div>
							<?php if ( $company ) : ?>
								<div class="eyedia-bot-company"><?php echo esc_html( $company ); ?></div>
							<?php endif; ?>
						</div>
						<fieldset class="eyedia-bot-toggle">
							<legend class="screen-reader-text">
								<?php
								/* translators: %s: bot name */
								printf( esc_html__( 'Access for %s', 'eyedia-ai-ready' ), esc_html( $name ) );
								?>
							</legend>
							<label>
								<input type="radio"
									name="eyedia_ai_ready[bots][<?php echo esc_attr( $bot_key ); ?>]"
									value="allow"
									<?php checked( $bot_status, 'allow' ); ?>>
								<?php esc_html_e( 'Allow', 'eyedia-ai-ready' ); ?>
							</label>
							<label>
								<input type="radio"
									name="eyedia_ai_ready[bots][<?php echo esc_attr( $bot_key ); ?>]"
									value="disallow"
									<?php checked( $bot_status, 'disallow' ); ?>>
								<?php esc_html_e( 'Block', 'eyedia-ai-ready' ); ?>
							</label>
						</fieldset>
					</div>
				<?php endforeach; ?>
			</div>

			<h3>
				<label for="eyedia-robots-preview"><?php esc_html_e( 'robots.txt Preview', 'eyedia-ai-ready' ); ?></label>
			</h3>
			<textarea id="eyedia-robots-preview" readonly rows="10" class="large-text code">
			<?php
				$robots_preview = '';
			foreach ( $bots as $bot => $bot_status ) {
				$directive       = ( 'allow' === $bot_status ) ? 'Allow' : 'Disallow';
				$robots_preview .= "User-agent: {$bot}\n{$directive}: /\n\n";
			}
				$robots_preview .= "# AI Discovery\n# Llms-Txt: " . home_url( '/llms.txt' ) . "\n";
				echo esc_textarea( $robots_preview );
			?>
			</textarea>
		</div>

		<!-- Schema Tab -->
		<div class="eyedia-tab-content <?php echo 'schema' === $active_tab ? 'active' : ''; ?>"
			data-tab="schema"
			id="panel-schema"
			role="tabpanel"
			aria-labelledby="tab-schema">

			<h2><?php esc_html_e( 'JSON-LD Schema', 'eyedia-ai-ready' ); ?></h2>

			<?php if ( $seo_plugin ) : ?>
				<div class="eyedia-notice" role="status">
					<svg class="eyedia-notice-icon" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
						<path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/>
					</svg>
					<div>
						<strong>
							<?php
							printf(
								/* translators: %s: SEO plugin name */
								esc_html__( '%s detected', 'eyedia-ai-ready' ),
								esc_html( $seo_plugin )
							);
							?>
						</strong><br>
						<?php esc_html_e( 'Schema output from AI Ready is automatically disabled to avoid conflicts. Your SEO plugin handles JSON-LD.', 'eyedia-ai-ready' ); ?>
					</div>
				</div>
			<?php endif; ?>

			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Entity Type', 'eyedia-ai-ready' ); ?></th>
					<td>
						<fieldset>
							<legend class="screen-reader-text"><?php esc_html_e( 'Choose Organization or Person', 'eyedia-ai-ready' ); ?></legend>
							<label>
								<input type="radio" name="eyedia_ai_ready[schema_type]" value="Organization" <?php checked( $schema_type, 'Organization' ); ?>>
								<?php esc_html_e( 'Organization', 'eyedia-ai-ready' ); ?>
							</label>
							&nbsp;&nbsp;
							<label>
								<input type="radio" name="eyedia_ai_ready[schema_type]" value="Person" <?php checked( $schema_type, 'Person' ); ?>>
								<?php esc_html_e( 'Person', 'eyedia-ai-ready' ); ?>
							</label>
						</fieldset>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="schema_name"><?php esc_html_e( 'Name', 'eyedia-ai-ready' ); ?></label>
					</th>
					<td>
						<input type="text" id="schema_name" name="eyedia_ai_ready[schema_name]"
							value="<?php echo esc_attr( isset( $options['schema_name'] ) ? $options['schema_name'] : get_bloginfo( 'name' ) ); ?>"
							class="regular-text"
							aria-describedby="schema-name-desc">
						<p id="schema-name-desc" class="description"><?php esc_html_e( 'Your organization or personal name.', 'eyedia-ai-ready' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="schema_logo"><?php esc_html_e( 'Logo URL', 'eyedia-ai-ready' ); ?></label>
					</th>
					<td>
						<input type="url" id="schema_logo" name="eyedia_ai_ready[schema_logo]"
							value="<?php echo esc_url( isset( $options['schema_logo'] ) ? $options['schema_logo'] : '' ); ?>"
							class="regular-text"
							aria-describedby="schema-logo-desc"
							placeholder="https://example.com/logo.png">
						<p id="schema-logo-desc" class="description"><?php esc_html_e( 'Only used for Organization type. Recommended: at least 112x112px.', 'eyedia-ai-ready' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="schema_email"><?php esc_html_e( 'Email', 'eyedia-ai-ready' ); ?></label>
					</th>
					<td>
						<input type="email" id="schema_email" name="eyedia_ai_ready[schema_email]"
							value="<?php echo esc_attr( isset( $options['schema_email'] ) ? $options['schema_email'] : get_option( 'admin_email' ) ); ?>"
							class="regular-text">
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="schema_phone"><?php esc_html_e( 'Phone', 'eyedia-ai-ready' ); ?></label>
					</th>
					<td>
						<input type="tel" id="schema_phone" name="eyedia_ai_ready[schema_phone]"
							value="<?php echo esc_attr( isset( $options['schema_phone'] ) ? $options['schema_phone'] : '' ); ?>"
							class="regular-text"
							placeholder="+49 123 456789">
					</td>
				</tr>
			</table>
		</div>

		<!-- Score Tab -->
		<div class="eyedia-tab-content <?php echo 'score' === $active_tab ? 'active' : ''; ?>"
			data-tab="score"
			id="panel-score"
			role="tabpanel"
			aria-labelledby="tab-score">

			<h2><?php esc_html_e( 'AI Readiness Score', 'eyedia-ai-ready' ); ?></h2>

			<div class="eyedia-score-circle" id="eyedia-score-circle"
				style="border-color:<?php echo esc_attr( $score_color ); ?>;color:<?php echo esc_attr( $score_color ); ?>"
				role="meter"
				aria-valuenow="<?php echo esc_attr( $score_value ); ?>"
				aria-valuemin="0"
				aria-valuemax="100"
				aria-label="<?php esc_attr_e( 'AI Readiness Score', 'eyedia-ai-ready' ); ?>">
				<span id="eyedia-score-value"><?php echo esc_html( $score_value ); ?></span>%
			</div>

			<table class="widefat striped eyedia-score-table" id="eyedia-score-table">
				<thead>
					<tr>
						<th style="width:40px" scope="col"><?php esc_html_e( 'Status', 'eyedia-ai-ready' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Check', 'eyedia-ai-ready' ); ?></th>
						<th style="width:60px" scope="col"><span class="screen-reader-text"><?php esc_html_e( 'Actions', 'eyedia-ai-ready' ); ?></span></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $score_results as $check ) : ?>
						<tr>
							<td class="eyedia-check-icon">
								<?php if ( $check['pass'] ) : ?>
									<span class="eyedia-check-pass" aria-label="<?php esc_attr_e( 'Passed', 'eyedia-ai-ready' ); ?>">&#10003;</span>
								<?php else : ?>
									<span class="eyedia-check-fail" aria-label="<?php esc_attr_e( 'Failed', 'eyedia-ai-ready' ); ?>">&#10007;</span>
								<?php endif; ?>
							</td>
							<td><?php echo esc_html( $check['label'] ); ?></td>
							<td>
								<?php if ( ! $check['pass'] && ! empty( $check['fix_url'] ) ) : ?>
									<a href="<?php echo esc_url( $check['fix_url'] ); ?>"><?php esc_html_e( 'Fix', 'eyedia-ai-ready' ); ?></a>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>

			<div class="eyedia-button-group" style="margin-top:16px">
				<button type="button" class="button button-secondary" id="eyedia-recheck">
					<?php esc_html_e( 'Recheck Now', 'eyedia-ai-ready' ); ?>
				</button>
				<span id="eyedia-recheck-status" class="eyedia-status" role="status" aria-live="polite"></span>
			</div>
		</div>

		<!-- Pro Features Tab -->
		<div class="eyedia-tab-content <?php echo 'pro' === $active_tab ? 'active' : ''; ?>"
			data-tab="pro"
			id="panel-pro"
			role="tabpanel"
			aria-labelledby="tab-pro">

			<h2><?php esc_html_e( 'Pro Features', 'eyedia-ai-ready' ); ?></h2>
			<?php require EYEDIA_AI_READY_DIR . 'templates/partials/pro-upsell-cards.php'; ?>
			<?php
			if ( \Eyedia\AiReady\License_Manager::is_pro() ) {
				}
				}
			}
			?>
		</div>

		<!-- License Tab -->
		<div class="eyedia-tab-content <?php echo 'license' === $active_tab ? 'active' : ''; ?>"
			data-tab="license"
			id="panel-license"
			role="tabpanel"
			aria-labelledby="tab-license">

			<?php require EYEDIA_AI_READY_DIR . 'templates/partials/admin-license-tab.php'; ?>
		</div>

		<?php if ( ! in_array( $active_tab, array( 'score', 'pro', 'license' ), true ) ) : ?>
			<?php submit_button(); ?>
		<?php endif; ?>
	</form>
</div>
