# Development roadmap — one authoritative plan

Status: **Sequential implementation authorized**, 2026-11-29. GM-M01/02 are implemented with local evidence; wider certification remains open. The [execution log](15-implementation-log.md) owns actual commands, compatibility changes and resume state. Historical repository PRDs/ADRs retain their own status.

## Direction for the next 12–24 months

Build a reliable content-discovery layer for WordPress: native block cards, understandable filtering, trustworthy source semantics, predictable performance and independently registered integrations. Remain excellent at public post/CPT content and WooCommerce while adding a few high-value adapters. Do not become a checkout, LMS, form/database designer or data-sync platform.

Execution is dependency-driven, not a promise to ship every item. First correctness, counts and small shared descriptors; then typed fields and Woo parity; then measured vertical expansion. Host compatibility, safety, accessibility and backward compatibility are release gates throughout, not a final cleanup phase. Membership obligations move earlier if a reproduced issue affects a supported configuration.

## Milestone index

Statuses below distinguish implementation from broader verification; remaining proposals are not release/support promises. Each linked document includes objective/value/evidence, scope/exclusions, prerequisites, architecture/code, edition ownership, functional/UX/security/performance/compatibility requirements, task IDs, acceptance, automated/manual QA, docs, estimate/risk and definition of done. Conditional items require their explicit demand/feasibility gates before implementation.

