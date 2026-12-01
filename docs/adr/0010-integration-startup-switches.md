# 0010 — Integration startup switches

- Status: Proposed record of implementation authorized by the owner's explicit addon-switch request.
- Date: 2026-11-30
- Owner: Free; Pro consumes guarded APIs and keeps older-Free behavior.

## Decision and rationale

Use a small Free-owned allowlist and one versioned non-autoloaded site option. Do not build a package installer or a new provider framework. Managers control optional native commerce/jobs/courses and builder adapters. Keep descriptors and minimal safety policies available while disabled; suppress module includes/hooks, block registration/rendering, facet registration and asset enqueue. Existing source/query/REST/state schemas remain unchanged.

Freeze the nine existing integration defaults for option-absent upgrades. First activation without a previous GridMaster activation timestamp initializes an explicit all-off map. Future allowlisted integrations default off. Never write defaults during frontend requests, activate dependencies, scan saved grids or infer usage from content. An installation that historically used GridMaster but lost its activation marker before reactivation is indistinguishable from a first activation; restore/export its settings before such recovery.

Generic/legacy queries over a disabled native type also decline; silently dropping native public visibility would be unsafe. Unconditional public-content/language guards and shared field infrastructure stay in core. Shared files containing multiple unrelated blocks remain shared, but disabled native block definitions do not register or execute.

## Alternatives and consequences

Dependency-only autodetection cannot satisfy an explicit manager opt-in. Disabling all addons immediately on upgrade breaks existing grids. An eager persisted migration adds frontend writes and activation-order risks. Automatic usage scans are costly and ambiguous. Separate plugin packages or one bespoke setting per edition add maintenance and lifecycle surface without benefit here.

This adds one bounded option lookup, cached by WordPress within requests. Includes are selected once at startup; settings changes apply on subsequent requests and need editor/page-cache refresh. Existing third-party page caches cannot be purged generically. No cross-request cache promises or live dependency activation are introduced. Unknown stored addon keys survive a manager save on downgrade; unknown schema refuses save rather than overwriting future data.

## Evidence

[PRD 0017](../prd/0017-optional-integration-addons.md) owns requirements/tests. The central roadmap remains in Free. Future integrations must implement disabled/absent/re-enable contracts and all existing card registration touchpoints.

## Verified render/secondary-include details

Disabled unregistered blocks need both pre-render and final-render suppression, after core preset-style callbacks (priority 99). Pro's shared block file also had a secondary Woo bridge require; it now observes the switch and generic bookmarks retain native fallback with explicit unavailable external settings. Include-file and direct/normal-render regressions cover both paths. Full premium startup gating requires the paired build advertising `GridMasterProPlugin::ADDONS_API = 1`; older builds receive an honest manager warning.
