<?php
/** Bounded public linked simple-product price adapter, native Woo only and disposable DB only. */
if ( 'cli' !== PHP_SAPI || ! defined( 'ABSPATH' ) || ! class_exists( 'WC_Product_Simple' ) || ! $price_paired ) { return; }
gm_check( class_exists( '\GridMasterPro\Blocks\Tutor_Woo_Price' ), 'Both enabled addons and native Woo load the optional linked provider' );
$woo_price_settings = array( 'woocommerce_calc_taxes' => 'no', 'woocommerce_price_num_decimals' => 2, 'woocommerce_currency' => 'USD', 'woocommerce_currency_pos' => 'left', 'woocommerce_price_decimal_sep' => '.', 'woocommerce_price_thousand_sep' => ',' );
$woo_price_settings_before = array();
foreach ( $woo_price_settings as $key => $value ) { $woo_price_settings_before[ $key ] = get_option( $key, null ); }
try {
	update_option( 'tutor_option', array( 'monetize_by' => 'wc' ), false );
	foreach ( $woo_price_settings as $key => $value ) { update_option( $key, $value, false ); }
	gm_check( in_array( 'tutor-price', \GridMaster\Sources\Source_Registry::get( 'tutor-lms/courses' )['capabilities'], true ), 'Supported linked engine advertises the existing course-price capability' );
	$woo_price_courses = array(); $woo_price_products = array();
	foreach ( range( 1, 8 ) as $woo_price_index ) {
		$product = new WC_Product_Simple();
		$product->set_name( 'Public linked card ' . $woo_price_index );
		$product->set_status( 'publish' );
		$product->set_catalog_visibility( 'hidden' );
		$product->set_regular_price( (string) ( 100 + $woo_price_index ) );
		$product->set_sale_price( (string) ( 80 + $woo_price_index ) );
		$woo_price_products[] = $product->save();
		$wpdb->insert( $wpdb->posts, array( 'post_type' => tutor()->course_post_type, 'post_status' => 'publish', 'post_title' => 'Batch linked course ' . $woo_price_index, 'post_author' => $admin, 'post_date' => current_time( 'mysql' ) ) );
		$id = (int) $wpdb->insert_id; clean_post_cache( $id );
		$woo_price_courses[] = $id;
		update_post_meta( $id, \TUTOR\Course::COURSE_PRICE_TYPE_META, 'paid' );
		update_post_meta( $id, \TUTOR\Course::COURSE_PRODUCT_ID_META, end( $woo_price_products ) );
	}
	$woo_price_query = new WP_Query( array( 'post_type' => tutor()->course_post_type, 'post__in' => $woo_price_courses, 'posts_per_page' => 8 ) );
	foreach ( $woo_price_products as $id ) { clean_post_cache( $id ); }
	$woo_sql_before = $wpdb->num_queries;
	$woo_context_sentinel = array( 'preserved' => array( 'state' => 'third-party' ) );
	$woo_after_contexts = apply_filters( 'gridmaster_card_contexts', $woo_context_sentinel, $woo_price_query, $price_card_markup );
	$woo_hydration_sql = $wpdb->num_queries - $woo_sql_before;
	gm_check( $woo_context_sentinel === $woo_after_contexts && $woo_hydration_sql <= 4, 'Linked price reuses the existing preparation seam with bounded batch SQL and unchanged context payload' );
	$price_render( $woo_price_courses[0] ); // Prime shared currency options before the per-card oracle.
	$woo_sql_before = $wpdb->num_queries;
	foreach ( $woo_price_courses as $id ) { gm_check( false !== strpos( $price_render( $id ), 'woocommerce-Price-amount' ), 'Native public hidden linked product still has a course catalogue price' ); }
	gm_check( $woo_sql_before === $wpdb->num_queries, 'Eight prepared linked price cards add zero per-card SQL' );
	$woo_target_course = $woo_price_courses[0]; $woo_target_product = $woo_price_products[0];
	$html = $price_render( $woo_target_course );
	gm_check( false !== strpos( html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES, 'UTF-8' ), '$81.00' ) && false !== strpos( wp_strip_all_tags( $html ), '101.00' ) && false !== strpos( $html, '<del>' ), 'Linked native active/sale and regular values use Woo currency formatting' );
	gm_check( false === strpos( $price_render( $woo_target_course, array( 'showRegularPrice' => false ) ), '<del>' ), 'Existing course-price toggle works for linked native sale pricing' );
	wp_set_current_user( 0 ); $woo_guest_html = $price_render( $woo_target_course );
	wp_set_current_user( $admin );
	gm_check( $woo_guest_html === $price_render( $woo_target_course ), 'Supported linked price is public and identical for guests and administrators' );
	foreach ( array( array( 'post_status' => 'private' ), array( 'post_status' => 'draft' ), array( 'post_password' => 'PRIVATE_PRICE_PASSWORD' ) ) as $private_link ) {
		$wpdb->update( $wpdb->posts, $private_link, array( 'ID' => $woo_target_product ) ); clean_post_cache( $woo_target_product );
		foreach ( array( 0, $admin ) as $viewer ) { wp_set_current_user( $viewer ); gm_check( $price_fallback( $price_render( $woo_target_course ) ), 'Linked visibility rejects private/draft/password for every viewer' ); }
		$wpdb->update( $wpdb->posts, array( 'post_status' => 'publish', 'post_password' => '' ), array( 'ID' => $woo_target_product ) ); clean_post_cache( $woo_target_product );
	}
	foreach ( array( '', '-1', '999999999', (string) $public, array( 'PRIVATE_PRICE' ) ) as $invalid_link ) {
		update_post_meta( $woo_target_course, \TUTOR\Course::COURSE_PRODUCT_ID_META, $invalid_link );
		gm_check( $price_fallback( $price_render( $woo_target_course ) ), 'Missing/malformed/wrong-type linked identity never falls through to a guessed product' );
	}
	$variable_link = new WC_Product_Variable(); $variable_link->set_name( 'Unsupported course variations' ); $variable_link->set_status( 'publish' );
	update_post_meta( $woo_target_course, \TUTOR\Course::COURSE_PRODUCT_ID_META, $variable_link->save() );
	gm_check( $price_fallback( $price_render( $woo_target_course ) ), 'Variable/subscription-style course prices require their own future contract' );
	update_post_meta( $woo_target_course, \TUTOR\Course::COURSE_PRODUCT_ID_META, $woo_target_product );
	foreach ( array( 'woocommerce_product_get_price', 'woocommerce_get_price', 'woocommerce_is_purchasable', 'woocommerce_get_price_html', 'woocommerce_currency', 'woocommerce_currency_symbols', 'wc_price_args', 'wc_tax_enabled', 'wc_price' ) as $woo_hook ) {
		$woo_hook_calls = 0;
		$woo_private_policy = static function () use ( &$woo_hook_calls ) { ++$woo_hook_calls; return 'PRIVATE_PRICE_PERSONALIZED'; };
		add_filter( $woo_hook, $woo_private_policy );
		try { gm_check( $price_fallback( $price_render( $woo_target_course ) ) && 0 === $woo_hook_calls, 'Linked custom monetary/access/currency hooks are detected before invocation: ' . $woo_hook ); }
		finally { remove_filter( $woo_hook, $woo_private_policy ); }
	}
	update_option( 'woocommerce_calc_taxes', 'yes', false );
	foreach ( array( 0, $admin ) as $viewer ) { wp_set_current_user( $viewer ); gm_check( $price_fallback( $price_render( $woo_target_course ) ), 'Linked tax mode is unavailable for both guest and authenticated viewers' ); }
	update_option( 'woocommerce_calc_taxes', 'no', false );
	update_option( 'woocommerce_price_num_decimals', 1000000, false );
	gm_check( $price_fallback( $price_render( $woo_target_course ) ), 'Linked decimal budget is checked before native formatting' );
	update_option( 'woocommerce_price_num_decimals', 2, false );
	update_option( 'woocommerce_currency', 'XYZ', false );
	gm_check( $price_fallback( $price_render( $woo_target_course ) ), 'Unknown linked currency cannot silently become an unlabelled amount' );
	update_option( 'woocommerce_currency', 'USD', false );
	$product = wc_get_product( $woo_target_product ); $product->set_regular_price( '' ); $product->set_sale_price( '' ); $product->save();
	gm_check( $price_fallback( $price_render( $woo_target_course ) ), 'Unpriced native product is unpurchasable and unavailable honestly' );
	$product->set_regular_price( '0' ); $product->save();
	gm_check( false !== strpos( wp_strip_all_tags( $price_render( $woo_target_course ) ), '0.00' ) && false === strpos( $price_render( $woo_target_course ), '>Free<' ), 'A native zero-priced linked product remains a monetary amount, never an invented free course type' );
	$product->set_regular_price( '101' ); $product->set_sale_price( '81' ); $product->save();
	foreach ( array( array( time() - 60, time() + 3600, '101', '81.00', true ), array( time() - 7200, time() - 60, '81', '101.00', false ) ) as $schedule_case ) {
		update_post_meta( $woo_target_product, '_sale_price_dates_from', (string) $schedule_case[0] );
		update_post_meta( $woo_target_product, '_sale_price_dates_to', (string) $schedule_case[1] );
		update_post_meta( $woo_target_product, '_price', $schedule_case[2] );
		$scheduled_before = get_post_meta( $woo_target_product );
		$scheduled_html = $price_render( $woo_target_course );
		gm_check( false !== strpos( wp_strip_all_tags( $scheduled_html ), $schedule_case[3] ) && $schedule_case[4] === ( false !== strpos( $scheduled_html, '<del>' ) ) && $scheduled_before === get_post_meta( $woo_target_product ), 'Native read-only sale reconciliation handles a stale started/ended sale without changing stored price' );
	}
	delete_post_meta( $woo_target_product, '_sale_price_dates_from' ); delete_post_meta( $woo_target_product, '_sale_price_dates_to' ); update_post_meta( $woo_target_product, '_price', '81' );
	$woo_meta_snapshot = get_post_meta( $woo_target_product );
	$woo_course_meta_snapshot = get_post_meta( $woo_target_course );
	$price_render( $woo_target_course );
	gm_check( $woo_meta_snapshot === get_post_meta( $woo_target_product ) && $woo_course_meta_snapshot === get_post_meta( $woo_target_course ), 'Linked rendering never repairs or mutates product/course metadata' );
	$woo_saved_config = $course_config; $woo_saved_config['query']['post__in'] = (string) $woo_target_course;
	$woo_saved_grid = \GridMaster\Storage\Grid_Repository::save( array( 'title' => 'Linked course monetary card', 'config' => $woo_saved_config, 'block_content' => $price_card_markup ) );
	wp_set_current_user( 0 );
	$woo_response = gm_request( 'POST', '/gridmaster/v2/grids/' . $woo_saved_grid . '/render' );
	gm_check( 200 === $woo_response->get_status() && false !== strpos( $woo_response->get_data()['html'] ?? '', 'woocommerce-Price-amount' ), 'Linked saved-grid REST uses the same prepared public monetary contract' );
	if ( getenv( 'GM_TEST_TUTOR_BROWSER_JSON' ) && 'woo-paired' === ( $_SERVER['argv'][1] ?? '' ) ) {
		$linked_browser_target = getenv( 'GM_TEST_TUTOR_BROWSER_JSON' );
		if ( dirname( realpath( dirname( $linked_browser_target ) ) ) !== realpath( __DIR__ ) || 0 !== strpos( basename( dirname( $linked_browser_target ) ), '.native-tutor-' ) || 'courses.json' !== basename( $linked_browser_target ) ) { throw new RuntimeException( 'Invalid owned linked price output.' ); }
		$linked_browser_fixture = json_decode( file_get_contents( $linked_browser_target ), true );
		if ( ! is_array( $linked_browser_fixture ) ) { throw new RuntimeException( 'Native course browser fixture missing.' ); }
		$linked_browser_fixture['linkedPriceHtml'] = \GridMaster\Engine\Grid_Renderer::render_grid( $woo_saved_grid ) . \GridMaster\Engine\Grid_Renderer::render_grid( $woo_saved_grid );
		file_put_contents( $linked_browser_target, wp_json_encode( $linked_browser_fixture ) );
	}
	$woo_addons_before = get_option( \GridMaster\Integrations\Addons::OPTION, null );
	update_option( \GridMaster\Integrations\Addons::OPTION, array( 'schema_version' => 1, 'addons' => array( 'tutor-lms' => true ) ), false );
	try { gm_check( $price_fallback( $price_render( $woo_target_course ) ) && ! in_array( 'tutor-price', \GridMaster\Sources\Source_Registry::get( 'tutor-lms/courses' )['capabilities'], true ), 'Disabled Woo cannot be woken by a loaded Tutor monetary provider or warmed capability cache' ); }
	finally { if ( null === $woo_addons_before ) { delete_option( \GridMaster\Integrations\Addons::OPTION ); } else { update_option( \GridMaster\Integrations\Addons::OPTION, $woo_addons_before, false ); } }
	foreach ( $woo_price_products as $id ) { clean_post_cache( $id ); }
	$woo_batch_failure = static function ( $sql ) use ( $wpdb ) { if ( false !== strpos( $sql, $wpdb->posts ) ) { throw new RuntimeException( 'PRIVATE_PRICE_BATCH' ); } return $sql; };
	add_filter( 'query', $woo_batch_failure );
	try { apply_filters( 'gridmaster_card_contexts', $woo_context_sentinel, $woo_price_query, $price_card_markup ); }
	finally { remove_filter( 'query', $woo_batch_failure ); }
	$woo_sql_before = $wpdb->num_queries;
	gm_check( $price_fallback( $price_render( $woo_target_course ) ) && $woo_sql_before === $wpdb->num_queries, 'Failed linked batch is redacted and never retried per card in the same request' );
	printf( "Linked public Tutor Woo card: eight products, %d preparation SQL, zero per-card SQL.\n", $woo_hydration_sql );
} finally {
	foreach ( $woo_price_settings_before as $key => $value ) { if ( null === $value ) { delete_option( $key ); } else { update_option( $key, $value, false ); } }
	update_option( 'tutor_option', $price_native_options, false );
}
