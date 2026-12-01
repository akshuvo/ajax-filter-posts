# GM-M06 — Theme/editor compatibility certification

- Status: **Shared lifecycle/native preview slices locally implemented; broader host/theme certification open**. Conditional slices retain the evidence gates below.
- Estimate: 6–10 days initial tier; later host slices 2–4 days each; excludes prerequisites and owner-review delay.
- Complexity / risk: Medium–high; large version/host matrix.
- Authority: product owner authorized sequential implementation without per-milestone approval.

## Objective and business/customer value

Improves adoption/support outcomes across existing integrations before more native widgets. Deliver the bounded scope below through the existing builder and frontend.

## Research evidence

Existing five embed loaders and source-scoped CSS; B08 narrow tablet cards and B09 duplicate IDs; most host/theme combinations untested. See [candidate profiles](../03-plugin-integration-research.md), [source ledger](../13-research-sources.md) and [current audit](../01-current-product-audit.md). Re-trace current code and exact vendor version before editing.

## Scope and out of scope

Scope: First Tier-1 theme suite and Gutenberg/Elementor certification, then existing Bricks/Beaver/WPBakery; shared lifecycle/late-asset fixes only when reproduced.

Explicit exclusions: Install/switch themes on owner site, native widget for every builder, wholesale CSS reset or arbitrary host-loop filtering.

## Prerequisites and dependencies

GM-M01 identity/lifecycle contract; disposable host/theme fixtures and authorized paid packages. Can run alongside first-wave work after that gate.

## Proposed architecture and relevant existing code

Reuse Embed_Helper and gridmasterInit; root-scoped idempotent init/teardown, documented host events, namespaced overlay and existing conditional asset handles.

