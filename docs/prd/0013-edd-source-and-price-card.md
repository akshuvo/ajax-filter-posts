# 0013 — EDD source and native price card

- Status: Authorized bounded GM-M08 implementation; broader catalogue milestone remains open.
- Authority: owner’s standing sequential implementation request.
- Date: 2026-11-29

## Outcome and boundary

Expose an additive Easy Digital Downloads source preset for public `download` posts, taxonomy/search/pagination and existing generic cards in Free. Pro adds a source-scoped native EDD price element to the existing Card Builder. Native store formatting handles single/free and variable prices; users can choose range or native store price display. Existing Read More provides the detail/options destination. No cart/checkout/file-delivery handler is added.

Price filters/sorts, discounts/subscriptions/extensions, native purchase buttons and full source starter templates remain outside this first slice. Do not advertise Woo price semantics for EDD. Native EDD catalogue price does not promise a final checkout amount after customer discounts/tax. Query/public visibility and dependency errors retain shared contracts.

## Architecture and safety

Free owns dormant `edd/downloads` schema-1 WP_Query descriptor and generic capabilities. Missing/unsupported EDD fails closed for explicit sources; omitted generic CPT definitions retain behavior. Pro declares `edd-fields` only when the native APIs are available. One dynamic `gridmaster-pro/edd-price` block has mirrored PHP/editor attributes, both card whitelists, catalog and outline metadata. It is an optional field; toolbar quick-add is not required. Existing base field CSS is reused and conditionally enqueued.

Only public published non-password `download` posts reach native `edd_price`, `edd_has_variable_prices`, `edd_get_variable_prices` and `edd_price_range`. At most 200 variable options are processed; unsupported data or API failures provide an honest unavailable state. Native price HTML is allowlisted without IDs, links or scripts to avoid duplicate IDs and leaking actionable/private file URLs through formatting. Never call file/order/customer APIs.

## Acceptance

Dependency/version/edition guards; source and Builder gating; single/free/variable/default-option native API results; private/password/non-download refusal; empty/error/over-budget states; duplicate-grid-safe HTML; no checkout/file calls or unused cart assets; persisted/exported source data retained without Pro; both load orders and all six registration touchpoints. Use real WordPress/MySQL with explicit API doubles first, and record real EDD package/browser/version tests separately before vendor certification. No plugin is installed or activated on the owner site.

## Evidence

