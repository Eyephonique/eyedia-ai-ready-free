<?php
/**
 * Uninstall handler — clean up all plugin data.
 *
 * @package Eyedia\AiReady
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// Remove options.
delete_option( 'eyedia_ai_ready' );
delete_option( 'eyedia_ai_ready_license' );
delete_option( 'eyedia_ai_ready_db_version' );

// Remove transients.
delete_transient( 'eyedia_ai_ready_llms' );
delete_transient( 'eyedia_ai_ready_llms_full' );
delete_transient( 'eyedia_ai_ready_agents' );
delete_transient( 'eyedia_ai_ready_score' );
delete_transient( 'eyedia_ai_ready_agent_card' );
delete_transient( 'eyedia_ai_ready_mcp_card' );
delete_transient( 'eyedia_ai_ready_api_catalog' );
delete_transient( 'eyedia_ai_ready_agent_skills' );
delete_transient( 'eyedia_ai_ready_checker_results' );

// Drop Pro crawler analytics table if it exists.
global $wpdb;
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}eyedia_crawler_log" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

// Flush rewrite rules.
flush_rewrite_rules();
