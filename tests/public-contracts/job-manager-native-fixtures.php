<?php
/** Actual official WPJM package, not API models; all writes are in this run's disposable DB. */
if ( ! defined( 'ABSPATH' ) || 'cli' !== PHP_SAPI || 'native' !== getenv( 'GM_TEST_WPJM' ) ) { exit( 1 ); }
gm_check( '2.4.12' === JOB_MANAGER_VERSION && $job_source['available'], 'Actual native WPJM package registers the public job source' );
$native_job_config = \GridMaster\Storage\Grid_Repository::default_config();
$native_job_config['source'] = array( 'id' => 'wp-job-manager/open-jobs', 'schema_version' => 1 );
$native_job_config['query'] = array( 'post_type' => 'job_listing', 'posts_per_page' => 20, 'orderby' => 'title', 'order' => 'ASC' );
$native_job_config['facets'] = array( array( 'type' => 'taxonomy-tabs', 'taxonomy' => 'job_listing_type' ), array( 'type' => 'search' ) );
$native_job_ids = array();
$native_job_today = current_datetime()->format( 'Y-m-d' );
foreach ( array( 'open', 'remote', 'filled', 'past', 'today', 'private', 'password', 'expired' ) as $kind ) {
	$native_job_ids[ $kind ] = wp_insert_post( array( 'post_type' => 'job_listing', 'post_status' => 'private' === $kind ? 'private' : ( 'expired' === $kind ? 'expired' : 'publish' ), 'post_password' => 'password' === $kind ? 'secret' : '', 'post_title' => 'Native job ' . $kind ) );
	foreach ( array( '_company_name' => 'Native public company', '_job_location' => 'London', '_job_salary' => '60000', '_job_salary_currency' => 'USD', '_job_salary_unit' => 'YEAR', '_application' => 'PRIVATE_NATIVE_APPLICATION@example.invalid' ) as $key => $value ) { update_post_meta( $native_job_ids[ $kind ], $key, $value ); }
	delete_post_meta( $native_job_ids[ $kind ], '_job_expires' );
}
update_post_meta( $native_job_ids['filled'], '_filled', '1' );
update_post_meta( $native_job_ids['remote'], '_remote_position', '1' );
update_post_meta( $native_job_ids['past'], '_job_expires', current_datetime()->modify( '-1 day' )->format( 'Y-m-d' ) );
update_post_meta( $native_job_ids['today'], '_job_expires', $native_job_today );
$native_job_type = wp_insert_term( 'Native fixture type', 'job_listing_type' );
gm_check( ! is_wp_error( $native_job_type ), 'Native WPJM job-type taxonomy is available' );
$native_job_type = is_wp_error( $native_job_type ) ? 0 : $native_job_type['term_id'];
foreach ( $native_job_ids as $id ) { wp_set_post_terms( $id, array( $native_job_type ), 'job_listing_type' ); }
$native_job_query = \GridMaster\Sources\Source_Registry::query_config( $native_job_config );
$native_open = \GridMaster\Engine\Query_Builder::execute( $native_job_query );
$native_actual = wp_list_pluck( $native_open->posts, 'ID' ); sort( $native_actual );
$native_expected = array( $native_job_ids['open'], $native_job_ids['remote'], $native_job_ids['today'] ); sort( $native_expected );
gm_check( $native_actual === $native_expected, 'Actual WPJM open/filled/past/today/private/password/status fixtures match the catalogue policy' );
gm_check( WP_Job_Manager_Post_Types::instance()->has_job_expired( $native_job_ids['past'] ) && ! WP_Job_Manager_Post_Types::instance()->has_job_expired( $native_job_ids['today'] ), 'Native expiry API agrees with the default site-local day boundary' );
$native_job_card = '<!-- wp:gridmaster/card --><!-- wp:gridmaster/title /--><!-- wp:gridmaster-pro/job-detail /--><!-- wp:gridmaster-pro/job-detail {"field":"location"} /--><!-- wp:gridmaster-pro/job-detail {"field":"salary"} /--><!-- wp:gridmaster/read-more /--><!-- /wp:gridmaster/card -->';
$native_job_grid = \GridMaster\Storage\Grid_Repository::save( array( 'title' => 'Actual native job fixtures', 'config' => $native_job_config, 'block_content' => $native_job_card ) );
$native_job_response = gm_request( 'POST', '/gridmaster/v2/grids/' . $native_job_grid . '/render' );
$native_job_html = $native_job_response->get_data()['html'] ?? '';
gm_check( 200 === $native_job_response->get_status() && false !== strpos( $native_job_html, 'Native job open' ) && false === strpos( $native_job_html, 'Native job filled' ) && false === strpos( $native_job_html, 'PRIVATE_NATIVE_APPLICATION' ), 'Native REST cards retain public-only data and omit application contacts' );
if ( class_exists( '\GridMasterPro\Blocks\Pro_Blocks' ) ) {
	$native_salary = the_job_salary( '', '', false, $native_job_ids['open'] );
	gm_check( is_string( $native_salary ) && false !== strpos( $native_salary, 'USD' ) && false !== strpos( $native_job_html, esc_html( $native_salary ) ) && false !== strpos( $native_job_html, 'Native public company' ) && false !== strpos( $native_job_html, 'London' ), 'Actual native salary/currency/unit and company/location APIs render through the Pro card' );
	$native_count = \GridMasterPro\Facets\Facet_Recounter::compute_counts( $native_job_config );
	gm_check( 3 === ( $native_count['counts']['job_listing_type'][ $native_job_type ] ?? null ), 'Native job taxonomy recount agrees with the result set' );
	$fixed = $native_job_config; $fixed['query']['job_remote'] = 'remote'; $fixed['query']['job_location'] = 'London';
	gm_check( array( $native_job_ids['remote'] ) === wp_list_pluck( \GridMaster\Engine\Query_Builder::execute( \GridMaster\Sources\Source_Registry::query_config( $fixed ) )->posts, 'ID' ), 'Actual native remote/location storage matches the fixed query provider' );
	$native_job_block = new WP_Block( array( 'blockName' => 'gridmaster-pro/job-detail', 'attrs' => array(), 'innerBlocks' => array(), 'innerHTML' => '', 'innerContent' => array() ), array( 'postId' => $native_job_ids['open'], 'postType' => 'job_listing' ) );
	$native_block_renderer = new \GridMasterPro\Blocks\Pro_Blocks();
	gm_check( '' === $native_block_renderer->render_job_detail( array( 'field' => 'closing-date' ), '', $native_job_block ), 'Actual native unlimited job omits the optional closing date' );
	$native_date_block = new WP_Block( array( 'blockName' => 'gridmaster-pro/job-detail', 'attrs' => array(), 'innerBlocks' => array(), 'innerHTML' => '', 'innerContent' => array() ), array( 'postId' => $native_job_ids['today'], 'postType' => 'job_listing' ) );
	$native_saved_date_format = get_option( 'date_format' ); $native_saved_timezone = get_option( 'timezone_string' );
	update_option( 'timezone_string', 'Pacific/Kiritimati', false ); update_option( 'date_format', 'd/m/Y', false );
	$native_expiration = WP_Job_Manager_Post_Types::instance()->get_job_expiration( $native_job_ids['today'] );
	$native_date_html = $native_block_renderer->render_job_detail( array( 'field' => 'closing-date' ), '', $native_date_block );
	gm_check( false !== strpos( $native_date_html, '<time datetime="' . $native_job_today . '">' ) && false !== strpos( $native_date_html, 'Closes ' . wp_date( 'd/m/Y', $native_expiration->getTimestamp() ) ), 'Actual native closing date retains the local calendar day and site display format' );
	add_filter( 'job_manager_jobs_expire_end_of_day', '__return_false' );
	gm_check( $native_date_html === $native_block_renderer->render_job_detail( array( 'field' => 'closing-date' ), '', $native_date_block ), 'Native midnight/end-of-day policy does not shift the displayed closing calendar day' );
	remove_filter( 'job_manager_jobs_expire_end_of_day', '__return_false' );
	$native_expiry_error = static function () { throw new RuntimeException( 'PRIVATE_NATIVE_EXPIRY_ERROR' ); };
	add_filter( 'job_manager_jobs_expire_end_of_day', $native_expiry_error );
	gm_check( false !== strpos( $native_block_renderer->render_job_detail( array( 'field' => 'closing-date' ), '', $native_date_block ), 'Job information is unavailable.' ), 'Actual native expiry API failures are localized and redacted in the card' );
	remove_filter( 'job_manager_jobs_expire_end_of_day', $native_expiry_error );
	update_option( 'date_format', $native_saved_date_format, false ); update_option( 'timezone_string', $native_saved_timezone, false );
	$native_field_sql = $wpdb->num_queries;
	foreach ( $native_open->posts as $native_post ) {
		$native_context = new WP_Block( array( 'blockName' => 'gridmaster-pro/job-detail', 'attrs' => array(), 'innerBlocks' => array(), 'innerHTML' => '', 'innerContent' => array() ), array( 'postId' => $native_post->ID, 'postType' => 'job_listing' ) );
		foreach ( array( 'company', 'location', 'salary', 'closing-date' ) as $field ) { $native_block_renderer->render_job_detail( array( 'field' => $field ), '', $native_context ); }
	}
	gm_check( $native_field_sql === $wpdb->num_queries, 'Actual native fields use the primed post/meta/options batch without per-card SQL' );
	update_option( 'job_manager_display_location_address', '1', false );
	update_post_meta( $native_job_ids['open'], 'geolocation_formatted_address', 'Native formatted address' );
	gm_check( false !== strpos( $native_block_renderer->render_job_detail( array( 'field' => 'location' ), '', $native_job_block ), 'Native formatted address' ), 'Actual native location getter honors the display-address setting' );
	update_option( 'job_manager_display_location_address', '0', false );
	update_post_meta( $native_job_ids['open'], '_job_salary_currency', 'GBP' );
	update_option( 'job_manager_enable_salary_currency', 0, false );
	gm_check( false !== strpos( $native_block_renderer->render_job_detail( array( 'field' => 'salary' ), '', $native_job_block ), 'USD' ), 'Actual salary API honors the configured default currency when per-job currency is disabled' );
	update_option( 'job_manager_enable_salary_currency', 1, false );
	gm_check( false !== strpos( $native_block_renderer->render_job_detail( array( 'field' => 'salary' ), '', $native_job_block ), 'GBP' ), 'Actual salary API honors per-job currency when enabled' );
	$hostile_company = static function () { return '<script>PRIVATE_NATIVE_SCRIPT</script><strong>Literal company</strong> [private_action]'; };
	add_filter( 'the_company_name', $hostile_company );
	$native_literal = $native_block_renderer->render_job_detail( array(), '', $native_job_block );
	gm_check( false !== strpos( $native_literal, 'Literal company' ) && false !== strpos( $native_literal, '&#91;private_action&#93;' ) && false === strpos( $native_literal, '<script' ) && false === strpos( $native_literal, 'PRIVATE_NATIVE_SCRIPT' ), 'Native field filters cannot inject HTML or executable shortcode text' );
	remove_filter( 'the_company_name', $hostile_company );
	$native_failure = static function () { throw new RuntimeException( 'PRIVATE_NATIVE_ERROR' ); };
	add_filter( 'the_job_location', $native_failure );
	$native_unavailable = $native_block_renderer->render_job_detail( array( 'field' => 'location' ), '', $native_job_block );
	gm_check( false !== strpos( $native_unavailable, 'Job information is unavailable.' ) && false === strpos( $native_unavailable, 'PRIVATE_NATIVE_ERROR' ), 'Actual native getter/filter failure has an honest redacted card fallback' );
	remove_filter( 'the_job_location', $native_failure );
} else {
	gm_check( false === strpos( $native_job_html, 'Native public company' ), 'Actual native dependency does not grant premium card rendering in Free' );
}
foreach ( array( 'job_manager_browse_job_listings_capability', 'job_manager_view_job_listing_capability' ) as $option ) {
	update_option( $option, array( 'manage_options' ), false );
	foreach ( array( 0, $admin ) as $user ) {
		wp_set_current_user( $user );
		gm_check( 503 === gm_request( 'POST', '/gridmaster/v2/grids/' . $native_job_grid . '/render' )->get_status() && null === \GridMaster\Engine\Query_Builder::matching_ids_sql( $native_job_query ), 'Actual native capability restrictions fail closed for user ' . $user );
	}
	delete_option( $option );
}
wp_set_current_user( 0 );
$native_row_rule = static function ( $allowed, $id ) { return false; };
add_filter( 'job_manager_user_can_view_job', $native_row_rule, 10, 2 );
gm_check( 503 === gm_request( 'POST', '/gridmaster/v2/grids/' . $native_job_grid . '/render' )->get_status(), 'Actual native per-row access hook cannot be bypassed through GridMaster REST' );
remove_filter( 'job_manager_user_can_view_job', $native_row_rule, 10 );
gm_check( 200 === gm_request( 'POST', '/gridmaster/v2/grids/' . $native_job_grid . '/render' )->get_status(), 'Actual native public catalogue recovers without rewriting saved definitions' );
require __DIR__ . '/job-facet-fixtures.php';
if ( getenv( 'GM_TEST_JOB_SCALE' ) && 'paired' === ( $_SERVER['argv'][1] ?? '' ) ) { require __DIR__ . '/job-scale-fixtures.php'; }
echo 'Actual WP Job Manager ' . JOB_MANAGER_VERSION . " package executed only in the disposable database.\n";
