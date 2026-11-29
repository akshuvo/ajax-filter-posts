## Portable review — GM-M15

Manager-only `POST /gridmaster/v2/grids/import/validate` is read-only and returns schema-1 `{total, ready, items:[{index, issues:[{code,message}]}]}`. It accepts current portable wrapper/direct/bundle shapes, reports missing capabilities without echoing definitions and never renders/query-executes imported data. Limits: 5 MiB, 100 entries, structural depth 32, 1,000 inspected card blocks per export and filters per grid. `ready` means no dependency issue was detected, not proof of query performance, content access policy or future dependency state.

The existing import modal reviews first, keeps original parsed JSON and requires a separate Import action. Edits invalidate review; file/close changes cancel review/read work. Submitted imports are never represented as reversible cancellation and never auto-retried. Existing import/export routes and format remain unchanged; missing/unknown source/premium keys are retained. This is advisory metadata, not a public execution or import-authorization token.

Current executable examples and contract boundaries are indexed in the [developer guide](developer-contracts.md).

## Current host lifecycle and embed manifest — GM-M06

`window.gridmasterInit(root = document)` includes the root itself and descendant grid placements, refreshes live controllers and replaces controllers whose item/filter roots changed. `window.gridmasterDestroy(root = document)` cancels requests/input/media work and releases only contained placements. Existing `gridmasterInitAllSliders`/`gridmasterInitAllReels` aliases remain. Hosts should pass their widget/canvas root on mount, reveal and removal. No global mutation observer is installed on ordinary frontend pages.

Document events `gridmaster:mounted` and `gridmaster:destroyed` carry `{ gridId, container }`; mounted fires after a new controller is registered and destroyed after cleanup. Existing rendered/legacy events retain their signatures. Pro countdowns consume these events and retain disconnected-element cleanup for older Free/legacy hosts.

`Embed_Helper::render_with_assets($grid_id, $placement_id = '')` returns the existing HTML/styles/scripts/edit_url shape. It captures that render's enqueues independently and resolves dependency URLs in order (with native registration versions), restoring the page queues in finally. Script URLs are a manifest: inline data/localizations are not an executable loader. Native block iframes without their own runtime show a styled static preview. Manager/editor embed-preview optionally accepts a bounded `placement` identity; this affects generated DOM/control IDs only, never saved grid identity or query permissions. Shortcodes and ordinary renders keep existing occurrence identities.

## Shared native commerce/context additions — GM-M05, 2026-11-29

Legacy `query.product_matching` remains absent/`parent`. Explicit `variation` requires the loaded `woo-variation-match` query capability and compatible native dependency; unavailable requirements produce an error without rewriting saved data. The Builder preserves source review and shows the optional native matching control. Filtering uses stored prices; cards use Woo display APIs. Free still renders its registered basic Pro-prefixed price/cart names; premium optional blocks may disappear without Pro.

`Grid_Renderer::CARD_CONTEXT_API = 1` adds trusted server-only `gridmaster_card_contexts($contexts, WP_Query $query, $block_content)` once per bounded result page. Contexts are keyed by parent post ID; `gridmaster/commerce` is supplied to existing compatible blocks and is never serialized as a raw value map. Extensions own their dependency, public/access and child/attachment checks. Free does not load Pro adapters.

`Term_Options::count_scope($sql, $taxonomy, $context = [])` keeps its two-argument contract and adds optional `{query, runtime}` context. Trusted `gridmaster_term_count_where($where, $taxonomy, $context)` can narrow candidate SQL to match source semantics; it must preserve the existing taxonomy/public scope. Both initial options and Pro recounts pass sibling state. `gridmaster_validate_public_runtime($result, $config, $runtime)` can refuse an otherwise valid request with `WP_Error`; it runs after core public validation and cannot override earlier rejection. Return exactly true for acceptance.

Native product-specific implementation and callback decline rules remain in Pro's ADR 0003. No general remote data framework or membership support is implied. See [PRD 0008](prd/0008-woocommerce-catalogue-parity.md) for the exact implemented scope and certification limits.

## Published typed fields — implemented local contract, 2026-11-29

`config.dynamic_fields = {schema_version: 1, items: [...]}` is opt-in and per grid. Published items require stable local ID, `public: true`, provider (`native`/`acf`), public storage key, supported type and bounded format/choice/fallback data. Manager-only `POST /fields/validate` validates definitions without saving or reading values. Unknown container schemas remain retained and uneditable in older UI. No public metadata inventory is provided.

