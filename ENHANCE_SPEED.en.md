# Site-wide rendering and caching architecture — design review

**Status: proposal for Claude Code review before implementation.** The goal is to render public content once per valid variant while preserving the current UI, localization, access checks and per-request behavior. The scope is the entire site, including shared layouts, page providers, public routes, forms and authenticated surfaces. The two staging observations below motivated this work. They do not define its scope.

**Backward compatibility is not a requirement.** The review may replace the current compiler, provider APIs, view syntax and artifact formats where warranted. Migrate all internal callers together and remove superseded paths. Do not introduce compatibility adapters or permanent parallel renderers. Preserve product behavior, accessibility, authorization and localization as acceptance criteria.

## Target request lifecycle and ownership

1. **Deployment** builds a release manifest identifying routes, providers, supported locales, dependency revisions and render boundaries. Validate declarations before activation. The compiler must report an invalid boundary with its source file and line. Publish compatible code, templates and artifacts together. Rollback means switching to a complete previous release.
2. **Request entry** resolves the site, route, authorization requirements and effective locale. The runtime supplies this context to providers and views. A route that needs private data performs its access checks on every request.
3. **Rendering** composes released public fragments, revision-dependent public fragments and request-scoped content. Resolve public data lazily inside its boundary so a cache hit skips its producer. A private child needs its own request-time insertion point outside any persisted bytes. Keep the request context and response headers under the HTTP runtime's control.
4. **Invalidation** belongs to the publisher of each dependency. A deployment replaces release artifacts. A catalogue or translation publication changes its revision. A session change is visible on the next authorized request. Record which writer advances each revision and what happens on failure.
5. **Operations** owns the release switch, warmup policy, storage limits, hit/miss metrics and latency reports. Define what happens when a node joins cold, an artifact is unavailable or a deployment rolls back during traffic.

## Coverage required for the review

Inventory registered routes, provider-generated paths, layouts, shared components, error responses and mounted applications. For each family identify the data owner, public variants, private inputs, invalidation event, security checks and timing budget. Reconcile the inventory with actual route registrations before sign-off.

| Surface | Public work that can be reused | Work whose lifetime requires explicit handling |
|---|---|---|
| Home, about, projects and other editorial pages | Released copy, translated headings, published project content | Active route, asset registration and interactive forms on detail pages |
| Services, catalogue and pricing | Published offering descriptions and revisioned price data | Currency, rate revision, personalization and shortlist state |
| Legal documents, policies and search | Localized Markdown, headings and the public search corpus | Locale fallback, active navigation and unpublished documents |
| Contact, inquiry, shortlist and account | Shared public chrome and explanatory text | Permissions, session state, submitted fields, one-time messages and CSRF tokens |
| Layout, settings, navigation and errors | Stable labels, structure and public links | Request-specific headers, nonces, currency controls, selected state and status codes |
| API, downloads, redirects and mutations | Use the route's own HTTP contract where applicable | Preserve method handling, authorization, response headers and side effects. Record these routes in the inventory even when HTML composition does not apply. |


## Why these requests currently cost time

| Source in this checkout | Behavior to account for |
|---|---|
| [Front controller](public/index.php) and [HTTP runtime](webkernel/packages/http-runtime/src/Http.php) | A normal page request boots services, applies response headers and passes through CSRF handling and routing. Fragment hits still pay for this work. Keep lookup inside the authorized rendering path. |
| [Simple-site controller](webkernel/packages/simple-site/src/Http/SiteController.php) | Calls `PageDiscovery::find()` before `applyLocale()`, then calls `View::resolve(...)->render()`. Locale-sensitive provider work must happen after locale resolution. Audit other providers before changing call order. |
| [Page discovery](webkernel/packages/simple-site/src/Site/PageDiscovery.php) | For a provider URL without a matching template file, lookup can enumerate pages and then call the provider. Measure this separately from rendering. A deployment-built route-to-document map may help if discovery dominates. |
| [Legal provider](app/src/Studio/Site/LegalDocumentPageProvider.php) | Reads a document, expands configured company tokens, then reads documents again to produce the search entries. Today the content path validation explicitly requires an English Markdown suffix. Caching only the final article markup leaves this upstream work intact. |
| [Legal detail view](app/resources/views/pages/legal/document.inc.view.php) | Derives section anchors, renders Markdown, and consumes the sections in the mobile subheader and desktop rail. The provider independently generates anchors for search results. |
| [Compiled view artifacts](webkernel/packages/view/src/Deployment/ViewArtifactBuilder.php) and [view engine](webkernel/packages/view/src/Engine.php) | Compiled PHP avoids parsing templates on each hit. Executing that PHP still renders nested components and slots. The proposed HTML cache is an additional layer. |
| [Footer](app/resources/components-site/website/navigation.view.php) | “Server Build” samples elapsed PHP time during rendering. “Full Request Time” currently measures a second fetch of the same URL after DOMContentLoaded, with browser caching disabled. This doubles document requests in that flow. Use the original navigation timing for browser reporting and exclude the duplicate from benchmarks. |

