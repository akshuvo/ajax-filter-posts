# Roadmap implementation log — 2026-11-29

## Authority and sequence

The product owner authorized sequential implementation without per-milestone approval. Free `dev/f7c0421` (3.4.26) and Pro `main/bd8c23f` (1.2.5) were clean before work. No commit, push, release, dependency installation, theme/plugin toggle or existing grid/settings edit was performed. Runtime source files are loaded directly; no unverified build process was introduced.

| Milestone | Implementation | Verification / remaining gate |
| --- | --- | --- |
| GM-M00 | Discovery delivered; implementation authorized | Historical external research limitations remain recorded |
| GM-M01 | Implemented | Real WordPress Free/paired/Pro-only guard and live paired guest smoke; wider certification remains open |
| GM-M02 | Implemented | Real-DB numeric oracles through 100k posts, failure/budget/hierarchy/cache checks and browser recovery; wider certification remains open |
| GM-M03 | Implemented | Registry, source policy, portability and unsaved editor review locally verified; wider certification open |
| GM-M04 | Implemented locally | Native editor/cards/conditions/query/counts and ACF API fixtures pass; real ACF/version/host QA open |
| GM-M05 | Native CPT implementation locally verified | Coherent variation/count/card/price/action fixtures pass; broader versions, variable scale, display conversion and paid extensions remain uncertified |
| GM-M06 | Shared lifecycle/native preview slices locally implemented | Scoped mount/teardown, actual registered Gutenberg components, iframe, assets, CSS and Pro timer fixtures pass; broader vendor/theme QA open |
| GM-M15 | Diagnostics/current contracts/portable review locally implemented | Manager redaction, executable example, read-only review and unknown-data round trip pass; wider SDK/separate-site QA open |

These are working-tree implementations, not releases or blanket theme/integration certification. Individual briefs retain the unexecuted manual/version matrix. Continue from the resume checkpoint and current PRDs; do not repeat discovery or ask for another milestone approval.

## GM-M01 decisions and evidence

The first disposable WordPress run reproduced six failures: public/editor layout reads/lists, editor updates and password posts in public queries. Core layout REST now uses management permissions for reads, writes, revisions and autosaves. Nonces do not grant management-preview capability.

Public saved-grid state is bounded and bound to saved controls: taxonomy/include/exclude values, public meta fields/manual choices, sorts, search, numeric/date ranges and pagination. Fixed and archive searches cannot be replaced. Literal zero is retained. Missing sources or required advanced query providers fail closed, preserving stored data. Empty/inapplicable archive/related contexts give an honest error instead of all posts.

Context HMACs bind grid, definition and page state for 48 hours. Legacy attributes carry a separate form-stable integrity signature; old unsigned cached pages require refresh. Legacy static meta queries were never forwarded by that renderer and now fail closed with administrator migration guidance. Standard legacy aliases, HTML responses, hooks, valid saved values and nonce settings remain.

Final query invariants retain publication/password, configured type and page-size boundaries after GridMaster's query hook. Trusted WordPress/PHP query filters remain trusted code. Generic raw internal fields are hidden in text/image/badge/visibility/video/poster representations, including for logged-in editors. Native Woo getter-based blocks are retained. Public quick view/comparison reject nonpublic records.

Repeated server renders have unique wrapper/control IDs, radio groups and drawer/label targets. Saved numeric IDs, occurrence URL namespaces and events remain. Generated custom CSS/JS targets its placement. Arbitrary static IDs in author HTML, cached HTML copied without rerendering and every third-party builder cloning behavior are not certified by the server-render fix; GM-M06 retains those host checks.

## GM-M02 decisions and evidence

Free compiles a single-ID SQL projection through WP_Query filters, short-circuiting its execution and removing only pagination/offset. SQL aggregates retain saved constraints and sibling state, excluding the current runtime facet. No matched-catalogue ID list is materialized. Initial Free taxonomy options and Pro recounts use the same bounded term aggregate. Distinct ancestor counts include descendants without counting a post twice. Selected zero-count terms remain removable.

Budgets: at most 12 recount taxonomies, 1,000 terms per taxonomy and 10,000 hierarchy mapping edges. Initial options may retain another 100 selected-zero terms. Invalid/cyclic/filtered-out hierarchy parents, failed queries and unsupported sources produce unavailable options/counts. The frontend hides stale counters, keeps existing cards/choices usable, and announces a localized notice. Failed/partial counts never enter shared transients.

Auto metadata options, numeric bounds and Woo price bounds use saved query/sibling scope rather than all published records. Both explicit numeric bounds avoid discovery. Swatches use their configured taxonomy; arbitrary taxonomy fallback and fabricated preview counts are removed. No saved definitions are rewritten.

