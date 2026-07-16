# Template Engine Syntax Reference

The pSEO template engine uses a Handlebars-inspired token syntax for dynamic page generation.

## Simple Tokens

Replace field values from your data source:

```
Best {{service}} in {{city}}
```

Nested fields use dot notation:

```
{{location.city}}
{{pricing.range}}
```

## Filters

Apply transformations with pipe filters:

| Filter | Example | Output |
|--------|---------|--------|
| `default` | `{{city\|default:"Unknown"}}` | Fallback if empty |
| `upper` | `{{city\|upper}}` | UPPERCASE |
| `lower` | `{{city\|lower}}` | lowercase |
| `title` | `{{service\|title}}` | Title Case |
| `slug` | `{{city\|slug}}` | url-friendly-slug |
| `truncate:N` | `{{desc\|truncate:160}}` | Truncate to N chars |
| `currency` | `{{price\|currency}}` | $1,234.56 |
| `number` | `{{count\|number}}` | 1,234 |
| `strip` | `{{html\|strip}}` | Remove HTML tags |

Filters can be chained:

```
{{description|strip|truncate:160|default:"No description available."}}
```

## Conditionals

### If / Else

```
{{#if price_range}}
  Prices range from {{price_range}}.
{{else}}
  Contact us for a custom quote.
{{/if}}
```

### Unless

```
{{#unless reviews_count}}
  Be the first to review {{service}} in {{city}}!
{{/unless}}
```

### Comparison Operators

```
{{#if rating > 4}}
  Highly rated {{service}} provider.
{{/if}}

{{#if population >= 100000}}
  Major metropolitan area.
{{/if}}

{{#if status == "active"}}
  Currently accepting new clients.
{{/if}}
```

Supported operators: `==`, `!=`, `>`, `<`, `>=`, `<=`

## Loops

Iterate over array fields (e.g., FAQ items, comparison rows):

```
{{#each faqs}}
  <div class="faq-item">
    <h3>{{question}}</h3>
    <p>{{answer}}</p>
  </div>
{{/each}}
```

Loop variables available inside `{{#each}}`:

| Variable | Description |
|----------|-------------|
| `{{@index}}` | Zero-based index |
| `{{@first}}` | `true` on first iteration |
| `{{@last}}` | `true` on last iteration |
| `{{this}}` | Current scalar value (for simple arrays) |

Nested loops and conditionals are supported.

## Full Page Template Example

```html
<h1>Best {{service|title}} in {{city|title}}</h1>

{{#if intro}}
<p>{{intro}}</p>
{{else}}
<p>Looking for reliable {{service}} in {{city}}? We've compiled the top options based on ratings, pricing, and availability.</p>
{{/if}}

{{#if price_range}}
<p>Typical pricing: <strong>{{price_range|currency}}</strong></p>
{{/if}}

<h2>Frequently Asked Questions</h2>
{{#each faqs}}
  <details>
    <summary>{{question}}</summary>
    <p>{{answer}}</p>
  </details>
{{/each}}

{{#if nearby_cities}}
<h2>Also serving nearby areas</h2>
<ul>
{{#each nearby_cities}}
  <li>{{this}}</li>
{{/each}}
</ul>
{{/if}}
```

## Meta Title / Description Templates

Use the same syntax for SEO fields:

**Title:** `Best {{service|title}} in {{city|title}} ({{year|default:"2026"}} Guide)`

**Meta Description:** `Compare top {{service}} providers in {{city}}. {{review_count|default:"0"}} reviews, prices from {{price_range|currency}}. Updated {{month}} {{year}}.`

## Slug Template

```
{{service|slug}}-in-{{city|slug}}
```

## Validation Rules

- All `{{#if}}`, `{{#each}}`, and `{{#unless}}` blocks must have matching close tags.
- `{{else}}` must appear inside an `{{#if}}` block.
- Field names are case-insensitive.
- Unresolved tokens are stripped when `strip_unresolved` option is enabled.

## Schema Mapping

Map data columns to Schema.org fields in template settings:

```json
{
  "name": "business_name",
  "address": "street_address",
  "telephone": "phone",
  "priceRange": "price_range"
}
```

The engine renders each mapped value through the token system before JSON-LD output.
