<?php
/**
 * Database schema definitions and migrations.
 *
 * @package WP_Programmatic_SEO
 */

declare(strict_types=1);

namespace WP_Programmatic_SEO\Database;

/**
 * Class Schema
 */
class Schema {

	/**
	 * Create or upgrade all plugin tables.
	 */
	public static function create_tables(): void {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset = $wpdb->get_charset_collate();

		$rows_table = $wpdb->prefix . 'pseo_rows';
		$sql_rows   = "CREATE TABLE {$rows_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			post_id bigint(20) unsigned DEFAULT NULL,
			template_id bigint(20) unsigned NOT NULL,
			data_source_id bigint(20) unsigned NOT NULL,
			row_hash varchar(64) NOT NULL,
			slug varchar(200) NOT NULL DEFAULT '',
			field_data longtext NOT NULL,
			word_count int(11) unsigned NOT NULL DEFAULT 0,
			uniqueness_score decimal(5,4) NOT NULL DEFAULT 0.0000,
			seo_status varchar(20) NOT NULL DEFAULT 'pending',
			robots varchar(50) NOT NULL DEFAULT '',
			canonical_url varchar(500) NOT NULL DEFAULT '',
			lastmod datetime DEFAULT NULL,
			created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			UNIQUE KEY row_hash (row_hash),
			KEY post_id (post_id),
			KEY template_id (template_id),
			KEY data_source_id (data_source_id),
			KEY seo_status (seo_status),
			KEY slug (slug(191)),
			KEY template_status (template_id, seo_status)
		) {$charset};";

		$templates_table = $wpdb->prefix . 'pseo_templates';
		$sql_templates   = "CREATE TABLE {$templates_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			name varchar(200) NOT NULL,
			slug varchar(200) NOT NULL,
			version int(11) unsigned NOT NULL DEFAULT 1,
			template_type varchar(50) NOT NULL DEFAULT 'article',
			title_template text NOT NULL,
			meta_description_template text NOT NULL,
			body_template longtext NOT NULL,
			slug_template varchar(500) NOT NULL DEFAULT '',
			schema_type varchar(50) NOT NULL DEFAULT 'Article',
			schema_mapping longtext NOT NULL,
			robots_default varchar(50) NOT NULL DEFAULT 'index,follow',
			min_word_count int(11) unsigned NOT NULL DEFAULT 300,
			min_unique_blocks int(11) unsigned NOT NULL DEFAULT 3,
			hub_parent_id bigint(20) unsigned DEFAULT NULL,
			settings longtext NOT NULL,
			status varchar(20) NOT NULL DEFAULT 'draft',
			created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			UNIQUE KEY slug (slug),
			KEY status (status),
			KEY template_type (template_type)
		) {$charset};";

		$sources_table = $wpdb->prefix . 'pseo_data_sources';
		$sql_sources   = "CREATE TABLE {$sources_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			name varchar(200) NOT NULL,
			type varchar(50) NOT NULL,
			config longtext NOT NULL,
			column_map longtext NOT NULL,
			pii_columns longtext NOT NULL,
			row_count int(11) unsigned NOT NULL DEFAULT 0,
			last_synced datetime DEFAULT NULL,
			status varchar(20) NOT NULL DEFAULT 'active',
			created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			KEY type (type),
			KEY status (status)
		) {$charset};";

		$jobs_table = $wpdb->prefix . 'pseo_generation_jobs';
		$sql_jobs   = "CREATE TABLE {$jobs_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			template_id bigint(20) unsigned NOT NULL,
			data_source_id bigint(20) unsigned NOT NULL,
			status varchar(20) NOT NULL DEFAULT 'queued',
			total_rows int(11) unsigned NOT NULL DEFAULT 0,
			processed_rows int(11) unsigned NOT NULL DEFAULT 0,
			failed_rows int(11) unsigned NOT NULL DEFAULT 0,
			options longtext NOT NULL,
			error_log longtext NOT NULL,
			started_at datetime DEFAULT NULL,
			completed_at datetime DEFAULT NULL,
			created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			KEY status (status),
			KEY template_id (template_id)
		) {$charset};";

		$audit_table = $wpdb->prefix . 'pseo_audit_log';
		$sql_audit   = "CREATE TABLE {$audit_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			action varchar(50) NOT NULL,
			entity_type varchar(50) NOT NULL,
			entity_id bigint(20) unsigned NOT NULL DEFAULT 0,
			user_id bigint(20) unsigned NOT NULL DEFAULT 0,
			payload longtext NOT NULL,
			created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			KEY action (action),
			KEY entity (entity_type, entity_id),
			KEY created_at (created_at)
		) {$charset};";

		$links_table = $wpdb->prefix . 'pseo_internal_links';
		$sql_links   = "CREATE TABLE {$links_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			source_post_id bigint(20) unsigned NOT NULL,
			target_post_id bigint(20) unsigned NOT NULL,
			anchor_text varchar(500) NOT NULL DEFAULT '',
			link_type varchar(50) NOT NULL DEFAULT 'related',
			created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			UNIQUE KEY source_target (source_post_id, target_post_id),
			KEY target_post_id (target_post_id),
			KEY link_type (link_type)
		) {$charset};";

		dbDelta( $sql_rows );
		dbDelta( $sql_templates );
		dbDelta( $sql_sources );
		dbDelta( $sql_jobs );
		dbDelta( $sql_audit );
		dbDelta( $sql_links );
	}

	/**
	 * Return DDL statements for documentation purposes.
	 *
	 * @return array<string, string>
	 */
	public static function get_ddl_statements(): array {
		global $wpdb;

		return array(
			'pseo_rows'           => self::strip_wp_prefix( 'pseo_rows' ),
			'pseo_templates'      => self::strip_wp_prefix( 'pseo_templates' ),
			'pseo_data_sources'   => self::strip_wp_prefix( 'pseo_data_sources' ),
			'pseo_generation_jobs' => self::strip_wp_prefix( 'pseo_generation_jobs' ),
			'pseo_audit_log'      => self::strip_wp_prefix( 'pseo_audit_log' ),
			'pseo_internal_links' => self::strip_wp_prefix( 'pseo_internal_links' ),
		);
	}

	/**
	 * @param string $table_suffix Table name without prefix.
	 */
	private static function strip_wp_prefix( string $table_suffix ): string {
		return '{prefix}' . $table_suffix;
	}
}