The reported staging samples were 109.92 ms for the pricing policy and 74.19 ms for home at the footer. They are individual observations. The target is **29 ms server time**. Record cache hits, cold misses and total server duration separately before attributing a saving to the view layer.

## Decide what can be shared

A fragment is eligible when two authorized requests with the same declared inputs can receive identical public bytes. Follow the data through helpers, child components, slots and provider calls. A database read can supply cacheable public content if the data has a reliable revision. A template with no database reads can still depend on a session.

| Inputs that determine the output | Proposed lifetime | Examples and boundary |
|---|---|---|
| Released code, config, files and translations | Deployment generation | Public article, home copy, fixed navigation labels. Include the site and effective locale. |
| Mutable public data | Published revision, or a bounded TTL justified by acceptable staleness | Catalogue prices, currency rates. Include validated currency when the output contains converted amounts. Agree on tolerated staleness with the data owner. |
| Session, identity, permissions, submitted values or secrets | Render for this request | Shortlist count, account status, CSRF fields, one-time messages and CSP nonces. |
| Mixed content | Split at the first private or independently changing child | Render public article bytes beside a fresh form. Keep active navigation, selected currency and timing outside a shared static wrapper unless their public variants are explicitly modeled. |

Dynamic is the default. Start with a few substantial fragments. Caching each heading, paragraph or icon individually can cost more in lookups than it saves. Device width normally belongs in responsive CSS and does not require a cache variant.

## Proposed view contract

The following signatures and directive are **illustrative APIs**. Evaluate these signatures against the target lifecycle and all site consumers. Propose replacements when the existing abstractions force eager work or hide dependencies.

```php
final readonly class FragmentKey
{
    /** @param array<string, int|string|bool> $variants */
    public function __construct(
        public string $site,
        public string $generation,
        public string $locale,
        public string $name,
        public array $variants = [],
    ) {}
}

interface FragmentCache
{
    /** Invoke $render only on a miss. A null TTL means this generation. */
    public function remember(FragmentKey $key, Closure $render, ?int $ttlSeconds = null): string;
}
```

The engine would supply site, generation and resolved locale. Authors declare a stable fragment name and any additional public inputs. For example, this proposed view renders public copy with one variant per locale.

```blade
@fragment('home.practice-intro')
    <x-text tag="p">{{ __t(['en' => 'Our practice', 'fr' => 'Notre pratique']) }}</x-text>
@endfragment
```

On a hit, emit the stored HTML exactly once and skip the block, including its component construction. On a miss, capture its output, publish it only after successful completion and emit the same bytes. Preserve escaping at the original template expressions. Only the renderer may produce trusted cached HTML. Never read stored HTML via PHP include.

**Review the compiler before choosing closure syntax.** [Pipeline](webkernel/packages/view/src/Compile/Pipeline.php) defers slots, tokenizes PHP, then processes components, statements and echoes in inline HTML. A generated closure needs the original view variables, engine bindings and slot context. Copying every variable via get_defined_vars() on every hit would add cost and capture private state. A generated conditional around the existing block with output buffering on the miss branch is another implementation of the same lazy contract. Check scope, exception cleanup and nested buffer depth for both. Reject unmatched directives at compile time. For the first version, reject nested fragments and control flow that exits a capture early unless semantics are explicitly supported.

