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

During implementation, inventory registered routes, provider-generated paths, layouts, shared components, error responses and mounted applications. For each family identify the data owner, public variants, private inputs, invalidation event, security checks and timing budget. Reconcile the inventory with actual route registrations before sign-off.

| Surface | Public work that can be reused | Work whose lifetime requires explicit handling |
|---|---|---|
| Home, about, projects and other editorial pages | Released copy, translated headings, published project content | Active route, asset registration and interactive forms on detail pages |
| Services, catalogue and pricing | Published offering descriptions and revisioned price data | Currency, rate revision, personalization and shortlist state |
| Legal documents, policies and search | Localized Markdown, headings and the public search corpus | Locale fallback, active navigation and unpublished documents |
| Contact, inquiry, shortlist and account | Shared public chrome and explanatory text | Permissions, session state, submitted fields, one-time messages and CSRF tokens |
| Layout, settings, navigation and errors | Stable labels, structure and public links | Request-specific headers, nonces, currency controls, selected state and status codes |
| API, downloads, redirects and mutations | Use the route's own HTTP contract where applicable | Preserve method handling, authorization, response headers and side effects. Record these routes in the inventory even when HTML composition does not apply. |


**Offline review instructions for Claude.** You have this document only. The source paths are provenance for the maintainer. Use the embedded source excerpts and worked examples below for your review. Distinguish observed behavior, inferred risks and proposed changes. Cite an evidence ID for every source-level finding. If a claim needs code or measurements outside this packet, identify the missing observation and how the maintainer could obtain it. Do not claim to have inspected a server, run tests or measured a speedup.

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

1. Trace representative routes using the embedded evidence below; identify missing evidence explicitly. Which work happens before the view starts, which work disappears on a hit, and what does the common HTTP and rendering path still cost? Identify changes needed across package boundaries.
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

## Embedded source evidence for offline review

Exact excerpts from the local source trees on 2026-12-04. Each block is a separate contiguous range. Fingerprints are the first 16 hex characters of SHA-256 of the complete source file. They identify the inspected file, not the revision running on staging.

### E1. Two HTTP boot paths

Central checkout. Compare where bindings and views come from with E2 before proposing a single release manifest.

`../webkernel/packages/http-runtime/src/Http.php:120–136` · `6d82f0311886ace3`

```php
            && is_string($_SERVER['HTTPS'])
            && $_SERVER['HTTPS'] !== ''
            && strtolower($_SERVER['HTTPS']) !== 'off';
        $csp_nonce = ResponseHeaders::apply($header_configuration, $secure_request);

        Container::boot(self::manifest($manifest_path . 'webkernel_bindings.php'))->beginScope();
        $views = self::manifest($manifest_path . 'webkernel_views.php');
        $components = self::manifest($manifest_path . 'webkernel_components.php');
        $view_directives = self::manifest($manifest_path . 'webkernel_view_directives.php');
        $lang_paths = self::manifest($manifest_path . 'webkernel_lang.php');
        View::boot($views, $components, $view_directives);
        View::share('csp_nonce', $csp_nonce);

        I18n::boot($lang_paths);
        I18nContext::flush();
        $mark_phase('services');

```


### E2. Application bootstrap

Site checkout. Every fragment hit reached through this runtime still pays for bootstrap. A site boot callback may affect the response; removing it requires an inventory of its effects.

`webkernel/packages/http-runtime/src/Http.php:93–109` · `720496d77e4859a2`

```php
        PackageAssetRegistry::beginRequest();
        GetAsset::beginRequest();
        $root_path = base_path();
        $vendor_path = vendor_path();
        $site_configuration = self::siteConfiguration($root_path);
        $mark_phase('preflight');

        // Keep package config directories in the same inputs set used when the
        // deployment config artifact was compiled.
        foreach (($site_configuration['configs'] ?? []) as $config_file) {
            if (is_string($config_file) && is_file($config_file)) {
                Config::addDirectory(dirname($config_file));
            }
        }

        Config::boot($root_path, $vendor_path, $root_path . '/runtime/cache');
        $mark_phase('config');
```

