# Milestone execution and continuous gates

GM-M01/02/03 are **Implemented with local verification; wider QA remains open**. GM-M04 is locally implemented; GM-M05 native CPT commerce and GM-M06 shared lifecycle/native previews are locally implemented; wider certification remains open. GM-M15 diagnostics/current contract example/portable review are locally implemented; other adapter briefs remain **Proposed**. The product owner authorized sequential work without per-milestone approval on 2026-11-29. See the [execution log](../15-implementation-log.md). They are actionable scopes for future authorized sessions, not permission to implement during discovery. The [single roadmap](../12-development-roadmap.md) owns order, status and dependency decisions; individual briefs own acceptance detail. Historical repository M1/M4/M5 identifiers remain separate.

## Start and scope

Read both repositories' AGENTS and current architecture/integration/compatibility/development/testing docs. Verify separate Git roots/branches/dirty state. Preserve existing changes. Reproduce the stated problem and pin exact dependency/core/PHP versions on disposable fixtures before editing. Source observations and vendor documentation are not a runtime certification.

Promote substantial selected work into an owner-approved PRD; use an ADR for significant architecture/storage/public-contract choices. A small adapter or correction does not require an invented framework. Keep proprietary Pro implementation in Pro and shared contracts in Free. If new evidence changes scope, update the brief and dependencies before coding.

## Cross-cutting definition of done

- Trace Builder → schema/save validation → query/renderer → public/admin transport → frontend state/URL/DOM → CSS/assets → Pro hooks. Initial, preview, AJAX/REST and counts use the same intended constraints/access context.
- Preserve shortcode aliases, saved IDs/keys, extension values, hook signatures/priorities, selectors/events, theme template lookup and legacy request contracts. Default new fields additively and retain unknown premium data.
- Validate/unslash all input; capabilities and nonces are separate for privileged operations. Public rendering receives only permitted state; protect every card/field/media/count/action/attribute/cache representation. Fail closed for missing required access/query providers.
- Bound queries, metadata/term discovery, upstream requests and payloads. No N+1 hydration or unbounded count-ID collection. Scope caches by all relevant context or bypass; use safe invalidation and no large autoloaded options.
- Match current builder/frontend styles and cover focus/hover/selected/disabled/loading/empty/error/success. Use semantic controls, keyboard operation, focus trap/restore where applicable, localized ARIA, responsive/RTL/reduced-motion behavior.
- Run Free-only, compatible Free+Pro, Pro without Free and dependency-inactive fixtures where affected; guest/authorized/unauthorized users; repeated/different grids; malformed/slow/stale/failing requests; old saved data and URL history.
- Use meaningful regression tests with real dependency/database coverage for compatibility claims. Existing mock/CLI tests are a fast layer. Run PHP/JS syntax on changed application files and diff checks in both repos; review both diffs for unintended edits and exposure/races.
- Publish exact acceptance evidence, versions, commands and not-run cases; update owning docs/current contracts and the compatibility ledger. No “Verified” status for a source-only or mock-only integration claim.

No commit, push, tag, release, plugin/theme installation or destructive operation follows automatically from a milestone. Future implementation must honor the task's explicit authorization and environment policy. Release actions need their own request and guarded runbook.

## Mandatory card block registration evidence

When any card block is introduced or changed, the acceptance report must address all AGENTS touchpoints: PHP server registration/attributes/context/render callback; editor JS registration/Inspector; Free allowedBlocks and applicable Pro whitelist/filter; builder inserter catalog; outline/breadcrumb metadata; and primary-component quick-add toolbar decision. The sixth is optional in implementation for nonprimary components, but its applicability must be assessed. Reuse the existing starter registry verifier to catch omissions; also insert/render/save the block in a real editor fixture.

## Status transitions and review

Proposed → Approved (owner/date) → Implemented (code evidence) → Verified (all scoped acceptance). Deferred/Withdrawn are explicit decisions. A feasibility spike can complete with a no-go without implementing its conditional adapter; keep those statuses distinct. Unsupported third-party modes/version pairs remain unavailable with documented reasons, not silently treated as generic success.

GM-M07 has a locally implemented language-persistence slice; its full vendor/mapping/translation acceptance remains open. [Requirements/evidence](../../prd/0012-public-catalogue-language-context.md).

