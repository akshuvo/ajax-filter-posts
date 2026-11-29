# Builder UX strategy

Status: Proposed. B01–B05 and source references are in the [product audit](01-current-product-audit.md). Preserve the existing Card / Content / Filters / Pagination / Layout / Custom Code workspace.

## One source workflow

Keep Content → Source as the entry point. Initially add a searchable, grouped selector with “WordPress content” and detected native presets such as “WooCommerce products”. A native preset is an integration profile over a source, not a separate builder. Later, custom providers may appear in the same selector once tested. Avoid adding an integrations tab for each plugin.

```text
Content > Source
  Content source   [WordPress content              v]
  Integration      [WooCommerce products           v]
  Status           Active · tested version range available
  Product selection [All products                  v]
  Query details    [Advanced ▸]

Filters > Add filter
  Recommended: Category · Price · Availability
  All compatible filters [search]

Card > Dynamic field
  Product: Price · Rating · SKU · Stock
  Post: Title · Image · Excerpt
  Custom fields: administrator-published fields only
```

For courses, replace product recommendations with Instructor, Difficulty and public Duration only where the selected adapter supports them. Enrollment/progress is explicitly marked “Personalized”; explain its authentication/cache implications beside the setting. Event sources expose occurrence/date/timezone policy; generic post date must not masquerade as an event start date.

## State and interaction rules

| State | Required behavior |
| --- | --- |
| Compatible active integration | Show supported fields, filters, sorts and actions; relevant defaults only |
| Inactive dependency | Preserve definition; administrator explanation and documentation link; no auto-install or broad query fallback |
| Unsupported version | Show exact detected/tested versions; affected configuration read-only until resolved or explicitly copied to generic content |
| Free edition / premium capability | Explain outcome and Pro requirement in context; never erase saved values; no dead controls pretending to work |
| Existing grid without new source key | Same behavior, optional suggestion, no automatic conversion |
| Changing source | Show affected filters/fields/actions before accepting; preserve original via Undo or explicit copy; do not silently remap |
| Empty preview | Distinguish no matching records from dependency, permission or network failure; retain user edits |
| Slow/failed request | Loading text/skeleton, cancellation, inline Retry; do not discard successful preview or announce false success |

Use the existing builder spacing, typography, cards, badges and notices. Reuse compact accordions for integration-only query controls. Hide inapplicable options rather than long disabled lists; keep an optional “Explore integrations” panel for discoverability with Active / Available / Requires plugin / Requires Pro states. No popularity or “verified” badges without dated evidence.

## Journeys

Beginner: choose a starter blueprint → pick a content source → preview real content → publish a saved grid → copy embed instructions. Explain that Blueprints configure a grid, Card Templates replace card structure, and Layout Presets change presentation. This clarification addresses existing overlapping concepts without introducing a fourth preset system.

Agency: open an existing grid → diagnose its dependency/source/version status → export a portable definition → import into an authorized staging environment → map missing typed fields explicitly. Never include API keys, customer records or site-specific internal IDs as portable secrets. Export already exists; portability validation is the improvement.

Upgrader: activate Pro in an authorized test fixture → previously saved values round-trip → premium controls become available → deactivate Pro → Free grids stay functional and dependent grids give truthful guidance. Compatibility cannot be inferred from a Pro constant or upsell page.

## Accessibility and responsive behavior

Use native labeled selects where practical; searchable comboboxes require complete arrow-key, Enter, Escape and focus behavior. Modals/drawers trap focus, restore their trigger, expose a localized title and live status. Do not use color alone for availability. Announce result/error changes concisely, without moving focus during automatic loads. Test narrow side panels at 375px and 200% zoom, reduced motion, RTL, long translated labels and missing thumbnails. Existing drawer/focus logic is a baseline to preserve, not proof of full conformance.

## Acceptance and sequencing

GM-M03 adds the smallest manifest-driven source choices and missing-dependency states. GM-M04 adds typed field selection, reusing current blocks when appropriate. Later adapters contribute descriptors rather than hardcoded branches throughout `builder.js`. Every new or modified Gutenberg card block completes PHP registration, JS registration, both applicable whitelists, inserter catalog, outline metadata, and the primary-block toolbar decision. Build a registry assertion for those surfaces using the existing starter verifier approach.
