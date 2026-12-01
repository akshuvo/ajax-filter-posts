<?php
/** Real WordPress/SQL pipeline tests; vendor functions are explicitly modeled. */
if ( ! defined( 'ABSPATH' ) || 'cli' !== PHP_SAPI ) { exit( 1 ); }
$job_source = \GridMaster\Sources\Source_Registry::get( 'wp-job-manager/open-jobs' );
if ( 'native' === getenv( 'GM_TEST_WPJM' ) ) { require __DIR__ . '/job-manager-native-fixtures.php'; return; }
if ( '1' !== getenv( 'GM_TEST_WPJM' ) ) {
	gm_check( ! $job_source['available'] && 'missing_dependency' === $job_source['reason'], 'WPJM source remains dormant without the dependency' );
	return;
}
$job_config = \GridMaster\Storage\Grid_Repository::default_config();
$job_config['source'] = array( 'id' => 'wp-job-manager/open-jobs', 'schema_version' => 1 );
$job_config['query'] = array( 'post_type' => 'job_listing', 'posts_per_page' => 2, 'orderby' => 'title', 'order' => 'ASC' );
$job_config['facets'] = array( array( 'type' => 'taxonomy-tabs', 'taxonomy' => 'job_listing_type' ), array( 'type' => 'search' ) );
if ( version_compare( JOB_MANAGER_VERSION, '3.0', '>=' ) ) {
	gm_check( ! $job_source['available'] && 'unsupported_version' === $job_source['reason'], 'Unknown WPJM major is not assumed compatible' );
	$job_unsupported = \GridMaster\Storage\Grid_Repository::save( array( 'title' => 'Unsupported jobs', 'config' => $job_config ) );
	gm_check( 503 === gm_request( 'POST', '/gridmaster/v2/grids/' . $job_unsupported . '/render' )->get_status(), 'Unsupported job source retains definitions and fails closed' );
	return;
}
gm_check( $job_source['available'] && array( 'job_listing' ) === $job_source['post_types'] && ! in_array( 'woo-query', $job_source['capabilities'], true ), 'Native job descriptor exposes public jobs and generic capabilities only' );
$original_timezone = get_option( 'timezone_string' );
update_option( 'timezone_string', 'Pacific/Kiritimati', false );
$job_today = current_datetime()->format( 'Y-m-d' );
$job_yesterday = current_datetime()->modify( '-1 day' )->format( 'Y-m-d' );
$job_tomorrow = current_datetime()->modify( '+1 day' )->format( 'Y-m-d' );
$job_ids = array();
foreach ( array( 'empty', 'missing', 'future', 'today', 'past', 'filled', 'bad-date', 'bad-month', 'bad-day', 'duplicate-date', 'private', 'password', 'status-expired', 'draft' ) as $kind ) {
	$job_ids[ $kind ] = wp_insert_post( array( 'post_type' => 'job_listing', 'post_title' => 'Job fixture ' . $kind, 'post_status' => in_array( $kind, array( 'private', 'draft' ), true ) ? $kind : ( 'status-expired' === $kind ? 'expired' : 'publish' ), 'post_password' => 'password' === $kind ? 'secret' : '' ) );
	update_post_meta( $job_ids[ $kind ], '_company_name', 'Native company' );
	update_post_meta( $job_ids[ $kind ], '_job_location', 'Native location' );
	update_post_meta( $job_ids[ $kind ], '_job_salary', '60000' );
	update_post_meta( $job_ids[ $kind ], '_application', 'PRIVATE_APPLICATION_CANARY@example.invalid' );
	update_post_meta( $job_ids[ $kind ], 'job_public_label', in_array( $kind, array( 'empty', 'missing', 'future', 'today' ), true ) ? 'Open public label' : 'Hidden job label' );
	update_post_meta( $job_ids[ $kind ], 'job_public_number', in_array( $kind, array( 'empty', 'missing', 'future', 'today' ), true ) ? 20 : 999 );
}
update_post_meta( $job_ids['future'], 'job_public_number', 50 );
foreach ( array( 'empty' => '', 'future' => $job_tomorrow, 'today' => $job_today, 'past' => $job_yesterday, 'bad-date' => 'tomorrow', 'bad-month' => '9999-99-99', 'bad-day' => '9999-02-31', 'duplicate-date' => $job_tomorrow ) as $kind => $date ) { update_post_meta( $job_ids[ $kind ], '_job_expires', $date ); }
add_post_meta( $job_ids['duplicate-date'], '_job_expires', $job_yesterday );
update_post_meta( $job_ids['filled'], '_filled', '1' );
$job_open_term = wp_insert_term( 'Open jobs type', 'job_listing_type' )['term_id'];
$job_hidden_term = wp_insert_term( 'Closed jobs type', 'job_listing_type' )['term_id'];
foreach ( $job_ids as $kind => $id ) { wp_set_post_terms( $id, array( in_array( $kind, array( 'empty', 'missing', 'future', 'today' ), true ) ? $job_open_term : $job_hidden_term ), 'job_listing_type' ); }
update_post_meta( $job_ids['empty'], '_remote_position', '1' );
update_post_meta( $job_ids['empty'], '_job_location', 'London' );
update_post_meta( $job_ids['today'], '_remote_position', '1' );
update_post_meta( $job_ids['today'], 'geolocation_formatted_address', 'Central London' );
update_post_meta( $job_ids['future'], '_remote_position', '0' );
update_post_meta( $job_ids['future'], 'geolocation_state_long', 'London' );
$job_card = '<!-- wp:gridmaster/card --><!-- wp:gridmaster/title /--><!-- wp:gridmaster-pro/job-detail /--><!-- wp:gridmaster-pro/job-detail {"field":"location"} /--><!-- wp:gridmaster-pro/job-detail {"field":"salary"} /--><!-- wp:gridmaster/read-more /--><!-- /wp:gridmaster/card -->';
$job_grid = \GridMaster\Storage\Grid_Repository::save( array( 'title' => 'Open job fixture', 'config' => $job_config, 'block_content' => $job_card ) );
$job_query_config = \GridMaster\Sources\Source_Registry::query_config( $job_config );
gm_check( 'wp-job-manager/open-jobs' === $job_query_config['_gm_source']['id'] && ! isset( \GridMaster\Storage\Grid_Repository::get( $job_grid )->config['query']['_gm_source'] ) && 'job_listing' === \GridMaster\Storage\Grid_Repository::get( $job_grid )->config['query']['post_type'], 'Source query projection is read-only and retains the serialized query' );
$job_expected = array_map( static function ( $kind ) use ( $job_ids ) { return $job_ids[ $kind ]; }, array( 'empty', 'missing', 'future', 'today' ) );
sort( $job_expected );
$job_scope = \GridMaster\Engine\Query_Builder::matching_ids_sql( $job_query_config );
$job_actual = array_map( 'intval', $wpdb->get_col( $job_scope ) ); sort( $job_actual );
gm_check( $job_expected === $job_actual, 'SQL scope excludes filled/date/status/private/password jobs without waiting for cron' );
gm_check( false !== strpos( $job_scope, $job_today ) && false !== strpos( $job_scope, 'gm_job_expiry' ) && false === strpos( $job_scope, 'LIMIT' ), 'SQL projection includes the site-local expiry boundary without a result-page limit' );
$job_query = \GridMaster\Engine\Query_Builder::execute( $job_query_config );
gm_check( 4 === (int) $job_query->found_posts && 2 === (int) $job_query->max_num_pages && 2 === count( $job_query->posts ), 'Open-job pagination totals use the same availability predicates' );
$job_first = wp_list_pluck( $job_query->posts, 'ID' );
$job_page_two = wp_list_pluck( \GridMaster\Engine\Query_Builder::execute( $job_query_config, array( 'paged' => 2 ) )->posts, 'ID' );
gm_check( 4 === count( array_unique( array_merge( $job_first, $job_page_two ) ) ), 'Paging open jobs has no duplicates or lost matches' );
$job_response = gm_request( 'POST', '/gridmaster/v2/grids/' . $job_grid . '/render' );
$job_html = $job_response->get_data()['html'] ?? '';
gm_check( 200 === $job_response->get_status() && false !== strpos( $job_html, 'Job fixture empty' ) && false !== strpos( $job_html, 'Open jobs type' ) && false === strpos( $job_html, 'Closed jobs type' ) && false === strpos( $job_html, 'PRIVATE_APPLICATION_CANARY' ), 'REST cards and source-scoped terms expose open-job data only' );
$job_initial = \GridMaster\Engine\Grid_Renderer::render_grid( $job_grid );
gm_check( false !== strpos( $job_initial, 'Job fixture empty' ) && false === strpos( $job_initial, 'Closed jobs type' ), 'Initial saved-grid rendering carries source policy into cards and options' );
$job_preview_config = $job_config; $job_preview_config['query']['posts_per_page'] = 100;
$job_preview = \GridMaster\Engine\Grid_Renderer::render_preview( $job_preview_config, $job_card );
gm_check( false !== strpos( $job_preview, 'Job fixture today' ) && false === strpos( $job_preview, 'Job fixture past' ), 'Unsaved preview retains open-job identity while applying its six-card cap' );
$job_search = gm_request( 'POST', '/gridmaster/v2/grids/' . $job_grid . '/render', array( 'search' => 'past' ) );
gm_check( 200 === $job_search->get_status() && false === strpos( $job_search->get_data()['html'] ?? '', 'Job fixture past' ), 'Search cannot widen the open-job source' );
update_post_meta( $job_ids['empty'], '_filled', '1' );
gm_check( 3 === (int) \GridMaster\Engine\Query_Builder::execute( $job_query_config )->found_posts, 'Native metadata edits invalidate the core result query cache' );
delete_post_meta( $job_ids['empty'], '_filled' );
$job_terms = \GridMaster\Facets\Term_Options::get( array_merge( $job_config['facets'][0], array( 'grid_config' => $job_config ) ), array(), array( 'taxonomy' => 'job_listing_type', 'hide_empty' => true ) );
gm_check( ! is_wp_error( $job_terms ) && array( $job_open_term ) === array_map( 'intval', wp_list_pluck( $job_terms, 'term_id' ) ), 'Direct term discovery shares the source query projection' );
$job_generic = $job_config; unset( $job_generic['source'] );
gm_check( \GridMaster\Engine\Query_Builder::execute( \GridMaster\Sources\Source_Registry::query_config( $job_generic ) )->found_posts > 4, 'Unrestricted generic jobs keep their existing date/filled behavior' );
$job_forged = $job_generic; $job_forged['query']['_gm_source'] = $job_config['source'];
gm_check( ! isset( \GridMaster\Sources\Source_Registry::query_config( $job_forged )['_gm_source'] ), 'Reserved query identity cannot substitute for a top-level source' );
gm_check( 0 === (int) \GridMaster\Engine\Query_Builder::execute( \GridMaster\Sources\Source_Registry::query_config( null ) )->found_posts, 'Malformed full query definitions cannot widen into the default source' );
$job_invalid = $job_config; $job_invalid['source']['id'] = 'missing/source';
$job_invalid_query = \GridMaster\Sources\Source_Registry::query_config( $job_invalid );
gm_check( 0 === (int) \GridMaster\Engine\Query_Builder::execute( $job_invalid_query )->found_posts && null === \GridMaster\Engine\Query_Builder::matching_ids_sql( $job_invalid_query ), 'Invalid projected identity cannot become a generic fallback or a false cached count' );
$job_mixed = $job_config; $job_mixed['query']['post_type'] = array( 'post', 'job_listing' );
gm_check( is_wp_error( \GridMaster\Engine\Runtime_Policy::validate( $job_mixed, array() ) ), 'Native source cannot silently include unrelated post types' );
$start_of_day = '__return_false'; add_filter( 'job_manager_jobs_expire_end_of_day', $start_of_day );
$job_early_scope = \GridMaster\Engine\Query_Builder::matching_ids_sql( $job_query_config );
$job_early = array_map( 'intval', $wpdb->get_col( $job_early_scope ) );
gm_check( ! in_array( $job_ids['today'], $job_early, true ) && in_array( $job_ids['future'], $job_early, true ) && $job_scope !== $job_early_scope, 'Native start-of-day expiry changes results and the aggregate cache scope' );
remove_filter( 'job_manager_jobs_expire_end_of_day', $start_of_day );
if ( class_exists( '\GridMasterPro\Facets\Facet_Recounter' ) ) {
	$job_counts = \GridMasterPro\Facets\Facet_Recounter::compute_counts( $job_config );
	gm_check( 4 === ( $job_counts['counts']['job_listing_type'][ $job_open_term ] ?? null ) && 0 === ( $job_counts['counts']['job_listing_type'][ $job_hidden_term ] ?? null ), 'Pro recount uses open availability rather than the generic CPT universe' );
	$job_bounds = \GridMasterPro\Facets\Meta_Range_Facet::detect_bounds( 'job_public_number', 'job_listing', $job_config );
	gm_check( 20.0 === $job_bounds['min'] && 50.0 === $job_bounds['max'], 'Pro automatic numeric bounds omit closed jobs' );
	$job_filter = \GridMasterPro\Facets\Meta_Filter_Facet::render( array( 'type' => 'meta-filter', 'meta_key' => 'job_public_label', 'control_type' => 'select', 'grid_config' => $job_config ), $job_grid );
	gm_check( false !== strpos( $job_filter, 'Open public label' ) && false === strpos( $job_filter, 'Hidden job label' ), 'Pro automatic field options retain the source boundary' );
	update_post_meta( $job_ids['empty'], '_filled', '1' );
	$job_changed = \GridMasterPro\Facets\Facet_Recounter::compute_counts( $job_config );
	gm_check( 3 === ( $job_changed['counts']['job_listing_type'][ $job_open_term ] ?? null ), 'Native filled metadata changes invalidate cached job recounts' );
	delete_post_meta( $job_ids['empty'], '_filled' );
}
if ( class_exists( '\GridMasterPro\Blocks\Pro_Blocks' ) ) {
	gm_check( in_array( 'job-fields', $job_source['capabilities'], true ) && false !== strpos( $job_html, 'Native company' ) && false !== strpos( $job_html, 'London' ) && false !== strpos( $job_html, '60000 USD / Year' ), 'Native company/location/salary card delegates currency and interval to the vendor formatter' );
	$job_blocks = new \GridMasterPro\Blocks\Pro_Blocks();
	$job_block = static function ( $id ) { return new WP_Block( array( 'blockName' => 'gridmaster-pro/job-detail', 'attrs' => array(), 'innerBlocks' => array(), 'innerHTML' => '', 'innerContent' => array() ), array( 'postId' => $id, 'postType' => get_post_type( $id ) ) ); };
	$job_native_block = $job_block( $job_ids['empty'] );
	gm_check( '' === $job_blocks->render_job_detail( array( 'field' => '_application' ), '', $job_native_block ), 'Job field selector cannot read arbitrary application or protected keys' );
	foreach ( array( $job_ids['private'], $job_ids['password'], $public, 9999999 ) as $id ) { gm_check( '' === $job_blocks->render_job_detail( array(), '', $job_block( $id ) ), 'Native job field refuses nonpublic/non-job identity ' . $id ); }
	$GLOBALS['gm_job_field_values'][ $job_ids['empty'] ]['_company_name'] = '<script>PRIVATE_SCRIPT</script><b>Public company</b> [private_shortcode]';
	$job_safe = $job_blocks->render_job_detail( array(), '', $job_native_block );
	gm_check( false === strpos( $job_safe, '<script' ) && false === strpos( $job_safe, 'PRIVATE_SCRIPT' ) && false === strpos( $job_safe, '<b>' ) && false !== strpos( $job_safe, 'Public company' ) && false !== strpos( $job_safe, '&#91;private_shortcode&#93;' ), 'Native submitted company text cannot inject markup or execute nested shortcodes' );
	$GLOBALS['gm_job_field_values'][ $job_ids['empty'] ]['_company_name'] = str_repeat( 'x', 2049 );
	gm_check( false !== strpos( $job_blocks->render_job_detail( array(), '', $job_native_block ), 'Job information is unavailable.' ), 'Over-budget native text has an honest bounded fallback' );
	$GLOBALS['gm_job_field_values'][ $job_ids['empty'] ]['_company_name'] = '';
	gm_check( '' === $job_blocks->render_job_detail( array(), '', $job_native_block ), 'Missing optional company text leaves no empty wrapper' );
	gm_check( '' === $job_blocks->render_job_detail( array( 'field' => 'closing-date' ), '', $job_native_block ), 'An unlimited native job has no fabricated closing date or empty wrapper' );
	$job_date_format = get_option( 'date_format' ); update_option( 'date_format', 'd/m/Y', false );
	$job_date_block = $job_block( $job_ids['future'] );
	$job_date_html = $job_blocks->render_job_detail( array( 'field' => 'closing-date' ), '', $job_date_block );
	gm_check( false !== strpos( $job_date_html, '<time datetime="' . $job_tomorrow . '">' ) && false !== strpos( $job_date_html, 'Closes ' . wp_date( 'd/m/Y', WP_Job_Manager_Post_Types::instance()->get_job_expiration( $job_ids['future'] )->getTimestamp() ) ), 'Native closing date uses semantic ISO date and the site-local display format' );
	update_option( 'date_format', $job_date_format, false );
	$GLOBALS['gm_job_field_values'][ $job_ids['future'] ]['_job_expires'] = new stdClass();
	gm_check( false !== strpos( $job_blocks->render_job_detail( array( 'field' => 'closing-date' ), '', $job_date_block ), 'Job information is unavailable.' ), 'Invalid native expiry API values have a bounded honest unavailable state' );
	unset( $GLOBALS['gm_job_field_values'][ $job_ids['future'] ] );
	$GLOBALS['gm_job_field_values'][ $job_ids['empty'] ]['_job_salary'] = '0';
	gm_check( false !== strpos( $job_blocks->render_job_detail( array( 'field' => 'salary' ), '', $job_native_block ), '0 USD / Year' ), 'Native zero salary is retained rather than treated as missing' );
	$GLOBALS['gm_job_field_throw'] = true;
	gm_check( false !== strpos( $job_blocks->render_job_detail( array( 'field' => 'location' ), '', $job_native_block ), 'Job information is unavailable.' ), 'Native field exceptions do not break sibling cards or reveal exception messages' );
	unset( $GLOBALS['gm_job_field_throw'], $GLOBALS['gm_job_field_values'] );
	$hydrated_jobs = \GridMaster\Engine\Query_Builder::execute( $job_query_config );
	$field_sql_before = $wpdb->num_queries;
	foreach ( $hydrated_jobs->posts as $job_post ) { foreach ( array( 'company', 'location', 'salary', 'closing-date' ) as $field ) { $job_blocks->render_job_detail( array( 'field' => $field ), '', $job_block( $job_post->ID ) ); } }
	gm_check( $field_sql_before === $wpdb->num_queries, 'Native API models consume the primed post/meta batch without per-card SQL' );
	gm_check( ! array_filter( $GLOBALS['gm_job_salary_calls'] ), 'Native salary is always formatted in return mode' );
	gm_check( false !== strpos( \GridMaster\Storage\Grid_Repository::get( $job_grid )->block_content, 'gridmaster-pro/job-detail' ), 'Shared storage preserves the native premium job field' );
} else {
	gm_check( ! in_array( 'job-fields', $job_source['capabilities'], true ) && false === strpos( $job_html, 'Native company' ), 'Free retains the premium card definition without claiming native job field rendering' );
}
$job_fixed = $job_config; $job_fixed['query']['job_remote'] = 'remote'; $job_fixed['query']['job_location'] = 'London';
$job_fixed_grid = \GridMaster\Storage\Grid_Repository::save( array( 'title' => 'Fixed job restrictions', 'config' => $job_fixed, 'block_content' => $job_card ) );
if ( class_exists( '\GridMasterPro\Query\Job_Manager_Query' ) ) {
	gm_check( in_array( 'job-query', $job_source['capabilities'], true ) && true === \GridMaster\Engine\Runtime_Policy::validate( $job_fixed, array() ), 'Loaded native query provider declares source-scoped saved restrictions' );
	$fixed_query = \GridMaster\Sources\Source_Registry::query_config( $job_fixed );
	gm_check( 2 === (int) \GridMaster\Engine\Query_Builder::execute( $fixed_query )->found_posts, 'Remote plus location match a conjunction over native public location/address fields' );
	$onsite = $job_fixed; $onsite['query']['job_remote'] = 'onsite';
	$onsite_query = \GridMaster\Sources\Source_Registry::query_config( $onsite );
	gm_check( array( $job_ids['future'] ) === wp_list_pluck( \GridMaster\Engine\Query_Builder::execute( $onsite_query )->posts, 'ID' ), 'On-site location can match the native state field while excluding remote listings' );
	$onsite['query']['job_location'] = '';
	gm_check( 2 === (int) \GridMaster\Engine\Query_Builder::execute( \GridMaster\Sources\Source_Registry::query_config( $onsite ) )->found_posts, 'Missing remote metadata remains on-site by the native default contract' );
	$fixed_response = gm_request( 'POST', '/gridmaster/v2/grids/' . $job_fixed_grid . '/render' );
	gm_check( 200 === $fixed_response->get_status() && false !== strpos( $fixed_response->get_data()['html'] ?? '', 'Job fixture today' ) && false === strpos( $fixed_response->get_data()['html'] ?? '', 'Job fixture future' ), 'Saved fixed native restrictions persist into actual REST cards' );
	$fixed_counts = \GridMasterPro\Facets\Facet_Recounter::compute_counts( $job_fixed );
	gm_check( 2 === ( $fixed_counts['counts']['job_listing_type'][ $job_open_term ] ?? null ), 'Native fixed restrictions also scope Pro contextual counts' );
	add_filter( 'job_manager_get_job_listings_remote_position_check_not_exists', '__return_false' );
	gm_check( is_wp_error( \GridMaster\Engine\Runtime_Policy::validate( $onsite, array() ) ), 'An unadapted custom on-site policy is unavailable rather than silently ignored' );
	remove_filter( 'job_manager_get_job_listings_remote_position_check_not_exists', '__return_false' );
	$unicode_location = $job_fixed; $unicode_location['query']['job_location'] = str_repeat( '京', 200 );
	gm_check( true === \GridMaster\Engine\Runtime_Policy::validate( $unicode_location, array() ), 'Location length uses Unicode characters rather than penalizing multibyte text' );
	$literal_location = $job_fixed; $literal_location['query']['job_location'] = "100%_ ' OR 1=1 --";
	gm_check( 0 === (int) \GridMaster\Engine\Query_Builder::execute( \GridMaster\Sources\Source_Registry::query_config( $literal_location ) )->found_posts, 'Native location text does not become SQL or a wildcard expression' );
} else {
	gm_check( 503 === gm_request( 'POST', '/gridmaster/v2/grids/' . $job_fixed_grid . '/render' )->get_status(), 'Free retains required native query restrictions without serving an unrestricted fallback' );
	gm_check( 'remote' === \GridMaster\Storage\Grid_Repository::get( $job_fixed_grid )->config['query']['job_remote'], 'Pro absence never deletes native query settings' );
}
foreach ( array( array( 'job_remote' => array( 'remote' ) ), array( 'job_remote' => null ), array( 'job_location' => null ), array( 'job_remote' => 'hybrid' ), array( 'job_location' => array( 'London' ) ), array( 'job_location' => str_repeat( 'x', 201 ) ), array( 'job_location' => str_repeat( '京', 201 ) ), array( 'job_location' => '<script>London</script>' ) ) as $bad_rule ) {
	$bad_job = $job_config; $bad_job['query'] = array_merge( $bad_job['query'], $bad_rule );
	gm_check( is_wp_error( \GridMaster\Engine\Runtime_Policy::validate( $bad_job, array() ) ), 'Malformed or over-budget native query rules are unavailable' );
}
$wrong_job_source = $job_fixed; unset( $wrong_job_source['source'] );
gm_check( is_wp_error( \GridMaster\Engine\Runtime_Policy::validate( $wrong_job_source, array() ) ), 'Native query restrictions cannot silently attach to a generic source' );
$job_broken_expiry = static function () { throw new RuntimeException( 'PRIVATE_EXPIRY_ERROR' ); };
add_filter( 'job_manager_jobs_expire_end_of_day', $job_broken_expiry );
gm_check( 503 === gm_request( 'POST', '/gridmaster/v2/grids/' . $job_grid . '/render' )->get_status() && null === \GridMaster\Engine\Query_Builder::matching_ids_sql( $job_query_config ), 'Native expiry-policy failures are unavailable rather than a successful empty result or false zero count' );
remove_filter( 'job_manager_jobs_expire_end_of_day', $job_broken_expiry );
$job_raw = new WP_Block( array( 'blockName' => 'gridmaster/post-meta', 'attrs' => array(), 'innerBlocks' => array(), 'innerHTML' => '', 'innerContent' => array() ), array( 'postId' => $job_ids['empty'], 'postType' => 'job_listing' ) );
$job_legacy_attributes = \GridMaster\Engine\Runtime_Policy::sign_legacy_attributes( array( 'post_type' => 'job_listing' ) );
$job_legacy_args = ( new \GridMaster\Shortcode() )->get_args_from_atts( array( 'post_type' => 'job_listing' ) );
$job_restrict = static function ( $label ) use ( $job_config, $job_query_config, $job_grid, $job_ids, $job_raw, $job_generic, $job_legacy_attributes, $job_legacy_args ) {
	gm_check( is_wp_error( \GridMaster\Engine\Runtime_Policy::validate( $job_config, array() ) ) && is_wp_error( \GridMaster\Engine\Runtime_Policy::validate( $job_generic, array() ) ), "$label: native and generic runtime sources are unavailable" );
	$mixed = $job_generic; $mixed['query']['post_type'] = array( 'post', 'job_listing' );
	gm_check( is_wp_error( \GridMaster\Engine\Runtime_Policy::validate( $mixed, array() ) ), "$label: mixed queries retain the privacy boundary" );
	gm_check( 503 === gm_request( 'POST', '/gridmaster/v2/grids/' . $job_grid . '/render' )->get_status(), "$label: REST does not serve restricted cards" );
	gm_check( 0 === (int) \GridMaster\Engine\Query_Builder::execute( $job_query_config )->found_posts && null === \GridMaster\Engine\Query_Builder::matching_ids_sql( $job_query_config ), "$label: direct queries fail closed and aggregates are unavailable" );
	gm_check( ! \GridMaster\Engine\Runtime_Policy::is_public_post( $job_ids['empty'] ) && '' === ( new \GridMaster\Blocks() )->render_post_meta( array( 'metaKey' => 'job_public_label' ), '', $job_raw ), "$label: raw-card public checks do not infer access from an administrator" );
	gm_check( is_wp_error( \GridMaster\Engine\Runtime_Policy::validate_legacy_request( $job_legacy_attributes, array(), '', 1 ) ), "$label: signed legacy AJAX is protected" );
	$legacy_full = ( new \GridMaster\Shortcode() )->render_shortcode( array( 'post_type' => 'job_listing', 'taxonomy' => 'job_listing_type' ) );
	gm_check( false !== strpos( $legacy_full, 'unavailable' ) && false === strpos( $legacy_full, 'Open jobs type' ) && false === strpos( $legacy_full, 'Closed jobs type' ), "$label: complete legacy shortcode refuses term enumeration before controls" );
	$legacy = ( new \GridMaster\Shortcode() )->render_grid( $job_legacy_args );
	gm_check( false !== strpos( $legacy, 'unavailable' ) && false === strpos( $legacy, 'Job fixture' ), "$label: legacy initial query is protected" );
	if ( class_exists( '\GridMasterPro\Blocks\Pro_Blocks' ) ) {
		$native_block = new WP_Block( array( 'blockName' => 'gridmaster-pro/job-detail', 'attrs' => array(), 'innerBlocks' => array(), 'innerHTML' => '', 'innerContent' => array() ), array( 'postId' => $job_ids['empty'], 'postType' => 'job_listing' ) );
		gm_check( '' === ( new \GridMasterPro\Blocks\Pro_Blocks() )->render_job_detail( array(), '', $native_block ), "$label: native premium fields enforce the same public policy" );
	}
	if ( class_exists( '\GridMasterPro\Facets\Facet_Recounter' ) ) {
		$counts = \GridMasterPro\Facets\Facet_Recounter::compute_counts( $job_config );
		gm_check( in_array( 'job_listing_type', $counts['unavailable'] ?? array(), true ) && empty( $counts['counts'] ), "$label: Pro does not reuse formerly public counts" );
	}
};
foreach ( array( 'job_manager_browse_job_listings_capability', 'job_manager_view_job_listing_capability' ) as $option ) {
	update_option( $option, array( 'manage_options' ), false );
	wp_set_current_user( $admin ); $job_restrict( $option . ' manager' );
	wp_set_current_user( 0 ); $job_restrict( $option . ' guest' );
	delete_option( $option );
}
foreach ( array( 'job_manager_user_can_view_job', 'job_manager_user_can_browse_job_listings', 'job_manager_get_listings', 'get_job_listings_query_args', 'get_job_listings_init' ) as $hook ) {
	add_filter( $hook, '__return_true' ); $job_restrict( 'Custom policy ' . $hook ); remove_filter( $hook, '__return_true' );
}
$GLOBALS['gm_wpjm_throw'] = true; $job_restrict( 'Native access API failure' ); unset( $GLOBALS['gm_wpjm_throw'] );
gm_check( 200 === gm_request( 'POST', '/gridmaster/v2/grids/' . $job_grid . '/render' )->get_status(), 'Public job grids recover when a restriction disappears without saved config changes' );
gm_check( ! \GridMaster\Engine\Runtime_Policy::is_public_meta( '_application' ), 'Native application contact metadata remains private' );
update_option( 'timezone_string', $original_timezone, false );
require __DIR__ . '/job-facet-fixtures.php';
