# 0006 — Instance URL state

- Status: Proposed record of the implemented M1 design; the user authorized this implementation, with no separate ADR approval claimed.
- Date: 2026-11-28
- Owner / decision authority: Free / maintainer.
- Related requirements and evidence: [M1 navigation PRD](../prd/0004-independent-grid-navigation.md).

## Context

The original v2 URL writer owns all `gm_*` keys globally. This collides across saved grids and repeated instances, and replacing browser history prevents independent Back/Forward navigation. PHP also hydrates initial results from the shared parameters.

## Implemented decision

Live rendering counts occurrences per saved grid ID and emits `data-url-namespace="g12_1"`, `g12_2`, etc. JavaScript honors these attributes, assigns the first unused occurrence when absent or duplicated, and reuses a namespace after its owner disconnects.

URL keys are `gm_<namespace>_<field>`: e.g. `gm_g12_1_q`, `gm_g12_2_paged`, `gm_g12_1_category` and repeated `gm_g12_1_meta_city[]`. Existing field suffixes and array encoding are preserved. The `state=1` field is a namespace presence marker, not a taxonomy facet. This reserved field allows an explicitly empty state to override legacy filters without deleting shared legacy keys.

A writer rebuilds only its own prefix and leaves all other keys intact. PHP extraction and browser hydration normalize own fields into the existing `gm_*` parser format. Any own parameter overrides the complete legacy state; otherwise legacy keys hydrate as before, excluding all instance-prefixed keys. A PHP extractor call without the new optional namespace continues to parse legacy parameters.

User filter/pagination actions use `pushState` only for a changed URL. One shared `popstate` listener cancels pending debounces, replaces state from URL defaults, synchronizes controls/chips and requests changed results. It also reloads when restored state is ahead of the last issued request. The existing abort controller and response identity checks prevent stale results. Preview and restoration never write history.

## Alternatives considered

- Shared keys or a single grid-ID prefix: cannot isolate repeated IDs.
- Random instance IDs: cannot hydrate shared/bookmarked links deterministically.
- Deleting legacy keys on migration: changes state owned by other grids still reading those keys.
- Omitting empty namespaces: clearing a grid would silently reactivate preserved legacy filters on reload.
- Replacing history: loses the requested Back/Forward behavior.

## Consequences and compatibility

Repeated-instance identity follows server render order, so reordering identical copies changes their meaning in existing bookmarks. Explicit empty namespaces add a small marker to URLs. Old Free runtimes cannot interpret the new format; new runtimes still read legacy links. Rollback preserves stored grids, but new bookmarks require the updated runtime.

Free owns all changed runtime behavior. Request payloads, Pro facet interfaces, public render events, storage and shortcode APIs remain unchanged; no companion update or data migration is needed. URL updates do not create backend state. Offline Free/paired regressions pass; real-browser and assistive-technology verification remains outstanding.
