# GM-M03.1 — Optional integration addons

- Status: Implemented; local backend/browser checks passed, broader host/version certification open.
- Authority: Explicit owner request, 2026-11-30.
- Objective/value: Keep GridMaster focused and lightweight by letting managers enable only integrations used by their site; make this a requirement for future adapters.
- Prerequisites: GM-M03 source descriptors and existing modular Pro assets/page-builder loaders.
- Dependencies: Free owns switches; paired Pro understands the optional Free API. A vendor dependency is still required for a source to become available.
- Effort/complexity/risk: 2–4 developer days; medium compatibility risk around upgrades, saved cards, asset scanning and generic fallbacks.

## Scope and architecture

[PRD 0017](../../prd/0017-optional-integration-addons.md) is authoritative for behavior; [ADR 0010](../../adr/0010-integration-startup-switches.md) records the design. One small allowlist + schema-1 non-autoloaded option, one native admin-post page. No installer or universal source framework. Free declares the switches, manager UI, disabled source metadata and mandatory public boundaries. Pro conditionally includes its optional provider files and gates native block/action registration and assets. Existing shared files stay shared; dormant definitions do not register/execute.

Relevant code: Free `inc/Integrations/Addons.php`, `admin/Addons_Page.php`, `admin/Admin.php`, `ajax-filter-posts.php`, `inc/Sources/Source_Registry.php`, `inc/Engine/Runtime_Policy.php`, `inc/Engine/Query_Builder.php`, both editor assets and Builder metadata; Pro startup, query, blocks and modular asset loader. Follow both AGENTS and normal six-touchpoint card checklist. No new card schema.

## Functional and UX acceptance

- Nine allowlisted integrations appear in GridMaster → Addons. Managers can draft choices by mouse/keyboard and save once; checkbox labels/descriptions, responsive cards and scoped styles work in LTR/RTL. Missing dependencies remain honest unavailable states, distinct from a disabled switch.
- Existing sites keep the frozen previous defaults; new installs start optional addons off. Future integrations default off, including on legacy sites. Unknown future option keys survive downgrade saves; unknown schema refuses save.
- Disabled native blocks/facets/query/bridge modules do not register/load; disabled page-builder loader files stay out. Public saved source descriptors remain visible with no capabilities and an Addons link in the Builder.
- Generic/legacy/direct SQL/card/REST paths cannot bypass a disabled native source, and unregistered blocks cannot leak saved fallback HTML. Existing definitions, rules and unknown block attributes stay stored. Re-enable without converting configurations.
- Shared public privacy/language and custom-field foundations stay active. Existing posts/pages/shortcodes/core embeds/generic Pro functionality continue.

## Security, performance and compatibility

Capability, POST method, scalar nonce and nonce validity are separate checks; unslash and strictly validate the full bounded submitted map before writing. Use WordPress option APIs, non-autoload storage, context escaping, localized/redacted errors and confirmed readback on storage failure. No remote calls, grid scans, dependency activation or settings writes on frontend reads. Settings fully apply to subsequent requests; reload editors and purge external HTML caches. Classes cannot be unloaded mid-request; do not claim live toggles or generic cache invalidation.

## Implementation tasks

- GM-M03.1-T01: Add the core allowlist, frozen compatibility defaults, activation-only initialization and future-default-off rule.
- GM-M03.1-T02: Add manager-only native form/menu/scoped CSS and malformed/permission/nonce/storage error handling.
- GM-M03.1-T03: Gate native Pro includes/hooks/blocks/facets/actions/assets and existing builder loaders; keep minimal safety classes unconditional.
- GM-M03.1-T04: Align server/client/editor whitelists/catalog/quick-add, source messages and retained missing blocks; verify all six registration points.
- GM-M03.1-T05: Add disposable WP/Free/paired/reverse/dependency guard tests, legacy/direct query/card/SQL/REST/data retention and browser form/editor fixtures.
- GM-M03.1-T06: Update both AGENTS, contracts/docs/roadmap/evidence and inspect both Git diffs; no commits or owner setting changes.

## Automated and manual QA / definition of done

`GM_TEST_WOO=1 node scripts/verify-addons.js`, `node scripts/verify-addons-browser.js`, source helper/starter registration checks, existing public/native suites and Chromium common matrix; PHP/JS syntax and both diff whitespace checks. Inspect all-off/each-one-enabled/unknown schema, Free/paired/reverse/Pro-only, missing dependencies, role/nonce/GET/malformed/storage failures, native saved markup/rules, duplicate grids and base core functionality. Test defaults/re-enable in fresh processes; distinguish API-model builder detection from actual vendor certification.

Actual Addons form/browser verification intercepts its POST; real writes run only in fresh runner-owned databases. Do not change owner addon choices, grids, theme or dependency activation as a test. Broader vendor editor/activation/version/theme/browser/screen-reader and full-page-cache behavior remain manual certification tasks. The [execution log](../15-implementation-log.md) records exact executed results and changed files. All local acceptance, updated contracts and explicit limits satisfy this slice's definition of done; a support promise requires the broader matrix.

## Out of scope / next work

Tutor monetary formatting and pricing/monetization contracts, instructor/ratings/enrollment, optional language-policy rewrites, a plugin installer, licensing changes, downloaded modules, search indexes and automatic page-cache invalidation. Resume GM-M10 public read-only pricing contracts after this prerequisite; every new feature remains inside its enabled integration.
