# Product Requirements Documents

Use a PRD for substantial feature work or behavior changes that benefit from explicit acceptance criteria. A small bug fix can put expected behavior/regression cases in its task or issue. PRDs describe outcomes; architecture and implementation choices belong in the plan/ADRs.

Create `NNNN-short-title.md` using the template below. This repository owns its feature scope; link a companion PRD when both plugins need work. Avoid duplicating requirements or publishing private Pro details in Free.

Suggested lifecycle: Draft → Approved (maintainer decision) → Implemented → Verified, or Deferred/Withdrawn. Distinguish planned verification from results actually executed. No feature requirements have been approved by this setup.

## Index

- [0001 — Safe WordPress.org releases](0001-safe-wordpress-releases.md): verified for release-tooling acceptance; 3.4.18 published and independently checked.
- [0002 — Gutenberg saved-grid builder](0002-gutenberg-grid-builder-v2.md): Draft; initial Free + Pro redesign architecture/requirements for review, no feature implementation.
- [0003 — Page builder integrations](0003-page-builder-integrations.md): Implemented; Gutenberg live preview, Elementor, Beaver, Bricks, WPBakery, and Classic Widget addons with strict conditional loading.

- [0004 — Independent grid navigation and accessible filter drawers](0004-independent-grid-navigation.md): M1 implemented; offline acceptance verified, live browser checks outstanding.

## Template

```markdown
# NNNN — Feature title

- Status: Draft
- Owner / approval authority:
- Date: YYYY-MM-DD
- Related issue / companion PRD / ADR: links or none

## Problem statement
Who is affected, under what conditions, and what is missing today?

## Goals
Observable outcomes and how success will be assessed.

## Free/Pro scope
User-facing behavior available in Free, in Pro, and in each plugin combination.
Name affected owning repositories; mark unavailable-source assumptions.

## Functional requirements
Numbered expected behaviors, including initial render and later interactions when relevant.

## Non-functional requirements
Relevant accessibility, security/privacy, performance, localization and runtime constraints.

## Acceptance criteria
Testable examples (given / when / then) for normal, failure and boundary cases.
Reference requirement numbers without prescribing classes or algorithm choices.

## Dependencies
Plugin/version pair assumptions, WordPress/PHP environment and external-service needs.

## Edge cases
Empty content, malformed input, multiple grids, permissions, missing dependency and failure states as applicable.

## Backward compatibility
Existing shortcodes, settings/data, templates and old/new plugin pair expectations.
Document any intended transition requirements.

## Testing requirements
Required automated/manual cases, fixtures and environments; acceptance evidence after execution.
Clearly mark skipped checks and limitations.

## Out of scope
Explicit exclusions to keep the work focused.
```

- [0005 — Public grid contracts](0005-public-grid-contracts.md): Implemented; real-DB and local paired browser evidence, wider QA open.

- [0006 — Content-source manifests](0006-content-source-manifests.md): GM-M03 implemented; registry, Builder and disposable portability/editor checks passed, wider certification open.

- [0007 — Published typed fields](0007-published-typed-fields.md): GM-M04 locally implemented; publication/card/query consumers pass, real ACF/version QA open.

- [0008 — WooCommerce catalogue parity](0008-woocommerce-catalogue-parity.md): Native CPT implementation locally verified on Woo 11.3.1; wider versions/extensions/scale open.

- [0009 — Shared host lifecycle and compatibility](0009-host-lifecycle-and-compatibility.md): native previews/shared lifecycle locally verified; broader vendor/theme QA open.

- [0010 — Read-only Site Health diagnostics](0010-read-only-site-health-diagnostics.md): GM-M15 diagnostics locally implemented; current examples/portable review also verified, wider SDK/agency QA open.

- [0011 — Portable-definition compatibility review](0011-portable-definition-review.md): GM-M15 read-only review and existing import modal locally verified; separate-site certification open.

- [0012 — Public catalogue language context](0012-public-catalogue-language-context.md): GM-M07 persistence/mapping/labels/locale messages locally verified with real WordPress and vendor API doubles; real vendor and TranslatePress/currency QA open.

- [0013 — EDD source and native price card](0013-edd-source-and-price-card.md): first GM-M08 slice locally verified with API doubles/actual editor; catalogue price queries and real vendor certification open.

- [0014 — Public open-job source](0014-public-open-job-source.md): source/public policy/native detail-card slice locally verified; complete WPJM milestone and actual vendor certification remain open.

- [0015 — Tutor learning-content privacy boundary](0015-tutor-learning-content-boundary.md): native 4.1.3 protected types, public query/card/HTTP boundaries and retained unavailable Builder selections; full course adapter remains open.

- [0016 — Tutor public course overview source](0016-tutor-public-course-source.md): native 4.1.3 source/visibility slice locally verified; broader course capabilities remain open.

- [0017 — Optional integration addons](0017-optional-integration-addons.md): manager switches, dormant modules, retained configurations and future integration requirements.
