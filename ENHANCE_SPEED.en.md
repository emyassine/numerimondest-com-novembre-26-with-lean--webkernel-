# CONTINUATION CONTRACT — WEBKERNEL PERFORMANCE, DEPLOYMENT AND FINAL ACCEPTANCE
/home/yassine/Docs/_numerimondes.com-light/ENHANCE_SPEED.en.md
The foundational rendering and caching architecture has largely been implemented.

This assignment is a continuation of the existing engineering work, not a new architectural project.

Your objective is to complete the remaining implementation, eliminate unnecessary request-time work, improve first-visit and repeated-visit performance, simplify deployment, resolve remaining package integration issues, and satisfy the applicable acceptance criteria.

You have full authorization to perform the necessary engineering work within the project scope.

Do not acknowledge this instruction. Start with concrete tool execution.

## 1. Recover the authoritative current state

The original architectural specification is located at:

`/home/yassine/Docs/_numerimondes.com-light/ENHANCE_SPEED.en.md`

However, substantial implementation work and subsequent architectural decisions have occurred since that document was written.

Do not blindly treat every historical proposal in that document as a current implementation requirement.

Reconcile:

- The original specification.
- The current persistent execution checklist.
- Subsequent maintainer decisions.
- The actual implementation.
- The current package architecture.
- The actual deployed application.
- Available test and benchmark evidence.

Where a subsequent explicit maintainer decision supersedes an earlier proposal, the subsequent decision takes precedence.

Where a requirement has already been correctly implemented and verified, preserve it.

Where the implementation differs from the original illustrative design but satisfies the accepted architectural intent, do not unnecessarily rewrite it.

Identify genuinely obsolete requirements and document why they are obsolete.

Do not silently discard unfinished requirements by marking them obsolete.

Do not restart completed architectural work.

Do not repeat the original review.

Do not turn reconciliation into a lengthy documentation exercise.

Maintain the original specification as architectural provenance. Update the persistent execution checklist to represent the current implementation accurately.

Prefer a separate, concise acceptance document named:

`ENHANCE_SPEED.acceptance.en.md`

Use it to record current acceptance requirements, performance evidence, remaining work, and final verification.

Reuse equivalent existing documents rather than creating duplicates.

## 2. Current known state

The following mechanisms have reportedly been implemented and verified:

- Authoritative Webkernel package source and package consistency verification.
- Request-scoped release snapshots.
- Dynamic rendering mode.
- Worker state reset.
- Atomic generation activation and rollback.
- Locale resolution before provider lookup.
- Deployment-built route manifests.
- Generic document collections.
- Localized document fallback.
- Shared heading IDs.
- Search-index reuse.
- Dynamic source invalidation.
- Document deployment artifacts.
- Fragment compiler.
- Fragment store.
- Lazy producers.
- Fragment boundary validation.
- Output buffer and exception cleanup.
- Cache failure handling.
- Cache kill switches.
- Per-site storage limits.
- Home and legal fragment integration.
- App-owned footer component.
- Navigation timing without a duplicate document request.
- Server-Timing.
- Deployment artifact retention.
- Composer package validation.
- Benchmark tooling.

These are existing assets to preserve and build upon.

Do not recreate these mechanisms merely to demonstrate activity.

Verify their actual integration where necessary, especially if their current implementation contributes to the remaining performance problems.

## 3. Performance is not yet accepted

The available measurements establish that the performance objective remains unsatisfied.

Reported staging measurements:

- Home median server duration: approximately 76.66 ms.
- Pricing policy median server duration: approximately 99.27 ms.
- All 20 valid repeated-hit requests exceeded 29 ms.

Reported local measurements suggest considerably lower warm-request durations, but the environment differs from staging and the results contain significant outliers.

The staging generation used for those measurements may not contain the latest local changes.

Therefore:

