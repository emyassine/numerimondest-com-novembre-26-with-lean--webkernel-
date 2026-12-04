# Site-wide rendering and caching architecture — design review (final)

**Status:** offline review of the proposal, followed by the full proposal and all embedded evidence, retained unchanged in substance. Nothing from the original packet has been dropped. Amendments are marked **\[Amended\]**.

**What this document is, and is not.** It is based only on the packet (evidence E1–E11 and the worked designs). I have not inspected a server, run tests or measured a speedup. Every statement below is tagged:

- **\[O\] Observed**: visible directly in an embedded excerpt (evidence ID cited).
- **\[I\] Inferred**: a risk or cost that follows from the excerpts but needs code or a trace outside this packet to confirm.
- **\[P\] Proposed**: a recommended change.

**Layout.** Part 1: Review (findings, answers to the seven questions, amendments, plan, benchmark protocol, missing evidence). Part 2: the proposal, retained in full. Part 3: the framework audit, retained in full. Part 4: embedded source evidence E1–E11, plus E12 (the full footer, supplied after the first review pass). Part 5: worked designs.

---

# Part 1 — Review

## 1.1 Summary of conclusions

1. **A view-level fragment cache is necessary but not sufficient.** On a hit it can skip component construction and, if the provider is restructured, Markdown and corpus work. It cannot skip bootstrap (E2), session/CSRF work (E10), nonce generation (E1/E2) or the provider-before-locale ordering (E5, E6). Those must be fixed first or the 29 ms target is unlikely to be reachable by the view layer alone **\[I\]**.
2. **Two P0 blockers precede any cache work:** which runtime tree ships (E1 vs E2) and a single pinned release snapshot per request (E3).
3. **The proposed `remember(FragmentKey, Closure)` signature should be replaced** by a lookup/publish pair that the compiler can emit inline. This avoids closure scope capture (E8) and lets locking and exception cleanup live in one place **\[P\]**.
4. **The legal-document path is the clearest win** and the clearest correctness risk: article and search corpus are rebuilt in the provider (E7), the provider hard-codes English sources (E7 regex), and it runs before locale is applied (E6).
5. **The footer cannot be inside any shared boundary** as written: it embeds a per-request timer, and the second fetch doubles document requests (E11). With the full markup supplied (E12), the timer turns out to be its only per-request value, so the footer can become fully static: see 1.9.
6. **Estimates:** I give no millisecond estimates. The packet contains two single samples (109.92 ms, 74.19 ms) and no phase breakdown, so any saving would be speculation. Section 1.7 lists the traces that would produce one.

## 1.2 Confirmed findings (with evidence)

| ID | Finding | Type | Evidence |
| --- | --- | --- | --- |
| F1 | The site controller calls `PageDiscovery::find()` and only afterwards `applyLocale($site)`. `applyLocale` is called with `$site` only, so reordering looks mechanically possible. Which providers read locale state while resolving is not shown. | O (order), I (impact) | E6 lines 324–335 |
| F2 | For a provider URL, discovery iterates all pages via `self::pages($site)` before calling `$providerClass::resolve()`. This is the "full lookup" branch. The earlier, cheaper branch is outside the excerpt. | O (loop), I (frequency) | E5 lines 172–193 |
| F3 | The legal provider reads the article, validates the path against `.en.md` only, and re-reads other documents for search, applying company tokens per document. A template-level cache cannot skip this. | O | E7 lines 37–52, 84–99 |
| F4 | The compiled include runs inside a bound closure that calls `extract($data, EXTR_SKIP)` and exposes `$__webkernel_component` and `$__webkernel_engine`. A generated fragment must preserve exactly these bindings. | O | E8 lines 818–837 |
| F5 | `DeploymentLock::read()` does `clearstatcache`, a file read, JSON decode and one `is_dir` per artifact on every call. `artifactDirectory()` calls `read()` again. The call count per request is not measured. A missing artifact triggers `requestSilentRecoveryDeployment` from within a request. | O (behavior), I (count) | E3 lines 42–59, 77–99 |
| F6 | Deploy builds artifacts into a generation directory, then calls `DeploymentLock::publish` last. This ordering supports generation-scoped fragment artifacts. Writers outside the generation and failure cleanup are not shown. | O (order), I (gaps) | E4 lines 69–84, 95–105 |
| F7 | Two HTTP boot paths differ: central reads per-declaration manifests; the site copy reads site configuration, runs `boot` callbacks, boots asset roots and declared route files. Every request pays this, hits included. | O | E1, E2 |
| F8 | `I18nContext::flush()` is called during boot in both trees. The ordering concern is therefore not stale state across requests in the HTTP path but provider-before-`applyLocale` within one request. CLI and other entry points are unverified. | O (flush), I (other SAPIs) | E1 line 136, E2 line 141 |
| F9 | `Csrf::token()` calls `Session::start()` and may write to the session. Any public GET that renders a token becomes session-dependent. | O | E10 lines 22–36 |
| F10 | The footer interpolates `request_time()` at render time and runs a `fetch(window.location.href, {cache:'no-store'})` after `DOMContentLoaded`, so each page view issues two document requests. `request_time()` sampled in the footer excludes work after that point. | O (footer, fetch), I (understatement) | E11 |
| F11 | `Repository::rememberWithWarmth` treats non-null as a hit, runs the callback on a miss, then `put`s, with no lock and no report of write failure. An empty string is a hit, which is correct. Serialization and store configuration are outside the excerpt. | O | E9 lines 588–606 |
| F12 | `View::share('csp_nonce', ...)` is set per request. Any inline script or style that carries the nonce must stay outside shared bytes. | O (sharing), I (usage in templates) | E1 line 129, E2 lines 140–141 |

## 1.3 Answers to the seven questions

**Q1. Work before the view, work removed on a hit, remaining cost.** Before the view starts (E2, E6): preflight, config boot including per-config-file `is_file` and `addDirectory`, security headers and nonce, container scope, site `boot` callbacks, asset and package registries, route-file declaration, view/i18n boot, then `PageDiscovery::find` (with the provider), then `applyLocale`, then `View::resolve(...)->render()`. Removed on a fragment hit: component construction and slot work inside the block. For the legal route, additionally Markdown parsing and corpus construction, but only after the provider is restructured (F3). Still paid on every hit: everything up to and including `applyLocale`, the layout around the fragment, session and CSRF work wherever private children exist, header application and response assembly **\[I\]**. Cross-package changes needed: `simple-site` (reorder, route map), `service-provider` (snapshot), `view` (compiler), `http-runtime` (scope), the app (provider and legal views). Missing evidence: phase timings; `Pipeline.php`; `applyLocale` body; the `pages()` function.

**Q2. Inputs and side effects of candidate fragments.** Resolution points **\[P\]**:

