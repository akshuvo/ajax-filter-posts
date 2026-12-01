<?php
/** Actual WordPress SQL/REST with documented vendor APIs replaced by explicit doubles. */
if ( ! defined( 'ABSPATH' ) || 'cli' !== PHP_SAPI ) { exit( 1 ); }

use GridMaster\Integrations\Language_Context;
use GridMaster\Engine\Query_Builder;
use GridMaster\Engine\Grid_Renderer;

gm_check( array() === Language_Context::resolve(), 'No language dependency leaves ordinary catalogue requests unchanged' );
$missing = array( 'provider' => 'polylang', 'code' => 'fr' );
gm_check( is_wp_error( Language_Context::resolve( $missing ) ), 'Stale language dependency never falls back to another catalogue' );
gm_check( 400 === gm_request( 'POST', '/gridmaster/v2/grids/' . $grid . '/render', array( 'language' => $missing ) )->get_status(), 'Public REST rejects a language whose dependency is absent' );
gm_check( null === Query_Builder::matching_ids_sql( array( 'post_type' => 'post' ), array( 'language' => $missing ) ), 'Missing language cannot compile a widened aggregate scope' );
gm_check( 0 === Query_Builder::execute( array( 'post_type' => 'post' ), array( 'language' => $missing ) )->post_count, 'Missing language cannot query a widened catalogue' );

if ( ! in_array( getenv( 'GM_TEST_LANGUAGE' ), array( 'polylang', 'wpml4', 'wpml5' ), true ) ) { return; }
$GLOBALS['gm_language_current'] = 'en';
$GLOBALS['gm_language_switches'] = array();
$GLOBALS['gm_language_stack'] = array();
$GLOBALS['gm_language_mapping_calls'] = 0;
$GLOBALS['gm_language_registered'] = array();
$GLOBALS['gm_language_translations'] = array();
require __DIR__ . '/language-api-doubles.php';
// Native WordPress locale stack with test-only available locales/gettext; no packs installed.
$original_locale_switcher = $GLOBALS['wp_locale_switcher'];
$available_locales = static function () { return array( 'fr_FR', 'ar' ); };
add_filter( 'get_available_languages', $available_locales );
$GLOBALS['wp_locale_switcher'] = new WP_Locale_Switcher();
$GLOBALS['wp_locale_switcher']->init();
remove_filter( 'get_available_languages', $available_locales );
$locale_messages = static function ( $translation, $text, $domain ) {
	if ( 'ajax-filter-posts' === $domain && 'fr_FR' === get_locale() ) {
		return array( 'Showing %d item.' => 'Un élément : %d.', 'Showing %d items.' => 'Éléments : %d.', 'No posts found matching your filters.' => 'Aucun élément.', 'Retry' => 'Réessayer', 'This grid cannot load the requested filters. Refresh the page or clear the filters.' => 'Filtres indisponibles. Actualisez la page.' )[ $text ] ?? $translation;
	}
	return $translation;
};
add_filter( 'gettext', $locale_messages, 10, 3 );
$provider = 'polylang' === getenv( 'GM_TEST_LANGUAGE' ) ? 'polylang' : 'wpml';
$english = array( 'provider' => $provider, 'code' => 'en' );
$french = array( 'provider' => $provider, 'code' => 'fr' );
$arabic = array( 'provider' => $provider, 'code' => 'ar' );
gm_check( $english === Language_Context::resolve(), 'Initial language uses the vendor current language' );
gm_check( $french === Language_Context::resolve( array_reverse( $french, true ) ), 'Language transport accepts JSON key order independently' );
foreach ( array( array( 'provider' => $provider, 'code' => 'all' ), array( 'provider' => $provider, 'code' => 'zz' ), array( 'provider' => $provider, 'code' => array( 'en' ) ), array( 'provider' => 'unavailable', 'code' => 'en' ), array( 'provider' => $provider, 'code' => 'fr', 'user_id' => 1 ), 'fr' ) as $invalid ) {
	gm_check( is_wp_error( Language_Context::resolve( $invalid ) ), 'Unknown, broad, malformed or identity-bearing language context is rejected' );
}

