# GM-M11 — The Events Calendar occurrence-aware discovery

- Status: **Proposed — not implemented or verified**. Conditional/deferred slices require the funding/evidence gates below.
- Estimate: 8–14 days; excludes prerequisites and owner-review delay.
- Complexity / risk: High; recurrence identity/timezone/model changes.
- Authority: product owner; this document is scope for a future session, not approval to implement.

## Objective and business/customer value

Useful event discovery with correct chronological and recurrence behavior. Deliver the bounded scope below through the existing builder and frontend.

## Research evidence

EVT-01; modern custom-table occurrence queries/ORM distinguish parent post and occurrence. See [candidate profiles](../03-plugin-integration-research.md), [source ledger](../13-research-sources.md) and [current audit](../01-current-product-audit.md). Re-trace current code and exact vendor version before editing.

## Scope and out of scope

Scope: Public event/occurrence preset, interval/date filters, venue/organizer, event categories, timezone display and safe ticket/detail links.

Explicit exclusions: Calendar editor, recurrence generator, booking writes or every ticket extension.

## Prerequisites and dependencies

GM-M01/02/03/04; exact TEC/Pro recurrence versions, timezone database and event/ticket fixtures.

## Proposed architecture and relevant existing code

Use native ORM/query bridge with stable occurrence keys and explicit item context. Invoke GM-M13 boundary only if native query shape cannot fit safely.

Locations: Query_Builder query hook, Grid_Renderer item/identity assumptions, frontend append deduplication, typed field/action registry; vendor occurrence API.

## Free and Pro responsibilities

Free generic event posts retained; Pro native occurrences/date/venue/actions; access/timezone infrastructure shared.

## Functional requirements

1. Define interval overlap, past/upcoming, all-day and end-boundary semantics.
2. Preserve recurrence occurrence identity across paging/dedup/URL state, not only parent post ID.
3. Format event timezone correctly with UTC comparisons; handle exceptions/cancelled/postponed/multiday data.
4. Ticket availability/price only where native API confirmed; otherwise link to event detail.

## UI/UX requirements

Explain event versus occurrence and timezone; date control must not be labeled generic publish date. Match current builder/frontend styling. All relevant default/loading/empty/error/disabled states, visible focus, keyboard operation, focus restoration and localized ARIA messages are acceptance obligations.

## Security considerations

Only public occurrence/venue/ticket data; no attendee records or booking credentials. Validate/unslash input, use capabilities separately from nonces for privileged operations, prepared SQL/native APIs and output-context escaping. No client-selected user identity.

## Performance considerations

Use native indexed occurrence queries; no runtime expansion of an entire recurring series. Preserve abort/stale-response protection, cancel pending work on teardown and conditionally enqueue only used assets.

## Backward compatibility

Generic event-post grids unchanged; occurrence mode explicit and missing provider fails closed. Preserve all three shortcode aliases, stored grid identity, hook signatures/events/selectors and unknown premium configuration.

## Implementation phases and task identifiers

- GM-M11-T01: Pin exact fixture/API/version evidence, reproduce current behavior and approve the bounded contract/PRD; ADR only for significant architecture change.
- GM-M11-T02: Implement the smallest scoped adapter/change and existing-builder controls; no unrelated refactor. Complete every mandatory card registration touchpoint whenever introducing or modifying a block.
- GM-M11-T03: Verify acceptance, negative cases and edition/host interactions; update evidence/docs and review both diffs. Conditional spikes record go/no-go before dependent implementation.

## Acceptance criteria

1. DST transition, all-day, multiday and recurrence-exception fixtures match native occurrence query oracle.
2. Two occurrences of one event survive append without duplicate suppression or wrong title/date.
3. Deleted/cancelled/hidden occurrences and inaccessible ticket data follow approved policy.
4. Chronological ties are stable; initial/preview/REST/count results agree.

## Automated testing requirements

Real TEC/Pro occurrence contract tests, timezone fixtures and frontend stable-item-key regressions. Use [testing strategy](../11-compatibility-testing-strategy.md): meaningful regression cases, changed PHP/JS syntax checks, relevant existing suites and both repository whitespace checks. Real third-party compatibility requires WordPress/database tests, not mocks alone.

## Manual QA scenarios

Two timezones, DST forward/back, midnight boundaries, virtual venue, absent organizer, ticket add-on inactive, two grids and final page. Also check Free-only/Free+Pro, missing dependency, initial/preview/AJAX/count/URL parity, empty/error/retry and responsive keyboard behavior where applicable. Use disposable fixtures; never change owner settings/grids incidentally.

## Documentation requirements

Update owning integration/compatibility docs, supported-version/mode table, field/action/filter limitations and acceptance evidence. Keep Pro internals in Pro and cross-link the single [roadmap](../12-development-roadmap.md).

## Definition of done

All criteria have passing automated/manual evidence for the scoped version pairs; safety, scale, accessibility and backward compatibility gates pass; docs reflect actual supported behavior; both diffs are reviewed and clean; limitations/exclusions and not-run cases are explicit. No commit/push/tag/release without separate request. A proposal or successful spike alone is not a verified production integration. [Continuous gates](README.md) apply.