- **Site**: from route resolution (E6 `$site`), before view.
- **Generation**: from the per-request release snapshot (F5, Part 1.5).
- **Locale**: resolved once by `applyLocale`, passed in the request scope.
- **Fallback source and revision**: from the deployment-built document manifest (Part 5 French example); keyed by document ID and page locale.
- **Data revision and variants**: declared per fragment; currency only where converted amounts appear.

Side effects to audit per fragment: `@once`, pushes, sections, asset and preload registration, generated IDs, `View::share`. None can be replayed from HTML.

**Q3. Compiler review and generated PHP.** I could not review `Pipeline.php` (not in the packet). From E8 alone: variables live in the include's scope; generated code that stays inline in that file keeps all bindings with no capture cost. Both approaches below are **\[P\]** and untested.

*Simple fragment, inline conditional with buffering on the miss branch (recommended):*

```php
<?php $__fk = $__webkernel_fragments->key('home.practice-intro'); ?>
<?php if (($__fh = $__webkernel_fragments->lookup($__fk)) !== null): ?>
<?= $__fh ?>
<?php else:
    $__fl = ob_get_level();
    ob_start();
    try { ?>
  <!-- original compiled block, unchanged, same scope -->
<?php
        $__fh = ob_get_clean();
    } catch (\Throwable $__e) {
        while (ob_get_level() > $__fl) { ob_end_clean(); }
        throw $__e;
    }
    $__webkernel_fragments->publish($__fk, $__fh); // never throws; logs write failure
    echo $__fh;
endif; ?>
```

*Component-containing fragment.* Identical wrapper. The block uses `$__webkernel_engine` and `$__webkernel_component` as today because it never leaves the include scope. On a hit, neither the component nor its slots execute.

*Closure variant (as in the proposal):* it would need `use (...)` for every referenced variable plus the two engine bindings, or `get_defined_vars()`, which copies private state on every hit (rejected in the proposal). It also hides `return`, `break` and `continue` semantics inside the closure.

*Rules to enforce at compile time:* reject unmatched `@fragment`/`@endfragment`, nesting, and `return`/`break`/`continue`/`goto` escaping the block. Reject a fragment that opens outside a component tag and closes inside its slot, or the reverse, because slots are deferred and execute in a different order than the source. Report the source file and line.

**Q4. Locale ordering and the single owner.** E6 shows `applyLocale($site)` after `find()`, and it takes no page argument **\[O\]**. Moving it before `find()` looks safe for the controller itself **\[I\]**, but services, projects and package routes may read locale inside their own providers; each must be audited. Owner decisions **\[P\]**: `simple-site` owns locale resolution and passes the result into provider context; the application's single section builder owns heading IDs (used by article, TOC and search); the document manifest owns fallback selection.

**Q5. Eligibility, nesting, tokens, and what a hit skips in the layout.** A parent containing a private child is never cacheable (the hit skips the child). The footer (E11) includes a per-request timer and an inline script; CSRF tokens bind to the session (E10); nonces are per request (E1/E2). A hit in the current layout would skip only component construction of explicitly public regions. It would not skip nav active state, currency controls, shortlist count, footer timing, token fields or nonce-bearing tags. Those need request-time insertion points outside persisted bytes.

**Q6. File artifacts vs request-time population vs warming.**

- *Request-time population:* simplest, needs lock and atomic rename (Part 2 storage section). First visitor to each variant pays a miss.
- *Deployment-built artifacts:* correct for released content that is finite (legal documents × locales, search corpus). Written before `DeploymentLock::publish` (E4), so they ride the generation.
- *Warming:* optional; limit to finite variants (documents × locales). Not whole pages.

Invalidation: generation directory replaced at deploy; mutable data keyed by revision; cleanup after the rollback window; metrics on hit, miss, lock wait, write failure. Rollback is switching to the previous complete generation. APCu is not justified without a profile showing file lookup cost.

**Q7. Deliverable.** Sections 1.4–1.8 below.

## 1.4 Changes recommended to the proposal **\[Amended\]**

1. **Replace `remember(FragmentKey, Closure)`** with `lookup(FragmentKey): ?string` plus `publish(FragmentKey, string): void`, and keep `remember()` as a convenience for hand-written PHP only. The compiler emits the inline form above. Distinguish `''` from a miss by using `null` for a miss.
2. **Keep typed artifacts separate** from the HTML cache: `RenderedArticle` is a versioned JSON artifact `{schema, html, sections}` with validation on read. Do not widen `FragmentCache` to serialize objects.
3. **Snapshot first.** `FragmentKey::generation` must come from the per-request release snapshot, never from a fresh receipt read.
4. **Deployment-built route and document manifest** covering route precedence, duplicates, provider-owned routes, and per-locale document source and revision.
5. **Move locale resolution before provider lookup**; make providers expose cheap identity and metadata first.
6. **Footer exclusion.** No fragment may wrap the footer as written. Superseded in part by 1.9: once the timer is removed, the footer can be one static fragment. Replace the second fetch with `PerformanceNavigationTiming`, and expose server time through a `Server-Timing` response header or a request-end value.
7. **Preload and asset registration** from components inside a candidate fragment must move into release metadata before that fragment is skippable.
8. **Key hygiene.** Include site, generation, effective locale, fragment name, schema version and sorted typed variants; hash for the filename, keep field names for diagnostics.
9. **Lock policy.** Per-key bounded lock, recheck after acquire, render locally on timeout without overwriting a winner, never overwrite a newer revision after lock expiry.
10. **Cache ownership.** Decide whether `webkernel/cache` becomes a declared dependency (it is absent from the inspected lockfile). If it is used, define a data-only payload and a dedicated flush domain.

## 1.5 Site-wide implementation and cutover plan

| Phase | Work | Packages and consumers | Obsolete after |
| --- | --- | --- | --- |
| 0 | Decide the shipping runtime tree; reconcile the five differing files; add a CI byte-equality check of delivered vs reviewed package | `http-runtime`, `service-provider`, `commands`, `simple-site`, `package-assets` | One runtime tree |
| 1 | Per-request release snapshot passed to config, routing, views, HTTP bootstrap | `service-provider`, `http-runtime`, `view`, config, routing | Direct `DeploymentLock::read()`/`artifactDirectory()` calls in request path |
| 2 | Locale before provider; route and document manifest built at deploy; provider identity/metadata split | `simple-site`, `i18n`, app providers (legal, services, projects) | Full `pages()` scan for provider URLs; English-only suffix validation |
| 3 | Legal documents: shared section builder, `RenderedArticle` artifact, search index per site, release and locale | app legal provider and view, search UI | Per-request Markdown and corpus build in provider |
| 4 | `@fragment` compiler support, `FragmentStore` (lock, atomic write, metrics), dev bypass | `view`, new or existing cache package | Closure-only API |
| 5 | Roll out to home, services, catalogue, editorial pages, error pages; migrate contact, account, inquiry to the same composition contract with private producers per request | app views and components | Ad hoc per-page caching if any |
| 6 | Footer timing replacement; instrument phases | `navigation.view.php`, `http-runtime` | Second `fetch` |

