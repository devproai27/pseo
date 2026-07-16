# Setup Guide

## Requirements

- WordPress 6.0+
- PHP 8.0+
- MySQL 5.7+ or MariaDB 10.3+
- (Recommended) Action Scheduler plugin or WooCommerce (bundles Action Scheduler)

## Installation

1. Upload the `wp-programmatic-seo` folder to `/wp-content/plugins/`.
2. Activate **Programmatic SEO** from the Plugins screen.
3. On activation, the plugin creates six custom database tables and registers the `pseo_page` custom post type.

## Quick Start

### 1. Create a Data Source

Navigate to **pSEO → Data Sources** and choose a connector:

| Type | Use Case |
|------|----------|
| CSV/XLSX | Upload a spreadsheet with one row per page |
| Google Sheets | Connect via API key (Settings → Google Sheets token) |
| REST API | Pull from any JSON endpoint with pagination |
| WP Table | Query an existing custom WordPress table |

Column headers become template tokens (normalized to lowercase).

### 2. Build a Template

Go to **pSEO → Templates** and create a template:

- **Title template:** `Best {{service}} in {{city}}`
- **Meta description:** `Find top-rated {{service}} providers in {{city}}.`
- **Body template:** Use tokens, conditionals, and loops (see `docs/template-syntax.md`)
- **Slug template:** `{{service|slug}}-in-{{city|slug}}`
- Set minimum word count and unique block thresholds

### 3. Preview

Use the Gutenberg **pSEO Dynamic Block** or the REST preview endpoint:

```
POST /wp-json/wp-pseo/v1/render-preview
{
  "template": "<h1>Best {{service}} in {{city}}</h1>",
  "context": { "service": "plumber", "city": "Austin" }
}
```

### 4. Generate Pages

From **pSEO → Queue**, start a bulk generation job. The queue processes 25 rows per batch via Action Scheduler (or WP-Cron fallback) to avoid timeouts.

Pages flagged as thin or duplicate are set to `noindex,follow` and held in draft for review.

### 5. Review Before Publishing

Check **pSEO → SEO Audit** for:

- Thin content warnings (below word/block thresholds)
- Near-duplicate detection results
- Orphan pages with no inbound internal links

## SEO Plugin Integration

The plugin auto-detects **Yoast SEO** and **Rank Math**. When either is active, pSEO defers meta title/description output to avoid conflicts.

## REST API (Headless / Zapier)

| Endpoint | Method | Description |
|----------|--------|-------------|
| `/wp-pseo/v1/templates` | GET/POST | List/create templates |
| `/wp-pseo/v1/templates/{id}` | GET | Get template |
| `/wp-pseo/v1/render-preview` | POST | Preview rendered template |
| `/wp-pseo/v1/generate` | POST | Start bulk generation job |
| `/wp-pseo/v1/jobs/{id}` | GET | Job status |
| `/wp-pseo/v1/pages` | POST | Create single page |

All endpoints require `manage_options` capability.

## Sitemaps

pSEO pages are included in a dedicated sitemap at `/pseo-sitemap.xml`, chunked at 50,000 URLs per file with `lastmod` tied to data row updates.

## Caching

Compatible with WP Rocket, LiteSpeed Cache, and Cloudflare APO. Clear/warm cache after bulk publish from the Queue monitor.

## Running Tests

```bash
cd wp-programmatic-seo
composer install
vendor/bin/phpunit
```

## Uninstall

Deactivating preserves data. Uninstalling drops all custom tables and options (see `uninstall.php`).
