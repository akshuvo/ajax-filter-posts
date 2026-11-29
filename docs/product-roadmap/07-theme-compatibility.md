# Theme compatibility strategy

Status: Proposed test policy. No theme was installed, activated, switched or edited. Observed scope: Chromium + Storefront 4.6.2 with Free 3.4.26 / Pro 1.2.5. This is a narrow smoke observation, not certified support.

## Evidence and isolation

`assets/css/frontend-v2.css` roots most selectors beneath `.gm-v2-grid`, sets scoped box sizing, uses `minmax(0,1fr)` and CSS variables, and has viewport breakpoints at 576/768/992/1200px. `Grid_Renderer::compile_css_vars()` generates grid-specific values; Pro feature CSS/modules are loaded conditionally. These reduce collision risk. They do not isolate inherited typography, core `.wp-block-*` styles, inline/custom CSS, detached modal roots or parent stacking/overflow contexts. There are many local `!important` declarations and physical left/right properties; a blanket reset or another specificity layer would risk existing designs.

WordPress global styles can affect the frontend through `theme.json`; this is a documented platform mechanism, not a GridMaster-specific bug. See [WordPress theme.json documentation](https://developer.wordpress.org/themes/global-settings-and-styles/). Theme feature labels and vendor claims below establish test archetypes only.

## Proposed matrix

Status vocabulary: **Observed smoke**, **Source-inferred** (GridMaster architecture only), **Expected** (hypothesis), **Untested**, **Known issue** (specific reproducible scope). No row implies all theme versions or settings work.

| Theme / official evidence | Archetype | Current GridMaster evidence | Proposed tier / targeted checks |
| --- | --- | --- | --- |
| [Storefront](https://wordpress.org/themes/storefront/) | Classic WooCommerce | Observed smoke 4.6.2; Woo cards, two-grid page, reels; no overflow at tested Woo widths | Tier 1: Woo buttons/forms, notices, sidebar width, variable products, cart fragments |
| [Astra](https://wordpress.org/themes/astra/) | Classic / builder sites | Untested; scoped-grid approach is source-inferred only | Tier 1: containers, typography, button padding, sidebar/mobile drawer |
| [Kadence](https://wordpress.org/themes/kadence/) | Classic / block-oriented content | Untested | Tier 1: inherited variables, block spacing, header stacking |
| [GeneratePress](https://wordpress.org/themes/generatepress/) | Classic lightweight | Untested | Tier 1: narrow content/sidebar, form defaults, child-theme CSS |
| [Blocksy](https://wordpress.org/themes/blocksy/) | Classic / commerce | Untested | Tier 2: theme product interactions, sticky/quick-view stacking |
| [OceanWP](https://wordpress.org/themes/oceanwp/) | Classic / commerce | Untested | Tier 2: floats, button/form resets, product image lazy loading |
| [Flatsome docs](https://docs.uxthemes.com/) | Woo + UX Builder | Untested | Tier 2: UX container sizing, AJAX initialization, off-canvas overlays |
| [Avada docs](https://avada.com/documentation/) | Theme + visual builder | Untested | Tier 2: generated CSS, optimization, theme forms and modal stacking |
| [Hello Elementor](https://wordpress.org/themes/hello-elementor/) | Minimal builder host | Untested | Tier 1: Elementor widget/shortcode, popup/tab visibility, theme styles |
| [Neve](https://wordpress.org/themes/neve/) | Classic / builder sites | Untested | Tier 2: container widths, typography, responsive menu overlays |
| [Twenty Twenty-Five](https://wordpress.org/themes/twentytwentyfive/) | Block/FSE reference | Untested | Tier 1: template parts, global styles, wide/full alignment, editor iframe |
| [Twenty Twenty-Four](https://wordpress.org/themes/twentytwentyfour/) | Block/FSE reference | Untested | Tier 2: inherited spacing and nested groups |
| [Twenty Twenty-One](https://wordpress.org/themes/twentytwentyone/) | Classic reference | Untested | Tier 2: classic styles, dark scheme, accessible controls |
| Latest shipped default at implementation time | Default reference | Unknown exact runtime choice; do not infer from calendar year | Tier 1 after confirming installed WordPress release bundle |
| Child theme + small custom theme | Variable | Untested | Tier 1 fixture: global `button`, `input`, `img`, flex min-width, overflow and z-index rules |
| Additional block theme (e.g. [Ollie](https://wordpress.org/themes/ollie/)) | Independent FSE stress case | Untested | Tier 2: theme.json presets, dark variations, full-width templates |

Research inspected the directory/vendor pages for the named theme families; no GridMaster compatibility evidence was found on those pages. The [WordPress default-theme index](https://wordpress.org/documentation/category/default-themes/) is a reference, not a reliable substitute for recording the exact test release. No broad known incompatibility with a named theme was established. Duplicate IDs on a repeated-grid demo are a GridMaster observation, not a Storefront defect.

## Repeatable scenarios

Run each Tier 1 theme on disposable sites with a standard post grid, Woo grid where applicable, drawer/range controls, nested core blocks and two instances of the same saved grid. Cover 1440/1280, 768 and 375/320px, 200% zoom, RTL, long words, no image, dark palette, reduced motion, guest/member contexts and keyboard-only interaction.

Capture screenshots at identical content/viewport states and compare both layout and computed focus/contrast behavior. Check outside-grid controls before/after GridMaster styles to detect leakage. Inspect page and grid scroll widths, focus order, drawer controls/labels, clipped focus rings, sticky headers, transformed parents, full-screen overlays and body scroll restoration. Confirm AJAX replacement/appends rerun only required modules; test host popup/tab show, image lazy loading, delayed scripts and one representative optimizer configuration without changing this site.

## Engineering policy

1. Fix the root selector/lifecycle issue with minimal fixture coverage; add vendor-specific CSS only for a documented vendor defect that cannot be addressed generally.
2. Use scoped component styles and namespaced overlay roots; inherit typography deliberately. Evaluate logical properties and component container queries without silently changing historical breakpoints.
3. Keep native semantic buttons/forms, minimum usable target sizes, localized labels and visible focus. Respect theme color inheritance where safe; explicit component tokens where contrast needs control.
4. Reuse actual WordPress media APIs, dimensions and responsive image markup; coordinate theme lazy-load behavior without double wrappers.
5. Do not adopt Shadow DOM as a default: it would complicate Gutenberg/core block styling, existing custom CSS and commerce scripts. Avoid global `all:unset` or universal reset.

Publish a compatibility ledger by tested WordPress/PHP/theme/plugin pair, exact scenario, date, status and known issue. Certification expires on major host changes until rerun. GM-M06 owns the first reusable smoke/visual suite; every adapter milestone inherits this policy.

## Implementation compatibility ledger — 2026-11-29

| Host/theme | Exact version | Evidence | Status / limits |
| --- | --- | --- | --- |
| Storefront | 4.6.2 | Existing paired guest pages, filtering/error/retry and geometry 1280/768/375/320px | Locally exercised smoke; not complete theme certification |
| Synthetic global reset + RTL | Not a vendor theme | Existing rendered markup, outside form style equality, eight viewport/direction cases, 340px container | Shared CSS evidence only; authored viewport columns retained |
| Astra | 4.14.3 installed | Header/source presence only | Untested |
| Twenty Twenty-Five / Four / Three | 1.5 / 1.6 / 1.7 installed | Header/source presence only | Untested block/global-style/FSE combinations |
| Hello Elementor | Installed; version not recorded | Files present | Untested |
| Other named themes | Unknown | Research/source expectations only | Untested |

No theme was installed/switched or owner theme settings changed. Chromium only; Firefox/WebKit executable packages are unavailable. Container-relative breakpoint settings remain an explicit future product decision; no migration of saved viewport columns was performed. [Current execution evidence](15-implementation-log.md).
