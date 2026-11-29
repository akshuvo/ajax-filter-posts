# GM-M14 — Easy Property Listings native listing pilot

- Status: **Proposed — not implemented or verified**. Conditional/deferred slices require the funding/evidence gates below.
- Estimate: 5–8 days; excludes prerequisites and owner-review delay.
- Complexity / risk: Medium–high domain privacy and field convention risk.
- Authority: product owner; this document is scope for a future session, not approval to implement.

## Objective and business/customer value

Validates reusable listing capabilities before multiplying directory adapters. Deliver the bounded scope below through the existing builder and frontend.

## Research evidence

LIST-02; multiple post types and native price/address/status formatting; shared job/field primitives can be reused. See [candidate profiles](../03-plugin-integration-research.md), [source ledger](../13-research-sources.md) and [current audit](../01-current-product-audit.md). Re-trace current code and exact vendor version before editing.

## Scope and out of scope

Scope: Independent EPL sale/rent/status/location/room/area fields and filters, public image/detail action and safe address policy.

Explicit exclusions: MLS/feed importer, map/geocoding platform, agent CRM or Directorist/GeoDirectory implementations.

## Prerequisites and dependencies

GM-M01/02/03/04/09; funded real-estate use case and EPL exact-version fixtures.

## Proposed architecture and relevant existing code

WP-backed listing profile with shared typed numeric/location fields and native price/status formatters. No universal schema that drops units or hidden addresses.

Locations: Source/query/field/action registry, existing numeric/meta/taxonomy facets; EPL documented hooks/property APIs.

## Free and Pro responsibilities

Free generic property CPT cards/safety; Pro native EPL filters/formatters.

## Functional requirements

1. Respect sale/rent/sold/leased/unavailable status and price-on-application semantics.
2. Format currency/area/rooms through native helpers and query raw values only when supported.
3. Hidden address/contact fields stay hidden across cards/count/discovery.

## UI/UX requirements

Property source preset and existing field/filter groups with native labels/units. Match current builder/frontend styling. All relevant default/loading/empty/error/disabled states, visible focus, keyboard operation, focus restoration and localized ARIA messages are acceptance obligations.

## Security considerations

Public contact/address policy applies before rendering/filter option discovery, not CSS hiding. Validate/unslash input, use capabilities separately from nonces for privileged operations, prepared SQL/native APIs and output-context escaping. No client-selected user identity.

## Performance considerations

Bound numeric/location queries, prime property fields and benchmark broad catalogue. Preserve abort/stale-response protection, cancel pending work on teardown and conditionally enqueue only used assets.

## Backward compatibility

No property/feed data migration; generic grids and other listing adapter identities unchanged. Preserve all three shortcode aliases, stored grid identity, hook signatures/events/selectors and unknown premium configuration.

## Implementation phases and task identifiers

- GM-M14-T01: Pin exact fixture/API/version evidence, reproduce current behavior and approve the bounded contract/PRD; ADR only for significant architecture change.
- GM-M14-T02: Implement the smallest scoped adapter/change and existing-builder controls; no unrelated refactor. Complete every mandatory card registration touchpoint whenever introducing or modifying a block.
- GM-M14-T03: Verify acceptance, negative cases and edition/host interactions; update evidence/docs and review both diffs. Conditional spikes record go/no-go before dependent implementation.

## Acceptance criteria

1. Public fixture values/results match native EPL semantics for each supported property type.
2. Sold/leased/price-on-application/hidden-address cases are correct.
3. Numeric/location filters and totals remain consistent; private address never leaks.
4. Dependency inactivity preserves config and unrelated job/post grids remain unchanged.

## Automated testing requirements

Real EPL query/field/access oracle and shared listing/count/dependency/asset contracts. Use [testing strategy](../11-compatibility-testing-strategy.md): meaningful regression cases, changed PHP/JS syntax checks, relevant existing suites and both repository whitespace checks. Real third-party compatibility requires WordPress/database tests, not mocks alone.

## Manual QA scenarios

Sale/rental/commercial types, missing gallery/price, units/currency, hidden address, multiple grids and mobile. Also check Free-only/Free+Pro, missing dependency, initial/preview/AJAX/count/URL parity, empty/error/retry and responsive keyboard behavior where applicable. Use disposable fixtures; never change owner settings/grids incidentally.

## Documentation requirements

Update owning integration/compatibility docs, supported-version/mode table, field/action/filter limitations and acceptance evidence. Keep Pro internals in Pro and cross-link the single [roadmap](../12-development-roadmap.md).

## Definition of done

All criteria have passing automated/manual evidence for the scoped version pairs; safety, scale, accessibility and backward compatibility gates pass; docs reflect actual supported behavior; both diffs are reviewed and clean; limitations/exclusions and not-run cases are explicit. No commit/push/tag/release without separate request. A proposal or successful spike alone is not a verified production integration. [Continuous gates](README.md) apply.
