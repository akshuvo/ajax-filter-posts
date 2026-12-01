# GM-M10 — Tutor LMS public course catalogue

- Status: **Public learning boundary, course source, difficulty/duration card, fixed/visitor difficulty and starter locally verified; native/Woo/EDD pricing locally verified; public instructor names/profile links locally verified; instructor fixed/visitor rules and contextual choices/counts locally verified; ratings/enrollment and wider certification open**.
- Estimate: 6–10 days; excludes prerequisites and owner-review delay.
- Complexity / risk: High access/monetization compatibility risk.
- Authority: product owner’s standing sequential implementation instruction; no repeated milestone approval required.

## Objective and business/customer value

Validates a shared education field/action vocabulary without exposing learning state. Deliver the bounded scope below through the existing builder and frontend.

## Research evidence

LMS-02; developer filters/REST documented; field availability/monetization must be pinned. See [candidate profiles](../03-plugin-integration-research.md), [source ledger](../13-research-sources.md) and [current audit](../01-current-product-audit.md). Re-trace current code and exact vendor version before editing.

## Scope and out of scope

Scope: Public course source, category/instructor and API-confirmed difficulty/duration/free-paid/price/rating fields; safe course/enroll destination.

Explicit exclusions: Progress/completion dashboard, enrollment mutation, lessons/quizzes, instructor marketplace or unsupported ratings.

## Prerequisites and dependencies

GM-M01/02/03/04; supported Tutor versions, monetization choice and public/paid/restricted course fixtures.

## Proposed architecture and relevant existing code

WP-backed adapter with public typed fields and guarded native course/monetization helpers. User-dependent capabilities explicitly unavailable in phase one.

Locations: Shared source/field/action registry, Query_Builder filter and builder groups; vendor APIs selected in T01.

## Free and Pro responsibilities

Free generic course CPT behavior; Pro native course fields/filter semantics and presets.

## Functional requirements

1. Pin public APIs and instructor identity; do not assume post author or Woo is the only payment engine.
2. Expose only supported public fields and use native access/price semantics.
3. Catalogue filters/counts and detail actions must not reveal lesson text or private enrollment data.

## UI/UX requirements

Course group in existing field/filter picker; explain public catalogue scope and unavailable progress fields. Match current builder/frontend styling. All relevant default/loading/empty/error/disabled states, visible focus, keyboard operation, focus restoration and localized ARIA messages are acceptance obligations.

## Security considerations

Public course teaser policy is not lesson access. No client-supplied student identity or enrollment writes. Validate/unslash input, use capabilities separately from nonces for privileged operations, prepared SQL/native APIs and output-context escaping. No client-selected user identity.

## Performance considerations

Batch course/instructor fields; avoid one enrollment/rating query per card. Preserve abort/stale-response protection, cancel pending work on teardown and conditionally enqueue only used assets.

## Backward compatibility

Retain existing generic course grids and Pro extension data; no course-data migration. Preserve all three shortcode aliases, stored grid identity, hook signatures/events/selectors and unknown premium configuration.

## Implementation phases and task identifiers

- GM-M10-T01: Pin exact fixture/API/version evidence, reproduce current behavior and approve the bounded contract/PRD; ADR only for significant architecture change.
- GM-M10-T02: Implement the smallest scoped adapter/change and existing-builder controls; no unrelated refactor. Complete every mandatory card registration touchpoint whenever introducing or modifying a block.
- GM-M10-T03: Verify acceptance, negative cases and edition/host interactions; update evidence/docs and review both diffs. Conditional spikes record go/no-go before dependent implementation.

## Acceptance criteria

1. Public/paid/restricted courses follow approved catalogue visibility policy on all paths.
2. Instructor, duration/difficulty/price values match native fixture outputs; absent capabilities are unavailable honestly.
3. No student/user-progress data appears in shared responses or caches.
4. Inactive Tutor preserves mappings and leaves unrelated grids functional.

## Automated testing requirements

Real LMS query/access/field oracle, native action destination tests and shared no-leak/count/registration contracts. Use [testing strategy](../11-compatibility-testing-strategy.md): meaningful regression cases, changed PHP/JS syntax checks, relevant existing suites and both repository whitespace checks. Real third-party compatibility requires WordPress/database tests, not mocks alone.

## Manual QA scenarios

Free/paid course, multiple instructors, no rating, missing duration, supported monetization variants, guest/member, empty and two grids. Also check Free-only/Free+Pro, missing dependency, initial/preview/AJAX/count/URL parity, empty/error/retry and responsive keyboard behavior where applicable. Use disposable fixtures; never change owner settings/grids incidentally.

## Documentation requirements

