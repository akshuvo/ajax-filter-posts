## Job visitor filters and EDD privacy — 2026-11-30

## Optional integration switches — 2026-11-30

Free owns **GridMaster → Addons**, the allowlisted `Integrations\Addons` API and schema-1 `gridmaster_addons` option (`addons` map of strict booleans, non-autoloaded). Existing option-absent sites retain nine frozen integration defaults; first activation without an activation marker initializes all optional integrations off. Future IDs default off. No read-time option migration, grid rewrite or dependency activation. Disabled sources expose `addon_disabled` and no capabilities; native/generic/legacy query and card boundaries decline those native content types, including custom Tutor courses. Both block registries, whitelists and Builder insertion observe the switch; missing saved blocks remain portable.

Pro optionally consumes this API, conditionally loads native providers and gates native block/render/asset/action registration; older Free retains existing behavior. Builder integration switches narrow `gridmaster_enabled_integrations`, which cannot re-enable a disabled addon. Public privacy/language guards and shared field infrastructure remain core. Settings apply fully on new requests; reload open editors and purge third-party page caches. Shared editor code/base utilities remain shared, with disabled block definitions unregistered. Details and exact limits: [PRD 0017](prd/0017-optional-integration-addons.md) / [ADR 0010](adr/0010-integration-startup-switches.md).

Pro adds source-scoped `job-remote` / `job-location` controls to the existing filter picker. Fixed author rules and visitor choices combine with AND. Saved controls alone grant virtual `meta` transport keys `gm_wpjm_remote` / `gm_wpjm_location`; these are never raw metadata names. Existing placement URLs, chips, reset, keyboard controls and request cancellation are reused. Unavailable providers/sources retain definitions and fail closed. No new card registration, database schema, option enumeration or geocoding is introduced. [Requirements](prd/0014-public-open-job-source.md).

Public EDD file metadata remains denied case-insensitively across raw card/condition, Pro options/bounds/runtime meta, and video/poster readers, including the older-Free fallback. EDD download delivery attachments are not auto-discovered as post-format promotional videos; use an explicitly public preview field or static URL. Protected selections cannot fall through to a video fallback. Existing generic public fields and unrelated post-format videos retain their behavior. [EDD contract](prd/0013-edd-source-and-price-card.md).

## Native EDD price reads — 2026-11-29

Pro preserves native price formatting while preventing EDD's known `_edd_default_price_id` repair during public/preview reads. The temporary filter is limited to the rendered download/key and removed in `finally`. The saved `variableFormat: native` value remains; its clearer label is “Store price display.” Current official EDD 3.7.3 backend and coexistence fixtures are separate from API models and wider certification. Free's source/schema/entitlements and stored premium fields remain unchanged. [Evidence](prd/0013-edd-source-and-price-card.md).

## GM-M09 public job compatibility

Free owns the fourth dormant descriptor `wp-job-manager/open-jobs`, source projection and public job privacy policy. Pro consumes the projection with `method_exists` guards, enhances existing generic capabilities and owns the native `job-detail` card and fixed remote/location query provider; older Free omits that new card safely. Generic unrestricted job grids keep existing filled/date behavior. Saved nondefault `job_remote`/`job_location` rules require the explicit native source and loaded `job-query` capability. Free retains those rules and returns unavailable without their provider. Grids subject to native capability or custom query/access policies intentionally fail closed, including administrators, until an access-aware adapter can prove the result/count scope. No original definitions, private application metadata or Free features are moved/deleted.

Current pair uses real WP/SQL fixtures with explicit WPJM API models; official WPJM 2.4.12 additionally passes isolated backend fixtures. Native browser/activation, query bridges, paid restrictions and broad versions remain uncertified. No owner configuration was changed. [PRD 0014](prd/0014-public-open-job-source.md) / [execution log](product-roadmap/15-implementation-log.md).

## GM-M07 mappings/labels and GM-M08 EDD slice

