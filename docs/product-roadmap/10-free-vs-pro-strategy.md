# Free versus Pro strategy

Status: Proposed future boundaries. Preserve all existing Free functionality and stored premium data. Source-level availability is not a license-policy recommendation; confirm packaging decisions with the owner.

Free should remain a useful standalone product for public WordPress content, with a credible visual builder and filtering. Reliability, accessibility, privacy and compatibility fixes are shared obligations, not upgrade incentives. Pro should fund the specialized semantics and ongoing testing of native adapters, advanced discovery and agency workflows.

| Surface | Free proposal | Pro proposal | Rationale |
| --- | --- | --- | --- |
| Existing post/CPT/taxonomy grids, layouts, embeds | Retain current capabilities and controls | Retain premium enhancements | Do not revoke functionality or copy competitor CPT paywalls |
| Core integration infrastructure | Manifest/dependency detection, typed contracts, base field rendering, diagnostics | Independently registered premium providers | One runtime and storage authority; no duplicated renderer |
| Native custom fields | Existing scalar display and image behavior retained; safe basic type formatting and publication policy | Advanced field query/filter/sort, relationships and richer formatting | Safety and basic usability available to everyone |
| ACF / Meta Box / Pods | Generic CPT/taxonomy/meta access; optional basic public field discovery where maintainable | Typed native query/format adapters and complex capabilities | No promise that every storage mode is equivalent |
| WooCommerce | Existing basic price/add-to-cart blocks, generic products and shared visibility safety retained | Native facets, product actions and advanced query semantics retained/improved | Native commerce value funds maintenance without withdrawing Free blocks |
| EDD / LMS / events / jobs / listings | Generic public post/taxonomy functionality; dependency status and access safety | Specialized fields, native filters/sorts, public actions and presets | Premium value is meaningful business behavior |
| Membership | Restriction enforcement / no-leak compatibility in both editions | Optional authorized badges/actions and personalized discovery later | Never sell the absence of a leak as a premium feature |
| Multilingual / RTL | Correct language/access transport and baseline compatibility in both | Advanced translated presets/workflows if justified | A language switch must not break Free results |
| Page builders / themes | Existing native embeds, shortcode interoperability, CSS fixes | Advanced agency convenience only if justified | Embedding is distribution, not a reason to fragment the core |
| Custom non-post/API sources | Optional shared result/pagination contracts after approval | Funded native adapters and advanced source controls | Core-only users should not pay runtime overhead |
| Developer extension API | Document stable hooks and minimal registration contracts publicly | Premium adapter examples/documentation in Pro | Third parties need an accessible foundation |
| Reuse/portability | Existing import/export/duplicate/patterns retained | Later batch tooling, dependency mapping and approved agency packs | Improve current workflows without arbitrary removal |

## Deactivation and upgrade requirements

Free must never delete premium `config_json` keys, blocks, facet configuration or provider IDs when Pro is absent. Required query/access providers cause a clear unavailable state; optional presentation providers can omit themselves only under a documented policy. Do not silently broaden a saved premium query. A deliberate “Create generic copy” flow may remove unsupported capabilities with a reviewable explanation and new identity; original definition stays intact.

Provide capability manifests rather than scattered `isPro` checks for every future control. Show one contextual upgrade explanation with examples and the exact dependency, rather than repeated “PRO” badges on visitor-facing filters. Current frontend Woo facets display some Pro labels in the inspected demo; determine whether those labels are intended before expanding the pattern. Runtime safety must not depend on marketing UI hiding.

## Commercial hypotheses to validate

Woo stores, ACF-heavy agency sites and paid course catalogues offer plausible upgrade value. EDD is relatively inexpensive to adapt; custom remote commerce is costlier and has weaker proven GridMaster demand. Run interviews with existing Free users, store owners, course builders and agencies before allocating the second half of the roadmap. Record willingness to pay, setup time and support burden rather than assuming directory installations equal paying customers. No price change is proposed by this research.
