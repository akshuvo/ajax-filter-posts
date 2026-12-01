# 0015 — Protect Tutor learning content before course expansion

- Status: GM-M10 learning-content privacy prerequisite locally implemented; subsequent course source/card/query/filter/starter slices are tracked in PRD 0016; broader certification remains open.
- Authority: Owner's standing sequential implementation instruction.
- Date: 2026-11-30

Current catalogue behavior and subsequent acceptance live in [PRD 0016](0016-tutor-public-course-source.md). This document retains the privacy prerequisite and its historical native API oracles.

## Problem and bounded outcome

Official Tutor LMS 4.1.3 registers lessons, quizzes and assignments as publicly queryable WordPress types with native read capabilities. That flag enables native routing; it does not authorize GridMaster to publish paid learning content. GridMaster's generic public source, counts, legacy shortcodes and card/HTTP helpers currently trust the public type flag. Protect these content types before introducing a native public course source.

## Contract

Add one Free public-type policy alongside the existing public-post policy. Require core viewability, reject native Tutor lesson/quiz/assignment read-capability identities (including filtered lesson type names), and decline known internal Tutor learning/enrollment/meeting types while Tutor is loaded. Avoid user capability/enrollment checks: this public grid boundary is the same for guests and administrators. Do not implement lesson previews or public-sample overrides without an independently tested contract.

Modern validation, final query args/aggregate compilation, early legacy rendering/request checks, the public-post helper and both Builder metadata producers must use the same policy. Mixed public/learning queries decline rather than silently dropping a required source. Existing saved definitions retain their configuration and display the existing unavailable state. Core posts/pages and ordinary public course overviews retain their behavior. No content, plugin setting, enrollment or native data is migrated.

Pro now delegates public quick view, comparison, wishlist summaries, quote eligibility and media resolution to the shared policy. Its private compatibility bridge protects native learning types even when an older Free public-post helper exists without the new public-type method; other older helper restrictions remain authoritative. Wishlist queries retain vendor filters and always exclude password-protected posts. No new Pro query framework or Gutenberg block was added. Shared hooks/selectors/response keys remain. Free query/legacy/Builder protection requires the updated Free producer; the older-helper unit fixture is not broad historical-version certification.

## Verification

Use an official SHA-256-pinned Tutor 4.1.3 package only in temporary owned fixture directories and fresh disposable databases. Bootstrap the unchanged package and call its registered native post-type callbacks after the harness's already completed init phase. Seed core fixture rows without claiming native lesson/course save lifecycle coverage. Block external HTTP/mail, do not activate/upgrade the owner plugin or install native schema/pages, and remove temporary packages/databases after success or failure.

Cover default and filtered lesson type identities, quiz/assignment native flags, guest/admin validation, direct query/aggregate/card boundaries, saved public REST rejection without canary title/excerpt/body, mixed types, early legacy controls/all aliases, manager metadata omission, and preserved public course overviews/stored selections. Run relevant existing Free/paired/reverse/Pro-only, native Woo/EDD/WPJM/language regressions and changed syntax/whitespace checks. Add tests for inactive Tutor and unrelated public custom types. Record native startup/fixture limitations and exact results in the central execution log.

## Exclusions and next step

This is a prerequisite safety slice, not a complete Tutor LMS integration. Native course catalogue visibility extensions, monetization/pricing, duration/difficulty/instructor fields, enrollment actions, lessons/previews, paid add-ons, normal activation/native saves, broad versions and native web certification remain open. The next course slice must trace native public teaser/access and pricing semantics rather than inferring them from WordPress status or price metadata.

## Primary source evidence

