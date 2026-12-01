## Public control labels and native starters — 2026-11-30

## Optional integration switches — 2026-11-30

Free owns **GridMaster → Addons**, the allowlisted `Integrations\Addons` API and schema-1 `gridmaster_addons` option (`addons` map of strict booleans, non-autoloaded). Existing option-absent sites retain nine frozen integration defaults; first activation without an activation marker initializes all optional integrations off. Future IDs default off. No read-time option migration, grid rewrite or dependency activation. Disabled sources expose `addon_disabled` and no capabilities; native/generic/legacy query and card boundaries decline those native content types, including custom Tutor courses. Both block registries, whitelists and Builder insertion observe the switch; missing saved blocks remain portable.

Pro optionally consumes this API, conditionally loads native providers and gates native block/render/asset/action registration; older Free retains existing behavior. Builder integration switches narrow `gridmaster_enabled_integrations`, which cannot re-enable a disabled addon. Public privacy/language guards and shared field infrastructure remain core. Settings apply fully on new requests; reload open editors and purge third-party page caches. Shared editor code/base utilities remain shared, with disabled block definitions unregistered. Details and exact limits: [PRD 0017](prd/0017-optional-integration-addons.md) / [ADR 0010](adr/0010-integration-startup-switches.md).

Controls can optionally publish escaped data-gm-meta-label; active chips use it as plain text while retaining the same public field identity and URL/REST keys. Older controls keep their prior key label. Native job facets publish their translated/authored heading through this attribute. No HTML injection or new frontend state field is accepted.

The Builder's existing blueprint modal includes public jobs and downloads. These require matching explicit schema-1 sources and loaded capabilities before application; no automatic source switch, dependency activation or save occurs. Existing query restrictions survive merging defaults. Applying a blueprint explicitly replaces card/filter composition. [Job contract](prd/0014-public-open-job-source.md), [EDD contract](prd/0013-edd-source-and-price-card.md).

## Job visitor filters and EDD privacy — 2026-11-30

Pro adds source-scoped `job-remote` / `job-location` controls to the existing filter picker. Fixed author rules and visitor choices combine with AND. Saved controls alone grant virtual `meta` transport keys `gm_wpjm_remote` / `gm_wpjm_location`; these are never raw metadata names. Existing placement URLs, chips, reset, keyboard controls and request cancellation are reused. Unavailable providers/sources retain definitions and fail closed. No new card registration, database schema, option enumeration or geocoding is introduced. [Requirements](prd/0014-public-open-job-source.md).

Public EDD file metadata remains denied case-insensitively across raw card/condition, Pro options/bounds/runtime meta, and video/poster readers, including the older-Free fallback. EDD download delivery attachments are not auto-discovered as post-format promotional videos; use an explicitly public preview field or static URL. Protected selections cannot fall through to a video fallback. Existing generic public fields and unrelated post-format videos retain their behavior. [EDD contract](prd/0013-edd-source-and-price-card.md).

## GM-M09 additive source-query projection

`\GridMaster\Sources\Source_Registry::query_config($full_config)` returns the existing query/facet shape plus a private validated `_gm_source: {id, schema_version}` for explicit sources. Call after language/typed-field read adaptation. It rebuilds the marker from the full top-level definition, never accepts a nested saved marker as identity and never mutates storage. An invalid projected source returns no results and unavailable SQL aggregates. Existing `gridmaster_query_args` signatures/priorities remain unchanged; no new visitor parameter or REST response key is introduced. Do not serialize the internal query marker back into a definition or expose it as a visitor control.

Free declares dormant `wp-job-manager/open-jobs` (readiness 2.4.12–<3, not certified support): published public jobs, taxonomy/search/pagination plus explicit filled/expiry exclusion. Generic jobs keep availability defaults. Native capability settings/custom browse/view/query hooks cause all GridMaster job paths to be unavailable, including manager previews, legacy controls and direct public-card checks. Native WPJM Polylang/WPML query bridge hooks are included in that conservative restriction until tested. No applicants, resumes, application contacts or private fields are discovered. Pro may advertise `job-query` for fixed `query.job_remote` (`all`/`remote`/`onsite`) and `query.job_location` (one plain-text phrase, ≤200 Unicode characters / 800 bytes). Meaningful rules require this exact source/provider; they survive missing Pro and return unavailable. These are saved restrictions, not new visitor parameters. Retained rules stay visible after an incompatible source change; managers can explicitly clear the two fixed rules in the draft without deleting unknown extension data. Unadapted custom missing-remote semantics are unavailable for on-site queries. Pro may advertise `job-fields` for its native public detail element; salary query/filter support is not implied. [Bounded contract](prd/0014-public-open-job-source.md).

## Mapping/label and EDD contract additions

