# CONTINUATION CONTRACT — WEBKERNEL DEVELOPMENT EXPERIENCE, DEPLOYMENT, RENDERING AND PERFORMANCE

Continue the engineering work already in progress.

Do not restart the project.

Do not discard the current implementation.

Do not restart the architectural review.

Do not abandon existing workstreams.

The foundational rendering and caching architecture has substantially progressed. Your assignment is to complete, correct, integrate, optimize, and verify the existing implementation while incorporating the following maintainer requirements.

These requirements supplement the current execution checklist and supersede conflicting earlier proposals.

The historical specification remains available at:

`/home/yassine/Docs/_numerimondes.com-light/ENHANCE_SPEED.en.md`

Use it as architectural provenance and as a source of requirements that remain applicable. Do not blindly reimplement historical proposals that have already been superseded by subsequent decisions or verified implementations.

Recover the current persistent execution state and continue directly from the actual work in progress.

## 1. The maintainer's intended workflow

The entire architecture must serve the following straightforward development and deployment workflow:

1. I work on the website locally.
2. I send the changes to source control.
3. When the content, appearance, interactions, and rendering are satisfactory, I execute `./deploy.sh` to deploy to staging or production.

That is the workflow.

I do not want additional manual operational steps merely because the framework introduces compilation, caching, locking, package discovery, asset publication, document artifacts, or deployment generations.

The infrastructure must make this workflow more reliable and faster, not more complicated.

At every stage, I expect the website to display its correct, complete, current end result.

This applies:

- During ordinary local development.
- Before deployment.
- After changing PHP code.
- After changing Blade templates.
- After changing CSS.
- After changing JavaScript.
- After changing Markdown content.
- After changing translations.
- After changing configuration.
- After changing package dependencies.
- After changing published application data.
- After deploying to staging.
- After deploying to production.
- After restarting PHP processes.
- After cache invalidation.
- After deleting disposable caches.
- After a successful deployment.
- After a rollback.

The framework must handle the necessary infrastructure automatically.

I should not have to understand or manually operate internal caching and locking mechanisms to see the correct website.

## 2. Immediate functional regression: Webkernel button styles

The maintainer has observed that the styles for Webkernel buttons are not being loaded.

Investigate and fix this actual regression.

Do not merely describe possible causes.

Trace the complete asset lifecycle from the authoritative package source to the final browser-rendered component.

Inspect:

- The button components and their generated markup.
- The CSS selectors expected by those components.
- The package owning the relevant styles.
- Webkernel package declarations.
- Composer package registration.
- Asset manifests.
- CSS imports.
- Vite or other frontend build configuration where applicable.
- Package asset publication.
- Generated asset URLs.
- Application layouts.
- Stylesheet loading order.
- Browser requests for the relevant CSS.
- HTTP status codes and content types.
- Browser caching.
- Asset fingerprints and invalidation.
- Development-mode asset resolution.
- Deployed-mode asset resolution.
- Dependable UI integration where relevant.

Determine whether the issue originates in missing package assets, incorrect registration, broken references, CSS build omissions, stale artifacts, stylesheet ordering, incompatible component markup, or another evidenced cause.

Fix the actual cause in the appropriate architectural layer.

Do not introduce arbitrary application-local CSS patches to conceal a broken framework asset pipeline.

Do not copy package CSS manually into application directories merely to make the buttons appear correct.

The authoritative package assets must reach the application through the intended package integration mechanism.

Verify the corrected buttons in an actual browser where available.

Inspect computed styles, not merely whether a stylesheet returns HTTP 200.

Verify the appearance and behaviour of relevant button variants, sizes, states, and interactions.

Verify local development and deployed staging.

Audit other Webkernel components for comparable asset-loading regressions.

Do not declare the deployment or rendering architecture complete while required component styles are missing.

## 3. Correct rendering is a non-negotiable acceptance requirement

Performance is important, but correct rendering comes first.

The application must display the intended:

- Layout.
- Typography.
- CSS.
- JavaScript.
- Webkernel components.
- Dependable UI components where applicable.
- Buttons.
- Icons.
- Navigation.
- Currency controls.
- Modals.
- Privacy settings.
- Forms.
- Responsive behaviour.
- Translations.
- Content.
- Interactive states.

A fast response containing incomplete styling or broken interactions is a failed result.

