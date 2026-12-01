# Roadmap implementation log — through 2026-11-30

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
| GM-M07 | Persistence/query mappings/authored labels/locale messages locally implemented | API-double boundaries pass; actual vendors, arbitrary card translation, TranslatePress/currency and wider QA open |
| GM-M08 | EDD source/native price card/starter and privacy boundaries locally implemented | Pinned official 3.7.3 backend and unsaved editor evidence; price queries/purchase actions and broader certification remain open |
| GM-M09 | Public jobs/source/card/fixed queries/visitor filters/starter locally implemented | Pinned official 2.4.12 backend, native-response Chromium and unsaved Builder evidence; application actions and broader certification remain open |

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

GM-M07 language persistence now has a bounded implementation (see the latest section below). Full multilingual certification and GM-M08–14 native vendor adapters remain open: their exact multilingual/EDD/WPJM/LMS/events/membership/custom-field/property dependencies are not installed here. No dependency was fetched/activated to fabricate certification. The custom-result framework and dependent facets retain their documented use-case gates. Continue useful independent work under standing authorization; do not label unmet vendor gates as completed milestones.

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


## Earlier working-tree change manifest (before external head advance)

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

## GM-M07 — public catalogue language persistence, latest continuation

The status request was answered while continuing under standing implementation authorization. [PRD 0012](../prd/0012-public-catalogue-language-context.md) owns this partial milestone. No full multilingual/vendor compatibility claim is made.

Free now resolves configured Polylang/WPML language context without accepting user/locale/currency switches. Modern wrappers/REST and legacy signed attributes preserve server-issued, viewer-bound, 48-hour integrity. The viewer ID is never transported. Guests cannot replay a manager's language preview token; arbitrary/all/inactive/expired/changed contexts fail before public catalogue work. Legacy cached plans lacking language need refresh when a dependency is active. Per-query Polylang arguments avoid internal global mutation. WPML scopes restore with version-aware behavior even on nested callback failures.

Post queries, SQL projections, term metadata/options and Pro recount cache identity retain language. Copied foreign-language runtime terms are rejected rather than discarded; saved restrictions remain unchanged. Pro bounded SKU/text candidate queries now retain language filters before the union. Existing candidate/count budgets and ordinary no-dependency behavior remain. No new card block or registration was changed.

Executed verification:

- `node scripts/verify-language-context.js`: Polylang, WPML 4 and WPML 5 **API doubles**, each with real WordPress/MySQL: Free **265**, paired **309**, reverse **308**, plus Pro-only guard, all passing. Covers English/French/Arabic SQL/cards/terms/counts, integrity/viewer replay/expiry, legacy form/render path, SKU candidates, URL hydration, nested restoration and unchanged saved definitions. No actual vendor plugin was installed/loaded.
- `GM_TEST_WOO=1 node scripts/verify-public-contracts.js`: Free **223**, paired **263**, reverse **262**, Woo Free **237**, Woo paired **324**, plus Pro-only guard; all passed. Native Woo 11.3.1; eight children hydrate in four queries.
- `node scripts/verify-multigrid-url-history.js`: **13** passed, including signed per-placement language transport through Back/Forward and unchanged language/campaign/hash URLs. Meta JS **9**, source Builder and four starter blueprints/six card touchpoints pass.
- PHP storage **83 assertions**, custom code **8**, Pro metadata **24**, recount **30**, SKU **13** pass. The first metadata run exposed a missing helper include when REST loads independently of the plugin bootstrap; the explicit local include fixed it, and the suite was rerun successfully.
- Chromium language and public-browser suites pass: language payload/error recovery retains cards, ends loading and preserves URL state. Existing lifecycle **9 scenarios/3 requests**, native unsaved embed (**2 aborts/3 mounts/3 destroys**) and Pro countdown lifecycle also pass. The first language-browser test incorrectly expected an `aria-busy` attribute; corrected to assert the actual loading class and opacity contract.

Remaining GM-M07: real package/version, hidden-language and request-timing fixtures; domain/subdirectory/cookie modes; full saved post/term and include/exclude mappings; authored-label translation; per-language frontend/ARIA messages; vendor-backed legacy HTTP; TranslatePress fragment translation; currency extensions and full RTL/screen-reader QA. Vendor-configured content fallback policy remains vendor-owned. This language boundary does not replace access-control adapters.

Next native adapters remain GM-M08 EDD then GM-M09 WPJM; GM-M10/10.1 courses, GM-M11 events, GM-M04.1/04.2 Meta Box/Pods and GM-M12 family access layers remain proposed. GM-M13/13.1/13.2 custom providers/commerce, GM-M14 property and GM-M16 dependent facets retain their evidence/feasibility gates. GM-M06 broader host/theme/browser/version certification and GM-M15 wider SDK/separate-site portability remain open.

Repository heads advanced **outside this agent's commands** during this continuation: Free `e253a1f`, Pro `3511bf5`. Some early language work was included in that external advance. The earlier 119-file manifest records the preceding working-tree snapshot; it is not the current dirty-file list. No commit/stage/push/tag/release was run by this agent, and no external changes were reverted. Owner grids/settings/plugins/themes, customer/store data and dependencies were not changed. Tests write only disposable databases or unsaved browser DOM.

Latest scope validation: `php -l` passed **13 PHP** files and `node --check` passed **4 JS** files, including early slice files already present in the externally advanced heads. The 15 changed Markdown documents passed fence/local-link validation (326 links before adding this manifest). Both tracked diffs and all untracked whitespace checks passed. No staged changes were introduced.

### Current continuation file manifest

This list reflects dirty files against Free `e253a1f` and Pro `3511bf5`; the earlier manifest above is historical.

#### ajax-filter-posts — 25 files

- [assets/js/frontend-v2.js](../../assets/js/frontend-v2.js)
- [docs/architecture.md](../architecture.md)
- [docs/free-pro-compatibility.md](../free-pro-compatibility.md)
- [docs/integrations.md](../integrations.md)
- [docs/prd/0012-public-catalogue-language-context.md](../prd/0012-public-catalogue-language-context.md)
- [docs/prd/README.md](../prd/README.md)
- [docs/product-roadmap/12-development-roadmap.md](12-development-roadmap.md)
- [docs/product-roadmap/13-research-sources.md](13-research-sources.md)
- [docs/product-roadmap/15-implementation-log.md](15-implementation-log.md)
- [docs/product-roadmap/README.md](README.md)
- [docs/product-roadmap/milestones/GM-M07-multilingual-context.md](milestones/GM-M07-multilingual-context.md)
- [docs/product-roadmap/milestones/README.md](milestones/README.md)
- [docs/testing.md](../testing.md)
- [inc/Engine/Grid_Renderer.php](../../inc/Engine/Grid_Renderer.php)
- [inc/Engine/Runtime_Policy.php](../../inc/Engine/Runtime_Policy.php)
- [inc/Facets/Term_Options.php](../../inc/Facets/Term_Options.php)
- [inc/Integrations/Language_Context.php](../../inc/Integrations/Language_Context.php)
- [inc/REST/Grids_Controller.php](../../inc/REST/Grids_Controller.php)
- [inc/Shortcode.php](../../inc/Shortcode.php)
- [scripts/verify-language-browser.js](../../scripts/verify-language-browser.js)
- [scripts/verify-language-context.js](../../scripts/verify-language-context.js)
- [scripts/verify-multigrid-url-history.js](../../scripts/verify-multigrid-url-history.js)
- [tests/public-contracts/language-api-doubles.php](../../tests/public-contracts/language-api-doubles.php)
- [tests/public-contracts/language-fixtures.php](../../tests/public-contracts/language-fixtures.php)
- [tests/public-contracts/run.php](../../tests/public-contracts/run.php)

#### gridmaster-pro — 4 files

- [docs/free-pro-compatibility.md](../../../gridmaster-pro/docs/free-pro-compatibility.md)
- [docs/integrations.md](../../../gridmaster-pro/docs/integrations.md)
- [docs/testing.md](../../../gridmaster-pro/docs/testing.md)
- [inc/Query/Pro_Query.php](../../../gridmaster-pro/inc/Query/Pro_Query.php)

Early language work written during this continuation is also present in the externally advanced heads: Free [bootstrap](../../ajax-filter-posts.php), [query engine](../../inc/Engine/Query_Builder.php) and Pro [recount scope](../../../gridmaster-pro/inc/Facets/Facet_Recounter.php). The current runtime/diff must be reviewed together; the agent did not create those commits.

## Later continuation — GM-M07 mappings/labels/locales and GM-M08 source/price

Standing sequential implementation authorization remains in force. Both repository heads remain Free `e253a1f`, Pro `3511bf5`; existing dirty files were preserved. No commits, staging, push, releases, owner configuration changes or dependency installation occurred. Official Polylang 3.9.2 and EDD 3.7.3 archives were inspected in process memory only, without extraction, installation or retention.

### Implemented behavior

- GM-M07: saved query post/term restrictions, facet includes/excludes and legacy configured terms map in read copies/final query args. Missing inclusions retain zero sentinels, AND constraints remain restrictive and mixed source/target post exclusions are re-applied after identity collapse. Mapping has work/depth/CSV budgets; unsupported aggregate mapping is unavailable, not cached as a zero count. Original stored definitions and context signatures remain unchanged. Twenty uncached post IDs hydrate in **one SQL query**, repeated vendor lookups are memoized by core generation.
- A new additive `gridmaster_saved_grid($id, $config)` notification follows successful storage only. The manager-only label consumer registers bounded plain-text headings, labels/placeholders, drawer and pagination text. Source-text hashes avoid stale translation reuse; optional vendor errors do not undo a saved grid. Official Polylang source showed native registration is admin-only/request-local, so persistent REST registration uses its public WPML compatibility bridge. No public-read registration or new GridMaster option/index is used. Vendor registration can entail bounded native writes on manager saves; actual vendor performance remains a QA gate.
- Native WordPress installed locales scope signed-language REST validation, rendering and recounts with nested/failure restoration. Six per-placement messages localize live counts/retry/empty/error fallbacks without changing shared transport settings. Missing language packs fall back; no pack is downloaded. Arbitrary card literals/slug conditions, TranslatePress/currency and native vendor/browser/RTL certification remain open.
- GM-M08: dormant Free `edd/downloads` source retains public CPT/taxonomy/search/pagination and generic premium query capabilities when Pro is active. Pro `gridmaster-pro/edd-price` uses native single/free/range/default-option formatting, public-post checks, 200-option/16-KiB budgets, safe markup without native duplicate IDs/links and honest detail fallback. No Woo price semantics, cart/file handler or price index is added. `edd_download_files` is now denied case-insensitively by the shared public metadata boundary. All six registration touchpoints pass; toolbar quick-add is optional for this secondary field.

### Verification in this continuation

- `node scripts/verify-language-context.js`: each of Polylang/WPML 4/WPML 5 API models runs disposable real WordPress/MySQL: **300 Free / 345 paired / 344 reverse**, plus Pro-only guard; all pass. The native WordPress locale stack uses explicit available-locale/gettext doubles, not installed language packs.
- `node scripts/verify-edd-context.js`: EDD 3.7.3 API model **230 Free / 280 paired / 279 reverse**; unsupported 4.0 model **225 / 265 / 264**, each plus Pro-only guard; all pass. No real EDD package was executed. Tests cover price modes, public data/file guard, no unused cart assets, native errors/limits, source/edition and serialized definition preservation.
- `GM_TEST_WOO=1 node scripts/verify-public-contracts.js`: **224 Free / 264 paired / 263 reverse / 238 Woo Free / 325 Woo paired**, plus Pro-only guard; all pass on actual existing Woo 11.3.1. Eight matched children still hydrate in four SQL queries.
- `node scripts/verify-multigrid-url-history.js`: **14** pass; metadata JS **9**, source Builder gating and four starter blueprints/six registration touchpoints pass.
- PHP storage **83 assertions**, custom code **8**, Pro meta **24**, recount **30**, SKU **13**, quote submission **21** and inbox **22** pass. SKU's standalone scaffold gained the new standard save-action stub.
- Chromium: new EDD test uses **actual Gutenberg insertion/inspector/source review/mobile** with an unsaved capability fixture; no vendor certification. Language test checks independent French/Arabic retry labels and error/card/loading recovery. Existing public/source/field/native-embed suites pass with zero owner grid writes.
- Two new label assertions initially assumed script text survives WordPress sanitization and Unicode JSON appears literally in attributes; corrected to assert native script-content removal and decode escaped JSON. They are test-characterization corrections, not failing final checks.

Requirements and limits: [language PRD](../prd/0012-public-catalogue-language-context.md), [EDD PRD](../prd/0013-edd-source-and-price-card.md). The source ledger records exact official distribution/API evidence. Full native milestone certification remains open.

### Resume work

Continue EDD price-query feasibility using effective single/variable native semantics before exposing price filters/sorts; do not map Woo `_price` or pretend serialized options are a numeric field. Native vendor fixtures, purchase actions and representative scale are still required. WPJM GM-M09 is the next independent source adapter if the EDD query/index decision needs separate evidence. GM-M07 real vendor/request-mode/card-literal/TranslatePress/currency work, GM-M06 broader host/theme/browser/version matrix and the remaining roadmap adapters remain open. No new per-milestone approval is needed.

### Latest exact file manifest

These are the current uncommitted files against Free `e253a1f` and Pro `3511bf5`; preceding manifests are historical. All existing changes were preserved.

#### ajax-filter-posts — 43 files

- [admin/assets/builder.js](../../admin/assets/builder.js)
- [ajax-filter-posts.php](../../ajax-filter-posts.php)
- [assets/blocks/editor.js](../../assets/blocks/editor.js)
- [assets/js/frontend-v2.js](../../assets/js/frontend-v2.js)
- [docs/architecture.md](../architecture.md)
- [docs/free-pro-compatibility.md](../free-pro-compatibility.md)
- [docs/integrations.md](../integrations.md)
- [docs/prd/0012-public-catalogue-language-context.md](../prd/0012-public-catalogue-language-context.md)
- [docs/prd/0013-edd-source-and-price-card.md](../prd/0013-edd-source-and-price-card.md)
- [docs/prd/README.md](../prd/README.md)
- [docs/product-roadmap/12-development-roadmap.md](12-development-roadmap.md)
- [docs/product-roadmap/13-research-sources.md](13-research-sources.md)
- [docs/product-roadmap/15-implementation-log.md](15-implementation-log.md)
- [docs/product-roadmap/README.md](README.md)
- [docs/product-roadmap/milestones/GM-M07-multilingual-context.md](milestones/GM-M07-multilingual-context.md)
- [docs/product-roadmap/milestones/GM-M08-edd-catalogues.md](milestones/GM-M08-edd-catalogues.md)
- [docs/product-roadmap/milestones/README.md](milestones/README.md)
- [docs/testing.md](../testing.md)
- [inc/Engine/Grid_Renderer.php](../../inc/Engine/Grid_Renderer.php)
- [inc/Engine/Query_Builder.php](../../inc/Engine/Query_Builder.php)
- [inc/Engine/Runtime_Policy.php](../../inc/Engine/Runtime_Policy.php)
- [inc/Facets/Term_Options.php](../../inc/Facets/Term_Options.php)
- [inc/Integrations/Language_Config.php](../../inc/Integrations/Language_Config.php)
- [inc/Integrations/Language_Context.php](../../inc/Integrations/Language_Context.php)
- [inc/Integrations/Language_Labels.php](../../inc/Integrations/Language_Labels.php)
- [inc/REST/Grids_Controller.php](../../inc/REST/Grids_Controller.php)
- [inc/Shortcode.php](../../inc/Shortcode.php)
- [inc/Sources/Source_Registry.php](../../inc/Sources/Source_Registry.php)
- [inc/Storage/Grid_Repository.php](../../inc/Storage/Grid_Repository.php)
- [scripts/verify-edd-browser.js](../../scripts/verify-edd-browser.js)
- [scripts/verify-edd-context.js](../../scripts/verify-edd-context.js)
- [scripts/verify-language-browser.js](../../scripts/verify-language-browser.js)
- [scripts/verify-language-context.js](../../scripts/verify-language-context.js)
- [scripts/verify-multigrid-url-history.js](../../scripts/verify-multigrid-url-history.js)
- [scripts/verify-source-builder.js](../../scripts/verify-source-builder.js)
- [scripts/verify-starter-blueprints.js](../../scripts/verify-starter-blueprints.js)
- [tests/public-contracts/edd-api-doubles.php](../../tests/public-contracts/edd-api-doubles.php)
- [tests/public-contracts/edd-fixtures.php](../../tests/public-contracts/edd-fixtures.php)
- [tests/public-contracts/language-api-doubles.php](../../tests/public-contracts/language-api-doubles.php)
- [tests/public-contracts/language-fixtures.php](../../tests/public-contracts/language-fixtures.php)
- [tests/public-contracts/language-label-fixtures.php](../../tests/public-contracts/language-label-fixtures.php)
- [tests/public-contracts/language-mapping-fixtures.php](../../tests/public-contracts/language-mapping-fixtures.php)
- [tests/public-contracts/run.php](../../tests/public-contracts/run.php)

#### gridmaster-pro — 11 files

