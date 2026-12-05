<?php
/**
 * Converts HTML content to Markdown and serves .md endpoints.
 *
 * @package Eyedia\AiReady
 */

namespace Eyedia\AiReady;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Converts HTML content to Markdown and serves .md endpoints.
 */
class Markdown_Converter {

	/**
	 * Constructor — registers hooks.
	 */
	public function __construct() {
		add_action( 'wp_head', array( $this, 'add_alternate_link' ) );
	}

	/**
	 * Add <link rel="alternate"> for markdown version in HTML head.
	 */
	public function add_alternate_link() {
		if ( ! is_singular() ) {
			return;
		}

		$post = get_queried_object();
		if ( ! $post || ! is_a( $post, 'WP_Post' ) ) {
			return;
		}

		$md_url = trailingslashit( home_url() ) . $post->post_name . '.md';
		echo '<link rel="alternate" type="text/markdown" href="' . esc_url( $md_url ) . '">' . "\n";
	}

	/**
	 * Convert a post/page to markdown by its slug.
	 *
	 * @param string $slug The post slug (may contain parent slugs like parent/child).
	 * @return string|false Markdown content or false if not found.
	 */
	public function convert_by_slug( $slug ) {
		// Try to find the post by slug across all public post types.
		$post_types = get_post_types( array( 'public' => true ) );

		// First try: direct slug match.
		$post = get_page_by_path( $slug, OBJECT, $post_types );

		if ( ! $post || 'publish' !== $post->post_status ) {
			return false;
		}

		return $this->convert_post( $post );
	}

	/**
	 * Convert a WP_Post to markdown.
	 *
	 * @param \WP_Post $post The post object.
	 * @return string Markdown content.
	 */
	public function convert_post( $post ) {
		// Execute shortcodes first.
		$content = do_shortcode( $post->post_content );

		// Apply content filters (wpautop, etc.).
		$content = apply_filters( 'the_content', $content );

		// Convert HTML to Markdown.
		$markdown = $this->html_to_markdown( $content );

		// Add title.
		$output  = '# ' . $post->post_title . "\n\n";
		$output .= $markdown;

		return $output;
	}

