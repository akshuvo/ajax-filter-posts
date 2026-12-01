<?php
/** Real Free/paired source/query/block boundaries; native EDD APIs are explicit doubles. */
if ( ! defined( 'ABSPATH' ) || 'cli' !== PHP_SAPI ) { exit( 1 ); }
$edd_source = \GridMaster\Sources\Source_Registry::get( 'edd/downloads' );
if ( 'native' === getenv( 'GM_TEST_EDD' ) ) { require __DIR__ . '/edd-native-fixtures.php'; return; }
if ( '1' !== getenv( 'GM_TEST_EDD' ) ) {
	gm_check( ! $edd_source['available'], 'Dormant EDD source does not advertise an inactive dependency' );
	return;
}
$edd_config = \GridMaster\Storage\Grid_Repository::default_config();
$edd_config['source'] = array( 'id' => 'edd/downloads', 'schema_version' => 1 );
$edd_config['query']['post_type'] = 'download';
if ( version_compare( EDD_VERSION, '4.0', '>=' ) ) {
	gm_check( ! $edd_source['available'] && 'unsupported_version' === $edd_source['reason'], 'Unknown EDD major version is dormant rather than assumed compatible' );
	$unsupported = \GridMaster\Storage\Grid_Repository::save( array( 'title' => 'Unsupported EDD', 'config' => $edd_config ) );
	gm_check( 503 === gm_request( 'POST', '/gridmaster/v2/grids/' . $unsupported . '/render' )->get_status(), 'Unsupported EDD source fails closed while retaining its definition' );
	return;
}
gm_check( $edd_source['available'] && array( 'download' ) === $edd_source['post_types'] && ! in_array( 'woo-query', $edd_source['capabilities'], true ), 'EDD source exposes download content without WooCommerce price/query assumptions' );
$edd_ids = array();
foreach ( array( 'single', 'free', 'variable', 'private', 'password' ) as $kind ) {
	$edd_ids[ $kind ] = wp_insert_post( array( 'post_type' => 'download', 'post_title' => 'EDD fixture ' . $kind, 'post_status' => 'private' === $kind ? 'private' : 'publish', 'post_password' => 'password' === $kind ? 'secret' : '' ) );
}
$edd_category = wp_insert_term( 'Native download category', 'download_category' )['term_id'];
foreach ( $edd_ids as $id ) { wp_set_post_terms( $id, array( $edd_category ), 'download_category' ); }
$GLOBALS['gm_edd_prices'] = array(
	$edd_ids['single'] => array( 'html' => '<span id="edd_price_' . $edd_ids['single'] . '" class="edd_price">€12,50</span>' ),
	$edd_ids['free'] => array( 'html' => '<span class="edd_price">€0,00</span>' ),
	$edd_ids['variable'] => array( 'variable' => true, 'options' => array( array( 'amount' => 5 ), array( 'amount' => 15 ) ), 'range' => '<span id="edd_price_low">€5,00</span> – <span id="edd_price_high">€15,00</span>', 'html' => '<span class="edd_price">€15,00</span>' ),
);
$edd_config['facets'] = array( array( 'type' => 'taxonomy-tabs', 'taxonomy' => 'download_category' ), array( 'type' => 'search' ) );
$edd_card = '<!-- wp:gridmaster/card --><!-- wp:gridmaster/title /--><!-- wp:gridmaster-pro/edd-price /--><!-- wp:gridmaster/read-more /--><!-- /wp:gridmaster/card -->';
$edd_grid = \GridMaster\Storage\Grid_Repository::save( array( 'title' => 'Native EDD source', 'config' => $edd_config, 'block_content' => $edd_card ) );
$edd_response = gm_request( 'POST', '/gridmaster/v2/grids/' . $edd_grid . '/render' );
$edd_html = $edd_response->get_data()['html'] ?? '';
gm_check( 200 === $edd_response->get_status() && false !== strpos( $edd_html, 'EDD fixture single' ) && false !== strpos( $edd_html, 'Native download category' ) && false === strpos( $edd_html, 'EDD fixture private' ) && false === strpos( $edd_html, 'EDD fixture password' ), 'EDD initial/REST query and taxonomy controls retain the shared public visibility boundary' );
gm_check( 400 === gm_request( 'POST', '/gridmaster/v2/grids/' . $edd_grid . '/render', array( 'min_price' => 1 ) )->get_status(), 'EDD first slice does not accept an unimplemented WooCommerce price filter' );
gm_check( ! \GridMaster\Engine\Runtime_Policy::is_public_meta( 'edd_download_files' ), 'EDD protected file metadata is denied even without an underscore prefix' );
update_post_meta( $edd_ids['single'], 'edd_download_files', 'PROTECTED_FILE_CANARY' );
$edd_field = new WP_Block( array( 'blockName' => 'gridmaster/post-meta', 'attrs' => array(), 'innerBlocks' => array(), 'innerHTML' => '', 'innerContent' => array() ), array( 'postId' => $edd_ids['single'], 'postType' => 'download' ) );
gm_check( '' === ( new \GridMaster\Blocks() )->render_post_meta( array( 'metaKey' => 'edd_download_files' ), '', $edd_field ), 'Generic raw card fields cannot expose protected EDD file metadata' );
$edd_roundtrip = \GridMaster\Storage\Grid_Repository::get( $edd_grid );
gm_check( 'edd/downloads' === $edd_roundtrip->config['source']['id'] && false !== strpos( $edd_roundtrip->block_content, 'gridmaster-pro/edd-price' ), 'Free storage preserves the source and premium EDD element without migration' );