Transient keys include compiled SQL, viewer, locale, currency, explicit runtime/config and generation. Integrity-token expiry/signature is excluded from content identity. Existing TTL/opt-out, wishlist/personalized bypass and metadata/stock/term invalidation remain. Request term/bounds memoization uses WordPress generations. Extension access/context must be declared; SQL cannot represent access applied only in post-result filters or non-SQL providers. Use `gridmaster_sql_scope_supported` to decline unsafe aggregation. No generic membership, multilingual or multicurrency certification is implied.

## Local benchmark

`GM_TEST_SCALE=100,10000,100000 node scripts/verify-public-contracts.js` uses only newly created disposable databases. Existing core is booted directly, with separate content/MU paths, no owner drop-ins, blocked HTTP/mail and hard rewrite writes disabled. Shutdown drops only the random database it created. No fixtures are inserted into the owner's site.

Seven samples per case; cold means application object/transient cache cold, not disk/InnoDB cold. An independent arithmetic oracle checks two facets with static taxonomy/meta restrictions and with broad selections. Offset is intentionally outside the facet universe. PHP reports 8.4.11; core reports WordPress 7.1.5. This is one local host, a small term/hierarchy fixture and coarse PHP allocator measurement, not an SLA or complete supported-version benchmark.

| Posts | Case | Final cold p50 / p95 ms | Warm p50 / p95 ms | Cold SQL queries | Count JSON bytes |
| ---: | --- | --- | --- | ---: | ---: |
| 100 | Restricted | 1.38 / 1.54 | 0.28 / 0.31 | 11 | 166 |
| 100 | Broad | 1.12 / 1.30 | 0.18 / 0.20 | 9 | 170 |
| 10,000 | Restricted | 38.52 / 47.56 | 1.40 / 1.49 | 11 | 172 |
| 10,000 | Broad | 32.48 / 32.99 | 0.38 / 0.51 | 9 | 178 |
| 100,000 | Restricted | 392.23 / 396.40 | 1.31 / 1.68 | 11 | 175 |
| 100,000 | Broad | 324.43 / 327.14 | 0.88 / 0.91 | 9 | 182 |

The prior broad 100k path measured p50/p95 406.23/429.77 ms, 12 SQL queries and 67,190,784 bytes of allocator peak growth. The final path measured no additional allocator growth at its measurement granularity; that does not mean zero memory use. Local implementation budgets of cold p95 under 500 ms and warm p95 under 5 ms passed these fixtures. They remain proposals for broader release budgets. Narrow-query timing did not improve reliably; additional safety/context/metadata work has a cost. SQL scanning still scales with catalogue size; arbitrary joins/search, high-cardinality customer taxonomies, Woo sale-ID APIs and existing bounded SKU truncation require their later audits.

## GM-M03 — small source manifests and existing Builder

`Source_Registry` describes current WP_Query sources separately from page-builder host loaders. WordPress and Woo identities are Free-owned; availability probes are lazy, private and safe on failure. Pro enhances capabilities on those identities after its modules load. Pro’s priority-10 initialization retains one deferred retry when Free is loaded but not ready, and completed initialization is idempotent. Both frontend orders and missing-Free guard pass real-core tests; admin/license activation remains uncertified.

Manager REST and inline metadata add safe descriptors. Omitted saved identities remain omitted; Builder infers a label for display only. Explicit schema-1 sources validate dependency, post types, facet capabilities and advanced/Woo constraints before rendering. Unknown or incompatible sources preserve data and fail closed. Existing registry/filter/query APIs remain; this does not dispatch custom result providers or discover typed fields.

The existing Content card gains a source selector and WordPress Modal review. Review lists incompatible filters, nested known card elements, taxonomies and query/sort settings. Users can keep the source or download the complete original draft in the existing import format. Apply changes only identity and required post types; other constraints/cards/unknown premium keys are retained for explicit review. Unavailable controls have guidance. Relevant taxonomies and loaded facet/sort/card choices are gated; Free Woo basic fields remain Free. Cross-source blueprints require changing the source first. Generic Gutenberg insertion remains governed by its own registrations; source capabilities are not content authorization.

Source checks cover duplicate/invalid/late registration, sanitized projections, private probe failures, unsupported schemas, unknown source restoration and save/export/import/duplication. The browser fixture uses actual paired editor assets and unsaved in-memory data; grid writes are blocked. It covers review, original JSON download, keyboard focus, 375px, Woo choices and synthetic inactive/unknown descriptors without toggling any dependency.

## GM-M04 — publication and existing consumers implemented locally

The existing Content tab now stages/publishes per-grid native/ACF definitions via manager-only `POST /fields/validate`. Cancel/unmount aborts validation; draft edits cannot invalidate already published definitions. Unknown schemas are retained rather than downgraded. Existing post-meta/image/badge blocks gain optional `fieldId` with retained unavailable references and searchable choices for larger lists; their PHP/editor schemas, whitelist, catalog, outline and primary quick-add registration checks pass.