`webkernel/packages/http-runtime/src/Http.php:119–141` · `720496d77e4859a2`

```php
        $csp_nonce = ResponseHeaders::apply($header_configuration, $secure_request);

        Container::boot($site_configuration['bindings'] ?? [])->beginScope();
        foreach (($site_configuration['boot'] ?? []) as $callback) {
            if (! is_callable($callback)) {
                throw new RuntimeException('Site boot declarations must be callable.');
            }
            $callback();
        }
        $views = $site_configuration['views'] ?? [];
        $components = $site_configuration['components'] ?? [];
        $view_directives = $site_configuration['view_directives'] ?? [];
        $lang_paths = $site_configuration['lang'] ?? [];
        PackageAssetRegistry::boot(self::assetRoots($root_path, $site_configuration));
        $GLOBALS['webkernel_packages'] = self::packageMetadata($site_configuration);
        GetAsset::boot($site_configuration['vite'] ?? []);
        Route::useDeclaredRouteFiles($site_configuration['routes'] ?? [], $site_configuration['route_dependencies'] ?? []);
        View::boot($views, $components, $view_directives);
        View::share('csp_nonce', $csp_nonce);

        I18n::boot($lang_paths);
        I18nContext::flush();
        $mark_phase('services');
```


### E3. Release selection and activation

The reader consults a mutable receipt. Multiple consumers can select different generations across an activation. This is a possible interleaving, not an observed staging failure.

`webkernel/packages/service-provider/src/Deployment/DeploymentLock.php:42–59` · `cfe525d82d6d85ef`

```php
    public static function read(string $root_path): ?array
    {
        if (self::$build_mode) {
            return null;
        }
        $path = rtrim($root_path, '/\\').'/platform-cache.lock';
        clearstatcache(true, $path);
        if (! is_file($path)) {
            return null;
        }

        $contents = file_get_contents($path);
        $payload = is_string($contents) ? json_decode($contents, true) : null;
        if (
            ! is_array($payload)
            || ($payload['format'] ?? null) !== 1
            || ! is_string($payload['generation'] ?? null)
            || preg_match('/\A[a-f0-9]{32}\z/', $payload['generation']) !== 1
```

`webkernel/packages/service-provider/src/Deployment/DeploymentLock.php:77–99` · `cfe525d82d6d85ef`

```php

        // Runtime caches may be cleared independently of the deployment receipt.
        // An incomplete generation must fall back to dynamic mode so HTTP and CLI
        // bootstraps stay available and the next deploy can publish a fresh one.
        foreach ($payload['artifacts'] as $relative_path) {
            if (! is_dir(rtrim($root_path, '/\\').'/'.$relative_path)) {
                self::requestSilentRecoveryDeployment($root_path);

                return null;
            }
        }

        return $payload;
    }

    public static function artifactDirectory(string $root_path, string $key): ?string
    {
        $deployment = self::read($root_path);
        if ($deployment === null) {
            return null;
        }
        $relative = $deployment['artifacts'][$key] ?? null;
        if (! is_string($relative)) {
```


### E4. Builder publication order

Builders prepare a generation before the active receipt changes. Review publishers that also write outside the generation.

`webkernel/packages/commands/src/DeployCommand.php:69–84` · `bea6e178c0f6a8cf`

```php

            DeploymentLock::beginBuild();
            $context = new ArtifactBuildContext($root_path, $generation_path);
            $ordered_builders = $this->orderBuilders($builders);
            $artifacts = [];
            foreach ($ordered_builders as $builder) {
                $key = $builder->artifactKey();
                $builder->build($context);
                $artifact_path = $generation_path.'/'.$key;
                if (! is_dir($artifact_path)) {
                    throw new RuntimeException(sprintf('Builder "%s" did not publish its artifact directory.', $key));
                }
                $artifacts[$key] = 'runtime/cache/deploy/'.$generation.'/'.$key;
                console()->info('Prepared '.$key.'.');
            }

```

`webkernel/packages/commands/src/DeployCommand.php:95–105` · `bea6e178c0f6a8cf`

