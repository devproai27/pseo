<?php
/**
 * Chunked XML sitemap generator for pSEO pages.
 *
 * @package WP_Programmatic_SEO
 */

declare(strict_types=1);

namespace WP_Programmatic_SEO\SEO;

/**
 * Class Sitemap_Generator
 */
class Sitemap_Generator {

	public const URLS_PER_SITEMAP = 50000;

	/**
	 * Register rewrite rules and hooks.
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'add_rewrite_rules' ) );
		add_filter( 'query_vars', array( $this, 'add_query_vars' ) );
		add_action( 'template_redirect', array( $this, 'render_sitemap' ) );
	}

	/**
	 * Add sitemap rewrite rules.
	 */
	public function add_rewrite_rules(): void {
		add_rewrite_rule( 'pseo-sitemap\.xml$', 'index.php?pseo_sitemap=index', 'top' );
		add_rewrite_rule( 'pseo-sitemap-([0-9]+)\.xml$', 'index.php?pseo_sitemap=$matches[1]', 'top' );
	}

	/**
	 * @param array<int, string> $vars Query vars.
	 * @return array<int, string>
	 */
	public function add_query_vars( array $vars ): array {
		$vars[] = 'pseo_sitemap';
		return $vars;
	}

	/**
	 * Render sitemap XML.
	 */
	public function render_sitemap(): void {
		$sitemap = get_query_var( 'pseo_sitemap' );
		if ( ! $sitemap ) {
			return;
		}

		header( 'Content-Type: application/xml; charset=UTF-8' );

		if ( 'index' === $sitemap ) {
			echo $this->render_index();
		} else {
			echo $this->render_chunk( (int) $sitemap );
		}
		exit;
	}

	/**
	 * Render sitemap index.
	 */
	private function render_index(): string {
		global $wpdb;

		$table = $wpdb->prefix . 'pseo_rows';
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$total  = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table} WHERE seo_status = 'approved'" );
		$chunks = (int) ceil( $total / self::URLS_PER_SITEMAP );

		$xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
		$xml .= '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

		for ( $i = 1; $i <= max( 1, $chunks ); $i++ ) {
			$xml .= sprintf(
				"  <sitemap><loc>%s</loc></sitemap>\n",
				esc_url( home_url( "/pseo-sitemap-{$i}.xml" ) )
			);
		}

		$xml .= '</sitemapindex>';
		return $xml;
	}

	/**
	 * Render a sitemap chunk.
	 *
	 * @param int $chunk Chunk number (1-based).
	 */
	private function render_chunk( int $chunk ): string {
		global $wpdb;

		$offset = ( $chunk - 1 ) * self::URLS_PER_SITEMAP;
		$table  = $wpdb->prefix . 'pseo_rows';

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT r.canonical_url, r.lastmod, r.post_id
				FROM {$table} r
				WHERE r.seo_status = 'approved' AND r.post_id IS NOT NULL
				ORDER BY r.id ASC
				LIMIT %d OFFSET %d",
				self::URLS_PER_SITEMAP,
				$offset
			),
			ARRAY_A
		);

		$xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
		$xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

		foreach ( $rows ?: array() as $row ) {
			$url     = $row['canonical_url'] ?: get_permalink( (int) $row['post_id'] );
			$lastmod = $row['lastmod'] ? gmdate( 'c', strtotime( $row['lastmod'] ) ) : gmdate( 'c' );

			$xml .= "  <url>\n";
			$xml .= '    <loc>' . esc_url( $url ) . "</loc>\n";
			$xml .= '    <lastmod>' . esc_html( $lastmod ) . "</lastmod>\n";
			$xml .= "  </url>\n";
		}

		$xml .= '</urlset>';
		return $xml;
	}
}
