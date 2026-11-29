<?php
/** Native WooCommerce CRUD fixtures in the runner-owned random database only. */
if ( 'cli' !== PHP_SAPI || ! defined( 'DB_NAME' ) || 0 !== strpos( DB_NAME, 'gm_contract_' ) ) { exit( 1 ); }

$products = array();
foreach ( array( 'visible', 'catalog', 'search', 'hidden', 'outofstock', 'private', 'password' ) as $index => $kind ) {
	$product = new WC_Product_Simple();
	$product->set_name( 'GridMaster Woo oracle ' . $kind );
	$product->set_status( 'private' === $kind ? 'private' : 'publish' );
	$product->set_regular_price( (string) ( $index * 5 ) );
	$product->set_catalog_visibility( in_array( $kind, array( 'visible', 'catalog', 'search', 'hidden' ), true ) ? $kind : 'visible' );
	$product->set_stock_status( 'outofstock' === $kind ? 'outofstock' : 'instock' );
	$product->save();
	if ( 'password' === $kind ) { wp_update_post( array( 'ID' => $product->get_id(), 'post_password' => 'fixture' ) ); }
	$products[ $kind ] = $product;
}
$ids = array_map( static function ( $product ) { return $product->get_id(); }, $products );
$oracle = array_merge(
	wc_get_products( array( 'include' => array_values( $ids ), 'status' => 'publish', 'visibility' => 'visible', 'return' => 'ids', 'limit' => 20 ) ),
	wc_get_products( array( 'include' => array_values( $ids ), 'status' => 'publish', 'visibility' => 'catalog', 'return' => 'ids', 'limit' => 20 ) )
);
$oracle = array_values( array_unique( array_filter( $oracle, array( '\GridMaster\Engine\Runtime_Policy', 'is_public_post' ) ) ) ); sort( $oracle );
$actual = wp_list_pluck( \GridMaster\Engine\Query_Builder::execute( array( 'post_type' => 'product', 'post__in' => array_values( $ids ), 'posts_per_page' => 20 ) )->posts, 'ID' ); sort( $actual );
gm_check( $oracle === $actual, 'Native Woo visible/catalog oracle matches GridMaster without search-only/hidden/private/password products' );
$search_oracle = array_merge(
	wc_get_products( array( 'include' => array_values( $ids ), 'status' => 'publish', 'visibility' => 'visible', 'return' => 'ids', 'limit' => 20 ) ),
	wc_get_products( array( 'include' => array_values( $ids ), 'status' => 'publish', 'visibility' => 'search', 'return' => 'ids', 'limit' => 20 ) )
);
$search_oracle = array_values( array_unique( array_filter( $search_oracle, array( '\GridMaster\Engine\Runtime_Policy', 'is_public_post' ) ) ) ); sort( $search_oracle );
$search_actual = wp_list_pluck( \GridMaster\Engine\Query_Builder::execute( array( 'post_type' => 'product', 'post__in' => array_values( $ids ), 'posts_per_page' => 20, 'product_visibility' => 'search' ) )->posts, 'ID' ); sort( $search_actual );
gm_check( $search_oracle === $search_actual, 'Explicit search visibility uses the native visible/search universe independently of catalogue mode' );
update_option( 'woocommerce_hide_out_of_stock_items', 'yes', false );
$stock_actual = wp_list_pluck( \GridMaster\Engine\Query_Builder::execute( array( 'post_type' => 'product', 'post__in' => array_values( $ids ), 'posts_per_page' => 20 ) )->posts, 'ID' ); sort( $stock_actual );
$stock_oracle = array_values( array_diff( $oracle, array( $ids['outofstock'] ) ) ); sort( $stock_oracle );
gm_check( $stock_oracle === $stock_actual, 'Free and paired catalogue queries honor the Woo hide-out-of-stock option' );
update_option( 'woocommerce_hide_out_of_stock_items', 'no', false );
if ( ! class_exists( '\\GridMasterPro\\Query\\Pro_Query' ) ) {
	gm_check( is_wp_error( \GridMaster\Engine\Runtime_Policy::validate( array( 'query' => array( 'post_type' => 'product', 'product_matching' => 'variation' ) ), array() ) ), 'Free-only retains strict configuration and fails closed without its required Pro provider' );
}
$blocks = new \GridMaster\Blocks();
$make_block = static function ( $post_id ) { return new WP_Block( array( 'blockName' => 'gridmaster-pro/add-to-cart', 'attrs' => array(), 'innerBlocks' => array(), 'innerHTML' => '', 'innerContent' => array() ), array( 'postId' => $post_id, 'postType' => 'product' ) ); };
foreach ( array( 'visible', 'outofstock' ) as $kind ) {
	$html = $blocks->render_free_add_to_cart( array(), '', $make_block( $ids[ $kind ] ) );
	gm_check( ( 'visible' === $kind ) === ( false !== strpos( $html, ' ajax_add_to_cart' ) ), 'Free cart Ajax capability matches native simple product availability: ' . $kind );
}
$variable = new WC_Product_Variable(); $variable->set_name( 'Variable action fixture' ); $variable->set_status( 'publish' ); $variable->save();
$html = $blocks->render_free_add_to_cart( array(), '', $make_block( $variable->get_id() ) );
gm_check( false === strpos( $html, ' ajax_add_to_cart' ) && false !== strpos( $html, esc_url( $variable->add_to_cart_url() ) ), 'Variable products retain their native select-options URL without a simple-product Ajax marker' );
gm_check( '' === $blocks->render_free_product_price( array(), '', $make_block( $ids['private'] ) ), 'Free product price cannot expose a private product through direct block context' );
gm_check( false !== strpos( $blocks->render_free_product_price( array(), '', $make_block( $ids['visible'] ) ), 'price' ), 'Native zero-priced products render real Woo price HTML' );
if ( class_exists( '\GridMasterPro\Blocks\Pro_Blocks' ) ) {
	$pro_blocks = new \GridMasterPro\Blocks\Pro_Blocks();
	$previous_user = get_current_user_id(); wp_set_current_user( 0 );
	if ( ! defined( 'REST_REQUEST' ) ) { define( 'REST_REQUEST', true ); }
	$guest_price = $pro_blocks->render_product_price( array( 'hideForGuests' => true ), '', $make_block( $ids['visible'] ) );
	gm_check( false !== strpos( $guest_price, 'Login to see price' ) && false === strpos( $guest_price, 'woocommerce-Price-amount' ), 'Guest price hiding is not bypassed by public REST context' );
	wp_set_current_user( $previous_user );
	$regular_price = $pro_blocks->render_product_price( array( 'showDiscountBadge' => true ), '', $make_block( $ids['visible'] ) );
	gm_check( false === strpos( $regular_price, '-29%' ), 'Nonsale product cards never fabricate a preview discount' );
	$empty_rating = $pro_blocks->render_product_rating( array( 'emptyBehavior' => 'show_empty' ), '', $make_block( $ids['visible'] ) );
	gm_check( false !== strpos( $empty_rating, 'gm-star-empty' ) && false === strpos( $empty_rating, '4.80' ), 'Public REST cards show native empty ratings instead of invented review counts' );
	$stock_html = $pro_blocks->render_stock_status( array( 'showProgressBar' => true ), '', $make_block( $ids['visible'] ) );
	gm_check( false === strpos( $stock_html, 'gm-stock-progress' ), 'Unmanaged stock does not fabricate sold and remaining quantities' );
	gm_check( '' === $pro_blocks->render_sale_countdown( array( 'hideIfNoSale' => false ), '', $make_block( $ids['visible'] ) ), 'A product without a real scheduled sale end never receives a synthetic countdown' );
	gm_check( '' === $pro_blocks->render_product_meta( array(), '', $make_block( $ids['visible'] ) ), 'Missing product brand and SKU do not fabricate public metadata' );
	gm_check( '' === $pro_blocks->render_product_rating( array(), '', $make_block( $ids['private'] ) ) && '' === $pro_blocks->render_stock_status( array(), '', $make_block( $ids['private'] ) ), 'Specialized public product fields refuse direct private-product contexts' );

}
// Full rendering must use the registered Free price/cart fallbacks, not omit their Pro-prefixed names.
$card = '<!-- wp:gridmaster-pro/product-price /--><!-- wp:gridmaster-pro/add-to-cart /-->';
$card_query = \GridMaster\Engine\Query_Builder::execute( array( 'post_type' => 'product', 'post__in' => array( $ids['visible'] ), 'posts_per_page' => 9 ) );
$card_html = \GridMaster\Engine\Grid_Renderer::render_grid_items_markup( $card_query, $card, array(), 0 );
gm_check( false !== strpos( $card_html, 'gm-product-price' ) && false !== strpos( $card_html, 'gm-add-to-cart' ), 'Full card rendering preserves basic Woo price/cart in both editions' );
require __DIR__ . '/woo-variation-fixtures.php';
foreach ( array( 'grouped', 'external' ) as $type ) {
	$action_product = 'grouped' === $type ? new WC_Product_Grouped() : new WC_Product_External();
	$action_product->set_name( 'Native action oracle ' . $type ); $action_product->set_status( 'publish' );
	if ( 'grouped' === $type ) { $action_product->set_children( array( $ids['visible'] ) ); }
	else { $action_product->set_product_url( 'https://example.org/gm-oracle-product' ); $action_product->set_button_text( 'Native external destination' ); $action_product->set_regular_price( '12' ); }
	$action_product->save();
	$action_html = $blocks->render_free_add_to_cart( array(), '', $make_block( $action_product->get_id() ) );
	gm_check( false === strpos( $action_html, 'ajax_add_to_cart' ) && false !== strpos( $action_html, esc_url( $action_product->add_to_cart_url() ) ), 'Free native ' . $type . ' action retains its supported destination without Ajax cart' );
	if ( isset( $pro_blocks ) ) {
		$action_html = $pro_blocks->render_add_to_cart( array( 'showQuantityStepper' => true ), '', $make_block( $action_product->get_id() ) );
		gm_check( false === strpos( $action_html, 'ajax_add_to_cart' ) && false === strpos( $action_html, 'gm-qty-stepper' ) && false !== strpos( $action_html, esc_url( $action_product->add_to_cart_url() ) ), 'Pro native ' . $type . ' action preserves its destination and omits inappropriate quantity controls' );
	}
	$action_product->delete( true );
}
$not_product = wp_insert_post( array( 'post_title' => 'Nonproduct action oracle', 'post_status' => 'publish' ) );
gm_check( '' === $blocks->render_free_add_to_cart( array(), '', $make_block( $not_product ) ), 'A nonproduct card cannot fabricate a cart action' );
wp_delete_post( $not_product, true );
$variable->delete( true );
foreach ( $products as $product ) { $product->delete( true ); }
printf( "Native WooCommerce %s product oracle executed in disposable database.\n", WC_VERSION );
