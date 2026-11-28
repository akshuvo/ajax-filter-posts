# 0004 — Independent grid navigation and accessible filter drawers (M1)

- Status: Implemented; offline acceptance verified, live browser checks outstanding.
- Owner / approval authority: Free; scope authorized by the M1 implementation request.
- Date: 2026-11-28
- Related decision: [0006 — Instance URL state](../adr/0006-instance-url-state.md).

## Problem and goals

The v2 controller writes shared `gm_*` parameters, deletes other grids' filter parameters, and replaces history. Back/Forward cannot restore independent grids. Drawer dismissal and keyboard focus handling are incomplete, and result announcements contain untranslated English.

M1 gives each rendered instance independent, bookmarkable navigation, restores its controls and results through browser history, and completes keyboard access to the filter drawer.

## Free/Pro scope and compatibility

Free owns the controller, initial renderer and localized frontend configuration. Existing Pro facet controls continue using the same runtime payload, selectors and render events. No stored grid configuration, block registration, legacy shortcode renderer or companion source changes are required. Legacy unnamespaced URLs remain readable; old Free versions cannot read new namespaced links.

## Functional requirements and acceptance criteria

1. Each instance has a deterministic namespace derived from the saved ID and occurrence, including repeated IDs. Updating or resetting one instance preserves other instances' parameters, unrelated page parameters and fragments.
2. PHP initial queries and browser hydration select the same instance namespace. If no own state is present, both accept legacy `gm_*` parameters. Own state overrides the entire legacy state, including when explicitly cleared.
3. User filter, numbered pagination and Load More changes push history only when the resulting URL changes. Initialization, preview and restoration do not push.
4. A single shared `popstate` listener restores connected live grids. Changed state replaces results through the existing abortable request path. Search, taxonomy tabs/selects/checkboxes/radios, premium status/rating/price/date controls, meta choices/text/ranges, chips and drawer badges reflect restored state, including missing parameters. Pending filter debounces cannot overwrite restoration. Unchanged grids avoid unnecessary requests.
5. Native taxonomy radio names remain independent when a saved grid ID repeats. Reinitialization retains the controller and namespace; replacing a disconnected wrapper can reuse its namespace.
6. Open drawers keep Tab and Shift+Tab within enabled visible controls, including native radio groups and positive tabindex ordering. A drawer with no tabbable descendants retains focus itself. Escape, Close, backdrop and trigger dismissal restore trigger focus and collapsed ARIA state.
7. Result announcements use localized singular, plural and empty-result strings, with clean English fallbacks.

## Verification evidence

- `node scripts/verify-multigrid-url-history.js`: 12 cases passed using production controllers, event handlers, URL parsing, history restoration and request construction with mocked DOM/history/fetch/timers.
- `node scripts/verify-meta-facets.js`: all eight M4 cases passed; only browser stubs and namespaced URL expectations were adapted.
- `node scripts/verify-starter-blueprints.js`: all four blueprints passed Free/paired registry checks (25 blocks, 12 facets).
- `php ../gridmaster-pro/tests/test_meta_facets.php`: all 24 existing companion cases passed.
- Modified JS passed `node --check`; modified PHP passed `php -l`; whitespace checks passed.

The tests do not boot WordPress or run a real browser. Live Free-only/paired pages, Back/Forward animations, responsive drawer transitions and assistive-technology announcements remain manual verification. An additional one-off PHP harness checked namespace precedence, arrays, explicit empty state and repeated/distinct initial-render queries against production methods with existing WordPress stubs.

## Dependencies, edge cases and exclusions

Occurrence identity depends on stable render order for repeated copies of the same saved grid. Server namespaces are exposed on wrappers; the controller allocates collision-free fallback namespaces for client-inserted/copied wrappers. Disconnected grids and builder previews do not restore public URL state.

Automatic infinite-scroll loading retains its existing history behavior. Replaying accumulated Load More cards, changes to Pro providers, stored-grid migrations and legacy renderer navigation are outside M1. History restoration replaces the requested page's results through the normal request path.
