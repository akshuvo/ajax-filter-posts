<?php
/** Official native EDD package, isolated WordPress database; never an owner install. */
if ( ! defined( 'ABSPATH' ) || 'cli' !== PHP_SAPI || 'native' !== getenv( 'GM_TEST_EDD' ) ) { exit( 1 ); }
gm_check( '3.7.3' === EDD_VERSION && $edd_source['available'], 'Actual EDD package registers the download source and APIs' );
$native_edd_ids = array();
foreach ( array( 'single', 'free', 'variable', 'private', 'password' ) as $kind ) {
	$native_edd_ids[ $kind ] = wp_insert_post( array( 'post_type' => 'download', 'post_title' => 'Native download ' . $kind, 'post_status' => 'private' === $kind ? 'private' : 'publish', 'post_password' => 'password' === $kind ? 'secret' : '' ) );
	update_post_meta( $native_edd_ids[ $kind ], 'edd_price', 'free' === $kind ? '0' : '12.50' );
	update_post_meta( $native_edd_ids[ $kind ], 'edd_download_files', array( array( 'file' => 'https://private.invalid/PROTECTED_NATIVE_FILE.zip', 'name' => 'Private file' ) ) );
}
update_post_meta( $native_edd_ids['variable'], '_variable_pricing', 1 );
update_post_meta( $native_edd_ids['variable'], 'edd_variable_prices', array( 0 => array( 'name' => 'Basic', 'amount' => '5.00' ), 1 => array( 'name' => 'Extended', 'amount' => '15.00' ) ) );
update_post_meta( $native_edd_ids['variable'], '_edd_default_price_id', 1 );
$native_edd_config = \GridMaster\Storage\Grid_Repository::default_config();
$native_edd_config['source'] = array( 'id' => 'edd/downloads', 'schema_version' => 1 );
$native_edd_config['query'] = array( 'post_type' => 'download', 'posts_per_page' => 20, 'orderby' => 'title', 'order' => 'ASC' );
$native_edd_config['facets'] = array( array( 'type' => 'search' ) );
$native_edd_card = '<!-- wp:gridmaster/card --><!-- wp:gridmaster/title /--><!-- wp:gridmaster-pro/edd-price /--><!-- wp:gridmaster/read-more /--><!-- /wp:gridmaster/card -->';
$native_edd_grid = \GridMaster\Storage\Grid_Repository::save( array( 'title' => 'Actual EDD catalogue', 'config' => $native_edd_config, 'block_content' => $native_edd_card ) );
$native_edd_response = gm_request( 'POST', '/gridmaster/v2/grids/' . $native_edd_grid . '/render' );
$native_edd_html = $native_edd_response->get_data()['html'] ?? '';
gm_check( 200 === $native_edd_response->get_status() && false !== strpos( $native_edd_html, 'Native download variable' ) && false === strpos( $native_edd_html, 'Native download private' ) && false === strpos( $native_edd_html, 'Native download password' ) && false === strpos( $native_edd_html, 'PROTECTED_NATIVE_FILE' ), 'Actual EDD catalogue keeps public visibility and protected files private' );
if ( ! class_exists( '\GridMasterPro\Blocks\Pro_Blocks' ) ) {
	gm_check( false === strpos( $native_edd_html, 'gm-edd-price' ), 'Actual EDD dependency keeps native price rendering premium' );
	return;
}
$native_files_config = $native_edd_config;
$native_files_config['facets'][] = array( 'type' => 'meta-filter', 'meta_key' => 'edd_download_files', 'control_type' => 'select' );
$native_files_grid = \GridMaster\Storage\Grid_Repository::save( array( 'title' => 'Private file facet boundary', 'config' => $native_files_config, 'block_content' => $native_edd_card ) );
$native_files_response = gm_request( 'POST', '/gridmaster/v2/grids/' . $native_files_grid . '/render' );
gm_check( 200 === $native_files_response->get_status() && false === strpos( $native_files_response->get_data()['html'] ?? '', 'PROTECTED_NATIVE_FILE' ) && false === strpos( $native_files_response->get_data()['html'] ?? '', 'data-meta-key="edd_download_files"' ), 'Actual native protected file metadata cannot be enumerated through saved automatic Pro facets' );
gm_check( 400 === gm_request( 'POST', '/gridmaster/v2/grids/' . $native_files_grid . '/render', array( 'meta' => array( 'edd_download_files' => 'PROTECTED_NATIVE_FILE' ) ) )->get_status(), 'Actual public REST refuses private file metadata filters even when a facet is saved' );
$native_edd_renderer = new \GridMasterPro\Blocks\Pro_Blocks();
$private_media = wp_insert_attachment( array( 'post_mime_type' => 'video/mp4', 'post_title' => 'Protected native video', 'post_status' => 'inherit', 'post_parent' => $native_edd_ids['single'], 'guid' => 'https://private.invalid/PROTECTED_NATIVE_VIDEO.mp4' ) );
gm_check( '' === $native_edd_renderer->resolve_video_url( $native_edd_ids['single'], array( 'videoSourceType' => 'post_format' ) ), 'Automatic attached-video discovery cannot expose native download delivery media' );
$native_edd_text = static function ( $html ) { return html_entity_decode( trim( wp_strip_all_tags( $html ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ); };
$native_edd_block = static function ( $id ) { return new WP_Block( array( 'blockName' => 'gridmaster-pro/edd-price', 'attrs' => array(), 'innerBlocks' => array(), 'innerHTML' => '', 'innerContent' => array() ), array( 'postId' => $id, 'postType' => 'download' ) ); };
gm_check( '' === $native_edd_renderer->render_card_video( array( 'videoSourceType' => 'post_format' ), '', $native_edd_block( $native_edd_ids['single'] ) ) && '' === $native_edd_renderer->render_video_lightbox( array( 'sourceType' => 'post_format' ), '', $native_edd_block( $native_edd_ids['single'] ) ), 'Private download media sources are omitted before video fallback rendering' );
foreach ( array( 'single', 'free' ) as $kind ) {
	$native_price = $native_edd_text( edd_price( $native_edd_ids[ $kind ], false ) );
	$native_card = $native_edd_renderer->render_edd_price( array(), '', $native_edd_block( $native_edd_ids[ $kind ] ) );
	gm_check( $native_edd_text( $native_card ) === $native_price && false === strpos( $native_card, 'id="edd_price' ), 'Actual native ' . $kind . ' price formats correctly without duplicate product IDs' );
}
$native_variable_id = $native_edd_ids['variable'];
$native_default_display = $native_edd_renderer->render_edd_price( array( 'variableFormat' => 'native' ), '', $native_edd_block( $native_variable_id ) );
gm_check( $native_edd_text( $native_default_display ) === $native_edd_text( edd_price( $native_variable_id, false ) ), 'Actual native store display honors a configured positive default option' );
foreach ( array( null, 999 ) as $default ) {
	if ( null === $default ) { delete_post_meta( $native_variable_id, '_edd_default_price_id' ); } else { update_post_meta( $native_variable_id, '_edd_default_price_id', $default ); }
	$before = get_post_meta( $native_variable_id, '_edd_default_price_id', true );
	$display = $native_edd_renderer->render_edd_price( array( 'variableFormat' => 'native' ), '', $native_edd_block( $native_variable_id ) );
	gm_check( false !== strpos( $display, '5.00' ) && $before === get_post_meta( $native_variable_id, '_edd_default_price_id', true ), 'Actual native missing/invalid-default fallback formats without repairing stored metadata' );
}
update_post_meta( $native_variable_id, '_edd_default_price_id', 1 );
gm_check( '1' === get_post_meta( $native_variable_id, '_edd_default_price_id', true ), 'Temporary price-read guard does not block later legitimate default updates' );
$native_throw_price = static function () { throw new RuntimeException( 'PRIVATE_EDD_PRICE_ERROR' ); };
add_filter( 'edd_download_price_after_html', $native_throw_price );
$native_edd_failed = $native_edd_renderer->render_edd_price( array(), '', $native_edd_block( $native_edd_ids['single'] ) );
gm_check( false !== strpos( $native_edd_failed, 'Pricing is unavailable.' ) && false === strpos( $native_edd_failed, 'PRIVATE_EDD_PRICE_ERROR' ), 'Native price filter failures preserve honest redacted fallback' );
remove_filter( 'edd_download_price_after_html', $native_throw_price );
update_post_meta( $native_edd_ids['single'], '_edd_default_price_id', 2 );
gm_check( '2' === get_post_meta( $native_edd_ids['single'], '_edd_default_price_id', true ), 'Temporary metadata guard restores after native formatter exceptions' );
edd_update_option( 'currency', 'EUR' );
edd_update_option( 'decimal_separator', ',' );
edd_update_option( 'thousands_separator', '.' );
$native_euro = $native_edd_renderer->render_edd_price( array(), '', $native_edd_block( $native_edd_ids['single'] ) );
gm_check( $native_edd_text( $native_euro ) === $native_edd_text( edd_price( $native_edd_ids['single'], false ) ) && false !== strpos( $native_edd_text( $native_euro ), '€' ) && false !== strpos( $native_edd_text( $native_euro ), '12,50' ), 'Actual native currency and decimal settings survive safe price markup normalization' );
edd_update_option( 'currency', 'USD' );
edd_update_option( 'decimal_separator', '.' );
edd_update_option( 'thousands_separator', ',' );
delete_post_meta( $native_variable_id, '_edd_default_price_id' );
$native_edd_batch = \GridMaster\Engine\Query_Builder::execute( \GridMaster\Sources\Source_Registry::query_config( $native_edd_config ) );
$native_price_sql_before = $wpdb->num_queries;
foreach ( $native_edd_batch->posts as $download ) { $native_edd_renderer->render_edd_price( array( 'variableFormat' => 'native' ), '', $native_edd_block( $download->ID ) ); }
gm_check( $native_price_sql_before === $wpdb->num_queries, 'Actual native price cards use primed post/meta/options without per-card SQL' );
gm_check( ! metadata_exists( 'post', $native_variable_id, '_edd_default_price_id' ), 'Native batch rendering leaves a missing default absent without write amplification' );
gm_check( ! \GridMaster\Engine\Runtime_Policy::is_public_meta( 'edd_download_files' ), 'Actual EDD files metadata is never a public field' );
echo 'Actual EDD ' . EDD_VERSION . " catalogue APIs executed only in the disposable database.\n";
