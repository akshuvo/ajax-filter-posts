# Feature opportunities and deliberate deferrals

Status: Product recommendations. Source baseline and browser findings: [audit](01-current-product-audit.md). Impact estimates are hypotheses until customer research; avoid promising conversion or performance improvements without measurement.

| Opportunity | Current status verified in source | Recommended improvement | Priority / milestone |
| --- | --- | --- | --- |
| Public query/access consistency | Partial validation; multiple rendering/action surfaces | Saved-state allowlists, final public safety checks, dependency failures, unified field policy | P0 / GM-M01 |
| Facet counts at scale | Pro dynamic counts + invalidation/personalized bypass already exist | Bounded aggregation, context-aware cache, scale budget and fallback | P0 / GM-M02 |
| Source-aware builder | Source post types and Woo controls exist | Small manifest + capabilities; relevant options and dependency guidance | P1 / GM-M03 |
| Typed dynamic fields | Raw meta/image/badge/visibility exists | ACF/native typed descriptors, formatting, fallback and query support discovery | P1 / GM-M04 |
| Woo catalogue correctness | Rich implementation already exists | Visibility parity, variation-aware bounds/counts, currency/tax semantics, CTA correctness | P1 / GM-M05 |
| Theme/editor compatibility | Scoped CSS and five native embedding loaders exist | Reusable certification/visual fixtures, teardown, late assets, container sizing | P1 / GM-M06 |
| Multilingual discovery | WordPress filters may apply generically | Language persisted through all render/count/state paths; translated labels, RTL/currency | P1 / GM-M07 |
| Digital downloads | Generic CPT path possible | EDD public price/variable price and purchase action adapter | P1 / GM-M08 |
| Jobs directory | Generic CPT path possible | WPJM open/filled/expired/location/salary semantics, application CTA | P1 / GM-M09 |
| Course discovery | Generic CPT path possible | Tutor then LearnDash public catalogues; user progress later | P2 / GM-M10, GM-M10.1 |
| Event discovery | Generic CPT title/image possible | TEC occurrence-aware time queries, timezone display, safe ticket links | P2 / GM-M11 |
| Membership compatibility | No dedicated adapter found | Access policy compatibility, not membership grids | Safety conditional / GM-M12 family |
| Masonry / metro / carousel / reels | Implemented | Fix measured layout, reduced-motion or lifecycle defects; no new engine | Continuous / GM-M06 |
| Reusable grids/cards | Import/export, duplication, patterns, templates exist | Dependency/field portability, distinguish copied vs linked templates | P1 refinement / GM-M03, GM-M15 |
| Conditional card rendering | `gmVisibility`, field and taxonomy conditions exist | One typed evaluator + access-aware fields; distinguish presentation from authorization | GM-M04 |
| Featured / pinned items | `post__in`, `post__in` sort, sticky controls exist | Explicit pin-before-query semantics only if requested; dedup across pages and filters | Deferred; no urgent new milestone |
| Mixed post types | Query handles string/list/array | Native adapter capability intersection, shared sort and field fallbacks; avoid mixed commerce/LMS semantics by accident | GM-M03 / later |
| Archive / related content | `context_mode` implemented | Trusted context transport; prevent arbitrary context broadening, initial/AJAX/count parity | GM-M01 |
| Date / numeric ranges | Pro implementations exist | Typed field dates vs post dates, invalid/reversed bounds, DST and precision | GM-M04 / GM-M11 |
| Cascading / dependent facets | Dynamic counts can hide empty terms; explicit dependency graph not found | Optional parent-child relationships with clear reset semantics; no circular dependencies | Conditional GM-M16 |
| Relationship filtering / nested content | Related taxonomy queries exist; no general relationship adapter | Field-provider expansion using vendor APIs and bounded batch hydration | GM-M04.1 follow-up; repeaters deferred |
| Advanced search | WP search + opt-in SKU exists | Measure first; Relevanssi/SearchWP adapter before owning an index/search engine | Deferred candidate gate |
| Geolocation/map | No native distance-query/map layer found | Partner adapter after a listing vertical is funded; privacy/consent, units and pagination | Deferred |
| Diagnostics / onboarding | Settings, starter blueprints and notices exist | Read-only source/capability/query/asset diagnostics, preset mismatch explanations, redacted export | GM-M03 / GM-M15 |
| Large catalogue caching | Request priming/recount caching exist | Benchmark query/count paths before generic HTML caching; invalidation and access scope first | GM-M02 |
| Images / Web Vitals | WordPress media APIs and first-card prioritization exist | Verify real LCP image eligibility, dimensions, lazy loading and multi-grid budgets | GM-M06 |
| User/term sources | Modern post result assumption | Only if interviews justify normalized non-post cards and access requirements | After GM-M13, no current commitment |
| Full social-feed ingestion | Video URLs and reel presentation exist | Keep presentation; external feed API/token/moderation service is a different product | Deliberately deferred |

## Top ten investment outcomes

1. Trustworthy access and immutable saved query behavior.
2. Predictable counts and query cost on larger catalogues.
3. Discoverable source capabilities and useful missing-dependency guidance.
4. Typed ACF/native fields rather than manual meta-key guessing.
5. Correct WooCommerce variable-product and catalogue semantics.
6. Proven Gutenberg/theme/Elementor behavior, including repeated instances.
7. Reliable multilingual state and currency context.
8. EDD digital-product catalogues using native price and purchase APIs.
9. A small WP Job Manager adapter with honest availability semantics.
10. Tutor/LearnDash catalogue discovery using shared fields/actions.

Event recurrence is valuable but riskier than an initial LMS catalogue; do not prioritize it solely because events are posts. No recommendation to build a form platform, checkout, LMS, mapping engine, arbitrary SQL designer or general data synchronization service. Differentiate through clear setup, source correctness, native block composition, transparent performance and compatibility evidence rather than an exhaustive badge list.