- [assets/js/pro-blocks-editor.js](../../../gridmaster-pro/assets/js/pro-blocks-editor.js)
- [docs/architecture.md](../../../gridmaster-pro/docs/architecture.md)
- [docs/free-pro-compatibility.md](../../../gridmaster-pro/docs/free-pro-compatibility.md)
- [docs/integrations.md](../../../gridmaster-pro/docs/integrations.md)
- [docs/testing.md](../../../gridmaster-pro/docs/testing.md)
- [gridmaster.php](../../../gridmaster-pro/gridmaster.php)
- [inc/Assets/Pro_Assets.php](../../../gridmaster-pro/inc/Assets/Pro_Assets.php)
- [inc/Blocks/Pro_Blocks.php](../../../gridmaster-pro/inc/Blocks/Pro_Blocks.php)
- [inc/Facets/Facet_Recounter.php](../../../gridmaster-pro/inc/Facets/Facet_Recounter.php)
- [inc/Query/Pro_Query.php](../../../gridmaster-pro/inc/Query/Pro_Query.php)
- [tests/test_sku_search_toggle.php](../../../gridmaster-pro/tests/test_sku_search_toggle.php)

Final continuation validation: **25 PHP syntax checks**, **11 JS parser checks**, and **18 Markdown documents / 453 local links** passed. Both tracked `git diff --check` commands and all untracked-file whitespace checks passed after trimming one extra documentation EOF blank line. No staged changes exist. The latest manifest contains **43 Free + 11 Pro** uncommitted files, including changes preserved from earlier turns.

## GM-M09 continuation — public source, native fields and fixed restrictions

Standing sequential implementation authorization remains in force; no per-milestone approval was requested. Free `e253a1f` / Pro `3511bf5` remain unchanged. All pre-existing uncommitted changes were preserved. Official WP Job Manager 2.4.12 code was inspected from its distribution in process memory only, without extraction, retention, installation or activation.

### Scope implemented

- Free declares dormant `wp-job-manager/open-jobs` through the existing chooser. Its readiness check is 2.4.12–<3, **not a certified supported-version range**. Unknown/deactivated dependencies keep definitions and fail closed.
- A read-only `Source_Registry::query_config($full_config)` carries validated source identity into results, preview, terms and guarded Pro aggregate consumers. Nested reserved markers are discarded; invalid/malformed identities cannot become generic fallbacks. No result-provider framework or persisted migration was added.
- The explicit source adds two prepared correlated filled/date-expiry predicates; site-local/native start/end-of-day semantics apply before cron changes status. Missing/empty expiry is unlimited, malformed or conflicting expiry is conservatively excluded. SQL scopes include the day boundary, preventing yesterday's recount cache hit. Default generic job availability is retained.
- All GridMaster job paths decline native capability or custom access/query policies they cannot safely compile, including guest/admin, mixed/generic/legacy controls, REST, counts and direct native/raw-card checks. Legacy denial happens before taxonomy enumeration. Native query bridges for WPML/Polylang also remain unavailable until explicitly adapted. Native API/expiry-policy failures are unavailable, never a successful false zero. Unrelated content grids retain normal behavior.
- Pro `gridmaster-pro/job-detail` delegates company/location/native formatted salary to public APIs, retains currency/interval formatting, escapes plain text and literal shortcode brackets, omits missing values and has bounded honest error states. It never reads application/contact/resume APIs. All six registration touchpoints pass; primary toolbar quick-add is optional and omitted for this secondary field. Conditional base CSS wraps long literal text.
- Pro adds fixed Content-tab `job_remote`/`job_location` restrictions, source-scoped `job-query`, AND composition and native location/address/state matching. Remote unset means on-site by native default; custom unadapted missing-remote semantics are unavailable. Plain location text is capped at 200 Unicode characters / 800 bytes. Pro absence retains required rules and fails closed. Source review warns without deleting rules; retained controls remain visible on an incompatible source and can be explicitly cleared in the draft, with focus returning to the source chooser. Unsupported enum values are visibly unavailable instead of silently showing defaults. Visitors cannot select these new fixed keys.

### Verification and characterization

The [bounded PRD](../prd/0014-public-open-job-source.md) and updated GM-M09 brief own requirements. `verify-job-manager-context.js` runs real disposable WordPress/MySQL with explicit native API models; it does **not** execute a WPJM package. Current local runtime remains WordPress 7.1.5/PHP 8.4.11/Node 25.8.1; Chromium browser checks use the existing paired Storefront environment and unsaved capability/DOM fixtures.

- WPJM 2.4.12 API-model Free/paired/reverse and unsupported 3.0 modes, plus Pro-only guard: all pass (final assertion totals recorded below).
- Native existing Woo 11.3.1: **225 Free / 265 paired / 264 reverse / 239 Woo Free / 326 Woo paired**, plus Pro-only guard, all pass. Eight matched children still hydrate in four SQL queries.
- Polylang/WPML 4/WPML 5 API models: **301 Free / 346 paired / 345 reverse** each, plus Pro-only guard, all pass. Twenty translated IDs still hydrate in one SQL query.
- EDD 3.7.3 API model: **231 / 281 / 280**; unsupported 4.0: **226 / 266 / 265**; plus Pro-only guard, all pass.
- Pro meta/recount/SKU: **24 / 30 / 13** pass; storage **83 assertions**, URL/history **14**, source Builder and all card registrations/four starter blueprints pass.
- Actual Chromium Builder: job source review/cancel/focus, fixed remote/location state, Gutenberg insertion/inspector, retained incompatible source rules/cards, provider-inactive retained disabled controls, mobile chooser and shipped long-text wrapping (LTR/RTL DOM fixtures) pass with **zero owner grid writes**. Existing source/EDD/language/public browser suites also pass. This is not full RTL, screen-reader or native vendor certification.
- Initial test failures were scaffold assumptions: wrong renderer/nonstatic helper entrypoints, comparing against storage-normalized defaults, a two-card preview expected to show four jobs, and equal numeric bounds expected without the existing 100-unit expansion. Fixtures were corrected to exercise real behavior. The standalone Pro meta test now loads the production source registry. Browser assertions now await native modal focus restoration, inspect controls in desktop mode and use the actual facet label; no unrelated application workaround was shipped.
- A read-only post-run database audit found **no remaining `gm_contract_[a-f0-9]{16}` fixture databases**. No owner settings/grids, plugin/theme states, customer/store/mail data, staging, commits, pushes, tags or releases were changed.

### Remaining work and next sequence

Full GM-M09 stays open: visitor-facing remote/location facets, native application/detail destinations, complete starter card/template journeys, actual WPJM runtime/paid restrictions/multilingual bridges and representative scale/version/theme QA. Fixed catalogue restrictions are not visitor-facing facets. Native API-model SQL hydration is evidence for the adapter boundary, not certification of vendor execution cost.

Continue those independent GM-M09 slices under standing authorization; GM-M08 effective-price query/index feasibility and GM-M07 actual vendor/translation-mode QA remain separate gates. GM-M10/10.1 course and GM-M11 event adapters, field/membership/custom-provider/property/dependent-facet work and broader GM-M06/15 certification remain in the authoritative roadmap. Do not mark any complete from this partial implementation or infer permission to change owner configurations.

### Latest complete working-tree manifest

This supersedes earlier manifests; it includes preserved changes from earlier turns as well as this continuation. No staged changes exist.

#### ajax-filter-posts — 50 files

- [admin/assets/builder.js](../../admin/assets/builder.js)
- [ajax-filter-posts.php](../../ajax-filter-posts.php)
- [assets/blocks/editor.js](../../assets/blocks/editor.js)
- [assets/js/frontend-v2.js](../../assets/js/frontend-v2.js)
- [docs/architecture.md](../../docs/architecture.md)
- [docs/free-pro-compatibility.md](../../docs/free-pro-compatibility.md)
- [docs/integrations.md](../../docs/integrations.md)
- [docs/prd/0012-public-catalogue-language-context.md](../../docs/prd/0012-public-catalogue-language-context.md)
- [docs/prd/0013-edd-source-and-price-card.md](../../docs/prd/0013-edd-source-and-price-card.md)
- [docs/prd/0014-public-open-job-source.md](../../docs/prd/0014-public-open-job-source.md)
- [docs/prd/README.md](../../docs/prd/README.md)
- [docs/product-roadmap/12-development-roadmap.md](../../docs/product-roadmap/12-development-roadmap.md)
- [docs/product-roadmap/13-research-sources.md](../../docs/product-roadmap/13-research-sources.md)
- [docs/product-roadmap/15-implementation-log.md](../../docs/product-roadmap/15-implementation-log.md)
- [docs/product-roadmap/README.md](../../docs/product-roadmap/README.md)
- [docs/product-roadmap/milestones/GM-M07-multilingual-context.md](../../docs/product-roadmap/milestones/GM-M07-multilingual-context.md)
- [docs/product-roadmap/milestones/GM-M08-edd-catalogues.md](../../docs/product-roadmap/milestones/GM-M08-edd-catalogues.md)
- [docs/product-roadmap/milestones/GM-M09-wp-job-manager.md](../../docs/product-roadmap/milestones/GM-M09-wp-job-manager.md)
- [docs/product-roadmap/milestones/README.md](../../docs/product-roadmap/milestones/README.md)
- [docs/testing.md](../../docs/testing.md)
- [inc/Engine/Grid_Renderer.php](../../inc/Engine/Grid_Renderer.php)
- [inc/Engine/Query_Builder.php](../../inc/Engine/Query_Builder.php)
- [inc/Engine/Runtime_Policy.php](../../inc/Engine/Runtime_Policy.php)
- [inc/Facets/Term_Options.php](../../inc/Facets/Term_Options.php)
- [inc/Integrations/Language_Config.php](../../inc/Integrations/Language_Config.php)
- [inc/Integrations/Language_Context.php](../../inc/Integrations/Language_Context.php)
- [inc/Integrations/Language_Labels.php](../../inc/Integrations/Language_Labels.php)
- [inc/REST/Grids_Controller.php](../../inc/REST/Grids_Controller.php)
- [inc/Shortcode.php](../../inc/Shortcode.php)
- [inc/Sources/Job_Manager.php](../../inc/Sources/Job_Manager.php)
- [inc/Sources/Source_Registry.php](../../inc/Sources/Source_Registry.php)
- [inc/Storage/Grid_Repository.php](../../inc/Storage/Grid_Repository.php)
- [scripts/verify-edd-browser.js](../../scripts/verify-edd-browser.js)
- [scripts/verify-edd-context.js](../../scripts/verify-edd-context.js)
- [scripts/verify-job-manager-browser.js](../../scripts/verify-job-manager-browser.js)
- [scripts/verify-job-manager-context.js](../../scripts/verify-job-manager-context.js)
- [scripts/verify-language-browser.js](../../scripts/verify-language-browser.js)
- [scripts/verify-language-context.js](../../scripts/verify-language-context.js)
- [scripts/verify-multigrid-url-history.js](../../scripts/verify-multigrid-url-history.js)
- [scripts/verify-source-builder.js](../../scripts/verify-source-builder.js)
- [scripts/verify-starter-blueprints.js](../../scripts/verify-starter-blueprints.js)
- [tests/public-contracts/edd-api-doubles.php](../../tests/public-contracts/edd-api-doubles.php)
- [tests/public-contracts/edd-fixtures.php](../../tests/public-contracts/edd-fixtures.php)
- [tests/public-contracts/job-manager-api-doubles.php](../../tests/public-contracts/job-manager-api-doubles.php)
- [tests/public-contracts/job-manager-fixtures.php](../../tests/public-contracts/job-manager-fixtures.php)
- [tests/public-contracts/language-api-doubles.php](../../tests/public-contracts/language-api-doubles.php)
- [tests/public-contracts/language-fixtures.php](../../tests/public-contracts/language-fixtures.php)
- [tests/public-contracts/language-label-fixtures.php](../../tests/public-contracts/language-label-fixtures.php)
- [tests/public-contracts/language-mapping-fixtures.php](../../tests/public-contracts/language-mapping-fixtures.php)
- [tests/public-contracts/run.php](../../tests/public-contracts/run.php)

#### gridmaster-pro — 17 files

- [assets/css/modules/base.css](../../../gridmaster-pro/assets/css/modules/base.css)
- [assets/js/pro-blocks-editor.js](../../../gridmaster-pro/assets/js/pro-blocks-editor.js)
- [docs/architecture.md](../../../gridmaster-pro/docs/architecture.md)
- [docs/free-pro-compatibility.md](../../../gridmaster-pro/docs/free-pro-compatibility.md)
- [docs/integrations.md](../../../gridmaster-pro/docs/integrations.md)
- [docs/testing.md](../../../gridmaster-pro/docs/testing.md)
- [gridmaster.php](../../../gridmaster-pro/gridmaster.php)
- [inc/Assets/Pro_Assets.php](../../../gridmaster-pro/inc/Assets/Pro_Assets.php)
- [inc/Blocks/Pro_Blocks.php](../../../gridmaster-pro/inc/Blocks/Pro_Blocks.php)
- [inc/Facets/Facet_Recounter.php](../../../gridmaster-pro/inc/Facets/Facet_Recounter.php)
- [inc/Facets/Meta_Filter_Facet.php](../../../gridmaster-pro/inc/Facets/Meta_Filter_Facet.php)
- [inc/Facets/Meta_Range_Facet.php](../../../gridmaster-pro/inc/Facets/Meta_Range_Facet.php)
- [inc/Facets/Woo_Facets.php](../../../gridmaster-pro/inc/Facets/Woo_Facets.php)
- [inc/Query/Job_Manager_Query.php](../../../gridmaster-pro/inc/Query/Job_Manager_Query.php)
- [inc/Query/Pro_Query.php](../../../gridmaster-pro/inc/Query/Pro_Query.php)
- [tests/test_meta_facets.php](../../../gridmaster-pro/tests/test_meta_facets.php)
- [tests/test_sku_search_toggle.php](../../../gridmaster-pro/tests/test_sku_search_toggle.php)

Final GM-M09 continuation verification: WPJM 2.4.12 API-model **337 Free / 421 paired / 420 reverse**, unsupported 3.0 **226 / 266 / 265**, each plus Pro-only guard, all pass. Native field models issue **zero additional SQL queries after batch priming**; real vendor cost remains unverified. Chromium also passes explicit rule removal/provider-inactive retention, unsupported enum display, source-switch warnings and focus restoration, narrow LTR/RTL literal-text fixtures. Existing source/EDD browser checks, quote submission **21**, quote inbox **22**, source Builder and all mandatory card registration/starter suites pass. Final parser/documentation validation: **33 PHP**, **13 JS**, **20 Markdown documents / 543 local links**; tracked and untracked whitespace checks pass in both repos, with no staged changes. The latest complete manifest is **50 Free + 17 Pro** files, including preserved earlier changes. No application version was bumped and no native vendor compatibility or full milestone completion is claimed.

### Native WPJM 2.4.12 backend follow-up

The remaining native backend gate was addressed with `node scripts/verify-job-manager-native.js`. A bounded archive extractor validates path traversal/symlinks, 20-MiB download / 80-MiB extraction / 10,000-entry budgets, and pins official SHA-256 `f6f22e890b5e46e89c4fe18458a69dc26ff6954285594644507a61ecc44a0c2f`. It creates only a unique temporary directory inside Free's test tree and removes it in `finally`; the existing runner owns separate random databases and blocks external HTTP/mail. This executes vendor bytes without installing or activating a plugin on the owner site, modifying vendor source or retaining the package.

Actual native result: **236 Free / 284 paired / 283 reverse**, plus Pro-only guard, all pass. Native expiry, public results/counts, salary currency/interval/default settings, location address setting, remote/location restrictions, native access options/hooks and redacted getter errors agree with the adapter. Three hydrated jobs render nine native fields with **zero additional SQL queries**. The first native run found a fixture boot-phase omission: WPJM normally loads template helpers on `after_setup_theme`, already completed before this harness loads dependency entrypoints. Calling its own public `include_template_functions()` reproduces that phase; no application/vendor patch was made. Native browser/activation, paid/membership/multilingual, scale, minimum runtime and wider-version certification remain open. This supersedes earlier statements that only API models had been executed for WPJM.

### Native EDD 3.7.3 backend and targeted read-only repair fix

Continued independently after the WPJM checkpoint. `verify-edd-native.js` uses the same bounded temporary-package/disposable-database approach, pinning SHA-256 `0838c8c7bcdb7ca0e7f5df8c5634f190e4046b1ac623005c1e1d2bb82654e6cc`. No owner plugin installation/activation, settings/grids, native source patch, checkout/purchase/file/customer/mail operation occurs. Outbound HTTP/mail remain blocked. EDD's missed `plugins_loaded` singleton/component phase and native test/tool component-table creation are reproduced explicitly; no activation pages/uploads setup is invoked. Initial missing version/log-table errors were fixture boot omissions. Equivalent numeric currency entities and a substring assertion (`5.00` inside `15.00`) were corrected as test assumptions; native formatting needed no workaround.

A real source finding required a small Pro fix: native `EDD_Download::get_default_price_id()` writes repairs during a price read. `render_edd_price` now blocks **only `_edd_default_price_id` for the current download** during native probes/formatting, and restores the scoped filter in `finally`. Missing/invalid defaults retain native in-memory fallback without persistence; legitimate later updates and exception recovery pass. The saved `native` format remains, now labeled “Store price display.” This prevents the identified native repair, not all possible third-party callback side effects. Price query/index work remains open: serialized individual options, minimum/maximum overlap and actual native display/default/lowest semantics cannot be conflated.

Native single/free/range/default, public/file boundaries, euro/decimal settings and hydration checks pass; actual EDD + existing Woo 11.3.1 coexistence is also tested. Exact final counts follow. Native browser/activation, paid/membership/multilingual, scale/minimum runtimes/wider versions remain open. Earlier API-only statements for EDD are superseded by this backend evidence.

## 2026-11-30 continuation — visitor discovery, starter journeys and media boundaries

