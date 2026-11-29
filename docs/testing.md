## Current host and portability verification — 2026-11-29

Run `GM_TEST_WOO=1 node scripts/verify-public-contracts.js` for real-core Free/paired/reverse/Pro-only plus existing native Woo fixtures in disposable databases. Latest counts and caveats are in the [execution log](product-roadmap/15-implementation-log.md). It also executes source-example, embed, redaction/no-write and portable-review/import/re-export fixtures. Dependencies are not activated on the owner site.

Read-only or unsaved Chromium fixtures: `node scripts/verify-lifecycle-browser.js`, `node scripts/verify-builder-bridge-browser.js`, `node scripts/verify-embed-browser.js`, `node scripts/verify-countdown-browser.js`, `node scripts/verify-media-lifecycle-browser.js`, `node scripts/verify-theme-browser.js`, `node scripts/verify-diagnostics-browser.js` and `node scripts/verify-import-review-browser.js`. The last allows only the read-only review endpoint and intercepts every real import write. File/network/timeouts are injected in browser memory. Synthetic host hooks/reset CSS are not vendor certification. Native block components are mounted without creating an owner post/autodraft. Firefox/WebKit are unavailable.

Existing public/source/field browser suites, URL/meta/blueprint/source offline suites and PHP storage/custom-code/Pro meta/recount/SKU/quote suites remain required where affected. All six card registration touchpoints have retained verifier coverage. `npm test` remains a placeholder and is not evidence.

## GM-M04–06 execution update — 2026-11-29

Typed field publication, existing card consumers, conditional rules, Pro typed filters/sorting and shared recount mapping are implemented with local native/editor/SQL tests. ACF uses API fixtures; exact real ACF versions remain uncertified. [PRD 0007](prd/0007-published-typed-fields.md) owns current contracts and supersedes the earlier partial-backend description below.

GM-M05 native CPT commerce is locally implemented: shared catalogue visibility and real card/action data, opt-in coherent variation matching, source-scoped counts/bounds/sorting, and explicit stored-price policy. Native Woo 11.3.1 fixtures pass; wider versions, paid extensions and large variable catalogues remain uncertified. Preview purchase clicks/forms are blocked. [PRD 0008](prd/0008-woocommerce-catalogue-parity.md), [execution log](product-roadmap/15-implementation-log.md).

## Historical first GM-M04 backend slice (superseded)

The isolated `node scripts/verify-public-contracts.js` runner also invokes `tests/public-contracts/field-fixtures.php`: eight legacy card/image cases and 23 native mapping/value/access/batch cases. These cover real metadata storage, stored false versus missing, zero, scalar choices, strict dates/timezone, projected image references, protected/public boundaries, per-grid IDs and a one-query metadata batch. Existing typed-field consumers are not implemented; these passing backend tests do not certify ACF, card/facet/condition/query integration or an end-user typed feature. [PRD 0007](prd/0007-published-typed-fields.md) owns remaining acceptance.

## GM-M03 source checks — 2026-11-29

Counts in this section record the M03 completion snapshot. Current combined results, including M04 native cases, are in the [execution log](product-roadmap/15-implementation-log.md).

- `node scripts/verify-public-contracts.js`: 107 Free / 134 paired / 134 reverse-order checks plus Pro-only guard. Includes registry/dependency/projection and explicit source/control policy, source save/export/import/duplicate; all writes are in disposable databases.
- `node scripts/verify-source-builder.js`: shipped helper/component behavior, legacy inference, incompatible taxonomy/card/control review, cancel and immutable/premium preservation.
- `node scripts/verify-source-browser.js`: actual editor assets and unsaved in-memory source fixtures. Uses Local auto-login, blocks grid-write requests, verifies original backup JSON, focus trap/Escape/restoration, 375px, source/post type and Woo filter choices; synthetic inactive/unknown descriptor cases do not toggle plugins. No existing grid is saved.
- `node scripts/verify-public-browser.js` remains the read-only guest/multiple-grid/error/count recovery smoke. Editor saves/insertion, screen reader, live Free-only toggles and the full support matrix remain separate certification gates.

# Free testing and quality standards

## GM-M01/02 isolated verification — 2026-11-29

Run `node scripts/verify-public-contracts.js` for actual WordPress role/query/REST tests in random disposable databases, covering Free, paired and Pro-only dependency failure. The runner reads DB connection constants through `wp config get` without printing credentials; it never boots the owner's wp-config. It isolates content/MU/drop-ins, blocks HTTP/mail, disables hard rewrite writes and drops only its own random database. A cleanup failure fails the command. DB-create privileges and the existing local WordPress/PHP/Node tools are prerequisites; no dependency is installed.