Update owning integration/compatibility docs, supported-version/mode table, field/action/filter limitations and acceptance evidence. Keep Pro internals in Pro and cross-link the single [roadmap](../12-development-roadmap.md).

## Definition of done

All criteria have passing automated/manual evidence for the scoped version pairs; safety, scale, accessibility and backward compatibility gates pass; docs reflect actual supported behavior; both diffs are reviewed and clean; limitations/exclusions and not-run cases are explicit. No commit/push/tag/release without separate request. A proposal or successful spike alone is not a verified production integration. [Continuous gates](README.md) apply.

## GM-M10 prerequisite — 2026-11-30

[PRD 0015](../../prd/0015-tutor-learning-content-boundary.md) owns the implemented privacy prerequisite: native lesson/quiz/assignment public flags are not public-grid authorization. Shared validation/query/SQL/card, early legacy, Builder/import advisory and guarded Pro public services enforce one policy while retaining saved selections and generic public course overviews. Official checksum-pinned Tutor 4.1.3 native registration fixtures run default/custom lesson identities in disposable Free/paired/reverse/Woo environments; actual unsaved Builder unavailable-selection journeys pass. This does not implement the proposed public course source/fields/pricing/instructor/enrollment capabilities or certify normal Tutor activation/native saves/paid add-ons. Continue by establishing native public teaser/visibility and monetization contracts before source/card expansion. The [central execution log](../15-implementation-log.md) records exact evidence.

GM-M10-T01 also now has ten native course API oracles for missing/unknown level values, structured versus styled duration, seconds-only display, read-only primed getters and a bounded instructor/dashboard helper probe. This prepares the next adapter without shipping fields or treating the public-learning flag as teaser authorization. PRD 0015 records the public archive filter seams, instructor user-meta relationship and per-payment-engine pricing gates. Native source/card implementation remains open.

## Public overview source continuation — 2026-11-30

[PRD 0016](../../prd/0016-tutor-public-course-source.md) adds the dormant public course source and native catalogue-policy gate through the existing WP_Query architecture. Default/custom native course and lesson identities, public free/paid overviews, category counts, bounded paging/search, preview/REST, custom native policy rejection and recovery pass real-core/native fixtures. Existing unsaved Builder source-review/scope/dependency flows pass Chromium with writes blocked. Four custom native catalogue hooks are deliberately unsupported until adapted; arbitrary membership/template restrictions are not certified. Native course fields, instructor relationship/filtering, pricing/payment engines, rating batching and enrollment actions remain open independent slices.


## Public native course card continuation — 2026-11-30

Pro now supplies one native course-detail block with difficulty/duration choices. All six registration touchpoints are completed; optional toolbar quick-add is omitted for this secondary component. Labels use native public values; duration has bounded pluralized standalone formatting matching native public precision. Missing values hide; malformed/API failures report a redacted status; public catalogue/learning restrictions remain authoritative. Existing batch priming avoids per-card SQL. Actual unsaved Builder insertion/inspector/unknown retention/source review/focus/mobile/RTL wrapping and native-response Chromium journeys pass. See [Pro owning requirements](../../../../gridmaster-pro/docs/prd/0005-public-tutor-course-fields.md) and the central execution log. Native course difficulty visitor/fixed filtering is the next independent slice; enrollment and payment features remain gated.


The next fixed difficulty slice is also locally verified against native `Course_Filter` query oracles, with public result/SQL/count parity, authored constraints retained and required-provider rejection/recovery. The Content tab retains malformed/inactive rules and offers explicit clear with focus restoration. No visitor-facing course filter is shipped yet. Continue with that bounded filter using the existing runtime contracts; pricing/instructor/enrollment gates stay separate. PRD 0016 and the central log record exact combined results.


Visitor difficulty and the native course starter are now locally verified too. PRD 0016 records exact configured grants/native any-versus-exact semantics, fixed-plus-visitor AND/count/provider safety, native-response browser and unsaved editor/starter evidence. The next course slice is a read-only pricing/monetization oracle before a price card, separately for Tutor/Woo/EDD; instructor relationships, ratings and enrollment remain independently gated. This continuation also reproduced/fixed shared Reset/Clear All binding, with offline and native browser single-request/keyboard coverage. Full GM-M10 certification remains open.

## Addon and monetary-contract continuation

[GM-M03.1](GM-M03.1-optional-addons.md) is locally implemented and is mandatory for further native modules. The first optional native monetary characterization now passes with official Tutor/EDD and optional Woo: engine-specific return types, free/paid-zero/sale/currency, native inclusive-tax authentication labels, linked private/hidden/missing products, unsafe output/exceptions, base read-only hydration and EDD variable default repair. A public price adapter/card is still pending exclusive/customer-tax/access policy; no price field is advertised. See [PRD 0016](../../prd/0016-tutor-public-course-source.md) and the execution log.