A cached block must be safe to skip. Inspect `@once`, pushes, sections, hooks, asset/preload registration, generated IDs and component slots. HTML alone cannot replay changes to engine state. Move required registration outside the boundary or mark the fragment ineligible. Check multiple instances in the same response for duplicated IDs, styles and missing scripts. Do not cache a parent containing a dynamic child: a parent hit would skip that child too.

## Locale, files and invalidation

1. Resolve the site and effective locale against configured supported locales. Use the same result for `__t()`, Markdown selection, search and the document language. A raw Accept-Language header, cookie value, URL or query string is unsuitable as a cache key.
2. Use a stable document ID such as `pricing-policy`. Select `pricing-policy.fr.md` for French and use the configured fallback when absent. Resolve only registered document paths within the content directory. Define what happens if neither file exists using the existing missing-document behavior.
3. Record the requested page locale and selected source locale. A French page with an English fallback article still has French interface labels. Arabic may also change direction and heading anchors. Preserve language and direction metadata wherever the current design requires it.
4. For released files, a generation-scoped document manifest can record the selected source and its revision for each supported locale. A new generation invalidates translations, templates, included files, layout dependencies and company token changes together. A newly supplied French file replaces the English fallback at the next deployment. If editors can publish outside deployment, invalidate all locales that depended on the old fallback and refresh the affected search index on publication.
5. Sort named variants and encode typed values unambiguously before hashing the key. Keep the original field names for diagnostics. Include site prefix or canonical origin if these can vary within a site and affect links. Prefer configured canonical values. Limit variants to registered IDs, locales and currencies.
6. In development, bypass persistent fragment reuse by default so view and translation edits appear immediately. Under deployment, use the active immutable generation throughout the request. Missing generation or unavailable storage should fall back to ordinary rendering.

## Worked example — a multilingual document

The provider should expose cheap document identity and metadata before expensive work. Move Markdown parsing and search-index preparation behind their respective lookups. Use the same Markdown processing and escaping rules as the existing view, including the current treatment of trusted HTML. Review the parser's treatment of fenced code, inline markup, duplicate headings and non-Latin characters.

Proposed application-level signatures:

```php
interface LegalDocuments
{
    public function renderArticle(string $documentId, string $pageLocale): RenderedArticle;
    public function searchIndex(string $pageLocale): array;
}

final readonly class RenderedArticle
{
    /** @param list<array{id: string, label: string}> $sections */
    public function __construct(public string $html, public array $sections) {}
}
```

Publish article HTML and ordered sections **as one artifact**. Both rails can then consume the same section IDs even though their HTML lives in different slots. A typed article result needs a data artifact or a dedicated reader/writer. The HTML-only FragmentCache contract above should not silently serialize arbitrary PHP objects. One practical disk format for the article is versioned JSON containing HTML and sections. Validate the schema when reading it.

Build search entries once per site, release and page locale, across the documents visible to the public in that locale. Use the same section builder for search links and article IDs. Reuse that index in the existing search UI. Keep sidebar selection and keyboard/modal behavior in their current request or browser context. Build-time warming is optional for these finite variants and does not require generating complete pages.

For home, audit the practice and project catalogues and image preload registration before selecting boundaries. For navigation, inspect currency controls, shortlist counts and per-request form tokens before sharing any subtree. Migrate contact, account and inquiry flows to the same composition contract, with their private producers evaluated per request.

## Storage, concurrency and operations

- First candidate: files outside the document root, under a deployment generation in runtime storage. Use hashed filenames, restrictive ownership and data-only reads. Evaluate APCu only if profiling finds file lookup expensive and the target PHP-FPM environment supports it.
- Write to a temporary file in the destination directory and rename atomically. Distinguish an empty cached string from a miss. Never publish a partial buffer or an exception response. Invalid or unreadable entries are misses. A write failure should still return the successfully rendered response.
- Serialize concurrent misses per key, recheck after acquiring the lock, and bound waiting. A worker unable to acquire the lock may render for its own request. Keep locks local to a generation. Verify filesystem locking and rename semantics if storage is shared across hosts.
- Partition by deployment and schema version. Switch generations atomically with the existing deployment receipt. Retire old files according to the rollback window and allow in-flight readers to finish. For multiple nodes, document how each node receives the same release and mutable-data revision.
- Keep authorization and request checks ahead of reuse. Internal fragment caching does not authorize shared HTTP caching of the assembled response. Preserve response headers, cookies and per-response nonce handling. Never store personalized HTML, form drafts, tokens, private search entries or request headers in a shared fragment or in cache diagnostics.