**Artifact publication order:** builders write route/document manifest, then search index and article artifacts, then compiled views, then (optionally) warmed fragments, all inside the generation directory; then `DeploymentLock::publish`. Nothing outside the generation may be required by readers; any such file must be inventoried first.

**Rollback:** switch the receipt to the previous complete generation. Keep it through the rollback window. In-flight requests finish on their pinned snapshot. Mutable-data revisions are independent of code rollback; define whether a rollback also reverts data revisions.

**Cutover:** run old and new composition only inside one release for verification, not as a permanent parallel renderer. Migrate every internal caller in the same release and delete superseded paths.

## 1.6 Repeatable benchmark protocol

1. **Fixed conditions:** same staging release and generation, same PHP-FPM, OPcache and profiling flags; record them.
2. **Routes:** every HTML route family, including home and pricing policy.
3. **Variants:** anonymous and authenticated; each supported locale; fallback case; each currency where applicable.
4. **Scenarios:** baseline (no fragment caching), first miss, repeated hits, concurrent misses, node joining cold.
5. **Sampling:** record status, generation, sample count and concurrency. Exclude 403s and error pages as rendering samples. Exclude the footer's duplicate fetch.
6. **Metrics:** median, p95, maximum, and count above 29 ms, reported separately for server duration and for curl TTFB.
7. **Attribution:** phases (bootstrap, discovery, Markdown, search preparation, view render, assembly), plus cache lookup, hit/miss, render-on-miss, write duration, with bounded fragment labels. Assert zero Markdown parses and zero corpus builds on a hit.
8. **Re-run with profiling off** and compare.
9. **Reject a change** if its measurement does not show the targeted exclusive cost decreasing, or if correctness scenarios in Part 2 fail.

## 1.7 Missing evidence and how to obtain it

| Gap | How the maintainer can obtain it |
| --- | --- |
| Phase breakdown of a hit and a miss | Existing opt-in profiling on staging, one trace per route family, warm OPcache |
| `Compile/Pipeline.php`, slot deferral, `@once`/push implementation | Read the file; add compile fixtures for the two generated shapes above |
| `applyLocale`, `I18nContext`, `pages()`, other providers | Read those files; grep providers for `__t`, `I18nContext`, `Config::get('...locale')` |
| Receipt reads per request | Counter in `DeploymentLock::read()` during a staging run |
| `Session::start()` side effects and cookies on anonymous GET | Count session starts and `Set-Cookie` on anonymous routes |
| Where nonces and preloads are emitted in templates | grep for `csp_nonce` and preload registration in layout and components |
| Cache package behavior and whether it ships | Check the production lockfile; read `FileStore` serialization and lock code |
| Route registrations vs inventory | Dump registered routes and diff against the inventory table |
| PHP SAPI, OPcache and storage topology | `php -i` on the deployed SAPI; confirm single or shared host storage |

## 1.8 Example finding retained and extended

The packet's example finding stands: E5–E7 show that a view-level cache alone cannot prevent provider-side corpus construction. Proposed owner: `simple-site` for locale and document identity, the application for the public corpus per locale and publication revision. Acceptance: two documents visited consecutively in French reuse one corpus, their selected sidebar links differ, and fallback search links resolve to the headings actually rendered. Still unknown: milliseconds saved and share of time in bootstrap.

## 1.9 Update after the full footer was supplied (E12) **\[Amended\]**

The maintainer supplied the complete footer markup and script (E12, in Part 4). It sharpens every footer conclusion above. Nothing else in Part 1 changes.

### New findings

| ID | Finding | Type |
| --- | --- | --- |
| F13 | Only one value in the footer varies per request: `request_time()`. The company name, location and the `$nav_items['footer']` links are public. Once the timer is removed, the footer is eligible as one static fragment. Not shown: whether `$studio_config` or `$nav_items['footer']` vary by site, locale or user. If the links or labels are translated, key by site and locale; if the list depends on session or permissions, the footer is not eligible. | O (timer), I (variants) |
| F14 | The inline `<script>` has no `nonce` attribute, while the runtime creates a per-request nonce (E1/E2). If the CSP limits `script-src` to nonces without `'unsafe-inline'`, the script is blocked and "Full Request Time" stays on "measuring...". If it works on staging, the CSP allows inline scripts. Check the `Content-Security-Policy` header and the browser console. | O (no nonce), I (CSP) |
| F15 | Markup defect: one opening `<span class="nm-footer-copy">` and two closing `</span>` tags. Browsers repair it silently. Fix it when the footer moves. | O |
| F16 | `fetchWithTiming` is a global function declared in the footer. Other code may call it: search before removing. It also reads the whole HTML body as text and tries `JSON.parse` on it, then discards the result. | O (global, parse), I (other callers) |
| F17 | The second request is a full page request with `cache: 'no-store'` and an extra `X-Requested-With: XMLHttpRequest` header. It doubles server work per browser page view, including session and CSRF work. Whether the server treats that header differently is not shown. The "Server Build" figure on screen belongs to the first request (the second response is discarded), so it is not inflated by the duplicate; staging load and concurrency may be. | O (request), I (server handling) |
| F18 | "Full Request Time" runs from just before `fetch()` to after the body is read. That is the client-side time of a second request, not of the navigation the visitor made. The label is misleading. | O |
| F19 | The privacy-settings link dispatches an Alpine event (`open-modal`, `nm-privacy-settings-modal`). That behavior is static and safe in shared bytes, but it needs Alpine and the modal to exist outside the fragment. `$item['class']` could carry an active state: verify for footer items. | O (event), I (class) |

### Revised recommendation for the footer

1. **Remove the second fetch.** Report two numbers from the real navigation: document response time from `PerformanceNavigationTiming`, and server duration from a `Server-Timing` response header. Add the header at response preparation, after rendering. E6 shows the `Response` is created from the rendered `$html`, so the controller or the HTTP runtime can set it there. The header must carry no private data, and cache outcome labels must come from a bounded set.
2. **Make the footer one static fragment** `layout.footer`, keyed by site, generation and locale (add variants only if F13 shows the nav items vary).
3. **Script placement.** Option A (preferred if the CSP allows `'self'`): move the script to a released JS asset, registered by the layout outside the fragment. Option B: keep the script outside the fragment with `nonce="{{ $csp_nonce }}"`. A nonce must never sit inside persisted bytes.
4. **Product decisions for the owner.** Whether a public footer should show timing in production at all (if not, ship no script there). Whether the labels "Server Build", "Full Request Time" and "measuring..." should be translated (they are hard-coded English now). Whether to rename "Full Request Time" to "Document response time".
5. **Benchmarks.** curl runs no JavaScript, so it makes one request; browser runs make two until the fetch is removed. Exclude the duplicate from every benchmark.
6. **Expected effect.** Estimate only: the fragment saves the small `foreach` and attribute work for the footer, so its main value is correctness (the timer no longer blocks sharing the layout) and removing one document request per browser page view. No millisecond figure can be claimed without a trace.

