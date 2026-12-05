<?php
/**
 * Admin settings page under Settings -> AI Ready.
 *
 * @package Eyedia\AiReady
 */

namespace Eyedia\AiReady;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin settings page under Settings -> AI Ready.
 */
class Admin_Settings {

	/**
	 * Constructor — registers admin hooks and AJAX handlers.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'add_menu_page' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'wp_ajax_eyedia_ai_regenerate', array( $this, 'ajax_regenerate' ) );
		add_action( 'wp_ajax_eyedia_ai_recheck_score', array( $this, 'ajax_recheck_score' ) );
		add_action( 'wp_ajax_eyedia_ai_activate_license', array( $this, 'ajax_activate_license' ) );
		add_action( 'wp_ajax_eyedia_ai_deactivate_license', array( $this, 'ajax_deactivate_license' ) );
	}

	/**
	 * Add settings page to admin menu.
	 */
	public function add_menu_page() {
		add_options_page(
			__( 'AI Ready', 'eyedia-ai-ready' ),
			__( 'AI Ready', 'eyedia-ai-ready' ),
			'manage_options',
			'eyedia-ai-ready',
			array( $this, 'render_page' )
		);
	}

	/**
	 * Register plugin settings.
	 */
	public function register_settings() {
		register_setting(
			'eyedia_ai_ready_settings',
			'eyedia_ai_ready',
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize_options' ),
			)
		);
	}

	/**
	 * Sanitize options before saving.
	 *
	 * @param array $input Raw input.
	 * @return array Sanitized options.
	 */
	public function sanitize_options( $input ) {
		$sanitized = array();

		// Post types.
		$sanitized['post_types'] = array();
		if ( ! empty( $input['post_types'] ) && is_array( $input['post_types'] ) ) {
			$valid_types = get_post_types( array( 'public' => true ) );
			foreach ( $input['post_types'] as $pt ) {
				if ( isset( $valid_types[ $pt ] ) ) {
					$sanitized['post_types'][] = sanitize_text_field( $pt );
				}
			}
		}

		// Schema settings.
		$sanitized['schema_type']  = in_array( $input['schema_type'] ?? '', array( 'Organization', 'Person' ), true )
			? $input['schema_type']
			: 'Organization';
		$sanitized['schema_name']  = sanitize_text_field( $input['schema_name'] ?? '' );
		$sanitized['schema_logo']  = esc_url_raw( $input['schema_logo'] ?? '' );
		$sanitized['schema_email'] = sanitize_email( $input['schema_email'] ?? '' );
		$sanitized['schema_phone'] = sanitize_text_field( $input['schema_phone'] ?? '' );

		// Bot settings.
		$valid_bots        = Robots_Manager::get_bot_list();
		$sanitized['bots'] = array();
		foreach ( $valid_bots as $bot_key => $label ) {
			$sanitized['bots'][ $bot_key ] = ( isset( $input['bots'][ $bot_key ] ) && 'allow' === $input['bots'][ $bot_key ] )
				? 'allow'
				: 'disallow';
		}

		// Invalidate caches after save.
		Plugin::get_instance()->invalidate_caches();

		return $sanitized;
	}

	/**
	 * Enqueue admin CSS and JS.
	 *
	 * @param string $hook Current admin page hook.
	 */
	public function enqueue_assets( $hook ) {
		if ( 'settings_page_eyedia-ai-ready' !== $hook ) {
			return;
		}

		wp_enqueue_style(
			'eyedia-ai-ready-admin',
			EYEDIA_AI_READY_URL . 'admin/css/admin-style.css',
			array(),
			EYEDIA_AI_READY_VERSION
		);

		wp_enqueue_script(
			'eyedia-ai-ready-admin',
			EYEDIA_AI_READY_URL . 'admin/js/admin-script.js',
			array( 'jquery' ),
			EYEDIA_AI_READY_VERSION,
			true
		);

		wp_localize_script(
			'eyedia-ai-ready-admin',
			'eyediaAiReady',
			array(
				'ajaxUrl'            => admin_url( 'admin-ajax.php' ),
				'regenerateNonce'    => wp_create_nonce( 'eyedia_ai_regenerate' ),
				'recheckNonce'       => wp_create_nonce( 'eyedia_ai_recheck' ),
				'licenseNonce'       => wp_create_nonce( 'eyedia_ai_license' ),
				'regenerating'       => __( 'Regenerating...', 'eyedia-ai-ready' ),
				'done'               => __( 'Done!', 'eyedia-ai-ready' ),
				'rechecking'         => __( 'Checking...', 'eyedia-ai-ready' ),
				'activating'         => __( 'Activating...', 'eyedia-ai-ready' ),
				'deactivating'       => __( 'Deactivating...', 'eyedia-ai-ready' ),
				'isPro'              => License_Manager::is_pro(),
				'proUrl'             => 'https://eyedia.de/ai-ready/pricing',
				'loading'            => __( 'Loading...', 'eyedia-ai-ready' ),
			)
		);
	}

	/**
	 * Render settings page.
	 */
	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		include EYEDIA_AI_READY_DIR . 'templates/admin-settings-page.php';
	}

	/**
	 * AJAX handler: regenerate cached content.
	 */
	public function ajax_regenerate() {
		check_ajax_referer( 'eyedia_ai_regenerate', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'Unauthorized', 403 );
		}

		Plugin::get_instance()->invalidate_caches();

		// Trigger fresh generation.
		$plugin = Plugin::get_instance();
		$plugin->llms->generate();
		$plugin->llms->generate_full();
		$plugin->agents->generate();

		wp_send_json_success( array( 'message' => __( 'All files regenerated.', 'eyedia-ai-ready' ) ) );
	}

	/**
	 * AJAX handler: recheck readiness score.
	 */
	public function ajax_recheck_score() {
		check_ajax_referer( 'eyedia_ai_recheck', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'Unauthorized', 403 );
		}

		$plugin  = Plugin::get_instance();
		$results = $plugin->score->run_checks( true );
		$score   = $plugin->score->calculate_score( $results );
		$color   = $plugin->score->get_color( $score );

		wp_send_json_success(
			array(
				'score'   => $score,
				'color'   => $color,
				'results' => $results,
			)
		);
	}

	/**
	 * AJAX handler: activate license.
	 */
	public function ajax_activate_license() {
		check_ajax_referer( 'eyedia_ai_license', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'Unauthorized', 403 );
		}

		$key    = isset( $_POST['license_key'] ) ? sanitize_text_field( wp_unslash( $_POST['license_key'] ) ) : '';
		$result = Plugin::get_instance()->license->activate_license( $key );

		if ( $result['success'] ) {
			wp_send_json_success( $result );
		} else {
			wp_send_json_error( $result['message'] );
		}
	}

	/**
	 * AJAX handler: deactivate license.
	 */
	public function ajax_deactivate_license() {
		check_ajax_referer( 'eyedia_ai_license', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'Unauthorized', 403 );
		}

		$result = Plugin::get_instance()->license->deactivate_license();
		wp_send_json_success( $result );
	}
}