Existing post-meta/image/badge blocks gain optional `fieldId`; absence preserves legacy raw keys. PHP renderer passes field definitions/resolved values in server-only `gridmaster/fieldDefinitions` / `gridmaster/fieldValues` context. Internal render methods accept optional trailing configuration/context arguments; old callers retain prior behavior. Editor settings `gridmasterFields` carry only the current publication list. Missing references omit decoration without falling back to raw keys. Typed `gmVisibility.fieldId` rules use canonical values and refuse unavailable/unpublished fields.

Pro `facets[].field_id` and `query.field_sort` are read-adapted to supported storage constraints. Required unavailable references/providers fail closed. Saved config and context signatures remain original; no bulk rewrite occurs. Choice values remain distinct from labels; false maps to empty/zero storage, numbers use guarded `DECIMAL(30,8)` comparisons, and unsupported date/image/complex/empty-choice filtering is refused. Sort excludes missing/invalid numeric storage and adds an ID tie-breaker. ACF adapter supports selected post-meta scalar/image definitions through documented raw APIs; custom storage and real-version certification remain outside the current claim. See [PRD 0007](prd/0007-published-typed-fields.md).

## Woo catalogue policy — GM-M05 initial slice

Free `Woo_Catalog::apply_visibility()` wraps product queries with native visibility terms and stock-option policy. Legacy/default is catalogue; `query.product_visibility = search` is explicit. Pro avoids duplicate constraints when this helper exists. Native Free cart capability now follows simple/purchasable/in-stock/Ajax support; unavailable prices no longer get fabricated fallbacks. Public REST is not an authorized preview for guest hiding. Full variation/effective-price/count semantics remain [GM-M05 work](prd/0008-woocommerce-catalogue-parity.md).

## Content source descriptors — GM-M03 (2026-11-29)

`GridMaster\Sources\Source_Registry::register($id, $definition, $probe = null)` describes a **WP_Query-backed** source; it does not execute a provider or install dependencies. IDs are unique lowercase `namespace/name` slugs. Definitions allow `label`, `schema_version` (integer 1), `post_types` and `capabilities` (bounded slug arrays). Unknown private fields/callbacks are omitted from metadata. A private lazy probe returns `true` or `WP_Error('missing_dependency'|'unsupported_version')`; exceptions and other failures become a safe `provider_unavailable`. Resolution is memoized per request.

Register through `gridmaster_register_content_sources` or directly after discovery. `get($id)` / `get_all()` project safe descriptors, including `available`, `reason`, `message`. `gridmaster_content_source_capabilities($capabilities, $id)` runs on each projection so late modules can add sanitized capabilities without rerunning probes. These trusted PHP hooks do not confer user/content access.

Core identities are `wordpress/posts` and `woocommerce/products`. Basic capabilities are `wp-query`, `taxonomy`, `search`, `pagination`; Woo also declares existing Free getter-based `woo-fields`. Loaded extensions can add their exact facet handler IDs, `advanced-query`, `woo-query`, `card-actions`, `video-fields`, `woo-pro-fields`. `reset` needs no facet capability. The existing handler registration is still required. Card capabilities describe known Builder choices, not an authorization layer or typed field API.

The manager-only `/meta-data` response and inline Builder metadata add `sources`. Explicit `config.source = {"id":"wordpress/posts","schema_version":1}` must resolve, permit configured post types/facets and enforce advanced/Woo query requirements. Omitted identity retains legacy behavior and remains omitted on ordinary saves. Unknown identities/extension bytes survive storage/export/import/duplication; unavailable or incompatible explicit sources fail closed before public rendering. Source selection reviews existing constraints/cards and can download the original draft; it only changes identity and required post types. No incompatible saved filters/cards are silently removed. Source-aware picker choices do not replace server validation.

# Free integration surfaces

## Current public contracts — GM-M01/02 (2026-11-29)

The [execution log](product-roadmap/15-implementation-log.md) records actual evidence and limitations. Earlier dated sections describe historical baselines.

