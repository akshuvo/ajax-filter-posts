# 0007 — Explicitly published typed fields

- Status: Implemented with local native/editor/real-SQL verification and ACF API fixtures, 2026-11-29. Exact real ACF versions, full accessibility and host/version certification remain open.
- Owner: Free owns publication, normalization and existing card controls; Pro owns advanced query/facet integration.
- Related: [GM-M04](../product-roadmap/milestones/GM-M04-typed-native-acf-fields.md), [ADR 0009](../adr/0009-published-field-boundary.md).

## Problem and outcome

Existing cards accept raw public keys; this provides useful generic compatibility but does not describe storage, display or query semantics. Zero, empty and serialized values need explicit handling before automatic field choices can be safe. Add opt-in typed mappings through existing cards and facets without changing old raw-key results or introducing a public metadata browser.

## Scoped implementation sequence

1. **GM-M04-T01 — fixture/publication contract.** Characterize actual legacy meta/image rendering in disposable WordPress. Pin the acceptance table below, explicit publication, missing-provider behavior and exact supported ACF fixtures. Do not interpret a field label, `show_in_rest`, or absence of an underscore as a complete access policy.
2. **GM-M04-T02a — native mappings.** Add bounded per-grid `dynamic_fields: { schema_version: 1, items: [...] }`, only when users deliberately publish mappings. A mapping has a stable local ID, translated/user-supplied label, provider, public storage key, type and allowlisted format/query capabilities. Missing legacy definitions remain absent. Reject protected keys and unsupported types; do not rewrite unknown configuration. Supply server-only post/grid context to existing consumers. Prime post metadata once for the result batch. Do not expose arbitrary values/keys through public discovery.
3. **GM-M04-T02b — ACF public post fields.** Resolve only explicitly selected field keys/names through documented APIs; validate public post storage names independently of `field_...` IDs. Separate raw storage from display return form. Never treat ACF option/user/term objects as public post fields. No dependency activation or global field-group/value crawl. Pin version support from real disposable fixtures before claiming certification; API doubles alone are not certification.
4. **GM-M04-T03a — existing cards.** Add an optional `fieldId` picker alongside legacy `metaKey` in post-meta/image/badge controls. A new field reference must resolve through this grid's published list; no fallback to an arbitrary raw key. Unknown mappings remain saved and give precise administrator guidance. Optional unavailable decoration may omit itself; an unavailable query constraint must fail closed. Complete all six block registration touchpoints and schema/serialization checks.
5. **GM-M04-T03b — Pro facets/sorting/conditions.** Map published storage values/operators through existing query and runtime policy. Keep raw submitted values distinct from choice labels. No filtering serialized repeaters/checkbox arrays with scalar SQL; unsupported mappings remain disabled with a reason. Conditions/counts must not become existence oracles for unpublished/private fields. Re-run M01–03 invariants.

The exact normalized mapping contract must be pinned in the T02 implementation tests before writing storage consumers. The current runtime consumes the bounded mapping container across the Builder, existing cards, conditions, Pro facets/sorting and contextual counts; legacy raw-key definitions remain unchanged.

## Acceptance fixtures

| Case | Required typed behavior | Legacy compatibility |
| --- | --- | --- |
| Text with HTML/script-like input | Plain escaped text; no implicit shortcode/HTML execution | Existing escaped scalar output retained |
| Numeric `0` / string `"0"` | Render zero; numeric sorting uses declared storage type | Zero already visible |
| False / stored empty boolean / missing key | False has localized explicit label; distinguish missing via metadata existence; fallback only for missing/invalid per declared policy | Existing empty/false omission retained |
| Scalar select/radio | Display declared label, query stored value including zero | Existing raw value unchanged |
| Checkbox/repeater/relationship arrays | Explicit unsupported query state; no invented scalar semantics | Existing flat array comma display unchanged |
| Date-only native / ACF `Ymd` | Strict valid date and calendar identity; no accidental timezone day shift | Existing raw date remains raw |
| Image ID / URL / ACF URL-array | Normalize image reference, validate URL protocol and escape alt; use attachment APIs where appropriate | Existing URL and URL-array images unchanged |
| Protected key / private/password/deleted post | Unavailable on cards, images, badges, conditions, counts and schema | Existing M01 guards retained |
| Missing/unsupported ACF | Keep mapping; optional display omission versus required-query 503 | Native/raw keys retain their own behavior |
| Two grids with same local field ID | Each resolves only its own mapping | No global mutable mapping or cross-grid cache collision |

