# Small, sustainable integration architecture

Status: Proposed; product-owner review required. This is a design study, not a newly accepted ADR or implemented API. Read the [current audit](01-current-product-audit.md) first.

## Decision recommendation

Keep `WP_Query`, the saved registry, Gutenberg card document, public HTML render response and existing frontend controller. Introduce a small capability/field registry first. Add a result-provider boundary only when a funded integration cannot use the existing query path. WooCommerce, EDD, initial LMS catalogues and WP Job Manager should not require a universal remote-data framework.

Reuse `Integrations_Manager`'s dormant-loader pattern, but keep builder embedding and content integration registries conceptually separate. A page builder is a presentation host, not a content source. Reuse `Filter_Registry` render contracts, `gridmaster_query_args`, `gridmaster_register_blocks`, asset hooks and `gridmaster:rendered`; add contracts around them rather than replacing their signatures.

```mermaid
flowchart TD
  B[One Grid Builder] --> M[Available integration manifest]
  M --> S[Saved optional source + typed field IDs]
  S --> V[Resolve dependency / validate request / access context]
  V --> W[Default WP_Query path + query adapters]
  V -. only after GM-M13 .-> X[Optional custom result provider]
  W --> R[Internal result envelope]
  X --> R
  R --> C[Access-safe cards / facets / actions]
  C --> H[Existing HTML REST response + additive metadata]
  H --> F[Existing per-instance frontend controller]
```

## Incremental responsibilities

| Component | Minimum responsibility | Avoid |
| --- | --- | --- |
| Integration manifest | Stable namespaced ID, dependency detector, tested range, optional capabilities, edition, diagnostics | A network marketplace, autoinstaller, scanning every plugin file |
| Dependency resolver | Check feature functions/classes and compatible versions after dependencies load; register idempotently; separate installed, active, compatible and licensed | Treating a version constant alone as every capability; calling inactive classes |
| Query adapter | Compile supported logical filter/sort IDs into server-owned arguments/queries; preserve fixed constraints; scope callbacks to this query | Client SQL, meta-key guessing, globally rewriting unrelated WP queries |
| Field provider | Describe ID, label, value type, storage/query capabilities, public-access policy, formatter and batch loader | Returning arbitrary meta through public schema; one block per provider field |
| Action provider | Safe destination/label/disabled reason; commerce/LMS plugin owns authorization and transactional action | GridMaster creating orders, enrolling users or bypassing checkout |
| Access/context provider | Resolve trusted current user, language, currency and archive context; decide permitted item/field/count/action | Accepting browser-supplied user identity; client-side concealment |
| Facet/sort descriptor | Allowed field, operator/value schema, count support, sort support, UI options; adapt existing handlers | New handler interfaces for each third-party plugin |
| Result provider, later | Bounded ordered items, pagination, totals capability, batched hydration, errors and cache policy | Fetching a complete remote collection then slicing/filtering in PHP |

Initial manifests should expose a few known integrations, not a general dependency-injection container. Free owns infrastructure; Pro independently registers premium capabilities after a Free capability handshake. No API keys, license secrets, raw callbacks or internal SQL in browser manifests.

## Proposed saved schema (additive, illustrative)

```json
{
  "source": {"id":"wordpress/posts","version":1,"integration":"woocommerce/products"},
  "query": {"post_type":"product","posts_per_page":9,"orderby":"date","order":"DESC"},
  "required_capabilities": ["woocommerce/catalog-visibility"],
  "extensions": {"gridmaster-pro/woocommerce":{"schema":1}},
  "facets": [{"id":"f_price","type":"meta-range","field_id":"woocommerce/price"}]
}
```

Absent `source` must preserve today's WP query behavior. New typed `field_id` supplements existing `meta_key` values via a read adapter; do not eagerly rewrite historical definitions. Registry IDs need their own version semantics, independent of plugin marketing versions. Unknown extension bytes survive load/save and Free/Pro deactivation. A saved query requiring an absent provider yields a localized unavailable state, never a broader query. An optional decorative badge may omit itself. Core-only grids continue operating.

## Proposed internal interfaces

These signatures illustrate responsibilities; use the repository's PHP minimum and surrounding conventions when an approved ADR finalizes them. No new public class name is promised here.

