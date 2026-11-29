# Current product and architecture audit

Historical discovery baseline. GM-M01/02 subsequently changed the public-state, field, layout REST, identity and count paths; see [current implementation evidence](15-implementation-log.md). Unchanged research findings remain proposals, not verified integrations.

Date: 2026-11-29. Evidence baseline: Free `dev` / `e1a1e86` / 3.4.26; Pro `main` / `e113199` / 1.2.5. Both working trees were clean at discovery start. This is a research record, not a compatibility certification. See [sources](13-research-sources.md) for evidence labels and external limitations.

## Product maturity

GridMaster is already a substantial visual content-discovery product. Its modern engine coexists with a legacy shortcode engine; describing it as a basic post-grid plugin would materially understate the current code. The chief expansion constraint is consistency and verification across these paths, rather than a shortage of layouts.

Older architecture documents contain dated baselines and proposals. In particular, `docs/gridmaster-2.0/schema.md` is a proposal, not the current storage schema. `docs/testing.md` still contains a historical placeholder-npm statement, while the current `package.json` runs Playwright. Neither older statement should drive new implementation without checking source.

## Observed application

Browser observations used installed Chrome through the existing Playwright package. Automatic login succeeded. Only navigation, opening panels, visitor filtering, viewport changes and read-oriented render requests were performed. No Save, Import, Blueprint Apply, purchase, quote, bookmark, theme switch, plugin toggle or update operation was performed. Unrelated plugins appeared in the WordPress navigation; they were neither inspected nor changed.

| Evidence | Observation | Limit |
| --- | --- | --- |
| B01: GridMaster dashboard | 13 saved grids: nine new-builder and four converted; shortcode copy, import, create and edit entry points; Pro active | Counts are this site's records, not adoption |
| B02: builder grid 309, “Woo 1” | Card canvas, Content, Filters, Pagination, Layout, Custom Code; product source, query presets, SKU toggle, product blocks, quote action | Read-only; save/reload not exercised |
| B03: builder grid 414 | Masonry + drawer; saved `post_type=post` but `product_cat`/`product_tag` facets | Configuration mismatch observed; origin and user intent unknown |
| B04: unsaved new grid | ID zero, starter card, explicit “Not saved yet” / “Save grid”, Blueprints | No new record created |
| B05: settings | Debug, nonce-bypass guidance, taxonomy badge settings, Pro license section | No values changed; no license/customer values recorded |
| B06: `/gridmaster-v2-demo/` | Two grids (18 and 19), different cards and filter presentations; numbered navigation and an infinite/loading label | No load timing or infinite-scroll completion guarantee |
| B07: `/woo-grids/` | Nine initial product cards; real local currency, sale prices, ranges, SKU, stock, variable-product “Select options”, category/rating/status/sort controls | No cart mutation, checkout or subscription purchase tested |
| B08: responsive Woo grid | At viewport 1280, wrapper ≈786px and three columns; 768, ≈506px and three columns; 375, ≈330px and one column. No measured page/grid horizontal overflow | Chromium, Storefront only; narrow tablet cards merit design review |
| B09: `/451-2/`, `/vertical-reels/` | Reels grid renders. `/451-2/` repeats grid 289 twice with duplicate `id=gm-grid-289` | Duplicate DOM identity confirmed; impact on ARIA/custom CSS needs regression characterization |
| B10: guest empty request | Public POST `/wp-json/gridmaster/v2/grids/309/render` with an unmatched search returned HTTP 200 and “No posts found matching the criteria.” | Render request, not a saved query change |

Theme styles identify Storefront 4.6.2. Admin/frontend visits reported no uncaught page errors in the multi-screen inspection. This does not certify console warnings, external media, accessibility, or every network response. Browser testing did not deactivate Pro, switch themes, inspect other builders' editors, or exercise nonadministrator authenticated accounts.

## Actual data flow