Initial, unsaved preview and public REST rendering resolve one result batch and pass definitions/values in server-only block context. Typed conditions distinguish zero/false/missing and refuse unpublished references. Images use bounded attachment/parent hydration; private/password parents and non-image attachments are excluded. Explicit URL images are not a protected-file delivery mechanism. Native raw-key formatting remains unchanged.

The ACF adapter loads only selected definitions without values, checks the public storage name and supported post-meta type, memoizes schema and reads raw API values. Missing ACF is a per-field unavailable state, allowing native mappings to continue. Repeater/relationship/multiple/custom storage is unsupported. Real ACF versions are **not certified**; API doubles exercise these contracts.

Pro typed facets use read-adapted `field_id` mappings. Scalar choices/booleans have explicit allowed values; false matches empty-string/zero storage. Numeric input and stored values are guarded against SQL coercion; typed numeric comparisons use `DECIMAL(30,8)` rather than legacy two-decimal casts. Dates/images/complex and empty-choice filtering remain unavailable. Field sorting has an ID tie-breaker and excludes missing/invalid numeric storage, as the UI explains. Query read adaptation leaves saved config and original context signatures intact. [PRD 0007](../prd/0007-published-typed-fields.md) owns the final contract.

## GM-M05 — native CPT commerce implementation

`GM_TEST_WOO=1 node scripts/verify-public-contracts.js` loads the existing Woo 11.3.1 package only into disposable databases. Free owns catalogue/search visibility and the global stock option across v2/legacy paths. Basic Free price/cart render through their historical Pro-prefixed registrations. Simple Ajax requires native availability; variable/grouped/external retain native selection/destinations and unknown types use details. Public REST does not grant preview-only behavior. Nonproducts/private/password contexts cannot fabricate product fields.

Pro uses native CPT lookup min/max/rating/popularity sort keys and stable IDs; SQL sale EXISTS includes published child sales without collecting catalogue IDs. Real zero/future/active/variable sales pass. A reproduced Woo 11.3.1 zero-sale lookup/getter mismatch is handled by a bounded active-sale predicate without modifying Woo. Time-sensitive sale recounts bypass transient caching. Backorders follow native availability, stored-price comparisons keep four decimals, and zero-only bounds are real/disabled. Zero price constraints require a configured public price control.

Legacy/default matching remains `parent`. Opt-in `variation` requires the native dependency, shared card-context API, default product-only query and at most eight global attribute selections. One published, priced, in-stock/backorder child must match all attributes/price/sale state; native Any choices are resolved. The same predicate constrains candidate counts, bounds and sort. Page-batched server-only context drives matching native prices/images/selection links; eight uncached children require four hydration SQL queries. Protected image parents are excluded. Unmapped visibility/purchasability/price callbacks and regenerating native indexes disable the capability. Unsupported contexts/static conjunctions refuse execution; conflicting ordinary choices yield no matching child.

Filters/sorts explicitly use stored store-currency amounts before display tax/currency adjustment; facets state this policy. Native Woo card APIs handle display tax and currency. Arbitrary exchange-rate/personalized display-price filtering is not claimed. Missing review/brand/SKU/stock/timer data never receives fabricated server values. Variable countdowns use one conditional page aggregate rather than per-card child hydration. Editor wireframes remain separate from real server data.

See [PRD 0008](../prd/0008-woocommerce-catalogue-parity.md) and Pro ADR 0003. Wider host/version/large-variable-catalogue/paid-extension certification remains open; native query tests never mutate a real cart or existing owner product/settings.

## GM-M06 — shared lifecycle and native previews locally implemented

`gridmasterInit(root = document)` now initializes the root/descendant placements and prunes disconnected controllers; repeated calls refresh current controllers. `gridmasterDestroy(root = document)` tears down only the specified placements, aborting requests, cancelling input/media timers, removing handlers/observers, pausing media, closing drawer state and releasing namespace ownership. Replaced inner roots receive a new controller; remount radio namespaces do not accumulate. Existing aliases/events remain.

The builder bridge registers Elementor readiness once (native and jQuery events), scopes host calls to their placements, and observes at most 32 identified canvases instead of document.body. Added grids mount once; removed placements tear down; unrelated card/editor mutations do not reinitialize grids. Page hide disconnects observers; persisted page show reconnects. Shared browser fixtures use real DOM and controlled intersection observer scheduling plus synthetic host hooks; they are not actual Elementor/Beaver/editor certification. Installed host/theme packages remain separate evidence. [PRD 0009](../prd/0009-host-lifecycle-and-compatibility.md) owns remaining asset/native-host/theme slices.

