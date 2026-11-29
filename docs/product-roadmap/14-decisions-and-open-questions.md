# Decisions, open questions and strategic answers

Status: Recommendations for owner review, 2026-11-29. No new architecture decision or feature approval is implied by this document. Existing accepted ADRs retain authority; historical proposals are not runtime truth.

## Proposed decisions

| ID | Recommendation | Evidence / implication | Status |
| --- | --- | --- | --- |
| D01 | Correctness and bounded counts before expansion | Current input/access/instance concerns and unbounded recount plan | Proposed |
| D02 | Add a small content capability/field registry | Existing query/facet/embed hooks can be reused | Proposed |
| D03 | Keep WP_Query as default; optional result boundary only when proven necessary | Most first-wave adapters are post-backed; SureCart/ACT/CCT differ | Proposed |
| D04 | Native ACF fields + Woo parity before many verticals | Broad reuse and established merchant value | Proposed |
| D05 | EDD and WPJM are first small new adapters | Public models/API fit and limited initial scope | Proposed |
| D06 | Tutor, LearnDash and TEC as independent later slices | Public course discovery is simpler than personalized LMS; recurrence is distinct | Proposed |
| D07 | Membership/multilingual are compatibility contexts | No new grid type needed; safety and language correctness in both editions | Proposed |
| D08 | Certify existing hosts before more native widgets | Five loaders already exist; tested combinations remain narrow | Proposed |
| D09 | Preserve every existing Free feature and premium stored definition | Adoption, trust and backward compatibility | Proposed |
| D10 | Publish evidence-based compatibility ledger and measured limits | Theme/plugin directory claims do not establish GridMaster support | Proposed |

## Strategic questions answered

1. **What should GridMaster become in 12–24 months?** A focused, extensible WordPress discovery layer with native block cards, reliable facets and source semantics; a few excellent native adapters rather than a general business-platform suite.
2. **Current strengths/weaknesses?** Strong card/layout/filter/embed/Woo breadth and useful standalone tooling. Weaknesses are query/access consistency evidence, count scalability, typed-field discovery, narrow host certification and stale architecture documentation.
3. **Highest customer-value missing integrations?** Typed ACF/native fields first, then EDD and WPJM; Tutor/LearnDash catalogues and TEC occurrences next. Locale/access compatibility also benefits current users and can become a safety prerequisite.
4. **Greatest commercial potential?** Existing Woo merchants, ACF-heavy agencies and paid-course catalogues are strongest hypotheses; not validated revenue forecasts. Complex API commerce has higher maintenance cost and weaker proven GridMaster demand.
5. **Easiest meaningful integrations?** EDD public catalogue and WPJM public jobs after shared fields/manifest work. Basic generic CPT cards already cover many plugins, so that alone is not new native support.
6. **Need architectural preparation?** SureCart/Ecwid, Pods ACT, JetEngine CCT, GeoDirectory custom-table filters and event occurrence identity. Personalized LMS/membership need access/cache preparation regardless of storage.
7. **Universal source framework?** Not now. Add minimal manifests/typed fields; GM-M13 is a gated optional result-boundary spike after real consumers justify it.
8. **What fits existing architecture?** WP-backed EDD, initial LMS catalogues, WPJM/EPL, field adapters and small locale/access bridges through current hooks. FluentCart/TEC may fit native query bridge + batch hydration; prove this before replacing results.
9. **Avoid excessive plugin-specific code?** Shared typed field/filter/sort/action/access descriptors, one builder/runtime, dormant adapters and contract fixtures. Preserve small plugin-specific semantics rather than pretending all plugins share a schema.
10. **Theme/builder compatibility systematically?** Scoped component CSS, unique placement identity, idempotent init/teardown, late-asset contract, host lifecycle events and a tiered pairwise smoke/visual ledger. No default per-theme patch collection.
11. **Free versus Pro?** Free retains useful CPT/taxonomy/field/card/embed features plus shared safety/compatibility infrastructure. Pro funds advanced domain filters/actions/fields, custom sources and agency convenience. No existing Free feature is removed.
12. **Improvements before integrations?** Public invariants/access/identity, bounded counts, dependency states, typed fields and Woo parity; continuous compatibility/accessibility/performance evidence.
13. **First, second, third?** GM-M01 public contracts; GM-M02 bounded counts; GM-M03 manifests/source-aware builder. GM-M04 typed fields and GM-M05 Woo complete the first five.
14. **Deliberately defer?** All-LMS/all-directory coverage, custom API/SQL designer, ACT/CCT providers without funding, personalized progress dashboards, mapping/geocoding, full search index, social-feed ingestion and checkout/form platforms.
15. **Meaningful differentiation?** Useful Free foundations, familiar native blocks, source-correct fields/actions, honest compatibility/limits, safe access contexts and simple setup. Compete on trust and task completion, not copied layouts or widget counts.
16. **Blocking debt?** Renderer/post identity coupling, separate field-read paths, incomplete saved/runtime schema policy, uncertain alternate layout REST permissions, two-store save conflicts, unbounded recount materialization, repeated DOM IDs and documentation/runtime drift. Investigate; no speculative rewrite is approved.

