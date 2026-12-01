<?php
/** Explicit native WPJM API models, not a vendor package or compatibility claim. */
if ( ! defined( 'ABSPATH' ) || 'cli' !== PHP_SAPI || '1' !== getenv( 'GM_TEST_WPJM' ) ) { exit( 1 ); }
define( 'JOB_MANAGER_VERSION', getenv( 'GM_TEST_WPJM_VERSION' ) ?: '2.4.12' );
function get_job_listings( $args = array() ) { throw new RuntimeException( 'Use the scoped GridMaster query, not the native full query.' ); }
function job_manager_user_can_browse_job_listings() {
	if ( ! empty( $GLOBALS['gm_wpjm_throw'] ) ) { throw new RuntimeException( 'Private API failure must not leak.' ); }
	return apply_filters( 'job_manager_user_can_browse_job_listings', empty( get_option( 'job_manager_browse_job_listings_capability' ) ) );
}
function job_manager_user_can_view_job_listing( $id ) {
	return apply_filters( 'job_manager_user_can_view_job', empty( get_option( 'job_manager_view_job_listing_capability' ) ), $id );
}
add_action( 'init', static function () {
	register_post_type( 'job_listing', array( 'public' => true, 'label' => 'Fixture jobs', 'supports' => array( 'title', 'editor', 'excerpt', 'custom-fields' ) ) );
	register_taxonomy( 'job_listing_type', 'job_listing', array( 'public' => true, 'label' => 'Fixture job types' ) );
	register_taxonomy( 'job_listing_category', 'job_listing', array( 'public' => true, 'hierarchical' => true, 'label' => 'Fixture job categories' ) );
	register_post_status( 'expired', array( 'public' => false ) );
} );
function gm_job_field_value( $id, $key ) {
	$GLOBALS['gm_job_field_calls'][] = array( (int) $id, $key );
	if ( ! empty( $GLOBALS['gm_job_field_throw'] ) ) { throw new RuntimeException( 'Do not expose native errors.' ); }
	return $GLOBALS['gm_job_field_values'][ $id ][ $key ] ?? get_post_meta( $id, $key, true );
}
function get_the_company_name( $id ) { return gm_job_field_value( $id, '_company_name' ); }
function get_the_job_location( $id ) { return gm_job_field_value( $id, '_job_location' ); }
function the_job_salary( $before = '', $after = '', $echo = true, $id = null ) {
	$GLOBALS['gm_job_salary_calls'][] = $echo;
	if ( false !== $echo ) { throw new RuntimeException( 'Native salary must use return mode.' ); }
	$salary = gm_job_field_value( $id, '_job_salary' );
	return '' === $salary ? '' : $before . $salary . ' USD / Year' . $after;
}
class WP_Job_Manager_Post_Types {
	public static function instance() { return new self(); }
	public function get_job_expiration( $id ) {
		$date = gm_job_field_value( $id, '_job_expires' );
		if ( '' === $date ) { return false; }
		if ( ! is_string( $date ) ) { return $date; }
		$parsed = DateTimeImmutable::createFromFormat( 'Y-m-d', $date, wp_timezone() );
		return $parsed ? $parsed->setTime( apply_filters( 'job_manager_jobs_expire_end_of_day', true ) ? 23 : 0, 0, 0 ) : false;
	}
}