The standing sequential implementation instruction continues. Free e253a1f / Pro 3511bf5 remain unchanged; pre-existing dirty work is preserved. This checkpoint supersedes older totals/manifests and partial status descriptions, not their historical execution evidence. No approval was requested and no application version, staging, commit, push, tag or release was made.

### GM-M09 visitor filters

- Pro Job_Facets registers job-remote / job-location only for the native open-jobs source and loaded field/query contract. Fixed virtual public meta keys gm_wpjm_remote / gm_wpjm_location reuse existing REST, placement URL/history, controls, chips, reset, loading/error/retry and cancellation. No raw protected key, new frontend state group, option-discovery SQL, geocoding, index or persisted migration is exposed.
- Native query mapping skips only configured virtual identities in the generic meta mapper and combines fixed and visitor native clauses in separate AND groups. Visitors cannot widen a fixed catalogue. Results, pages, options and taxonomy counts share the projection. Conflicting raw-meta definitions, malformed/multiple distinct values and unavailable providers/sources fail visibly. Free retains unavailable facets and declines generic/native fallbacks. Location uses the shared Unicode/byte budget; custom unadapted on-site semantics are unavailable.
- Optional escaped data-gm-meta-label gives native controls readable chips such as “Work location: Remote”; older controls retain their prior labels and all transport identities remain. Invalid initial native URL state offers the existing placement-scoped clear link. No new card block was introduced.
- The new shared job-facet fixture executes against both API models and the official package. Optional GM_TEST_BROWSER=1 generates bounded real native response snapshots/two placements in the temporary test tree, then Chromium uses those with shipped CSS/JS. It verifies keyboard/styling, remote/location, independent grids, history/chips/reset, network error/card preservation/retry, mobile and debounce teardown. It is not a vendor application/UI/activation test.

### GM-M08/09 starters

The existing modal adds Open Jobs Directory and Digital Downloads Catalogue. Exact source/schema/readiness/capability and Pro gates prevent silent application to a different or missing source. Source review remains in Content; existing fixed query restrictions survive the documented merge of defaults. Use Blueprint explicitly replaces card/filter composition without saving. Jobs use existing public native detail fields and detail link; downloads use native prices and detail/options link. No application contact, purchase or file API is introduced. Six starter definitions, 36 nested/card blocks and 21 facets pass both PHP/editor registry validation, and actual unsaved Builder application passes with grid writes blocked. Existing presets remain.

### EDD privacy and honest media states

The native package review exposed raw Pro paths still trusting the underscore-only private-meta convention. Public_Meta now shares Free's policy and has a safe older-Free fallback, always denying edd_download_files case-insensitively. Automatic meta options/bounds and visitor predicates stop before private SQL; invalid scopes are unavailable rather than false cached zeros. Video/poster readers and renderers also deny private selections. EDD delivery attachments cannot become automatic post-format promotional videos while the dependency/file metadata remains; explicit public preview fields/static URLs remain supported. Actual EDD fixtures use a DB-only private attachment canary, no uploaded file.

A separate reproduced empty-state fix follows that privacy slice: an ordinary empty public video-lightbox now renders nothing instead of the hard-coded demonstration YouTube destination. Explicit static/source/fallback URLs and button styles remain; private selections never use a fallback. Video feature enqueue from this callback happens only after a usable URL. Existing config-based asset detection may still preload a video module for configured media blocks. All six existing video registration touchpoints pass, with primary Video quick-add retained. Earlier notes that this gap was only recorded describe the earlier privacy checkpoint; this follow-up resolves it.

### Test scaffold corrections

Initial failures were kept visible and resolved against actual contracts: REST empty lists normalize to cleared state; first-placement URL tests use a fresh saved fixture identity and a matching REQUEST_URI; native response snapshots now use a task-specific page variable because WordPress setup_postdata mutates its global page variable. Snapshots explicitly send the frontend's empty orderby value. Browser tests use the shipped blueprint selector, authored source-review labels, the actual card selector and await React's updated Read More text. No production workaround was added for a fixture failure. The initial native snapshot runner also used an undefined mode variable; it now reads the runner argument explicitly.

### Remaining sequence

GM-M09 application destinations and broader native access/paid/multilingual/version/scale certification remain open; its visitor facets and initial starter journey are now locally implemented. GM-M08 effective-price query/index semantics and purchase actions remain separate gates. GM-M07 real language vendors, GM-M06 broader themes/hosts, GM-M15 wider diagnostics/contracts and later course/event/field/membership/custom-source/property/dependent-facet work remain in the single roadmap. No full milestone or support range is certified by these slices. Continue under standing authorization from these remaining contracts; do not repeat completed discovery or rewrite preserved work.

### Final executed checks for this continuation

All commands below passed. “Paired” means Free + Pro in the disposable harness; “reverse” reverses load order. Native packages are checksum-pinned temporary copies, never owner-site installation/activation.

| Command | Executed result |
| --- | --- |
| GM_TEST_BROWSER=1 GM_TEST_WOO=1 node scripts/verify-job-manager-native.js | 239 Free / 334 paired (including 19 native browser-snapshot assertions) / 314 reverse / guard / 253 Woo Free / 376 Woo paired; Chromium native HTML/responses passed |
| GM_TEST_WOO=1 node scripts/verify-edd-native.js | 227 Free / 286 paired / 285 reverse / guard / 241 Woo Free / 347 Woo paired |
| node scripts/verify-job-manager-context.js | 340 Free / 452 paired / 451 reverse / guard; unsupported major 226 / 270 / 269 / guard |
| node scripts/verify-edd-context.js | 231 Free / 290 paired / 289 reverse / guard; unsupported major 226 / 270 / 269 / guard |
| GM_TEST_WOO=1 node scripts/verify-public-contracts.js | 225 Free / 269 paired / 268 reverse / guard / 239 Woo Free / 330 Woo paired |
| node scripts/verify-language-context.js | Polylang, WPML 4 and WPML 5 API models each 301 / 346 / 345 / guard, before the additive four lightbox assertions; application language behavior unchanged |
| node scripts/verify-job-manager-browser.js | Actual unsaved native field/filter/starter composition, source review/focus, missing dependency, retained fixed rules, mobile and LTR/RTL text wrapping passed |
| node scripts/verify-edd-browser.js | Actual unsaved native price/starter composition, inspector, source review and mobile passed |
| node scripts/verify-public-browser.js | Live paired guest filtering/isolation, failures/recovery, counts, mobile and invalid state passed |
| node scripts/verify-source-browser.js | Actual unsaved source selection/review/download/focus, capability/inactive/unknown fixtures passed |
| node scripts/verify-language-browser.js | Independent language payloads, retained cards, errors/recovery and URLs passed; no native vendor loaded |
| node scripts/verify-multigrid-url-history.js | 15 scenarios passed, including optional plain-text public control labels |
| node scripts/verify-source-builder.js | Existing source preservation and native starter edition/dependency/schema/source gates passed |
| node scripts/verify-starter-blueprints.js | 6 presets / 36 blocks / 21 facets and all six applicable registration checks passed |
| php tests/gm2-storage/run.php | 83 assertions passed |
| Pro php tests/test_meta_facets.php / tests/test_facet_recounter_cache.php / tests/test_sku_search_toggle.php | 25 / 30 / 13 passed |

The native WPJM scale command ran separately at 10,000 and 100,000 jobs with four metadata rows per job. Each run passed 12 additional result/paging/count oracles (327 paired assertions total without browser snapshots). No application SQL/index change was needed from these observations.

| Fixture | Open / remote / London / remote + London matches | First-result times in same order | Setup |
| --- | --- | --- | --- |
| 10,000 jobs / 40,000 meta rows | 6,233 / 3,116 / 2,078 / 1,038 | 43.6 / 29.3 / 59.1 / 37.2 ms | 0.46 s |
| 100,000 jobs / 400,000 meta rows | 62,339 / 31,170 / 20,780 / 10,390 | 499.0 / 331.9 / 654.5 / 419.1 ms | 4.74 s |

Per case, first/second pages plus taxonomy recount used 23 / 11 / 14 / 11 SQL statements. These include cold framework/options setup and bounded hydration, not just the result SQL. Setup uses prepared fixture batches only in the random database, not native edit hooks. Local timings are observations, not an SLA, representative vendor-save benchmark, arbitrary-taxonomy/catalogue promise or a substitute for production profiling.

A final read-only database audit reports zero remaining random fixture databases; native temporary package directories are removed. Browser grid/config writes were blocked and zero were attempted. Normal authorized login/page reads are not a claim that WordPress itself performs no routine session/cache writes. Owner settings/grids/plugin/theme state were not intentionally modified. Chromium was exercised; Firefox/WebKit, screen readers, native vendor UI/activation, paid/membership/multilingual combinations, supported-version matrices, external checkout/application/file handling and arbitrary production hosting remain unverified.

### Current complete working-tree manifest — 2026-11-30

This is the authoritative current manifest, including preserved earlier work. Older manifests above are superseded. Files are unstaged; repository heads remain Free e253a1f / Pro 3511bf5.

#### ajax-filter-posts — 58 files

- [admin/assets/builder.js](../../admin/assets/builder.js)
- [ajax-filter-posts.php](../../ajax-filter-posts.php)
- [assets/blocks/editor.js](../../assets/blocks/editor.js)
- [assets/js/frontend-v2.js](../../assets/js/frontend-v2.js)
- [docs/architecture.md](../architecture.md)
- [docs/free-pro-compatibility.md](../free-pro-compatibility.md)
- [docs/integrations.md](../integrations.md)
- [docs/prd/0012-public-catalogue-language-context.md](../prd/0012-public-catalogue-language-context.md)
- [docs/prd/0013-edd-source-and-price-card.md](../prd/0013-edd-source-and-price-card.md)
- [docs/prd/0014-public-open-job-source.md](../prd/0014-public-open-job-source.md)
- [docs/prd/README.md](../prd/README.md)
- [docs/product-roadmap/12-development-roadmap.md](12-development-roadmap.md)
- [docs/product-roadmap/13-research-sources.md](13-research-sources.md)
- [docs/product-roadmap/15-implementation-log.md](15-implementation-log.md)
- [docs/product-roadmap/README.md](README.md)
- [docs/product-roadmap/milestones/GM-M06-host-compatibility.md](milestones/GM-M06-host-compatibility.md)
- [docs/product-roadmap/milestones/GM-M07-multilingual-context.md](milestones/GM-M07-multilingual-context.md)
- [docs/product-roadmap/milestones/GM-M08-edd-catalogues.md](milestones/GM-M08-edd-catalogues.md)
- [docs/product-roadmap/milestones/GM-M09-wp-job-manager.md](milestones/GM-M09-wp-job-manager.md)
- [docs/product-roadmap/milestones/README.md](milestones/README.md)
- [docs/testing.md](../testing.md)
- [inc/Engine/Grid_Renderer.php](../../inc/Engine/Grid_Renderer.php)
- [inc/Engine/Query_Builder.php](../../inc/Engine/Query_Builder.php)
- [inc/Engine/Runtime_Policy.php](../../inc/Engine/Runtime_Policy.php)
- [inc/Facets/Term_Options.php](../../inc/Facets/Term_Options.php)
- [inc/Integrations/Language_Config.php](../../inc/Integrations/Language_Config.php)
- [inc/Integrations/Language_Context.php](../../inc/Integrations/Language_Context.php)
- [inc/Integrations/Language_Labels.php](../../inc/Integrations/Language_Labels.php)
- [inc/REST/Grids_Controller.php](../../inc/REST/Grids_Controller.php)
- [inc/Shortcode.php](../../inc/Shortcode.php)
- [inc/Sources/Job_Manager.php](../../inc/Sources/Job_Manager.php)
- [inc/Sources/Source_Registry.php](../../inc/Sources/Source_Registry.php)
- [inc/Storage/Grid_Repository.php](../../inc/Storage/Grid_Repository.php)
- [scripts/verify-edd-browser.js](../../scripts/verify-edd-browser.js)
- [scripts/verify-edd-context.js](../../scripts/verify-edd-context.js)
- [scripts/verify-edd-native.js](../../scripts/verify-edd-native.js)
- [scripts/verify-job-facets-browser.js](../../scripts/verify-job-facets-browser.js)
- [scripts/verify-job-manager-browser.js](../../scripts/verify-job-manager-browser.js)
- [scripts/verify-job-manager-context.js](../../scripts/verify-job-manager-context.js)
- [scripts/verify-job-manager-native.js](../../scripts/verify-job-manager-native.js)
- [scripts/verify-language-browser.js](../../scripts/verify-language-browser.js)
- [scripts/verify-language-context.js](../../scripts/verify-language-context.js)
- [scripts/verify-multigrid-url-history.js](../../scripts/verify-multigrid-url-history.js)
- [scripts/verify-source-builder.js](../../scripts/verify-source-builder.js)
- [scripts/verify-starter-blueprints.js](../../scripts/verify-starter-blueprints.js)
- [tests/public-contracts/edd-api-doubles.php](../../tests/public-contracts/edd-api-doubles.php)
- [tests/public-contracts/edd-fixtures.php](../../tests/public-contracts/edd-fixtures.php)
- [tests/public-contracts/edd-native-fixtures.php](../../tests/public-contracts/edd-native-fixtures.php)
- [tests/public-contracts/job-facet-fixtures.php](../../tests/public-contracts/job-facet-fixtures.php)
- [tests/public-contracts/job-manager-api-doubles.php](../../tests/public-contracts/job-manager-api-doubles.php)
- [tests/public-contracts/job-manager-fixtures.php](../../tests/public-contracts/job-manager-fixtures.php)
- [tests/public-contracts/job-manager-native-fixtures.php](../../tests/public-contracts/job-manager-native-fixtures.php)
- [tests/public-contracts/job-scale-fixtures.php](../../tests/public-contracts/job-scale-fixtures.php)
- [tests/public-contracts/language-api-doubles.php](../../tests/public-contracts/language-api-doubles.php)
- [tests/public-contracts/language-fixtures.php](../../tests/public-contracts/language-fixtures.php)
- [tests/public-contracts/language-label-fixtures.php](../../tests/public-contracts/language-label-fixtures.php)
- [tests/public-contracts/language-mapping-fixtures.php](../../tests/public-contracts/language-mapping-fixtures.php)
- [tests/public-contracts/run.php](../../tests/public-contracts/run.php)

#### gridmaster-pro — 20 files

- [assets/css/modules/base.css](../../../gridmaster-pro/assets/css/modules/base.css)
- [assets/js/pro-blocks-editor.js](../../../gridmaster-pro/assets/js/pro-blocks-editor.js)
- [docs/architecture.md](../../../gridmaster-pro/docs/architecture.md)
- [docs/free-pro-compatibility.md](../../../gridmaster-pro/docs/free-pro-compatibility.md)
- [docs/integrations.md](../../../gridmaster-pro/docs/integrations.md)
- [docs/testing.md](../../../gridmaster-pro/docs/testing.md)
- [gridmaster.php](../../../gridmaster-pro/gridmaster.php)
- [inc/Assets/Pro_Assets.php](../../../gridmaster-pro/inc/Assets/Pro_Assets.php)
- [inc/Blocks/Pro_Blocks.php](../../../gridmaster-pro/inc/Blocks/Pro_Blocks.php)
- [inc/Facets/Facet_Recounter.php](../../../gridmaster-pro/inc/Facets/Facet_Recounter.php)
- [inc/Facets/Job_Facets.php](../../../gridmaster-pro/inc/Facets/Job_Facets.php)
- [inc/Facets/Meta_Filter_Facet.php](../../../gridmaster-pro/inc/Facets/Meta_Filter_Facet.php)
- [inc/Facets/Meta_Range_Facet.php](../../../gridmaster-pro/inc/Facets/Meta_Range_Facet.php)
- [inc/Facets/Woo_Facets.php](../../../gridmaster-pro/inc/Facets/Woo_Facets.php)
- [inc/Query/Job_Manager_Query.php](../../../gridmaster-pro/inc/Query/Job_Manager_Query.php)
- [inc/Query/Pro_Query.php](../../../gridmaster-pro/inc/Query/Pro_Query.php)
- [inc/Query/Public_Meta.php](../../../gridmaster-pro/inc/Query/Public_Meta.php)
- [tests/test_facet_recounter_cache.php](../../../gridmaster-pro/tests/test_facet_recounter_cache.php)
- [tests/test_meta_facets.php](../../../gridmaster-pro/tests/test_meta_facets.php)
- [tests/test_sku_search_toggle.php](../../../gridmaster-pro/tests/test_sku_search_toggle.php)

Final repository audit: **40 PHP syntax checks**, **16 JavaScript parser checks**, **21 Markdown documents / 655 local links** passed. Both tracked git diff --check commands and all untracked-file whitespace checks passed; staging is empty in each repository. Complete manifest: **58 Free + 20 Pro files**, including preserved previous work. A final read-only database audit found zero random fixture databases, and no temporary native package directories remain.

## Closing-date continuation — 2026-11-30

Continued after the previous audit without another approval. The existing native job field now supports a localized closing date from the pinned native expiry API, semantic time markup, missing-date omission and redacted invalid/API-error fallback. Other defaults/fields remain; unknown saved field enums stay visibly unavailable until an explicit Inspector change. The job starter adds this optional fourth field. All six registration touchpoints pass; secondary field quick-add remains optional and omitted.

