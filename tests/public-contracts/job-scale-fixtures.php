<?php
/** Optional native catalogue benchmark; runner owns and drops this entire database. */
if ( ! defined( 'ABSPATH' ) || 'cli' !== PHP_SAPI || 'native' !== getenv( 'GM_TEST_WPJM' ) ) { exit( 1 ); }
$job_scale_size = (int) getenv( 'GM_TEST_JOB_SCALE' );
if ( ! in_array( $job_scale_size, array( 1000, 10000, 100000 ), true ) ) { throw new RuntimeException( 'Choose a bounded job scale fixture: 1000, 10000 or 100000.' ); }
$job_scale_term = wp_insert_term( 'Native scale fixture', 'job_listing_type' );
if ( is_wp_error( $job_scale_term ) ) { throw new RuntimeException( 'Cannot create isolated job fixture term.' ); }
$job_scale_first = (int) $wpdb->get_var( "SELECT MAX(ID) FROM {$wpdb->posts}" ) + 1;
$job_scale_date = current_time( 'mysql' );
$job_scale_past = current_datetime()->modify( '-1 day' )->format( 'Y-m-d' );
$job_scale_future = current_datetime()->modify( '+1 day' )->format( 'Y-m-d' );
$job_scale_expected = array( 'open' => 0, 'remote' => 0, 'london' => 0, 'remote_london' => 0 );
$job_scale_setup = microtime( true );
for ( $job_scale_offset = 0; $job_scale_offset < $job_scale_size; $job_scale_offset += 500 ) {
	$posts_sql = $meta_sql = $terms_sql = array();
	for ( $job_scale_index = $job_scale_offset; $job_scale_index < min( $job_scale_offset + 500, $job_scale_size ); ++$job_scale_index ) {
		$job_scale_id = $job_scale_first + $job_scale_index;
		$job_scale_private = 0 === $job_scale_index % 11;
		$job_scale_filled = 0 === $job_scale_index % 5;
		$job_scale_expired = 0 === $job_scale_index % 7;
		$job_scale_remote = 0 === $job_scale_index % 2;
		$job_scale_london = 0 === $job_scale_index % 3;
		$posts_sql[] = $wpdb->prepare( '(%d,%s,%s,%s,%s,%s)', $job_scale_id, $job_scale_date, $job_scale_date, 'Scale job ' . $job_scale_index, $job_scale_private ? 'private' : 'publish', 'job_listing' );
		foreach ( array( '_filled' => $job_scale_filled ? '1' : '0', '_job_expires' => $job_scale_expired ? $job_scale_past : $job_scale_future, '_remote_position' => $job_scale_remote ? '1' : '0', '_job_location' => $job_scale_london ? 'London' : 'Paris' ) as $key => $value ) {
			$meta_sql[] = $wpdb->prepare( '(%d,%s,%s)', $job_scale_id, $key, $value );
		}
		$terms_sql[] = $wpdb->prepare( '(%d,%d,0)', $job_scale_id, $job_scale_term['term_taxonomy_id'] );
		if ( ! $job_scale_private && ! $job_scale_filled && ! $job_scale_expired ) {
			++$job_scale_expected['open'];
			if ( $job_scale_remote ) { ++$job_scale_expected['remote']; }
			if ( $job_scale_london ) { ++$job_scale_expected['london']; }
			if ( $job_scale_remote && $job_scale_london ) { ++$job_scale_expected['remote_london']; }
		}
	}
	foreach ( array( "INSERT INTO {$wpdb->posts} (ID,post_date,post_date_gmt,post_title,post_status,post_type) VALUES " . implode( ',', $posts_sql ), "INSERT INTO {$wpdb->postmeta} (post_id,meta_key,meta_value) VALUES " . implode( ',', $meta_sql ), "INSERT INTO {$wpdb->term_relationships} (object_id,term_taxonomy_id,term_order) VALUES " . implode( ',', $terms_sql ) ) as $sql ) {
		if ( false === $wpdb->query( $sql ) ) { throw new RuntimeException( 'Cannot insert isolated job scale fixtures.' ); }
	}
}
wp_update_term_count( array( $job_scale_term['term_taxonomy_id'] ), 'job_listing_type' );
wp_cache_flush();
printf( "Native job scale setup: %d posts, %d metadata rows, %.2f seconds (disposable database only).\n", $job_scale_size, 4 * $job_scale_size, microtime( true ) - $job_scale_setup );
$job_scale_config = \GridMaster\Storage\Grid_Repository::default_config();
$job_scale_config['source'] = array( 'id' => 'wp-job-manager/open-jobs', 'schema_version' => 1 );
$job_scale_config['query'] = array( 'post_type' => 'job_listing', 'posts_per_page' => 20, 'orderby' => 'ID', 'order' => 'ASC', 'tax_query' => array( array( 'taxonomy' => 'job_listing_type', 'terms' => array( $job_scale_term['term_id'] ) ) ) );
$job_scale_config['facets'] = array( array( 'type' => 'job-remote' ), array( 'type' => 'job-location' ), array( 'type' => 'taxonomy-tabs', 'taxonomy' => 'job_listing_type', 'include_terms' => array( $job_scale_term['term_id'] ) ) );
$job_scale_query = \GridMaster\Sources\Source_Registry::query_config( $job_scale_config );
foreach ( array( 'open' => array(), 'remote' => array( 'meta' => array( 'gm_wpjm_remote' => 'remote' ) ), 'london' => array( 'meta' => array( 'gm_wpjm_location' => 'London' ) ), 'remote_london' => array( 'meta' => array( 'gm_wpjm_remote' => 'remote', 'gm_wpjm_location' => 'London' ) ) ) as $job_scale_case => $job_scale_runtime ) {
	$job_scale_started = microtime( true );
	$job_scale_queries = $wpdb->num_queries;
	$job_scale_result = \GridMaster\Engine\Query_Builder::execute( $job_scale_query, $job_scale_runtime );
	$job_scale_elapsed = microtime( true ) - $job_scale_started;
	gm_check( $job_scale_expected[ $job_scale_case ] === (int) $job_scale_result->found_posts && 20 === count( $job_scale_result->posts ), 'Native scale result oracle: ' . $job_scale_case );
	$job_scale_page = $job_scale_runtime; $job_scale_page['paged'] = 2;
	$job_scale_next = \GridMaster\Engine\Query_Builder::execute( $job_scale_query, $job_scale_page );
	gm_check( ! array_intersect( wp_list_pluck( $job_scale_result->posts, 'ID' ), wp_list_pluck( $job_scale_next->posts, 'ID' ) ), 'Native scale adjacent pages do not overlap: ' . $job_scale_case );
	$job_scale_counts = \GridMasterPro\Facets\Facet_Recounter::compute_counts( $job_scale_config, $job_scale_runtime );
	gm_check( $job_scale_expected[ $job_scale_case ] === ( $job_scale_counts['counts']['job_listing_type'][ $job_scale_term['term_id'] ] ?? null ), 'Native scale taxonomy counts agree: ' . $job_scale_case );
	printf( "Native job scale %s: %d matches, first result %.1f ms; %d SQL queries including second page/recount.\n", $job_scale_case, $job_scale_result->found_posts, 1000 * $job_scale_elapsed, $wpdb->num_queries - $job_scale_queries );
}
