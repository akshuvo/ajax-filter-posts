# GM-M13 — Optional result-provider boundary spike

- Status: **Proposed — not implemented or verified**. Conditional/deferred slices require the funding/evidence gates below.
- Estimate: 6–10 days spike/minimal contract; implementation go/no-go required; excludes prerequisites and owner-review delay.
- Complexity / risk: High architecture risk; may validly end with defer/no framework.
- Authority: product owner; this document is scope for a future session, not approval to implement.

## Objective and business/customer value

Supports real non-post sources only when reuse/cost is demonstrated. Deliver the bounded scope below through the existing builder and frontend.

## Research evidence

Current renderer assumes WP_Query and postId; SureCart/Ecwid/ACT/CCT have other identities. Most top adapters can remain post-backed. See [candidate profiles](../03-plugin-integration-research.md), [source ledger](../13-research-sources.md) and [current audit](../01-current-product-audit.md). Re-trace current code and exact vendor version before editing.

## Scope and out of scope

Scope: Time-boxed contract spike and minimal optional boundary for query results, item identity, context, pagination and cache/errors.

Explicit exclusions: Universal plugin framework, arbitrary SQL/API builder, remote catalogue synchronization or rewriting default WP execution.

## Prerequisites and dependencies

GM-M01/02/03/04 plus at least two proven adapters; one funded custom-source use case with verified APIs and product-owner go decision.

## Proposed architecture and relevant existing code

Keep default WP_Query fast path; internal ResultPage with opaque source/item key, optional real postId, honest totals/cursor capability and explicit non-post card context.

Locations: Query_Builder execute, Grid_Renderer query loop/render_block_with_context, Pagination_Registry, frontend dedup/state, source descriptors.

## Free and Pro responsibilities

Free minimal provider contracts; Pro independently supplied funded adapters. Dormant default source has negligible overhead.

## Functional requirements

1. Demonstrate why existing query/hydration hooks cannot satisfy the selected source.
2. Normalize bounded ordered items and capability-declared totals/page/cursor without fake posts.
3. Preserve public html/success/events contract; additive metadata only.
4. Resolve unsupported core post blocks, counts and sorting explicitly in builder.

## UI/UX requirements

One source selector; explain count/sort/block limitations before authors save. Match current builder/frontend styling. All relevant default/loading/empty/error/disabled states, visible focus, keyboard operation, focus restoration and localized ARIA messages are acceptance obligations.

## Security considerations

No arbitrary URLs/SQL/callbacks in saved or public input; credentials remain server-side; validate query-bound cursors. Validate/unslash input, use capabilities separately from nonces for privileged operations, prepared SQL/native APIs and output-context escaping. No client-selected user identity.

## Performance considerations

Explicit upstream request/time/size budget, batch hydration and no full collection fetch/slice. Preserve abort/stale-response protection, cancel pending work on teardown and conditionally enqueue only used assets.

## Backward compatibility

Existing config, shortcode IDs, HTML response, events and post context stay intact; source absence defaults only for legacy WP grids. Preserve all three shortcode aliases, stored grid identity, hook signatures/events/selectors and unknown premium configuration.

## Implementation phases and task identifiers

- GM-M13-T01: Pin exact fixture/API/version evidence, reproduce current behavior and approve the bounded contract/PRD; ADR only for significant architecture change.
- GM-M13-T02: Implement the smallest scoped adapter/change and existing-builder controls; no unrelated refactor. Complete every mandatory card registration touchpoint whenever introducing or modifying a block.
- GM-M13-T03: Verify acceptance, negative cases and edition/host interactions; update evidence/docs and review both diffs. Conditional spikes record go/no-go before dependent implementation.

## Acceptance criteria

1. Default WP golden fixtures match existing results/markup and agreed performance budget.
2. One mock source demonstrates cursor-only pagination, safe errors and non-post item identity end to end.
3. Numbered pages unavailable without supported totals; append deduplicates distinct source keys correctly.
4. Abort/filter-reset/URL and required-provider inactivity behave consistently.
5. Spike has recorded go/no-go, ADR and next adapter scope; no unsupported broad API promise.

## Automated testing requirements

Result/provider contracts with bounded fake upstream plus real WP fast-path regression and frontend identity/pagination tests. Use [testing strategy](../11-compatibility-testing-strategy.md): meaningful regression cases, changed PHP/JS syntax checks, relevant existing suites and both repository whitespace checks. Real third-party compatibility requires WordPress/database tests, not mocks alone.

## Manual QA scenarios

Post/non-post mixed page, repeated placements, cursor reset/tamper/expiry, source timeout and incompatible blocks. Also check Free-only/Free+Pro, missing dependency, initial/preview/AJAX/count/URL parity, empty/error/retry and responsive keyboard behavior where applicable. Use disposable fixtures; never change owner settings/grids incidentally.

## Documentation requirements

Update owning integration/compatibility docs, supported-version/mode table, field/action/filter limitations and acceptance evidence. Keep Pro internals in Pro and cross-link the single [roadmap](../12-development-roadmap.md).

## Definition of done

All criteria have passing automated/manual evidence for the scoped version pairs; safety, scale, accessibility and backward compatibility gates pass; docs reflect actual supported behavior; both diffs are reviewed and clean; limitations/exclusions and not-run cases are explicit. No commit/push/tag/release without separate request. A proposal or successful spike alone is not a verified production integration. [Continuous gates](README.md) apply.