$language_terms = array();
$language_posts = array();
foreach ( array( 'en', 'fr', 'ar' ) as $code ) {
	$language_terms[ $code ] = wp_insert_term( 'GM language ' . $code, 'category' )['term_id'];
	$language_posts[ $code ] = wp_insert_post( array( 'post_type' => 'post', 'post_title' => 'GM catalogue ' . $code, 'post_status' => 'publish' ) );
	wp_set_post_terms( $language_posts[ $code ], array( $language_terms[ $code ] ), 'category' );
}
$GLOBALS['gm_language_term_map'] = array_fill_keys( array_values( $language_terms ), $language_terms );
$GLOBALS['gm_language_post_map'] = array_fill_keys( array_values( $language_posts ), $language_posts );
$post_filter = static function ( $where, $query ) use ( $wpdb, $language_posts, $provider ) {
	$code = 'polylang' === $provider ? $query->get( 'lang' ) : $GLOBALS['gm_language_current'];
	if ( isset( $language_posts[ $code ] ) ) { $where .= $wpdb->prepare( " AND {$wpdb->posts}.ID = %d", $language_posts[ $code ] ); }
	return $where;
};
$term_filter = static function ( $terms, $taxonomies, $args ) use ( $language_terms, $provider ) {
	$code = 'polylang' === $provider ? ( $args['lang'] ?? '' ) : $GLOBALS['gm_language_current'];
	if ( isset( $language_terms[ $code ] ) && in_array( 'category', (array) $taxonomies, true ) ) {
		return array_values( array_filter( $terms, static function ( $term ) use ( $language_terms, $code ) { return is_object( $term ) && (int) $term->term_id === (int) $language_terms[ $code ]; } ) );
	}
	return $terms;
};
add_filter( 'posts_where', $post_filter, 10, 2 );
add_filter( 'get_terms', $term_filter, 10, 3 );
$language_config = \GridMaster\Storage\Grid_Repository::default_config();
$language_config['query']['post_type'] = 'post';
$language_config['facets'] = array( array( 'type' => 'taxonomy-tabs', 'taxonomy' => 'category' ) );
$language_grid = \GridMaster\Storage\Grid_Repository::save( array( 'title' => 'Language fixture', 'config' => $language_config ) );
$language_route = '/gridmaster/v2/grids/' . $language_grid . '/render';
$original_language_config = \GridMaster\Storage\Grid_Repository::get( $language_grid )->config;

