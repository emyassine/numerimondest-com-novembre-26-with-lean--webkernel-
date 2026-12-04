# Rendering and caching execution checklist (current specification)

- [x] Footer: remove duplicate document fetch; report navigation and `Server-Timing`; correct markup. Evidence: `tests/rendering/footer-contract.php` passes.
- [x] Pin one release receipt per request/root, including null dynamic mode; reset for persistent workers. Evidence: `tests/rendering/release-snapshot.php` passes activation, rollback, dynamic null, worker reset and build bypass.
- [x] Resolve locale before provider lookup; introduce deployment route manifest and dynamic fallback. Evidence: `tests/simple-site/tests/RouteManifestTest.php` passes 17 assertions.
- [ ] Single package source of truth and delivered byte equality for all changed runtime packages; remove undeclared/obsolete package dependencies. Removed the standalone documents and fragment-cache Composer requirements; still auditing runtime/package origin.
- [ ] Fragment compiler/store: correct lazy semantics, safe invalid-boundary rejection, dynamic freshness, per-site budget/cleanup, metrics, switches and full route integration.
- [ ] Generic document collections: locale/fallback, shared heading IDs, validated typed article artifacts and reusable search index; remove app-specific provider path.
- [ ] Route/document build validation, publication ordering, rollback/cold-node behavior, all actual route consumers and package declarations.
- [ ] Full functional acceptance: locale/fallback/anchors, session isolation, concurrency/errors/corrupt cache, dev edits/cache disable, deployed generation/rollback.
- [ ] Measurement/benchmark harness and final independent repository audit; report only measurements actually obtained.

