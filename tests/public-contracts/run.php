<?php
/** Real WordPress contract tests; only the random database created here is written. */
if ( 'cli' !== PHP_SAPI || ! getenv( 'GM_TEST_CORE' ) ) {
	exit( 1 );
}
mysqli_report( MYSQLI_REPORT_OFF );
$source_db = getenv( 'GM_TEST_DB_NAME' );
$source_prefix = getenv( 'GM_TEST_TABLE_PREFIX' );
if ( ! preg_match( '/^[a-zA-Z0-9_]+$/', $source_prefix ) ) { exit( 1 ); }
$hosts = array( getenv( 'GM_TEST_DB_HOST' ) );
foreach ( json_decode( getenv( 'GM_TEST_SOCKETS' ) ?: '[]', true ) as $socket ) {
	$hosts[] = 'localhost:' . $socket;
}
$connection = null;
foreach ( $hosts as $host ) {
	$parts = explode( ':', $host, 2 );
	$socket = isset( $parts[1] ) && '/' === substr( $parts[1], 0, 1 ) ? $parts[1] : null;
	$port = isset( $parts[1] ) && is_numeric( $parts[1] ) ? (int) $parts[1] : 3306;
	$candidate = @new mysqli( $parts[0], getenv( 'GM_TEST_DB_USER' ), getenv( 'GM_TEST_DB_PASSWORD' ), $source_db, $port, $socket );
	if ( ! $candidate->connect_errno ) {
		$source_home = $candidate->query( "SELECT option_value FROM {$source_prefix}options WHERE option_name = 'home' LIMIT 1" );
		$source_home = $source_home ? $source_home->fetch_row()[0] : '';
		$normalize_home = static function ( $url ) { return rtrim( preg_replace( '~^https?://~', '', $url ), '/' ); };
		if ( $normalize_home( $source_home ) !== $normalize_home( getenv( 'GM_TEST_EXPECT_HOME' ) ) ) {
			$candidate->close();
			continue;
		}
		$connection = $candidate;
		$test_host = $host;
		break;
	}
}
if ( ! $connection ) {
	fwrite( STDERR, "No matching local site database connection; no tests run.\n" );
	exit( 1 );
}
$database = 'gm_contract_' . bin2hex( random_bytes( 8 ) );
if ( $database === $source_db || ! $connection->query( "CREATE DATABASE `$database` CHARACTER SET utf8mb4" ) ) {
	fwrite( STDERR, "Could not create disposable database; no tests run.\n" );
	exit( 1 );
}
register_shutdown_function( function () use ( $connection, $database ) {
	// Append cleanup after WordPress/plugin shutdown callbacks registered during boot.
	register_shutdown_function( function () use ( $connection, $database ) {
		if ( ! $connection->query( "DROP DATABASE `$database`" ) ) {
			fwrite( STDERR, "Cleanup failed for disposable database $database\n" );
			exit( 1 );
		}
	} );
} );
define( 'ABSPATH', rtrim( getenv( 'GM_TEST_CORE' ), '/' ) . '/' );
define( 'DB_NAME', $database );
define( 'DB_USER', getenv( 'GM_TEST_DB_USER' ) );
define( 'DB_PASSWORD', getenv( 'GM_TEST_DB_PASSWORD' ) );
define( 'DB_HOST', $test_host );
define( 'DB_CHARSET', 'utf8mb4' );
define( 'DB_COLLATE', '' );
// Never load owner-site cache/database/MU drop-ins or write to its content tree.
define( 'WP_CONTENT_DIR', __DIR__ . '/no-content' );
define( 'WP_PLUGIN_DIR', dirname( __DIR__, 3 ) );
define( 'WPMU_PLUGIN_DIR', __DIR__ . '/no-mu-plugins' );
define( 'WP_INSTALLING', true );
define( 'WP_USE_THEMES', false );
define( 'DISABLE_WP_CRON', true );
define( 'WP_HTTP_BLOCK_EXTERNAL', true );
define( 'WP_HOME', 'http://gridmaster-contract.invalid' );
define( 'WP_SITEURL', WP_HOME );
define( 'AUTH_KEY', 'isolated-gridmaster-contract-fixtures' );
$table_prefix = 'gmtest_';
$_SERVER['HTTP_HOST'] = 'gridmaster-contract.invalid';
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['SERVER_PROTOCOL'] = 'HTTP/1.1';
require ABSPATH . 'wp-settings.php';
add_filter( 'pre_wp_mail', '__return_true' );
add_filter( 'flush_rewrite_rules_hard', '__return_false' );
require_once ABSPATH . 'wp-admin/includes/upgrade.php';
wp_install( 'GridMaster contract fixtures', 'gm_test_admin', 'nobody@example.invalid', false, '', bin2hex( random_bytes( 16 ) ) );
wp_installing( false );
if ( in_array( $argv[1] ?? '', array( 'woo-free', 'woo-paired' ), true ) ) {
	$woo_bootstrap = dirname( __DIR__, 3 ) . '/woocommerce/woocommerce.php';
	if ( ! is_file( $woo_bootstrap ) ) { fwrite( STDERR, "Existing WooCommerce checkout required; no dependency installed.\n" ); exit( 1 ); }
	add_filter( 'pre_http_request', static function () { return new WP_Error( 'fixture_http_blocked', 'No external HTTP in product fixtures' ); } );
	require $woo_bootstrap;
	update_option( 'woocommerce_version', WC_VERSION, false );
	update_option( 'woocommerce_db_version', WC_VERSION, false );
	WC_Install::create_tables();
	WC_Post_Types::register_taxonomies();
	WC_Post_Types::register_post_types();
	WC_Install::create_terms();
}
if ( 'native' === getenv( 'GM_TEST_EDD' ) ) {
	$edd_package = realpath( getenv( 'GM_TEST_EDD_NATIVE' ) ?: '' );
	if ( ! $edd_package || 0 !== strpos( $edd_package, realpath( __DIR__ ) . '/.native-edd-' ) || '/easy-digital-downloads/easy-digital-downloads.php' !== substr( $edd_package, -strlen( '/easy-digital-downloads/easy-digital-downloads.php' ) ) ) { fwrite( STDERR, "Invalid temporary native EDD fixture path.\n" ); exit( 1 ); }
	add_filter( 'pre_http_request', static function () { return new WP_Error( 'fixture_http_blocked', 'No external HTTP in native EDD fixtures' ); } );
	update_option( 'edd_settings', array( 'currency' => 'USD', 'currency_position' => 'before', 'decimal_separator' => '.', 'thousands_separator' => ',' ), false );
	require $edd_package;
	// Native EDD normally bootstraps on plugins_loaded priority 4, before this harness phase.
	Easy_Digital_Downloads::instance( $edd_package );
	edd_setup_components();
	// Native test/tool helper creates component tables only in the newly created database.
	edd_install_component_database_tables();
} elseif ( '1' === getenv( 'GM_TEST_EDD' ) ) { require __DIR__ . '/edd-api-doubles.php'; }
if ( 'native' === getenv( 'GM_TEST_WPJM' ) ) {
	$job_package = realpath( getenv( 'GM_TEST_WPJM_NATIVE' ) ?: '' );
	$job_fixture_root = realpath( __DIR__ );
	if ( ! $job_package || 0 !== strpos( $job_package, $job_fixture_root . '/.native-job-manager-' ) || '/wp-job-manager/wp-job-manager.php' !== substr( $job_package, -strlen( '/wp-job-manager/wp-job-manager.php' ) ) ) { fwrite( STDERR, "Invalid temporary native job fixture path.\n" ); exit( 1 ); }
	add_filter( 'pre_http_request', static function () { return new WP_Error( 'fixture_http_blocked', 'No external HTTP in native job fixtures' ); } );
	foreach ( array( 'job_manager_enable_categories' => 1, 'job_manager_enable_types' => 1, 'job_manager_enable_salary' => 1, 'job_manager_enable_salary_currency' => 1, 'job_manager_enable_salary_unit' => 1, 'job_manager_default_salary_currency' => 'USD', 'job_manager_default_salary_unit' => 'YEAR' ) as $key => $value ) { update_option( $key, $value, false ); }
	require $job_package;
	// This harness loads dependencies after wp-settings; reproduce the native template phase explicitly.
	WPJM()->include_template_functions();
} elseif ( '1' === getenv( 'GM_TEST_WPJM' ) ) { require __DIR__ . '/job-manager-api-doubles.php'; }
if ( getenv( 'GM_TEST_ADDONS_FIXTURE' ) ) {
	$addon_mode = getenv( 'GM_TEST_ADDONS_FIXTURE' );
	$addon_settings = 'malformed' === $addon_mode ? array( 'schema_version' => 999, 'addons' => array() ) : array( 'schema_version' => 1, 'addons' => 'off' === $addon_mode ? array() : array( $addon_mode => true ) );
	update_option( 'gridmaster_addons', $addon_settings, false );
}
if ( 'pro-only' === ( $argv[1] ?? '' ) ) {
	require dirname( __DIR__, 2 ) . '/docs/examples/post-backed-source.php';
	\Acme\GridMasterLibrary\register_source();
	require dirname( __DIR__, 3 ) . '/gridmaster-pro/gridmaster.php';
	GridMasterProPlugin()->init_plugin();
	do_action( 'init' );
	$safe = ! class_exists( '\GridMaster\Engine\Query_Builder' ) && ! class_exists( '\GridMasterPro\Query\Pro_Query' );
	echo $safe ? "pro-only: dependency guard passed\n" : "pro-only: dependency guard FAILED\n";
	exit( $safe ? 0 : 1 );
}
if ( 'reverse' === ( $argv[1] ?? '' ) ) {
	require dirname( __DIR__, 3 ) . '/gridmaster-pro/gridmaster.php';
	require dirname( __DIR__, 2 ) . '/ajax-filter-posts.php';
	do_action( 'plugins_loaded' );
} else {
	require dirname( __DIR__, 2 ) . '/ajax-filter-posts.php';
	grid_master_plugin()->init_plugin();
}
if ( in_array( $argv[1] ?? '', array( 'paired', 'woo-paired' ), true ) ) {
	require dirname( __DIR__, 3 ) . '/gridmaster-pro/gridmaster.php';
	GridMasterProPlugin()->init_plugin();
}
do_action( 'init' );
\GridMaster\DB_Migration::migrate();
$passed = 0;
$failed = 0;
function gm_check( $condition, $message ) {
	global $passed, $failed;
	if ( $condition ) {
		++$passed;
	} else {
		++$failed;
		fwrite( STDERR, "FAIL: $message\n" );
	}
}
if ( getenv( 'GM_TEST_ADDONS_FIXTURE' ) ) {
	require __DIR__ . '/addons-fixtures.php';
	printf( "%s addons/%s: %d passed, %d failed (disposable WordPress database)\n", $argv[1], getenv( 'GM_TEST_ADDONS_FIXTURE' ), $passed, $failed );
	exit( $failed ? 1 : 0 );
}
function gm_request( $method, $route, $params = array() ) {
	$request = new WP_REST_Request( $method, $route );
	if ( 'GET' === $method ) { $request->set_query_params( $params ); } else { $request->set_body_params( $params ); }
	return rest_do_request( $request );
}
if ( 'native' === getenv( 'GM_TEST_TUTOR' ) ) { require __DIR__ . '/tutor-native-bootstrap.php'; }
$admin = get_user_by( 'login', 'gm_test_admin' )->ID;
$editor = wp_insert_user( array( 'user_login' => 'gm_editor', 'user_pass' => 'fixture', 'role' => 'editor' ) );
$public = wp_insert_post( array( 'post_title' => 'Visible public fixture', 'post_status' => 'publish', 'post_type' => 'post' ) );
$private = wp_insert_post( array( 'post_title' => 'Hidden private fixture', 'post_status' => 'private', 'post_type' => 'post' ) );
$password = wp_insert_post( array( 'post_title' => 'Hidden password fixture', 'post_status' => 'publish', 'post_type' => 'post', 'post_password' => 'secret' ) );
$layout = \GridMaster\Storage\Layout_CPT::create_layout( 'Private definition', 'PRIVATE_LAYOUT_SECRET' );
foreach ( array( 0, $editor ) as $user ) {
	wp_set_current_user( $user );
	gm_check( gm_request( 'GET', '/wp/v2/gm-grid-layouts/' . $layout )->get_status() >= 400, "Role $user cannot read a private definition" );
	gm_check( gm_request( 'GET', '/wp/v2/gm-grid-layouts' )->get_status() >= 400, "Role $user cannot list private definitions" );
	gm_check( gm_request( 'POST', '/wp/v2/gm-grid-layouts/' . $layout, array( 'content' => 'replaced' ) )->get_status() >= 400, "Role $user cannot update a private definition" );
	gm_check( gm_request( 'POST', '/wp/v2/gm-grid-layouts', array( 'title' => 'Unauthorized layout', 'status' => 'publish' ) )->get_status() >= 400, "Role $user cannot create a private definition" );
	gm_check( gm_request( 'DELETE', '/wp/v2/gm-grid-layouts/' . $layout )->get_status() >= 400, "Role $user cannot delete a private definition" );
	gm_check( gm_request( 'GET', '/wp/v2/gm-grid-layouts/' . $layout . '/revisions' )->get_status() >= 400, "Role $user cannot read layout revisions" );
	gm_check( gm_request( 'GET', '/wp/v2/gm-grid-layouts/' . $layout . '/autosaves' )->get_status() >= 400, "Role $user cannot read layout autosaves" );
}
wp_set_current_user( $admin );
gm_check( 200 === gm_request( 'GET', '/wp/v2/gm-grid-layouts/' . $layout )->get_status(), 'Administrator can read definition' );
$query = \GridMaster\Engine\Query_Builder::execute( array( 'post_type' => 'post' ) );
gm_check( ! in_array( $password, wp_list_pluck( $query->posts, 'ID' ), true ), 'Password posts excluded even for admin public rendering' );
gm_check( in_array( $public, wp_list_pluck( $query->posts, 'ID' ), true ) && ! in_array( $private, wp_list_pluck( $query->posts, 'ID' ), true ), 'Public query universe' );
$unsafe_hook = function ( $args ) {
	$args['post_status'] = array( 'publish', 'private' );
	$args['post_type'] = 'gm_grid_layout';
	$args['posts_per_page'] = -1;
	$args['has_password'] = true;
	return $args;
};
add_filter( 'gridmaster_query_args', $unsafe_hook, 100 );
$args = \GridMaster\Engine\Query_Builder::build_args( array( 'post_type' => 'post', 'posts_per_page' => 3 ) );
gm_check( 'publish' === $args['post_status'] && 'post' === $args['post_type'] && false === $args['has_password'] && 3 === $args['posts_per_page'], 'Final public invariants survive extension arguments' );
remove_filter( 'gridmaster_query_args', $unsafe_hook, 100 );
$term = wp_insert_term( 'Allowed category', 'category' )['term_id'];
$other_term = wp_insert_term( 'Excluded category', 'category' )['term_id'];
wp_set_post_terms( $public, array( $term ), 'category' );
$password_term = wp_insert_term( 'PASSWORD_TERM_SECRET', 'category' )['term_id'];
wp_set_post_terms( $password, array( $password_term ), 'category' );
$term_facet = array( 'grid_config' => array( 'query' => array( 'post__in' => (string) $public ) ) );
$scoped_terms = \GridMaster\Facets\Term_Options::get( $term_facet, array(), array( 'taxonomy' => 'category' ) );
gm_check( ! is_wp_error( $scoped_terms ) && array( $term ) === wp_list_pluck( $scoped_terms, 'term_id' ) && 1 === $scoped_terms[0]->count, 'Initial options/counts exclude password and out-of-query posts' );
$selected_zero = \GridMaster\Facets\Term_Options::get( $term_facet, array( 'facets' => array( 'category' => array( $other_term ) ) ), array( 'taxonomy' => 'category' ) );
gm_check( in_array( $other_term, wp_list_pluck( $selected_zero, 'term_id' ), true ), 'Initial zero-count selection remains removable' );
$config = \GridMaster\Storage\Grid_Repository::default_config();
$config['layout']['filter_position'] = 'drawer';
$config['facets'] = array(
	array( 'type' => 'taxonomy-checkbox', 'taxonomy' => 'category', 'include_terms' => array( $term ) ),
	array( 'type' => 'taxonomy-dropdown', 'taxonomy' => 'category', 'heading' => 'Category', 'include_terms' => array( $term ) ),
	array( 'type' => 'taxonomy-radio', 'taxonomy' => 'category', 'include_terms' => array( $term ) ),
	array( 'type' => 'search' ),
);
$config['custom_code'] = array( 'css' => '{{GRID}} { color: inherit; }', 'js' => 'gridEl.dataset.fixture = "yes";' );
$grid = \GridMaster\Storage\Grid_Repository::save( array( 'title' => 'Contract fixture', 'config' => $config ) );
gm_check( is_int( $grid ) && $grid > 0, 'Saved grid fixture' );
$sources = \GridMaster\Sources\Source_Registry::get_all();
gm_check( 5 === count( $sources ) && true === $sources[0]['available'] && ( function_exists( 'wc_get_product' ) && post_type_exists( 'product' ) ) === $sources[1]['available'] && 'edd/downloads' === $sources[2]['id'] && 'wp-job-manager/open-jobs' === $sources[3]['id'] && 'tutor-lms/courses' === $sources[4]['id'], 'Core source descriptors reflect actual dependency availability without site activation' );
if ( ! defined( 'TUTOR_VERSION' ) ) {
	gm_check( false === $sources[4]['available'] && 'missing_dependency' === $sources[4]['reason'], 'Inactive Tutor source is dormant without native API calls' );
	$inactive_tutor = array( 'source' => array( 'id' => 'tutor-lms/courses', 'schema_version' => 1 ), 'query' => array( 'post_type' => 'courses' ) );
	gm_check( ! \GridMaster\Sources\Source_Registry::validate_config( $inactive_tutor ) && null === \GridMaster\Engine\Query_Builder::matching_ids_sql( \GridMaster\Sources\Source_Registry::query_config( $inactive_tutor ) ), 'Inactive native course source cannot fall back to unrelated public content' );
}
gm_check( is_wp_error( \GridMaster\Sources\Source_Registry::register( 'wordpress/posts', array( 'label' => 'Override' ) ) ), 'Core source IDs cannot be overwritten' );
gm_check( is_wp_error( \GridMaster\Sources\Source_Registry::register( 'invalid-id', array( 'label' => 'Invalid' ) ) ), 'Source IDs must be namespaced' );
$probe_calls = 0;
gm_check( true === \GridMaster\Sources\Source_Registry::register( 'fixture/pages', array( 'label' => '<b>Fixture pages</b>', 'post_types' => array( 'page' ), 'capabilities' => array( 'wp-query' ), 'private_secret' => 'SECRET_DESCRIPTOR' ), function () use ( &$probe_calls ) { ++$probe_calls; return true; } ), 'Independent source can register after core discovery' );
gm_check( 0 === $probe_calls, 'Source dependency probes are lazy' );
$page_source = \GridMaster\Sources\Source_Registry::get( 'fixture/pages' );
\GridMaster\Sources\Source_Registry::get( 'fixture/pages' );
gm_check( 1 === $probe_calls && 'Fixture pages' === $page_source['label'] && false === strpos( wp_json_encode( $page_source ), 'SECRET_DESCRIPTOR' ) && ! isset( $page_source['probe'] ), 'Descriptors sanitize labels, hide private data and memoize dependency checks' );
$late_capability = function ( $caps, $source_id ) { return 'fixture/pages' === $source_id ? array_merge( $caps, array( 'late-capability', new stdClass() ) ) : $caps; };
add_filter( 'gridmaster_content_source_capabilities', $late_capability, 10, 2 );
$late_source = \GridMaster\Sources\Source_Registry::get( 'fixture/pages' );
gm_check( in_array( 'late-capability', $late_source['capabilities'], true ) && 1 === $probe_calls && 2 === count( $late_source['capabilities'] ), 'Late capabilities are sanitized without rerunning dependency probes' );
remove_filter( 'gridmaster_content_source_capabilities', $late_capability, 10 );
gm_check( is_wp_error( \GridMaster\Sources\Source_Registry::register( 'fixture/invalid-caps', array( 'label' => 'Invalid capabilities', 'capabilities' => array( 'not a slug' ) ) ) ), 'Malformed capability IDs are rejected before publication' );
\GridMaster\Sources\Source_Registry::register( 'fixture/version', array( 'label' => 'Version fixture' ), function () { return new WP_Error( 'unsupported_version', 'SECRET_DEPENDENCY_ERROR' ); } );
$version_source = \GridMaster\Sources\Source_Registry::get( 'fixture/version' );
gm_check( false === $version_source['available'] && 'unsupported_version' === $version_source['reason'] && false === strpos( wp_json_encode( $version_source ), 'SECRET_DEPENDENCY_ERROR' ), 'Version failures expose only a safe state/message' );
\GridMaster\Sources\Source_Registry::register( 'fixture/throws', array( 'label' => 'Broken dependency' ), function () { throw new RuntimeException( 'SECRET_EXCEPTION' ); } );
gm_check( 'provider_unavailable' === \GridMaster\Sources\Source_Registry::get( 'fixture/throws' )['reason'], 'A broken dependency probe fails closed' );
$explicit_source = $config;
$explicit_source['source'] = array( 'id' => 'wordpress/posts', 'schema_version' => 1 );
gm_check( true === \GridMaster\Engine\Runtime_Policy::validate( $explicit_source, array() ), 'Explicit WordPress source preserves existing queries' );
$unsupported_controls = $explicit_source;
$unsupported_controls['facets'][] = array( 'type' => 'woo-price-range' );
gm_check( is_wp_error( \GridMaster\Engine\Runtime_Policy::validate( $unsupported_controls, array() ) ), 'Explicit WordPress source rejects Woo facets even when a handler is loaded' );
$unsupported_controls['facets'] = array( array( 'type' => 'unregistered-fixture' ) );
gm_check( is_wp_error( \GridMaster\Engine\Runtime_Policy::validate( $unsupported_controls, array() ) ), 'Explicit source rejects forged undeclared facet capabilities' );
$unsupported_controls['facets'] = array( array( 'type' => 'taxonomy-missing-provider' ) );
gm_check( is_wp_error( \GridMaster\Engine\Runtime_Policy::validate( $unsupported_controls, array() ) ), 'Taxonomy capability does not authorize a missing facet handler' );
$unsupported_controls['facets'] = $config['facets'];
$unsupported_controls['query']['orderby'] = 'price';
gm_check( is_wp_error( \GridMaster\Engine\Runtime_Policy::validate( $unsupported_controls, array() ) ), 'Explicit WordPress source refuses commerce sorting instead of silently falling back' );
$unsupported_controls['query']['orderby'] = 'date';
$unsupported_controls['query']['hide_out_of_stock'] = true;
gm_check( is_wp_error( \GridMaster\Engine\Runtime_Policy::validate( $unsupported_controls, array() ) ), 'Explicit WordPress source refuses commerce constraints instead of dropping them' );
$unsupported_grid = \GridMaster\Storage\Grid_Repository::save( array( 'title' => 'Incompatible source fixture', 'config' => $unsupported_controls ) );
gm_check( 503 === gm_request( 'POST', '/gridmaster/v2/grids/' . $unsupported_grid . '/render' )->get_status(), 'Incompatible saved source cannot leak into public rendering' );
$unsupported_controls['facets'] = 'malformed';
gm_check( false === \GridMaster\Sources\Source_Registry::validate_config( $unsupported_controls ), 'Malformed explicit facet collections fail closed without iteration warnings' );
$explicit_source['source']['id'] = 'fixture/pages';
gm_check( is_wp_error( \GridMaster\Engine\Runtime_Policy::validate( $explicit_source, array() ) ), 'Source post-type contract cannot be forged' );
foreach ( array( 'fixture/unknown', 'woocommerce/products', 'fixture/version' ) as $source_id ) {
	$explicit_source['source']['id'] = $source_id;
	gm_check( is_wp_error( \GridMaster\Engine\Runtime_Policy::validate( $explicit_source, array() ) ), 'Unavailable explicit source cannot fall back: ' . $source_id );
}
$explicit_source['source'] = array( 'id' => 'wordpress/posts', 'schema_version' => 2 );
gm_check( is_wp_error( \GridMaster\Engine\Runtime_Policy::validate( $explicit_source, array() ) ), 'Unknown source schema never downgrades silently' );
$explicit_source['source'] = null;
gm_check( is_wp_error( \GridMaster\Engine\Runtime_Policy::validate( $explicit_source, array() ) ), 'Malformed explicit source never becomes an omitted identity' );
$explicit_source['source'] = array( 'id' => 'fixture/unknown', 'schema_version' => 1, 'extension_data' => array( 'keep' => true ) );
$source_grid = \GridMaster\Storage\Grid_Repository::save( array( 'title' => 'Unavailable source fixture', 'config' => $explicit_source ) );
gm_check( $explicit_source['source'] === \GridMaster\Storage\Grid_Repository::get( $source_grid )->config['source'], 'Unknown source configuration remains round-trippable for restoration' );
gm_check( 503 === gm_request( 'POST', '/gridmaster/v2/grids/' . $source_grid . '/render' )->get_status(), 'Unavailable saved source returns 503 rather than broad content' );
wp_set_current_user( $editor );
gm_check( 403 === gm_request( 'GET', '/gridmaster/v2/meta-data' )->get_status(), 'Source metadata stays manager-only' );
wp_set_current_user( $admin );
$metadata = gm_request( 'GET', '/gridmaster/v2/meta-data' );
gm_check( 200 === $metadata->get_status() && isset( $metadata->get_data()['post_types'], $metadata->get_data()['taxonomies'], $metadata->get_data()['sources'] ), 'Metadata adds source descriptors while preserving existing keys' );
$source_export = gm_request( 'GET', '/gridmaster/v2/grids/' . $source_grid . '/export' )->get_data();
gm_check( $explicit_source['source'] === $source_export['grid']['config']['source'], 'Export preserves unknown source schemas and extension data' );
$source_copy = gm_request( 'POST', '/gridmaster/v2/grids/' . $source_grid . '/duplicate' )->get_data();
gm_check( $explicit_source['source'] === $source_copy->config['source'], 'Duplication preserves unavailable source identities for later restoration' );
$source_import = gm_request( 'POST', '/gridmaster/v2/grids/import', array( 'payload' => wp_json_encode( $source_export ) ) );
$source_import_data = $source_import->get_data();
gm_check( 201 === $source_import->get_status() && $explicit_source['source'] === \GridMaster\Storage\Grid_Repository::get( $source_import_data['ids'][0] )->config['source'], 'Portable source backup imports without dropping unfamiliar source data' );
$route = '/gridmaster/v2/grids/' . $grid . '/render';
wp_set_current_user( 0 );
foreach ( array(
	array( 'facets' => array( 'post_tag' => array( $term ) ) ),
	array( 'facets' => array( 'category' => array( $other_term ) ) ),
	array( 'meta' => array( '_private_secret' => 'guess' ) ),
	array( 'orderby' => 'meta_value' ),
	array( 'page' => array( 1 ) ),
	array( 'page' => 10001 ),
	array( 'search' => array( 'invalid' ) ),
	array( 'facets' => array( 'category' => array( array( $term ) ) ) ),
	array( 'context' => array( 'post_type' => array( 'post' ) ) ),
	array( 'bookmarks' => array( array( $public ) ) ),
	array( 'search' => str_repeat( 'x', 1025 ) ),
) as $state ) {
	gm_check( 400 === gm_request( 'POST', $route, $state )->get_status(), 'Invalid public state rejected: ' . wp_json_encode( $state ) );
}
gm_check( 404 === gm_request( 'POST', '/gridmaster/v2/grids/999999/render' )->get_status(), 'Missing grid returns 404' );
gm_check( 400 === gm_request( 'POST', $route, array( 'max_price' => 0 ) )->get_status(), 'Meaningful zero price constraints require an explicitly published price control' );
$response = gm_request( 'POST', $route, array( 'facets' => array( 'category' => array( $term ) ), 'on_sale' => 'false', 'search' => 'Visible' ) );
gm_check( '' === $wpdb->last_error, 'Public result/count query succeeds without SQL errors' );
gm_check( 200 === $response->get_status() && false !== strpos( $response->get_data()['html'] ?? '', 'Visible public fixture' ), 'Configured taxonomy and search still render' );
gm_check( 'private, no-store' === ( $response->get_headers()['Cache-Control'] ?? '' ), 'Public interactive response cannot enter a shared cache' );
$html = \GridMaster\Engine\Grid_Renderer::render_grid( $grid ) . \GridMaster\Engine\Grid_Renderer::render_grid( $grid );
$dom = new DOMDocument();
@$dom->loadHTML( $html );
$xpath = new DOMXPath( $dom );
$ids = array();
foreach ( $xpath->query( '//*[@id]' ) as $element ) {
	$ids[] = $element->getAttribute( 'id' );
}
gm_check( count( $ids ) === count( array_unique( $ids ) ), 'Repeated placements have unique server-rendered IDs' );
foreach ( $xpath->query( '//*[@aria-controls or @for]' ) as $element ) {
	$target = $element->getAttribute( $element->hasAttribute( 'for' ) ? 'for' : 'aria-controls' );
	gm_check( in_array( $target, $ids, true ), 'Label/drawer target exists: ' . $target );
}
gm_check( false !== strpos( $html, '#gm-grid-' . $grid . '-3' ) && false !== strpos( $html, 'getElementById("gm-grid-' . $grid . '-3")' ), 'Custom CSS and JavaScript target their own placement' );
$fixed = $config;
$fixed['query']['search'] = 'Visible';
gm_check( is_wp_error( \GridMaster\Engine\Runtime_Policy::validate( $fixed, array( 'search' => 'Hidden' ) ) ), 'Visitor cannot replace fixed search' );
$context_config = $config;
$context_config['query']['context_mode'] = 'current_archive';
$context_grid = \GridMaster\Storage\Grid_Repository::save( array( 'title' => 'Archive fixture', 'config' => $context_config ) );
$context_route = '/gridmaster/v2/grids/' . $context_grid . '/render';
$context_config = \GridMaster\Storage\Grid_Repository::get( $context_grid )->config;
$context = \GridMaster\Engine\Runtime_Policy::sign_context( array( 'taxonomy' => 'category', 'term_id' => $term ), $context_grid, $context_config );
gm_check( 403 === gm_request( 'POST', $context_route )->get_status(), 'Archive requests require signed context' );
gm_check( 200 === gm_request( 'POST', $context_route, array( 'context' => $context ) )->get_status(), 'Signed archive context survives extraction' );
$zero_context = \GridMaster\Engine\Runtime_Policy::sign_context( array( 'search_query' => '0' ), $context_grid, $context_config );
gm_check( 200 === gm_request( 'POST', $context_route, array( 'context' => $zero_context ) )->get_status(), 'Archive search preserves the literal zero' );
gm_check( 400 === gm_request( 'POST', $context_route, array( 'context' => $zero_context, 'search' => 'Visible' ) )->get_status(), 'Visitor cannot replace an archive search constraint' );
wp_set_current_user( $admin );
gm_check( 400 === gm_request( 'POST', '/gridmaster/v2/preview', array( 'config' => $context_config ) )->get_status(), 'Archive preview without a page context never falls back to all posts' );
wp_set_current_user( 0 );
$context['term_id'] = $other_term;
gm_check( 403 === gm_request( 'POST', $context_route, array( 'context' => $context ) )->get_status(), 'Forged archive context rejected' );
$context = \GridMaster\Engine\Runtime_Policy::sign_context( array( 'taxonomy' => 'category', 'term_id' => $term ), $grid, $config );
gm_check( 403 === gm_request( 'POST', $context_route, array( 'context' => $context ) )->get_status(), 'Context cannot be replayed across saved grids' );
$unavailable = $config;
$unavailable['query']['post_type'] = 'missing_source';
gm_check( is_wp_error( \GridMaster\Engine\Runtime_Policy::validate( $unavailable, array() ) ), 'Missing source fails closed' );
$advanced = $config;
$advanced['query']['meta_query'] = array( array( 'key' => 'rating', 'value' => '5' ) );
$valid = \GridMaster\Engine\Runtime_Policy::validate( $advanced, array() );
gm_check( in_array( $argv[1], array( 'paired', 'reverse', 'woo-paired' ), true ) ? true === $valid : is_wp_error( $valid ), 'Required advanced provider detected independently of optional presentation' );
update_post_meta( $public, '_gm_secret', 'PRIVATE_META_SECRET' );
$blocks = new \GridMaster\Blocks();
require __DIR__ . '/field-fixtures.php';
gm_characterize_legacy_fields( $public );
gm_test_published_native_fields( $public, $private, $password );
gm_test_published_field_cards( $public, $private );
$acf_missing_config = array( 'dynamic_fields' => array( 'schema_version' => 1, 'items' => array(
	array( 'id' => 'native', 'provider' => 'native', 'public' => true, 'type' => 'text', 'storage_key' => 'gm_missing_native', 'fallback' => 'Native fallback' ),
	array( 'id' => 'acf', 'provider' => 'acf', 'public' => true, 'type' => 'text', 'storage_key' => 'gm_missing_acf', 'acf_field_key' => 'field_unavailable', 'fallback' => 'Never substitute this' ),
) ) );
$acf_missing_values = \GridMaster\Fields\Published_Fields::resolve_many( array( get_post( $public ) ), $acf_missing_config )[ $public ];
gm_check( 'Native fallback' === $acf_missing_values['native']['text'] && 'unavailable' === $acf_missing_values['acf']['state'] && '' === $acf_missing_values['acf']['text'], 'Missing ACF preserves native mappings and never substitutes a fallback for an unavailable provider' );
require __DIR__ . '/acf-fixtures.php';
gm_test_acf_fields( $public );
require __DIR__ . '/typed-query-fixtures.php';
gm_test_typed_queries();
$previous_user = get_current_user_id();
foreach ( array( 0, $editor ) as $user ) {
	wp_set_current_user( $user );
	gm_check( gm_request( 'POST', '/gridmaster/v2/fields/validate', array( 'config' => array() ) )->get_status() >= 400, 'Published definition validation is manager-only' );
}
wp_set_current_user( $admin );
gm_check( 200 === gm_request( 'POST', '/gridmaster/v2/fields/validate', array( 'config' => array() ) )->get_status(), 'Managers can validate definitions without saving a grid' );
gm_check( 400 === gm_request( 'POST', '/gridmaster/v2/fields/validate', array( 'config' => array( 'dynamic_fields' => null ) ) )->get_status(), 'Malformed published definitions return an honest validation error' );
wp_set_current_user( $previous_user );
$block = new WP_Block( array( 'blockName' => 'gridmaster/post-meta', 'attrs' => array(), 'innerBlocks' => array(), 'innerHTML' => '', 'innerContent' => array() ), array( 'postId' => $public, 'postType' => 'post' ) );
foreach ( array( 0, $admin ) as $user ) {
	wp_set_current_user( $user );
	gm_check( '' === $blocks->render_post_meta( array( 'metaKey' => '_gm_secret' ), '', $block ), 'Protected meta never gets an editor-capability bypass' );
	gm_check( '' === $blocks->render_badge( array( 'badgeType' => 'meta', 'metaKey' => '_gm_secret' ), '', $block ), 'Protected badge read blocked' );
	gm_check( '' === $blocks->render_featured_image( array( 'sourceType' => 'custom_meta', 'metaKey' => '_gm_secret' ), '', $block ), 'Protected image read blocked' );
	foreach ( array( 'meta_empty', 'meta_not_empty', 'meta_equals' ) as $rule ) {
		gm_check( false === \GridMaster\Engine\Grid_Renderer::should_render_card_block( array( 'attrs' => array( 'gmVisibility' => array( 'rule' => $rule, 'metaKey' => '_gm_secret', 'metaValue' => 'PRIVATE_META_SECRET' ) ) ), $public, 'post', $grid ), 'Protected field cannot be inferred via ' . $rule );
	}
}
$legacy = \GridMaster\Engine\Runtime_Policy::sign_legacy_attributes( array( 'post_type' => 'post', 'taxonomy' => 'category', 'terms' => (string) $term, 'posts_per_page' => 3 ) );
parse_str( http_build_query( $legacy ), $form_legacy );
gm_check( true === \GridMaster\Engine\Runtime_Policy::validate_legacy_request( $form_legacy, array( 'tax_input' => array( 'category' => array( (string) $term ) ) ), '-1', '2' ), 'Legacy signature survives form serialization' );
gm_check( is_wp_error( \GridMaster\Engine\Runtime_Policy::validate_legacy_request( array_merge( $legacy, array( 'post_type' => 'gm_grid_layout' ) ), array(), '-1', 1 ) ), 'Legacy query plan cannot be replaced' );
gm_check( is_wp_error( \GridMaster\Engine\Runtime_Policy::validate_legacy_request( $legacy, array( 'tax_input' => array( 'category' => array( $other_term ) ) ), '-1', 1 ) ), 'Legacy term selection cannot escape published terms' );
gm_check( is_wp_error( \GridMaster\Engine\Runtime_Policy::validate_legacy_request( $legacy, array( 'post_type' => 'gm_grid_layout' ), '-1', 1 ) ), 'Legacy serialized tax input cannot overwrite query arguments' );
gm_check( is_wp_error( \GridMaster\Engine\Runtime_Policy::validate_legacy_request( array( 'post_type' => 'post' ), array(), '-1', 1 ) ), 'Unsigned legacy plans rejected' );
gm_check( is_wp_error( \GridMaster\Engine\Runtime_Policy::validate_legacy_request( $legacy, array(), array( 1 ), 1 ) ), 'Malformed legacy term rejected' );
foreach ( array( 'gridmaster', 'am_post_grid', 'asr_ajax' ) as $alias ) {
	$html = do_shortcode( '[' . $alias . ' show_filter="no" posts_per_page="3"]' );
	gm_check( false !== strpos( $html, 'Visible public fixture' ) && false === strpos( $html, 'Hidden password fixture' ) && false !== strpos( $html, '_gm_signature' ), 'Legacy alias renders safely and publishes signed attributes: ' . $alias );
}
gm_check( false === strpos( do_shortcode( '[gridmaster meta_query="unsupported"]' ), 'Visible public fixture' ), 'Unsupported legacy fixed meta query fails closed' );
$die_handler = function () { return function () { throw new RuntimeException( 'preview_denied' ); }; };
add_filter( 'wp_die_handler', $die_handler );
add_shortcode( 'gm_contract_preview_probe', function () { throw new RuntimeException( 'preview_ran' ); } );
wp_set_current_user( $editor );
$_GET = array( 'gm_shortcode_preview' => 1, '_wpnonce' => wp_create_nonce( 'gm_shortcode_preview_nonce' ), 'shortcode' => '[gm_contract_preview_probe]' );
$preview_denied = false;
ob_start();
try {
	\GridMaster\Shortcode::init()->init_hook();
} catch ( RuntimeException $error ) {
	$preview_denied = 'preview_denied' === $error->getMessage();
}
ob_end_clean();
gm_check( $preview_denied, 'A valid nonce never grants an editor management-preview capabilities' );
remove_filter( 'wp_die_handler', $die_handler );
$_GET = array();
wp_set_current_user( $admin );
if ( in_array( $argv[1], array( 'paired', 'reverse', 'woo-paired' ), true ) ) {
	$source_caps = \GridMaster\Sources\Source_Registry::get( 'wordpress/posts' )['capabilities'];
	gm_check( in_array( 'meta-filter', $source_caps, true ) && in_array( 'meta-range', $source_caps, true ), 'Loaded Pro modules enhance the existing WordPress source identity' );
	$before_init = count( $GLOBALS['wp_filter']['gridmaster_query_args']->callbacks[10] ?? array() );
	GridMasterProPlugin()->init_plugin();
	gm_check( $before_init === count( $GLOBALS['wp_filter']['gridmaster_query_args']->callbacks[10] ?? array() ), 'Pro bootstrap is idempotent after deferred or ordinary initialization' );
	$pro = new \GridMasterPro\Blocks\Pro_Blocks();
	$catalogue = $config;
	$catalogue['query']['post__in'] = (string) $public;
	$catalogue['facets'][] = array( 'type' => 'meta-filter', 'meta_key' => 'city', 'control_type' => 'select' );
	$catalogue['facets'][] = array( 'type' => 'meta-range', 'meta_key' => 'size' );
	$outside = wp_insert_post( array( 'post_title' => 'Outside fixed catalogue', 'post_status' => 'publish' ) );
	update_post_meta( $outside, 'city', 'OUTSIDE_OPTION_SECRET' );
	update_post_meta( $public, 'city', 'Visible city' );
	update_post_meta( $public, 'size', '4.5' );
	update_post_meta( $outside, 'size', '9999' );
	$field = array( 'meta_key' => 'city', 'control_type' => 'select', 'grid_config' => $catalogue );
	$html = \GridMasterPro\Facets\Meta_Filter_Facet::render( $field, $grid );
	gm_check( false === strpos( $html, 'OUTSIDE_OPTION_SECRET' ) && false !== strpos( $html, 'Visible city' ), 'Automatic options obey fixed include restrictions' );
	$bounds = \GridMasterPro\Facets\Meta_Range_Facet::detect_bounds( 'size', 'post', $catalogue );
	gm_check( 4.0 === (float) $bounds['min'] && 5.0 === (float) $bounds['max'], 'Numeric bounds obey fixed include restrictions' );
	$other_catalogue = $catalogue;
	$other_catalogue['query']['post__in'] = (string) $outside;
	$other_bounds = \GridMasterPro\Facets\Meta_Range_Facet::detect_bounds( 'size', 'post', $other_catalogue );
	gm_check( $other_bounds['min'] > $bounds['min'], 'Numeric bounds cache separates two grids with the same meta key' );
	$manual_config = $catalogue;
	$manual_config['facets'][4]['option_source'] = 'manual';
	$manual_config['facets'][4]['manual_options'] = "0|Zero\nVisible city|Visible city";
	$manual_grid = \GridMaster\Storage\Grid_Repository::save( array( 'title' => 'Manual field fixture', 'config' => $manual_config ) );
	$manual_route = '/gridmaster/v2/grids/' . $manual_grid . '/render';
	gm_check( 200 === gm_request( 'POST', $manual_route, array( 'meta' => array( 'city' => '0' ) ) )->get_status(), 'Public manual option preserves zero' );
	gm_check( 400 === gm_request( 'POST', $manual_route, array( 'meta' => array( 'city' => 'Unpublished choice' ) ) )->get_status(), 'Public manual choices are bound to saved values' );
	gm_check( 200 === gm_request( 'POST', $manual_route, array( 'meta_ranges' => array( 'size' => array( 'min' => 0, 'max' => 5 ) ) ) )->get_status(), 'Configured numeric range remains usable' );
	$compiled = \GridMaster\Engine\Query_Builder::matching_ids_sql( $catalogue['query'] );
	gm_check( is_string( $compiled ) && false === stripos( $compiled, ' LIMIT ' ), 'Aggregate scope has no presentation limit/offset' );
	$custom_provider = function () use ( $public ) { return array( $public ); };
	add_filter( 'posts_pre_query', $custom_provider, 10, 2 );
	gm_check( null === \GridMaster\Engine\Query_Builder::matching_ids_sql( $catalogue['query'] ), 'Non-SQL query providers require a dedicated aggregate API' );
	remove_filter( 'posts_pre_query', $custom_provider, 10 );
	$catalogue['cache_recounts'] = false;
	$sql_failure = function ( $sql ) { return false !== strpos( $sql, 'COUNT(DISTINCT tr.object_id)' ) ? 'SELECT gm_contract_intentional_failure FROM gm_contract_missing_table' : $sql; };
	$suppressed = $wpdb->suppress_errors( true );
	wp_cache_set_posts_last_changed();
	add_filter( 'query', $sql_failure );
	$failed_counts = \GridMasterPro\Facets\Facet_Recounter::compute_counts( $catalogue );
	remove_filter( 'query', $sql_failure );
	$wpdb->suppress_errors( $suppressed );
	gm_check( empty( $failed_counts['counts'] ) && in_array( 'category', $failed_counts['unavailable'], true ), 'Database failures report unavailable counts instead of zeros' );
	$too_many_terms = function ( $terms, $query ) {
		return in_array( 'category', (array) $query->query_vars['taxonomy'], true ) ? range( 1, 1001 ) : $terms;
	};
	add_filter( 'terms_pre_query', $too_many_terms, 10, 2 );
	$limited = \GridMasterPro\Facets\Facet_Recounter::compute_counts( $catalogue );
	remove_filter( 'terms_pre_query', $too_many_terms, 10 );
	gm_check( empty( $limited['counts'] ) && in_array( 'category', $limited['unavailable'], true ), 'High-cardinality taxonomy fails with an explicit limited-count state' );
	$parent_term = wp_insert_term( 'Parent fixture', 'category' )['term_id'];
	$child_term = wp_insert_term( 'Child fixture', 'category', array( 'parent' => $parent_term ) )['term_id'];
	$hierarchy_post = wp_insert_post( array( 'post_title' => 'Hierarchy fixture', 'post_status' => 'publish' ) );
	wp_set_post_terms( $hierarchy_post, array( $child_term, $parent_term ), 'category' );
	$hierarchy_query = array( 'post_type' => 'post', 'post__in' => (string) $hierarchy_post );
	$hierarchy_counts = \GridMaster\Facets\Term_Options::count_scope( \GridMaster\Engine\Query_Builder::matching_ids_sql( $hierarchy_query ), 'category' );
	gm_check( 1 === $hierarchy_counts[ $parent_term ] && 1 === $hierarchy_counts[ $child_term ], 'Subtree counts include descendants without double-counting a post assigned to parent and child' );
	$identity_scope = function ( $where ) use ( $wpdb, $public, $outside ) {
		return $where . $wpdb->prepare( " AND {$wpdb->posts}.ID = %d", 0 === get_current_user_id() ? $public : $outside );
	};
	$cache_catalogue = $config;
	$cache_catalogue['cache_recounts'] = true;
	add_filter( 'posts_where', $identity_scope );
	wp_set_current_user( 0 );
	$guest_counts = \GridMasterPro\Facets\Facet_Recounter::compute_counts( $cache_catalogue );
	wp_set_current_user( $admin );
	$admin_counts = \GridMasterPro\Facets\Facet_Recounter::compute_counts( $cache_catalogue );
	remove_filter( 'posts_where', $identity_scope );
	gm_check( 1 === $guest_counts['counts']['category'][ $term ] && 0 === $admin_counts['counts']['category'][ $term ], 'Counts retain SQL-level access filters and do not cross viewer cache partitions' );
	gm_check( '' === $pro->resolve_video_url( $public, array( 'videoMetaKey' => '_gm_secret' ) ), 'Pro video raw protected key blocked' );
	gm_check( '' === $pro->resolve_poster_url( $public, array( 'posterSourceType' => 'custom_meta', 'posterMetaKey' => '_gm_secret' ) ), 'Pro poster raw protected key blocked' );
	$empty_video_block = new WP_Block( array( 'blockName' => 'gridmaster-pro/video-lightbox', 'attrs' => array(), 'innerBlocks' => array(), 'innerHTML' => '', 'innerContent' => array() ), array( 'postId' => $public, 'postType' => 'post' ) );
	gm_check( '' === $pro->render_video_lightbox( array( 'sourceType' => 'static_url' ), '', $empty_video_block ), 'An empty public lightbox never substitutes an unrelated demo video' );
	$explicit_video = 'https://media.example.invalid/public-preview.mp4';
	$explicit_lightbox = $pro->render_video_lightbox( array( 'sourceType' => 'static_url', 'staticUrl' => $explicit_video, 'buttonStyle' => 'pill_button' ), '', $empty_video_block );
	gm_check( false !== strpos( $explicit_lightbox, esc_url( $explicit_video ) ) && false !== strpos( $explicit_lightbox, 'gm-video-pill-btn' ), 'An explicit public static lightbox retains its destination and button style' );
	gm_check( false !== strpos( $pro->render_video_lightbox( array( 'sourceType' => 'static_url', 'fallbackUrl' => $explicit_video ), '', $empty_video_block ), esc_url( $explicit_video ) ), 'An explicitly configured lightbox fallback remains supported' );
	gm_check( '' === $pro->render_video_lightbox( array( 'sourceType' => 'custom_meta', 'videoMetaKey' => '_gm_secret', 'fallbackUrl' => $explicit_video ), '', $empty_video_block ), 'A protected source never falls through to a playable lightbox fallback' );
	update_post_meta( $password, 'city', 'PASSWORD_OPTION_SECRET' );
	update_post_meta( $public, 'city', 'Visible city' );
	$facet_html = \GridMasterPro\Facets\Meta_Filter_Facet::render( array( 'meta_key' => 'city', 'control_type' => 'select' ), $grid );
	gm_check( false === strpos( $facet_html, 'PASSWORD_OPTION_SECRET' ) && false !== strpos( $facet_html, 'Visible city' ), 'Password-only option cannot leak through auto discovery' );
	gm_check( '' === \GridMasterPro\Facets\Meta_Filter_Facet::render( array( 'meta_key' => '_gm_secret' ), $grid ), 'Protected field facet omitted' );
	gm_check( '' === \GridMasterPro\Facets\Meta_Range_Facet::render( array( 'meta_key' => '_gm_secret' ), $grid ), 'Protected range facet omitted' );
	define( 'DOING_AJAX', true );
	add_filter( 'wp_die_ajax_handler', function () { return function () { throw new RuntimeException( 'gm_ajax_exit' ); }; } );
	$ajax = function ( $callback ) {
		ob_start();
		try { $callback(); } catch ( RuntimeException $error ) {
			if ( 'gm_ajax_exit' !== $error->getMessage() ) { throw $error; }
		}
		return json_decode( ob_get_clean(), true );
	};
	foreach ( array( $private, $password, $layout, 999999 ) as $hidden ) {
		$_GET = array( 'post_id' => $hidden );
		$result = $ajax( array( $pro, 'ajax_quick_view' ) );
		gm_check( false === ( $result['success'] ?? null ), 'Quick view denies nonpublic post ' . $hidden );
		$_REQUEST = array( 'post_ids' => array( $public, $hidden ) );
		$result = $ajax( array( $pro, 'ajax_compare_products' ) );
		gm_check( true === ( $result['success'] ?? null ) && false !== strpos( wp_json_encode( $result ), 'Visible public fixture' ) && false === strpos( wp_json_encode( $result ), 'Hidden ' ) && false === strpos( wp_json_encode( $result ), 'PRIVATE_LAYOUT_SECRET' ), 'Compare retains public and omits nonpublic post ' . $hidden );
	}
	$_GET = array();
	$_REQUEST = array();
}
wp_set_current_user( 0 );
require __DIR__ . '/embed-fixtures.php';
require __DIR__ . '/diagnostics-fixtures.php';
require __DIR__ . '/developer-example-fixtures.php';
require __DIR__ . '/import-review-fixtures.php';
if ( in_array( $argv[1], array( 'woo-free', 'woo-paired' ), true ) ) {
	require __DIR__ . '/woo-fixtures.php';
}
if ( 'paired' === $argv[1] && getenv( 'GM_TEST_SCALE' ) ) {
	require dirname( __DIR__, 3 ) . '/gridmaster-pro/tests/test_recount_scale.php';
}
require __DIR__ . '/edd-fixtures.php';
require __DIR__ . '/job-manager-fixtures.php';
require __DIR__ . '/language-fixtures.php';
if ( 'polylang-native' === getenv( 'GM_TEST_LANGUAGE' ) ) { require __DIR__ . '/polylang-native-fixtures.php'; }
if ( 'native' === getenv( 'GM_TEST_TUTOR' ) ) { require __DIR__ . '/tutor-native-fixtures.php'; }
printf( "%s: %d passed, %d failed (disposable WordPress database)\n", $argv[1], $passed, $failed );
exit( $failed ? 1 : 0 );
