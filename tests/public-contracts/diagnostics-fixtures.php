<?php
/** Redaction, capability and no-write checks against real WordPress filters/formatter. */
if ( ! defined( 'ABSPATH' ) ) { exit; }
$diagnostic_seed = array( 'fixture_existing_section' => array( 'label' => 'Existing section', 'fields' => array() ) );
foreach ( array( 0, $editor ) as $diagnostic_user ) {
	wp_set_current_user( $diagnostic_user );
	gm_check( $diagnostic_seed === apply_filters( 'debug_information', $diagnostic_seed ), 'Guest/editor diagnostics cannot disclose or replace sections' );
}
wp_set_current_user( $admin );
$diagnostic_probe_calls = 0;
\GridMaster\Sources\Source_Registry::register( 'fixture/diagnostic-private', array( 'label' => 'DIAGNOSTIC_LABEL_SECRET' ), static function () use ( &$diagnostic_probe_calls ) { ++$diagnostic_probe_calls; return true; } );
update_option( 'gm_diagnostic_canary', array( 'license' => 'DIAGNOSTIC_LICENSE_SECRET', 'customer' => 'DIAGNOSTIC_CUSTOMER_SECRET' ), false );
update_post_meta( $private, '_gm_diagnostic_private', 'DIAGNOSTIC_FIELD_SECRET' );
$diagnostic_sql = array();
$diagnostic_capture = static function ( $sql ) use ( &$diagnostic_sql ) { $diagnostic_sql[] = $sql; return $sql; };
add_filter( 'query', $diagnostic_capture );
$diagnostic_info = apply_filters( 'debug_information', $diagnostic_seed );
remove_filter( 'query', $diagnostic_capture );
gm_check( isset( $diagnostic_info['gridmaster']['fields'] ) && isset( $diagnostic_info['fixture_existing_section'] ), 'Manager diagnostics add one section while preserving other providers' );
gm_check( count( $diagnostic_info['gridmaster']['fields'] ) <= 20 && 0 === $diagnostic_probe_calls, 'Diagnostics are bounded and never enumerate arbitrary source probes' );
gm_check( ! array_filter( $diagnostic_sql, static function ( $sql ) { return preg_match( '/^\s*(?:INSERT|UPDATE|DELETE|REPLACE|CREATE|DROP|ALTER|TRUNCATE)\b/i', $sql ); } ), 'Diagnostics perform no mutation SQL' );
gm_check( ! array_filter( $diagnostic_sql, static function ( $sql ) { return false !== strpos( $sql, 'gm_grids' ) || false !== strpos( $sql, 'postmeta' ); } ), 'Diagnostics do not scan saved grids or content fields' );
require_once ABSPATH . 'wp-admin/includes/class-wp-debug-data.php';
$diagnostic_text = WP_Debug_Data::format( array( 'gridmaster' => $diagnostic_info['gridmaster'] ), 'debug' );
gm_check( false !== strpos( $diagnostic_text, 'WP_Query' ) && false !== strpos( $diagnostic_text, 'scoped-mount-destroy-v1' ), 'Native Site Health copy formatter includes the support contract' );
gm_check( false === strpos( $diagnostic_text, 'DIAGNOSTIC_' ) && false === strpos( $diagnostic_text, ABSPATH ) && false === strpos( $diagnostic_text, WP_HOME ) && false === strpos( $diagnostic_text, 'PRIVATE_LAYOUT_SECRET' ), 'Diagnostic copy omits private canaries, paths, URLs and definitions' );
$diagnostic_fields = $diagnostic_info['gridmaster']['fields'];
gm_check( $diagnostic_fields['woo_source']['value'] === ( function_exists( 'wc_get_product' ) ? __( 'Available', 'ajax-filter-posts' ) : __( 'Unavailable', 'ajax-filter-posts' ) ), 'Woo source readiness matches dependency presence in each edition fixture' );
gm_check( $diagnostic_fields['pro_query']['value'] === ( class_exists( '\GridMasterPro\Query\Pro_Query' ) ? __( 'Available', 'ajax-filter-posts' ) : __( 'Unavailable', 'ajax-filter-posts' ) ), 'Pro query readiness follows the loaded optional companion' );
delete_option( 'gm_diagnostic_canary' );
delete_post_meta( $private, '_gm_diagnostic_private' );
wp_set_current_user( 0 );