Native embed requests now abort on replacement/unmount and refresh only their own placement. Their validated block placement IDs prevent duplicate generated wrapper/filter IDs across separate REST responses. A real-core legacy fixture reproduced an empty embed: the v2 fallback captured echoes but discarded the shortcode renderer’s returned HTML. It now retains both forms of output, releases its output buffers/recursion guard on failure, and preserves public/password visibility. Legacy fallback rendering also receives the optional host identity through an additive fourth shortcode-callback argument; ordinary shortcode content/tag behavior and occurrence identities remain unchanged. Captured old roots are destroyed on preview replacement. Styles are URL-validated and deduplicated by normalized URL; timers and focus-return handlers clean up. Iframes without an already loaded runtime remain styled/static, with no parent-window controller fallback or arbitrary script injection.

Embed manifests capture each render's enqueue calls independently, recursively resolve native dependencies/versions and restore original page queues in finally. A real-core fixture reproduced the old second-render omission; deterministic feature/dependency manifests and unrelated queue preservation now pass. Script URL manifests do not include executable inline localizations.

Pro countdowns share one ticking interval, consume mounted/destroyed events, clean detached legacy nodes, retain siblings and remount, and avoid initially expired timer leaks. Hidden carousel/reel behavior is covered separately by controlled media fixtures. Storefront page geometry plus synthetic reset/RTL CSS tests pass eight direction/viewport cases and outside-form isolation. A 340px container retains authored viewport columns (~97px cards), with no overflow; container-based breakpoints remain an explicit future product decision.

## GM-M15 — independent read-only diagnostics slice

The native Tools → Site Health → Info screen now has a manager-only GridMaster section with fourteen allowlisted version/API/source readiness fields. It never collects saved definitions, field values, arbitrary source labels/probes, SQL, paths, URLs, user/customer/license data or tokens. Native Site Health supplies styled keyboard/copy UI. Only this section is covered by GridMaster redaction; other core/plugin report sections have their own data policies. [PRD 0010](../prd/0010-read-only-site-health-diagnostics.md).

Ten real-core checks per applicable mode cover guests/editors/managers, native copy formatting, private canaries, absent/native Woo, paired/reverse readiness and no mutation/grid/postmeta SQL. Native live Site Health keyboard/copy/mobile checks pass. This slice is independent of the two-adapter SDK gate; broader SDK/separate-site certification remains open. Current-contract examples and read-only portable review are implemented below.

The [current developer guide](../developer-contracts.md) and executable schema-1 descriptor example run unchanged in present/absent public-CPT, Free/paired/reverse and missing-Free fixtures. This documents existing WP_Query contracts; it does not introduce speculative custom-result/field SDKs.

The import modal now reviews dependencies through manager-only read-only `POST /grids/import/validate` before a separate Import action. Source/schema/public type, typed query/card/condition references, facets/blocks and advanced providers produce advisory issues while the original JSON remains intact. Limits: 5 MiB, 100 entries, structural depth 32, 1,000 inspected card blocks per export and 1,000 filters per grid. Excessive block cardinality is rejected before parsing. Existing import/export remain compatible; unavailable premium/source/card definitions round-trip through a real disposable database unchanged. [PRD 0011](../prd/0011-portable-definition-review.md).

Malformed entry/configuration/card data disables UI import because the older importer would skip or replace it; availability warnings still permit valid data preservation. The modal handles malformed JSON, read failures, oversized files, loading, inline warnings/errors, keyboard focus trap/restore, mobile, stale edit/close abort and separate write status. Pending writes cannot be presented as canceled. A 30-second client timeout reports an unconfirmed result and instructs checking All Grids before retry; no automatic retry occurs. Browser tests intercept every actual import write before the owner server. Two-site agency/paid-vendor certification remains open.

GM-M07–14 vendor adapters remain unimplemented: their exact multilingual/EDD/WPJM/LMS/events/membership/custom-field/property dependencies are not installed here. No dependency was fetched/activated to fabricate certification. The custom-result framework and dependent facets retain their documented use-case gates. Continue useful independent work under standing authorization; do not label unmet vendor gates as completed milestones.

## Verification commands and results