- Do not claim that performance acceptance has been achieved.
- Do not treat cache hits as proof that the application is sufficiently fast.
- Do not treat the presence of caching infrastructure as proof that it is effective.
- Do not treat local PHP built-in server measurements as equivalent to staging PHP-FPM measurements.
- Do not assume that warming alone will solve the problem.
- Do not fabricate performance improvements.

The objective remains a server-side rendering duration of 29 ms, interpreted according to the current specification and documented benchmark conditions.

Report median, p95, maximum, and the number of requests exceeding the target separately.

A median below 29 ms does not establish that all requests meet the target.

## 4. Establish deployment provenance before optimization

Determine precisely what code and artifacts the staging application currently executes.

Inspect the deployment workflow, installed Composer packages, release receipt, package revisions, generated artifacts, and relevant runtime configuration.

Establish whether the currently deployed generation includes the latest local implementation.

A generation identifier alone is insufficient to prove code equivalence.

Verify the relationship between:

- The authoritative Webkernel source.
- The application repository.
- Installed Composer packages.
- Generated deployment artifacts.
- The active staging generation.
- The actual code executed by PHP.

Where existing tooling already provides this information, reuse it.

Where necessary, implement minimal, reusable release provenance diagnostics.

Do not expose filesystem paths, secrets, credentials, or sensitive deployment details publicly.

If the latest code has not been deployed, use the authorized deployment workflow to deploy it to staging where permissions and tooling permit.

Do not deploy to production merely to obtain benchmark results.

Do not continue drawing conclusions from an obsolete staging generation.

## 5. Profile actual remaining request-time costs

The next major engineering objective is identifying why warm staging requests remain expensive.

Use actual measurements rather than speculative optimization.

Obtain useful phase attribution for representative requests.

Inspect and measure, where applicable:

- HTTP entry and preflight.
- Composer autoloading.
- Configuration loading.
- Deployment receipt and snapshot resolution.
- Service container initialization.
- Package initialization.
- Site boot callbacks.
- Routing.
- Site and page discovery.
- Provider resolution.
- Locale resolution.
- Translation registry initialization.
- Asset registration.
- View initialization.
- Compiled view execution.
- Component construction.
- Slot processing.
- Fragment lookup.
- Document artifact lookup.
- Markdown processing.
- Search-index preparation.
- Database access.
- Catalogue data access.
- Currency and rate resolution.
- Session initialization.
- CSRF token generation.
- Response assembly.
- Security header preparation.
- Profiling overhead.
- Filesystem reads and metadata checks.

Identify repeated work, unnecessary eager initialization, and operations that could safely occur during deployment instead of during every request.

Measure invocation counts where wall-clock attribution alone is insufficient.

Investigate differences between local and staging behaviour, including:

- PHP version and SAPI.
- PHP-FPM configuration.
- OPcache configuration.
- Filesystem performance.
- Storage topology.
- Process initialization.
- Realpath caching.
- Package loading.
- Database latency.
- Session storage.
- Hosting resource constraints.
- Deployment configuration.

Do not assume that any of these is a bottleneck before obtaining evidence.

Avoid spending excessive time instrumenting mechanisms that already have useful diagnostics.

Reuse existing profiling facilities.

## 6. Optimize the measured hot path

Once meaningful measurements identify expensive operations, eliminate or reduce those costs.

Prefer architectural improvements that benefit every Webkernel consumer.

Examples of potentially useful directions include:

- Deployment-built metadata instead of repeated runtime discovery.
- Lazy initialization instead of eager initialization.
- Request-scoped memoization instead of repeated resolution.
- Immutable release artifacts instead of unnecessary runtime file scanning.
- Reusing validated metadata instead of reconstructing it.
- Avoiding unnecessary service or package initialization on routes that do not need those services.
- Avoiding unnecessary session initialization on genuinely public requests.
- Moving deterministic public producers outside repeated request execution.
- Reducing unnecessary component and view-engine overhead.
- Eliminating redundant filesystem operations.
- Eliminating duplicated database or configuration reads.

These are investigation directions, not mandatory implementations.

