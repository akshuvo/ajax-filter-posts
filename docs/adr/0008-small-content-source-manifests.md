# 0008 — Describe proven sources before adding a provider framework

- Status: Proposed record of the locally implemented GM-M03 design; maintainer architecture review remains open.
- Authority: sequential implementation authorized, 2026-11-29; architecture remains recorded for review.

## Decision

Use a small content registry to describe existing WordPress and Woo capabilities. Keep it separate from page-builder host loaders, facet handlers and the current Query_Builder. A descriptor has a namespaced ID, schema version, translated label, capability IDs and availability state. Dependency probes/callbacks stay server-side; REST exposes a sanitized projection only. Register independently after the relevant provider modules are ready, with lazy request-local resolution and no dormant assets.

Add source identity only when the validator/registry gate exists. Missing identities retain existing queries without rewriting stored definitions. Explicit unknown identities or incompatible schemas retain data and fail closed. Source-change UX must review incompatible saved controls and preserve/copy originals. No field resolver, result object or pagination framework is required for these first descriptors.

The implemented registry does not dispatch queries. Every registered source still uses the current WP_Query path; non-post providers remain deferred. Pro enriches the existing core identities after module loading rather than registering duplicate premium identities. Version compatibility is supplied by private probes, not invented numeric ranges.

## Alternatives and consequences

A universal provider interface now would speculate about custom storage before the first justified non-WP_Query adapter. A separate builder per plugin would duplicate state and interaction logic. Continuing only with post-type checks cannot explain dependency/capability differences to users. The small registry addresses that discovery gap while retaining current hooks and runtime state.

Custom-result providers remain GM-M13, justified by an approved concrete source. Public fields remain GM-M04; Woo catalogue semantic changes remain GM-M05. Bootstrap-order characterization must precede descriptor registration so code constants are never mistaken for loaded module capability.

See [PRD 0006](../prd/0006-content-source-manifests.md) for implementation slices and test cases.