Final follow-up checks: API model 340 Free / 455 paired / 454 reverse, unsupported-major 226 / 270 / 269, each plus guard. Official 2.4.12 with native response snapshots: 239 Free / 338 paired / 318 reverse plus guard, Chromium native-response replay and actual unsaved Inspector/starter composition passed. Native site-local date, midnight/end-of-day, formatting, missing/error and four-field batch hydration add zero per-card SQL. Starter registry now validates 6 presets / 37 blocks / 21 facets. These supersede the preceding 36-block and three-native-field totals. The exact file manifest is unchanged. A final syntax/whitespace refresh follows.

The unknown-enum browser follow-up initially targeted WordPress’s global editor store, while the Builder uses its own registry. That scaffold did not change the actual card. The corrected unsaved initial-block fixture verifies unavailable-field retention across tab changes and explicit closing-date selection in the actual editor. No global-store workaround was added to application code.

Closing-date final refresh: 40 PHP syntax checks, 16 JS parser checks and 21 Markdown documents / 655 local links pass; both repositories and untracked files pass whitespace checks, staging remains empty. The same 58 Free + 20 Pro manifest remains authoritative. No vendor package directory remains. The earlier table records earlier checkpoints; the closing-date native/model/browser and 37-block totals above are the latest relevant evidence. No further application feature or milestone is claimed complete.

## Native Polylang, RTL and vendor failures — 2026-11-30

Continued under standing sequential implementation authority. Direct WPJM application output remains gated because pinned native output is extension-replaceable and can expose email/custom/private application UI; the existing public detail-page handoff remains. Completed the independent M07 native-fixture/semantic-RTL/failure slice before starting LMS preparation.

Application changes this continuation: Free `inc/Integrations/Language_Context.php`, `inc/Integrations/Language_Config.php`, `inc/Engine/Grid_Renderer.php`, `assets/css/frontend-v2.css`. Native Polylang integer RTL metadata and scoped WPML direction now produce escaped per-placement language/direction. Logical search geometry preserves prior LTR spacing. Vendor discovery/mapping/term exceptions are contained and redacted, mappings do not widen or poison memoization. No new card/schema/source/framework, vendor global switch, application/purchase action or Pro application change. Ordinary unscoped grids and saved alignments remain unchanged.

New fixture files: `scripts/verify-polylang-native.js`, `scripts/verify-native-language-browser.js`, `tests/public-contracts/polylang-native-fixtures.php`; `run.php`, existing language models/fixtures and owning documentation are updated. The earlier 58-Free manifest gains those three files plus `assets/css/frontend-v2.css`: **62 Free + 20 Pro files**, all unstaged, including preserved work. Pro adds only a note to its already changed compatibility document. The native fixture uses the official checksum-pinned 3.9.2 package only in temporary owned test directories/random databases, with cleanup and HTTP/mail/hard-rewrite protection. Native startup phases are replayed explicitly, not represented as normal activation certification.

Executed:

- `node scripts/verify-language-context.js`: each Polylang/WPML4/WPML5 model **337 / 386 / 385** Free/paired/reverse plus missing-Free guard; contains reproduced discovery/mapping/term exception failures, redaction/no-widening and recovery assertions.
- `GM_TEST_BROWSER=1 GM_TEST_WOO=1 node scripts/verify-polylang-native.js`: in each native frontend and REST context **281 Free / 342 paired / 327 reverse / 295 Woo-Free / 389 Woo-paired** plus guards; native taxonomies, translations, labels, missing/AND/exclusion semantics, protected visibility, three legacy aliases and nested restoration. Paired includes 14 browser snapshot/token assertions. Both native-response Chromium runs pass independent French/Arabic LTR/RTL signed state, search/paging/history/reset/empty/retry/mobile/teardown. Native RTL is verified without locale packs. Woo evidence is coexistence, not paid multilingual commerce.
- `node scripts/verify-public-contracts.js`: **225 / 269 / 268** plus guard.
- `node scripts/verify-language-browser.js`, `node scripts/verify-public-browser.js`: pass against existing guest site fixtures; no intentional grid/settings writes.
- `node scripts/verify-multigrid-url-history.js`: **15** pass.
- All working-tree PHP/JS syntax: **41 PHP / 18 JS** pass. Changed Markdown: **21 documents / 662 local links** pass. Both tracked git diff checks and untracked whitespace checks pass; staging remains empty. A full-file whitespace scan also encountered pre-existing whitespace at frontend-v2.js:1249; it was left intact, and patch whitespace checks are clean.

The native browser scaffold initially referenced an unsupported reset identity, then was corrected to the registered `reset` type. Native RTL initially rejected integer 0/1 metadata; the application boundary now accepts that exact native enum as well as booleans. No vendor patches or unrelated application workarounds. Full activation/routing/cookie/domain/translation-pack/paid-extension and broad theme/version/assistive-technology certification remain open. This does not complete the full multilingual milestone.

## GM-M10 protected-learning prerequisite — 2026-11-30

Continued after M07 without another approval. Official native Tutor 4.1.3 source/registration fixtures reproduced 35 failing Free privacy assertions: lessons/quizzes/assignments can be publicly routed while GridMaster must not publish their learning text. Implemented the smallest shared type boundary before any native course source/price work. [PRD 0015](../prd/0015-tutor-learning-content-boundary.md) is authoritative.

Free changes: public type/list policy feeds existing public-post helpers, final query/aggregate denial, validation, early legacy controls/requests, both metadata producers and portable import review. Native read capabilities protect filtered lesson names; guarded native configuration avoids reserving an unrelated generic lesson type when Tutor uses a custom identity. Builder retains unavailable primary/additional/CSV values, adds disabled saved options/native warning and explicit additional-type removal with focus restoration. Stored definitions and generic public course overviews remain unchanged.

Pro changes: one private catalogue guard delegates the new shared boundary, with a conservative older-Free bridge that still runs when an older public-post helper exists. Quick view, comparison, wishlist summaries, quote eligibility and media resolvers share it. Wishlist queries retain vendor filters and exclude passwords. No new card definition/schema/provider or bookmark-storage change. All six existing registration touchpoints remain verified; no new primary quick-add is applicable.

Executed checkpoints:

- `GM_TEST_WOO=1 node scripts/verify-tutor-native.js`: default lesson **285 / 359 / 358 / 299 / 420** and custom lesson **286 / 360 / 359 / 300 / 421** Free/paired/reverse/Woo-Free/Woo-paired, plus guards. Native callbacks, public query/SQL/card/REST/options/legacy/import-advisory, guest/admin, preserved selections/public siblings, quick view/compare/wishlist/media/quote rejection pass. Only disposable core fixture rows are seeded; native course/lesson saves, activation, payments/enrollments and paid extensions remain uncertified.
- `node scripts/verify-source-browser.js`: real unsaved editor unavailable primary/additional/CSV selection retention, explicit removal/focus, tab changes, native notices, existing source review/download/mobile and zero grid writes pass. Initial locator also found WordPress's live announcement and was scoped to the panel. Native Notice's default interactive-child serialization caused a real hook-order crash; explicit plain spoken text fixed it without modifying WordPress/vendor files.
- `node scripts/verify-job-manager-browser.js`, `node scripts/verify-public-browser.js`: pass; source/capability/Inspector journeys and guest frontend behavior remain.
- `GM_TEST_BROWSER=1 node scripts/verify-polylang-native.js`: native frontend/REST contexts **281 / 342 / 327**, guards and both native-response browser runs pass after the shared policy changes. Earlier Woo coexistence remains 295 / 389 per context.
- Refreshed `GM_TEST_WOO=1 node scripts/verify-edd-native.js`: **227 / 286 / 285**, guard, **241 / 347** Woo modes. `GM_TEST_BROWSER=1 node scripts/verify-job-manager-native.js`: **239 / 338 / 318**, guard and native-response Chromium pass.
- Refreshed language API models: each **337 / 386 / 385** plus guard; URL/history **15**, starters **6 / 37 / 21**, source Builder helpers pass.
- Pro bridge tests: **13** each with absent helper / older helper / older helper plus custom lesson. Pro meta **25**, recount **30**, quote **21**, SKU **13** and Free storage **83** pass. Offline fixtures now include native post-type object boundaries and explicitly separate older helper fallback from current shared policy.

A Woo regression test caught a removed post-type normalization needed later in validation; it was restored, and the full base/Woo suite passes **225 / 269 / 268 / guard / 239 / 330**. Native Tutor harness initially attempted a private property, then correctly used registered callbacks. A provisional Pro helper rename briefly produced a recursive fallback during editing; source review corrected it before tests. Existing application behavior was not weakened to satisfy fixture failures.

This is a locally implemented privacy prerequisite, not a complete Tutor source/fields/pricing integration. Next: native public teaser/visibility and per-payment-engine contracts before the next course source/card slice. Direct WPJM applications, EDD price queries/actions and broad host/language/vendor certification remain open. No commits, plugin/theme activation, release or intentional owner grid/settings changes. Native runner temporary directories were removed; final manifest/syntax/whitespace audit follows after any further continuation.

## Language transition continuation and final checkpoint — 2026-11-30

Continued after the Tutor prerequisite without another approval. WPML hook failures and silent scope mismatches were the next bounded M07 reliability gap. Free now confirms entry before catalogue callbacks, contains prior-lookup/switch/restore exceptions, confirms the prior code after restoration, discards uncertain HTML and marks later language work unavailable only within that PHP request. A restored failed entry can recover; arbitrary callback exceptions retain their existing finally/propagation behavior. No stored state, new public reset, vendor global assignment, new cache schema or Pro application change.

`node scripts/verify-language-context.js` passes Polylang **337 / 386 / 385** and each WPML4/5 `throw`/`mismatch` restoration mode **354 / 404 / 403**, plus guards. Covers throwing/silent entry failures, prior lookup, recovery, unconfirmed restoration, discarded HTML, later initial/REST/callback/SQL denial, and unavailable paired recounts with zero catalogue SQL. Earlier failure reproduction showed 10 assertions; the recovery oracle needed its explicit post restriction after model SQL-filter teardown and was corrected. Native WPML packages are still uncertified. Native Polylang frontend/REST backend/browser checks remain **281 / 342 / 327** plus guards; language guest and EDD actual unsaved editor browsers pass. The latest transition totals supersede earlier same-day model counts only.

Final audit before the manifest: **47 PHP syntax checks / 20 JavaScript parser checks** pass across both working trees, with all six card registration touchpoints retained. **23 Markdown documents / 688 local links** passed before adding this manifest. Both tracked `git diff --check` commands, staged checks and untracked whitespace checks pass; staging is empty. Focused production diffs were reviewed for privacy/query failure markers, state restoration, escapes, native/older-Free guards, preserved config and unrelated changes. A read-only audit found **zero** random fixture databases and **zero** native package directories. No commits, pushes, tags/releases, owner plugin/theme activation or intentional owner grid/settings changes occurred. Normal browser login/session/cache activity is not represented as a guarantee of zero WordPress writes.

The complete current dirty tree is **70 Free + 22 Pro files**, including preserved previous work. Free remains dev at e253a1f586bbcfd6e474bc53902b30cec71f6008; Pro remains main at 3511bf5d0fdba648f90aedc6ef9c43c38553e65c. Full native vendor activation/routing/paid extensions, actual translation packs, minimum-runtime versions and broad browser/theme/assistive-technology certification remain open. No full M07 or M10 milestone is claimed complete. The next substantive adapter work is the native public-course teaser/visibility/monetization contract described by GM-M10 and PRD 0015; direct job applications and EDD price queries/actions retain their independent gates. Do not restart foundations or request repeated milestone approval on resume.

### Complete working-tree manifest at this checkpoint

#### GridMaster Free — 70 files

- [admin/assets/builder.js](../../admin/assets/builder.js)
- [admin/views/builder.php](../../admin/views/builder.php)
- [ajax-filter-posts.php](../../ajax-filter-posts.php)
- [assets/blocks/editor.js](../../assets/blocks/editor.js)
- [assets/css/frontend-v2.css](../../assets/css/frontend-v2.css)
- [assets/js/frontend-v2.js](../../assets/js/frontend-v2.js)
- [docs/architecture.md](../architecture.md)
- [docs/free-pro-compatibility.md](../free-pro-compatibility.md)
- [docs/integrations.md](../integrations.md)
- [docs/prd/0012-public-catalogue-language-context.md](../prd/0012-public-catalogue-language-context.md)
- [docs/prd/0013-edd-source-and-price-card.md](../prd/0013-edd-source-and-price-card.md)
- [docs/prd/0014-public-open-job-source.md](../prd/0014-public-open-job-source.md)
- [docs/prd/0015-tutor-learning-content-boundary.md](../prd/0015-tutor-learning-content-boundary.md)
- [docs/prd/README.md](../prd/README.md)
- [docs/product-roadmap/12-development-roadmap.md](12-development-roadmap.md)
- [docs/product-roadmap/13-research-sources.md](13-research-sources.md)
- [docs/product-roadmap/15-implementation-log.md](15-implementation-log.md)
- [docs/product-roadmap/README.md](README.md)
- [docs/product-roadmap/milestones/GM-M06-host-compatibility.md](milestones/GM-M06-host-compatibility.md)
- [docs/product-roadmap/milestones/GM-M07-multilingual-context.md](milestones/GM-M07-multilingual-context.md)
- [docs/product-roadmap/milestones/GM-M08-edd-catalogues.md](milestones/GM-M08-edd-catalogues.md)
- [docs/product-roadmap/milestones/GM-M09-wp-job-manager.md](milestones/GM-M09-wp-job-manager.md)
- [docs/product-roadmap/milestones/GM-M10-tutor-course-catalogue.md](milestones/GM-M10-tutor-course-catalogue.md)
- [docs/product-roadmap/milestones/README.md](milestones/README.md)
- [docs/testing.md](../testing.md)
- [inc/Engine/Grid_Renderer.php](../../inc/Engine/Grid_Renderer.php)
- [inc/Engine/Query_Builder.php](../../inc/Engine/Query_Builder.php)
- [inc/Engine/Runtime_Policy.php](../../inc/Engine/Runtime_Policy.php)
- [inc/Facets/Term_Options.php](../../inc/Facets/Term_Options.php)
- [inc/Integrations/Language_Config.php](../../inc/Integrations/Language_Config.php)
- [inc/Integrations/Language_Context.php](../../inc/Integrations/Language_Context.php)
- [inc/Integrations/Language_Labels.php](../../inc/Integrations/Language_Labels.php)
- [inc/REST/Grids_Controller.php](../../inc/REST/Grids_Controller.php)
- [inc/Shortcode.php](../../inc/Shortcode.php)
- [inc/Sources/Job_Manager.php](../../inc/Sources/Job_Manager.php)
- [inc/Sources/Source_Registry.php](../../inc/Sources/Source_Registry.php)
- [inc/Storage/Grid_Repository.php](../../inc/Storage/Grid_Repository.php)
- [inc/Storage/Import_Review.php](../../inc/Storage/Import_Review.php)
- [scripts/verify-edd-browser.js](../../scripts/verify-edd-browser.js)
- [scripts/verify-edd-context.js](../../scripts/verify-edd-context.js)
- [scripts/verify-edd-native.js](../../scripts/verify-edd-native.js)
- [scripts/verify-job-facets-browser.js](../../scripts/verify-job-facets-browser.js)
- [scripts/verify-job-manager-browser.js](../../scripts/verify-job-manager-browser.js)
- [scripts/verify-job-manager-context.js](../../scripts/verify-job-manager-context.js)
- [scripts/verify-job-manager-native.js](../../scripts/verify-job-manager-native.js)
- [scripts/verify-language-browser.js](../../scripts/verify-language-browser.js)
- [scripts/verify-language-context.js](../../scripts/verify-language-context.js)
- [scripts/verify-multigrid-url-history.js](../../scripts/verify-multigrid-url-history.js)
- [scripts/verify-native-language-browser.js](../../scripts/verify-native-language-browser.js)
- [scripts/verify-polylang-native.js](../../scripts/verify-polylang-native.js)
- [scripts/verify-source-browser.js](../../scripts/verify-source-browser.js)
- [scripts/verify-source-builder.js](../../scripts/verify-source-builder.js)
- [scripts/verify-starter-blueprints.js](../../scripts/verify-starter-blueprints.js)
- [scripts/verify-tutor-native.js](../../scripts/verify-tutor-native.js)
- [tests/gm2-storage/run.php](../../tests/gm2-storage/run.php)
- [tests/public-contracts/edd-api-doubles.php](../../tests/public-contracts/edd-api-doubles.php)
- [tests/public-contracts/edd-fixtures.php](../../tests/public-contracts/edd-fixtures.php)
- [tests/public-contracts/edd-native-fixtures.php](../../tests/public-contracts/edd-native-fixtures.php)
- [tests/public-contracts/job-facet-fixtures.php](../../tests/public-contracts/job-facet-fixtures.php)
- [tests/public-contracts/job-manager-api-doubles.php](../../tests/public-contracts/job-manager-api-doubles.php)
- [tests/public-contracts/job-manager-fixtures.php](../../tests/public-contracts/job-manager-fixtures.php)
- [tests/public-contracts/job-manager-native-fixtures.php](../../tests/public-contracts/job-manager-native-fixtures.php)
- [tests/public-contracts/job-scale-fixtures.php](../../tests/public-contracts/job-scale-fixtures.php)
- [tests/public-contracts/language-api-doubles.php](../../tests/public-contracts/language-api-doubles.php)
- [tests/public-contracts/language-fixtures.php](../../tests/public-contracts/language-fixtures.php)
- [tests/public-contracts/language-label-fixtures.php](../../tests/public-contracts/language-label-fixtures.php)
- [tests/public-contracts/language-mapping-fixtures.php](../../tests/public-contracts/language-mapping-fixtures.php)
- [tests/public-contracts/polylang-native-fixtures.php](../../tests/public-contracts/polylang-native-fixtures.php)
- [tests/public-contracts/run.php](../../tests/public-contracts/run.php)
- [tests/public-contracts/tutor-native-fixtures.php](../../tests/public-contracts/tutor-native-fixtures.php)

