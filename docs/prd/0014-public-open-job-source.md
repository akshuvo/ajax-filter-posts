# 0014 — Public open-job source

- Status: Bounded GM-M09 source/card implementation locally verified with API models and official WPJM 2.4.12 backend fixtures; full milestone remains open.
- Date: 2026-11-29
- Authority: standing product-owner instruction to continue sequential implementation without per-slice approval.

## Problem and goals

Generic `job_listing` queries cannot express an intentional open-jobs catalogue and do not enforce WP Job Manager's browse/view capability policies. Introduce one dormant source through the existing Builder, preserving generic queries except necessary privacy protection. Carry source identity through the same result/options/count pipeline without a result-provider framework.

## Scope and responsibilities

Free owns `wp-job-manager/open-jobs`, public capability protection, native public post/taxonomy/search/pagination and source query projection. Pro enhances this identity with existing generic advanced filters/cards and one native `job-detail` card block (company, location or formatted salary). Pro also owns fixed remote/on-site and location query controls in the shared Content tab. Visitor-facing remote/location facets and application actions remain later GM-M09 work. No new template, database index, option, installation or migration.

## Requirements

1. Recognize only loaded native public `job_listing` APIs; version readiness is 2.4.12–<3, pending actual package certification. Absent/unsupported dependencies retain saved definitions and are unavailable.
2. Explicit source selection constrains the query to `job_listing`. Missing source preserves generic availability defaults. Reserved `_gm_source` query markers are discarded and rebuilt from the top-level source on every full-config projection, never from visitor transport.
3. Explicit open jobs exclude status-expired/private/password jobs through existing core visibility and exclude `_filled = 1`, past or malformed nonempty `_job_expires` through bounded SQL predicates. Missing/empty dates mean no expiry. Native end-of-day filter and site timezone define the date boundary. Duplicate conflicting expiry values are excluded conservatively.
4. Initial, preview, REST, taxonomy options, Pro recounts and automatic field options/bounds share the source projection. SQL scopes include the date boundary, preventing a previous-day recount cache hit; no catalogue hydration/post-by-post availability loop.
5. All GridMaster public job paths (including generic, mixed-type, legacy and raw-card public checks) fail closed when native browse/view capabilities or custom browse/view/query policy hooks prevent proving a public catalogue. This slice does not support authorized-only job catalogues or row-level restriction adapters. Unknown policy is unavailable, never a successful unrestricted fallback. Unrelated post grids continue to render.
6. The Pro native card selects only company, location or salary. Salary uses `the_job_salary` in return mode, retaining native currency/interval choices. Missing values render nothing; invalid/oversized values and optional API errors show a localized inline status. Text is bounded to 2 KiB, sanitized/escaped and shortcode brackets remain literal. Public job checks apply to direct card rendering too. Long text wraps in narrow cards through the conditional base stylesheet.
7. Optional `query.job_remote` (`all`, `remote`, `onsite`) and `query.job_location` (one plain phrase, at most 200 Unicode characters / 800 bytes) require this explicit source and loaded `job-query` capability. Pro combines native remote and location/address/state rules with existing constraints using AND. Missing remote flags mean on-site by the native default; an unadapted custom missing-flag policy is unavailable. No raw protected metadata is published and visitors cannot choose these fixed keys. Source changes warn and retain rules; the retained panel stays visible on incompatible sources and offers explicit unsaved rule removal even without the provider, restoring focus to the source control. Unsupported saved enum values remain visibly unavailable; Pro absence fails closed rather than broadening results.
8. Use existing source chooser, source-change review, taxonomy/search controls, layout/loading/empty/error/retry states. Dependency absence is explained by existing descriptor messages. No special builder or fake vendor preview.

## Security and backward compatibility

Only public job identity is exposed; no application/contact/resume/attachment discovery, native submission/application APIs or privileged operations. SQL uses prepared constants and trusted WordPress table names; no visitor-supplied SQL, dates or user identity. Existing protected-meta checks remain. Privacy denial intentionally tightens prior generic job output when WPJM restricts access, including administrator preview, avoiding personalized shared-cache results. Generic unrestricted job grids retain their prior filled/date behavior; no automatic conversion. Older Free gracefully retains prior Pro behavior through method guards.

