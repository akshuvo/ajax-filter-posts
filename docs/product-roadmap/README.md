# GridMaster product discovery and development roadmap

**Status: Implementation authorized and underway · 2026-11-29.** GM-M01, GM-M02 and GM-M03 are implemented with local verification; broader certification remains open. GM-M04 is locally implemented with wider certification open; GM-M05 native CPT commerce and GM-M06 shared lifecycle/native preview slices are locally implemented; wider integration/theme certification remains open. GM-M15 diagnostics/current-contract/portable-review and GM-M07 persistence/query mapping/labels/locale slices and GM-M08 EDD source/native price card plus GM-M09 public job source/native detail card/fixed queries/visitor facets/starters are locally implemented; native WPJM 2.4.12, EDD 3.7.3 and Polylang 3.9.2 backend evidence recorded; broader vendor certification, EDD price queries/purchase actions and other later adapters remain open. GM-M10 learning privacy, native public course source, Pro difficulty/duration fields and fixed/visitor difficulty plus course starter are locally verified with Tutor 4.1.3; native Tutor and bounded linked Woo/EDD pricing are now locally verified too; public instructor names and opt-in profile links are locally verified; fixed/visitor instructor rules and contextual choices/counts are locally verified; rating/actions and broader certification remain open. This is the authoritative roadmap for Free and Pro. See the [current execution log](15-implementation-log.md) and [Pro source audit](../../../gridmaster-pro/docs/product-roadmap-architecture-audit.md). The discovery evidence and original documentation-only manifest below are historical records of the completed research phase.

## Product vision and current maturity

Over the next 12–24 months, become a dependable WordPress content-discovery layer: native block cards, understandable filtering, correct source semantics, accessible responsive interaction and independently registered integrations. Keep public post/CPT content and WooCommerce excellent while adding a small number of useful native adapters.

The current product already includes a visual Gutenberg card builder, multiple layouts (including masonry/metro/carousel/reels), configurable facets, namespaced URL state, reusable patterns/blueprints, import/export/duplication, several native page-builder embeds and substantial Woo functionality. Current runtime goes beyond older architecture baselines. Its main gaps are consistency/security evidence, bounded facet-count work, typed field discovery and systematic compatibility certification.

## Key findings and priorities

1. Harden saved-query/access/context contracts and repeated-grid DOM identity before broadening supported sources.
2. Improve existing count scalability and cache-context evidence before introducing indexing or blanket HTML caching.
3. Reuse current registries/hooks, WP_Query, card document and frontend controller; add small capability/field descriptors first.
4. Typed native/ACF fields are the strongest reusable missing capability. Woo is an improvement investment; EDD and WP Job Manager are smaller new verticals.
5. Tutor/LearnDash public courses and TEC occurrence-aware events are plausible later expansions. Personalized progress and recurrence require separate access/identity contracts.
6. Many plugins need compatibility layers, not new grid types. Custom tables and API-backed products cannot be treated as ordinary postmeta.
7. Preserve all existing Free features. Pro funds native domain semantics; safety, language and baseline host compatibility remain shared obligations.
8. Thirty-seven integration candidates are scored with explicit uncertainty. Market/commercial scores are hypotheses, not customer or revenue data.

## Navigation

