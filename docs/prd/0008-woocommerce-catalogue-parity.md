# 0008 — WooCommerce catalogue and action parity

- Status: Native CPT implementation locally verified under standing sequential authorization, 2026-11-29. Broader host/version/extension and display-conversion certification remain open.
- Scope: [GM-M05](../product-roadmap/milestones/GM-M05-woocommerce-catalogue-parity.md).

## Customer outcome and current contract

Store owners should get the same public products, honest prices and safe actions across initial HTML, filtering and counts. Free owns shared public catalogue rules and basic price/cart. Pro owns advanced filters, variations, product fields and actions. No current Free feature moves behind Pro.

`inc/Commerce/Woo_Catalog.php` uses Woo's visibility term API, independent of Pro. Default/legacy mode is catalogue (visible + catalogue-only); explicit `query.product_visibility: search` selects visible + search-only. Visitor text search narrows the selected universe rather than silently switching it. Woo's hide-out-of-stock option applies. Constraints wrap existing taxonomy logic with AND; public/password/type safeguards remain. Pro retains its old fallback only with an older Free lacking the helper. V2 SQL scopes and legacy shortcode queries share the constraint; neither registry nor helper loads inactive Woo.

Basic Free cart Ajax is only for native simple products that are purchasable, in stock and support Ajax. Variable, grouped and external products retain native URLs/text. No click/purchase is executed by tests. Cart dependencies are declared on initial block presence so future Ajax results can work. Price fields use real native Woo HTML, including zero prices; fabricated prices/discounts are removed. Private/password context is refused. Public REST never counts as an administrator preview for guest-price hiding. Preview documents intercept purchase links/submissions while grid filtering remains available.

## Executed native oracle

`GM_TEST_WOO=1 node scripts/verify-public-contracts.js` loads the already present Woo checkout only in new disposable databases; no site activation, dependency installation or owner product/settings mutation. The executed version is **WooCommerce 11.3.1** on WordPress 7.1.5 / PHP CLI 8.4.11 / MySQL 8.4.0.

Current fixtures use Woo CRUD for visible/catalogue/search/hidden/private/password/out-of-stock/zero-price simple products, real global attributes/variations, grouped/external actions and zero/scheduled/child sales. Native product-query/API results are the visibility oracle; Free and paired query/render assertions pass. Additional cases cover global stock hiding, public REST guest prices and absence of invented discount markup. The runner waits for normal WordPress/plugin shutdown before dropping its own database. Existing M01–04 suites remain mandatory.

This is one version pair and a small product fixture. It does not certify currency extensions, subscriptions, arbitrary tax/customer contexts, purchase/session mutations, every native block, or large variable catalogues. A native 10% display-tax fixture passes and is not blanket tax-extension certification.

## Implemented native matching and price policy

`query.product_matching` defaults to `parent`, preserving legacy parent association and actual child-price metadata behavior. An explicit `variation` choice requires the native Pro provider and Free card-context API. It supports a product-only default context, at most eight global attribute selections and one publishable, priced, in-stock/backorder child satisfying all selected attributes, price and sale status. Multiple selected terms in one runtime attribute are alternatives. Any attributes accept the actual selected value. Unsupported contexts/static conjunctions refuse execution; conflicting saved/runtime selections produce no matching child; PHP visibility/purchasability/raw-price callbacks disable the capability unless a compatible developer adapter explicitly takes responsibility.

The same predicate constrains results, candidate taxonomy counts, child price bounds and price sorting. Initial and REST rendering use a server-only page-batched context. Existing price/image/cart blocks show the selected child and preselect native parent selection links. No variable cart mutation is introduced. Private/password image parents and native child eligibility are rechecked. Eight uncached selected children hydrate with four SQL queries in the executed fixture.

Native lookup min/max/rating/popularity sorts have stable native ID tie-breaks. Sale queries use SQL EXISTS rather than a catalogue ID array, including published child sales. A bounded zero-sale correction covers a reproduced Woo 11.3.1 getter/lookup disagreement, without changing Woo. Sale recount transients are bypassed across time windows. Stock filtering retains native backorder availability; stored-price ranges retain four-place precision and zero-only ranges. Required zero filters need published price controls. Zero-only facets show disabled real-zero controls; failures show an honest unavailable state.

**Price basis:** filters/sorts use stored amounts before display tax/currency conversion; the facet explicitly states that basis in store currency. Cards use native Woo price formatting and tax/currency display APIs. Arbitrary multicurrency/personalized tax-price filtering requires a separately certified adapter and is not implied by a currency label. This preserves existing filtering semantics while making the distinction visible.

Simple/cart availability, native grouped/external/variable routing, nonproduct omission and basic Free fallbacks pass. Unknown product extension types use details. Rating/meta/stock/countdown callbacks refuse protected contexts and do not invent missing review counts, brand/SKU, stock numbers or sale ends, including public REST for managers. Variable countdowns use one conditional page aggregate instead of child hydration per card. Editor wireframes remain illustrative; PHP public values remain real.

## Certification still open

Exact other Woo/core/PHP/MySQL pairs, representative 100k-variable catalogues, paid subscriptions/bundles, exchange-rate adapters, personalized prices/taxes, checkout/session mutation and the full theme/editor matrix remain unverified. SKU search's pre-existing bounded ID truncation is unchanged and remains documented debt. The native CPT path is implemented; these limits are not support promises. The owning Pro ADR 0003 records the SQL/card design and extension decline contract.

## Acceptance and safety gates

- Public product visibility matches native catalogue/search policy across initial, AJAX and counts.
- Price/attribute/stock matches correspond to one real allowed variation when that mode is selected; impossible combinations do not become available.
- Dynamic price/count caches partition locale/currency/viewer/access context and invalidate after stock, sale and variation changes.
- Native price output has no fake data and preserves Woo formatting/filters. Customer/order/private download data never enters public fields or payloads.
- Real store purchases, dependency toggles and paid extension installs are outside incidental QA. Existing owner grids/settings remain untouched.
- Working implementation and local fixtures are recorded separately from broader certification. Do not mark the full milestone complete from the initial visibility/action fixes.

## Primary references checked 2026-11-29

[Woo product query documentation](https://developer.woocommerce.com/docs/features/products/wc-get-products/) confirms native product query/visibility APIs; [visibility term reference](https://woocommerce.github.io/code-reference/files/woocommerce-includes-wc-term-functions.html) defines the visibility taxonomy helper; [variable product reference](https://woocommerce.github.io/code-reference/files/woocommerce-includes-class-wc-product-variable.html) and [cart validation reference](https://woocommerce.github.io/code-reference/files/woocommerce-includes-class-wc-cart.html) distinguish selection requirements from simple product cart operations. These references inform the next oracle; they are not a claim that arbitrary extensions share native storage or behavior.