```php
                }
            }

            if ($artifacts === []) {
                throw new RuntimeException('No build artifacts are declared by installed packages.');
            }
            DeploymentLock::publish($root_path, $generation, $artifacts);
            $published = true;
            console()->success('Deployment artifacts are active. Remove platform-cache.lock to return to dynamic mode.');

            return 0;
```


### E5. Provider lookup

Read this with E6. Resolving a route can run a provider before rendering or consulting a view fragment.

`webkernel/packages/simple-site/src/Site/PageDiscovery.php:172–193` · `789af00231a80dd0`

```php
        // Keep the full lookup for URLs generated from order-prefixed directories.
        foreach (self::pages($site) as $page) {
            if ($page['path'] === $requestedPath) {
                $providerClass = $page['provider'] ?? null;
                if (is_string($providerClass) && is_subclass_of($providerClass, PageProvider::class)) {
                    $resolved = $providerClass::resolve($site, $requestedPath);
                    if ($resolved === null) {
                        return null;
                    }
                    $page['props'] = array_replace($page['props'], is_array($resolved['props'] ?? null) ? $resolved['props'] : []);
                    if (is_string($resolved['view'] ?? null)) {
                        $page['view'] = $resolved['view'];
                    }
                    unset($page['provider']);
                }

                return $page;
            }
        }

        return null;
    }
```


### E6. Order of document and locale resolution

A provider may need French while preparing data. Choosing French after the provider has already loaded English cannot correct the selected source.

`webkernel/packages/simple-site/src/Http/SiteController.php:324–335` · `c56ad75b665d56dc`

```php
            $page = PageDiscovery::find($site, $path);
        } catch (RuntimeException $exception) {
            throw $exception;
        }
        if ($page === null) {
            return new Response('', 404, ['Content-Type' => 'text/html; charset=UTF-8']);
        }

        $locale = self::applyLocale($site);

        $prefix = rtrim((string) ($site['prefix'] ?? ''), '/');
        $canonical = $page['props']['canonical'] ?? self::pageUrl($site, $page['path']);
```

`webkernel/packages/simple-site/src/Http/SiteController.php:355–362` · `c56ad75b665d56dc`

```php
            'page_path' => $page['path'],
            'page_url' => self::pageUrl($site, $page['path']),
            'site_prefix' => $prefix,
        ], $page['props']);
        $html = View::resolve($page['view'], $props)->render();

        return new Response($html, (int) ($props['status'] ?? 200), ['Content-Type' => 'text/html; charset=UTF-8']);
    }
```


### E7. Legal article and corpus work

The article is read and the search corpus traversed in the provider. A hit in a template alone cannot skip either operation.

`app/src/Studio/Site/LegalDocumentPageProvider.php:37–52` · `c5c7b269411192f7`

```php
    public static function resolve(array $site, string $path): ?array
    {
        $document = Config::get('legal-documents.documents', [])[$path] ?? null;
        $contentPath = is_array($document) ? ($document['content'] ?? null) : null;
        if (! is_array($document) || ! is_string($contentPath)
            || preg_match('/\A[a-z0-9_\/-]+\.en\.md\z/i', $contentPath) !== 1
        ) {
            return null;
        }

        $absolutePath = base_path('app/resources/views/content/'.$contentPath);
        $content = is_file($absolutePath) ? file_get_contents($absolutePath) : false;
        if (! is_string($content)) {
            return null;
        }

```

`app/src/Studio/Site/LegalDocumentPageProvider.php:84–99` · `c5c7b269411192f7`

```php
            $searchContentPath = is_array($searchDocument) ? ($searchDocument['content'] ?? null) : null;
            if (! is_string($searchPath) || ! is_string($searchContentPath)
                || preg_match('/\A[a-z0-9_\/-]+\.en\.md\z/i', $searchContentPath) !== 1
            ) {
                continue;
            }
            $absoluteSearchPath = base_path('app/resources/views/content/'.$searchContentPath);
            $searchSource = is_file($absoluteSearchPath) ? file_get_contents($absoluteSearchPath) : false;
            if (! is_string($searchSource)) {
                continue;
            }
            if (($searchDocument['company_tokens'] ?? false) === true) {
                $studioConfig = config('nm-studio', []);
                $company = $studioConfig['company'] ?? [];
                $phone = $studioConfig['contact']['phone'] ?? [];
                $searchSource = strtr($searchSource, [
```


