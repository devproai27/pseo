# Programmatic SEO — WordPress Plugin

Production-grade programmatic SEO (pSEO) plugin for WordPress. Generate thousands of high-quality, unique, search-optimized pages from structured data sources.

## Plugin Location

```
wp-programmatic-seo/
```

## File Structure

```
wp-programmatic-seo/
├── wp-programmatic-seo.php          # Main plugin bootstrap
├── readme.txt                       # WordPress.org readme
├── uninstall.php                    # Cleanup on uninstall
├── composer.json                    # Dev dependencies (PHPUnit)
├── phpunit.xml.dist                 # Test configuration
│
├── includes/
│   ├── class-autoloader.php         # PSR-4 autoloader
│   ├── class-plugin.php             # Main orchestrator
│   ├── class-activator.php          # Activation hooks
│   ├── class-deactivator.php        # Deactivation hooks
│   │
│   ├── database/
│   │   ├── class-schema.php         # DDL + dbDelta migrations
│   │   └── class-row-repository.php  # Row CRUD (indexed lookups)
│   │
│   ├── post-types/
│   │   └── class-pseo-page.php      # pseo_page CPT
│   │
│   ├── template/                    # ★ Core: Template Engine
│   │   ├── class-template-engine.php
│   │   └── class-template-validator.php
│   │
│   ├── queue/                       # ★ Core: Bulk Generation Queue
│   │   ├── class-generation-queue.php
│   │   ├── class-generation-worker.php
│   │   └── class-audit-log.php
│   │
│   ├── connectors/
│   │   ├── class-connector-interface.php
│   │   ├── class-connector-factory.php
│   │   ├── class-csv-connector.php
│   │   ├── class-google-sheets-connector.php
│   │   ├── class-rest-api-connector.php
│   │   └── class-wp-table-connector.php
│   │
│   ├── seo/
│   │   ├── class-meta-manager.php
│   │   ├── class-schema-generator.php
│   │   ├── class-duplicate-detector.php
│   │   ├── class-thin-content-detector.php
│   │   ├── class-internal-linker.php
│   │   ├── class-sitemap-generator.php
│   │   └── class-seo-plugin-integration.php
│   │
│   ├── admin/
│   │   └── class-admin.php          # React-ready admin shell
│   │
│   ├── api/
│   │   └── class-rest-controller.php
│   │
│   └── blocks/
│       └── class-dynamic-block.php  # Gutenberg pSEO block
│
├── admin/
│   ├── js/admin-app.js              # Admin dashboard UI
│   └── css/admin.css
│
├── assets/blocks/dynamic-block/
│   ├── block.json
│   └── editor.js
│
├── docs/
│   ├── setup-guide.md
│   ├── template-syntax.md
│   ├── database-schema.md
│   └── scaled-content-best-practices.md
│
└── tests/
    ├── bootstrap.php
    ├── test-template-engine.php
    └── test-duplicate-detector.php
```

## Highest-Priority Module: Template Engine

The template engine (`includes/template/class-template-engine.php`) is fully implemented with:

- Simple tokens: `{{city}}`, `{{location.state}}`
- Filters: `default`, `upper`, `lower`, `title`, `slug`, `truncate`, `currency`, `number`, `strip`
- Conditionals: `{{#if}}`, `{{#unless}}`, `{{else}}`, comparison operators
- Loops: `{{#each items}}` with `@index`, `@first`, `@last`
- Word count and unique block counting for thin-content detection

See [docs/template-syntax.md](wp-programmatic-seo/docs/template-syntax.md) for the full spec.

## Database Schema

Six custom tables — see [docs/database-schema.md](wp-programmatic-seo/docs/database-schema.md).

## Running Tests

```bash
cd wp-programmatic-seo
composer install
vendor/bin/phpunit
```

## Documentation

- [Setup Guide](wp-programmatic-seo/docs/setup-guide.md)
- [Template Syntax](wp-programmatic-seo/docs/template-syntax.md)
- [Scaled Content Best Practices](wp-programmatic-seo/docs/scaled-content-best-practices.md)
