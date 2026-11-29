<?php
/** Run the documented source example unchanged in real dependency/edition modes. */
if ( ! defined( 'ABSPATH' ) ) { exit; }
$example_available = ! in_array( $argv[1], array( 'reverse', 'woo-free' ), true );
if ( $example_available ) { register_post_type( 'book', array( 'public' => true, 'label' => 'Fixture books' ) ); }
$example_styles = wp_styles()->queue;
$example_scripts = wp_scripts()->queue;
require dirname( __DIR__, 2 ) . '/docs/examples/post-backed-source.php';
$example_source = \GridMaster\Sources\Source_Registry::get( 'acme/library' );
gm_check( $example_available === $example_source['available'] && array( 'book' ) === $example_source['post_types'], 'Unchanged documented source follows its CPT dependency without requiring Pro' );
gm_check( $example_styles === wp_styles()->queue && $example_scripts === wp_scripts()->queue, 'Independent source registration enqueues no dormant assets' );
gm_check( is_wp_error( \Acme\GridMasterLibrary\register_source() ), 'Repeated example registration cannot replace an existing source' );
$example_config = array( 'source' => array( 'id' => 'acme/library', 'schema_version' => 1 ), 'query' => array( 'post_type' => 'book', 'posts_per_page' => 10 ) );
gm_check( $example_available === ( true === \GridMaster\Engine\Runtime_Policy::validate( $example_config, array() ) ), 'Documented source validates or fails closed with its real dependency' );
if ( $example_available ) {
	$example_public = wp_insert_post( array( 'post_type' => 'book', 'post_status' => 'publish', 'post_title' => 'Documented public book' ) );
	$example_private = wp_insert_post( array( 'post_type' => 'book', 'post_status' => 'private', 'post_title' => 'Documented private book' ) );
	$example_query = \GridMaster\Engine\Query_Builder::execute( $example_config['query'] );
	gm_check( array( $example_public ) === wp_list_pluck( $example_query->posts, 'ID' ), 'Independent documented source retains normal public WP_Query semantics' );
	wp_delete_post( $example_public, true ); wp_delete_post( $example_private, true );
	unregister_post_type( 'book' );
}
