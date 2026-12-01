<?php
/** Instructor query/fixed/visitor/count contracts in disposable native WordPress only. */
if ( ! defined( 'ABSPATH' ) || 'cli' !== PHP_SAPI ) { exit( 1 ); }
use GridMaster\Engine\Query_Builder;
use GridMaster\Engine\Runtime_Policy;
use GridMaster\Sources\Source_Registry;
use GridMaster\Storage\Grid_Repository;
$iq_before = get_option( 'tutor_option', null ); $iq_user = get_current_user_id();
$iq_options = array( 'display_course_instructors' => 'on', 'public_profile_layout' => 'private' );
try {
	update_option( 'tutor_option', $iq_options, false );
	$iq_users = array();
	foreach ( array( 'a' => 'Ada Instructor', 'b' => 'Ben Instructor', 'c' => 'Cara Instructor', 'private' => 'INSTRUCTOR_QUERY_PRIVATE' ) as $key => $name ) {
		$wpdb->insert( $wpdb->users, array( 'user_login' => 'gm_iq_' . $key, 'user_pass' => 'fixture-no-login', 'user_email' => 'INSTRUCTOR_QUERY_PRIVATE_' . $key . '@invalid.test', 'user_nicename' => 'gm-iq-' . $key, 'display_name' => $name, 'user_registered' => current_time( 'mysql' ) ) );
		$iq_users[ $key ] = (int) $wpdb->insert_id; update_user_meta( $iq_users[ $key ], '_tutor_instructor_status', 'approved' );
	}
	$iq_courses = array();
	foreach ( array( array( 'one', 'a', 'b' ), array( 'two', 'b', 'c' ), array( 'three', 'c', '' ), array( 'four', '', 'a' ), array( 'private', 'private', '' ), array( 'password', 'private', '' ) ) as $spec ) {
		$wpdb->insert( $wpdb->posts, array( 'post_type' => tutor()->course_post_type, 'post_status' => 'private' === $spec[0] ? 'private' : 'publish', 'post_password' => 'password' === $spec[0] ? 'INSTRUCTOR_QUERY_PRIVATE' : '', 'post_title' => 'Instructor query ' . $spec[0], 'post_author' => $spec[1] ? $iq_users[ $spec[1] ] : 999999999, 'post_date' => current_time( 'mysql' ) ) );
		$id = (int) $wpdb->insert_id; $iq_courses[ $spec[0] ] = $id; clean_post_cache( $id );
		if ( $spec[2] ) { add_user_meta( $iq_users[ $spec[2] ], '_tutor_instructor_course_id', $id ); }
		update_post_meta( $id, '_tutor_course_level', 'one' === $spec[0] ? 'beginner' : 'expert' );
		wp_set_post_terms( $id, array( $category ), 'course-category' );
	}
	add_user_meta( $iq_users['b'], '_tutor_instructor_course_id', $iq_courses['one'] );
	$native = tutor_utils()->get_instructors_by_course( $iq_courses['one'] );
	$native_ids = array_values( array_unique( array_map( 'intval', wp_list_pluck( $native, 'ID' ) ) ) ); sort( $native_ids );
	$native_expected = array( $iq_users['a'], $iq_users['b'] ); sort( $native_expected );
	gm_check( $native_expected === $native_ids, 'Native primary/co-instructor identities establish the query relationship oracle' );
	$iq_config = Grid_Repository::default_config(); $iq_config['source'] = array( 'id' => 'tutor-lms/courses', 'schema_version' => 1 );
	$iq_config['query']['post_type'] = tutor()->course_post_type; $iq_config['query']['post__in'] = implode( ',', $iq_courses ); $iq_config['query']['posts_per_page'] = 20;
	$iq_config['facets'] = array( array( 'type' => 'taxonomy-dropdown', 'taxonomy' => 'course-category' ), array( 'type' => 'search' ) );
	$iq_fixed = $iq_config; $iq_fixed['query']['tutor_instructor'] = (string) $iq_users['a'];
	$iq_visitor = $iq_config; array_unshift( $iq_visitor['facets'], array( 'type' => 'tutor-instructor', 'heading' => 'Course instructor' ) );
	$iq_visitor['facets'][] = array( 'type' => 'reset' ); $iq_visitor['facets'][] = array( 'type' => 'active-filters' );
	$iq_card = '<!-- wp:gridmaster/card --><!-- wp:gridmaster/title /--><!-- /wp:gridmaster/card -->';
	$iq_grid = Grid_Repository::save( array( 'title' => 'Instructor visitor', 'config' => $iq_visitor, 'block_content' => $iq_card ) );
	$iq_fixed_grid = Grid_Repository::save( array( 'title' => 'Instructor fixed', 'config' => $iq_fixed, 'block_content' => $iq_card ) );
	$iq_pro = class_exists( '\GridMasterPro\Query\Tutor_Instructor_Query' );
	gm_check( $iq_pro === in_array( 'tutor-instructor-query', Source_Registry::get( 'tutor-lms/courses' )['capabilities'], true ), 'Required native instructor query capability follows the ready edition/provider' );
	foreach ( array( null, false, true, 0, '0', '-1', '+1', '01', '1x', ' 1', '1 ', array( 1 ), 1.5, '9223372036854775808' ) as $bad ) {
		$invalid = $iq_config; $invalid['query']['tutor_instructor'] = $bad;
		gm_check( is_wp_error( Runtime_Policy::validate( $invalid, array() ) ) && null === Query_Builder::matching_ids_sql( Source_Registry::query_config( $invalid ) ), 'Malformed saved instructor identity never becomes a neutral rule' );
	}
	if ( ! $iq_pro ) {
		gm_check( is_wp_error( Runtime_Policy::validate( $iq_fixed, array() ) ) && null === Query_Builder::matching_ids_sql( Source_Registry::query_config( $iq_fixed ) ) && 503 === gm_request( 'POST', '/gridmaster/v2/grids/' . $iq_fixed_grid . '/render' )->get_status(), 'Free preserves required instructor rules without broadening results' );
		gm_check( is_wp_error( Runtime_Policy::validate( $iq_visitor, array() ) ) && 503 === gm_request( 'POST', '/gridmaster/v2/grids/' . $iq_grid . '/render' )->get_status(), 'Free preserves required visitor instructor filter without dropping it' );
		return;
	}
	$iq_key = \GridMasterPro\Facets\Tutor_Instructor_Facet::KEY;
	wp_dequeue_style( 'gridmaster-pro-facets' ); \GridMasterPro\Assets\Pro_Assets::detect_and_enqueue_from_content( '', $iq_visitor );
	gm_check( wp_style_is( 'gridmaster-pro-facets', 'enqueued' ), 'Ready enabled instructor facet conditionally enqueues the existing facet styles' );
	$iq_sql_before = $wpdb->num_queries; $iq_other_payload = array( 'html' => '<p>Unrelated grid</p>', 'success' => true );
	gm_check( $iq_other_payload === \GridMasterPro\Facets\Tutor_Instructor_Facet::response( $iq_other_payload, $iq_fixed_grid, array() ) && $iq_sql_before === $wpdb->num_queries, 'Unrelated rendered grids do not read definitions or aggregate instructor options' );
	$iq_sets = array( 'a' => array( $iq_courses['one'], $iq_courses['four'] ), 'b' => array( $iq_courses['one'], $iq_courses['two'] ), 'c' => array( $iq_courses['two'], $iq_courses['three'] ), 'private' => array() );
	$iq_assert_set = static function ( $config, $runtime, $expected, $label ) use ( $wpdb ) {
		$projection = Source_Registry::query_config( $config ); $actual = array_map( 'intval', wp_list_pluck( Query_Builder::execute( $projection, $runtime )->posts, 'ID' ) );
		$sql = Query_Builder::matching_ids_sql( $projection, $runtime ); $compiled = $sql ? array_map( 'intval', $wpdb->get_col( $sql ) ) : array();
		sort( $actual ); sort( $expected ); sort( $compiled );
		gm_check( true === Runtime_Policy::validate( $config, $runtime ) && $actual === $expected && $compiled === $expected, $label );
	};
	foreach ( $iq_sets as $key => $expected ) {
		$fixed = $iq_config; $fixed['query']['tutor_instructor'] = (string) $iq_users[ $key ];
		$runtime = array( 'meta' => array( $iq_key => (string) $iq_users[ $key ] ) );
		$iq_assert_set( $fixed, array(), $expected, 'Fixed primary/additional instructor SQL/results match independent oracle: ' . $key );
		$iq_assert_set( $iq_visitor, $runtime, $expected, 'Visitor primary/additional instructor SQL/results match independent oracle: ' . $key );
		$counts = \GridMasterPro\Facets\Facet_Recounter::compute_counts( $iq_visitor, $runtime );
		gm_check( count( $expected ) === ( $counts['counts']['course-category'][ $category ] ?? 0 ), 'Instructor restrictions scope shared taxonomy counts: ' . $key );
	}
	foreach ( array( null, 1, '01', '-1', '1x', '9223372036854775808', array(), array( '1', '2' ), array( array( '1' ) ) ) as $bad ) {
		$runtime = array( 'meta' => array( $iq_key => $bad ) );
		gm_check( is_wp_error( Runtime_Policy::validate( $iq_visitor, $runtime ) ) && null === Query_Builder::matching_ids_sql( Source_Registry::query_config( $iq_visitor ), $runtime ), 'Malformed visitor instructor state never compiles a broader query' );
	}
	$singleton = array( 'meta' => array( $iq_key => array( (string) $iq_users['b'] ) ) );
	$iq_assert_set( $iq_visitor, $singleton, $iq_sets['b'], 'Singleton URL/history instructor identity has the same meaning' );
	gm_check( is_wp_error( Runtime_Policy::validate( $iq_config, $singleton ) ), 'An undeclared instructor control grants no public runtime state' );
	$conflict = $iq_visitor; $conflict['facets'][] = array( 'type' => 'meta-filter', 'meta_key' => $iq_key );
	gm_check( is_wp_error( Runtime_Policy::validate( $conflict, array() ) ) && null === Query_Builder::matching_ids_sql( Source_Registry::query_config( $conflict ) ), 'A generic field cannot reuse the native instructor virtual identity' );
	$iq_both = $iq_visitor; $iq_both['query']['tutor_instructor'] = (string) $iq_users['a'];
	$iq_assert_set( $iq_both, array( 'meta' => array( $iq_key => (string) $iq_users['b'] ) ), array( $iq_courses['one'] ), 'Fixed and visitor instructor constraints are ANDed, retaining courses shared by both' );
	$iq_assert_set( $iq_both, array( 'meta' => array( $iq_key => (string) $iq_users['c'] ) ), array(), 'An incompatible visitor cannot widen the fixed instructor restriction' );
	$iq_assert_set( $iq_fixed, array( 'search' => 'two' ), array(), 'Search cannot widen the saved instructor restriction' );
	$iq_assert_set( $iq_visitor, array( 'meta' => array( $iq_key => '999999999' ) ), array(), 'Unknown instructor identities match no courses without looking up a private user');
	foreach ( array( null, 'wordpress/posts', 'edd/downloads' ) as $wrong_source ) {
		$invalid = $iq_fixed; if ( null === $wrong_source ) { unset( $invalid['source'] ); } else { $invalid['source']['id'] = $wrong_source; }
		gm_check( ! Source_Registry::validate_config( $invalid ) && null === Query_Builder::matching_ids_sql( Source_Registry::query_config( $invalid ) ), 'Required instructor rules cannot run through a generic or different source' );
	}
	$iq_level = $iq_fixed; $iq_level['query']['tutor_difficulty'] = 'expert'; $iq_assert_set( $iq_level, array(), array( $iq_courses['four'] ), 'Difficulty and instructor restrictions compose independently' );
	$iq_options_for = static function ( $config, $runtime = array() ) { return \GridMasterPro\Facets\Tutor_Instructor_Facet::options( $config, $runtime ); };
	$options = $iq_options_for( $iq_visitor, array( 'meta' => array( $iq_key => (string) $iq_users['b'] ) ) );
	$map = array_column( $options['options'], 'count', 'id' );
	gm_check( ! $options['unavailable'] && 3 === count( $map ) && 2 === $map[ $iq_users['a'] ] && 2 === $map[ $iq_users['b'] ] && 2 === $map[ $iq_users['c'] ] && false === strpos( wp_json_encode( $options ), 'INSTRUCTOR_QUERY_PRIVATE' ), 'Instructor contextual counts exclude only their own visitor selection, deduplicate relationships and hide non-public-only users' );
	$fixed_options = $iq_options_for( $iq_both ); $fixed_map = array_column( $fixed_options['options'], 'count', 'id' );
	gm_check( 2 === $fixed_map[ $iq_users['a'] ] && 1 === $fixed_map[ $iq_users['b'] ] && ! isset( $fixed_map[ $iq_users['c'] ] ), 'Instructor choices/counts preserve the fixed instructor constraint' );
	$search_options = $iq_options_for( $iq_visitor, array( 'search' => 'one' ) );
	gm_check( 2 === count( $search_options['options'] ) && array( 1, 1 ) === array_column( $search_options['options'], 'count' ), 'Sibling search narrows public instructor options/counts' );
	$queries = $wpdb->num_queries; $iq_options_for( $iq_visitor );
	gm_check( 1 === $wpdb->num_queries - $queries, 'Public instructor option aggregation adds one bounded SQL, with no per-option query' );
	$initial = \GridMaster\Engine\Grid_Renderer::render_grid( $iq_grid );
	$rest = gm_request( 'POST', '/gridmaster/v2/grids/' . $iq_grid . '/render', $singleton );
	gm_check( 200 === $rest->get_status() && isset( $rest->get_data()['tutor_instructor_options'] ) && false !== strpos( $initial, 'data-gm-facet-type="tutor-instructor"' ) && false === strpos( wp_json_encode( $rest->get_data() ), 'INSTRUCTOR_QUERY_PRIVATE' ), 'Initial and saved REST share styled accessible instructor choices and additive bounded response' );
	foreach ( array( 0, $admin ) as $viewer ) { wp_set_current_user( $viewer ); gm_check( $options === $iq_options_for( $iq_visitor, array( 'meta' => array( $iq_key => (string) $iq_users['b'] ) ) ), 'Public instructor choices/counts are guest/admin invariant' ); }
	$before_version = (int) get_option( 'gridmaster_recount_cache_ver', 1 );
	update_user_meta( $iq_users['b'], '_tutor_instructor_status', 'blocked' );
	$counts = \GridMasterPro\Facets\Facet_Recounter::compute_counts( $iq_visitor, $singleton );
	gm_check( (int) get_option( 'gridmaster_recount_cache_ver', 1 ) > $before_version && 0 === ( $counts['counts']['course-category'][ $category ] ?? 0 ) && ! in_array( (string) $iq_users['b'], array_column( $iq_options_for( $iq_visitor )['options'], 'id' ), true ), 'Instructor status changes invalidate warmed taxonomy counts and remove public choices' );
	update_user_meta( $iq_users['b'], '_tutor_instructor_status', 'approved' );
	$iq_assert_set( $iq_visitor, $singleton, $iq_sets['b'], 'Restored approval recovers native instructor results without grid migration' );
	$missing = static function ( $caps, $id ) { return 'tutor-lms/courses' === $id ? array_values( array_diff( $caps, array( 'tutor-instructor-query', 'tutor-instructor' ) ) ) : $caps; };
	add_filter( 'gridmaster_content_source_capabilities', $missing, 100, 2 );
	try { gm_check( 503 === gm_request( 'POST', '/gridmaster/v2/grids/' . $iq_fixed_grid . '/render' )->get_status() && null === Query_Builder::matching_ids_sql( Source_Registry::query_config( $iq_fixed ) ) && $iq_options_for( $iq_visitor )['unavailable'], 'Missing provider never drops saved restrictions or reuses warmed options/counts' ); }
	finally { remove_filter( 'gridmaster_content_source_capabilities', $missing, 100 ); }
	update_option( 'tutor_option', array_merge( $iq_options, array( 'display_course_instructors' => 'off' ) ), false );
	gm_check( is_wp_error( Runtime_Policy::validate( $iq_fixed, array() ) ) && $iq_options_for( $iq_visitor )['unavailable'], 'Hidden instructor policy prevents required queries and public choice disclosure' );
	update_option( 'tutor_option', $iq_options, false );
	$policy = static function () { throw new RuntimeException( 'INSTRUCTOR_QUERY_PRIVATE_POLICY' ); }; add_filter( 'display_course_instructors', $policy );
	try { gm_check( is_wp_error( Runtime_Policy::validate( $iq_visitor, array() ) ) && $iq_options_for( $iq_visitor )['unavailable'], 'Unknown instructor policy is not bypassed or invoked by query/options' ); } finally { remove_filter( 'display_course_instructors', $policy ); }
	if ( getenv( 'GM_TEST_TUTOR_BROWSER_JSON' ) && 'paired' === ( $_SERVER['argv'][1] ?? '' ) ) {
		$iq_browser_fixed = Grid_Repository::save( array( 'title' => 'Fixed and visitor instructor', 'config' => $iq_both, 'block_content' => $iq_card ) );
		$responses = array();
		foreach ( array( 'all' => $iq_grid, 'fixed' => $iq_browser_fixed ) as $kind => $grid_id ) {
			foreach ( array( '', (string) $iq_users['a'], (string) $iq_users['b'], (string) $iq_users['c'] ) as $value ) {
				$r = gm_request( 'POST', '/gridmaster/v2/grids/' . $grid_id . '/render', array( 'meta' => array( $iq_key => $value ) ) );
				gm_check( 200 === $r->get_status(), 'Native instructor browser response is an actual successful public result' ); $responses[ $kind . '|' . $value . '|' ] = $r->get_data();
			}
		}
		$r = gm_request( 'POST', '/gridmaster/v2/grids/' . $iq_grid . '/render', array( 'search' => 'one', 'meta' => array( $iq_key => (string) $iq_users['b'] ) ) ); $responses[ 'all|' . $iq_users['b'] . '|one' ] = $r->get_data();
		$r = gm_request( 'POST', '/gridmaster/v2/grids/' . $iq_grid . '/render', array( 'search' => 'missing' ) ); $responses['all||missing'] = $r->get_data();
		$target = getenv( 'GM_TEST_TUTOR_BROWSER_JSON' );
		if ( dirname( realpath( dirname( $target ) ) ) !== realpath( __DIR__ ) || 0 !== strpos( basename( dirname( $target ) ), '.native-tutor-' ) || 'courses.json' !== basename( $target ) ) { throw new RuntimeException( 'Invalid owned instructor query output.' ); }
		$recording = json_decode( file_get_contents( $target ), true ); $recording['instructorFilters'] = array( 'html' => $initial . \GridMaster\Engine\Grid_Renderer::render_grid( $iq_browser_fixed ), 'fixed_id' => $iq_browser_fixed, 'ids' => $iq_users, 'responses' => $responses ); file_put_contents( $target, wp_json_encode( $recording ) );
	}
	$iq_addons = get_option( \GridMaster\Integrations\Addons::OPTION, null );
	update_option( \GridMaster\Integrations\Addons::OPTION, array( 'schema_version' => 1, 'addons' => array() ), false );
	gm_check( is_wp_error( Runtime_Policy::validate( $iq_fixed, array() ) ) && $iq_options_for( $iq_visitor )['unavailable'], 'Disabled Tutor overrides warm instructor query and option capabilities' );
	gm_check( '' === \GridMasterPro\Facets\Tutor_Instructor_Facet::render( array( 'type' => 'tutor-instructor', 'grid_config' => $iq_visitor ), 1 ), 'A direct facet render remains dormant after the addon is disabled' );
	if ( null === $iq_addons ) { delete_option( \GridMaster\Integrations\Addons::OPTION ); } else { update_option( \GridMaster\Integrations\Addons::OPTION, $iq_addons, false ); }
	gm_check( true === Runtime_Policy::validate( $iq_fixed, array() ) && ! $iq_options_for( $iq_visitor )['unavailable'], 'Re-enabled Tutor restores saved instructor rules and choices without migration' );
	$failure = static function ( $sql ) { if ( false !== strpos( $sql, 'COUNT(DISTINCT instructors.course_id)' ) ) { throw new RuntimeException( 'INSTRUCTOR_QUERY_PRIVATE_STORAGE' ); } return $sql; }; add_filter( 'query', $failure );
	try { gm_check( $iq_options_for( $iq_visitor )['unavailable'] && array() === $iq_options_for( $iq_visitor )['options'], 'Storage failure returns a redacted unavailable option list, never false counts' ); } finally { remove_filter( 'query', $failure ); }
	if ( 'paired' === ( $_SERVER['argv'][1] ?? '' ) && 'lesson' === tutor()->lesson_post_type ) {
		foreach ( range( 1, 98 ) as $index ) {
			$wpdb->insert( $wpdb->users, array( 'user_login' => 'gm_iq_limit_' . $index, 'user_pass' => 'fixture-no-login', 'display_name' => 'Limit instructor ' . $index, 'user_nicename' => 'gm-iq-limit-' . $index, 'user_registered' => current_time( 'mysql' ) ) ); $id = (int) $wpdb->insert_id;
			update_user_meta( $id, '_tutor_instructor_status', 'approved' ); add_user_meta( $id, '_tutor_instructor_course_id', $iq_courses['one'] );
			if ( 97 === $index ) { gm_check( 100 === count( $iq_options_for( $iq_visitor )['options'] ), 'One hundred contextual instructors are supported without truncation' ); }
		}
		gm_check( $iq_options_for( $iq_visitor )['unavailable'] && array() === $iq_options_for( $iq_visitor )['options'], 'One hundred and one choices reports unavailable instead of silently truncating a directory' );
	}
	gm_check( (string) $iq_users['a'] === Grid_Repository::get( $iq_fixed_grid )->config['query']['tutor_instructor'], 'Native query/options reads retain saved fixed instructor definitions' );
	printf( "Native instructor query/fixed/visitor options: public primary/co-instructor sets, distinct contextual counts and bounded one-query choices.\n" );
} finally {
	if ( null === $iq_before ) { delete_option( 'tutor_option' ); } else { update_option( 'tutor_option', $iq_before, false ); }
	wp_set_current_user( $iq_user );
}
