<?php
/**
 * Automated internal linking engine.
 *
 * @package WP_Programmatic_SEO
 */

declare(strict_types=1);

namespace WP_Programmatic_SEO\SEO;

use WP_Programmatic_SEO\Template\Template_Engine;

/**
 * Class Internal_Linker
 */
class Internal_Linker {

	/**
	 * Generate internal links for a post based on shared attributes.
	 *
	 * @param int                  $post_id    Source post ID.
	 * @param array<string, mixed> $field_data Row field data.
	 * @param int                  $template_id Template ID.
	 * @param int                  $max_links  Max links to create.
	 */
	public function link_related( int $post_id, array $field_data, int $template_id, int $max_links = 5 ): void {
		global $wpdb;

		$table = $wpdb->prefix . 'pseo_rows';
		$city  = $field_data['city'] ?? '';
		$service = $field_data['service'] ?? '';

		if ( ! $city && ! $service ) {
			return;
		}

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$candidates = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT post_id, field_data FROM {$table}
				WHERE template_id = %d AND post_id != %d AND seo_status = 'approved'
				LIMIT 50",
				$template_id,
				$post_id
			),
			ARRAY_A
		);

		$scored = array();
		foreach ( $candidates ?: array() as $candidate ) {
			$candidate_data = json_decode( $candidate['field_data'], true ) ?: array();
			$score = 0;
			if ( $city && ( $candidate_data['city'] ?? '' ) === $city ) {
				$score += 2;
			}
			if ( $service && ( $candidate_data['service'] ?? '' ) === $service ) {
				$score += 1;
			}
			if ( $score > 0 ) {
				$scored[] = array( 'post_id' => (int) $candidate['post_id'], 'score' => $score );
			}
		}

		usort( $scored, fn( $a, $b ) => $b['score'] <=> $a['score'] );
		$scored = array_slice( $scored, 0, $max_links );

		$links_table = $wpdb->prefix . 'pseo_internal_links';
		$engine      = new Template_Engine();

		foreach ( $scored as $target ) {
			$anchor = $engine->render(
				'{{service}} in {{city}}',
				$field_data
			);

			$wpdb->replace(
				$links_table,
				array(
					'source_post_id' => $post_id,
					'target_post_id' => $target['post_id'],
					'anchor_text'    => $anchor,
					'link_type'      => 'related',
				),
				array( '%d', '%d', '%s', '%s' )
			);
		}
	}

	/**
	 * Find orphan pages with zero inbound internal links.
	 *
	 * @param int $template_id Template ID.
	 * @return array<int, int> Post IDs.
	 */
	public function find_orphans( int $template_id ): array {
		global $wpdb;

		$rows_table  = $wpdb->prefix . 'pseo_rows';
		$links_table = $wpdb->prefix . 'pseo_internal_links';

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$orphans = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT r.post_id FROM {$rows_table} r
				LEFT JOIN {$links_table} l ON r.post_id = l.target_post_id
				WHERE r.template_id = %d AND r.seo_status = 'approved' AND l.id IS NULL",
				$template_id
			)
		);

		return array_map( 'intval', $orphans ?: array() );
	}
}