Free owns read-time identity/allowlist mapping, successful-save label notification, native locale scope, per-placement messages and EDD source identity. Pro recounts consume mapped config only when the helper exists. Pro supplies the new native EDD price block; older Free helpers are guarded, and Free preserves its serialized markup without registering a premium renderer. Six card registration touchpoints are verified; optional toolbar quick-add is not used for this secondary price field. Existing generic downloads and Free Woo fields retain their ownership. Known protected EDD file metadata is intentionally denied across editions. Real vendor/upgrade/version support remains uncertified; see [language](prd/0012-public-catalogue-language-context.md) and [EDD](prd/0013-edd-source-and-price-card.md) requirements.

## GM-M07 language persistence

Free owns configured-language validation, modern REST/DOM and signed legacy transport plus scoped post/term/SQL execution. Paired Pro contextual recounts normalize the same context before caching; older Free is guarded by class detection. SKU/text candidate language behavior is documented in Pro. Free-only and both load orders pass real-core fixtures with explicit API doubles, not installed WPML/Polylang packages. No stored config or existing Free entitlement changes. Real vendor versions, mappings/labels, TranslatePress/currency and full legacy HTTP certification remain open; [PRD 0012](prd/0012-public-catalogue-language-context.md).

## Legacy native embeds — GM-M06 follow-up

The v2 legacy fallback now retains the shortcode's returned HTML as well as echoed notices. Optional host placement identity is forwarded through an additive fourth callback argument; ordinary WordPress shortcode content/tag positions and IDs remain. Failed legacy renders release buffers/recursion state. Free/paired/reverse/native-Woo fixtures retain public visibility; legacy JS/Slick teardown remains uncertified.

## Portable definitions — GM-M15 slice

Read-only compatibility review reports unavailable Pro query/facet/card capabilities before UI import. It preserves the original payload and the existing programmatic import/export contract; unknown premium data is retained even with Pro absent. Review is advisory, not a migration or dependency installer. Separate import remains an explicit manager action. Free/paired/reverse/native-Woo real-core fixtures and an intercepted-write browser fixture pass.

## Diagnostics — GM-M15 slice, 2026-11-29

Free owns a manager-only Site Health section. Pro readiness follows the loaded query provider and its existing source capability projection; no Pro license/customer/configuration API is read. Free-only and paired/reverse-order modes pass role/redaction/no-write checks. No frontend payload, saved schema or companion version requirement changes.

## GM-M04–06 execution update — 2026-11-29

Typed field publication, existing card consumers, conditional rules, Pro typed filters/sorting and shared recount mapping are implemented with local native/editor/SQL tests. ACF uses API fixtures; exact real ACF versions remain uncertified. [PRD 0007](prd/0007-published-typed-fields.md) owns current contracts and supersedes the earlier partial-backend description below.

GM-M05 native CPT commerce is locally implemented: shared catalogue visibility and real card/action data, opt-in coherent variation matching, source-scoped counts/bounds/sorting, and explicit stored-price policy. Native Woo 11.3.1 fixtures pass; wider versions, paid extensions and large variable catalogues remain uncertified. Preview purchase clicks/forms are blocked. [PRD 0008](prd/0008-woocommerce-catalogue-parity.md), [execution log](product-roadmap/15-implementation-log.md).

## Historical first GM-M04 backend slice (superseded)

Free now loads an internal bounded native publication/normalization helper. No existing Free/Pro block attributes, raw-key formatting or facet schema were changed in this slice. Pro typed facets/query/condition/count consumers and ACF remain pending; do not infer new end-user capability from the helper being present. The next slice must pass the owner-grid context and update all affected registration/schema touchpoints. [Current checkpoint](prd/0007-published-typed-fields.md).

## Source descriptors — GM-M03, 2026-11-29

