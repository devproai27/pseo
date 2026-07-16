<?php
/**
 * Meta title/description management with SEO plugin deferral.
 *
 * @package WP_Programmatic_SEO
 */

declare(strict_types=1);

namespace WP_Programmatic_SEO\SEO;

use WP_Programmatic_SEO\Database\Row_Repository;
use WP_Programmatic_SEO\Template\Template_Engine;

/**
 * Class Meta_Manager
 */
class Meta_Manager {

	public const TITLE_MAX_PIXELS = 580;
	public const DESC_MAX_PIXELS  = 920;

	/**
	 * Register hooks.
	 */
	public function register(): void {
		if ( SEO_Plugin_Integration::should_defer() ) {
			return;
		}

		add_filter( 'pre_get_document_title', array( $this, 'filter_title' ), 20 );
		add_action( 'wp_head', array( $this, 'output_meta_description' ), 1 );
		add_action( 'wp_head', array( $this, 'output_robots' ), 1 );
		add_action( 'wp_head', array( $this, 'output_canonical' ), 1 );
		add_action( 'wp_head', array( $this, 'output_og_tags' ), 5 );
	}

	/**
	 * Filter document title for pSEO pages.
	 *
	 * @param string $title Current title.
	 */
	public function filter_title( string $title ): string {
		$meta = $this->get_page_meta();
		return $meta['title'] ?? $title;
	}

	/**
	 * Output meta description.
	 */
	public function output_meta_description(): void {
		$meta = $this->get_page_meta();
		if ( empty( $meta['description'] ) ) {
			return;
		}
		printf(
			'<meta name="description" content="%s" />' . "\n",
			esc_attr( $meta['description'] )
		);
	}

	/**
	 * Output robots meta tag.
	 */
	public function output_robots(): void {
		if ( ! is_singular( 'pseo_page' ) ) {
			return;
		}

		$repo = new Row_Repository();
		$row  = $repo->find_by_post_id( get_the_ID() );

		if ( $row && ! empty( $row['robots'] ) ) {
			printf( '<meta name="robots" content="%s" />' . "\n", esc_attr( $row['robots'] ) );
		}
	}

	/**
	 * Output canonical URL.
	 */
	public function output_canonical(): void {
		if ( ! is_singular( 'pseo_page' ) ) {
			return;
		}

		$repo = new Row_Repository();
		$row  = $repo->find_by_post_id( get_the_ID() );

		$canonical = $row['canonical_url'] ?? get_permalink();
		if ( $canonical ) {
			printf( '<link rel="canonical" href="%s" />' . "\n", esc_url( $canonical ) );
		}
	}

	/**
	 * Output Open Graph tags.
	 */
	public function output_og_tags(): void {
		if ( ! is_singular( 'pseo_page' ) ) {
			return;
		}

		$meta = $this->get_page_meta();
		if ( empty( $meta['title'] ) ) {
			return;
		}

		printf( '<meta property="og:title" content="%s" />' . "\n", esc_attr( $meta['title'] ) );
		if ( ! empty( $meta['description'] ) ) {
			printf( '<meta property="og:description" content="%s" />' . "\n", esc_attr( $meta['description'] ) );
		}
		printf( '<meta property="og:url" content="%s" />' . "\n", esc_url( get_permalink() ) );
		printf( '<meta property="og:type" content="article" />' . "\n" );
		printf( '<meta name="twitter:card" content="summary_large_image" />' . "\n" );
	}

	/**
	 * Estimate pixel width of a string (approx 6px per char for SERP).
	 *
	 * @param string $text Text.
	 */
	public function estimate_pixel_width( string $text ): int {
		return (int) ( strlen( $text ) * 6 );
	}

	/**
	 * Truncate text to approximate pixel limit.
	 *
	 * @param string $text   Text.
	 * @param int    $max_px Max pixels.
	 */
	public function truncate_to_pixels( string $text, int $max_px ): string {
		$max_chars = (int) floor( $max_px / 6 );
		if ( strlen( $text ) <= $max_chars ) {
			return $text;
		}
		return substr( $text, 0, $max_chars - 3 ) . '...';
	}

	/**
	 * @return array{title?: string, description?: string}
	 */
	private function get_page_meta(): array {
		if ( ! is_singular( 'pseo_page' ) ) {
			return array();
		}

		$repo = new Row_Repository();
		$row  = $repo->find_by_post_id( get_the_ID() );

		if ( ! $row || empty( $row['field_data'] ) ) {
			return array();
		}

		$field_data = is_array( $row['field_data'] )
			? $row['field_data']
			: json_decode( $row['field_data'], true );

		global $wpdb;
		$template = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT title_template, meta_description_template FROM {$wpdb->prefix}pseo_templates WHERE id = %d",
				$row['template_id']
			),
			ARRAY_A
		);

		if ( ! $template ) {
			return array();
		}

		$engine = new Template_Engine();
		$title  = $engine->render( $template['title_template'], $field_data );
		$desc   = $engine->render( $template['meta_description_template'], $field_data );

		return array(
			'title'       => $this->truncate_to_pixels( $title, self::TITLE_MAX_PIXELS ),
			'description' => $this->truncate_to_pixels( $desc, self::DESC_MAX_PIXELS ),
		);
	}
}