A successful HTTP status does not establish successful rendering.

A passing PHP syntax check does not establish successful rendering.

A successful asset build does not establish that the browser receives and applies the correct assets.

Verify the actual end result.

Preserve the application's intended presentation while improving its underlying performance and operational architecture.

## 4. Development must remain genuinely dynamic

During normal local development, I expect to modify the project and immediately see the resulting website.

I should not have to repeatedly:

- Clear caches manually.
- Delete lock files.
- Run deployment commands.
- Rebuild unrelated artifacts.
- Republish unchanged package assets.
- Restart PHP for ordinary template or content changes.
- Manually synchronize CSS and JavaScript.
- Diagnose stale generated files.
- Toggle between incompatible rendering mechanisms.

Implement and verify a coherent development-mode lifecycle.

Reuse existing development tooling and conventions where appropriate.

For frontend assets requiring compilation, provide the appropriate automatic or documented development workflow through the existing project entry points.

Do not introduce hidden requirements for manual builds after every ordinary change.

Development must prioritize correctness and freshness while remaining reasonably fast.

Persistent reuse may be appropriate when dependencies are reliably tracked and automatically invalidated.

If freshness cannot be established safely, render or resolve dynamically rather than serving obsolete content.

The absence of a deployment receipt must not make the website unusable.

The absence of a disposable cache must not make the website unusable.

The development and deployed modes must share the same fundamental application and rendering contracts.

Do not create two independently maintained websites or rendering architectures.

## 5. Source control and reproducibility

The source-controlled project and its declared dependencies must contain everything necessary to reproduce the intended website.

Ensure that the appropriate source-controlled files include:

- Application source.
- Templates.
- Content.
- Stylesheet sources.
- JavaScript sources.
- Package declarations.
- Composer dependency declarations and lockfile.
- Frontend dependency declarations and lockfiles where applicable.
- Build configuration.
- Deployment configuration.
- Relevant example configuration.
- Artifact-building declarations.
- Test and verification tooling.

Do not require generated disposable caches to be committed.

Do not require machine-specific absolute paths to reproduce ordinary deployment.

Do not commit credentials or private deployment configuration.

Use meaningful `*.example.php` files where appropriate.

Examples must demonstrate the actual supported configuration structure.

Avoid undocumented empty configuration files.

A fresh installation from source control must be capable of producing the same intended website through the established installation and deployment workflow.

Verify this property rather than merely assuming it.

## 6. Deployment must be self-contained

The maintainer's deployment entry point is:

`./deploy.sh`

The deployment workflow must remain straightforward for both staging and production.

Inspect the current script and its actual dependencies before changing it.

Preserve the existing environment-selection conventions where they are appropriate.

The deployment workflow must automatically perform or coordinate all necessary operations, including:

- Updating the intended source revision.
- Installing or updating dependencies when necessary.
- Resolving package declarations.
- Preparing required frontend assets.
- Publishing package assets where required.
- Generating release metadata.
- Building applicable deployment artifacts.
- Preparing compiled views.
- Preparing document artifacts.
- Preparing route artifacts.
- Preparing eligible deterministic public fragments.
- Validating the prepared release.
- Activating the correct generation.
- Performing appropriate post-activation operations.
- Verifying that the deployed application serves the expected result.

Reuse existing commands and framework infrastructure.

Avoid duplicating functionality that already exists in `./platform deploy:prod` or other established deployment commands.

Do not move unnecessary generic infrastructure into site-specific shell scripts.

Keep framework mechanisms in reusable Webkernel packages and keep deployment orchestration appropriately thin.

Do not introduce another deployment command that the maintainer must remember to execute manually after `./deploy.sh`.

If additional internal commands are necessary, integrate them into the established workflow.

The normal successful outcome of deployment must be a functioning, correctly styled, appropriately prepared website.

## 7. Asset preparation and publication

Establish a coherent asset lifecycle covering both development and deployment.

The current missing Webkernel button styles indicate that this lifecycle requires actual verification.

Determine the authoritative source and distribution mechanism for each relevant asset family.

Eliminate unnecessary duplication between:

- Package-owned source assets.
- Package distribution artifacts.
- Application-local asset copies.
- Build output.
- Published assets.
- Deployment-specific assets.
- Separately synchronized distributions.

Do not delete independent distribution mechanisms that serve legitimate external consumers.

