<?php
namespace GridMaster\Commerce;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Shared catalogue constraints; dormant when WooCommerce is unavailable. */
class Woo_Catalog {
	public static function apply_visibility( $args, $config = array() ) {
		if ( ! in_array( 'product', (array) ( $args['post_type'] ?? array() ), true ) || ! function_exists( 'wc_get_product_visibility_term_ids' ) || ! taxonomy_exists( 'product_visibility' ) ) {
			return $args;
		}
		$terms = wc_get_product_visibility_term_ids();
		$mode = 'search' === ( $config['product_visibility'] ?? 'catalog' ) ? 'exclude-from-search' : 'exclude-from-catalog';
		$excluded = ! empty( $terms[ $mode ] ) ? array( $terms[ $mode ] ) : array();
		if ( 'yes' === get_option( 'woocommerce_hide_out_of_stock_items' ) && ! empty( $terms['outofstock'] ) ) { $excluded[] = $terms['outofstock']; }
		if ( $excluded ) {
			$clause = array( 'taxonomy' => 'product_visibility', 'field' => 'term_taxonomy_id', 'terms' => array_values( array_unique( $excluded ) ), 'operator' => 'NOT IN' );
			$args['tax_query'] = empty( $args['tax_query'] ) ? array( $clause ) : array( 'relation' => 'AND', $args['tax_query'], $clause );
		}
		return $args;
	}
}
