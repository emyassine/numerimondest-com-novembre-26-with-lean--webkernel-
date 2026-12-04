# Rendering and caching execution checklist

This checklist tracks the current `ENHANCE_SPEED.en.md` requirements, with site-specific presentation owned by each site app per the maintainer's direction.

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
- [ ] Staging benchmark matrix (cold miss, repeated hit, authenticated/locales/currency, concurrency, cold node, profiling off) remains unverified because no staging endpoint/runtime was available in this workspace. Do not treat the local benchmark as meeting the 29 ms staging criterion.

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