```mermaid
flowchart LR
  A[React builder: config + block_content] --> B[Privileged gridmaster/v2 REST]
  B --> C[Grid_Repository: registry row + layout CPT]
  D[Shortcode ID / grid block / builder embed] --> C
  C --> E[Grid_Renderer]
  E --> F[Query_Builder: WP_Query args]
  F --> G[gridmaster_query_args extensions]
  G --> H[WP_Query + post cache priming]
  H --> I[WP_Block with postId/postType/gridId]
  I --> J[HTML filters/cards/navigation]
  J --> K[Per-grid frontend controller + URL state]
  K --> L[Public POST grids/id/render]
  L --> E
```

The legacy path remains `[gridmaster]`, `[am_post_grid]`, `[asr_ajax]` → `inc/Shortcode.php` and public `asr_filter_posts` HTML AJAX. Preserve it separately; modern endpoint changes do not automatically fix or replace legacy behavior.

## Implementation inventory

Paths below are relative to Free unless prefixed `Pro:`. Pro implementation details stay in the [companion audit](../../../gridmaster-pro/docs/product-roadmap-architecture-audit.md).

| Capability | Actual status and evidence | Expansion implication |
| --- | --- | --- |
| Storage | `admin/DB_Migration.php` defines `gridmaster_grids`: legacy attributes plus `config_json`, `layout_post_id`, `schema_version`, `migration_status`, timestamps. `Layout_CPT::POST_TYPE=gm_grid_layout` stores card block content | Do not replace this with the older definition-root proposal or renumber saved grid IDs |
| Config | `Grid_Repository::default_config()` has `query`, `facets`, `pagination`, `layout`, `custom_code`; extension keys survive JSON persistence | Add optional keys with defaults; formal validation remains incomplete |
| Query | `Query_Builder::execute/build_args`: single/comma/array post types, bounded per-page 1–100, offset-adjusted totals, includes/excludes, taxonomy clauses, author/search, sticky setting, `context_mode` archive/related | Generic CPT support exists; native business semantics do not follow automatically |
| Query extensions | `gridmaster_query_args($args,$config,$runtime)` after argument construction | Good seam for WP-backed adapters; no general result-provider contract |
| Modern REST | `Grids_Controller`: CRUD/duplicate/migrate/rollback, metadata, preview, public render, embed-preview, import/export, patterns | Public render returns `{html,success}`; clients must retain this contract |
| Permissions | Modern management methods use `manage_options`; embed-preview uses `edit_posts`. Current legacy `admin/Ajax.php` has nonce, capability and action allowlist | Do not repeat historical docs' claim that current legacy dispatcher lacks checks |
| Runtime state | `frontend-v2.js`: instance controller, AbortController, active-controller response check, retry UI, delegated controls, state hydration/history | Race protection already exists; broader lifecycle teardown and resource limits need verification |
| URL | `Grid_Renderer::extract_url_runtime_params()` and JS use occurrence namespaces (`gm_g<ID>_<occurrence>_*`) with legacy `gm_*` fallback | Preserve URL parsing precedence, arrays and history; DOM IDs are a separate concern |
| Facets | `Filter_Registry`, four-method-argument static render contract; taxonomy tabs/dropdown/checkbox/radio, search/reset; `gridmaster_register_facets` | Interface renders controls only; query mapping lives elsewhere. Avoid pretending handlers already compile queries |
| Pro facets | Configurable meta text/select/checkbox/radio, numeric/date ranges, multiselect, Woo controls, active selections and recount integration | Improve typed discovery/counting; do not relist these as missing |
| Counts | `gridmaster_rest_render_response` provides response extension; recount caching/personalization bypass exists | Real-DB scale and context isolation still need work |
| Pagination | `Pagination_Registry`, numbered, previous/next, load more, infinite, none; modern frontend append/deduplication | Test final/empty pages and stable order before adding cursor sources |
| Card editor | `inc/Blocks.php`, `assets/blocks/editor.js`, `admin/assets/builder.js`; native block context, nested core groups, outline, insertion catalog | Mandatory registration checklist applies to every future block |
| Dynamic fields | `render_post_meta`, dynamic images, badges, visibility via `gmVisibility`; shortcode/HTML placeholders; `gridmaster_should_render_card_block` | Raw meta is not typed ACF/Meta Box/Pods integration. Audit every field surface for publication policy |
| Layouts | Grid, masonry, metro, scroll-snap carousel, Pro reel presentation; responsive variables and drawer/sidebar placements | Present and source-traced. New layout engine is low priority |
| Reuse/onboarding | Card templates, saved patterns (`card-patterns` REST), four starter blueprints, layout presets, duplicate/import/export | Improve discoverability, dependency checks and portability, not another template system |
| Woo | Basic Free price/cart blocks plus substantial Pro fields/actions/facets; native and third-party bridge choices | Protect existing Free features and certify product semantics |
| Embedding | Native `gridmaster/grid`, three shortcode aliases; conditional Elementor, Beaver, Bricks, WPBakery and WP widget loaders; shared `Embed_Helper` | Existing E integration; certify instead of reimplementing |
| Assets | Modern renderer registers/enqueues on render. Pro has feature modules. Frontend CSS largely rooted at `.gm-v2-grid` | Isolation is useful but incomplete for portaled UI, theme overrides and late injected assets |
| Multilingual/membership | No dedicated adapter found by targeted source searches in current first-party runtime paths | Generic WordPress hooks may apply; no certified cross-route compatibility claim |
| Non-post sources | Modern render loops and `WP_Block` context depend on post identity and `WP_Query` shape | Require a deliberate optional boundary; never fake remote records as posts |

