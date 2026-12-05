<?php
/**
 * Generates /.well-known/agents.json content.
 *
 * @package Eyedia\AiReady
 */

namespace Eyedia\AiReady;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Generates /.well-known/agents.json content.
 */
class Agents_Generator {

	/**
	 * Generate agents.json content.
	 *
	 * @return string
	 */
	public function generate() {
		$cached = get_transient( 'eyedia_ai_ready_agents' );
		if ( false !== $cached ) {
			return $cached;
		}

		$data = array(
			'schema_version' => '1.0',
			'name'           => get_bloginfo( 'name' ),
			'description'    => get_bloginfo( 'description' ),
			'url'            => home_url( '/' ),
			'capabilities'   => $this->get_capabilities(),
			'discovery'      => $this->get_discovery(),
			'contact'        => array(
				'email' => get_option( 'admin_email' ),
			),
		);

		$json = wp_json_encode( $data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );

		set_transient( 'eyedia_ai_ready_agents', $json, DAY_IN_SECONDS );
		return $json;
	}

	/**
	 * Build capabilities array.
	 *
	 * @return array
	 */
	private function get_capabilities() {
		$post_types  = Plugin::get_option( 'post_types', array( 'post', 'page' ) );
		$type_labels = array();

		foreach ( $post_types as $pt ) {
			$obj = get_post_type_object( $pt );
			if ( $obj ) {
				$type_labels[] = strtolower( $obj->labels->name );
			}
		}

		return array(
			'content_types' => $type_labels,
			'languages'     => $this->get_languages(),
			'has_api'       => false,
			'has_feed'      => (bool) get_option( 'rss_use_excerpt', 1 ) || true, // WP always has feeds.
		);
	}

	/**
	 * Get installed languages.
	 *
	 * @return array
	 */
	private function get_languages() {
		$languages = array();
		$locale    = get_locale();

		// Primary language from locale.
		$lang        = substr( $locale, 0, 2 );
		$languages[] = $lang;

		// Check for Polylang.
		if ( function_exists( 'pll_languages_list' ) ) {
			$pll_langs = pll_languages_list( array( 'fields' => 'slug' ) );
			if ( ! empty( $pll_langs ) ) {
				$languages = $pll_langs;
			}
		}

		// Check for WPML.
		if ( defined( 'ICL_LANGUAGE_CODE' ) ) {
			$wpml_langs = apply_filters( 'wpml_active_languages', null );
			if ( is_array( $wpml_langs ) ) {
				$languages = array_keys( $wpml_langs );
			}
		}

		return array_unique( $languages );
	}

	/**
	 * Build discovery section.
	 *
	 * @return array
	 */
	private function get_discovery() {
		return array(
			'llms_txt'   => '/llms.txt',
			'robots_txt' => '/robots.txt',
			'sitemap'    => $this->detect_sitemap_url(),
		);
	}

	/**
	 * Detect the sitemap URL.
	 *
	 * @return string
	 */
	private function detect_sitemap_url() {
		// Yoast SEO.
		if ( class_exists( 'WPSEO_Sitemaps' ) ) {
			return '/sitemap_index.xml';
		}

		// Rank Math.
		if ( class_exists( 'RankMath' ) ) {
			return '/sitemap_index.xml';
		}

		// WordPress Core Sitemap (since 5.5).
		return '/wp-sitemap.xml';
	}
}