### Proposed final footer (replaces E12) **\[Amended\]**

Illustrative and untested. `@fragment` is the proposed directive; the `Server-Timing` header with an `app` metric is a proposed addition.

```blade
<div>
  @fragment('layout.footer')
  <footer class="nm-footer" id="contact" style="margin-top:5rem;">
      <span class="nm-footer-copy" style="margin-bottom:0rem;">
          (c) {{ $studio_config['company']['name'] }} - {{ $studio_config['company']['location'] }} - Server Build: <span id="server-time">n/a</span> - Full Request Time: <span id="request-time">measuring...</span>
      </span>
      <div class="nm-footer-links">
          @foreach ($nav_items['footer'] as $item)
              <a href="{{ $item['href'] }}" class="{{ $item['class'] ?? '' }}" @if ($item['data_open_privacy_settings'] ?? false) x-on:click.prevent="$dispatch('open-modal', { id: 'nm-privacy-settings-modal' })" @endif @if ($item['external'] ?? false) target="_blank" rel="noreferrer" @endif>{{ $item['label'] }}</a>
          @endforeach
      </div>
  </footer>
  @endfragment

  {{-- Request-time insertion point, outside persisted bytes (carries the nonce) --}}
  <script nonce="{{ $csp_nonce }}">
      document.addEventListener('DOMContentLoaded', () => {
          const nav = performance.getEntriesByType('navigation')[0];
          if (!nav || nav.responseEnd <= 0) return;
          const fmt = (ms) => ms.toFixed(2).replace('.', ',') + ' ms';
          const doc = document.getElementById('request-time');
          if (doc) doc.textContent = fmt(nav.responseEnd - nav.startTime);
          const app = (nav.serverTiming || []).find((t) => t.name === 'app');
          const srv = document.getElementById('server-time');
          if (srv && app) srv.textContent = fmt(app.duration);
      });
  </script>
</div>
```

If the header is absent, "Server Build" shows "n/a" instead of a wrong number. The duplicate `</span>` is gone and `fetchWithTiming` is removed (confirm first that nothing else calls it).

### What a cache hit now skips in the footer

On a hit: the `foreach`, attribute building and escaping for the footer links, and component construction if the footer is a component. Still per request: the nonce attribute, the script's data (read from the browser's own timing entries), and everything in bootstrap, session and CSRF handling (E2, E10).

## 1.10 Multi-site and reusable packages **\[Amended\]**

numerimondes.com is the first site, and at least four more will be built on the same reusable packages. Everything in this document that is specific to numerimondes is an example from that site, not a package contract: `legal.article`, `pricing-policy`, `LegalDocumentPageProvider` (under `app/`, E7), the `nm-studio` config and the `nm-footer` CSS classes (E7, E11). The design must therefore hold for any site, with fast pages by default and dynamic pages wherever a site needs them. These points are **\[P\]** unless marked otherwise.

1. **Two layers.** Packages hold the generic machinery: release snapshot, fragment lookup and publish, `@fragment` compiler support, route and document manifest builder, locale resolution, section builder, lock and metrics. Each site's app holds content, config, providers and views. A package must not mention a site, `nm-`, legal documents or pricing.
2. **Fragment names carry an owner.** Use `<owner>.<name>`: the package name for package-owned fragments (for example `simple-site.footer`), a site-chosen prefix for site-owned ones. The key already includes the site ID (Part 2 `FragmentKey`), so the same name in two sites cannot collide. Validate the name pattern at compile time and reject a duplicate name inside one template, with file and line.
3. **Site identity comes from registration, not from the request.** Take the site ID from the site registration and the canonical origin and prefix from its config. Never derive either from the Host header.
4. **Make the document contract generic.** Replace `LegalDocuments` with a site-neutral `DocumentCollection` contract keyed by collection ID (`legal` for numerimondes; `blog`, `help` or others elsewhere): `renderArticle(collection, documentId, pageLocale)` and `searchIndex(collection, pageLocale)`. Supported locales and the fallback come from the site's config, so the hard-coded `.en.md` check in E7 disappears. The section builder has one owner in the package.
5. **One declaration per site, validated at deploy.** Each site declares supported locales and fallback, currencies, document collections, canonical origin, cache policy (on or off, maximum TTL, storage budget) and optional warm-up list. A site with no declaration renders fully dynamically, which is the safe default.
6. **Partition storage per site.** Use `<generation>/fragments/<site>/`, with locks scoped per site. Eviction, size limits, metrics, purge and a kill switch then work per site without touching the others. Whether sites share a host, PHP-FPM pool or disk is not in the packet; it decides how far noisy-neighbour effects matter.
7. **Release and package impact.** A shared package change can affect every site that uses it. Keep an inventory of which site consumes which package revision, and let the generation hash include those revisions so a package change invalidates only the sites that depend on it. This raises the stakes of the P0 runtime question (Part 3): with five or more sites, two diverging runtime trees multiply the risk. Use one source of truth and run the byte-equality CI check per site.
8. **Dynamic when needed.** Dynamic stays the default; each fragment is an explicit opt-in. A mostly dynamic site (accounts, dashboards, forms) declares few or no fragments and still uses the same composition contract, with private producers evaluated per request. Mutable public data uses revision keys, and a TTL only where the data owner accepts the staleness. A per-site and per-fragment switch turns caching off without a code change or a URL change.
9. **Shared chrome takes site values as input.** The footer in 1.9 is a simple-site component (`simple-site.footer`). Company name, location, links and whether to show timing must arrive as props or site config. The `nm-` prefix and `nm-studio` config are numerimondes-specific; whether the package keeps a neutral prefix or a per-site prefix setting is a decision for the owner.
10. **Budgets and measurement per site.** The 29 ms target was set for numerimondes. Each new site sets its own budget and runs the same benchmark protocol (1.6) on its own staging release. Metrics carry bounded `site` and `fragment` labels.

### Onboarding checklist for a new site

1. Register the site: ID, canonical origin, prefix.
2. Declare locales and fallback, currencies and document collections.
3. Inventory routes per family with the coverage table in Part 2, and list private inputs (sessions, CSRF, nonces, permissions).
4. Choose a few substantial fragments; leave everything else dynamic.
5. Build, then run the acceptance scenarios in Part 2 and the benchmark in 1.6.
6. Enable caching for the site only after the scenarios pass, with its kill switch ready.

