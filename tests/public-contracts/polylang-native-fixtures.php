<?php
/** Pinned native Polylang; all vendor storage belongs to this runner's random database. */
if ( ! defined( 'ABSPATH' ) || 'cli' !== PHP_SAPI ) { exit( 1 ); }

use GridMaster\Integrations\Language_Context;
use GridMaster\Integrations\Language_Config;
use GridMaster\Engine\Query_Builder;
use GridMaster\Storage\Grid_Repository;

$package = realpath( getenv( 'GM_TEST_POLYLANG_NATIVE' ) ?: '' );
if ( ! $package || 0 !== strpos( $package, realpath( __DIR__ ) . '/.native-polylang-' ) || '/polylang/polylang.php' !== substr( $package, -strlen( '/polylang/polylang.php' ) ) ) { throw new RuntimeException( 'Invalid temporary native Polylang fixture path.' ); }
add_filter( 'pre_http_request', static function () { return new WP_Error( 'fixture_http_blocked' ); } );
$_SERVER['REQUEST_URI'] = '/';
// Dependencies load after wp-settings in this harness; reproduce only their missed startup phase.
// Seed through the real model before native startup checks for configured languages.
require $package;
class GM_Native_Language_Model extends PLL_Model {
	public function __construct( $options ) {
		parent::__construct( $options );
		$this->set_languages_ready();
		foreach ( array( 'en_US', 'fr_FR', 'ar' ) as $locale ) {
			$language = $this->add_language( array( 'locale' => $locale, 'no_default_cat' => true ) );
			gm_check( $language instanceof PLL_Language, 'Native model creates fixture language: ' . $locale );
		}
	}
}
$native_context = 'rest' === getenv( 'GM_TEST_POLYLANG_CONTEXT' ) ? 'PLL_REST_Request' : 'PLL_Frontend';
$choose_context = static function () use ( $native_context ) { return $native_context; };
$choose_model = static function () { return GM_Native_Language_Model::class; };
add_filter( 'pll_context', $choose_context );
add_filter( 'pll_model', $choose_model );
foreach ( $GLOBALS['wp_filter']['plugins_loaded']->callbacks[1] ?? array() as $callback ) {
	if ( is_array( $callback['function'] ) && $callback['function'][0] instanceof Polylang ) { $callback['function'][0]->init(); break; }
}
remove_filter( 'pll_context', $choose_context );
remove_filter( 'pll_model', $choose_model );
gm_check( PLL() instanceof $native_context, 'Native Polylang request context bootstrapped: ' . $native_context );
PLL()->curlang = PLL()->model->get_language( 'en' );
if ( 'PLL_Frontend' === $native_context ) { do_action( 'pll_language_defined', 'en', PLL()->curlang ); }
$contexts = array();
$posts = array();
$terms = array();
foreach ( array( 'en', 'fr', 'ar' ) as $code ) {
	$contexts[ $code ] = array( 'provider' => 'polylang', 'code' => $code );
	$terms[ $code ] = wp_insert_term( 'Native topic ' . $code, 'category' )['term_id'];
	pll_set_term_language( $terms[ $code ], $code );
	$posts[ $code ] = wp_insert_post( array( 'post_title' => 'Native catalogue ' . $code, 'post_status' => 'publish' ) );
	pll_set_post_language( $posts[ $code ], $code );
	wp_set_post_terms( $posts[ $code ], array( $terms[ $code ] ), 'category' );
}
pll_save_post_translations( $posts );
pll_save_term_translations( $terms );
gm_check( $contexts['en'] === Language_Context::resolve(), 'Native current language takes precedence over WPML compatibility hooks' );
gm_check( is_wp_error( Language_Context::resolve( array( 'provider' => 'polylang', 'code' => 'zz' ) ) ), 'Native configured-language list rejects unknown language' );
gm_check( is_wp_error( Language_Context::resolve( array( 'provider' => 'polylang', 'code' => 'all' ) ) ), 'Native broad language request rejected' );
$config = Grid_Repository::default_config();
$config['query']['post_type'] = 'post';
$config['query']['post__in'] = implode( ',', $posts );
$config['facets'] = array( array( 'type' => 'taxonomy-tabs', 'taxonomy' => 'category', 'heading' => 'Native topics' ) );
wp_set_current_user( $admin );
$native_grid = Grid_Repository::save( array( 'title' => 'Native languages', 'config' => $config ) );
wp_set_current_user( 0 );
$stored = Grid_Repository::get( $native_grid )->config;
$registered = get_option( 'polylang_wpml_strings', array() );
gm_check( in_array( 'Native topics', wp_list_pluck( $registered, 'string' ), true ), 'Manager save persists authored heading through native string-registration bridge' );
$translations = new PLL_MO();
$translations->add_entry( $translations->make_entry( 'Native topics', 'Sujets natifs' ) );
$translations->export_to_db( PLL()->model->get_language( 'fr' ) );
foreach ( $contexts as $code => $context ) {
	$result = Query_Builder::execute( $config['query'], array( 'language' => $context ) );
	gm_check( array( $posts[ $code ] ) === array_map( 'intval', wp_list_pluck( $result->posts, 'ID' ) ), 'Native post query filters and maps saved IDs: ' . $code );
	$scope = Query_Builder::matching_ids_sql( $config['query'], array( 'language' => $context ) );
	$counts = \GridMaster\Facets\Term_Options::count_scope( $scope, 'category', array( 'runtime' => array( 'language' => $context ) ) );
	gm_check( array( (int) $terms[ $code ] => 1 ) === array_filter( (array) $counts ), 'Native language taxonomy constrains aggregate SQL: ' . $code );
	$options = \GridMaster\Facets\Term_Options::get( array( 'grid_config' => $config ), array( 'language' => $context ), array( 'taxonomy' => 'category', 'hide_empty' => false ) );
	gm_check( ! is_wp_error( $options ) && in_array( (int) $terms[ $code ], array_map( 'intval', wp_list_pluck( $options, 'term_id' ) ), true ) && ! array_intersect( array_diff( $terms, array( $terms[ $code ] ) ), wp_list_pluck( $options, 'term_id' ) ), 'Native term options retain only the placement language: ' . $code );
	$copy = $config;
	$copy['query']['post__in'] = (string) $posts['en'];
	$copy['facets'][0]['include_terms'] = array( $terms['en'] );
	$mapped = Language_Config::config( $copy, $context );
	gm_check( array( $terms[ $code ] ) === ( $mapped['facets'][0]['include_terms'] ?? null ), 'Native saved facet allowlist maps translations: ' . $code );
	$restricted = Query_Builder::execute( $copy['query'], array( 'language' => $context ) );
	gm_check( array( $posts[ $code ] ) === array_map( 'intval', wp_list_pluck( $restricted->posts, 'ID' ) ), 'Native source-language inclusion maps without widening: ' . $code );
	$response = gm_request( 'POST', '/gridmaster/v2/grids/' . $native_grid . '/render', array( 'language' => Language_Context::sign( $context ) ) );
	$html = $response->get_data()['html'] ?? '';
	gm_check( 200 === $response->get_status() && false !== strpos( $html, 'Native catalogue ' . $code ), 'Native REST renders target-language card: ' . $code );
	gm_check( false !== strpos( $html, 'lang="' . array( 'en' => 'en-US', 'fr' => 'fr-FR', 'ar' => 'ar' )[ $code ] . '"' ) && false !== strpos( $html, 'dir="' . ( 'ar' === $code ? 'rtl' : 'ltr' ) . '"' ), 'Native placement language and direction need no installed locale pack: ' . $code );
	gm_check( false !== strpos( $html, 'fr' === $code ? 'Sujets natifs' : 'Native topics' ), 'Native string translation uses placement language: ' . $code );
	foreach ( array_diff( array_keys( $contexts ), array( $code ) ) as $foreign ) {
		gm_check( false === strpos( $html, 'Native catalogue ' . $foreign ) && false === strpos( $html, 'Native topic ' . $foreign ), 'Native REST excludes foreign cards and options: ' . $code . '/' . $foreign );
	}
	$foreign = 'fr' === $code ? 'en' : 'fr';
	gm_check( 400 === gm_request( 'POST', '/gridmaster/v2/grids/' . $native_grid . '/render', array( 'language' => Language_Context::sign( $context ), 'facets' => array( 'category' => array( $terms[ $foreign ] ) ) ) )->get_status(), 'Native foreign-language runtime term is rejected: ' . $code );
	if ( class_exists( '\GridMasterPro\Facets\Facet_Recounter' ) ) {
		$counts = \GridMasterPro\Facets\Facet_Recounter::compute_counts( $config, array( 'language' => $context ) );
		gm_check( array( (int) $terms[ $code ] => 1 ) === array_filter( $counts['counts']['category'] ?? array() ), 'Native paired recount partitions language: ' . $code );
	}
}
gm_check( $stored === Grid_Repository::get( $native_grid )->config, 'Native public language reads leave stored definition intact' );
gm_check( $registered === get_option( 'polylang_wpml_strings', array() ), 'Native public reads never register strings' );
gm_check( 'en' === pll_current_language(), 'Native explicit queries leave vendor current language unchanged' );
$untranslated = wp_insert_post( array( 'post_title' => 'Untranslated native inclusion', 'post_status' => 'publish' ) );
pll_set_post_language( $untranslated, 'en' );
gm_check( 0 === Query_Builder::execute( array( 'post_type' => 'post', 'post__in' => (string) $untranslated ), array( 'language' => $contexts['fr'] ) )->post_count, 'Native missing inclusion never becomes an unrestricted target-language query' );
$collision = array( 'post_type' => 'post', 'post__in' => $posts['en'] . ',' . $posts['fr'], 'post__not_in' => (string) $posts['en'] );
gm_check( 0 === Query_Builder::execute( $collision, array( 'language' => $contexts['fr'] ) )->post_count, 'Native translated identity collisions cannot erase an exclusion' );
$untranslated_term = wp_insert_term( 'Untranslated native conjunct', 'category' )['term_id'];
pll_set_term_language( $untranslated_term, 'en' );
$conjunct = array( 'post_type' => 'post', 'tax_query' => array( array( 'taxonomy' => 'category', 'terms' => array( $terms['en'], $untranslated_term ), 'operator' => 'AND' ) ) );
gm_check( 0 === Query_Builder::execute( $conjunct, array( 'language' => $contexts['fr'] ) )->post_count, 'Native missing AND translation cannot widen a saved taxonomy restriction' );
foreach ( array( 'private', 'password' ) as $visibility ) {
	$hidden = wp_insert_post( array( 'post_title' => 'NATIVE_LANGUAGE_PRIVATE_SECRET', 'post_status' => 'private' === $visibility ? 'private' : 'publish', 'post_password' => 'password' === $visibility ? 'secret' : '' ) );
	pll_set_post_language( $hidden, 'fr' );
	wp_set_post_terms( $hidden, array( $terms['fr'] ), 'category' );
}
foreach ( array( 0, $admin ) as $viewer ) {
	wp_set_current_user( $viewer );
	$visible = Query_Builder::execute( array( 'post_type' => 'post' ), array( 'language' => $contexts['fr'] ) );
	gm_check( array( $posts['fr'] ) === array_map( 'intval', wp_list_pluck( $visible->posts, 'ID' ) ), 'Native language never authorizes protected public cards, viewer: ' . $viewer );
}
wp_set_current_user( 0 );
foreach ( array( 'gridmaster', 'am_post_grid', 'asr_ajax' ) as $alias ) {
	$legacy = Language_Context::run( $contexts['fr'], static function () use ( $alias ) { return do_shortcode( '[' . $alias . ' show_filter="yes" posts_per_page="10"]' ); } );
	gm_check( false !== strpos( $legacy, 'Native catalogue fr' ) && false === strpos( $legacy, 'Native catalogue en' ) && false === strpos( $legacy, 'Native catalogue ar' ) && false === strpos( $legacy, 'NATIVE_LANGUAGE_PRIVATE_SECRET' ), 'Native legacy alias uses scoped public content: ' . $alias );
	preg_match( "/data-am_ajax_post_grid='([^']+)'/", $legacy, $legacy_match );
	$plan = json_decode( html_entity_decode( $legacy_match[1] ?? '', ENT_QUOTES, 'UTF-8' ), true );
	gm_check( $contexts['fr'] === Language_Context::verify( $plan['_gm_language'] ?? null ), 'Native legacy alias retains server-issued French integrity: ' . $alias );
}
$before_scope = get_locale();
try {
	Language_Context::run( $contexts['fr'], static function () use ( $contexts ) {
		Language_Context::run( $contexts['ar'], static function () { throw new RuntimeException( 'native-scope-fixture' ); } );
	} );
} catch ( RuntimeException $error ) { if ( 'native-scope-fixture' !== $error->getMessage() ) { throw $error; } }
gm_check( 'en' === pll_current_language() && $before_scope === get_locale() && $contexts['en'] === Language_Context::resolve(), 'Native nested exceptional scopes restore language/locale without mutating Polylang globals' );
$artifact = getenv( 'GM_TEST_LANGUAGE_BROWSER_FIXTURE' );
if ( 'paired' === ( $_SERVER['argv'][1] ?? '' ) && $artifact && 'languages.json' === basename( $artifact ) && realpath( dirname( $artifact ) ) === dirname( dirname( $package ) ) ) {
	foreach ( array( 'fr', 'ar' ) as $code ) {
		$second = wp_insert_post( array( 'post_title' => 'Native second ' . $code, 'post_status' => 'publish' ) );
		pll_set_post_language( $second, $code );
		wp_set_post_terms( $second, array( $terms[ $code ] ), 'category' );
	}
	$browser_config = $config;
	$browser_config['query']['post__in'] = '';
	$browser_config['query']['posts_per_page'] = 1;
	$browser_config['query']['orderby'] = 'ID';
	$browser_config['query']['order'] = 'ASC';
	$browser_config['facets'][] = array( 'type' => 'search', 'placeholder' => 'Search native catalogue' );
	$browser_config['facets'][] = array( 'type' => 'reset' );
	$browser_config['pagination']['type'] = 'numbered';
	$browser_grid = Grid_Repository::save( array( 'title' => 'Native language browser fixture', 'config' => $browser_config ) );
	$browser_html = '';
	$browser_responses = array();
	$browser_contexts = array();
	foreach ( array( 'fr', 'ar' ) as $code ) {
		$placement = \GridMaster\Engine\Grid_Renderer::render_grid( $browser_grid, array( 'language' => $contexts[ $code ] ) );
		$browser_html .= $placement;
		preg_match( '/data-language="([^"]+)"/', $placement, $language_attribute );
		$browser_contexts[ $code ] = json_decode( html_entity_decode( $language_attribute[1] ?? '', ENT_QUOTES, 'UTF-8' ), true );
		gm_check( $contexts[ $code ] === Language_Context::verify( $browser_contexts[ $code ] ), 'Native browser uses the exact placement-issued language token: ' . $code );
		foreach ( array( '', 'second', 'missing' ) as $search ) { foreach ( array( 1, 2 ) as $page_number ) {
			$response = gm_request( 'POST', '/gridmaster/v2/grids/' . $browser_grid . '/render', array( 'language' => $browser_contexts[ $code ], 'search' => $search, 'page' => $page_number ) );
			gm_check( 200 === $response->get_status(), 'Native language browser response snapshot: ' . $code . '/' . $search . '/' . $page_number );
			$browser_responses[ $code . '|' . $search . '|' . $page_number ] = $response->get_data();
		} }
	}
	file_put_contents( $artifact, wp_json_encode( array( 'html' => $browser_html, 'responses' => $browser_responses, 'contexts' => $browser_contexts ) ) );
}
printf( "Native Polylang %s / %s: backend contract fixture, no owner activation.\n", POLYLANG_VERSION, $native_context );
