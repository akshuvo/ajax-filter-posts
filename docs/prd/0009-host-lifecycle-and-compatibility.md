# 0009 — Shared host lifecycle and compatibility fixtures

- Status: GM-M06 shared lifecycle/native preview slices locally implemented; broader certification open under sequential implementation authorization, 2026-11-29.
- Ownership: Free frontend/host bridge/shared embed contracts; Pro feature controllers remain companion consumers.
- Scope: [GM-M06](../product-roadmap/milestones/GM-M06-host-compatibility.md).

## Reproduced problem and contract

The current `activeGrids` Map retains detached grid controllers. Initializers scan the whole document and reinitialize sliders/reels on each host event. There is no teardown contract for a replaced widget; event listeners, debounces, requests, observers and media can outlive their placement. The builder bridge observes the entire document body and ignores removals. Source observations must be reproduced by a real browser before changes are treated as verified.

Keep existing initializer aliases and events. Add root-scoped `gridmasterInit(root = document)` and `gridmasterDestroy(root = document)`. Initialize the root itself plus contained grids, prune detached controllers, and replace a controller when its items/filter roots have been replaced. Repeated calls must create one active controller. Destroy must cancel pending inputs/requests/media timers/observers/listeners, restore drawer state/focus when connected, release namespace ownership and allow the same element to mount again without accumulated radio-name suffixes. Unrelated sibling grids must stay active.

Use explicit host hooks and scoped builder-canvas observation, with no document-body fallback observer. Preserve legacy slider events and preview navigation protection. Scope live refresh work to actual added/removed grid placements; do not inject assets/scripts from arbitrary returned markup.

## Verification and boundaries

A real browser fixture must demonstrate a detached grid can no longer submit requests after reinitialization, pending requests abort, debounces cancel, repeated mounts have one listener, in-place inner-root replacement binds the new controls, siblings remain active, and remounts retain namespace identity. Keep existing history/drawer/meta/public/editor suites. Use the available Storefront site read-only and unsaved editor state. Record exact installed theme/builder versions separately from actually exercised scenarios.

Subsequent slices assess existing embed asset dependencies, available native Gutenberg/Elementor/Beaver fixtures and scoped CSS/viewport/RTL/reset checks. Installed packages are not certification. No owner theme/plugin state change, saved-grid mutation or new dependency installation is authorized by this fixture. Missing paid hosts and broad theme/version coverage remain explicit open certification, not a reason to invent support claims.

## Implemented slices and acceptance evidence

- `scripts/verify-lifecycle-browser.js`: nine real-DOM scenarios, three controlled explicit requests; no duplicate handlers, stale request/debounce leaks or sibling teardown.
- `scripts/verify-builder-bridge-browser.js`: one synthetic host-hook registration, two observed identified canvases, one scoped mount; no body observer. This does not certify the actual Elementor editor.
- `scripts/verify-embed-browser.js`: actual registered block with native BlockEditorProvider/BlockList; two repeated embeds have unique generated IDs, two superseded requests abort, replacement/unmount cleanup is scoped. A separate unsaved iframe loads returned styles without a parent-window controller or script injection. No owner post/autodraft/grid is created.
- Real WordPress embed fixtures reproduce and fix repeated queue manifests: feature styles plus transitive dependencies appear every time; unrelated queue entries are excluded, original queues survive, placement identity is bounded, and guest previews are denied.
- `scripts/verify-countdown-browser.js`: one Pro clock across placements, repeat init, sibling isolation, teardown, detached fallback, initially expired value, safe expired text and remount.
- `scripts/verify-theme-browser.js`: existing Storefront page geometry and independent CSS reset/scope/RTL checks at 1280/768/375/320px; outside form styles unchanged. A 340px container has no overflow but retains authored viewport columns. This does not certify another theme.

Shared additive DOM events are `gridmaster:mounted` and `gridmaster:destroyed`, each with `{ gridId, container }`; existing rendered events and initializer aliases remain. No full vendor canvas/version matrix, broad visual review, full FSE editor session, Firefox or WebKit run has passed. No support badge/certification is implied.

The shared mount/destroy controller contract currently covers v2 placements. Legacy jQuery/Slick transport and vendor-owned modal controllers retain separate lifecycle/certification work; the shared bridge preserving legacy events is not proof of full legacy teardown.

Legacy native embed fallback now receives the optional validated host identity as the fourth `Shortcode::render_shortcode` argument. The WordPress content/tag callback positions remain unchanged; ordinary shortcodes retain their IDs. Real-core fixtures check distinct legacy host identities, while legacy JS/Slick teardown remains separate work.

The native legacy fixture additionally reproduced an empty embed because v2 discarded returned shortcode HTML. Fallback now keeps return/echo output, restores buffers/recursion state on failure and preserves ordinary IDs plus public/private/password boundaries. These are real-core fixtures; no owner legacy grid was changed.

## Cross-engine continuation — 2026-11-30

`scripts/verify-browser-matrix.js` reuses installed Playwright 1.65.0, validates an explicit engine allowlist and runs suites independently. Optional official binary downloads and profiles live in a unique owned temporary directory, removed in `finally`; no npm/package, owner plugin/theme or saved-grid changes. Failures remain failures, including launch failures. `GM_TEST_BROWSER_ENGINES=chromium node scripts/verify-browser-matrix.js` passed theme/public/shared-host/unsaved-Builder suites.

`GM_TEST_DOWNLOAD_BROWSERS=1 GM_TEST_NATIVE_BROWSERS=1 GM_TEST_BROWSER_ENGINES=firefox,webkit node scripts/verify-browser-matrix.js` returned failure honestly: Firefox 159.0 (build 1572) exited before loading a page with “Could not find profile folder”, including a retry with owned local profiles. WebKit 27.2 (build 2388) launched, but live local-site navigation timed out in all four common suites. WebKit **passed** recorded native Polylang frontend/REST and WP Job Manager response journeys, including independent grids, RTL search geometry, history/reset/error/retry/mobile/teardown. Their real PHP/database fixtures also passed. Recorded-response replay is narrower than live vendor/site certification. No Firefox support, branded Safari, real device or broader theme compatibility is inferred. Temporary binary/package directories were removed by their runners. Exact backend totals remain in the execution log.