Do not preserve obsolete duplicate copies merely for backward compatibility.

Required CSS and JavaScript must be available whenever the application renders components that depend on them.

Where package versions or source revisions change, the appropriate asset revisions must change automatically.

Ensure that browser caching cannot indefinitely retain obsolete CSS or JavaScript under an unchanged asset identity.

Where appropriate, use fingerprinted asset URLs or another reliable revision mechanism consistent with the existing Webkernel asset architecture.

Preserve efficient browser caching for immutable assets.

Ensure that deployment activation cannot expose HTML referencing assets that are not yet available.

Ensure that rollback does not expose broken asset references.

Verify actual browser asset loading in development, staging, and the applicable deployed mode.

## 8. Dependable UI integration

Continue the existing Dependable UI integration investigation and implementation.

The intended result is clean package-based integration rather than unnecessary application-local copies and manual operations.

Inspect the actual authoritative package and existing publication workflows.

Determine:

- Its Composer package identity.
- Its Webkernel declarations.
- Its component registration mechanism.
- Its CSS and JavaScript distribution.
- Its frontend build requirements.
- Its actual consumers.
- The purpose of the separate `web-sync.config.json` publication destination.
- Whether application-local CSS and JavaScript copies are obsolete.

Where appropriate, declare Dependable UI as a Composer dependency and integrate it through the existing Webkernel package mechanism.

Do not invent a second package registration mechanism.

Do not assume that Composer installation alone automatically performs every necessary frontend build or independent distribution operation.

Ensure that the declared dependency and deployment workflow together produce all required assets.

Migrate consumers to the authoritative assets.

Remove obsolete local copies after verifying their replacements.

Preserve legitimate independent distribution channels.

Verify a fresh installation and a complete deployment.

Resolve the actual button styling regression and any related integration defects as part of this work.

## 9. Caching and locking must remain transparent

Caching, compilation, release snapshots, and locking are internal implementation mechanisms.

They must not create operational inconvenience for the maintainer.

Preserve the existing implemented architecture where correct.

Improve it where actual behaviour contradicts the intended workflow.

Requirements include:

- Automatic invalidation.
- Correct request-scoped release selection.
- Safe generation activation.
- Safe concurrent access.
- Correct handling of cache misses.
- Correct handling of cache corruption.
- Appropriate bounded lock behaviour.
- Exception-safe cleanup.
- Correct handling of failed writes.
- Correct dynamic rendering when public cache infrastructure is unavailable.
- No indefinite stale content.
- No manual purge requirement after ordinary changes.
- No dependence on the maintainer deleting lock files.
- No stale asset references after deployment.
- No unnecessary blocking of normal development.

Do not make the correctness of the website depend on successful reuse of disposable cached artifacts.

Cache failures must fall back to normal rendering where safe.

Authorization and security failures must remain fail-closed.

Do not cache private state in shared public artifacts.

Do not confuse cache availability with application authorization.

Prevent unnecessary concurrent regeneration without making ordinary requests wait indefinitely.

Ensure that generation cleanup respects active readers and rollback requirements.

A lock should coordinate work, not become an obstacle to ordinary website operation.

## 10. Prebuild as much deterministic work as is appropriate

The deployment already builds artifacts remotely.

Preserve and improve this capability.

Whenever practical and beneficial, perform deterministic work before the first real visitor needs it.

Investigate the remaining opportunities for deployment-time preparation of:

- Configuration metadata.
- Package declarations.
- Route metadata.
- Document metadata.
- Localized document artifacts.
- Search indexes.
- Compiled views.
- Public rendering dependencies.
- Public fragments.
- Asset manifests.
- Other measured deterministic producers.

Do not indiscriminately pre-render the entire application.

Do not build unbounded combinations of variants.

Do not attempt to prebuild user-specific or session-specific content.

Do not introduce a separate static-site architecture.

Use the existing dynamic rendering mechanisms to prepare reusable public artifacts wherever appropriate.

Prefer preparing safe deterministic artifacts before generation activation.

Where preparation genuinely requires an activated application, use controlled post-activation HTTP warming.

The first genuine visitor should not unnecessarily pay for work that could have been safely completed during deployment.

## 11. Post-deployment HTTP warming

We already have an existing script:

`./deploy-measure.sh <url/to/sitemap.xml>`