Saved query post/term identities and facet allowlists map on read through native language APIs. Zero inclusions and failed AND mappings cannot widen results; unsupported/over-budget aggregate mapping is unavailable. Original configs and page-context signatures are retained. Card literals and slug conditions remain outside this mapping. Installed locale packs supply per-placement `data-runtime-messages`; only six text keys can override shared frontend strings. REST URLs/nonces remain global transport settings.

`gridmaster_saved_grid(int $id, array $config)` is a trusted PHP notification after successful insert/update, including imports/duplication using the repository. It grants no privilege. The built-in label consumer additionally requires `manage_options`, registers allowlisted text only and catches optional vendor failures. Polylang uses its persistent WPML bridge because native registration is admin-only/request-local. No registration occurs on public reads; no extra GridMaster option/index is added. Vendor registration can perform bounded writes after authorized saves; exact vendor cost remains a release QA obligation. [PRD 0012](prd/0012-public-catalogue-language-context.md).

`edd/downloads` schema 1 is Free-owned and dormant without EDD; its readiness guard requires EDD >=3.7 and <4.0, without claiming that range runtime-certified. Pro adds `edd-fields` and `gridmaster-pro/edd-price`; existing generic advanced capabilities remain. EDD price queries/purchase actions are not advertised. The public raw-field boundary now denies `edd_download_files` case-insensitively, even with EDD inactive, including typed publication. Existing grids that intentionally exposed that file metadata now omit it. [EDD contract](prd/0013-edd-source-and-price-card.md).

## Language transport — GM-M07 first slice

Modern render requests optionally include `language: {provider: "polylang"|"wpml", code: "fr", _expires: 1234567890, _signature: "…"}` copied unchanged from that placement’s escaped `data-language`. The 48-hour HMAC is bound server-side to the current viewer; clients cannot choose a language or replay a manager preview as a guest. No viewer ID is transported. Trusted PHP callers use the normalized two-key context. Only exact configured codes are accepted; omitted/empty data uses current/default vendor language, while explicit unknown/inactive/provider mismatch fails with `gridmaster_language_unavailable` (400). No new `gm_*` URL key is introduced. Host language changes require new server-rendered markup.

Legacy `_gm_language` is server-generated inside the existing attribute signature. Old cached signed plans without language require refresh when a language provider is active; absent-dependency plans remain unchanged. Foreign translated runtime term IDs are rejected, never silently cleared. Saved query identities/allowlists and selected authored labels now map on read; arbitrary card literals and slug conditions remain outside this scope. Query/count scopes are context-aware; vendor version/domain/cookie/REST timing and TranslatePress certification remain open. [Bounded contract and evidence](prd/0012-public-catalogue-language-context.md).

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

## Per-placement language semantics — 2026-11-30

Modern language-scoped `.gm-v2-grid` wrappers add escaped HTML `lang` and optional `dir`, derived from configured vendor language metadata. These attributes supplement the unchanged signed `data-language` transport and never act as public query permissions. Unknown optional direction metadata inherits host direction. Public language discovery/mapping/term API errors use redacted unavailable/invalid responses and do not widen SQL scopes. Legacy direction, saved alignments and plugin hooks remain unchanged. See [PRD 0012](prd/0012-public-catalogue-language-context.md) for native Polylang frontend/REST evidence and uncertified cases.

## Public learning-content boundary — 2026-11-30

`Runtime_Policy::is_public_type(string $type)` and `has_public_types(array|string $types)` supplement the existing public-post helper. A public WordPress routing flag does not publish native Tutor lessons/quizzes/assignments through GridMaster. Mixed selections containing protected types decline; native filtered lesson identities remain protected. This is a public-grid policy independent of viewer capabilities, not enrollment authorization or a public-preview API. Existing stored/imported selections retain their values and receive unavailable/advisory states. No new hook, source type, runtime key or response selector was introduced. Ordinary public course overviews remain generic compatibility; a complete Tutor integration is still open. [Requirements/evidence](prd/0015-tutor-learning-content-boundary.md).

## Tutor public course source — 2026-11-30

`Tutor_Catalogue` adds dormant schema-1 `tutor-lms/courses` through the existing registry and bounded WP_Query pipeline. Native configured course identities are discovered after plugin initialization. Free supplies taxonomy/search/pagination and public overview safety. Both explicit and generic course paths decline unadapted callbacks on the four native catalogue-query hooks; protected learning remains unavailable. Final direct source projections also enforce schema/type/policy, with unavailable aggregate semantics. No vendor AJAX/global-query execution, source migration, student state or payment handler is added. Existing Builder source review and a styled scope notice explain the native detail handoff. [PRD 0016](prd/0016-tutor-public-course-source.md) owns guarded versions, acceptance and limitations.

## Public course card continuation — 2026-11-30

