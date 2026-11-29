# GM-M02 — Bounded facet counts and query performance

- Status: **Implemented — local verification passed; wider host/version QA remains open**
- Estimate: 5–10 engineering days; excludes prerequisites and owner-review delay.
- Complexity / risk: High performance/correctness risk; exact aggregation strategy depends on access/provider constraints.
- Authority: product owner authorized sequential implementation on 2026-11-29 without per-milestone approval.

## Objective and customer/business value

Remove unbounded count work and establish measurable catalogue/query budgets. Makes larger stores and directories viable without premature search-index ownership.

## Evidence and current behavior

Current Pro recount requests every matching post ID per taxonomy; cache/invalidation/personalization bypass already exist. See companion audit PRO-A02. Read the [audit](../01-current-product-audit.md), [architecture proposal](../05-integration-architecture.md) and [sources](../13-research-sources.md); re-trace actual code before editing.

## Scope and explicit exclusions

Scope: Profile current result/count queries; define disjunctive count semantics and bounded aggregation; complete cache context/invalidation evidence.

Out of scope: No general full-HTML cache, new search index, custom source framework or rewritten frontend.

## Prerequisites and dependencies

GM-M01 validated query/access context. Disposable 100/10k/100k records; approved DB version/benchmark host.

## Proposed architecture and relevant code

Reuse Query_Builder compilation and recount response hook; prefer database aggregation or supported native APIs under a work budget. Existing cache policy remains until evidence supports replacement.

Locations: inc/Engine/Query_Builder.php; gridmaster_rest_render_response; Pro-owned recount/query classes and tests in companion audit.

## Free and Pro responsibilities

Free owns shared context/optional diagnostics and no-count behavior; Pro owns advanced count implementation and cache controls.

## Functional requirements

1. Counts retain fixed restrictions, other facets, language/access/currency context, and exclude only the current facet under documented semantics.
2. Do not materialize the complete matching catalogue or issue one query per option/card.
3. Define offset, include/exclude, zero-option and selected-zero behavior; keep selected values removable.
4. Use request memoization/generation/TTL with invalidation; private or unknown personalized contexts bypass shared caches.

## UI/UX and accessibility requirements

Stable visible selected options, honest loading/limited-count states, no fabricated totals; existing cache toggle remains understandable. Match existing builder/frontend tokens; localized strings, semantic controls, visible focus, keyboard Escape/Tab/Enter/Space and responsive states are required where applicable.

## Security considerations

Counts and option discovery must not reveal restricted records or values. SQL uses allowlisted identifiers and prepared values, with no browser-supplied table/column names.

## Performance considerations

Record cold/warm p50/p95, query count, peak memory and response size at 100/10k/100k records. Agree a budget after baseline; disable/limit counts safely when exceeded.

## Backward compatibility

Keep response keys, existing cache opt-out/TTL/personalization hooks and term-count shape. Do not silently change OR/AND/offset universe.

## Implementation phases and task IDs

- GM-M02-T01 Record fixtures, baseline and count semantics.
- GM-M02-T02 Implement the smallest bounded query plan and context-complete cache.
- GM-M02-T03 Validate invalidation, failures, scale and existing Woo/meta cases.

## Acceptance criteria

1. Representative broad selections do not produce an unbounded matching-ID list or query per facet option.
2. Counts equal a trusted fixture oracle across two facets, static restrictions and zero matches.
3. Opposite users/languages/currencies cannot receive each other's cached counts.
4. Stock/meta/term/translation/access changes invalidate or bypass the relevant result; cache-disabled behavior is correct.
5. Benchmark report includes agreed budgets and any unsupported high-cardinality case.

## Automated testing requirements

Real-DB aggregate-oracle tests, existing recount cache 29-case suite, query-bound and cache-scope tests. No synthetic assertion that merely mirrors SQL text. Follow the [testing strategy](../11-compatibility-testing-strategy.md); add meaningful regressions, not implementation-mirroring checks. Application changes require php -l / node --check as applicable and git diff --check in both repositories.

## Manual QA scenarios

Large Woo/CPT grid, rapid filters, two grids, zero counts, stale cache, user switch and slow/error responses; no owner DB fixtures. Record exact version pairs and not-run cases. Run on disposable fixtures; never change the owner's existing grids/settings as incidental QA.

## Documentation requirements

Count semantics, benchmark methodology/results, cache context/invalidation contract and supported limits. Update this milestone with actual acceptance evidence only after implementation and verification.

## Definition of done

All acceptance criteria have recorded passing evidence; security/performance/accessibility/Free-only and paired scenarios are complete for affected paths; docs and compatibility notes reflect actual behavior; both diffs are reviewed and whitespace clean; outstanding exclusions/limits are explicit. No commit, push, tag, release or publication without a separate request. See [continuous gates](README.md). Do not mark this milestone implemented because this planning document exists.

## Implementation acceptance evidence — 2026-11-29

See the [central execution log](../15-implementation-log.md) for implementation decisions, exact tests, benchmark measurements, changed-file manifest and remaining manual/version certification. No commit, release, plugin/theme toggle or existing saved-grid/settings edit was performed. Local evidence is not a blanket compatibility certification.
