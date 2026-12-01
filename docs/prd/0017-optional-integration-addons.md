# 0017 — Optional integration addons

- Status: Implemented; local backend/browser verification passed; broader host/version certification open.
- Authority: Owner request, 2026-11-30: enable/disable integrations on an Addons page and load their blocks/functions only when enabled. Applies to future integrations.
- Related: [small source manifests](../adr/0008-small-content-source-manifests.md), [startup switches](../adr/0010-integration-startup-switches.md).

## Requirements and boundaries

1. Free owns **GridMaster → Addons** and the versioned, non-autoloaded `gridmaster_addons` option. Managers explicitly save a full set of switches through native admin-post with independent capability and nonce checks. Invalid/nested/unknown input must not write. Storage failures are honest errors. No plugin activation, dependency installation, remote calls or grid rewrites.
2. Switches cover WooCommerce, EDD, WP Job Manager, Tutor LMS, Elementor, Beaver, Bricks, WPBakery and Classic Widget. Dependencies/version/public-policy gates still apply independently. Enabling a switch does not promise vendor compatibility or unlock Pro without Pro.
3. Existing installations with no switch option retain exactly the nine pre-switch integrations. New installations initialize all optional addons off on first activation. Future integrations must default off even on legacy installations; add their metadata and startup gates without expanding the frozen legacy-default list. Reads never persist settings.
4. Disabled native sources remain discoverable with `addon_disabled`, no capabilities, a clear Builder message and a link to Addons. Native blocks are absent from PHP/editor registries, both inserters and allowed-block lists. Saved unknown blocks and configuration remain portable; no automatic conversions or deletion.
5. Disabled Pro query/facet/bridge files are not required. No disabled native facet or expensive query hook registers. Woo-only JS features cannot enqueue from old serialized block tokens. Shared editor/base files serve multiple features and remain shared; disabling does not split vendor-free definitions out of the shared file.
6. Generic/legacy source paths cannot bypass switches: known native content types become unavailable while their addon is disabled, including custom Tutor course identities. WordPress posts/pages/unrelated CPTs continue. Server pre-render omits disabled blocks and their stored fallback HTML. Direct native render callbacks also omit output.
7. Shared content/privacy and multilingual guards remain core and cannot be disabled through an addon. Lightweight Tutor/Job public-policy classes remain loaded for validation and protected-content enforcement; their optional query/facet/block hooks do not. Published custom fields remain a shared core capability. No mandatory safety layer becomes a performance switch.
8. Page-builder switches narrow the existing `gridmaster_enabled_integrations` filter. A filter cannot override a manager's disabled switch. Shortcodes and the core embed remain available.
9. Settings take full effect on the next request; already-open editors need reload. Purge full-page/CDN caches after changing addons. PHP cannot unload classes already included in the current request or invalidate arbitrary third-party HTML caches.

## Acceptance and verification plan

Use fresh disposable WordPress databases for legacy defaults, all off, one enabled, unknown settings/schema, role/nonce/malformed POST, save/readback/non-autoload and activation defaults. Compare included files, hook/facet/block registries and native/generic/legacy/REST/SQL/card behavior in Free/paired/reverse. Confirm no source probe runs for a disabled addon, even after cached readiness. Preserve saved premium definitions and unknown future option keys. Test re-enable in a fresh process and in-request safety gates separately; do not pretend an in-request toggle unloads a class.

Use actual unsaved browser/editor fixtures for responsive/RTL Addons markup, keyboard checkbox/form behavior, blocked owner writes, disabled server/client metadata, retained missing-block markup, source notice/link and filtered inserters. Re-run existing six-registration/starter and native source suites with the legacy-default policy. No application feature or owner setting is intentionally changed during verification.

## Future integration checklist

Each native integration needs: Addons metadata with default-off behavior; conditional startup includes/hooks; gated source capabilities; PHP/client block gating; both card whitelists, Builder catalog/outline and optional quick-add checks; conditional assets; safe saved-data/unavailable behavior; disabled/absent/re-enable Free/Pro regression cases. Privacy/access constraints stay unconditional. Apply the normal six-touchpoint block checklist as well. Dependency readiness alone is insufficient authorization to load an optional integration.

## Deferred work

Tutor pricing/monetization oracles and a price card follow this prerequisite. No pricing, instructor, ratings or enrollment feature is included here. Native language implementations and shared typed-field facilities are not converted into optional modules; disabling their safety/context behavior needs a separate non-widening design.

### Premium-build feature handshake

Current Pro advertises `GridMasterProPlugin::ADDONS_API = 1`. The Addons page warns when an active older Pro build lacks this marker: new Free can enforce its own public source/content gates, but cannot promise to prevent older Pro files, editor definitions or handlers from loading. Full premium dormancy requires the updated pair. The regression suite simulates the missing marker for the manager warning; an actual older premium archive/lifecycle was not certified. New Pro with older Free retains its previous behavior through class guards.

## Executed acceptance — 2026-11-30

`GM_TEST_WOO=1 node scripts/verify-addons.js` runs 11 selections across five applicable database modes plus Pro-only guards. Final counts are recorded in the execution log. It covers all-off, nine individual addons and unknown schema; includes/hook/facet/block/action boundaries; secondary bridge includes; unregistered fallback HTML; native settings on generic queries; actual neutral REST defaults; saved source/rule/block retention; upgrade/first-activation/non-autoload; separate role/POST/nonce/input/storage failure paths; future key preservation and older-Pro marker warnings. Warnings/notices fail this suite rather than counting as successful assertions.

Generic Pro bookmarks keep their existing native fallback when the Woo bridge is disabled; external provider options/custom-shortcode editing are disabled and retained with explicit helper text. Free image-hover and sale/discount options also remain disabled/retained, and disabled Woo previews cannot fabricate sale badges. Existing generic static badges remain available.

`node scripts/verify-addons-browser.js` passes actual Addons navigation/styles/form/keyboard behavior and eight width/direction cases, with the owner admin-post intercepted (204) and grid writes blocked. The unsaved editor fixture verifies disabled client registrations, missing-block name/attribute preservation, source/Addons link, retained external wishlist/sale options and gallery control. This does not certify real older Pro/vendor editors or user-triggered setting writes on the owner site.

`verify-starter-blueprints.js` now checks all gated native and generic bookmark blocks at all six registration touchpoints; seven presets/44 nested blocks/26 facets pass. The common Chromium matrix and existing public/native Tutor/EDD/WPJM/Woo contracts pass. A WordPress 7.1.5 preset-style callback returns null at priority 10, so disabled fallback suppression runs at priority 99 on both pre-render and final-render hooks; real `do_blocks` and direct `WP_Block` regressions cover this. No WordPress core change was made.

Shared editor definitions and safety utilities remain shared files. These switches remove optional provider includes/hooks, block registrations/execution and frontend feature enqueue; they do not promise zero shared-editor bytes or unload already-loaded classes. All new integrations must honor these switches, with separate conditional feature files where appropriate. Exact file manifest, commands and open limitations: [execution log](../product-roadmap/15-implementation-log.md).
