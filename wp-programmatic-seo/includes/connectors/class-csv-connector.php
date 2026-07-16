<?php
/**
 * CSV/XLSX data source connector.
 *
 * @package WP_Programmatic_SEO
 */

declare(strict_types=1);

namespace WP_Programmatic_SEO\Connectors;

/**
 * Class CSV_Connector
 */
class CSV_Connector implements Connector_Interface {

	/**
	 * @var array<string, mixed>
	 */
	private array $config;

	/**
	 * @var array<int, array<string, mixed>>|null
	 */
	private ?array $cached_rows = null;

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
		$rows = $this->load_rows();
		return array_slice( $rows, $offset, $limit );
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_total_count(): int {
		return count( $this->load_rows() );
	}

	/**
	 * {@inheritDoc}
	 */
	public function detect_pii_columns(): array {
		$rows    = $this->load_rows();
		$pii     = array();
		$patterns = array(
			'email' => '/@/',
			'phone' => '/\d{3}[-.\s]?\d{3}[-.\s]?\d{4}/',
			'ssn'   => '/\d{3}-\d{2}-\d{4}/',
		);

		if ( empty( $rows ) ) {
			return $pii;
		}

		$headers = array_keys( $rows[0] );
		foreach ( $headers as $header ) {
			$lower = strtolower( $header );
			if ( preg_match( '/(email|phone|ssn|address|name)/', $lower ) ) {
				$pii[] = $header;
				continue;
			}
			foreach ( array_slice( $rows, 0, 10 ) as $row ) {
				$value = (string) ( $row[ $header ] ?? '' );
				foreach ( $patterns as $type => $pattern ) {
					if ( preg_match( $pattern, $value ) ) {
						$pii[] = $header;
						break 2;
					}
				}
			}
		}

		return array_values( array_unique( $pii ) );
	}

	/**
	 * Load and parse CSV file.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function load_rows(): array {
		if ( null !== $this->cached_rows ) {
			return $this->cached_rows;
		}

		$file_path = $this->config['file_path'] ?? '';
		if ( ! $file_path || ! file_exists( $file_path ) ) {
			$this->cached_rows = array();
			return $this->cached_rows;
		}

		$handle = fopen( $file_path, 'r' );
		if ( ! $handle ) {
			$this->cached_rows = array();
			return $this->cached_rows;
		}

		$delimiter = $this->config['delimiter'] ?? ',';
		$headers   = fgetcsv( $handle, 0, $delimiter );
		$rows      = array();

		if ( $headers ) {
			$headers = array_map( 'strtolower', array_map( 'trim', $headers ) );
			while ( ( $data = fgetcsv( $handle, 0, $delimiter ) ) !== false ) {
				if ( count( $data ) !== count( $headers ) ) {
					continue;
				}
				$rows[] = array_combine( $headers, $data );
			}
		}

		fclose( $handle );
		$this->cached_rows = $rows;
		return $this->cached_rows;
	}
}