This script measures routes and triggers rendering through HTTP requests.

Inspect its actual implementation, arguments, current behaviour, and integration opportunities.

Do not create another redundant sitemap crawler or measurement system without first evaluating this existing script.

The maintainer considers it reasonable to request public pages after deployment so the application builds or warms the necessary runtime artifacts before real visitors arrive.

Implement a clean integration consistent with this intention.

Distinguish three operations:

### Prebuild

Prepare deterministic deployment artifacts before activation.

### Warm-up

Issue controlled HTTP requests against the correct activated environment and generation to populate eligible runtime caches.

### Measurement

Measure actual response performance under clearly defined conditions.

These operations may share tooling, but their semantics and results must remain distinguishable.

Where appropriate, extend the existing `deploy-measure.sh` rather than replacing it.

Consider explicit execution modes if they improve clarity, while retaining a simple normal deployment workflow.

Use the target environment's actual sitemap.

Do not hardcode staging URLs into generic framework mechanisms.

Ensure that warming requests reach the intended environment and generation.

Use appropriate HTTP request headers, including a legitimate User-Agent where required by the deployed infrastructure.

Avoid measuring rejected 403 requests as successful application rendering.

Report unexpected HTTP failures rather than silently discarding them.

Respect access controls.

Do not warm private account pages or authenticated content using real user credentials.

Do not trigger mutations, commercial actions, or other unintended business side effects.

Bound concurrency and request counts.

Avoid unnecessarily overloading the server during deployment.

Use configured eligible route and variant declarations where the sitemap alone does not provide sufficient information.

Verify that all intended sitemap pages are handled appropriately.

The post-deployment process must be observable and must report failed warm-up requests.

Where safe, integrate the appropriate warm-up operation into `./deploy.sh` so that the maintainer does not need to run an additional command manually.

Preserve the ability to run `deploy-measure.sh` independently for diagnostics and benchmarking.

Do not treat warming as a substitute for fixing expensive warm-request rendering.

## 12. Current server performance evidence

The following measurements and observations have been reported:

- Browser document response time: approximately 434.80 ms.
- PHP application Server-Timing: approximately 69.17 ms.
- The difference is approximately 365.63 ms.
- Local application time: approximately 22 ms.
- Homepage HTML: approximately 156 KB uncompressed and 28 KB with gzip.
- Active staging repeated-hit home median: approximately 72 ms.
- Active staging repeated-hit pricing median: approximately 90 ms.
- All 20 measured requests per route exceeded the 29 ms application target.
- View evaluation reportedly accounts for approximately 47–65 ms.
- Expensive views reportedly include the website layout, currency switcher, privacy settings, navigation, and modal components.
- OPcache reportedly has a 99.1% hit rate.
- No sustained CPU, memory, or disk pressure was observed.
- PHP-FPM reportedly had no current queue.
- The eight-worker limit was reached once during sampling.
- The VM exposes an EPYC CPU operating under different conditions from the maintainer's local i5 system.

Treat these as existing diagnostic evidence.

Verify relevant observations against the current code and deployed generation.

Do not repeat the entire investigation unnecessarily if reliable current evidence already exists.

Do not assume the observations prove that a specific cause is responsible for all remaining latency.

The difference between browser document timing and PHP application timing is not necessarily pure network transfer time.

It may include connection establishment, DNS, TLS, proxy processing, server queuing, work outside the measured application interval, and transfer.

Measure these separately where possible.

Do not conflate application rendering performance and document delivery performance.

Both matter to the maintainer.

## 13. Optimize the actual view-rendering hot path

Current profiling points to view evaluation as a significant remaining application-side cost.

Continue from that evidence.

Investigate the actual exclusive and inclusive rendering costs of:

- Website layout.
- Navigation.
- Footer.
- Currency switcher.
- Privacy settings.
- Modal components.
- Shared Webkernel components.
- Dependable UI components where applicable.
- Repeated nested components.
- Deferred slots.
- View resolution.
- Template execution.
- Component construction.
- Attribute processing.
- Translation lookups.
- Asset registration.
- Public data preparation.
- Request-specific data preparation.
- Output buffering.
- Other measured expensive operations.

Distinguish exclusive cost from inclusive cost so that nested view time is not incorrectly counted multiple times.

Identify repeated work.

Identify unnecessary eager work.

