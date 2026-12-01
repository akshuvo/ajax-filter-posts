<?php
/** Native registration only, before source discovery; no activation or schema upgrade. */
if ( ! defined( 'ABSPATH' ) || 'cli' !== PHP_SAPI ) { exit( 1 ); }
use GridMaster\Engine\Runtime_Policy;
$package = realpath( getenv( 'GM_TEST_TUTOR_NATIVE' ) ?: '' );
if ( ! $package || 0 !== strpos( $package, realpath( __DIR__ ) . '/.native-tutor-' ) || '/tutor/tutor.php' !== substr( $package, -strlen( '/tutor/tutor.php' ) ) ) { throw new RuntimeException( 'Invalid temporary native Tutor fixture path.' ); }
$_SERVER['REQUEST_URI'] = '/';
add_filter( 'pre_http_request', static function () { return new WP_Error( 'fixture_http_blocked' ); } );
register_post_type( 'lesson', array( 'public' => true ) );
gm_check( Runtime_Policy::is_public_type( 'lesson' ) && Runtime_Policy::has_public_types( array( 'post', 'lesson' ) ), 'Inactive Tutor does not reserve a generic public lesson name from unrelated plugins' );
register_post_type( 'gm_public_catalogue', array( 'public' => true ) );
$lesson_type = getenv( 'GM_TEST_TUTOR_LESSON_TYPE' );
if ( ! in_array( $lesson_type, array( 'lesson', 'gm_training_unit' ), true ) ) { throw new RuntimeException( 'Unknown native lesson fixture type.' ); }
add_filter( 'tutor_lesson_post_type', static function () use ( $lesson_type ) { return $lesson_type; } );
$native_course_type = getenv( 'GM_TEST_TUTOR_COURSE_TYPE' ) ?: 'courses';
if ( ! in_array( $native_course_type, array( 'courses', 'gm_course_catalogue' ), true ) ) { throw new RuntimeException( 'Unknown native course fixture type.' ); }
add_filter( 'tutor_course_post_type', static function () use ( $native_course_type ) { return $native_course_type; } );
require $package;
// The package is loaded after core init. Register native types only, without activation,
// native installation, schema upgrades, cron execution or the owner's plugin directory.
$native_types = null;
foreach ( $GLOBALS['wp_filter']['init']->callbacks as $callbacks ) { foreach ( $callbacks as $callback ) {
	if ( is_array( $callback['function'] ) && $callback['function'][0] instanceof \TUTOR\Post_types ) { $native_types = $callback['function'][0]; break 2; }
} }
if ( ! $native_types ) { throw new RuntimeException( 'Native Tutor post registration callback is unavailable.' ); }
foreach ( array( 'register_course_post_types', 'register_lesson_post_types', 'register_quiz_post_types', 'register_topic_post_types', 'register_assignments_post_types', 'register_tutor_enrolled_post_types' ) as $method ) { $native_types->$method(); }
