# GM-M04.1 — Meta Box post-backed fields

- Status: **Proposed — not implemented or verified**. Conditional/deferred slices require the funding/evidence gates below.
- Estimate: 5–8 days; excludes prerequisites and owner-review delay.
- Complexity / risk: Medium; table-mode ambiguity.
- Authority: product owner; this document is scope for a future session, not approval to implement.

## Objective and business/customer value

Reuses typed fields for agencies without building another field UI. Deliver the bounded scope below through the existing builder and frontend.

## Research evidence

FLD-03; MB Custom Table means field reads and query storage are distinct. See [candidate profiles](../03-plugin-integration-research.md), [source ledger](../13-research-sources.md) and [current audit](../01-current-product-audit.md). Re-trace current code and exact vendor version before editing.

## Scope and out of scope

Scope: Meta Box field discovery/formatting and standard post-meta query mapping; detect custom-table modes with honest unsupported states.

Explicit exclusions: Full custom-table query adapter, gallery/repeater engine, relationship editor.

## Prerequisites and dependencies

GM-M01/02/03/04; exact Meta Box version and authorized standard/custom-table fixtures.

## Proposed architecture and relevant existing code

Reuse FieldDescriptor, batch formatting and current block/facet controls; use native field APIs and decline unsupported query operators.

Locations: Free Blocks/renderer/builder field seams; Pro adapter registry. Vendor field getters and MB Custom Table metadata.

## Free and Pro responsibilities

Free shared contracts and existing raw fields; Pro enhanced Meta Box adapter.

## Functional requirements

1. Discover public scalar/choice/date/image types and preserve raw versus formatted semantics.
2. Detect storage mode before advertising filters/sorts; unsupported custom-table queries must not silently return zero/all results.
3. Guard missing/unsupported dependency and retain saved field mapping.

## UI/UX requirements

Use existing Dynamic Fields group; explain unsupported storage/operator beside the field. Match current builder/frontend styling. All relevant default/loading/empty/error/disabled states, visible focus, keyboard operation, focus restoration and localized ARIA messages are acceptance obligations.

## Security considerations

Public-field policy applies even to vendor getters and hidden form fields. Validate/unslash input, use capabilities separately from nonces for privileged operations, prepared SQL/native APIs and output-context escaping. No client-selected user identity.

## Performance considerations

Batch field metadata/records; avoid per-card schema discovery. Preserve abort/stale-response protection, cancel pending work on teardown and conditionally enqueue only used assets.

## Backward compatibility

Existing raw meta blocks and all unknown Pro keys round-trip; no automatic data conversion. Preserve all three shortcode aliases, stored grid identity, hook signatures/events/selectors and unknown premium configuration.

## Implementation phases and task identifiers

- GM-M04.1-T01: Pin exact fixture/API/version evidence, reproduce current behavior and approve the bounded contract/PRD; ADR only for significant architecture change.
- GM-M04.1-T02: Implement the smallest scoped adapter/change and existing-builder controls; no unrelated refactor. Complete every mandatory card registration touchpoint whenever introducing or modifying a block.
- GM-M04.1-T03: Verify acceptance, negative cases and edition/host interactions; update evidence/docs and review both diffs. Conditional spikes record go/no-go before dependent implementation.

## Acceptance criteria

1. Standard-meta fixtures match field values, labels, formats and filter results.
2. Custom-table display/query availability is truthful; private values never appear in manifests/counts.
3. Deactivation restores no broad query and retains original definitions.

## Automated testing requirements

Typed field/access/operator contract suite, real-DB standard-meta fixtures and existing meta/registry regressions. Use [testing strategy](../11-compatibility-testing-strategy.md): meaningful regression cases, changed PHP/JS syntax checks, relevant existing suites and both repository whitespace checks. Real third-party compatibility requires WordPress/database tests, not mocks alone.

## Manual QA scenarios

Meta Box active/inactive, zero/bool/choice/image/date, table mode, two grids, guest/admin and keyboard field picker. Also check Free-only/Free+Pro, missing dependency, initial/preview/AJAX/count/URL parity, empty/error/retry and responsive keyboard behavior where applicable. Use disposable fixtures; never change owner settings/grids incidentally.

## Documentation requirements

Update owning integration/compatibility docs, supported-version/mode table, field/action/filter limitations and acceptance evidence. Keep Pro internals in Pro and cross-link the single [roadmap](../12-development-roadmap.md).

## Definition of done

All criteria have passing automated/manual evidence for the scoped version pairs; safety, scale, accessibility and backward compatibility gates pass; docs reflect actual supported behavior; both diffs are reviewed and clean; limitations/exclusions and not-run cases are explicit. No commit/push/tag/release without separate request. A proposal or successful spike alone is not a verified production integration. [Continuous gates](README.md) apply.
