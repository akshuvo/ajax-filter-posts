# Compatibility and regression testing proposal

Status: Proposed future gates; current execution evidence is separated below. No dependency or test infrastructure was installed or modified. No test fixtures were written to the local WordPress database.

## Current coverage and evidence

Free has standalone PHP storage/renderer tests, JavaScript mocked-DOM verifiers, starter registry checks, release tests, and a Playwright project. Pro has standalone PHP facet, query, cache and quote regressions. Older documentation saying there is no suite or that `npm test` is a placeholder is historical: current Free `package.json` maps `npm test` to `playwright test`. The existing browser suite contains save/create/delete scenarios, so it was intentionally not run against this research-only site.

Executed from Free on 2026-11-29:

Execution runtimes: PHP CLI **8.4.11** and Node **v25.8.1**. The local HTTP response advertised PHP 8.5.12; that header is environment evidence, not a complete site-runtime or PHP compatibility certification.

| Command | Result | What it establishes |
| --- | --- | --- |
| `node scripts/verify-multigrid-url-history.js` | 12 passed | Mocked DOM/history/drawer/announcements, including repeated IDs and abort logic |
| `node scripts/verify-meta-facets.js` | 8 passed | Mocked control/state/chip/URL array behavior |
| `node scripts/verify-starter-blueprints.js` | Four blueprints verified; 25 blocks / 12 facets | Production editor/PHP registry consistency with offline WP shims |
| `php tests/gm2-storage/run.php` | Four suites, 83 assertions passed | Legacy storage characterization using in-memory WP/DB doubles |
| `php ../gridmaster-pro/tests/test_sku_search_toggle.php` | 13 passed | Query toggle/constraints under stubs |
| `php ../gridmaster-pro/tests/test_meta_facets.php` | 24 passed | Discovery SQL shape and query/render/persistence behavior under stubs |
| `php ../gridmaster-pro/tests/test_facet_recounter_cache.php` | 29 passed | Cache invalidation and personalization cases under stubs |
| `php ../gridmaster-pro/tests/test_quote_submission.php` | 21 passed | Submission validation/mail/storage failure handling under stubs |
| `php ../gridmaster-pro/tests/test_quote_inbox.php` | 22 passed | Privileged actions/CSV/rendering under stubs |

These do not execute real MySQL, test membership plugins or establish a supported version range. Syntax checks on modified PHP/JS are inapplicable because none were changed. No application tests were added solely for this documentation phase.

Read-only Chrome inspection covered the screens and widths listed in [B01–B10](01-current-product-audit.md). A further guest interaction script timed out locating the “Design” button in that session; consequently live filtering, the intended simulated 503/retry and search-control interaction were **not verified** by that script. The separate public empty-search response was verified. Source/mock tests provide evidence for retry and filtering behavior; they do not replace a browser pass. No persisted screenshots or browser auth files were created by the research scripts; an in-memory capture was not reviewed as a visual-regression artifact.

## Version policy to establish in GM-M01

Both readmes declare WordPress minimum 5.8, PHP minimum 7.4 and “Tested up to 7.1”. These are packaging declarations, not a demonstrated modern-builder support matrix. Preserve declared compatibility until an approved policy changes it. Test minimum-declared core + Free-only legacy rendering separately from a WordPress version with the required Gutenberg editor APIs. If the new builder cannot run at the declared minimum, provide a feature-detected safe fallback and propose a documented minimum change separately.

Proposed main release matrix: latest two stable WordPress feature releases at implementation time, latest maintenance patch of each, and the lowest approved supported modern-builder version. PHP: declared 7.4 compatibility job where dependency constraints allow; PHP 8.1/8.2/8.3/8.4/8.5 jobs as applicable to the approved WordPress/dependency range, with current stable and oldest officially supported PHP primary. Do not imply unsupported historical PHP is a recommended production environment. Record actual versions, not “latest”, in every result.

For each third-party adapter, certify current stable and one previous supported minor, recording exact core/add-on versions. A plugin's own minimum can narrow that adapter's matrix without changing Free's generic behavior. Paid extensions require authorized fixture licenses; never use customer/live keys or activation tests incidentally.

## Test layers and practical tooling