Identify deterministic public regions that can be prepared or reused safely.

Identify expensive producers that are executed despite their results not being needed for the current request.

Improve the actual implementation.

Do not add indiscriminate fragment boundaries around every component.

Do not create a cache lookup for every small HTML element.

Do not make the rendering architecture more expensive through excessive caching abstraction.

Preserve the intended behaviour and visual result.

For privacy settings and modal components, investigate whether expensive hidden content must be fully prepared during every request.

If a more efficient composition strategy is appropriate, implement it without breaking accessibility, keyboard navigation, interaction, or security requirements.

Do not defer essential content or styles in a manner that produces visible broken states.

For the currency switcher, avoid unnecessary repeated preparation while preserving correct currency selection, current prices, and automatic rate invalidation.

For shared navigation, preserve active state, localization, account state, shortlist state, and applicable dynamic controls.

After each meaningful optimization, verify correctness and measure the actual effect.

Continue with the next measured bottleneck.

## 14. Optimize document delivery separately

The maintainer wants the website to be fast both when PHP renders it and when the browser receives and displays it.

Investigate document delivery independently from the PHP application duration.

Where measurable, distinguish:

- DNS lookup.
- TCP connection establishment.
- TLS negotiation.
- Redirects.
- Reverse proxy overhead.
- Upstream connection time.
- Server queuing.
- PHP application time.
- Time to first byte.
- Response transfer duration.
- Browser parsing.
- Stylesheet loading.
- JavaScript loading.
- Rendering-blocking resources.
- Initial visual rendering.
- Largest Contentful Paint where appropriate.

Inspect the existing HTTP infrastructure before proposing changes.

Verify actual compression behaviour.

Verify asset caching headers.

Verify asset fingerprints.

Verify connection reuse where applicable.

Identify unnecessary redirects.

Identify duplicate asset requests.

Identify missing or broken stylesheet requests.

Identify inefficient asset loading order.

Identify unnecessarily large or duplicated CSS and JavaScript.

Identify rendering-blocking operations that can safely be improved.

Do not optimize delivery by omitting required styles, scripts, components, or content.

Do not accept an unstyled flash or broken initial rendering as a performance improvement.

Do not assume that adding a CDN, changing hosting, increasing PHP-FPM worker limits, or increasing server resources will automatically solve the measured problem.

Where an infrastructure change is genuinely justified, document the measured evidence and apply it only within authorized operational boundaries.

Do not modify unrelated server infrastructure.

## 15. Preserve simple and correct timing

The footer currently distinguishes application rendering time from browser document response time.

Preserve that distinction.

Ensure that the PHP application duration is measured consistently through the intended request lifecycle.

Ensure that the browser document response time measures the original navigation.

Do not introduce another duplicate document request merely to obtain timing information.

Do not misrepresent the difference between the two values as exclusively network transfer time.

Ensure that measurements are associated with the correct active generation and code revision.

Keep diagnostic instrumentation appropriately bounded and configurable.

Measure final performance with unnecessary profiling disabled.

Site-specific presentation of timing information remains owned by the site application.

Generic timing mechanisms belong in the appropriate reusable Webkernel package.

## 16. Maintain package ownership and architectural cleanliness

Preserve the established architectural principles:

- Generic framework mechanisms belong in reusable Webkernel packages.
- Site-specific presentation belongs to the site application.
- There must be one authoritative implementation of each generic mechanism.
- Internal consumers must be migrated when obsolete contracts are replaced.
- Superseded implementations must be removed.
- No backward compatibility layers for obsolete internal architectures.
- No permanent parallel rendering mechanisms.
- No unnecessary duplicate CSS or JavaScript distributions.
- No temporary application-level framework implementations.
- No undocumented empty configuration files.
- Meaningful configuration examples where appropriate.
- English technical documentation and code comments.

Do not move Numerimondes-specific markup, CSS, labels, links, or interactions into generic framework packages.

Do not introduce unnecessary abstraction layers.

Do not create a new package merely to avoid improving an existing appropriate package.

Preserve valid independent consumers and distribution channels.

## 17. Verify the complete workflow

Do not verify individual mechanisms only in isolation.

Verify the actual workflow the maintainer uses.

### Development scenario

Start or use the normal development environment.

Modify representative application content, a template, and a relevant asset in controlled test conditions.