### Missing evidence for the multi-site design

| Gap | How the maintainer can obtain it |
| --- | --- |
| How sites are registered today (the `$site` array seen in E5/E6 has at least a `prefix`) | Read the site configuration loader and list the keys each package reads |
| Which packages already read `nm-*` config or classes | Search the packages for `nm-studio`, `nm-` and hard-coded locale suffixes |
| Whether sites share a host, PHP-FPM pool and runtime storage | Check the deployment topology and storage paths per site |
| Whether sites deploy together or separately | Check the release procedure and the receipt location per site |

## 1.11 Ownership in webkernel packages, and staying dynamic **\[Amended\]**

Two decisions from the maintainer, now part of the design: (a) every mechanism lives in a reusable `webkernel/packages` package, and the site apps only hold content, config and thin glue; (b) the site must stay as dynamic as PHP allows, with invalidation that happens automatically. Consolidated by the maintainer: fragment caching, site chrome and document collections all live in simple-site. Existing packages seen in the packet (`cache`, `view`, `simple-site`, `service-provider`, `i18n`, `http-runtime`, `commands`).

### Rule for where code goes

If two sites would write the same code, it belongs in a package. If only content, labels or settings differ, it is site config. The names `legal.article`, `LegalDocumentPageProvider`, `nm-studio` and `nm-footer` become, in the package, a generic collection called `legal` (or `blog`, `help`, ...), a generic provider base class, site config and a configurable CSS prefix. The numerimondes site keeps only its own collection config, content files and view skin.

### Package map **\[P\]**

| Mechanism | Owning package | What stays in each site |
| --- | --- | --- |
| `@fragment` directive and inline hit/miss code (Part 1, Q3) | `simple-site`, registering the directive through the declared view directives mechanism (E1/E2). `view` changes only if its directive API cannot express a paired, capturing directive (unverified) | Fragment names and boundaries inside its own templates |
| Fragment store: lookup, publish, atomic write, per-key lock, metrics, data-only payload | `simple-site`, as a small store of its own with no dependency on `cache` (it is absent from the inspected lockfile, Part 3 P1, and its file store serializes values, E9) | Cache policy in the site declaration |
| Per-request release snapshot | `service-provider` (owner of `DeploymentLock`, E3), consumed by `http-runtime` | Nothing |
| Request scope: site, locale, snapshot, nonce; `Server-Timing` header | `http-runtime` | Nothing |
| Locale resolved before providers; clearing of static locale state | `simple-site`, with `i18n` | Supported locales and fallback in the site declaration |
| Route and document manifest, built at deploy as one more builder (the mechanism in E4) | `simple-site` | Route declarations and provider classes |
| Document collections: Markdown, fallback selection, heading IDs, `RenderedArticle`, search index | `simple-site`, with collections listed in its config | The collection entries in config, content files, wording |
| Shared chrome such as the footer from 1.9, taking site values as input | `simple-site` components | Company data, links, CSS prefix, whether timing is shown |
| CSRF, session, nonce | existing packages, unchanged | Nothing |

The provider base class in `simple-site` should expose cheap identity and metadata first and run expensive work lazily (Part 2, worked example), so every future site gets that behavior by extending it.

### Consolidation in `simple-site` **\[Amended\]**

Decision: no separate `documents`, `site-shell` or fragment-cache package. They become parts of `simple-site`, and collections are simply listed in its config. Reasons: the site flow already passes through `simple-site` (E5, E6), so locale, document identity, fragments and chrome share one request context; one package means one release to reconcile with the P0 runtime question; and a new site gets everything by declaring it.

Illustrative collection declaration in the site's `simple-site` config. The key names are not verified against the existing config shape, and it generalizes the `legal-documents.documents` entries seen in E7 (a `content` path and a `company_tokens` flag per document):

```php
'collections' => [
    'legal' => [
        'directory'      => 'content/legal',   // <id>.<locale>.md
        'locales'        => ['en', 'fr', 'ar'],
        'fallback'       => 'en',
        'company_tokens' => true,
        'search'         => true,
    ],
],
```

The old per-site legal config and `LegalDocumentPageProvider` are removed in the same change, not kept beside the new path.

Trade-offs to accept knowingly:

- `simple-site` grows. Keep clear internal namespaces (fragments, collections, shell) so any part can be split out later without changing its public API.
- A site that is not built on `simple-site` would not get these features. All the sites mentioned so far appear to use it, but that is an inference.
- The fragment store duplicates a little of what the `cache` package does (atomic write, lock). That is deliberate: it avoids a new dependency and keeps the stored payload data-only. If `cache` later becomes a declared dependency of every site, the store can delegate to it.

### Staying dynamic: nothing is blocked, nothing needs a manual purge **\[P\]**

Caching must be an optimization on top of dynamic PHP, never a second source of truth. E3 already shows this shape: with no deployment receipt the runtime falls back to dynamic mode. The design keeps that property in every mode:

1. **Fail open.** Any missing, unreadable or corrupt cache entry, a full disk, a lock timeout or a disabled cache means a normal render. Deleting the whole fragment directory at any moment is safe and gives the same output.
2. **Content changes show up without a deployment.** In dynamic mode, a fragment's key includes a fingerprint of the files it depends on: its template, the Markdown or translation files it reads, and declared includes. Editing a file changes the fingerprint, so the next request misses and re-renders. Deployed mode uses the generation instead, which replaces per-request file checks. The cost of the fingerprint (stat calls per hit) is not measured; collect the dependency list at compile time and memoize it per request.
3. **Data changes invalidate themselves.** A fragment declares the data it depends on (for example `catalogue`, `fx-rates`). Each dependency has a revision token advanced by its writer, in the same code path that saves the data. The key includes the current tokens, so a changed revision means a different key and the old entry is simply never read again. No purge call is needed. One small read of each token per request, memoized, is the expected cost.
4. **Old entries clean themselves up.** Expire unreferenced entries by age and per-site size budget, so stale keys cannot accumulate.
5. **Private content stays live inside cached pages.** Private children (forms, tokens, nonces, shortlist, account state) keep request-time insertion points, so a mostly cached page is still dynamic where it matters.
6. **Escape hatches, no redeploy.** Switches per site and per fragment; a bypass for authorized previews so editors see unpublished changes; development bypass by default (Part 2); and a `cache:clear` command that accepts a site or a name prefix.
7. **Never a hard dependency.** If the receipt, a manifest or a token cannot be read, the request still renders dynamically and records the failure.

### Authoring rule: a plain `@fragment` is enough **\[Amended\]**

A template author writes only `@fragment('name')` ... `@endfragment`. Nothing else is required, and nobody hand-hashes inputs in a template. Site, generation (or file fingerprint in dynamic mode), effective locale and the declared data revision tokens are added by the engine.