| Document | Purpose |
| --- | --- |
| [01 — Current product audit](01-current-product-audit.md) | Source-backed implementation inventory, architecture, live observations, persona assessment and debt |
| [02 — Market and competitors](02-market-and-competitor-research.md) | Official product/pricing/integration/demo/changelog/feedback evidence and differentiation |
| [03 — Plugin ecosystem](03-plugin-integration-research.md) | 37 classified candidates, models/APIs, capabilities, risks, Free/Pro implications and unknowns |
| [04 — Priority matrix](04-integration-priority-matrix.md) | Weighted scoring, effort, burden, confidence and milestone routing |
| [05 — Integration architecture](05-integration-architecture.md) | Small registry/typed-field proposal and optional provider contracts/diagram |
| [06 — Builder UX](06-builder-ux-strategy.md) | Source-aware current builder, progressive disclosure and user journeys |
| [07 — Themes](07-theme-compatibility.md) | Scoped CSS assessment, evidence labels and proposed theme test matrix |
| [08 — Page builders/editors](08-page-builder-compatibility.md) | Existing embeds, host lifecycle strategy and certification priorities |
| [09 — Feature opportunities](09-feature-opportunities.md) | Existing versus missing capabilities, top ten outcomes and deliberate deferrals |
| [10 — Free versus Pro](10-free-vs-pro-strategy.md) | Sustainable boundaries and deactivation/upgrade preservation |
| [11 — Testing strategy](11-compatibility-testing-strategy.md) | Actual checks, limitations and proposed version/fixture/QA framework |
| [12 — Development roadmap](12-development-roadmap.md) | All 25 milestone briefs, dependency graph, order, estimates and investment windows |
| [13 — Sources](13-research-sources.md) | Access dates, versions/adoption snapshots, claim scope and research limits |
| [14 — Decisions/open questions](14-decisions-and-open-questions.md) | Answers to all 16 strategic questions; proposed decisions and resolution gates |
| [Milestone execution gates](milestones/README.md) | Shared safety, compatibility, block-registration and definition-of-done obligations |

## Milestone order and status

GM-M00 discovery is delivered and sequential implementation is authorized. GM-M01–04 are implemented with local checks; GM-M05 native CPT commerce and GM-M06 shared lifecycle/native previews are locally implemented; GM-M07/08/15 have bounded local slices; remaining native adapters are proposed and dependency/feasibility gates still apply. The first five implementation slices are **GM-M01 public contracts → GM-M02 bounded counts → GM-M03 manifests/builder → GM-M04 typed fields → GM-M05 Woo parity**. GM-M06 host certification is continuous after the relevant shared contracts, not a last-stage task.

Then choose GM-M07 locale compatibility, GM-M08 EDD and GM-M09 WPJM according to target deployments. Public course adapters GM-M10/10.1 and events GM-M11 are independent later investments. GM-M04.1/04.2 field adapters reuse typed contracts. GM-M12/12.1/12.2 membership work is driven by safety/deployment need and moves earlier if a reproduced issue affects supported use. GM-M15 documents proven APIs after multiple consumers. GM-M13/13.1/13.2 custom/hybrid sources, GM-M14 property pilot and GM-M16 dependent facets remain gated by evidence/funding.

Exact dependencies, estimates and every independently actionable brief are linked in the [milestone table](12-development-roadmap.md). This plan does not supersede historical PRDs/ADRs or certify their proposed designs as implemented.

## Historical discovery verification and limitations

Free `dev/e1a1e86` 3.4.26 and Pro `main/e113199` 1.2.5 were audited. Chrome read-only inspection found 13 saved grids, inspected existing/unsaved builder screens and settings, and rendered actual post/product/reels demos. Storefront 4.6.2 Woo geometry was checked at 1280/768/375px without measured horizontal overflow. A public unmatched search returned a truthful empty result. Guest interaction automation later timed out; filter/error/retry was not certified live.

Existing offline URL/meta/blueprint/storage/SKU/recount/quote checks passed; details in [testing](11-compatibility-testing-strategy.md). No real-DB scale benchmark, live Free-only toggle, protected-member fixture, purchase/mail/license operation, full host-editor matrix or representative customer survey was performed. Other plugins/themes were not installed, toggled or changed. No saved grid/settings or application code was modified.

## Recommended immediate next task

Continue GM-M10 with the public course-rating aggregate contract, then a bounded provider and accessible card field if native approval/privacy semantics are proven. Instructor names/profile links and fixed/visitor query/count tasks are locally implemented. Avoid reviewer/student identities and per-card rating queries. Manager-side name search for the fixed instructor-ID input is a separate UX improvement. Enrollment/customer pricing, large usermeta timing and broader certification remain separate gates. Addons dormancy applies to all optional providers/blocks/filters/assets. See the [latest checkpoint](15-implementation-log.md) for exact evidence; standing continuation authorization applies.

## Historical discovery documentation change manifest

Only new Markdown documentation is intended. No pre-existing tracked file is intentionally changed. The full file manifest follows; verification results are appended after final checks.

