# ENHANCEMENTS — Webkernel development experience, deployment, rendering and performance

Authoritative specification. Its current contents supersede all earlier conversational instructions.

- Historical provenance (use only for requirements that remain applicable, do not blindly reimplement superseded proposals): `/home/yassine/Docs/_numerimondes.com-light/ENHANCE_SPEED.en.md`
- Persistent execution checklist (this file): `/home/yassine/Docs/_numerimondes.com-light/ENHANCEMENTS.execution.en.md`
  - If it does not exist, create it. Seed it from the existing checklist (`ENHANCE_SPEED.execution.md`) so verified work is carried over, not redone.

You are taking over an ongoing implementation from an agent that repeatedly terminated before finishing. Your responsibility is the complete working result.

---

## 0. Recover existing work

- Read this specification entirely.
- Locate the existing execution checklist(s) and reconcile them with this specification.
- Inspect the working tree including uncommitted changes.
- Preserve valid existing work. Do not reset the tree. Do not restart the architecture. Do not repeat completed work.
- Do not trust a "complete" mark: verify against actual code and meaningful test evidence.
- Correct incomplete or incorrect implementations; follow current requirements where they changed.

---

## 1. The maintainer's workflow

1. Work on the website locally.
2. Send changes to source control.
3. When content, appearance, interactions and rendering are satisfactory, run `./deploy.sh` (staging or production).

No additional manual operational step may be introduced because of compilation, caching, locking, package discovery, asset publication, document artifacts or deployment generations. The infrastructure must make this workflow faster and more reliable, not more complicated.

The website must display its correct, complete, current result: during local development, before deployment, after changes to PHP / Blade / CSS / JS / Markdown / translations / configuration / dependencies / published data, after staging and production deployment, after PHP restarts, after cache invalidation or deletion of disposable caches, and after rollback.

---

## 2. CSS and theme styling must synchronize automatically

**Status — resolved locally, 2026-12-04.** The website loads the compiled Webkernel Platform Support package stylesheet; Firefox computed styles confirm the primary call-to-action uses the intended blue background (`oklch(0.546 0.245 262.881)`) with a light readable foreground (`oklch(0.97 0.014 254.604)`). Local fragment reuse is disabled in development so stale markup cannot hide theme changes. Local server: `http://127.0.0.1:8000/`. Staging browser verification remains to be recorded in the execution checklist.

Remaining assignment for this workstream:

- Find the authoritative sources, build steps and consumers of CSS and theme styling.
- Ensure `./platform server` and `./deploy.sh` prepare and serve the current styles without extra manual commands.
- Prevent stale local caches from hiding theme changes.
- Avoid duplicate app-level copies or overrides. Do not patch application-local CSS to hide a broken framework asset pipeline. Do not copy package CSS manually into application directories.
- Verify rendered computed colors and the relevant CSS requests in a real browser, locally and on staging.
- Document root cause, fix and verification evidence in the execution checklist.

Trace the complete asset lifecycle, from authoritative package source to browser-applied style:

- component markup and the selectors it expects
- the package owning the styles; Webkernel package declarations; Composer registration
- asset manifests, CSS imports, Vite/frontend build configuration
- package asset publication, generated asset URLs, layouts, stylesheet order
- browser requests, HTTP status, content type, browser caching, fingerprints and invalidation
- development-mode and deployed-mode resolution
- Dependable UI integration where relevant

Determine whether the cause is missing package assets, incorrect registration, broken references, CSS build omissions, stale artifacts, ordering, incompatible markup, or something else evidenced, and fix it in the right architectural layer. Verify component variants, sizes, states and interactions; inspect computed styles, not just HTTP 200. Audit other Webkernel components for comparable asset-loading regressions.

---

## 3. Correct rendering comes first

Correct rendering is a non-negotiable acceptance requirement. The application must display the intended layout, typography, CSS, JavaScript, Webkernel components, Dependable UI components, icons, navigation, currency controls, modals, privacy settings, forms, responsive behaviour, translations, content and interactive states.

- A fast response with incomplete styling or broken interactions is a failed result.
- HTTP success, PHP syntax checks and successful asset builds do not establish correct rendering. Verify the actual end result in a browser.
- Preserve the intended presentation while improving the architecture.