Add `GM_TEST_SCALE=100,10000,100000` for independent two-facet arithmetic oracles and seven-sample cold/warm timing/memory/query/payload measurements. `node scripts/verify-public-browser.js` uses the existing demo URLs and real public render calls; failure/count-outage responses are intercepted, with no builder saves or plugin toggles. It requires the already installed Playwright browser tooling. Avoid running the broader existing E2E suite against owner data because some scenarios save/delete grids.

The [execution log](product-roadmap/15-implementation-log.md) contains exact results, source/version baselines, the regression commands and not-run matrix. Local fixture success is not general plugin/theme/version certification. Existing historical evidence below retains its original scope.


## M1 multi-grid navigation and drawer regression (2026-11-28)

From the workspace plugins directory:

```sh
node --check ajax-filter-posts/assets/js/frontend-v2.js
node --check ajax-filter-posts/scripts/verify-multigrid-url-history.js
node --check ajax-filter-posts/scripts/verify-meta-facets.js
php -l ajax-filter-posts/inc/Engine/Grid_Renderer.php
node ajax-filter-posts/scripts/verify-multigrid-url-history.js
node ajax-filter-posts/scripts/verify-meta-facets.js
node ajax-filter-posts/scripts/verify-starter-blueprints.js
php gridmaster-pro/tests/test_meta_facets.php
```

Results: **12 M1 cases**, **eight M4 frontend cases**, **24 companion M4 PHP cases** and **all four blueprints** passed. Parser and whitespace checks passed. The M4 suite retains all previous assertions with its URL expectations updated for namespaced writes and its browser stub updated for pushState.

The new dependency-free Node script exercises production instance initialization, filter/pagination handlers, the shared popstate listener, control/chip synchronization and abortable JSON requests against mocked browser boundaries. Coverage includes distinct/repeated IDs, copied and replaced wrappers, unrelated/repeated query parameters and fragments, complete legacy hydration, own-state precedence/empty-state markers, history deduplication, Back/Forward without re-pushing, cleared state, stale requests, four pending debounce types, previews, disconnected grids, Load More, native radio isolation, drawer dismissal paths, radio/positive-tabindex focus boundaries and translated/fallback announcements. An additional one-off PHP harness passed five checks of production namespace extraction and distinct/repeated initial-render queries using the existing M4 WordPress stubs.

These checks do not boot WordPress or run a real browser. Verify a live two-grid page and repeated saved ID with Free alone and with Pro: refresh/bookmark namespaced and legacy links; Back/Forward through search/taxonomy/meta/page/reset actions; drawer Tab/Shift+Tab/Escape/Close/backdrop across responsive breakpoints; and translated announcements with a screen reader. Live animation/layout, assistive technology, failure recovery and plugin lifecycle combinations are not certified by the offline harness. See [M1 requirements and limits](prd/0004-independent-grid-navigation.md).

## M4 custom-field runtime regression (2026-11-28)

From the workspace plugins directory:

```sh
php gridmaster-pro/tests/test_meta_facets.php
node ajax-filter-posts/scripts/verify-meta-facets.js
node ajax-filter-posts/scripts/verify-starter-blueprints.js
```

Results: **24 PHP cases passed**, **8 frontend cases passed**; all four starter blueprints passed their Free/paired registry checks. Changed PHP/JS parser checks and both repositories' whitespace checks passed. Companion query/recount regressions also passed (13 and 29 cases).

The standalone PHP regression exercises the production REST extractor, URL parser, renderers, query hook and repository save/get with mocked WordPress/database boundaries. The frontend script exercises production event handlers, state, chips, reset, URL round trips and JSON request construction with a minimal mocked DOM and mocked fetch/timers. It covers checkbox arrays including single/zero values, comma-containing values, labels, partial chip removal, select/radio scalars, concurrent text edits, pending-debounce reset and initial selections. Neither suite boots WordPress or runs MySQL. Chromium launch was attempted but denied by the macOS sandbox (`MachPortRendezvousServer` permission denial); live browser behavior, keyboard/accessibility interaction, Builder editing/save/reload and multi-grid live-site behavior remain manual checks.


## Starter blueprint registry verification — Q1