foreach ( array( $english, $french, $arabic ) as $context ) {
	$code = $context['code'];
	$query = Query_Builder::execute( $language_config['query'], array( 'language' => $context ) );
	gm_check( array( (int) $language_posts[ $code ] ) === array_map( 'intval', wp_list_pluck( $query->posts, 'ID' ) ), 'Result query uses ' . $code . ' despite another request language' );
	$scope = Query_Builder::matching_ids_sql( $language_config['query'], array( 'language' => $context ) );
	$counts = \GridMaster\Facets\Term_Options::count_scope( $scope, 'category', array( 'runtime' => array( 'language' => $context ) ) );
	gm_check( array( (int) $language_terms[ $code ] => 1 ) === $counts, 'Bounded term SQL/options have no foreign-language IDs: ' . $code );
	$response = gm_request( 'POST', $language_route, array( 'language' => Language_Context::sign( $context ) ) );
	$data = $response->get_data();
	gm_check( 200 === $response->get_status() && false !== strpos( $data['html'] ?? '', 'GM catalogue ' . $code ) && false !== strpos( $data['html'] ?? '', 'data-language=' ) && false !== strpos( $data['html'] ?? '', '&quot;code&quot;:&quot;' . $code . '&quot;' ), 'REST preserves language through rendered wrapper/cards: ' . $code );
	gm_check( false !== strpos( $data['html'] ?? '', 'lang="' . array( 'en' => 'en-US', 'fr' => 'fr-FR', 'ar' => 'ar' )[ $code ] . '"' ) && false !== strpos( $data['html'] ?? '', 'dir="' . ( 'ar' === $code ? 'rtl' : 'ltr' ) . '"' ), 'Placement language and direction follow its context independently of the document: ' . $code );
	$wrong = 'fr' === $code ? 'en' : 'fr';
	gm_check( false === strpos( $data['html'] ?? '', 'GM catalogue ' . $wrong ) && false === strpos( $data['html'] ?? '', 'GM language ' . $wrong ), 'REST cards and controls omit foreign language: ' . $code );
	gm_check( 400 === gm_request( 'POST', $language_route, array( 'language' => Language_Context::sign( $context ), 'facets' => array( 'category' => array( $language_terms[ $wrong ] ) ) ) )->get_status(), 'Copied foreign-language filter is rejected without clearing constraints: ' . $code );
	if ( 'fr' === $code ) {
		$invalid_language_filter = gm_request( 'POST', $language_route, array( 'language' => Language_Context::sign( $context ), 'facets' => array( 'category' => array( $language_terms[ $wrong ] ) ) ) );
		gm_check( 'Filtres indisponibles. Actualisez la page.' === ( $invalid_language_filter->get_data()['message'] ?? '' ) && 'en_US' === get_locale(), 'Signed-language REST validation errors use and then restore the target locale' );
	}
	if ( class_exists( '\GridMasterPro\Facets\Facet_Recounter' ) ) {
		$recount = \GridMasterPro\Facets\Facet_Recounter::compute_counts( $language_config, array( 'language' => $context ) );
		gm_check( array( (int) $language_terms[ $code ] => 1 ) === ( $recount['counts']['category'] ?? null ), 'Pro recount cache partitions current language: ' . $code );
	}
}
gm_check( $original_language_config === \GridMaster\Storage\Grid_Repository::get( $language_grid )->config, 'Runtime language never rewrites saved grid configuration' );
gm_check( 400 === gm_request( 'POST', $language_route, array( 'language' => $french ) )->get_status(), 'Public client cannot select even a configured language without server-issued integrity' );
$signed_language = Language_Context::sign( $french );
$tampered_language = $signed_language;
$tampered_language['code'] = 'ar';
gm_check( is_wp_error( Language_Context::verify( $tampered_language ) ), 'Changing the signed language is rejected' );
$tampered_language = $signed_language;
$tampered_language['_expires'] = time() - 1;
gm_check( is_wp_error( Language_Context::verify( $tampered_language ) ), 'Expired language transport requires page refresh' );
$language_user = get_current_user_id();
wp_set_current_user( $admin );
$manager_language = Language_Context::sign( $french );
wp_set_current_user( 0 );
gm_check( is_wp_error( Language_Context::verify( $manager_language ) ), 'Manager language token cannot be replayed by a guest to expose hidden-language previews' );
wp_set_current_user( $language_user );

if ( class_exists( '\GridMasterPro\Query\Pro_Query' ) ) {
	update_post_meta( $language_posts['en'], '_sku', 'GM-LANGUAGE-SKU' );
	update_post_meta( $language_posts['fr'], '_sku', 'GM-LANGUAGE-SKU' );
	$search_scopes = array();
	$search_capture = static function ( $query ) use ( &$search_scopes, $provider ) {
		if ( false !== strpos( wp_json_encode( $query->get( 'meta_query' ) ), '_sku' ) || 'GM-LANGUAGE-SKU' === $query->get( 's' ) ) {
			$search_scopes[] = array( $query->get( 'suppress_filters' ), 'polylang' === $provider ? $query->get( 'lang' ) : $GLOBALS['gm_language_current'] );
		}
	};
	add_action( 'pre_get_posts', $search_capture );
	$sku_query = Query_Builder::execute( array( 'post_type' => 'post', 'search_by_sku' => true ), array( 'language' => $french, 'search' => 'GM-LANGUAGE-SKU' ) );
	remove_action( 'pre_get_posts', $search_capture );
	gm_check( array( (int) $language_posts['fr'] ) === array_map( 'intval', wp_list_pluck( $sku_query->posts, 'ID' ) ) && array( array( false, 'fr' ), array( false, 'fr' ) ) === $search_scopes, 'Pro SKU and text candidate queries retain language before their bounded ID union' );
}