Accessed 2026-11-30: [official Tutor 4.1.3 package](https://downloads.wordpress.org/plugin/tutor.4.1.3.zip), SHA-256 `8d33875095d5e39f0d77ed7cf7e37029a862401ba95e35970325245b2dcc1238`. Native `classes/Config.php` confirms filtered lesson identity (default `lesson`), and `classes/Post_types.php` confirms public lesson/quiz/assignment registration plus read capabilities. [Official course configuration guidance](https://docs.themeum.com/tutor-lms/course-builder/course-creation/basic/) describes public course/content settings; those settings are not a GridMaster authorization shortcut. No vendor defect or complete support range is asserted.

## UX and executed evidence

The initial and REST Builder metadata omit protected types. Saved unavailable primary/additional selections remain in the draft and stored definition. A disabled selected option plus native warning explains the missing type instead of visually substituting Posts. Explicit removal affects unavailable additional types only and restores focus to the primary selector; choosing a new primary remains explicit. CSV and array definitions survive reading/tab changes. A plain `spokenMessage` avoids serializing interactive Notice children into WordPress announcements. Portable import review uses the same policy and reports `post_type_unavailable` without importing or querying content.

Pinned native fixtures reproduced 35 failing Free privacy assertions before the application fix. Final `GM_TEST_WOO=1 node scripts/verify-tutor-native.js` passes **285 Free / 359 paired / 358 reverse / 299 Woo-Free / 420 Woo-paired** for default lessons, and **286 / 360 / 359 / 300 / 421** for a filtered lesson identity, plus missing-Free guards. Includes results/SQL/cards/REST/options/import advisory/legacy, guest/admin, preserved definitions, public course overviews/unrelated types, Pro quick view/compare/wishlist/media/quote rejection and no quote storage. The filtered case also verifies an unrelated generic lesson type stays available. All writes are disposable fixture rows; native save/enrollment/monetization lifecycles are not certified.

`node scripts/verify-source-browser.js` passes actual unsaved Builder primary/additional/CSV retention, explicit removal and focus, native notices, inactive/unknown source/review/download/mobile and zero grid writes. Its first warning locator also matched WordPress's live announcement; it now scopes visible notices to the tab panel. A real WordPress Notice crash while serializing a button child was corrected by explicit plain spoken text. No WordPress/vendor file was changed. Native registration methods were obtained from their registered callbacks after the initial fixture incorrectly tried a private Tutor property; the application does not inspect private vendor state.

Pro standalone HTTP bridge checks pass 13 assertions each with no helper, an older helper and an older helper plus custom lesson identity. Existing meta/recount/quote/SKU/storage tests require native post-type object stubs in their offline environment and remain separate from native evidence. Exact refreshed cross-plugin suites, syntax/whitespace/link counts and complete manifest live in the central execution log. No complete Tutor/course integration is claimed.

## Next-slice native course API oracles — 2026-11-30

Continued GM-M10-T01 after privacy verification. Ten additional native backend assertions now pin the public template getters `get_tutor_course_level($id)` and `get_tutor_course_duration_context($id, $short_form)`, plus `Utils::get_course_duration($id, true)`. Missing values return false, unknown level keys return empty, and numeric duration has distinct hours/minutes/seconds fields. Public duration markup uses Tutor classes/CSS spacing and suppresses seconds when hours/minutes exist; simply stripping tags would concatenate units. Primed getters perform zero additional SQL and do not repair stored metadata. These are native API oracles, not shipped course-card fields or a source preset.

A bounded native `CourseModel::get_courses_by_args` probe verifies its instructor/dashboard author scope. Its default page size is unbounded in the pinned source, so the fixture always supplies `posts_per_page: 1`; do not call that helper as GridMaster's public catalogue query. WordPress normalizes its author query value to a numeric string; the oracle compares numeric identity rather than changing application behavior. Native `get_courses` is also an unbounded administrative listing helper and was not executed. The source's `get_course_count_by_instructor` uses `_tutor_instructor_course_id` user metadata; a native instructor facet must not assume the single post author is the complete instructor relationship.

The public course/archive entry points use separate `tutor_course_archive_post_types`, `tutor_get_course_list_filter_args`, `tutor_course_filter_args` and `tutor_limit_course_archive_list_filter` seams. Before registering the native source, determine which installed callbacks impose catalogue visibility and establish a tested bridge or decline unsupported policies. Do not invoke the native AJAX handler/`query_posts` or copy global request mutation into a GridMaster provider. `_tutor_is_public_course` controls native public-learning/entry behavior; it is not established as the sole public teaser visibility rule. The fixture verifies existing generic published overview behavior with this flag off, not complete native access authorization. Pricing remains payment-engine dependent and its EDD branch inherits native default-option repair risk; it needs the read-only pricing contract separately.

Latest `GM_TEST_WOO=1 node scripts/verify-tutor-native.js` totals, superseding the preceding privacy-only totals: **295 / 369 / 368 / 309 / 430** for default lessons and **296 / 370 / 369 / 310 / 431** for filtered lessons, plus missing-Free guards. No owner data/configuration, native vendor files or application behavior was modified by this final oracle continuation. Native public course source/fields/pricing/enrollment and broad certification remain open.
