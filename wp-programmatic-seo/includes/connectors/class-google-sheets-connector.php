<?php
/**
 * Google Sheets API connector.
 *
 * @package WP_Programmatic_SEO
 */

declare(strict_types=1);

namespace WP_Programmatic_SEO\Connectors;

/**
 * Class Google_Sheets_Connector
 */
class Google_Sheets_Connector implements Connector_Interface {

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
		$all = $this->fetch_all();
		return array_slice( $all, $offset, $limit );
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_total_count(): int {
		return count( $this->fetch_all() );
	}

	/**
	 * {@inheritDoc}
	 */
	public function detect_pii_columns(): array {
		$rows = $this->fetch_all();
		if ( empty( $rows ) ) {
			return array();
		}

		$headers = array_keys( $rows[0] );
		$pii     = array();
		foreach ( $headers as $header ) {
			if ( preg_match( '/(email|phone|ssn|address|name)/i', $header ) ) {
				$pii[] = $header;
			}
		}
		return $pii;
	}

	/**
	 * Fetch rows from Google Sheets API.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function fetch_all(): array {
		$spreadsheet_id = $this->config['spreadsheet_id'] ?? '';
		$range          = $this->config['range'] ?? 'Sheet1';
		$api_key        = get_option( 'wp_pseo_google_sheets_token', '' );

		if ( ! $spreadsheet_id || ! $api_key ) {
			return array();
		}

		$url = sprintf(
			'https://sheets.googleapis.com/v4/spreadsheets/%s/values/%s?key=%s',
			rawurlencode( $spreadsheet_id ),
			rawurlencode( $range ),
			rawurlencode( $api_key )
		);

		$response = wp_remote_get( $url, array( 'timeout' => 30 ) );
		if ( is_wp_error( $response ) ) {
			return array();
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );
		$values = $body['values'] ?? array();

		if ( count( $values ) < 2 ) {
			return array();
		}

		$headers = array_map( 'strtolower', array_map( 'trim', $values[0] ) );
		$rows    = array();

		for ( $i = 1; $i < count( $values ); $i++ ) {
			$row = $values[ $i ];
			if ( count( $row ) < count( $headers ) ) {
				$row = array_pad( $row, count( $headers ), '' );
			}
			$rows[] = array_combine( $headers, array_slice( $row, 0, count( $headers ) ) );
		}

		return $rows;
	}
}