Verify that the intended changes become visible through the normal development workflow.

Restore temporary verification changes afterward.

Verify that required package styles, including Webkernel buttons, are correctly applied.

Verify that stale caches do not obstruct ordinary development.

### Fresh installation scenario

Use an appropriate isolated environment or reproducible verification mechanism.

Verify that declared dependencies and source-controlled files are sufficient to prepare the application.

Verify package discovery, component resolution, asset preparation, and rendering.

Do not destroy the maintainer's existing working environment to perform this test.

### Staging deployment scenario

Use the established authorized deployment workflow.

Verify the deployed source revision.

Verify package and asset revisions.

Verify artifact preparation.

Verify generation activation.

Verify applicable post-deployment warming.

Verify the actual rendered website.

Verify buttons, navigation, modals, currency controls, privacy settings, and representative interactive components.

Verify relevant HTTP responses and browser asset loading.

### Rollback scenario

Verify that rollback restores a coherent generation with corresponding code, views, documents, and required assets.

Verify that previously generated artifacts do not cause inconsistent rendering.

### Runtime failure scenario

Exercise applicable cache misses, unavailable disposable artifacts, failed cache writes, and lock contention in controlled conditions.

Verify correct dynamic rendering where safe.

Do not deliberately disrupt a live production deployment to perform failure testing.

## 18. Complete the benchmark protocol

Retain and improve the existing benchmark tooling.

Use comparable conditions for local and staging measurements.

Record:

- Environment.
- Source revision.
- Package revisions.
- Active generation.
- Route.
- HTTP status.
- Profiling mode.
- Relevant runtime conditions.
- Cache state.
- Sample count.
- Concurrency.
- Server application duration.
- TTFB.
- Document delivery timing where available.
- Median.
- P95.
- Maximum.
- Number of requests exceeding the applicable target.

Separate:

- First request after deployment.
- Cold PHP process.
- Cold OPcache where applicable.
- Cold fragment cache.
- Warm fragment cache.
- Cold node joining a deployment.
- Repeated-hit requests.
- Concurrent requests.

Do not combine different cold-state scenarios into a single misleading metric.

Retain the 29 ms server application objective unless explicitly superseded by the maintainer.

Do not arbitrarily redefine the target because it has not yet been achieved.

Do not claim success based solely on localhost measurements.

Do not claim success based solely on a median below 29 ms.

Do not fabricate results.

Where staging performance remains above target, continue correcting actionable measured costs.

Where a genuine external constraint remains, document the evidence without inventing certainty.

## 19. Progress visibility without interrupting execution

The maintainer wants to know where the implementation stands without having to interrupt your work.

Maintain the existing persistent execution checklist.

Update it as meaningful workstreams progress.

The checklist must show:

- The current active workstream.
- Requirements currently being implemented.
- Completed and verified requirements.
- Current measured performance.
- Remaining actionable requirements.
- Genuine blockers.
- The next executable action.

Use a concise status section near the beginning of the existing execution document.

Avoid creating multiple competing status documents.

If an existing acceptance document is available, maintain it consistently rather than duplicating the same information.

The status must be factual and reflect actual repository changes and verification evidence.

Do not mark a requirement verified merely because code was written.

If your execution environment supports intermediate commentary, you may provide a brief factual update at meaningful milestones.

For example:

"Asset pipeline: Webkernel button stylesheet omission fixed and browser-verified. Current workstream: view-rendering optimization. Latest staging median: X ms. Continuing."

Such an update is not a final response.

Do not stop execution after providing it.

The maintainer must not have to respond with "continue" merely because you have reached a milestone.

## 20. Execution efficiency

The maintainer has a limited model usage budget.

Optimize for completed, integrated, and verified engineering work per token consumed.

Avoid repeated repository-wide investigations when current evidence is already available.

Avoid repeatedly reading unchanged specifications.

Avoid excessive documentation.

Avoid unnecessary parallel agents independently rediscovering the same information.

Use existing tests, scripts, profiling tools, and execution state.

Batch independent operations where appropriate.

Use parallel agents selectively when they produce meaningful engineering progress.

Do not delegate merely to obtain another advisory report.

Resolve actionable problems rather than describing them.

Do not spend excessive execution time explaining why the current state is incomplete.

The maintainer already understands that work remains.

## 21. Mandatory continuation loop

