## Native job visitor controls — 2026-11-30

## Optional integration switches — 2026-11-30

Free owns **GridMaster → Addons**, the allowlisted `Integrations\Addons` API and schema-1 `gridmaster_addons` option (`addons` map of strict booleans, non-autoloaded). Existing option-absent sites retain nine frozen integration defaults; first activation without an activation marker initializes all optional integrations off. Future IDs default off. No read-time option migration, grid rewrite or dependency activation. Disabled sources expose `addon_disabled` and no capabilities; native/generic/legacy query and card boundaries decline those native content types, including custom Tutor courses. Both block registries, whitelists and Builder insertion observe the switch; missing saved blocks remain portable.

Pro optionally consumes this API, conditionally loads native providers and gates native block/render/asset/action registration; older Free retains existing behavior. Builder integration switches narrow `gridmaster_enabled_integrations`, which cannot re-enable a disabled addon. Public privacy/language guards and shared field infrastructure remain core. Settings apply fully on new requests; reload open editors and purge third-party page caches. Shared editor code/base utilities remain shared, with disabled block definitions unregistered. Details and exact limits: [PRD 0017](prd/0017-optional-integration-addons.md) / [ADR 0010](adr/0010-integration-startup-switches.md).

Two typed Pro controls reuse the existing public `meta` transport and frontend lifecycle through fixed virtual identities. `Job_Manager::validate_query` also validates native facet/provider readiness so Free-only and generic fallbacks cannot silently drop required controls. Fixed and visitor predicates remain separate AND groups, using the same source projection for results and aggregates. No non-WP_Query framework or persisted migration is added. [PRD 0014](prd/0014-public-open-job-source.md).

## GM-M09 public job source and query projection

`Source_Registry::query_config($full_config)` now projects the read-adapted query, facets and a validated server-only `_gm_source` identity. Reserved nested identities are discarded; invalid top-level identities fail closed. Live/preview results, term discovery and guarded Pro aggregates consume the same projection. Four built-in descriptors now exist (WordPress, Woo, EDD, WPJM); previous two-source descriptions below are historical.

`inc/Sources/Job_Manager.php` implements a small public-only policy through the existing WP_Query pipeline. Generic jobs retain availability defaults; all GridMaster job paths decline native browse/view or custom visibility policies they cannot safely query. Explicit `wp-job-manager/open-jobs` adds prepared correlated filled/expiry predicates, native day-boundary semantics and site timezone. SQL scopes include the date, so recount caches change across the boundary. No full-catalogue IDs, row-by-row availability query, custom provider framework or persistent schema was added. [Requirements/evidence](prd/0014-public-open-job-source.md).

## GM-M07/08 continuation — mappings, labels and EDD

`Language_Config` read-adapts explicit query identities/facet allowlists; `Language_Labels` registers selected authored text on the additive successful `gridmaster_saved_grid` notification and translates render copies. Vendor-derived installed locale scopes and per-placement messages retain nested restoration. [Current language contract](prd/0012-public-catalogue-language-context.md).

Free now declares dormant `edd/downloads`; Pro adds the native price card and its source capability. No custom result framework, file/purchase handler or EDD price index was introduced. [EDD slice](prd/0013-edd-source-and-price-card.md).

## Public catalogue language scope — GM-M07 first slice

`inc/Integrations/Language_Context.php` resolves only active vendor language codes and scopes nested rendering/query work. Modern wrappers carry escaped `data-language`; legacy public attributes carry signed `_gm_language`. WP_Query, bounded SQL compilation and term options retain the same context; Pro recounts opt in with a class guard. No source/config migration, locale/identity/currency switch, global Polylang mutation or new framework. [PRD 0012](prd/0012-public-catalogue-language-context.md) records limits and API evidence.

## Portable review — GM-M15 slice, 2026-11-29

`inc/Storage/Import_Review.php` performs bounded advisory dependency inspection; manager REST exposes issue indexes/messages only. `admin/assets/import-review.js` owns the existing import modal lifecycle, separate review/import actions, stale cancellation and focus restoration. It is enqueued only by the All Grids view. Existing programmatic import/export remain unchanged. [PRD 0011](prd/0011-portable-definition-review.md).

## Read-only diagnostics — GM-M15 slice, 2026-11-29

`inc/Diagnostics/Site_Health.php` adds a manager-only native Site Health Info section through `debug_information`. Its fourteen allowlisted fields contain known versions and capability/API readiness. It does not read saved definitions, enumerate sources/plugins or perform HTTP/writes. Native Site Health handles markup/copy; full report redaction outside this section is not promised. [PRD 0010](prd/0010-read-only-site-health-diagnostics.md).