---

## 4. Development must remain genuinely dynamic

Local changes must appear immediately. The maintainer must not have to clear caches, delete lock files, run deployment commands, rebuild unrelated artifacts, republish unchanged package assets, restart PHP for ordinary template/content changes, synchronize CSS/JS manually, diagnose stale generated files, or toggle between incompatible rendering mechanisms.

- Implement and verify a coherent development lifecycle, reusing existing tooling and entry points. Compiled frontend assets get an automatic or documented workflow through existing project entry points.
- Persistent reuse is acceptable only when dependencies are reliably tracked and invalidated automatically. If freshness cannot be established safely, render or resolve dynamically.
- Absence of a deployment receipt or of a disposable cache must not make the site unusable.
- Development and deployed modes share the same application and rendering contracts. No two independent rendering architectures.

---

## 5. Source control and reproducibility

Source control plus declared dependencies must contain everything needed to reproduce the website: application source, templates, content, stylesheet and JS sources, package declarations, Composer declarations and lockfile, frontend declarations and lockfiles, build configuration, deployment configuration, example configuration, artifact-building declarations, test and verification tooling.

- No committed disposable caches, no machine-specific absolute paths for ordinary deployment, no credentials or private deployment config.
- Use meaningful `*.example.php` files demonstrating the real supported structure. No undocumented empty config files.
- A fresh installation must produce the same intended site through the established install/deploy workflow. Verify it, do not assume it.

---

## 6. Deployment must be self-contained

Entry point: `./deploy.sh`. Inspect the current script and its dependencies first; keep existing environment-selection conventions.

Deployment must automatically perform or coordinate: updating the source revision; installing/updating dependencies; resolving package declarations; preparing frontend assets; publishing package assets; generating release metadata; building artifacts (compiled views, document artifacts, route artifacts, eligible deterministic public fragments); validating the release; activating the correct generation; post-activation operations; verifying that the deployed app serves the expected result.

- Reuse `./platform deploy:prod` and other established commands; do not duplicate them.
- Framework mechanisms live in reusable Webkernel packages; `deploy.sh` stays thin orchestration.
- No new command the maintainer must run after `./deploy.sh`. Extra internal commands are integrated into the workflow.
- A successful deployment yields a functioning, correctly styled, prepared website.
- No production deployment without explicit authorization.

---

## 7. Asset lifecycle

Establish one coherent lifecycle for development and deployment. Determine the authoritative source and distribution mechanism of each asset family. Eliminate unnecessary duplication between package sources, package distribution artifacts, application-local copies, build output, published assets, deployment-specific assets and separately synchronized distributions.

- Do not delete distribution channels that serve legitimate external consumers; do not keep obsolete duplicates for backward compatibility.
- Required CSS/JS must be available whenever dependent components render.
- Package version or source revision changes must change asset revisions automatically; browsers must never retain obsolete CSS/JS under an unchanged identity. Use fingerprinted URLs or the existing Webkernel revision mechanism, while keeping efficient caching of immutable assets.
- Activation must never expose HTML referencing assets that are not yet available. Rollback must never expose broken asset references.
- Verify real browser asset loading in development, staging and applicable deployed mode.

---

## 8. Dependable UI integration

Inspect the authoritative package and existing publication workflows. Determine its Composer identity, Webkernel declarations, component registration, CSS/JS distribution, frontend build requirements, actual consumers, the purpose of the separate `web-sync.config.json` destination, and whether application-local CSS/JS copies are obsolete.

- Declare it as a Composer dependency where appropriate and integrate through the existing Webkernel package mechanism. No second registration mechanism.
- Composer installation does not automatically run every frontend build or independent distribution step: ensure dependency + deployment workflow together produce all required assets.
- Migrate consumers to authoritative assets; remove obsolete local copies after verifying replacements; preserve legitimate independent distribution.
- Verify a fresh installation and a complete deployment. Fix related integration defects.

---

## 9. Caching and locking must be transparent

Preserve the existing architecture where correct; improve it where behaviour contradicts the workflow. Requirements:

