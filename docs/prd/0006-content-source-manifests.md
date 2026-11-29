# 0006 — Small content-source manifests and the existing Builder

- Status: Implemented with local verification under the product owner’s 2026-11-29 sequential authorization; wider editor/version certification remains open.
- Scope: [GM-M03](../product-roadmap/milestones/GM-M03-integration-readiness.md); [ADR 0008](../adr/0008-small-content-source-manifests.md).

## Outcome

Users choose a source in the current Content Source card and see applicable controls. WordPress posts/CPTs and existing Woo behavior are described first. Missing/unsupported dependencies give precise administrator guidance and no broad public fallback. One builder and the existing WP_Query renderer remain.

## Implemented slices

1. **GM-M03-T02a** Add a request-local content registry, separate from presentation `Integrations_Manager`. Unique namespaced IDs, schema version, public labels, capability IDs and private dependency probes. No callback, secret, arbitrary meta key or license detail in REST descriptors. Return explicit missing-dependency/version/provider reasons. Unknown IDs and invalid source schemas fail closed before querying.
2. **GM-M03-T02b** Register `wordpress/posts` and `woocommerce/products` descriptors. WordPress wraps current public post types; Woo wraps existing query hooks/getter/field/facet capabilities. Pro enhances these same identities with capabilities only after its modules load; no duplicate edition-specific source identities. Characterize both bootstrap orders: current callbacks use equal priority and Pro checks Free classes. If necessary add an idempotent deferred retry while retaining the existing primary hook priorities and missing-Free guard. Do not reinitialize modules twice.
3. **GM-M03-T03a** Add sanitized descriptors to the existing manager-only metadata response without removing keys. An omitted `config.source` keeps the current query/post-type behavior; do not bulk-infer/write source identities for existing grids. Explicit new sources use `source: { id, schema_version: 1 }` only when the registry gate is present.
4. **GM-M03-T03b** Connect the existing Content/Filters/Card panels. Keep layouts separate from sources. Filter available choices by declared loaded capabilities, show dormant/Pro reasons, and preserve all unfamiliar premium configuration. A source-change review lists incompatible existing controls/actions and offers retaining/copying the original before selective changes. Never silently erase saved constraints or card attributes.

## Acceptance

- Two independently registered sources coexist; duplicate/invalid IDs cannot overwrite another provider. Dependency probes are lazy and enqueue nothing when dormant.
- Old configurations and Free-only grids render unchanged; missing Pro retains configuration. Explicit unavailable sources fail closed in initial/preview/REST/count paths. Forged incompatible controls are refused by server policy.
- Source choice, incompatible-state guidance and review work by keyboard and at 375px. Loading, empty, error and dependency states follow existing Builder components/tokens.
- Save/reload/import/export/duplicate preserve unknown fields. A source change can retain the original definition. No existing site grid is used as a mutable test fixture.
- Free/paired/missing-Free and inactive/incompatible Woo fixtures, both bootstrap orders, API/public-descriptor serialization, late registration and builder capability cases have focused tests. All M01/02 regressions stay green.

## Exclusions and verification plan

No non-WP_Query result interface, new native plugin adapter, separate builder, marketplace/autoinstall, licensing redesign, broad metadata schema rewrite or global CSS refactor. Use the existing disposable WordPress runner, offline registry/Builder checks and isolated editor/browser fixtures. Do not toggle the owner's installed plugins/themes. Real editor save/insert and full supported-version certification remain release gates.

## Acceptance evidence and limits

The counts below record the M03 completion snapshot. The [execution log](../product-roadmap/15-implementation-log.md) owns final combined totals including subsequent field cases.

- `node scripts/verify-public-contracts.js`: 107 Free, 134 paired, 134 reverse-order checks and Pro-only guard passed. Includes dependency/version/exception states, private projection, duplicate and late registration, explicit source/facet/sort/query rejection, manager-only discovery and unknown-source save/export/import/duplication.
- `node scripts/verify-source-builder.js`: legacy inference, capability mapping, nested card/taxonomy review, cancel, immutable application and unknown-setting preservation passed.
- `node scripts/verify-source-browser.js`: real paired editor assets with unsaved in-memory fixture passed review/download, focus trap/Escape/restoration, 375px, product query/source change and loaded Woo filter availability. Grid writes are blocked and none was attempted.
- Actual descriptors are passed both inline and through manager-only metadata. Availability probes are lazy/memoized; capability projection is refreshed for late modules. No assets are enqueued by registry discovery.
- The source review can keep the current source or download the original draft in the existing import format. Applying changes only identity and required post types. Incompatible saved filters/query/card/taxonomy constraints remain visible; no automatic removal or migration occurs. Cross-source blueprints require changing the source first.
- Known card elements are gated in the custom inserter/price-cart shortcuts. Generic Gutenberg insertion and third-party blocks remain subject to their existing registrations; the manifest is a capability description, not a block access-control layer.
- Exact Woo version certification, admin/license reverse bootstrap, live Free-only toggles, owner-grid editor save/insert and screen-reader coverage remain open. No plugin/theme was toggled and no owner grid/settings were changed.

Next milestone: GM-M04 typed fields. Source manifests deliberately contain no typed field discovery/resolver framework.
