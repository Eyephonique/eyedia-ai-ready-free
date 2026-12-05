<?php
/**
 * Registers virtual endpoints via WordPress Rewrite Rules.
 *
 * @package Eyedia\AiReady
 */

namespace Eyedia\AiReady;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers virtual endpoints via WordPress Rewrite Rules.
 */
class Virtual_Endpoints {

	/**
	 * Constructor — registers rewrite rules and request handler.
	 */
	public function __construct() {
		add_action( 'init', array( $this, 'register_rewrite_rules' ) );
		add_filter( 'query_vars', array( $this, 'register_query_vars' ) );
		add_action( 'template_redirect', array( $this, 'handle_request' ) );

		// Prevent WordPress trailing slash redirect on our endpoints.
		add_filter( 'redirect_canonical', array( $this, 'prevent_trailing_slash' ), 10, 2 );
	}

	/**
	 * Prevent WordPress from adding a trailing slash to our virtual endpoints.
	 *
	 * @param string $redirect_url  The redirect URL.
	 * @param string $requested_url The original requested URL.
	 * @return string|false
	 */
	public function prevent_trailing_slash( $redirect_url, $requested_url ) {
		$path = wp_parse_url( $requested_url, PHP_URL_PATH );
		if ( $path && preg_match( '/\.(txt|json|md)$/', $path ) ) {
			return false;
		}
		// Also prevent redirect on .well-known/ paths without file extensions.
		if ( $path && preg_match( '#/\.well-known/[^/]+$#', $path ) ) {
			return false;
		}
		return $redirect_url;
	}

	/**
	 * Register rewrite rules for all virtual endpoints.
	 */
	public function register_rewrite_rules() {
		// Rewrite rule for llms.txt.
		add_rewrite_rule( '^llms\.txt$', 'index.php?eyedia_ai_endpoint=llms', 'top' );

		// Rewrite rule for llms-full.txt.
		add_rewrite_rule( '^llms-full\.txt$', 'index.php?eyedia_ai_endpoint=llms-full', 'top' );

		// Rewrite rule for agents.json.
		add_rewrite_rule( '^\.well-known/agents\.json$', 'index.php?eyedia_ai_endpoint=agents', 'top' );

		// Rewrite rule for markdown endpoints.
		add_rewrite_rule( '^(.+)\.md$', 'index.php?eyedia_ai_endpoint=markdown&eyedia_ai_slug=$matches[1]', 'top' );

		// Allow Pro modules to register additional endpoints.
		do_action( 'eyedia_ai_ready_register_endpoints' );
	}

	/**
	 * Register custom query vars.
	 *
	 * @param array $vars Existing query vars.
	 * @return array
	 */
	public function register_query_vars( $vars ) {
		$vars[] = 'eyedia_ai_endpoint';
		$vars[] = 'eyedia_ai_slug';
		return $vars;
	}

	/**
	 * Handle requests to virtual endpoints.
	 */
	public function handle_request() {
		$endpoint = get_query_var( 'eyedia_ai_endpoint' );

		if ( empty( $endpoint ) ) {
			return;
		}

		switch ( $endpoint ) {
			case 'llms':
				$this->serve_llms();
				break;
			case 'llms-full':
				$this->serve_llms_full();
				break;
			case 'agents':
				$this->serve_agents();
				break;
			case 'markdown':
				$this->serve_markdown();
				break;
			default:
				// Allow Pro modules to handle additional endpoints.
				do_action( 'eyedia_ai_ready_handle_endpoint', $endpoint );
				break;
		}
	}

	/**
	 * Serve llms.txt content.
	 */
	private function serve_llms() {
		$plugin  = Plugin::get_instance();
		$content = $plugin->llms->generate();
		$this->send_response( $content, 'text/plain; charset=utf-8' );
	}

	/**
	 * Serve llms-full.txt content.
	 */
	private function serve_llms_full() {
		$plugin  = Plugin::get_instance();
		$content = $plugin->llms->generate_full();
		$this->send_response( $content, 'text/plain; charset=utf-8' );
	}

	/**
	 * Serve agents.json content.
	 */
	private function serve_agents() {
		$plugin  = Plugin::get_instance();
		$content = $plugin->agents->generate();
		$this->send_response( $content, 'application/json; charset=utf-8' );
	}

	/**
	 * Serve markdown version of a post/page.
	 */
	private function serve_markdown() {
		$slug = get_query_var( 'eyedia_ai_slug' );

		if ( empty( $slug ) ) {
			status_header( 404 );
			exit;
		}

		$plugin   = Plugin::get_instance();
		$markdown = $plugin->markdown->convert_by_slug( $slug );

		if ( false === $markdown ) {
			status_header( 404 );
			exit;
		}

		$this->send_response( $markdown, 'text/markdown; charset=utf-8' );
	}

	/**
	 * Send response with proper headers and ETag/304 support.
	 *
	 * @param string $content      Response body.
	 * @param string $content_type Content-Type header value.
	 */
	private function send_response( $content, $content_type ) {
		$etag = '"' . md5( $content ) . '"';

		// 304 Not Modified support.
		if ( isset( $_SERVER['HTTP_IF_NONE_MATCH'] ) && trim( sanitize_text_field( wp_unslash( $_SERVER['HTTP_IF_NONE_MATCH'] ) ) ) === $etag ) {
			status_header( 304 );
			exit;
		}

		status_header( 200 );
		header( 'Content-Type: ' . $content_type );
		header( 'Cache-Control: public, max-age=3600' );
		header( 'ETag: ' . $etag );
		header( 'X-Robots-Tag: noindex' );

		echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- raw endpoint output.
		exit;
	}
}