- automatic invalidation; correct request-scoped release selection; safe generation activation; safe concurrent access
- correct handling of cache misses, corruption and failed writes; bounded lock behaviour; exception-safe cleanup
- dynamic rendering when public cache infrastructure is unavailable
- no indefinite stale content; no manual purge after ordinary changes; no dependence on deleting lock files; no stale asset references after deployment; no blocking of normal development
- correctness must never depend on reuse of disposable artifacts; cache failures fall back to normal rendering where safe
- authorization and security failures stay fail-closed; no private state in shared public artifacts; cache availability is not authorization
- avoid unnecessary concurrent regeneration without making requests wait indefinitely
- generation cleanup respects active readers and rollback needs

---

## 10. Prebuild deterministic work

Preserve and improve remote artifact building. Investigate deployment-time preparation of: configuration metadata, package declarations, route metadata, document metadata, localized document artifacts, search indexes, compiled views, public rendering dependencies, public fragments, asset manifests, other measured deterministic producers.

- No indiscriminate pre-rendering, no unbounded variant combinations, no user/session-specific content, no separate static-site architecture.
- Use existing dynamic rendering to prepare reusable public artifacts before generation activation. Where an activated app is genuinely required, use controlled post-activation HTTP warming.
- The first genuine visitor should not pay for work that could safely be done at deploy time.

---

## 11. Post-deployment HTTP warming

Existing script: `./deploy-measure.sh <url/to/sitemap.xml>` (measures routes, triggers rendering over HTTP). Inspect its implementation and arguments; extend rather than replace it. No redundant crawler.

Keep three distinct operations (shared tooling allowed, semantics and results distinguishable):

- **Prebuild**: deterministic artifacts before activation.
- **Warm-up**: controlled HTTP requests against the correct activated environment and generation to populate eligible runtime caches.
- **Measurement**: response performance under clearly defined conditions.

Rules: use the target environment's actual sitemap; no hardcoded staging URLs in generic mechanisms; requests must reach the intended environment and generation; send a legitimate User-Agent where infrastructure requires it; never count 403s as successful rendering; report unexpected HTTP failures; respect access controls; never warm private/authenticated pages with real credentials; trigger no mutations or business side effects; bound concurrency and request count; use configured eligible route/variant declarations when the sitemap is insufficient; verify all intended sitemap pages are handled; make the process observable. Integrate safe warm-up into `./deploy.sh`; keep `deploy-measure.sh` runnable on its own for diagnostics. Warming never substitutes for fixing expensive warm-request rendering.

---

## 12. Existing performance evidence (verify against current code and deployed generation)

- Browser document response ≈ 434.80 ms; PHP Server-Timing ≈ 69.17 ms; difference ≈ 365.63 ms; local app time ≈ 22 ms.
- Homepage HTML ≈ 156 KB raw / 28 KB gzip.
- Staging repeated-hit medians: home ≈ 72 ms, pricing ≈ 90 ms; all 20 samples per route exceeded the 29 ms target.
- View evaluation ≈ 47–65 ms; expensive views: website layout, currency switcher, privacy settings, navigation, modal components.
- OPcache hit rate 99.1%; no sustained CPU/memory/disk pressure; no PHP-FPM queue; 8-worker limit reached once; VM exposes an EPYC CPU unlike the local i5.

Do not assume these prove a single cause. The gap between browser and PHP timing includes connection setup, DNS, TLS, proxy, queuing, work outside the measured interval and transfer — measure separately. Application rendering and document delivery both matter.

---

## 13. Optimize the view-rendering hot path

Measure exclusive vs inclusive cost (no double counting of nested views) for: website layout, navigation, footer, currency switcher, privacy settings, modals, shared Webkernel and Dependable UI components, nested repeated components, deferred slots, view resolution, template execution, component construction, attribute processing, translation lookups, asset registration, public/request data preparation, output buffering, other measured costs.

