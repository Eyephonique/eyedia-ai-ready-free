<?php
/**
 * Main plugin class — Singleton bootstrap.
 *
 * @package Eyedia\AiReady
 */

namespace Eyedia\AiReady;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Main plugin class — Singleton bootstrap.
 */
class Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var Plugin|null
	 */
	private static $instance = null;

	/**
	 * Virtual endpoints handler.
	 *
	 * @var Virtual_Endpoints
	 */
	public $endpoints;

	/**
	 * LLMs generator handler.
	 *
	 * @var Llms_Generator
	 */
	public $llms;

	/**
	 * Agents generator handler.
	 *
	 * @var Agents_Generator
	 */
	public $agents;

	/**
	 * Schema generator handler.
	 *
	 * @var Schema_Generator
	 */
	public $schema;

	/**
	 * Robots manager handler.
	 *
	 * @var Robots_Manager
	 */
	public $robots;

	/**
	 * Readiness score handler.
	 *
	 * @var Readiness_Score
	 */
	public $score;

	/**
	 * Markdown converter handler.
	 *
	 * @var Markdown_Converter
	 */
	public $markdown;

	/**
	 * License manager handler.
	 *
	 * @var License_Manager
	 */
	public $license;

	/**
	 * Pro module instance.
	 *
	 * @var \Eyedia\AiReady\Pro\Pro|null
	 */
	public $pro = null;

	/**
	 * Admin settings handler.
	 *
	 * @var Admin_Settings
	 */
	public $admin;

	/**
	 * Returns the singleton instance.
	 *
	 * @return Plugin
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor — registers all hooks.
	 */
	private function __construct() {
		// Set instance early so Pro modules can call get_instance() safely.
		self::$instance = $this;

		$this->endpoints = new Virtual_Endpoints();
		$this->llms      = new Llms_Generator();
		$this->agents    = new Agents_Generator();
		$this->schema    = new Schema_Generator();
		$this->robots    = new Robots_Manager();
		$this->score     = new Readiness_Score();
		$this->markdown  = new Markdown_Converter();
		$this->license   = new License_Manager();


		if ( is_admin() ) {
			$this->admin = new Admin_Settings();
		}

		add_action( 'init', array( $this, 'load_textdomain' ) );
		$this->register_cache_invalidation();
	}

	/**
	 * Load plugin text domain.
	 */
	public function load_textdomain() {
		load_plugin_textdomain( 'eyedia-ai-ready', false, dirname( EYEDIA_AI_READY_BASENAME ) . '/languages' );
	}

	/**
	 * Register cache invalidation hooks.
	 */
	private function register_cache_invalidation() {
		$invalidate = array( $this, 'invalidate_caches' );
		add_action( 'save_post', $invalidate );
		add_action( 'delete_post', $invalidate );
		add_action( 'update_option_blogname', $invalidate );
		add_action( 'update_option_blogdescription', $invalidate );
		add_action( 'update_option_eyedia_ai_ready', $invalidate );
	}

	/**
	 * Delete all cached transients.
	 */
	public function invalidate_caches() {
		delete_transient( 'eyedia_ai_ready_llms' );
		delete_transient( 'eyedia_ai_ready_llms_full' );
		delete_transient( 'eyedia_ai_ready_agents' );
		delete_transient( 'eyedia_ai_ready_score' );
	}

	/**
	 * Plugin activation.
	 */
	public static function activate() {
		$endpoints = new Virtual_Endpoints();
		$endpoints->register_rewrite_rules();
		flush_rewrite_rules();

		// Set default options.
		$defaults = array(
			'post_types'   => array( 'post', 'page' ),
			'schema_type'  => 'Organization',
			'schema_name'  => get_bloginfo( 'name' ),
			'schema_logo'  => '',
			'schema_email' => get_option( 'admin_email' ),
			'schema_phone' => '',
			'bots'         => array(
				'GPTBot'            => 'allow',
				'ChatGPT-User'      => 'allow',
				'OAI-SearchBot'     => 'allow',
				'ClaudeBot'         => 'allow',
				'Claude-Web'        => 'allow',
				'PerplexityBot'     => 'allow',
				'GoogleOther'       => 'allow',
				'Google-Extended'   => 'allow',
				'Bytespider'        => 'allow',
				'CCBot'             => 'allow',
				'FacebookBot'       => 'allow',
				'Applebot-Extended' => 'allow',
				'cohere-ai'         => 'allow',
			),
		);

		if ( false === get_option( 'eyedia_ai_ready' ) ) {
			add_option( 'eyedia_ai_ready', $defaults );
		}
	}

	/**
	 * Plugin deactivation.
	 */
	public static function deactivate() {
		flush_rewrite_rules();
		wp_clear_scheduled_hook( 'eyedia_ai_ready_daily_cleanup' );
	}

	/**
	 * Get a plugin option.
	 *
	 * @param string $key     Option key.
	 * @param mixed  $default Default value.
	 * @return mixed
	 */
	public static function get_option( $key = '', $default = null ) {
		$options = get_option( 'eyedia_ai_ready', array() );

		if ( empty( $key ) ) {
			return $options;
		}

		return isset( $options[ $key ] ) ? $options[ $key ] : $default;
	}
}