Bounds proposed for tests: at most 50 published mappings per grid, 100 choices per scalar choice field, bounded string lengths and request-local definition memoization. Batch metadata loading must be measured with multiple cards/fields; no per-card full schema scan. Fallbacks must not reveal protected values or silently substitute a different storage key.

## Evidence and limits

`tests/public-contracts/field-fixtures.php`, invoked by the existing isolated runner, pins eight actual legacy results: zero, escaping, flat array formatting, empty/false/missing omission, URL and URL-array images without ACF. These are the legacy compatibility baseline, accompanied by typed card/query/ACF fixture cases in the same runner. Existing M01 tests cover protected fields and public post guards. Complex storage is refused rather than cast into scalar operations; ACF API doubles verify selected-definition/raw-value semantics, not a real installed ACF release.

Official documentation checked 2026-11-29: [ACF field object](https://www.advancedcustomfields.com/resources/get_field_object/) exposes definition loading separately from value loading; [field values](https://www.advancedcustomfields.com/resources/get_field/) require context-appropriate escaping. [ACF dates](https://www.advancedcustomfields.com/resources/date-picker/) store `Ymd`; [images](https://www.advancedcustomfields.com/resources/image/) can return ID, URL or array. [WordPress meta registration](https://developer.wordpress.org/reference/functions/register_meta/) describes types and subtype registration. These APIs do not establish GridMaster publication or access rights. No exact installed ACF version or real ACF fixture is certified by this phase.

## Consumer/UI implementation constraints

- Stage new/editable declarations in local form state; write only valid explicitly published definitions into `dynamic_fields.items`. An unpublished/partially edited item must not invalidate previously published mappings. Removing a definition retains card references, gives guidance and never substitutes raw storage.
- Pass the owning grid’s field definitions/resolved batch through server-only block context, including unsaved previews. Extend internal render methods with optional trailing arguments where necessary; preserve existing Pro callers and hook signatures. Never reload saved config for an unsaved preview or use a global field map.
- Prime/resolve once for each result batch and pass normalized values into existing blocks. Image attachment hydration needs a separate bounded batch and public-parent/access checks before publishing references. Raw normalized `text` must be escaped in each output context.
- Supply the current published list to the existing block editor settings/picker; show a retained unavailable option for unknown IDs. Do not add a block per type. Update PHP/editor attributes and all six required registration touchpoints/tests together.
- Connect native card/publication consumers before advertising ACF or typed query operators. ACF and Pro query/condition/count consumers can then reuse the proven mapping contract. Do not describe a typed field ID as supported on a path that still only reads `meta_key`.

## Backend contract — implemented

`inc/Fields/Published_Fields.php` implements internal `definitions($config)` and `resolve_many($posts, $config)`. Definitions require schema 1, a unique local slug ID, `provider: native`, `public: true`, a public lowercase storage key, supported type and bounded optional labels/fallbacks/choices. Unknown saved bytes are untouched; only allowlisted descriptor fields enter the normalized result. Unknown providers return a dependency error. Missing/mismatched/unsupported ACF declarations remain unavailable per field, allowing native fields to continue.

`resolve_many` accepts up to 100 already queried `WP_Post` objects. The caller must enforce its integration-specific access policy first. It rechecks the public post guard, primes metadata in one batch, and returns `{ post_id: { field_id: {state, value, text} } }`. States are `valid`, `missing`, `invalid`, `unavailable`; schema/provider errors return `WP_Error`. Only missing fields use a plain-text fallback. `text` is unescaped normalized content: future consumers must apply `esc_html`/`esc_attr`/`esc_url` as appropriate. Image IDs are hydrated with bounded attachment/parent batches (500 unique IDs maximum); private/password parents and non-image attachments are excluded. Explicit HTTP(S) URL references are projected without reverse URL scans or remote requests; this is not a protected-file delivery service. Date-only output uses UTC calendar formatting so site offsets do not shift dates.

Real-core tests verify publication/key/type/provider bounds, zero, stored false versus missing, scalar choice labels, complex-value refusal, strict dates/timezone identity, image protocol/projection, public-post exclusion, per-grid ID isolation, post-object/batch bounds and one metadata SQL query for three uncached posts with two mappings. Existing raw cards remain unchanged. The helper is connected to the existing Builder/cards and the Pro query/count pipeline. It does not offer a public metadata discovery endpoint. A manager-only validation endpoint reads definitions without saving a grid or fetching values.

## Execution evidence — completed implementation slices

- Builder Content → Published fields stages incomplete edits locally and requires explicit publication after manager-only `POST /fields/validate`. It preserves unknown saved bytes, blocks unknown container schemas from downgrade, and retains card references on unpublication. Requests abort on cancel/unmount. Publication is per grid, not a global inventory.
- Existing post-meta, image and badge blocks gain optional `fieldId`; all six registration touchpoints pass. The editor receives current definitions through its scoped block-editor settings. Pickers retain unavailable IDs and offer search for larger lists. Native insertion, selection, preview, unpublication and 375px form flow pass in the real unsaved editor with grid writes blocked.
- Initial, preview and REST cards use the same server-only field context, resolved once per result batch. Text/labels/prefixes/alt/URLs are escaped by their output context. Unknown field references cannot fall back to raw keys. Typed conditional presence/equality handles false/zero and refuses unavailable/unpublished fields as existence probes. Existing hook signatures are unchanged.
- ACF adapter uses selected `get_field_object(key, false, false, false)` metadata, memoized per request, verifies its public storage name/type and reads raw values with `get_field(key, post, false)`. Scalar choice labels and `Ymd` dates are normalized independently of return-format settings. Multiple/repeater/relationship/custom storage is unsupported. No dependency is installed or toggled. ACF tests are explicit API doubles; exact real version certification remains open.
- Pro meta filters/ranges resolve `field_id` without rewriting saved `meta_key`. Choice/boolean controls use explicit allowed stored values; numeric filters reject nonnumeric requests and invalid storage, using `DECIMAL(30,8)` rather than two-decimal comparisons. Native numeric formatting uses PHP numbers; this is not an arbitrary precision money API. Typed date/image/complex filtering is unavailable. Empty choice values are displayable but not filterable because empty is reserved for All.
- Pro `query.field_sort` supports scalar fields with an ID tie-breaker; it excludes missing/invalid numeric storage, as the UI explains. Native currency/product pricing remains with Woo getters. Required missing mappings/providers fail closed before query execution. Read adaptation occurs after signing the original saved config, and the signature fixture passes.
- Real database fixtures verify nested cards, zero/false, XSS escaping, server-only data, saved/unsaved/REST parity, image-parent policy, typed precision, SQL cast guards, boolean storage, allowed choices, scoped recounts, sorting and unchanged saved mappings. Broader release certification remains listed in the central execution log.

## Exclusions and definition of done

No global custom-field inventory, protected-key bypass, new card catalog, serialized relationship query engine, option/user/term storage, repeater editor or custom-table provider. Keep existing raw Free features. Typed implementation is complete only after all relevant schema/render/query/REST/URL/condition/preview paths agree, six block touchpoints pass, native and exact ACF fixtures are verified, and remaining host/version/accessibility limits are recorded. Do not mark GM-M04 implemented from T01 characterization alone.