```blade
@fragment('simple-site.footer')
    ...
@endfragment
```

Why a hand-built variant list such as `['links' => hash('sha256', json_encode($nav_items['footer'])), 'company' => hash(...)]` is the wrong design:

1. **It defeats the purpose.** `$nav_items` and `$studio_config` are built before the fragment starts, and the `json_encode` plus `sha256` runs on every request, hit or miss. A hit would pay for the producer plus the hashing, which is the opposite of "a cache hit skips its producer" (Part 2).
2. **It is manual and easy to get wrong.** A forgotten input means stale or wrong output; a wrong input means no sharing.
3. **It is unnecessary here.** The company data and footer links come from config and released files, which the generation (deployed) or the file fingerprint (dynamic mode) already covers.

Where an input really does vary per request on public data (for example a currency), it is declared once at the source: the data owner exposes a revision token, or the fragment lists a validated named variant from a registered set (Part 2, item 5 of Locale, files and invalidation). It is never a hash computed in the template. If `$nav_items` turns out to depend on session or permissions, the footer is not eligible (1.9, F13), and the answer is to keep that part dynamic, not to hash it.

### Delivery order: benefit from the first release, built in the right place

Build each piece directly in its package with numerimondes as the first consumer. Do not create temporary app-level copies. The order below is by expected value and risk; the ordering is an estimate, and no millisecond saving is claimed without a trace.

| Step | Change | Package | Benefit from this step |
| --- | --- | --- | --- |
| 1 | Remove the second footer fetch; add `Server-Timing` (1.9) | `http-runtime`, footer component in `simple-site` | One document request fewer per browser page view; correct timing numbers for every later measurement |
| 2 | Resolve locale before the provider (F1) | `simple-site` | Correct localized provider work; prerequisite for steps 3 and 4 |
| 3 | Document collections from `simple-site` config, with file-fingerprint caching of article and search index | `simple-site` | Legal pages stop re-parsing Markdown and rebuilding the corpus on every request, and work automatically in dynamic mode |
| 4 | Route and document manifest at deploy | `simple-site` | Provider URLs stop enumerating all pages (F2) |
| 5 | Per-request release snapshot | `service-provider`, `http-runtime` | Consistent code and fragments across a deployment; fewer receipt reads |
| 6 | `@fragment` and the fragment store | `simple-site` (plus `view` only if the directive API requires it) | Reusable public blocks on every site, with data-token invalidation |
| 7 | Onboarding of the next sites by declaration | `simple-site` config | New sites get all of the above by declaration |

Each step must pass the acceptance scenarios in Part 2 for the sites that use it. A step that fails its measurement is reverted, not patched around (Part 3 review deliverable).

### Missing evidence for this section

| Gap | How the maintainer can obtain it |
| --- | --- |
| What the existing `cache` package's `FileStore` does about locking, atomic writes and deserialization | Read `FileStore` and the lock classes in the central tree |
| Whether the `view` directive API can express a paired, capturing directive such as `@fragment` | Read how directives are declared and compiled in `view` (the `webkernel_view_directives` declarations, E1) and in `Pipeline.php` |
| How often file stats cost on the target storage | Time `stat` calls on the staging disk under load |
| Which data owners can advance a revision in their write path | List the writers for catalogue, prices and currency rates |

---

# Part 2 — Proposal (retained in full)

## Site-wide rendering and caching architecture

**Status: final design, reviewed in Part 1 and updated with the full footer markup (E12).** The goal is to render public content once per valid variant while preserving the current UI, localization, access checks and per-request behavior. The scope is the entire site, including shared layouts, page providers, public routes, forms and authenticated surfaces. The two staging observations below motivated this work. They do not define its scope.

**Backward compatibility is not a requirement.** The review may replace the current compiler, provider APIs, view syntax and artifact formats where warranted. Migrate all internal callers together and remove superseded paths. Do not introduce compatibility adapters or permanent parallel renderers. Preserve product behavior, accessibility, authorization and localization as acceptance criteria.

### Target request lifecycle and ownership

1. **Deployment** builds a release manifest identifying routes, providers, supported locales, dependency revisions and render boundaries. Validate declarations before activation. The compiler must report an invalid boundary with its source file and line. Publish compatible code, templates and artifacts together. Rollback means switching to a complete previous release.
2. **Request entry** resolves the site, route, authorization requirements and effective locale. The runtime supplies this context to providers and views. A route that needs private data performs its access checks on every request.
3. **Rendering** composes released public fragments, revision-dependent public fragments and request-scoped content. Resolve public data lazily inside its boundary so a cache hit skips its producer. A private child needs its own request-time insertion point outside any persisted bytes. Keep the request context and response headers under the HTTP runtime's control.
4. **Invalidation** belongs to the publisher of each dependency. A deployment replaces release artifacts. A catalogue or translation publication changes its revision. A session change is visible on the next authorized request. Record which writer advances each revision and what happens on failure.
5. **Operations** owns the release switch, warmup policy, storage limits, hit/miss metrics and latency reports. Define what happens when a node joins cold, an artifact is unavailable or a deployment rolls back during traffic.

### Coverage required for the review

During implementation, inventory registered routes, provider-generated paths, layouts, shared components, error responses and mounted applications. For each family identify the data owner, public variants, private inputs, invalidation event, security checks and timing budget. Reconcile the inventory with actual route registrations before sign-off.

| Surface | Public work that can be reused | Work whose lifetime requires explicit handling |
| --- | --- | --- |
| Home, about, projects and other editorial pages | Released copy, translated headings, published project content | Active route, asset registration and interactive forms on detail pages |
| Services, catalogue and pricing | Published offering descriptions and revisioned price data | Currency, rate revision, personalization and shortlist state |
| Legal documents, policies and search | Localized Markdown, headings and the public search corpus | Locale fallback, active navigation and unpublished documents |
| Contact, inquiry, shortlist and account | Shared public chrome and explanatory text | Permissions, session state, submitted fields, one-time messages and CSRF tokens |
| Layout, settings, navigation and errors | Stable labels, structure and public links | Request-specific headers, nonces, currency controls, selected state and status codes |
| API, downloads, redirects and mutations | Use the route's own HTTP contract where applicable | Preserve method handling, authorization, response headers and side effects. Record these routes in the inventory even when HTML composition does not apply. |

**Offline review basis and rules (applied in Part 1).** You have this document only. The source paths are provenance for the maintainer. Use the embedded source excerpts and worked examples below for your review. Distinguish observed behavior, inferred risks and proposed changes. Cite an evidence ID for every source-level finding. If a claim needs code or measurements outside this packet, identify the missing observation and how the maintainer could obtain it. Do not claim to have inspected a server, run tests or measured a speedup.

### Why these requests currently cost time