Run `node scripts/verify-starter-blueprints.js` from Free with the sibling Pro checkout available (or pass its directory as the first argument). Requires Node and PHP CLI plus WordPress core block metadata at the usual installation path; `WP_BLOCKS_DIR` can specify another `wp-includes/blocks` directory. The [verifier](../scripts/verify-starter-blueprints.js) evaluates the production blueprint definitions and editor registrations. Its [PHP helper](../tests/starter-blueprints/registries.php) executes the real block/facet registration methods with offline WordPress stubs; it never fires initialization hooks that connect to a database or license service.

All four blueprints passed: 25 block instances including Cards/nested blocks and 12 facets. Free blueprints are checked both alone and with Pro; the WooCommerce blueprint is checked with Pro. Checks cover block names, supplied attribute keys/types, facet types/properties, tab styles, core layout property names and `requiresPro` accuracy. One-off mutation checks also rejected the original definitions and ten regressions covering aliases, unsupported attributes/properties/styles and incorrect Pro flags.

`node --check admin/assets/builder.js`, `node --check scripts/verify-starter-blueprints.js`, `php -l tests/starter-blueprints/registries.php` and `git diff --check` passed. Free enqueues `builder.js` directly and has no asset build script; Pro's package scripts create ZIP archives rather than compiling this asset. These are offline registry/schema checks; browser apply/save/preview flows and live WooCommerce filtering were not exercised.

## Builder follow-up verification — 2026-11-05

Drag smoothness follow-up against Free `1324fd1` plus working-tree changes and Pro `4820a0a`: insertion-point feedback now renders separately from the canvas, the hint reserves a constant second line, and native guide entrance animations are suppressed only during a block drag. The admin page is held at its current visual position during the drag, then its original scroll position is restored. Chrome checks at 1280×800 measured constant canvas coordinates and guide opacity `1` throughout sibling reordering; starting with the page scrolled 30px preserved the canvas coordinates and restored that scroll afterward. A Title moved into an empty Group and Undo restored its parent. At 1280×600 Gutenberg still identified the canvas as its scroll container; an instrumented 30px canvas scroll succeeded while the page was held stationary. This checks scroll availability, not sustained edge autoscrolling. At 1024×768, Focus Mode with reduced motion also kept canvas coordinates constant. Dropping outside the canvas cleared the page lock, temporary properties and target highlight. No browser warnings/errors appeared; `node --check admin/assets/builder.js` and `git diff --check` passed. All browser test edits were discarded. This editor-only follow-up did not rerun PHP suites or Free-only browser checks; touch dragging, Safari and Windows scrollbars remain unverified.

Drop-guide follow-up: the standalone canvas now mounts Gutenberg `BlockTools`, which renders its actual insertion indicators and floating block toolbar. Real browser drags verified a visible blue indicator, the active card/Group outline and destination guidance. A Title reordered between card siblings, then moved into a nested Group; Undo restored the previous nesting. Target highlights cleared on drag end, and no console warnings/errors appeared. Test edits were discarded. The single existing root Card is locked in the standalone shell while its child list remains editable; no block serialization or frontend rendering contract changes.

The preview title, device controls, actions and Close now share the native Modal header via `headerActions` on desktop. At 1280×800 the single 72px header increases iframe height from 533px to 602px (69px reclaimed). At 1024px controls remain in one row; narrower screens wrap without hiding Close or adding outer vertical scrolling. JavaScript syntax and whitespace checks passed.

Preview modal visual correction: the native WordPress header and children now use normal flex flow, without the duplicated header margin/padding or 500px frame minimum. Browser checks at a 1280×800 host confirmed no outer content/stage vertical overflow; only the iframe content scrolls vertically. Tablet/mobile iframe widths were exactly 768/375px, and the same three filtered results survived each device switch. A 375×812 host used a full-screen modal with reachable Close/actions/footer and no page overflow. Preview shell styling does not alter saved columns/card styles. A pre-existing invalid `core/group` serialization warning on saved grid #2 is separate from this layout correction.

The current standalone builder follow-up was checked on WordPress 7.1.4, PHP CLI 8.4.11 and Chrome 156, against Free `05e43f9` plus working-tree changes and Pro `4820a0a`. This record does not certify the minimum supported runtime or the complete redesign.