- Saved-grid REST input is bounded and limited to saved controls. Unknown taxonomy/meta/sort choices, invalid manual values, malformed arrays/ranges and replaced fixed/archive searches fail with localized errors. Literal `0` remains valid. Missing sources/required advanced query providers return 503; missing grids return 404. Successful interactive responses use `Cache-Control: private, no-store`.
- Initial/preview/results use one runtime policy. Archive/related previews without meaningful context do not substitute all posts. Context attributes include `_signature` and `_expires`; the HMAC binds the grid ID, definition and normalized page state for 48 hours. Tokens establish integrity, not user access. The frontend posts them in JSON and does not put them into filter URLs.
- Legacy HTML AJAX retains its action/nonce/response protocol and carries `_gm_signature`/`_gm_expires` inside the existing `argsArray`. Serialized taxonomy input cannot overwrite arbitrary attributes. Page caches must expire before 48 hours; unsigned/expired pages require fresh HTML. Unsupported legacy fixed meta queries fail closed with admin migration guidance.
- Published layout documents and their revisions/autosaves remain management-only through core REST; the REST base remains unchanged for managers. Public field reads do not inherit editing capabilities.
- First server render keeps `gm-grid-ID`; later renders append `-N`. Saved `data-grid-id`, URL occurrence namespaces and events remain. Filter IDs/names and label/drawer targets are unique. Custom code accepts an optional instance ID while existing callers retain their default. Use `{{GRID}}` for custom CSS and `gridEl` for custom JS. Static author HTML IDs and third-party cached clones still need host QA.
- Counts/options retain saved and sibling query restrictions and exclude only their own runtime facet. Pagination/offset are excluded from the catalogue universe. Parent terms count distinct matching posts in their subtrees. Initial source-scoped counts remain Free; Pro retains live contextual recounts. Boundaries are 12 recount taxonomies, 1,000 terms, 10,000 hierarchy edges, plus up to 100 selected-zero initial options. No per-option or catalogue-ID materialization is used by this aggregate.
- Existing `html`, `success`, `facet_counts`, `facet_hide_empty` and hook signatures remain. Pro adds `facet_counts_unavailable` (taxonomy slugs) and localized `facet_count_notice`. The frontend hides stale totals and announces availability while preserving cards/usable choices. Query failures and partial/unavailable counts are not cached.

Trusted PHP extension contracts (not public request fields):

| Hook / helper | Contract |
| --- | --- |
| `gridmaster_query_capabilities` | Filter an array of loaded capability slugs. `advanced-query` declares enforcement of saved advanced constraints. A version constant alone is insufficient. |
| `gridmaster_public_runtime_rules` | Filter `(rules, full_config)` after saved controls are inspected. Taxonomy rules are `rules.facets[taxonomy] = [facet_definition, ...]`; meta/range rules map saved keys to facet definitions; search/range/toggle permissions are booleans; orderby is a list. Only grant capabilities explicitly present in the saved grid. Duplicate taxonomy controls grant the union of their enabled terms. |
| `gridmaster_sql_scope_supported` | Filter `(supported, query_config, runtime)`; return false when access/result semantics cannot be expressed in SQL. |
| `Query_Builder::matching_ids_sql` | Trusted query config/runtime to single-ID SQL or null. Compiles native WP_Query filters, short-circuits execution, omits paging/offset/order and declines non-SQL `posts_pre_query` providers. Never expose SQL publicly. |
| `gridmaster_facet_recount_cache_context` | Pro filters `(context, full_config, runtime)`. Defaults include viewer, locale and currency; include any additional implicit context or declare personalization. |

`posts_results`/`the_posts` access processing is outside a SQL projection. An access adapter must decline SQL counts unless its restrictions are enforced in the query. Arbitrary membership, multilingual and currency products are not certified by these hooks. Existing server query hooks remain trusted code; this is not a PHP sandbox.


## Builder follow-up contract — 2026-11-05

The administrator-only `GET gridmaster/v2/meta-data` accepts optional `taxonomy` and `term_search` parameters for the Content tab. It returns the existing metadata shape, restricted to public taxonomies; term searches are capped at 200 characters and 100 returned terms. The editor stores inclusion/exclusion in the existing `query.tax_query` clauses (`IN`, `NOT IN`, `AND`), rather than a presentation-only `query.taxonomy` value. Additional saved clauses remain intact.

Preview documents receive `gridmasterV2.restUrl` and the REST nonce as well as the exact rendered `__gm_preview_data` draft. Preview cards supply `data-post-id`, matching frontend append deduplication. Runtime localization adds optional `errorText` and `retryText` strings. Failed results requests preserve the current cards and expose Retry; no hook or legacy selector contract changes.

The Free repository owns this public rendering contract. Pro-specific implementation and service details belong in Pro. Source: [bootstrap](../ajax-filter-posts.php), [shortcode](../inc/Shortcode.php), [helpers](../inc/functions.php), [builder](../admin/views/build-grid.php), and [frontend JS](../assets/frontend.js).

## Hooks and priorities

