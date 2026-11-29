# GM-M10.1 — LearnDash public course catalogue

- Status: **Proposed — not implemented or verified**. Conditional/deferred slices require the funding/evidence gates below.
- Estimate: 6–10 days; excludes prerequisites and owner-review delay.
- Complexity / risk: High; paid dependency and access variants.
- Authority: product owner; this document is scope for a future session, not approval to implement.

## Objective and business/customer value

Premium course-catalogue value with reuse from the first LMS adapter. Deliver the bounded scope below through the existing builder and frontend.

## Research evidence

LMS-01; sfwd-courses REST schema and native course-price helper. See [candidate profiles](../03-plugin-integration-research.md), [source ledger](../13-research-sources.md) and [current audit](../01-current-product-audit.md). Re-trace current code and exact vendor version before editing.

## Scope and out of scope

Scope: Independent LearnDash source, category/instructor, public price/access-type fields and native course action.

Explicit exclusions: Learner progress/groups/drip dashboards, lesson/quiz listings or unsupported add-on fields.

## Prerequisites and dependencies

GM-M01/02/03/04 and GM-M10 vocabulary review; authorized LearnDash fixture package/version.

## Proposed architecture and relevant existing code

Use shared course descriptors with LearnDash-specific native resolvers; no duplicated builder or progress cache.

Locations: Shared registry/query/field/action seams and vendor documented course APIs; existing card registration paths if touched.

## Free and Pro responsibilities

Free generic CPT cards/access safety; Pro native LearnDash fields/presets/filters.

## Functional requirements

1. Respect course catalogue visibility and published teaser semantics.
2. Expose documented pricing/access modes using native formatting; add-on-only fields require detected capability.
3. Resolve group/drip restrictions only to protect output, never to disclose private learning content.

## UI/UX requirements

Reuse course field groups; unsupported duration/difficulty/rating controls hidden with discoverable explanation. Match current builder/frontend styling. All relevant default/loading/empty/error/disabled states, visible focus, keyboard operation, focus restoration and localized ARIA messages are acceptance obligations.

## Security considerations

Use full native post/rule decisions; active enrollment alone is insufficient access policy. Validate/unslash input, use capabilities separately from nonces for privileged operations, prepared SQL/native APIs and output-context escaping. No client-selected user identity.

## Performance considerations

No per-card progress lookup; batch public settings and cache only context-safe data. Preserve abort/stale-response protection, cancel pending work on teardown and conditionally enqueue only used assets.

## Backward compatibility

Independent adapter ID and schema; no mutation of existing LearnDash or generic grid data. Preserve all three shortcode aliases, stored grid identity, hook signatures/events/selectors and unknown premium configuration.

## Implementation phases and task identifiers

- GM-M10.1-T01: Pin exact fixture/API/version evidence, reproduce current behavior and approve the bounded contract/PRD; ADR only for significant architecture change.
- GM-M10.1-T02: Implement the smallest scoped adapter/change and existing-builder controls; no unrelated refactor. Complete every mandatory card registration touchpoint whenever introducing or modifying a block.
- GM-M10.1-T03: Verify acceptance, negative cases and edition/host interactions; update evidence/docs and review both diffs. Conditional spikes record go/no-go before dependent implementation.

## Acceptance criteria

1. Native public course values/actions agree with fixture oracle.
2. Protected lesson/progress/group data absent from guest and cross-user responses/counts.
3. Missing LearnDash or supported add-on has honest unavailable state without losing config.

## Automated testing requirements

Real LearnDash public/access fixtures, field/CTA mapping and shared source/count/dependency contracts. Use [testing strategy](../11-compatibility-testing-strategy.md): meaningful regression cases, changed PHP/JS syntax checks, relevant existing suites and both repository whitespace checks. Real third-party compatibility requires WordPress/database tests, not mocks alone.

## Manual QA scenarios

Open/free/paid/closed courses, missing instructor, expired access, add-on inactive and two grids. Also check Free-only/Free+Pro, missing dependency, initial/preview/AJAX/count/URL parity, empty/error/retry and responsive keyboard behavior where applicable. Use disposable fixtures; never change owner settings/grids incidentally.

## Documentation requirements

Update owning integration/compatibility docs, supported-version/mode table, field/action/filter limitations and acceptance evidence. Keep Pro internals in Pro and cross-link the single [roadmap](../12-development-roadmap.md).

## Definition of done

All criteria have passing automated/manual evidence for the scoped version pairs; safety, scale, accessibility and backward compatibility gates pass; docs reflect actual supported behavior; both diffs are reviewed and clean; limitations/exclusions and not-run cases are explicit. No commit/push/tag/release without separate request. A proposal or successful spike alone is not a verified production integration. [Continuous gates](README.md) apply.