Continue the existing workstreams using the following execution loop:

1. Recover current implementation and verification state.
2. Select an actionable unfinished requirement.
3. Obtain the minimum additional evidence required.
4. Implement the appropriate correction or improvement.
5. Integrate it with its actual consumers.
6. Run meaningful verification.
7. Correct discovered failures.
8. Measure the effect where applicable.
9. Update the persistent checklist.
10. Immediately proceed to the next actionable requirement.

These are internal execution steps, not conversation boundaries.

Do not stop after fixing the button styles.

Do not stop after integrating Dependable UI.

Do not stop after correcting one deployment operation.

Do not stop after measuring one route.

Do not stop after implementing warm-up.

Do not stop after optimizing one expensive view.

Do not stop after updating the checklist.

Do not stop after discovering another actionable problem.

Continue until the applicable requirements have been implemented, integrated, tested, and verified.

## 22. Final completion gate

Before voluntarily ending execution, verify whether the following conditions are satisfied:

- The existing rendering and caching architecture remains correctly integrated.
- Webkernel button styles are correctly loaded and applied.
- Required CSS and JavaScript are consistently available.
- Dependable UI integration is coherent.
- Ordinary development displays current changes correctly.
- Source control contains the necessary reproducible inputs.
- The established `./deploy.sh` workflow produces a functioning website.
- Required build and publication operations happen automatically.
- Deployment activation preserves coherent assets and rendering artifacts.
- Eligible deterministic work is prepared appropriately.
- Post-deployment warming is integrated where beneficial.
- Existing `deploy-measure.sh` functionality has been properly reused or extended.
- Caching and locking do not create unnecessary manual maintenance.
- Actual view-rendering bottlenecks have been addressed.
- Document delivery has been investigated separately.
- Performance improvements are supported by actual measurements.
- Applicable acceptance tests pass.
- The current execution checklist accurately reflects the final state.
- No actionable audit finding remains.

If an actionable requirement remains and further tool execution is available, continue executing.

Do not return another intermediate final report.

If one requirement is externally blocked, continue independent actionable work.

If a genuine hard execution limit prevents further work, persist the exact continuation state.

Do not voluntarily terminate merely because another workstream remains.

## 23. Final delivery

Once the assignment is complete, provide a concise factual report containing:

- The resulting development workflow.
- The resulting deployment workflow.
- The cause and resolution of the missing Webkernel button styles.
- Dependable UI integration results.
- Asset lifecycle and invalidation behaviour.
- Cache and locking behaviour.
- Deployment-time preparation.
- Post-deployment warming behaviour.
- The role of `deploy-measure.sh`.
- View-rendering optimizations.
- Document delivery optimizations.
- Actual local and staging benchmark results.
- First-visit and repeated-visit measurements.
- Test and browser verification results.
- Removed obsolete implementations.
- Final status of the 29 ms application target.
- Genuine remaining external blockers, if any.

Do not claim unverified functionality.

Do not claim unmeasured performance improvements.

Do not provide another implementation proposal.

Do not transfer actionable engineering work back to the maintainer.

# FINAL DIRECTIVE

The maintainer wants to work on the website, send changes to source control, execute `./deploy.sh`, and obtain the correct, fast, complete website.

Everything else is infrastructure that must support this workflow.

CORRECT CSS.

CORRECT JAVASCRIPT.

CORRECT COMPONENTS.

CORRECT CONTENT.

CORRECT RENDERING.

AUTOMATIC INVALIDATION.

TRANSPARENT CACHING.

TRANSPARENT LOCKING.

REPRODUCIBLE DEPLOYMENT.

SAFE PREBUILD.

CONTROLLED HTTP WARM-UP.

FAST SERVER RENDERING.

FAST DOCUMENT DELIVERY.

NO UNNECESSARY MANUAL OPERATIONS.

NO BACKWARD COMPATIBILITY FOR SUPERSEDED INTERNAL ARCHITECTURE.

NO DUPLICATED IMPLEMENTATIONS.

NO DISCONNECTED FEATURES.

NO REPEATED PLANNING.

NO INTERMEDIATE FINAL REPORTS.

Continue the actual work already in progress.

Implement, integrate, test, measure, correct, and continue.

Do not acknowledge this instruction.

Your next action must be a concrete tool call that advances the implementation.