## GM-M04–06 execution update — 2026-11-29

Typed field publication, existing card consumers, conditional rules, Pro typed filters/sorting and shared recount mapping are implemented with local native/editor/SQL tests. ACF uses API fixtures; exact real ACF versions remain uncertified. [PRD 0007](prd/0007-published-typed-fields.md) owns current contracts and supersedes the earlier partial-backend description below.

GM-M05 native CPT commerce is locally implemented: shared catalogue visibility and real card/action data, opt-in coherent variation matching, source-scoped counts/bounds/sorting, and explicit stored-price policy. Native Woo 11.3.1 fixtures pass; wider versions, paid extensions and large variable catalogues remain uncertified. Preview purchase clicks/forms are blocked. [PRD 0008](prd/0008-woocommerce-catalogue-parity.md), [execution log](product-roadmap/15-implementation-log.md).

## Historical first GM-M04 backend slice (superseded by the execution update)

`inc/Fields/Published_Fields.php` validates explicit per-grid native declarations and resolves already queried public post batches into normalized state/value/text. It does not query a catalog, expose a discovery endpoint, change legacy cards or execute typed facets. Native backend tests pass; publication UI, server-only card context, output escaping consumers, ACF and Pro query/condition/count integration remain pending. [PRD 0007](prd/0007-published-typed-fields.md) / [ADR 0009](adr/0009-published-field-boundary.md).

GM-M06 shared lifecycle and native block previews are locally implemented. Root-scoped init/destroy and additive mount/destroy events isolate placements. Preview requests abort, generated identities include the native block placement, and each embed returns its own dependency-ordered URL manifest. Iframes without an already loaded runtime remain styled/static. Actual vendor/theme certification remains separate. [PRD 0009](prd/0009-host-lifecycle-and-compatibility.md).

## Source manifests — implemented GM-M03, 2026-11-29

`inc/Sources/Source_Registry.php` is a small request-local descriptor registry, separate from presentation `Integrations_Manager`. It retains the current WP_Query/renderer/facet pipeline. Free registers WordPress and dormant Woo descriptors; loaded extensions enhance capabilities on those same identities. Manager metadata and `admin/views/builder.php` provide the same safe projection. The Builder uses it for source review and filter/sort/known-card choices. Explicit identities are checked by `Runtime_Policy`; absent identities retain old queries without migration. No custom result-provider or typed field framework has been introduced. See [public contract](integrations.md) and [PRD 0006](prd/0006-content-source-manifests.md).

# Free architecture

## GM-M01/02 implementation — 2026-11-29

`inc/Engine/Runtime_Policy.php` validates public saved-control state, source/required-query availability and page-context integrity. Initial HTML, builder preview and public REST share it; stored JSON is retained. `inc/REST/Layouts_Controller.php` closes alternate core REST document routes with management permissions. Core/query invariants remain in Query_Builder; raw card fields/actions use the public visibility boundary.

`Query_Builder::matching_ids_sql()` compiles a filtered single-ID projection without fetching its posts. `inc/Facets/Term_Options.php` provides bounded source counts/options, distinct ancestor aggregation and generation-aware request memoization. Pro uses that helper for contextual recounts and the projection for advanced field bounds/options. A new universal source framework was deliberately not introduced. See [current contracts](integrations.md) and [execution/limits](product-roadmap/15-implementation-log.md). Older source descriptions below are historical.


Source inspection baseline: 2026-11-04, branch `dev`, commit `2172483`, plugin version `3.4.17`. This describes checked-in behavior, not a runtime certification. Recheck source after changes. Existing [README](../README.md) and [WordPress readme](../readme.txt) remain product/release documentation.

## Bootstrap and request paths

[ajax-filter-posts.php](../ajax-filter-posts.php) guards `ABSPATH`, creates the singleton `GridMasterPlugin` through `grid_master_plugin()`, and defines `GRIDMASTER_VERSION`, `FILE`, `PATH`, `URL`, `ASSETS`, and `PRO_LINK` constants with the `GRIDMASTER_` prefix. It registers activation timestamp storage (`gridmaster_activation_time`), plugin action links, and frontend assets on `wp_enqueue_scripts` at priority 999.