## Acceptance and tests

Use disposable real WordPress/MySQL with explicit WPJM API doubles, separately from actual vendor certification. Verify open/filled/past/today/future/malformed/empty/missing/private/password/status-expired jobs, native midnight policy/failure, non-UTC timezone, fixed remote/on-site/location conjunctions, escaped SQL literals, pagination/search/taxonomy/count/bounds parity, changed status/meta/date cache scopes, mixed/generic/legacy and raw-card denial, custom hooks, missing/unsupported dependency and preserved serialized definitions. Test Free, paired/reverse and Pro-only guard, existing native Woo, EDD/language suites, unsaved actual Builder chooser and mobile. Syntax/whitespace checks in both repos and exact execution evidence are required. No owner settings or fixtures are written.

## Source evidence and exclusions

Official [WPJM 2.4.12 distribution](https://downloads.wordpress.org/plugin/wp-job-manager.2.4.12.zip), inspected in process memory 2026-11-29: `get_job_listings` uses the `job_listing` CPT, `_filled` and `_remote_position`; expiration is a separate status while `WP_Job_Manager_Post_Types::get_job_expiration/has_job_expired` interpret `_job_expires` in `wp_timezone()` with `job_manager_jobs_expire_end_of_day`. Browse/view functions honor configured capabilities and public filters; native query filters require an explicit policy adapter before integration. [Official settings documentation](https://wpjobmanager.com/document/getting-started/setting-up-wp-job-manager/) describes configurable filled/expired visibility. GridMaster's explicit open-jobs preset is deliberately narrower than configurable `[jobs]`.

Application destinations, employer/company logo, visitor-facing remote/location facets, actual vendor runtime, paid restriction extensions, representative large catalogues and broad theme/browser certification remain out of scope for this slice. This work cannot certify full GM-M09.

## Registration and evidence

All six mandatory touchpoints are complete for `gridmaster-pro/job-detail`: PHP registration on `gridmaster_register_blocks`, editor registration/InspectorControls, Free and Pro allowed-block arrays, Builder More Blocks catalog, Builder outline metadata, and toolbar quick-add assessment. This secondary field uses More Blocks; primary quick-add is optional and not added. PHP/editor attribute `field` matches (`string`, `company`). No Free native-field entitlement was moved.

The execution log records current SQL/API-model, actual unsaved editor/inspector and CSS browser evidence and explicit native-vendor/version/scale limits. Native WPJM 2.4.12 registers `polylang_wpjm_query_language` / `wpml_wpjm_set_language` on query hooks; this slice conservatively declines those hooks too. Full multilingual WPJM support needs a tested policy bridge, not an assumption based on generic language tests. Full-page caches remain site-owned; expiry-sensitive pages require an appropriate cache lifetime/invalidation policy.

Access certification in this slice covers the inspected native WPJM policy. Empty WPJM capability settings do not prove compatibility with a separate membership/content-restriction stack. Those combinations require the GM-M12 access-aware query/card/cache work and explicit tests before a support claim; no membership vendor package was loaded here.

## Visitor filter continuation contract — 2026-11-30

Under the standing implementation instruction, add two Pro facets (`job-remote`, `job-location`) on the explicit open-jobs source. Reuse the existing `meta` transport, controls, active chips, placement URL namespaces, reset and cancellation lifecycle with reserved **virtual** keys `gm_wpjm_remote` / `gm_wpjm_location`. These keys are not database field names. Only saved native facets grant them; the adapter consumes them before generic metadata predicates. Raw `_remote_position`, `_job_location` and application fields remain inaccessible.

Remote is one selection (empty, `remote`, `onsite`); location is one plain phrase under the fixed-rule Unicode/byte budget. Fixed and visitor rules combine with AND, so visitors cannot widen an author's catalogue. Reject arrays with multiple values, unsupported values, conflicting raw-meta definitions, inactive dependencies/providers, incompatible sources and custom on-site semantics. No option discovery SQL or location enumeration, new frontend state group, database schema, facet counts for these controls, geocoding or application action. Preserve unavailable definitions until explicitly removed. No new card block is introduced in this continuation.

Acceptance: results/pagination/taxonomy counts reflect both controls; REST rejects forged/malformed state; initial namespaced URL hydration agrees with REST; two grids, history/chip/reset/loading/failure and debounce teardown use existing behavior. Test real native 2.4.12 separately from API models and browser DOM fixtures. This is a scoped GM-M09 continuation, not completion or wide vendor certification.

## Starter journey continuation — 2026-11-30

Add one Pro open-jobs blueprint to the existing modal: public title/company/location/native salary, job type, remote/location/search/reset/chips, responsive grid and detail link. Require the explicit available source and declared field/query/facet capabilities before applying. Source selection uses the existing Content review; never silently switch a source or remove prior fixed restrictions. The existing blueprint action replaces card/facets and merges query/layout defaults as documented. It does not save automatically, call application APIs or imply a vendor certification. A parallel EDD catalogue blueprint follows the same guard, using native price and detail/options link only. Verify missing dependency/Pro/source gates, unsaved actual editor application, original presets and all registration touchpoints.

## Closing-date field continuation — 2026-11-30

Extend the existing job-detail selector with closing-date, using pinned native get_job_expiration and site-local wp_date formatting inside a semantic time element. Missing native dates render nothing; unavailable/invalid API values and failures use the same bounded localized status. Keep all other fields/defaults, raw protected-meta refusal, source/public checks and six registration touchpoints. Add this optional native field to the job starter and verify native midnight/time-zone/date-format behavior and primed hydration. This does not implement application actions or change expiry query policy.

## Native backend evidence

`node scripts/verify-job-manager-native.js` downloads the official 2.4.12 archive into a uniquely created temporary directory **inside the test tree**, checks SHA-256 `f6f22e890b5e46e89c4fe18458a69dc26ff6954285594644507a61ecc44a0c2f`, validates archive paths/symlinks and download/extraction budgets, and removes that directory in `finally`. The existing runner creates/drops separate random databases. No owner plugin installation, activation, settings/grid/customer/mail changes occur; outbound vendor HTTP/mail are blocked.

The official package passed **236 Free / 284 paired / 283 reverse** plus Pro-only guard. Native expiry, salary currency/interval/default settings, address display option, fixed remote/location query, public counts, access hooks and redacted getter failures are exercised. Three already hydrated jobs render nine native field calls with **zero additional SQL queries**. The runner loads dependencies after `wp-settings.php` and explicitly invokes native `include_template_functions()` to reproduce its normally earlier `after_setup_theme` phase. The first run exposed that fixture phase omission; no application/vendor patch was needed. This evidence covers current backend interactions, not native activation order, real vendor browser screens, multilingual/membership/paid extensions, scale, minimum runtimes or all 2.x versions.

The existing starter library now includes source-gated Pro download/job blueprints. It merges query/layout defaults while preserving existing restrictions and deliberately replaces card/filter composition when the user chooses Use Blueprint. Native source identity must already be selected through Content; unavailable dependencies, unsupported source schemas and missing capabilities disable application. No automatic save/source migration occurs. The six-preset registry verifier and unsaved actual Builder tests cover these compositions. Existing preset definitions retain their behavior.

## Closing-date field evidence — 2026-11-30

The existing job-detail block now supports closing-date through native WPJM get_job_expiration, with localized site-date formatting and a semantic ISO time value. Missing dates omit the field; invalid API objects and getter failures have the existing redacted unavailable state. Company remains the default; unknown saved field enums remain visibly unavailable in the editor until explicitly changed. The starter includes the optional date field. All six block registration touchpoints remain complete; this is a secondary field and needs no primary toolbar addition. API-model checks pass at 340 Free / 455 paired / 454 reverse; pinned native 2.4.12 backend/browser-snapshot checks pass at 239 / 338 / 318 plus guard. Native midnight/end-of-day and Pacific/Kiritimati date-format checks pass, and four primed fields per native card add zero SQL queries. Actual unsaved Inspector selection and four-field starter composition pass. Six starter presets now validate 37 blocks and 21 facets. Broader application/host/vendor certification remains open.
