# Research sources and evidence ledger

Access date: **2026-11-29**, Asia/Dhaka. Unless explicitly recorded, exact plugin version is **unknown/not pinned**. Official pages were retrieved directly or through search excerpts; a documentation claim is not a live GridMaster compatibility test. Recheck changing prices, installation indicators, APIs and release constraints before implementation.

## Evidence vocabulary

| Label | Meaning |
| --- | --- |
| S | Current checked-out first-party source; paths and methods in audit; no runtime certification |
| B | Browser/DOM/geometry observation B01–B10, scoped to the local pair/theme and recorded widths |
| X | Official documentation, vendor-maintainer statement or directory metadata; external claim |
| I | Technical inference, including generic CPT compatibility/classification; requires fixture verification |
| R | Proposed strategy/architecture/estimate/priority; not approved or implemented |
| U | Unknown, inaccessible or not verified; never replaced with fabricated metrics |

Local baseline: Free `dev/e1a1e86`, 3.4.26; Pro `main/e113199`, 1.2.5. Both AGENTS and architecture/integration/compatibility/development/testing docs plus relevant ADR/PRD/idea indexes were read. Current runtime was traced through bootstrap, storage, query/renderer, REST, frontend, builder/blocks/facets/assets and companion hooks. Pro implementation findings are retained in the [companion audit](../../../gridmaster-pro/docs/product-roadmap-architecture-audit.md).

## Plugin sources and confidence

Each of the [37 profiles](03-plugin-integration-research.md) supplies its official website, technical source URL, applicable WordPress.org URL, classification rationale, what the source establishes and unresolved schema/API/permission questions. Those profiles are the authoritative candidate-level source annotations. The date above applies to all retrieved technical sources. Directory links without an explicit snapshot below are navigation references, not verified adoption or maintenance evidence. Commercial plugins without a public core listing are recorded as such; no inference of low adoption follows.