- Find repeated work, unnecessary eager work, safely reusable deterministic public regions, and expensive producers executed though not needed.
- No fragment boundary around every component; no cache lookup per tiny element; no caching abstraction costlier than what it saves.
- Privacy settings and modals: determine whether hidden content must be fully prepared on every request; if a cheaper composition exists, implement it without breaking accessibility, keyboard navigation, interaction or security. No deferral that produces visible broken states.
- Currency switcher: avoid repeated preparation while preserving selection, current prices and automatic rate invalidation.
- Shared navigation: preserve active state, localization, account state, shortlist state and dynamic controls.
- After each optimization, verify correctness and measure the effect, then continue with the next measured bottleneck.

---

## 14. Optimize document delivery separately

Where measurable, separate: DNS, TCP, TLS, redirects, reverse proxy, upstream connect, server queuing, PHP time, TTFB, transfer, browser parsing, stylesheet/JS loading, render-blocking resources, initial render, LCP.

Inspect existing HTTP infrastructure first. Verify compression, asset cache headers, fingerprints, connection reuse; find unnecessary redirects, duplicate asset requests, missing/broken stylesheet requests, inefficient load order, oversized or duplicated CSS/JS, and safely improvable render-blocking work.

- Never optimize by omitting required styles, scripts, components or content; no unstyled flash as an "improvement".
- Do not assume a CDN, host change, more PHP-FPM workers or more resources fixes it. Infrastructure changes only with measured justification and within authorized boundaries; do not modify unrelated server infrastructure.

---

## 15. Timing instrumentation

The footer distinguishes PHP application rendering time from browser document response time. Preserve that.

- Measure PHP duration consistently through the intended request lifecycle; measure browser time on the original navigation; no extra duplicate document request for timing.
- Never present the difference as purely network transfer.
- Associate measurements with the active generation and code revision.
- Keep instrumentation bounded and configurable; measure final performance with unnecessary profiling disabled.
- Site presentation of timing belongs to the site app; generic timing mechanisms belong to the reusable Webkernel package.

---

## 16. Non-negotiable rules and ownership

- Follow the latest specification. No backward compatibility for superseded internal architecture. No duplicate implementations. No permanent parallel runtime mechanisms. No obsolete runtime dependencies. No temporary workarounds presented as permanent. No disconnected features. No unnecessary application-local copies of package assets.
- One authoritative implementation per generic mechanism; migrate internal consumers when contracts are replaced; remove superseded implementations.
- Generic framework mechanisms → reusable Webkernel packages. Site-specific markup, CSS, labels, links, interactions, content and config → the site application. No Numerimondes-specific code in generic packages.
- No unnecessary abstraction layers; no new package merely to avoid improving an appropriate existing one.
- English technical documentation and code comments.
- No fabricated tests or benchmark results.

---

## 17. Verify the complete workflow

Verify the real workflow, not isolated mechanisms.

- **Development**: use the normal dev environment; change content, a template and an asset under controlled conditions; confirm changes appear via the normal workflow; restore the temporary changes; confirm package styles and computed colors are correct; confirm stale caches do not obstruct development.
- **Fresh installation**: use an isolated environment; confirm declared dependencies and tracked files suffice for package discovery, component resolution, asset preparation and rendering; do not destroy the maintainer's environment.
- **Staging deployment**: use the authorized workflow; verify deployed revision, package and asset revisions, artifact preparation, generation activation, warm-up, the rendered website, navigation, modals, currency controls, privacy settings, representative interactive components, relevant HTTP responses and browser asset loading.
- **Rollback**: confirm a coherent generation (code, views, documents, assets) and no inconsistent rendering from previously generated artifacts.
- **Runtime failure**: exercise cache misses, missing disposable artifacts, failed cache writes and lock contention in controlled conditions; confirm correct dynamic rendering where safe. Never disrupt live production for failure testing.

---

## 18. Benchmark protocol

Retain and improve existing benchmark tooling; use comparable conditions locally and on staging. Record: environment, source revision, package revisions, active generation, route, HTTP status, profiling mode, runtime conditions, cache state, sample count, concurrency, server application duration, TTFB, document delivery timing, median, P95, maximum, number of requests exceeding the target.

Separate scenarios: first request after deployment; cold PHP process; cold OPcache; cold fragment cache; warm fragment cache; cold node joining a deployment; repeated hits; concurrent requests. Never merge them into one misleading metric.

