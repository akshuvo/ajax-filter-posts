# GM-M15 — Developer contracts, diagnostics and portable definitions

- Status: **Proposed — not implemented or verified**. Conditional/deferred slices require the funding/evidence gates below.
- Estimate: 3–6 days; excludes prerequisites and owner-review delay.
- Complexity / risk: Medium API commitment and information-disclosure risk.
- Authority: product owner; this document is scope for a future session, not approval to implement.

## Objective and business/customer value

Reduces agency setup/support time and enables independent integrations without exposing Pro internals. Deliver the bounded scope below through the existing builder and frontend.

## Research evidence

Existing hooks/import/export/patterns exist, but historical docs and current contracts differ; source/dependency guidance is incomplete. See [candidate profiles](../03-plugin-integration-research.md), [source ledger](../13-research-sources.md) and [current audit](../01-current-product-audit.md). Re-trace current code and exact vendor version before editing.

## Scope and out of scope

Scope: Versioned minimal extension docs/example, read-only diagnostics and portability/dependency validation around current export/import.

Explicit exclusions: Cloud integration marketplace, remote telemetry, bulk destructive migration or publishing proprietary Pro source.

## Prerequisites and dependencies

GM-M03/04 plus at least two working adapter consumers (e.g. GM-M08/09); GM-M06 evidence format.

## Proposed architecture and relevant existing code

Document proven registry/query/field/access/result capabilities only; diagnostics read current context/config safely and report redacted availability/asset/query summaries.

Locations: inc/REST/Grids_Controller.php import/export/metadata, Embed_Helper, existing hooks and builder error/notice UI.

## Free and Pro responsibilities

Public extension infrastructure/docs and basic diagnostics in Free; premium adapter examples/implementation remain in Pro. Existing export/duplicate stay Free.

## Functional requirements

1. Document stable signatures/lifecycle/version negotiation and what is intentionally internal.
2. Export dependency/field identifiers without credentials, runtime state or private records; import reports missing capabilities before changing a fixture.
3. Provide read-only source/version/query-limit/asset diagnostics with redacted support copy.

## UI/UX requirements

Plain actionable status messages, copyable redacted report and mapping guidance in current panels. Match current builder/frontend styling. All relevant default/loading/empty/error/disabled states, visible focus, keyboard operation, focus restoration and localized ARIA messages are acceptance obligations.

## Security considerations

Capability-protected diagnostics; no raw SQL/customer/license tokens. No hidden writes or remote telemetry. Validate/unslash input, use capabilities separately from nonces for privileged operations, prepared SQL/native APIs and output-context escaping. No client-selected user identity.

## Performance considerations

Bound diagnostic collection and grid choice lists; no full database/plugin scan on normal frontend requests. Preserve abort/stale-response protection, cancel pending work on teardown and conditionally enqueue only used assets.

## Backward compatibility

Current export format accepted with additive versioned metadata and unknown keys preserved; no revocation of existing APIs. Preserve all three shortcode aliases, stored grid identity, hook signatures/events/selectors and unknown premium configuration.

## Implementation phases and task identifiers

- GM-M15-T01: Pin exact fixture/API/version evidence, reproduce current behavior and approve the bounded contract/PRD; ADR only for significant architecture change.
- GM-M15-T02: Implement the smallest scoped adapter/change and existing-builder controls; no unrelated refactor. Complete every mandatory card registration touchpoint whenever introducing or modifying a block.
- GM-M15-T03: Verify acceptance, negative cases and edition/host interactions; update evidence/docs and review both diffs. Conditional spikes record go/no-go before dependent implementation.

## Acceptance criteria

1. Third-party example registers independently and remains dormant without its dependency.
2. Portable fixture round-trips known and unknown premium fields with clear missing-source mapping.
3. Diagnostics expose no secrets/PII/private field values and do not mutate site state.
4. Current docs distinguish verified behavior from historical proposal; examples match contract tests.

## Automated testing requirements

Public API example/contract tests, redaction/access tests and existing export/import preservation fixtures. Use [testing strategy](../11-compatibility-testing-strategy.md): meaningful regression cases, changed PHP/JS syntax checks, relevant existing suites and both repository whitespace checks. Real third-party compatibility requires WordPress/database tests, not mocks alone.

## Manual QA scenarios

Agency export/import on separate disposable sites, missing plugin/field/version, lower-role diagnostics and long translated notices. Also check Free-only/Free+Pro, missing dependency, initial/preview/AJAX/count/URL parity, empty/error/retry and responsive keyboard behavior where applicable. Use disposable fixtures; never change owner settings/grids incidentally.

## Documentation requirements

Update owning integration/compatibility docs, supported-version/mode table, field/action/filter limitations and acceptance evidence. Keep Pro internals in Pro and cross-link the single [roadmap](../12-development-roadmap.md).

## Definition of done

All criteria have passing automated/manual evidence for the scoped version pairs; safety, scale, accessibility and backward compatibility gates pass; docs reflect actual supported behavior; both diffs are reviewed and clean; limitations/exclusions and not-run cases are explicit. No commit/push/tag/release without separate request. A proposal or successful spike alone is not a verified production integration. [Continuous gates](README.md) apply.