## Public native monetary card continuation — 2026-11-30

The native Tutor-engine public price card is locally implemented behind the existing Tutor Addons switch, with all six block registration points. It supports explicit free, regular/sale and currency formatting plus regular-price visibility; configured tax/custom pricing/linked engines return an honest pricing-options link. Native initial/REST/privacy/SQL/no-write and unsaved/editor/two-grid browser evidence is recorded in the [execution log](../15-implementation-log.md). [Pro monetary contract](../../../../gridmaster-pro/docs/prd/0006-public-tutor-course-price.md) owns policy. Linked Woo/EDD monetary adapters require bounded related-record hydration, explicit visibility/purchasability and read-only EDD repair guards before implementation; they are the next independent pricing slices. Instructor/rating/enrollment and broad certification remain open.

The bounded linked Woo simple-product slice is now locally implemented too, behind both optional switches. Native three-query batch preparation, zero per-card SQL, publication/password/purchasability, modern/legacy custom-policy denial, read-only sale reconciliation, tax fallback, edition/addon/REST and narrow recorded HTML cases are covered. EDD linked monetary policy, instructor/rating/enrollment and broad certification remain open. Final scope is in the Pro price PRD and current execution checkpoint.

## Linked EDD monetary continuation — 2026-11-30

The bounded EDD linked-price slice is now locally implemented using the same Course Price block, with both prerequisite addon switches. Native fixed/variable/default/currency, read-only repair scope/restoration, legacy service no-migration, public/private/password/default-type policy, two-query batch/zero per-card SQL, configured/custom-policy fallback, edition/absence/re-enable/REST and responsive native-output evidence is in the [execution log](../15-implementation-log.md). [Pro monetary requirements](../../../../gridmaster-pro/docs/prd/0006-public-tutor-course-price.md) own provider details. Next: pin public instructor identity/visibility/batching before adding fields or filters; post author is not assumed to be the complete instructor relationship. Ratings/enrollment/customer pricing, paid extensions and wider certification remain open.

## Instructor batch, field and profile-link continuation — 2026-11-30

- **GM-M10-I01:** native primary/additional identity/access evidence and bounded public projection provider, locally implemented. One preparation query for eight courses; no per-card queries or private native getter payload.
- **GM-M10-I02:** Instructors choice in existing Course Detail, localized labelled semantic names list and separate source-review capability, locally implemented. Six registration points retained; old fields/defaults and unknown data preserved.
- **GM-M10-I03:** opt-in native public profile links, conditional inspector toggle and scoped focus/RTL styles, locally implemented. Hidden instructor settings suppress names; private/unknown profiles remain plain names.

All three follow the existing Tutor Addons switch and are verified together; [owning Pro contract](../../../../gridmaster-pro/docs/prd/0007-public-tutor-instructors.md) / [central log](../15-implementation-log.md) record exact acceptance and limits. The native relationship getter also fetches email/bio/photo, so it is an identity oracle only, not the card payload. Additional users must be approved; explicit blocked/pending authors are excluded, a deliberate privacy narrowing. No paid multi-instructor lifecycle certification, instructor filter/query rule, rating, avatar, user discovery endpoint, enrollment or persistent cache. Next: establish instructor query/filter/public-option/count contracts; large native usermeta relationship-table latency remains a benchmark gate. Whole GM-M10 certification stays open.

## Instructor query, fixed rule and visitor counts — 2026-11-30

- **GM-M10-I04:** shared native approval/membership contract and guarded query/SQL projection, locally implemented. Primary/co-instructor matching keeps native public status/relationship policy; no catalogue-ID materialization or private user lookup.
- **GM-M10-I05:** optional fixed instructor-ID restriction in Content, required-provider/source validation, unknown retention and explicit clear/focus, locally implemented. Existing Author remains separate; name search is future UX work.
- **GM-M10-I06:** configured visitor instructor select, contextual distinct counts/public scoped options, additive REST packet, native state/URL/history/chips, localized standalone Retry and conditional existing facet styles, locally implemented. Bounds are 100 choices; overflow/errors decline rather than truncate.

All three are verified as one batch with preceding course/name/profile/price/difficulty contracts. [Pro requirements](../../../../gridmaster-pro/docs/prd/0008-tutor-instructor-filtering.md) / [central evidence](../15-implementation-log.md) own exact results and limits. Native user changes invalidate shared count caches; disabled/missing/older-Free paths preserve required definitions without broadening or fatal errors. Full vendor/paid/multilingual/version/browser/assistive-technology certification and large usermeta latency stay open. Next: public course-rating aggregate contract before provider/field work; no reviewer/student identities or per-card rating queries.