On `plugins_loaded` (default priority 10), `init_plugin()` loads [inc/functions.php](../inc/functions.php) and initializes `GridMaster\Shortcode`. Under `is_admin()`, construction also initializes [GridMaster\Admin](../admin/Admin.php) and [GridMaster\Ajax](../admin/Ajax.php); this includes WordPress admin-AJAX requests. Appsero Insights initializes separately at file load; see [integrations](integrations.md).

## Shortcodes, queries, and templates

[inc/Shortcode.php](../inc/Shortcode.php) registers `[gridmaster]`, `[am_post_grid]`, and `[asr_ajax]` to `render_shortcode()`. An `id` can resolve a saved grid through `gm_get_grid()`; explicit attributes override stored ones and saved IDs produce `gm-{id}` DOM IDs. Otherwise a random `gm-…` ID is generated. `shortcode_atts(..., 'gridmaster')` allows extensions on all three aliases.

The renderer normalizes attributes, enqueues a grid-specific stylesheet, emits filters and a wrapper with JSON public attributes, then server-renders the first result through `get_args_from_atts()` → `render_grid()`. `render_grid()` builds `WP_Query` with `post_status => publish`, pagination, order, post type, and taxonomy constraints, renders each result, creates navigation, and calls `wp_reset_postdata()`. `meta_query` is an accepted/default attribute but is not forwarded to the query by this implementation.

`get_args_from_atts()` maps nonempty legacy `cat`, otherwise `terms`, into a category taxonomy map and marks `has_terms`. `filter_render_grid_args()` converts browser `tax_input` to query clauses, takes the first selected term, and handles `-1` as All (with selected-term restrictions if supplied). Its retention of raw `tax_input` when Pro's entry function exists is an extension seam. The initial-load and AJAX normalization paths differ; test both.

`render_filter()` uses `get_terms()` arguments from taxonomy, selected `terms`/legacy `cat`, and `hide_empty`. Free blocks selected-term custom-taxonomy filters when Pro is absent; unrestricted custom-taxonomy filters still have a rendering path. [Builder](../admin/views/build-grid.php) offers grid styles `default`, `style-2`, `style-3` and filter styles `default`, `style-2`, `style-3`, `style-4`. Templates live in [grid](../templates/grid) and [filter](../templates/filter) directories; several styles include inline CSS.

`get_template_part()` sanitizes the slug. `locate_template()` checks the active stylesheet directory's `gridmaster/templates/` **only if `GRIDMASTER_PRO_PATH` exists**, then Pro templates when that constant exists, then Free templates, followed by `gm_locate_template`. There is no separate parent-theme lookup in this method. The pagination file exists at [templates/pagination/default.php](../templates/pagination/default.php), but `render_grid()` emits navigation inline instead of loading it.

[inc/functions.php](../inc/functions.php) supplies title, excerpt/content, thumbnail, terms, author/date, comment, read-more, settings, style registry, grid lookup, and breakpoint helpers. Several render-time anonymous filters capture grid arguments and remain registered for the request. Multiple grids, nested rendering, and repeated saved IDs need regression checks.

## AJAX and browser behavior

`am_post_grid_load_posts_ajax_functions()` serves both `wp_ajax_asr_filter_posts` and `wp_ajax_nopriv_asr_filter_posts`. It verifies `nonce` against `asr_ajax_nonce` unless `gridmaster_settings['disable-nonce-check'] === 'yes'`. It merges `argsArray`, legacy `term_ID`, parsed serialized `taxInput`, and `paged`; sets `ajax = true`; and returns rendered **HTML**, not JSON. The exact data and hook contract is in [integrations](integrations.md).

[assets/frontend.js](../assets/frontend.js) uses delegated jQuery events for taxonomy inputs, numbered/previous/next links, and load-more. Filter changes replace results; load-more appends `.am_post_grid` contents and replaces navigation. Infinite scroll clicks the load-more button when visible within a 1000px margin, using a closure-wide loading flag. Animation, filter-heading toggling, and slider event handoffs also live here. Requests are not cancelled or sequenced; error handling alerts and clears UI loading state, but the load-more flag is reset in success only.

## Administration and storage

[admin/Admin.php](../admin/Admin.php) registers the `gridmaster` menu with `manage_options`, assets, footer text, and the admin page. [admin/views/admin.php](../admin/views/admin.php) routes known `path` values to views; My Grids navigation and the builder save button are commented out, while routes/handlers remain. The builder uses [admin/admin-functions.php](../admin/admin-functions.php) form helpers and [admin/assets/admin.js](../admin/assets/admin.js) to generate shortcode strings, JSON responsive attributes and slider options, and a nonce-bearing preview iframe. Premium controls are partly defined in this Free-owned UI.

