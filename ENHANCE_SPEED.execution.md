# Rendering and caching execution checklist

This checklist tracks the current `ENHANCE_SPEED.en.md` requirements, with site-specific presentation owned by each site app per the maintainer's direction.

## Current acceptance status

- Active work covers missing button styles, dynamic development, release preparation and the measured view evaluation cost.
- Staging generation `fa78829d6ab2a1901d8d9ea55eae111b`, PHP 8.5.13 FPM with OPcache, profiling disabled, concurrency one. Home and pricing respectively measured 71.29/175.48/850.82 ms and 85.40/144.95/207.03 ms (median/p95/max, 100 repeated requests each). All 200 exceeded 29 ms. Fresh anonymous sessions after warming measured 78.17/139.04/139.28 and 82.48/138.03/175.84 ms respectively. All 60 exceeded 29 ms.
- All 42 manifest pages returned HTTP 200 on that generation. The browser styling regression keeps visual acceptance open. Dependable UI 0.1.9 CSS and JavaScript returned their expected MIME types.
- Next verification uses an isolated install from tracked files for local edit freshness, followed by staging activation, visual checks, rollback and equivalent benchmarks. Cold worker and authenticated staging coverage remain open.

## Implemented and verified

- [x] One source of truth for shipped runtime packages; package consistency check confirms Composer ships `webkernel/packages` sources.
- [x] Per-request release snapshot, dynamic null mode, worker reset, and atomic activation/rollback behavior. Verified by `tests/rendering/release-snapshot.php`.
- [x] Locale resolved before provider lookup; deployment route manifest covers route precedence and provider paths. `RouteManifestTest.php`: 17 assertions.
- [x] Site-declared document collections, locale fallback, shared heading IDs, search-index reuse, dynamic source edits, and deployment artifacts. Verified by `tests/rendering/document-collections.php` and `document-artifact-builder.php`.
- [x] Fragment compiler and store: lazy producer execution, safe boundary validation, exception/output-buffer cleanup, fail-open write handling, corruption miss, kill switches, profiling, and per-site storage limits. Verified by `webkernel/packages/view/tests/FragmentsTest.php`.
- [x] Home public regions and legal article/index use explicit fragments/artifacts; request smoke confirmed warm hits skip producer work and retain request-specific markup.
- [x] Footer is an independently replaceable app component at `app/resources/components-site/website/footer.view.php`; its Numerimondes markup, CSS, labels, links, and interaction are not in `simple-site`. `navigation.view.php` only composes the site component. Footer timing uses the original navigation and `Server-Timing`; nonce-bearing script remains outside cached bytes. Verified by `tests/rendering/footer-contract.php` and deployed HTTP smoke on `/`, `/policies/pricing-policy`, and `/contact` (200; footer, nonce, and timing content present).
- [x] Deployment artifact retention. Verified by `tests/rendering/generation-retention.php`.
- [x] Current deploy builds config, routes, site routes, documents, then views and publishes the generation receipt last. `./platform deploy:test` passed after the footer component extraction.
- [x] Composer metadata and lockfile validate; dry-run reports no dependency changes.
- [x] Benchmark harness records Server-Timing and TTFB distributions, status/generation, and fragment/document outcomes. Python compilation passed.

## Measurement boundary

- [x] Local PHP built-in server benchmark: 10 repeated-hit samples per route, generation `5b714c33d0328ebff604b0db7db6382c`, profile mode matched observed headers. With profiling on, home server median/p95/max 27.07/224.87/224.87 ms (3/10 above 29); pricing policy 27.61/51.72/51.72 ms (4/10 above). With profiling off, home 21.06/192.60/192.60 ms (2/10 above); pricing policy 34.39/45.67/45.67 ms (8/10 above). These are local diagnostic measurements, not staging acceptance results; outliers also prevent claiming the maximum target.
- [x] Staging repeated-hit sample obtained from `https://staging.numerimondes.com` on generation `77dd5261f325e51ff8cddd02253044a1` using a browser User-Agent (10 valid requests per route; the endpoint returns 403 without it). Profile off: home server median/p95/max 76.66/98.06/98.06 ms; pricing policy 99.27/270.89/270.89 ms. All 20 valid samples exceeded 29 ms. TTFB medians were 313.40 ms and 366.72 ms respectively, including network time.
- [ ] Staging first-miss/cold-node, authenticated, locale/currency, concurrency, profiling-on attribution and an apples-to-apples baseline comparison remain unverified. Repeated-hit staging results already show the 29 ms server-time target is not met, so warming alone cannot establish acceptance.

## Final audit commands

- `php tests/rendering/footer-contract.php`
- `php tests/rendering/release-snapshot.php`
- `php tests/rendering/package-consistency.php`
- `php tests/rendering/document-collections.php`
- `php tests/rendering/document-artifact-builder.php`
- `php tests/rendering/generation-retention.php`
- `php webkernel/packages/simple-site/tests/RouteManifestTest.php`
- `php webkernel/packages/view/tests/FragmentsTest.php`
- `composer validate --no-check-publish`
- `composer install --dry-run --no-scripts`
- `git diff --check`