	/**
	 * Convert HTML string to Markdown.
	 *
	 * @param string $html HTML content.
	 * @return string Markdown content.
	 */
	public function html_to_markdown( $html ) {
		// Normalize whitespace and line breaks.
		$html = str_replace( array( "\r\n", "\r" ), "\n", $html );

		// Process block-level elements first.
		$md = $html;

		// Headings.
		for ( $i = 6; $i >= 1; $i-- ) {
			$prefix = str_repeat( '#', $i );
			$md     = preg_replace(
				'/<h' . $i . '[^>]*>(.*?)<\/h' . $i . '>/si',
				"\n\n" . $prefix . ' $1' . "\n\n",
				$md
			);
		}

		// Blockquotes.
		$md = preg_replace_callback(
			'/<blockquote[^>]*>(.*?)<\/blockquote>/si',
			function ( $matches ) {
				$text  = strip_tags( $matches[1] );
				$lines = explode( "\n", trim( $text ) );
				$lines = array_map(
					function ( $line ) {
						return '> ' . trim( $line );
					},
					$lines
				);
				return "\n\n" . implode( "\n", $lines ) . "\n\n";
			},
			$md
		);

		// Code blocks.
		$md = preg_replace(
			'/<pre[^>]*><code[^>]*>(.*?)<\/code><\/pre>/si',
			"\n\n```\n$1\n```\n\n",
			$md
		);

		// Inline code.
		$md = preg_replace( '/<code[^>]*>(.*?)<\/code>/si', '`$1`', $md );

		// Tables.
		$md = preg_replace_callback(
			'/<table[^>]*>(.*?)<\/table>/si',
			array( $this, 'convert_table' ),
			$md
		);

		// Unordered lists.
		$md = preg_replace_callback(
			'/<ul[^>]*>(.*?)<\/ul>/si',
			function ( $matches ) {
				return "\n" . preg_replace( '/<li[^>]*>(.*?)<\/li>/si', "- $1\n", $matches[1] ) . "\n";
			},
			$md
		);

		// Ordered lists.
		$md = preg_replace_callback(
			'/<ol[^>]*>(.*?)<\/ol>/si',
			function ( $matches ) {
				$i = 0;
				return "\n" . preg_replace_callback(
					'/<li[^>]*>(.*?)<\/li>/si',
					function ( $m ) use ( &$i ) {
						++$i;
						return $i . '. ' . $m[1] . "\n";
					},
					$matches[1]
				) . "\n";
			},
			$md
		);

		// Images.
		$md = preg_replace(
			'/<img[^>]*alt=["\']([^"\']*)["\'][^>]*src=["\']([^"\']*)["\'][^>]*\/?>/si',
			'![$1]($2)',
			$md
		);
		$md = preg_replace(
			'/<img[^>]*src=["\']([^"\']*)["\'][^>]*alt=["\']([^"\']*)["\'][^>]*\/?>/si',
			'![$2]($1)',
			$md
		);
		$md = preg_replace(
			'/<img[^>]*src=["\']([^"\']*)["\'][^>]*\/?>/si',
			'![]($1)',
			$md
		);

		// Links.
		$md = preg_replace(
			'/<a[^>]*href=["\']([^"\']*)["\'][^>]*>(.*?)<\/a>/si',
			'[$2]($1)',
			$md
		);

		// Bold.
		$md = preg_replace( '/<(strong|b)[^>]*>(.*?)<\/\1>/si', '**$2**', $md );

		// Italic.
		$md = preg_replace( '/<(em|i)[^>]*>(.*?)<\/\1>/si', '*$2*', $md );

		// Paragraphs.
		$md = preg_replace( '/<p[^>]*>(.*?)<\/p>/si', "\n\n$1\n\n", $md );

		// Line breaks.
		$md = preg_replace( '/<br\s*\/?>/i', "  \n", $md );

		// Horizontal rules.
		$md = preg_replace( '/<hr\s*\/?>/i', "\n\n---\n\n", $md );

		// Strip remaining HTML tags.
		$md = strip_tags( $md );

		// Decode HTML entities.
		$md = html_entity_decode( $md, ENT_QUOTES, 'UTF-8' );

		// Clean up excessive whitespace.
		$md = preg_replace( "/\n{3,}/", "\n\n", $md );
		$md = trim( $md );

		return $md;
	}

	/**
	 * Convert an HTML table to markdown table.
	 *
	 * @param array $matches Regex matches.
	 * @return string
	 */
	private function convert_table( $matches ) {
		$table_html = $matches[1];
		$rows       = array();

		// Extract rows.
		preg_match_all( '/<tr[^>]*>(.*?)<\/tr>/si', $table_html, $row_matches );

		if ( empty( $row_matches[1] ) ) {
			return strip_tags( $matches[0] );
		}

		foreach ( $row_matches[1] as $row_html ) {
			$cells = array();
			preg_match_all( '/<(?:td|th)[^>]*>(.*?)<\/(?:td|th)>/si', $row_html, $cell_matches );
			foreach ( $cell_matches[1] as $cell ) {
				$cells[] = trim( strip_tags( $cell ) );
			}
			$rows[] = $cells;
		}

		if ( empty( $rows ) ) {
			return '';
		}

		$output = "\n\n";

		// Header row.
		$output .= '| ' . implode( ' | ', $rows[0] ) . " |\n";
		$header_count = count( $rows[0] );
		$output      .= '| ' . implode( ' | ', array_fill( 0, $header_count, '---' ) ) . " |\n";

		// Data rows.
		$row_count = count( $rows );
		for ( $i = 1; $i < $row_count; $i++ ) {
			// Pad row to match header column count.
			$col_count = count( $rows[ $i ] );
			while ( $col_count < $header_count ) {
				$rows[ $i ][] = '';
				++$col_count;
			}
			$output .= '| ' . implode( ' | ', $rows[ $i ] ) . " |\n";
		}

		$output .= "\n";
		return $output;
	}
}
