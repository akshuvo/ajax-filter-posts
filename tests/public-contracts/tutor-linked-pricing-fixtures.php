<?php
/** Linked-commerce prerequisites only. No linked monetary capability is advertised. */
if ( 'cli' !== PHP_SAPI || ! defined( 'ABSPATH' ) ) { exit; }
if ( ! class_exists( 'WC_Product_Simple' ) ) { return; }
$linked_options_before = get_option( 'tutor_option', null );
$linked_viewer_before = get_current_user_id();
try {
	update_option( 'tutor_option', array( 'monetize_by' => 'wc' ), false );
	$linked_ids = array();
	foreach ( range( 1, 8 ) as $linked_index ) {
		$linked_product = new WC_Product_Simple();
		$linked_product->set_name( 'Linked pricing batch ' . $linked_index );
		$linked_product->set_status( 'publish' );
		$linked_product->set_catalog_visibility( 'hidden' );
		$linked_product->set_regular_price( (string) ( 100 + $linked_index ) );
		$linked_product->set_sale_price( (string) ( 80 + $linked_index ) );
		$linked_ids[] = $linked_product->save();
	}
	// Native objects must hydrate from a page batch, rather than an individual getter per course.
	foreach ( $linked_ids as $linked_id ) { clean_post_cache( $linked_id ); }
	$linked_sql_before = $wpdb->num_queries;
	_prime_post_caches( $linked_ids, true, true );
	$linked_hydration_sql = $wpdb->num_queries - $linked_sql_before;
	$linked_sql_before = $wpdb->num_queries;
	$linked_values = array();
	foreach ( $linked_ids as $linked_id ) {
		$linked_object = wc_get_product( $linked_id );
		$linked_values[] = array( $linked_object->get_price( 'edit' ), $linked_object->get_regular_price( 'edit' ), $linked_object->get_sale_price( 'edit' ), $linked_object->is_purchasable() );
	}
	gm_check( $linked_hydration_sql <= 4 && $wpdb->num_queries === $linked_sql_before && 8 === count( $linked_values ), 'Eight native linked simple products hydrate in a bounded batch with zero subsequent getter SQL' );
	gm_check( array( '81', '101', '81', true ) === $linked_values[0], 'Native linked simple product exposes distinct stored active/regular/sale prices and purchasability' );
	$linked_private_reads = 0;
	$linked_price_filter = static function () use ( &$linked_private_reads ) { ++$linked_private_reads; return 'PRIVATE_CUSTOMER_PRICE'; };
	add_filter( 'woocommerce_product_get_price', $linked_price_filter );
	try {
		$linked_object = wc_get_product( $linked_ids[0] );
		gm_check( 'PRIVATE_CUSTOMER_PRICE' === $linked_object->get_price() && '81' === $linked_object->get_price( 'edit' ) && 1 === $linked_private_reads, 'View price hooks can contain customer data; stored getters bypass them and require an explicit custom-policy guard' );
	} finally { remove_filter( 'woocommerce_product_get_price', $linked_price_filter ); }
	$wpdb->update( $wpdb->posts, array( 'post_password' => 'PRIVATE_LINKED_PASSWORD' ), array( 'ID' => $linked_ids[0] ) ); clean_post_cache( $linked_ids[0] );
	update_post_meta( $pricing_course_id, \TUTOR\Course::COURSE_PRODUCT_ID_META, $linked_ids[0] );
	foreach ( array( 0, $admin ) as $linked_viewer ) {
		wp_set_current_user( $linked_viewer );
		gm_check( '81' === tutor_utils()->get_course_price( $pricing_course_id ) && ! \GridMaster\Engine\Runtime_Policy::is_public_post( $linked_ids[0] ), 'Password-protected linked price is still returned by the native getter and needs a separate public boundary, viewer ' . $linked_viewer );
	}
	$linked_purchase_filter = static function () { return false; };
	add_filter( 'woocommerce_is_purchasable', $linked_purchase_filter );
	try { gm_check( ! wc_get_product( $linked_ids[1] )->is_purchasable() && '82' === wc_get_product( $linked_ids[1] )->get_price( 'edit' ), 'A stored positive amount alone does not prove native linked-product purchasability' ); }
	finally { remove_filter( 'woocommerce_is_purchasable', $linked_purchase_filter ); }
	printf( "Native linked Woo prerequisite: eight simple products, %d batch SQL, zero subsequent getter SQL; independent native API oracle.\n", $linked_hydration_sql );
} finally {
	if ( null === $linked_options_before ) { delete_option( 'tutor_option' ); } else { update_option( 'tutor_option', $linked_options_before, false ); }
	wp_set_current_user( $linked_viewer_before );
}
