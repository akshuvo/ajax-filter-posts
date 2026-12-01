# GM-M08 — Easy Digital Downloads native catalogue

- Status: **Source/native price-card/starter slice locally implemented; full milestone open**. Price queries, purchase actions and broader vendor certification remain open.
- Estimate: 5–8 days; excludes prerequisites and owner-review delay.
- Complexity / risk: Medium; variable pricing/query semantics.
- Authority: product owner’s standing sequential implementation instruction; no new per-slice approval is required.

## Current slice

[PRD 0013](../../prd/0013-edd-source-and-price-card.md) records the Free dormant source, Pro native price block, detail-link reuse, file-metadata guard and complete six-touchpoint registration checklist (quick-add optional for this secondary field). Official EDD 3.7.3 source was inspected and subsequently executed in checksum-pinned temporary backend fixtures, separately from API models. Native default-price reads were found to repair metadata; the Pro public card now suppresses that targeted repair and restores hooks in `finally`. Actual Builder insertion and source review are tested with an unsaved capability fixture. No EDD package is installed/activated on the owner site. Current native backend interactions have evidence; activation/vendor browser/paid-extension/wider-version certification remains open.

## Objective and business/customer value

A small meaningful commerce expansion using proven shared fields/actions. Deliver the bounded scope below through the existing builder and frontend.

## Research evidence

COM-02; EDD_Download single/variable price API; generic CPT path exists. See [candidate profiles](../03-plugin-integration-research.md), [source ledger](../13-research-sources.md) and [current audit](../01-current-product-audit.md). Re-trace current code and exact vendor version before editing.

## Scope and out of scope

Scope: Download source preset, taxonomy, native price/variable-choice display, supported price sorts/filters and safe purchase/detail destination.

Explicit exclusions: Download file delivery, license/order/customer grids, checkout implementation or broad recurring extension support.

## Prerequisites and dependencies

GM-M01/02/03/04; supported EDD versions and single/variable/free product fixtures.

## Proposed architecture and relevant existing code

WP-backed integration with EDD native getters/actions and typed commerce descriptors. Verify effective-price query strategy before offering price range.

Locations: Query_Builder extension hook, field/action manifest, builder descriptors, existing card blocks; EDD public APIs.

## Free and Pro responsibilities

Free generic downloads/CPT cards retained; Pro native EDD price/filter/purchase capabilities.

## Functional requirements

1. Expose native product identity/categories and safe image/price fields.
2. Handle variable/free products and currency with supported APIs, not assumed Woo keys.
3. Unsupported purchase types link to detail/options; never execute a purchase in preview.

## UI/UX requirements

Source-scoped price/choice controls and a starter card using existing field/action UI. Match current builder/frontend styling. All relevant default/loading/empty/error/disabled states, visible focus, keyboard operation, focus restoration and localized ARIA messages are acceptance obligations.

## Security considerations

No protected file URLs or public proxy to administrative EDD APIs. Validate/unslash input, use capabilities separately from nonces for privileged operations, prepared SQL/native APIs and output-context escaping. No client-selected user identity.

## Performance considerations

Batch product hydration and bounded price/choice queries; no scan of all prices per card. Preserve abort/stale-response protection, cancel pending work on teardown and conditionally enqueue only used assets.

## Backward compatibility

Keep existing generic download definitions unchanged; new source profile additive. Preserve all three shortcode aliases, stored grid identity, hook signatures/events/selectors and unknown premium configuration.

## Implementation phases and task identifiers

- GM-M08-T01: Pin exact fixture/API/version evidence, reproduce current behavior and approve the bounded contract/PRD; ADR only for significant architecture change.
- GM-M08-T02: Implement the smallest scoped adapter/change and existing-builder controls; no unrelated refactor. Complete every mandatory card registration touchpoint whenever introducing or modifying a block.
- GM-M08-T03: Verify acceptance, negative cases and edition/host interactions; update evidence/docs and review both diffs. Conditional spikes record go/no-go before dependent implementation.

## Acceptance criteria

1. Single/variable/free fixtures show correct formatted price and CTA.
2. Supported price filter/sort/count semantics agree and unsupported variants are clearly unavailable.
3. Private files, orders and customer records never reach cards/attributes/manifests.
4. Dependency deactivation retains config and core-only grids work.

## Automated testing requirements

Real EDD catalogue oracle and native action/context contracts plus shared field/query/registry/asset suites. Use [testing strategy](../11-compatibility-testing-strategy.md): meaningful regression cases, changed PHP/JS syntax checks, relevant existing suites and both repository whitespace checks. Real third-party compatibility requires WordPress/database tests, not mocks alone.

## Manual QA scenarios

EDD active/inactive, free/variable/discounted data, multiple grids, empty catalogue, guest/admin, mobile and failed render. Also check Free-only/Free+Pro, missing dependency, initial/preview/AJAX/count/URL parity, empty/error/retry and responsive keyboard behavior where applicable. Use disposable fixtures; never change owner settings/grids incidentally.

## Documentation requirements

Update owning integration/compatibility docs, supported-version/mode table, field/action/filter limitations and acceptance evidence. Keep Pro internals in Pro and cross-link the single [roadmap](../12-development-roadmap.md).

## Definition of done

All criteria have passing automated/manual evidence for the scoped version pairs; safety, scale, accessibility and backward compatibility gates pass; docs reflect actual supported behavior; both diffs are reviewed and clean; limitations/exclusions and not-run cases are explicit. No commit/push/tag/release without separate request. A proposal or successful spike alone is not a verified production integration. [Continuous gates](README.md) apply.