These are current call shapes, not a separately versioned SDK. Preserve argument meaning and return type, including existing spelling and punctuation.

| Surface | Shape / use |
| --- | --- |
| `shortcode_atts_gridmaster` | WordPress filter `(out, pairs, atts)`; Pro extends normalized attributes even for legacy aliases |
| `gridmaster_shortcode_public_atts` | Filter `(atts)` before stripping server/style-only fields from browser JSON |
| `gridmaster_shortcode_output` | Filter `(output, atts)` after rendering; returns HTML |
| `gridmaster_render_filters` | Action `(atts)`; Free's `render_filter` registered at 10 |
| `gridmaster_filter_input_type` | Filter `('radio', atts)`; an extension can return `checkbox` |
| `gridmaster_get_args_from_atts` | Filter `(data)` on both initial and AJAX normalization |
| `gridmaster_render_grid_args` | Filter `(args)`; Free taxonomy normalizer at 10; Pro also uses 10 and 15 |
| `gridmaster_render_grid_query_args` | Filter `(query_args, args)` immediately before `WP_Query` |
| `gridmaster_get_render_grid_args` | Filter `(array())` used by helpers; registered closures supply current render arguments |
| `gridmaster_excerpt_length` | Filter `(length)`, render-time override |
| `gridmaster_post_thumb_size` | Filter `(size)`, used by grid templates |
| `gridmaster_post_thumbnail_html` | Filter `(HTML)` around WordPress thumbnail HTML |
| `gridmaster_post_title_tag` | Filter `(tag)` in the title helper |
| `gridmaster-no-posts-found` | Filter `(HTML/text)` in empty-state output; name uses hyphens |
| `gm_locate_template` | Filter `(located_path, template_names, args)` before optional `load_template` |
| `gridmaster_grid_styles`, `gridmaster_filter_styles` | Filter style-ID-to-label maps; Free advertises premium choices at priority 9 |
| `gridmaster_grid_pro_styles` | Used by both premium grid and premium filter registry helpers in current code |
| `gridmaster_grid_settings_fields_before`, `gridmaster_grid_settings_fields_after` | Builder actions, no explicit arguments |
| `gridmaster_enabled_integrations` | Filter `(array $enabled_keys)` to toggle page builder integrations (elementor, beaver, bricks, wpbakery, widget) |
| `gridmaster_embed_grid_choices_limit` | Filter `(int $limit = 500)` controlling maximum number of grids loaded in builder select dropdowns |
| `lmfwppt_license_activation_form_fields` | Settings view action, no explicit arguments, permits extension license fields |

`gridmaster_is_pro()` tests only whether `GRIDMASTER_PRO_VERSION` is defined. Template/style resolution uses `GRIDMASTER_PRO_PATH` and related asset constants. Tax-input retention instead checks `function_exists('GridMasterProPlugin')`; these checks are not interchangeable with license validation.

## Data and browser protocol

- Shortcode inputs include `post_type`, `posts_per_page`, `orderby`, `order`, `taxonomy`, comma-separated `terms`/legacy `cat`, `grid_style`, `filter_style`, `pagination_type`, `infinite_scroll`, excerpt/read-more settings, and optional saved `id`. Defaults are defined separately in `Shortcode::render_shortcode()` and `Grids::$defaults`; do not assume they match.
- Grid wrapper: `.am_ajax_post_grid_wrap`, unique `grid_id`, `data-grid-style`, `data-pagination_type`, and `data-am_ajax_post_grid` containing escaped JSON. Public JSON excludes `grid_col_gap`, `grid_row_gap`, `grid_item_per_row`, `tax_query`, `meta_query`, and `filter_style` after the public-attributes filter.
- Taxonomy controls: `.gm-taxonomy-item input`, names `tax_input[<taxonomy>][]`, term IDs as values, `-1` for All. `.asr_texonomy` is an existing label class, including its spelling.
- Localized `asr_ajax_params`: `nonce`, `asr_ajax_url`, `is_pro`, `breakpoints`. `gm_get_breakpoints()` keys are `xs`, `sm`, `md`, `lg`, `xl`; values are pixel strings 320, 768, 992, 1200, 1600; `lg` is marked default.
- POST action `asr_filter_posts`: `nonce`, legacy `term_ID`, serialized `taxInput`, nested `argsArray`, optional `paged`, plus browser `layout`, `pagination_type`, and `loadMore`. The handler derives rendering parameters from the normalized attributes/tax input; not every posted field is consumed independently.
- Response is an HTML fragment containing `.am_post_grid`, `.am_grid_col`, `.am_posts_navigation`, and optionally `.am-postgrid-wrapper`. `.asrafp-filter-result` holds results. Numbered navigation uses `.am_posts_navigation_init`; load-more uses `.am-post-grid-load-more` with `data-paged`/`data-next`; infinite scroll adds `.infinite_scroll`.
- Browser events: `gridmaster_init_slider` passes `[$wrapper, $args]`, `gridmaster_init_all_sliders` has no payload. Free calls Slick when Pro is detected and slider arguments are truthy. `am_ajax_post_grid_init` supports the older `initial` browser field, although it is not in current default shortcode attributes.
- Admin script handle `gridmaster-admin-script` localizes `gridmaster_params` including AJAX URL, nonce, home URL, breakpoints, Pro detection and demo links. Admin forms use `gridmaster_ajax`, `gm-action`, and `gm_nonce`; successful submissions emit `gm-ajax-success-<gmAction>` with response data. Preview uses `gm_shortcode_preview=1`, `_wpnonce`, and `shortcode` query parameters.