- `php tests/gm2-storage/run.php`: 83 assertions passed.
- `wp eval-file tests/gm2-storage/test_v2_redesign.php`: 78 assertions passed with Pro; 72 passed with `--skip-plugins=gridmaster-pro`.
- `wp eval-file tests/gm2-storage/test_builder_preview.php`: 23 assertions passed in each of those configurations. The [new regression script](../tests/gm2-storage/test_builder_preview.php) removes its own posts/category/grid in `finally`; it checks draft pagination and card identities, retained unsaved markup, no persistent preview writes, real empty results, searchable terms and rejected anonymous draft access. Run it only against a disposable development site. Local WP-CLI required PHP's `mysqli.default_socket` setting to point at the site's Local MySQL socket.
- `wp eval-file tests/gm2-storage/test_embed_integrations.php`: 32 assertions passed. Validates Embed_Helper methods, REST `/embed-preview` permissions and payloads, Elementor widget and Beaver Builder module registration, Classic WP Widget, and strict conditional loading (no builder files included when builders are inactive). Runs cleanly on disposable fixtures.
- Browser checks: consecutive field insertion, Group with nested Title, Undo/Redo across tab switches, saved taxonomy inclusion and zero card padding/radius. Preview filtering returned 200 and retained draft settings; a forced 403 preserved results and recovered through Retry. Layouts at 1440, 1280, 1024, 782 and 375 CSS pixels had no page overflow, kept Save reachable and bounded the editor to the viewport.

Minimum WordPress/PHP, actual activation-order/deactivation browser runs, full premium facets/templates, automatic recovery, edit locking and revision restoration remain unverified. Process-level `--skip-plugins` checks do not certify those lifecycle scenarios. A pre-existing Elementor deprecation notice is separate from these results.

No automated application test suite was found in this repository at the inspection baseline (2026-11-04). Select checks by affected behavior, and distinguish executed results from recommended checks.

## Applicable local checks

From this repository root, syntax-check the changed PHP files; for a deliberate full first-party scan:

```sh
find . -type f -name '*.php' -not -path './.git/*' -not -path './vendor/*' -not -path './node_modules/*' -not -path './appsero/*' -not -path './licenser/*' -exec php -l {} \;
```

`php -l` checks parsing only. Run on each supported PHP runtime for a compatibility claim; this workspace's CLI 8.4 does not prove PHP 7.4 or site-runtime support. Check vendor files separately if a task actually modifies them. For changed JavaScript, use `node --check <file>` and then browser scenarios; syntax checks do not exercise jQuery, WordPress data, AJAX or Slick.

Free has no installed PHPCS executable on this host. If a configured runner and WPCS are available in the development environment, inspect `phpcs -i`, then run `phpcs --standard=.phpcs.xml.dist <changed-php-files>` from Free's root. The existing ruleset's text-domain property lists `gridmaster`/`default`, while Free's plugin uses `ajax-filter-posts`; record this mismatch instead of changing strings to satisfy it or claiming a clean baseline. Toolchain/ruleset correction is separate work. `npm test` intentionally exits 1 with “no test specified”; it provides no regression coverage.

## Release automation checks

The [release runbook](release.md) documents Python failure tests, actionlint/shellcheck, package PHP lint, recursive SHA-256 manifests, real SVN dry staging, disposable WordPress ZIP activation/rendering and independent SVN/ZIP/browser publication checks. Run `python3 -B -m unittest discover -s tests -p 'test_release.py' -v` for the release tests. They do not establish full application or premium compatibility. The smoke runner uses an isolated database and deletes only its own generated fixture database.

## Manual baseline: Free alone and shared flows

Use an isolated WordPress development site and disposable fixtures: enough published posts for at least three pages, draft/private posts, empty and populated terms, a custom post type with a custom taxonomy, images/missing images, and distinct administrator/lower-privilege/logged-out sessions. Record WordPress/PHP/theme/browser, both plugin commits/versions, license-service mode and nonce setting. Tests that change settings/data belong on that fixture site.

