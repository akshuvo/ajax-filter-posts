# GM-M07 — Language, RTL and commerce context compatibility

- Status: **Persistence/query mapping/labels/locale messages locally implemented; full vendor milestone open**. Real vendor certification, card-literal/slug-condition translation, TranslatePress and currency slices remain unimplemented/unverified.
- Estimate: 6–10 days shared slice; certify each adapter independently; excludes prerequisites and owner-review delay.
- Complexity / risk: High cache/query parity and vendor version risk.
- Authority: product owner’s standing sequential implementation instruction; remaining certification is evidence work, not a new approval requirement.

## Current implementation evidence

[PRD 0012](../../prd/0012-public-catalogue-language-context.md) owns the bounded first slice: configured-language validation, modern placement/REST transport, legacy signed attributes/render pipeline, query/term/count parity, scoped restoration and inactive-dependency errors. Free/paired/reverse real-WordPress tests use explicit Polylang/WPML API doubles; they do not load or certify vendor packages. See the [execution log](../15-implementation-log.md) for exact results and remaining gates. Saved query restrictions/allowlists, selected authored labels and installed-locale live messages now have local boundary evidence. Arbitrary card/slug translation, TranslatePress, actual multilingual commerce and the vendor/manual matrix remain open.

## Objective and business/customer value

Makes existing content discovery usable in multilingual sites without new grid types. Deliver the bounded scope below through the existing builder and frontend.

## Research evidence

LOC-01/02/03; AJAX language cookie does not prove REST language context; rendered translation differs from translated post IDs. See [candidate profiles](../03-plugin-integration-research.md), [source ledger](../13-research-sources.md) and [current audit](../01-current-product-audit.md). Re-trace current code and exact vendor version before editing.

## Scope and out of scope

Scope: Independent WPML, Polylang and TranslatePress compatibility slices; language persistence, translated terms/labels, URLs/counts/cache context and RTL smoke.

Explicit exclusions: Translation engine, automatic translation purchases or a currency conversion engine.

## Prerequisites and dependencies

GM-M01/02/03; two-language fixtures for WPML, Polylang and TranslatePress separately; Woo currency extension only with authorized fixture.

## Proposed architecture and relevant existing code

Server-resolved locale/context provider plus vendor-specific small mapping/fragment adapters. Restore temporary language switches after rendering.

Locations: Grid_Renderer capture/extract state; Grids_Controller runtime/metadata; Query_Builder hooks; frontend-v2 URL/history; current field/count interfaces.

## Free and Pro responsibilities

Language/access/RTL correctness in both editions; Pro optional advanced native commerce context.

## Functional requirements

1. Resolve permitted language for initial/REST/legacy AJAX/counts and preserve across back/forward.
2. Map translated post/term IDs and register/translate authored labels using documented vendor APIs.
3. Keep language and currency separate; context-complete cache/bounds/sort semantics.
4. Each adapter guards inactive/version transitions and works independently of the other language plugins.

## UI/UX requirements

Translate field/filter labels and ARIA messages; explain state reset on language change without silent widening. Match current builder/frontend styling. All relevant default/loading/empty/error/disabled states, visible focus, keyboard operation, focus restoration and localized ARIA messages are acceptance obligations.

## Security considerations

Language input allowlist; no public identity switching or stale personalized HTML across context. Validate/unslash input, use capabilities separately from nonces for privileged operations, prepared SQL/native APIs and output-context escaping. No client-selected user identity.

## Performance considerations

Memoize mappings per request and avoid per-card language API network calls. Preserve abort/stale-response protection, cancel pending work on teardown and conditionally enqueue only used assets.

## Backward compatibility

Keep old gm_* URLs and occurrence namespaces; default site language applies when no new context is present. Preserve all three shortcode aliases, stored grid identity, hook signatures/events/selectors and unknown premium configuration.

## Implementation phases and task identifiers

- GM-M07-T01: Pin exact fixture/API/version evidence, reproduce current behavior and approve the bounded contract/PRD; ADR only for significant architecture change.
- GM-M07-T02: Implement the smallest scoped adapter/change and existing-builder controls; no unrelated refactor. Complete every mandatory card registration touchpoint whenever introducing or modifying a block.
- GM-M07-T03: Verify acceptance, negative cases and edition/host interactions; update evidence/docs and review both diffs. Conditional spikes record go/no-go before dependent implementation.

## Acceptance criteria

1. Only permitted language items/terms appear consistently after filter/paging and back/forward.
2. Language switch maps term state or explicitly resets incompatible selections without foreign-ID leakage.
3. Two languages/currencies cannot share incorrect cached counts/prices.
4. TranslatePress returned REST fragments and localized live messages are verified, or explicitly recorded unsupported with a safe fallback.

## Automated testing requirements

Context/mapping/restore contracts and real multilingual WordPress E2E; no two competing language plugins required simultaneously. Use [testing strategy](../11-compatibility-testing-strategy.md): meaningful regression cases, changed PHP/JS syntax checks, relevant existing suites and both repository whitespace checks. Real third-party compatibility requires WordPress/database tests, not mocks alone.

## Manual QA scenarios

Guest/logged-in, language domain/subdirectory, missing translation, RTL, long labels, modern/legacy grids and dependency inactive. Also check Free-only/Free+Pro, missing dependency, initial/preview/AJAX/count/URL parity, empty/error/retry and responsive keyboard behavior where applicable. Use disposable fixtures; never change owner settings/grids incidentally.

## Documentation requirements

Update owning integration/compatibility docs, supported-version/mode table, field/action/filter limitations and acceptance evidence. Keep Pro internals in Pro and cross-link the single [roadmap](../12-development-roadmap.md).

## Definition of done

All criteria have passing automated/manual evidence for the scoped version pairs; safety, scale, accessibility and backward compatibility gates pass; docs reflect actual supported behavior; both diffs are reviewed and clean; limitations/exclusions and not-run cases are explicit. No commit/push/tag/release without separate request. A proposal or successful spike alone is not a verified production integration. [Continuous gates](README.md) apply.

## Native Polylang / RTL continuation — 2026-11-30

Official checksum-pinned Polylang 3.9.2 now has disposable native frontend/REST backend evidence, including actual language taxonomies, mappings, string storage, protected visibility, legacy aliases and paired recounts. Modern placements expose semantic language/direction; search geometry follows logical inline direction. API discovery/mapping/term exceptions fail closed and recover without poisoned memoization. Native-response Chromium checks exercise independent French/Arabic placements and existing interaction states. Exact commands/counts and limits are in [PRD 0012](../../prd/0012-public-catalogue-language-context.md) and the [execution log](../15-implementation-log.md). This advances the local Polylang/RTL slice; domain/cookie routing, activation, translation packs, paid multilingual commerce, WPML native packages, TranslatePress and broad host/version certification keep GM-M07 open.
