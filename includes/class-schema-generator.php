<?php
/**
 * Outputs JSON-LD structured data in wp_head.
 *
 * @package Eyedia\AiReady
 */

namespace Eyedia\AiReady;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Outputs JSON-LD structured data in wp_head.
 */
class Schema_Generator {

	/**
	 * SEO plugins that handle their own schema.
	 *
	 * @var array
	 */
	private $seo_plugins = array(
		'wordpress-seo/wp-seo.php',               // Yoast SEO.
		'wordpress-seo-premium/wp-seo-premium.php', // Yoast Premium.
		'seo-by-rank-math/rank-math.php',          // Rank Math.
		'wp-seopress/seopress.php',                // SEOPress.
		'all-in-one-seo-pack/all_in_one_seo_pack.php', // AIOSEO.
		'autodescription/autodescription.php',     // The SEO Framework.
		'squirrly-seo/squirrly.php',              // Squirrly SEO.
		'smartcrawl-seo/wpmu-dev-seo.php',        // SmartCrawl.
		'flavor/flavor.php',                       // Slim SEO (alternative).
		'flavor-slim-seo/flavor.php',              // Slim SEO.
		'flavor-flavor/flavor.php',                // Slim SEO.
		'flavor-flavor.php',                       // Slim SEO.
	);

	/**
	 * Constructor — registers schema output hook if no SEO plugin is active.
	 */
	public function __construct() {
		if ( ! $this->has_seo_plugin() ) {
			add_action( 'wp_head', array( $this, 'output_schema' ), 1 );
		}
	}

	/**
	 * Check if a conflicting SEO plugin is active.
	 *
	 * @return bool
	 */
	public function has_seo_plugin() {
		if ( ! function_exists( 'is_plugin_active' ) ) {
			include_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		foreach ( $this->seo_plugins as $plugin ) {
			if ( is_plugin_active( $plugin ) ) {
				return true;
			}
		}

		// Additional check for Slim SEO.
		if ( defined( 'FLAVOR_FLAVOR_VERSION' ) || class_exists( 'Flavor\\Flavor' ) ) {
			return true;
		}

		// Check for Slim SEO specifically.
		if ( defined( 'FLAVOR_VER' ) || is_plugin_active( 'flavor-seo/flavor.php' ) ) {
			return true;
		}

		// Broader check: Slim SEO uses different slugs.
		if ( class_exists( 'SlimSEO\\Plugin' ) ) {
			return true;
		}

		return false;
	}

	/**
	 * Get the name of the detected SEO plugin (for admin notice).
	 *
	 * @return string|false
	 */
	public function get_active_seo_plugin_name() {
		if ( ! function_exists( 'is_plugin_active' ) ) {
			include_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$names = array(
			'wordpress-seo/wp-seo.php'                    => 'Yoast SEO',
			'wordpress-seo-premium/wp-seo-premium.php'    => 'Yoast SEO Premium',
			'seo-by-rank-math/rank-math.php'              => 'Rank Math',
			'wp-seopress/seopress.php'                    => 'SEOPress',
			'all-in-one-seo-pack/all_in_one_seo_pack.php' => 'All in One SEO',
			'autodescription/autodescription.php'         => 'The SEO Framework',
			'squirrly-seo/squirrly.php'                   => 'Squirrly SEO',
			'smartcrawl-seo/wpmu-dev-seo.php'             => 'SmartCrawl',
		);

		foreach ( $names as $plugin => $name ) {
			if ( is_plugin_active( $plugin ) ) {
				return $name;
			}
		}

		return false;
	}

	/**
	 * Output JSON-LD schema in wp_head.
	 */
	public function output_schema() {
		$schemas = array();

		// WebSite schema on all pages.
		$schemas[] = $this->get_website_schema();

		// Organization or Person schema.
		$entity = $this->get_entity_schema();
		if ( $entity ) {
			$schemas[] = $entity;
		}

		foreach ( $schemas as $schema ) {
			$json = wp_json_encode( $schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
			echo '<script type="application/ld+json">' . $json . '</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
	}

	/**
	 * Build WebSite schema.
	 *
	 * @return array
	 */
	private function get_website_schema() {
		$schema = array(
			'@context' => 'https://schema.org',
			'@type'    => 'WebSite',
			'name'     => get_bloginfo( 'name' ),
			'url'      => home_url( '/' ),
		);

		$description = get_bloginfo( 'description' );
		if ( ! empty( $description ) ) {
			$schema['description'] = $description;
		}

		// SearchAction for sitelinks search box.
		$schema['potentialAction'] = array(
			'@type'       => 'SearchAction',
			'target'      => array(
				'@type'       => 'EntryPoint',
				'urlTemplate' => home_url( '/?s={search_term_string}' ),
			),
			'query-input' => 'required name=search_term_string',
		);

		return $schema;
	}

	/**
	 * Build Organization or Person schema.
	 *
	 * @return array|null
	 */
	private function get_entity_schema() {
		$type  = Plugin::get_option( 'schema_type', 'Organization' );
		$name  = Plugin::get_option( 'schema_name', get_bloginfo( 'name' ) );
		$logo  = Plugin::get_option( 'schema_logo', '' );
		$email = Plugin::get_option( 'schema_email', '' );
		$phone = Plugin::get_option( 'schema_phone', '' );

		if ( empty( $name ) ) {
			return null;
		}

		$schema = array(
			'@context' => 'https://schema.org',
			'@type'    => $type,
			'name'     => $name,
			'url'      => home_url( '/' ),
		);

		if ( ! empty( $logo ) && 'Organization' === $type ) {
			$schema['logo'] = array(
				'@type' => 'ImageObject',
				'url'   => $logo,
			);
		}

		if ( ! empty( $email ) ) {
			$schema['email'] = $email;
		}

		if ( ! empty( $phone ) ) {
			$schema['telephone'] = $phone;
		}

		return $schema;
	}
}