#### GridMaster Pro — 22 files

- [assets/css/modules/base.css](../../../gridmaster-pro/assets/css/modules/base.css)
- [assets/js/pro-blocks-editor.js](../../../gridmaster-pro/assets/js/pro-blocks-editor.js)
- [docs/architecture.md](../../../gridmaster-pro/docs/architecture.md)
- [docs/free-pro-compatibility.md](../../../gridmaster-pro/docs/free-pro-compatibility.md)
- [docs/integrations.md](../../../gridmaster-pro/docs/integrations.md)
- [docs/testing.md](../../../gridmaster-pro/docs/testing.md)
- [gridmaster.php](../../../gridmaster-pro/gridmaster.php)
- [inc/Assets/Pro_Assets.php](../../../gridmaster-pro/inc/Assets/Pro_Assets.php)
- [inc/Blocks/Pro_Blocks.php](../../../gridmaster-pro/inc/Blocks/Pro_Blocks.php)
- [inc/Facets/Facet_Recounter.php](../../../gridmaster-pro/inc/Facets/Facet_Recounter.php)
- [inc/Facets/Job_Facets.php](../../../gridmaster-pro/inc/Facets/Job_Facets.php)
- [inc/Facets/Meta_Filter_Facet.php](../../../gridmaster-pro/inc/Facets/Meta_Filter_Facet.php)
- [inc/Facets/Meta_Range_Facet.php](../../../gridmaster-pro/inc/Facets/Meta_Range_Facet.php)
- [inc/Facets/Woo_Facets.php](../../../gridmaster-pro/inc/Facets/Woo_Facets.php)
- [inc/Query/Job_Manager_Query.php](../../../gridmaster-pro/inc/Query/Job_Manager_Query.php)
- [inc/Query/Pro_Query.php](../../../gridmaster-pro/inc/Query/Pro_Query.php)
- [inc/Query/Public_Meta.php](../../../gridmaster-pro/inc/Query/Public_Meta.php)
- [tests/test_facet_recounter_cache.php](../../../gridmaster-pro/tests/test_facet_recounter_cache.php)
- [tests/test_meta_facets.php](../../../gridmaster-pro/tests/test_meta_facets.php)
- [tests/test_public_http_policy.php](../../../gridmaster-pro/tests/test_public_http_policy.php)
- [tests/test_quote_submission.php](../../../gridmaster-pro/tests/test_quote_submission.php)
- [tests/test_sku_search_toggle.php](../../../gridmaster-pro/tests/test_sku_search_toggle.php)

## Tutor T01 oracle follow-up and final audit refresh — 2026-11-30

Continued into the next native course contract step after the preceding checkpoint. Added ten native-only API oracles to the existing Tutor fixture: guarded public level/duration APIs, missing/unknown values, structured versus CSS-dependent display output, seconds-only semantics, no metadata repair/zero SQL after priming, bounded instructor/dashboard author query and distinction from generic public overviews. No new course source/card or application behavior is shipped by these tests. Source evidence identifies separate public archive hooks, instructor user-meta relationships and pricing-engine/read-only gates; PRD 0015 and GM-M10 retain the precise next task. Do not use the unbounded/dashboard helpers or a public-learning flag as a public catalogue authorization shortcut.

Latest `GM_TEST_WOO=1 node scripts/verify-tutor-native.js`: default **295 / 369 / 368 / 309 / 430**, filtered lesson **296 / 370 / 369 / 310 / 431**, each plus guards. The initial author-identity oracle compared an integer with WordPress's normalized numeric string; it now compares numeric identity. No application workaround or unbounded probe was added.

The complete **70 Free + 22 Pro** manifest above is unchanged. Final syntax/whitespace/link refresh: **47 PHP / 20 JS**, **23 Markdown documents / 780 local links** pass; both repositories' tracked/staged and untracked whitespace checks pass, staging is empty. Refreshed base/native Woo suite after the language transition change passes **225 / 269 / 268 / guard / 239 / 330**. Native and model/browser evidence is recorded above; no additional vendor certification is implied. Native package directories and random fixture databases are cleaned by each runner. Heads/branches remain unchanged, and no commit/push/tag/release, owner plugin/theme activation or intentional owner grid/settings change occurred.

## Cross-engine continuation — 2026-11-30

`scripts/verify-browser-matrix.js` reuses installed Playwright 1.65.0, validates an explicit engine allowlist and runs suites independently. Optional official binary downloads and profiles live in a unique owned temporary directory, removed in `finally`; no npm/package, owner plugin/theme or saved-grid changes. Failures remain failures, including launch failures. `GM_TEST_BROWSER_ENGINES=chromium node scripts/verify-browser-matrix.js` passed theme/public/shared-host/unsaved-Builder suites.

`GM_TEST_DOWNLOAD_BROWSERS=1 GM_TEST_NATIVE_BROWSERS=1 GM_TEST_BROWSER_ENGINES=firefox,webkit node scripts/verify-browser-matrix.js` returned failure honestly: Firefox 159.0 (build 1572) exited before loading a page with “Could not find profile folder”, including a retry with owned local profiles. WebKit 27.2 (build 2388) launched, but live local-site navigation timed out in all four common suites. WebKit **passed** recorded native Polylang frontend/REST and WP Job Manager response journeys, including independent grids, RTL search geometry, history/reset/error/retry/mobile/teardown. Their real PHP/database fixtures also passed. Recorded-response replay is narrower than live vendor/site certification. No Firefox support, branded Safari, real device or broader theme compatibility is inferred. Temporary binary/package directories were removed by their runners. Exact backend totals remain in the execution log.

## Tutor public overview source — 2026-11-30

Continued GM-M10 after the privacy/API prerequisite. Added the dormant `tutor-lms/courses` descriptor, native configured course identity and `Tutor_Catalogue` readiness/policy guard, reusing the existing WP_Query/aggregate/card/Builder paths. Generic and explicit course queries/cards/legacy controls fail closed for four unadapted native catalogue hooks; direct projections enforce source type/schema. Existing paid/free public overviews stay independent of lesson access. No course pricing, enrollment, user state, data migration or separate builder. The shared public-type policy reaches guarded Pro consumers; no additional Pro application file change was needed for this source-only slice.

Native 4.1.3 plus Woo command: default **367 / 446 / 445 / guard / 381 / 507**, filtered course/lesson **368 / 447 / 446 / guard / 382 / 508**. Base/Woo **227 / 271 / 270 / guard / 241 / 332**. Actual unsaved Chromium Builder and source-helper checks pass; no attempted grid writes. Native bootstrap moved before descriptor discovery, still registration-only in disposable databases. Two fixture errors (`page` versus internal `paged`, nonexistent `available` count key versus existing `unavailable` taxonomy list) were corrected without application workarounds. PRD 0016 records exact scope and remaining certification. The preceding manifest is historical; the final continuation manifest below supersedes it.

## Tutor public fields and fixed native difficulty — 2026-11-30

Continued GM-M10 sequentially after the source slice: one Pro course-detail block exposes public difficulty/duration; the next slice adds fixed native difficulty through `query.tutor_difficulty`. All six card registration touchpoints are complete (PHP/editor, both whitelists, Free inserter and outline); toolbar quick-add is deliberately omitted for a secondary component. Existing runtime/source/aggregate/card/editor contracts are reused. Free provides dormant source/public policy and retains premium rules; Pro supplies guarded native fields and fixed query semantics. No new framework, persisted migration, student/enrollment/price/instructor lookup or owner activation/save was added.

Native duration validates the fixed public field before vendor casts, confirms structured values, matches public precision with standalone pluralized formatting and hides missing values. API/malformed failures return a redacted status. Two primed course cards add zero SQL/metadata writes. Literal escaping and shortcode text, private/password/learning/policy rejection and native labels are covered. Fixed `all_levels`/empty/omitted means any difficulty; specific built-in levels match exactly, including native exclusion of All Levels courses. The native query oracle, authored restriction intersections, search, initial/dynamic counts, missing-provider/cache rejection and restoration agree. Unknown/inactive saved fields/rules remain until explicit edit/clear; source review warns without deleting data and explicit clear restores focus.

Executed final course command: `GM_TEST_WOO=1 node scripts/verify-tutor-native.js` — default **388 Free / 513 paired / 512 reverse / guard / 402 Woo-Free / 574 Woo-paired**; custom course/lesson **389 / 514 / 513 / guard / 403 / 575**, all zero failures. Earlier `GM_TEST_BROWSER=1 GM_TEST_WOO=1` field-only checkpoint passed **370 / 489 / 484 / guard / 384 / 546** and custom **371 / 490 / 485 / guard / 385 / 547**, plus native-response Chromium journeys for both identities. These earlier replay totals include four snapshot assertions; they precede the fixed-query slice. No live native Tutor web installation/payment/learning certification is implied.

Actual unsaved `verify-tutor-editor-browser.js`, `verify-source-browser.js` and helper `verify-source-builder.js` pass block insertion/inspector, unknown field/rule retention, explicit removal/focus, cross-source warnings, inactive-rule disabling, mobile and long RTL/LTR text. Grid writes are blocked and none were attempted. `verify-starter-blueprints.js` passes all six registrations plus 6 existing presets/37 nested blocks/21 facets. A new course preset/visitor course filter is not shipped yet.

Refreshed shared suites: base/native Woo **227 / 271 / 270 / guard / 241 / 332**; native EDD 3.7.3 plus Woo **229 / 288 / 287 / guard / 243 / 349**; native WPJM 2.4.12 without browser export **241 / 321 / 320 / guard**; native Polylang 3.9.2 frontend and REST each without export **283 / 330 / 329 / guard**. Language models: Polylang **339 / 388 / 387 / guard**; WPML4/5 throw and mismatch modes each **356 / 406 / 405 / guard**. Those latter tests are API models, not paid WPML certification. Native EDD/WPJM/Polylang refreshes preceded the fixed Tutor query adapter; the final base/Woo and language model suites include it.

Standalone meta **25**, recount **30**, quote **21**, SKU **13**, HTTP compatibility guard **13 each** absent/older/custom helpers, storage **83** and URL/history **15** pass. Chromium 158.0.8127.18 common matrix passes live Storefront/reset/RTL geometry, public guest filtering/failure/count recovery, shared host bridge and unsaved source editor. WebKit/Firefox outcomes remain the narrower evidence described above. No native paid addons, broad themes/editors/versions, real devices/assistive technologies or course monetization/enrollment/instructor/rating flows are certified.

Final working-tree syntax scan: **53 PHP / 27 JS** passed. Both tracked/staged `git diff --check` and complete untracked text whitespace checks pass; staging is empty. An overly broad first whitespace scan additionally found pre-existing trailing whitespace outside changed hunks in Shortcode/frontend/Pro bootstrap files; those unrelated lines were preserved and the scoped required checks passed. Read-only cleanup audit confirms **zero** random contract databases and **zero** owned native/browser temporary directories. Both HEADs remain unchanged. No commit/push/tag/release, owner plugin/theme installation/activation/switch or intentional owner grid/settings mutation. Normal login/session/cache activity is not a promise of zero WordPress writes.

Next independent implementation task: source-scoped visitor difficulty, reusing exact native semantics and fixed-plus-visitor AND/provider/count boundaries. Pricing/payment engines, instructor relationships, ratings, enrollment and wider certification remain separate evidence gates. See PRD 0016, Pro PRD 0005 and GM-M10; earlier manifests/results are historical checkpoints.


## Native visitor course filter, starter and shared Reset fix — 2026-11-30

Continued through the next two GM-M10 slices. Pro publishes `tutor-difficulty` with a fixed, source/configuration-scoped virtual key. Existing meta transport/URL/history/chips/reset/lifecycle are reused; the native adapter consumes the identity separately from raw-meta SQL. Values are strictly one native built-in level (or empty any); undeclared/malformed/multiple/conflicting controls reject state. Free validates required native control/query capabilities even with empty visitor state. Fixed and visitor predicates remain independent AND groups, sharing source SQL/category counts. No student, price, instructor or arbitrary protected field access.

Added Public Course Catalogue to the existing blueprint modal. It requires the reviewed matching source, schema, Pro and all loaded capabilities; it keeps the actual configured native type and existing fixed/include rules while explicitly replacing card/filter composition. No save, source switch or plugin activation. Actual unsaved editor/helper/registration checks pass: native block/inspector, unknown fields/rules, native facet/help, cross-source review/focus, inactive retained rules, custom-type/fixed-rule preservation and starter output. Current starter registry totals **7 presets / 44 nested blocks / 26 facets**, including all six new-card registration checks.

Native browser replay exposed an existing shared reset bug: first-only reset binding left later Reset controls unbound when Active Filters came first, and gave Clear All both direct/delegated handlers. The focused offline regression failed before the fix. One scoped delegated handler now handles both retained selectors once, including multiple/late controls; no new global listener. Offline URL/history tests now **16** pass; real native course replay verifies keyboard Reset after Active Filters, one request for Reset/Clear All, fixed-rule preservation and sibling isolation. A separate earlier snapshot failure was test-only: WordPress rendering overwrote the loop's global `$id`; dedicated snapshot variables fixed the fixture. No vendor/core file was changed.

Final `GM_TEST_BROWSER=1 GM_TEST_WOO=1 node scripts/verify-tutor-native.js`: default **390 Free / 553 paired / 540 reverse / guard / 404 Woo-Free / 602 Woo-paired**, custom **391 / 554 / 541 / guard / 405 / 603**; zero failures. Paired totals include 12 native snapshot assertions (4 source/card + 8 visitor). Both course-field and visitor-control Chromium replay suites pass for both configured native identities. The command uses official checksum-pinned 4.1.3 only in owned temporary packages/fresh databases, not owner activation or native save/payment/learning lifecycle.

After the frontend fix, `GM_TEST_BROWSER=1 node scripts/verify-job-manager-native.js` passes **241 / 340 / 320 / guard** plus native visitor browser replay. `GM_TEST_BROWSER=1 node scripts/verify-polylang-native.js` frontend and REST each pass **283 / 344 / 329 / guard** plus independent RTL/native language browser journeys. Base/Woo remains **227 / 271 / 270 / guard / 241 / 332**. Chromium common matrix passes all four suites (Storefront/reset/RTL geometry, live guest/error/count/retry/isolation, shared host bridge, unsaved Builder). Live lifecycle **9 scenarios / 3 explicit requests**, Pro countdown lifecycle and native unsaved Gutenberg embed cleanup/aborted-request checks pass. The course editor preset/helper/registration suites also pass after the final Builder change. Firefox launch and live WebKit navigation remain the previously recorded environment limits; WebKit's earlier replay evidence does not verify these new course/reset changes.

Next task is the independent GM-M10 read-only pricing/monetization oracle for Tutor/Woo/EDD before a price card. Verify public visibility, currency/tax/formatting, missing/unpurchasable products, failures, metadata repair and enrollment-dependent output. Native activation/save/paid addons, broad versions/themes/editors/browsers/assistive technologies and large Tutor catalogues remain uncertified. Instructor, ratings and enrollment contracts remain separate. Earlier field/fixed-query checkpoints and manifests are historical; the following manifest is current.


Final continuation audit: **27 changed Markdown files / 929 local links** and code fences pass. Read-only final cleanup audit confirms **zero random contract databases** and **zero owned native/browser temporary directories**. **55 PHP / 28 JS** parse successfully; both repositories' tracked/staged `git diff --check` and complete untracked-text whitespace checks pass; staging remains empty and HEADs are unchanged. All native/browser runner-owned directories were removed. Current file manifest below contains **86 Free + 26 Pro** files, including preserved prior-session changes. The earlier 53/27 and 84/25 figures precede the visitor control. Native source/field/query/control features use modern saved definitions; legacy aliases keep their generic overview and shared privacy behavior, with no new legacy difficulty attribute/migration.

## GM-M03.1 — Optional integration addons and future opt-in rule — 2026-11-30

The owner explicitly added a startup requirement before further integration features: a manager Addons panel/page, per-integration switches and dormant blocks/functions when disabled, applying to future adapters. Implemented [GM-M03.1](milestones/GM-M03.1-optional-addons.md) / [PRD 0017](../prd/0017-optional-integration-addons.md) with one Free allowlist, schema-1 non-autoloaded option and native manager form. No dependency installation, activation or owner option/grid mutation was used for testing. Both AGENTS now carry the standing rule; the roadmap remains authoritative in Free.

Nine switches cover native Woo/EDD/WPJM/Tutor and Elementor/Beaver/Bricks/WPBakery/Classic Widget. Existing option-absent sites retain the frozen nine defaults; new first activations initialize all off, and future IDs default off even on legacy sites. Reads never migrate settings. Unknown future keys survive saves; unknown schemas refuse writes. Separate capability, POST, scalar/valid nonce and full bounded input checks precede one option write/readback. Storage failure is an honest error. Changes fully apply to new requests; reload editors and purge external HTML caches.

Disabled sources remain visible with `addon_disabled`/no capabilities and an Addons link, while native PHP/client blocks, whitelists/inserters, provider includes/hooks, facets, commerce actions and frontend modules are gated. Generic/legacy/REST/direct SQL/card paths cannot bypass disabled native content or stale Woo settings on a generic source. Neutral REST rating/status defaults remain valid; zero price is still an active constraint. Unregistered stored fallback HTML is omitted through priority-99 pre/final render guards (a core priority-10 preset callback otherwise reset an early short circuit). No core file was changed.