- `node scripts/verify-public-contracts.js`: 218 Free checks, 258 paired checks, 257 reverse-order checks and Pro-only dependency guard passed; real WordPress/MySQL, disposable databases.
- Latest scale command after GM-M05 query changes: 162 Free / 334 paired / 202 reverse-order checks plus Pro-only guard passed, including 132 cold/primed/warm arithmetic oracle checks. Bulk seed SQL is followed by explicit recount-generation invalidation for each size; the prime and every warm result must match the cold arithmetic oracle. A reproducible legacy-reference run uses `GM_TEST_BASELINE=1` with the same scale command; that materializing plan exists only in tests.
- `node scripts/verify-public-browser.js`: live paired guest filtering, sibling isolation, invalid state, request failure/card preservation, retry, count outage/recovery, repeated IDs, Woo and mobile smoke passed on the existing demo pages. Failure/limited-count responses are deliberately intercepted in the browser; normal successful requests use the real site.
- `node scripts/verify-fields-browser.js`: native publication, protected-key error, real block insertion/picker, server preview, unpublication/reference retention, mobile form and purchase interception passed; zero grid writes.
- `GM_TEST_WOO=1 node scripts/verify-public-contracts.js`: additionally 232 Woo-Free / 319 Woo-paired (including the index-regeneration guard, embed and diagnostic cases) checks passed using Woo 11.3.1. No plugin activation or owner-store mutation.
- `node scripts/verify-source-builder.js`: legacy inference, capabilities, taxonomy/card review, cancel and immutable preservation passed.
- `node scripts/verify-source-browser.js`: unsaved paired editor source workflow passed; zero grid writes.
- `node scripts/verify-lifecycle-browser.js`: nine real-DOM mount/removal/abort/debounce/rebind/sibling/remount scenarios passed; controlled intersection observer scheduling prevents unrelated automatic paging.
- `node scripts/verify-embed-browser.js`: actual registered native block/provider/list plus iframe fixture passed repeated IDs, two aborted requests, scoped cleanup and styled static iframe isolation.
- `node scripts/verify-countdown-browser.js`: shared clock, sibling isolation, detached/destroyed cleanup, expired text and remount passed.
- `node scripts/verify-media-lifecycle-browser.js`: hidden/revealed carousel clocks, explicit pause retention, reel playback and teardown passed.
- `node scripts/verify-theme-browser.js`: existing Storefront page plus synthetic reset/RTL/eight viewport cases, outside-form style equality and constrained host geometry passed.
- `node scripts/verify-diagnostics-browser.js`: native Site Health keyboard/copy/mobile passed.
- `node scripts/verify-import-review-browser.js`: actual review plus retained JSON, keyboard/mobile/file errors, stale cancellation, blocked write and unconfirmed timeout passed; no owner import.
- `node scripts/verify-builder-bridge-browser.js`: one host-hook registration, scoped canvas observation/removal/mount, ignored unrelated mutations and preview navigation interception passed; synthetic host hooks, not vendor editor certification.
- `node scripts/verify-multigrid-url-history.js`: 12 passed (offline history/drawer/race controls).
- `node scripts/verify-meta-facets.js`: 9 passed, including stale-count outage/recovery.
- `node scripts/verify-starter-blueprints.js`: 4 blueprints, 25 blocks and 12 facets passed, plus all six registration touchpoints for modified card renderers.
- `php tests/gm2-storage/run.php`: 4 suites / 83 assertions passed.
- `php tests/test_custom_code.php`: 8 passed.
- Companion commands `php ../gridmaster-pro/tests/test_meta_facets.php`, `php ../gridmaster-pro/tests/test_facet_recounter_cache.php`, `php ../gridmaster-pro/tests/test_sku_search_toggle.php`, `php ../gridmaster-pro/tests/test_quote_submission.php` and `php ../gridmaster-pro/tests/test_quote_inbox.php`: 24 / 30 / 13 / 21 / 22 passed. A mistyped SKU test filename was corrected and all seven PHP suites were rerun with failure propagation; no missing command is counted as a pass.
- Modified/new PHP `php -l`, modified/new JS `node --check`, and both `git diff --check` checks passed in the final verification run.

Final parser checks cover Free 36 PHP / 21 JS and Pro 13 PHP / 2 JS files. All pass. Changed Markdown fence/link checks cover Free 32 documents / 356 local links and Pro 10 documents / 71 local links. Both tracked diff checks and every untracked file whitespace check pass (no-index difference status alone is not a whitespace failure). The exact changed-file manifest is appended below. Earlier characterization failures were corrected; they are not presented as passing verification.

## Remaining verification and compatibility

No live Free-only toggle, supported-version matrix, saved full-post/FSE editor session, screen reader, full theme/builder matrix, multilingual/currency/membership product, owner-store or subscription-extension catalogue, external mail/purchase/license operation or 1,000-term customer benchmark was performed. The real-DB hierarchy oracle covers a parent/child post assigned to both; very deep/wide trees are bounded rather than performance-certified. Existing arbitrary post-processing access filters must decline SQL scopes; future native access adapters remain required. Existing settings/grids were not used as mutable fixtures.

All six card registration steps were checked: PHP/editor registration/schema, Free and Pro allowed lists, inserter catalog, outline metadata and primary image/video quick-add. The missing featured-image catalog entry was added. Other registrations/schema remained intact. Actual post-meta insertion and native embed components pass unsaved browser fixtures. Saving a post/full FSE screen and insertion of every modified card remain open certification.