- Activate Free alone, visit the builder/settings/frontend, deactivate/reactivate and check expected data retention and PHP logs. Check activation timestamp separately from saved-grid table creation.
- Render `[gridmaster]`, `[am_post_grid]`, `[asr_ajax]`, inline attributes and a saved `[gridmaster id="…"]` where storage is initialized. Compare initial HTML with subsequent AJAX results. Verify only published posts, selected post types, order, excerpt/read-more options, each Free layout, empty results and image fallbacks.
- Test category and custom-taxonomy filters, selected terms, All (`-1`), `hide_empty`, hidden filters/All button, headings/toggle, and changing filters after visiting page two. Free's selected custom-taxonomy terms are premium-restricted; check administrator notice and visitor behavior separately.
- Exercise numbered, next/previous, load-more and infinite-scroll modes to exhaustion; verify correct append versus replace, no duplicates/lost filters, loading states and animation. Use two different grids on one page, rapid repeated clicks, slow/failed requests and scroll after a failed load-more request. Report state/race failures instead of presuming isolation.
- Inspect browser network/console: runtime minified files, expected localized data, one intended request per action, HTML public-AJAX response, scoped result/navigation updates and no PHP warnings in fragments. Check mobile/desktop widths and a theme override fixture.
- Preview builder changes as an administrator; check the preview nonce and copied shortcode (including JSON responsive/slider values). Reload settings after saving. Exercise existing saved-grid read/update/list paths on a fixture site; the UI save button and My Grids navigation are commented out. Verify table setup explicitly through the existing My Grids route rather than assuming activation creates it.
- Deactivate Pro after using premium settings and verify Free still renders base grids without fatal errors or silently deleting stored premium values. Include initial activation in both plugin orders, Free deactivated/absent while Pro remains, and return to a paired setup; record dependency failures rather than claiming Pro-only support.

## Security expectations and observed gaps

These are verification criteria for future code work, not claims that the current code passes. Source inspection is not an exploit assessment. Use disposable local fixtures and do not send license secrets or destructive requests to live services.

- Public `asr_filter_posts`: with nonce checking enabled, valid nonce succeeds and missing/invalid nonce is rejected. Separately characterize `disable-nonce-check=yes`; this bypass is current behavior, not a recommended security default. Exercise logged-in and logged-out requests, malformed array/scalar fields, taxonomy/term IDs, page limits and oversized query requests; confirm no private/draft content or diagnostic leakage.
- Privileged `gridmaster_ajax`: check valid/invalid `gm_nonce`, allowed/unknown `gm-action`, and administrator versus lower-privilege behavior. Current dispatcher checks nonce but has no explicit capability guard or active method allowlist; do not equate nonce possession with authorization. Field-level sanitization is incomplete. Verify settings/grid writes against expected types and reject unauthorized changes as a future acceptance criterion.
- Preview must require both `manage_options` and a valid `gm_shortcode_preview_nonce`. Check malformed shortcodes and restricted sessions.
- Review changed code for validate/unslash input, context-specific escaping (`esc_html`, `esc_attr`, `esc_url`, allowed HTML), tag/CSS allowlists, prepared SQL, bounded public query cost, and localization. Inspect filtered HTML and templates rather than assuming `sanitize_text_field` makes every output safe. Free title-tag interpolation and Pro dynamic CSS/template/meta output need particular attention when touched.

## Paired premium checks

Run the base checklist with Free + Pro, then verify premium templates/filters, multi-select and initial/archive term behavior, responsive values and thumbnail/title settings, slider load-more/filter replacement, term metadata and dependency/lifecycle states. Repeat mixed Free/premium grids in different render orders and preserve stored premium attributes when Pro is deactivated.

The detailed premium/service matrix belongs in [Pro testing](https://github.com/akshuvo/gridmaster-pro/blob/main/docs/testing.md); use its local checkout when available. Private license/service test evidence stays in Pro. No companion access or runtime run means those cases remain explicitly unverified. Record exact old/new pairs before making compatibility claims.

## Recommended future coverage (not installed)

Start with WordPress integration tests for aliases and initial/AJAX query parity, nonce/capability rejection and serialized-grid round trips; add taxonomy, empty-state and schema/lifecycle cases. Browser tests should cover isolated multiple grids, pagination/infinite-scroll retries, builder preview/serialization, and paired slider behavior against runtime assets. Mock license HTTP for deterministic Pro tests. Establish supported WordPress/PHP and Free–Pro pairs, reproducible minification and WPCS before making CI a release gate.

## Setup validation record

This documentation task executed tool discovery/version commands. Documentation/skill validation results are recorded below. Application syntax, PHPCS, browser/WordPress runtime, database lifecycle, external services and compatibility scenarios were **not run** for this documentation-only change. No automated application regression suite was added, and no application tests are claimed to pass.

Validation executed on 2026-11-04 across both repositories: 26 Markdown files and 158 local/companion links resolved; code fences and whitespace checks passed; all six skill frontmatters passed Ruby YAML parsing, required name/description checks, folder/name consistency and scaffold checks. The skill-creator Python validator could not start because PyYAML was unavailable in both checked Python environments; no dependency was installed. Git tracked diffs were empty, with only 13 new Markdown files per repository. These checks validate documentation structure, not application behavior. Companion repository URLs target files present in the local pair; they will resolve remotely only after the documentation is published there.