| ID / milestone | Status | Prerequisites / dependencies | Estimate | Sequencing |
| --- | --- | --- | --- | --- |
| [GM-M00 — Discovery acceptance](milestones/GM-M00-discovery.md) | Delivered | Research baseline | 1–2 review days | Implementation authorized |
| [GM-M01 — Public contracts, access and instance identity](milestones/GM-M01-public-contracts-and-safety.md) | Implemented; local checks passed | Standing implementation authorization | 8–15 days | First; wider QA open |
| [GM-M02 — Bounded facet counts and query budgets](milestones/GM-M02-bounded-facet-counts.md) | Implemented; local checks passed | GM-M01 | 5–10 days | Second; wider QA open |
| [GM-M03 — Integration manifests and source-aware builder](milestones/GM-M03-integration-readiness.md) | Implemented; local QA, wider certification open | GM-M01/02 | 6–10 days | Third |
| [GM-M03.1 — Optional integration addons](milestones/GM-M03.1-optional-addons.md) | Implemented; local startup/settings/editor verification, broader QA open | GM-M03; owner opt-in rule | 2–4 days | Prerequisite for further integration features |
| [GM-M04 — Typed native/ACF fields](milestones/GM-M04-typed-native-acf-fields.md) | Implemented locally; real ACF/host QA open | GM-M01/02/03 | 6–10 days | Fourth |
| [GM-M05 — WooCommerce catalogue parity](milestones/GM-M05-woocommerce-catalogue-parity.md) | Native CPT locally implemented; wider QA open | GM-M01/02/03; GM-M04 typed reuse | 7–12 days | Fifth |
| [GM-M06 — Theme/editor certification](milestones/GM-M06-host-compatibility.md) | Shared lifecycle/native previews locally implemented; wider host QA open | GM-M01; continuous alongside first wave | 6–10 days initial tier | Continuous release gate |
| [GM-M07 — Multilingual/context compatibility](milestones/GM-M07-multilingual-context.md) | Persistence/mapping/labels/placement RTL locally implemented; native Polylang backend evidence; full vendor QA open | GM-M01/02/03; exact locale fixtures | 6–10 days | Next wave; safety earlier if needed |
| [GM-M08 — EDD catalogue](milestones/GM-M08-edd-catalogues.md) | Source/native price card/starter and read-only native 3.7.3 backend verified; price query/wider QA open | GM-M01/02/03/04 | 5–8 days | First new commerce adapter |
| [GM-M09 — WP Job Manager](milestones/GM-M09-wp-job-manager.md) | Public source/detail card/fixed queries/visitor facets/starters locally verified with native 2.4.12; actions/wider QA open | GM-M01/02/03/04 | 4–7 days | Small listing adapter |
| [GM-M10 — Tutor public courses](milestones/GM-M10-tutor-course-catalogue.md) | Learning privacy/public source/difficulty-duration card/fixed+visitor difficulty/starter locally verified; native/Woo/EDD price locally verified; instructor names/profile links locally verified; fixed/visitor instructor rules/options/counts locally verified; rating/actions/wider QA open | GM-M01/02/03/04 | 6–10 days | First LMS |
| [GM-M10.1 — LearnDash public courses](milestones/GM-M10.1-learndash-course-catalogue.md) | Proposed | Shared fields + GM-M10 vocabulary review | 6–10 days | Independent second LMS |
| [GM-M11 — TEC occurrence-aware events](milestones/GM-M11-events-calendar-occurrences.md) | Proposed | Shared contracts + exact occurrence fixtures | 8–14 days | First events adapter |
| [GM-M04.1 — Meta Box post-backed fields](milestones/GM-M04.1-metabox-fields.md) | Proposed | GM-M04 | 5–8 days | Conditional extension |
| [GM-M04.2 — Pods post-backed fields](milestones/GM-M04.2-pods-post-fields.md) | Proposed | GM-M04 | 5–8 days | Conditional extension |
| [GM-M12 — PMPro access compatibility](milestones/GM-M12-pmpro-access.md) | Proposed | GM-M01/02/03; access fixtures | 5–9 days | Conditional safety obligation |
| [GM-M12.1 — MemberPress access compatibility](milestones/GM-M12.1-memberpress-access.md) | Proposed | Shared access contract; paid rule fixtures | 5–9 days | Independent safety slice |
| [GM-M12.2 — RCP access compatibility](milestones/GM-M12.2-rcp-access.md) | Proposed | Shared access contract; exact API fixtures | 4–8 days | Independent safety slice |
| [GM-M15 — Developer docs/diagnostics/portability](milestones/GM-M15-developer-diagnostics.md) | Diagnostics/current contracts/portable review locally implemented; wider QA open | GM-M03/04 + two adapter consumers for SDK | 3–6 days | Publish proven contracts |
| [GM-M13 — Optional result-provider spike](milestones/GM-M13-optional-result-provider.md) | Proposed | Two proven adapters + funded custom-source need | 6–10 days | Conditional; may conclude defer |
| [GM-M13.1 — FluentCart hybrid products](milestones/GM-M13.1-fluentcart-products.md) | Proposed | Shared commerce; GM-M13 only if necessary | 7–12 days | Conditional commerce pilot |
| [GM-M13.2 — SureCart feasibility/adapter](milestones/GM-M13.2-surecart-feasibility.md) | Proposed | Funded use case; provider boundary if needed | 3–5 spike + 10–18 build | Conditional two-stage gate |
| [GM-M14 — EPL property pilot](milestones/GM-M14-property-listing-pilot.md) | Proposed | Shared field/listing contracts; funded use case | 5–8 days | Conditional listing pilot |
| [GM-M16 — Dependent facets](milestones/GM-M16-dependent-facets.md) | Proposed | GM-M02/03/04 + customer evidence | 5–9 days | Conditional advanced refinement |

## First five implementation milestones

1. **GM-M01:** characterize and enforce public contracts/access/instance identity. Start with T01 tests and exact invariant decisions; do not begin an adapter first.
2. **GM-M02:** profile and remove unbounded facet-count work; establish real-database correctness and performance budgets.
3. **GM-M03:** minimal integration/dependency/capability descriptors and source-aware current builder controls.
4. **GM-M04:** typed native/ACF fields with explicit publication and supported storage/query semantics.
5. **GM-M05:** certify/improve the already substantial Woo implementation, particularly visibility, variations, effective price/count/action parity.

GM-M06 begins after identity/lifecycle contracts and accompanies every implementation slice. It is not a dependency that can wait until all native integrations ship. GM-M07 language-context work may also move earlier when a target deployment requires it. EDD and WPJM can be independently prioritized after shared readiness; do not block one on the other without evidence.

