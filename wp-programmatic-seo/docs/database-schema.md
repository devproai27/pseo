# Database Schema

All tables use the WordPress table prefix (e.g., `wp_`). Below, `{prefix}` represents `wp_` or your configured prefix.

## wp_pseo_rows

Stores structured field data per generated page. Avoids postmeta bloat at scale.

```sql
CREATE TABLE {prefix}pseo_rows (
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
    PRIMARY KEY (id),
    UNIQUE KEY row_hash (row_hash),
    KEY post_id (post_id),
    KEY template_id (template_id),
    KEY data_source_id (data_source_id),
    KEY seo_status (seo_status),
    KEY slug (slug(191)),
    KEY template_status (template_id, seo_status)
);
```

**seo_status values:** `pending`, `approved`, `thin`, `duplicate`, `noindex`

## wp_pseo_templates

Versioned page templates with SEO settings.

```sql
CREATE TABLE {prefix}pseo_templates (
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
    PRIMARY KEY (id),
    UNIQUE KEY slug (slug),
    KEY status (status),
    KEY template_type (template_type)
);
```

## wp_pseo_data_sources

Connector configuration for CSV, Google Sheets, REST API, and WP tables.

```sql
CREATE TABLE {prefix}pseo_data_sources (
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
    PRIMARY KEY (id),
    KEY type (type),
    KEY status (status)
);
```

## wp_pseo_generation_jobs

Bulk generation queue job tracking.

```sql
CREATE TABLE {prefix}pseo_generation_jobs (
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
    PRIMARY KEY (id),
    KEY status (status),
    KEY template_id (template_id)
);
```

## wp_pseo_audit_log

Audit trail for bulk actions (publish, noindex, delete).

```sql
CREATE TABLE {prefix}pseo_audit_log (
    id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
    action varchar(50) NOT NULL,
    entity_type varchar(50) NOT NULL,
    entity_id bigint(20) unsigned NOT NULL DEFAULT 0,
    user_id bigint(20) unsigned NOT NULL DEFAULT 0,
    payload longtext NOT NULL,
    created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY action (action),
    KEY entity (entity_type, entity_id),
    KEY created_at (created_at)
);
```

## wp_pseo_internal_links

Tracks automated internal links between generated pages.

```sql
CREATE TABLE {prefix}pseo_internal_links (
    id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
    source_post_id bigint(20) unsigned NOT NULL,
    target_post_id bigint(20) unsigned NOT NULL,
    anchor_text varchar(500) NOT NULL DEFAULT '',
    link_type varchar(50) NOT NULL DEFAULT 'related',
    created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY source_target (source_post_id, target_post_id),
    KEY target_post_id (target_post_id),
    KEY link_type (link_type)
);
```

## Entity Relationships

```
pseo_data_sources (1) ──< (N) pseo_rows
pseo_templates    (1) ──< (N) pseo_rows
pseo_templates    (1) ──< (N) pseo_generation_jobs
pseo_page (CPT)   (1) ──< (1) pseo_rows.post_id
pseo_page (CPT)   (N) ──< (N) pseo_internal_links
```

## Indexing Strategy

- `row_hash` UNIQUE — prevents duplicate row generation
- `template_id, seo_status` composite — fast audit queries
- `slug(191)` — URL lookup within prefix limits
- `post_id` on internal_links — orphan detection via LEFT JOIN
