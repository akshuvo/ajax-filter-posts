<?php
/** Documentation example, not loaded by GridMaster. A companion owns the public book CPT. */
namespace Acme\GridMasterLibrary;

if ( ! defined( 'ABSPATH' ) ) { exit; }

function register_source() {
	if ( ! class_exists( '\GridMaster\Sources\Source_Registry' ) ) { return; }
	return \GridMaster\Sources\Source_Registry::register(
		'acme/library',
		array(
			'schema_version' => 1,
			'label' => __( 'Library books', 'acme-library' ),
			'post_types' => array( 'book' ),
			'capabilities' => array( 'wp-query', 'taxonomy', 'search', 'pagination' ),
		),
		static function () {
			return post_type_exists( 'book' ) ? true : new \WP_Error( 'missing_dependency' );
		}
	);
}

// Attach before first registry access. Explicit late includes can still register once.
if ( did_action( 'gridmaster_register_content_sources' ) ) {
	register_source();
} else {
	add_action( 'gridmaster_register_content_sources', __NAMESPACE__ . '\\register_source' );
}
