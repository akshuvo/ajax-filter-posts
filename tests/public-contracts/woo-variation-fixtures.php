<?php
/** Native variable, sale and price oracle. Included only by the disposable Woo runner. */
if ( 'cli' !== PHP_SAPI || ! defined( 'DB_NAME' ) || 0 !== strpos( DB_NAME, 'gm_contract_' ) ) { exit( 1 ); }

$attribute_ids = array();
$attribute_terms = array();
foreach ( array( 'gm_color' => array( 'red', 'blue', 'green' ), 'gm_size' => array( 'small', 'large' ) ) as $name => $slugs ) {
	$attribute_id = wc_create_attribute( array( 'name' => $name, 'slug' => $name, 'type' => 'select' ) );
	$taxonomy = wc_attribute_taxonomy_name( $name );
	register_taxonomy( $taxonomy, array( 'product' ), array( 'public' => true, 'hierarchical' => false ) );
	$attribute_ids[ $taxonomy ] = $attribute_id;
	foreach ( $slugs as $slug ) { $attribute_terms[ $taxonomy ][ $slug ] = wp_insert_term( $slug, $taxonomy )['term_id']; }
}
$parent = new WC_Product_Variable();
$parent->set_name( 'Variable price and attribute oracle' );
$parent->set_status( 'publish' );
$attributes = array();
foreach ( $attribute_ids as $taxonomy => $attribute_id ) {
	$attribute = new WC_Product_Attribute();
	$attribute->set_id( $attribute_id ); $attribute->set_name( $taxonomy );
	$attribute->set_options( array_values( $attribute_terms[ $taxonomy ] ) );
	$attribute->set_visible( true ); $attribute->set_variation( true );
	$attributes[] = $attribute;
}
$parent->set_attributes( $attributes ); $parent->save();
$children = array();
foreach ( array(
	array( 'red', 'small', '5', 'publish', 'instock' ),
	array( 'blue', 'large', '25', 'publish', 'instock' ),
	array( 'red', 'large', '9', 'private', 'instock' ),
	array( 'green', 'small', '15', 'publish', 'outofstock' ),
) as $values ) {
	$child = new WC_Product_Variation(); $child->set_parent_id( $parent->get_id() );
	$child->set_attributes( array( 'pa_gm_color' => $values[0], 'pa_gm_size' => $values[1] ) );
	$child->set_regular_price( $values[2] ); $child->set_status( $values[3] ); $child->set_stock_status( $values[4] ); $child->save();
	$children[] = $child;
}
WC_Product_Variable::sync( $parent->get_id() );
$parent = wc_get_product( $parent->get_id() );
$available = $parent->get_available_variations( 'objects' );
$matching = array_filter( $available, static function ( $child ) { return $child->is_in_stock() && 'red' === $child->get_attribute( 'pa_gm_color' ) && 'large' === $child->get_attribute( 'pa_gm_size' ); } );
gm_check( count( $available ) >= 2 && ! $matching, 'Native oracle: red and large exist on the parent but no available child has both' );
gm_check( 5.0 === (float) $parent->get_variation_price( 'min' ) && 25.0 === (float) $parent->get_variation_price( 'max' ), 'Native oracle pins variable range including different child prices' );