| Source in this checkout | Behavior to account for |
| --- | --- |
| Front controller (`public/index.php`) and HTTP runtime (`webkernel/packages/http-runtime/src/Http.php`) | A normal page request boots services, applies response headers and passes through CSRF handling and routing. Fragment hits still pay for this work. Keep lookup inside the authorized rendering path. |
| Simple-site controller (`webkernel/packages/simple-site/src/Http/SiteController.php`) | Calls `PageDiscovery::find()` before `applyLocale()`, then calls `View::resolve(...)->render()`. Locale-sensitive provider work must happen after locale resolution. Audit other providers before changing call order. |
| Page discovery (`webkernel/packages/simple-site/src/Site/PageDiscovery.php`) | For a provider URL without a matching template file, lookup can enumerate pages and then call the provider. Measure this separately from rendering. A deployment-built route-to-document map may help if discovery dominates. |
| Legal provider (`app/src/Studio/Site/LegalDocumentPageProvider.php`) | Reads a document, expands configured company tokens, then reads documents again to produce the search entries. Today the content path validation explicitly requires an English Markdown suffix. Caching only the final article markup leaves this upstream work intact. |
| Legal detail view (`app/resources/views/pages/legal/document.inc.view.php`) | Derives section anchors, renders Markdown, and consumes the sections in the mobile subheader and desktop rail. The provider independently generates anchors for search results. |
| Compiled view artifacts (`webkernel/packages/view/src/Deployment/ViewArtifactBuilder.php`) and view engine (`webkernel/packages/view/src/Engine.php`) | Compiled PHP avoids parsing templates on each hit. Executing that PHP still renders nested components and slots. The proposed HTML cache is an additional layer. |
| Footer (`app/resources/components-site/website/navigation.view.php`) | “Server Build” samples elapsed PHP time during rendering. “Full Request Time” currently measures a second fetch of the same URL after DOMContentLoaded, with browser caching disabled. This doubles document requests in that flow. Use the original navigation timing for browser reporting and exclude the duplicate from benchmarks. |

The reported staging samples were 109.92 ms for the pricing policy and 74.19 ms for home at the footer. They are individual observations. The target is **29 ms server time**. Record cache hits, cold misses and total server duration separately before attributing a saving to the view layer.

### Decide what can be shared

A fragment is eligible when two authorized requests with the same declared inputs can receive identical public bytes. Follow the data through helpers, child components, slots and provider calls. A database read can supply cacheable public content if the data has a reliable revision. A template with no database reads can still depend on a session.

| Inputs that determine the output | Proposed lifetime | Examples and boundary |
| --- | --- | --- |
| Released code, config, files and translations | Deployment generation | Public article, home copy, fixed navigation labels. Include the site and effective locale. |
| Mutable public data | Published revision, or a bounded TTL justified by acceptable staleness | Catalogue prices, currency rates. Include validated currency when the output contains converted amounts. Agree on tolerated staleness with the data owner. |
| Session, identity, permissions, submitted values or secrets | Render for this request | Shortlist count, account status, CSRF fields, one-time messages and CSP nonces. |
| Mixed content | Split at the first private or independently changing child | Render public article bytes beside a fresh form. Keep active navigation, selected currency and timing outside a shared static wrapper unless their public variants are explicitly modeled. |

Dynamic is the default. Start with a few substantial fragments. Caching each heading, paragraph or icon individually can cost more in lookups than it saves. Device width normally belongs in responsive CSS and does not require a cache variant.

### Proposed view contract

The following signatures and directive are **illustrative APIs**. Evaluate these signatures against the target lifecycle and all site consumers. Propose replacements when the existing abstractions force eager work or hide dependencies. **\[Amended\]** See Part 1, section 1.4 item 1: replace the closure-based `remember()` with `lookup()` plus `publish()` and emit the inline conditional form.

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

**Review the compiler before choosing closure syntax.** Pipeline (`webkernel/packages/view/src/Compile/Pipeline.php`) defers slots, tokenizes PHP, then processes components, statements and echoes in inline HTML. A generated closure needs the original view variables, engine bindings and slot context. Copying every variable via `get_defined_vars()` on every hit would add cost and capture private state. A generated conditional around the existing block with output buffering on the miss branch is another implementation of the same lazy contract. Check scope, exception cleanup and nested buffer depth for both. Reject unmatched directives at compile time. For the first version, reject nested fragments and control flow that exits a capture early unless semantics are explicitly supported.

A cached block must be safe to skip. Inspect `@once`, pushes, sections, hooks, asset/preload registration, generated IDs and component slots. HTML alone cannot replay changes to engine state. Move required registration outside the boundary or mark the fragment ineligible. Check multiple instances in the same response for duplicated IDs, styles and missing scripts. Do not cache a parent containing a dynamic child: a parent hit would skip that child too.

### Locale, files and invalidation

1. Resolve the site and effective locale against configured supported locales. Use the same result for `__t()`, Markdown selection, search and the document language. A raw Accept-Language header, cookie value, URL or query string is unsuitable as a cache key.
2. Use a stable document ID such as `pricing-policy`. Select `pricing-policy.fr.md` for French and use the configured fallback when absent. Resolve only registered document paths within the content directory. Define what happens if neither file exists using the existing missing-document behavior.
3. Record the requested page locale and selected source locale. A French page with an English fallback article still has French interface labels. Arabic may also change direction and heading anchors. Preserve language and direction metadata wherever the current design requires it.
4. For released files, a generation-scoped document manifest can record the selected source and its revision for each supported locale. A new generation invalidates translations, templates, included files, layout dependencies and company token changes together. A newly supplied French file replaces the English fallback at the next deployment. If editors can publish outside deployment, invalidate all locales that depended on the old fallback and refresh the affected search index on publication.
5. Sort named variants and encode typed values unambiguously before hashing the key. Keep the original field names for diagnostics. Include site prefix or canonical origin if these can vary within a site and affect links. Prefer configured canonical values. Limit variants to registered IDs, locales and currencies.
6. In development, bypass persistent fragment reuse by default so view and translation edits appear immediately. Under deployment, use the active immutable generation throughout the request. Missing generation or unavailable storage should fall back to ordinary rendering.

### Worked example — a multilingual document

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

### Storage, concurrency and operations

