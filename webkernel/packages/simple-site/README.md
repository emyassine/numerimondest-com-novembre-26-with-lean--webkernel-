# Webkernel Simple Site

Each site may define a `ui` array in `config/simple-site.php`. Simple Site passes it to discovered page views as `$site_ui`, allowing a site's shared view to opt into reusable Dependable UI behaviors without hardcoding those choices into the framework. For example, `['header' => ['contrast' => 'sections']]` enables section-aware header contrast. The layout can apply Dependable UI's `srs-auto-contrast` utility and mark regions with `data-srs-header-tone="light"`; see Dependable UI's base README for the browser runtime contract.

Files placed under a site's configured `pages` directory are public at the same relative URL. For example, `pages/cases/image.png` is served at `/cases/image.png` under that site's prefix. Common raster/vector images, PDFs, fonts, JSON, CSS, JavaScript, and Web App Manifest files are supported; template, metadata, and other files are not exposed. Simple Site registers discovered file paths as exact routes so they take precedence over dynamic application routes. SVG responses are sandboxed.

File-based page discovery and SEO/discovery routes for Webkernel applications.

Composer's `post-autoload-dump` lifecycle action publishes `public/sitemap.xml` and RSS feeds under each site's public prefix. The sitemap includes indexable discovered pages. The RSS feed includes discovered pages by default; set `rss` to `false` in a page's sibling `.meta.php` to omit private or transactional pages. A site's `feed` array may define `title`, `description`, and `language`.

For localized sites, give each language a distinct site prefix and set `locale`, `translation_group`, and `fallback_locale` on each site. Matching page paths in the same `translation_group` are emitted as reciprocal `hreflang` sitemap alternates. Page metadata may instead provide `alternate_locales` as a map of language tags to absolute URLs. Each site's RSS feed uses its configured `feed.language` or `locale` and is written to that site's prefix; mark one non-root site with `default_feed: true` if it should own the root `rss.xml`. Listing multiple `locales` on one cookie-negotiated URL does not create distinct indexed language versions, so the sitemap will not invent alternate URLs.

Configure each site under `simple-site.sites` in `config/simple-site.php` with a URL `prefix`, a `pages` directory, and a `view_namespace`. The directory must contain a root `index.view.php`. Each `.view.php` is a normal Webkernel page view and can invoke its website component with page-specific props and a content slot. Optional sibling `.meta.php` files return operational props such as `ogImage`, `robots`, and `updated_at`.

Sites may also declare `page_providers`, a list of classes implementing `Webkernel\SimpleSite\Site\PageProvider`. Providers contribute virtual pages to normal page resolution, sitemap generation, and feed discovery; `resolve()` supplies view props only when a virtual page is requested. This supports catalogue-backed pages without one physical view per record.

Use `simple_site($siteId, $subpath = '')` to build a site's path from its configured prefix. It returns a path, not an absolute URL, so combine it with `app_url()` when a full URL is needed. For example, `app_url(simple_site('marketing', 'legal/terms/'))` follows the current prefix in configuration. The package also provides `price($amount, $baseCurrency, $targetCurrency = null, $style = 'prestige')`; it reads the current site's `currency_config`, applies its configured reference rates and conversion buffer, and formats using the site's `number_locales`. A site can set `currency_rates_path` to choose where the private reference-rate snapshot is stored. `Webkernel\SimpleSite\Pricing\CurrencyRates` exposes the rate data, metadata, ordering, and refresh operation for application-specific pricing flows.

Set `terms_page` on a site to have the package register the stable `/legal/terms/` redirect automatically. Configure `robots_file` and `tdmrep_file` at the package level to serve the corresponding root policy endpoints without application routes.

Directory and filename order prefixes like `01-services/02-executive-desk/index.view.php` are removed from the public URL while preserving their physical view names. The example maps to `/services/executive-desk/`. Duplicate normalized routes fail discovery.

Simple Site registers each configured site's root, catch-all page, `sitemap.xml`, and `llms.txt` routes. It also registers one root `robots.txt`, which lists configured AI crawler restrictions, preserves general crawler access, and links the configured sitemaps. These rules express crawler preferences and do not authenticate requests.

Canonical URLs are generated from `app.url` (or a site's optional `canonical_url`), the site prefix, and the discovered path. Site `locales` and `fallback_locale` control request locale selection; the package also registers a language preference endpoint at `/{site-prefix}/language`. A site may set `currency_config` to a configuration path containing `base_currency`, `cookie`, `default`, `options`, and optional `per_usd` seed rates; the package then registers `/{site-prefix}/currency` to persist an allowed currency preference and supplies the currency conversion helpers. The package does not infer a visitor's country. An `og_image` array supplies the default Open Graph/Twitter image set; a page can supply its own `ogImage` metadata array. Google Search Console's site verification value is available to the website component through `google.site_verification`.

### Currency reference refresh

Sites opt in through their `simple-site.sites` entry:

```php
'currency_config' => 'shop.currencies',
'currency_rates_path' => 'storage/private/shop-rates.json',
'currency_refresh' => [
    'enabled' => true,
    'minimum_interval_seconds' => 14400,
],
```

Simple Site provides `./platform simple-site:currencies-refresh` and registers `GET` and `POST /cron` under each opted-in site's prefix. Both routes invoke the same command operation for that site and respond with a `303` redirect to the site's home page with a bounded result code. The POST route is exempt from browser CSRF tokens for machine callers. A filesystem lock prevents overlapping refreshes, and the configured interval throttles failed attempts as well as successful ones. The site can turn the result code into its own UI notification without exposing provider responses or rate data.
