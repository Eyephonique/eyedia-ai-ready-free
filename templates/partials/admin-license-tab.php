<?php
/**
 * License tab content.
 *
 * @package Eyedia\AiReady
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$license_data = \Eyedia\AiReady\License_Manager::get_license_data();
$is_pro       = \Eyedia\AiReady\License_Manager::is_pro();
$license_status = $license_data['status'];
?>

<h2><?php esc_html_e( 'License', 'eyedia-ai-ready' ); ?></h2>

<table class="form-table" role="presentation">
	<tr>
		<th scope="row">
			<label for="eyedia-license-key"><?php esc_html_e( 'License Key', 'eyedia-ai-ready' ); ?></label>
		</th>
		<td>
			<div style="display:flex;gap:8px;align-items:flex-start">
				<input type="password"
					id="eyedia-license-key"
					class="regular-text"
					value="<?php echo esc_attr( $license_data['license_key'] ); ?>"
					placeholder="EAIR-XXXX-XXXX-XXXX"
					<?php echo $is_pro ? 'readonly' : ''; ?>
					autocomplete="off">

				<?php if ( ! $is_pro ) : ?>
					<button type="button" class="button button-primary" id="eyedia-activate-license">
						<?php esc_html_e( 'Activate', 'eyedia-ai-ready' ); ?>
					</button>
				<?php else : ?>
					<button type="button" class="button" id="eyedia-deactivate-license">
						<?php esc_html_e( 'Deactivate', 'eyedia-ai-ready' ); ?>
					</button>
				<?php endif; ?>
			</div>
			<span id="eyedia-license-status" class="eyedia-status" role="status" aria-live="polite" style="display:block;margin-top:8px"></span>
		</td>
	</tr>

	<?php if ( ! empty( $license_status ) ) : ?>
		<tr>
			<th scope="row"><?php esc_html_e( 'Status', 'eyedia-ai-ready' ); ?></th>
			<td>
				<?php
				$status_labels = array(
					'valid'   => array( __( 'Active', 'eyedia-ai-ready' ), 'eyedia-license-badge--active' ),
					'invalid' => array( __( 'Invalid', 'eyedia-ai-ready' ), 'eyedia-license-badge--invalid' ),
					'expired' => array( __( 'Expired', 'eyedia-ai-ready' ), 'eyedia-license-badge--expired' ),
					'error'   => array( __( 'Connection Error', 'eyedia-ai-ready' ), 'eyedia-license-badge--error' ),
				);
				$badge         = isset( $status_labels[ $license_status ] ) ? $status_labels[ $license_status ] : array( $license_status, '' );
				?>
				<span class="eyedia-license-badge <?php echo esc_attr( $badge[1] ); ?>">
					<?php echo esc_html( $badge[0] ); ?>
				</span>
			</td>
		</tr>
	<?php endif; ?>

	<?php if ( ! empty( $license_data['plan'] ) ) : ?>
		<tr>
			<th scope="row"><?php esc_html_e( 'Plan', 'eyedia-ai-ready' ); ?></th>
			<td>
				<?php
				$plan_labels = array(
					'pro'           => 'Pro (1 Site)',
					'pro-single'    => 'Pro (1 Site)',
					'pro-5'         => 'Pro (5 Sites)',
					'pro-unlimited' => 'Pro (Unlimited)',
					'agency'        => 'Agency (White Label)',
				);
				$plan_name   = isset( $plan_labels[ $license_data['plan'] ] ) ? $plan_labels[ $license_data['plan'] ] : $license_data['plan'];
				echo esc_html( $plan_name );
				?>
			</td>
		</tr>
	<?php endif; ?>

	<?php if ( ! empty( $license_data['expires'] ) ) : ?>
		<tr>
			<th scope="row"><?php esc_html_e( 'Expires', 'eyedia-ai-ready' ); ?></th>
			<td><?php echo esc_html( date_i18n( get_option( 'date_format' ), strtotime( $license_data['expires'] ) ) ); ?></td>
		</tr>
	<?php endif; ?>
</table>

<?php if ( ! $is_pro ) : ?>
	<div class="eyedia-pro-banner" style="margin-top:24px">
		<h3><?php esc_html_e( 'Get eyedia AI Ready Pro', 'eyedia-ai-ready' ); ?></h3>
		<p><?php esc_html_e( 'Unlock agent-card.json, MCP Server Card, Crawler Analytics, WooCommerce integration, and more.', 'eyedia-ai-ready' ); ?></p>
		<ul style="margin:12px 0 16px 20px;list-style:disc">
			<li><?php esc_html_e( 'Pro (1 Site) — 49 EUR/year', 'eyedia-ai-ready' ); ?></li>
			<li><?php esc_html_e( 'Pro (5 Sites) — 149 EUR/year', 'eyedia-ai-ready' ); ?></li>
			<li><?php esc_html_e( 'Agency (Unlimited + White Label) — 499 EUR/year', 'eyedia-ai-ready' ); ?></li>
		</ul>
		<a href="https://eyedia.de/ai-ready/pricing" target="_blank" rel="noopener" class="button button-primary eyedia-upgrade-cta">
			<?php esc_html_e( 'View Pricing', 'eyedia-ai-ready' ); ?>
		</a>
	</div>
<?php endif; ?>