```text
docs/product-roadmap/01-current-product-audit.md
docs/product-roadmap/02-market-and-competitor-research.md
docs/product-roadmap/03-plugin-integration-research.md
docs/product-roadmap/04-integration-priority-matrix.md
docs/product-roadmap/05-integration-architecture.md
docs/product-roadmap/06-builder-ux-strategy.md
docs/product-roadmap/07-theme-compatibility.md
docs/product-roadmap/08-page-builder-compatibility.md
docs/product-roadmap/09-feature-opportunities.md
docs/product-roadmap/10-free-vs-pro-strategy.md
docs/product-roadmap/11-compatibility-testing-strategy.md
docs/product-roadmap/12-development-roadmap.md
docs/product-roadmap/13-research-sources.md
docs/product-roadmap/14-decisions-and-open-questions.md
docs/product-roadmap/README.md
docs/product-roadmap/milestones/GM-M00-discovery.md
docs/product-roadmap/milestones/GM-M01-public-contracts-and-safety.md
docs/product-roadmap/milestones/GM-M02-bounded-facet-counts.md
docs/product-roadmap/milestones/GM-M03-integration-readiness.md
docs/product-roadmap/milestones/GM-M04-typed-native-acf-fields.md
docs/product-roadmap/milestones/GM-M04.1-metabox-fields.md
docs/product-roadmap/milestones/GM-M04.2-pods-post-fields.md
docs/product-roadmap/milestones/GM-M05-woocommerce-catalogue-parity.md
docs/product-roadmap/milestones/GM-M06-host-compatibility.md
docs/product-roadmap/milestones/GM-M07-multilingual-context.md
docs/product-roadmap/milestones/GM-M08-edd-catalogues.md
docs/product-roadmap/milestones/GM-M09-wp-job-manager.md
docs/product-roadmap/milestones/GM-M10-tutor-course-catalogue.md
docs/product-roadmap/milestones/GM-M10.1-learndash-course-catalogue.md
docs/product-roadmap/milestones/GM-M11-events-calendar-occurrences.md
docs/product-roadmap/milestones/GM-M12-pmpro-access.md
docs/product-roadmap/milestones/GM-M12.1-memberpress-access.md
docs/product-roadmap/milestones/GM-M12.2-rcp-access.md
docs/product-roadmap/milestones/GM-M13-optional-result-provider.md
docs/product-roadmap/milestones/GM-M13.1-fluentcart-products.md
docs/product-roadmap/milestones/GM-M13.2-surecart-feasibility.md
docs/product-roadmap/milestones/GM-M14-property-listing-pilot.md
docs/product-roadmap/milestones/GM-M15-developer-diagnostics.md
docs/product-roadmap/milestones/GM-M16-dependent-facets.md
docs/product-roadmap/milestones/README.md
../gridmaster-pro/docs/product-roadmap-architecture-audit.md
```

## Final documentation verification

On 2026-11-29, all 41 new Markdown files passed fence/trailing-whitespace checks; 201 local/companion links resolved. The 37 candidate IDs matched all 37 score rows, weighted arithmetic was recalculated, and all 24 milestone briefs contained the required planning/acceptance sections and Proposed status.

Both repositories passed `git diff --check`. Because the new docs are untracked, each new file was additionally checked with `git diff --no-index --check -- /dev/null <file>`; no whitespace errors were found. Both tracked and staged diffs remained empty, and every new file was Markdown. Initial working trees were clean; no pre-existing tracked file, application code or configuration was changed. All nine selected existing offline check commands passed; see the testing document for exact commands and limits. PHP/JS changed-file parsing was inapplicable because no PHP/JS was modified. No application test, dependency or test infrastructure was added, and no commit/push/tag/release was performed.

## Owner-required optional addons — 2026-11-30

[GM-M03.1](milestones/GM-M03.1-optional-addons.md) adds **GridMaster → Addons** for nine native/builder integrations, dormant provider/block/asset startup and safe saved-data retention. New installations/future integrations default off; previous installations retain their frozen integration defaults until managers save choices. Shared access/privacy/language guards remain core. Both AGENTS now require addon switches and disabled/absent/re-enable tests for future integrations. Continue GM-M10 pricing contracts within this gating policy. Exact local tests/limits and manifest are in the [execution log](15-implementation-log.md).