## Measurement and acceptance

Benchmark every HTML route family on the same staging release and PHP configuration. Include home and the pricing policy for comparison with the reported baseline. Exercise anonymous and authenticated traffic, supported locales and currency variants where applicable. Record response status, generation, sample count, request concurrency and any profiling flags. Compare baseline, first miss and repeated hits. Report median, p95, maximum and count exceeding 29 ms. A median below target does not establish a maximum below target. A 403 or an error page is not a rendering sample.

Use existing request and view profiling to attribute time to bootstrap, provider discovery, Markdown, search preparation, view rendering and assembly. Instrument cache lookup, hit/miss, render-on-miss and write duration with bounded fragment labels. Confirm that on a hit both Markdown parsing and index rebuilding have zero calls. Measure again with profiling disabled. Curl TTFB includes network time and is a separate number from server duration.

| Scenario | Acceptance condition |
|---|---|
| First render and repeat request | Same visible content, markup semantics and links. Repeat skips expensive producers. An intentionally dynamic footer timing can differ. |
| French, English, Arabic and missing translation | Each request sees the correct locale, direction, labels, fallback article and search results. Switching locales in either order does not reuse another variant. |
| Anchor consistency | Desktop TOC, mobile TOC and search resolve to the same headings, including duplicates and headings in translated files. |
| Different sessions and users | Shared content matches. Private state, shortlist counts, CSRF tokens, CSP nonces and submitted fields remain request-appropriate. |
| Deploy, rollback or catalogue update | The expected generation or data revision becomes visible, including newly introduced translations. Removed content cannot be served by obsolete keys. |
| Concurrent misses, renderer exception, disk full or corrupt entry | Healthy requests receive complete responses. A failed write or render cannot replace a valid entry with partial output. |
| Development edits and cache disablement | Editing a Markdown file or template shows the new content. Disabling fragment caching restores normal rendering without changing a URL. |

## Questions for Claude Code before implementation

1. Trace representative routes from each family on this checkout. Which work happens before the view starts, which work disappears on a hit, and what does the common HTTP and rendering path still cost? Identify changes needed across package boundaries.
2. Identify every input and side effect of each candidate fragment. Show where tenant/site, deployment, locale, fallback source, data revision and any additional public variants are resolved.
3. Inspect Webkernel variable extraction, deferred slots, nested components, output buffers and exception handling. Show the generated PHP for one simple fragment and one component-containing fragment, with both execution paths.
4. Verify how locale is established before provider resolution. Review whether changing that ordering affects services, projects or package routes. Choose one owner for heading IDs and fallback selection.
5. Review shared-cache eligibility, unsafe nesting, authorization boundaries and the lifecycle of security tokens. Explain what a cached hit would skip in the current layout.
6. Compare file artifacts, request-time fragment population and optional deployment warming on this host. Specify invalidation, cleanup, observability and rollback behavior.
7. Return a review with file and line references, confirmed findings, changes recommended to this proposal, a site-wide implementation and cutover plan listing affected packages, consumers, obsolete APIs to remove, artifact publication order and rollback procedure and a repeatable benchmark protocol. Mark estimates as estimates. Implementation and rollout follow review.

## Framework audit beyond the view compiler

Scope of this source review: the central packages under `../webkernel/packages` (relative to the site root) and the packages shipped under `webkernel/packages`. Findings below concern the HTTP, rendering, caching and release paths. They are code observations, not timings from PHP-FPM. Priority expresses dependency order.

### P0 — establish which runtime will ship

The two trees differ in at least `http-runtime/src/Http.php`, `service-provider/src/Deployment/DeploymentLock.php`, `commands/src/DeployCommand.php`, `simple-site/src/Site/PageDiscovery.php` and `package-assets/src/Assets/PackageAssetRegistry.php`. This affects behavior. For example, the central HTTP bootstrap reads individual declaration manifests for bindings, views, components, directives and language paths. The site copy boots from its site configuration and also runs declared boot callbacks. The central deploy command expects a generated builder manifest while the site copy can discover builders from installed package metadata.