The final include audit caught a second Woo bridge require in the shared block file; it now observes the switch, with an include-file regression. Generic bookmarks retain their native fallback while external settings stay visible but disabled; Free sale/discount/gallery controls also retain unavailable selections, and disabled Woo previews omit invented badges. Shared safety/language/field foundations and shared editor files stay loaded. This is optional module/registration/asset gating, not a promise of zero shared-code parsing or mid-request class unloading. Current Pro advertises `ADDONS_API=1`; the page warns on older premium builds that cannot guarantee complete dormancy. Missing-marker tests are simulations, not older-package certification.

Final addon database acceptance (each mode owns a fresh random database):

| Selection | Free | Paired | Reverse | Woo-Free | Woo-paired |
| --- | ---: | ---: | ---: | ---: | ---: |
| All off | 139 | 161 | 161 | 139 | 161 |
| WooCommerce only | 98 | 108 | 108 | 98 | 108 |
| EDD only | 130 | 152 | 152 | 130 | 152 |
| WPJM only | 130 | 152 | 152 | 130 | 152 |
| Tutor only | 130 | 152 | 152 | 130 | 152 |
| Each of Elementor / Beaver / Bricks / WPBakery / Widget, separately | 139 | 161 | 161 | 139 | 161 |
| Unknown schema | 139 | 161 | 161 | 139 | 161 |

Command: `GM_TEST_WOO=1 node scripts/verify-addons.js`; **7,995 assertions plus 11 Pro-only guards**, zero failures. PHP warnings/notices fail this new fixture. Scenarios include secondary include gating, native fallback suppression/preview, core/static functionality, normalized core REST render, source-marker/generic rule denial, saved native markup/rules/facets, read-only defaults, non-autoload, future keys/schema, capability/GET/nonce/nested-input/storage failure, actual native Woo coexistence and model builder detection. Enabling each addon in a fresh process proves startup loading; in-request safety checks do not claim unloading or dynamic bootstrap recovery.

`node scripts/verify-addons-browser.js`: actual admin form/scoped CSS, nine labeled checkboxes, keyboard Space, eight desktop/tablet/mobile/RTL geometry cases, nonce/form submission intercepted with 204, unsaved disabled registry/retained unknown markup/source notice/Addons link, retained external provider and Woo badge/gallery states — PASS. No owner addon/grid write reaches the server. Real handler writes are exercised only in disposable databases. The intercept originally navigated to synthetic HTML and caused a Chromium view-transition error; 204 keeps the owner document intact without suppressing app errors.

`verify-source-builder.js`, `verify-starter-blueprints.js` and `php tests/gm2-storage/run.php` pass; starter checks cover all gated native and generic bookmark blocks at all six registration points, seven presets/44 nested blocks/26 facets; storage remains 83 assertions. Optional primary toolbar additions are not needed for this registration-only feature. `GM_TEST_BROWSER_ENGINES=chromium node scripts/verify-browser-matrix.js` passes all four common suites with Chromium 158.0.8127.18 / Playwright 1.65.0. Earlier Firefox launch/live WebKit limits remain, with no new broad certification claim.

Public/Woo baseline remains **227 / 271 / 270 / guard / 241 / 332**. Standalone official EDD 3.7.3 + Woo remains **229 / 288 / 287 / guard / 243 / 349**. Official WPJM 2.4.12 + recorded visitor browser remains **241 / 340 / 320 / guard**, zero failures. Standalone official Tutor with browser/Woo remains default **390 / 553 / 540 / guard / 404 / 602**, custom **391 / 554 / 541 / guard / 405 / 603**, zero failures. Those commands were rerun during addon implementation; later secondary-include/preview fixes are separately covered by the final addon/registration/browser checks and preserve enabled behavior. Wider native activation, vendor editor/theme/version/browser/accessibility and third-party cache certification remain open.

## GM-M10 — First native monetary API contracts, no public price card — 2026-11-30

Continued to the next pricing prerequisite after Addons. Added optional `tutor-pricing-fixtures.php` and composed the existing pinned EDD runner around the Tutor runner only for `GM_TEST_TUTOR_PRICING=1`; flag-free EDD behavior is unchanged. Native functions run against unmodified official Tutor 4.1.3 / EDD 3.7.3 / optional existing Woo 11.3.1 in owned packages/fresh databases. No native checkout/activation/save UI, price card, pricing source capability or customer state transport was added.

Verified base native free/paid-zero/sale/currency formatting and zero SQL/metadata writes after priming; distinct native Tutor/Woo/EDD return types; raw filtered HTML/exception propagation; separation from the enrolled-price template hook; configured inclusive-tax authenticated label differences and per-course tax exclusion; native country-name/numeric-code/rate mapping; private/hidden/missing Woo product behavior; private EDD linked pricing and variable-default repair writes. An initial country fixture incorrectly passed ISO `US`; the native API expects a country name, and the corrected fixture derives native name/code data. This was a fixture assumption, not a vendor patch.

`GM_TEST_TUTOR_PRICING=1 GM_TEST_BROWSER=1 GM_TEST_WOO=1 node scripts/verify-edd-native.js`: default native identities **412 Free / 590 paired / 577 reverse / guard / 431 Woo-Free / 644 Woo-paired**; custom identities **413 / 591 / 578 / guard / 432 / 645**, zero failures. Both course-field/visitor browser replays pass for both native identities; these replay existing public course behavior, not an unimplemented price card. Combined paired counts include 12 existing native snapshot assertions. All temporary packages are removed by nested finally paths.

These getters cannot be copied directly into a public price card: native null does not mean free, lower getters expose private linked prices, price output has unsafe filter boundaries, tax labels depend on authentication, and Tutor→EDD reads can repair metadata. [PRD 0016](../prd/0016-tutor-public-course-source.md) owns public findings; Pro's field PRD links them without advertising a price field. Source evidence is pinned in LMS-TUTOR-04.

**Immediate next task:** finish the public monetary policy and exclusive/customer-tax/billing oracles, linked product/password/access and missing/unsupported-engine behavior, then implement a conditionally loaded Pro course-price adapter/card with all six registrations. Reuse native formatting and scope EDD repair suppression to the linked download ID. Avoid customer/enrollment data in public HTML/caches/attributes. Instructor, ratings, enrollment, paid extensions, coupons/subscriptions and broad certification remain independent work. No approval is required to continue the authorized sequence.

The following manifest is current and includes all preserved earlier changes. Final syntax/link/whitespace/cleanup results are appended before the manifest after verification.

Final addon/pricing-contract checkpoint: **62 PHP / 30 JS** syntax checks pass; **34 changed Markdown / 1,024 local links** and fences pass. Both repositories' tracked/staged whitespace checks and complete untracked-text checks pass. Branches/HEADs remain unchanged, staging is empty and no tracked files were deleted. Read-only cleanup audit confirms **zero random contract databases** and **zero owned native/browser temporary directories**. Current manifest: **102 Free + 27 Pro**, including all preserved preceding work. Owner addon/grid settings were not intentionally written; browser POSTs were intercepted and actual test writes stayed in disposable databases.

## GM-M10 — Public course price and linked Woo continuation — 2026-11-30

Implemented `gridmaster-pro/tutor-price` with a regular-price toggle, existing source-capability/inserter/outline flow and all six registration points (secondary component, so no primary-toolbar quick-add). Pro's `Tutor_Price.php` is loaded only with the Tutor Addons switch. Native explicit free/paid, bounded regular/sale amounts and native currency formatting are supported; configured tax, invalid/unknown types/currencies and custom monetary/access/template policies get a redacted public course pricing-options link. Native course privacy remains unconditional; no student, enrollment, billing or checkout calls. Free retains premium markup and owns only shared registration/addon/capability vocabulary. No new option, migration, endpoint, query transport or frontend script.

Then implemented a separate `Tutor_Woo_Price.php`, loaded only with both Tutor and Woo switches/native Woo APIs. Support is deliberately bounded to public/password-free root native simple products and Woo >=11.3.1,<11.4 (only 11.3.1 tested). Hidden shop products may back public courses. Preserve native purchasability and currency formatting, reject tax and custom modern/deprecated price/access/currency hooks, unsupported products and invalid links. Recognize exact native deprecated forwarding and pure scheduled-sale reconciliation callbacks; stale sale windows use the correct native active price without writes. Native zero-priced products remain currency amounts, distinct from explicit free courses. The existing `gridmaster_card_contexts` seam primes related post/meta/term caches without changing its payload: eight products need **three preparation SQL and zero per-card SQL**. Batch errors fail closed for the remainder of the request without per-card retries. Independent Woo disable overrides warmed capabilities and preserves saved definitions.

Tests added in Free: `tutor-price-card-fixtures.php`, `tutor-woo-price-fixtures.php`, `tutor-linked-pricing-fixtures.php`; existing native/monetary/field/Addons/editor/source/registration/browser fixtures extended. Source registration, known/unknown/default sale types, public/private/password/draft/learning/missing contexts, raw-value/format/UTF-8 budgets, native EUR, currency identities, tax and custom-policy fallback, metadata exceptions, guest/admin parity, no writes/extra hydrated SQL, initial and saved REST, both addon gates/recovery and failed batch are covered. Actual unsaved editor insertion/toggle/source-change warnings/focus/mobile/RTL and native recorded two-grid free/sale plus linked Woo HTML journeys pass. Owner grid/settings writes remained blocked/intercepted; native writes ran only in random disposable databases.

Initial tests caught two harness assumptions (WordPress stores boolean metadata as scalar strings; currency symbols may be literal or entities) and an overly broad application policy that rejected Woo's own price hooks. The final code recognizes only the traced native deprecated wrapper/read-only sale callback and checks delegated old/custom hooks separately. No vendor hooks were removed and no vendor files were modified. This also uncovered the plural currency-symbol/formatter-argument policy seams; focused negative cases now cover them.

Final commands and exact results are recorded below. The final price contract and limitations are owned by [Pro PRD 0006](../../../gridmaster-pro/docs/prd/0006-public-tutor-course-price.md); Free source/REST contracts are unchanged. Native packages use the pinned checksums in LMS-TUTOR-04/05. Normal vendor activation/schema upgrades/monetization UI, paid integrations, customer tax, linked EDD prices and wider host/version/browser/assistive-technology certification remain open. No install/activation/owner grid/settings mutation, commit, push, tag or release was performed.

**Next task:** linked EDD monetary contract/provider, including linked public identity and scoped default-repair suppression, bounded hydration/options, custom/customer-price detection, error/redaction and both optional switches. Keep unknown modes unavailable; instructor/rating/enrollment and wider certification remain independent. Standing continuation authorization applies.

Final functional verification:

- `GM_TEST_TUTOR_PRICING=1 GM_TEST_BROWSER=1 GM_TEST_WOO=1 node scripts/verify-edd-native.js`: default identities **416 Free / 660 paired / 647 reverse / guard / 441 Woo-Free / 768 Woo-paired**; custom identities **417 / 661 / 648 / guard / 442 / 769**, zero failures (**5,869 assertions + two dependency guards**). Includes the native monetary/linked prerequisite oracles and public cards; paired counts include twelve snapshot assertions. Both native course/visitor Chromium replays pass for both identities, including two linked Woo HTML placements at mobile LTR/RTL.
- `GM_TEST_WOO=1 node scripts/verify-addons.js`: **8,216 assertions + eleven Pro-only guards**, zero failures. Off/each five builder switches/malformed each **142 / 166 / 166 / 142 / 166**; Woo-only **101 / 113 / 113 / 101 / 113**; EDD-only and WPJM-only each **133 / 157 / 157 / 133 / 157**; Tutor-only **131 / 155 / 155 / 131 / 155**. Native price blocks/provider includes and the dual-switch linked provider are covered. This last addon run preceded only additional currency-policy validation/fixtures; it did not change addon/startup contracts.
- `node scripts/verify-tutor-editor-browser.js` and `node scripts/verify-addons-browser.js`: pass actual unsaved insertion/inspector/source review/focus/retained disabled definitions, nine-switch admin UI, intercepted nonce-bearing form, responsive/RTL geometry. No owner grid/settings write.
- `GM_TEST_WOO=1 node scripts/verify-public-contracts.js`: **227 / 271 / 270 / guard / 241 / 332**, zero failures. Last run preceded only additional currency-policy validation/fixtures; native card suites subsequently cover those changes.
- `node scripts/verify-starter-blueprints.js`: all six registrations, **seven presets / 44 nested blocks / 26 facets**, pass. `node scripts/verify-source-builder.js`: pass capability/review/retention cases. `php tests/gm2-storage/run.php`: **four suites / 83 assertions**, pass. `node scripts/verify-multigrid-url-history.js`: **16 cases**, pass.

Final audit: **67 PHP / 30 JS** parser checks pass; **35 changed Markdown files / 1,049 local links** and fences pass. Both repositories pass tracked/staged diff whitespace and full untracked text whitespace checks. Staging remains empty, no tracked deletion, and both branch/HEAD identities remain unchanged. Read-only cleanup confirms **zero random contract databases and zero owned native/browser package directories**. Current preserved manifest is **105 Free + 30 Pro files**. Self-review covered the Free producer/Pro consumers, all new provider code, raw input/escaping, native/custom/deprecated hook boundaries, conditional includes/assets, public privacy, SQL batching and request failure behavior. No release/Git publication operation was run.

## GM-M10 — Linked EDD course price continuation — 2026-11-30

Implemented bounded linked EDD pricing for the existing Course Price block. Both Tutor and EDD Addons must be enabled; either disabled switch omits the new provider/preparation hook at startup and overrides warmed capabilities at runtime. No new addon ID, block name, saved attribute, preset migration, endpoint, frontend module or query schema. Free-only retains premium definitions. The existing registration/inserter/outline contracts remain covered at all six touchpoints; secondary-block toolbar quick-add remains optional and omitted.

The separate Pro adapter supports official EDD 3.7.3 fixed and variable/default prices on public password-free root default downloads linked to public courses, using native currency formatting and preserving default-zero/lowest-price semantics. Initial version guard is >=3.7.3,<3.8; only 3.7.3 is executed evidence. Explicit free course types remain distinct from zero-priced products. Configured tax, custom monetary/settings/type hooks, unsupported products, corrupt/oversized options and invalid links use the existing localized pricing-options fallback. No customer, cart, file-delivery, enrollment or checkout APIs, metadata migration or price HTML cache. Eight linked downloads hydrate in **two preparation SQL and zero per-card SQL**. Failed batches remain unavailable for that request without per-card retries. Repeated product DOM IDs are removed and currency output remains isolated for RTL.

Native source tracing found writes in EDD's default selection and legacy service-type reads. The adapter scopes repair suppression to the linked record/key and restores it in `finally`; unsupported legacy services are detected without invoking the migrating type getter. Relevant raw setting shapes are checked before EDD can substitute defaults for malformed empty values. Native callback/priority recognition is restricted to traced policies. The owning implementation/security contract stays in [Pro PRD 0006](../../../gridmaster-pro/docs/prd/0006-public-tutor-course-price.md). No vendor hook is removed or vendor file edited. Invalid-storage fixtures bypass native write sanitizers only inside disposable databases; early fixture sanitization and native-service policy failures were corrected before the final passing runs.

This continuation's application/test files: Free `admin/assets/builder.js`, `scripts/verify-native-course-browser.js`, `tests/public-contracts/addons-fixtures.php`, `tutor-price-card-fixtures.php`, `tutor-pricing-fixtures.php`, and new `tutor-edd-price-fixtures.php`; Pro `gridmaster.php`, `assets/js/pro-blocks-editor.js`, `inc/Blocks/Tutor_Price.php`, and new `inc/Blocks/Tutor_EDD_Price.php`. Owning architecture/integrations/compatibility/testing, Free PRD 0016, Pro PRD 0006, roadmap/index/milestone/research and this log document the behavior. The complete manifest below also includes preceding preserved work.

Final functional verification (zero failures):

- `GM_TEST_TUTOR_PRICING=1 GM_TEST_BROWSER=1 GM_TEST_WOO=1 node scripts/verify-edd-native.js`: default identities **416 Free / 751 paired / 738 reverse / guard / 441 Woo-Free / 859 Woo-paired**; custom identities **417 / 752 / 739 / guard / 442 / 860**. **6,415 assertions + two Pro-only dependency guards**. Paired counts include twelve snapshot assertions. Native course/visitor Chromium journeys pass for both identities, including two linked EDD and Woo placements, native prices, mobile LTR/RTL, search/paging/history/reset/empty/retry/teardown. Linked EDD covers fixed/zero/free/variable/missing/invalid/default-zero, EUR/JPY, malformed amounts/settings/options, 200-option boundary, native service no-migration, guest/admin access, unknown callbacks without invocation, scoped guard restoration/legitimate later writes, initial/saved REST, addon disable/recovery and failed batches.
- `GM_TEST_WOO=1 node scripts/verify-addons.js`: **8,249 assertions + eleven Pro-only guards**. Off/each five builder switches/malformed each **142 / 167 / 167 / 142 / 167**; Woo-only **101 / 114 / 114 / 101 / 114**; EDD-only and WPJM-only each **133 / 158 / 158 / 133 / 158**; Tutor-only **131 / 156 / 156 / 131 / 156**. Both prerequisite-only states assert that the new linked provider stays unloaded.
- `GM_TEST_BROWSER=1 GM_TEST_WOO=1 node scripts/verify-tutor-native.js` without EDD: default **394 / 623 / 610 / guard / 408 / 720**; custom **395 / 624 / 611 / guard / 409 / 721**; both native Chromium journeys pass for both identities. Absent EDD does not advertise linked monetary capability.
- `GM_TEST_ADDONS_FIXTURE=tutor-lms GM_TEST_WOO=1 node scripts/verify-edd-native.js`: native EDD present with its addon off, **131 / 156 / 156 / guard / 131 / 156**. With `GM_TEST_ADDONS_FIXTURE=edd` instead: Tutor addon off, **133 / 158 / 158 / guard / 133 / 158**. Disabled providers remain dormant against the real EDD package.
- `GM_TEST_WOO=1 node scripts/verify-public-contracts.js`: **227 / 271 / 270 / guard / 241 / 332**. `node scripts/verify-starter-blueprints.js`: all six registration points and **seven presets / 44 nested blocks / 26 facets**. `node scripts/verify-source-builder.js`: pass source capability/review/retention. `php tests/gm2-storage/run.php`: **four suites / 83 assertions**.
- `node scripts/verify-tutor-editor-browser.js`: actual unsaved insertion/inspector toggle/source-review/focus/mobile/RTL pass. `node scripts/verify-addons-browser.js`: nine switches, keyboard, eight responsive/direction cases, intercepted nonce-bearing submission, disabled registry/retained markup pass. Ordinary owner login/session/cache activity is possible; grid/settings POSTs were blocked/intercepted. Intentional native data writes were confined to random disposable databases.

