<?php
/** Native monetary API characterization only. No public price card/checkout/access adapter. */
if ( 'cli' !== PHP_SAPI || ! defined( 'ABSPATH' ) ) { exit; }
$pricing_options_before = get_option( 'tutor_option', null );
$pricing_viewer_before = get_current_user_id();
$pricing_post_before = $GLOBALS['post'] ?? null;
$wpdb->insert( $wpdb->posts, array( 'post_title' => 'Pricing contract course', 'post_status' => 'publish', 'post_type' => tutor()->course_post_type, 'post_author' => $admin, 'post_date' => current_time( 'mysql' ) ) );
$pricing_course_id = (int) $wpdb->insert_id;
clean_post_cache( $pricing_course_id );
$pricing_native_options = array( 'monetize_by' => 'tutor', 'currency_code' => 'USD', 'currency_position' => 'left', 'thousand_separator' => ',', 'decimal_separator' => '.', 'number_of_decimals' => 2 );
try {
	update_option( 'tutor_option', $pricing_native_options, false );
	gm_check( tutor_utils()->is_monetize_by_tutor(), 'Native engine identity resolves through the actual Tutor option API' );
	update_post_meta( $pricing_course_id, \TUTOR\Course::COURSE_PRICE_TYPE_META, 'free' );
	gm_check( null === tutor_utils()->get_course_price( $pricing_course_id ), 'Native free course API returns null, not a formatted zero price' );
	update_post_meta( $pricing_course_id, \TUTOR\Course::COURSE_PRICE_TYPE_META, 'paid' );
	update_post_meta( $pricing_course_id, \TUTOR\Course::COURSE_PRICE_META, '1250.50' );
	update_post_meta( $pricing_course_id, \TUTOR\Course::COURSE_SALE_PRICE_META, '1000.25' );
	foreach ( array( 0, $admin ) as $pricing_viewer ) {
		wp_set_current_user( $pricing_viewer );
		$pricing_raw = tutor_utils()->get_raw_course_price( $pricing_course_id );
		$pricing_html = tutor_utils()->get_course_price( $pricing_course_id );
		gm_check( 1250.5 === $pricing_raw->regular_price && 1000.25 === $pricing_raw->sale_price && 1000.25 === $pricing_raw->display_price, 'Native raw regular/sale/display contract with unconfigured tax, viewer ' . $pricing_viewer );
		gm_check( is_string( $pricing_html ) && false !== strpos( $pricing_html, '$1,000.25' ) && false !== strpos( $pricing_html, '<del>$1,250.50</del>' ), 'Native engine returns formatted sale HTML rather than a numeric scalar, viewer ' . $pricing_viewer );
	}
	wp_set_current_user( 0 );
	update_option( 'tutor_option', array_merge( $pricing_native_options, array( 'currency_code' => 'EUR', 'currency_position' => 'right', 'decimal_separator' => ',', 'thousand_separator' => '.' ) ), false );
	gm_check( '1.000,25€' === tutor_get_formatted_price( 1000.25 ), 'Native formatting honors currency position and separators' );
	update_option( 'tutor_option', $pricing_native_options, false );
	update_post_meta( $pricing_course_id, \TUTOR\Course::COURSE_SALE_PRICE_META, '0' );
	gm_check( 1250.5 === tutor_utils()->get_raw_course_price( $pricing_course_id )->display_price, 'Native zero sale is treated as absent, not a free promotion' );
	update_post_meta( $pricing_course_id, \TUTOR\Course::COURSE_PRICE_META, '0' );
	gm_check( null === tutor_utils()->get_course_price( $pricing_course_id ), 'Native paid-zero overview returns null; absence cannot be labelled free automatically' );
	update_post_meta( $pricing_course_id, \TUTOR\Course::COURSE_PRICE_META, '25' );
	// The enrolled-price template filter is separate from the lower monetary getter.
	$pricing_template_calls = 0;
	$pricing_template_probe = static function ( $html ) use ( &$pricing_template_calls ) { ++$pricing_template_calls; return $html; };
	add_filter( 'tutor_course_price', $pricing_template_probe );
	try { tutor_utils()->get_course_price( $pricing_course_id ); }
	finally { remove_filter( 'tutor_course_price', $pricing_template_probe ); }
	gm_check( 0 === $pricing_template_calls, 'Lower native monetary getter does not execute the enrolled-price template filter' );
	$pricing_filtered = static function () { return '<script>UNSAFE_NATIVE_PRICE</script>'; };
	add_filter( 'get_tutor_course_price', $pricing_filtered );
	try { gm_check( '<script>UNSAFE_NATIVE_PRICE</script>' === tutor_utils()->get_course_price( $pricing_course_id ), 'Vendor filtered price is raw output; a future public adapter must escape/allowlist it' ); }
	finally { remove_filter( 'get_tutor_course_price', $pricing_filtered ); }
	$pricing_throw = static function () { throw new RuntimeException( 'PRIVATE_PRICE_EXCEPTION' ); };
	add_filter( 'get_tutor_course_price', $pricing_throw );
	try { tutor_utils()->get_course_price( $pricing_course_id ); gm_check( false, 'Native filter exception propagated' ); }
	catch ( RuntimeException $error ) { gm_check( 'PRIVATE_PRICE_EXCEPTION' === $error->getMessage(), 'Native price exceptions require a redacted adapter boundary' ); }
	finally { remove_filter( 'get_tutor_course_price', $pricing_throw ); }
	$pricing_meta_before = get_post_meta( $pricing_course_id );
	tutor_utils()->get_course_price( $pricing_course_id ); // Prime native option/currency/tax reads.
	$pricing_queries_before = $wpdb->num_queries;
	tutor_utils()->get_course_price( $pricing_course_id );
	gm_check( $pricing_queries_before === $wpdb->num_queries && $pricing_meta_before === get_post_meta( $pricing_course_id ), 'Primed base-engine price getter adds zero SQL and no course metadata writes' );

	// Native configured inclusive tax changes the label by authentication, even at the same amount.
	$pricing_countries = tutor_get_country_list();
	if ( ! is_array( $pricing_countries ) || ! $pricing_countries ) { throw new RuntimeException( 'Native country fixture unavailable' ); }
	$pricing_country = reset( $pricing_countries );
	$pricing_tax_settings = array( 'enable_tax' => true, 'show_price_with_tax' => true, 'is_tax_included_in_price' => true,
		'rates' => array( array( 'country' => $pricing_country['numeric_code'], 'is_same_rate' => true, 'rate' => '10', 'states' => array() ) ) );
	update_option( 'tutor_option', array_merge( $pricing_native_options, array( 'ecommerce_tax' => wp_json_encode( $pricing_tax_settings ) ) ), false );
	gm_check( \Tutor\Ecommerce\Tax::should_calculate_tax() && 10.0 === \Tutor\Ecommerce\Tax::get_country_state_tax_rate( $pricing_country['name'] ), 'Actual configured native tax country/rate APIs resolve their native data model' );
	wp_set_current_user( 0 );
	$pricing_guest_tax_html = tutor_utils()->get_course_price( $pricing_course_id );
	$pricing_guest_tax = tutor_utils()->get_raw_course_price( $pricing_course_id );
	wp_set_current_user( $admin );
	$pricing_admin_tax_html = tutor_utils()->get_course_price( $pricing_course_id );
	$pricing_admin_tax = tutor_utils()->get_raw_course_price( $pricing_course_id );
	gm_check( false === $pricing_guest_tax->show_incl_tax_label && true === $pricing_admin_tax->show_incl_tax_label && 25.0 === $pricing_guest_tax->display_price && 25.0 === $pricing_admin_tax->display_price, 'Configured native inclusive tax keeps amount but changes its label for authenticated viewers' );
	gm_check( false === strpos( $pricing_guest_tax_html, 'Incl. tax' ) && false !== strpos( $pricing_admin_tax_html, 'Incl. tax' ), 'Native course monetary HTML cannot be assumed identical across anonymous/authenticated contexts' );
	gm_check( false === tutor_utils()->get_prices_with_tax_info( 25, 0, false )->show_incl_tax_label, 'Native per-course tax exclusion suppresses the tax label' );
	update_option( 'tutor_option', $pricing_native_options, false );
	wp_set_current_user( 0 );
	if ( class_exists( 'WC_Product_Simple' ) ) {
		update_option( 'tutor_option', array( 'monetize_by' => 'wc' ), false );
		$pricing_product = new WC_Product_Simple();
		$pricing_product->set_name( 'Course pricing product' );
		$pricing_product->set_status( 'publish' );
		$pricing_product->set_catalog_visibility( 'hidden' );
		$pricing_product->set_regular_price( '80' );
		$pricing_product->set_sale_price( '60' );
		$pricing_product_id = $pricing_product->save();
		update_post_meta( $pricing_course_id, \TUTOR\Course::COURSE_PRODUCT_ID_META, $pricing_product_id );
		gm_check( '60' === tutor_utils()->get_course_price( $pricing_course_id ), 'Woo engine returns raw active price rather than native Tutor price HTML' );
		gm_check( false === wc_get_product( $pricing_product_id )->is_visible() && false !== wc_get_product( $pricing_product_id )->is_purchasable(), 'Linked public course product may intentionally be hidden from shop catalogues' );
		$pricing_wc_raw = tutor_utils()->get_raw_course_price( $pricing_course_id );
		gm_check( '80' === $pricing_wc_raw->regular_price && '60' === $pricing_wc_raw->sale_price, 'Native Woo raw course price retains regular and sale values' );
		$pricing_product->set_status( 'private' ); $pricing_product->save();
		gm_check( '60' === tutor_utils()->get_course_price( $pricing_course_id ) && ! \GridMaster\Engine\Runtime_Policy::is_public_post( $pricing_product_id ), 'Native lower getter alone does not enforce linked-product publication privacy' );
		update_post_meta( $pricing_course_id, \TUTOR\Course::COURSE_PRODUCT_ID_META, 99999999 );
		gm_check( null === tutor_utils()->get_course_price( $pricing_course_id ), 'Missing Woo linked product returns null rather than an invented price' );
	}
	if ( defined( 'EDD_VERSION' ) && function_exists( 'edd_price' ) ) {
		update_option( 'tutor_option', array( 'monetize_by' => 'edd' ), false );
		$wpdb->insert( $wpdb->posts, array( 'post_title' => 'Linked course download', 'post_status' => 'publish', 'post_type' => 'download', 'post_date' => current_time( 'mysql' ) ) );
		$pricing_download_id = (int) $wpdb->insert_id; clean_post_cache( $pricing_download_id );
		update_post_meta( $pricing_download_id, 'edd_price', '45' );
		update_post_meta( $pricing_course_id, \TUTOR\Course::COURSE_PRODUCT_ID_META, $pricing_download_id );
		gm_check( edd_price( $pricing_download_id, false ) === tutor_utils()->get_course_price( $pricing_course_id ), 'EDD course getter delegates to actual formatted EDD price output' );
		$wpdb->update( $wpdb->posts, array( 'post_status' => 'private' ), array( 'ID' => $pricing_download_id ) ); clean_post_cache( $pricing_download_id );
		gm_check( edd_price( $pricing_download_id, false ) === tutor_utils()->get_course_price( $pricing_course_id ) && ! \GridMaster\Engine\Runtime_Policy::is_public_post( $pricing_download_id ), 'EDD lower getter also needs an explicit linked-download visibility boundary' );
		$wpdb->update( $wpdb->posts, array( 'post_status' => 'publish' ), array( 'ID' => $pricing_download_id ) ); clean_post_cache( $pricing_download_id );
		update_post_meta( $pricing_download_id, '_variable_pricing', 1 );
		update_post_meta( $pricing_download_id, 'edd_variable_prices', array( array( 'name' => 'Standard', 'amount' => '45' ), array( 'name' => 'Extended', 'amount' => '90' ) ) );
		delete_post_meta( $pricing_download_id, '_edd_default_price_id' );
		tutor_utils()->get_course_price( $pricing_course_id );
		gm_check( metadata_exists( 'post', $pricing_download_id, '_edd_default_price_id' ), 'Native Tutor→EDD variable getter repairs default metadata; future read-only course adapter needs the scoped repair guard' );
	}
	require __DIR__ . '/tutor-linked-pricing-fixtures.php';
} finally {
	if ( null === $pricing_options_before ) { delete_option( 'tutor_option' ); } else { update_option( 'tutor_option', $pricing_options_before, false ); }
	wp_set_current_user( $pricing_viewer_before );
	$GLOBALS['post'] = $pricing_post_before;
}
printf( "Native Tutor monetary API characterization: base%s%s. Public native/Woo/EDD cards have separate tests; personalized tax, checkout and enrollment remain uncertified.\n", class_exists( 'WC_Product_Simple' ) ? ' / Woo' : '', defined( 'EDD_VERSION' ) ? ' / EDD' : '' );