## External and theme integrations

### Page builder integration surfaces (2026-11-07)

Free provides native dropdown integrations for popular page builders, managed by `Integrations_Manager` on `after_setup_theme` (priority 20) with strict conditional loading:
- **Gutenberg (`gridmaster/grid`)**: Server-rendered live preview via authenticated `GET gridmaster/v2/grids/{id}/embed-preview`. Supports auto-conversion on pasting `[gridmaster id="X"]` and transform from `core/shortcode`. Offers direct "Edit grid in GridMaster ↗" button opening the builder in a new tab, with automatic canvas refresh on return.
- **Elementor (`gridmaster-grid`)**: Registered in category `gridmaster` under title "Post Grid Master". Select2 grid dropdown, panel button, hover canvas edit badge, and auto-refresh on window focus.
- **Beaver Builder (`Grid_Module`)**: Registered via `FLBuilder::register_module()` under category and title "Post Grid Master". Supports partial refresh and edit badge.
- **Bricks Builder (`gridmaster-grid`)**: Registered via `\Bricks\Elements::register_element()` under name `gridmaster-grid` and title "Post Grid Master". Defines `$scripts = ['gridmasterBricksInit']` to re-bind sliders/reels after canvas updates.
- **WPBakery Page Builder (`[gridmaster]`)**: Directly maps the existing `[gridmaster]` shortcode via `vc_map()` with dropdown selection and frontend editor live preview.
- **Classic WordPress Widget (`gridmaster_grid_widget`)**: Registered in `$wp_widget_factory` under title "Post Grid Master" for legacy widget areas and widget-based builders (SiteOrigin).
- **Builder live preview protocol**: Assets `builder-preview.js` and `builder-preview.css` are enqueued solely inside active builder edit/preview frames. Exposes `window.gridmasterInit()` for idempotent re-initialization of v2 grids, sliders, and reels. Clicks on card links inside canvas previews are intercepted to prevent accidental builder frame navigation.

Template overrides use `<active stylesheet directory>/gridmaster/templates/` and require Pro's path constant in the current lookup. Test actual child/parent theme configurations rather than assuming a generic theme override facility.

The bootstrap initializes bundled [Appsero](../appsero/src/Client.php) Insights. [Insights](../appsero/src/Insights.php) registers opt-in/opt-out admin handlers, deactivation feedback, activation/deactivation hooks, weekly scheduling, and tracking callbacks. `appsero_endpoint` filters the default `https://api.appsero.com` endpoint. Do not assume telemetry is always sent merely because the client is initialized; consent/tracking logic is in the bundled client. Live service behavior was not exercised. Avoid copying site identifiers, credentials, or private Pro data into public docs.

Related: [compatibility and ownership](free-pro-compatibility.md).

## Proposed GridMaster 2.0 design

The [initial redesign package](gridmaster-2.0/README.md) records new proposals dated 2026-11-04. It does not replace the observed runtime contracts above or certify a new version pair; no redesign feature is implemented by those documents.

Malformed entry/configuration/card data disables UI import because the older importer would skip or replace it. Availability warnings still allow preserving valid unknown definitions. The programmatic import contract remains unchanged.

Legacy embed fallback forwards host identity as optional fourth `Shortcode::render_shortcode($atts, $content, $tag, $placement)` argument. Normal WordPress callback content/tag slots and ordinary shortcode occurrence identities are preserved. This identity addition does not certify legacy jQuery/Slick teardown.