## Resume checkpoint

GM-M01–04, scoped native CPT GM-M05, shared lifecycle/native-preview GM-M06 and the independent GM-M15 diagnostics/current-contract/portable-review slices are locally implemented; broader vendor/version/theme certification remains open. Read PRDs 0008–0011 before editing. Available host packages can support future disposable vendor fixtures, but installed presence and synthetic events are not certification. Next roadmap adapter work requires exact multilingual/EDD/WPJM/LMS/event/member packages; none was installed or toggled. Current native/portable code is verified locally; remaining work is actual vendor fixtures/version certification and the next dependency-backed adapter without per-milestone approval. Preserve all changes and never commit/push/release or mutate owner grids/dependency states as incidental QA.

Both repositories were reviewed separately for public-input and saved-query boundaries, SQL scope/count/cache behavior, unavailable providers, field disclosure, source-change preservation, instance isolation and unintended edits. Final review added explicit rejection of a declared taxonomy capability without a loaded handler. No new issue was left with a known failing executed test. Broader version/host/access/multilingual/ACF certification remains open; passing the local pair is not a support promise.

No commits, pushes, tags, releases, dependency installs or plugin/theme state changes occurred. Existing saved grids/settings were not modified. Database fixtures and timezone/batch tests write only to the runner-created random database, which its shutdown hook removes. Live browser requests may perform WordPress’s normal authentication/runtime-cache writes; this is not a claim of zero database writes during read-only browser use.


## Exact working-tree change manifest

These paths include all preserved sequential implementation changes; no staged changes, commits or release actions are implied.

### Free — 93 files

