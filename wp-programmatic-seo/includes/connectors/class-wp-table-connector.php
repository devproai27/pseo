<?php
/**
 * WordPress custom table data source connector.
 *
 * @package WP_Programmatic_SEO
 */

declare(strict_types=1);

namespace WP_Programmatic_SEO\Connectors;

/**
 * Class WP_Table_Connector
 */
class WP_Table_Connector implements Connector_Interface {

	/**
	 * @var array<string, mixed>
	 */
	private array $config;

	/**
	 * @param array<string, mixed> $data_source Data source record.
	 */
	public function __construct( array $data_source ) {
		$this->config = is_array( $data_source['config'] ?? null )
			? $data_source['config']
			: json_decode( $data_source['config'] ?? '{}', true );
	}

	/**
	 * {@inheritDoc}
	 */
	public function fetch_batch( int $offset, int $limit ): array {
		global $wpdb;

		$table = $this->config['table_name'] ?? '';
		if ( ! $this->is_allowed_table( $table ) ) {
			return array();
		}

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$rows = $wpdb->get_results(
			$wpdb->prepare( "SELECT * FROM {$table} LIMIT %d OFFSET %d", $limit, $offset ),
			ARRAY_A
		);

		return array_map( function ( array $row ): array {
			$normalized = array();
			foreach ( $row as $key => $value ) {
				$normalized[ strtolower( (string) $key ) ] = $value;
			}
			return $normalized;
		}, $rows ?: array() );
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_total_count(): int {
		global $wpdb;

		$table = $this->config['table_name'] ?? '';
		if ( ! $this->is_allowed_table( $table ) ) {
			return 0;
		}

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" );
	}

	/**
	 * {@inheritDoc}
	 */
	public function detect_pii_columns(): array {
		return array();
	}

	/**
	 * Only allow tables prefixed with wp_ or pseo_.
	 *
	 * @param string $table Table name.
	 */
	private function is_allowed_table( string $table ): bool {
		global $wpdb;
		$allowed_prefixes = array( $wpdb->prefix, 'pseo_' );
		foreach ( $allowed_prefixes as $prefix ) {
			if ( str_starts_with( $table, $prefix ) ) {
				return true;
			}
		}
		return false;
	}
}
