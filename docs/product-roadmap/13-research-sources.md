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

## GM-M07 persistence implementation API evidence — 2026-11-29

Official documentation, accessed 2026-11-29; no real vendor package/version has been loaded for this slice. Current claims are vendor documentation claims, not certification.

| Source | Confirms | Remaining uncertainty |
| --- | --- | --- |
| [Polylang function reference](https://polylang.pro/documentation/support/developers/function-reference/) | Guard function calls; list/current/default language; translated taxonomy and term mapping APIs | Exact Free/Pro versions and update transitions |
| [Polylang query guidance](https://polylang.pro/documentation/support/developers/developpers-how-to/) | `lang` on post and term queries | Actual REST, domain and cookie modes |
| [WPML active languages](https://wpml.org/wpml-hook/wpml_active_languages/) | Configured language metadata; enumeration depends on query initialization | REST/editor timing and hidden-language list behavior |
| [WPML switch scope](https://wpml.org/wpml-hook/wpml_switch_language/) | WPML 5 stacked switches require a null close; pre-5 code restoration differs | Exact installed versions and nested third-party scopes |
| [WPML object IDs](https://wpml.org/wpml-hook/wpml_object_id/) / [translated taxonomy](https://wpml.org/wpml-hook/wpml_is_translated_taxonomy/) | Explicit target language, missing-translation behavior and taxonomy detection | Complete saved-ID mappings still unimplemented |
| [WPML hidden languages](https://wpml.org/documentation/getting-started-guide/language-setup/hiding-languages-on-the-front-end/) | Visitor-hidden languages and authorized translator previews differ | Real permission/package tests; active list alone is not treated as authorization |

[PRD 0012](../prd/0012-public-catalogue-language-context.md) records the server-issued, viewer-bound transport and scoped implementation.

## Continuation source inspection — 2026-11-29

Official distributions were downloaded into process memory for inspection only, without installation, activation, extraction or retained vendor files. [Polylang 3.9.2](https://downloads.wordpress.org/plugin/polylang.3.9.2.zip): `src/api.php` confirms native string registration is admin-only; `src/modules/wpml/wpml-api.php`, `wpml-compat.php` and `wpml-legacy-api.php` confirm persistent registration through the public WPML bridge. This corrected the initially insufficient REST/native-registration design. Actual package execution and disabled-bridge behavior remain uncertified.

[EDD 3.7.3](https://downloads.wordpress.org/plugin/easy-digital-downloads.3.7.3.zip): entrypoint confirms version; `includes/download-functions.php` confirms native formatted/default-option/range APIs, their output-ID pattern and price filters. [EDD price docs](https://easydigitaldownloads.com/docs/edd_price/) and [variable prices](https://easydigitaldownloads.com/docs/edd_get_variable_prices/) support the public API choice. Actual plugin execution, price queries, paid extensions and scale remain open. These are source findings and documentation claims, not support certification.

## GM-M09 implementation source refresh — accessed 2026-11-29

| Primary source | Confirms | Version / uncertainty |
| --- | --- | --- |
| [Official WPJM distribution](https://downloads.wordpress.org/plugin/wp-job-manager.2.4.12.zip) | `job_listing`, `_filled`, `_job_expires`, native browse/view functions and capability options, custom query/access hooks, `get_the_company_name`, location address option, `the_job_salary` return mode/currency/unit, end-of-day filter and `wp_timezone()` semantics | 2.4.12 inspected in process memory only; no extraction, retention, installation, activation or native execution. Version readiness is not certification. |
| Same official distribution, `includes/3rd-party/polylang.php` and `wpml.php` | Native bridges register `get_job_listings_query_args` and `get_job_listings_init` callbacks | Conservatively unavailable until an explicit tested bridge exists; generic language fixtures do not prove WPJM compatibility. |
| [Official settings guide](https://wpjobmanager.com/document/getting-started/setting-up-wp-job-manager/) | Configurable filled/expired visibility; GridMaster explicit open-jobs source is deliberately narrower | Default/status behavior is distinct from date-expiry handling before cron. |
| [WordPress.org WPJM](https://wordpress.org/plugins/wp-job-manager/) | Current distribution/changelog and official project links | Page reports 2.4.12; live-version claims must be rechecked before release. No adoption estimate is inferred from implementation tests. |

Native verification supplement: the same official WPJM 2.4.12 archive was subsequently extracted into a bounded, checksum-pinned temporary directory under Free's test tree and executed only with disposable WordPress databases. SHA-256: `f6f22e890b5e46e89c4fe18458a69dc26ff6954285594644507a61ecc44a0c2f`. Native source bytes were not patched; temporary copies were removed. [Native runner](../../scripts/verify-job-manager-native.js) and [native fixtures](../../tests/public-contracts/job-manager-native-fixtures.php) distinguish this evidence from the earlier API models. No owner plugin install/activation occurred; this does not certify vendor browser/activation/paid/multilingual/version/scale combinations.

Native EDD verification supplement: [official 3.7.3 archive](https://downloads.wordpress.org/plugin/easy-digital-downloads.3.7.3.zip), accessed 2026-11-29, SHA-256 `0838c8c7bcdb7ca0e7f5df8c5634f190e4046b1ac623005c1e1d2bb82654e6cc`. `includes/class-edd-download.php::get_default_price_id` repairs missing/invalid `_edd_default_price_id`; `includes/download-functions.php::edd_price` uses native default/lowest fallback semantics. Pro suppresses that known repair only during rendering. `edd_setup_components` / `edd_install_component_database_tables` are native test/tool helpers used solely in disposable databases. [Native runner](../../scripts/verify-edd-native.js) and [native fixtures](../../tests/public-contracts/edd-native-fixtures.php) execute unchanged vendor bytes, remove the temporary package and distinguish backend evidence from activation/browser/extension certification. Single/variable storage and display semantics still require a deliberate price-query/index contract.

## Native application handoff evidence — accessed 2026-11-30

- Official [application template](https://github.com/Automattic/WP-Job-Manager/blob/trunk/templates/job-application.php) and [application customization guidance](https://wpjobmanager.com/document/developer-reference/code-snippets/customising-job-application-process/) confirm that the single-job application process invokes native method-specific actions, and extensions can replace the process with forms. These are current upstream documentation/source claims, not a pinned paid-extension fixture. Native template metadata shows version 1.31.1; repository trunk is mutable.
- Product implication: retain the implemented public job-detail link as the current safe handoff. A direct application URL/email/form action must first define native/add-on access and destination semantics; do not scrape the application metadata, invent an anchor, invoke a form action in a card or assume every application is an external URL. This research does not mark that remaining GM-M09 action scope implemented.
- The new native scale fixture uses official pinned 2.4.12 only. No source change follows from mutable trunk documentation alone; paid/membership/language/native-activation combinations remain untested.

Pinned WPJM 2.4.12 expiry-field follow-up, accessed 2026-11-30: official archive SHA-256 remains f6f22e890b5e46e89c4fe18458a69dc26ff6954285594644507a61ecc44a0c2f. In-memory inspection confirms public get_job_expiration returns a site-timezone DateTimeImmutable or false and normalizes midnight/end-of-day without writing metadata. The implemented closing-date field delegates that API and display formatting; native backend fixtures verify this exact package. The same pinned application-method helper may return URL or email data and applies the_job_application_method; it does not itself establish the full view/application access contract. Direct application actions remain unimplemented. No native package was retained or owner plugin activated.

## Native language continuation — accessed 2026-11-30

- Official [Polylang 3.9.2 archive](https://downloads.wordpress.org/plugin/polylang.3.9.2.zip), SHA-256 `90d695711f642efd942d9b7ce25698827b7332a7b26222dfd21719c300e5f9cb`: native `src/class-polylang.php`, `src/Model/Languages.php`, `src/api.php`, frontend/REST contexts and WPML compatibility module confirm startup phases, language taxonomies, list fields, native integer direction values and persistent string bridge. Executed unchanged only inside disposable backend fixtures. Exact pin proves this package only, not a supported version range.
- [WPML direction hook](https://wpml.org/wpml-hook/wpml_is_rtl/) documents current-language RTL lookup, available since 3.2; invoked inside the existing scoped WPML switch. Native WPML execution remains unavailable; API-model evidence is separate.
- [Polylang query/AJAX guidance](https://polylang.pro/documentation/support/developers/developpers-how-to/) and [guarded function reference](https://polylang.pro/documentation/support/developers/function-reference/) confirm explicit query language and API availability checks. Native frontend/REST database fixtures verify the bounded GridMaster path, not domain/subdirectory/cookie routing or full vendor activation.
- Pinned WP Job Manager 2.4.12 `templates/job-application.php` and `get_the_job_application_method` confirm hook-replaceable email/URL/custom application output. No public application authorization contract was established; direct application/contact output remains deferred and existing public detail links remain the supported handoff. This is an implementation gate, not a claim of a vendor defect.

## Tutor learning-content prerequisite — accessed 2026-11-30

[Official Tutor LMS 4.1.3 distribution](https://downloads.wordpress.org/plugin/tutor.4.1.3.zip), SHA-256 `8d33875095d5e39f0d77ed7cf7e37029a862401ba95e35970325245b2dcc1238`, confirms `classes/Config.php` lesson identity (`lesson`, filterable), native `classes/Post_types.php` public lesson/quiz/assignment flags and read capabilities, and `Utils::get_course_duration` / payment-engine-dependent `get_course_price`. Those price paths differ across native/Woo/EDD monetization, so no single scalar course price API contract is assumed. Public routing does not authorize GridMaster's learning-content publication. The unchanged package now runs only in disposable native registration/backend tests; ordinary activation/native saves/paid add-ons remain uncertified. [Official course settings](https://docs.themeum.com/tutor-lms/course-builder/course-creation/basic/) describe public-course/access options and reinforce the need to establish a public teaser versus learning-access contract before the next course adapter slice. See [PRD 0015](../prd/0015-tutor-learning-content-boundary.md).

Tutor 4.1.3 follow-up, same checksum/access date: native `includes/tutor-template-functions.php` confirms `get_tutor_course_level` and styled duration output, not a nonexistent `Utils::get_course_level`. `Utils::get_course_duration(..., true)` provides numeric components. Native execution confirms missing/unknown/seconds behavior and zero SQL after priming. `models/CourseModel.php` confirms instructor-scoped `get_courses_by_args`, unbounded defaults (fixture explicitly bounds to one), and instructor user-meta relationship for counts. `classes/Shortcode.php`, `Course_Filter.php` and `Template.php` expose distinct public archive/query seams; these require visibility-bridge review before a native public provider. `templates/single/course/course-entry-box.php` distinguishes public-learning and enrollment/entry actions. Source facts/API oracles do not certify a complete course access policy or justify bypassing native restrictions.

### TEST-BROWSER-01 — Playwright engine binaries

- Source: https://playwright.dev/docs/browsers ; accessed 2026-11-30. Local installed package/CLI: 1.65.0.
- Confirms engine-specific binaries, custom `PLAYWRIGHT_BROWSERS_PATH` and browser-cache controls; Playwright WebKit is not branded Safari certification. Local CLI help confirms `install --no-remove --no-progress`.
- Executed official Firefox 159.0/build1572 and WebKit 27.2/build2388 downloads in an owned temporary directory. Firefox launch failed with a profile-folder error. WebKit native response replay passed; live local navigation timed out. No broad browser/theme support claim. See GM-M06 and the central execution log.

### LMS-TUTOR-02 — Executed public course source and field APIs

- Source: https://downloads.wordpress.org/plugin/tutor.4.1.3.zip ; accessed 2026-11-30; pinned SHA-256 remains `8d33875095d5e39f0d77ed7cf7e37029a862401ba95e35970325245b2dcc1238`.
- Actual `Config::course_post_type` supports a filtered course slug. `Post_types` registers the native read capability. `Course_Filter::load_listing(..., true)` returns published-course query args; shortcode/archive paths expose four separate catalogue query hooks. Base package has no callbacks on those hooks. Native free/paid overview fixtures agree with the GridMaster source after its additional password restriction. Unadapted callbacks conservatively decline all course grid paths.
- `get_tutor_course_level` delegates to filtered public `Utils::course_levels`; `get_tutor_course_duration_context` suppresses seconds when hours/minutes exist and relies on Tutor CSS spacing. `Utils::get_course_duration(..., true)` returns raw and normalized components. Native card fixtures confirm literal labels, own bounded standalone formatting, missing/error states and zero extra SQL/writes after priming. These APIs do not establish price, student/enrollment, instructor or membership semantics.
- The official basic-settings documentation URL in LMS-TUTOR-01 returned HTTP 502 during this follow-up. No new claim relies on fetching that page; executable pinned source/native fixtures supply the evidence. Normal activation/native saves/paid addons and broader versions remain unverified.

### LMS-TUTOR-03 — Executed native difficulty predicates

- Same official Tutor 4.1.3 package/SHA as LMS-TUTOR-02, accessed/executed 2026-11-30. `Course_Filter::load_listing(..., true)` constructs a built-in level IN query and treats `all_levels` as no restriction. Specific native levels do not include All Levels records automatically.
- Native default/custom course/lesson fixtures compare fixed and visitor result/SQL sets, taxonomy counts, rule intersections and provider loss with that oracle. The visitor control publishes a fixed configured virtual identity, never the protected storage key. Arbitrary custom difficulty-option schemas, per-option difficulty counts and large-catalogue scale are not established by these fixtures.
- Real native server responses replayed through shipped browser assets reproduce/fix existing Reset/Clear All binding order and duplicate-request behavior. This is application regression evidence, not a native Tutor defect or broad vendor/browser certification.


### LMS-TUTOR-04 — Monetary getter contracts, 2026-11-30

Source: [official Tutor 4.1.3 archive](https://downloads.wordpress.org/plugin/tutor.4.1.3.zip), SHA-256 `8d33875095d5e39f0d77ed7cf7e37029a862401ba95e35970325245b2dcc1238`; accessed 2026-11-30. Primary source locations: `classes/Utils.php` (`get_course_price`, `get_raw_course_price`, `get_prices_with_tax_info`, `get_course_product_id`, `price_type`), `includes/tutor-general-functions.php` (native monetary formatters), `classes/Course.php` (separate enrolled-price template filter), `ecommerce/Tax.php` (native name/code/rate and authenticated label policy). Evidence: source inspection plus unchanged official backend execution with EDD 3.7.3 / optional Woo 11.3.1 in disposable fixtures. Confirms mixed getter return types, linked private-price reads, native zero/sale/currency semantics, inclusive tax authentication difference and Tutor→EDD default metadata repair. Remaining limits: no public monetary adapter, exclusive/customer tax/billing matrix, enrollment/checkout UI, paid extensions or broader version certification. See [PRD 0016](../prd/0016-tutor-public-course-source.md).

### LMS-TUTOR-05 — Monetary implementation follow-up, accessed 2026-11-30

Official [Tutor 4.1.3 archive](https://downloads.wordpress.org/plugin/tutor.4.1.3.zip), checksum recorded in LMS-TUTOR-04, plus the existing local Woo 11.3.1 source/API fixture: `WC_Product::is_purchasable/is_on_sale`, `WC_Deprecated_Filter_Hooks` and `Automattic\WooCommerce\Internal\ScheduledSalePriceReconciler::reconcile_price`. The latter corrects scheduled-sale view prices without writing stored data; the public card recognizes this exact native callback and checks custom deprecated price hooks separately. Native eight-product probes demonstrate three post/meta/term hydration SQL and zero subsequent getters. These are local source/API findings, not official vendor certification of GridMaster. Only the pinned/current versions and bounded simple-product/public/no-tax policy are executed evidence; normal activation/paid extensions/personalized pricing remain uncertain. No vendor files were edited.

### LMS-TUTOR-06 — Linked EDD price contract, accessed 2026-11-30

Official [EDD price reference](https://easydigitaldownloads.com/docs/edd_price/), [variable-price API reference](https://easydigitaldownloads.com/docs/edd_get_variable_prices/) and the checksum-pinned [EDD 3.7.3 archive](https://downloads.wordpress.org/plugin/easy-digital-downloads.3.7.3.zip) (`0838c8c7bcdb7ca0e7f5df8c5634f190e4046b1ac623005c1e1d2bb82654e6cc`), paired with Tutor 4.1.3 from LMS-TUTOR-04. The docs confirm returned native currency price and price-option arrays; source/API fixtures establish default-zero/lowest behavior and default repair writes. Source `EDD\Downloads\Services::get_download_type` can migrate legacy service metadata; the adapter rejects that state without invoking the getter. `EDD\Settings\Setting::get` defaults empty malformed values, so raw option shapes require validation. Native fixtures verify two-query eight-download hydration, zero per-card SQL, scoped read-only behavior and bounded public monetary rendering. No full vendor activation/paid extension/customer tax/commerce checkout certification. No vendor files edited or installed on the owner site.

## LMS-TUTOR-07 — Public instructor identity and profile contract, 2026-11-30

Accessed 2026-11-30; official online docs are unversioned, native code evidence is checksum-pinned Tutor 4.1.3.

- [Official design settings](https://docs.themeum.com/tutor-lms/settings/design/) confirms instructor-info visibility and private/public instructor profile layout choices; storage keys and exact behavior come from native source.
- [Official instructor profile editing](https://docs.themeum.com/tutor-lms/tutorials/editing-instructor-profile-using-frontend-dashboard/) identifies the public display-name field. It does not authorize publishing email/billing data.
- [Official instructors management](https://docs.themeum.com/tutor-lms/tutor-lms-menus/instructors/) documents approved/pending/blocked lifecycle states. Native getters do not universally enforce those states.
- [Official 4.1.3 archive](https://downloads.wordpress.org/plugin/tutor.4.1.3.zip), SHA-256 `8d33875095d5e39f0d77ed7cf7e37029a862401ba95e35970325245b2dcc1238`: `classes/Utils.php::get_instructors_by_course()` combines post author and `_tutor_instructor_course_id` relationships with two per-course SQL queries and email/bio/photo columns. `profile_url()` supports a minimal object and native instructor view. `includes/tutor-template-functions.php::tutor_course_instructors_html()` respects `display_course_instructors`; `templates/public-profile.php` uses private as missing-layout fallback. Native settings allow `pp-rectangle`, `pp-circle`, `no-cp` and `private`.

Executed native identity, hidden/private URL, public field/profile, privacy/narrowing, one-batch/zero-per-card SQL, edition/Addons and real server-output Chromium fixtures are recorded in the central execution log. Additional-instructor status approval and canonical relationship matching are GridMaster policy, deliberately stricter than the native getter. Official package registration/APIs and fixture relationships were executed; the paid multi-instructor addon lifecycle, native profile navigation/activation/saves, arbitrary custom access policies and large usermeta latency were not certified. No owner-site plugin installation/activation or vendor code change.

## LMS-TUTOR-08 — Instructor query/count contract, 2026-11-30

Accessed 2026-11-30. Uses the same [official pinned Tutor 4.1.3 archive](https://downloads.wordpress.org/plugin/tutor.4.1.3.zip) and checksum as LMS-TUTOR-07. Native `Utils::get_instructors_by_course` supplies primary/additional relationship oracles; no native archive control is assumed to implement GridMaster's approved co-instructor intersection semantics. Current Free query/runtime/projection and Pro native-card policy were traced before extending them.

Executed evidence: native independent primary/co-instructor result and compiled SQL sets; separate fixed/visitor AND and sibling scopes; private/password users absent from public choices; strict source/control/identity/provider policy; one bounded grouped aggregate, duplicate relationship counts, self-excluding options and 100/101 bounds; native user-status invalidation; Addons/current/missing/older-Free guards; actual unsaved editor plus recorded native-response Chromium state/count/error/Retry/focus/mobile/RTL cases. This is local API/storage evidence; the paid multi-instructor addon lifecycle and large native usermeta query latency were not certified. No index, remote user API, enrollment state, vendor activation or owner configuration mutation was introduced. Exact final counts/commands are in the central execution log.