Choose optimizations based on observed costs and the existing architecture.

Do not introduce unnecessary complexity for negligible or unmeasured benefits.

Do not remove required functionality or security checks to improve benchmark figures.

Preserve:

- Authorization.
- Session correctness.
- CSRF protection.
- CSP nonce correctness.
- Localization.
- Dynamic content.
- Request-specific state.
- Correct response headers.
- Error handling.
- Existing application behaviour.

After each meaningful optimization:

1. Run relevant correctness tests.
2. Measure the affected exclusive cost.
3. Measure the complete request.
4. Compare against the previous equivalent conditions.
5. Retain, revise, or remove the optimization according to the evidence.
6. Immediately continue with the next measured bottleneck.

Do not stop after merely identifying a bottleneck.

If a bottleneck is actionable, fix it.

## 7. Improve the first visitor experience

The first genuine visitor after deployment should not unnecessarily pay for deterministic public work that could have been completed beforehand.

Investigate and implement an appropriate deployment-time or controlled post-activation warming mechanism for eligible public fragments.

Prefer building deterministic, finite public artifacts before the generation becomes active whenever the existing architecture permits.

Where a fragment genuinely requires an activated runtime, implement a controlled warming mechanism consistent with the deployment architecture.

The warming mechanism must be reusable across sites.

It must not hardcode Numerimondes URLs or presentation.

Site applications should declare eligible warm-up targets through configuration.

Consider:

- Registered public route families.
- Supported locales.
- Document collections.
- Finite public fragment variants.
- Explicitly selected high-value pages.
- Relevant currency variants where justified.
- Published data revisions.

Do not indiscriminately warm every possible combination.

Do not generate unbounded variants.

Do not warm authenticated pages using real user sessions.

Do not persist private content, CSRF tokens, CSP nonces, personalized state, submitted fields, or permission-dependent content in shared artifacts.

Do not trigger commercial actions, mutations, analytics side effects, or other unintended operations during warming.

Ensure that warming:

- Is bounded.
- Is observable.
- Can be disabled.
- Handles failures safely.
- Uses the correct release generation.
- Respects site isolation.
- Does not publish partial artifacts.
- Does not introduce a second rendering architecture.
- Preserves dynamic rendering.

Determine whether warming should be part of artifact construction, deployment activation, post-activation operations, or a combination justified by the actual implementation.

Prefer the architecture that provides the earliest safe availability of prepared public content without unnecessary operational complexity.

Test the actual first request after deployment.

Distinguish between:

- Cold PHP processes.
- Cold OPcache.
- Cold application fragments.
- Cold document artifacts.
- Cold filesystem caches.
- Cold nodes joining an existing deployment.

Do not conflate these distinct scenarios.

Warming HTML fragments does not necessarily warm PHP processes or eliminate bootstrap costs.

Measure the effect instead of assuming it.

## 8. Review deployment efficiency and reliability

The remote server already builds deployment artifacts through the existing deployment workflow.

Preserve this capability.

Inspect the actual responsibilities of:

- `deploy.sh`.
- Composer installation.
- Package registration.
- Package asset publication.
- Deployment artifact builders.
- Generation publication.
- Post-deployment operations.
- Existing synchronization tooling.

Identify unnecessary duplicated operations.

Ensure that a successful deployment leaves the application ready to serve requests with the correct release, compiled views, route artifacts, document artifacts, required assets, and eligible prepared fragments.

Where appropriate, improve the deployment sequence so that public deterministic work is completed before the first visitor needs it.

Preserve atomic generation activation and rollback.

Do not perform unnecessary dependency installations or asset rebuilds when the relevant inputs have not changed.

Do not skip required operations merely because they are expensive.

Use dependency revisions or fingerprints where appropriate to determine whether work is required.

Keep deployment-time work separate from request-time latency measurements.

## 9. Dependable UI integration

Investigate the current Dependable UI integration thoroughly.

The current reported state includes:

