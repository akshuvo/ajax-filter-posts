# 0005 — Public grid contracts

- Status: Implemented; local real-DB/browser evidence passed, wider certification remains open.
- Owner: product owner; sequential roadmap implementation authorized in the 2026-11-29 session, without per-milestone approval.
- Scope: [GM-M01](../product-roadmap/milestones/GM-M01-public-contracts-and-safety.md); [ADR 0007](../adr/0007-public-runtime-boundary.md).

## Problem and outcomes

Published layout documents used ordinary post capabilities; public runtime state could name fields absent from a saved grid, replace fixed searches and supply unsigned archive context. Repeated placements reused IDs. Public raw-field access differed between card representations and viewer roles.

Free owns transport/state validation, context integrity, public query invariants, layout management permissions and instance identity. Pro declares its loaded query capabilities and applies equivalent visibility/field checks to its action and media surfaces. Existing configurations, premium keys, hooks, shortcode aliases and URL namespaces remain stored unchanged. Optional premium presentation may be omitted with Pro inactive; required constraints must fail closed.

## Acceptance criteria

1. Guest/editor direct core REST layout reads, lists, writes, revisions and autosaves cannot bypass `manage_options`; administrator management remains available.
2. Public inputs are bounded, flat where required, and bound to saved taxonomy/meta/sort/search controls. Fixed search cannot be replaced. Preserve scalar/array meta values and the string `0`.
3. Archive/related/exclude-current context is bound to the saved definition, cannot be forged or replayed across grids, and survives AJAX. Expired context requires refresh.
4. Query extensions cannot select private/password posts, unrelated post types or unbounded pages. Public raw fields never gain access from editor capabilities. Quick view/comparison follow the same visibility rule.
5. Repeated placements have distinct wrapper/control IDs, label/drawer targets, radio groups and scoped custom code. Saved IDs, occurrence URL namespaces and browser events are preserved.
6. Missing required query/source dependencies fail closed; optional presentation can disappear without deleting saved premium settings.

## Compatibility and exclusions

This security boundary deliberately rejects previously accepted unconfigured public state. Extensions publishing extra visitor controls must declare `gridmaster_public_runtime_rules`; trusted server query hooks retain their signatures. New Free with older Pro fails closed for required premium queries until Pro declares its capability. Coordinate paired updates. No licensing redesign, storage migration, new integration adapters or arbitrary membership authorization is claimed. Legacy inline shortcode/AJAX now signs immutable attributes, validates selected terms, retains HTML responses and fails closed for unsupported fixed meta queries. Cached unsigned pages need fresh HTML. Source/archive auto modes and third-party template overrides remain host-certification cases.

## Verification

`node scripts/verify-public-contracts.js` boots the existing WordPress core in random disposable databases, with external HTTP/mail disabled and no active third-party dependencies. It never boots the owner's wp-config or changes existing grids. Initial characterization reproduced six permission/password failures; the first fixes passed 9 checks in each mode. Expanded checks and remaining manual cases are recorded in the [execution log](../product-roadmap/15-implementation-log.md). Browser navigation/drawer suites remain required. Supported PHP/WordPress matrices and third-party restriction plugins remain unverified in this local fixture.
