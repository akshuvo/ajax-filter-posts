# GM-M00 — Discovery acceptance and investment decisions

- Status: **Proposed — research delivered; owner review pending**
- Estimate: 1–2 working days of review/research follow-up; excludes prerequisites and owner-review delay.
- Complexity / risk: Low implementation risk; high opportunity-cost risk if assumptions are treated as demand.
- Authority: product owner; this document is future task scope, not implementation authorization.

## Objective and customer/business value

Accept the research baseline and choose one bounded implementation slice. Prevents duplicated features, unsupported compatibility claims and speculative framework investment.

## Evidence and current behavior

The current audit, 37-candidate matrix, browser B01–B10 and external source ledger comprise the evidence. Market demand remains a hypothesis. Read the [audit](../01-current-product-audit.md), [architecture proposal](../05-integration-architecture.md) and [sources](../13-research-sources.md); re-trace actual code before editing.

## Scope and explicit exclusions

Scope: Review findings; confirm target segments, edition boundaries, safety-first sequence and the first fixture environment.

Out of scope: No application code, installations, database changes, purchases or feature implementation.

## Prerequisites and dependencies

None. Product owner review is the gate before promoting this research into feature requirements.

## Proposed architecture and relevant code

Retain current runtime and storage. Architecture proposals are inputs for a future ADR, not accepted decisions.

Locations: Both AGENTS; docs/architecture.md, docs/integrations.md, docs/free-pro-compatibility.md; current source paths in the audit.

## Free and Pro responsibilities

One authoritative roadmap in Free; Pro-specific implementation evidence remains in the companion repository.

## Functional requirements

1. Confirm the first three slices and explicitly retain/defer conditional integrations.
2. Validate five users per first-wave segment or record the demand assumption before funding an expensive adapter.
3. Choose a disposable fixture site and version policy; retain the owner site unchanged.

## UI/UX and accessibility requirements

Review beginner, builder, merchant, agency/developer and upgrader journeys; distinguish blueprints/cards/layout presets. Match existing builder/frontend tokens; localized strings, semantic controls, visible focus, keyboard Escape/Tab/Enter/Space and responsive states are required where applicable.

## Security considerations

Do not publish customer/license data. Safety findings are investigations until reproduced on authorized fixtures.

## Performance considerations

Approve baseline measurement goals rather than unsupported absolute speed claims.

## Backward compatibility

Preserve every current Free feature, shortcode, saved ID and Pro configuration; no migration is approved here.

## Implementation phases and task IDs

- GM-M00-T01 Review evidence and open questions.
- GM-M00-T02 Record approved decisions, owners and budget assumptions.
- GM-M00-T03 Promote only the selected slice to PRD/ADR as appropriate.

## Acceptance criteria

1. Every decision has an owner/date/status; unresolved choices remain explicit.
2. A single next implementation task has concrete acceptance and fixture scope.
3. No research proposal is marked implemented solely because documentation exists.

## Automated testing requirements

Markdown local-link/fence/identifier/whitespace checks only. No application test additions required. Follow the [testing strategy](../11-compatibility-testing-strategy.md); add meaningful regressions, not implementation-mirroring checks. Application changes require php -l / node --check as applicable and git diff --check in both repositories.

## Manual QA scenarios

Owner reviews representative workflows and limitations; no live settings changes. Record exact version pairs and not-run cases. Run on disposable fixtures; never change the owner's existing grids/settings as incidental QA.

## Documentation requirements

Update decisions/open questions and roadmap statuses after actual owner review. Update this milestone with actual acceptance evidence only after implementation and verification.

## Definition of done

All acceptance criteria have recorded passing evidence; security/performance/accessibility/Free-only and paired scenarios are complete for affected paths; docs and compatibility notes reflect actual behavior; both diffs are reviewed and whitespace clean; outstanding exclusions/limits are explicit. No commit, push, tag, release or publication without a separate request. See [continuous gates](README.md). Do not mark this milestone implemented because this planning document exists.