- Dependable UI is not declared as a Composer dependency of the site.
- `web-sync.config.json` publishes a separate distribution to another destination.
- The application uses local copies of CSS and JavaScript.
- Webkernel supports package-based component and asset registration.

Determine the actual purpose and consumers of each existing distribution mechanism.

Inspect the authoritative Dependable UI package, its Composer metadata, its Webkernel declarations, its frontend build process, and its distribution artifacts.

Determine the appropriate integration architecture.

The desired outcome is a clean and reliable package integration without unnecessary manual asset copies or duplicated distribution responsibilities.

Where Dependable UI is intended to be consumed as a Webkernel package:

- Declare the appropriate Composer dependency.
- Integrate package registration through the existing Webkernel mechanism.
- Register components and assets through the appropriate package declarations.
- Make the application consume the authoritative distributed assets.
- Remove obsolete application-local copies after their consumers have been migrated and verified.
- Remove unnecessary manual integration steps.
- Ensure that deployed installations receive the required assets.

Do not assume that Composer dependency declaration automatically replaces an unrelated external publication workflow.

Determine whether the separate synchronization destination serves another application, distribution channel, website, or independent consumer.

If it serves an independent legitimate purpose, preserve that purpose.

If it exists solely because the application's package integration was incomplete, migrate its consumers and remove the obsolete mechanism.

Do not delete a distribution pipeline without establishing its actual consumers.

Do not add arbitrary Composer scripts merely to reproduce an existing manual process.

Do not introduce application-specific package initialization when a generic Webkernel declaration already solves the problem.

Verify:

- Fresh dependency installation.
- Package discovery.
- Component resolution.
- CSS availability.
- JavaScript availability.
- Asset URLs.
- Deployment artifact compatibility.
- Development behaviour.
- Production-mode behaviour.
- Relevant browser behaviour.
- Absence of obsolete duplicate assets.

Preserve the application's existing appearance and interactions.

## 10. Complete the site-wide rollout

Do not assume that home and legal pages alone establish site-wide acceptance.

Reconcile the actual route inventory with the current implementation.

Inspect representative route families, including:

- Home.
- Editorial pages.
- Projects.
- Services.
- Catalogue.
- Pricing.
- Legal documents.
- Contact.
- Inquiry.
- Shortlist.
- Account.
- Error responses.
- Relevant mounted applications.
- Relevant API, asset, download, and redirect routes.

Identify remaining unnecessary request-time work.

Integrate reusable rendering and caching mechanisms wherever they produce meaningful benefits and satisfy correctness requirements.

Do not force fragment caching into every route or component.

Dynamic rendering remains appropriate wherever caching provides no meaningful benefit or would complicate correctness.

For mixed public/private pages, ensure that reusable public regions do not accidentally capture private producers.

Verify that every route family retains its intended behaviour.

Document deliberately dynamic routes and regions with concise reasons where relevant.

## 11. Package ownership and architecture

Continue respecting the established architecture and subsequent maintainer decisions.

Generic mechanisms belong in reusable Webkernel packages.

Site-specific presentation belongs to the site application.

Do not move Numerimondes-specific footer markup, CSS, labels, links, or interactions into generic framework packages.

Do not introduce temporary application-level framework implementations.

Do not create two independently maintained implementations of the same mechanism.

Do not introduce backward compatibility layers for obsolete internal architecture.

Migrate affected internal consumers and remove superseded implementations.

Preserve business data, product behaviour, and valid independent distribution channels.

Use existing package capabilities before introducing new packages or abstractions.

Avoid overengineering.

Configuration must be understandable and usable.

Use meaningful `*.example.php` files where deployment-specific or optional configuration examples are appropriate.

Examples must reflect actual implemented configuration schemas.

Do not introduce undocumented empty configuration files.

Do not invent configuration options without consumers.

Keep technical documentation and code comments in English.

## 12. Complete acceptance testing

The existing syntax checks and targeted tests are valuable but do not establish complete acceptance.