Official EDD 3.7.3 distribution inspected in memory from [WordPress.org](https://downloads.wordpress.org/plugin/easy-digital-downloads.3.7.3.zip), accessed 2026-11-29. `includes/download-functions.php` confirms native price/default-option/range functions, formatting filters and product-derived HTML IDs. [EDD price API](https://easydigitaldownloads.com/docs/edd_price/), [variable prices](https://easydigitaldownloads.com/docs/edd_get_variable_prices/) and [download object](https://easydigitaldownloads.com/docs/edd_download/) are documentation claims. This inspection is not runtime certification. [Milestone](../product-roadmap/milestones/GM-M08-edd-catalogues.md).

## Local evidence and remaining milestone

`node scripts/verify-edd-context.js` passes real-core source/query/REST/storage/block contracts with explicit EDD 3.7.3 and unsupported-4.0 API models. Native price functions are not substituted with Woo metadata; single/free/variable and native-option output, escaping, dependency/role visibility, option budget/API failure, no duplicate IDs and no cart/file calls are exercised. `node scripts/verify-edd-browser.js` passes actual unsaved Gutenberg insertion/inspector/source review/mobile using a client capability fixture. PHP/editor attributes and all six registration touchpoints pass; toolbar quick-add is optional for this secondary field.

The EDD 3.7.3 distribution was inspected in memory only. No EDD package, plugin activation or new test dependency was installed. Actual vendor execution, representative large catalogues, extension pricing/currency/tax, price-query strategy, native purchase actions and wider templates remain open. The existing read-more destination is used; checkout totals and protected-file delivery remain EDD-owned. Pro retains common advanced WP_Query features on the descriptor without advertising Woo price controls.


## Native EDD 3.7.3 backend and read-only repair guard

`GM_TEST_WOO=1 node scripts/verify-edd-native.js` loads a checksum-pinned official EDD 3.7.3 package only from a bounded temporary test-tree directory and disposable databases. No owner plugin installation/activation or source patch occurs. The runner explicitly reproduces EDD's normally earlier `plugins_loaded` singleton/component phase and uses its native **test/tool component-table helper**, without full activation/pages/uploads setup. Initial missing-version/component-table failures were fixture setup omissions, corrected without application/vendor patches.

Native source inspection and execution confirmed that `EDD_Download::get_default_price_id()` can update `_edd_default_price_id` when missing/invalid. Pro now temporarily short-circuits **only that key on the rendered download** during price probes/formatting, using the core metadata filter and `finally` restoration. The native in-memory fallback and native formatting remain; public rendering does not repair vendor data. Later legitimate updates, unrelated metadata and sibling products retain their normal hooks. This protects the known native repair; it is not a general side-effect sandbox for arbitrary third-party callbacks.

The UI's `native` value is now labeled “Store price display.” Native `edd_price` can use a configured positive default option or its lowest-price fallback; it should not be described as guaranteeing a particular purchase-form option. The persisted attribute/default/range behavior is unchanged. Entity normalization (`&#36;` versus `&#036;`) is compared as decoded text in tests, rather than treating equivalent currency markup as a failure.

Actual native tests cover single/free/range/default display, missing/invalid default immutability, restored hooks after formatter errors, euro/decimal settings, native price hydration, private/password/file boundaries and coexistence with existing Woo 11.3.1. Exact results are in the central execution log. Vendor browser/activation, paid extensions, broader versions, representative scale and price query/index/purchase work remain open.

## Price-query feasibility finding

Native single `edd_price` and serialized `edd_variable_prices` differ; native display/default-option/lowest-option semantics are not interchangeable. A range can overlap a product's minimum/maximum while matching none of its individual options. Do not implement “any option in range” with a single scalar meta query, serialized-string matching, Woo `_price`, or minimum/maximum overlap alone. Price filter/sort expansion still needs an explicit base-versus-displayed-price contract and a bounded index/query decision, with native price-filter/currency/extension eligibility and invalidation tests. No index or pricing query was silently introduced in this slice.

## Private file and media boundary — 2026-11-30

Native package inspection exposed remaining raw consumers of the non-underscore private `edd_download_files` key. The public policy and Pro older-Free fallback deny it case-insensitively. Pro automatic options, numeric bounds and runtime predicates decline private keys before SQL; unavailable scopes are not cached as successful counts. Video/poster custom-meta resolution and rendering honor the same boundary, with no fallback on a protected selection. Automatic post-format video delivery-attachment discovery is disabled for `download` posts while EDD is active or the file metadata still exists. Explicit public promotional fields/static URLs remain supported. No file/order/customer API is called.

Both existing video blocks retain all six registration touchpoints. Native EDD 3.7.3 fixtures include a DB-only private attachment canary; no physical file is uploaded. This intentionally tightens legacy exposure and preserves generic public metadata and unrelated videos. A separate existing gap was observed: an ordinary empty public video-lightbox still has a demonstration YouTube fallback. It is recorded for the honest-empty-state follow-up, not changed by this privacy fix.

The existing starter library now includes source-gated Pro download/job blueprints. It merges query/layout defaults while preserving existing restrictions and deliberately replaces card/filter composition when the user chooses Use Blueprint. Native source identity must already be selected through Content; unavailable dependencies, unsupported source schemas and missing capabilities disable application. No automatic save/source migration occurs. The six-preset registry verifier and unsaved actual Builder tests cover these compositions. Existing preset definitions retain their behavior.
