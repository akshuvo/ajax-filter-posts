# 0010 — Read-only GridMaster Site Health diagnostics

- Status: GM-M15 diagnostics slice locally implemented under standing sequential authorization, 2026-11-29.
- Ownership: Free; Pro is an optional detected companion.
- Related: [GM-M15](../product-roadmap/milestones/GM-M15-developer-diagnostics.md).

## Problem and bounded plan

Support cannot currently obtain a small capability/version summary without opening definitions or interpreting historical docs. Add one GridMaster section to WordPress Tools → Site Health → Info using the native `debug_information` filter. Reuse WordPress layout, keyboard controls and copy-report behavior; no separate diagnostics dashboard, frontend asset or REST route.

The diagnostic slice depends on the implemented shared contracts, not the later third-party adapter SDK. It can proceed independently while missing vendor packages prevent certification of GM-M07–14. Full extension API publication, per-grid dependency migration and agency round-trip QA remain separate GM-M15 work.

## Requirements and security

1. Only `manage_options` users receive the section, including direct filter calls. Core Site Health permissions remain an additional boundary.
2. Report only bounded known versions and enumerated engine/API/source readiness. State API presence separately from certified vendor support. No saved-grid enumeration or arbitrary plugin/source labels.
3. Do not read/export definitions, field keys/values, SQL, paths/URLs, user/customer/license identifiers, cookies, tokens, cache contents or request context. No HTTP, option writes, scans, query execution or telemetry.
4. Source/capability probes reuse the existing registry and remain lazy. Free-only and Free+Pro work; inactive Woo/ACF appear unavailable. Version values must match a bounded version grammar or report unknown.
5. Keep existing shortcode/query/storage/REST contracts unchanged. All new strings use the Free domain. Native Site Health escapes section output.

The GridMaster section is redacted by construction. WordPress's complete copied Site Health report includes other sections; it is not a GridMaster-only redaction service.

## Acceptance and verification

Real-core disposable database tests cover guests/editors/managers, native core formatter, Free/paired/reverse, dependency inactive/native Woo active, bounded output, canary secrets and zero mutation SQL during collection. A read-only live Site Health Info browser check confirms the section, keyboard expansion and native copyable field. Changed PHP syntax, existing shared regressions and both diff checks are required. No owner settings/grid changes or package installation.

## Executed evidence — 2026-11-29

Ten diagnostic checks per real-core mode passed in Free, paired, reverse, native Woo Free and native Woo paired fixtures. They verify guests/editors cannot collect the section, managers preserve existing sections, only fourteen allowlisted fields are returned, arbitrary probes never run, collection performs no mutation/grid/postmeta SQL, native copy formatting works, and private canaries/paths/URLs/definitions stay absent. Live native Site Health keyboard/copy/mobile evidence is recorded in the execution log. Full copied Site Health output belongs to core and other providers; only this section is covered by GridMaster's redaction contract.

The independent source registration example and current contract guide also have executable fixture coverage. This documents the existing schema-1 WP_Query descriptor boundary; it introduces no new result/field SDK. The full pre-import dependency review remains open.