Pro adds native Tutor course difficulty/duration through the existing card editor, source-aware inserter and outline; Free retains premium definitions while remaining fully usable alone. Public course safety applies equally to generic/native sources and every card response. Unknown saved fields stay visible as unavailable until an explicit choice; missing native values hide and API failures have a localized status. No learning, student, enrollment or pricing data is published. [Public source contract](prd/0016-tutor-public-course-source.md) and the central execution log record native/backend versus unsaved-editor/recorded-response browser evidence separately. No complete Tutor integration or broad vendor/theme/browser certification is claimed.

## Fixed course difficulty — 2026-11-30

Saved `query.tutor_difficulty` uses native built-in identities; omitted/empty/`all_levels` means any difficulty. Non-neutral rules require explicit `tutor-lms/courses` schema 1 and loaded `tutor-query`. Existing source/runtime/final query validation preserves required rules and declines unavailable providers or incompatible source changes. Results, SQL projection and taxonomy counts share the fixed restriction; Pro adds its exact native predicate through the existing query hook. The Content tab offers conditional native-styled controls, unknown saved values, inactive-provider state and explicit clearing with focus restoration. No visitor control/transport, enrollment, price or source framework is added. [Current requirements/evidence](prd/0016-tutor-public-course-source.md).

## Native course visitor filter and starter — 2026-11-30

Pro's `tutor-difficulty` control grants only configured `gm_tutor_difficulty` state on the explicit ready native course source. Existing meta URL/REST/state/DOM contracts are reused; the native adapter consumes the virtual identity separately from raw-meta SQL. Strict single-level validation, generic-field conflict rejection, fixed-plus-visitor AND semantics and required-provider safety apply to results/projections/counts. Course cards and query behavior retain the public-only boundary. A source/capability/edition-gated starter preserves the configured native type and fixed rules. [PRD 0016](prd/0016-tutor-public-course-source.md) owns current evidence and limitations.

Reset/Clear All now share one delegated listener within each filter root. This fixes unbound later Reset controls and duplicate Clear All requests when both facets exist, preserving selectors and teardown. Offline and native-response keyboard/single-request/sibling regressions cover the fix.

## Tutor price companion vocabulary — 2026-11-30

Free includes `gridmaster-pro/tutor-price` in the shared card whitelist/catalog/outline and Tutor Addons mapping; the source capability `tutor-price` is separate from `tutor-fields` and required before insertion. Free-only retains the dynamic block without rendering it. Existing source/query/schema/REST contracts are unchanged. Pro owns the optional monetary adapter and its limits; [owning PRD](../../gridmaster-pro/docs/prd/0006-public-tutor-course-price.md).

The existing `tutor-price` companion capability now also covers bounded EDD linked-course pricing. Both Tutor and EDD Addons must be enabled; Free registration/storage/source/query/REST schemas are unchanged. Pro owns native price/default/visibility/read-only policies and test limits: [monetary contract](../../gridmaster-pro/docs/prd/0006-public-tutor-course-price.md).

## Public Tutor instructor companion — 2026-11-30

The existing Course Detail block adds `field: instructors` and `linkProfiles: boolean = false`. Pro advertises separate `tutor-instructors` readiness for source review; ordinary difficulty/duration continue to use `tutor-fields`. Free retains both known and unknown premium definitions and does not render the premium field. Tutor's Addons switch covers the provider, block/inserter, capability and render; disabled saved markup remains retained. The existing card-context preparation payload and source/query/REST schemas are unchanged. Public names include the course author plus approved additional relationships, honoring Tutor's instructor visibility; private profiles stay unlinked. No public user discovery endpoint, raw user records, avatar, email, enrollment or instructor filter is added. [Owning Pro contract](../../gridmaster-pro/docs/prd/0007-public-tutor-instructors.md).

## Tutor instructor rules and contextual options — 2026-11-30

Optional `query.tutor_instructor` is empty for neutral or a canonical positive integer/string identity; malformed saved values remain stored and unavailable. Required rules need the explicit native course source and Pro `tutor-instructor-query`. Configured `tutor-instructor` adds strict single-choice `meta.gm_tutor_instructor` through the existing state/URL transport and capability of the same facet name. Fixed and visitor restrictions intersect; Author remains its separate existing rule. Free validates source/provider/control readiness even for empty visitor state, preserving premium definitions when Pro is absent.

Successful rendered grids containing that facet may add `tutor_instructor_options = {options:[{id:string,label:string,count:int}], unavailable:boolean, message:string}` to the existing REST response. Choices contain only instructors associated with the public matching-course scope, exclude only this visitor choice, retain fixed/sibling restrictions and stop at 100 choices. Failures/overflow return an empty unavailable list with a localized message, preserving result cards and showing scoped keyboard-operable Retry. The core runtime updates only that placement, removes stale labels/counts, retains selected unavailable identities generically and restores focus after Retry. No new endpoint, public global user list, card attribute, source schema migration or frontend module. [Pro requirements](../../gridmaster-pro/docs/prd/0008-tutor-instructor-filtering.md).
