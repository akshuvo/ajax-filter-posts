# GM-M13.1 — FluentCart hybrid product adapter

- Status: **Proposed — not implemented or verified**. Conditional/deferred slices require the funding/evidence gates below.
- Estimate: 7–12 days after prerequisites; excludes prerequisites and owner-review delay.
- Complexity / risk: High hybrid-query/API stability risk.
- Authority: product owner; this document is scope for a future session, not approval to implement.

## Objective and business/customer value

Tests a second commerce engine without assuming Woo storage conventions. Deliver the bounded scope below through the existing builder and frontend.

## Research evidence

COM-03; products are WP-backed with custom product detail/variation tables and privileged management APIs. See [candidate profiles](../03-plugin-integration-research.md), [source ledger](../13-research-sources.md) and [current audit](../01-current-product-audit.md). Re-trace current code and exact vendor version before editing.

## Scope and out of scope

Scope: Public product profile, native batched price/variant/stock/category fields and safe purchase/detail actions.

Explicit exclusions: Management API proxy, orders/customers/subscriptions write workflows or unsupported bundles.

## Prerequisites and dependencies

GM-M01/02/03/04/05; native storefront-helper/visibility spike. GM-M13 only if proven necessary for queries/results.

## Proposed architecture and relevant existing code

Prefer WP selection plus native batch hydration; custom query/result bridge only after evidence. Translate minor-unit currency values via native APIs.

Locations: Shared source/query/field/action/asset contracts; FluentCart documented models/helpers and storefront APIs pinned in T01.

## Free and Pro responsibilities

Free generic product presentation/safety; Pro native FluentCart fields/query/actions.

## Functional requirements

1. Confirm supported public APIs and catalogue visibility before exposing fields.
2. Map product/variation/attribute queries to native storage without hardcoded table assumptions.
3. Keep effective filter price, formatted display and available action consistent.

## UI/UX requirements

Commerce field vocabulary with only supported FluentCart capabilities; purchase options redirect safely. Match current builder/frontend styling. All relevant default/loading/empty/error/disabled states, visible focus, keyboard operation, focus restoration and localized ARIA messages are acceptance obligations.

## Security considerations

No management credentials, protected downloads or customer/order data; public API selected explicitly. Validate/unslash input, use capabilities separately from nonces for privileged operations, prepared SQL/native APIs and output-context escaping. No client-selected user identity.

## Performance considerations

Batch native hydration and bounded table/API queries; no per-card ORM lazy-load cascade. Preserve abort/stale-response protection, cancel pending work on teardown and conditionally enqueue only used assets.

## Backward compatibility

Do not reuse Woo-specific raw keys; source identity additive and existing Woo grids unchanged. Preserve all three shortcode aliases, stored grid identity, hook signatures/events/selectors and unknown premium configuration.

## Implementation phases and task identifiers

- GM-M13.1-T01: Pin exact fixture/API/version evidence, reproduce current behavior and approve the bounded contract/PRD; ADR only for significant architecture change.
- GM-M13.1-T02: Implement the smallest scoped adapter/change and existing-builder controls; no unrelated refactor. Complete every mandatory card registration touchpoint whenever introducing or modifying a block.
- GM-M13.1-T03: Verify acceptance, negative cases and edition/host interactions; update evidence/docs and review both diffs. Conditional spikes record go/no-go before dependent implementation.

## Acceptance criteria

1. Product/variant/free/out-of-stock fixtures match native public catalogue.
2. No products/view or administrative capability is proxied to guests.
3. Query/count/card prices agree with currency units and zero/variable values.
4. Inactive dependency/unsupported API results in preserved unavailable configuration.

## Automated testing requirements

Exact-version real catalogue contract, prepared-query/API permission tests and shared count/field/result regressions. Use [testing strategy](../11-compatibility-testing-strategy.md): meaningful regression cases, changed PHP/JS syntax checks, relevant existing suites and both repository whitespace checks. Real third-party compatibility requires WordPress/database tests, not mocks alone.

## Manual QA scenarios

Product/variant data, sale/stock transition, native checkout destination, multiple grids, missing API and storage failure. Also check Free-only/Free+Pro, missing dependency, initial/preview/AJAX/count/URL parity, empty/error/retry and responsive keyboard behavior where applicable. Use disposable fixtures; never change owner settings/grids incidentally.

## Documentation requirements

Update owning integration/compatibility docs, supported-version/mode table, field/action/filter limitations and acceptance evidence. Keep Pro internals in Pro and cross-link the single [roadmap](../12-development-roadmap.md).

## Definition of done

All criteria have passing automated/manual evidence for the scoped version pairs; safety, scale, accessibility and backward compatibility gates pass; docs reflect actual supported behavior; both diffs are reviewed and clean; limitations/exclusions and not-run cases are explicit. No commit/push/tag/release without separate request. A proposal or successful spike alone is not a verified production integration. [Continuous gates](README.md) apply.
