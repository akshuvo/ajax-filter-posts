<?php
/** Actual native course query oracle, public-only fixture rows, no enrollment mutations. */
if ( ! defined( 'ABSPATH' ) || 'cli' !== PHP_SAPI ) { exit( 1 ); }

use GridMaster\Engine\Query_Builder;
use GridMaster\Engine\Runtime_Policy;
use GridMaster\Sources\Source_Registry;
use GridMaster\Sources\Tutor_Catalogue;
use GridMaster\Storage\Grid_Repository;

$course_type = tutor()->course_post_type;
$course_source = Source_Registry::get( 'tutor-lms/courses' );
gm_check( $course_source['available'] && array( $course_type ) === $course_source['post_types'] && class_exists( '\GridMasterPro\Blocks\Pro_Blocks' ) === in_array( 'tutor-fields', $course_source['capabilities'], true ), 'Native source publishes configured course identity and only loaded capabilities' );
$courses = array();
foreach ( array( 'free', 'paid', 'private', 'password', 'draft' ) as $kind ) {
	$wpdb->insert( $wpdb->posts, array( 'post_type' => $course_type, 'post_status' => in_array( $kind, array( 'private', 'draft' ), true ) ? $kind : 'publish', 'post_password' => 'password' === $kind ? 'secret' : '', 'post_title' => 'Course catalogue ' . $kind, 'post_excerpt' => 'Course overview ' . $kind, 'post_author' => $admin, 'post_date' => current_time( 'mysql' ), 'post_date_gmt' => current_time( 'mysql', true ) ) );
	$courses[ $kind ] = (int) $wpdb->insert_id;
	clean_post_cache( $wpdb->insert_id );
	update_post_meta( $courses[ $kind ], '_tutor_course_price_type', 'paid' === $kind ? 'paid' : 'free' );
	update_post_meta( $courses[ $kind ], '_tutor_is_public_course', 'no' );
}
$category = wp_insert_term( 'Native course category', 'course-category' )['term_id'];
$private_category = wp_insert_term( 'PRIVATE_COURSE_CATEGORY', 'course-category' )['term_id'];
foreach ( $courses as $kind => $id ) { wp_set_post_terms( $id, array( in_array( $kind, array( 'free', 'paid' ), true ) ? $category : $private_category ), 'course-category' ); }
$course_config = Grid_Repository::default_config();
$course_config['source'] = array( 'id' => 'tutor-lms/courses', 'schema_version' => 1 );
$course_config['query'] = array( 'post_type' => $course_type, 'posts_per_page' => 1, 'orderby' => 'ID', 'order' => 'ASC', 'post__in' => implode( ',', $courses ) );
$course_config['facets'] = array( array( 'type' => 'taxonomy-dropdown', 'taxonomy' => 'course-category' ), array( 'type' => 'search' ), array( 'type' => 'reset' ) );
$course_query = Source_Registry::query_config( $course_config );
$native_args = ( new \TUTOR\Course_Filter( false ) )->load_listing( array( 'course_per_page' => 100, 'tutor-course-filter-post-ids' => array_values( $courses ) ), true );
$native_args['has_password'] = false; // GridMaster's stricter public-card boundary.
$native_ids = wp_list_pluck( ( new WP_Query( $native_args ) )->posts, 'ID' ); sort( $native_ids );
$expected = array( $courses['free'], $courses['paid'] ); sort( $expected );
gm_check( $native_ids === $expected && tutor_utils()->is_course_purchasable( $courses['paid'] ) && ! tutor_utils()->is_course_purchasable( $courses['free'] ), 'Native catalogue includes free and paid public overviews independently of learning-public mode' );
foreach ( array( 0, $admin ) as $viewer ) {
	wp_set_current_user( $viewer );
	gm_check( true === Runtime_Policy::validate( $course_config, array() ), 'Native course source validates independently of viewer identity: ' . $viewer );
	$page_one = Query_Builder::execute( $course_query );
	$page_two = Query_Builder::execute( $course_query, array( 'paged' => 2 ) );
	gm_check( array( $courses['free'] ) === wp_list_pluck( $page_one->posts, 'ID' ) && array( $courses['paid'] ) === wp_list_pluck( $page_two->posts, 'ID' ) && 2 === (int) $page_one->found_posts && 2 === (int) $page_one->max_num_pages, 'Native source preserves bounded pagination and totals for viewer ' . $viewer );
	$sql = Query_Builder::matching_ids_sql( $course_query );
	$actual = $sql ? array_map( 'intval', $wpdb->get_col( $sql ) ) : array(); sort( $actual );
	gm_check( $actual === $native_ids, 'Native source aggregate projection matches the public oracle for viewer ' . $viewer );
}
wp_set_current_user( 0 );
gm_check( array( $courses['paid'] ) === wp_list_pluck( Query_Builder::execute( $course_query, array( 'search' => 'catalogue paid' ) )->posts, 'ID' ), 'Course search stays inside the saved native source' );
$course_options = \GridMaster\Facets\Term_Options::get( array( 'grid_config' => $course_config ), array(), array( 'taxonomy' => 'course-category' ) );
gm_check( ! is_wp_error( $course_options ) && array( $category ) === wp_list_pluck( $course_options, 'term_id' ) && 2 === $course_options[0]->count, 'Native course category options/counts exclude private/password/draft courses' );
$course_card = '<!-- wp:gridmaster/card --><!-- wp:gridmaster/title /--><!-- wp:gridmaster/excerpt /--><!-- wp:gridmaster/read-more /--><!-- /wp:gridmaster/card -->';
$course_grid = Grid_Repository::save( array( 'title' => 'Native public course catalogue', 'config' => $course_config, 'block_content' => $course_card ) );
$stored_course = Grid_Repository::get( $course_grid )->config;
$course_response = gm_request( 'POST', '/gridmaster/v2/grids/' . $course_grid . '/render', array( 'page' => 2 ) );
$course_html = $course_response->get_data()['html'] ?? '';
gm_check( 200 === $course_response->get_status() && false !== strpos( $course_html, 'Course catalogue paid' ) && false === strpos( $course_html, 'Course catalogue private' ) && false === strpos( $course_html, 'PRIVATE_COURSE_CATEGORY' ), 'Native course REST page returns safe public cards and scoped controls' );
gm_check( false !== strpos( $course_html, esc_url( get_permalink( $courses['paid'] ) ) ) && false === strpos( $course_html, 'tutor-enroll' ), 'Existing detail action hands off to the native course overview without enrollment mutation' );
wp_set_current_user( $admin );
$preview = gm_request( 'POST', '/gridmaster/v2/preview', array( 'config' => $course_config, 'block_content' => $course_card ) );
gm_check( 200 === $preview->get_status() && false !== strpos( wp_json_encode( $preview->get_data() ), 'Course catalogue free' ), 'Native course source renders through the existing manager preview' );
$metadata = gm_request( 'GET', '/gridmaster/v2/meta-data' )->get_data();
$listed = array_values( array_filter( $metadata['sources'], static function ( $source ) { return 'tutor-lms/courses' === $source['id']; } ) );
gm_check( 1 === count( $listed ) && array( $course_type ) === $listed[0]['post_types'] && $listed[0]['available'], 'Builder metadata advertises actual configured native course identity' );
foreach ( array( 'post', array( $course_type, 'post' ), $lesson_type ) as $bad_types ) {
	$invalid = $course_config; $invalid['query']['post_type'] = $bad_types;
	gm_check( ! Source_Registry::validate_config( $invalid ) && null === Query_Builder::matching_ids_sql( Source_Registry::query_config( $invalid ) ), 'Explicit course source cannot widen or substitute its post type' );
}
$forged = $course_query; $forged['post_type'] = 'post';
gm_check( 0 === Query_Builder::execute( $forged )->post_count && null === Query_Builder::matching_ids_sql( $forged ), 'Direct source projection consumers also enforce native course identity' );
$forged = $course_query; $forged['_gm_source']['schema_version'] = 2;
gm_check( null === Query_Builder::matching_ids_sql( $forged ), 'Direct course projection rejects an unknown source schema' );
if ( class_exists( '\GridMasterPro\Facets\Facet_Recounter' ) ) {
	$healthy_counts = \GridMasterPro\Facets\Facet_Recounter::compute_counts( $course_config );
	gm_check( 2 === ( $healthy_counts['counts']['course-category'][ $category ] ?? null ), 'Native course Pro recount warms correct public counts before policy changes' );
}
foreach ( array( 'tutor_course_archive_post_types', 'tutor_get_course_list_filter_args', 'tutor_course_filter_args', 'tutor_limit_course_archive_list_filter' ) as $hook ) {
	$invocations = 0;
	$custom_policy = static function ( $args ) use ( &$invocations ) { ++$invocations; throw new RuntimeException( 'PRIVATE_COURSE_POLICY' ); };
	add_filter( $hook, $custom_policy );
	foreach ( array( 0, $admin ) as $viewer ) {
		wp_set_current_user( $viewer );
		$generic = $course_config; unset( $generic['source'] );
		gm_check( is_wp_error( Runtime_Policy::validate( $course_config, array() ) ) && is_wp_error( Runtime_Policy::validate( $generic, array() ) ) && ! Runtime_Policy::is_public_post( $courses['free'] ), 'Native catalogue policy blocks explicit/generic public authorization: ' . $hook . '/' . $viewer );
		gm_check( null === Query_Builder::matching_ids_sql( $course_query ) && null === Query_Builder::matching_ids_sql( $generic['query'] ) && 0 === Query_Builder::execute( $generic['query'] )->post_count, 'Native catalogue policy declines result/aggregate queries: ' . $hook . '/' . $viewer );
		$blocked = gm_request( 'POST', '/gridmaster/v2/grids/' . $course_grid . '/render' );
		gm_check( 503 === $blocked->get_status() && false === strpos( wp_json_encode( $blocked->get_data() ), 'Course catalogue' ), 'Native catalogue policy returns redacted REST unavailable: ' . $hook . '/' . $viewer );
		gm_check( '' === \GridMaster\Engine\Grid_Renderer::render_block_with_context( parse_blocks( '<!-- wp:gridmaster/excerpt /-->' )[0], $courses['free'], $course_type, 1 ), 'Native catalogue policy protects direct card context: ' . $hook . '/' . $viewer );
	}
	foreach ( array( 'gridmaster', 'am_post_grid', 'asr_ajax' ) as $alias ) {
		$legacy = do_shortcode( '[' . $alias . ' post_type="' . $course_type . '" show_filter="yes" taxonomy="course-category"]' );
		gm_check( false !== strpos( $legacy, 'role="alert"' ) && false === strpos( $legacy, 'Native course category' ), 'Native catalogue policy blocks early legacy controls: ' . $hook . '/' . $alias );
	}
	if ( class_exists( '\GridMasterPro\Facets\Facet_Recounter' ) ) {
		$denied_counts = \GridMasterPro\Facets\Facet_Recounter::compute_counts( $course_config );
		gm_check( in_array( 'course-category', $denied_counts['unavailable'] ?? array(), true ) && array() === $denied_counts['counts'], 'Native catalogue policy returns unavailable Pro counts: ' . $hook );
	}
	gm_check( 0 === $invocations && Runtime_Policy::is_public_post( $public ), 'GridMaster never executes unknown native catalogue callbacks or blocks unrelated posts: ' . $hook );
	remove_filter( $hook, $custom_policy );
	gm_check( true === Runtime_Policy::validate( $course_config, array() ) && 200 === gm_request( 'POST', '/gridmaster/v2/grids/' . $course_grid . '/render' )->get_status(), 'Course catalogue recovers after native policy removal: ' . $hook );
}
gm_check( $stored_course === Grid_Repository::get( $course_grid )->config, 'Native course safety and source queries preserve the stored definition' );
wp_set_current_user( 0 );
require __DIR__ . '/tutor-field-fixtures.php';
