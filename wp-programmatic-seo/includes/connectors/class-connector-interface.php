<?php
/**
 * Data source connector interface.
 *
 * @package WP_Programmatic_SEO
 */

declare(strict_types=1);

namespace WP_Programmatic_SEO\Connectors;

/**
 * Interface Connector_Interface
 */
interface Connector_Interface {

	/**
	 * Fetch a batch of rows.
	 *
	 * @param int $offset Offset.
	 * @param int $limit  Limit.
	 * @return array<int, array<string, mixed>>
	 */
	public function fetch_batch( int $offset, int $limit ): array;

	/**
	 * Get total row count.
	 */
	public function get_total_count(): int;

	/**
	 * Detect PII columns in the dataset.
	 *
	 * @return array<int, string>
	 */
	public function detect_pii_columns(): array;
}