```mermaid
flowchart TD
  M01[GM-M01 safety + contracts] --> M02[GM-M02 bounded counts]
  M02 --> M03[GM-M03 manifests + builder]
  M03 --> M04[GM-M04 typed fields]
  M04 --> M05[GM-M05 Woo parity]
  M01 --> M06[GM-M06 continuous host certification]
  M03 --> M07[GM-M07 locale context]
  M04 --> M08[GM-M08 EDD]
  M04 --> M09[GM-M09 jobs]
  M04 --> M10[GM-M10 Tutor]
  M10 --> M101[GM-M10.1 LearnDash vocabulary reuse]
  M04 --> M11[GM-M11 event occurrences]
  M03 --> M12[GM-M12 family access compatibility]
  M04 --> M041[GM-M04.1 / .2 field adapters]
  M08 --> M15[GM-M15 proven developer contracts]
  M03 --> M15
  M05 -. funded non-post need .-> M13[GM-M13 optional source spike]
  M13 -. only if needed .-> M131[GM-M13.1 FluentCart]
  M13 --> M132[GM-M13.2 SureCart feasibility]
  M09 --> M14[GM-M14 property pilot]
  M02 --> M16[GM-M16 dependent facets]
```

FluentCart is not automatically dependent on a new provider framework: if native post selection plus batch hydration works, use existing hooks. TEC may also fit its native WP_Query bridge; only introduce the boundary if occurrence results cannot be represented safely. A dotted edge is a decision gate, not a requirement to write framework code.

## Capacity and investment windows

Planning assumption: one experienced full-stack engineer, separate product/reviewer availability, maintenance/support consuming material capacity, authorized paid fixtures available. Estimates include focused implementation/docs/QA but exclude prerequisites and review/service procurement delays. Do not sum overlapping shared work or treat estimates as calendar commitments.

- Months 0–3: GM-M01–03 and initial GM-M06 certification. Baseline security/performance/compatibility evidence before expanded claims.
- Months 3–6: GM-M04/05, priority locale compatibility, then EDD or WPJM pilot according to customer demand. First five slices alone total roughly 32–57 engineer-days before continuous compatibility/support and review.
- Months 6–12: finish justified EDD/jobs, then Tutor/LearnDash or TEC as separate funded releases; Meta Box/Pods where observed demand supports reuse. Publish proven developer docs after multiple consumers.
- Months 12–24: select conditional custom/hybrid sources, property pilot and dependent facets only after evidence. Membership support follows safety/deployment need, not this calendar window.

Do not fund all LMS products, every directory and all custom storage modes simultaneously. Reassess at each first-adapter release. Proposed gate: five interviews per target segment, a usable prototype/fixture, a clear supported-mode/API contract and an expected maintenance owner before funding a high-risk adapter. Commercial opportunity is a hypothesis until conversion/support data exists.

## Continuous acceptance and release gates

Every future session reads both AGENTS/current relevant docs, verifies both Git roots/branches/dirty state, traces end-to-end data flow and preserves uncommitted work. New features receive an approved PRD, architectural changes an ADR. UI hiding never substitutes for server validation/access. Complete all six block registration touchpoints when blocks change. Run changed-file syntax checks, focused existing/added regressions, real dependency fixture tests and both whitespace checks. Preserve existing storage/aliases/events/selectors and premium data; no automatic broad fallback or destructive migration.

No commits/pushes/tags/releases are authorized. Product-owner approval of a future task is not release authorization. Milestones become Implemented/Verified only with actual code and acceptance evidence; unsupported combinations remain explicit. [Continuous milestone gates](milestones/README.md) and the [testing matrix](11-compatibility-testing-strategy.md) are part of every brief.

## Immediate next task

Continue GM-M10 with public course-rating aggregate approval/privacy semantics, then a bounded provider/accessibly rendered card field once proven. Native instructor field/profile/query/fixed/visitor/options/count tasks are locally implemented. Manager name search for the fixed instructor-ID input is a separate UX improvement. Addons dormancy, access/performance/a11y/backward compatibility remain continuous gates. Enrollment/customer pricing, large usermeta timing, broader M06/M07 certification and M08 price-query feasibility stay independent. See the [current checkpoint](15-implementation-log.md); standing authorization applies and releases remain unauthorized.