| Layer | Reuse now | Proposed addition, only in future implementation |
| --- | --- | --- |
| PHP contracts | Existing standalone production-code tests | WordPress PHPUnit integration on isolated DB; real WP_Query/MySQL access/count/permission tests |
| JS | Existing `verify-*` with real runtime in VM | Targeted abort, teardown, source-state and pagination tests; avoid rewriting implementation as assertions |
| Browser | Existing `@playwright/test`, single-worker desktop/tablet/mobile config | Isolated fixture setup/cleanup; guest + subscriber/member/admin projects; Firefox/WebKit when installed |
| Visual | Existing visual-diff helper/baseline structure | Stable seeded data, fonts/media pinned, masks only for nondeterministic timestamps; manual baseline approval |
| Provider contracts | Starter registry verifier pattern | Shared cases: missing dependency, schemas, pagination, count/access parity, cache isolation and safe errors |
| Themes/builders | Shared embed/render fixtures | Pairwise smoke matrix from theme/editor docs; host lifecycle tests on exact versions |
| Performance | WP query counters and request timings | Dedicated benchmark fixtures, warm/cold runs, count/query time, memory, response size, query count and frontend assets |
| Standards | Existing ruleset/docs | [Plugin Check](https://wordpress.org/plugins/plugin-check/) on staging package; [WPCS](https://github.com/WordPress/WordPress-Coding-Standards) with corrected Free text-domain configuration under a separate tooling task |

Do not run `tests/smoke.php`, migrations, backup rehearsals, browser saves or WordPress-booting fixtures on the owner's current DB without an implementation task and isolated fixture environment. Existing CLI shims are useful fast feedback but must not become the only integration evidence.

## Required scenarios per release slice

| Dimension | Minimum cases |
| --- | --- |
| Editions/lifecycle | Free only; compatible Free+Pro; Pro without Free; old/new pair; dependency inactive/incompatible; both activation orders; data preserved after deactivation |
| Content | Public/draft/private/password/deleted; empty; long/Unicode values; missing fields/images; scalar/serialized/relationship data; invalid legacy schema |
| Identity/access | Guest, subscriber, authorized member, expired member, administrator; two users with opposite entitlements; no data/count/attribute/cache leaks |
| Navigation | Two different grids, repeated saved ID, mixed legacy/modern; URL restore/back/forward; unrelated query params/hash preserved; initial vs AJAX vs counts parity |
| Requests | Slow/out-of-order/aborted; 400/401/403/404/429/500; malformed JSON; expired nonce; failed source; retry; final/empty append; offline |
| Hosts | Classic + block/FSE theme, Elementor, existing native loaders; shortcode; template; popup/tab; dynamic insertion/removal |
| Locale | Two post languages, untranslated fallback, term mapping, translated labels, RTL, different language domains, commerce currency switch, site/event timezones |
| Devices/a11y | Desktop/tablet/mobile, 320px and 200% zoom; keyboard Tab/Enter/Space/Escape; drawer trap/restore, live announcements, reduced motion, forced colors |
| Browsers | Chromium primary; current Firefox and WebKit/Safari validation before release claims; mobile emulation is not physical iOS coverage |
| Scale | 100 / 10,000 / 100,000 records in disposable fixtures; multiple grids; high-cardinality facets; broad empty selection; cache cold/warm and invalidation |

## Performance gates

First collect baselines; do not advertise unmeasured absolute speed. Proposed guardrails: no unbounded result hydration or query per card/option; all runtime values bounded; counts respect an explicit work budget; dormant modules add no request-time assets; no regression over an agreed baseline (initial proposal 15% at matched p95 load, review variance). Track query time separately from rendering/network time. Count budgets that cannot be met produce an honest unavailable/limited count state, not invented totals. A search index is considered only after real profiles show that supported APIs/SQL aggregation cannot meet the target.

## Evidence ledger and definition of compatible

Every result records SHA pair, versions, fixture seed, command/scenario, browser/viewport, identity/language/currency, status, screenshot/trace where safe, and known limitations. Use passed / failed / blocked / not run, rather than a generic “supports WordPress”. A milestone is verified only after its functional, security, performance, accessibility and backward-compatibility cases pass in both applicable editions. Manual observations here do not approve any future milestone.
