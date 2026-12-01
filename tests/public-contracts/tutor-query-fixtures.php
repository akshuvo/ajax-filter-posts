<?php
/** Compare the fixed native difficulty rule with Tutor's real public filter query. */
if ( ! defined( 'ABSPATH' ) || 'cli' !== PHP_SAPI ) { exit( 1 ); }

use GridMaster\Engine\Query_Builder;
use GridMaster\Engine\Runtime_Policy;
use GridMaster\Sources\Source_Registry;
use GridMaster\Storage\Grid_Repository;

$level_courses = array( 'beginner' => $courses['free'], 'expert' => $courses['paid'] );
foreach ( array( 'intermediate', 'all_levels' ) as $level ) {
	$wpdb->insert( $wpdb->posts, array( 'post_type' => $course_type, 'post_status' => 'publish', 'post_title' => 'Fixed course level ' . $level, 'post_date' => current_time( 'mysql' ), 'post_date_gmt' => current_time( 'mysql', true ), 'post_author' => $admin ) );
	$level_courses[ $level ] = (int) $wpdb->insert_id; clean_post_cache( $wpdb->insert_id );
	wp_set_post_terms( $level_courses[ $level ], array( $category ), 'course-category' );
}
foreach ( $level_courses as $level => $id ) { update_post_meta( $id, '_tutor_course_level', $level ); update_post_meta( $id, 'gm_course_track', 'public-track' ); }
$difficulty_config = $course_config;
$difficulty_config['query']['post__in'] = implode( ',', $level_courses );
$difficulty_config['query']['posts_per_page'] = 10;
$difficulty_grid = Grid_Repository::save( array( 'title' => 'Fixed native course difficulty', 'config' => $difficulty_config ) );
$query_provider = class_exists( '\GridMasterPro\Query\Tutor_Catalogue_Query' );
gm_check( $query_provider === in_array( 'tutor-query', Source_Registry::get( 'tutor-lms/courses' )['capabilities'], true ), 'Native course query capability reflects the loaded edition/provider' );
foreach ( array( '', 'all_levels', 'beginner', 'intermediate', 'expert' ) as $level ) {
	$fixed = $difficulty_config; $fixed['query']['tutor_difficulty'] = $level;
	$neutral = '' === $level || 'all_levels' === $level;
	if ( ! $query_provider && ! $neutral ) {
		gm_check( is_wp_error( Runtime_Policy::validate( $fixed, array() ) ) && null === Query_Builder::matching_ids_sql( Source_Registry::query_config( $fixed ) ), 'Free retains required course difficulty without serving a broad fallback: ' . $level );
		continue;
	}
	$native = ( new \TUTOR\Course_Filter( false ) )->load_listing( array( 'course_per_page' => 100, 'tutor-course-filter-post-ids' => array_values( $level_courses ), 'tutor-course-filter-level' => array( $neutral ? 'all_levels' : $level ) ), true );
	$native['has_password'] = false;
	$expected_ids = wp_list_pluck( ( new WP_Query( $native ) )->posts, 'ID' ); sort( $expected_ids );
	$projection = Source_Registry::query_config( $fixed );
	$actual_ids = wp_list_pluck( Query_Builder::execute( $projection )->posts, 'ID' ); sort( $actual_ids );
	$sql = Query_Builder::matching_ids_sql( $projection );
	$sql_ids = $sql ? array_map( 'intval', $wpdb->get_col( $sql ) ) : array(); sort( $sql_ids );
	gm_check( $expected_ids === $actual_ids && $expected_ids === $sql_ids && ( $neutral ? 4 === count( $expected_ids ) : array( $level_courses[ $level ] ) === $expected_ids ), 'Fixed native difficulty result/SQL sets agree with the real native filter: ' . $level );
	gm_check( true === Runtime_Policy::validate( $fixed, array() ), 'Supported native course difficulty validates: ' . $level );
}
$fixed = $difficulty_config; $fixed['query']['tutor_difficulty'] = 'beginner';
$fixed_grid = Grid_Repository::save( array( 'title' => 'Retained required course difficulty', 'config' => $fixed, 'block_content' => $course_card ) );
$fixed_stored = Grid_Repository::get( $fixed_grid )->config;
$fixed_response = gm_request( 'POST', '/gridmaster/v2/grids/' . $fixed_grid . '/render' );
gm_check( $query_provider ? 200 === $fixed_response->get_status() && false !== strpos( $fixed_response->get_data()['html'] ?? '', 'Course catalogue free' ) && false === strpos( $fixed_response->get_data()['html'] ?? '', 'Course catalogue paid' ) : 503 === $fixed_response->get_status(), 'Required difficulty flows through saved REST or honest missing-provider state' );
foreach ( array( null, array( 'beginner' ), 'advanced', 'all', 'BEGINNER' ) as $invalid_level ) {
	$invalid = $difficulty_config; $invalid['query']['tutor_difficulty'] = $invalid_level;
	gm_check( is_wp_error( Runtime_Policy::validate( $invalid, array() ) ) && null === Query_Builder::matching_ids_sql( Source_Registry::query_config( $invalid ) ), 'Malformed or unsupported native course level never becomes any difficulty' );
}
foreach ( array( 'wordpress/posts', 'edd/downloads', null ) as $wrong_source ) {
	$invalid = $fixed;
	if ( null === $wrong_source ) { unset( $invalid['source'] ); } else { $invalid['source']['id'] = $wrong_source; }
	gm_check( ! Source_Registry::validate_config( $invalid ) && null === Query_Builder::matching_ids_sql( Source_Registry::query_config( $invalid ) ), 'Retained native difficulty needs its exact explicit source' );
}
if ( $query_provider ) {
	$counts = \GridMasterPro\Facets\Facet_Recounter::compute_counts( $fixed );
	gm_check( 1 === ( $counts['counts']['course-category'][ $category ] ?? null ), 'Fixed course difficulty narrows dynamic taxonomy recounts' );
	$options = \GridMaster\Facets\Term_Options::get( array( 'grid_config' => $fixed ), array(), array( 'taxonomy' => 'course-category' ) );
	gm_check( ! is_wp_error( $options ) && 1 === $options[0]->count, 'Initial course options/counts honor the same fixed difficulty' );
	$intersection = $fixed; $intersection['query']['meta_query'] = array( array( 'key' => 'gm_course_track', 'value' => 'other-track', 'compare' => '=' ) );
	gm_check( 0 === Query_Builder::execute( Source_Registry::query_config( $intersection ) )->post_count, 'Native course difficulty ANDs with authored public metadata constraints' );
	$intersection = $fixed; $intersection['query']['post__in'] = (string) $courses['paid'];
	gm_check( 0 === Query_Builder::execute( Source_Registry::query_config( $intersection ) )->post_count, 'Native difficulty cannot replace a saved inclusion restriction' );
	gm_check( 0 === Query_Builder::execute( Source_Registry::query_config( $fixed ), array( 'search' => 'paid' ) )->post_count, 'Course search cannot widen the fixed difficulty' );
	$missing_query_provider = static function ( $caps, $id ) { return 'tutor-lms/courses' === $id ? array_values( array_diff( $caps, array( 'tutor-query' ) ) ) : $caps; };
	add_filter( 'gridmaster_content_source_capabilities', $missing_query_provider, 100, 2 );
	$missing_response = gm_request( 'POST', '/gridmaster/v2/grids/' . $fixed_grid . '/render' );
	$missing_counts = \GridMasterPro\Facets\Facet_Recounter::compute_counts( $fixed );
	gm_check( 503 === $missing_response->get_status() && null === Query_Builder::matching_ids_sql( Source_Registry::query_config( $fixed ) ) && in_array( 'course-category', $missing_counts['unavailable'] ?? array(), true ) && empty( $missing_counts['counts'] ), 'Missing required course provider declines REST/SQL/previously cached counts' );
	remove_filter( 'gridmaster_content_source_capabilities', $missing_query_provider, 100 );
	gm_check( 200 === gm_request( 'POST', '/gridmaster/v2/grids/' . $fixed_grid . '/render' )->get_status(), 'Restoring the course provider recovers without rewriting the rule' );
}
gm_check( $fixed_stored === Grid_Repository::get( $fixed_grid )->config && 'beginner' === $fixed_stored['query']['tutor_difficulty'], 'Difficulty enforcement preserves stored definitions in both editions' );