- [admin/assets/admin.css](../../admin/assets/admin.css)
- [admin/assets/builder.js](../../admin/assets/builder.js)
- [admin/assets/import-review.js](../../admin/assets/import-review.js)
- [admin/views/builder.php](../../admin/views/builder.php)
- [admin/views/my-grids.php](../../admin/views/my-grids.php)
- [ajax-filter-posts.php](../../ajax-filter-posts.php)
- [assets/blocks/editor.js](../../assets/blocks/editor.js)
- [assets/css/frontend-v2.css](../../assets/css/frontend-v2.css)
- [assets/integrations/builder-preview.js](../../assets/integrations/builder-preview.js)
- [assets/js/frontend-v2.js](../../assets/js/frontend-v2.js)
- [docs/adr/0007-public-runtime-boundary.md](../../docs/adr/0007-public-runtime-boundary.md)
- [docs/adr/0008-small-content-source-manifests.md](../../docs/adr/0008-small-content-source-manifests.md)
- [docs/adr/0009-published-field-boundary.md](../../docs/adr/0009-published-field-boundary.md)
- [docs/adr/README.md](../../docs/adr/README.md)
- [docs/architecture.md](../../docs/architecture.md)
- [docs/developer-contracts.md](../../docs/developer-contracts.md)
- [docs/examples/post-backed-source.php](../../docs/examples/post-backed-source.php)
- [docs/free-pro-compatibility.md](../../docs/free-pro-compatibility.md)
- [docs/integrations.md](../../docs/integrations.md)
- [docs/prd/0005-public-grid-contracts.md](../../docs/prd/0005-public-grid-contracts.md)
- [docs/prd/0006-content-source-manifests.md](../../docs/prd/0006-content-source-manifests.md)
- [docs/prd/0007-published-typed-fields.md](../../docs/prd/0007-published-typed-fields.md)
- [docs/prd/0008-woocommerce-catalogue-parity.md](../../docs/prd/0008-woocommerce-catalogue-parity.md)
- [docs/prd/0009-host-lifecycle-and-compatibility.md](../../docs/prd/0009-host-lifecycle-and-compatibility.md)
- [docs/prd/0010-read-only-site-health-diagnostics.md](../../docs/prd/0010-read-only-site-health-diagnostics.md)
- [docs/prd/0011-portable-definition-review.md](../../docs/prd/0011-portable-definition-review.md)
- [docs/prd/README.md](../../docs/prd/README.md)
- [docs/product-roadmap/01-current-product-audit.md](../../docs/product-roadmap/01-current-product-audit.md)
- [docs/product-roadmap/07-theme-compatibility.md](../../docs/product-roadmap/07-theme-compatibility.md)
- [docs/product-roadmap/08-page-builder-compatibility.md](../../docs/product-roadmap/08-page-builder-compatibility.md)
- [docs/product-roadmap/12-development-roadmap.md](../../docs/product-roadmap/12-development-roadmap.md)
- [docs/product-roadmap/13-research-sources.md](../../docs/product-roadmap/13-research-sources.md)
- [docs/product-roadmap/15-implementation-log.md](../../docs/product-roadmap/15-implementation-log.md)
- [docs/product-roadmap/README.md](../../docs/product-roadmap/README.md)
- [docs/product-roadmap/milestones/GM-M01-public-contracts-and-safety.md](../../docs/product-roadmap/milestones/GM-M01-public-contracts-and-safety.md)
- [docs/product-roadmap/milestones/GM-M02-bounded-facet-counts.md](../../docs/product-roadmap/milestones/GM-M02-bounded-facet-counts.md)
- [docs/product-roadmap/milestones/GM-M03-integration-readiness.md](../../docs/product-roadmap/milestones/GM-M03-integration-readiness.md)
- [docs/product-roadmap/milestones/GM-M04-typed-native-acf-fields.md](../../docs/product-roadmap/milestones/GM-M04-typed-native-acf-fields.md)
- [docs/product-roadmap/milestones/GM-M05-woocommerce-catalogue-parity.md](../../docs/product-roadmap/milestones/GM-M05-woocommerce-catalogue-parity.md)
- [docs/product-roadmap/milestones/GM-M06-host-compatibility.md](../../docs/product-roadmap/milestones/GM-M06-host-compatibility.md)
- [docs/product-roadmap/milestones/GM-M15-developer-diagnostics.md](../../docs/product-roadmap/milestones/GM-M15-developer-diagnostics.md)
- [docs/product-roadmap/milestones/README.md](../../docs/product-roadmap/milestones/README.md)
- [docs/testing.md](../../docs/testing.md)
- [inc/Blocks.php](../../inc/Blocks.php)
- [inc/Commerce/Woo_Catalog.php](../../inc/Commerce/Woo_Catalog.php)
- [inc/Diagnostics/Site_Health.php](../../inc/Diagnostics/Site_Health.php)
- [inc/Engine/Grid_Renderer.php](../../inc/Engine/Grid_Renderer.php)
- [inc/Engine/Query_Builder.php](../../inc/Engine/Query_Builder.php)
- [inc/Engine/Runtime_Policy.php](../../inc/Engine/Runtime_Policy.php)
- [inc/Facets/Filter_Registry.php](../../inc/Facets/Filter_Registry.php)
- [inc/Facets/Handlers/Taxonomy_Checkbox.php](../../inc/Facets/Handlers/Taxonomy_Checkbox.php)
- [inc/Facets/Handlers/Taxonomy_Dropdown.php](../../inc/Facets/Handlers/Taxonomy_Dropdown.php)
- [inc/Facets/Handlers/Taxonomy_Radio.php](../../inc/Facets/Handlers/Taxonomy_Radio.php)
- [inc/Facets/Handlers/Taxonomy_Tabs.php](../../inc/Facets/Handlers/Taxonomy_Tabs.php)
- [inc/Facets/Term_Options.php](../../inc/Facets/Term_Options.php)
- [inc/Fields/Published_Fields.php](../../inc/Fields/Published_Fields.php)
- [inc/Integrations/Embed_Helper.php](../../inc/Integrations/Embed_Helper.php)
- [inc/REST/Grids_Controller.php](../../inc/REST/Grids_Controller.php)
- [inc/REST/Layouts_Controller.php](../../inc/REST/Layouts_Controller.php)
- [inc/Shortcode.php](../../inc/Shortcode.php)
- [inc/Sources/Source_Registry.php](../../inc/Sources/Source_Registry.php)
- [inc/Storage/Import_Review.php](../../inc/Storage/Import_Review.php)
- [inc/Storage/Layout_CPT.php](../../inc/Storage/Layout_CPT.php)
- [scripts/verify-builder-bridge-browser.js](../../scripts/verify-builder-bridge-browser.js)
- [scripts/verify-countdown-browser.js](../../scripts/verify-countdown-browser.js)
- [scripts/verify-diagnostics-browser.js](../../scripts/verify-diagnostics-browser.js)
- [scripts/verify-embed-browser.js](../../scripts/verify-embed-browser.js)
- [scripts/verify-fields-browser.js](../../scripts/verify-fields-browser.js)
- [scripts/verify-import-review-browser.js](../../scripts/verify-import-review-browser.js)
- [scripts/verify-lifecycle-browser.js](../../scripts/verify-lifecycle-browser.js)
- [scripts/verify-media-lifecycle-browser.js](../../scripts/verify-media-lifecycle-browser.js)
- [scripts/verify-meta-facets.js](../../scripts/verify-meta-facets.js)
- [scripts/verify-multigrid-url-history.js](../../scripts/verify-multigrid-url-history.js)
- [scripts/verify-public-browser.js](../../scripts/verify-public-browser.js)
- [scripts/verify-public-contracts.js](../../scripts/verify-public-contracts.js)
- [scripts/verify-source-browser.js](../../scripts/verify-source-browser.js)
- [scripts/verify-source-builder.js](../../scripts/verify-source-builder.js)
- [scripts/verify-starter-blueprints.js](../../scripts/verify-starter-blueprints.js)
- [scripts/verify-theme-browser.js](../../scripts/verify-theme-browser.js)
- [tests/gm2-storage/run.php](../../tests/gm2-storage/run.php)
- [tests/public-contracts/acf-fixtures.php](../../tests/public-contracts/acf-fixtures.php)
- [tests/public-contracts/developer-example-fixtures.php](../../tests/public-contracts/developer-example-fixtures.php)
- [tests/public-contracts/diagnostics-fixtures.php](../../tests/public-contracts/diagnostics-fixtures.php)
- [tests/public-contracts/embed-fixtures.php](../../tests/public-contracts/embed-fixtures.php)
- [tests/public-contracts/field-fixtures.php](../../tests/public-contracts/field-fixtures.php)
- [tests/public-contracts/import-review-fixtures.php](../../tests/public-contracts/import-review-fixtures.php)
- [tests/public-contracts/no-content/uploads/wc-logs/.htaccess](../../tests/public-contracts/no-content/uploads/wc-logs/.htaccess)
- [tests/public-contracts/no-content/uploads/wc-logs/index.html](../../tests/public-contracts/no-content/uploads/wc-logs/index.html)
- [tests/public-contracts/run.php](../../tests/public-contracts/run.php)
- [tests/public-contracts/typed-query-fixtures.php](../../tests/public-contracts/typed-query-fixtures.php)
- [tests/public-contracts/woo-fixtures.php](../../tests/public-contracts/woo-fixtures.php)
- [tests/public-contracts/woo-variation-fixtures.php](../../tests/public-contracts/woo-variation-fixtures.php)
- [tests/test_custom_code.php](../../tests/test_custom_code.php)