### E8. Compiled PHP variable scope

The engine extracts view variables and binds a component scope. Generated code must preserve these bindings inside a lazy region.

`webkernel/packages/view/src/Engine.php:818–837` · `042f88236d42c6f4`

```php
    private function include_compiled(string $__webkernel_file, array $__webkernel_data): void
    {
        $__webkernel_render_component = $__webkernel_data['__webkernel_component'] ?? null;

        $__webkernel_render = function (string $__webkernel_file, array $__webkernel_data) use ($__webkernel_render_component): void {
            $__webkernel_component = $__webkernel_render_component ?? $this;
            $__webkernel_engine = $this;

            extract($__webkernel_data, EXTR_SKIP);

            include $__webkernel_file;
        };

        if (! is_object($__webkernel_render_component) || $__webkernel_render_component === $this) {
            $__webkernel_render($__webkernel_file, $__webkernel_data);

            return;
        }

        \Closure::bind($__webkernel_render, $this, $__webkernel_render_component::class)($__webkernel_file, $__webkernel_data);
```


### E9. Existing cache primitive

A non-null hit skips the callback. This method alone does not coordinate two workers that both miss. The boolean distinguishes a hit from local computation, not successful publication.

`../webkernel/packages/cache/src/Repository.php:588–606` · `5597135203beff4e`

```php
    public function rememberWithWarmth($key, $ttl, Closure $callback): array
    {
        $value = $this->get($key);

        // If the item exists in the cache we will just return this immediately and if
        // not we will execute the given Closure and cache the result of that for a
        // given number of seconds so it's available for all subsequent requests.
        if (! is_null($value)) {
            return [$value, true];
        }

        $value = $callback();

        $this->put($key, $value, value($ttl, $value));

        return [$value, false];
    }

    /**
```


### E10. Session-bound token

Caching these form bytes could send one visitor a token issued for a different session. Keep the token and form rendering outside the public capture.

`webkernel/packages/http-security-csrf/src/Csrf.php:22–36` · `2e997bab36ca092e`

```php
    public static function token(string $form_id = 'form'): string
    {
        self::validate_form_id($form_id);
        Session::start();
        $tokens = Session::get(self::SESSION_KEY, []);
        if (!is_array($tokens)) {
            $tokens = [];
        }
        if (!is_string($tokens[$form_id] ?? null)) {
            $tokens[$form_id] = bin2hex(random_bytes(32));
            Session::putReserved(self::SESSION_KEY, $tokens);
        }

        return $tokens[$form_id];
    }
```


### E11. Footer timing

The second block is JavaScript embedded in the view. A navigation immediately followed by this fetch produces two distinct server requests.

`app/resources/components-site/website/navigation.view.php:324–327` · `b5d602f252dcb444`

```php
  <footer class="nm-footer" id="contact" style="margin-top:5rem;">
      <span class="nm-footer-copy" style="margin-bottom:0rem;">
          (c) {{ $studio_config['company']['name'] }} - {{ $studio_config['company']['location'] }} - Server Build: {{ number_format(request_time(), 2, ',', ' ') . ' ms' }} - Full Request Time: <span id="request-time">measuring...</span>
          </span>
```

`app/resources/components-site/website/navigation.view.php:364–373` · `b5d602f252dcb444`

```php
      document.addEventListener('DOMContentLoaded', () => {
          fetchWithTiming(window.location.href, {
              cache: 'no-store',
              headers: {
                  'X-Requested-With': 'XMLHttpRequest',
              },
          }).catch((err) => {
              const target = document.getElementById('request-time');
              if (target) {
                  target.textContent = 'error';
```

## Worked designs for the offline reviewer

All snippets below are proposed contracts or pseudocode. They are not commands to run against a deployment.

### Follow one request across a deployment switch