- First candidate: files outside the document root, under a deployment generation in runtime storage. Use hashed filenames, restrictive ownership and data-only reads. Evaluate APCu only if profiling finds file lookup expensive and the target PHP-FPM environment supports it.
- Write to a temporary file in the destination directory and rename atomically. Distinguish an empty cached string from a miss. Never publish a partial buffer or an exception response. Invalid or unreadable entries are misses. A write failure should still return the successfully rendered response.
- Serialize concurrent misses per key, recheck after acquiring the lock, and bound waiting. A worker unable to acquire the lock may render for its own request. Keep locks local to a generation. Verify filesystem locking and rename semantics if storage is shared across hosts.
- Partition by deployment and schema version. Switch generations atomically with the existing deployment receipt. Retire old files according to the rollback window and allow in-flight readers to finish. For multiple nodes, document how each node receives the same release and mutable-data revision.
- Keep authorization and request checks ahead of reuse. Internal fragment caching does not authorize shared HTTP caching of the assembled response. Preserve response headers, cookies and per-response nonce handling. Never store personalized HTML, form drafts, tokens, private search entries or request headers in a shared fragment or in cache diagnostics.

### Measurement and acceptance

Benchmark every HTML route family on the same staging release and PHP configuration. Include home and the pricing policy for comparison with the reported baseline. Exercise anonymous and authenticated traffic, supported locales and currency variants where applicable. Record response status, generation, sample count, request concurrency and any profiling flags. Compare baseline, first miss and repeated hits. Report median, p95, maximum and count exceeding 29 ms. A median below target does not establish a maximum below target. A 403 or an error page is not a rendering sample.

Use existing request and view profiling to attribute time to bootstrap, provider discovery, Markdown, search preparation, view rendering and assembly. Instrument cache lookup, hit/miss, render-on-miss and write duration with bounded fragment labels. Confirm that on a hit both Markdown parsing and index rebuilding have zero calls. Measure again with profiling disabled. Curl TTFB includes network time and is a separate number from server duration.

| Scenario | Acceptance condition |
| --- | --- |
| First render and repeat request | Same visible content, markup semantics and links. Repeat skips expensive producers. An intentionally dynamic footer timing can differ. |
| French, English, Arabic and missing translation | Each request sees the correct locale, direction, labels, fallback article and search results. Switching locales in either order does not reuse another variant. |
| Anchor consistency | Desktop TOC, mobile TOC and search resolve to the same headings, including duplicates and headings in translated files. |
| Different sessions and users | Shared content matches. Private state, shortlist counts, CSRF tokens, CSP nonces and submitted fields remain request-appropriate. |
| Deploy, rollback or catalogue update | The expected generation or data revision becomes visible, including newly introduced translations. Removed content cannot be served by obsolete keys. |
| Concurrent misses, renderer exception, disk full or corrupt entry | Healthy requests receive complete responses. A failed write or render cannot replace a valid entry with partial output. |
| Development edits and cache disablement | Editing a Markdown file or template shows the new content. Disabling fragment caching restores normal rendering without changing a URL. |

### Review questions (answered in Part 1)

1. Trace representative routes using the embedded evidence below; identify missing evidence explicitly. Which work happens before the view starts, which work disappears on a hit, and what does the common HTTP and rendering path still cost? Identify changes needed across package boundaries.
2. Identify every input and side effect of each candidate fragment. Show where tenant/site, deployment, locale, fallback source, data revision and any additional public variants are resolved.
3. Inspect Webkernel variable extraction, deferred slots, nested components, output buffers and exception handling. Show the generated PHP for one simple fragment and one component-containing fragment, with both execution paths.
4. Verify how locale is established before provider resolution. Review whether changing that ordering affects services, projects or package routes. Choose one owner for heading IDs and fallback selection.
5. Review shared-cache eligibility, unsafe nesting, authorization boundaries and the lifecycle of security tokens. Explain what a cached hit would skip in the current layout.
6. Compare file artifacts, request-time fragment population and optional deployment warming on this host. Specify invalidation, cleanup, observability and rollback behavior.
7. Return a review with file and line references, confirmed findings, changes recommended to this proposal, a site-wide implementation and cutover plan listing affected packages, consumers, obsolete APIs to remove, artifact publication order and rollback procedure and a repeatable benchmark protocol. Mark estimates as estimates. Implementation and rollout follow review.

*(Answered in Part 1, sections 1.3–1.7.)*

---

# Part 3 — Framework audit beyond the view compiler (retained in full)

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

---

# Part 4 — Embedded source evidence (retained in full)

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

### E12. Full footer markup and script (added after the first review pass)

Supplied by the maintainer as the complete footer block of `app/resources/components-site/website/navigation.view.php`. No line range or fingerprint was given, so this is not an exact-range excerpt like E1–E11. It contains the two E11 ranges and everything between and after them.

```php
<div>
  <footer class="nm-footer" id="contact" style="margin-top:5rem;">
      <span class="nm-footer-copy" style="margin-bottom:0rem;">
          (c) {{ $studio_config['company']['name'] }} - {{ $studio_config['company']['location'] }} - Server Build: {{ number_format(request_time(), 2, ',', ' ') . ' ms' }} - Full Request Time: <span id="request-time">measuring...</span>
          </span>
      </span>
      <div class="nm-footer-links">
          @foreach ($nav_items['footer'] as $item)
              <a href="{{ $item['href'] }}" class="{{ $item['class'] ?? '' }}" @if ($item['data_open_privacy_settings'] ?? false) x-on:click.prevent="$dispatch('open-modal', { id: 'nm-privacy-settings-modal' })" @endif @if ($item['external'] ?? false) target="_blank" rel="noreferrer" @endif>{{ $item['label'] }}</a>
          @endforeach
      </div>
  </footer>

  <script>
      async function fetchWithTiming(url, options = {}) {
          const start = performance.now();
          const response = await fetch(url, options);

          if (!response.ok) {
              throw new Error(`HTTP ${response.status}`);
          }

          const raw = await response.text();
          let data = raw;

          try {
              data = JSON.parse(raw);
          } catch (_err) {
              // Keep raw text when response body is HTML or plain text.
          }

          const durationMs = (performance.now() - start).toFixed(2).replace('.', ',');
          const target = document.getElementById('request-time');

          if (target) {
              target.textContent = `${durationMs} ms`;
          }

          return data;
      }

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
              }
              console.error(err);
          });
      });
  </script>
</div>
```

---

# Part 5 — Worked designs (retained in full)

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

**\[Amended\]** Same contract, inline form without a closure (see Part 1, Q3). The article load and render sit in the miss branch; the inquiry form stays outside every fragment:

```php
<?php $__fk = $__webkernel_fragments->key('legal.article', ['doc' => $articleId]); ?>
<?php if (($__fh = $__webkernel_fragments->lookup($__fk)) === null):
    $__fl = ob_get_level(); ob_start();
    try {
        $article = $articles->loadPublished($articleId, $locale);
        echo $views->renderPublicArticle($article);
        $__fh = ob_get_clean();
    } catch (\Throwable $__e) {
        while (ob_get_level() > $__fl) { ob_end_clean(); }
        throw $__e;
    }
    $__webkernel_fragments->publish($__fk, $__fh);
endif; echo $__fh; ?>
<?= $forms->renderInquiry($currentRequest) /* every request */ ?>
```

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
