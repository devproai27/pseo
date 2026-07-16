<?php
/**
 * Audit log for bulk actions.
 *
 * @package WP_Programmatic_SEO
 */

declare(strict_types=1);

namespace WP_Programmatic_SEO\Queue;

/**
 * Class Audit_Log
 */
class Audit_Log {

	/**
	 * Record an audit event.
	 *
	 * @param string               $action      Action name.
	 * @param string               $entity_type Entity type.
	 * @param int                  $entity_id   Entity ID.
	 * @param array<string, mixed> $payload     Additional data.
	 */
	public static function record( string $action, string $entity_type, int $entity_id, array $payload = array() ): void {
		global $wpdb;

		$table = $wpdb->prefix . 'pseo_audit_log';

		$wpdb->insert(
			$table,
			array(
				'action'      => sanitize_key( $action ),
				'entity_type' => sanitize_key( $entity_type ),
				'entity_id'   => $entity_id,
				'user_id'     => get_current_user_id(),
				'payload'     => wp_json_encode( $payload ),
			),
			array( '%s', '%s', '%d', '%d', '%s' )
		);
	}
}