Locations: inc/Integrations/*, assets/integrations/*, assets/js/frontend-v2.js, assets/css/frontend-v2.css; Pro modular assets.

## Free and Pro responsibilities

Baseline compatibility in Free and Pro; no premium gate on basic embedding or accessibility fixes.

## Functional requirements

1. Record exact theme/host versions and passed scenarios using compatibility status vocabulary.
2. Re-render, duplicate, hide/reveal and remove a grid without duplicate listeners/requests/observers or stuck body locks.
3. Ensure first late-inserted grid has required styles/scripts without arbitrary script injection.
4. Test core blocks/global styles, container widths, focus, RTL/dark/reduced-motion and multiple instances.

## UI/UX requirements

Consistent focus rings, target sizes, drawer stacking and container-aware presentation; no new builder UI. Match current builder/frontend styling. All relevant default/loading/empty/error/disabled states, visible focus, keyboard operation, focus restoration and localized ARIA messages are acceptance obligations.

## Security considerations

Preview uses authorized draft endpoints, not public config execution; host widgets cannot bypass access policy. Validate/unslash input, use capabilities separately from nonces for privileged operations, prepared SQL/native APIs and output-context escaping. No client-selected user identity.

## Performance considerations

Measure hidden-container reflow, initialization count, duplicate assets and LCP media per page; no document-wide unbounded observer. Preserve abort/stale-response protection, cancel pending work on teardown and conditionally enqueue only used assets.

## Backward compatibility

Keep selectors/events/shortcodes, classic template lookup and authors' existing CSS; document any narrow selector correction. Preserve all three shortcode aliases, stored grid identity, hook signatures/events/selectors and unknown premium configuration.

## Implementation phases and task identifiers

- GM-M06-T01: Pin exact fixture/API/version evidence, reproduce current behavior and approve the bounded contract/PRD; ADR only for significant architecture change.
- GM-M06-T02: Implement the smallest scoped adapter/change and existing-builder controls; no unrelated refactor. Complete every mandatory card registration touchpoint whenever introducing or modifying a block.
- GM-M06-T03: Verify acceptance, negative cases and edition/host interactions; update evidence/docs and review both diffs. Conditional spikes record go/no-go before dependent implementation.

## Acceptance criteria

1. Tier-1 classic/block/Storefront/Hello fixtures pass documented viewport/keyboard tests.
2. Gutenberg and Elementor preview/frontend use the same saved definition and correct instance identity.
3. Repeated host renders create one controller per placement; teardown aborts pending requests and restores focus/scroll.
4. Outside-grid buttons/forms/styles do not change when GridMaster loads.

## Automated testing requirements

Playwright fixture smoke/visual tests with existing package, lifecycle JS regressions and conditional-asset tests; Firefox/WebKit when available. Use [testing strategy](../11-compatibility-testing-strategy.md): meaningful regression cases, changed PHP/JS syntax checks, relevant existing suites and both repository whitespace checks. Real third-party compatibility requires WordPress/database tests, not mocks alone.

## Manual QA scenarios

Theme matrix desktop/768/375/320px, 200% zoom, nested group, popup/tab, lazy image, slow requests, duplicated widget and core editor iframe. Also check Free-only/Free+Pro, missing dependency, initial/preview/AJAX/count/URL parity, empty/error/retry and responsive keyboard behavior where applicable. Use disposable fixtures; never change owner settings/grids incidentally.

## Documentation requirements

Update owning integration/compatibility docs, supported-version/mode table, field/action/filter limitations and acceptance evidence. Keep Pro internals in Pro and cross-link the single [roadmap](../12-development-roadmap.md).

## Definition of done

All criteria have passing automated/manual evidence for the scoped version pairs; safety, scale, accessibility and backward compatibility gates pass; docs reflect actual supported behavior; both diffs are reviewed and clean; limitations/exclusions and not-run cases are explicit. No commit/push/tag/release without separate request. A proposal or successful spike alone is not a verified production integration. [Continuous gates](README.md) apply.

## Current evidence and remaining certification — 2026-11-29

[PRD 0009](../../prd/0009-host-lifecycle-and-compatibility.md) and the [execution log](../15-implementation-log.md) own the current contract. Live scoped lifecycle, shared host bridge, actual registered Gutenberg embed block in native BlockEditorProvider/BlockList and an unsaved iframe fixture pass. These exercise native block components inside the existing GridMaster admin; they do not certify every full post/FSE editor screen. Separate REST placements have unique generated IDs. Styles/dependencies are deterministic across repeated renders, and script URLs remain a manifest with no arbitrary loader/localization execution.

Pro countdowns share one clock, clean up detached/destroyed placements and retain sibling/remount behavior. Existing event aliases and older Free fallback are retained. Storefront page smoke plus independent global-reset/RTL CSS geometry passes 1280/768/375/320px. The 340px host retains authored viewport columns (~97px in this fixture); no silent breakpoint policy migration was made. A future explicit container-breakpoint option remains open.

Astra, block themes, Hello and real Elementor/Beaver canvases are installed but not exercised; paid hosts are unavailable. Synthetic host hooks are shared-contract evidence only. Initial Firefox/WebKit binary availability was superseded by the temporary-binary investigation below. These are open release certification, so GM-M06 is not marked fully verified.

## Media empty-state follow-up — 2026-11-30

A reproduced empty Pro lightbox no longer fabricates a demonstration destination. Public render omits the trigger without a resolved source/explicit fallback; configured static/fallback destinations and button styles remain. Privacy rules prevent protected fields from reaching any fallback. Conditional callback enqueue follows URL resolution; existing config-level preloading remains. Four focused real-core contract assertions and the existing six-registration verifier cover this small follow-up. It does not complete host/theme certification.

## Cross-engine continuation — 2026-11-30

`scripts/verify-browser-matrix.js` reuses installed Playwright 1.65.0, validates an explicit engine allowlist and runs suites independently. Optional official binary downloads and profiles live in a unique owned temporary directory, removed in `finally`; no npm/package, owner plugin/theme or saved-grid changes. Failures remain failures, including launch failures. `GM_TEST_BROWSER_ENGINES=chromium node scripts/verify-browser-matrix.js` passed theme/public/shared-host/unsaved-Builder suites.

`GM_TEST_DOWNLOAD_BROWSERS=1 GM_TEST_NATIVE_BROWSERS=1 GM_TEST_BROWSER_ENGINES=firefox,webkit node scripts/verify-browser-matrix.js` returned failure honestly: Firefox 159.0 (build 1572) exited before loading a page with “Could not find profile folder”, including a retry with owned local profiles. WebKit 27.2 (build 2388) launched, but live local-site navigation timed out in all four common suites. WebKit **passed** recorded native Polylang frontend/REST and WP Job Manager response journeys, including independent grids, RTL search geometry, history/reset/error/retry/mobile/teardown. Their real PHP/database fixtures also passed. Recorded-response replay is narrower than live vendor/site certification. No Firefox support, branded Safari, real device or broader theme compatibility is inferred. Temporary binary/package directories were removed by their runners. Exact backend totals remain in the execution log.

## Shared reset-control follow-up — 2026-11-30

Native course response replay reproduced Reset failing when Active Filters preceded it. The old first-button lookup also bound Clear All twice. One existing root-scoped delegated click handler now handles both reset selectors once, including multiple/late buttons; cleanup retains existing listener ownership. Offline regression failed before the fix, now passes 16 total scenarios, and native course browser checks cover keyboard Reset plus Clear All single-request behavior and sibling isolation. This is a shared correctness fix, not completion of the broader host/theme matrix.
