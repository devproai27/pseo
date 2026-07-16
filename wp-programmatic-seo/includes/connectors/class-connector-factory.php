<?php
/**
 * Connector factory.
 *
 * @package WP_Programmatic_SEO
 */

declare(strict_types=1);

namespace WP_Programmatic_SEO\Connectors;

/**
 * Class Connector_Factory
 */
class Connector_Factory {

	/**
	 * Create a connector for a data source record.
	 *
	 * @param array<string, mixed> $data_source Data source record.
	 */
	public static function create( array $data_source ): ?Connector_Interface {
		$type = $data_source['type'] ?? '';

		return match ( $type ) {
			'csv'           => new CSV_Connector( $data_source ),
			'google_sheets' => new Google_Sheets_Connector( $data_source ),
			'rest_api'      => new REST_API_Connector( $data_source ),
			'wp_table'      => new WP_Table_Connector( $data_source ),
			default         => null,
		};
	}
}
