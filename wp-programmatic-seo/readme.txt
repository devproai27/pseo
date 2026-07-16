=== Programmatic SEO ===
Contributors: programmatic-seo-team
Tags: seo, programmatic, pseo, bulk pages, schema
Requires at least: 6.0
Tested up to: 6.7
Requires PHP: 8.0
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Generate thousands of high-quality, unique, search-optimized pages from structured data sources.

== Description ==

Programmatic SEO (pSEO) lets you define page templates (e.g., "Best [Service] in [City]") and connect them to data sources (CSV, Google Sheets, REST API, or WP custom tables). The plugin generates one indexable page per data row at scale, with built-in quality, uniqueness, and SEO safeguards.

**Key Features:**

* Custom post type (`pseo_page`) with dedicated database tables (scales to 50,000+ pages)
* Token-based template engine with conditionals, loops, and filters
* Bulk generation queue via Action Scheduler / WP-Cron
* Thin content and duplicate detection before publish
* Schema.org JSON-LD (Product, LocalBusiness, FAQPage, BreadcrumbList, Article)
* Chunked XML sitemaps with lastmod tracking
* Internal linking engine and orphan page detection
* REST API for headless integrations (Zapier, Make)
* Gutenberg dynamic block for live editor preview
* Yoast SEO / Rank Math integration (auto-defer)

== Installation ==

1. Upload the plugin folder to `/wp-content/plugins/`
2. Activate through the 'Plugins' menu
3. Navigate to **pSEO** in the admin sidebar
4. See `docs/setup-guide.md` for full configuration

== Frequently Asked Questions ==

= Will this get me penalized by Google? =

Only if you publish thin, duplicate content at scale. The plugin includes safeguards (word count thresholds, duplicate detection, noindex for low-value rows) and displays Google's scaled content abuse guidance. See `docs/scaled-content-best-practices.md`.

= Does it work with Yoast or Rank Math? =

Yes. When either plugin is active, pSEO defers meta title/description output to avoid conflicts.

== Changelog ==

= 1.0.0 =
* Initial release
