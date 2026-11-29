# GM-M12 — Paid Memberships Pro access compatibility

- Status: **Proposed — not implemented or verified**. Conditional/deferred slices require the funding/evidence gates below.
- Estimate: 5–9 days; excludes prerequisites and owner-review delay.
- Complexity / risk: High security; must move earlier if an affected leak is reproduced.
- Authority: product owner; this document is scope for a future session, not approval to implement.

## Objective and business/customer value

Trustworthy restricted-content discovery in both editions. Deliver the bounded scope below through the existing builder and frontend.

## Research evidence

ACC-02; native access filters plus configurable archive/excerpt policy. See [candidate profiles](../03-plugin-integration-research.md), [source ledger](../13-research-sources.md) and [current audit](../01-current-product-audit.md). Re-trace current code and exact vendor version before editing.

## Scope and out of scope

Scope: PMPro query/card/field/count/action/cache compatibility; enforce hide/teaser policy.

Explicit exclusions: Membership catalogue, billing, enrollment writes or a generic permission replacement.

## Prerequisites and dependencies

GM-M01/02/03; PMPro fixtures for opposite/expired memberships and category rules.

## Proposed architecture and relevant existing code

Native PMPro access-context adapter; resolve policy before data exposure and counts. Query-level enforcement where supported; honest limited totals otherwise.

Locations: Shared access/query/field/count seams and initial/REST render service; vendor documented access filters.

## Free and Pro responsibilities

Restriction enforcement in both editions; optional premium badges/actions only after safety verified.

## Functional requirements

1. Use full native post/category decision including teaser settings and expiry.
2. Apply policy to every representation, including generic fields/images/quick views/counts.
3. Personalized responses bypass shared caches or use proven isolated scopes; required provider absence fails closed.

## UI/UX requirements

Explain unavailable/limited counts and configured teaser policy; optional sign-in action uses native destination. Match current builder/frontend styling. All relevant default/loading/empty/error/disabled states, visible focus, keyboard operation, focus restoration and localized ARIA messages are acceptance obligations.

## Security considerations

No role/membership shortcut, direct unfiltered SQL or client-side hiding; verify HTTP and internal cache policy. Validate/unslash input, use capabilities separately from nonces for privileged operations, prepared SQL/native APIs and output-context escaping. No client-selected user identity.

## Performance considerations

Batch/memoize decisions and bound refill; no full restricted catalogue scan for exact counts. Preserve abort/stale-response protection, cancel pending work on teardown and conditionally enqueue only used assets.

## Backward compatibility

Respect current PMPro user settings and generic grids; no rules/settings migration. Preserve all three shortcode aliases, stored grid identity, hook signatures/events/selectors and unknown premium configuration.

## Implementation phases and task identifiers

- GM-M12-T01: Pin exact fixture/API/version evidence, reproduce current behavior and approve the bounded contract/PRD; ADR only for significant architecture change.
- GM-M12-T02: Implement the smallest scoped adapter/change and existing-builder controls; no unrelated refactor. Complete every mandatory card registration touchpoint whenever introducing or modifying a block.
- GM-M12-T03: Verify acceptance, negative cases and edition/host interactions; update evidence/docs and review both diffs. Conditional spikes record go/no-go before dependent implementation.

## Acceptance criteria

1. Guest, member A/B and expired member see only permitted item fields/counts/actions.
2. Teaser-enabled and hide-all policies match native behavior without leaking protected body/meta.
3. Cache warm by one user cannot change another user's output.
4. Paging/totals stay correct or explicitly limited when access cannot be compiled efficiently.

## Automated testing requirements

Real PMPro role/rule matrix across endpoints and two-user cache leak regressions; no stubs-only certification. Use [testing strategy](../11-compatibility-testing-strategy.md): meaningful regression cases, changed PHP/JS syntax checks, relevant existing suites and both repository whitespace checks. Real third-party compatibility requires WordPress/database tests, not mocks alone.

## Manual QA scenarios

Login/logout, entitlement expiry, category inheritance, multiple grids, cached page/REST and inactive dependency. Also check Free-only/Free+Pro, missing dependency, initial/preview/AJAX/count/URL parity, empty/error/retry and responsive keyboard behavior where applicable. Use disposable fixtures; never change owner settings/grids incidentally.

## Documentation requirements

Update owning integration/compatibility docs, supported-version/mode table, field/action/filter limitations and acceptance evidence. Keep Pro internals in Pro and cross-link the single [roadmap](../12-development-roadmap.md).

## Definition of done

All criteria have passing automated/manual evidence for the scoped version pairs; safety, scale, accessibility and backward compatibility gates pass; docs reflect actual supported behavior; both diffs are reviewed and clean; limitations/exclusions and not-run cases are explicit. No commit/push/tag/release without separate request. A proposal or successful spike alone is not a verified production integration. [Continuous gates](README.md) apply.