Normal vendor activation/schema upgrades/monetization UI/native saves, paid extensions, personalized tax/subscriptions/access policies, broader vendor/host/runtime versions, Firefox/WebKit and assistive-technology certification remain open. No owner Tutor/EDD install or activation was performed. No commit, push, tag, release or dependency installation was performed. The whole GM-M10 milestone remains in progress.

**Next implementation:** the public instructor identity/access/batching contract, followed only by supported public instructor card UI. Trace the actual native instructor APIs and multiple-instructor model before selecting fields; do not assume `post_author`, expose email/private user metadata, or include enrollment/student state. Keep this under the existing Tutor Addons switch and preserve unavailable saved definitions. Standing continuation authorization applies.

Final audit: **69 PHP / 30 JS** parser checks pass across every changed/untracked application/test file in both repositories. **35 changed Markdown files / 1,064 local links** and fences pass. Both tracked/staged `git diff --check` and complete untracked-text whitespace checks pass after removing one extra documentation EOF blank line. Staging is empty; no tracked deletion; Free `dev` / Pro `main` and both HEADs remain unchanged. Read-only cleanup audit confirms **zero random contract databases and zero owned native/browser temporary directories**. The current complete manifest is **106 Free + 31 Pro files**, including preserved prior work. Self-review covered both hook producers/consumers, conditional startup/capabilities, public/private/password boundaries, read-only native getters, input/HTML/UTF-8 budgets, exception cleanup, SQL batching, retained saved definitions and separate Free-only paths.

## GM-M10-I01/I02/I03 — Public instructors, field and profile links — 2026-11-30

Owner requested the next two or three related tasks, then combined verification. Implemented all three together:

1. **GM-M10-I01:** native primary/additional instructor identity, public visibility and bounded preparation. A separate optional Pro provider uses the existing card-context preparation seam without changing its payload. It fetches only public name/profile projections for the current public page, with one prepared bounded SQL for eight courses and zero per-card SQL. No native raw-user getter payload or arbitrary user-meta hydration. Duplicate primary/additional identities are removed; order is primary then additional IDs ascending. Exact canonical relationship/status values and supported native utility class are required. Additional instructors must be approved; explicit pending/blocked/unknown primary statuses are excluded, deliberately stricter than the native relationship getter.
2. **GM-M10-I02:** Instructors choice in existing Course Detail, additive `tutor-instructors` source capability/review and a localized labelled semantic name list with direction isolation. Old difficulty/duration, default field and unknown saved attributes remain intact. Missing/hidden values hide, malformed/storage/overflow/unprepared cases get the existing redacted course-information status; no per-card retry. All six registration points are covered, with optional primary-toolbar quick-add omitted for this secondary block.
3. **GM-M10-I03:** conditional `linkProfiles: boolean = false` inspector toggle and native instructor profile destinations. Private/unknown profiles retain plain names. Native URLs are computed with minimal objects, without user lookups, and validated/escaped. Scoped shared base CSS adds list wrapping, hover and focus-visible styles; no dedicated frontend module, avatar, dashboard/student URL or navigation mutation.

The provider/include/preparation hook, block/inserter, capabilities and live render stay under the existing Tutor Addons switch. New and disabled integrations remain dormant; no addon defaults were expanded. No query/control schema, new user endpoint, grid/config migration, enrollment/rating state, email/biography/photo or persistent cache. Free alone retains definitions; dependency absence and warmed disable/re-enable paths remain safe. The exact version and owning private contract are [Pro PRD 0007](../../../gridmaster-pro/docs/prd/0007-public-tutor-instructors.md); public API research is LMS-TUTOR-07.

Self-review tightened both relationship and approval-status comparisons against database case/trailing-space coercion, with regression cases for malformed relationships and `APPROVED`/`approved ` values. Native identity oracles establish why post author alone is incomplete and why the getter's email/bio/photo result cannot become public card data. Tests also cover missing/blocked primary users, approved/missing/deleted/duplicate additional users, hidden/private settings, literal markup/shortcodes, invalid slugs, guest/admin privacy, live source policies, 20/21 instructors, oversized direct pages, batch failure, initial/manager-preview/saved REST and unchanged settings/relationships.

Final combined functional evidence, zero failures:

- `GM_TEST_TUTOR_PRICING=1 GM_TEST_BROWSER=1 GM_TEST_WOO=1 node scripts/verify-edd-native.js`: default identities **422 Free / 817 paired / 804 reverse / guard / 447 Woo-Free / 925 Woo-paired**; custom identities **423 / 818 / 805 / guard / 448 / 926**. **6,835 assertions + two Pro-only guards**. Native Tutor 4.1.3, EDD 3.7.3 and Woo 11.3.1 APIs are exercised only in random disposable databases. Native course and visitor Chromium journeys pass for both identities, including public instructors/linked versus private profiles, focus, two placements, mobile/RTL, old course fields/prices, paging/search/history/reset/empty/retry/teardown.
- `GM_TEST_BROWSER=1 GM_TEST_WOO=1 node scripts/verify-tutor-native.js`, without EDD: default **400 / 689 / 676 / guard / 414 / 786**; custom **401 / 690 / 677 / guard / 415 / 787**. **5,935 assertions + two Pro-only guards**; both Chromium journeys pass for both identities.
- `GM_TEST_WOO=1 node scripts/verify-addons.js`: **8,282 assertions + eleven Pro-only guards**. Off/each five builder switches/malformed each **142 / 168 / 168 / 142 / 168**; Woo-only **101 / 115 / 115 / 101 / 115**; EDD-only and WPJM-only each **133 / 159 / 159 / 133 / 159**; Tutor-only **131 / 157 / 157 / 131 / 157**. Startup checks include the optional instructor provider; saved instructor/profile definitions remain byte-for-byte intact.
- `GM_TEST_WOO=1 node scripts/verify-public-contracts.js`: **227 / 271 / 270 / guard / 241 / 332**, zero failures.
- `node scripts/verify-starter-blueprints.js`: all six registration points including PHP/editor boolean defaults; **seven presets / 44 nested blocks / 26 facets**, pass. `node scripts/verify-source-builder.js`: existing source contracts plus instructor-field capability review pass. `php tests/gm2-storage/run.php`: **four suites / 83 assertions**, pass.
- `node scripts/verify-tutor-editor-browser.js`: actual unsaved insertion, instructor choice, conditional toggle default/Space/retention, unknown field/rule preservation, source review/focus and narrow/mobile/RTL text wrapping pass. Native source metadata is an in-memory fixture, not owner-site Tutor activation. `node scripts/verify-addons-browser.js`: actual nine-switch admin/keyboard/eight layouts/intercepted POST/disabled registry/retained markup pass. Grid/settings writes are blocked/intercepted; ordinary owner login/session/cache activity remains possible.

The Addons/public-contract/editor checks ran after all three features; the final native runs additionally cover byte-exact relationship/status hardening and utility-policy detection. Source/registration/storage checks were repeated after the final application edits. Native package checksums remain unchanged. No owner Tutor/EDD installation/activation, dependency installation, commit, push, tag, release, core or third-party source edit.

Limits: only the pinned native API/version contexts are verified; paid multi-instructor addon lifecycle, native activation/saves/profile navigation, arbitrary membership/template policy, broader WP/PHP/vendor/browser/assistive-technology certification and large instructor-table latency remain open. One-query/row-budget evidence is not a large-data timing claim; native usermeta values lack a dedicated value index. Full GM-M10 remains in progress.

**Next implementation:** instructor query/filter contracts using canonical primary/additional relationships, public selectable identities and bounded contextual counts, then fixed/visitor instructor controls. No assumption that post-author filtering covers co-instructors; no public global user list. Ratings/enrollment/customer pricing remain independent. Standing implementation authorization continues; no repeated approval is required.

This continuation changes 19 Free and 12 Pro files, including the log. New files: Free `tests/public-contracts/tutor-instructor-fixtures.php`; Pro `inc/Blocks/Tutor_Instructors.php` and `docs/prd/0007-public-tutor-instructors.md`. Free production change is only `admin/assets/builder.js`; Pro production changes are `gridmaster.php`, `inc/Blocks/Pro_Blocks.php`, `assets/js/pro-blocks-editor.js`, `assets/css/modules/base.css` and the new provider. Existing fixture/registration/source/editor/native-browser tests and owning architecture/integration/compatibility/testing/PRD/roadmap docs are updated. The complete preserved manifest below includes earlier work.

Final audit: **71 PHP / 30 JS** parser checks pass across all changed/untracked code in both repositories. **36 changed Markdown files / 1,086 local links** and fences pass. Tracked/staged `git diff --check` and complete untracked-text whitespace checks pass. Staging remains empty; no tracked deletion; Free `dev` and Pro `main` plus both HEADs remain unchanged. Baseline hashes show no unrelated preceding work changed or disappeared. Read-only cleanup audit confirms **zero random contract databases and zero owned native/browser temporary directories**. Current manifest: **107 Free + 33 Pro files**, including preceding preserved work. The three new feature tasks and full Free producer/Pro consumer paths were self-reviewed for public privacy, prepared/bounded SQL, native policy/defaults, escaped literal names/URLs, conditional loading, failure states, request-local records, multiple placements and backward compatibility. No publication operation was performed.

## GM-M10-I04/I05/I06 — Instructor queries, fixed rules and visitor counts — 2026-11-30

Owner requested the next 2–3 task batch. Implemented all three together, followed by combined verification:

1. **GM-M10-I04:** reusable native instructor approval/membership predicates and guarded WP_Query result/SQL projection. Match course primary authors and approved additional native relationships, using the preceding public name/profile policy. Fixed and visitor identities form separate AND constraints. No catalogue-ID materialization, per-instructor result query or private user lookup. Shared card approval predicates keep preceding field semantics unchanged.
2. **GM-M10-I05:** optional saved `query.tutor_instructor`, explicit Content-tab instructor-ID input, helper text explaining Author/co-instructor semantics, malformed/inactive retention and explicit clear/focus. Empty is neutral; all other IDs are canonical positive integer/string values. Free validates required source/provider and preserves premium settings. The existing Author field remains separate; manager-only name search is a documented future UX improvement.
3. **GM-M10-I06:** configured `tutor-instructor` visitor select with `meta.gm_tutor_instructor`, bounded public options/distinct contextual counts and additive `tutor_instructor_options` response. Options exclude only their own visitor selection and retain fixed/search/difficulty/taxonomy/author/language scope. Existing state/URL/chips/reset/history/stale-request handling remains shared. New core DOM handling updates only the placement, removes stale labels/counts, retains selected missing IDs generically and supplies localized standalone Retry with one request, preserved selection and focus restoration. Existing conditional facet CSS covers Retry; no new frontend module, endpoint, source version or card attribute.

Everything stays under the existing Tutor Addons switch: query/facet includes, hooks/capabilities, direct renders and assets. Required rules never disappear when Free/Pro/dependency/native policy is unavailable; unsupported old Free APIs leave neutral course grids usable and required new rules fail closed without a fatal. Native hidden instructors prevent required instructor queries/options. The 100-choice cap returns unavailable on overflow, never a truncated directory or false zero. Unrelated rendered grids do not read definitions/aggregate choices. Each aggregate uses one bounded SQL; initial render and response may aggregate separately. No persistent instructor option cache. Native relationship/status/profile/deleted-user hooks invalidate shared persistent recounts and post-scope request memoization; older WordPress cache APIs have a guarded fallback. No learner/enrollment/rating, email, bio, avatar or checkout data.

The owning private contract is [Pro PRD 0008](../../../gridmaster-pro/docs/prd/0008-tutor-instructor-filtering.md). Free's public contract documents the scalar configuration, capabilities, declared state and additive response. All preceding six card registration points remain covered; no card block/schema was added by this batch. Source/defaults/old markup and all preceding uncommitted work remain intact.

The first native search regression had omitted a Search control in its fixture; the runtime correctly refused the undeclared search state. That fixture was corrected. The actual unknown-value browser check initially matched both the visible notice and WordPress's legitimate screen-reader announcement; its selector was scoped to Content. Self-review added older/missing-Free API guards and disabled/dependency-absent style/direct-render regressions before final runs. No vendor/source patch or unrelated bug fix.

Final functional verification, zero failures:

- `GM_TEST_TUTOR_PRICING=1 GM_TEST_BROWSER=1 GM_TEST_WOO=1 node scripts/verify-edd-native.js`: default identities **440 Free / 894 paired / 871 reverse / guard / 465 Woo-Free / 992 Woo-paired**; custom identities **441 / 893 / 872 / guard / 466 / 993**. **7,327 assertions + two Pro-only guards**. Official checksum-pinned Tutor 4.1.3 and EDD 3.7.3 plus native Woo 11.3.1 APIs run only in fresh random disposable databases. Three Chromium journeys pass for each identity: preceding course fields/prices/profiles, visitor difficulty and new instructor query/count replay. Includes fixed/co-instructor intersections, self-excluding counts, sibling search, scoped options, current/old fields, missing/blocked/private identities, independent placements, request/count errors, standalone keyboard Retry/focus/selection, empty/mobile/RTL/history/chips/reset/teardown.
- `GM_TEST_BROWSER=1 GM_TEST_WOO=1 node scripts/verify-tutor-native.js`, without EDD: default **418 / 766 / 743 / guard / 432 / 853**; custom **419 / 765 / 744 / guard / 433 / 854**. **6,427 assertions + two Pro-only guards**; all three Chromium journeys pass for each identity. Native queries/options are independent of EDD availability.
- `GM_TEST_WOO=1 node scripts/verify-addons.js`: **8,381 assertions + eleven Pro-only guards**. Off/each five builder switches/malformed each **142 / 171 / 171 / 142 / 171**; Woo-only **101 / 118 / 118 / 101 / 118**; EDD-only and WPJM-only each **133 / 162 / 162 / 133 / 162**; Tutor-only **131 / 160 / 160 / 131 / 160**. New query/facet class loading and disabled/dependency-absent stylesheet detection are included. Native tests separately cover positive ready stylesheet loading, direct disabled rendering and warmed disable/re-enable.
- `GM_TEST_WOO=1 node scripts/verify-public-contracts.js`: **227 / 271 / 270 / guard / 241 / 332**, pass. `node scripts/verify-multigrid-url-history.js`: **16 cases**, pass. `node scripts/verify-source-builder.js`: source/query/facet review/capability/retention pass. `node scripts/verify-starter-blueprints.js`: all six registrations and **seven presets / 44 nested blocks / 26 facets**, pass. `php tests/gm2-storage/run.php`: **four suites / 83 assertions**, pass.
- `php ../gridmaster-pro/tests/test_tutor_instructor_compatibility.php` and the same command with `older`: **four standalone cases each**, pass. These shim tests verify missing/older Free validator/projection APIs without WP/site/DB writes; they are separate from the real-core Pro-only bootstrap guards and native vendor evidence.
- `node scripts/verify-tutor-editor-browser.js`: actual unsaved native source fixture, instructor-ID input/clear/focus, retained malformed ID notice, field/profile/difficulty controls, new visitor filter/heading, source review/cancel, starter retention and mobile/RTL pass. Grid writes blocked. `node scripts/verify-addons-browser.js`: nine switches/keyboard/eight layouts/intercepted save/disabled registry/retained definitions pass. Ordinary owner login/session/cache activity remains possible; no intentional owner grid/addon/settings writes or Tutor/EDD install/activation.

Limits: paid multi-instructor addon lifecycle, normal native activation/saves, arbitrary membership/template restrictions, large relationship-table latency and broader WP/PHP/vendor/browser/assistive-technology certification remain open. Row/query bounds do not prove indexed performance; native usermeta relationships lack a dedicated value index. All intentional fixture writes remained in random disposable databases. No new dependency, commit, push, tag or release. Full GM-M10 remains in progress.

**Next task:** establish the public course-rating aggregate approval/privacy contract, then implement a bounded provider/accessibly rendered card field only if proven. Do not fetch reviewer/student identities or run a rating query per card. Instructor manager name search is separate UX work; enrollment/customer pricing and broad certification remain independent gates. Standing implementation authorization applies.

