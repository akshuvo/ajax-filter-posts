<?php
/** Native public course card oracle; no enrolled/student/progress APIs are called. */
if ( ! defined( 'ABSPATH' ) || 'cli' !== PHP_SAPI ) { exit( 1 ); }

use GridMaster\Engine\Query_Builder;

$has_course_fields = class_exists( '\GridMasterPro\Blocks\Pro_Blocks' );
$registered_course_field = WP_Block_Type_Registry::get_instance()->get_registered( 'gridmaster-pro/tutor-detail' );
gm_check( $has_course_fields === ( null !== $registered_course_field ), 'Course detail registration follows the loaded edition' );
$course_field_card = '<!-- wp:gridmaster/card --><!-- wp:gridmaster/title /--><!-- wp:gridmaster-pro/tutor-detail /--><!-- wp:gridmaster-pro/tutor-detail {"field":"duration"} /--><!-- wp:gridmaster-pro/tutor-price /--><!-- wp:gridmaster/read-more /--><!-- /wp:gridmaster/card -->';
if ( $has_course_fields ) {
	$course_blocks = new \GridMasterPro\Blocks\Pro_Blocks();
	$render_course_field = static function ( $id, $field = 'difficulty' ) use ( $course_blocks ) {
		$block = new WP_Block( array( 'blockName' => 'gridmaster-pro/tutor-detail', 'attrs' => array(), 'innerBlocks' => array(), 'innerHTML' => '', 'innerContent' => array() ), array( 'postId' => $id, 'postType' => get_post_type( $id ) ) );
		return $course_blocks->render_tutor_detail( array( 'field' => $field ), '', $block );
	};
	gm_check( array( 'postId', 'postType' ) === $registered_course_field->uses_context && 'difficulty' === $registered_course_field->attributes['field']['default'], 'Native course block declares the existing post context and default attribute' );
	gm_check( '' === $render_course_field( $courses['free'] ) && '' === $render_course_field( $courses['free'], 'duration' ), 'Missing public course fields stay hidden without invented defaults' );
	foreach ( array( $public, $courses['private'], $courses['password'], $courses['draft'], $learning_posts[ $lesson_type ], $learning_posts['tutor_quiz'] ) as $id ) {
		gm_check( '' === $render_course_field( $id ) && '' === $render_course_field( $id, 'duration' ), 'Course field cannot render another/private/learning source: ' . get_post_type( $id ) );
	}
	gm_check( '' === $render_course_field( $courses['free'], 'enrolled' ) && '' === $render_course_field( $courses['free'], array() ), 'Course block rejects unknown/non-string field identities' );
	foreach ( array( 'beginner', 'intermediate', 'expert', 'all_levels', 'unknown-level' ) as $level ) {
		update_post_meta( $courses['free'], '_tutor_course_level', $level );
		$native_level = get_tutor_course_level( $courses['free'] );
		$actual_level = $render_course_field( $courses['free'] );
		gm_check( '' === $native_level ? '' === $actual_level : false !== strpos( $actual_level, esc_html( $native_level ) ), 'Course difficulty agrees with the native public label: ' . $level );
	}
	update_post_meta( $courses['free'], '_tutor_course_level', 'beginner' );
	$course_label_filter = static function ( $levels ) { $levels['beginner'] = '<script>PRIVATE_COURSE_SCRIPT</script><b>Public track</b> [gm_course_secret]'; return $levels; };
	add_filter( 'tutor_course_level', $course_label_filter );
	$shortcode_calls = 0;
	add_shortcode( 'gm_course_secret', static function () use ( &$shortcode_calls ) { ++$shortcode_calls; return 'PRIVATE_SHORTCODE'; } );
	$literal_level = do_shortcode( $render_course_field( $courses['free'] ) );
	gm_check( false !== strpos( $literal_level, 'Public track' ) && false !== strpos( $literal_level, '&#91;gm_course_secret&#93;' ) && false === strpos( $literal_level, '<script' ) && false === strpos( $literal_level, 'PRIVATE_COURSE_SCRIPT' ) && 0 === $shortcode_calls, 'Native course labels stay escaped literal text inside shortcode-processing hosts' );
	remove_shortcode( 'gm_course_secret' ); remove_filter( 'tutor_course_level', $course_label_filter );
	$course_api_failure = static function () { throw new RuntimeException( 'PRIVATE_COURSE_API_FAILURE' ); };
	add_filter( 'tutor_course_level', $course_api_failure );
	$failure = $render_course_field( $courses['free'] );
	gm_check( false !== strpos( $failure, 'Course information is unavailable.' ) && false !== strpos( $failure, 'role="status"' ) && false === strpos( $failure, 'PRIVATE_COURSE_API_FAILURE' ), 'Native level failures return an honest localized redacted state' );
	remove_filter( 'tutor_course_level', $course_api_failure );
	foreach ( array( array(), array( 'hours' => '', 'minutes' => 0, 'seconds' => '0' ) ) as $empty_duration ) {
		update_post_meta( $courses['free'], '_course_duration', $empty_duration );
		gm_check( '' === $render_course_field( $courses['free'], 'duration' ), 'Empty/zero native course duration remains hidden' );
	}
	foreach ( array(
		array( array( 'hours' => '2', 'minutes' => '15', 'seconds' => '30' ), '2 hours 15 minutes' ),
		array( array( 'hours' => 1, 'minutes' => 1, 'seconds' => 59 ), '1 hour 1 minute' ),
		array( array( 'minutes' => '05' ), '5 minutes' ),
		array( array( 'seconds' => '45' ), '45 seconds' ),
		array( array( 'seconds' => 1 ), '1 second' ),
	) as $duration_case ) {
		update_post_meta( $courses['free'], '_course_duration', $duration_case[0] );
		$native_duration = get_tutor_course_duration_context( $courses['free'] );
		$actual_duration = $render_course_field( $courses['free'], 'duration' );
		gm_check( false !== strpos( $actual_duration, $duration_case[1] ) && is_string( $native_duration ) && false === strpos( $actual_duration, 'tutor-meta-level' ), 'Native duration precision uses standalone localized text: ' . $duration_case[1] );
	}
	foreach ( array( 'malformed', array( 'hours' => -1 ), array( 'hours' => true ), array( 'hours' => null ), array( 'minutes' => 60 ), array( 'seconds' => 1.5 ), array( 'hours' => '100000' ), array( 'hours' => array( 'PRIVATE_DURATION' ) ), array( 'seconds' => new stdClass() ), array( 'private_progress' => 50 ) ) as $malformed_duration ) {
		update_post_meta( $courses['free'], '_course_duration', $malformed_duration );
		$failure = $render_course_field( $courses['free'], 'duration' );
		gm_check( false !== strpos( $failure, 'Course information is unavailable.' ) && false === strpos( $failure, 'PRIVATE_DURATION' ), 'Malformed course duration fails honestly before permissive native casts' );
	}
	$duration_failure = static function ( $value, $id, $key ) use ( $courses ) { if ( $courses['free'] === (int) $id && '_course_duration' === $key ) { throw new RuntimeException( 'PRIVATE_DURATION_API' ); } return $value; };
	add_filter( 'get_post_metadata', $duration_failure, 10, 3 );
	gm_check( false !== strpos( $render_course_field( $courses['free'], 'duration' ), 'Course information is unavailable.' ), 'Duration metadata/API failures do not break the grid' );
	remove_filter( 'get_post_metadata', $duration_failure );
	foreach ( array( 'free' => 'beginner', 'paid' => 'expert' ) as $kind => $level ) {
		update_post_meta( $courses[ $kind ], '_tutor_course_level', $level );
		update_post_meta( $courses[ $kind ], '_course_duration', array( 'hours' => 'free' === $kind ? '2' : '1', 'minutes' => 'free' === $kind ? '15' : '0', 'seconds' => '0' ) );
	}
	$primed_query = $course_query; $primed_query['posts_per_page'] = 2;
	$primed_courses = Query_Builder::execute( $primed_query );
	$meta_snapshot = array_map( 'get_post_meta', array( $courses['free'], $courses['paid'] ) );
	$sql_before_course_fields = $wpdb->num_queries;
	foreach ( $primed_courses->posts as $primed_course ) { $render_course_field( $primed_course->ID ); $render_course_field( $primed_course->ID, 'duration' ); }
	gm_check( $sql_before_course_fields === $wpdb->num_queries && $meta_snapshot === array_map( 'get_post_meta', array( $courses['free'], $courses['paid'] ) ), 'Native course fields add zero SQL or metadata writes after the existing batch priming' );
	$block_policy = static function ( $args ) { return $args; };
	add_filter( 'tutor_course_filter_args', $block_policy );
	gm_check( '' === $render_course_field( $courses['free'] ) && '' === $render_course_field( $courses['free'], 'duration' ), 'Native catalogue policies also gate specialized course fields' );
	remove_filter( 'tutor_course_filter_args', $block_policy );
}
$course_field_grid = \GridMaster\Storage\Grid_Repository::save( array( 'title' => 'Native course fields', 'config' => $course_config, 'block_content' => $course_field_card ) );
$course_field_response = gm_request( 'POST', '/gridmaster/v2/grids/' . $course_field_grid . '/render' );
$course_field_html = $course_field_response->get_data()['html'] ?? '';
gm_check( 200 === $course_field_response->get_status() && ( $has_course_fields ? false !== strpos( $course_field_html, 'gm-tutor-detail-difficulty' ) && false !== strpos( $course_field_html, '2 hours 15 minutes' ) : false === strpos( $course_field_html, 'gm-tutor-detail' ) ), 'Native course field REST output respects the loaded edition' );
gm_check( false === strpos( $course_field_html, '_course_duration' ) && false === strpos( $course_field_html, '_tutor_course_level' ), 'Native course cards never publish raw field identities or learning state attributes' );
if ( getenv( 'GM_TEST_TUTOR_BROWSER_JSON' ) && 'paired' === ( $_SERVER['argv'][1] ?? '' ) ) {
	$target = getenv( 'GM_TEST_TUTOR_BROWSER_JSON' );
	if ( dirname( realpath( dirname( $target ) ) ) !== realpath( __DIR__ ) || 0 !== strpos( basename( dirname( $target ) ), '.native-tutor-' ) || 'courses.json' !== basename( $target ) ) { throw new RuntimeException( 'Invalid owned native course browser output.' ); }
	$browser_price_options_before = get_option( 'tutor_option', null );
	update_option( 'tutor_option', array( 'monetize_by' => 'tutor', 'currency_code' => 'USD', 'currency_position' => 'left', 'number_of_decimals' => 2 ), false );
	update_post_meta( $courses['free'], \TUTOR\Course::COURSE_PRICE_TYPE_META, 'free' );
	update_post_meta( $courses['paid'], \TUTOR\Course::COURSE_PRICE_TYPE_META, 'paid' );
	update_post_meta( $courses['paid'], \TUTOR\Course::COURSE_PRICE_META, '99' );
	update_post_meta( $courses['paid'], \TUTOR\Course::COURSE_SALE_PRICE_META, '79' );
	try {
		$responses = array();
		foreach ( array( array( '', 1 ), array( '', 2 ), array( 'paid', 1 ), array( 'missing', 1 ) ) as $state ) {
			$response = gm_request( 'POST', '/gridmaster/v2/grids/' . $course_field_grid . '/render', array( 'search' => $state[0], 'page' => $state[1] ) );
			gm_check( 200 === $response->get_status(), 'Native course browser response is a real successful server result' );
			$responses[ $state[0] . '|' . $state[1] ] = $response->get_data();
		}
		file_put_contents( $target, wp_json_encode( array( 'html' => \GridMaster\Engine\Grid_Renderer::render_grid( $course_field_grid ) . \GridMaster\Engine\Grid_Renderer::render_grid( $course_field_grid ), 'responses' => $responses ) ) );
	} finally {
		if ( null === $browser_price_options_before ) { delete_option( 'tutor_option' ); } else { update_option( 'tutor_option', $browser_price_options_before, false ); }
	}
}