GM-M07 query mappings/authored labels/locale messages and GM-M08 EDD source/native price card now have local implementation evidence; full vendor milestones remain open. [EDD slice requirements](../../prd/0013-edd-source-and-price-card.md).

GM-M09 now has a locally verified public source/native detail-card/fixed-query slice. Native capability/custom query policies conservatively fail closed; actual vendor and multilingual bridge certification, visitor-facing remote/location facets and application actions remain open. [Scope/evidence](../../prd/0014-public-open-job-source.md).

GM-M10 protected-learning privacy prerequisite is locally implemented with official native Tutor 4.1.3 fixtures and actual unsaved Builder retention/error journeys. Native public course source/fields/monetization remain open. [PRD 0015](../../prd/0015-tutor-learning-content-boundary.md) owns the scope and evidence.

GM-M10 now also has a locally verified public overview source and Pro public difficulty/duration card. [PRD 0016](../../prd/0016-tutor-public-course-source.md) owns public query policy and native-source evidence; the Pro owning PRD covers the card. Native filters, price/instructor/rating/enrollment contracts and broader certification remain open. The next bounded task is native difficulty query/filter semantics, including native all-level behavior and aggregate parity.

GM-M10 fixed native difficulty is now locally verified too; the next independent slice is a source-scoped visitor difficulty filter. Exact-level/any-level semantics, fixed-plus-visitor AND behavior and aggregate/provider safety remain required. No pricing/enrollment/instructor capability is implied.

GM-M10 visitor difficulty and native source-gated starter are now locally verified. Native pricing/monetization read-only oracles are next; source/fields/filter evidence does not establish enrollment/instructor/rating/paid-addon semantics. Shared Reset/Clear All ordering/double-binding was reproduced and fixed during native browser verification, with focused regression coverage.

## GM-M03.1 execution prerequisite

The owner explicitly requires optional integration switches for current and future bundled adapters. [GM-M03.1](GM-M03.1-optional-addons.md) is locally implemented. Each new integration must remain dormant when disabled, retain saved definitions, default off and preserve unconditional privacy/context guards. Addon/dependency/edition gates precede block registration, query/facet providers and assets. See [PRD 0017](../../prd/0017-optional-integration-addons.md) and both AGENTS; this is part of every remaining milestone's acceptance.

GM-M10 now also has a bounded, addon-gated native Tutor-engine price card. The bounded linked Woo simple-product adapter is locally verified too; linked EDD pricing, public instructor/rating contracts and broader certification remain open. [Pro price policy](../../../../gridmaster-pro/docs/prd/0006-public-tutor-course-price.md) and the single execution log contain current evidence; historical continuation paragraphs above describe earlier checkpoints.

GM-M10 now also has a locally verified linked EDD Course Price slice behind both prerequisite switches. Native/Woo/EDD public prices are bounded; full milestone certification, instructor/rating/enrollment and personalized pricing remain open. Continue with public instructor-identity/API/access/batching evidence, then a scoped adapter. The [central checkpoint](../15-implementation-log.md) and [Pro monetary contract](../../../../gridmaster-pro/docs/prd/0006-public-tutor-course-price.md) supersede historical next-task statements above.

GM-M10-I01/I02/I03 now provide locally verified public instructor preparation, the existing Course Detail instructor field, and optional native public profile links. Tutor Addons gating remains mandatory. Native source/price/difficulty plus instructor backend/editor/recorded-browser checks are combined in the [execution log](../15-implementation-log.md); paid multi-instructor lifecycle and broad certification remain open. Next: public instructor query/filter/count contracts, then remaining rating/action gates. Earlier next-task paragraphs are historical checkpoints.

GM-M10-I04/I05/I06 now add locally verified shared instructor query semantics, fixed instructor-ID restriction, visitor instructor options/contextual counts and scoped keyboard Retry. Existing Tutor Addons gates, old definitions and prior course tests remain authoritative. The [execution log](../15-implementation-log.md) records combined native/editor/browser/current/older-Free guard evidence. Next: public course-rating aggregate contract; paid lifecycle, name-search UX and broad scale/runtime certification remain open. Earlier next-task statements are historical.
