<?php
/**
 * Generic REST API data source connector.
 *
 * @package WP_Programmatic_SEO
 */

declare(strict_types=1);

namespace WP_Programmatic_SEO\Connectors;

/**
 * Class REST_API_Connector
 */
class REST_API_Connector implements Connector_Interface {

	private const RATE_LIMIT_KEY = 'wp_pseo_api_rate_';
	private const MAX_REQUESTS   = 60;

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
		if ( ! $this->check_rate_limit() ) {
			return array();
		}

		$url = add_query_arg(
			array(
				'offset' => $offset,
				'limit'  => $limit,
			),
			$this->config['endpoint'] ?? ''
		);

		$args = array(
			'timeout' => 30,
			'headers' => $this->build_headers(),
		);

		$response = wp_remote_get( esc_url_raw( $url ), $args );
		$this->increment_rate_limit();

		if ( is_wp_error( $response ) ) {
			return array();
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );
		$rows = $body['data'] ?? $body['results'] ?? $body;

		return is_array( $rows ) ? array_map( array( $this, 'sanitize_row' ), $rows ) : array();
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_total_count(): int {
		return (int) ( $this->config['total_count'] ?? 0 );
	}

	/**
	 * {@inheritDoc}
	 */
	public function detect_pii_columns(): array {
		return array();
	}

	/**
	 * @return array<string, string>
	 */
	private function build_headers(): array {
		$headers = array( 'Accept' => 'application/json' );
		if ( ! empty( $this->config['auth_header'] ) ) {
			$headers['Authorization'] = sanitize_text_field( $this->config['auth_header'] );
		}
		return $headers;
	}

	/**
	 * @param array<string, mixed> $row Row data.
	 * @return array<string, mixed>
	 */
	private function sanitize_row( array $row ): array {
		$sanitized = array();
		foreach ( $row as $key => $value ) {
			$sanitized[ strtolower( (string) $key ) ] = is_string( $value )
				? sanitize_text_field( $value )
				: $value;
		}
		return $sanitized;
	}

	/**
	 * Simple transient-based rate limiter.
	 */
	private function check_rate_limit(): bool {
		$key   = self::RATE_LIMIT_KEY . md5( $this->config['endpoint'] ?? '' );
		$count = (int) get_transient( $key );
		return $count < self::MAX_REQUESTS;
	}

	/**
	 * Increment rate limit counter.
	 */
	private function increment_rate_limit(): void {
		$key   = self::RATE_LIMIT_KEY . md5( $this->config['endpoint'] ?? '' );
		$count = (int) get_transient( $key );
		set_transient( $key, $count + 1, MINUTE_IN_SECONDS );
	}
}
