# GM-M10 — Tutor LMS public course catalogue

- Status: **Proposed — not implemented or verified**. Conditional/deferred slices require the funding/evidence gates below.
- Estimate: 6–10 days; excludes prerequisites and owner-review delay.
- Complexity / risk: High access/monetization compatibility risk.
- Authority: product owner; this document is scope for a future session, not approval to implement.

## Objective and business/customer value

Validates a shared education field/action vocabulary without exposing learning state. Deliver the bounded scope below through the existing builder and frontend.

## Research evidence

LMS-02; developer filters/REST documented; field availability/monetization must be pinned. See [candidate profiles](../03-plugin-integration-research.md), [source ledger](../13-research-sources.md) and [current audit](../01-current-product-audit.md). Re-trace current code and exact vendor version before editing.

## Scope and out of scope

Scope: Public course source, category/instructor and API-confirmed difficulty/duration/free-paid/price/rating fields; safe course/enroll destination.

Explicit exclusions: Progress/completion dashboard, enrollment mutation, lessons/quizzes, instructor marketplace or unsupported ratings.

## Prerequisites and dependencies

GM-M01/02/03/04; supported Tutor versions, monetization choice and public/paid/restricted course fixtures.

## Proposed architecture and relevant existing code

WP-backed adapter with public typed fields and guarded native course/monetization helpers. User-dependent capabilities explicitly unavailable in phase one.

Locations: Shared source/field/action registry, Query_Builder filter and builder groups; vendor APIs selected in T01.

## Free and Pro responsibilities

Free generic course CPT behavior; Pro native course fields/filter semantics and presets.

## Functional requirements

1. Pin public APIs and instructor identity; do not assume post author or Woo is the only payment engine.
2. Expose only supported public fields and use native access/price semantics.
3. Catalogue filters/counts and detail actions must not reveal lesson text or private enrollment data.

## UI/UX requirements

Course group in existing field/filter picker; explain public catalogue scope and unavailable progress fields. Match current builder/frontend styling. All relevant default/loading/empty/error/disabled states, visible focus, keyboard operation, focus restoration and localized ARIA messages are acceptance obligations.

## Security considerations

Public course teaser policy is not lesson access. No client-supplied student identity or enrollment writes. Validate/unslash input, use capabilities separately from nonces for privileged operations, prepared SQL/native APIs and output-context escaping. No client-selected user identity.

## Performance considerations

Batch course/instructor fields; avoid one enrollment/rating query per card. Preserve abort/stale-response protection, cancel pending work on teardown and conditionally enqueue only used assets.

## Backward compatibility

Retain existing generic course grids and Pro extension data; no course-data migration. Preserve all three shortcode aliases, stored grid identity, hook signatures/events/selectors and unknown premium configuration.

## Implementation phases and task identifiers

- GM-M10-T01: Pin exact fixture/API/version evidence, reproduce current behavior and approve the bounded contract/PRD; ADR only for significant architecture change.
- GM-M10-T02: Implement the smallest scoped adapter/change and existing-builder controls; no unrelated refactor. Complete every mandatory card registration touchpoint whenever introducing or modifying a block.
- GM-M10-T03: Verify acceptance, negative cases and edition/host interactions; update evidence/docs and review both diffs. Conditional spikes record go/no-go before dependent implementation.

## Acceptance criteria

1. Public/paid/restricted courses follow approved catalogue visibility policy on all paths.
2. Instructor, duration/difficulty/price values match native fixture outputs; absent capabilities are unavailable honestly.
3. No student/user-progress data appears in shared responses or caches.
4. Inactive Tutor preserves mappings and leaves unrelated grids functional.

## Automated testing requirements

Real LMS query/access/field oracle, native action destination tests and shared no-leak/count/registration contracts. Use [testing strategy](../11-compatibility-testing-strategy.md): meaningful regression cases, changed PHP/JS syntax checks, relevant existing suites and both repository whitespace checks. Real third-party compatibility requires WordPress/database tests, not mocks alone.

## Manual QA scenarios

Free/paid course, multiple instructors, no rating, missing duration, supported monetization variants, guest/member, empty and two grids. Also check Free-only/Free+Pro, missing dependency, initial/preview/AJAX/count/URL parity, empty/error/retry and responsive keyboard behavior where applicable. Use disposable fixtures; never change owner settings/grids incidentally.

## Documentation requirements

Update owning integration/compatibility docs, supported-version/mode table, field/action/filter limitations and acceptance evidence. Keep Pro internals in Pro and cross-link the single [roadmap](../12-development-roadmap.md).

## Definition of done

All criteria have passing automated/manual evidence for the scoped version pairs; safety, scale, accessibility and backward compatibility gates pass; docs reflect actual supported behavior; both diffs are reviewed and clean; limitations/exclusions and not-run cases are explicit. No commit/push/tag/release without separate request. A proposal or successful spike alone is not a verified production integration. [Continuous gates](README.md) apply.
