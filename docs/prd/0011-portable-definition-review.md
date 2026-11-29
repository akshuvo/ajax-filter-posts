# 0011 — Review portable definitions before importing

- Status: GM-M15 portability slice locally implemented, standing sequential authorization, 2026-11-29.
- Ownership: Free; optional Pro capabilities are detected, not stripped.

## Bounded implementation plan

Add manager-only read-only `POST /grids/import/validate`, using the same portable wrapper/direct/bundle shapes as the existing import. Return bounded item-indexed compatibility issues, never original definitions/field values. Check explicit source/schema/post types/capabilities, published field definitions/provider readiness, registered facets/card blocks and required advanced query provider. No result queries, dependency installation, database writes or external HTTP.

In the existing import modal, review first and show localized inline issues. A separate Import Grid action uses exactly the reviewed parsed payload; edits invalidate review. Missing dependencies do not destroy or silently rewrite backup data. Existing import/export endpoints and formats remain compatible. The review is advisory and request-local, not an authorization token or a guarantee of future dependency state.

Bound review requests/files to 5 MiB, 100 entries and structural JSON depth 32; cap inspected card blocks at 1,000 per export and filters at 1,000 per grid. Reject excessive block cardinality before constructing the parser tree. Unsupported/deep/oversized requests produce an honest error, never a partial ready status. The older import endpoint remains compatible for programmatic callers. Document this UI review limit.

## UX and security

Keep the existing modal/style tokens. Add proper labels/live status, loading/disabled/error/success states, keyboard focus trap/restoration, Escape/backdrop close, responsive layout and visible focus. Cancel file reads and abort pending review on close/edit/new request; ignore stale callbacks. Do not retry an import automatically. A 30-second client timeout must report an unconfirmed result, advise checking existing grids before retry, and release the modal. Once an actual import is sent, communicate its result truthfully rather than suggesting cancellation can undo a write.

Capabilities are checked independently of REST cookie nonce authentication. Never execute preview/card HTML or query a source during review. Use existing validators where safe and escape messages as text. Keep unknown premium/source/config fields in the reviewed payload. Only a user's separate Import action can write new grids.

## Acceptance and verification

Disposable real-core fixtures cover role denial, native/paired providers, absent sources/facets/blocks/ACF, unknown schemas, retained premium data, malformed/oversized/deep input, bounded inspection and zero mutation SQL/unchanged grid counts. Live browser uses unsaved JSON and intercepts every actual import write; exercise review, warnings, edits, delayed/stale errors, keyboard/mobile, close-abort and retry. Existing export/import round-trip fixtures remain. Full separate-site agency certification is still open.

## Executed evidence — 2026-11-29

Real-core role/read-only/budget/malformed/dependency tests pass in all five Free/Pro/native-Woo modes. The original import endpoint accepts the reviewed unknown source/premium/card definition without a new token, and re-export preserves it. This uses only runner-owned disposable databases.

`node scripts/verify-import-review-browser.js` passes actual manager review requests for missing and native dependencies, malformed/oversized/file/mobile cases, edit/close abort, focus trap/restoration, and honest blocked import failure. Its actual import request is intercepted before the owner server and the sent payload equals the reviewed original. File-read failure is injected in browser memory. No grid is imported into the owner site. Full separate-site agency/theme/vendor certification remains open.

Malformed entry/configuration/card data disables UI import because the older importer would skip or replace it. Availability warnings still allow preserving valid unknown definitions. The programmatic import contract remains unchanged.
