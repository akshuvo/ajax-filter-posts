<?php
/** Real dependency queues, isolated to the disposable WordPress fixture. */
if ( ! defined( 'ABSPATH' ) ) { exit; }
$embed_grid = \GridMaster\Storage\Grid_Repository::save( array( 'title' => 'Repeated embed asset fixture', 'config' => array( 'query' => array( 'post_type' => 'post' ) ) ) );
wp_register_style( 'gm-fixture-dependency', '/fixtures/dependency.css', array(), '1.2' );
wp_register_style( 'gm-fixture-feature', '/fixtures/feature.css', array( 'gm-fixture-dependency' ), '1.3' );
wp_register_style( 'gm-fixture-unrelated', '/fixtures/unrelated.css', array(), '1.0' );
wp_enqueue_style( 'gm-fixture-unrelated' );
$embed_enqueue = static function () { wp_enqueue_style( 'gm-fixture-feature' ); };
add_action( 'gridmaster_enqueue_grid_assets', $embed_enqueue );
$embed_first = \GridMaster\Integrations\Embed_Helper::render_with_assets( $embed_grid );
$embed_second = \GridMaster\Integrations\Embed_Helper::render_with_assets( $embed_grid );
remove_action( 'gridmaster_enqueue_grid_assets', $embed_enqueue );
gm_check( $embed_first['styles'] === $embed_second['styles'], 'Repeated embeds return the same required style manifest' );
gm_check( count( array_filter( $embed_second['styles'], static function ( $url ) { return false !== strpos( $url, '/fixtures/feature.css' ); } ) ) === 1, 'Already queued feature remains in the next embed manifest' );
gm_check( count( array_filter( $embed_second['styles'], static function ( $url ) { return false !== strpos( $url, '/fixtures/dependency.css' ); } ) ) === 1, 'Embed manifest includes registered transitive style dependency' );
gm_check( ! array_filter( $embed_second['styles'], static function ( $url ) { return false !== strpos( $url, '/fixtures/unrelated.css' ); } ), 'Unrelated page styles stay outside the embed manifest' );
gm_check( wp_style_is( 'gm-fixture-unrelated', 'enqueued' ) && wp_style_is( 'gm-fixture-feature', 'enqueued' ), 'Embed collection preserves the original page queue and new feature' );
gm_check( ! array_filter( array_merge( $embed_second['styles'], $embed_second['scripts'] ), static function ( $url ) { return ! preg_match( '~^https?://~', $url ); } ), 'Embed manifest resolves dependency URLs for iframe documents' );
gm_check( gm_request( 'GET', '/gridmaster/v2/grids/' . $embed_grid . '/embed-preview' )->get_status() >= 400, 'Guest cannot execute manager embed preview' );
wp_set_current_user( $admin );
gm_check( 200 === gm_request( 'GET', '/gridmaster/v2/grids/' . $embed_grid . '/embed-preview' )->get_status(), 'Manager embed preview remains available' );
$placement_preview = gm_request( 'GET', '/gridmaster/v2/grids/' . $embed_grid . '/embed-preview', array( 'placement' => 'native-block-a' ) )->get_data();
gm_check( false !== strpos( $placement_preview['html'] ?? '', 'id="gm-grid-' . $embed_grid . '-native-block-a"' ), 'Native preview carries the validated placement into generated identities' );
gm_check( 400 === gm_request( 'GET', '/gridmaster/v2/grids/' . $embed_grid . '/embed-preview', array( 'placement' => array( 'invalid' ) ) )->get_status(), 'Malformed placement identity is rejected' );
wp_set_current_user( 0 );
$legacy_embed = \GridMaster\Storage\Grid_Repository::save( array( 'title' => 'Legacy native embed fixture', 'migration_status' => 'legacy', 'schema_version' => 1, 'attributes' => array( 'post_type' => 'post', 'show_filter' => 'yes', 'taxonomy' => 'category' ) ) );
$legacy_embed_a = \GridMaster\Integrations\Embed_Helper::render_with_assets( $legacy_embed, 'native-a' );
$legacy_embed_b = \GridMaster\Integrations\Embed_Helper::render_with_assets( $legacy_embed, 'native-b' );
gm_check( false !== strpos( $legacy_embed_a['html'], 'id="gm-' . $legacy_embed . '-native-a"' ) && false !== strpos( $legacy_embed_b['html'], 'id="gm-' . $legacy_embed . '-native-b"' ), 'Legacy embed fallback also retains independent host placement identities' );
$legacy_default_markup = \GridMaster\Engine\Grid_Renderer::render_grid( $legacy_embed );
gm_check( false !== strpos( $legacy_default_markup, 'id="gm-' . $legacy_embed . '"' ) && false !== strpos( $legacy_default_markup, 'Visible public fixture' ), 'Ordinary legacy fallback keeps its historical wrapper ID and returned public card markup' );
gm_check( false === strpos( $legacy_default_markup, 'Hidden private fixture' ) && false === strpos( $legacy_default_markup, 'Hidden password fixture' ), 'Restored legacy card output retains the public visibility boundary' );
$legacy_level = ob_get_level();
$legacy_throw = static function () { throw new RuntimeException( 'Fixture legacy render failure' ); };
add_filter( 'gridmaster_shortcode_output', $legacy_throw );
try { \GridMaster\Integrations\Embed_Helper::render_with_assets( $legacy_embed, 'failing-host' ); } catch ( RuntimeException $legacy_error ) {}
remove_filter( 'gridmaster_shortcode_output', $legacy_throw );
gm_check( $legacy_level === ob_get_level() && wp_style_is( 'gm-fixture-unrelated', 'enqueued' ), 'Failed legacy embed restores output buffers and the original asset queue' );
gm_check( false !== strpos( \GridMaster\Engine\Grid_Renderer::render_grid( $legacy_embed ), 'Visible public fixture' ), 'Legacy render failure releases the recursion guard for a later placement' );
