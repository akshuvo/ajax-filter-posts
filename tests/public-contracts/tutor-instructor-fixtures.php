<?php
/** Native instructor identity oracle plus bounded public field/profile contracts. */
if ( ! defined( 'ABSPATH' ) || 'cli' !== PHP_SAPI ) { exit( 1 ); }
$instructor_paired = class_exists( '\GridMasterPro\Blocks\Pro_Blocks' );
gm_check( $instructor_paired === class_exists( '\GridMasterPro\Blocks\Tutor_Instructors' ), 'Instructor provider follows the loaded edition and Tutor addon' );
gm_check( $instructor_paired === in_array( 'tutor-instructors', \GridMaster\Sources\Source_Registry::get( 'tutor-lms/courses' )['capabilities'], true ), 'Native instructor capability follows the ready optional provider' );
$instructor_options_before = get_option( 'tutor_option', null );
$instructor_user_before = get_current_user_id();
$instructor_options = array( 'display_course_instructors' => 'on', 'public_profile_layout' => 'pp-rectangle', 'student_public_profile_layout' => 'private' );
$instructor_users = array();
$make_instructor = static function ( $name, $suffix, $status = '' ) use ( $wpdb, &$instructor_users ) {
	$wpdb->insert( $wpdb->users, array( 'user_login' => 'gm_instructor_' . $suffix, 'user_pass' => 'fixture-no-login', 'user_email' => 'INSTRUCTOR_PRIVATE_' . $suffix . '@invalid.test', 'display_name' => $name, 'user_nicename' => 'gm-instructor-' . $suffix, 'user_registered' => current_time( 'mysql' ) ) );
	$id = (int) $wpdb->insert_id; $instructor_users[] = $id;
	if ( '' !== $status ) { update_user_meta( $id, '_tutor_instructor_status', $status ); }
	return $id;
};
$instructor_primary = $make_instructor( 'Public course author', 'primary' );
$instructor_second = $make_instructor( 'Public additional instructor', 'second', 'approved' );
$instructor_third = $make_instructor( 'Public third instructor', 'third', 'approved' );
$instructor_pending = $make_instructor( 'INSTRUCTOR_PRIVATE_PENDING', 'pending', 'pending' );
$instructor_blocked = $make_instructor( 'INSTRUCTOR_PRIVATE_BLOCKED', 'blocked', 'blocked' );
$instructor_ids = array();
foreach ( range( 1, 8 ) as $index ) {
	$wpdb->insert( $wpdb->posts, array( 'post_type' => tutor()->course_post_type, 'post_status' => 'publish', 'post_title' => 'Public instructor course ' . $index, 'post_author' => $instructor_primary, 'post_date' => current_time( 'mysql' ) ) );
	$id = (int) $wpdb->insert_id; clean_post_cache( $id ); $instructor_ids[] = $id;
	foreach ( array( $instructor_second, $instructor_third, $instructor_primary ) as $user_id ) { add_user_meta( $user_id, '_tutor_instructor_course_id', $id ); }
}
$instructor_course = $instructor_ids[0];
add_user_meta( $instructor_second, '_tutor_instructor_course_id', $instructor_course );
try {
	update_option( 'tutor_option', $instructor_options, false );
	$native_instructors = tutor_utils()->get_instructors_by_course( $instructor_course );
	$native_ids = array_map( static function ( $row ) { return (int) $row->ID; }, $native_instructors );
	gm_check( $instructor_primary === $native_ids[0] && array( $instructor_primary, $instructor_second, $instructor_third ) === array_values( array_unique( $native_ids ) ), 'Native course instructor relationship combines primary author and additional user-meta identities, primary first' );
	gm_check( isset( $native_instructors[0]->user_email ) && false !== strpos( $native_instructors[0]->user_email, 'INSTRUCTOR_PRIVATE' ), 'Native getter includes private fields and must not be published as a raw payload' );
	gm_check( true === tutor_utils()->get_option( 'display_course_instructors' ) && false !== strpos( tutor_utils()->profile_url( $instructor_primary, true ), '/profile/gm-instructor-primary?view=instructor' ), 'Native display switch and explicit instructor-profile destination are pinned' );
	update_option( 'tutor_option', array_merge( $instructor_options, array( 'public_profile_layout' => 'private', 'display_course_instructors' => 'off' ) ), false );
	gm_check( '#' === tutor_utils()->profile_url( $instructor_primary, true ) && null === tutor_course_instructors_html( false ), 'Native private profile and hidden instructor settings are distinct from course publication' );
	update_option( 'tutor_option', $instructor_options, false );
	if ( ! $instructor_paired ) { return; }
	$instructor_blocks = new \GridMasterPro\Blocks\Pro_Blocks();
	$instructor_markup = '<!-- wp:gridmaster/card --><!-- wp:gridmaster-pro/tutor-detail {"field":"instructors","linkProfiles":true} /--><!-- /wp:gridmaster/card -->';
	$instructor_render = static function ( $id, $linked = false ) use ( $instructor_blocks ) {
		$block = new WP_Block( parse_blocks( '<!-- wp:gridmaster-pro/tutor-detail /-->' )[0], array( 'postId' => $id, 'postType' => get_post_type( $id ) ) );
		return $instructor_blocks->render_tutor_detail( array( 'field' => 'instructors', 'linkProfiles' => $linked ), '', $block );
	};
	$instructor_fallback = static function ( $html ) { return false !== strpos( $html, 'Course information is unavailable.' ) && false === strpos( $html, 'INSTRUCTOR_PRIVATE' ) && false !== strpos( $html, 'role="status"' ); };
	$instructor_query = new WP_Query( array( 'post_type' => tutor()->course_post_type, 'post__in' => $instructor_ids, 'posts_per_page' => 8 ) );
	$instructor_prepare = static function () use ( $instructor_query, $instructor_markup ) { return apply_filters( 'gridmaster_card_contexts', array( 'sentinel' => true ), $instructor_query, $instructor_markup ); };
	gm_check( $instructor_fallback( $instructor_render( $instructor_course ) ), 'Unprepared instructor helper declines without a per-card relationship query' );
	$queries_before = $wpdb->num_queries;
	apply_filters( 'gridmaster_card_contexts', array(), $instructor_query, '<!-- wp:gridmaster-pro/tutor-detail {"field":"duration"} /-->' );
	gm_check( $queries_before === $wpdb->num_queries, 'Other course fields do not trigger instructor hydration' );
	$queries_before = $wpdb->num_queries;
	gm_check( array( 'sentinel' => true ) === $instructor_prepare(), 'Instructor preparation leaves the shared hook payload unchanged' );
	$instructor_preparation_sql = $wpdb->num_queries - $queries_before;
	gm_check( 1 === $instructor_preparation_sql, 'Eight native course instructor projections require exactly one bounded preparation SQL' );
	$queries_before = $wpdb->num_queries;
	foreach ( $instructor_ids as $id ) {
		$html = $instructor_render( $id );
		gm_check( 3 === substr_count( $html, '<li>' ) && false === strpos( $html, '<a ' ) && false === strpos( $html, 'INSTRUCTOR_PRIVATE' ) && false === strpos( $html, 'data-user' ), 'Public list deduplicates main/additional identities and defaults to plain names' );
	}
	gm_check( $queries_before === $wpdb->num_queries, 'Prepared instructor cards add zero per-card SQL' );
	$instructor_snapshot = $wpdb->get_results( "SELECT user_id, meta_key, meta_value FROM {$wpdb->usermeta} ORDER BY umeta_id", ARRAY_A );
	$linked_html = $instructor_render( $instructor_course, true );
	gm_check( 3 === substr_count( $linked_html, '<a ' ) && false !== strpos( $linked_html, esc_url( tutor_utils()->profile_url( $instructor_primary, true ) ) ), 'Opt-in links match native instructor profile URLs without IDs or dashboard paths' );
	gm_check( $instructor_options === get_option( 'tutor_option' ) && $instructor_snapshot === $wpdb->get_results( "SELECT user_id, meta_key, meta_value FROM {$wpdb->usermeta} ORDER BY umeta_id", ARRAY_A ), 'Instructor display does not mutate settings or user relationships' );
	wp_set_current_user( 0 ); $guest_html = $instructor_render( $instructor_course, true ); wp_set_current_user( $admin );
	gm_check( $guest_html === $instructor_render( $instructor_course, true ), 'Instructor names and profile destinations are identical for guests and administrators' );
	foreach ( array( 'private', 'future-layout' ) as $layout ) {
		update_option( 'tutor_option', array_merge( $instructor_options, array( 'public_profile_layout' => $layout ) ), false );
		gm_check( false === strpos( $instructor_render( $instructor_course, true ), '<a ' ) && false !== strpos( $instructor_render( $instructor_course, true ), 'Public course author' ), 'Private/unknown profile layouts preserve plain public course names' );
	}
	update_option( 'tutor_option', array( 'display_course_instructors' => 'on' ), false );
	gm_check( false === strpos( $instructor_render( $instructor_course, true ), '<a ' ), 'Missing native profile layout follows the public-profile template private fallback' );
	update_option( 'tutor_option', array_merge( $instructor_options, array( 'display_course_instructors' => 'off' ) ), false );
	$queries_before = $wpdb->num_queries; $instructor_prepare();
	gm_check( '' === $instructor_render( $instructor_course, true ) && $queries_before === $wpdb->num_queries, 'Native hidden instructors bypass hydration and override previously warm records' );
	update_option( 'tutor_option', $instructor_options, false ); $instructor_prepare();
	foreach ( array( 'display_course_instructors', 'public_profile_layout', 'student_public_profile_layout', 'tutor_course/single/instructors_html' ) as $hook ) {
		$calls = 0; $policy = static function () use ( &$calls ) { ++$calls; throw new RuntimeException( 'INSTRUCTOR_PRIVATE_POLICY' ); };
		add_filter( $hook, $policy );
		try { gm_check( $instructor_fallback( $instructor_render( $instructor_course, true ) ) && 0 === $calls, 'Unknown instructor/profile policies are detected before invocation: ' . $hook ); }
		finally { remove_filter( $hook, $policy ); }
	}
	foreach ( array( null, array(), 'future' ) as $bad_switch ) {
		update_option( 'tutor_option', array_merge( $instructor_options, array( 'display_course_instructors' => $bad_switch ) ), false );
		gm_check( $instructor_fallback( $instructor_render( $instructor_course ) ), 'Malformed instructor switch is unavailable instead of truthy coercion' );
	}
	update_option( 'tutor_option', $instructor_options, false );
	foreach ( array( $instructor_pending, $instructor_blocked ) as $id ) { add_user_meta( $id, '_tutor_instructor_course_id', $instructor_course ); }
	$instructor_prepare();
	gm_check( 3 === substr_count( $instructor_render( $instructor_course ), '<li>' ) && false === strpos( $instructor_render( $instructor_course ), 'INSTRUCTOR_PRIVATE' ), 'Pending and blocked relationships are not public instructor names' );
	$unapproved = $make_instructor( 'INSTRUCTOR_PRIVATE_UNAPPROVED', 'unapproved' ); add_user_meta( $unapproved, '_tutor_instructor_course_id', $instructor_course );
	$wrong_relation = $make_instructor( 'INSTRUCTOR_PRIVATE_WRONG_RELATION', 'wrong-relation', 'approved' );
	foreach ( array( $instructor_course . 'x', '0' . $instructor_course, $instructor_course . ' ', (string) ( $instructor_course + 99999 ) ) as $bad_relationship ) { add_user_meta( $wrong_relation, '_tutor_instructor_course_id', $bad_relationship ); }
	$instructor_prepare();
	gm_check( 3 === substr_count( $instructor_render( $instructor_course ), '<li>' ) && false === strpos( $instructor_render( $instructor_course ), 'INSTRUCTOR_PRIVATE' ), 'Unapproved and malformed/noncanonical/foreign course relationships never become public instructors' );
	update_user_meta( $instructor_primary, '_tutor_instructor_status', 'blocked' ); $instructor_prepare();
	gm_check( 2 === substr_count( $instructor_render( $instructor_course ), '<li>' ) && false === strpos( $instructor_render( $instructor_course ), 'Public course author' ), 'Explicitly blocked primary authors are also hidden' );
	delete_user_meta( $instructor_primary, '_tutor_instructor_status' );
	$wpdb->update( $wpdb->posts, array( 'post_author' => 999999999 ), array( 'ID' => $instructor_course ) ); clean_post_cache( $instructor_course ); $instructor_prepare();
	gm_check( 2 === substr_count( $instructor_render( $instructor_course ), '<li>' ), 'Missing primary users do not prevent approved additional instructors from rendering' );
	$wpdb->update( $wpdb->posts, array( 'post_author' => $instructor_primary ), array( 'ID' => $instructor_course ) ); clean_post_cache( $instructor_course );
	update_user_meta( $instructor_second, '_tutor_instructor_status', 'blocked' ); $instructor_prepare();
	gm_check( 2 === substr_count( $instructor_render( $instructor_course ), '<li>' ), 'A newly blocked instructor disappears after the next page preparation' );
	update_user_meta( $instructor_second, '_tutor_instructor_status', 'approved' );
	foreach ( array( 'APPROVED', 'approved ', 'future-status' ) as $unknown_status ) {
		update_user_meta( $instructor_second, '_tutor_instructor_status', $unknown_status ); $instructor_prepare();
		gm_check( 2 === substr_count( $instructor_render( $instructor_course ), '<li>' ), 'Only the exact native approved status authorizes an additional instructor' );
	}
	update_user_meta( $instructor_second, '_tutor_instructor_status', 'approved' );
	$wpdb->update( $wpdb->users, array( 'display_name' => '<img src=x onerror=alert(1)> [gm_instructor_secret]' ), array( 'ID' => $instructor_second ) );
	$shortcode_calls = 0; add_shortcode( 'gm_instructor_secret', static function () use ( &$shortcode_calls ) { ++$shortcode_calls; return 'INSTRUCTOR_PRIVATE_SHORTCODE'; } );
	$instructor_prepare(); $literal_html = do_shortcode( $instructor_render( $instructor_course ) );
	gm_check( false !== strpos( $literal_html, '&lt;img' ) && false !== strpos( $literal_html, '&#91;gm_instructor_secret&#93;' ) && false === strpos( $literal_html, '<img' ) && 0 === $shortcode_calls, 'Instructor names remain escaped literal text in shortcode-processing hosts' );
	remove_shortcode( 'gm_instructor_secret' );
	foreach ( array( '', str_repeat( 'ع', 150 ) ) as $bad_name ) {
		$wpdb->update( $wpdb->users, array( 'display_name' => $bad_name ), array( 'ID' => $instructor_second ) ); $instructor_prepare();
		gm_check( '' === $bad_name ? 2 === substr_count( $instructor_render( $instructor_course ), '<li>' ) : $instructor_fallback( $instructor_render( $instructor_course ) ), 'Empty names hide without email/login fallback; oversized public names report unavailable' );
	}
	$wpdb->update( $wpdb->users, array( 'display_name' => 'Public additional instructor' ), array( 'ID' => $instructor_second ) );
	foreach ( array( '', 'bad/path', '%2fprivate', 'javascript:alert(1)' ) as $bad_slug ) {
		$wpdb->update( $wpdb->users, array( 'user_nicename' => $bad_slug ), array( 'ID' => $instructor_second ) ); $instructor_prepare();
		gm_check( $instructor_fallback( $instructor_render( $instructor_course, true ) ) && 3 === substr_count( $instructor_render( $instructor_course ), '<li>' ), 'Malformed profile destinations never become a fallback link; plain names remain available' );
	}
	$wpdb->update( $wpdb->users, array( 'user_nicename' => 'gm-instructor-second' ), array( 'ID' => $instructor_second ) );
	foreach ( array( array( 'post_status' => 'private' ), array( 'post_status' => 'draft' ), array( 'post_password' => 'INSTRUCTOR_PRIVATE_PASSWORD' ) ) as $post_values ) {
		$wpdb->update( $wpdb->posts, $post_values, array( 'ID' => $instructor_course ) ); clean_post_cache( $instructor_course );
		foreach ( array( 0, $admin ) as $viewer ) { wp_set_current_user( $viewer ); gm_check( '' === $instructor_render( $instructor_course, true ), 'Course publication/password boundaries override warm instructor data for every viewer' ); }
		$wpdb->update( $wpdb->posts, array( 'post_status' => 'publish', 'post_password' => '' ), array( 'ID' => $instructor_course ) ); clean_post_cache( $instructor_course );
	}
	gm_check( '' === $instructor_render( $learning_posts[ tutor()->lesson_post_type ], true ) && '' === $instructor_render( $public, true ), 'Learning/non-course contexts cannot publish instructor records' );
	$catalogue_policy = static function ( $args ) { return $args; }; add_filter( 'tutor_course_filter_args', $catalogue_policy );
	try { gm_check( '' === $instructor_render( $instructor_course, true ), 'Unknown catalogue policies also suppress instructor fields' ); } finally { remove_filter( 'tutor_course_filter_args', $catalogue_policy ); }
	$instructor_prepare();
	$instructor_config = \GridMaster\Storage\Grid_Repository::default_config(); $instructor_config['source'] = array( 'id' => 'tutor-lms/courses', 'schema_version' => 1 ); $instructor_config['query']['post_type'] = tutor()->course_post_type; $instructor_config['query']['post__in'] = (string) $instructor_course; $instructor_config['facets'] = array();
	$instructor_grid = \GridMaster\Storage\Grid_Repository::save( array( 'title' => 'Native public instructors', 'config' => $instructor_config, 'block_content' => $instructor_markup ) );
	$instructor_initial = \GridMaster\Engine\Grid_Renderer::render_grid( $instructor_grid );
	wp_set_current_user( 0 ); $response = gm_request( 'POST', '/gridmaster/v2/grids/' . $instructor_grid . '/render' );
	gm_check( 200 === $response->get_status() && false !== strpos( $response->get_data()['html'] ?? '', 'Public additional instructor' ) && false === strpos( wp_json_encode( $response->get_data() ), 'INSTRUCTOR_PRIVATE' ), 'Saved public REST renders instructors without private native user fields' );
	gm_check( false !== strpos( $instructor_initial, 'gm-tutor-detail-instructors' ) && false === strpos( $instructor_initial, '_tutor_instructor' ) && false === strpos( $instructor_initial, 'INSTRUCTOR_PRIVATE' ), 'Initial instructor grid contains public names/links without raw relationships' );
	wp_set_current_user( $admin );
	$preview = gm_request( 'POST', '/gridmaster/v2/preview', array( 'config' => $instructor_config, 'block_content' => $instructor_markup ) );
	gm_check( 200 === $preview->get_status() && false !== strpos( wp_json_encode( $preview->get_data() ), 'Public additional instructor' ), 'Privileged preview shares the same prepared instructor pipeline' );
	if ( getenv( 'GM_TEST_TUTOR_BROWSER_JSON' ) && 'paired' === ( $_SERVER['argv'][1] ?? '' ) ) {
		$target = getenv( 'GM_TEST_TUTOR_BROWSER_JSON' );
		if ( dirname( realpath( dirname( $target ) ) ) !== realpath( __DIR__ ) || 0 !== strpos( basename( dirname( $target ) ), '.native-tutor-' ) || 'courses.json' !== basename( $target ) ) { throw new RuntimeException( 'Invalid owned instructor output.' ); }
		$recording = json_decode( file_get_contents( $target ), true );
		update_option( 'tutor_option', array_merge( $instructor_options, array( 'public_profile_layout' => 'private' ) ), false );
		$recording['instructorHtml'] = $instructor_initial . \GridMaster\Engine\Grid_Renderer::render_grid( $instructor_grid );
		file_put_contents( $target, wp_json_encode( $recording ) ); update_option( 'tutor_option', $instructor_options, false );
	}
	$addon_before = get_option( \GridMaster\Integrations\Addons::OPTION, null );
	update_option( \GridMaster\Integrations\Addons::OPTION, array( 'schema_version' => 1, 'addons' => array() ), false );
	$queries_before = $wpdb->num_queries; $instructor_prepare();
	gm_check( '' === $instructor_render( $instructor_course, true ) && $queries_before === $wpdb->num_queries && ! in_array( 'tutor-instructors', \GridMaster\Sources\Source_Registry::get( 'tutor-lms/courses' )['capabilities'], true ), 'Disabled Tutor addon overrides warm records/capability without hydration' );
	if ( null === $addon_before ) { delete_option( \GridMaster\Integrations\Addons::OPTION ); } else { update_option( \GridMaster\Integrations\Addons::OPTION, $addon_before, false ); }
	$instructor_prepare(); gm_check( 3 === substr_count( $instructor_render( $instructor_course ), '<li>' ), 'Re-enabling Tutor restores the existing instructor definition' );
	$extra_ids = array();
	foreach ( range( 1, 17 ) as $index ) { $id = $make_instructor( 'Public extra ' . $index, 'extra-' . $index, 'approved' ); add_user_meta( $id, '_tutor_instructor_course_id', $instructor_course ); $extra_ids[] = $id; }
	$instructor_prepare(); gm_check( 20 === substr_count( $instructor_render( $instructor_course ), '<li>' ), 'Twenty public instructors remain bounded and supported' );
	$id = $make_instructor( 'Public overflow', 'overflow', 'approved' ); add_user_meta( $id, '_tutor_instructor_course_id', $instructor_course );
	$instructor_prepare(); gm_check( $instructor_fallback( $instructor_render( $instructor_course ) ), 'Instructor overflow reports unavailable instead of silently truncating' );
	delete_user_meta( $id, '_tutor_instructor_course_id', $instructor_course );
	$wpdb->delete( $wpdb->users, array( 'ID' => $instructor_third ) );
	$instructor_prepare(); gm_check( 19 === substr_count( $instructor_render( $instructor_course ), '<li>' ), 'Deleted related users disappear without leaking a stored user identifier' );
	$oversized_page = clone $instructor_query; $oversized_page->posts = array_fill( 0, 101, get_post( $instructor_course ) );
	$queries_before = $wpdb->num_queries; apply_filters( 'gridmaster_card_contexts', array(), $oversized_page, $instructor_markup );
	gm_check( $instructor_fallback( $instructor_render( $instructor_course ) ) && $queries_before === $wpdb->num_queries, 'An oversized direct course page declines without issuing a relationship query' );
	$query_failure = static function ( $sql ) use ( $wpdb ) { if ( false !== strpos( $sql, $wpdb->users ) ) { throw new RuntimeException( 'INSTRUCTOR_PRIVATE_BATCH' ); } return $sql; };
	add_filter( 'query', $query_failure ); try { $instructor_prepare(); } finally { remove_filter( 'query', $query_failure ); }
	$queries_before = $wpdb->num_queries;
	gm_check( $instructor_fallback( $instructor_render( $instructor_course ) ) && $queries_before === $wpdb->num_queries, 'Failed instructor batch is redacted without per-card query retries' );
	printf( "Native instructor cards: eight courses, %d bounded preparation SQL, zero per-card SQL; public names and opt-in profile links.\n", $instructor_preparation_sql );
} finally {
	if ( null === $instructor_options_before ) { delete_option( 'tutor_option' ); } else { update_option( 'tutor_option', $instructor_options_before, false ); }
	wp_set_current_user( $instructor_user_before );
}
