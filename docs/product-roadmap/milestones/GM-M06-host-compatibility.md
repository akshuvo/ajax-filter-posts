# GM-M06 — Theme/editor compatibility certification

- Status: **Proposed — not implemented or verified**. Conditional/deferred slices require the funding/evidence gates below.
- Estimate: 6–10 days initial tier; later host slices 2–4 days each; excludes prerequisites and owner-review delay.
- Complexity / risk: Medium–high; large version/host matrix.
- Authority: product owner; this document is scope for a future session, not approval to implement.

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