Free owns the registry, the two core identities, source validation, inline/REST metadata and existing Builder controls. Pro enhances these identities only after its modules load. Legacy configs keep omitted identities, unknown premium settings remain intact and a missing required source/capability yields unavailable state instead of broad results. Source review offers original draft download; cross-source blueprints require choosing their source first. Both frontend bootstrap orders pass disposable real-WP tests, including idempotent Pro initialization and the missing-Free guard; admin/license/live activation order remains unverified. Do not certify an old Free/new Pro version pair or Woo version range from the current local pair. [Execution evidence](product-roadmap/15-implementation-log.md).

# Free/Pro compatibility and ownership

## GM-M01/02 paired contract — 2026-11-29

Working-tree baseline Free 3.4.26 / Pro 1.2.5, commits `f7c0421` / `bd8c23f`; no version bump/release. Free-only and paired real-WordPress fixtures passed, as did Pro's missing-Free guard. The live browser remains paired Storefront only. Reverse bootstrap/activation orders, all theme/builders and supported-version ranges are not newly certified.

Free owns public state/context/layout permissions, scoped initial term options, SQL projection and unique placement targets. Pro declares loaded query capability and owns premium recount/cache/action/field consumers. Coordinated updates are required: new Free fails closed for saved advanced constraints with an older undeclared provider; new Pro omits counts/options safely if required Free helpers are unavailable. Do not drop stored premium JSON. Optional presentation remains omittable when Pro is inactive.

Behavior changes are deliberate: reject unconfigured runtime state; exclude password/internal fields even for editors; require signed context/legacy attributes; refuse unsupported legacy fixed meta queries; keep swatches on the configured taxonomy; scope initial counts, field options and bounds to saved constraints; use unique placement IDs. Cached pages need regeneration and a lifetime shorter than 48 hours. Generic internal meta fields should use an appropriate native public field rather than an editing-capability bypass. Native Woo getters remain available.

No SQL scope can enforce access applied only after SQL. Access adapters must decline aggregation via `gridmaster_sql_scope_supported` when required; no blanket membership/multilingual/currency certification follows. See the [execution evidence and remaining gates](product-roadmap/15-implementation-log.md) and [public hooks](integrations.md).


## M1 instance URLs, history and drawers (2026-11-28)

Free now emits a deterministic `data-url-namespace` per live instance (`g12_1`, `g12_2`) and writes only `gm_<namespace>_*` keys. Repeated meta arrays retain their bracket encoding within that namespace. Any own namespace overrides legacy state; otherwise both PHP and JavaScript still accept unnamespaced `gm_*` links, ignoring other namespaces. A `state=1` marker keeps cleared instances empty while preserving legacy keys used by other grids. Old Free runtimes cannot interpret new namespaced links.

User filter/numbered-page/Load More actions push changed URLs. A single shared Back/Forward listener restores controls, chips, badges and results without pushing, cancels pending debounces and skips unchanged/disconnected/preview grids. Taxonomy radio names and drawer ARIA targets are isolated for repeated IDs. Drawer Tab focus remains inside while open, every dismissal restores its trigger, and localized frontend config supplies result announcements.

Inspected Free `dev` and Pro `main` with existing M4 working-tree changes. Payloads, storage, facet interfaces, selectors and render-event signatures remain unchanged; Pro requires no source update or release sequencing. The new optional second PHP URL-extraction argument preserves existing calls. All 12 M1 frontend cases, eight M4 frontend cases, 24 companion M4 PHP cases and four blueprint registry checks pass offline. Live Free-only/paired pages and assistive-technology checks remain unverified. See the [URL design](adr/0006-instance-url-state.md) and [M1 acceptance evidence](prd/0004-independent-grid-navigation.md).

## M4 configurable custom-field facets (2026-11-28)

The Builder stores `control_type` (`text`, `select`, `checkbox`, `radio`), `compare`, `option_source` and multiline `manual_options` on `meta-filter` facets. The existing repository JSON persistence retains these fields and unknown extension data without a migration. Free alone retains premium configuration for later activation.

