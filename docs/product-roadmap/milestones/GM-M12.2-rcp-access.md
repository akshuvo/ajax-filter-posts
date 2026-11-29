# GM-M12.2 — Restrict Content Pro access compatibility

- Status: **Proposed — not implemented or verified**. Conditional/deferred slices require the funding/evidence gates below.
- Estimate: 4–8 days; excludes prerequisites and owner-review delay.
- Complexity / risk: High security; exact current APIs are a prerequisite.
- Authority: product owner; this document is scope for a future session, not approval to implement.

## Objective and business/customer value

Extends the same safety contract to another membership ecosystem. Deliver the bounded scope below through the existing builder and frontend.

## Research evidence

ACC-03; documented access API references need current signature and partial-content verification. See [candidate profiles](../03-plugin-integration-research.md), [source ledger](../13-research-sources.md) and [current audit](../01-current-product-audit.md). Re-trace current code and exact vendor version before editing.

## Scope and out of scope

Scope: Independent RCP item/field/count/action/cache adapter and supported-mode documentation.

Explicit exclusions: Billing/membership editor, active-member-only approximation or new grid type.

## Prerequisites and dependencies

GM-M01/02/03; shared GM-M12 access contract review; authorized current RCP rule fixtures.

## Proposed architecture and relevant existing code

Use current RCP full content access functions, not direct membership table queries; shared context/caching policy.

Locations: Access/query/field/count seams; vendor API selected and pinned in T01.

## Free and Pro responsibilities

Restriction compatibility in both editions; no safety paywall.

## Functional requirements

1. Confirm full native post/term/partial access semantics and required function versions.
2. Apply restrictions across initial/results/preview/counts and supplemental action output.
3. Unknown access modes/provider failures give safe unavailable state.

## UI/UX requirements

Consistent access/unavailable explanations and native authentication actions. Match current builder/frontend styling. All relevant default/loading/empty/error/disabled states, visible focus, keyboard operation, focus restoration and localized ARIA messages are acceptance obligations.

## Security considerations

No browser identity or active-membership shortcut; full native policy governs. Validate/unslash input, use capabilities separately from nonces for privileged operations, prepared SQL/native APIs and output-context escaping. No client-selected user identity.

## Performance considerations

Request memoization, bounded query/refill and honest totals without unbounded filtering. Preserve abort/stale-response protection, cancel pending work on teardown and conditionally enqueue only used assets.

## Backward compatibility

Retain native restrictions/configuration and existing generic source behavior where safe. Preserve all three shortcode aliases, stored grid identity, hook signatures/events/selectors and unknown premium configuration.

## Implementation phases and task identifiers

- GM-M12.2-T01: Pin exact fixture/API/version evidence, reproduce current behavior and approve the bounded contract/PRD; ADR only for significant architecture change.
- GM-M12.2-T02: Implement the smallest scoped adapter/change and existing-builder controls; no unrelated refactor. Complete every mandatory card registration touchpoint whenever introducing or modifying a block.
- GM-M12.2-T03: Verify acceptance, negative cases and edition/host interactions; update evidence/docs and review both diffs. Conditional spikes record go/no-go before dependent implementation.

## Acceptance criteria

1. Opposite and expired memberships match native access/teaser oracle.
2. Guest counts and card fields do not reveal protected records.
3. Missing provider and cross-user cache states remain safe while configuration survives.

## Automated testing requirements

Real RCP access fixtures and shared two-user/cross-endpoint/cache tests. Use [testing strategy](../11-compatibility-testing-strategy.md): meaningful regression cases, changed PHP/JS syntax checks, relevant existing suites and both repository whitespace checks. Real third-party compatibility requires WordPress/database tests, not mocks alone.

## Manual QA scenarios

Guest/authorized/expired, partial restriction, post/term rules, cached request and inactive dependency. Also check Free-only/Free+Pro, missing dependency, initial/preview/AJAX/count/URL parity, empty/error/retry and responsive keyboard behavior where applicable. Use disposable fixtures; never change owner settings/grids incidentally.

## Documentation requirements

Update owning integration/compatibility docs, supported-version/mode table, field/action/filter limitations and acceptance evidence. Keep Pro internals in Pro and cross-link the single [roadmap](../12-development-roadmap.md).

## Definition of done

All criteria have passing automated/manual evidence for the scoped version pairs; safety, scale, accessibility and backward compatibility gates pass; docs reflect actual supported behavior; both diffs are reviewed and clean; limitations/exclusions and not-run cases are explicit. No commit/push/tag/release without separate request. A proposal or successful spike alone is not a verified production integration. [Continuous gates](README.md) apply.