This batch changes **21 Free + 16 Pro files**, including the central log. Free production paths: `inc/Sources/Tutor_Catalogue.php`, `admin/assets/builder.js`, `assets/js/frontend-v2.js`. Pro production paths: `gridmaster.php`, `inc/Assets/Pro_Assets.php`, `inc/Blocks/Tutor_Instructors.php`, `inc/Query/Pro_Query.php`, `inc/Query/Tutor_Catalogue_Query.php`, new `inc/Query/Tutor_Instructor_Query.php`, new `inc/Facets/Tutor_Instructor_Facet.php`, and `assets/css/modules/facets.css`. New verification files: Free `tests/public-contracts/tutor-instructor-query-fixtures.php`, `scripts/verify-instructor-facets-browser.js`; Pro `tests/test_tutor_instructor_compatibility.php`. New owning PRD: Pro `docs/prd/0008-tutor-instructor-filtering.md`. Existing native/Addons/editor/source fixtures and owning architecture/integration/compatibility/testing/PRD/roadmap docs are updated. Full preserved manifest follows.

Final audit: **75 PHP / 31 JS** parser checks pass across all changed/untracked code in both repositories. **37 changed Markdown files / 1,114 local links** and fences pass. Both tracked/staged `git diff --check` and complete untracked-text whitespace checks pass. Staging remains empty; no tracked deletion; Free `dev` and Pro `main` plus both HEADs remain unchanged. Baseline hashes confirm preceding work outside this batch was not changed or removed. Read-only cleanup confirms **zero random contract databases and zero owned native/browser temporary directories**. Complete preserved manifest: **109 Free + 38 Pro files**. Self-review covered Free source/runtime/final-query producers and Pro consumers, scalar/virtual-state validation, native approval/relationship/privacy, prepared SQL/aggregate scope/bounds, count invalidation, older-Free/native absence, addon/style/direct-render dormancy, escaped literal names/URLs, multi-grid DOM/state/error/focus behavior and backward compatibility. No publication operation was performed.

## Current complete working-tree manifest — 2026-11-30 instructor filtering continuation

Includes preserved work from preceding sessions; earlier checkpoint/manifest lists are historical. This batch adds the scoped instructor query/facet provider and combined verification/documents. No application files outside the two GridMaster repositories were edited.

### GridMaster Free — 109 files

- [AGENTS.md](../../AGENTS.md)
- [admin/Addons_Page.php](../../admin/Addons_Page.php)
- [admin/Admin.php](../../admin/Admin.php)
- [admin/assets/addons.css](../../admin/assets/addons.css)
- [admin/assets/builder.js](../../admin/assets/builder.js)
- [admin/views/builder.php](../../admin/views/builder.php)
- [ajax-filter-posts.php](../../ajax-filter-posts.php)
- [assets/blocks/editor.js](../../assets/blocks/editor.js)
- [assets/css/frontend-v2.css](../../assets/css/frontend-v2.css)
- [assets/js/frontend-v2.js](../../assets/js/frontend-v2.js)
- [docs/adr/0010-integration-startup-switches.md](../../docs/adr/0010-integration-startup-switches.md)
- [docs/adr/README.md](../../docs/adr/README.md)
- [docs/architecture.md](../../docs/architecture.md)
- [docs/free-pro-compatibility.md](../../docs/free-pro-compatibility.md)
- [docs/integrations.md](../../docs/integrations.md)
- [docs/prd/0009-host-lifecycle-and-compatibility.md](../../docs/prd/0009-host-lifecycle-and-compatibility.md)
- [docs/prd/0012-public-catalogue-language-context.md](../../docs/prd/0012-public-catalogue-language-context.md)
- [docs/prd/0013-edd-source-and-price-card.md](../../docs/prd/0013-edd-source-and-price-card.md)
- [docs/prd/0014-public-open-job-source.md](../../docs/prd/0014-public-open-job-source.md)
- [docs/prd/0015-tutor-learning-content-boundary.md](../../docs/prd/0015-tutor-learning-content-boundary.md)
- [docs/prd/0016-tutor-public-course-source.md](../../docs/prd/0016-tutor-public-course-source.md)
- [docs/prd/0017-optional-integration-addons.md](../../docs/prd/0017-optional-integration-addons.md)
- [docs/prd/README.md](../../docs/prd/README.md)
- [docs/product-roadmap/12-development-roadmap.md](../../docs/product-roadmap/12-development-roadmap.md)
- [docs/product-roadmap/13-research-sources.md](../../docs/product-roadmap/13-research-sources.md)
- [docs/product-roadmap/15-implementation-log.md](../../docs/product-roadmap/15-implementation-log.md)
- [docs/product-roadmap/README.md](../../docs/product-roadmap/README.md)
- [docs/product-roadmap/milestones/GM-M03-integration-readiness.md](../../docs/product-roadmap/milestones/GM-M03-integration-readiness.md)
- [docs/product-roadmap/milestones/GM-M03.1-optional-addons.md](../../docs/product-roadmap/milestones/GM-M03.1-optional-addons.md)
- [docs/product-roadmap/milestones/GM-M06-host-compatibility.md](../../docs/product-roadmap/milestones/GM-M06-host-compatibility.md)
- [docs/product-roadmap/milestones/GM-M07-multilingual-context.md](../../docs/product-roadmap/milestones/GM-M07-multilingual-context.md)
- [docs/product-roadmap/milestones/GM-M08-edd-catalogues.md](../../docs/product-roadmap/milestones/GM-M08-edd-catalogues.md)
- [docs/product-roadmap/milestones/GM-M09-wp-job-manager.md](../../docs/product-roadmap/milestones/GM-M09-wp-job-manager.md)
- [docs/product-roadmap/milestones/GM-M10-tutor-course-catalogue.md](../../docs/product-roadmap/milestones/GM-M10-tutor-course-catalogue.md)
- [docs/product-roadmap/milestones/README.md](../../docs/product-roadmap/milestones/README.md)
- [docs/testing.md](../../docs/testing.md)
- [inc/Blocks.php](../../inc/Blocks.php)
- [inc/Engine/Grid_Renderer.php](../../inc/Engine/Grid_Renderer.php)
- [inc/Engine/Query_Builder.php](../../inc/Engine/Query_Builder.php)
- [inc/Engine/Runtime_Policy.php](../../inc/Engine/Runtime_Policy.php)
- [inc/Facets/Term_Options.php](../../inc/Facets/Term_Options.php)
- [inc/Integrations/Addons.php](../../inc/Integrations/Addons.php)
- [inc/Integrations/Integrations_Manager.php](../../inc/Integrations/Integrations_Manager.php)
- [inc/Integrations/Language_Config.php](../../inc/Integrations/Language_Config.php)
- [inc/Integrations/Language_Context.php](../../inc/Integrations/Language_Context.php)
- [inc/Integrations/Language_Labels.php](../../inc/Integrations/Language_Labels.php)
- [inc/REST/Grids_Controller.php](../../inc/REST/Grids_Controller.php)
- [inc/Shortcode.php](../../inc/Shortcode.php)
- [inc/Sources/Job_Manager.php](../../inc/Sources/Job_Manager.php)
- [inc/Sources/Source_Registry.php](../../inc/Sources/Source_Registry.php)
- [inc/Sources/Tutor_Catalogue.php](../../inc/Sources/Tutor_Catalogue.php)
- [inc/Storage/Grid_Repository.php](../../inc/Storage/Grid_Repository.php)
- [inc/Storage/Import_Review.php](../../inc/Storage/Import_Review.php)
- [scripts/browser-engine.js](../../scripts/browser-engine.js)
- [scripts/verify-addons-browser.js](../../scripts/verify-addons-browser.js)
- [scripts/verify-addons.js](../../scripts/verify-addons.js)
- [scripts/verify-browser-matrix.js](../../scripts/verify-browser-matrix.js)
- [scripts/verify-builder-bridge-browser.js](../../scripts/verify-builder-bridge-browser.js)
- [scripts/verify-course-facets-browser.js](../../scripts/verify-course-facets-browser.js)
- [scripts/verify-edd-browser.js](../../scripts/verify-edd-browser.js)
- [scripts/verify-edd-context.js](../../scripts/verify-edd-context.js)
- [scripts/verify-edd-native.js](../../scripts/verify-edd-native.js)
- [scripts/verify-instructor-facets-browser.js](../../scripts/verify-instructor-facets-browser.js)
- [scripts/verify-job-facets-browser.js](../../scripts/verify-job-facets-browser.js)
- [scripts/verify-job-manager-browser.js](../../scripts/verify-job-manager-browser.js)
- [scripts/verify-job-manager-context.js](../../scripts/verify-job-manager-context.js)
- [scripts/verify-job-manager-native.js](../../scripts/verify-job-manager-native.js)
- [scripts/verify-language-browser.js](../../scripts/verify-language-browser.js)
- [scripts/verify-language-context.js](../../scripts/verify-language-context.js)
- [scripts/verify-multigrid-url-history.js](../../scripts/verify-multigrid-url-history.js)
- [scripts/verify-native-course-browser.js](../../scripts/verify-native-course-browser.js)
- [scripts/verify-native-language-browser.js](../../scripts/verify-native-language-browser.js)
- [scripts/verify-polylang-native.js](../../scripts/verify-polylang-native.js)
- [scripts/verify-public-browser.js](../../scripts/verify-public-browser.js)
- [scripts/verify-source-browser.js](../../scripts/verify-source-browser.js)
- [scripts/verify-source-builder.js](../../scripts/verify-source-builder.js)
- [scripts/verify-starter-blueprints.js](../../scripts/verify-starter-blueprints.js)
- [scripts/verify-theme-browser.js](../../scripts/verify-theme-browser.js)
- [scripts/verify-tutor-editor-browser.js](../../scripts/verify-tutor-editor-browser.js)
- [scripts/verify-tutor-native.js](../../scripts/verify-tutor-native.js)
- [tests/gm2-storage/run.php](../../tests/gm2-storage/run.php)
- [tests/public-contracts/addons-fixtures.php](../../tests/public-contracts/addons-fixtures.php)
- [tests/public-contracts/edd-api-doubles.php](../../tests/public-contracts/edd-api-doubles.php)
- [tests/public-contracts/edd-fixtures.php](../../tests/public-contracts/edd-fixtures.php)
- [tests/public-contracts/edd-native-fixtures.php](../../tests/public-contracts/edd-native-fixtures.php)
- [tests/public-contracts/job-facet-fixtures.php](../../tests/public-contracts/job-facet-fixtures.php)
- [tests/public-contracts/job-manager-api-doubles.php](../../tests/public-contracts/job-manager-api-doubles.php)
- [tests/public-contracts/job-manager-fixtures.php](../../tests/public-contracts/job-manager-fixtures.php)
- [tests/public-contracts/job-manager-native-fixtures.php](../../tests/public-contracts/job-manager-native-fixtures.php)
- [tests/public-contracts/job-scale-fixtures.php](../../tests/public-contracts/job-scale-fixtures.php)
- [tests/public-contracts/language-api-doubles.php](../../tests/public-contracts/language-api-doubles.php)
- [tests/public-contracts/language-fixtures.php](../../tests/public-contracts/language-fixtures.php)
- [tests/public-contracts/language-label-fixtures.php](../../tests/public-contracts/language-label-fixtures.php)
- [tests/public-contracts/language-mapping-fixtures.php](../../tests/public-contracts/language-mapping-fixtures.php)
- [tests/public-contracts/polylang-native-fixtures.php](../../tests/public-contracts/polylang-native-fixtures.php)
- [tests/public-contracts/run.php](../../tests/public-contracts/run.php)
- [tests/public-contracts/tutor-catalogue-fixtures.php](../../tests/public-contracts/tutor-catalogue-fixtures.php)
- [tests/public-contracts/tutor-edd-price-fixtures.php](../../tests/public-contracts/tutor-edd-price-fixtures.php)
- [tests/public-contracts/tutor-facet-fixtures.php](../../tests/public-contracts/tutor-facet-fixtures.php)
- [tests/public-contracts/tutor-field-fixtures.php](../../tests/public-contracts/tutor-field-fixtures.php)
- [tests/public-contracts/tutor-instructor-fixtures.php](../../tests/public-contracts/tutor-instructor-fixtures.php)
- [tests/public-contracts/tutor-instructor-query-fixtures.php](../../tests/public-contracts/tutor-instructor-query-fixtures.php)
- [tests/public-contracts/tutor-linked-pricing-fixtures.php](../../tests/public-contracts/tutor-linked-pricing-fixtures.php)
- [tests/public-contracts/tutor-native-bootstrap.php](../../tests/public-contracts/tutor-native-bootstrap.php)
- [tests/public-contracts/tutor-native-fixtures.php](../../tests/public-contracts/tutor-native-fixtures.php)
- [tests/public-contracts/tutor-price-card-fixtures.php](../../tests/public-contracts/tutor-price-card-fixtures.php)
- [tests/public-contracts/tutor-pricing-fixtures.php](../../tests/public-contracts/tutor-pricing-fixtures.php)
- [tests/public-contracts/tutor-query-fixtures.php](../../tests/public-contracts/tutor-query-fixtures.php)
- [tests/public-contracts/tutor-woo-price-fixtures.php](../../tests/public-contracts/tutor-woo-price-fixtures.php)

### GridMaster Pro — 38 files

- [AGENTS.md](../../../gridmaster-pro/AGENTS.md)
- [assets/css/modules/base.css](../../../gridmaster-pro/assets/css/modules/base.css)
- [assets/css/modules/facets.css](../../../gridmaster-pro/assets/css/modules/facets.css)
- [assets/js/pro-blocks-editor.js](../../../gridmaster-pro/assets/js/pro-blocks-editor.js)
- [docs/architecture.md](../../../gridmaster-pro/docs/architecture.md)
- [docs/free-pro-compatibility.md](../../../gridmaster-pro/docs/free-pro-compatibility.md)
- [docs/integrations.md](../../../gridmaster-pro/docs/integrations.md)
- [docs/prd/0005-public-tutor-course-fields.md](../../../gridmaster-pro/docs/prd/0005-public-tutor-course-fields.md)
- [docs/prd/0006-public-tutor-course-price.md](../../../gridmaster-pro/docs/prd/0006-public-tutor-course-price.md)
- [docs/prd/0007-public-tutor-instructors.md](../../../gridmaster-pro/docs/prd/0007-public-tutor-instructors.md)
- [docs/prd/0008-tutor-instructor-filtering.md](../../../gridmaster-pro/docs/prd/0008-tutor-instructor-filtering.md)
- [docs/prd/README.md](../../../gridmaster-pro/docs/prd/README.md)
- [docs/testing.md](../../../gridmaster-pro/docs/testing.md)
- [gridmaster.php](../../../gridmaster-pro/gridmaster.php)
- [inc/Assets/Pro_Assets.php](../../../gridmaster-pro/inc/Assets/Pro_Assets.php)
- [inc/Blocks/Pro_Blocks.php](../../../gridmaster-pro/inc/Blocks/Pro_Blocks.php)
- [inc/Blocks/Tutor_EDD_Price.php](../../../gridmaster-pro/inc/Blocks/Tutor_EDD_Price.php)
- [inc/Blocks/Tutor_Instructors.php](../../../gridmaster-pro/inc/Blocks/Tutor_Instructors.php)
- [inc/Blocks/Tutor_Price.php](../../../gridmaster-pro/inc/Blocks/Tutor_Price.php)
- [inc/Blocks/Tutor_Woo_Price.php](../../../gridmaster-pro/inc/Blocks/Tutor_Woo_Price.php)
- [inc/Facets/Facet_Recounter.php](../../../gridmaster-pro/inc/Facets/Facet_Recounter.php)
- [inc/Facets/Job_Facets.php](../../../gridmaster-pro/inc/Facets/Job_Facets.php)
- [inc/Facets/Meta_Filter_Facet.php](../../../gridmaster-pro/inc/Facets/Meta_Filter_Facet.php)
- [inc/Facets/Meta_Range_Facet.php](../../../gridmaster-pro/inc/Facets/Meta_Range_Facet.php)
- [inc/Facets/Tutor_Difficulty_Facet.php](../../../gridmaster-pro/inc/Facets/Tutor_Difficulty_Facet.php)
- [inc/Facets/Tutor_Instructor_Facet.php](../../../gridmaster-pro/inc/Facets/Tutor_Instructor_Facet.php)
- [inc/Facets/Woo_Facets.php](../../../gridmaster-pro/inc/Facets/Woo_Facets.php)
- [inc/Query/Job_Manager_Query.php](../../../gridmaster-pro/inc/Query/Job_Manager_Query.php)
- [inc/Query/Pro_Query.php](../../../gridmaster-pro/inc/Query/Pro_Query.php)
- [inc/Query/Public_Meta.php](../../../gridmaster-pro/inc/Query/Public_Meta.php)
- [inc/Query/Tutor_Catalogue_Query.php](../../../gridmaster-pro/inc/Query/Tutor_Catalogue_Query.php)
- [inc/Query/Tutor_Instructor_Query.php](../../../gridmaster-pro/inc/Query/Tutor_Instructor_Query.php)
- [tests/test_facet_recounter_cache.php](../../../gridmaster-pro/tests/test_facet_recounter_cache.php)
- [tests/test_meta_facets.php](../../../gridmaster-pro/tests/test_meta_facets.php)
- [tests/test_public_http_policy.php](../../../gridmaster-pro/tests/test_public_http_policy.php)
- [tests/test_quote_submission.php](../../../gridmaster-pro/tests/test_quote_submission.php)
- [tests/test_sku_search_toggle.php](../../../gridmaster-pro/tests/test_sku_search_toggle.php)
- [tests/test_tutor_instructor_compatibility.php](../../../gridmaster-pro/tests/test_tutor_instructor_compatibility.php)