$GLOBALS['gm_language_current'] = 'fr';
$_GET = array( 'gm_search' => 'GM catalogue fr' );
$language_config['facets'][] = array( 'type' => 'search' );
$language_grid_url = \GridMaster\Storage\Grid_Repository::save( array( 'title' => 'Language URL fixture', 'config' => $language_config ) );
$initial = Grid_Renderer::render_grid( $language_grid_url );
gm_check( false !== strpos( $initial, 'data-url-hydrated="1"' ) && false !== strpos( $initial, 'GM catalogue fr' ), 'Initial language capture retains gm URL hydration' );
$_GET = array();
$GLOBALS['gm_language_current'] = 'en';
try {
	Language_Context::run( $french, static function () use ( $arabic ) {
		gm_check( 'fr' === Language_Context::resolve()['code'], 'Outer language scope is active' );
		gm_check( 'fr_FR' === get_locale(), 'Installed WordPress locale follows the server language scope' );
		Language_Context::run( $arabic, static function () { gm_check( 'ar' === Language_Context::resolve()['code'] && 'ar' === get_locale(), 'Nested language and locale scope is active' ); } );
		gm_check( 'fr' === Language_Context::resolve()['code'], 'Nested language scope restores the caller' );
		throw new RuntimeException( 'language-fixture-failure' );
	} );
} catch ( RuntimeException $error ) {
	if ( 'language-fixture-failure' !== $error->getMessage() ) { throw $error; }
}
gm_check( 'en' === Language_Context::resolve()['code'] && 'en' === $GLOBALS['gm_language_current'] && array() === $GLOBALS['gm_language_stack'], 'Exceptions restore vendor globals and GridMaster context without leaking a WPML scope' );
gm_check( 'en_US' === get_locale() && ! is_locale_switched(), 'Exceptions restore the native WordPress locale stack completely' );

