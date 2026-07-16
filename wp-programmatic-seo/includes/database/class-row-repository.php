<?php
/**
 * Repository for pSEO row data stored in custom table.
 *
 * @package WP_Programmatic_SEO
 */

declare(strict_types=1);

namespace WP_Programmatic_SEO\Database;

/**
 * Class Row_Repository
 */
class Row_Repository {

	/**
	 * @var string
	 */
	private string $table;

	/**
	 * Constructor.
	 */
	public function __construct() {
		global $wpdb;
		$this->table = $wpdb->prefix . 'pseo_rows';
	}

	/**
	 * Insert or update a row by hash.
	 *
	 * @param array<string, mixed> $data Row data.
	 * @return int Row ID.
	 */
	public function upsert( array $data ): int {
		global $wpdb;

		$existing = $this->find_by_hash( (string) $data['row_hash'] );

		$fields = array(
			'post_id'           => isset( $data['post_id'] ) ? (int) $data['post_id'] : null,
			'template_id'       => (int) $data['template_id'],
			'data_source_id'    => (int) $data['data_source_id'],
			'row_hash'          => sanitize_text_field( (string) $data['row_hash'] ),
			'slug'              => sanitize_title( (string) ( $data['slug'] ?? '' ) ),
			'field_data'        => wp_json_encode( $data['field_data'] ?? array() ),
			'word_count'        => (int) ( $data['word_count'] ?? 0 ),
			'uniqueness_score'  => (float) ( $data['uniqueness_score'] ?? 0 ),
			'seo_status'        => sanitize_key( (string) ( $data['seo_status'] ?? 'pending' ) ),
			'robots'            => sanitize_text_field( (string) ( $data['robots'] ?? '' ) ),
			'canonical_url'     => esc_url_raw( (string) ( $data['canonical_url'] ?? '' ) ),
			'lastmod'           => $data['lastmod'] ?? current_time( 'mysql' ),
		);

		$formats = array( '%d', '%d', '%d', '%s', '%s', '%s', '%d', '%f', '%s', '%s', '%s', '%s' );

		if ( $existing ) {
			$wpdb->update( $this->table, $fields, array( 'id' => $existing['id'] ), $formats, array( '%d' ) );
			return (int) $existing['id'];
		}

		$wpdb->insert( $this->table, $fields, $formats );
		return (int) $wpdb->insert_id;
	}

	/**
	 * Find row by content hash.
	 *
	 * @param string $hash Row hash.
	 * @return array<string, mixed>|null
	 */
	public function find_by_hash( string $hash ): ?array {
		global $wpdb;

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$row = $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$this->table} WHERE row_hash = %s LIMIT 1", $hash ),
			ARRAY_A
		);

		return $row ?: null;
	}

	/**
	 * Find row by post ID.
	 *
	 * @param int $post_id WordPress post ID.
	 * @return array<string, mixed>|null
	 */
	public function find_by_post_id( int $post_id ): ?array {
		global $wpdb;

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$row = $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$this->table} WHERE post_id = %d LIMIT 1", $post_id ),
			ARRAY_A
		);

		if ( $row && ! empty( $row['field_data'] ) ) {
			$row['field_data'] = json_decode( $row['field_data'], true );
		}

		return $row ?: null;
	}

	/**
	 * Get rows for a template with pagination.
	 *
	 * @param int $template_id Template ID.
	 * @param int $limit       Limit.
	 * @param int $offset      Offset.
	 * @return array<int, array<string, mixed>>
	 */
	public function get_by_template( int $template_id, int $limit = 100, int $offset = 0 ): array {
		global $wpdb;

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$this->table} WHERE template_id = %d ORDER BY id ASC LIMIT %d OFFSET %d",
				$template_id,
				$limit,
				$offset
			),
			ARRAY_A
		);

		return $rows ?: array();
	}

	/**
	 * Count rows by SEO status for a template.
	 *
	 * @param int $template_id Template ID.
	 * @return array<string, int>
	 */
	public function count_by_status( int $template_id ): array {
		global $wpdb;

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$results = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT seo_status, COUNT(*) as cnt FROM {$this->table} WHERE template_id = %d GROUP BY seo_status",
				$template_id
			),
			ARRAY_A
		);

		$counts = array();
		foreach ( $results as $row ) {
			$counts[ $row['seo_status'] ] = (int) $row['cnt'];
		}
		return $counts;
	}
}