The runtime `meta` map accepts sanitized scalars and flat arrays, retaining single-element arrays and the value `"0"`; nested/non-scalar members and empty array values are discarded. The frontend uses one removable chip per checkbox value, native control labels, immediate choice changes and debounced text. Multi-value URLs use repeated `gm_meta_<key>[]` parameters, preserving commas within values; legacy scalar URLs continue to work. PHP URL extraction and browser hydration agree on the array shape.

`Filter_Registry::render_facets()` accepts an optional sixth full-grid config argument and supplies it as render-only `$facet['grid_config']`, preserving the four-argument handler interface and existing positional arguments. Live/preview query context includes configured facets; this context is not saved. Companion support is required for the new Pro controls and comparison behavior; see the [Pro M4 requirements](https://github.com/akshuvo/gridmaster-pro/blob/dev/docs/prd/0002-configurable-meta-facets.md).


## SKU search toggle — Q3 (2026-11-28)

The shared `query.search_by_sku` setting defaults to boolean `false`, matching the Builder's existing unchecked toggle. `Grid_Repository::save()` normalizes the setting to a boolean when a query object is supplied and fills an omitted flag with `false`. Unknown extension fields are retained. The Builder already saves toggle changes as JSON booleans; no UI change is required.

The companion query fix makes SKU matching opt-in, including for product grids. Product grids with an omitted flag now follow the visible unchecked state; enable the toggle to retain SKU matching. No data migration or hook/signature change is required. The Pro guard fix is required for the toggle to affect product queries; the Free schema change alone cannot correct an older Pro consumer. Free alone continues to store the flag for use when Pro is active. See [Pro regression evidence](https://github.com/akshuvo/gridmaster-pro/blob/main/docs/testing.md#q3-sku-search-toggle-regression-2026-11-28) for offline coverage and runtime limits.

## Starter blueprints — Q1

Starter blueprint definitions are owned by Free's `admin/assets/builder.js`, including the WooCommerce preset. The three Free presets use only Free registrations; the SaaS preset omits the unavailable sort facet. The WooCommerce preset uses existing companion registrations and remains Pro-only. Registration APIs and stored-grid schemas are unchanged; no Pro source edit, migration or coordinated release order is required. Applying a repaired preset writes the corrected settings through the existing builder flow; this fix does not rewrite previously saved grids. See the [offline registry verification and limits](testing.md#starter-blueprint-registry-verification--q1).

## Builder follow-up assessment — 2026-11-05

The drag smoothness follow-up on Free `1324fd1` changes only standalone editor feedback, guide animation and temporary page scroll locking. It retains Gutenberg's native drop destinations and canvas scrolling, with no stored block, hook or frontend changes; no Pro source update is required. Paired Chrome checks and their Free-only/browser limits are recorded in [testing](testing.md#builder-follow-up-verification--2026-11-05).

Inspected Free `05e43f9` and Pro `4820a0a` on `feature/gutenberg-grid-builder-v2`. The follow-up changes Free-owned editor state/layout, searchable public taxonomy metadata, authenticated draft preview documents and v2 request failure handling. Existing grid/query/facet/block shapes and extension hooks are preserved; no companion source change is required. Free-only and paired process tests passed, including 23 draft-preview assertions in each configuration; paired browser checks covered editing and base taxonomy filtering. This does not certify all premium providers or activation/deactivation states. See [testing evidence and limits](testing.md#builder-follow-up-verification--2026-11-05).

Free and Pro are separate Git/release units. This document is the public-side contract; premium implementation belongs in [Pro's own documentation](https://github.com/akshuvo/gridmaster-pro/blob/main/docs/free-pro-compatibility.md) (access may be restricted). Keep this file useful without that access. Do not copy Pro source, license internals, or private requirements here.

## Responsibility and change routing

| Work | Owning repository | Companion assessment |
| --- | --- | --- |
| Bootstrap, base rendering/query, public AJAX, legacy aliases | Free (`ajax-filter-posts`) | Check Pro's attribute/query filters and dependent frontend script |
| Builder and shared field serialization, saved grids/settings/schema | Free | Include Pro field round trips and existing stored premium attributes |
| Base grid/filter templates, shared helpers, DOM, breakpoints | Free | Check premium templates, CSS, responsive settings and slider events |
| Premium rendering policies, premium layouts, slider behavior | Pro (`gridmaster-pro`) | Check base templates/AJAX and Free-owned builder controls |
| Premium term metadata or licensing/updater integration | Pro | Check shared settings hook/UI as relevant; keep details in Pro |
| A new shared hook, payload field, or storage transition | Usually Free producer plus Pro consumer | May require changes and linked records in both repositories |

Free owns three grid layouts, four filter templates, custom post type queries, basic taxonomy controls, pagination/load-more/infinite scroll, and the builder. Pro extends attributes, templates, query rules, responsive controls and sliders through the surfaces in [integrations](integrations.md). Free advertises premium options without containing their implementation.

## Initialization and compatibility limits

Free and Pro define constants during their own bootstrap and register `plugins_loaded` callbacks at default priority 10. Free detection of Pro uses a version constant, template lookup uses its path constant, and taxonomy handoff uses its entry function. Pro's current source supplies an admin missing-Free notice; no enforced Free minimum-version check or dependency stop was found. Do not describe Pro-only operation as supported or assume a licensing state is a dependency check.

Observed source pair: Free `3.4.17` / Pro `1.2.3` on 2026-11-04. Pro's existing README mentions compatibility with Free `3.4.13`; neither that note nor inspection proves a supported version range. This pair has **not been runtime-tested in this setup**. Record exact versions/commits and results for each future compatibility run.

Preserve existing shortcode aliases and attribute meaning, serialized grid attributes, option keys/defaults, hook names/signatures/priorities, template precedence, helper contracts, and the HTML/AJAX/browser protocol. Avoid silently dropping unfamiliar premium attributes from saved grids. For intentional incompatible changes, document migration/fallback behavior and coordinate releases in both repositories before claiming support.

## Cross-repository impact assessment

For any shared change, add this compact assessment to the implementation plan/PR description (even if only one repository needs edits):

- Repositories/components and source versions inspected; unavailable source explicitly marked.
- Producer/consumer contract affected: hooks, attributes, data/storage, templates, assets, initialization.
- Existing installations and old/new pair behavior; migration or fallback if necessary.
- Required companion change/linked PRD or ADR, or evidence that none is needed.
- Free-only and paired test cases, actual results, gaps, release sequencing and rollback considerations.

Free changes most likely to break Pro include removing `tax_input` before its priority-15 handler, changing hook arguments/order, dropping premium attribute payloads, changing `gm_get_breakpoints()`, renaming DOM selectors/script handles, and changing template precedence. Pro changes can alter Free layouts through shared filters or leave request-wide title/thumbnail state; check multiple mixed grids and Pro deactivation.

## Paired verification

Follow [testing](testing.md): Free alone, both active, both activation orders, Free absent/deactivated with Pro present, and return to Free-only operation. Exercise initial render and AJAX, legacy inline shortcodes and saved IDs, custom taxonomies, selected/All terms, mixed grids, all pagination modes, premium templates and responsive/slider settings. Missing dependency and old/new pairs require explicit observations rather than a presumed pass.

## Documentation maintenance

Each repository has its own `AGENTS.md`, implementation docs, skills, ADR/PRD indexes and ideas. Maintain Free's public API here and reference it from Pro. Keep only the relevant compatibility summary in both; do not duplicate architecture documents. Cross-repository links use repository URLs so independent checkouts work; if a branch moves, update links with the corresponding change. Discovery branch names describe the baseline, not a mandate for future branches.

## Proposed GridMaster 2.0 design

The [initial redesign package](gridmaster-2.0/README.md) records new proposals dated 2026-11-04. It does not replace the observed runtime contracts above or certify a new version pair; no redesign feature is implemented by those documents.

## Native Polylang continuation — 2026-11-30

Free owns semantic placement language/direction, fail-closed vendor discovery/mapping/term handling and logical search geometry. Pro's existing guarded recount path requires no new hook, runtime key, configuration migration or application change for this slice. Checksum-pinned Polylang 3.9.2 passes native frontend/REST backend tests in Free/paired/reverse and native Woo coexistence modes; browser replay verifies two independent LTR/RTL placements. This does not certify paid multilingual commerce, native WPML, normal vendor activation or language routing modes. [Current evidence](prd/0012-public-catalogue-language-context.md).

## Tutor learning-content prerequisite — 2026-11-30

Free owns public type/list validation, final query/aggregate denial, early legacy protection, Builder metadata/unavailable-selection UX and import advisory. Pro public catalogue services now consume the shared post policy; its guarded older-Free bridge also rejects native learning types when only the older public-post method exists. Current Free + Pro is required for the complete query/Builder policy; standalone bridge tests are not broad historical certification. No saved schema/migration, license call or new card definition. Official Tutor 4.1.3 default/filtered registration fixtures pass across Free/paired/reverse and native Woo coexistence. Generic course overviews and unrelated CPTs retain their behavior. [PRD 0015](prd/0015-tutor-learning-content-boundary.md) / [central execution evidence](product-roadmap/15-implementation-log.md).

## Vendor language transition failures — 2026-11-30

Free verifies WPML scope entry/restoration and contains vendor-hook failures. Unconfirmed restoration makes later scopes fail closed within the same request. Pro's existing guarded recount path already maps this to unavailable counts without catalogue SQL; no new companion application change, migration or response key is required. WPML4/5 exception/mismatch API models pass; native WPML package certification remains open. [Current language contract](prd/0012-public-catalogue-language-context.md).

## Tutor public course source — 2026-11-30

`Tutor_Catalogue` adds dormant schema-1 `tutor-lms/courses` through the existing registry and bounded WP_Query pipeline. Native configured course identities are discovered after plugin initialization. Free supplies taxonomy/search/pagination and public overview safety. Both explicit and generic course paths decline unadapted callbacks on the four native catalogue-query hooks; protected learning remains unavailable. Final direct source projections also enforce schema/type/policy, with unavailable aggregate semantics. No vendor AJAX/global-query execution, source migration, student state or payment handler is added. Existing Builder source review and a styled scope notice explain the native detail handoff. [PRD 0016](prd/0016-tutor-public-course-source.md) owns guarded versions, acceptance and limitations.

## Public course card continuation — 2026-11-30

Pro adds native Tutor course difficulty/duration through the existing card editor, source-aware inserter and outline; Free retains premium definitions while remaining fully usable alone. Public course safety applies equally to generic/native sources and every card response. Unknown saved fields stay visible as unavailable until an explicit choice; missing native values hide and API failures have a localized status. No learning, student, enrollment or pricing data is published. [Public source contract](prd/0016-tutor-public-course-source.md) and the central execution log record native/backend versus unsaved-editor/recorded-response browser evidence separately. No complete Tutor integration or broad vendor/theme/browser certification is claimed.

## Fixed course difficulty — 2026-11-30

Saved `query.tutor_difficulty` uses native built-in identities; omitted/empty/`all_levels` means any difficulty. Non-neutral rules require explicit `tutor-lms/courses` schema 1 and loaded `tutor-query`. Existing source/runtime/final query validation preserves required rules and declines unavailable providers or incompatible source changes. Results, SQL projection and taxonomy counts share the fixed restriction; Pro adds its exact native predicate through the existing query hook. The Content tab offers conditional native-styled controls, unknown saved values, inactive-provider state and explicit clearing with focus restoration. No visitor control/transport, enrollment, price or source framework is added. [Current requirements/evidence](prd/0016-tutor-public-course-source.md).

## Native course visitor filter and starter — 2026-11-30

Pro's `tutor-difficulty` control grants only configured `gm_tutor_difficulty` state on the explicit ready native course source. Existing meta URL/REST/state/DOM contracts are reused; the native adapter consumes the virtual identity separately from raw-meta SQL. Strict single-level validation, generic-field conflict rejection, fixed-plus-visitor AND semantics and required-provider safety apply to results/projections/counts. Course cards and query behavior retain the public-only boundary. A source/capability/edition-gated starter preserves the configured native type and fixed rules. [PRD 0016](prd/0016-tutor-public-course-source.md) owns current evidence and limitations.

Reset/Clear All now share one delegated listener within each filter root. This fixes unbound later Reset controls and duplicate Clear All requests when both facets exist, preserving selectors and teardown. Offline and native-response keyboard/single-request/sibling regressions cover the fix.

### Premium-build feature handshake

Current Pro advertises `GridMasterProPlugin::ADDONS_API = 1`. The Addons page warns when an active older Pro build lacks this marker: new Free can enforce its own public source/content gates, but cannot promise to prevent older Pro files, editor definitions or handlers from loading. Full premium dormancy requires the updated pair. The regression suite simulates the missing marker for the manager warning; an actual older premium archive/lifecycle was not certified. New Pro with older Free retains its previous behavior through class guards.

## Tutor native price card companion — 2026-11-30

The new secondary Pro course price block requires the updated Free public course policy. Free retains its markup and supplies addon mapping, both-editor whitelist compatibility and builder source capability gates; Pro conditionally loads its monetary provider and exposes native Tutor-engine formatting. Disabling Tutor suppresses registration and saved fallback HTML. No stored grid migration or Free feature removal. Tax/custom/linked-commerce modes remain unavailable with a course-pricing link. [Pro requirements/evidence](../../gridmaster-pro/docs/prd/0006-public-tutor-course-price.md).

The Pro course price adapter now also supports bounded native linked Woo simple products when both addons are enabled. This reuses the existing public card-preparation hook without changing its payload or Free query/REST schemas. Native course pricing remains usable without Woo. EDD/customer-tax/custom-price contexts still use the pricing-options fallback. [Final owning policy](../../gridmaster-pro/docs/prd/0006-public-tutor-course-price.md).

## Linked EDD course price continuation — 2026-11-30

The existing Pro Course Price element can now render supported public EDD-linked course prices with both addon switches enabled. No new Free block/source/query/REST attribute or stored migration. Disabled/absent providers retain definitions and the existing unavailable behavior; Free alone remains usable. Native Tutor and linked Woo price behavior is preserved. [Pro policy/evidence](../../gridmaster-pro/docs/prd/0006-public-tutor-course-price.md) owns limitations, including unsupported tax/custom/services and broader lifecycle QA.

## Public instructor field/profile companion — 2026-11-30

Free's existing course-detail whitelist/catalog/outline and source review retain the new `instructors` field and optional `linkProfiles` boolean. Native instructor readiness uses additive `tutor-instructors`; Pro owns the optional public projection/renderer. The Tutor Addons switch gates all new functionality, including warmed capabilities. Free alone retains the block without rendering it; older Pro retains the attribute as unavailable. No query schema, transport, storage migration, hook payload or dedicated asset changes. Updated Free/Pro is the verified pair; older combinations beyond guarded absence are not certified. [Pro requirements](../../gridmaster-pro/docs/prd/0007-public-tutor-instructors.md).

## Instructor query/filter companion — 2026-11-30

Free adds canonical `tutor_instructor` validation and required query/facet capability checks to its existing course boundary, Content/Filters controls and additive instructor option-packet handling in the shipped core runtime. Pro owns native relationships, primary/additional approval predicates and aggregate options/counts. Both include/query/facet/source/asset paths stay behind Tutor Addons. Older Pro/Free-only must keep required definitions unavailable rather than broaden results. New Pro guards missing older-Free validation/projection APIs: neutral course grids continue, required new rules fail closed. The standalone compatibility test characterizes those guards; broad historical-version certification remains open. Existing hook signatures, source schema, ordinary Author behavior and old saved definitions remain intact. [Owning contract](../../gridmaster-pro/docs/prd/0008-tutor-instructor-filtering.md).