## Open questions and resolution tasks

| ID | Question / missing evidence | Owner / resolution gate |
| --- | --- | --- |
| Q01 | Which segment generates current support requests/upgrades and willingness to pay? | Product owner; interviews before expensive second-wave adapters |
| Q02 | What exact core/PHP minimum can the modern builder support, given readme 5.8/7.4 declarations? | Engineering + owner; GM-M01 disposable matrix and separate minimum-policy decision |
| Q03 | Are fixed search, archive context and arbitrary field overrides intentionally visitor-editable? | Product/engineering; GM-M01 contract tests and approved invariant policy |
| Q04 | Which fields may administrators publish and how do legacy private-key mappings behave safely? | Engineering/security review; GM-M01/04 fixture policy |
| Q05 | What p95/query/memory budget is realistic on supported hosting? | Engineering; GM-M02 baseline before absolute budgets |
| Q06 | Which Woo product types, currency/tax/pricing/subscription extensions are worth certifying? | Merchant interviews + engineering; GM-M05 scoped table |
| Q07 | Which paid packages/licenses and isolated sites are available for QA? | Owner; prerequisite for each paid integration, never use customer keys incidentally |
| Q08 | Can FluentCart catalogue operations remain WP-backed/native hydrated? | GM-M13.1 spike; GM-M13 boundary only if needed |
| Q09 | Which SureCart operations are authoritative locally, and what are acceptable API latency/freshness/limits? | GM-M13.2 spike; explicit go/no-go before build |
| Q10 | Can TEC native query bridge preserve occurrence identity without a generalized provider? | GM-M11 T01; use smallest proven contract |
| Q11 | Which full membership-rule modes have efficient query-level visibility support? | GM-M12 family; private fixtures/count policy; unknown modes fail safely |
| Q12 | How are source changes, unknown schemas and premium deactivation explained/preserved? | GM-M03 PRD and round-trip tests |
| Q13 | Are repeated-grid DOM IDs and tablet density affecting real accessibility/custom CSS? | GM-M01/06 exact regression and user observation |
| Q14 | Are current “100% compatible” and WCAG marketing labels backed by scoped evidence? | Product + QA; replace broad claims only in an approved documentation/product task |
| Q15 | What are supported third-party versions, sunset policy and adapter maintenance owner? | Owner + engineering; every adapter acceptance gate |

## Research limitations

No representative customer data or competitive benchmark, no exhaustive security audit, no real-DB 100k fixtures, no live Free-only toggle, no host-editor certification beyond source inspection, and no review of every third-party storage/API implementation. A guest browser interaction script timed out; live filter/retry remains unverified. Vendor-page access and maintenance metrics were incomplete. These limits are recorded rather than replaced with assumptions; detailed evidence is in the source/testing documents.

No feature implementation, application/configuration edits, plugin/theme changes or saved-grid/settings writes were performed. The next action is product-owner review of this roadmap; implementation begins only in a future authorized task.
