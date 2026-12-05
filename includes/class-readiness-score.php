<?php
/**
 * Calculates AI-Readiness Score and provides Dashboard Widget.
 *
 * @package Eyedia\AiReady
 */

namespace Eyedia\AiReady;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Calculates AI-Readiness Score and provides Dashboard Widget.
 *
 * Uses internal checks (no HTTP self-requests) for reliable scoring
 * in Docker, proxied, and non-standard port environments.
 */
class Readiness_Score {

	/**
	 * Constructor — registers dashboard widget hook.
	 */
	public function __construct() {
		add_action( 'wp_dashboard_setup', array( $this, 'add_dashboard_widget' ) );
	}

	/**
	 * Register dashboard widget.
	 */
	public function add_dashboard_widget() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		wp_add_dashboard_widget(
			'eyedia_ai_readiness',
			__( 'AI Readiness Score', 'eyedia-ai-ready' ),
			array( $this, 'render_widget' )
		);
	}

	/**
	 * Render dashboard widget HTML.
	 */
	public function render_widget() {
		$results = $this->run_checks();
		$score   = $this->calculate_score( $results );
		$color   = $this->get_color( $score );

		echo '<div style="text-align:center;margin:10px 0">';
		echo '<div style="display:inline-flex;align-items:center;justify-content:center;width:80px;height:80px;border-radius:50%;border:4px solid ' . esc_attr( $color ) . ';font-size:24px;font-weight:bold;color:' . esc_attr( $color ) . '">';
		echo esc_html( $score ) . '%';
		echo '</div>';
		echo '</div>';

		echo '<table class="widefat striped" style="margin-top:10px">';
		foreach ( $results as $check ) {
			$icon = $check['pass'] ? '<span style="color:#00a32a">&#10003;</span>' : '<span style="color:#d63638">&#10007;</span>';
			echo '<tr>';
			echo '<td style="width:30px">' . $icon . '</td>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo '<td>' . esc_html( $check['label'] ) . '</td>';
			echo '<td style="text-align:right">';
			if ( ! $check['pass'] && ! empty( $check['fix_url'] ) ) {
				echo '<a href="' . esc_url( $check['fix_url'] ) . '">' . esc_html__( 'Fix', 'eyedia-ai-ready' ) . '</a>';
			}
			echo '</td>';
			echo '</tr>';
		}
		echo '</table>';

		$settings_url = admin_url( 'options-general.php?page=eyedia-ai-ready' );
		echo '<p style="text-align:right;margin-top:8px"><a href="' . esc_url( $settings_url ) . '">' . esc_html__( 'Settings', 'eyedia-ai-ready' ) . ' &rarr;</a></p>';
	}

	/**
	 * Run all readiness checks.
	 *
	 * @param bool $force Force fresh check (bypass cache).
	 * @return array
	 */
	public function run_checks( $force = false ) {
		if ( ! $force ) {
			$cached = get_transient( 'eyedia_ai_ready_score' );
			if ( false !== $cached ) {
				return $cached;
			}
		}

		$settings_url = admin_url( 'options-general.php?page=eyedia-ai-ready' );
		$plugin       = Plugin::get_instance();

		$results = array();

		// 1. llms.txt — check that generator produces content.
		$llms_content = $plugin->llms->generate();
		$results[]    = array(
			'label'   => __( 'llms.txt is generated and valid', 'eyedia-ai-ready' ),
			'pass'    => ! empty( $llms_content ) && strlen( $llms_content ) > 20,
			'fix_url' => $settings_url . '#tab-discovery',
		);

		// 2. llms-full.txt — check that full version generates.
		$llms_full = $plugin->llms->generate_full();
		$results[] = array(
			'label'   => __( 'llms-full.txt is generated', 'eyedia-ai-ready' ),
			'pass'    => ! empty( $llms_full ) && strlen( $llms_full ) > 20,
			'fix_url' => $settings_url . '#tab-discovery',
		);

		// 3. agents.json — check generator output is valid JSON.
		$agents_json = $plugin->agents->generate();
		$results[]   = array(
			'label'   => __( 'agents.json is generated and valid', 'eyedia-ai-ready' ),
			'pass'    => ! empty( $agents_json ) && null !== json_decode( $agents_json ),
			'fix_url' => $settings_url . '#tab-discovery',
		);

		// 4. robots.txt has AI bot rules.
		$results[] = array(
			'label'   => __( 'robots.txt has AI bot rules', 'eyedia-ai-ready' ),
			'pass'    => $this->check_robots_ai_rules(),
			'fix_url' => $settings_url . '#tab-bots',
		);

		// 5. JSON-LD Schema — either our output or SEO plugin.
		$results[] = array(
			'label'   => __( 'JSON-LD Schema is active', 'eyedia-ai-ready' ),
			'pass'    => $this->check_schema(),
			'fix_url' => $settings_url . '#tab-schema',
		);

		// 6. Sitemap exists — check WP core sitemap provider or SEO plugin class.
		$results[] = array(
			'label'   => __( 'XML Sitemap is available', 'eyedia-ai-ready' ),
			'pass'    => $this->check_sitemap_available(),
			'fix_url' => '',
		);

		// 7. Meta descriptions present (sample 5 posts).
		$results[] = array(
			'label'   => __( 'Meta descriptions present (sample)', 'eyedia-ai-ready' ),
			'pass'    => $this->check_meta_descriptions(),
			'fix_url' => '',
		);

		// 8. SSL active.
		$results[] = array(
			'label'   => __( 'SSL is active', 'eyedia-ai-ready' ),
			'pass'    => $this->check_ssl(),
			'fix_url' => '',
		);

		// 9. Open Graph tags — check if an OG-capable plugin/theme is active.
		$results[] = array(
			'label'   => __( 'Open Graph tags available', 'eyedia-ai-ready' ),
			'pass'    => $this->check_og_available(),
			'fix_url' => '',
		);

		// 10. Rewrite rules are active (pretty permalinks).
		$results[] = array(
			'label'   => __( 'Pretty permalinks are enabled', 'eyedia-ai-ready' ),
			'pass'    => $this->check_permalinks(),
			'fix_url' => admin_url( 'options-permalink.php' ),
		);

		// Allow Pro to add additional checks.
		$results = apply_filters( 'eyedia_ai_ready_score_checks', $results );

		set_transient( 'eyedia_ai_ready_score', $results, HOUR_IN_SECONDS );
		return $results;
	}

	/**
	 * Calculate score from check results.
	 *
	 * @param array $results Check results.
	 * @return int Score 0-100.
	 */
	public function calculate_score( $results ) {
		if ( empty( $results ) ) {
			return 0;
		}

		$passed = 0;
		foreach ( $results as $r ) {
			if ( $r['pass'] ) {
				++$passed;
			}
		}

		return (int) round( ( $passed / count( $results ) ) * 100 );
	}

	/**
	 * Get color based on score.
	 *
	 * @param int $score Score 0-100.
	 * @return string Hex color.
	 */
	public function get_color( $score ) {
		if ( $score >= 80 ) {
			return '#00a32a';
		}
		if ( $score >= 50 ) {
			return '#dba617';
		}
		return '#d63638';
	}

	/**
	 * Check if robots.txt contains AI bot rules.
	 *
	 * @return bool
	 */
	private function check_robots_ai_rules() {
		$bots = Plugin::get_option( 'bots', array() );
		return ! empty( $bots );
	}

	/**
	 * Check if JSON-LD schema output is active.
	 *
	 * @return bool
	 */
	private function check_schema() {
		$plugin = Plugin::get_instance();

		// Schema is handled either by our plugin or by an SEO plugin.
		if ( $plugin->schema->has_seo_plugin() ) {
			return true;
		}

		// Our schema output is active if the hook is registered.
		return false !== has_action( 'wp_head', array( $plugin->schema, 'output_schema' ) );
	}

	/**
	 * Check if XML sitemap is available.
	 *
	 * @return bool
	 */
	private function check_sitemap_available() {
		// WP Core sitemaps (since 5.5).
		if ( class_exists( 'WP_Sitemaps' ) ) {
			$sitemaps = wp_sitemaps_get_server();
			if ( $sitemaps && $sitemaps->sitemaps_enabled() ) {
				return true;
			}
		}

		// Yoast.
		if ( class_exists( 'WPSEO_Sitemaps' ) ) {
			return true;
		}

		// Rank Math.
		if ( class_exists( 'RankMath' ) ) {
			return true;
		}

		return false;
	}

	/**
	 * Check meta descriptions on a sample of posts.
	 *
	 * @return bool
	 */
	private function check_meta_descriptions() {
		$posts = get_posts(
			array(
				'post_type'      => 'post',
				'post_status'    => 'publish',
				'posts_per_page' => 5,
				'orderby'        => 'date',
				'order'          => 'DESC',
			)
		);

		if ( empty( $posts ) ) {
			// No posts yet — check pages instead.
			$posts = get_posts(
				array(
					'post_type'      => 'page',
					'post_status'    => 'publish',
					'posts_per_page' => 5,
				)
			);
		}

		if ( empty( $posts ) ) {
			return true; // No content to check.
		}

		$with_desc = 0;
		foreach ( $posts as $post ) {
			// Check SEO plugin meta.
			$meta = get_post_meta( $post->ID, '_yoast_wpseo_metadesc', true );
			if ( empty( $meta ) ) {
				$meta = get_post_meta( $post->ID, 'rank_math_description', true );
			}
			if ( empty( $meta ) ) {
				$meta = get_post_meta( $post->ID, '_seopress_titles_desc', true );
			}
			if ( empty( $meta ) && ! empty( $post->post_excerpt ) ) {
				$meta = $post->post_excerpt;
			}

			if ( ! empty( $meta ) ) {
				++$with_desc;
			}
		}

		// Pass if at least 60% have descriptions.
		return ( $with_desc / count( $posts ) ) >= 0.6;
	}

	/**
	 * Check if SSL is active (or configured).
	 *
	 * @return bool
	 */
	private function check_ssl() {
		// Check if site URL uses HTTPS.
		$site_url = get_option( 'siteurl', '' );
		if ( 0 === strpos( $site_url, 'https://' ) ) {
			return true;
		}

		// Check current request.
		if ( is_ssl() ) {
			return true;
		}

		// Check proxy headers.
		if ( isset( $_SERVER['HTTP_X_FORWARDED_PROTO'] ) && 'https' === sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_FORWARDED_PROTO'] ) ) ) {
			return true;
		}

		return false;
	}

	/**
	 * Check if Open Graph tags are available via plugin or theme.
	 *
	 * @return bool
	 */
	private function check_og_available() {
		if ( ! function_exists( 'is_plugin_active' ) ) {
			include_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		// SEO plugins that output OG tags.
		$og_plugins = array(
			'wordpress-seo/wp-seo.php',
			'wordpress-seo-premium/wp-seo-premium.php',
			'seo-by-rank-math/rank-math.php',
			'wp-seopress/seopress.php',
			'all-in-one-seo-pack/all_in_one_seo_pack.php',
			'autodescription/autodescription.php',
			// Dedicated OG plugins.
			'flavor/flavor.php',
			'flavor-flavor/flavor.php',
		);

		foreach ( $og_plugins as $plugin_file ) {
			if ( is_plugin_active( $plugin_file ) ) {
				return true;
			}
		}

		// Check if theme or plugin adds og: tags via wp_head.
		// This is a heuristic — if none of the above plugins are active, it's likely missing.
		return false;
	}

	/**
	 * Check if pretty permalinks are enabled.
	 *
	 * @return bool
	 */
	private function check_permalinks() {
		$structure = get_option( 'permalink_structure', '' );
		return ! empty( $structure );
	}
}
