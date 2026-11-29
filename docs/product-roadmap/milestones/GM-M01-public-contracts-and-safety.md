# GM-M01 — Public contracts, access boundaries and instance identity

- Status: **Implemented — local verification passed; wider host/version QA remains open**
- Estimate: 8–15 engineering days, delivered as independently reviewable T01–T04 changes; excludes prerequisites and owner-review delay.
- Complexity / risk: High correctness/security and legacy-regression risk; reproduce concerns before choosing fixes.
- Authority: product owner authorized sequential implementation on 2026-11-29 without per-milestone approval.

## Objective and customer/business value

Make saved constraints, public field access, dependency failures and repeated-grid identity predictable before expanding sources. Protects existing users and reduces the support/security cost of every future adapter.

## Evidence and current behavior

AUD-01–08; public render accepts runtime state, fields have separate read paths, layout CPT has core REST exposure, and B09 repeats DOM IDs. Read the [audit](../01-current-product-audit.md), [architecture proposal](../05-integration-architecture.md) and [sources](../13-research-sources.md); re-trace actual code before editing.

## Scope and explicit exclusions

Scope: Characterize public/query/field policy, saved allowlists, final safety invariants, core layout REST capability boundary, required-provider fallback and DOM placement identity.

Out of scope: No new third-party adapters, licensing redesign, storage rewrite or unrelated bug cleanup.

## Prerequisites and dependencies

GM-M00 discovery delivered; sequential implementation authorized. Disposable role/private/password fixtures and access to both current repositories.

## Proposed architecture and relevant code

One validated runtime/context service used by initial render, preview, results and counts; preserve current hooks and add invariant enforcement around them. Separate saved grid ID from DOM placement ID.

Locations: inc/Engine/Query_Builder.php build_args; inc/REST/Grids_Controller.php extract_runtime_params; inc/Storage/Layout_CPT.php; inc/Engine/Grid_Renderer.php; inc/Blocks.php; Pro-owned action/query surfaces via companion audit.

## Free and Pro responsibilities

Free owns shared validation/context/identity and management boundaries. Pro consumes the policy for its fields, counts and actions; no proprietary implementation copied into Free.

## Functional requirements

1. Bind visitor taxonomies, meta fields, sort IDs and values to saved or explicitly published capabilities; bound sizes/pages/search without accepting raw query plans.
2. Define fixed versus visitor search semantics, trustworthy archive context and final public visibility/password rules after extension filters.
3. Characterize lower-role direct layout REST reads/writes and align permissions with owning grid management policy.
4. Required query/access providers fail closed; optional presentation omissions remain explicit and premium data round-trips.
5. Give repeated placements unique DOM/ARIA targets while retaining saved IDs and existing occurrence URL namespaces.

## UI/UX and accessibility requirements

Inline dependency/invalid-state errors, actionable admin guidance, preserved cards on request errors; no visitor-facing stack traces. Retain focus and current URL scope. Match existing builder/frontend tokens; localized strings, semantic controls, visible focus, keyboard Escape/Tab/Enter/Space and responsive states are required where applicable.

## Security considerations

Enforce capabilities separately from nonces; unslash/validate transport input; escape by context. Test post/field/count/action exposure and core alternate routes. Do not trust client identity or use protected-key hiding as full authorization.

## Performance considerations

Bound facet/value/context payloads and query work; no new per-card access query without a batch/memoization strategy.

## Backward compatibility

Golden fixtures for three shortcode aliases, legacy HTML AJAX, saved config and unknown Pro keys. Existing event signatures and valid legacy URLs remain usable; document deliberate rejection of unsafe state.

## Implementation phases and task IDs

- GM-M01-T01 Add characterization of public state, alternate REST paths and dependency cases.
- GM-M01-T02 Implement minimal validation/context/visibility policy in shared paths.
- GM-M01-T03 Align Pro consumers and repeated placement IDs; add safe UI errors.
- GM-M01-T04 Run paired security/compatibility scenarios and update current contracts.

## Acceptance criteria

1. Unconfigured/private meta/tax/sort state cannot broaden saved results or leak counts/HTML/data attributes.
2. Guest/private/password/deleted and lower-role management fixtures obey the approved policy on every surface.
3. Two placements of one grid have unique IDs, working labels/drawer targets and independent state/history.
4. Absent required providers never turn a constrained grid into all posts; restoration preserves original configuration.
5. Initial, preview, public results and counts agree on the permitted result universe.

## Automated testing requirements

Focused PHP/WordPress integration permission/query tests plus existing URL/meta/registry suites; new race and required-provider contract cases. Syntax checks on changed PHP/JS and both diff checks. Follow the [testing strategy](../11-compatibility-testing-strategy.md); add meaningful regressions, not implementation-mirroring checks. Application changes require php -l / node --check as applicable and git diff --check in both repositories.

## Manual QA scenarios

Free-only and paired plugin environments; guest/subscriber/admin; two repeated grids, mixed legacy/v2, malformed/expired context, failure/retry, back/forward and keyboard drawer. Record exact version pairs and not-run cases. Run on disposable fixtures; never change the owner's existing grids/settings as incidental QA.

## Documentation requirements

Current integration/compatibility docs, an approved feature PRD and ADR only for changed public/context contracts; evidence ledger. Update this milestone with actual acceptance evidence only after implementation and verification.

## Definition of done

All acceptance criteria have recorded passing evidence; security/performance/accessibility/Free-only and paired scenarios are complete for affected paths; docs and compatibility notes reflect actual behavior; both diffs are reviewed and whitespace clean; outstanding exclusions/limits are explicit. No commit, push, tag, release or publication without a separate request. See [continuous gates](README.md). Do not mark this milestone implemented because this planning document exists.

## Implementation acceptance evidence — 2026-11-29

See the [central execution log](../15-implementation-log.md) for implementation decisions, exact tests, benchmark measurements, changed-file manifest and remaining manual/version certification. No commit, release, plugin/theme toggle or existing saved-grid/settings edit was performed. Local evidence is not a blanket compatibility certification.
