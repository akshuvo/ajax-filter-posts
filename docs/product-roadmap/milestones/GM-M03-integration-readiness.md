# GM-M03 — Integration manifests and source-aware builder

- Status: **Implemented — local verification passed; wider editor/version QA remains open**
- Estimate: 6–10 engineering days; excludes prerequisites and owner-review delay.
- Complexity / risk: Medium architectural risk; keep manifest small and prove reuse before adding interfaces.
- Authority: product owner authorized sequential implementation on 2026-11-29 without per-milestone approval.

## Objective and customer/business value

Make source capabilities discoverable using a small dormant integration registry. Reduces manual metadata guessing and prevents irrelevant controls as integrations grow.

## Evidence and current behavior

Existing Integrations_Manager, Filter_Registry, shared embed helpers and Woo conditional controls provide reusable seams; no general content manifest exists. Read the [audit](../01-current-product-audit.md), [architecture proposal](../05-integration-architecture.md) and [sources](../13-research-sources.md); re-trace actual code before editing.

## Scope and explicit exclusions

Scope: Minimal integration/dependency/capability manifest, additive saved source identity, required-provider states and context-aware source/filter/sort/action choices.

Out of scope: No universal query engine, API marketplace/autoinstall, new grid-type builder or bulk migration.

## Prerequisites and dependencies

GM-M01/02 shared contracts; exact current Woo/Free capability inventory. Sequential implementation is authorized.

## Proposed architecture and relevant code

Default wordpress/posts path wraps existing behavior. Content integration registry is separate from presentation-host loaders; server descriptors inform current Content/Filters/Card panels.

Locations: inc/Integrations/Integrations_Manager.php; inc/Facets/Filter_Registry.php; inc/Storage/Grid_Repository.php; inc/REST/Grids_Controller.php; admin/assets/builder.js; existing editor hook surfaces.

## Free and Pro responsibilities

Free registry/schema/UI infrastructure and existing capabilities; Pro enhances the same core source identities after capability detection; no duplicate edition-specific identity.

## Functional requirements

1. Register unique namespaced IDs, dependency features/version range and availability reason without loading inactive integrations.
2. Old definitions lacking source retain current behavior; unknown premium extension fields survive save/export/import.
3. Show only compatible fields/filters/sorts/actions; provide deliberate source-change review and unavailable-dependency guidance.
4. Describe existing Woo capability rather than rewrite it; prevent registry/API secrets in public output.

## UI/UX and accessibility requirements

Reuse Content Source card, searchable grouped choices and conditional accordions. Clarify Blueprints versus Card Templates versus Layout Presets. No extra tab per plugin. Match existing builder/frontend tokens; localized strings, semantic controls, visible focus, keyboard Escape/Tab/Enter/Space and responsive states are required where applicable.

## Security considerations

Privileged metadata discovery; only public capability descriptors to frontend. Never serialize callbacks, arbitrary field keys, tokens or licensing internals.

## Performance considerations

Load detected integrations only, cache small manifests per request and enqueue nothing for dormant adapters. Keep unknown providers inert.

## Backward compatibility

Additive source/version fields; old config and runtime contracts unchanged; missing required provider preserves data and fails closed.

## Implementation phases and task IDs

- GM-M03-T01 Approve descriptor contract and minimal ADR/PRD.
- GM-M03-T02 Implement registry/detection and wrap default/Woo descriptors.
- GM-M03-T03 Connect existing builder panels and dependency/error states; verify preservation.

## Acceptance criteria

1. Free core grids render unchanged without Pro or third-party plugins.
2. Inactive/incompatible source gives specific guidance and no broad fallback query.
3. Available controls match server capabilities; forged unavailable controls are rejected server-side.
4. Source-change confirmation lists incompatible fields and original config can be retained/copied.
5. Two independently registered integrations coexist without extra global queries/assets.

## Automated testing requirements

Manifest duplicate-ID/late-load/version contract tests, legacy config round-trip, Free/Pro missing-dependency suites and builder descriptor tests. Follow the [testing strategy](../11-compatibility-testing-strategy.md); add meaningful regressions, not implementation-mirroring checks. Application changes require php -l / node --check as applicable and git diff --check in both repositories.

## Manual QA scenarios

New and legacy grid, Pro deactivate/reactivate on disposable site, unsupported dependency, source copy/change, keyboard chooser and 375px sidebar. Record exact version pairs and not-run cases. Run on disposable fixtures; never change the owner's existing grids/settings as incidental QA.

## Documentation requirements

Integration registration contract, supported capability schema, dependency state meanings and current ownership notes. Update this milestone with actual acceptance evidence only after implementation and verification.

## Definition of done

All acceptance criteria have recorded passing evidence; security/performance/accessibility/Free-only and paired scenarios are complete for affected paths; docs and compatibility notes reflect actual behavior; both diffs are reviewed and whitespace clean; outstanding exclusions/limits are explicit. No commit, push, tag, release or publication without a separate request. See [continuous gates](README.md). Do not mark this milestone implemented because this planning document exists.

## Execution evidence — 2026-11-29

T01–T03 are locally implemented. The [PRD](../../prd/0006-content-source-manifests.md), [ADR](../../adr/0008-small-content-source-manifests.md) and [execution log](../15-implementation-log.md) own current behavior and limits. Registry/projection/dependency/source-policy and portability tests pass in Free, paired and reverse plugin order. The live unsaved Builder fixture verifies review, original draft download, keyboard focus, 375px and Woo source/filter selection with zero grid writes. General editor save/insert, exact third-party/support-version certification, real Free-only toggles and screen-reader QA remain open. No universal provider engine or new integration adapter was introduced.

## Optional integration startup continuation

The owner's 2026-11-30 instruction adds the independently actionable [GM-M03.1 Addons slice](GM-M03.1-optional-addons.md). Native/builder integrations must honor explicit manager switches as well as dependency/capability readiness. This is implemented locally and applies to all future integrations. Existing source/query/storage schemas remain unchanged; broad host certification stays open.
