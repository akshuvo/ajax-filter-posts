<?php
/** Native Tutor type registrations; privacy prerequisites, not a course integration certification. */
if ( ! defined( 'ABSPATH' ) || 'cli' !== PHP_SAPI ) { exit( 1 ); }

use GridMaster\Engine\Runtime_Policy;
use GridMaster\Engine\Query_Builder;
use GridMaster\Storage\Grid_Repository;

gm_check( $lesson_type === tutor()->lesson_post_type && is_post_type_viewable( $lesson_type ), 'Pinned native Tutor lesson type is publicly queryable, including its configured identity' );
gm_check( is_post_type_viewable( 'tutor_quiz' ) && is_post_type_viewable( 'tutor_assignments' ), 'Pinned native quiz and assignment public flags are not access authorization' );
gm_check( Runtime_Policy::is_public_type( 'gm_public_catalogue' ) && Runtime_Policy::is_public_type( 'post' ), 'Active Tutor leaves unrelated public post types available' );
if ( 'lesson' !== $lesson_type ) { gm_check( Runtime_Policy::is_public_type( 'lesson' ), 'A filtered Tutor lesson identity does not reserve another plugin’s generic lesson name' ); }
$learning_posts = array();
foreach ( array( tutor()->course_post_type, $lesson_type, 'tutor_quiz', 'tutor_assignments' ) as $type ) {
	// Insert core fixture rows without claiming native lesson/course save lifecycle coverage.
	$wpdb->insert( $wpdb->posts, array( 'post_title' => tutor()->course_post_type === $type ? 'Native public course teaser' : 'LEARNING_PRIVATE_SECRET', 'post_content' => tutor()->course_post_type === $type ? 'Public course overview' : 'LEARNING_PRIVATE_BODY', 'post_excerpt' => tutor()->course_post_type === $type ? 'Public summary' : 'LEARNING_PRIVATE_EXCERPT', 'post_status' => 'publish', 'post_type' => $type, 'post_author' => $admin, 'post_date' => current_time( 'mysql' ), 'post_date_gmt' => current_time( 'mysql', true ) ) );
	$learning_posts[ $type ] = (int) $wpdb->insert_id;
	clean_post_cache( $wpdb->insert_id );
}
register_taxonomy( 'gm_learning_topic', array( $lesson_type, 'tutor_quiz', 'tutor_assignments' ), array( 'public' => true ) );
$learning_term = wp_insert_term( 'LEARNING_PRIVATE_OPTION', 'gm_learning_topic' )['term_id'];
wp_set_post_terms( $learning_posts[ $lesson_type ], array( $learning_term ), 'gm_learning_topic' );
$baseline = Grid_Repository::default_config();
$baseline['facets'] = array();
foreach ( array( 0, $admin ) as $viewer ) {
	wp_set_current_user( $viewer );
	foreach ( array( $lesson_type, 'tutor_quiz', 'tutor_assignments' ) as $type ) {
		$config = $baseline;
		$config['query']['post_type'] = $type;
		$config['query']['post__in'] = (string) $learning_posts[ $type ];
		gm_check( is_wp_error( Runtime_Policy::validate( $config, array() ) ), 'Learning type is unavailable as a public grid, viewer/type: ' . $viewer . '/' . $type );
		gm_check( ! Runtime_Policy::is_public_post( $learning_posts[ $type ] ), 'Native learning post is never a public card, viewer/type: ' . $viewer . '/' . $type );
		gm_check( 0 === Query_Builder::execute( $config['query'] )->post_count && null === Query_Builder::matching_ids_sql( $config['query'] ), 'Learning results and aggregate compilation both decline, viewer/type: ' . $viewer . '/' . $type );
		$options = \GridMaster\Facets\Term_Options::get( array( 'grid_config' => $config ), array(), array( 'taxonomy' => 'gm_learning_topic' ) );
		gm_check( is_wp_error( $options ), 'Protected learning taxonomy controls are unavailable instead of leaking global options: ' . $type );
		$card = \GridMaster\Engine\Grid_Renderer::render_block_with_context( parse_blocks( '<!-- wp:gridmaster/excerpt /-->' )[0], $learning_posts[ $type ], $type, 1 );
		gm_check( '' === $card, 'Context card boundary omits protected learning excerpt: ' . $type );
		$learning_grid = Grid_Repository::save( array( 'title' => 'Retained learning definition', 'config' => $config ) );
		$response = gm_request( 'POST', '/gridmaster/v2/grids/' . $learning_grid . '/render' );
		gm_check( 503 === $response->get_status() && false === strpos( wp_json_encode( $response->get_data() ), 'LEARNING_PRIVATE' ), 'Public REST fails closed for a saved learning definition: ' . $type );
		gm_check( $type === Grid_Repository::get( $learning_grid )->config['query']['post_type'], 'Privacy enforcement preserves the saved learning selection: ' . $type );
		$review = \GridMaster\Storage\Import_Review::inspect( array( 'config' => $config ) );
		gm_check( ! is_wp_error( $review ) && ! $review['ready'] && in_array( 'post_type_unavailable', wp_list_pluck( $review['items'][0]['issues'], 'code' ), true ), 'Portable review warns about protected learning types without importing: ' . $type );
		if ( isset( $pro, $ajax ) && is_callable( $ajax ) ) {
			$_GET = array( 'post_id' => $learning_posts[ $type ] );
			$quick_view = $ajax( array( $pro, 'ajax_quick_view' ) );
			gm_check( false === ( $quick_view['success'] ?? null ) && false === strpos( wp_json_encode( $quick_view ), 'LEARNING_PRIVATE' ), 'Pro public quick view rejects native learning content: ' . $type );
			$_REQUEST = array( 'post_ids' => array( $public, $learning_posts[ $type ] ) );
			$compare = $ajax( array( $pro, 'ajax_compare_products' ) );
			gm_check( true === ( $compare['success'] ?? null ) && false === strpos( wp_json_encode( $compare ), 'LEARNING_PRIVATE' ), 'Pro comparison preserves public siblings and omits learning content: ' . $type );
			$native_object = get_post_type_object( $type );
			$excluded_from_search = $native_object->exclude_from_search;
			$native_object->exclude_from_search = false;
			try { $wishlist = $pro->resolve_wishlist_items( array( $public, $learning_posts[ $type ] ) ); }
			finally { $native_object->exclude_from_search = $excluded_from_search; }
			gm_check( array( $public ) === wp_list_pluck( $wishlist, 'id' ) && false === strpos( wp_json_encode( $wishlist ), 'LEARNING_PRIVATE' ), 'Wishlist summaries omit native learning even when a host permits searching that type: ' . $type );
			gm_check( '' === $pro->resolve_video_url( $learning_posts[ $type ], array( 'videoSourceType' => 'static_url', 'staticUrl' => 'https://example.invalid/learning.mp4' ) ) && '' === $pro->resolve_poster_url( $learning_posts[ $type ], array( 'posterSourceType' => 'static_url', 'posterStaticUrl' => 'https://example.invalid/learning.jpg' ) ), 'Native learning media resolution never bypasses card visibility: ' . $type );
			$_POST = array( 'nonce' => wp_create_nonce( 'gm_quote_nonce' ), 'post_id' => (string) $learning_posts[ $type ], 'name' => 'Fixture', 'email' => 'fixture@example.invalid', 'quantity' => '1' );
			$quotes_before = get_option( 'gm_pro_quote_requests', array() );
			$quote = $ajax( array( $pro, 'ajax_submit_quote' ) );
			gm_check( false === ( $quote['success'] ?? null ) && $quotes_before === get_option( 'gm_pro_quote_requests', array() ), 'Native learning quote request is rejected before storage or mail: ' . $type );
			$_POST = array();
			$_GET = array(); $_REQUEST = array();
		}
	}
	$course = Query_Builder::execute( array( 'post_type' => tutor()->course_post_type ) );
	gm_check( in_array( $learning_posts[ tutor()->course_post_type ], wp_list_pluck( $course->posts, 'ID' ), true ), 'Generic published course overview remains usable, viewer: ' . $viewer );
}
wp_set_current_user( 0 );
$mixed = array( 'post_type' => array( 'post', $lesson_type ) );
gm_check( 0 === Query_Builder::execute( $mixed )->post_count && null === Query_Builder::matching_ids_sql( $mixed ), 'A mixed content query cannot hide a protected learning source' );
foreach ( array( 'gridmaster', 'am_post_grid', 'asr_ajax' ) as $alias ) {
	$html = do_shortcode( '[' . $alias . ' post_type="' . $lesson_type . '" taxonomy="gm_learning_topic" show_filter="yes"]' );
	gm_check( false === strpos( $html, 'LEARNING_PRIVATE' ) && false !== strpos( $html, 'role="alert"' ), 'Legacy alias rejects protected native learning type: ' . $alias );
}
wp_set_current_user( $admin );
$metadata = gm_request( 'GET', '/gridmaster/v2/meta-data' );
gm_check( 200 === $metadata->get_status() && ! array_intersect( array( $lesson_type, 'tutor_quiz', 'tutor_assignments' ), wp_list_pluck( $metadata->get_data()['post_types'] ?? array(), 'name' ) ), 'Builder metadata does not invite selecting protected native learning types' );
wp_set_current_user( 0 );
$legacy_plan = \GridMaster\Engine\Runtime_Policy::sign_legacy_attributes( array( 'post_type' => $lesson_type ) );
gm_check( is_wp_error( Runtime_Policy::validate_legacy_request( $legacy_plan, array(), '-1', '1' ) ), 'Previously signed legacy plans cannot re-authorize protected learning content' );
// Next-slice contract oracles only: no course card/provider is implemented here.
$course_id = $learning_posts[ tutor()->course_post_type ];
gm_check( function_exists( 'get_tutor_course_level' ) && function_exists( 'get_tutor_course_duration_context' ), 'Pinned native public course template getters are available in this backend phase' );
gm_check( false === get_tutor_course_level( $course_id ) && false === get_tutor_course_duration_context( $course_id ), 'Missing native level/duration remain missing rather than invented course values' );
update_post_meta( $course_id, '_tutor_course_level', 'beginner' );
update_post_meta( $course_id, '_course_duration', array( 'hours' => '2', 'minutes' => '15', 'seconds' => '30' ) );
update_post_meta( $course_id, '_tutor_is_public_course', 'no' );
update_meta_cache( 'post', array( $course_id ) );
$course_meta = get_post_meta( $course_id );
$query_count = $wpdb->num_queries;
$level = get_tutor_course_level( $course_id );
$duration = get_tutor_course_duration_context( $course_id );
$raw_duration = tutor_utils()->get_course_duration( $course_id, true );
gm_check( 'Beginner' === $level, 'Native course level resolves its published enum label' );
gm_check( 2 === $raw_duration['durationHours'] && 15 === $raw_duration['durationMinutes'] && 30 === $raw_duration['durationSeconds'], 'Native numeric duration contract is distinct from display HTML' );
gm_check( false !== strpos( $duration, 'tutor-meta-level' ) && false !== strpos( $duration, 'hours' ) && false !== strpos( $duration, 'minutes' ) && false === strpos( $duration, 'seconds' ), 'Native public duration uses styled component markup and omits seconds when larger units exist' );
gm_check( $query_count === $wpdb->num_queries && $course_meta === get_post_meta( $course_id ), 'Primed native course level/duration reads add zero SQL and do not repair stored metadata' );
update_post_meta( $course_id, '_tutor_course_level', 'future-level' );
gm_check( '' === get_tutor_course_level( $course_id ), 'Native unknown course level is not guessed from its stored key' );
update_post_meta( $course_id, '_course_duration', array( 'hours' => 0, 'minutes' => 0, 'seconds' => 45 ) );
gm_check( false !== strpos( get_tutor_course_duration_context( $course_id ), 'seconds' ), 'Native seconds-only duration has its own display semantics' );
wp_set_current_user( $editor );
$dashboard = \Tutor\Models\CourseModel::get_courses_by_args( array( 'posts_per_page' => 1 ) );
gm_check( (int) $editor === (int) $dashboard->get( 'author' ) && 1 === $dashboard->get( 'posts_per_page' ) && 0 === $dashboard->post_count, 'Native dashboard course helper scopes to the current instructor; this probe explicitly bounds its otherwise-unbounded default' );
wp_set_current_user( 0 );
$generic_course = Query_Builder::execute( array( 'post_type' => tutor()->course_post_type, 'post__in' => (string) $course_id ) );
gm_check( 1 === $generic_course->post_count && Runtime_Policy::is_public_post( $course_id ), 'Generic public overview remains distinct from native public-learning mode and dashboard identity' );
require __DIR__ . '/tutor-catalogue-fixtures.php';
require __DIR__ . '/tutor-query-fixtures.php';
require __DIR__ . '/tutor-facet-fixtures.php';
require __DIR__ . '/tutor-price-card-fixtures.php';
if ( '1' === getenv( 'GM_TEST_TUTOR_PRICING' ) ) { require __DIR__ . '/tutor-pricing-fixtures.php'; }
printf( "Native Tutor %s public overview source / lesson type %s. Public source/fields exercised; monetization UI/checkout, native saves and normal activation remain uncertified.\n", TUTOR_VERSION, $lesson_type );

require __DIR__ . '/tutor-instructor-fixtures.php';

require __DIR__ . '/tutor-instructor-query-fixtures.php';
