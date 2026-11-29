# 0007 — Validate public state at rendering boundaries

- Status: Proposed record of the implementation authorized in the 2026-11-29 sequential roadmap request; not a separate maintainer architecture sign-off.
- Owner: Free; companion query/action changes owned by Pro.

## Decision and alternatives

Use a small runtime policy shared by saved-grid HTML, builder preview and REST, rather than introducing a provider framework before its first adapter. A saved facet grants a named visitor capability; public requests never supply raw WP_Query plans. Keep `gridmaster_query_args` and response hook signatures, with final publication/password/type/page-size invariants after query extensions. Filter rules can be explicitly extended through `gridmaster_public_runtime_rules`; loaded advanced query implementations declare `gridmaster_query_capabilities`.

Use an HMAC over grid ID, saved definition and page context, with a 48-hour lifetime. A nonce alone would not bind archive scope to a definition. Unsigned client context is rejected on public interactive requests. Public page caches must expire before the context token or refresh their HTML; tokens are public integrity envelopes, not authorization or confidentiality. User-specific access must be evaluated server-side on every request by future access providers.

Use a restricted core REST posts controller and explicit management capabilities for private layout documents. Hiding the CPT UI or assigning a private CPT alone does not prevent reads of published definitions. Keep the existing REST base for administrators rather than removing the route.

Keep the first `gm-grid-ID` selector and suffix later placements, retaining `data-grid-id` and occurrence URL namespaces. Give controls unique IDs and scope generated custom code to the placement. Global CSS hard-coded to the first ID should use `{{GRID}}` or data selectors for repeated placements.

## Trade-offs

An older Pro consumer without a capability declaration cannot silently drop saved constraints; paired updates are required. Invalid public state now yields a localized REST error or inline initial-render error. Trusted PHP hooks and arbitrary administrator-authored shortcodes remain trusted code; this is not a sandbox. Query generation and raw SQL discovery must still receive a separate performance/access audit in GM-M02. No new storage schema or integration framework is introduced.

See [PRD 0005](../prd/0005-public-grid-contracts.md) for acceptance and actual verification evidence.