Keep the **29 ms server application objective** unless the maintainer supersedes it. No success claims from localhost alone or from a median alone. Where staging stays above target, keep fixing measured costs; document genuine external constraints with evidence only.

---

## 19. Progress visibility

Maintain `ENHANCEMENTS.execution.en.md` as the single status document (no competing status files). Put a concise status section at the top containing: current overall status; active workstream; requirements being implemented; completed and verified requirements (with evidence); latest measurements; remaining actionable requirements; genuine blockers; exact next action. Mark a requirement verified only with real evidence, never just because code was written.

Brief factual commentary at milestones is allowed (e.g. "Asset pipeline: component stylesheet omission fixed and browser-verified. Now: view-rendering optimization. Staging median: X ms. Continuing.") but is never a final response and must not stop execution. The maintainer must never have to type "continue".

---

## 20. Execution policy and efficiency

This is an implementation assignment, not a request for analysis, review or another plan. You are authorized to perform the engineering work within project scope.

Loop:

```text
while actionable_requirements_remain:
    select_next_actionable_requirement()
    obtain_minimum_required_evidence()
    implement()
    integrate()          # with actual consumers
    test()
    fix()
    benchmark_where_applicable()
    update_execution_checklist()
    immediately_continue()

perform_independent_completion_audit()
while actionable_audit_findings_remain:
    resolve_findings(); repeat_verification(); repeat_audit()
return_final_delivery_report()
```

These are internal steps, not conversation boundaries. Do not stop after a fix, a passing test, a workstream, a diagnosed bottleneck, an unmet target, or a newly found task.

Efficiency (limited five-hour model budget): maximize integrated, verified work per token. Avoid repeated repository-wide scans, rereading unchanged files, re-planning, re-explaining known issues, excessive output, unnecessary documentation or refactoring, and multiple agents investigating the same problem. Reuse existing tests, scripts, profiling tools and state. Batch related operations. Use parallel agents selectively and verify their real results. Investigate measured bottlenecks, not speculative ones. Resolve problems instead of returning recommendations.

---

## 21. Termination gate and completion audit

Before any final response ask: **can another tool call meaningfully advance an unfinished requirement?** If yes, make it, then ask again. If one task is externally blocked, continue every independent task. If a hard execution limit forces a stop, persist exact state, evidence, remaining requirements and next action in the checklist. After context compaction, recover the checklist and resume immediately.

Independent audit before declaring completion: compare repository, behaviour, deployment workflow and verification results with this entire specification. Look for forgotten requirements, incomplete or disconnected components, obsolete or duplicated code, wrong ownership, missing integrations, regressions, unverified acceptance criteria, remaining measured bottlenecks, unsupported claims. Resolve every actionable finding yourself, repeat tests and benchmarks, repeat the audit.

Completion conditions:

- rendering and caching architecture correctly integrated
- component CSS and JS consistently loaded and applied (computed colors verified)
- Dependable UI integration coherent
- ordinary development shows current changes with no manual steps
- source control holds all reproducible inputs
- `./deploy.sh` yields a functioning, styled, prepared website with all build/publication done automatically
- activation preserves coherent assets and artifacts; rollback verified
- deterministic prebuild and integrated warm-up in place; `deploy-measure.sh` reused/extended
- caching and locking need no manual maintenance
- view-rendering and document-delivery bottlenecks addressed with real measurements
- acceptance tests pass; checklist accurate; no actionable audit finding left

---

## 22. Final delivery report

Only when everything is complete or further execution is genuinely impossible. Concise and factual:

- resulting development and deployment workflows
- cause and resolution of the missing component styles, with CSS/theme synchronization behaviour
- Dependable UI integration results
- asset lifecycle and invalidation behaviour
- cache and locking behaviour
- deployment-time preparation and post-deployment warming; role of `deploy-measure.sh`
- view-rendering and document-delivery optimizations
- actual local and staging benchmarks, first-visit and repeated-visit
- test and browser verification results; independent audit results
- removed obsolete implementations
- final status of the 29 ms target
- genuine external blockers, if any

No unverified or unmeasured claims, no scaffolding presented as functionality, no syntax validation presented as acceptance testing, no new proposals, no actionable work handed back to the maintainer.
