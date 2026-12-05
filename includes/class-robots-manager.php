<?php
/**
 * Manages AI bot rules in robots.txt.
 *
 * @package Eyedia\AiReady
 */

namespace Eyedia\AiReady;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Manages AI bot rules in robots.txt.
 */
class Robots_Manager {

	/**
	 * Constructor — registers robots.txt filter.
	 */
	public function __construct() {
		add_filter( 'robots_txt', array( $this, 'add_ai_rules' ), 100, 2 );
	}

	/**
	 * Add AI bot rules to robots.txt output.
	 *
	 * @param string $output Existing robots.txt content.
	 * @param bool   $public Whether the site is public.
	 * @return string
	 */
	public function add_ai_rules( $output, $public ) {
		if ( ! $public ) {
			return $output;
		}

		$bots = Plugin::get_option( 'bots', array() );

		if ( empty( $bots ) ) {
			return $output;
		}

		$output .= "\n# eyedia AI Ready — AI Bot Rules\n";

		foreach ( $bots as $bot => $status ) {
			$directive = ( 'allow' === $status ) ? 'Allow' : 'Disallow';
			$output   .= "\nUser-agent: " . $bot . "\n";
			$output   .= $directive . ": /\n";
		}

		// Add llms.txt pointer.
		$output .= "\n# AI Discovery\n";
		$output .= '# Llms-Txt: ' . home_url( '/llms.txt' ) . "\n";

		return $output;
	}

	/**
	 * Get list of supported bots with labels.
	 *
	 * @return array
	 */
	public static function get_bot_list() {
		return array(
			'GPTBot'            => 'GPTBot (OpenAI — Training)',
			'ChatGPT-User'      => 'ChatGPT-User (OpenAI — ChatGPT Browse)',
			'OAI-SearchBot'     => 'OAI-SearchBot (OpenAI — SearchGPT)',
			'ClaudeBot'         => 'ClaudeBot (Anthropic — Training)',
			'Claude-Web'        => 'Claude-Web (Anthropic — Web Browse)',
			'PerplexityBot'     => 'PerplexityBot (Perplexity AI)',
			'GoogleOther'       => 'GoogleOther (Google AI)',
			'Google-Extended'   => 'Google-Extended (Google Gemini)',
			'Bytespider'        => 'Bytespider (ByteDance / TikTok)',
			'CCBot'             => 'CCBot (Common Crawl)',
			'FacebookBot'       => 'FacebookBot (Meta)',
			'Applebot-Extended' => 'Applebot-Extended (Apple Intelligence)',
			'cohere-ai'         => 'cohere-ai (Cohere)',
		);
	}
}