| Retrieved directory | Version | Active installation indicator | Maintenance as displayed |
| --- | --- | --- | --- |
| [WooCommerce](https://wordpress.org/plugins/woocommerce/) | 11.3.1 | 7+ million | Updated one week ago |
| [ACF](https://wordpress.org/plugins/advanced-custom-fields/) | 6.8.12 | 2+ million | Updated one week ago |
| [Tutor](https://wordpress.org/plugins/tutor/) | 4.2.3 | 90,000+ | Updated three days ago |
| [The Events Calendar](https://wordpress.org/plugins/the-events-calendar/) | 6.18.5 | 600,000+ | Updated three days ago |
| [EDD](https://wordpress.org/plugins/easy-digital-downloads/) | 3.7.3 | 40,000+ | Updated four weeks ago |
| [SureCart](https://wordpress.org/plugins/surecart/) | 4.14.0 | 70,000+ | Updated three days ago |

Rounded counts are directory indicators, not market share or customer validation. Relative dates are recorded as displayed. WP Job Manager's [homepage](https://wpjobmanager.com/) additionally states 100,000+ websites; this is a vendor claim, not a retrieved directory count. All other candidate adoption/release-cadence values remain unknown. The matrix deliberately uses conservative demand priors for these gaps.

## Additional domain references

| Source | Confirms / remaining uncertainty |
| --- | --- |
| [Woo Store API](https://developer.woocommerce.com/docs/apis/store-api/), [HPOS](https://developer.woocommerce.com/docs/features/orders/high-performance-order-storage/) | Shopper/public API versus management data; HPOS concerns orders. Does not certify GridMaster product visibility |
| [FluentCart models](https://dev.fluentcart.com/database/models), [schema](https://dev.fluentcart.com/database/schema), [Products API](https://dev.fluentcart.com/restapi/products) | Hybrid product/custom-table domain, native models; products/view management permission. Public storefront helper still to pin |
| [SureCart local product custom fields](https://surecart.com/docs/product-page-custom-fields/), [PHP models](https://developer.surecart.com/documentation/php-models) | sc_product presentation plus API-backed models/synchronous requests. Local query coverage and freshness need spike |
| [TEC occurrence query bridge](https://docs.theeventscalendar.com/reference/classes/tec-events_pro-custom_tables-v1-wp_query-provider/) | Occurrence-specific identity/query rewriting; exact selected supported range unverified |
| [LearnPress core classes](https://learnpresslms.com/docs/learnpress-developer-documentation/functions-classes/learnpress-core-functions-and-classes/), [LearnDash course REST](https://developers.learndash.com/rest-api/v1/v1-courses/) | Native course domain APIs; version/add-on permission details need fixtures |
| [MasterStudy app setup](https://docs.stylemixthemes.com/masterstudy-app-documentation/masterstudy-lms-api-plugin-setup), [Sensei course display](https://senseilms.com/documentation/course-page-blocks/) | Separate app API workflow; native course/lesson display contexts. No inferred universally public enrollment API |
| [Pods content comparison](https://docs.pods.io/creating-editing-pods/compare-content-types/), [JetEngine custom meta storage](https://crocoblock.com/knowledge-base/jetengine/how-to-create-custom-meta-storage-for-cpt/) | Multiple storage modes; meta getters alone do not prove query compatibility |
| [Events Manager multisite](https://wp-events-plugin.com/documentation/multisite/), [EPL hooks](https://docs.easypropertylistings.com.au/hook-docs.html) | Domain-specific network/format/query boundaries; current exact version behavior needs fixtures |
| [MemberPress partial rules](https://memberpress.com/docs/advanced-rule-features/), [PMPro access filter](https://www.paidmembershipspro.com/hook/pmpro_has_membership_access_filter_post_type/), [RCP developer index](https://restrictcontentpro.com/blog/kb_category/developer-docs-functions/page/2/) | Access decisions exceed membership/role labels. Exact full-card integration APIs not certified |
| [WPML cookies](https://wpml.org/documentation/support/browser-cookies-stored-wpml/), [Polylang queries](https://polylang.pro/documentation/support/developers/developpers-how-to/) | Language context/translated object mechanisms. Modern GridMaster REST transport must be tested separately |

## Competitive sources

| Sources | Confirms / relevant version / uncertainty |
| --- | --- |
| [WPGB product](https://wpgridbuilder.com/), [add-ons](https://wpgridbuilder.com/add-ons/), [caching](https://wpgridbuilder.com/add-ons/caching/), [pricing](https://wpgridbuilder.com/pricing/) | Source/card/layout/facet and integration positioning; homepage 2.3.6. Cache documentation warns about conditional/random results. Annual/lifetime extracted pricing copy inconsistent; exact price not asserted |
| [FacetWP product](https://facetwp.com/), [pricing](https://facetwp.com/pricing/), [troubleshooting](https://facetwp.com/help-center/troubleshooting/), [changelog](https://facetwp.com/help-center/changelog/) | Index table, extension and operational model; $99/$249 annual snapshots. No independent speed or usability ranking |
| [Content Views directory](https://wordpress.org/plugins/content-views-query-and-display-post-page/) | Freemium grid/filter/editor positioning and public changelog; premium homepage timed out, price unknown |
| [The Post Grid](https://www.radiustheme.com/downloads/the-post-grid-pro-for-wordpress/), [feature docs](https://www.radiustheme.com/docs/the-post-grid/docs-category/features/) | Free/Pro cards/hosts/CPT/archive/events positioning. Exact paid plan price not captured |
| [Essential Grid](https://www.essential-grid.com/), [pricing](https://www.essential-grid.com/pricing/) | 4.0 presentation, skin/source/host and paid site-plan positioning. Vendor accessibility/performance claims untested |
| [JetSmartFilters providers](https://crocoblock.com/knowledge-base/jetsmartfilters/filters-providers-overview/), [indexer](https://crocoblock.com/knowledge-base/jetsmartfilters/jetsmartfilters-how-to-set-indexer-option-for-filters/) | Provider/query-ID model, indexed counts and explicit reindex cases. No inferred benchmark |
| [Filter Everything Free/Pro](https://filtereverything.pro/resources/free-vs-pro-whats-the-difference/) | Query/URL/SEO/variable-product boundaries. Current price unknown |
| [Search & Filter](https://searchandfilter.com/), [docs](https://searchandfilter.com/documentation/), [pricing](https://searchandfilter.com/pricing/) | Query/field/style/host model; displayed $49 annual one-site starter. Promotion and renewal conditions need refresh |
| [Toolset](https://toolset.com/), [relationship API](https://toolset.com/documentation/customizing-sites-using-php/post-relationships-api/) | Broad content/site suite and extension surfaces; homepage from €69, exact package conditions unknown |
| [YITH product](https://yithemes.com/themes/plugins/yith-woocommerce-ajax-product-filter/), [docs](https://docs.yithemes.com/yith-woocommerce-ajax-product-filter/) | Woo specialist positioning, variation/mobile/URL integrations; vendor lists 5.24.0. No independent install |
| [HUSKY/WOOF](https://products-filter.com/) | Woo filter specialization; exact version/pricing/performance internals unknown |
| [WPGB demo](https://demos.wpgridbuilder.com/), [FacetWP cars demo](https://facetwp.com/demo/cars/), [YITH demos](https://plugins.yithemes.com/yith-woocommerce-ajax-product-filter/) | Public sample layouts/options and use cases. Read as pages; no interactive competitor benchmark |

[Content Views reviews](https://wordpress.org/support/plugin/content-views-query-and-display-post-page/reviews/), [The Post Grid reviews](https://wordpress.org/support/plugin/the-post-grid/reviews/) and [Filter Everything reviews](https://wordpress.org/support/plugin/filter-everything/reviews/) provide historical user reports and praise described in the competitor document. They are not a representative sample or verified current defects. No proprietary code, assets or distinctive designs were copied.

## Platform and host sources

[WordPress global styles](https://developer.wordpress.org/themes/global-settings-and-styles/), [default themes](https://wordpress.org/documentation/category/default-themes/), [Elementor JS hooks](https://developers.elementor.com/docs/hooks/js/), [Bricks Shortcode](https://academy.bricksbuilder.io/builder/elements/wordpress/shortcode/), [Breakdance Shortcode](https://breakdance.com/documentation/elements-controls-reference/elements/advanced/shortcode/), [WPBakery shortcodes](https://kb.wpbakery.com/docs/faq/can-i-insert-3rd-party-shortcodes/), [WPBakery events](https://kb.wpbakery.com/docs/developers-how-tos/editor-events/) and [Beaver shortcode placement](https://docs.wpbeaverbuilder.com/beaver-builder/2.11/shortcode/using-shortcode/) establish host concepts, not GridMaster compatibility. Theme pages for Astra, Kadence, GeneratePress, Blocksy, OceanWP, Neve, Hello Elementor, Flatsome and Avada were accessed and are linked in the theme matrix. Other theme links are proposed test references, not audited installations. [Plugin Check](https://wordpress.org/plugins/plugin-check/) and [WPCS](https://github.com/WordPress/WordPress-Coding-Standards) are future tooling references; neither was installed.

## Research limitations and refresh policy

Some pages timed out or guessed paths were unavailable: Content Views homepage, one MemberPress content path, initial Divi/Oxygen/Breakdance documentation paths, a Plugin Check handbook path and WPGB's guessed changelog. Successful alternatives are linked where found. An inaccessible page does not prove a capability is absent. Several lower-confidence schema findings rely on official excerpts/overview pages; pin source/API permissions in an implementation spike.

Live browser evidence covers one local Free+Pro pair and Storefront. The environment required sandbox escalation for Chrome/network access; after the user objected to repeated approval prompts, no further escalation calls were made. No theme/plugin state was changed. Guest interaction automation timed out, so filter/retry was not certified live; the public empty-search response was verified. No protected fixtures, large-data benchmarks, actual mail/license/purchase flows, representative interviews or historical version-pair coverage were available.

Dates on old repository docs are not current certification. Keep source findings, browser observations, vendor claims and recommendations separate when promoting a milestone. Refresh candidate evidence and effort after exact-version fixtures and product-owner prioritization. This phase did not modify application code, configuration, grids or saved settings.

## GM-M04 implementation research refresh — 2026-11-29

These primary pages were opened during typed-field preparation. They establish documented API/storage behavior, not tested GridMaster/ACF compatibility. Exact installed ACF versions remain unknown; no dependency was installed or toggled.

| Source | Confirmed | Version / remaining uncertainty |
| --- | --- | --- |
| [ACF get_field_object](https://www.advancedcustomfields.com/resources/get_field_object/) | Selected definition lookup, independent value loading flag, field key/name selection | Page updated 2024-02-06; exact supported version fixture pending |
| [ACF get_field_objects](https://www.advancedcustomfields.com/resources/get_field_objects/) | Post-saved field definitions and optional value loading | Not a complete safe global field inventory; no API executed locally |
| [ACF get_field](https://www.advancedcustomfields.com/resources/get_field/) | Raw/formatted value separation and output escaping responsibility | Additional HTML-safe option documented since 6.2.6; no certified minimum chosen |
| [ACF Date Picker](https://www.advancedcustomfields.com/resources/date-picker/) | Stored `Ymd` differs from configurable display/return formatting | Date-only timezone semantics require GridMaster tests |
| [ACF Image](https://www.advancedcustomfields.com/resources/image/) | ID, URL or array return forms | Attachment access/hydration still consumer work |
| [WordPress register_meta](https://developer.wordpress.org/reference/functions/register_meta/) | Native types, subtype registration and sanitizer/auth metadata | Registration is not GridMaster publication or a generic access decision |

The native backend currently uses WordPress metadata only; ACF resolution remains planned. See [PRD 0007](../prd/0007-published-typed-fields.md). Historical discovery limitations above do not supersede the later live editor/guest evidence in the [execution log](15-implementation-log.md).
