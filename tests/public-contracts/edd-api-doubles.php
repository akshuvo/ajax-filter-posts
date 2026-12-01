<?php
/** EDD 3.7.3 public API model only; no EDD package is loaded or installed. */
if ( ! defined( 'ABSPATH' ) || 'cli' !== PHP_SAPI ) { exit( 1 ); }
define( 'EDD_VERSION', getenv( 'GM_TEST_EDD_VERSION' ) ?: '3.7.3' );
class EDD_Download {}
$GLOBALS['gm_edd_prices'] = array();
$GLOBALS['gm_edd_price_calls'] = array();
add_action( 'init', static function () {
	register_post_type( 'download', array( 'public' => true, 'label' => 'Fixture downloads' ) );
	register_taxonomy( 'download_category', 'download', array( 'public' => true ) );
}, 0 );
function edd_has_variable_prices( $id ) { return ! empty( $GLOBALS['gm_edd_prices'][ $id ]['variable'] ); }
function edd_get_variable_prices( $id ) { return $GLOBALS['gm_edd_prices'][ $id ]['options'] ?? array(); }
function edd_price( $id, $echo = true, $price_id = false ) {
	$GLOBALS['gm_edd_price_calls'][] = array( $id, $echo );
	if ( ! empty( $GLOBALS['gm_edd_prices'][ $id ]['throw'] ) ) { throw new RuntimeException( 'Native price failure fixture' ); }
	$html = $GLOBALS['gm_edd_prices'][ $id ]['html'] ?? '';
	if ( $echo ) { echo $html; return null; }
	return $html;
}
function edd_price_range( $id ) { return $GLOBALS['gm_edd_prices'][ $id ]['range'] ?? ''; }
function edd_get_download_files( $id = 0 ) { throw new RuntimeException( 'Protected file API must never be called' ); }
