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