Run the relevant existing tests.

Add missing tests where needed.

Complete the unverified acceptance scenarios, including:

- First request after deployment.
- First fragment miss.
- Repeated fragment hits.
- Cold-node behaviour where the environment permits.
- Concurrent misses.
- Anonymous requests.
- Authenticated requests using authorized test accounts.
- Multiple independent sessions.
- Supported locales.
- Configured locale fallback.
- Relevant currency variants.
- Dynamic content updates.
- Automatic invalidation.
- Deployment activation.
- Rollback.
- Cache disablement.
- Failed cache writes.
- Corrupt cache entries.
- Request-specific nonce and CSRF behaviour.
- Asset and component integration.
- Relevant browser interactions.

Verify that cache hits genuinely skip expensive producers.

Verify that private content remains request-specific.

Verify that the latest deployed generation corresponds to the implementation being tested.

Do not substitute a successful syntax check for a functional test.

Do not report a scenario as verified if it has not actually been exercised.

Fix actionable failures immediately.

## 13. Complete the benchmark protocol

Use the existing benchmark harness and improve it where necessary.

Establish comparable conditions between measurements.

Record:

- Environment.
- Active generation.
- Relevant package revisions.
- PHP SAPI and configuration.
- Profiling mode.
- Route.
- Response status.
- Sample count.
- Concurrency.
- Cache outcome.
- Server duration.
- TTFB.
- Median.
- P95.
- Maximum.
- Number of requests exceeding 29 ms.

Use sufficient valid samples to support meaningful conclusions.

Ten requests may be useful for diagnosis but are not sufficient to establish robust latency-tail behaviour.

Separate diagnostic runs from final acceptance runs.

Compare profiling-on and profiling-off behaviour.

Separate first-miss, first-visit, repeated-hit, and concurrency results.

Exclude invalid responses from rendering performance measurements, while reporting their occurrence separately.

Do not compare unrelated environments as though they were identical.

Where an equivalent baseline is available, perform an apples-to-apples comparison.

Where an equivalent baseline cannot be recovered, state that limitation rather than fabricating a comparison.

If warm requests still exceed the target, continue investigating and correcting measured bottlenecks.

If the target cannot be achieved because of an evidenced external infrastructure constraint, document that constraint precisely.

Do not claim that infrastructure is responsible without measurements supporting that conclusion.

## 14. Independent final audit

After the remaining implementation and optimization work appears complete, perform an independent acceptance audit.

Compare the current application, packages, deployment workflow, tests, benchmark results, and actual staging behaviour against the reconciled requirements.

Identify:

- Unfinished implementation.
- Disconnected mechanisms.
- Obsolete code.
- Duplicate assets or distribution mechanisms.
- Incorrect package ownership.
- Missing automatic invalidation.
- Unsafe cache boundaries.
- Incorrect deployment assumptions.
- Unverified acceptance scenarios.
- Unsubstantiated performance claims.
- Remaining actionable performance bottlenecks.

Resolve actionable findings.

Do not return them to the user as a new list of work that you could have completed yourself.

Repeat relevant tests and measurements after corrections.

Use a separate agent for independent verification where beneficial and supported.

Do not create excessive agent duplication that wastes the user's limited execution quota.

## 15. Mandatory continuous execution

This is not an assignment to produce another plan.

This is not an assignment to explain why performance is currently insufficient.

This is not an assignment to recommend future improvements.

The user already understands that work remains.

Execute the following loop:

1. Recover the current implementation state.
2. Select an actionable unfinished requirement.
3. Obtain the minimum evidence necessary.
4. Implement the appropriate solution.
5. Integrate it.
6. Test it.
7. Measure its effect where applicable.
8. Fix discovered issues.
9. Record concise verification evidence.
10. Immediately continue with the next actionable requirement.

After each completed optimization, continue with the next bottleneck.

After each completed integration, continue with the next unfinished integration.

After each successful test, continue with the next required verification.

