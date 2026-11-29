# Page builder and editor compatibility

Status: Research findings + proposed certification plan. No host builder was installed or altered. WordPress administration showed Elementor/Beaver entries, but menus do not prove working editor integration.

## Existing versus proposed

`inc/Integrations/Integrations_Manager.php` conditionally loads Elementor, Beaver, Bricks, WPBakery and WP Widget loaders after `after_setup_theme`. `Embed_Helper` shares saved-grid choices, preview detection, administrator edit links and rendering. `assets/integrations/builder-preview.js` bridges Elementor and Beaver preview events. `assets/blocks/editor.js` registers the native GridMaster grid block and iframe preview. `window.gridmasterInit`, `gridmaster:rendered`, `gridmaster_loaded_posts` and compatibility aliases are useful lifecycle seams. A source-defined widget is not browser-certified.

| Host | Current source support | Classification / recommendation | Required evidence |
| --- | --- | --- | --- |
| Gutenberg / Block Editor | Native `gridmaster/grid`, saved ID, card editing and embed preview | E already implemented; first certification target | Real editor iframe, repeated blocks, template context, save/reopen on disposable fixture |
| Site Editor / FSE | Same block/shortcode expected in block templates | E + B; no separate data source | Template parts, archive context preserved in public render, global styles, patterns |
| Elementor | `Elementor/Loader.php`, `Grid_Widget.php`, editor and preview assets | E already implemented; high priority polish | Selection/edit link, repeated widget, responsive preview, popup/tab reveal, late AJAX assets |
| Elementor Pro | Base widget can embed; Pro host contexts not independently certified | E compatibility; no GridMaster clone of Elementor Loop Grid | Theme Builder/archive/popups and logged-out preview consistency |
| Bricks | `Bricks/Loader.php`, `Grid_Element.php` | E already implemented; certify | Builder AJAX, element duplication, responsive widths, template loops and hidden tabs |
| Beaver Builder / Themer | Loader/module/frontend wrapper and preview hooks | E already implemented; certify standard module before Themer | Editor re-render/removal, repeated rows, template embedding, shortcode context |
| WPBakery | Loader and mapped element | E already implemented | Frontend editor mounted/destroy events, repeated elements and assets |
| Divi | No dedicated adapter found | E via shortcode expected; native module only after evidence of demand | Current Divi editor generation, Code/Text shortcode rendering, re-render, tabs/popups |
| Breakdance | No dedicated adapter found | E via official Shortcode element; defer native picker until validated | Server preview, repeated elements, conditional sections, popup hydration |
| Oxygen | No dedicated adapter found | E shortcode compatibility hypothesis; generation/version specific | Confirm current official embed API before scoping native element |
| Avada / UX Builder | No dedicated adapters found | E shortcode smoke first | Theme builder lifecycle and hidden containers; see theme matrix |
| Spectra / Kadence Blocks / GenerateBlocks | Core content wrappers can contain native block/shortcode | Generic editor interoperability; avoid separate widgets initially | Nested layout widths, global styles and dynamic sections |

The [Elementor JS hooks reference](https://developers.elementor.com/docs/hooks/js/) confirms element-ready lifecycle hooks. [Bricks Shortcode](https://academy.bricksbuilder.io/builder/elements/wordpress/shortcode/) and [Breakdance Shortcode](https://breakdance.com/documentation/elements-controls-reference/elements/advanced/shortcode/) document embedding; [WPBakery](https://kb.wpbakery.com/docs/faq/can-i-insert-3rd-party-shortcodes/) documents third-party shortcode support and [editor events](https://kb.wpbakery.com/docs/developers-how-tos/editor-events/). These are host capabilities, not GridMaster end-to-end test results. [Beaver documentation](https://docs.wpbeaverbuilder.com/beaver-builder/2.11/shortcode/using-shortcode/) documents shortcode placement in text/HTML areas. Divi/Oxygen guessed documentation paths did not resolve during research; exact current embedding behavior remains to verify.

## Shared lifecycle proposal

Keep one initializer and scoped instance ownership. Add a tested root-scoped initialization/teardown API only where current hooks fail: repeated initialization must be idempotent; removal aborts requests, cancels debounces, unregisters observers/listeners and releases drawer locks. On hidden tab/popup reveal, measure/resume the existing instance rather than duplicating it. Do not add an unbounded document MutationObserver as a substitute for documented host hooks; use host lifecycle events first and a narrowly scoped fallback if necessary.

Asset dependencies must work when the first grid is injected after the footer. Register handles once; deliver only allowlisted handles/URLs under an explicit late-render contract. Do not inject arbitrary scripts from returned HTML. Editor preview must use the same renderer and draft data, with server-owned permissions and no writes through public render.

Preserve `[gridmaster id="..."]`, legacy aliases, saved IDs and existing event payloads. If embedding metadata adds a placement ID, keep it distinct from grid configuration and stable across server hydration. Avoid styling/controlling the host's own loops: filtering arbitrary Elementor/Bricks loops is a separate product with a large support surface.

## Priority and scope

First validate existing Gutenberg + Elementor and the shared helper; then Bricks, Beaver and WPBakery. A short Divi/Breakdance/Oxygen shortcode guide and smoke suite can deliver value before native UI work. No new premium dependency is justified for a basic embed picker. A native Divi module is conditional on user interviews and measured support demand. GM-M06 owns certification, not a promise to build every missing native widget.

## Implementation evidence — 2026-11-29

Native Gutenberg embed components pass in an unsaved BlockEditorProvider/BlockList plus iframe fixture hosted inside GridMaster admin. This is real registered block rendering with live manager REST responses; it is not a saved post or full FSE-screen certification. Separate preview requests get distinct generated placement IDs, pending requests abort, and teardown stays scoped. Iframes without their own frontend runtime remain styled/static.

Shared Elementor event/observer fixtures use synthetic host hooks on real DOM and pass idempotent registration, placement scope and removal. Elementor 4.4.2 and Beaver Lite 2.11.2.2 packages are installed but actual vendor canvases have not been exercised. Bricks/Divi/paid hosts and full responsive popup/template contexts remain untested. No package was installed or activated. See [PRD 0009](../prd/0009-host-lifecycle-and-compatibility.md) and the [execution log](15-implementation-log.md).
