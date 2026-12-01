<?php
/** Actual linked EDD monetary contracts in the runner's disposable WordPress database. */
if ( 'cli' !== PHP_SAPI || ! defined( 'ABSPATH' ) || ! $price_paired ) { return; }
if ( ! defined( 'EDD_VERSION' ) || 'native' !== getenv( 'GM_TEST_EDD' ) ) {
	update_option( 'tutor_option', array( 'monetize_by' => 'edd' ), false );
	gm_check( $price_fallback( $price_render( $price_course_id ) ) && ! in_array( 'tutor-price', \GridMaster\Sources\Source_Registry::get( 'tutor-lms/courses' )['capabilities'], true ), 'Absent EDD dependency cannot advertise or execute a linked monetary provider' );
	update_option( 'tutor_option', $price_native_options, false );
	return;
}
gm_check( class_exists( '\GridMasterPro\Blocks\Tutor_EDD_Price' ), 'Both enabled addons and actual EDD load the optional linked provider' );
$course_edd_settings_before = get_option( 'edd_settings', null );
$course_edd_globals_before = $GLOBALS['edd_options'] ?? null;
$course_edd_user_before = get_current_user_id();
$course_edd_options = array( 'currency' => 'USD', 'currency_position' => 'before', 'decimal_separator' => '.', 'thousands_separator' => ',', 'enable_taxes' => false );
$set_course_edd_options = static function ( $settings ) {
	update_option( 'edd_settings', $settings, false );
	$GLOBALS['edd_options'] = $settings;
};
$course_edd_text = static function ( $html ) { return html_entity_decode( trim( wp_strip_all_tags( $html ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ); };
// Corrupt-storage fixtures bypass EDD's registered write sanitizers in this disposable DB only.
$course_edd_raw_meta = static function ( $id, $key, $value ) use ( $wpdb ) {
	$wpdb->delete( $wpdb->postmeta, array( 'post_id' => $id, 'meta_key' => $key ) );
	$wpdb->insert( $wpdb->postmeta, array( 'post_id' => $id, 'meta_key' => $key, 'meta_value' => maybe_serialize( $value ) ) );
	wp_cache_delete( $id, 'post_meta' );
};
try {
	update_option( 'tutor_option', array( 'monetize_by' => 'edd' ), false );
	$set_course_edd_options( $course_edd_options );
	gm_check( in_array( 'tutor-price', \GridMaster\Sources\Source_Registry::get( 'tutor-lms/courses' )['capabilities'], true ), 'Native linked EDD advertises the existing course-price capability' );
	$course_edd_courses = array(); $course_edd_downloads = array();
	foreach ( range( 1, 8 ) as $course_edd_index ) {
		$wpdb->insert( $wpdb->posts, array( 'post_type' => 'download', 'post_status' => 'publish', 'post_title' => 'Public EDD linked price ' . $course_edd_index, 'post_date' => current_time( 'mysql' ) ) );
		$id = (int) $wpdb->insert_id; clean_post_cache( $id ); $course_edd_downloads[] = $id;
		update_post_meta( $id, 'edd_price', (string) ( 10 + $course_edd_index ) . '.50' );
		update_post_meta( $id, 'edd_download_files', array( array( 'file' => 'https://private.invalid/PRIVATE_PRICE_FILE.zip', 'name' => 'Private delivery' ) ) );
		$wpdb->insert( $wpdb->posts, array( 'post_type' => tutor()->course_post_type, 'post_status' => 'publish', 'post_title' => 'Public linked EDD course ' . $course_edd_index, 'post_author' => $admin, 'post_date' => current_time( 'mysql' ) ) );
		$course_id = (int) $wpdb->insert_id; clean_post_cache( $course_id ); $course_edd_courses[] = $course_id;
		update_post_meta( $course_id, \TUTOR\Course::COURSE_PRICE_TYPE_META, 'paid' );
		update_post_meta( $course_id, \TUTOR\Course::COURSE_PRODUCT_ID_META, $id );
	}
	$course_edd_query = new WP_Query( array( 'post_type' => tutor()->course_post_type, 'post__in' => $course_edd_courses, 'posts_per_page' => 8 ) );
	foreach ( $course_edd_downloads as $id ) { clean_post_cache( $id ); }
	$course_edd_sql = $wpdb->num_queries;
	$course_edd_sentinel = array( 'retained' => array( 'third-party' => true ) );
	$course_edd_contexts = apply_filters( 'gridmaster_card_contexts', $course_edd_sentinel, $course_edd_query, $price_card_markup );
	$course_edd_hydration = $wpdb->num_queries - $course_edd_sql;
	gm_check( $course_edd_contexts === $course_edd_sentinel && $course_edd_hydration <= 2, 'Linked EDD preserves preparation context payload and primes eight posts/meta in at most two SQL' );
	$price_render( $course_edd_courses[0] );
	$course_edd_sql = $wpdb->num_queries;
	foreach ( $course_edd_courses as $id ) { gm_check( false !== strpos( $course_edd_text( $price_render( $id ) ), '$' ) && false === strpos( $price_render( $id ), 'PRIVATE_PRICE' ), 'Prepared EDD course card displays public currency without delivery metadata' ); }
	gm_check( $course_edd_sql === $wpdb->num_queries, 'Eight linked EDD cards add zero per-card SQL after hydration' );
	$course_edd_course = $course_edd_courses[0]; $course_edd_download = $course_edd_downloads[0];
	gm_check( $course_edd_text( edd_price( $course_edd_download, false ) ) === $course_edd_text( $price_render( $course_edd_course ) ) && false === strpos( $price_render( $course_edd_course ), 'id="edd_price_' ), 'Linked fixed price agrees with actual EDD and strips repeated product DOM IDs' );
	wp_set_current_user( 0 ); $course_edd_guest = $price_render( $course_edd_course ); wp_set_current_user( $admin );
	gm_check( $course_edd_guest === $price_render( $course_edd_course ), 'Supported linked EDD monetary output is identical across guest/admin contexts' );
	update_post_meta( $course_edd_download, 'edd_price', '0' );
	gm_check( '$0.00' === $course_edd_text( $price_render( $course_edd_course ) ) && false === strpos( $price_render( $course_edd_course ), '>Free<' ), 'Zero EDD product amount does not invent a free course type' );
	update_post_meta( $course_edd_course, \TUTOR\Course::COURSE_PRICE_TYPE_META, 'free' );
	gm_check( 'Free' === $course_edd_text( $price_render( $course_edd_course ) ), 'Explicit native free course type stays distinct from EDD zero amount' );
	update_post_meta( $course_edd_course, \TUTOR\Course::COURSE_PRICE_TYPE_META, 'paid' );
	foreach ( array( '', '-1', 'NaN', '1e3', '1,25', '1000000000000', '1.1234567', array( 'PRIVATE_PRICE' ) ) as $invalid_amount ) {
		$course_edd_raw_meta( $course_edd_download, 'edd_price', $invalid_amount );
		gm_check( $price_fallback( $price_render( $course_edd_course ) ), 'Invalid/missing linked fixed amount is rejected before permissive native sanitization' );
	}
	update_post_meta( $course_edd_download, 'edd_price', '1250.50' );
	$set_course_edd_options( array_merge( $course_edd_options, array( 'currency' => 'EUR', 'currency_position' => 'after', 'decimal_separator' => ',', 'thousands_separator' => '.' ) ) );
	gm_check( $course_edd_text( edd_price( $course_edd_download, false ) ) === $course_edd_text( $price_render( $course_edd_course ) ) && false !== strpos( $course_edd_text( $price_render( $course_edd_course ) ), '1.250,50' ), 'Linked EDD retains native Euro separators/symbol position' );
	$set_course_edd_options( array_merge( $course_edd_options, array( 'currency' => 'JPY' ) ) );
	gm_check( $course_edd_text( edd_price( $course_edd_download, false ) ) === $course_edd_text( $price_render( $course_edd_course ) ), 'Linked EDD honors native zero-decimal currencies' );
	$set_course_edd_options( $course_edd_options );
	update_post_meta( $course_edd_download, '_variable_pricing', 1 );
	update_post_meta( $course_edd_download, 'edd_variable_prices', array( 0 => array( 'name' => 'Higher first', 'amount' => '75' ), 1 => array( 'name' => 'Lower second', 'amount' => '25' ) ) );
	foreach ( array( null, 999, 0, 1, array( 'PRIVATE_PRICE' ) ) as $default ) {
		if ( null === $default ) { delete_post_meta( $course_edd_download, '_edd_default_price_id' ); } else { update_post_meta( $course_edd_download, '_edd_default_price_id', $default ); }
		$course_edd_meta = get_post_meta( $course_edd_download );
		$course_edd_html = $price_render( $course_edd_course );
		gm_check( '$25.00' === $course_edd_text( $course_edd_html ) && $course_edd_meta === get_post_meta( $course_edd_download ), 'Native variable/default-zero/invalid-default choice renders without repairing the linked download' );
	}
	update_post_meta( $course_edd_download, 'edd_variable_prices', array( 0 => array( 'name' => 'First', 'amount' => '5' ), 1 => array( 'name' => 'Chosen', 'amount' => '30' ) ) );
	update_post_meta( $course_edd_download, '_edd_default_price_id', 1 );
	gm_check( '$30.00' === $course_edd_text( $price_render( $course_edd_course ) ) && false === strpos( $price_render( $course_edd_course, array( 'showRegularPrice' => false ) ), '<del>' ), 'Positive native variable default and saved regular-price toggle do not invent an EDD sale' );
	foreach ( array( array(), 'malformed', array( array( 'amount' => -1 ) ), array( array( 'amount' => array() ) ), array( array( 'amount' => '5', 'recurring' => true ) ), array( -1 => array( 'amount' => '5' ) ), array_fill( 0, 201, array( 'amount' => '5' ) ) ) as $invalid_options ) {
		$course_edd_raw_meta( $course_edd_download, 'edd_variable_prices', $invalid_options );
		gm_check( $price_fallback( $price_render( $course_edd_course ) ), 'Malformed/extended/oversized variable option schema is unavailable before native casts' );
	}
	update_post_meta( $course_edd_download, 'edd_variable_prices', array_fill( 0, 200, array( 'amount' => 5, 'name' => 'Public option' ) ) );
	gm_check( '$5.00' === $course_edd_text( $price_render( $course_edd_course ) ), 'Two hundred bounded options with native numeric array values remain supported' );
	foreach ( array( '1x', array( 1 ) ) as $invalid_mode ) { $course_edd_raw_meta( $course_edd_download, '_variable_pricing', $invalid_mode ); gm_check( $price_fallback( $price_render( $course_edd_course ) ), 'Malformed native variable mode is not coerced' ); }
	update_post_meta( $course_edd_download, '_variable_pricing', 0 );
	foreach ( array( 'bundle', array( 'default' ) ) as $invalid_type ) { $course_edd_raw_meta( $course_edd_download, '_edd_product_type', $invalid_type ); gm_check( $price_fallback( $price_render( $course_edd_course ) ), 'Unsupported linked product type does not use generic pricing' ); }
	delete_post_meta( $course_edd_download, '_edd_product_type' );
	update_post_meta( $course_edd_download, '_edd_das_enabled', 1 );
	$service_snapshot = get_post_meta( $course_edd_download );
	gm_check( $price_fallback( $price_render( $course_edd_course ) ) && $service_snapshot === get_post_meta( $course_edd_download ), 'Legacy native service detection is unavailable without triggering type migration writes' );
	delete_post_meta( $course_edd_download, '_edd_das_enabled' );
	foreach ( array( array( 'post_status' => 'private' ), array( 'post_status' => 'draft' ), array( 'post_password' => 'PRIVATE_PRICE_PASSWORD' ), array( 'post_parent' => $public ) ) as $unavailable_link ) {
		$wpdb->update( $wpdb->posts, $unavailable_link, array( 'ID' => $course_edd_download ) ); clean_post_cache( $course_edd_download );
		foreach ( array( 0, $admin ) as $viewer ) { wp_set_current_user( $viewer ); gm_check( $price_fallback( $price_render( $course_edd_course ) ), 'Linked EDD publication/password/parent boundary applies to every viewer' ); }
		$wpdb->update( $wpdb->posts, array( 'post_status' => 'publish', 'post_password' => '', 'post_parent' => 0 ), array( 'ID' => $course_edd_download ) ); clean_post_cache( $course_edd_download );
	}
	foreach ( array( '', '999999999', '-1', (string) $public, array( 'PRIVATE_PRICE' ) ) as $invalid_link ) { update_post_meta( $course_edd_course, \TUTOR\Course::COURSE_PRODUCT_ID_META, $invalid_link ); gm_check( $price_fallback( $price_render( $course_edd_course ) ), 'Missing/malformed/non-download EDD link is never guessed from loop context' ); }
	update_post_meta( $course_edd_course, \TUTOR\Course::COURSE_PRODUCT_ID_META, $course_edd_download );
	foreach ( array( 'edd_download_price', 'edd_get_download_price', 'edd_get_variable_prices', 'edd_variable_default_price_id', 'edd_download_price_after_html', 'edd_get_option', 'edd_get_option_currency', 'edd_currency', 'edd_currencies', 'edd_currency_symbol', 'edd_currency_prefix', 'edd_format_amount_decimals', 'edd_sanitize_amount_decimals', 'edd_currency_decimal_count', 'edd_usd_currency_filter_before', 'edd_usd_currency_filter_after', 'edd_use_taxes' ) as $edd_policy_hook ) {
		$edd_policy_calls = 0;
		$edd_private_policy = static function () use ( &$edd_policy_calls ) { ++$edd_policy_calls; throw new RuntimeException( 'PRIVATE_PRICE_CUSTOMER' ); };
		add_filter( $edd_policy_hook, $edd_private_policy, 50 );
		try { gm_check( $price_fallback( $price_render( $course_edd_course ) ) && 0 === $edd_policy_calls, 'Custom EDD monetary/settings/currency/tax policy is detected without invocation: ' . $edd_policy_hook ); }
		finally { remove_filter( $edd_policy_hook, $edd_private_policy, 50 ); }
	}
	foreach ( array( array( 'enable_taxes' => true ), array( 'enable_taxes' => array() ), array( 'currency' => 'XYZ' ), array( 'currency' => array() ), array( 'currency_position' => 'future' ), array( 'decimal_separator' => array() ), array( 'thousands_separator' => str_repeat( ',', 9 ) ) ) as $invalid_settings ) {
		$set_course_edd_options( array_merge( $course_edd_options, $invalid_settings ) );
		gm_check( $price_fallback( $price_render( $course_edd_course ) ), 'Unsupported EDD tax/currency/settings have an honest redacted fallback' );
	}
	$set_course_edd_options( $course_edd_options );
	// Force a native formatter read failure after the guard is installed, using metadata only.
	update_post_meta( $course_edd_download, '_variable_pricing', 1 ); delete_post_meta( $course_edd_download, '_edd_default_price_id' );
	$course_edd_scope = null;
	$course_edd_scope_probe = static function ( $check, $id, $key ) use ( $course_edd_download, $course_edd_course, $course_edd_downloads, &$course_edd_scope ) {
		if ( (int) $id === $course_edd_download && '_edd_default_price_id' === $key ) {
			$course_edd_scope = array(
				apply_filters( 'update_post_metadata', null, $course_edd_download, '_edd_default_price_id', 0, '' ),
				apply_filters( 'update_post_metadata', null, $course_edd_downloads[1], '_edd_default_price_id', 0, '' ),
				apply_filters( 'update_post_metadata', null, $course_edd_course, '_edd_default_price_id', 0, '' ),
				apply_filters( 'update_post_metadata', null, $course_edd_download, 'edd_price', 0, '' ),
			);
		}
		return $check;
	};
	add_filter( 'get_post_metadata', $course_edd_scope_probe, 10, 3 );
	try { $price_render( $course_edd_course ); }
	finally { remove_filter( 'get_post_metadata', $course_edd_scope_probe ); }
	gm_check( array( false, null, null, null ) === $course_edd_scope && ! metadata_exists( 'post', $course_edd_download, '_edd_default_price_id' ), 'Read-only repair guard affects only the linked ID/default key, never another download, course or field' );
	$course_edd_meta_failure = static function ( $check, $id, $key ) use ( $course_edd_download ) { if ( (int) $id === $course_edd_download && '_edd_default_price_id' === $key ) { throw new RuntimeException( 'PRIVATE_PRICE_READ_FAILURE' ); } return $check; };
	$course_edd_guard_before = $GLOBALS['wp_filter']['update_post_metadata']->callbacks ?? array();
	add_filter( 'get_post_metadata', $course_edd_meta_failure, 10, 3 );
	try { gm_check( $price_fallback( $price_render( $course_edd_course ) ), 'Native default-price exceptions are redacted by the card boundary' ); }
	finally { remove_filter( 'get_post_metadata', $course_edd_meta_failure ); }
	gm_check( $course_edd_guard_before === ( $GLOBALS['wp_filter']['update_post_metadata']->callbacks ?? array() ), 'Scoped native metadata repair guard is restored after formatter failure' );
	update_post_meta( $course_edd_download, '_edd_default_price_id', 1 );
	gm_check( '1' === get_post_meta( $course_edd_download, '_edd_default_price_id', true ), 'Legitimate default-price updates remain possible after rendering' );
	$course_edd_saved_config = $course_config; $course_edd_saved_config['query']['post__in'] = (string) $course_edd_course;
	$course_edd_grid = \GridMaster\Storage\Grid_Repository::save( array( 'title' => 'Linked EDD monetary course', 'config' => $course_edd_saved_config, 'block_content' => $price_card_markup ) );
	wp_set_current_user( 0 );
	$course_edd_response = gm_request( 'POST', '/gridmaster/v2/grids/' . $course_edd_grid . '/render' );
	gm_check( 200 === $course_edd_response->get_status() && false !== strpos( $course_edd_response->get_data()['html'] ?? '', 'gm-tutor-price' ) && false === strpos( wp_json_encode( $course_edd_response->get_data() ), 'PRIVATE_PRICE' ), 'Linked EDD saved REST uses the public monetary contract without protected files' );
	$course_edd_initial = \GridMaster\Engine\Grid_Renderer::render_grid( $course_edd_grid );
	gm_check( false !== strpos( $course_edd_initial, 'gm-tutor-price' ) && false === strpos( $course_edd_initial, 'PRIVATE_PRICE' ), 'Initial linked EDD grid agrees with REST privacy and pricing' );
	if ( getenv( 'GM_TEST_TUTOR_BROWSER_JSON' ) && 'paired' === ( $_SERVER['argv'][1] ?? '' ) ) {
		$target = getenv( 'GM_TEST_TUTOR_BROWSER_JSON' );
		if ( dirname( realpath( dirname( $target ) ) ) !== realpath( __DIR__ ) || 0 !== strpos( basename( dirname( $target ) ), '.native-tutor-' ) || 'courses.json' !== basename( $target ) ) { throw new RuntimeException( 'Invalid owned linked EDD output.' ); }
		$recording = json_decode( file_get_contents( $target ), true );
		$recording['linkedEDDHtml'] = $course_edd_initial . \GridMaster\Engine\Grid_Renderer::render_grid( $course_edd_grid );
		file_put_contents( $target, wp_json_encode( $recording ) );
	}
	$course_edd_addons_before = get_option( \GridMaster\Integrations\Addons::OPTION, null );
	foreach ( array( array( 'tutor-lms' => true ), array( 'edd' => true ) ) as $addon_map ) {
		update_option( \GridMaster\Integrations\Addons::OPTION, array( 'schema_version' => 1, 'addons' => $addon_map ), false );
		gm_check( empty( $addon_map['tutor-lms'] ) ? '' === $price_render( $course_edd_course ) : $price_fallback( $price_render( $course_edd_course ) ), 'Either disabled prerequisite prevents EDD monetary reads with preserved definitions' );
	}
	if ( null === $course_edd_addons_before ) { delete_option( \GridMaster\Integrations\Addons::OPTION ); } else { update_option( \GridMaster\Integrations\Addons::OPTION, $course_edd_addons_before, false ); }
	gm_check( in_array( 'tutor-price', \GridMaster\Sources\Source_Registry::get( 'tutor-lms/courses' )['capabilities'], true ) && false === strpos( $price_render( $course_edd_course ), 'Pricing is unavailable.' ), 'Re-enabled EDD prerequisites recover warmed source and saved card without migration' );
	foreach ( $course_edd_downloads as $id ) { clean_post_cache( $id ); }
	$course_edd_batch_failure = static function ( $sql ) use ( $wpdb ) { if ( false !== strpos( $sql, $wpdb->posts ) ) { throw new RuntimeException( 'PRIVATE_PRICE_BATCH' ); } return $sql; };
	add_filter( 'query', $course_edd_batch_failure );
	try { apply_filters( 'gridmaster_card_contexts', $course_edd_sentinel, $course_edd_query, $price_card_markup ); }
	finally { remove_filter( 'query', $course_edd_batch_failure ); }
	$course_edd_sql = $wpdb->num_queries;
	gm_check( $price_fallback( $price_render( $course_edd_course ) ) && $course_edd_sql === $wpdb->num_queries, 'Failed EDD hydration batch is redacted without per-card query retry' );
	printf( "Linked native EDD Tutor prices: eight downloads, %d preparation SQL, zero per-card SQL; default repair guarded.\n", $course_edd_hydration );
} finally {
	if ( null === $course_edd_settings_before ) { delete_option( 'edd_settings' ); } else { update_option( 'edd_settings', $course_edd_settings_before, false ); }
	$GLOBALS['edd_options'] = $course_edd_globals_before;
	update_option( 'tutor_option', $price_native_options, false );
	wp_set_current_user( $course_edd_user_before );
}