## User perspective

Beginners benefit from a real starter card, presets and an explicit save action; “Blueprints”, “Card Templates” and “Grid & Feed Presets” need clearer distinctions. Website builders already have flexible cards and embeds, but require truthful preview, source-aware options and reliable hidden-container initialization. Store owners see useful native product information; correctness of visibility, variations, price/count semantics and currency matters more than more promotional blocks. Agencies need reproducible portability and a compatibility ledger. Developers need documented stable extension contracts. Upgraders need assurance that Free data, premium configurations and legacy IDs survive provider inactivity; a “100% backward-compatible” marketing statement is broader than the evidence collected here.

## Debt and investigations, without fixes

| ID | Source observation | Consequence / next evidence |
| --- | --- | --- |
| AUD-01 | `Grids_Controller::extract_runtime_params` accepts taxonomy/meta/sort/context inputs; repository saves most config as JSON; final `gridmaster_query_args` filter can change safety constraints | Characterize saved allowlists, post-type registration/public status/password policy and final invariant enforcement; do not claim an exploit from inspection |
| AUD-02 | Missing Pro card blocks return empty output; unknown facet handlers are skipped | Required query/access dependencies need explicit fail-closed behavior, distinct from optional presentation omissions |
| AUD-03 | `gm_grid_layout` uses core post capabilities and `show_in_rest=true`; management REST uses `manage_options` | Verify alternative core REST writes and content disclosure with lower roles in a disposable installation |
| AUD-04 | Registry/config and card CPT are separate writes with compensating recovery | Concurrent saves and partial recovery need conflict tests; do not approve a storage rewrite without evidence |
| AUD-05 | Repeated saved IDs produce duplicate DOM IDs in B09 | Separate placement identity from saved identity across labels, drawer targets, CSS and custom code |
| AUD-06 | Base search can be replaced by runtime search in `build_args`; sorts lack a universal stable ID tie-breaker | Define intended fixed-query semantics and deterministic paging (random sort requires separate treatment) |
| AUD-07 | Different blocks read post meta, images, badges and shortcodes through different paths | One publication/access policy must cover all representations; protected-key filtering on one block is insufficient |
| AUD-08 | Older accepted/proposed ADRs and architecture baselines differ from current implementation | Publish a concise current contract before external SDK promises; preserve historical documents as history |

Priority, owning milestones and acceptance are in the [roadmap](12-development-roadmap.md). These observations are not implementation authorization.