$GLOBALS['gm_language_current'] = 'fr';
foreach ( array( 'gridmaster', 'am_post_grid', 'asr_ajax' ) as $alias ) {
	$legacy_html = do_shortcode( '[' . $alias . ' show_filter="yes" posts_per_page="3"]' );
	gm_check( false !== strpos( $legacy_html, 'GM catalogue fr' ) && false === strpos( $legacy_html, 'GM catalogue en' ) && false !== strpos( $legacy_html, 'GM language fr' ) && false === strpos( $legacy_html, 'GM language en' ), 'Legacy alias initial cards/terms retain language: ' . $alias );
}
preg_match( "/data-am_ajax_post_grid='([^']+)'/", $legacy_html, $legacy_match );
$legacy_plan = json_decode( html_entity_decode( $legacy_match[1] ?? '', ENT_QUOTES, 'UTF-8' ), true );
gm_check( $french === Language_Context::verify( $legacy_plan['_gm_language'] ?? null ), 'Legacy public attributes carry the server language inside their integrity signature' );
parse_str( http_build_query( $legacy_plan ), $legacy_form );
$GLOBALS['gm_language_current'] = 'en';
gm_check( true === \GridMaster\Engine\Runtime_Policy::validate_legacy_request( $legacy_form, array( 'tax_input' => array( 'category' => array( $language_terms['fr'] ) ) ), '-1', '1' ), 'Legacy signed language survives native jQuery form transport' );
$legacy_query_html = \GridMaster\Shortcode::init()->render_grid( \GridMaster\Shortcode::init()->get_args_from_atts( $legacy_form ) );
gm_check( false !== strpos( $legacy_query_html, 'GM catalogue fr' ) && false === strpos( $legacy_query_html, 'GM catalogue en' ) && 'en' === $GLOBALS['gm_language_current'], 'Legacy AJAX render pipeline uses signed language then restores request context' );
$legacy_form['_gm_language']['code'] = 'ar';
gm_check( is_wp_error( \GridMaster\Engine\Runtime_Policy::validate_legacy_request( $legacy_form, array(), '-1', '1' ) ), 'Legacy client cannot replace the signed language' );
$old_plan = $legacy_plan;
unset( $old_plan['_gm_language'] );
$old_plan = \GridMaster\Engine\Runtime_Policy::sign_legacy_attributes( $old_plan );
gm_check( is_wp_error( \GridMaster\Engine\Runtime_Policy::validate_legacy_request( $old_plan, array(), '-1', '1' ) ), 'Cached legacy plan without language requires refresh when a dependency is active' );
gm_check( is_wp_error( \GridMaster\Engine\Runtime_Policy::validate_legacy_request( $legacy_plan, array( 'tax_input' => array( 'category' => array( $language_terms['en'] ) ) ), '-1', '1' ) ), 'Legacy foreign-language runtime term is rejected' );
require __DIR__ . '/language-mapping-fixtures.php';
require __DIR__ . '/language-label-fixtures.php';
// Failure injection is confined to the vendor API models, not arbitrary WP callbacks.
$safe_language_call = static function ( $callback, $message ) {
	try { $result = $callback(); gm_check( true, $message ); return $result; }
	catch ( Throwable $error ) { gm_check( false, $message ); return null; }
};
$failure_token = Language_Context::sign( $french );
foreach ( array( 'list', 'current' ) as $operation ) {
	$GLOBALS['gm_language_api_failure'] = $operation;
	$resolved = $safe_language_call( static function () use ( $french ) { return Language_Context::resolve( $french ); }, 'Vendor discovery exception is contained: ' . $operation );
	gm_check( is_wp_error( $resolved ) && false === strpos( wp_json_encode( $resolved ), 'LANGUAGE_VENDOR_SECRET' ), 'Vendor discovery failure is redacted and unavailable: ' . $operation );
	$response = $safe_language_call( static function () use ( $language_route, $failure_token ) { return gm_request( 'POST', $language_route, array( 'language' => $failure_token ) ); }, 'REST discovery failure does not throw: ' . $operation );
	gm_check( $response instanceof WP_REST_Response && 400 === $response->get_status() && false === strpos( wp_json_encode( $response->get_data() ), 'LANGUAGE_VENDOR_SECRET' ), 'REST discovery failure is an honest redacted language error: ' . $operation );
}
unset( $GLOBALS['gm_language_api_failure'] );
$GLOBALS['gm_language_api_failure'] = 'direction';
$direction_fallback = Language_Context::html_attributes( $arabic );
gm_check( 'ar' === ( $direction_fallback['lang'] ?? null ) && ! isset( $direction_fallback['dir'] ), 'Optional vendor direction failure retains language and inherits host direction safely' );
unset( $GLOBALS['gm_language_api_failure'] );
foreach ( array( 'post_type', 'post', 'taxonomy', 'term' ) as $operation ) {
	wp_cache_set_posts_last_changed();
	wp_cache_set_terms_last_changed();
	$failure_query = array( 'post_type' => 'post', 'post__in' => (string) $language_posts['en'] );
	if ( in_array( $operation, array( 'taxonomy', 'term' ), true ) ) { $failure_query['tax_query'] = array( array( 'taxonomy' => 'category', 'terms' => array( $language_terms['en'] ) ) ); }
	$GLOBALS['gm_language_api_failure'] = $operation;
	$args = $safe_language_call( static function () use ( $failure_query, $french ) { return Query_Builder::build_args( $failure_query, array( 'language' => $french ) ); }, 'Vendor identity-mapping exception is contained: ' . $operation );
	gm_check( array( 0 ) === ( $args['post__in'] ?? null ) && ! empty( $args['_gm_language_mapping_failed'] ), 'Failed identity mapping retains the empty sentinel and unavailable marker: ' . $operation );
	$scope = $safe_language_call( static function () use ( $failure_query, $french ) { return Query_Builder::matching_ids_sql( $failure_query, array( 'language' => $french ) ); }, 'Aggregate identity failure does not throw: ' . $operation );
	gm_check( null === $scope, 'Failed identity mapping cannot compile an unscoped or false-zero aggregate: ' . $operation );
	if ( in_array( $operation, array( 'taxonomy', 'term' ), true ) ) {
		$accepted = $safe_language_call( static function () use ( $language_terms, $french ) { return Language_Context::accepts_term( $language_terms['fr'], 'category', $french ); }, 'Vendor term validation exception is contained: ' . $operation );
		gm_check( false === $accepted, 'Failed native term authorization never accepts an unverified term: ' . $operation );
	}
	unset( $GLOBALS['gm_language_api_failure'] );
	$recovered = Query_Builder::execute( $failure_query, array( 'language' => $french ) );
	gm_check( array( (int) $language_posts['fr'] ) === array_map( 'intval', wp_list_pluck( $recovered->posts, 'ID' ) ), 'Transient native mapping failures do not poison request memoization: ' . $operation );
}
remove_filter( 'posts_where', $post_filter, 10 );
remove_filter( 'get_terms', $term_filter, 10 );
remove_filter( 'gettext', $locale_messages, 10 );
remove_filter( 'locale', array( $GLOBALS['wp_locale_switcher'], 'filter_locale' ) );
remove_filter( 'determine_locale', array( $GLOBALS['wp_locale_switcher'], 'filter_locale' ) );
$GLOBALS['wp_locale_switcher'] = $original_locale_switcher;
if ( 'wpml' === $provider ) {
	$callback_calls = 0;
	foreach ( array( 'throw', 'mismatch' ) as $entry_failure ) {
		$failed_entry = static function ( $code ) use ( $entry_failure ) {
			if ( 'fr' === $code ) {
				if ( 'mismatch' === $entry_failure ) { $GLOBALS['gm_language_current'] = 'ar'; }
				else { throw new RuntimeException( 'LANGUAGE_SWITCH_VENDOR_SECRET' ); }
			}
		};
		add_action( 'wpml_switch_language', $failed_entry, 20 );
		$switched = $safe_language_call( static function () use ( $french, &$callback_calls ) { return Language_Context::run( $french, static function () use ( &$callback_calls ) { ++$callback_calls; return 'SHOULD_NOT_RENDER'; } ); }, 'Failed vendor scope entry is contained' );
		remove_action( 'wpml_switch_language', $failed_entry, 20 );
		gm_check( is_wp_error( $switched ) && 0 === $callback_calls && false === strpos( wp_json_encode( $switched ), 'VENDOR_SECRET' ), 'Failed vendor switch never executes catalogue callbacks or exposes diagnostics' );
		gm_check( 'en' === $GLOBALS['gm_language_current'] && array() === $GLOBALS['gm_language_stack'] && $english === Language_Context::resolve(), 'A failed entry still restores the prior vendor and GridMaster scope' );
		gm_check( 1 === Query_Builder::execute( array( 'post_type' => 'post', 'post__in' => (string) $language_posts['en'] ), array( 'language' => $french ) )->post_count, 'A successful restoration permits later language queries to recover' );
	}
	$lookup_calls = 0;
	$failed_prior_lookup = static function ( $code ) use ( &$lookup_calls ) { if ( 2 === ++$lookup_calls ) { throw new RuntimeException( 'LANGUAGE_PRIOR_VENDOR_SECRET' ); } return $code; };
	add_filter( 'wpml_current_language', $failed_prior_lookup, 20 );
	$prior = $safe_language_call( static function () use ( $french, &$callback_calls ) { return Language_Context::run( $french, static function () use ( &$callback_calls ) { ++$callback_calls; } ); }, 'Prior vendor-language lookup failure is contained before switching' );
	remove_filter( 'wpml_current_language', $failed_prior_lookup, 20 );
	gm_check( is_wp_error( $prior ) && 0 === $callback_calls && $english === Language_Context::resolve(), 'Failed prior lookup leaves a usable unchanged request scope' );
	$failed_restore = static function ( $code ) {
		if ( null === $code || 'en' === $code ) {
			if ( 'mismatch' === getenv( 'GM_TEST_LANGUAGE_SCOPE_FAILURE' ) ) { $GLOBALS['gm_language_current'] = 'ar'; }
			else { throw new RuntimeException( 'LANGUAGE_RESTORE_VENDOR_SECRET' ); }
		}
	};
	add_action( 'wpml_switch_language', $failed_restore, 20 );
	$closed = $safe_language_call( static function () use ( $french ) { return Language_Context::run( $french, static function () { return 'UNCERTAIN_SCOPE_HTML'; } ); }, 'Failed vendor scope restoration is contained' );
	remove_action( 'wpml_switch_language', $failed_restore, 20 );
	gm_check( is_wp_error( $closed ) && false === strpos( wp_json_encode( $closed ), 'VENDOR_SECRET' ) && false === strpos( wp_json_encode( $closed ), 'UNCERTAIN_SCOPE_HTML' ), 'Unconfirmed restoration never publishes the rendered callback result' );
	gm_check( is_wp_error( Language_Context::resolve() ) && is_wp_error( Language_Context::resolve( $english ) ), 'An unconfirmed vendor restoration poisons only this request’s later language scopes' );
	gm_check( null === Query_Builder::matching_ids_sql( array( 'post_type' => 'post' ), array( 'language' => $english ) ), 'Unconfirmed vendor context cannot compile later aggregate SQL' );
	$after_failure = gm_request( 'POST', $language_route, array( 'language' => $failure_token ) );
	gm_check( 400 === $after_failure->get_status() && false === strpos( wp_json_encode( $after_failure->get_data() ), 'GM catalogue' ), 'Later public requests in the same backend process fail closed after uncertain restoration' );
	$after_html = Grid_Renderer::render_grid( $language_grid );
	gm_check( false !== strpos( $after_html, 'role="alert"' ) && false === strpos( $after_html, 'GM catalogue' ), 'Later initial placements render a redacted unavailable state after uncertain restoration' );
	$after_callback = Language_Context::run( $english, static function () use ( &$callback_calls ) { ++$callback_calls; } );
	gm_check( is_wp_error( $after_callback ) && 0 === $callback_calls, 'Poisoned context never executes later trusted callbacks' );
	if ( class_exists( '\GridMasterPro\Facets\Facet_Recounter' ) ) {
		$queries_before = $wpdb->num_queries;
		$after_counts = \GridMasterPro\Facets\Facet_Recounter::compute_counts( $language_config, array( 'language' => $english ) );
		gm_check( array() === $after_counts['counts'] && in_array( 'category', $after_counts['unavailable'] ?? array(), true ) && $queries_before === $wpdb->num_queries, 'Uncertain vendor scope produces unavailable Pro counts without catalogue SQL' );
	}
}
printf( "Language API doubles: %s / restore %s (not vendor certification).\n", getenv( 'GM_TEST_LANGUAGE' ), getenv( 'GM_TEST_LANGUAGE_SCOPE_FAILURE' ) ?: 'throw' );
