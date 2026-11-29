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