Before designing a new manifest, identify the publishing source, reconcile intended behavior for every consumer and pin the deployed package contents to the reviewed revision. Include a CI check that compares the delivered runtime and the reviewed package artifact. A shared version label alone does not establish byte equality. Do not overwrite either tree wholesale.

### P0 — keep one release generation for the whole request

In both inspected versions, `DeploymentLock::read()` clears stat state, reads and decodes the receipt and checks artifact directories. In the site copy, config, routing, views and HTTP bootstrap call this API directly or via `artifactDirectory()`. Independent reads can observe different receipts if activation happens between them. Resolve a validated snapshot once per request and root, including the no-active-generation case. Pass that snapshot through bootstrap, route dispatch, view resolution and fragment key creation. Respect explicit invalidation and build mode. Persistent workers must acquire a new snapshot for the next request. Retain old generations long enough for in-flight readers.

Check the entire release boundary: deploy also refreshes declarations and runs artifact publishers before switching the receipt. Inventory every file that readers resolve outside their generation. Verify an interrupted release and simultaneous requests see mutually consistent code, assets, config and fragments. Measure receipt reads per request and exercise activation between route resolution and rendering.

### P1 — use the existing cache package deliberately

The central tree already provides `cache/src/Repository.php` with `remember()` and `rememberWithWarmth()`, plus `ArrayStore`, `FileStore` and locks. The site's production lockfile inspected for this review does not list `webkernel/cache`. Decide its dependency ownership before creating another storage abstraction. Audit the actual configured store for cross-request persistence, locking on concurrent misses, failed writes and eviction. The file store serializes values and has configurable deserialization behavior. For public HTML and section metadata, define a data-only payload and trusted storage directory. Document how generation namespaces interact with store-wide flush and rollback. Keep rate limiting, locks and fragment eviction independent where sharing a flush domain would disrupt other features.

### P1 — take discovery and indexing off the hot path

The site copy of `simple-site/src/Site/PageDiscovery.php` reads source templates for metadata. For a provider URL it can enumerate all pages and providers, then call the selected provider again. Build the public route-to-provider map and static metadata during deployment. Record route precedence, duplicate URLs, missing documents and provider-owned dynamic routes. Preserve authorization and resolve request-dependent props at dispatch. Compare file reads and provider invocations for a direct template URL, a provider URL and a 404.

The deployed site's controller resolves provider data before applying the site's supported locale. Both trees have the same inspected `i18n/src/I18nContext.php`, which holds request locale in static state. Resolve supported locale before invoking localized producers, and clear it on each request in long-lived workers. Verify cookie preference, language negotiation, configured fallback and successive requests with different locales. Coordinate this change with the route map, translation registry and search index.

### P1 — measure bootstrap and security boundaries independently

In the site's HTTP runtime, config boots before security headers, container scope, boot callbacks, asset roots, views and translations. A fragment hit still incurs all of these costs. Instrument wall time and invocation counts for those phases on document, asset, API and error requests. Verify that deployment-locked config takes its immutable path before attributing development freshness scans to production. Compare optimizations using the deployed PHP SAPI and OPcache settings.

In the session and CSRF packages, token generation starts a session. A public layout that invokes a token-producing child becomes session-dependent even on a GET. Audit shared navigation and forms for these calls, verify their cookies and response headers on warm hits, and keep authorization, CSRF checks and per-response CSP nonce generation in the request path. Count session starts on anonymous routes.

### P2 — align observability and package responsibilities

Both HTTP trees contain opt-in profiling, with differing details. Establish a common set of server phases and measure them from request entry through response preparation. The site's footer's follow-up fetch is separately observable browser work. Include asset manifest lookups, config loads, route discovery, database query counts on data-backed routes, Markdown/index production and fragment hits in the diagnostic run. Assign optimization work from measured exclusive costs. Keep deployment-time file scanning and frontend builds out of request-latency totals.

**Review deliverable:** for every proposed framework change, identify the owning package, both source revisions, the callers affected, the work removed on a hit, the correctness invariant and the measurement that would reject the change. Review of unrelated packages such as mail, exporters and queues requires an independently identified dependency on the measured request or publication path.
