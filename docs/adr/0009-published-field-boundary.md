# 0009 — Publish fields per grid before resolving typed values

- Status: Proposed for GM-M04; Implemented publication/native/ACF adapters and consumers; maintainer design review and wider certification remain open.
- Authority: sequential implementation authorization, 2026-11-29; maintainer design review remains open.

## Decision and rationale

Use a small per-grid published list to connect stable local field IDs to typed native/ACF post storage. Keep storage values, display values and allowed query operations separate. Source capabilities describe available behavior; they do not authorize disclosure of every field from a provider. A manager explicitly selects fields for the grid. Native REST meta registration and ACF labels/settings can inform suggestions but cannot automatically publish keys or values.

Keep legacy `metaKey`/`meta_key` behavior behind current public field/post guards; do not migrate or reinterpret old formatting. New `fieldId` references must resolve against the current grid only. Missing provider/unknown IDs retain configuration. A required query mapping fails closed; an optional decorative mapping may omit output with administrator guidance. Apply the same publication decision to display, images, badges, conditions, filtering, sorting, counts and discovery.

Prefer one bounded normalization/resolution service and the existing cards/facets. Do not create a block per ACF type or a universal remote-data abstraction. Batch native metadata and memoize schema definitions; never crawl all field values to populate an admin picker. Initially disable unsupported complex storage operations instead of approximating them with scalar meta queries.

## Alternatives and outstanding details

Inferring publication from `show_in_rest` or a non-underscored key would miss custom access rules and sensitive ordinary keys. A global field catalog would require global settings/migration/cache ownership before proving per-grid reuse. Embedding a complete mapping in every card would duplicate the same filter/sort definitions and make cross-grid identity unclear.

Exact mapping schema, bounded ACF discovery and supported versions must be fixed with implementation fixtures before consumers ship. The [PRD](../prd/0007-published-typed-fields.md) records the scoped sequence and unresolved cases. The bounded mapping list is used by existing cards, conditions and Pro query consumers. Definition validation is manager-only and returns no values. No public metadata inventory is exposed. Exact real ACF versions remain uncertified.