Suppose request A begins on generation G1. The deployer activates G2 after config boots and before A resolves its article. A should read G1 routes, translations, assets and fragments to completion. Request B, arriving after activation, gets G2. A process-wide singleton would keep G1 too long in a persistent worker. Repeated reads of the live receipt create the opposite problem. Pin the validated result at entry and pass it to consumers.

```php
// Proposed orchestration; null identifies dynamic development mode.
$release = $releases->snapshot($root);
$requestScope = $scopes->open($request, $release);
try {
    return $http->handle($requestScope);
} finally {
    $scopes->close($requestScope);
}
```

For a missing artifact, select the project's recovery behavior before rendering. Switching to G2 halfway through G1's response would defeat the snapshot. Existing mutable source paths also require attention: pinning the receipt alone cannot make an in-place code upload atomic.

### What the compiler should generate

For an explicitly public component inside a fragment, the generated operation should have this shape. The callback below represents compiled view instructions; a compiler implementation must preserve E8's scope. Key inputs are resolved cheaply, before the callback.

```php
echo $fragments->remember($articleKey, static function () use ($articleId, $locale, $articles, $views): string {
    $article = $articles->loadPublished($articleId, $locale);
    return $views->renderPublicArticle($article);
});
// Outside the callback: executed for every authorized request.
echo $forms->renderInquiry($currentRequest);
```

On a miss, the article reader runs once for the producer, renders the component and returns its HTML. On a hit, neither the reader nor component runs. In both cases the form gets the current visitor's state. A component that calls a preload registry while rendering has an additional output. Move its public preload declarations into release metadata before making that component skippable.

### Resolve a French article with an English fallback

```php
// Proposed entry in a deployment-built manifest for the studio site.
'fr' => [
    'pricing-policy' => [
        'source' => 'policies/pricing-policy.en.md',
        'sourceLocale' => 'en',
        'revision' => 'article-revision-17',
    ],
],
```

Resolve the request locale first. Look up the document ID in the trusted manifest. Use the French chrome and mark the fallback article as English. When a French file is published, the French entry changes source and revision; the English page retains its own entry. For an Arabic page with English fallback, set the article's language and direction independently from the page shell. Build both the TOC and search links from the same heading IDs. A search hit for the second of two identical headings must point to the second anchor.

### Prevent duplicate work on a popular miss

```text
get public key
  hit  -> return bytes
  miss -> acquire bounded per-key producer lock
          re-read key after acquiring lock
          if populated: return winner's bytes
          otherwise: render, publish atomically, release in finally
  timeout -> render for this request without overwriting the winner
```

An empty string can be a valid result. Use a distinct miss value. A renderer exception must release the lock and discard partial bytes. A storage write failure can return the completed render for this request while recording the failed write. Review lock expiry during long renders: an expired producer must not overwrite a newer revision. File publication and locking semantics must be established for the actual store; E9 alone does not guarantee them.

### Keep measurement attached to the actual navigation

```js
// Candidate replacement for the second document fetch. Run after responseEnd.
const [navigation] = performance.getEntriesByType('navigation');
if (navigation && navigation.responseEnd > 0) {
    const duration = navigation.responseEnd - navigation.startTime;
    target.textContent = duration.toFixed(2) + ' ms';
}
```

This measures navigation start through receipt of the document. It includes client/network time. For the 29 ms goal, use the PHP request timer through response preparation and record generation, route family and cache outcome. A warm policy trace should have zero Markdown parses and zero corpus builds. An authenticated shortlist trace can still have session and pricing work. If both exceed the target with negligible fragment time, investigate shared bootstrap before adding another fragment.

### Example of an actionable review finding

**Finding:** E5–E7 show that a view-level cache alone cannot prevent provider-side corpus construction. **Proposed owner:** simple-site resolves locale and document identity; the application prepares the public search corpus once per locale and publication revision. **Acceptance:** two documents visited consecutively in French reuse one corpus, their selected sidebar links differ, and fallback search links resolve to the headings actually rendered. **Still unknown:** the milliseconds saved on staging and the share of time spent in bootstrap. Those require a timed request trace.