if ( class_exists( '\GridMasterPro\Query\Pro_Query' ) ) {
	$run = static function ( $config = array(), $runtime = array() ) use ( $parent ) {
		return \GridMaster\Engine\Query_Builder::execute( array_merge( array( 'post_type' => 'product', 'post__in' => array( $parent->get_id() ), 'posts_per_page' => 20 ), $config ), $runtime );
	};
	gm_check( 1 === $run( array(), array( 'min_price' => 20, 'max_price' => 30 ) )->post_count, 'Legacy parent-price filtering finds an actual high-priced child, not just the minimum' );
	$parent_match = $run( array(), array( 'facets' => array( 'pa_gm_color' => array( $attribute_terms['pa_gm_color']['red'] ), 'pa_gm_size' => array( $attribute_terms['pa_gm_size']['large'] ) ) ) );
	gm_check( 1 === $parent_match->post_count, 'Characterization: legacy attributes match parent associations and do not promise same-child availability' );
	gm_check( 0 === $run( array(), array( 'min_price' => 0, 'max_price' => 0 ) )->post_count, 'An explicit zero-to-zero range excludes a nonzero variable product' );
	$future = new WC_Product_Simple(); $future->set_name( 'Future sale oracle' ); $future->set_status( 'publish' );
	$future->set_regular_price( '30' ); $future->set_sale_price( '20' ); $future->set_date_on_sale_from( time() + DAY_IN_SECONDS ); $future->save();
	gm_check( ! $future->is_on_sale() && ! in_array( $future->get_id(), wc_get_product_ids_on_sale(), true ), 'Native oracle: a future scheduled sale is not currently on sale' );
	$future_query = \GridMaster\Engine\Query_Builder::execute( array( 'post_type' => 'product', 'post__in' => array( $future->get_id() ), 'product_source' => 'on_sale' ) );
	gm_check( 0 === $future_query->post_count, 'Empty current sale results do not fall back to future sale metadata' );
	$mid = new WC_Product_Simple(); $mid->set_name( 'Mid-price sort oracle' ); $mid->set_status( 'publish' ); $mid->set_regular_price( '20' ); $mid->save();
	$sort_ids = array( $parent->get_id(), $mid->get_id() );
	$sorted = \GridMaster\Engine\Query_Builder::execute( array( 'post_type' => 'product', 'post__in' => $sort_ids, 'orderby' => 'price-desc' ) );
	gm_check( $sort_ids === wp_list_pluck( $sorted->posts, 'ID' ), 'Descending Woo sorting uses the variable maximum and a deterministic ID tie-break' );
	gm_check( 25.0 === \GridMasterPro\Facets\Woo_Price_Range_Facet::detect_max_price( array( 'query' => array( 'post_type' => 'product', 'post__in' => array( $parent->get_id() ) ) ) ), 'Scoped price bounds include the native variable maximum' );
	$red = array( 'facets' => array( 'pa_gm_color' => array( $attribute_terms['pa_gm_color']['red'] ) ) );
	$blue = array( 'facets' => array( 'pa_gm_color' => array( $attribute_terms['pa_gm_color']['blue'] ) ) );
	$impossible = $red; $impossible['facets']['pa_gm_size'] = array( $attribute_terms['pa_gm_size']['large'] );
	$strict = array( 'product_matching' => 'variation' );
	gm_check( 0 === $run( $strict, $impossible )->post_count, 'Same-variation mode excludes cross-child attribute combinations and disabled children' );
	gm_check( 0 === $run( $strict, array_merge( $red, array( 'min_price' => 20, 'max_price' => 30 ) ) )->post_count, 'Attribute and price constraints must match the same child' );
	$blue_query = $run( $strict, array_merge( $blue, array( 'min_price' => 20, 'max_price' => 30 ) ) );
	gm_check( 1 === $blue_query->post_count, 'A real available child matches combined attribute and price constraints' );
	$child_context = \GridMasterPro\Query\Woo_Variations::card_contexts( array(), $blue_query );
	gm_check( $children[1]->get_id() === ( $child_context[ $parent->get_id() ]['variation_id'] ?? 0 ) && false !== strpos( $child_context[ $parent->get_id() ]['action_url'] ?? '', 'attribute_pa_gm_color=blue' ), 'Result-bounded child context carries the matching variation and select-options link' );
	$blue_html = \GridMaster\Engine\Grid_Renderer::render_grid_items_markup( $blue_query, '<!-- wp:gridmaster-pro/product-price /--><!-- wp:gridmaster-pro/add-to-cart /-->', array(), 0 );
	gm_check( false !== strpos( $blue_html, wp_kses_post( $children[1]->get_price_html() ) ) && false !== strpos( $blue_html, 'attribute_pa_gm_color=blue' ) && false === strpos( $blue_html, 'ajax_add_to_cart' ), 'Full card uses the matching price and native select-options action, without direct variable cart writes' );
	$count_config = array( 'query' => array_merge( $strict, array( 'post_type' => 'product', 'post__in' => array( $parent->get_id() ) ) ), 'facets' => array( array( 'type' => 'woo-attribute-swatches', 'taxonomy' => 'pa_gm_color' ), array( 'type' => 'woo-attribute-swatches', 'taxonomy' => 'pa_gm_size' ) ) );
	$counts = \GridMasterPro\Facets\Facet_Recounter::compute_counts( $count_config, array( 'facets' => array( 'pa_gm_size' => array( $attribute_terms['pa_gm_size']['large'] ) ) ) );
	gm_check( 0 === ( $counts['counts']['pa_gm_color'][ $attribute_terms['pa_gm_color']['red'] ] ?? -1 ) && 1 === ( $counts['counts']['pa_gm_color'][ $attribute_terms['pa_gm_color']['blue'] ] ?? -1 ), 'Candidate counts require one child matching both the candidate and sibling attribute' );
	gm_check( 5.0 === \GridMasterPro\Facets\Woo_Price_Range_Facet::detect_max_price( $count_config, $red ), 'Available-variation price bounds use matching children rather than the parent-wide maximum' );
	$green = array( 'facets' => array( 'pa_gm_color' => array( $attribute_terms['pa_gm_color']['green'] ) ) );
	gm_check( 0 === $run( $strict, $green )->post_count, 'An out-of-stock-only child does not make its parent available in strict mode' );
	$children[3]->set_manage_stock( true ); $children[3]->set_stock_quantity( 0 ); $children[3]->set_backorders( 'yes' ); $children[3]->set_stock_status( 'onbackorder' ); $children[3]->save(); WC_Product_Variable::sync( $parent->get_id() );
	gm_check( $children[3]->is_in_stock() && 1 === $run( $strict, $green )->post_count, 'Backorder availability follows native is_in_stock semantics' );
	$any = new WC_Product_Variation(); $any->set_parent_id( $parent->get_id() ); $any->set_status( 'publish' ); $any->set_attributes( array( 'pa_gm_color' => '', 'pa_gm_size' => 'large' ) ); $any->set_regular_price( '18' ); $any->save(); $children[] = $any; WC_Product_Variable::sync( $parent->get_id() );
	gm_check( $any->get_id() === WC_Data_Store::load( 'product' )->find_matching_product_variation( $parent, array( 'attribute_pa_gm_color' => 'red', 'attribute_pa_gm_size' => 'large' ) ) && 1 === $run( $strict, $impossible )->post_count, 'Native Any attributes satisfy a real selection without reviving a disabled child' );
	$any_query = $run( $strict, $impossible ); $any_context = \GridMasterPro\Query\Woo_Variations::card_contexts( array(), $any_query );
	gm_check( false !== strpos( $any_context[ $parent->get_id() ]['action_url'] ?? '', 'attribute_pa_gm_color=red' ), 'Any matching action preselects the requested concrete attribute' );
	gm_check( 0 === $run( array_merge( $strict, array( 'tax_query' => array( array( 'taxonomy' => 'pa_gm_color', 'terms' => array( $attribute_terms['pa_gm_color']['red'] ) ) ) ) ), $blue )->post_count, 'Conflicting static and visitor attributes cannot be merged into a broader union' );
	$invalid = $count_config; $invalid['query']['context_mode'] = 'related_posts';
	gm_check( is_wp_error( \GridMaster\Engine\Runtime_Policy::validate( $invalid, array() ) ), 'Unsupported strict query contexts fail explicitly instead of falling back to parent matching' );
	$after_any = \GridMasterPro\Facets\Facet_Recounter::compute_counts( $count_config, array( 'facets' => array( 'pa_gm_size' => array( $attribute_terms['pa_gm_size']['large'] ) ) ) );
	gm_check( 1 === ( $after_any['counts']['pa_gm_color'][ $attribute_terms['pa_gm_color']['red'] ] ?? -1 ), 'Native variation creation invalidates a previously cached zero candidate count' );
	$any->set_stock_status( 'outofstock' ); $any->save(); WC_Product_Variable::sync( $parent->get_id() );
	$after_stock = \GridMasterPro\Facets\Facet_Recounter::compute_counts( $count_config, array( 'facets' => array( 'pa_gm_size' => array( $attribute_terms['pa_gm_size']['large'] ) ) ) );
	gm_check( 0 === ( $after_stock['counts']['pa_gm_color'][ $attribute_terms['pa_gm_color']['red'] ] ?? -1 ), 'Native child stock changes invalidate cached availability counts immediately' );
	$future->set_date_on_sale_from( time() - HOUR_IN_SECONDS ); $future->set_date_on_sale_to( time() + DAY_IN_SECONDS ); $future->save();
	$active_sale = \GridMaster\Engine\Query_Builder::execute( array( 'post_type' => 'product', 'post__in' => array( $future->get_id() ), 'product_source' => 'on_sale' ) );
	gm_check( $future->is_on_sale() && 1 === $active_sale->post_count, 'Native scheduled-sale transition updates the indexed sale scope' );
	$future->set_sale_price( '0' ); $future->save();
	$zero_sale = \GridMaster\Engine\Query_Builder::execute( array( 'post_type' => 'product', 'post__in' => array( $future->get_id() ), 'product_source' => 'on_sale' ), array( 'min_price' => 0, 'max_price' => 0 ) );
	gm_check( $future->is_on_sale() && 1 === $zero_sale->post_count, 'A zero-price active sale remains queryable as a real sale' );
	$zero_max = \GridMasterPro\Facets\Woo_Price_Range_Facet::detect_max_price( array( 'query' => array( 'post_type' => 'product', 'post__in' => array( $future->get_id() ) ) ) );
	$zero_facet = \GridMasterPro\Facets\Woo_Price_Range_Facet::render( array( 'grid_config' => array( 'query' => array( 'post_type' => 'product', 'post__in' => array( $future->get_id() ) ) ) ), 0 );
	gm_check( 0.0 === $zero_max && false !== strpos( $zero_facet, 'data-max="0"' ) && 4 === substr_count( $zero_facet, 'disabled="disabled"' ), 'A zero-only catalogue has real zero bounds and disabled controls, not invented prices' );
	$children[1]->set_sale_price( '20' ); $children[1]->save(); WC_Product_Variable::sync( $parent->get_id() );
	$children[1]->set_date_on_sale_to( time() + HOUR_IN_SECONDS ); $children[1]->save(); WC_Product_Variable::sync( $parent->get_id() );
	$parent_sale = $run( array( 'product_source' => 'on_sale' ) );
	$countdown_card = '<!-- wp:gridmaster-pro/sale-countdown /-->';
	$countdown_html = \GridMaster\Engine\Grid_Renderer::render_grid_items_markup( $parent_sale, $countdown_card, array(), 0 );
	gm_check( false !== strpos( $countdown_html, 'data-sale-end="' . $children[1]->get_date_on_sale_to()->getTimestamp() . '"' ), 'Legacy variable countdown uses a page-batched real child sale end' );
	gm_check( wc_get_product( $parent->get_id() )->is_on_sale() && 1 === $parent_sale->post_count, 'A native child sale includes its variable parent without collecting the catalogue IDs' );
	$strict_sale_red = $run( array_merge( $strict, array( 'product_source' => 'on_sale' ) ), $red );
	gm_check( 0 === $strict_sale_red->post_count && 1 === $run( array_merge( $strict, array( 'product_source' => 'on_sale' ) ), $blue )->post_count, 'Same-variation mode binds sale status and selected attributes to one child' );
	$backorder = new WC_Product_Simple(); $backorder->set_name( 'Backorder parent oracle' ); $backorder->set_status( 'publish' ); $backorder->set_regular_price( '4.1234' ); $backorder->set_manage_stock( true ); $backorder->set_stock_quantity( 0 ); $backorder->set_backorders( 'yes' ); $backorder->set_stock_status( 'onbackorder' ); $backorder->save();
	$stock_query = \GridMaster\Engine\Query_Builder::execute( array( 'post_type' => 'product', 'post__in' => array( $backorder->get_id() ), 'hide_out_of_stock' => true ), array( 'min_price' => '4.1233', 'max_price' => '4.1234' ) );
	gm_check( $backorder->is_in_stock() && 1 === $stock_query->post_count, 'Stock hiding retains native backorder availability and four-place stored prices' );
	$currency_filter = static function () { return 'EUR'; }; add_filter( 'woocommerce_currency', $currency_filter );
	$currency_html = $blocks->render_free_product_price( array(), '', $make_block( $backorder->get_id() ) );
	gm_check( false !== strpos( $currency_html, '&euro;' ) || false !== strpos( $currency_html, '€' ), 'Product card currency formatting comes from native Woo APIs' );
	remove_filter( 'woocommerce_currency', $currency_filter );
	$image_id = wp_insert_attachment( array( 'post_mime_type' => 'image/png', 'post_title' => 'Matching child image', 'post_status' => 'inherit' ), '/tmp/gm-oracle.png', $children[1]->get_id() );
	update_post_meta( $image_id, '_wp_attached_file', 'gm-oracle.png' );
	$children[1]->set_image_id( $image_id ); $children[1]->save();
	$image_query = $run( $strict, $blue ); $image_context = \GridMasterPro\Query\Woo_Variations::card_contexts( array(), $image_query );
	gm_check( $image_id === ( $image_context[ $parent->get_id() ]['image_id'] ?? 0 ), 'Matching child image is projected from the bounded native result context' );
	$image_html = \GridMaster\Engine\Grid_Renderer::render_grid_items_markup( $image_query, '<!-- wp:gridmaster/featured-image /-->', array(), 0 );
	gm_check( false !== strpos( $image_html, 'gm-oracle.png' ) && false !== strpos( $image_html, 'attribute_pa_gm_color=blue' ), 'Existing image block displays and links the same matching variation' );
	$private_image_parent = wp_insert_post( array( 'post_title' => 'Private image parent oracle', 'post_status' => 'private' ) );
	wp_update_post( array( 'ID' => $image_id, 'post_parent' => $private_image_parent ) );
	$private_image_context = \GridMasterPro\Query\Woo_Variations::card_contexts( array(), $image_query );
	gm_check( 0 === ( $private_image_context[ $parent->get_id() ]['image_id'] ?? -1 ), 'A selected image under a different private parent is not projected through commerce context' );
	wp_delete_attachment( $image_id, true ); wp_delete_post( $private_image_parent, true );
	$batch_parents = array(); $batch_children = array();
	for ( $batch_index = 0; $batch_index < 8; ++$batch_index ) {
		$batch_parent = new WC_Product_Variable(); $batch_parent->set_name( 'Bounded child batch ' . $batch_index ); $batch_parent->set_status( 'publish' ); $batch_parent->set_attributes( $attributes ); $batch_parent->save(); $batch_parents[] = $batch_parent;
		foreach ( array( array( 'red', 'small', '5' ), array( 'blue', 'large', '25' ) ) as $values ) {
			$batch_child = new WC_Product_Variation(); $batch_child->set_parent_id( $batch_parent->get_id() ); $batch_child->set_status( 'publish' ); $batch_child->set_attributes( array( 'pa_gm_color' => $values[0], 'pa_gm_size' => $values[1] ) ); $batch_child->set_regular_price( $values[2] ); $batch_child->save(); $batch_children[] = $batch_child;
		}
		WC_Product_Variable::sync( $batch_parent->get_id() );
	}
	$batch_query = \GridMaster\Engine\Query_Builder::execute( array( 'post_type' => 'product', 'product_matching' => 'variation', 'posts_per_page' => 20, 'post__in' => array_map( static function ( $product ) { return $product->get_id(); }, $batch_parents ) ), $blue );
	foreach ( $batch_children as $batch_child ) { clean_post_cache( $batch_child->get_id() ); wp_cache_delete( $batch_child->get_id(), 'post_meta' ); }
	$before_queries = $GLOBALS['wpdb']->num_queries;
	$batch_contexts = \GridMasterPro\Query\Woo_Variations::card_contexts( array(), $batch_query );
	$batch_queries = $GLOBALS['wpdb']->num_queries - $before_queries;
	gm_check( 8 === count( $batch_contexts ) && 8 === count( array_filter( $batch_contexts, static function ( $context ) { return 'valid' === $context['state']; } ) ) && $batch_queries <= 8, 'Eight uncached matching children hydrate in a bounded SQL batch without one query per card' );
	printf( "Native Woo variation batch: %d parents, %d hydration SQL queries.\n", count( $batch_contexts ), $batch_queries );
	foreach ( $batch_children as $batch_child ) { $batch_child->delete( true ); }
	foreach ( $batch_parents as $batch_parent ) { $batch_parent->delete( true ); }
	$restrict_child = static function () { return false; }; add_filter( 'woocommerce_variation_is_visible', $restrict_child );
	gm_check( is_wp_error( \GridMaster\Engine\Runtime_Policy::validate( $count_config, array() ) ), 'Unmapped native visibility callbacks disable SQL variation matching instead of exposing restricted child results' );
	remove_filter( 'woocommerce_variation_is_visible', $restrict_child );
	$tax_options = array( 'woocommerce_calc_taxes' => 'yes', 'woocommerce_prices_include_tax' => 'no', 'woocommerce_tax_display_shop' => 'incl', 'woocommerce_tax_based_on' => 'base', 'woocommerce_default_country' => 'US:CA' );
	$old_tax_options = array();
	foreach ( $tax_options as $key => $value ) { $old_tax_options[ $key ] = get_option( $key, null ); update_option( $key, $value, false ); }
	$rate_id = WC_Tax::_insert_tax_rate( array( 'tax_rate_country' => 'US', 'tax_rate_state' => 'CA', 'tax_rate' => '10', 'tax_rate_name' => 'Disposable tax oracle', 'tax_rate_priority' => 1, 'tax_rate_compound' => 0, 'tax_rate_shipping' => 1, 'tax_rate_order' => 0, 'tax_rate_class' => '' ) );
	$tax_html = $blocks->render_free_product_price( array(), '', $make_block( $mid->get_id() ) );
	gm_check( 22.0 === (float) wc_get_price_to_display( $mid ) && false !== strpos( $tax_html, wp_kses_post( wc_price( 22 ) ) ), 'Native card prices honor Woo inclusive display tax rather than formatting raw metadata' );
	$tax_range = \GridMaster\Engine\Query_Builder::execute( array( 'post_type' => 'product', 'post__in' => array( $mid->get_id() ) ), array( 'min_price' => 20, 'max_price' => 20 ) );
	gm_check( 1 === $tax_range->post_count && false !== strpos( $zero_facet, 'Prices before tax and currency conversion' ), 'Legacy price filtering retains the explicit stored-price basis while card display follows Woo tax settings' );
	WC_Tax::_delete_tax_rate( $rate_id );
	foreach ( $old_tax_options as $key => $value ) { if ( null === $value ) { delete_option( $key ); } else { update_option( $key, $value, false ); } }
	update_option( 'woocommerce_product_lookup_table_is_generating', true, false );
	gm_check( is_wp_error( \GridMaster\Engine\Runtime_Policy::validate( $count_config, array() ) ), 'Regenerating native product indexes disable strict matching rather than using incomplete lookup rows' );
	delete_option( 'woocommerce_product_lookup_table_is_generating' );
	$backorder->delete( true );
	$future->delete( true ); $mid->delete( true );
}
foreach ( $children as $child ) { $child->delete( true ); }
$parent->delete( true );
foreach ( $attribute_ids as $taxonomy => $attribute_id ) { wc_delete_attribute( $attribute_id ); unregister_taxonomy( $taxonomy ); }
