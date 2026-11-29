# GM-M16 — Conditional dependent-facet refinement

- Status: **Proposed — not implemented or verified**. Conditional/deferred slices require the funding/evidence gates below.
- Estimate: 5–9 days after demand gate; excludes prerequisites and owner-review delay.
- Complexity / risk: Medium state/race/UX risk.
- Authority: product owner; this document is scope for a future session, not approval to implement.

## Objective and business/customer value

Makes large hierarchical catalogues easier to explore without another query engine. Deliver the bounded scope below through the existing builder and frontend.

## Research evidence

Dynamic counts/hide-empty already exist; explicit acyclic parent-child facet dependency not found. See [candidate profiles](../03-plugin-integration-research.md), [source ledger](../13-research-sources.md) and [current audit](../01-current-product-audit.md). Re-trace current code and exact vendor version before editing.

## Scope and out of scope

Scope: Optional facet dependency graph, parent-change reset semantics and relevant zero/selected choices.

Explicit exclusions: General rules language, arbitrary JavaScript callbacks, geospatial queries or indexing engine.

## Prerequisites and dependencies

GM-M01/02/03/04; customer evidence that hide-empty counts alone do not meet the use case.

## Proposed architecture and relevant existing code

Extend existing facet descriptors/state normalization with bounded acyclic dependencies; server remains authoritative, counts reuse bounded engine.

Locations: Filter_Registry descriptors, builder Filters panel, frontend-v2 state/chips/URL/reset and Pro count/query consumers.

## Free and Pro responsibilities

Retain existing Free facets; Pro advanced dependency controls with shared validation and accessible states.

## Functional requirements

1. Reject cycles, unknown facet references and excessive depth.
2. Parent changes clear or retain children according to explicit policy; never keep hidden invalid selections.
3. Initial URLs, browser history, reset and parallel requests normalize to the same permitted state.

## UI/UX requirements

Progressive disclosure beside existing facets; clear disabled reason, focus preservation and localized updates. Match current builder/frontend styling. All relevant default/loading/empty/error/disabled states, visible focus, keyboard operation, focus restoration and localized ARIA messages are acceptance obligations.

## Security considerations

Dependencies constrain allowlisted fields/values only; cannot execute expressions/callbacks or broaden fixed constraints. Validate/unslash input, use capabilities separately from nonces for privileged operations, prepared SQL/native APIs and output-context escaping. No client-selected user identity.

## Performance considerations

Bound graph depth/size and batch choices/counts; no request per option. Preserve abort/stale-response protection, cancel pending work on teardown and conditionally enqueue only used assets.

## Backward compatibility

Absent dependency key preserves current independent facet behavior; old URLs/config remain valid. Preserve all three shortcode aliases, stored grid identity, hook signatures/events/selectors and unknown premium configuration.

## Implementation phases and task identifiers

- GM-M16-T01: Pin exact fixture/API/version evidence, reproduce current behavior and approve the bounded contract/PRD; ADR only for significant architecture change.
- GM-M16-T02: Implement the smallest scoped adapter/change and existing-builder controls; no unrelated refactor. Complete every mandatory card registration touchpoint whenever introducing or modifying a block.
- GM-M16-T03: Verify acceptance, negative cases and edition/host interactions; update evidence/docs and review both diffs. Conditional spikes record go/no-go before dependent implementation.

## Acceptance criteria

1. Category-to-subcategory fixture narrows correctly with zero-result and selected-zero choices.
2. Cycles/stale references rejected with useful admin errors; missing dependent provider fails safely.
3. Rapid parent changes never apply stale child/results requests or corrupt a second grid URL.
4. Keyboard/live-region behavior and back/forward restore valid dependency state.

## Automated testing requirements

Dependency graph/value normalization tests, real count oracle and existing URL/meta/race regressions. Use [testing strategy](../11-compatibility-testing-strategy.md): meaningful regression cases, changed PHP/JS syntax checks, relevant existing suites and both repository whitespace checks. Real third-party compatibility requires WordPress/database tests, not mocks alone.

## Manual QA scenarios

Two-level/three-level hierarchy, parent clear, stale child URL, rapid changes, two grids, empty choices and 375px drawer. Also check Free-only/Free+Pro, missing dependency, initial/preview/AJAX/count/URL parity, empty/error/retry and responsive keyboard behavior where applicable. Use disposable fixtures; never change owner settings/grids incidentally.

## Documentation requirements

Update owning integration/compatibility docs, supported-version/mode table, field/action/filter limitations and acceptance evidence. Keep Pro internals in Pro and cross-link the single [roadmap](../12-development-roadmap.md).

## Definition of done

All criteria have passing automated/manual evidence for the scoped version pairs; safety, scale, accessibility and backward compatibility gates pass; docs reflect actual supported behavior; both diffs are reviewed and clean; limitations/exclusions and not-run cases are explicit. No commit/push/tag/release without separate request. A proposal or successful spike alone is not a verified production integration. [Continuous gates](README.md) apply.
