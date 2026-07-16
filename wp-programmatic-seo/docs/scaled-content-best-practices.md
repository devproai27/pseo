# Scaled Content Abuse — Best Practices Checklist

Before mass-publishing programmatic pages, review this checklist. The plugin surfaces warnings in the admin UI, but compliance is your responsibility.

## Pre-Launch Checklist

- [ ] **Each page provides unique value** — not just swapped city/service names
- [ ] **Minimum word count met** (default: 300 words) with substantive content
- [ ] **Minimum unique dynamic blocks** populated per row (default: 3+ distinct data fields)
- [ ] **Local/dynamic data included** — stats, pricing, reviews, maps, or other row-specific data
- [ ] **Thin content review queue cleared** — no mass publish with pending thin flags
- [ ] **Duplicate detection reviewed** — near-duplicates set to noindex or merged
- [ ] **Internal linking configured** — no orphan pages at launch
- [ ] **Hub pages created** for category groupings (e.g., `/plumbers/` listing city pages)
- [ ] **Sitemap submitted** to Google Search Console
- [ ] **Robots directives verified** — noindex applied to low-value segments

## Content Quality Guidelines

### Do

- Use real, verifiable data per row (pricing, hours, ratings, addresses)
- Include conditional blocks that render different content based on data availability
- Add FAQ sections populated from structured data
- Link related pages by shared attributes (city, category, service)
- Monitor Search Console for indexing and performance after launch
- Prune or improve underperforming templates/rows quarterly

### Don't

- Generate thousands of pages with only `[Service] in [City]` and a phone number
- Reuse identical body copy with find-and-replace tokens
- Mass-publish without reviewing the thin content and duplicate queues
- Index faceted/filter parameter URLs
- Ignore orphan pages — they waste crawl budget
- Publish personal data (PII) without GDPR review

## Plugin Safeguards

The plugin automatically:

1. Flags pages below word count / unique block thresholds
2. Sets `noindex,follow` on thin and duplicate pages
3. Detects PII columns on CSV import
4. Shows Google's scaled content abuse guidance in the admin UI
5. Logs all bulk actions (publish, noindex, delete) for audit/rollback

## Google's Guidance

Read Google's official policy on scaled content abuse:

https://developers.google.com/search/docs/essentials/spam-policies

Key principle: *"Content should be created to help people, not to manipulate search rankings."*

## Recommended Workflow

1. **Pilot** — Generate 50–100 pages, review quality manually
2. **Audit** — Check thin/duplicate/orphan reports
3. **Iterate** — Improve template with more unique blocks and conditionals
4. **Scale** — Enable bulk generation with auto-publish only for approved rows
5. **Monitor** — Use Search Console integration to track impressions per template
6. **Prune** — Noindex or delete underperforming pages after 90 days

## AI Content Enrichment (Optional)

If using the AI enrichment hook:

- Use it to generate unique intros/summaries, not entire pages
- Review a sample of AI output before bulk enable
- Ensure AI content adds factual, verifiable value
- Keep provider API keys secure and rate-limited
