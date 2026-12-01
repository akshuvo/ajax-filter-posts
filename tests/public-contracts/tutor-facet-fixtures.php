<?php
/** Native public visitor difficulty: configured grant, exact values, fixed AND visitor. */
if ( ! defined( 'ABSPATH' ) || 'cli' !== PHP_SAPI ) { exit( 1 ); }

use GridMaster\Engine\Query_Builder;
use GridMaster\Engine\Runtime_Policy;
use GridMaster\Sources\Source_Registry;
use GridMaster\Storage\Grid_Repository;

$visitor_course = $difficulty_config;
$visitor_course['query']['posts_per_page'] = 1;
$visitor_course['facets'] = array( array( 'type' => 'tutor-difficulty', 'heading' => 'Course difficulty' ), array( 'type' => 'taxonomy-dropdown', 'taxonomy' => 'course-category' ), array( 'type' => 'search' ), array( 'type' => 'active-filters' ), array( 'type' => 'reset' ) );
$visitor_grid = Grid_Repository::save( array( 'title' => 'Native course visitor filter', 'config' => $visitor_course, 'block_content' => $course_field_card ) );
if ( ! $query_provider ) {
	gm_check( is_wp_error( Runtime_Policy::validate( $visitor_course, array() ) ) && null === Query_Builder::matching_ids_sql( Source_Registry::query_config( $visitor_course ) ) && 503 === gm_request( 'POST', '/gridmaster/v2/grids/' . $visitor_grid . '/render' )->get_status(), 'Free keeps the required native visitor course filter unavailable instead of dropping it' );
	gm_check( 'tutor-difficulty' === Grid_Repository::get( $visitor_grid )->config['facets'][0]['type'], 'Free preserves the native visitor course definition for provider restoration' );
	return;
}
gm_check( in_array( 'tutor-difficulty', Source_Registry::get( 'tutor-lms/courses' )['capabilities'], true ) && ! in_array( 'tutor-difficulty', Source_Registry::get( 'wordpress/posts' )['capabilities'], true ), 'Visitor course capability belongs only to the native ready source' );
$visitor_key = \GridMasterPro\Facets\Tutor_Difficulty_Facet::KEY;
foreach ( array( 'beginner', 'intermediate', 'expert' ) as $level ) {
	$runtime = array( 'meta' => array( $visitor_key => $level ) );
	gm_check( true === Runtime_Policy::validate( $visitor_course, $runtime ), 'Configured visitor course level validates: ' . $level );
	$native_args = ( new \TUTOR\Course_Filter( false ) )->load_listing( array( 'course_per_page' => 100, 'tutor-course-filter-post-ids' => array_values( $level_courses ), 'tutor-course-filter-level' => array( $level ) ), true );
	$native_args['has_password'] = false;
	$expected_ids = wp_list_pluck( ( new WP_Query( $native_args ) )->posts, 'ID' ); sort( $expected_ids );
	$projection = Source_Registry::query_config( $visitor_course );
	$actual_ids = wp_list_pluck( Query_Builder::execute( $projection, $runtime )->posts, 'ID' ); sort( $actual_ids );
	$sql = Query_Builder::matching_ids_sql( $projection, $runtime ); $sql_ids = $sql ? array_map( 'intval', $wpdb->get_col( $sql ) ) : array(); sort( $sql_ids );
	gm_check( $actual_ids === $expected_ids && $sql_ids === $expected_ids && false === strpos( $sql ?: '', "meta_key = 'gm_tutor_difficulty'" ), 'Visitor difficulty result/SQL matches native storage without virtual-key SQL: ' . $level );
	$response = gm_request( 'POST', '/gridmaster/v2/grids/' . $visitor_grid . '/render', $runtime );
	$html = $response->get_data()['html'] ?? '';
	gm_check( 200 === $response->get_status() && false !== strpos( $html, 'data-gm-facet-type="tutor-difficulty"' ) && false !== strpos( $html, 'data-gm-meta-label="Course difficulty"' ) && false === strpos( $html, '_tutor_course_level' ), 'Native visitor REST uses an accessible public control and hides raw storage identity: ' . $level );
	$counts = \GridMasterPro\Facets\Facet_Recounter::compute_counts( $visitor_course, $runtime );
	gm_check( 1 === ( $counts['counts']['course-category'][ $category ] ?? null ), 'Visitor difficulty scopes contextual taxonomy counts: ' . $level );
}
$singleton = array( 'meta' => array( $visitor_key => array( 'beginner' ) ) );
gm_check( true === Runtime_Policy::validate( $visitor_course, $singleton ) && array( $courses['free'] ) === wp_list_pluck( Query_Builder::execute( Source_Registry::query_config( $visitor_course ), $singleton )->posts, 'ID' ), 'Singleton array history/URL state has the same native visitor meaning' );
foreach ( array( 'advanced', 'all_levels', array( 'beginner', 'expert' ), array(), array( array( 'beginner' ) ), null, 1 ) as $bad_level ) {
	$bad_runtime = array( 'meta' => array( $visitor_key => $bad_level ) );
	gm_check( is_wp_error( Runtime_Policy::validate( $visitor_course, $bad_runtime ) ) && null === Query_Builder::matching_ids_sql( Source_Registry::query_config( $visitor_course ), $bad_runtime ), 'Malformed or ambiguous visitor course values never widen SQL results' );
}
$no_control = $visitor_course; $no_control['facets'] = array( array( 'type' => 'search' ) );
gm_check( is_wp_error( Runtime_Policy::validate( $no_control, array( 'meta' => array( $visitor_key => 'expert' ) ) ) ), 'An undeclared virtual course control grants no public query access' );
$conflict = $visitor_course; $conflict['facets'][] = array( 'type' => 'meta-filter', 'meta_key' => $visitor_key );
gm_check( is_wp_error( Runtime_Policy::validate( $conflict, array() ) ) && null === Query_Builder::matching_ids_sql( Source_Registry::query_config( $conflict ) ), 'A generic field cannot ambiguously share the native course identity' );
$fixed_visitor = $visitor_course; $fixed_visitor['query']['tutor_difficulty'] = 'beginner';
$fixed_visitor_grid = Grid_Repository::save( array( 'title' => 'Fixed and visitor course difficulty', 'config' => $fixed_visitor, 'block_content' => $course_field_card ) );
foreach ( array( '' => 1, 'beginner' => 1, 'expert' => 0 ) as $level => $expected_count ) {
	$runtime = array( 'meta' => array( $visitor_key => $level ) );
	$query = Query_Builder::execute( Source_Registry::query_config( $fixed_visitor ), $runtime );
	$counts = \GridMasterPro\Facets\Facet_Recounter::compute_counts( $fixed_visitor, $runtime );
	gm_check( $expected_count === $query->post_count && $expected_count === ( $counts['counts']['course-category'][ $category ] ?? null ), 'Fixed and visitor course rules AND without overriding each other: ' . $level );
}
$remove_course_filter = static function ( $caps, $id ) { return 'tutor-lms/courses' === $id ? array_values( array_diff( $caps, array( 'tutor-difficulty' ) ) ) : $caps; };
add_filter( 'gridmaster_content_source_capabilities', $remove_course_filter, 100, 2 );
gm_check( is_wp_error( Runtime_Policy::validate( $visitor_course, array() ) ) && null === Query_Builder::matching_ids_sql( Source_Registry::query_config( $visitor_course ) ), 'A missing required course control provider fails closed even without active visitor state' );
remove_filter( 'gridmaster_content_source_capabilities', $remove_course_filter, 100 );
gm_check( 200 === gm_request( 'POST', '/gridmaster/v2/grids/' . $visitor_grid . '/render' )->get_status(), 'Native visitor filter recovers after provider restoration without config changes' );
if ( getenv( 'GM_TEST_TUTOR_BROWSER_JSON' ) && 'paired' === ( $_SERVER['argv'][1] ?? '' ) ) {
	$target = getenv( 'GM_TEST_TUTOR_BROWSER_JSON' );
	if ( dirname( realpath( dirname( $target ) ) ) !== realpath( __DIR__ ) || 0 !== strpos( basename( dirname( $target ) ), '.native-tutor-' ) || 'courses.json' !== basename( $target ) ) { throw new RuntimeException( 'Invalid owned visitor course browser output.' ); }
	$fixture = json_decode( file_get_contents( $target ), true );
	$fixture['difficulty'] = array( 'html' => \GridMaster\Engine\Grid_Renderer::render_grid( $visitor_grid ) . \GridMaster\Engine\Grid_Renderer::render_grid( $fixed_visitor_grid ), 'responses' => array(), 'fixed_id' => $fixed_visitor_grid );
	foreach ( array( $visitor_grid, $fixed_visitor_grid ) as $snapshot_course_grid_id ) {
		foreach ( array( '', 'beginner', 'intermediate', 'expert' ) as $snapshot_course_level ) {
			$snapshot_course_runtime = array( 'meta' => '' === $snapshot_course_level ? array() : array( $visitor_key => $snapshot_course_level ) );
			$snapshot_course_response = gm_request( 'POST', '/gridmaster/v2/grids/' . $snapshot_course_grid_id . '/render', $snapshot_course_runtime );
			gm_check( 200 === $snapshot_course_response->get_status(), 'Native visitor response snapshot succeeds: ' . $snapshot_course_grid_id . '/' . $snapshot_course_level );
			$fixture['difficulty']['responses'][ ( $snapshot_course_grid_id === $fixed_visitor_grid ? 'fixed' : 'all' ) . '|' . $snapshot_course_level ] = $snapshot_course_response->get_data();
		}
	}
	file_put_contents( $target, wp_json_encode( $fixture ) );
}