Frontend preview registers only for a non-admin request with `manage_options`. `Shortcode::init_hook()` checks `gm_shortcode_preview_nonce`, sanitizes the shortcode text, renders a standalone page with `wp_head()`/`wp_footer()`, and exits.

[admin/Ajax.php](../admin/Ajax.php) registers authenticated `gridmaster_ajax`. `register_ajax()` validates `gm_nonce` against `gm-ajax-nonce`, converts `gm-action` hyphens to underscores, and dynamically calls a method. Private handlers `save_settings`, `save_grid`, and `list_grids` persist options/grid data or return JSON. The dispatcher has no explicit capability check or active method allowlist. Settings and grid attributes are not comprehensively validated field by field.

[admin/Grids.php](../admin/Grids.php) owns `GridMaster\Grids`: defaults (including premium field values), serialized attributes, insert/update, a latest-100 list, ID lookup, and deletion. The table is `{$wpdb->prefix}gridmaster_grids` with `id`, `title`, `attributes`, and `dated`. ID lookup uses `$wpdb->prepare`; writes use `$wpdb` helpers. Deletion exists as a class method, not a registered delete AJAX handler.

[admin/DB_Migration.php](../admin/DB_Migration.php) runs `dbDelta` when `gridmaster_db_version` is older than its internal schema version. It is included by [My Grids view](../admin/views/my-grids.php), not by the activation callback or general bootstrap. A fresh activation alone does not establish from source that the table was created. Options include `gridmaster_settings` (`debug-mode`, `disable-nonce-check`, `disable-icon-color-options`), `gridmaster_db_version`, and `gridmaster_activation_time`. Pro's use of settings must be verified in Pro; a Free UI control alone does not prove it is honored.

## Assets, build, and security boundaries

Runtime loads `assets/frontend.min.js`, `assets/css/frontend.min.css`, `admin/assets/admin.min.js`, `admin/assets/admin.css`, and the Free-only admin premium-block stylesheet. Readable source counterparts are tracked, along with style-specific CSS. No reproducible minification/build command is checked in. [Development](development.md) describes tools and deployment triggers.

There are local sanitization/escaping/nonce checks, but this is not a security audit. Public AJAX accepts client attributes and taxonomy input; title tags are interpolated by `gridmaster_get_post_title()`, and filtered/template HTML is trusted at several output points. Privilege, type, output-context, and expensive-query checks belong in any affected implementation review. [Testing](testing.md) distinguishes current behavior from desired security expectations.

## Proposed GridMaster 2.0 design

The [initial redesign package](gridmaster-2.0/README.md) records new proposals dated 2026-11-04. It does not replace the observed runtime contracts above or certify a new version pair; no redesign feature is implemented by those documents.

## Native language semantics and failures — 2026-11-30

`Language_Context::html_attributes` derives modern placement `lang`/optional `dir` inside the existing server language scope. Native Polylang list metadata and the guarded WPML direction hook avoid relying exclusively on installed locale packs. Only exact direction values and bounded valid language tags reach escaped wrapper attributes. No schema, source/provider, identity transport or global Polylang switch was added. Discovery/mapping/term API failures preserve the existing redacted fail-closed states; arbitrary callbacks retain their normal exception behavior. Search controls use logical inline geometry. [Native evidence and boundaries](prd/0012-public-catalogue-language-context.md).

## Tutor learning-content prerequisite — 2026-11-30

`Runtime_Policy::is_public_type` extends the existing public boundary: core viewability alone cannot authorize native lesson/quiz/assignment content. Native Tutor read-capability identities and loaded internal types are unavailable; filtered lesson identities use the guarded native configuration getter. `has_public_types` retains explicit/mixed source semantics. Modern validation/final queries/SQL scopes, public-post/card helpers, early legacy controls/requests, both Builder metadata producers and advisory import review share this policy. Query denial reuses the existing unavailable-source marker, so aggregate failures are unavailable rather than false zero counts. Stored selections remain unchanged. Existing query/renderer/provider architecture is reused; no course source, field framework or schema was added. [PRD 0015](prd/0015-tutor-learning-content-boundary.md).

## Unconfirmed vendor language transitions — 2026-11-30

