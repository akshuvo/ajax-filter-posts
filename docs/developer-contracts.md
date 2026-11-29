# Current developer contracts

These contracts describe the 2026-11-29 working tree, locally verified on WordPress 7.1.5/PHP 8.4.11 with Free 3.4.26 and optional Pro 1.2.5. They are not a release or a promise that older same-version packages contain these changes. [Integration reference](integrations.md) owns detailed signatures; [execution evidence](product-roadmap/15-implementation-log.md) owns tests/limits. No universal result-provider or arbitrary field-provider SDK is published.

## Independent post-backed source example

[post-backed-source.php](examples/post-backed-source.php) is executable documentation; GridMaster does not include it. A companion may adapt it under its own namespace and text domain. It declares a schema-1 `acme/library` descriptor for an independently owned public `book` CPT. It registers through `gridmaster_register_content_sources`, supports a late include and remains unavailable when the CPT dependency is absent. Free's absence is guarded and Pro is optional. It never registers/activates a dependency, rewrites saved settings or enqueues dormant assets.

`Source_Registry::register($id, $definition, $probe = null)` accepts a namespaced ID, translated label, optional post-type allowlist and capability IDs. Schema 1 is the supported descriptor shape. Registration rejects duplicates/invalid definitions with `WP_Error`. Its probe returns exactly true for availability or a failure; only a safe descriptor/reason projection reaches manager metadata. Probes should be cheap, idempotent and side-effect-free. Availability is request-memoized: check dependencies before first access, and test activation/version transitions in separate requests. Do not cache exceptions, credentials or arbitrary messages into a public descriptor.

A source descriptor selects/validates existing `WP_Query` capabilities; it does not execute custom tables/APIs or replace the card loop. It does not authorize protected records. Descriptor capability names do not register a facet handler; use the existing facet contract and ensure the handler is actually loaded. Existing WordPress content and native Woo consumers exercise this shared boundary; paid extension/public SDK stabilization remains a separate GM-M15 gate.

The example's generic capabilities deliberately contain no commerce, personalized-access, custom-table or private-field claim. Published fields still use the explicit native/ACF schema. Other provider formats must not masquerade as supported fields.

## Query, access and counts

`gridmaster_query_args($args, $config, $runtime)` remains the trusted PHP extension seam. Public browser input is validated against saved controls before it reaches the query. Core publication/password/type/page-size invariants are reasserted afterward; a trusted PHP callback remains responsible for its own restrictions.

`gridmaster_validate_public_runtime($result, $config, $runtime)` may reject a valid core request with `WP_Error`; it cannot undo an earlier rejection. A successful callback returns exactly true. Use meaningful localized errors without raw SQL, secret values or provider exception text.

SQL-level filtering, result rendering, candidates/options, bounds, sorting, pagination and context must agree. `Query_Builder::matching_ids_sql()` is a bounded-contract SQL projection, not a request to fetch all IDs. An integration whose access policy exists only after query results must decline SQL aggregation through the existing scope-supported filter. Never label SQL counts safe merely because cards were hidden later. Signed page context provides integrity, not access or confidentiality.

## Cards and hosts

`Grid_Renderer::CARD_CONTEXT_API = 1` negotiates the server-only page context addition. `gridmaster_card_contexts($contexts, $query, $block_content)` runs once per bounded result page. Do not add raw value maps to public DOM/AJAX attributes. Validate visibility for parents, children and media; bound hydration; escape each rendered field by its final context. All six AGENTS registration touchpoints apply when changing a card block.

For a host placement, call `gridmasterInit(root)` after mount/reveal and `gridmasterDestroy(root)` before removal. The root itself and contained grids are included; siblings stay active. Repeated init refreshes rather than duplicating controllers. `gridmaster:mounted`/`gridmaster:destroyed` carry `{gridId, container}`. Existing `gridmaster:rendered` and legacy events remain; custom code must not assume a new mount after every results update. Support older Free explicitly if relying on new events.

`Embed_Helper::render_with_assets($id, $placement = '')` returns HTML plus dependency-ordered URL manifests. It does not serialize script localization or execute remote code. Hosts need their own asset lifecycle; native iframe previews without runtime stay static. A placement affects generated DOM identity only. Saved grid IDs and public transport permissions remain unchanged. Arbitrary authored HTML IDs are the author's responsibility.

## Portability and support data

Current exports retain `gridmaster-grid-v2`, schema version 2 and the authored title/config/card document. Unknown premium/source/field data round-trips without destructive migration, including while a dependency is missing. Do not treat a successful import as proof that its source can run; the runtime fails closed for unavailable explicit providers. Source-change review offers the original draft backup. The existing import modal now performs read-only compatibility review before a separate import action. Manager-only `POST /grids/import/validate` accepts the same wrapper/direct/bundle shapes and returns schema-1 `{total, ready, items:[{index, issues:[{code,message}]}]}`. Review is advisory, does not echo definitions and writes nothing. Its 5 MiB/100-entry/depth-32/1,000-card-block budget is independent of the unchanged programmatic import endpoint; edits invalidate UI review. Full separate-site agency QA remains open.

Definitions may contain authored text/CSS/JS; a portable backup is not a redacted support report. GridMaster does not add site license/customer options or runtime tokens to that export. For a small support summary, use Tools → Site Health → Info → GridMaster. Its manager-only section reports fourteen allowlisted fields and omits definitions, raw values, SQL, paths/URLs and identifiers. Other providers' sections in the full native copy report are outside this redaction contract.

## Verification

`node scripts/verify-public-contracts.js` runs the example, source/field/portability/access contracts and diagnostics against disposable databases, with Free, paired, reverse and Pro-only modes. `GM_TEST_WOO=1` additionally loads the existing native Woo checkout into disposable databases. Browser scripts listed in [testing](testing.md) cover unsaved editor/host behavior. API doubles and installed package presence never substitute for real vendor/version certification.

Malformed entry/configuration/card data disables UI import because the older importer would skip or replace it. Availability warnings still allow preserving valid unknown definitions. The programmatic import contract remains unchanged.