### Pro — 26 files

- [assets/css/modules/facets.css](../../../gridmaster-pro/assets/css/modules/facets.css)
- [assets/js/modules/countdown.js](../../../gridmaster-pro/assets/js/modules/countdown.js)
- [assets/js/pro-blocks-editor.js](../../../gridmaster-pro/assets/js/pro-blocks-editor.js)
- [docs/adr/0003-native-woo-query-and-card-context.md](../../../gridmaster-pro/docs/adr/0003-native-woo-query-and-card-context.md)
- [docs/adr/README.md](../../../gridmaster-pro/docs/adr/README.md)
- [docs/architecture.md](../../../gridmaster-pro/docs/architecture.md)
- [docs/free-pro-compatibility.md](../../../gridmaster-pro/docs/free-pro-compatibility.md)
- [docs/integrations.md](../../../gridmaster-pro/docs/integrations.md)
- [docs/prd/0004-bounded-contextual-counts.md](../../../gridmaster-pro/docs/prd/0004-bounded-contextual-counts.md)
- [docs/prd/README.md](../../../gridmaster-pro/docs/prd/README.md)
- [docs/product-roadmap-architecture-audit.md](../../../gridmaster-pro/docs/product-roadmap-architecture-audit.md)
- [docs/roadmap-execution-2026-11-29.md](../../../gridmaster-pro/docs/roadmap-execution-2026-11-29.md)
- [docs/testing.md](../../../gridmaster-pro/docs/testing.md)
- [gridmaster.php](../../../gridmaster-pro/gridmaster.php)
- [inc/Blocks/Pro_Blocks.php](../../../gridmaster-pro/inc/Blocks/Pro_Blocks.php)
- [inc/Facets/Facet_Recounter.php](../../../gridmaster-pro/inc/Facets/Facet_Recounter.php)
- [inc/Facets/Meta_Filter_Facet.php](../../../gridmaster-pro/inc/Facets/Meta_Filter_Facet.php)
- [inc/Facets/Meta_Range_Facet.php](../../../gridmaster-pro/inc/Facets/Meta_Range_Facet.php)
- [inc/Facets/Multi_Select_Facet.php](../../../gridmaster-pro/inc/Facets/Multi_Select_Facet.php)
- [inc/Facets/Woo_Facets.php](../../../gridmaster-pro/inc/Facets/Woo_Facets.php)
- [inc/Query/Pro_Query.php](../../../gridmaster-pro/inc/Query/Pro_Query.php)
- [inc/Query/Woo_Lookup.php](../../../gridmaster-pro/inc/Query/Woo_Lookup.php)
- [inc/Query/Woo_Variations.php](../../../gridmaster-pro/inc/Query/Woo_Variations.php)
- [tests/test_facet_recounter_cache.php](../../../gridmaster-pro/tests/test_facet_recounter_cache.php)
- [tests/test_meta_facets.php](../../../gridmaster-pro/tests/test_meta_facets.php)
- [tests/test_recount_scale.php](../../../gridmaster-pro/tests/test_recount_scale.php)
