# GM-M04 — Typed native and ACF field discovery/rendering

- Status: **Implemented locally — native editor/cards/query/counts and ACF API fixtures verified; real ACF/host/version QA open**
- Estimate: 6–10 engineering days including shared native field work; excludes prerequisites and owner-review delay.
- Complexity / risk: High data-exposure/type-mapping risk; complex fields remain explicitly unsupported.
- Authority: product owner authorized sequential implementation on 2026-11-29 without per-milestone approval.

## Objective and customer/business value

Provide safe typed field mappings and formatting through existing cards and facets. High-reuse value for agency CPT sites; removes raw-key guessing before more vertical adapters.

## Evidence and current behavior

FLD-01/02; existing raw meta, dynamic images, gmVisibility and Pro meta facets; ACF raw versus formatted API. Read the [audit](../01-current-product-audit.md), [architecture proposal](../05-integration-architecture.md) and [sources](../13-research-sources.md); re-trace actual code before editing.

## Scope and explicit exclusions

Scope: Native/ACF public scalar/number/date/bool/choice/image descriptors, fallback values and capability-gated query/filter/sort mappings. Bounded relationship labels only if public APIs make them straightforward.

Out of scope: Repeater/subfield query engine, gallery editor, arbitrary meta browser, custom tables, wholesale new block catalog.

## Prerequisites and dependencies

GM-M01 publication/access rules and GM-M03 source capability manifests; typed field contracts belong to this milestone. GM-M02 count context; exact supported ACF versions/fixtures.

## Proposed architecture and relevant code

One typed FieldDescriptor and formatter/batch loader; raw storage query value separated from display value. Reuse existing post-meta/image/visibility controls; new block only if necessary.

Locations: inc/Blocks.php render_post_meta/render_featured_image/render_badge; inc/Engine/Grid_Renderer.php conditional blocks; admin/assets/builder.js; assets/blocks/editor.js; Pro meta facets via extension contracts.

## Free and Pro responsibilities

Free preserves generic fields and shares safe type/publication infrastructure; Pro advanced native filtering/sorting/formatting. No existing Free field moved behind Pro.

## Functional requirements

1. Administrator explicitly publishes fields suitable for frontend discovery/filtering; hidden/protected fields are unavailable on every surface.
2. Normalize ACF scalar/array/image return forms and empty/zero/false values with typed fallback formatting.
3. Advertise query operators only when supported by the storage representation; dates keep storage/timezone semantics.
4. Legacy metaKey definitions continue rendering and round-trip; missing ACF is an explicit dependency condition where required.

## UI/UX and accessibility requirements

Grouped searchable Dynamic Fields picker, understandable type/format/fallback controls and conditional sub-options; warn when a displayable field cannot be filtered. Match existing builder/frontend tokens; localized strings, semantic controls, visible focus, keyboard Escape/Tab/Enter/Space and responsive states are required where applicable.

## Security considerations

Escape each output type; no automatic trusted HTML/shortcode from metadata. Protected values must not leak through badge/image/condition/count/discovery variants.

## Performance considerations

Batch field metadata and referenced records; no repeated full field-group discovery or N+1 relationship labels. Cap choices and hydration.

## Backward compatibility

Read-adapt legacy raw keys without rewriting them. Preserve return-form semantics where authors relied on them; version new formatting explicitly.

## Implementation phases and task IDs

- GM-M04-T01 Pin field fixture/storage/publication cases.
- GM-M04-T02 Add shared descriptors and native/ACF resolvers.
- GM-M04-T03 Wire existing card/facet controls and formats; run all registration touchpoints if blocks change.

## Acceptance criteria

1. Text, zero number, false bool, empty, choice label/value, attachment ID/URL/array and date fixtures render correctly.
2. Private field variants never appear in cards, images, badges, conditions, counts or browser manifests.
3. Unsupported relationship/repeater filtering is disabled with a reason.
4. Initial, preview, REST, URL chips and saved reload use the same typed values.
5. Old grids retain raw key configuration and Free-only paths work.

## Automated testing requirements

Field type/storage/escape/access contracts, real DB meta comparisons, existing meta-facet/blueprint verifiers; six-touchpoint block-registry assertions for any block edit. Follow the [testing strategy](../11-compatibility-testing-strategy.md); add meaningful regressions, not implementation-mirroring checks. Application changes require php -l / node --check as applicable and git diff --check in both repositories.

## Manual QA scenarios

ACF active/inactive/version edge, multiple grids, guest/admin, long translated labels, keyboard picker, image fallback and locale/date behavior. Record exact version pairs and not-run cases. Run on disposable fixtures; never change the owner's existing grids/settings as incidental QA.

## Documentation requirements

Public-field publication model, supported ACF types/storage/formats, Free/Pro boundaries, unsupported modes and examples. Update this milestone with actual acceptance evidence only after implementation and verification.

## Definition of done

All acceptance criteria have recorded passing evidence; security/performance/accessibility/Free-only and paired scenarios are complete for affected paths; docs and compatibility notes reflect actual behavior; both diffs are reviewed and whitespace clean; outstanding exclusions/limits are explicit. No commit, push, tag, release or publication without a separate request. See [continuous gates](README.md). Do not mark this milestone implemented because this planning document exists.

## Execution evidence — 2026-11-29

T01–T03 implementation is present. [PRD 0007](../../prd/0007-published-typed-fields.md) owns the final publication/normalization/consumer contract and limits. Native publication, all three existing card consumers, conditional rules, Pro typed filters/sorting and recounts pass real-core/SQL fixtures. Live unsaved editor insertion/picker/preview/unpublication/mobile checks pass; all six block registration touchpoints pass. ACF is verified with API doubles only: exact real releases, custom storage, full theme/version/assistive-technology certification remain open. No installed dependency was toggled. Proceed to GM-M05 product oracles while retaining these release gates; do not describe this local implementation as blanket ACF/membership compatibility.
