<?php
/**
 * Uninstall cleanup.
 *
 * @package WP_Programmatic_SEO
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;

$tables = array(
	$wpdb->prefix . 'pseo_rows',
	$wpdb->prefix . 'pseo_templates',
	$wpdb->prefix . 'pseo_data_sources',
	$wpdb->prefix . 'pseo_generation_jobs',
	$wpdb->prefix . 'pseo_audit_log',
	$wpdb->prefix . 'pseo_internal_links',
);

foreach ( $tables as $table ) {
	// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$wpdb->query( "DROP TABLE IF EXISTS {$table}" );
}

$options = array(
	'wp_pseo_db_version',
	'wp_pseo_settings',
	'wp_pseo_google_sheets_token',
);

foreach ( $options as $option ) {
	delete_option( $option );
}