After each benchmark, investigate actionable problems revealed by its results.

After each audit finding, resolve the finding.

Do not treat these steps as conversation boundaries.

Do not voluntarily terminate after completing an individual task.

Do not voluntarily terminate after updating a checklist.

Do not voluntarily terminate after reporting a benchmark.

Do not voluntarily terminate because another workstream remains.

The remaining work is the reason to continue execution.

## 16. Execution efficiency and quota preservation

The user has a limited five-hour model usage budget.

Optimize for verified engineering results per unit of model consumption.

Avoid:

- Repeated architectural reviews.
- Repeated repository-wide scans.
- Repeated reading of unchanged documentation.
- Repeated summaries.
- Excessive conversational output.
- Excessive delegation overhead.
- Agents independently rediscovering the same information.
- Unnecessary refactoring.
- Documentation disproportionate to the implementation.
- Premature termination requiring repeated user interventions.

Reuse existing execution state and test infrastructure.

Batch independent operations where appropriate.

Use parallel agents selectively, not indiscriminately.

If an execution environment requires progress messages, keep them minimal and continue immediately afterward.

Do not spend the execution budget telling the user what you intend to do when you can actually perform the work.

## 17. Completion gate

Before voluntarily ending execution, determine whether:

- The latest implementation is correctly deployed and identified.
- Remaining request-time bottlenecks have been investigated.
- Actionable performance problems have been corrected.
- First-visit preparation has been implemented and verified where beneficial.
- Dependable UI integration has been resolved.
- Obsolete duplicate assets and mechanisms have been removed where appropriate.
- Remaining route families have been assessed and integrated where appropriate.
- Applicable acceptance scenarios have been exercised.
- Relevant tests pass.
- Benchmark results support the stated conclusions.
- The independent audit has been completed.
- Any actionable audit finding remains.
- Any further meaningful implementation or verification action is possible.

If actionable work remains and further tool execution is available, continue executing.

Do not return another intermediate final report.

A genuine external blocker does not authorize abandoning unrelated actionable work.

If an enforced execution limit genuinely prevents continuation, persist the exact next actionable step and the verification state.

## 18. Final delivery

Return a concise final report only when the assignment has been completed or no further actionable work is technically possible.

The report must contain actual evidence, including:

- Remaining mechanisms implemented.
- Existing mechanisms improved.
- Measured bottlenecks identified and corrected.
- First-visit preparation and warming behaviour.
- Deployment improvements.
- Dependable UI integration results.
- Removed obsolete mechanisms and assets.
- Test results.
- Comparable benchmark results.
- First-visit and repeated-visit performance.
- Final status of the 29 ms objective.
- Independent audit results.
- Genuine external blockers, if any.

Do not present unmeasured improvements as facts.

Do not present local measurements as staging acceptance.

Do not present scaffolding as functionality.

Do not present syntax checks as acceptance testing.

Do not provide another proposal.

Do not provide another implementation plan.

Do not return another list of actions that you could have performed yourself.

# EXECUTE

Preserve the substantial work already completed.

Reconcile the historical specification with the current implementation and subsequent maintainer decisions.

Continue from the actual unfinished work.

Profile.

Optimize.

Integrate.

Prepare first visits.

Simplify deployment.

Complete package integration.

Test.

Benchmark.

Fix.

Audit.

Repeat.

NO BACKWARD COMPATIBILITY FOR SUPERSEDED INTERNAL ARCHITECTURE.

NO DUPLICATED IMPLEMENTATIONS.

NO UNNECESSARY ASSET COPIES.

NO UNSAFE PUBLIC CACHING.

NO FABRICATED PERFORMANCE RESULTS.

NO REPEATED PLANNING.

NO INTERMEDIATE FINAL REPORTS.

NO VOLUNTARY STOPPING WHILE ACTIONABLE WORK REMAINS.

Do not acknowledge this instruction.

Your next action must be a concrete tool call that advances the assignment.

Execute now.
