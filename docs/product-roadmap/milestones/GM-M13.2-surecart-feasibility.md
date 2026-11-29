# GM-M13.2 — SureCart local/API catalogue feasibility and conditional adapter

- Status: **Proposed — not implemented or verified**. Conditional/deferred slices require the funding/evidence gates below.
- Estimate: 3–5 days spike; conditional adapter 10–18 additional days; excludes prerequisites and owner-review delay.
- Complexity / risk: Very high API/lifecycle/support uncertainty.
- Authority: product owner; this document is scope for a future session, not approval to implement.

## Objective and business/customer value

Establishes whether a maintainable native integration is viable before committing to a remote dependency. Deliver the bounded scope below through the existing builder and frontend.

## Research evidence

COM-04; local sc_product exists but PHP models perform blocking HTTP calls; per-card API hydration is inappropriate. See [candidate profiles](../03-plugin-integration-research.md), [source ledger](../13-research-sources.md) and [current audit](../01-current-product-audit.md). Re-trace current code and exact vendor version before editing.

## Scope and out of scope

Scope: 3–5 day local-versus-API spike; only after recorded go decision, bounded public catalogue adapter.

Explicit exclusions: External synchronization service, subscription billing, private purchase/order data and arbitrary proxy.

## Prerequisites and dependencies

GM-M01/02/03/04/05; GM-M13 if non-post results needed; funded demand and authorized test store/API scope.

## Proposed architecture and relevant existing code

Prefer documented local product loop/public store capabilities; otherwise batched server API source with explicit cache/timeouts/rate/error policy and safe non-post fields.

Locations: Shared source/result/field/action interfaces; SureCart local-loop/API documentation selected in T01.

## Free and Pro responsibilities

Free shared contracts/generic local presentation; Pro conditional native adapter; no overhead on non-SureCart sites.

## Functional requirements

1. Map which filters/sorts/prices can be authoritative locally and which require API calls.
2. Define freshness, timeout, rate-limit, credential and unavailable-store semantics before implementation.
3. Keep pagination honest; unsupported filter/sort cannot be implemented by fetching all products.

## UI/UX requirements

Explain store availability/freshness and retry; disable unsupported controls and incompatible blocks. Match current builder/frontend styling. All relevant default/loading/empty/error/disabled states, visible focus, keyboard operation, focus restoration and localized ARIA messages are acceptance obligations.

## Security considerations

Server-only narrowly scoped credentials; no arbitrary host selection or customer/subscription API access. Validate/unslash input, use capabilities separately from nonces for privileged operations, prepared SQL/native APIs and output-context escaping. No client-selected user identity.

## Performance considerations

One bounded batch/page API plan, explicit timeout/response-size budget and context-safe cache; never block each frontend card. Preserve abort/stale-response protection, cancel pending work on teardown and conditionally enqueue only used assets.

## Backward compatibility

Local generic sc_product grids unchanged; provider required-state/version preserved and external outage is not empty content. Preserve all three shortcode aliases, stored grid identity, hook signatures/events/selectors and unknown premium configuration.

## Implementation phases and task identifiers

- GM-M13.2-T01: Pin exact fixture/API/version evidence, reproduce current behavior and approve the bounded contract/PRD; ADR only for significant architecture change.
- GM-M13.2-T02: Implement the smallest scoped adapter/change and existing-builder controls; no unrelated refactor. Complete every mandatory card registration touchpoint whenever introducing or modifying a block.
- GM-M13.2-T03: Verify acceptance, negative cases and edition/host interactions; update evidence/docs and review both diffs. Conditional spikes record go/no-go before dependent implementation.

## Acceptance criteria

1. Spike report contains supported operation table, API scopes, request count and measured latency.
2. Go/no-go explicitly records customer value and support cost; no-go is a valid discovery result.
3. If implemented, public catalogue fields/actions/counts match native test-store fixtures and outages preserve prior results.
4. No per-card remote requests, secret exposure, fabricated totals or default broad fallback.

## Automated testing requirements

Mocked HTTP error/timeout/rate contracts plus authorized test-store catalogue E2E; default WP path overhead benchmark. Use [testing strategy](../11-compatibility-testing-strategy.md): meaningful regression cases, changed PHP/JS syntax checks, relevant existing suites and both repository whitespace checks. Real third-party compatibility requires WordPress/database tests, not mocks alone.

## Manual QA scenarios

Local stale/missing sync, disconnected store, 429/timeout/malformed response, currency switch, two grids and guest browser. Also check Free-only/Free+Pro, missing dependency, initial/preview/AJAX/count/URL parity, empty/error/retry and responsive keyboard behavior where applicable. Use disposable fixtures; never change owner settings/grids incidentally.

## Documentation requirements

Update owning integration/compatibility docs, supported-version/mode table, field/action/filter limitations and acceptance evidence. Keep Pro internals in Pro and cross-link the single [roadmap](../12-development-roadmap.md).

## Definition of done

All criteria have passing automated/manual evidence for the scoped version pairs; safety, scale, accessibility and backward compatibility gates pass; docs reflect actual supported behavior; both diffs are reviewed and clean; limitations/exclusions and not-run cases are explicit. No commit/push/tag/release without separate request. A proposal or successful spike alone is not a verified production integration. [Continuous gates](README.md) apply.