if ( ! class_exists( '\GridMasterPro\Blocks\Pro_Blocks' ) ) {
	gm_check( ! in_array( 'edd-fields', $edd_source['capabilities'], true ) && false === strpos( $edd_html, '€12,50' ), 'Free supplies generic download cards without claiming the Pro native price field' );
	return;
}
gm_check( in_array( 'edd-fields', $edd_source['capabilities'], true ) && in_array( 'advanced-query', $edd_source['capabilities'], true ) && false !== strpos( $edd_html, '€12,50' ) && false !== strpos( $edd_html, '€0,00' ) && false !== strpos( $edd_html, '€5,00' ) && false !== strpos( $edd_html, '€15,00' ), 'Pro retains shared query features while delegating single/free/variable prices to native APIs' );
gm_check( false === strpos( $edd_html, 'id="edd_price' ) && ! wp_script_is( 'wc-add-to-cart', 'enqueued' ), 'Repeated EDD price cards have no native duplicate IDs or unused Woo cart assets' );
$edd_private_facet = array( 'type' => 'meta-filter', 'meta_key' => 'edd_download_files', 'control_type' => 'select', 'grid_config' => $edd_config );
$edd_private_sql = $wpdb->num_queries;
gm_check( '' === \GridMasterPro\Facets\Meta_Filter_Facet::render( $edd_private_facet, $edd_grid ) && '' === \GridMasterPro\Facets\Meta_Range_Facet::render( $edd_private_facet, $edd_grid ), 'Pro meta controls never render EDD private file keys or options' );
gm_check( array( 'min' => 0.0, 'max' => 100.0 ) === \GridMasterPro\Facets\Meta_Range_Facet::detect_bounds( 'EDD_DOWNLOAD_FILES', 'download', $edd_config ) && $edd_private_sql === $wpdb->num_queries, 'Private file bounds/options are rejected before any SQL discovery' );
$edd_private_query = \GridMaster\Sources\Source_Registry::query_config( $edd_config );
gm_check( null === \GridMaster\Engine\Query_Builder::matching_ids_sql( $edd_private_query, array( 'meta' => array( 'edd_download_files' => 'secret' ) ) ), 'Direct private metadata filtering is unavailable rather than an aggregate oracle' );
$edd_blocks = new \GridMasterPro\Blocks\Pro_Blocks();
gm_check( '' === $edd_blocks->resolve_video_url( $edd_ids['single'], array( 'videoMetaKey' => 'edd_download_files' ) ) && '' === $edd_blocks->resolve_poster_url( $edd_ids['single'], array( 'posterSourceType' => 'custom_meta', 'posterMetaKey' => 'edd_download_files' ) ), 'Generic video and poster resolvers cannot read EDD file metadata' );
$make_edd_block = static function ( $id ) { return new WP_Block( array( 'blockName' => 'gridmaster-pro/edd-price', 'attrs' => array(), 'innerBlocks' => array(), 'innerHTML' => '', 'innerContent' => array() ), array( 'postId' => $id, 'postType' => get_post_type( $id ) ) ); };
gm_check( '' === $edd_blocks->render_card_video( array( 'videoMetaKey' => 'edd_download_files' ), '', $make_edd_block( $edd_ids['single'] ) ) && '' === $edd_blocks->render_video_lightbox( array( 'videoMetaKey' => 'edd_download_files' ), '', $make_edd_block( $edd_ids['single'] ) ), 'Forbidden video fields are omitted before fallback rendering' );
$native_option = $edd_blocks->render_edd_price( array( 'variableFormat' => 'native' ), '', $make_edd_block( $edd_ids['variable'] ) );
gm_check( false !== strpos( $native_option, '€15,00' ) && false === strpos( $native_option, '€5,00' ), 'Native variable display honors the store default option rather than labeling it as a minimum' );
foreach ( array( $edd_ids['private'], $edd_ids['password'], $public, 9999999 ) as $id ) { gm_check( '' === $edd_blocks->render_edd_price( array(), '', $make_edd_block( $id ) ), 'Native EDD field refuses nonpublic/non-download ID ' . $id ); }
$GLOBALS['gm_edd_prices'][ $edd_ids['single'] ]['html'] = '<span id="repeat" onclick="alert(1)">€12,50</span><a href="https://private.invalid/file.zip">Price</a><script>alert(1)</script>';
$safe_edd = $edd_blocks->render_edd_price( array(), '', $make_edd_block( $edd_ids['single'] ) );
gm_check( false !== strpos( $safe_edd, '€12,50' ) && false === strpos( $safe_edd, 'onclick=' ) && false === strpos( $safe_edd, '<script' ) && false === strpos( $safe_edd, 'private.invalid' ) && false === strpos( $safe_edd, 'id="repeat"' ), 'Native formatting cannot introduce script/link/duplicate-ID attributes into EDD price cards' );
$GLOBALS['gm_edd_prices'][ $edd_ids['variable'] ]['options'] = array_fill( 0, 201, array( 'amount' => 5 ) );
gm_check( false !== strpos( $edd_blocks->render_edd_price( array(), '', $make_edd_block( $edd_ids['variable'] ) ), 'View pricing options' ), 'Over-budget variable prices provide an honest detail destination' );
$GLOBALS['gm_edd_prices'][ $edd_ids['single'] ]['throw'] = true;
gm_check( false !== strpos( $edd_blocks->render_edd_price( array(), '', $make_edd_block( $edd_ids['single'] ) ), 'Pricing is unavailable.' ), 'Native price API errors do not break sibling cards' );
gm_check( ! array_filter( $GLOBALS['gm_edd_price_calls'], static function ( $call ) { return false !== $call[1]; } ), 'Native price API is always called in return mode, without stray output' );