```text
Integration.describe(context) -> Manifest
Integration.available() -> Availability {state, reasonCode, version}
Field.describe(context) -> FieldDescriptor[]
Field.load_many(itemRefs, context) -> typed values by item/field
QueryAdapter.compile(savedQuery, permittedState, context) -> QueryPlan
Access.permit_item_and_fields(item, context) -> PermissionDecision
ResultProvider.query(QueryPlan, PageRequest) -> ResultPage | SafeError
```

Do not force each adapter to implement every method. Composition of small field/query/action providers is sufficient. EDD price and Tutor duration can use the same typed field block with plugin-specific resolvers. Specialized purchase controls can use existing actions or a limited action block, with the mandatory six-touchpoint checklist whenever a block is introduced or changed.

```json
{
  "items":[{"key":"tec/event:42/occurrence:87","kind":"event_occurrence","post_id":42,"object_id":"87","fields":{}}],
  "pagination":{"mode":"page","page":1,"per_page":9,"has_more":true,"total":null,"next_cursor":null},
  "capabilities":{"numbered_pages":false,"counts":true},
  "cache":{"scope":"public","vary":["language","currency"],"data_version":"opaque"}
}
```

This is internal server data, not a mandate to send fields to browsers. `key` is a provider-stable opaque identity used for deduplication; occurrence keys cannot collapse to the parent event ID. Post-backed cards continue receiving real `postId`/`postType`. Non-post cards receive explicit source/item context; disable incompatible core post blocks with a clear builder explanation. Never synthesize fake `WP_Post` records or override global `$post` with an API resource.

## Pagination, filtering and failure contracts

Providers declare page/total/cursor support honestly. Numbered navigation requires known totals or a supported total operation; cursor sources offer previous/next or load more. Preserve current numbered and URL behavior for post sources. Keep cursors opaque, scoped to source/query/context, and bounded; reject a cursor from another grid or language. Reset paging on filter/sort changes and discard stale responses through the current AbortController identity checks.

Initial render, preview, URL hydration, public render and counts must share compilation and access context. Counts include fixed constraints and other facets; they must not expose protected terms/items. Post-filtering one page for visibility gives wrong totals and gaps: use access-aware query constraints where the plugin supplies them; otherwise bounded refill with explicitly limited totals, or decline the mode. Do not scan entire restricted catalogues to produce exact counts.

Keep `{html,success}` and existing events stable. Optional response fields can add `pagination`, `state_hash`, safe `warnings` and registered asset handles. Availability errors distinguish dependency missing, incompatible version, invalid state, upstream timeout and permission denial; never convert a failed source to “No results”. Browser errors preserve cards and offer Retry. External credentials remain server-side; no arbitrary host URLs or SSRF proxy.

## Cache and lifecycle

No blanket full-HTML cache. Default to request memoization/batch priming; retain current recount cache until measured improvement. Cache keys include saved-definition hash, source/version, normalized filters/sort/page, language, currency, timezone and relevant access scope/data generation. Personal prices, enrollment/progress, wishlists and entitlements bypass shared caches unless a proven isolation strategy exists. Private responses need appropriate HTTP cache controls as well as internal transient policy.

Invalidation uses provider APIs/hooks and bounded generations, with TTL as recovery rather than sole correctness. Watch stock/sale schedule, translation changes, relationships, event occurrence edits and access-rule changes. Avoid autoloading large manifests/field catalogues/options. Abort fetches and cancel debounces on teardown; unregister observers and host-builder listeners on removal. Dormant integrations enqueue nothing.

## Alternatives and gates

1. Existing hooks only: fastest for a single adapter, but no discoverable typed schema/dependency policy. Use for spikes, then share proven descriptors.
2. Small registry + WP path: recommended next architecture; low overhead and supports most top candidates.
3. Universal provider framework immediately: deferred. Justify with GM-M13 contract spike and one funded hybrid/remote use case; benchmark against the current WP path before widening scope.

GM-M03 proposes the manifest and descriptors; GM-M13 proposes the optional result boundary. Future approval should create/update a governing ADR and feature PRD. This document does not supersede accepted ADRs.
