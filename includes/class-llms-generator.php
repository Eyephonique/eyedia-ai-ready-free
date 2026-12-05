<?php
/**
 * Generates llms.txt and llms-full.txt content.
 *
 * @package Eyedia\AiReady
 */

namespace Eyedia\AiReady;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Generates llms.txt and llms-full.txt content.
 */
class Llms_Generator {

	/**
	 * Max entries per post type.
	 */
	const MAX_ENTRIES = 500;

	/**
	 * Max size for llms-full.txt in bytes (10 MB).
	 */
	const MAX_FULL_SIZE = 10485760;

	/**
	 * Generate llms.txt content.
	 *
	 * @return string
	 */
	public function generate() {
		$cached = get_transient( 'eyedia_ai_ready_llms' );
		if ( false !== $cached ) {
			return $cached;
		}

		$output  = $this->build_header();
		$output .= $this->build_entries( false );

		set_transient( 'eyedia_ai_ready_llms', $output, DAY_IN_SECONDS );
		return $output;
	}

	/**
	 * Generate llms-full.txt content (includes full markdown body).
	 *
	 * @return string
	 */
	public function generate_full() {
		$cached = get_transient( 'eyedia_ai_ready_llms_full' );
		if ( false !== $cached ) {
			return $cached;
		}

		$output  = $this->build_header();
		$output .= $this->build_entries( true );

		// Enforce size limit.
		if ( strlen( $output ) > self::MAX_FULL_SIZE ) {
			$output = substr( $output, 0, self::MAX_FULL_SIZE );
		}

		set_transient( 'eyedia_ai_ready_llms_full', $output, DAY_IN_SECONDS );
		return $output;
	}

	/**
	 * Build the llms.txt header section.
	 *
	 * @return string
	 */
	private function build_header() {
		$name        = get_bloginfo( 'name' );
		$description = get_bloginfo( 'description' );

		$header = '# ' . $name . "\n";
		if ( ! empty( $description ) ) {
			$header .= '> ' . $description . "\n";
		}
		$header .= "\n";

		return $header;
	}

	/**
	 * Build entries for all configured post types.
	 *
	 * @param bool $include_body Whether to include full markdown content.
	 * @return string
	 */
	private function build_entries( $include_body ) {
		$post_types = Plugin::get_option( 'post_types', array( 'post', 'page' ) );
		$output     = '';
		$converter  = new Markdown_Converter();

		foreach ( $post_types as $post_type ) {
			$type_obj = get_post_type_object( $post_type );
			if ( ! $type_obj ) {
				continue;
			}

			$label   = $type_obj->labels->name;
			$output .= '## ' . $label . "\n\n";

			$posts = get_posts(
				array(
					'post_type'      => $post_type,
					'post_status'    => 'publish',
					'posts_per_page' => self::MAX_ENTRIES,
					'orderby'        => 'date',
					'order'          => 'DESC',
				)
			);

			foreach ( $posts as $post ) {
				$title       = $post->post_title;
				$url         = get_permalink( $post );
				$description = $this->get_description( $post );

				$line = '- [' . $title . '](' . $url . ')';
				if ( ! empty( $description ) ) {
					$line .= ': ' . $description;
				}
				$output .= $line . "\n";

				if ( $include_body ) {
					$markdown = $converter->convert_post( $post );
					$output  .= "\n" . $markdown . "\n\n---\n\n";
				}
			}

			$output .= "\n";
		}

		// Allow Pro modules to add sections (e.g. WooCommerce products).
		$extra_sections = apply_filters( 'eyedia_ai_ready_llms_sections', array() );
		foreach ( $extra_sections as $section ) {
			if ( ! empty( $section['heading'] ) && ! empty( $section['content'] ) ) {
				$output .= $section['heading'] . "\n\n" . $section['content'] . "\n\n";
			}
		}

		return $output;
	}

	/**
	 * Get a short description for a post.
	 * Prioritizes SEO meta description, then excerpt, then auto-generated.
	 *
	 * @param \WP_Post $post The post object.
	 * @return string
	 */
	private function get_description( $post ) {
		// Try Yoast SEO.
		$meta = get_post_meta( $post->ID, '_yoast_wpseo_metadesc', true );
		if ( ! empty( $meta ) ) {
			return $this->truncate( $meta );
		}

		// Try Rank Math.
		$meta = get_post_meta( $post->ID, 'rank_math_description', true );
		if ( ! empty( $meta ) ) {
			return $this->truncate( $meta );
		}

		// Try SEOPress.
		$meta = get_post_meta( $post->ID, '_seopress_titles_desc', true );
		if ( ! empty( $meta ) ) {
			return $this->truncate( $meta );
		}

		// Try AIOSEO.
		$meta = get_post_meta( $post->ID, '_aioseo_description', true );
		if ( ! empty( $meta ) ) {
			return $this->truncate( $meta );
		}

		// Excerpt.
		if ( ! empty( $post->post_excerpt ) ) {
			return $this->truncate( $post->post_excerpt );
		}

		// Auto-generate from content.
		$content = wp_strip_all_tags( $post->post_content );
		return $this->truncate( $content );
	}

	/**
	 * Truncate text to a reasonable length.
	 *
	 * @param string $text Text to truncate.
	 * @param int    $length Max length.
	 * @return string
	 */
	private function truncate( $text, $length = 160 ) {
		$text = trim( preg_replace( '/\s+/', ' ', $text ) );
		if ( mb_strlen( $text ) <= $length ) {
			return $text;
		}
		return mb_substr( $text, 0, $length - 3 ) . '...';
	}
}
