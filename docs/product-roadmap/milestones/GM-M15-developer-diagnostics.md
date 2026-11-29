# GM-M15 — Developer contracts, diagnostics and portable definitions

- Status: **Diagnostics/current contract example/portable review locally implemented; broader SDK and separate-site certification open**. Conditional slices retain the evidence gates below.
- Estimate: 3–6 days; excludes prerequisites and owner-review delay.
- Complexity / risk: Medium API commitment and information-disclosure risk.
- Authority: product owner authorized sequential implementation without per-milestone approval.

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

## Independent diagnostics slice — 2026-11-29

The two-adapter SDK gate still applies to publishing new integration interfaces. Read-only support diagnostics reuse existing shared contracts and can proceed independently. [PRD 0010](../../prd/0010-read-only-site-health-diagnostics.md) implements a manager-only GridMaster section in native WordPress Site Health Info, with fourteen allowlisted version/readiness fields. It never collects saved definitions, field values, arbitrary sources, user/license identifiers, SQL or paths. Native Site Health supplies presentation/copy controls; only the GridMaster section is redacted by this contract, not the entire WordPress report.

Real-core role/redaction/no-write checks pass Free/paired/reverse and native Woo modes. Current source/field APIs remain internal/provisional where documented; no claim of full GM-M15 completion, separate-site import/export certification or a third-party SDK release follows from this slice.

The [current developer guide](../../developer-contracts.md) and [unchanged executable example](../../examples/post-backed-source.php) document the already implemented descriptor/query/host/context contracts. Real-core fixtures cover present/absent CPT, dormant assets, duplicate registration, publication guards and missing Free. This publishes no speculative provider interfaces. Pre-import dependency review and full separate-site portability QA remain pending.


## Portable review slice — 2026-11-29

[PRD 0011](../../prd/0011-portable-definition-review.md) adds manager-only read-only compatibility review to the existing import modal. Missing source/schema, public post type, field/facet/card and advanced query capabilities are reported before a separate Import action. Edits/close abort stale reviews; keyboard focus, mobile, file failures and honest write status pass browser tests with actual writes intercepted. Review is bounded to 5 MiB/100 entries/depth 32/1,000 inspected card blocks and filters per grid. Original programmatic import/export routes remain compatible and retain unknown premium data. Separate disposable database import/re-export passes; full separate-site agency QA remains open.

Malformed entry/configuration/card data disables UI import because the older importer would skip or replace it. Availability warnings still allow preserving valid unknown definitions. The programmatic import contract remains unchanged.
