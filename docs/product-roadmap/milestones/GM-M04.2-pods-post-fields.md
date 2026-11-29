# GM-M04.2 — Pods post-backed fields and relationships

- Status: **Proposed — not implemented or verified**. Conditional/deferred slices require the funding/evidence gates below.
- Estimate: 5–8 days for post mode; excludes prerequisites and owner-review delay.
- Complexity / risk: Medium–high; multiple storage modes.
- Authority: product owner; this document is scope for a future session, not approval to implement.

## Objective and business/customer value

Adds agency value with shared typed rendering rather than a separate Pods builder. Deliver the bounded scope below through the existing builder and frontend.

## Research evidence

FLD-04; Pods supports multiple content/storage types and ACT is not a WordPress post. See [candidate profiles](../03-plugin-integration-research.md), [source ledger](../13-research-sources.md) and [current audit](../01-current-product-audit.md). Re-trace current code and exact vendor version before editing.

## Scope and out of scope

Scope: Post-backed Pods scalar/media fields and bounded public relationship labels; explicit ACT/storage-mode detection.

Explicit exclusions: ACT results provider, arbitrary table queries, nested repeater filtering or complete user/term sources.

## Prerequisites and dependencies

GM-M01/02/03/04; exact Pods versions and post-backed fixtures.

## Proposed architecture and relevant existing code

Native Pods APIs feed shared descriptors and batch loaders. Optional real post identity only; refuse non-post sources until GM-M13 contract approval.

Locations: Free field/renderer/context seams and Pro adapter registration; Pods public field/content APIs.

## Free and Pro responsibilities

Free existing generic CPT/meta paths; Pro typed Pods features; core infrastructure remains shared.

## Functional requirements

1. Distinguish CPT, extended-object/table field and ACT modes.
2. Only supported storage/operator pairs can filter/sort; relationships use bounded accessible targets.
3. Absent Pods preserves config and required-source unavailable state.

## UI/UX requirements

Field picker states supported mode and why a field can display but cannot filter. Match current builder/frontend styling. All relevant default/loading/empty/error/disabled states, visible focus, keyboard operation, focus restoration and localized ARIA messages are acceptance obligations.

## Security considerations

Apply target-item and field access before relationship hydration. Validate/unslash input, use capabilities separately from nonces for privileged operations, prepared SQL/native APIs and output-context escaping. No client-selected user identity.

## Performance considerations

Bound relationship IDs and prime referenced records; no query per relationship per card. Preserve abort/stale-response protection, cancel pending work on teardown and conditionally enqueue only used assets.

## Backward compatibility

No rewriting existing Pods raw-key grids or global Pods query filters. Preserve all three shortcode aliases, stored grid identity, hook signatures/events/selectors and unknown premium configuration.

## Implementation phases and task identifiers

- GM-M04.2-T01: Pin exact fixture/API/version evidence, reproduce current behavior and approve the bounded contract/PRD; ADR only for significant architecture change.
- GM-M04.2-T02: Implement the smallest scoped adapter/change and existing-builder controls; no unrelated refactor. Complete every mandatory card registration touchpoint whenever introducing or modifying a block.
- GM-M04.2-T03: Verify acceptance, negative cases and edition/host interactions; update evidence/docs and review both diffs. Conditional spikes record go/no-go before dependent implementation.

## Acceptance criteria

1. Supported scalar/media values and relation labels match native fixtures without N+1 queries.
2. ACT/custom-table modes cannot masquerade as standard post meta or fake post IDs.
3. Guest cannot discover private relationship targets through labels/counts.

## Automated testing requirements

Mode/type/access/batch contracts, real-DB supported post-mode cases and registry/Free-only regressions. Use [testing strategy](../11-compatibility-testing-strategy.md): meaningful regression cases, changed PHP/JS syntax checks, relevant existing suites and both repository whitespace checks. Real third-party compatibility requires WordPress/database tests, not mocks alone.

## Manual QA scenarios

Standard/table mode, missing relation target, inaccessible target, ACT selected, two grids and plugin inactive. Also check Free-only/Free+Pro, missing dependency, initial/preview/AJAX/count/URL parity, empty/error/retry and responsive keyboard behavior where applicable. Use disposable fixtures; never change owner settings/grids incidentally.

## Documentation requirements

Update owning integration/compatibility docs, supported-version/mode table, field/action/filter limitations and acceptance evidence. Keep Pro internals in Pro and cross-link the single [roadmap](../12-development-roadmap.md).

## Definition of done

All criteria have passing automated/manual evidence for the scoped version pairs; safety, scale, accessibility and backward compatibility gates pass; docs reflect actual supported behavior; both diffs are reviewed and clean; limitations/exclusions and not-run cases are explicit. No commit/push/tag/release without separate request. A proposal or successful spike alone is not a verified production integration. [Continuous gates](README.md) apply.
