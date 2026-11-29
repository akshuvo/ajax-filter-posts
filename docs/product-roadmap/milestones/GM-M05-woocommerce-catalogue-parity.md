# GM-M05 — WooCommerce catalogue, variation and action parity

- Status: **Native CPT implementation locally verified; wider version/extension/scale certification open**
- Estimate: 7–12 engineering days; excludes prerequisites and owner-review delay.
- Complexity / risk: High commerce correctness/compatibility risk; no claim of every Woo extension support.
- Authority: product owner authorized sequential implementation without per-milestone approval.

## Objective and customer/business value

Make current Woo integration semantically reliable before adding another commerce adapter. Protects the strongest existing merchant use case and creates reusable commerce tests.

## Evidence and current behavior

COM-01; B02/B07/B08 and current query/product/facet/action code; substantial functionality already exists. Read the [audit](../01-current-product-audit.md), [architecture proposal](../05-integration-architecture.md) and [sources](../13-research-sources.md); re-trace actual code before editing.

## Scope and explicit exclusions

Scope: Catalogue/search visibility, parent/variation query semantics, price/sale/stock/rating sort/count parity, currency/tax context, and correct purchase/detail actions.

Out of scope: New checkout/order system, broad subscription/bundle engine, payment processing, replacing all Woo bridges or rebuilding product templates.

## Prerequisites and dependencies

GM-M01/02/03; exact Woo version and standard product fixtures. Paid extensions only with authorized fixture access.

## Proposed architecture and relevant code

Adopt manifest descriptors around existing Woo APIs/query bridge. Prefer supported product query/lookup APIs over new raw meta assumptions; keep WP source when sufficient.

Locations: inc/Engine/Query_Builder.php Woo order mappings; inc/Blocks.php basic product blocks; admin/assets/builder.js product settings; Pro-owned query/facets/blocks/bridge/assets via companion audit.

## Free and Pro responsibilities

Retain Free basic product price/cart and shared safety; Pro native facets, actions and advanced semantics. Do not regress Free catalogue visibility.

## Functional requirements

1. Document catalogue versus search visibility and apply approved policy in initial/AJAX/count paths.
2. Define parent/variation match semantics for combined price/attribute/stock filters; display the corresponding price/image/action honestly.
3. Use native currency/tax/sale/rating APIs and deterministic sorts; support zero prices, out-of-stock/backorder and scheduled sale transitions.
4. Simple products use safe native cart action; variable/grouped/external/subscription types use supported detail/select-options destinations unless explicitly certified.

## UI/UX and accessibility requirements

Relevant Woo controls only; loading/disabled stock actions, accurate error/success feedback and consistent localized price/range labels. No fabricated preview data on live cards. Match existing builder/frontend tokens; localized strings, semantic controls, visible focus, keyboard Escape/Tab/Enter/Space and responsive states are required where applicable.

## Security considerations

No order/customer/private download data; product access checks on all response/action paths. Cart writes retain Woo authorization/session/nonce policy.

## Performance considerations

No product/variation query per card; batch/cache products appropriately; bounded price/attribute/count queries and currency-separated caches.

## Backward compatibility

Preserve existing block names, markup/selectors, bridge choices, stored Woo settings, SKU toggle and existing Free action behavior; audit all six registration touchpoints if modifying blocks.

## Implementation phases and task IDs

- GM-M05-T01 Establish product oracle fixture and policy.
- GM-M05-T02 Align query/count/field semantics using native APIs.
- GM-M05-T03 Verify action/UI/asset behavior and publish supported product-type table.

## Acceptance criteria

1. Price/filter/count results agree for simple, variable, free, sale, hidden, password-protected and out-of-stock fixtures.
2. Multiple attributes match one real allowed variation where policy requires it; impossible combinations do not appear as available.
3. Currency/tax and scheduled sale/stock changes produce consistent results without cross-context cache reuse.
4. Cart/detail actions remain correct for each certified product type without mutating during preview.
5. Free-only and paired Woo grids retain prior configurations and pass baseline tests.

## Automated testing requirements

Real Woo query/result oracle and action-authorization contracts; existing SKU/recount/meta suites; block registry and conditional-asset tests. Follow the [testing strategy](../11-compatibility-testing-strategy.md); add meaningful regressions, not implementation-mirroring checks. Application changes require php -l / node --check as applicable and git diff --check in both repositories.

## Manual QA scenarios

Storefront plus block theme, guest/member prices where authorized, two grids, mobile drawer, AJAX failure/retry and variable action. Purchases only on disposable sandbox store. Record exact version pairs and not-run cases. Run on disposable fixtures; never change the owner's existing grids/settings as incidental QA.

## Documentation requirements

Supported product types/extensions, price/variation/visibility semantics, currency/tax caveats and compatibility ledger. Update this milestone with actual acceptance evidence only after implementation and verification.

## Definition of done

All acceptance criteria have recorded passing evidence; security/performance/accessibility/Free-only and paired scenarios are complete for affected paths; docs and compatibility notes reflect actual behavior; both diffs are reviewed and whitespace clean; outstanding exclusions/limits are explicit. No commit, push, tag, release or publication without a separate request. See [continuous gates](README.md). Do not mark this milestone implemented because this planning document exists.

## Current execution — 2026-11-29

The native Woo fixture reproduces and verifies first Free/paired catalogue/action regressions. Shared visibility, stock-option respect, basic Ajax capability, real price output and public-REST guest-price rules are implemented. Preview purchase clicks are intercepted. Exact commands/results and remaining variation/price/count/extension work are in the [central execution log](../15-implementation-log.md). No owner product/grid/settings or dependency state was changed. This is not a completed commerce parity milestone.

## Current implementation evidence — 2026-11-29

See [PRD 0008](../../prd/0008-woocommerce-catalogue-parity.md) and the [execution log](../15-implementation-log.md): coherent selected-child cards, queries, candidate counts, bounds and sorting pass native Woo 11.3.1 disposable fixtures. Parent matching remains the default. Unsupported native policies/contexts or regenerating lookup indexes disable strict matching. Display conversion, paid product extensions and representative variable catalogue scale remain uncertified.
