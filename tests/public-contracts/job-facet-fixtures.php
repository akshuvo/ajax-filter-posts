<?php
/** Shared visitor-facet oracle: actual WP/SQL with either native WPJM or explicit API models. */
if ( ! defined( 'ABSPATH' ) || 'cli' !== PHP_SAPI ) { exit( 1 ); }
$visitor_config = \GridMaster\Storage\Grid_Repository::default_config();
$visitor_config['source'] = array( 'id' => 'wp-job-manager/open-jobs', 'schema_version' => 1 );
$visitor_config['query'] = array( 'post_type' => 'job_listing', 'posts_per_page' => 1, 'orderby' => 'title', 'order' => 'ASC' );
$visitor_config['facets'] = array( array( 'type' => 'job-remote', 'heading' => 'Work location' ), array( 'type' => 'job-location', 'heading' => 'Job location' ), array( 'type' => 'taxonomy-tabs', 'taxonomy' => 'job_listing_type' ), array( 'type' => 'search' ), array( 'type' => 'reset' ) );
$visitor_jobs = array();
$visitor_term = wp_insert_term( 'Visitor fixture type', 'job_listing_type' )['term_id'];
foreach ( array( 'remote-london', 'remote-paris', 'onsite-london', 'missing-london', 'filled-london', 'private-london' ) as $kind ) {
	$id = wp_insert_post( array( 'post_type' => 'job_listing', 'post_title' => 'Visitor ' . $kind, 'post_status' => 'private-london' === $kind ? 'private' : 'publish' ) );
	$visitor_jobs[ $kind ] = $id;
	delete_post_meta( $id, '_job_expires' );
	if ( 'missing-london' !== $kind ) { update_post_meta( $id, '_remote_position', 0 === strpos( $kind, 'onsite' ) ? '0' : '1' ); }
	update_post_meta( $id, '_job_location', 'remote-paris' === $kind ? 'Paris' : 'London' );
	update_post_meta( $id, '_application', 'PRIVATE_VISITOR_APPLICATION@example.invalid' );
	wp_set_post_terms( $id, array( $visitor_term ), 'job_listing_type' );
}
update_post_meta( $visitor_jobs['filled-london'], '_filled', '1' );
$visitor_config['query']['post__in'] = array_values( $visitor_jobs );
$visitor_card = '<!-- wp:gridmaster/card --><!-- wp:gridmaster/title /--><!-- /wp:gridmaster/card -->';
$visitor_grid = \GridMaster\Storage\Grid_Repository::save( array( 'title' => 'Visitor jobs fixture', 'config' => $visitor_config, 'block_content' => $visitor_card ) );
if ( ! class_exists( '\GridMasterPro\Facets\Job_Facets' ) ) {
	gm_check( 503 === gm_request( 'POST', '/gridmaster/v2/grids/' . $visitor_grid . '/render' )->get_status(), 'Native visitor filters remain retained/unavailable with Pro absent' );
	gm_check( 'job-remote' === \GridMaster\Storage\Grid_Repository::get( $visitor_grid )->config['facets'][0]['type'], 'Free never deletes unavailable native filter definitions' );
	$without_source = $visitor_config; unset( $without_source['source'] );
	gm_check( is_wp_error( \GridMaster\Engine\Runtime_Policy::validate( $without_source, array() ) ), 'A retained native facet never becomes a generic Free fallback' );
	return;
}
$visitor_query = \GridMaster\Sources\Source_Registry::query_config( $visitor_config );
$visitor_remote = array( 'meta' => array( 'gm_wpjm_remote' => 'remote' ) );
$visitor_both = array( 'meta' => array( 'gm_wpjm_remote' => 'remote', 'gm_wpjm_location' => 'London' ) );
gm_check( true === \GridMaster\Engine\Runtime_Policy::validate( $visitor_config, $visitor_both ), 'Only saved native facets grant the two virtual public filter identities' );
gm_check( 2 === (int) \GridMaster\Engine\Query_Builder::execute( $visitor_query, $visitor_remote )->found_posts, 'Remote visitor facet filters the open catalogue before pagination' );
gm_check( array( $visitor_jobs['remote-london'] ) === wp_list_pluck( \GridMaster\Engine\Query_Builder::execute( $visitor_query, $visitor_both )->posts, 'ID' ), 'Remote and location compose through native metadata semantics, not virtual meta SQL' );
$visitor_second_page = $visitor_remote; $visitor_second_page['paged'] = 2;
gm_check( array( $visitor_jobs['remote-paris'] ) === wp_list_pluck( \GridMaster\Engine\Query_Builder::execute( $visitor_query, $visitor_second_page )->posts, 'ID' ), 'Visitor pagination retains the native remote rule' );
$visitor_onsite = array( 'meta' => array( 'gm_wpjm_remote' => 'onsite' ) );
gm_check( 2 === (int) \GridMaster\Engine\Query_Builder::execute( $visitor_query, $visitor_onsite )->found_posts, 'On-site visitor choice includes unset native remote flags' );
$visitor_sql = \GridMaster\Engine\Query_Builder::matching_ids_sql( $visitor_query, $visitor_both );
gm_check( is_string( $visitor_sql ) && false !== strpos( $visitor_sql, '_remote_position' ) && false === strpos( $visitor_sql, "meta_key = 'gm_wpjm_" ), 'Aggregate SQL compiles native predicates without querying the virtual field names' );
$visitor_count = \GridMasterPro\Facets\Facet_Recounter::compute_counts( $visitor_config, $visitor_both );
gm_check( 1 === ( $visitor_count['counts']['job_listing_type'][ $visitor_term ] ?? null ), 'Taxonomy counts retain visitor remote/location state' );
$visitor_response = gm_request( 'POST', '/gridmaster/v2/grids/' . $visitor_grid . '/render', $visitor_both );
$visitor_html = $visitor_response->get_data()['html'] ?? '';
gm_check( 200 === $visitor_response->get_status() && false !== strpos( $visitor_html, 'Visitor remote-london' ) && false === strpos( $visitor_html, 'Visitor remote-paris' ) && false === strpos( $visitor_html, 'PRIVATE_VISITOR' ), 'Public REST executes both saved native visitor filters without private fields' );
$visitor_fixed = $visitor_config; $visitor_fixed['query']['job_remote'] = 'onsite';
gm_check( 0 === (int) \GridMaster\Engine\Query_Builder::execute( \GridMaster\Sources\Source_Registry::query_config( $visitor_fixed ), $visitor_remote )->found_posts, 'Visitor remote choices cannot replace contradictory fixed author rules' );
$visitor_fixed = $visitor_config; $visitor_fixed['query']['job_location'] = 'Paris';
gm_check( 0 === (int) \GridMaster\Engine\Query_Builder::execute( \GridMaster\Sources\Source_Registry::query_config( $visitor_fixed ), $visitor_both )->found_posts, 'Visitor location cannot widen the fixed location rule' );
$visitor_without = $visitor_config; $visitor_without['facets'] = array();
gm_check( is_wp_error( \GridMaster\Engine\Runtime_Policy::validate( $visitor_without, $visitor_both ) ), 'Without saved native facets virtual visitor identities are ungranted' );
foreach ( array( array( 'gm_wpjm_remote' => 'hybrid' ), array( 'gm_wpjm_remote' => array( 'remote', 'onsite' ) ), array( 'gm_wpjm_location' => array( 'London', 'Paris' ) ), array( 'gm_wpjm_location' => str_repeat( '京', 201 ) ), array( '_remote_position' => '1' ), array( '_application' => 'guess' ) ) as $bad_meta ) {
	gm_check( 400 === gm_request( 'POST', '/gridmaster/v2/grids/' . $visitor_grid . '/render', array( 'meta' => $bad_meta ) )->get_status(), 'Malformed, multiple, over-budget or protected native visitor state is rejected' );
}
gm_check( 200 === gm_request( 'POST', '/gridmaster/v2/grids/' . $visitor_grid . '/render', array( 'meta' => array( 'gm_wpjm_remote' => array() ) ) )->get_status(), 'An empty REST selection normalizes to cleared state through the existing transport' );
gm_check( true === \GridMaster\Engine\Runtime_Policy::validate( $visitor_config, array( 'meta' => array( 'gm_wpjm_location' => str_repeat( '京', 200 ) ) ) ), 'Native visitor location honors the shared Unicode character budget' );
gm_check( 0 === (int) \GridMaster\Engine\Query_Builder::execute( $visitor_query, array( 'meta' => array( 'gm_wpjm_location' => "100%_ ' OR 1=1 --" ) ) )->found_posts, 'Visitor native location remains prepared literal text' );
$visitor_bad_runtime = array( 'meta' => array( 'gm_wpjm_remote' => 'hybrid' ) );
gm_check( 0 === (int) \GridMaster\Engine\Query_Builder::execute( $visitor_query, $visitor_bad_runtime )->found_posts && null === \GridMaster\Engine\Query_Builder::matching_ids_sql( $visitor_query, $visitor_bad_runtime ), 'Direct invalid native visitor state is empty with unavailable aggregates, not an unfiltered fallback' );
$visitor_conflict = $visitor_config; $visitor_conflict['facets'][] = array( 'type' => 'meta-filter', 'meta_key' => 'gm_wpjm_remote' );
gm_check( is_wp_error( \GridMaster\Engine\Runtime_Policy::validate( $visitor_conflict, array() ) ), 'Conflicting raw-meta and virtual-native definitions fail visibly instead of changing meaning' );
$visitor_saved_get = $_GET;
$visitor_initial_grid = \GridMaster\Storage\Grid_Repository::save( array( 'title' => 'Initial visitor jobs fixture', 'config' => $visitor_config, 'block_content' => $visitor_card ) );
$_GET = array( 'gm_g' . $visitor_initial_grid . '_1_meta_gm_wpjm_remote' => 'remote', 'gm_g' . $visitor_initial_grid . '_1_meta_gm_wpjm_location' => 'London' );
try {
	$visitor_initial = \GridMaster\Engine\Grid_Renderer::render_grid( $visitor_initial_grid );
	gm_check( false !== strpos( $visitor_initial, 'Visitor remote-london' ) && false === strpos( $visitor_initial, 'Visitor remote-paris' ) && false !== strpos( $visitor_initial, 'value="London"' ), 'Initial placement URL hydration and controls agree with REST native filtering' );
} finally { $_GET = $visitor_saved_get; }
$visitor_invalid_grid = \GridMaster\Storage\Grid_Repository::save( array( 'title' => 'Invalid initial visitor fixture', 'config' => $visitor_config, 'block_content' => $visitor_card ) );
$_GET = array( 'gm_g' . $visitor_invalid_grid . '_1_meta_gm_wpjm_remote' => 'hybrid', 'gm_g999_1_state' => '1', 'campaign' => 'keep' );
$visitor_saved_uri = $_SERVER['REQUEST_URI'];
$_SERVER['REQUEST_URI'] = '/fixture?' . http_build_query( $_GET );
try {
	$visitor_invalid_html = \GridMaster\Engine\Grid_Renderer::render_grid( $visitor_invalid_grid );
	gm_check( false !== strpos( $visitor_invalid_html, 'role="alert"' ) && false !== strpos( $visitor_invalid_html, 'Clear filters' ) && false !== strpos( $visitor_invalid_html, 'campaign=keep' ) && false !== strpos( $visitor_invalid_html, 'gm_g999_1_state' ) && false === strpos( $visitor_invalid_html, 'Visitor remote-' ), 'Invalid native initial URL has a clear link preserving sibling and unrelated parameters' );
} finally { $_GET = $visitor_saved_get; $_SERVER['REQUEST_URI'] = $visitor_saved_uri; }
$visitor_render = array_merge( $visitor_config['facets'][0], array( 'grid_config' => $visitor_config ) );
$visitor_sql_before = $wpdb->num_queries;
$visitor_control = \GridMasterPro\Facets\Job_Facets::render( $visitor_render, $visitor_grid, $visitor_remote );
gm_check( $visitor_sql_before === $wpdb->num_queries && false !== strpos( $visitor_control, 'gm-meta-select' ) && false === strpos( $visitor_control, '_remote_position' ) && false !== strpos( $visitor_control, 'aria-label="Work location"' ), 'Native remote control uses existing styled/accessible selectors without option enumeration SQL' );
add_filter( 'job_manager_get_job_listings_remote_position_check_not_exists', '__return_false' );
gm_check( is_wp_error( \GridMaster\Engine\Runtime_Policy::validate( $visitor_config, array() ) ), 'Unadapted custom on-site semantics cannot silently back a native visitor selector' );
remove_filter( 'job_manager_get_job_listings_remote_position_check_not_exists', '__return_false' );
update_option( 'job_manager_view_job_listing_capability', array( 'manage_options' ), false );
gm_check( 503 === gm_request( 'POST', '/gridmaster/v2/grids/' . $visitor_grid . '/render', $visitor_both )->get_status() && '' === \GridMasterPro\Facets\Job_Facets::render( $visitor_render, $visitor_grid ), 'Native visitor controls and results never bypass a newly restricted catalogue' );
delete_option( 'job_manager_view_job_listing_capability' );
$visitor_artifact = getenv( 'GM_TEST_JOB_BROWSER_FIXTURE' );
if ( 'paired' === ( $_SERVER['argv'][1] ?? '' ) && 'native' === getenv( 'GM_TEST_WPJM' ) && $visitor_artifact && 'job-facets.json' === basename( $visitor_artifact ) && realpath( dirname( $visitor_artifact ) ) === dirname( dirname( realpath( getenv( 'GM_TEST_WPJM_NATIVE' ) ) ) ) ) {
	$browser_config = $visitor_config; $browser_config['facets'][] = array( 'type' => 'active-filters' );
	$browser_grid = \GridMaster\Storage\Grid_Repository::save( array( 'title' => 'Disposable native browser fixture', 'config' => $browser_config, 'block_content' => $visitor_card ) );
	$browser_html = \GridMaster\Engine\Grid_Renderer::render_grid( $browser_grid ) . \GridMaster\Engine\Grid_Renderer::render_grid( $browser_grid );
	$browser_responses = array();
	foreach ( array( '', 'remote', 'onsite' ) as $remote ) { foreach ( array( '', 'London', 'Paris' ) as $location ) { foreach ( array( 1, 2 ) as $visitor_page_number ) {
		$params = array( 'meta' => array( 'gm_wpjm_remote' => $remote, 'gm_wpjm_location' => $location ), 'page' => $visitor_page_number, 'orderby' => '' );
		$response = gm_request( 'POST', '/gridmaster/v2/grids/' . $browser_grid . '/render', $params );
		gm_check( 200 === $response->get_status(), 'Native disposable browser response snapshot is successful' );
		if ( 'remote' === $remote && '' === $location && 1 === $visitor_page_number ) {
			$first_page_ok = false !== strpos( $response->get_data()['html'], 'Visitor remote-london' ) && false === strpos( $response->get_data()['html'], 'Visitor remote-paris' );
			gm_check( $first_page_ok, 'Native browser remote snapshot retains first-page ordering' );
		}
		$browser_responses[ $remote . '|' . $location . '|' . $visitor_page_number ] = $response->get_data();
	} } }
	file_put_contents( $visitor_artifact, wp_json_encode( array( 'grid_id' => $browser_grid, 'html' => $browser_html, 'responses' => $browser_responses ) ) );
}