The existing language request scope verifies WPML entry and restoration through its current-language API. Vendor exceptions or entry mismatches skip catalogue callbacks; unconfirmed restoration discards their output and makes later language work unavailable only for this request. Finally still restores GridMaster context/WordPress locale. No public reset, persistence or new framework. Pro's existing guarded error path reports unavailable counts without SQL. [Boundary and API-model evidence](prd/0012-public-catalogue-language-context.md).

## Tutor public course source — 2026-11-30

`Tutor_Catalogue` adds dormant schema-1 `tutor-lms/courses` through the existing registry and bounded WP_Query pipeline. Native configured course identities are discovered after plugin initialization. Free supplies taxonomy/search/pagination and public overview safety. Both explicit and generic course paths decline unadapted callbacks on the four native catalogue-query hooks; protected learning remains unavailable. Final direct source projections also enforce schema/type/policy, with unavailable aggregate semantics. No vendor AJAX/global-query execution, source migration, student state or payment handler is added. Existing Builder source review and a styled scope notice explain the native detail handoff. [PRD 0016](prd/0016-tutor-public-course-source.md) owns guarded versions, acceptance and limitations.

## Public course card continuation — 2026-11-30

Pro adds native Tutor course difficulty/duration through the existing card editor, source-aware inserter and outline; Free retains premium definitions while remaining fully usable alone. Public course safety applies equally to generic/native sources and every card response. Unknown saved fields stay visible as unavailable until an explicit choice; missing native values hide and API failures have a localized status. No learning, student, enrollment or pricing data is published. [Public source contract](prd/0016-tutor-public-course-source.md) and the central execution log record native/backend versus unsaved-editor/recorded-response browser evidence separately. No complete Tutor integration or broad vendor/theme/browser certification is claimed.

## Fixed course difficulty — 2026-11-30

Saved `query.tutor_difficulty` uses native built-in identities; omitted/empty/`all_levels` means any difficulty. Non-neutral rules require explicit `tutor-lms/courses` schema 1 and loaded `tutor-query`. Existing source/runtime/final query validation preserves required rules and declines unavailable providers or incompatible source changes. Results, SQL projection and taxonomy counts share the fixed restriction; Pro adds its exact native predicate through the existing query hook. The Content tab offers conditional native-styled controls, unknown saved values, inactive-provider state and explicit clearing with focus restoration. No visitor control/transport, enrollment, price or source framework is added. [Current requirements/evidence](prd/0016-tutor-public-course-source.md).

## Native course visitor filter and starter — 2026-11-30

Pro's `tutor-difficulty` control grants only configured `gm_tutor_difficulty` state on the explicit ready native course source. Existing meta URL/REST/state/DOM contracts are reused; the native adapter consumes the virtual identity separately from raw-meta SQL. Strict single-level validation, generic-field conflict rejection, fixed-plus-visitor AND semantics and required-provider safety apply to results/projections/counts. Course cards and query behavior retain the public-only boundary. A source/capability/edition-gated starter preserves the configured native type and fixed rules. [PRD 0016](prd/0016-tutor-public-course-source.md) owns current evidence and limitations.

Reset/Clear All now share one delegated listener within each filter root. This fixes unbound later Reset controls and duplicate Clear All requests when both facets exist, preserving selectors and teardown. Offline and native-response keyboard/single-request/sibling regressions cover the fix.

## Public instructor card preparation — 2026-11-30

The optional Pro instructor adapter reuses `gridmaster_card_contexts` for bounded preparation only and leaves its payload unchanged. Existing Course Detail gains an instructor field and opt-in public profile links. Free adds only companion capability-aware review/catalog wording; no result-provider framework, user endpoint or query/storage schema. See [Pro contract](../../gridmaster-pro/docs/prd/0007-public-tutor-instructors.md) for public visibility, bounds and native profile policy. Tutor Addons dormancy and unconditional public course/learning safety remain authoritative.

## Native instructor query/filter continuation — 2026-11-30

The Free course policy validates optional fixed instructor identity and required provider capabilities through the same source/runtime/final query boundaries. Pro adds scoped WP_Query predicates and a configured virtual meta select; result SQL, taxonomy counts and instructor aggregate options use the existing compiled public scope. Additive `tutor_instructor_options` updates the existing core filter lifecycle without a new frontend module or user-discovery endpoint. Shared caches are invalidated on native relationship/status/user changes, while instructor options have no persistent cache. See [public contracts](integrations.md) / [owning Pro requirements](../../gridmaster-pro/docs/prd/0008-tutor-instructor-filtering.md).
