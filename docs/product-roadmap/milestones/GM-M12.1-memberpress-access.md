# GM-M12.1 — MemberPress rule compatibility

- Status: **Proposed — not implemented or verified**. Conditional/deferred slices require the funding/evidence gates below.
- Estimate: 5–9 days; excludes prerequisites and owner-review delay.
- Complexity / risk: High security and paid-fixture maintenance.
- Authority: product owner; this document is scope for a future session, not approval to implement.

## Objective and business/customer value

Safe membership-site discovery without pretending membership is a new content source. Deliver the bounded scope below through the existing builder and frontend.

## Research evidence

ACC-01; rules include partial, URI and drip semantics beyond active membership. See [candidate profiles](../03-plugin-integration-research.md), [source ledger](../13-research-sources.md) and [current audit](../01-current-product-audit.md). Re-trace current code and exact vendor version before editing.

## Scope and out of scope

Scope: Independent MemberPress full-rule query/card/count/action/cache compatibility.

Explicit exclusions: Membership management, subscription transactions or universal rule reimplementation.

## Prerequisites and dependencies

GM-M01/02/03; shared access contract from GM-M12 review; authorized MemberPress full-rule fixtures.

## Proposed architecture and relevant existing code

Adapter resolves documented full content/rule decisions and native teaser policy; uses shared access context and failure semantics.

Locations: Shared access/query/render/count interfaces; MemberPress official rule APIs finalized in T01.

## Free and Pro responsibilities

Security compatibility in Free and Pro; premium presentation optional, never protection itself.

## Functional requirements

1. Pin current supported full-rule access API; do not use active membership alone.
2. Test post/category/partial/URI/drip and override semantics before advertising compatibility.
3. Block unsupported rule modes explicitly rather than exposing full fields or broader results.

## UI/UX requirements

Native sign-in/access destination and honest administrator compatibility reason. Match current builder/frontend styling. All relevant default/loading/empty/error/disabled states, visible focus, keyboard operation, focus restoration and localized ARIA messages are acceptance obligations.

## Security considerations

Fail closed for unresolved required restrictions; no public entitlement proxy or role shortcuts. Validate/unslash input, use capabilities separately from nonces for privileged operations, prepared SQL/native APIs and output-context escaping. No client-selected user identity.

## Performance considerations

Bound rule evaluation and avoid retrieving full protected content merely to discard it. Preserve abort/stale-response protection, cancel pending work on teardown and conditionally enqueue only used assets.

## Backward compatibility

No change to MemberPress rules, existing templates or saved grids; document unsupported modes. Preserve all three shortcode aliases, stored grid identity, hook signatures/events/selectors and unknown premium configuration.

## Implementation phases and task identifiers

- GM-M12.1-T01: Pin exact fixture/API/version evidence, reproduce current behavior and approve the bounded contract/PRD; ADR only for significant architecture change.
- GM-M12.1-T02: Implement the smallest scoped adapter/change and existing-builder controls; no unrelated refactor. Complete every mandatory card registration touchpoint whenever introducing or modifying a block.
- GM-M12.1-T03: Verify acceptance, negative cases and edition/host interactions; update evidence/docs and review both diffs. Conditional spikes record go/no-go before dependent implementation.

## Acceptance criteria

1. Representative full/partial/drip fixtures produce native-equivalent allowed/teaser output.
2. Protected meta/media/count/attributes absent for unauthorized visitors and users.
3. Cross-user cached HTML and failed/missing rule provider cannot expose content.

## Automated testing requirements

Real MemberPress rule oracle and cross-route/cross-user access tests; shared field/count/dependency regressions. Use [testing strategy](../11-compatibility-testing-strategy.md): meaningful regression cases, changed PHP/JS syntax checks, relevant existing suites and both repository whitespace checks. Real third-party compatibility requires WordPress/database tests, not mocks alone.

## Manual QA scenarios

Guest/opposite/expired memberships, drip boundary, teaser override, API unavailable, multiple grids and cached request. Also check Free-only/Free+Pro, missing dependency, initial/preview/AJAX/count/URL parity, empty/error/retry and responsive keyboard behavior where applicable. Use disposable fixtures; never change owner settings/grids incidentally.

## Documentation requirements

Update owning integration/compatibility docs, supported-version/mode table, field/action/filter limitations and acceptance evidence. Keep Pro internals in Pro and cross-link the single [roadmap](../12-development-roadmap.md).

## Definition of done

All criteria have passing automated/manual evidence for the scoped version pairs; safety, scale, accessibility and backward compatibility gates pass; docs reflect actual supported behavior; both diffs are reviewed and clean; limitations/exclusions and not-run cases are explicit. No commit/push/tag/release without separate request. A proposal or successful spike alone is not a verified production integration. [Continuous gates](README.md) apply.
