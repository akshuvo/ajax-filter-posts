<?php
/** Portable review never creates grids, including missing/malformed dependency cases. */
if ( ! defined( 'ABSPATH' ) ) { exit; }
function gm_review_request( $payload ) { $request = new WP_REST_Request( 'POST', '/gridmaster/v2/grids/import/validate' ); $request->set_header( 'Content-Type', 'application/json' ); $request->set_body( wp_json_encode( $payload ) ); return rest_do_request( $request ); }
$review_route = '/gridmaster/v2/grids/import/validate';
$review_payload = array( 'format' => 'gridmaster-grid-v2', 'schema_version' => 2, 'grid' => array( 'title' => 'REVIEW_TITLE_SECRET', 'config' => array(), 'block_content' => '<!-- wp:gridmaster/title /-->' ) );
foreach ( array( 0, $editor ) as $review_user ) {
	wp_set_current_user( $review_user );
	gm_check( gm_review_request( $review_payload )->get_status() >= 400, 'Guest/editor cannot review portable definitions through the manager route' );
}
wp_set_current_user( $admin );
$review_sql = array();
$review_capture = static function ( $sql ) use ( &$review_sql ) { $review_sql[] = $sql; return $sql; };
add_filter( 'query', $review_capture );
$review_response = gm_review_request( $review_payload );
remove_filter( 'query', $review_capture );
gm_check( 200 === $review_response->get_status() && true === ( $review_response->get_data()['ready'] ?? false ), 'A native portable card reviews successfully before any import' );
gm_check( ! array_filter( $review_sql, static function ( $sql ) { return preg_match( '/^\s*(?:INSERT|UPDATE|DELETE|REPLACE|CREATE|DROP|ALTER|TRUNCATE)\b/i', $sql ); } ), 'Compatibility review performs no mutation SQL' );
gm_check( false === strpos( wp_json_encode( $review_response->get_data() ), 'REVIEW_TITLE_SECRET' ), 'Review returns issue indexes rather than authored definitions/titles' );
$review_unknown = $review_payload;
$review_unknown['grid']['config'] = array( 'source' => array( 'id' => 'missing/review', 'schema_version' => 99 ), 'facets' => array( array( 'type' => 'missing-filter' ) ), 'query' => array( 'post_type' => 'missing_type', 'product_matching' => 'variation' ), 'unknown_premium' => array( 'key' => 'REVIEW_PREMIUM_SECRET' ) );
$review_unknown['grid']['block_content'] = '<!-- wp:missing/card /-->';
$review_original = $review_unknown;
$review_unknown_response = gm_review_request( $review_unknown )->get_data();
$review_codes = wp_list_pluck( $review_unknown_response['items'][0]['issues'], 'code' );
gm_check( false === $review_unknown_response['ready'] && ! array_diff( array( 'source_unavailable', 'facets_unavailable', 'blocks_unavailable', 'post_type_unavailable' ), $review_codes ), 'Missing source/schema/facet/card/post type are reported without dropping their definition' );
gm_check( $review_original === $review_unknown && false === strpos( wp_json_encode( $review_unknown_response ), 'REVIEW_PREMIUM_SECRET' ), 'Unknown premium settings are retained locally and absent from review response' );
$review_advanced = $review_payload;
$review_advanced['grid']['config']['query']['meta_query'] = array( array( 'key' => 'review_field', 'value' => '0' ) );
$review_advanced_data = gm_review_request( $review_advanced )->get_data();
gm_check( class_exists( '\GridMasterPro\Query\Pro_Query' ) === $review_advanced_data['ready'], 'Advanced-query compatibility follows the actually loaded optional provider' );
foreach ( array( null, array(), array( 'grids' => array_fill( 0, 101, $review_payload['grid'] ) ), array( 'grid' => array( 'block_content' => str_repeat( 'x', 5 * 1024 * 1024 + 1 ) ) ), array( 'grid' => array( 'block_content' => str_repeat( '<!-- wp:gridmaster/title /-->', 1001 ) ) ) ) as $review_bad ) {
	gm_check( is_wp_error( \GridMaster\Storage\Import_Review::inspect( $review_bad ) ), 'Invalid/oversized review fails honestly instead of partial success' );
}
$review_deep = 'leaf'; for ( $review_depth = 0; $review_depth < 40; ++$review_depth ) { $review_deep = array( 'nested' => $review_deep ); }
gm_check( is_wp_error( \GridMaster\Storage\Import_Review::inspect( array( 'grid' => array( 'config' => $review_deep ) ) ) ), 'Excessive structural depth cannot bypass the review budget' );
foreach ( array( array( 'grid' => array( 'config' => 'invalid', 'block_content' => array() ) ), array( 'grids' => array( null ) ), array( 'grid' => array( 'config' => array( 'query' => 'invalid', 'facets' => 'invalid', 'source' => array( 'id' => 'wordpress/posts', 'schema_version' => 1 ) ) ) ) ) as $review_malformed ) {
	$review_result = \GridMaster\Storage\Import_Review::inspect( $review_malformed );
	gm_check( is_array( $review_result ) && false === $review_result['ready'], 'Malformed entry/query/card is reported without executing it' );
}
foreach ( array( $review_payload['grid'], array( 'grids' => array( $review_payload['grid'] ) ) ) as $review_shape ) {
	gm_check( true === \GridMaster\Storage\Import_Review::inspect( $review_shape )['ready'], 'Direct and bundle formats match existing portable import shapes' );
}
foreach ( array(
	array( 'config' => array( 'query' => array( 'field_sort' => 'missing' ) ) ),
	array( 'config' => array( 'facets' => array( array( 'type' => 'meta-range', 'field_id' => 'missing' ) ) ) ),
	array( 'block_content' => '<!-- wp:gridmaster/post-meta {"fieldId":"missing"} /-->' ),
	array( 'block_content' => '<!-- wp:gridmaster/title {"gmVisibility":{"rule":"meta_equals","fieldId":"missing"}} /-->' ),
) as $review_missing_field ) {
	$review_field_result = \GridMaster\Storage\Import_Review::inspect( array( 'grid' => $review_missing_field ) );
	gm_check( false === $review_field_result['ready'], 'Unmapped typed sort/facet/card/condition is reported before import' );
}
$review_legacy_facet = \GridMaster\Storage\Import_Review::inspect( array( 'grid' => array( 'config' => array( 'facets' => array( array( 'taxonomy' => 'category' ) ) ) ) ) );
gm_check( true === $review_legacy_facet['ready'], 'Legacy omitted facet type keeps its native taxonomy-tabs default during review' );
$review_imported = gm_request( 'POST', '/gridmaster/v2/grids/import', array( 'payload' => wp_json_encode( $review_unknown ) ) );
$review_imported_id = $review_imported->get_data()['ids'][0] ?? 0;
$review_restored = \GridMaster\Storage\Grid_Repository::get( $review_imported_id );
gm_check( 201 === $review_imported->get_status() && $review_unknown['grid']['config']['unknown_premium'] === ( $review_restored->config['unknown_premium'] ?? null ) && $review_unknown['grid']['config']['source'] === ( $review_restored->config['source'] ?? null ), 'Existing import still restores reviewed unknown source/premium data without a new token' );
$review_exported = gm_request( 'GET', '/gridmaster/v2/grids/' . $review_imported_id . '/export' )->get_data();
gm_check( $review_restored->config['unknown_premium'] === ( $review_exported['grid']['config']['unknown_premium'] ?? null ) && $review_unknown['grid']['block_content'] === ( $review_exported['grid']['block_content'] ?? null ), 'Imported unavailable cards and unknown premium definitions export intact' );
wp_set_current_user( 0 );
