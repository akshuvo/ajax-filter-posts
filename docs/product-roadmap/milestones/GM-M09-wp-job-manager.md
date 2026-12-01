# GM-M09 — WP Job Manager public job discovery

- Status: **Public source/native detail card/fixed query/visitor facet slices locally implemented; full milestone open**. Application actions and broader native certification remain open.
- Estimate: 4–7 days; excludes prerequisites and owner-review delay.
- Complexity / risk: Medium; expiry and private application semantics.
- Authority: product owner’s standing sequential implementation instruction; no new per-slice approval is required.

## Current slice

[PRD 0014](../../prd/0014-public-open-job-source.md) records the dormant open-job source, shared query projection, conservative native access protection and Pro company/location/native salary card plus fixed remote/location query controls and source-scoped visitor facets. Existing generic jobs retain availability defaults; privacy gaps intentionally fail closed. Official 2.4.12 source was inspected in memory only. Local real-WP/SQL tests include API models and a separately pinned official 2.4.12 backend package, plus unsaved actual editor fixtures. Vendor browser/activation, paid extensions, multilingual bridges and wider versions remain uncertified. Full multilingual bridges and native restriction extensions remain gated.

## Objective and business/customer value

Low-overhead vertical expansion valuable to business/agency sites. Deliver the bounded scope below through the existing builder and frontend.

## Research evidence

LIST-03; official post/taxonomy/expiry/filled/location/salary schema and native query guidance. See [candidate profiles](../03-plugin-integration-research.md), [source ledger](../13-research-sources.md) and [current audit](../01-current-product-audit.md). Re-trace current code and exact vendor version before editing.

## Scope and out of scope

Scope: Public open-jobs preset, category/type/location/remote filters, company/salary/expiry fields and native application destination.

Explicit exclusions: Resume/application grids, job submission, employer dashboard or geocoding/map platform.

## Prerequisites and dependencies

GM-M01/02/03/04; supported WPJM versions and expired/filled/remote fixtures.

## Proposed architecture and relevant existing code

WP-backed listing adapter reusing typed fields and action descriptors; use native helper semantics for available listings.

Locations: Query_Builder and field/action hooks; builder source descriptor; existing taxonomy/meta facets and cards.

## Free and Pro responsibilities

Free generic job CPT cards; Pro native availability/fields/actions. Privacy enforcement is shared.

## Functional requirements

1. Define and honor filled/expired/hidden status policy on initial/results/count paths.
2. Use native salary units, company/location labels and application-link rules.
3. Exclude resume/application/private attachment types from source and discovery.

## UI/UX requirements

One job preset, relevant filter options and readable salary/expiry fallback labels. Match current builder/frontend styling. All relevant default/loading/empty/error/disabled states, visible focus, keyboard operation, focus restoration and localized ARIA messages are acceptance obligations.

## Security considerations

Never expose applicants, resumes, contact details or application attachments through generic field discovery. Validate/unslash input, use capabilities separately from nonces for privileged operations, prepared SQL/native APIs and output-context escaping. No client-selected user identity.

## Performance considerations

No N+1 company/field queries; expire/cache policy reacts to actual time/status changes. Preserve abort/stale-response protection, cancel pending work on teardown and conditionally enqueue only used assets.

## Backward compatibility

No automatic conversion of current generic job grids; preserve existing query defaults and keys. Preserve all three shortcode aliases, stored grid identity, hook signatures/events/selectors and unknown premium configuration.

## Implementation phases and task identifiers

- GM-M09-T01: Pin exact fixture/API/version evidence, reproduce current behavior and approve the bounded contract/PRD; ADR only for significant architecture change.
- GM-M09-T02: Implement the smallest scoped adapter/change and existing-builder controls; no unrelated refactor. Complete every mandatory card registration touchpoint whenever introducing or modifying a block.
- GM-M09-T03: Verify acceptance, negative cases and edition/host interactions; update evidence/docs and review both diffs. Conditional spikes record go/no-go before dependent implementation.

## Acceptance criteria

1. Open/filled/expired/private fixture inclusion matches approved native behavior.
2. Remote/type/category filters and salary display/counts remain consistent after paging.
3. Application destinations respect native restrictions and have safe escaped URLs.
4. Deleted jobs or inactive WPJM give safe empty/unavailable states.

## Automated testing requirements

Real job fixture oracle, link/access/type allowlists, existing meta/count/URL and registry regressions. Use [testing strategy](../11-compatibility-testing-strategy.md): meaningful regression cases, changed PHP/JS syntax checks, relevant existing suites and both repository whitespace checks. Real third-party compatibility requires WordPress/database tests, not mocks alone.

## Manual QA scenarios

Expired transition, filled toggle, missing company/logo, remote/missing location, guest/member, two grids and narrow cards. Also check Free-only/Free+Pro, missing dependency, initial/preview/AJAX/count/URL parity, empty/error/retry and responsive keyboard behavior where applicable. Use disposable fixtures; never change owner settings/grids incidentally.

## Documentation requirements

Update owning integration/compatibility docs, supported-version/mode table, field/action/filter limitations and acceptance evidence. Keep Pro internals in Pro and cross-link the single [roadmap](../12-development-roadmap.md).

## Definition of done

All criteria have passing automated/manual evidence for the scoped version pairs; safety, scale, accessibility and backward compatibility gates pass; docs reflect actual supported behavior; both diffs are reviewed and clean; limitations/exclusions and not-run cases are explicit. No commit/push/tag/release without separate request. A proposal or successful spike alone is not a verified production integration. [Continuous gates](README.md) apply.

## Visitor filter continuation — 2026-11-30

The existing Filters tab now offers native remote/on-site and one-phrase location search. Fixed rules remain AND constraints. Only saved native controls grant the two virtual public field identities; raw private keys remain inaccessible. Existing state/URL/history/chips/reset/lifecycle behavior and conditional facet CSS are reused. API-model/native database tests and separate Builder/native-response browser fixtures own local evidence; application CTA, starter template journey and broad certification keep the milestone open. See PRD 0014 and the central execution log for exact commands and limits.

The optional native scale fixture now passes at 10,000 and 100,000 jobs (four meta rows per job), checking independent result totals, adjacent pages and taxonomy counts. Local first-result timings for 100,000 jobs were 0.33–0.65 seconds; this is fixture evidence, not a production SLA, native-save throughput or broader hosting/version certification. Exact commands/counts/timings are in the central log.

The native job-detail field also supports an optional closing date, retaining the native site-local calendar day, site format and semantic time markup. The existing selector/default/whitelists/catalog/outline are preserved; future unknown enum values are retained as unavailable. The job starter now includes four native fields. Missing dates remain empty and native API failures are redacted. See PRD 0014 for final native/model/browser evidence.
