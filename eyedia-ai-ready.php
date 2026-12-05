<?php
/**
 * Plugin Name: eyedia AI Ready
 * Plugin URI:  https://eyedia.de/ai-ready
 * Description: Make your WordPress site AI-ready. Generates llms.txt, agents.json, JSON-LD schemas, and manages AI bot access — all from one dashboard.
 * Version:     1.1.0
 * Author:      eyedia – Web, AI & Media
 * Author URI:  https://eyedia.de
 * License:     GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: eyedia-ai-ready
 * Domain Path: /languages
 * Requires at least: 6.2
 * Requires PHP: 7.4
 *
 * @package Eyedia\AiReady
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'EYEDIA_AI_READY_VERSION', '1.1.0' );
define( 'EYEDIA_AI_READY_FILE', __FILE__ );
define( 'EYEDIA_AI_READY_DIR', plugin_dir_path( __FILE__ ) );
define( 'EYEDIA_AI_READY_URL', plugin_dir_url( __FILE__ ) );
define( 'EYEDIA_AI_READY_BASENAME', plugin_basename( __FILE__ ) );

require_once EYEDIA_AI_READY_DIR . 'includes/class-plugin.php';
require_once EYEDIA_AI_READY_DIR . 'includes/class-license-manager.php';
require_once EYEDIA_AI_READY_DIR . 'includes/class-virtual-endpoints.php';
require_once EYEDIA_AI_READY_DIR . 'includes/class-llms-generator.php';
require_once EYEDIA_AI_READY_DIR . 'includes/class-agents-generator.php';
require_once EYEDIA_AI_READY_DIR . 'includes/class-schema-generator.php';
require_once EYEDIA_AI_READY_DIR . 'includes/class-robots-manager.php';
require_once EYEDIA_AI_READY_DIR . 'includes/class-readiness-score.php';
require_once EYEDIA_AI_READY_DIR . 'includes/class-markdown-converter.php';
require_once EYEDIA_AI_READY_DIR . 'admin/class-admin-settings.php';

/**
 * Returns the main plugin instance.
 *
 * @return Eyedia\AiReady\Plugin
 */
function eyedia_ai_ready() {
	return Eyedia\AiReady\Plugin::get_instance();
}

eyedia_ai_ready();

register_activation_hook( __FILE__, array( 'Eyedia\AiReady\Plugin', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'Eyedia\AiReady\Plugin', 'deactivate' ) );
